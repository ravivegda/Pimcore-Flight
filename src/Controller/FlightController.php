<?php

declare(strict_types=1);

namespace App\Controller;

use Pimcore\Model\DataObject\FlightInfo\Listing;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/flights', name: 'api_flights_')]
class FlightController extends AbstractController
{
    private string $apiKey;

    public function __construct(private ParameterBagInterface $params)
    {
        // Read API key from .env
        $this->apiKey = $_ENV['API_KEY'] ?? 'default-key';
    }

    /**
     * List Flights with filters
     */
    #[Route('', name: 'list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        // --- API Key Authentication ---
        $apiKey = $request->headers->get('X-API-KEY');
        if ($apiKey !== $this->apiKey) {
            return $this->json([
                'success' => false,
                'error' => 'Unauthorized. Invalid API key.'
            ], 401);
        }

        try {
            // Load all flights
            $listing = new Listing();
            $listing->setLimit((int)$request->query->get('limit', 20));
            $listing->setOffset((int)$request->query->get('offset', 0));

            $flights = $listing->load();
            $total = $listing->getTotalCount();

            // Get filters from query params
            $operatorName   = $request->query->get('operator_name');
            $minPrice       = $request->query->get('min_price');
            $maxPrice       = $request->query->get('max_price');
            $departureCity  = $request->query->get('departure_city');
            $arrivalCity    = $request->query->get('arrival_city');
            $statusFilter   = $request->query->get('status'); // confirmed / cancelled / pending

            $flightStatusMap = [
                true  => 'Confirmed',
                false => 'Cancelled',
                null  => 'Pending'
            ];

            $result = [];

            foreach ($flights as $flight) {
                $airline = $flight->getAirlineoperator();
                $route   = $flight->getFlightroutes();
                $maker   = $flight->getFlightmaker();

                // --- PHP Filtering ---
                if ($operatorName && stripos($airline?->getOperatorName() ?? '', $operatorName) === false) {
                    continue;
                }

                if ($departureCity && stripos($route?->getDepartureCity() ?? '', $departureCity) === false) {
                    continue;
                }

                if ($arrivalCity && stripos($route?->getArrivalCity() ?? '', $arrivalCity) === false) {
                    continue;
                }

                if ($minPrice && $flight->getPrice() < (float)$minPrice) {
                    continue;
                }

                if ($maxPrice && $flight->getPrice() > (float)$maxPrice) {
                    continue;
                }

                if ($statusFilter) {
                    $statusMap = ['confirmed' => true, 'cancelled' => false, 'pending' => null];
                    $status = $statusMap[strtolower($statusFilter)] ?? null;
                    if ($flight->getFlightstatus() !== $status) {
                        continue;
                    }
                }

                $result[] = [
                    'flight_id'        => $flight->getFlightID(),
                    'operator_name'    => $airline?->getOperatorName(),
                    'operator_logo'    => $airline?->getLogo()?->getFullPath(),
                    'maker_name'       => $maker?->getMakername(),
                    'maker_year'       => $maker?->getMakeryear()?->format('Y'),
                    'model_name'       => $maker?->getModelname(),
                    'departure_city'   => $route?->getDepartureCity(),
                    'arrival_city'     => $route?->getArrivalCity(),
                    'flight_duration'  => $route?->getFlightDuration(),
                    'price'            => $flight->getPrice(),
                    'seating_capacity' => $flight->getSeatingcapacity(),
                    'flight_status'    => $flightStatusMap[$flight->getFlightstatus()] ?? 'Pending',
                ];
            }

            return $this->json([
                'success' => true,
                'data' => $result,
                'pagination' => [
                    'total'    => $total,
                    'limit'    => (int)$request->query->get('limit', 20),
                    'offset'   => (int)$request->query->get('offset', 0),
                    'has_more' => (($request->query->get('offset', 0) + $request->query->get('limit', 20)) < $total)
                ]
            ]);
        } catch (\Throwable $e) {
            return $this->json([
                'success' => false,
                'error' => 'Failed to fetch flights: ' . $e->getMessage()
            ], 500);
        }
    }
}
