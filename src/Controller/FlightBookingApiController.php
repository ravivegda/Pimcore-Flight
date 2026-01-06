<?php

declare(strict_types=1);

namespace App\Controller;

use Pimcore\Model\DataObject\FlightBooking\Listing;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/bookings', name: 'api_bookings_')]
class FlightBookingApiController extends AbstractController
{
    private string $apiKey;

    public function __construct(private ParameterBagInterface $params)
    {
        $this->apiKey = $_ENV['API_KEY'] ?? 'default-key';
    }

    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        // --- API Key Authentication ---
        $apiKey = $request->headers->get('X-API-KEY');
        if ($apiKey !== $this->apiKey) {
            return $this->json([
                'success' => false,
                'error'   => 'Unauthorized. Invalid API key.'
            ], 401);
        }

        try {
            $listing = new Listing();

            // --- Filters ---
            $customerId   = $request->query->get('customer_id');
            $statusFilter = strtolower($request->query->get('status', 'all')); // 'confirmed', 'cancelled', 'all'

            $conditions = [];
            $paramsArr  = [];

            if ($customerId) {
                // Use proper Pimcore DB column for object relation
                $conditions[] = 'customer__id = ?';
                $paramsArr[]  = $customerId;
            }

            if (!empty($conditions)) {
                $listing->setCondition(implode(' AND ', $conditions), $paramsArr);
            }

            // --- Pagination ---
            $limit  = (int)$request->query->get('limit', 20);
            $offset = (int)$request->query->get('offset', 0);
            $listing->setLimit($limit);
            $listing->setOffset($offset);

            $bookings = $listing->load();
            $total    = $listing->getTotalCount();

            $result = [];

            foreach ($bookings as $booking) {
                $flight   = $booking->getFlight();
                $customer = $booking->getCustomer();

                // --- Status filter ---
                if ($statusFilter !== 'all') {
                    $statusMap = ['confirmed' => true, 'cancelled' => false];
                    $status    = $statusMap[$statusFilter] ?? null;

                    if ($flight) {
                        if ($flight->getFlightstatus() !== $status) {
                            continue;
                        }
                    } else {
                        // Flight missing -> only include in cancelled filter
                        if ($statusFilter === 'confirmed') {
                            continue;
                        }
                    }
                }

                // --- Passengers ---
                $passengersArray = [];
                $passengers      = $booking->getPassengers();
                if ($passengers) {
                    foreach ($passengers as $passenger) {
                        $passengersArray[] = [
                            'name'      => $passenger->getPassengername(),
                            'seat_no'   => $passenger->getPassengerseatno(),
                            'age'       => $passenger->getPassengerAge(),
                            'ticket_no' => $passenger->getPassengerTicketno(),
                        ];
                    }
                }

                // --- Booking Time ---
                $bookingTime = $booking->getBookingtime();
                if ($bookingTime && (int)$bookingTime->format('Y') > 0) {
                    $bookingTimeFormatted = $bookingTime->format('Y-m-d H:i:s');
                } else {
                    $bookingTimeFormatted = null;
                }

                // --- Journey Date ---
                $journeyDate = $booking->getJourneydate();
                $journeyDateFormatted = $journeyDate ? $journeyDate->format('Y-m-d') : null;

                $result[] = [
                    'booking_id'    => $booking->getId(),
                    'flight_id'     => $flight?->getFlightID(),
                    'operator_name' => $flight?->getAirlineoperator()?->getOperatorName(),
                    'customer_id'   => $customer?->getId(),
                    'journey_date'  => $journeyDateFormatted,
                    'booking_time'  => $bookingTimeFormatted,
                    'passengers'    => $passengersArray,
                    'status'        => $flight?->getFlightstatus() ? 'Confirmed' : 'Cancelled',
                ];
            }

            return $this->json([
                'success'    => true,
                'data'       => $result,
                'pagination' => [
                    'total'    => $total,
                    'limit'    => $limit,
                    'offset'   => $offset,
                    'has_more' => ($offset + $limit) < $total
                ]
            ]);

        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error'   => 'Failed to fetch bookings: ' . $e->getMessage()
            ], 500);
        }
    }
}
