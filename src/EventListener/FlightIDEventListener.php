<?php

namespace App\EventListener;

use Pimcore\Event\Model\DataObjectEvent;
use Pimcore\Model\DataObject\FlightInfo;
use Pimcore\Model\DataObject\FlightInfo\Listing;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class FlightIDEventListener implements EventSubscriberInterface
{
    public function __construct(private LoggerInterface $logger) {}

    public static function getSubscribedEvents(): array
    {
        return [
            'pimcore.dataobject.preAdd' => 'onPreAdd', 
        ];
    }

    public function onPreAdd(DataObjectEvent $event): void
    {
        $object = $event->getObject();
        if (!$object instanceof FlightInfo) {
            return;
        }

        if (!empty($object->getFlightId())) {
            return; 
        }

        $listing = new Listing();
        $listing->setOrderKey('FlightId');
        $listing->setOrder('DESC');
        $listing->setLimit(1);

        $lastFlight = $listing->current();
        $nextNumber = 1;

        if ($lastFlight) {
            $lastId = $lastFlight->getFlightId();
            if (preg_match('/FLIGHT-(\d+)/', (string)$lastId, $m)) {
                $nextNumber = (int)$m[1] + 1;
            }
        }

        $newId = sprintf('FLIGHT-%04d', $nextNumber);
        $object->setFlightId($newId);

        $this->logger->info("Generated new Flight ID: {$newId}");
    }
}
