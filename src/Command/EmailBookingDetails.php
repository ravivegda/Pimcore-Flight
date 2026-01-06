<?php

namespace App\Command;

use Pimcore\Model\DataObject\FlightBooking\Listing;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class EmailBookingDetails extends Command
{
    protected static $defaultName = 'app:show-recent-bookings';
    protected static $defaultDescription = 'Show details of flight bookings created within the last 5 minutes';

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $now = new \DateTime();
        $fiveMinutesAgo = (clone $now)->modify('-5 minutes');

        // Fetch bookings created within last 5 minutes
        $bookingList = new Listing();
        $bookingList->setCondition('creationDate >= ?', [$fiveMinutesAgo->getTimestamp()]);
        $bookingList->setOrderKey('creationDate');
        $bookingList->setOrder('DESC');

        $bookings = $bookingList->load();

        if (empty($bookings)) {
            $output->writeln("No bookings found in the last 5 minutes.");
            return Command::SUCCESS;
        }

        foreach ($bookings as $booking) {
            // Customer info
            $customer = $booking->getCustomer();
            $customerName = $customer && method_exists($customer, 'getCustomername') ? $customer->getCustomername() : 'N/A';
            $customerEmail = $customer && method_exists($customer, 'getEmail') ? $customer->getEmail() : 'N/A';

            // Flight info
            $flight = $booking->getFlight();
            $route = $flight ? $flight->getFlightroutes() : null;

            $flightInfo = [
                'ID' => $flight ? $flight->getId() : 'N/A',
                'Departure' => $route ? $route->getDepartureCity() : 'N/A',
                'Arrival' => $route ? $route->getArrivalCity() : 'N/A',
                'Duration' => $route ? $route->getFlightDuration() : 'N/A',
            ];

            $creationDate = $booking->getCreationDate();

            // Passengers
            $passengersCollection = $booking->getPassengers();
            $passengers = [];
            if ($passengersCollection) {
                foreach ($passengersCollection as $i => $passenger) {
                    $passengers[] = sprintf(
                        "Passenger %d: %s | Seat: %s | Age: %s | Ticket: %s",
                        $i + 1,
                        method_exists($passenger, 'getPassengername') ? $passenger->getPassengername() : 'N/A',
                        method_exists($passenger, 'getPassengerseatno') ? $passenger->getPassengerseatno() : 'N/A',
                        method_exists($passenger, 'getPassengerAge') ? $passenger->getPassengerAge() : 'N/A',
                        method_exists($passenger, 'getPassengerTicketno') ? $passenger->getPassengerTicketno() : 'N/A'
                    );
                }
            }

            // Output
            // Creation date (safe check)
$creationDateObj = $booking->getCreationDate();
$creationDate = $creationDateObj instanceof \DateTimeInterface 
    ? $creationDateObj->format('Y-m-d H:i:s') 
    : 'N/A';

$output->writeln("=== Booking Created At: " . $creationDate . " ===");

            $output->writeln("Customer Name: " . $customerName);
            $output->writeln("Customer Email: " . $customerEmail);
            $output->writeln("--- Flight Info ---");
            foreach ($flightInfo as $k => $v) {
                $output->writeln("$k: $v");
            }

            $output->writeln("--- Passengers ---");
            if (empty($passengers)) {
                $output->writeln("No passenger info available.");
            } else {
                foreach ($passengers as $p) {
                    $output->writeln($p);
                }
            }

            $output->writeln("\n");
        }

        return Command::SUCCESS;
    }
}
