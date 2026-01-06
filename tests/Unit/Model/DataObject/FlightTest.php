<?php

namespace App\Tests\Unit\Model\DataObject;

use App\Model\DataObject\Flight;
use PHPUnit\Framework\TestCase;

class FlightTest extends TestCase
{
    public function testFlightIdAutoGeneration()
    {
        $flight = new Flight();
        
        $this->assertNotNull($flight->getFlightId());
        $this->assertStringStartsWith('FL-', $flight->getFlightId());
        $this->assertGreaterThan(3, strlen($flight->getFlightId()));
    }

    public function testCreateMethodAutoGeneration()
    {
        $flight = Flight::create([
            'Price' => 299.99,
            'SeatingCapacity' => 150
        ]);
        
        $this->assertNotNull($flight->getFlightId());
        $this->assertStringStartsWith('FL-', $flight->getFlightId());
    }

    public function testCustomFlightIdNotOverridden()
    {
        $customId = 'CUSTOM-12345';
        $flight = Flight::create([
            'FlightId' => $customId,
            'Price' => 199.99
        ]);
        
        $this->assertEquals($customId, $flight->getFlightId());
    }

    public function testGenerateCustomFlightId()
    {
        $flight = new Flight();
        
        $customId = $flight->generateCustomFlightId('AIR', 8);
        
        $this->assertStringStartsWith('AIR-', $customId);
        $this->assertEquals(12, strlen($customId)); // AIR- + 8 characters
    }

    public function testGenerateSequentialFlightId()
    {
        $flight = new Flight();
        
        $sequentialId = $flight->generateSequentialFlightId();
        
        $this->assertStringStartsWith('FL-', $sequentialId);
        $this->assertMatchesRegularExpression('/^FL-\d{6}$/', $sequentialId);
    }

    public function testMultipleFlightsHaveDifferentIds()
    {
        $flight1 = new Flight();
        $flight2 = new Flight();
        $flight3 = new Flight();
        
        $this->assertNotEquals($flight1->getFlightId(), $flight2->getFlightId());
        $this->assertNotEquals($flight1->getFlightId(), $flight3->getFlightId());
        $this->assertNotEquals($flight2->getFlightId(), $flight3->getFlightId());
    }

    public function testFlightIdFormat()
    {
        $flight = new Flight();
        $flightId = $flight->getFlightId();
        
        // Should start with FL-
        $this->assertStringStartsWith('FL-', $flightId);
        
        // Should have more than just the prefix
        $this->assertGreaterThan(3, strlen($flightId));
        
        // Should not contain spaces
        $this->assertStringNotContainsString(' ', $flightId);
    }

    public function testCustomFormatWithDifferentPrefixes()
    {
        $flight = new Flight();
        
        $airId = $flight->generateCustomFlightId('AIR', 6);
        $jetId = $flight->generateCustomFlightId('JET', 10);
        $flyId = $flight->generateCustomFlightId('FLY', 4);
        
        $this->assertStringStartsWith('AIR-', $airId);
        $this->assertStringStartsWith('JET-', $jetId);
        $this->assertStringStartsWith('FLY-', $flyId);
        
        $this->assertEquals(10, strlen($airId)); // AIR- + 6
        $this->assertEquals(14, strlen($jetId)); // JET- + 10
        $this->assertEquals(8, strlen($flyId));  // FLY- + 4
    }
}




