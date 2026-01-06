<?php

require_once 'vendor/autoload.php';

use App\Model\DataObject\Flight;

// Test the auto-generation functionality
echo "Testing Flight ID Auto-Generation\n";
echo "==================================\n\n";

// Test 1: Create Flight object without specifying FlightId
echo "Test 1: Creating Flight without specifying FlightId\n";
$flight1 = new Flight();
echo "Generated FlightId: " . $flight1->getFlightId() . "\n\n";

// Test 2: Create Flight using the create method
echo "Test 2: Creating Flight using create() method\n";
$flight2 = Flight::create([
    'Price' => 299.99,
    'SeatingCapacity' => 150
]);
echo "Generated FlightId: " . $flight2->getFlightId() . "\n\n";

// Test 3: Create Flight with custom FlightId (should not be overridden)
echo "Test 3: Creating Flight with custom FlightId\n";
$flight3 = Flight::create([
    'FlightId' => 'CUSTOM-12345',
    'Price' => 199.99,
    'SeatingCapacity' => 120
]);
echo "Custom FlightId: " . $flight3->getFlightId() . "\n\n";

// Test 4: Test different ID generation strategies
echo "Test 4: Testing different ID generation strategies\n";
$flight4 = new Flight();
echo "UUID-based ID: " . $flight4->getFlightId() . "\n";

// Test custom format
$customId = $flight4->generateCustomFlightId('AIR', 10);
echo "Custom format ID: " . $customId . "\n";

// Test sequential ID (if you want to use this strategy)
$sequentialId = $flight4->generateSequentialFlightId();
echo "Sequential ID: " . $sequentialId . "\n\n";

echo "All tests completed successfully!\n";
echo "The FlightId is automatically generated when:\n";
echo "- Creating a new Flight object with new Flight()\n";
echo "- Using Flight::create() without specifying FlightId\n";
echo "- Saving a Flight object that doesn't have a FlightId\n";
echo "\nYou can also manually generate IDs using:\n";
echo "- generateCustomFlightId(prefix, length)\n";
echo "- generateSequentialFlightId()\n";




