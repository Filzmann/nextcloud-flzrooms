<?php

declare(strict_types=1);

namespace OCP\EventDispatcher {
    class Event {
        public function __construct() {}
    }
    interface IEventListener {
        public function handle(Event $event): void;
    }
}

namespace OCA\FlzRooms\Service {
    final class RoomDemoPackService {
        public ?bool $active = null;
        public function setActive(bool $active): void { $this->active = $active; }
    }
}

namespace {
    use OCA\FlzRooms\Listener\DemoContentStateChangedListener;
    use OCA\FlzRooms\Service\RoomDemoPackService;
    use OCA\FlzRooms\Vendor\Filzmann\Shared\Event\DemoContentStateChangedEvent;
    use OCP\EventDispatcher\Event;

    $assert = static function (bool $condition, string $message): void {
        if (!$condition) throw new RuntimeException($message);
    };

    $pack = new RoomDemoPackService();
    $listener = new DemoContentStateChangedListener($pack);

    $listener->handle(new DemoContentStateChangedEvent(true));
    $assert($pack->active === true, 'setActive(true) wird nicht an den Pack durchgereicht.');
    $listener->handle(new DemoContentStateChangedEvent(false));
    $assert($pack->active === false, 'setActive(false) wird nicht an den Pack durchgereicht.');
    $listener->handle(new Event());
    $assert($pack->active === false, 'Fremde Events dürfen den Demo-Status nicht ändern.');

    echo "Filzmann Rooms demo content state listener tests passed\n";
}
