<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Controller;

use OCA\FlzRooms\AppInfo\Application;
use OCA\FlzRooms\Service\RoomDemoPackService;
use OCA\FlzRooms\Service\RoomAccessService;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IL10N;
use Psr\Log\LoggerInterface;

/** Zweck: Startet den Raum-Demo-Pack ausschließlich mit Admin- und CSRF-Schutz. */
final class DemoAdminController extends Controller {
    public function __construct(IRequest $request, private RoomAccessService $access, private RoomDemoPackService $demoPack, private LoggerInterface $logger, private ?IL10N $l10n = null) { parent::__construct(Application::APP_ID, $request); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    public function install(): JSONResponse {
        if (!$this->access->canManageAllBookings()) return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        try {
            return new JSONResponse(['result' => $this->demoPack->install(), 'active' => $this->demoPack->isActive()]);
        } catch (\Throwable $error) {
            $this->logger->error('Raum-Demo-Pack konnte nicht installiert werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_BAD_REQUEST);
        }
    }

    /** Räumt den Demo-Pack auf; serverseitiger Admin-Check plus ausdrückliche Bestätigung (confirm=true). */
    public function cleanup(bool $confirm = false): JSONResponse {
        if (!$this->access->canManageAllBookings()) return new JSONResponse(['error' => $this->t('Keine Berechtigung.')], Http::STATUS_FORBIDDEN);
        if (!$confirm) return new JSONResponse(['error' => $this->t('Die Bereinigung synthetischer Demodaten erfordert eine ausdrückliche Bestätigung.')], Http::STATUS_BAD_REQUEST);
        try {
            return new JSONResponse(['result' => $this->demoPack->cleanup(), 'active' => $this->demoPack->isActive()]);
        } catch (\Throwable $error) {
            $this->logger->error('Raum-Demo-Pack konnte nicht bereinigt werden.', ['exception' => $error]);
            return new JSONResponse(['error' => $this->t($error->getMessage())], Http::STATUS_BAD_REQUEST);
        }
    }
}
