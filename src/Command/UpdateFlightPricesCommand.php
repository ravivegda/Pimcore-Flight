<?php

namespace App\Command;

use Pimcore\Console\AbstractCommand;
use Pimcore\Model\DataObject\FlightInfo;
use Pimcore\Model\DataObject\FlightInfo\Listing;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class UpdateFlightPricesCommand extends AbstractCommand
{
    public function __construct(
        private HttpClientInterface $httpClient
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setName('app:update-flight-price')
            ->setDescription('Fetch flight price from API and update a FlightInfo object')
            ->addArgument('flightId', InputArgument::OPTIONAL, 'ID of the flight to update')
            ->addOption('list', null, InputOption::VALUE_NONE, 'List all flight IDs');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        
        if ($input->getOption('list')) {
            $flights = new Listing();

            if (count($flights) === 0) {
                $this->output->writeln('No flights found.');
                return self::SUCCESS;
            }

            foreach ($flights as $flight) {
                $this->output->writeln(sprintf(
                    'ID: %d    Name: %s     Price: %s',
                    $flight->getId(),
                    $flight->getKey(),
                    $flight->getPrice() ?: 'N/A'
                ));
            }

            return self::SUCCESS;
        }

        // If flightId is provided, update that flight
        $flightId = $input->getArgument('flightId');

        if (!$flightId) {
            $this->output->writeln(' Please provide a flight ID or use --list to see available flights.');
            return self::FAILURE;
        }

        $flight = FlightInfo::getById($flightId);

        if (!$flight instanceof FlightInfo) {
            $this->output->writeln(sprintf(' Flight %d not found.', $flightId));
            return self::FAILURE;
        }

        $this->updateFlightPrice($flight);

        $this->output->writeln('Flight price update completed.');

        return self::SUCCESS;
    }

    private function updateFlightPrice(FlightInfo $flight): void
    {
        $flightId = $flight->getId();

        $url = sprintf(
            'http://www.randomnumberapi.com/api/v1.0/random?min=1000&max=9999&count=1&flight_id=%d',
            $flightId
        );

        try {
            $response = $this->httpClient->request('GET', $url);
            $data = $response->toArray();

            if (!empty($data[0])) {
                $price = (int) $data[0];

                $flight->setPrice($price);
                $flight->save();

                $this->output->writeln(sprintf(
                    'Updated Flight %d with price %d',
                    $flightId,
                    $price
                ));
            } else {
                $this->output->writeln(sprintf(
                    'No price returned for Flight %d',
                    $flightId
                ));
            }
        } catch (\Exception $e) {
            $this->output->writeln(sprintf(
                'Error updating Flight %d: %s',
                $flightId,
                $e->getMessage()
            ));
        }
    }
}
