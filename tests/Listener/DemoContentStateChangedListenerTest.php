<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    if (!class_exists(Event::class, false)) {
        class Event {}
    }
    if (!interface_exists(IEventListener::class)) {
        interface IEventListener { public function handle(Event $event): void; }
    }
}

namespace OCA\FlzRooms\Service {
    if (!class_exists(RoomDemoPackService::class, false)) {
        class RoomDemoPackService {
            /** @var list<bool> */
            public array $activeCalls = [];
            public function setActive(bool $active): void { $this->activeCalls[] = $active; }
        }
    }
}

namespace {
    require_once dirname(__DIR__) . '/bootstrap.php';

    use OCA\FlzRooms\Listener\DemoContentStateChangedListener;
    use OCA\FlzRooms\Service\RoomDemoPackService;
    use OCA\FlzRooms\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    $pack = new RoomDemoPackService();
    $listener = new DemoContentStateChangedListener($pack);

    $listener->handle(new DemoContentStateChangedEvent(true));
    $listener->handle(new DemoContentStateChangedEvent(false));
    if ($pack->activeCalls !== [true, false]) {
        throw new RuntimeException('Der Listener muss den Event-Zielzustand auf setActive() abbilden.');
    }

    $listener->handle(new Event());
    if ($pack->activeCalls !== [true, false]) {
        throw new RuntimeException('Fremde Events duerfen den Demo-Status nicht veraendern.');
    }

    echo 'Filzmann Rooms demo content state listener tests passed' . PHP_EOL;
}
