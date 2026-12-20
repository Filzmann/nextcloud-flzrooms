<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Command;

use OCA\FlzRooms\Service\RoomDemoPackService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/** Zweck: Entfernt den sicheren Raum-Demo-Pack vollständig und idempotent wieder (Demokonten inklusive). */
final class CleanupDemoCommand extends Command {
    public function __construct(private RoomDemoPackService $demoPack) { parent::__construct(); }
    protected function configure(): void { $this->setName('flzrooms:demo:cleanup')->setDescription('Entfernt die synthetischen Raumplaner-Demodaten wieder.'); }
    protected function execute(InputInterface $input, OutputInterface $output): int {
        $result = $this->demoPack->cleanup();
        $accounts = $result['accounts'];
        $output->writeln("<info>{$result['deletedRooms']} Demo-Räume und {$result['deletedBookings']} Beispielbuchungen entfernt; {$accounts['deletedUsers']} Demokonten gelöscht.</info>");
        return self::SUCCESS;
    }
}
