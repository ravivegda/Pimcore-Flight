<?php

namespace App\EventListener;

use Pimcore\Model\DataObject;
use Pimcore\Model\DataObject\Folder;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Workflow\Event\CompletedEvent;
use Symfony\Component\Workflow\WorkflowEvents;

class FlightBookingEventListener implements EventSubscriberInterface
{
    public function onWorkflowTransitionCompleted(CompletedEvent $event): void
    {
        $object = $event->getSubject();

        // Only handle FlightBooking objects
        if (!$object instanceof DataObject\FlightBooking) {
            return;
        }

        $status = $event->getTransition()->getTos()[0] ?? null;

        $statusFolders = [
            'draft'     => '/FlightBooking/Draft',
            'review'    => '/FlightBooking/Pending',
            'approved'  => '/FlightBooking/Approved',
            'cancelled' => '/FlightBooking/Cancelled',
        ];

        if (!$status || !isset($statusFolders[$status])) {
            return;
        }

        $targetPath = $statusFolders[$status];
        $targetFolder = Folder::getByPath($targetPath);

        if (!$targetFolder) {
            $parent = Folder::getByPath(dirname($targetPath));
            if ($parent) {
                $targetFolder = Folder::create([
                    'key' => basename($targetPath),
                    'parentId' => $parent->getId(),
                ]);
            }
        }

        if ($targetFolder && $object->getParentId() !== $targetFolder->getId()) {
            $object->setParentId($targetFolder->getId());
            $object->save([
                'versionNote' => 'Moved by Workflow Transition',
                'disableEventDispatching' => true,
            ]);
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            WorkflowEvents::COMPLETED => 'onWorkflowTransitionCompleted',
        ];
    }
}
