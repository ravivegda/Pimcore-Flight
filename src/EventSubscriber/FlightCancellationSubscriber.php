<?php
// src/EventSubscriber/FlightCancellationSubscriber.php

namespace App\EventSubscriber;

use Pimcore\Event\Model\DataObjectEvent;
use Pimcore\Event\DataObjectEvents;
use Pimcore\Model\DataObject\FlightInfo;
use Pimcore\Model\DataObject\Folder;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FlightCancellationSubscriber implements EventSubscriberInterface
{
    private LoggerInterface $logger;

    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

    public static function getSubscribedEvents(): array
    {
        return [
            DataObjectEvents::POST_UPDATE => 'onFlightStatusChanged',
            DataObjectEvents::POST_ADD => 'onFlightAdded',
        ];
    }

    public function onFlightStatusChanged(DataObjectEvent $event): void
    {
        $object = $event->getObject();
        
        if (!$object instanceof FlightInfo) {
            return;
        }

        // Log to see what's happening
        $this->logger->info('Flight status event triggered', [
            'flightId' => $object->getFlightID(),
            'objectId' => $object->getId(),
            'flightStatus' => $object->getFlightstatus(),
            'statusType' => gettype($object->getFlightstatus())
        ]);

        // Check if it's cancelled
        $isCancelled = false;
        $status = $object->getFlightstatus();
        
        if (is_string($status) && strtolower($status) === 'cancelled') {
            $isCancelled = true;
        } elseif (is_bool($status) && $status === false) {
            $isCancelled = true;
        }

        if (!$isCancelled) {
            $this->logger->info('Flight is not cancelled, skipping', [
                'flightId' => $object->getFlightID(),
                'status' => $status
            ]);
            return;
        }

        // Check if already in cancelled folder
        $currentPath = $object->getParent()->getFullPath();
        if (strpos($currentPath, '/Flight/Cancelled/') !== false) {
            $this->logger->info('Flight already in cancelled folder', [
                'flightId' => $object->getFlightID(),
                'currentPath' => $currentPath
            ]);
            return;
        }

        try {
            $this->moveToCancelledFolder($object);
        } catch (\Exception $e) {
            $this->logger->error('Failed to move cancelled flight: ' . $e->getMessage(), [
                'flightId' => $object->getFlightID(),
                'objectId' => $object->getId(),
                'flightStatus' => $object->getFlightstatus(),
                'exception' => $e
            ]);
        }
    }

    public function onFlightAdded(DataObjectEvent $event): void
    {
        $this->onFlightStatusChanged($event); // Reuse the same logic
    }

    private function moveToCancelledFolder(FlightInfo $flight): void
    {
        // Get or create the cancelled folder under existing Flight parent
        $cancelledFolder = $this->getCancelledFolder();
        
        // Create flight-specific folder using FlightID
        $flightFolder = $this->getOrCreateFlightFolder($cancelledFolder, $flight);
        
        // Get original data
        $originalPath = $flight->getFullPath();
        $flightId = $flight->getFlightID();
        $objectId = $flight->getId();
        
        // Move the flight
        $flight->setParent($flightFolder);
        $flight->save();
        
        $this->logger->info('Flight moved to cancelled folder', [
            'flightId' => $flightId,
            'objectId' => $objectId,
            'originalPath' => $originalPath,
            'newPath' => $flight->getFullPath()
        ]);
    }

    private function getCancelledFolder(): Folder
    {
        // Get existing Flight folder
        $flightParentFolder = Folder::getByPath('/Flight');
        
        if (!$flightParentFolder) {
            throw new \Exception('Flight parent folder not found at /Flight');
        }
        
        // Create Cancelled folder under it
        $folderPath = '/Flight/Cancelled';
        $folder = Folder::getByPath($folderPath);
        
        if (!$folder) {
            $folder = new Folder();
            $folder->setKey('Cancelled');
            $folder->setParent($flightParentFolder);
            $folder->save();
            
            $this->logger->info('Created Cancelled folder', [
                'path' => $folder->getFullPath()
            ]);
        }
        
        return $folder;
    }

    private function getOrCreateFlightFolder(Folder $parentFolder, FlightInfo $flight): Folder
    {
        $flightId = $flight->getFlightID();
        $folderKey = $flightId ?: (string)$flight->getId();
        
        $existingFolder = Folder::getByPath($parentFolder->getFullPath() . '/' . $folderKey);
        
        if ($existingFolder) {
            return $existingFolder;
        }
        
        $flightFolder = new Folder();
        $flightFolder->setKey($folderKey);
        $flightFolder->setParent($parentFolder);
        $flightFolder->save();
        
        $this->logger->info('Created flight-specific folder', [
            'flightId' => $flightId,
            'objectId' => $flight->getId(),
            'folderPath' => $flightFolder->getFullPath()
        ]);
        
        return $flightFolder;
    }
}
