<?php

namespace App\Command;

use Pimcore\Console\AbstractCommand;
use Pimcore\Model\DataObject\FlightRoutes;
use Pimcore\Model\DataObject\Folder;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class UpdateFlightRoutes extends AbstractCommand
{
    protected function configure(): void
    {
        $this
            ->setName('app:import-flight-routes')
            ->setDescription('Import flight routes from a CSV file in Assets and sync')
            ->addArgument('csvPath', InputArgument::REQUIRED, 'Path to CSV file (relative to Pimcore project root or absolute)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $csvPath = $input->getArgument('csvPath');

        // Resolve CSV path: if it starts with "/", treat as Assets path under public/var/assets
        if (is_string($csvPath) && str_starts_with($csvPath, '/')) {
            $csvPath = PIMCORE_PROJECT_ROOT . '/public/var/assets' . $csvPath;
        }

        if (!is_string($csvPath) || !file_exists($csvPath)) {
            $output->writeln("CSV file not found at: $csvPath");
            return self::FAILURE;
        }

        $handle = @fopen($csvPath, 'r');
        if ($handle === false) {
            $output->writeln("Cannot open CSV file: $csvPath");
            return self::FAILURE;
        }

        $header = fgetcsv($handle);
        if ($header === false) {
            fclose($handle);
            $output->writeln("Empty CSV file.");
            return self::FAILURE;
        }

        $mapping = [
            'departureCity' => 'setDeparturecity',
            'arrivalCity'   => 'setArrivalcity',
            'flightDuration'=> 'setflightDuration',
            'isActive'      => 'setIsactive',
        ];

        $parent = Folder::getByPath('/FlightRoutes');
        if (!$parent) {
            fclose($handle);
            $output->writeln("Folder /FlightRoutes not found.");
            return self::FAILURE;
        }

        $csvFlights = [];
        $rowNumber = 1;

        while (($row = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip completely empty rows
            if (empty(array_filter($row, fn($v) => $v !== null && $v !== ''))) {
                continue;
            }

            $data = @array_combine($header, $row);
            if ($data === false) {
                $output->writeln("⚠ Row $rowNumber: header/data mismatch, skipping.");
                continue;
            }

            $departure = strtolower(trim((string)($data['departureCity'] ?? '')));
            $arrival   = strtolower(trim((string)($data['arrivalCity'] ?? '')));
            $duration  = (float)($data['flightDuration'] ?? 0);
            $isActive  = filter_var((string)($data['isActive'] ?? ''), FILTER_VALIDATE_BOOLEAN);

            // Save CSV flight keys for later deletion check
            $csvFlights[] = [
                'departure' => $departure,
                'arrival'   => $arrival,
                'duration'  => $duration,
            ];

            // Check for existing CSV-imported flight
            $list = new FlightRoutes\Listing();
            $list->setCondition(
                'LOWER(departureCity) = ? AND LOWER(arrivalCity) = ? AND flightDuration = ? AND importedFromCSV = 1',
                [$departure, $arrival, $duration]
            );
            $list->setLimit(1);
            $items = $list->load();

            if (!empty($items)) {
                $existingFlight = $items[0];

                $updated = false;

                if ((bool)$existingFlight->getIsactive() !== $isActive) {
                    $existingFlight->setIsactive($isActive);
                    $updated = true;
                }

                if (!$existingFlight->getImportedFromCSV()) {
                    $existingFlight->setImportedFromCSV(true);
                    $updated = true;
                }

                if ($updated) {
                    $existingFlight->save();
                    $output->writeln("🔄 Row $rowNumber: Flight {$data['departureCity']} → {$data['arrivalCity']} updated.");
                } else {
                    $output->writeln("⚠ Row $rowNumber: Flight {$data['departureCity']} → {$data['arrivalCity']} exists, skipping.");
                }

                continue;
            }

            // Generate stable unique key based on route + duration
            $objectKey = 'flightroute_' . md5($departure . '_' . $arrival . '_' . $duration);

            $flightRoute = new FlightRoutes();
            $flightRoute->setParent($parent);
            $flightRoute->setKey($objectKey);
            $flightRoute->setPublished(true);

            foreach ($data as $column => $value) {
                if (!isset($mapping[$column])) {
                    continue;
                }

                $setter = $mapping[$column];

                if ($setter === 'setDuration') {
                    $value = (float)$value;
                } elseif ($setter === 'setIsactive') {
                    $value = filter_var((string)$value, FILTER_VALIDATE_BOOLEAN);
                }

                $flightRoute->$setter($value);
            }

            $flightRoute->setImportedFromCSV(true); // mark as CSV-imported
            $flightRoute->save();

            $output->writeln("✅ Imported row $rowNumber as $objectKey");
        }

        fclose($handle);

        // Delete flights not in CSV (only CSV-imported flights)
        $existingFlights = (new FlightRoutes\Listing())->load();

        foreach ($existingFlights as $flight) {
            if (!$flight->getImportedFromCSV()) {
                continue; // skip manual objects
            }

            $key = [
                'departure' => strtolower((string)$flight->getDeparturecity()),
                'arrival'   => strtolower((string)$flight->getArrivalcity()),
                'duration'  => (float)$flight->getflightDuration(),
            ];

            $found = false;
            foreach ($csvFlights as $csvFlight) {
                if (
                    $csvFlight['departure'] === $key['departure']
                    && $csvFlight['arrival'] === $key['arrival']
                    && $csvFlight['duration'] === $key['duration']
                ) {
                    $found = true;
                    break;
                }
            }

            if (!$found) {
                $flight->delete();
                $output->writeln(" Deleted flight {$flight->getDeparturecity()} → {$flight->getArrivalcity()} not in CSV.");
            }
        }

        $output->writeln(" Import & sync completed!");
        return self::SUCCESS;
    }
}
