<?php

namespace App\Controller;

use App\Model\DataObject\Flight;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TestFlightController extends AbstractController
{
    #[Route('/test-flight-id', name: 'test_flight_id', methods: ['GET'])]
    public function testFlightId(): Response
    {
        $results = [];
        
        try {
            // Test 1: Create Flight object without specifying FlightId
            $flight1 = new Flight();
            $results['test1'] = [
                'description' => 'Creating Flight without specifying FlightId',
                'flightId' => $flight1->getFlightId(),
                'success' => true
            ];

            // Test 2: Create Flight using the create method
            $flight2 = Flight::create([
                'Price' => 299.99,
                'SeatingCapacity' => 150
            ]);
            $results['test2'] = [
                'description' => 'Creating Flight using create() method',
                'flightId' => $flight2->getFlightId(),
                'success' => true
            ];

            // Test 3: Create Flight with custom FlightId
            $flight3 = Flight::create([
                'FlightId' => 'CUSTOM-12345',
                'Price' => 199.99,
                'SeatingCapacity' => 120
            ]);
            $results['test3'] = [
                'description' => 'Creating Flight with custom FlightId',
                'flightId' => $flight3->getFlightId(),
                'success' => true
            ];

            // Test 4: Test different ID generation strategies
            $flight4 = new Flight();
            $results['test4'] = [
                'description' => 'Testing different ID generation strategies',
                'uuidBasedId' => $flight4->getFlightId(),
                'customFormatId' => $flight4->generateCustomFlightId('AIR', 10),
                'sequentialId' => $flight4->generateSequentialFlightId(),
                'success' => true
            ];

            $results['overall_success'] = true;
            $results['message'] = 'All tests completed successfully!';

        } catch (\Exception $e) {
            $results['overall_success'] = false;
            $results['error'] = $e->getMessage();
        }

        return $this->render('test_flight.html.twig', [
            'results' => $results
        ]);
    }

    #[Route('/api/test-flight-id', name: 'api_test_flight_id', methods: ['GET'])]
    public function apiTestFlightId(): JsonResponse
    {
        $results = [];
        
        try {
            // Test 1: Create Flight object without specifying FlightId
            $flight1 = new Flight();
            $results['test1'] = [
                'description' => 'Creating Flight without specifying FlightId',
                'flightId' => $flight1->getFlightId(),
                'success' => true
            ];

            // Test 2: Create Flight using the create method
            $flight2 = Flight::create([
                'Price' => 299.99,
                'SeatingCapacity' => 150
            ]);
            $results['test2'] = [
                'description' => 'Creating Flight using create() method',
                'flightId' => $flight2->getFlightId(),
                'success' => true
            ];

            // Test 3: Create Flight with custom FlightId
            $flight3 = Flight::create([
                'FlightId' => 'CUSTOM-12345',
                'Price' => 199.99,
                'SeatingCapacity' => 120
            ]);
            $results['test3'] = [
                'description' => 'Creating Flight with custom FlightId',
                'flightId' => $flight3->getFlightId(),
                'success' => true
            ];

            // Test 4: Test different ID generation strategies
            $flight4 = new Flight();
            $results['test4'] = [
                'description' => 'Testing different ID generation strategies',
                'uuidBasedId' => $flight4->getFlightId(),
                'customFormatId' => $flight4->generateCustomFlightId('AIR', 10),
                'sequentialId' => $flight4->generateSequentialFlightId(),
                'success' => true
            ];

            $results['overall_success'] = true;
            $results['message'] = 'All tests completed successfully!';

        } catch (\Exception $e) {
            $results['overall_success'] = false;
            $results['error'] = $e->getMessage();
        }

        return new JsonResponse($results);
    }

    #[Route('/test-flight-save', name: 'test_flight_save', methods: ['POST'])]
    public function testFlightSave(Request $request): JsonResponse
    {
        try {
            $data = json_decode($request->getContent(), true);
            
            $flight = Flight::create([
                'Price' => $data['price'] ?? 299.99,
                'SeatingCapacity' => $data['seatingCapacity'] ?? 150
            ]);

            // Set parent and key for saving
            $flight->setParentId(1); // You may need to adjust this
            $flight->setKey('flight-' . time());
            
            // Save to database
            $flight->save();

            return new JsonResponse([
                'success' => true,
                'message' => 'Flight saved successfully!',
                'flightId' => $flight->getFlightId(),
                'objectId' => $flight->getId()
            ]);

        } catch (\Exception $e) {
            return new JsonResponse([
                'success' => false,
                'error' => $e->getMessage()
            ], 500);
        }
    }
}




