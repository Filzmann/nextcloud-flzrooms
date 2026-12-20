<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Command;

use OCA\FlzRooms\Service\RoomDemoPackService;
use OCP\IL10N;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Räumt den Raum-Demo-Pack vollständig wieder auf (Demo-Räume samt Buchungen und registrierte Demokonten). */
final class CleanupDemoCommand extends Command {
    public function __construct(private RoomDemoPackService $demoPack, private ?IL10N $l10n = null) { parent::__construct(); }

    /** Lokalisierung fachlicher Texte; im Test ohne IL10N identity. */
    private function t(string $text): string
    {
        return $this->l10n?->t($text) ?? $text;
    }
    protected function configure(): void { $this->setName('flzrooms:demo:cleanup')->setDescription($this->t('Entfernt die Demo-Räume samt Beispielbuchungen und das synthetische Demokonto vollständig wieder.')); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $output->writeln('<info>' . implode(', ', $result['rooms']) . ' ' . $this->t('wurden als Demoräume entfernt.') . '</info>');
        $output->writeln((string)$result['deletedUsers'] . ' ' . $this->t('Demokonten und') . ' ' . (string)$result['deletedGroups'] . ' ' . $this->t('Demogruppen entfernt.'));
        return self::SUCCESS;
    }
}
