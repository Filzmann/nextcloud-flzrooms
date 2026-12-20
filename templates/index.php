<?php
\OCP\Util::addScript('flzrooms','shared/api-client');
\OCP\Util::addScript('flzrooms','shared/model');
\OCP\Util::addScript('flzrooms','shared/repository');
\OCP\Util::addScript('flzrooms','shared/ui');
\OCP\Util::addScript('flzrooms','shared/app-shell');
\OCP\Util::addScript('flzrooms','shared/components');
\OCP\Util::addScript('flzrooms','models/room');
\OCP\Util::addScript('flzrooms','models/booking');
\OCP\Util::addScript('flzrooms','repositories/room-repository');
\OCP\Util::addScript('flzrooms','modules/booking-wall-time');
\OCP\Util::addScript('flzrooms','modules/booking-timeline');
\OCP\Util::addScript('flzrooms','modules/booking-workflow');
\OCP\Util::addScript('flzrooms','components/month-calendar');
\OCP\Util::addScript('flzrooms','components/booking-dialog');
if ($_['showMissingAdminGrant'] ?? false)
{
    \OCP\Util::addScript('flzrooms','shared/overlay');
    \OCP\Util::addScript('flzrooms','admin-access');
}
if ($_['canViewRoomPlan'] ?? false) \OCP\Util::addScript('flzrooms','main');
\OCP\Util::addStyle('flzrooms','style');
$canViewRoomPlan = $_['canViewRoomPlan'] ?? false;
?>
<main id="flzrooms-app" class="flz-room-app flz-app-shell">
    <div class="orgsuite-host" data-orgsuite data-suite="flz" data-current-app="flzrooms"></div>
<?php require __DIR__ . '/partials/frontend/header.php'; ?>
<?php require __DIR__ . '/partials/frontend/notice.php'; ?>
    <?php if ($canViewRoomPlan): ?>
    <section id="flz-room-calendar-view" class="flz-room-calendar-view" aria-label="<?php p($l->t('Raumkalender')); ?>">
<?php require __DIR__ . '/partials/frontend/view-calendar.php'; ?>
<?php require __DIR__ . '/partials/frontend/booking-form.php'; ?>
    </section>
    <?php endif; ?>

    <?php if ($_['showMissingAdminGrant'] ?? false): ?>
<?php require __DIR__ . '/partials/frontend/admin-access-overlay.php'; ?>
    <?php endif; ?>
</main>
