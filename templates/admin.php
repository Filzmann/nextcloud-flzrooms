<?php
if (!($_['isNativeAdmin'] ?? false))
{
    return;
}

\OCP\Util::addScript('flzrooms', 'shared/api-client');
\OCP\Util::addScript('flzrooms', 'shared/model');
\OCP\Util::addScript('flzrooms', 'shared/repository');
\OCP\Util::addScript('flzrooms', 'shared/ui');
\OCP\Util::addScript('flzrooms', 'shared/components');
\OCP\Util::addScript('flzrooms', 'components/organization-dashboard');
\OCP\Util::addScript('flzrooms', 'components/first-start');
\OCP\Util::addScript('flzrooms', 'models/room');
\OCP\Util::addScript('flzrooms', 'models/booking');
\OCP\Util::addScript('flzrooms', 'repositories/room-repository');
\OCP\Util::addScript('flzrooms', 'modules/room-workflow');
\OCP\Util::addScript('flzrooms', 'components/room-settings');
\OCP\Util::addScript('flzrooms', 'admin');
if ($_['canConfigurePermissions'] ?? false)
{
    \OCP\Util::addScript('flzrooms', 'permission-settings');
}
if ($_['canConfigureRetention'] ?? false)
{
    \OCP\Util::addScript('flzrooms', 'retention-policy');
}
if ($_['canManageAdminAccess'] ?? false)
{
    \OCP\Util::addScript('flzrooms', 'shared/overlay');
    \OCP\Util::addScript('flzrooms', 'admin-access');
}
\OCP\Util::addStyle('flzrooms', 'organization-admin');
\OCP\Util::addStyle('flzrooms', 'style');
?>
<section id="flzrooms-admin" class="section flz-room-admin" aria-labelledby="flz-room-admin-heading">
    <h2 id="flz-room-admin-heading"><?php p($l->t('Filzmann Rooms')); ?></h2>
    <p><?php p($l->t('Die Karten können persönlich ein- und ausgeklappt sowie per Tastatur oder Drag-and-drop verschoben werden. Fachwerte werden dadurch nicht verändert.')); ?></p>
    <div id="flz-room-admin-notice" class="flz-room-notice" role="status" aria-live="polite" aria-atomic="true" hidden></div>
    <p class="orgs-feedback" data-dashboard-feedback role="status" aria-live="polite"></p>
    <section class="orgs-panel flz-box flz-room-first-start" id="flz-room-first-start" aria-labelledby="flz-room-first-start-heading" hidden>
        <header class="orgs-dashboard-header"><h3 id="flz-room-first-start-heading"><?php p($l->t('Erste Schritte')); ?></h3></header>
        <div class="flz-room-first-start-body">
            <p><?php p($l->t('Sobald mindestens ein Raum angelegt ist, ist der Raumplaner für die berechtigten Rollen nutzbar. Diese Karte verschwindet dann automatisch.')); ?></p>
            <ol>
                <li><?php p($l->t('Legen Sie im Formular der Karte „Räume“ einen ersten Raum an.')); ?> <button type="button" id="flz-room-first-start-button"><?php p($l->t('Zum Raumformular springen')); ?></button></li>
                <li><?php p($l->t('Die Rechtezuordnung verwalten Nextcloud-Admins mit Datenschutzrolle in diesem Bereich.')); ?></li>
                <li><?php p($l->t('Für die Verwaltung aller Buchungen ist eine Freigabe von höchstens 24 Stunden erforderlich.')); ?></li>
            </ol>
        </div>
    </section>
    <div class="orgs-dashboard-grid" data-dashboard-scope="main">
        <section class="orgs-panel flz-box orgs-dashboard-widget" data-dashboard-widget data-widget-id="rooms" aria-labelledby="flz-room-rooms-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-rooms-heading" data-dashboard-title><?php p($l->t('Räume')); ?></h3><div class="orgs-dashboard-actions flz-buttonset"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Räume eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Räume per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Räume eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="true" aria-controls="flz-room-rooms-content" aria-label="<?php p($l->t('Räume ein- oder ausklappen')); ?>"><span aria-hidden="true">▾</span></button></div></header>
            <div id="flz-room-rooms-content" data-dashboard-content>
                <p><?php p($l->t('Beim Löschen eines Raums werden auch alle zugehörigen Buchungen gelöscht.')); ?></p>
                <div class="flz-room-table-wrap flz-table-wrap"><table class="flz-room-room-table flz-table"><caption><?php p($l->t('Vorhandene Räume')); ?></caption><thead><tr><th><?php p($l->t('Name')); ?></th><th><?php p($l->t('Beschreibung')); ?></th><th><?php p($l->t('Reihenfolge')); ?></th><th><?php p($l->t('Aktionen')); ?></th></tr></thead><tbody id="flz-room-admin-room-body"><tr><td colspan="4"><?php p($l->t('Räume werden geladen.')); ?></td></tr></tbody></table></div>
                <form id="flz-room-admin-room-form" class="flz-room-room-form"><label><?php p($l->t('Name ')); ?><input name="name" required maxlength="255"></label><label><?php p($l->t('Beschreibung ')); ?><input name="description" maxlength="500"></label><label><?php p($l->t('Reihenfolge ')); ?><input name="sortOrder" type="number" min="0" value="0"></label><button type="submit" class="primary"><?php p($l->t('Raum anlegen')); ?></button></form>
                <?php if ($_['canConfigurePermissions'] ?? false): ?>
                    <section id="flz-room-permission-settings" class="flz-room-admin-access" aria-labelledby="flz-room-permission-settings-heading">
                        <h4 id="flz-room-permission-settings-heading"><?php p($l->t('Berechtigungen nach Organigrammrolle')); ?></h4>
                        <p><?php p($l->t('Rollen stammen ausschließlich aus dem Organigramm. Die Berechtigungsmatrix zeigt Berechtigungen als Zeilen und Organigrammrollen als Spalten. Die Auswahl erteilt einzelne Raumplaner-Rechte. Die Gruppenmitgliedschaften bleiben gleich. AS und ASN bleiben unabhängig von der Matrix ausgeschlossen.')); ?></p>
                        <form id="flz-room-permission-settings-form">
                            <div class="flz-room-table-wrap flz-table-wrap"><table class="flz-room-matrix flz-table">
                                <caption><?php p($l->t('Berechtigungsmatrix')); ?></caption>
                                <thead data-permission-matrix-head><tr><th scope="col"><?php p($l->t('Berechtigung')); ?></th></tr></thead>
                                <tbody data-permission-matrix-body><tr><td colspan="1"><?php p($l->t('Berechtigungen werden geladen.')); ?></td></tr></tbody>
                            </table></div>
                            <button type="submit" class="primary"><?php p($l->t('Berechtigungen speichern')); ?></button>
                        </form>
                        <p><?php p($l->t('Eingriffsaudit, Rechteverwaltung, Aufbewahrung und Adminfreigaben erfordern die Datenschutzrolle. Für Vollzugriff auf alle Buchungen benötigen Nextcloud-Admins eine aktive Freigabe.')); ?></p>
                        <p id="flz-room-permission-settings-status" role="status" aria-live="polite"></p>
                    </section>
                <?php endif; ?>
                <?php if ($_['canConfigureRetention'] ?? false): ?>
                    <section id="flz-room-retention-policy" class="flz-room-admin-access" aria-labelledby="flz-room-retention-policy-heading">
                        <h4 id="flz-room-retention-policy-heading"><?php p($l->t('Aufbewahrungsprüfung')); ?></h4>
                        <p><?php p($l->t('Standard sind ein Jahr ab Buchungsende und sechs Monate ab tatsächlichem Ende einer Adminfreigabe. Die automatische Löschung dieser Daten wird getrennt im Datenschutz-Center technisch aktiviert.')); ?></p>
                        <form id="flz-room-retention-policy-form">
                            <label><?php p($l->t('Kalenderfrist')); ?> <input name="durationPeriod" value="P1Y" pattern="P[1-9][0-9]*[YMD]" required aria-describedby="flz-room-retention-period-hint"></label>
                            <small id="flz-room-retention-period-hint"><?php p($l->t('ISO-8601, zum Beispiel P1Y, P6M oder P180D.')); ?></small>
                            <label><?php p($l->t('Adminfreigabehistorie')); ?> <input name="adminHistoryDurationPeriod" value="P6M" pattern="P[1-9][0-9]*[YMD]" required aria-describedby="flz-room-admin-history-retention-period-hint"></label>
                            <small id="flz-room-admin-history-retention-period-hint"><?php p($l->t('Standardmäßig sechs Monate ab dem tatsächlichen Ende der Freigabe.')); ?></small>
                            <label><?php p($l->t('Eingriffsaudit')); ?> <input name="interventionAuditDurationPeriod" value="P1Y" pattern="P[1-9][0-9]*[YD]" required aria-describedby="flz-room-intervention-audit-retention-hint flz-room-intervention-retention-warning"></label>
                            <small id="flz-room-intervention-audit-retention-hint"><?php p($l->t('30 bis 1095 ganze Tage (zum Beispiel P90D) oder ein bis drei Kalenderjahre (P1Y bis P3Y) ab dem Eingriff.')); ?></small>
                            <label><?php p($l->t('Dauerhaft fehlgeschlagene Benachrichtigungen')); ?> <input name="failedNotificationDurationPeriod" value="P30D" pattern="P[1-9][0-9]*D" required aria-describedby="flz-room-failed-notification-retention-hint flz-room-intervention-retention-warning"></label>
                            <small id="flz-room-failed-notification-retention-hint"><?php p($l->t('Ein bis 365 ganze Tage, zum Beispiel P7D, ab dem dauerhaften Zustellfehler. Erfolgreiche Zustellungen werden sofort gelöscht.')); ?></small>
                            <p id="flz-room-intervention-retention-warning"><strong><?php p($l->t('Diese beiden Fristen gelten auch für vorhandene Eingriffsaudits und Fehlernachweise.')); ?></strong> <?php p($l->t('Eine Verkürzung kann beim nächsten Hintergrundlauf zur früheren vollständigen Löschung führen.')); ?></p>
                            <input name="expectedRevision" type="hidden" value="0">
                            <button type="submit" class="primary"><?php p($l->t('Frist als neue Version speichern')); ?></button>
                            <button type="button" data-retention-review><?php p($l->t('Jährliche Prüfung protokollieren')); ?></button>
                        </form>
                        <p id="flz-room-retention-policy-status" role="status" aria-live="polite"></p>
                    </section>
                <?php endif; ?>
            </div>
        </section>
        <section class="orgs-panel flz-box orgs-dashboard-widget" data-dashboard-widget data-widget-id="demo" aria-labelledby="flz-room-demo-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-demo-heading" data-dashboard-title><?php p($l->t('Demo-Pack')); ?></h3><div class="orgs-dashboard-actions flz-buttonset"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Demo-Pack eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Demo-Pack per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Demo-Pack eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="true" aria-controls="flz-room-demo-content" aria-label="<?php p($l->t('Demo-Pack ein- oder ausklappen')); ?>"><span aria-hidden="true">▾</span></button></div></header>
            <div id="flz-room-demo-content" data-dashboard-content>
                <p><?php p($l->t('Das Pack legt neutrale Räume und Beispielbuchungen unter einem synthetischen lokalen Demokonto an. Es wird nicht automatisch installiert und importiert keine Bestandsdaten.')); ?></p>
                <p id="flz-room-demo-notice" class="flz-room-notice" role="status" aria-live="polite" hidden></p>
                <p id="flz-room-demo-status" role="status" aria-live="polite"><?php p(($_['demoContentActive'] ?? false) ? $l->t('Demo-Content ist aktiv.') : $l->t('Demo-Content ist inaktiv.')); ?></p>
                <label class="flz-room-demo-confirm"><input id="flz-room-demo-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Installation synthetischer Demodaten.')); ?></label>
                <button id="flz-room-demo-install" type="button" class="primary" disabled><?php p($l->t('Raum-Demo-Pack installieren')); ?></button>
                <label class="flz-room-demo-confirm"><input id="flz-room-demo-cleanup-confirm" type="checkbox"><?php p($l->t(' Ich bestätige die Entfernung der synthetischen Demodaten.')); ?></label>
                <button id="flz-room-demo-cleanup" type="button" disabled><?php p($l->t('Raum-Demo-Pack entfernen')); ?></button>
            </div>
        </section>
        <section class="orgs-panel flz-box orgs-dashboard-widget" data-dashboard-widget data-widget-id="vendor" aria-labelledby="flz-room-vendor-info-heading">
            <header class="orgs-dashboard-header"><h3 id="flz-room-vendor-info-heading" data-dashboard-title><?php p($l->t('Filzmann Software')); ?></h3><div class="orgs-dashboard-actions flz-buttonset"><button type="button" data-dashboard-move="-1" aria-label="<?php p($l->t('Filzmann Software eine Position zurück verschieben')); ?>">↑</button><button type="button" data-dashboard-handle draggable="true" aria-label="<?php p($l->t('Filzmann Software per Drag-and-drop verschieben')); ?>">⠿</button><button type="button" data-dashboard-move="1" aria-label="<?php p($l->t('Filzmann Software eine Position weiter verschieben')); ?>">↓</button><button type="button" data-dashboard-toggle aria-expanded="false" aria-controls="flz-room-vendor-info-content" aria-label="<?php p($l->t('Filzmann Software ein- oder ausklappen')); ?>"><span aria-hidden="true">▸</span></button></div></header>
            <div id="flz-room-vendor-info-content" data-dashboard-content hidden>
                <p><?php p($l->t('Offene Nextcloud-Apps, Dienstleistungen und Unterstützung über unsere Website.')); ?></p>
                <p><a href="https://simonbeyer.de/filzmann/" target="_blank" rel="noopener"><?php p($l->t('Mehr erfahren')); ?></a></p>
            </div>
        </section>
    </div>
    <?php if ($_['canManageAdminAccess'] ?? false): ?>
        <button type="button" id="flz-room-open-admin-access" class="button" data-open-admin-access aria-haspopup="dialog" aria-expanded="false" aria-controls="flz-room-admin-access-overlay">
            <?php p($l->t('Zeitlich begrenzten Admin-Vollzugriff verwalten')); ?>
        </button>
        <div id="flz-room-admin-access-overlay" class="flz-shared-overlay" hidden>
            <div class="flz-shared-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="flz-room-admin-access-overlay-title">
                <div class="flz-shared-overlay__head">
                    <h2 id="flz-room-admin-access-overlay-title"><?php p($l->t('Zeitlich begrenzter Admin-Vollzugriff')); ?></h2>
                    <button type="button" id="flz-room-admin-access-overlay-close" class="flz-icon-btn flz-room-icon-button" aria-label="<?php p($l->t('Schließen')); ?>" title="<?php p($l->t('Schließen')); ?>"><span class="icon icon-close" aria-hidden="true"></span></button>
                </div>
                <div class="flz-shared-overlay__content">
                    <section id="flz-room-full-access" class="flz-room-admin-access" aria-labelledby="flz-room-full-access-heading">
                        <h3 id="flz-room-full-access-heading"><?php p($l->t('Freigabesteuerung')); ?></h3>
                        <p><?php p($l->t('Mitglieder der Gruppe „Datenschutzbeauftragte“ können den fachlichen Vollzugriff für ein aktuelles Nextcloud-Administrationskonto erteilen oder widerrufen. Maximal 24 Stunden sind zulässig.')); ?></p>
                        <form id="flz-room-full-access-form">
                            <label><?php p($l->t('Admin-Benutzerkennung')); ?> <input name="targetUid" required maxlength="64" autocomplete="off"></label>
                            <label><?php p($l->t('Dauer')); ?>
                                <select name="durationMinutes" required>
                                    <option value="60"><?php p($l->t('1 Stunde')); ?></option>
                                    <option value="240"><?php p($l->t('4 Stunden')); ?></option>
                                    <option value="480"><?php p($l->t('8 Stunden')); ?></option>
                                    <option value="1440"><?php p($l->t('24 Stunden')); ?></option>
                                </select>
                            </label>
                            <label><input id="flz-room-full-access-enabled" name="enabled" type="checkbox" required> <?php p($l->t('Vollzugriff für diesen Zeitraum aktivieren')); ?></label>
                            <button type="submit" class="primary"><?php p($l->t('Freigabe aktivieren')); ?></button>
                        </form>
                        <p id="flz-room-full-access-status" role="status" aria-live="polite"></p>
                        <div class="flz-room-table-wrap flz-table-wrap"><table class="flz-table">
                            <caption><?php p($l->t('Protokollierte Admin-Vollzugriffszeiträume')); ?></caption>
                            <thead><tr><th><?php p($l->t('Ziel-Admin')); ?></th><th><?php p($l->t('Freigegeben von')); ?></th><th><?php p($l->t('Von')); ?></th><th><?php p($l->t('Geplant bis')); ?></th><th><?php p($l->t('Tatsächlich bis / Status')); ?></th><th><?php p($l->t('Aktion')); ?></th></tr></thead>
                            <tbody id="flz-room-full-access-history"><tr><td colspan="6"><?php p($l->t('Freigaben werden geladen.')); ?></td></tr></tbody>
                        </table></div>
                    </section>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
