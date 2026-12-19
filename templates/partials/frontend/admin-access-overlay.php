        <div id="flz-room-admin-access-overlay" class="flz-shared-overlay" hidden>
            <div class="flz-shared-overlay__panel" role="dialog" aria-modal="true" aria-labelledby="flz-room-admin-access-overlay-title">
                <div class="flz-shared-overlay__head">
                    <h2 id="flz-room-admin-access-overlay-title"><?php p($l->t('Zeitlich begrenzter Admin-Vollzugriff')); ?></h2>
                    <button type="button" id="flz-room-admin-access-overlay-close" class="flz-room-icon-button" aria-label="<?php p($l->t('Schließen')); ?>" title="<?php p($l->t('Schließen')); ?>"><span aria-hidden="true">×</span></button>
                </div>
                <div class="flz-shared-overlay__content">
                    <div class="flz-shared-overlay__warning">
                        <p><strong><?php p($l->t('Kein fachlicher Admin-Vollzugriff.')); ?></strong></p>
                        <p><?php p($l->t('Native Nextcloud-Administration erteilt keinen fachlichen Vollzugriff. Es fehlt eine aktive app-lokale Freigabe.')); ?></p>
                        <p><?php p($l->t('Freigaben verwalten Nextcloud-Admins mit Datenschutzrolle in den Verwaltungseinstellungen unter „Filzmann Rooms“.')); ?></p>
                        <?php if (isset($_['adminAccessUrl'])): ?>
                            <a href="<?php p($_['adminAccessUrl']); ?>"><?php p($l->t('Zeitlich begrenzten Admin-Vollzugriff verwalten')); ?></a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
