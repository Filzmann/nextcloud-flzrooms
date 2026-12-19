    <header class="flz-room-header">
        <div class="flz-room-title-row">
            <h1><?php p($l->t('Filzmann Rooms')); ?></h1>
            <?php if ($_['showMissingAdminGrant'] ?? false): ?>
                <button type="button" id="flz-room-admin-grant-warning" class="flz-shared-warn-trigger" aria-haspopup="dialog" aria-expanded="false" aria-controls="flz-room-admin-access-overlay" aria-label="<?php p($l->t('Hinweis zum fehlenden Admin-Vollzugriff öffnen')); ?>"><span aria-hidden="true">⚠</span></button>
            <?php endif; ?>
            <p><?php p($l->t('Räume und Buchungen im Monatsüberblick')); ?></p>
        </div>
    </header>
