<?php

declare(strict_types=1);

namespace OCA\FlzRooms\Privacy;

use OCA\FlzDataProtection\PublicApi\V2\RegisterRetentionExecutionProvidersEvent;
use OCP\AppFramework\IAppContainer;
use OCP\EventDispatcher\Event;
use OCP\EventDispatcher\IEventListener;

final class RoomRetentionExecutionProviderListener implements IEventListener {
    public function __construct(private IAppContainer $container){}
    public function handle(Event $event):void{if($event instanceof RegisterRetentionExecutionProvidersEvent)$event->register($this->container->get(RoomRetentionExecutionProvider::class));}
}
