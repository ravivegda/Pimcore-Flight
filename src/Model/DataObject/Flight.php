<?php

namespace App\Model\DataObject;

use Pimcore\Model\DataObject\Flight as BaseFlight;
use Pimcore\Model\DataObject\Exception\InheritanceParentNotFoundException;
use Pimcore\Model\DataObject\PreGetValueHookInterface;

/**
 * Custom Flight class with auto-generated FlightId
 */
class Flight extends BaseFlight
{
    /**
     * Auto-generate FlightId when object is created
     */
    public function __construct()
    {
        parent::__construct();
        
        // Generate FlightId if not already set
        if (empty($this->getFlightId())) {
            $this->setFlightId($this->generateFlightId());
        }
    }

    /**
     * Override the create method to ensure FlightId is generated
     * 
     * @param array $values
     * @return static
     */
    public static function create(array $values = []): static
    {
        $object = new static();
        
        // Generate FlightId if not provided in values
        if (!isset($values['FlightId']) || empty($values['FlightId'])) {
            $values['FlightId'] = $object->generateFlightId();
        }
        
        $object->setValues($values);
        return $object;
    }

    /**
     * Generate a unique Flight ID
     * 
     * @return string
     */
    private function generateFlightId(): string
    {
        // Strategy 1: UUID-based (recommended for uniqueness)
        if (function_exists('uuid_create')) {
            return 'FL-' . strtoupper(uuid_create(UUID_TYPE_RANDOM));
        }
        
        // Strategy 2: Timestamp + random (fallback)
        $timestamp = date('YmdHis');
        $random = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT);
        return 'FL-' . $timestamp . '-' . $random;
    }

    /**
     * Override preSave to ensure FlightId is set before saving
     */
    public function preSave()
    {
        parent::preSave();
        
        // Ensure FlightId is set before saving
        if (empty($this->getFlightId())) {
            $this->setFlightId($this->generateFlightId());
        }
    }

    /**
     * Alternative method to generate FlightId with custom format
     * 
     * @param string $prefix
     * @param int $length
     * @return string
     */
    public function generateCustomFlightId(string $prefix = 'FL', int $length = 8): string
    {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $flightId = $prefix . '-';
        
        for ($i = 0; $i < $length; $i++) {
            $flightId .= $characters[mt_rand(0, strlen($characters) - 1)];
        }
        
        return $flightId;
    }

    /**
     * Generate sequential FlightId (if you prefer sequential numbering)
     * 
     * @return string
     */
    public function generateSequentialFlightId(): string
    {
        // Get the next sequential number
        $listing = new \Pimcore\Model\DataObject\Flight\Listing();
        $listing->setOrderKey('FlightId');
        $listing->setOrder('DESC');
        $listing->setLimit(1);
        $lastFlight = $listing->load();
        
        $nextNumber = 1;
        if (!empty($lastFlight)) {
            $lastId = $lastFlight[0]->getFlightId();
            if (preg_match('/FL-(\d+)/', $lastId, $matches)) {
                $nextNumber = (int)$matches[1] + 1;
            }
        }
        
        return 'FL-' . str_pad($nextNumber, 6, '0', STR_PAD_LEFT);
    }
}




