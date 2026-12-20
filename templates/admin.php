<?php
\OCP\Util::addScript('flzrooms', 'shared/api-client');
\OCP\Util::addScript('flzrooms', 'shared/model');
\OCP\Util::addScript('flzrooms', 'shared/repository');
\OCP\Util::addScript('flzrooms', 'shared/ui');
\OCP\Util::addScript('flzrooms', 'components/organization-dashboard');
\OCP\Util::addScript('flzrooms', 'components/first-start');
\OCP\Util::addScript('flzrooms', 'models/room');
\OCP\Util::addScript('flzrooms', 'models/booking');
\OCP\Util::addScript('flzrooms', 'repositories/room-repository');
\OCP\Util::addScript('flzrooms', 'modules/room-workflow');
\OCP\Util::addScript('flzrooms', 'components/room-settings');
\OCP\Util::addScript('flzrooms', 'admin');
\OCP\Util::addStyle('flzrooms', 'organization-admin');
\OCP\Util::addStyle('flzrooms', 'style');
?>
<section id="flzrooms-admin" class="section flz-room-admin" aria-labelledby="flz-room-admin-heading">
    <h2 id="flz-room-admin-heading"><?php p($l->t('Filzmann Rooms')); ?></h2>
    <p><?php p($l->t('Die Karten können persönlich ein- und ausgeklappt sowie per Tastatur oder Drag-and-drop verschoben werden. Fachwerte werden dadurch nicht verändert.')); ?></p>
    <div id="flz-room-admin-notice" class="flz-room-notice" role="status" aria-live="polite" aria-atomic="true" hidden></div>
    <p class="orgs-feedback" data-dashboard-feedback role="status" aria-live="polite"></p>
    <section class="orgs-panel flz-room-first-start" id="flz-room-first-start" aria-labelledby="flz-room-first-start-heading" hidden>
        <header class="orgs-dashboard-header"><h3 id="flz-room-first-start-heading"><?php p($l->t('Erste Schritte')); ?></h3></header>
        <div class="flz-room-first-start-body">
            <p><?php p($l->t('Sobald mindestens ein Raum angelegt ist, ist der Raumplaner für die berechtigten Rollen nutzbar. Diese Karte verschwindet dann automatisch.')); ?></p>
            <ol>
                <li><?php p($l->t('Legen Sie im Formular der Karte „Räume“ einen ersten Raum an.')); ?> <button type="button" id="flz-room-first-start-button"><?php p($l->t('Zum Raumformular springen')); ?></button></li>
                <li><?php p($l->t('Lesen und eigene Buchungen verwalten sind standardmäßig allen Organigrammrollen erlaubt. Die Rechtezuordnung verwaltet die Datenschutzbeauftragte im Tab „Einstellungen“.')); ?></li>
                <li><?php p($l->t('Um alle Buchungen verwalten zu können, ist zusätzlich eine temporäre Admin-Freigabe von höchstens 24 Stunden erforderlich, die ebenfalls im Tab „Einstellungen“ erteilt wird.')); ?></li>
            </ol>
        </div>
    </section>
    <div class="orgs-dashboard-grid" data-dashboard-scope="main">
        <section class="orgs-panel orgs-dashboard-widget" data-dashboard-widget data-widget-id="rooms" aria-labelledby="flz-room-rooms-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-rooms-heading" data-dashboard-title><?php p($l->t('Räume')); ?></h3><div class="orgs-dashboard-actions"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Räume eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Räume per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Räume eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="true" aria-controls="flz-room-rooms-content" aria-label="<?php p($l->t('Räume ein- oder ausklappen')); ?>"><span aria-hidden="true">▾</span></button></div></header>
            <div id="flz-room-rooms-content" data-dashboard-content>
                <p><?php p($l->t('Beim Löschen eines Raums werden auch alle zugehörigen Buchungen gelöscht.')); ?></p>
                <div class="flz-room-table-wrap"><table class="flz-room-room-table"><caption><?php p($l->t('Vorhandene Räume')); ?></caption><thead><tr><th><?php p($l->t('Name')); ?></th><th><?php p($l->t('Beschreibung')); ?></th><th><?php p($l->t('Reihenfolge')); ?></th><th><?php p($l->t('Aktionen')); ?></th></tr></thead><tbody id="flz-room-admin-room-body"><tr><td colspan="4"><?php p($l->t('Räume werden geladen.')); ?></td></tr></tbody></table></div>
                <form id="flz-room-admin-room-form" class="flz-room-room-form"><label><?php p($l->t('Name ')); ?><input name="name" required maxlength="255"></label><label><?php p($l->t('Beschreibung ')); ?><input name="description" maxlength="500"></label><label><?php p($l->t('Reihenfolge ')); ?><input name="sortOrder" type="number" min="0" value="0"></label><button type="submit" class="primary"><?php p($l->t('Raum anlegen')); ?></button></form>
            </div>
        </section>
        <section class="orgs-panel orgs-dashboard-widget" data-dashboard-widget data-widget-id="demo" aria-labelledby="flz-room-demo-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-demo-heading" data-dashboard-title><?php p($l->t('Demo-Pack')); ?></h3><div class="orgs-dashboard-actions"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Demo-Pack eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Demo-Pack per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Demo-Pack eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="true" aria-controls="flz-room-demo-content" aria-label="<?php p($l->t('Demo-Pack ein- oder ausklappen')); ?>"><span aria-hidden="true">▾</span></button></div></header>
            <div id="flz-room-demo-content" data-dashboard-content>
                <p><?php p($l->t('Das Pack legt neutrale Räume und Beispielbuchungen unter einem synthetischen lokalen Demokonto an. Es wird nicht automatisch installiert und importiert keine Bestandsdaten.')); ?></p>
                <p id="flz-room-demo-notice" class="flz-room-notice" role="status" aria-live="polite" hidden></p>
                <p id="flz-room-demo-status" class="flz-room-demo-status"></p>
                <label class="flz-room-demo-confirm"><input id="flz-room-demo-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
                <button id="flz-room-demo-install" type="button" class="primary" disabled><?php p($l->t('Raum-Demo-Pack installieren')); ?></button>
                <label class="flz-room-demo-cleanup-confirm"><input id="flz-room-demo-cleanup-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Entfernung aller synthetischen Demodaten.')); ?></label>
                <button id="flz-room-demo-cleanup" type="button" disabled><?php p($l->t('Raum-Demo-Pack entfernen')); ?></button>
            </div>
        </section>
        <section class="orgs-panel orgs-dashboard-widget" data-dashboard-widget data-widget-id="vendor" aria-labelledby="flz-room-vendor-info-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-vendor-info-heading" data-dashboard-title><?php p($l->t('Filzmann Software')); ?></h3><div class="orgs-dashboard-actions"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Filzmann Software eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Filzmann Software per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Filzmann Software eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="false" aria-controls="flz-room-vendor-info-content" aria-label="<?php p($l->t('Filzmann Software ein- oder ausklappen')); ?>"><span aria-hidden="true">▸</span></button></div></header>
            <div id="flz-room-vendor-info-content" data-dashboard-content hidden>
                <p><?php p($l->t('Offene Nextcloud-Apps, Dienstleistungen und Unterstützung über unsere Website.')); ?></p>
                <p><a href="https://simonbeyer.de/filzmann/" target="_blank" rel="noopener"><?php p($l->t('Mehr erfahren')); ?></a></p>
            </div>
        </section>
    </div>
</section>
