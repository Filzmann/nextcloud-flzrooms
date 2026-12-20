<?php
// Admin-Access-Overlay als shared UI-Element (flz_shared php-runtime, ADR 0004).
// Sichtbare Texte bleiben app-spezifisch und laufen ueber $l->t().
$warningHtml = '<p><strong>' . htmlspecialchars($l->t('Kein fachlicher Admin-Vollzugriff.'), ENT_QUOTES, 'UTF-8') . '</strong></p>'
    . '<p>' . htmlspecialchars($l->t('Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Es fehlt eine aktive app-lokale Freigabe.'), ENT_QUOTES, 'UTF-8') . '</p>'
    . '<p>' . htmlspecialchars($l->t('Freigaben verwalten Nextcloud-Admins mit Datenschutzrolle in den Verwaltungseinstellungen unter „Filzmann Rooms“.'), ENT_QUOTES, 'UTF-8') . '</p>';
if (isset($_['adminAccessUrl'])) {
    $warningHtml .= '<a href="' . htmlspecialchars((string)$_['adminAccessUrl'], ENT_QUOTES, 'UTF-8') . '">'
        . htmlspecialchars($l->t('Zeitlich begrenzten Admin-Vollzugriff verwalten'), ENT_QUOTES, 'UTF-8') . '</a>';
}
echo \OCA\FlzRooms\Vendor\Filzmann\Shared\Ui\AdminAccessOverlay::render([
    'id_prefix' => 'flz-room',
    'title' => $l->t('Zeitlich begrenzter Admin-Vollzugriff'),
    'close_label' => $l->t('Schließen'),
    'close_button_class' => 'flz-icon-btn flz-room-icon-button',
    'table_wrap_class' => 'flz-shared-overlay__table-wrap flz-table-wrap',
    'table_class' => 'flz-shared-overlay__table flz-table',
    'warning_html' => $warningHtml,
], true, false);
