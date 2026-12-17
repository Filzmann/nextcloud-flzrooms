<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Notification;

use DateTimeImmutable;
use OCA\FlzRooms\AppInfo\AppId;
use OCA\FlzRooms\Service\OrganizationCalendarContextService;
use OCP\IURLGenerator;
use OCP\Notification\INotification;
use OCP\Notification\INotifier;
use OCP\Notification\UnknownNotificationException;

/** Renders only the minimized room/time/reason snapshot stored in the native notification. */
final class Notifier implements INotifier
{
    public function __construct(
        private OrganizationCalendarContextService $calendarContext,
        private IURLGenerator $urls,
    )
    {
    }

    public function getID(): string {
        return AppId::VALUE;
    }

    public function getName(): string {
        return 'Filzmann Rooms';
    }

    public function prepare(INotification $notification, string $languageCode): INotification
    {
        if ($notification->getApp() !== AppId::VALUE || $notification->getSubject() !== 'foreign_booking_intervention') {
            throw new UnknownNotificationException('Unbekannte Filzmann Rooms-Benachrichtigung.');
        }
        $parameters = $notification->getSubjectParameters();
        $old = $this->slot((string)$parameters['oldRoom'], (string)$parameters['oldStartsAt'], (string)$parameters['oldEndsAt']);
        $reason = (string)$parameters['reason'];
        if (($parameters['action'] ?? '') === 'delete') {
            $message = sprintf('Ihre Raumbuchung %s wurde durch eine berechtigte Stelle gelöscht. Begründung: %s', $old, $reason);
        } else {
            $new = $this->slot((string)$parameters['newRoom'], (string)$parameters['newStartsAt'], (string)$parameters['newEndsAt']);
            $message = sprintf('Ihre Raumbuchung wurde durch eine berechtigte Stelle von %s auf %s geändert. Begründung: %s', $old, $new, $reason);
        }
        return $notification
            ->setParsedSubject($message)
            ->setLink($this->urls->linkToRouteAbsolute('flzrooms.page.index'));
    }

    private function slot(string $room, string $startsAt, string $endsAt): string {
        $start = new DateTimeImmutable($startsAt);
        $end = new DateTimeImmutable($endsAt);
        $timezone = $this->calendarContext->timezone();
        $start = $start->setTimezone($timezone);
        $end = $end->setTimezone($timezone);
        return sprintf('%s am %s von %s bis %s Uhr', $room, $start->format('d.m.Y'), $start->format('H:i'), $end->format('H:i'));
    }
}
