<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Service;

use OCP\IL10N;
use OCP\IUser;

/** Nur Berechtigungen und statische UI-Texte für die OrgSuite-Vorschau. */
final class SuiteViewProvider
{
    public function __construct(
        private RoomAccessService $access,
        private IL10N $l10n,
    )
    {
    }

    /** @return array{visible:bool,sections:list<array{label:string,controls:list<string>}>,complete:bool} */
    public function __invoke(IUser $target, bool $includeControls): array
    {
        $visible = $this->access->canViewFor($target);
        $sections = [];
        if ($visible && $includeControls)
        {
            $sections[] = [
                'label' => $this->l10n->t('Raumkalender'),
                'controls' => $this->access->canCreateOwnBookingFor($target)
                    ? [$this->l10n->t('Raumbuchung anlegen')]
                    : [],
            ];
        }
        return ['visible' => $visible, 'sections' => $sections, 'complete' => !$visible];
    }
}
