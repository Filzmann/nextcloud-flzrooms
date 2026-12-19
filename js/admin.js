(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)


    const shared = window.OCA.FlzRooms.Shared;
    const byId = shared.ui.byId;
    const client = new shared.api.ApiClient({ appId: 'flzrooms' });
    const repository = new window.FlzRooms.RoomRepository(client);
    const notice = new shared.ui.Notice('flz-room-admin-notice', { baseClass: 'flz-room-notice', typeClassPrefix: 'is-' });
    const workflow = new window.FlzRooms.RoomWorkflow({ repository, notice, reload: load });
    const settings = new window.FlzRooms.RoomSettings({
        section: byId('flzrooms-admin'),
        body: byId('flz-room-admin-room-body'),
        form: byId('flz-room-admin-room-form'),
        onCreate: payload => workflow.create(payload),
        onUpdate: (id, payload) => workflow.update(id, payload),
        onRemove: room => workflow.remove(room),
    });
    const firstStart = new window.FlzRooms.FirstStart({
        card: byId('flz-room-first-start'),
        button: byId('flz-room-first-start-button'),
        focusTarget: byId('flz-room-admin-room-form')?.querySelector('input[name="name"]') ?? null,
    });
    let layoutSave = Promise.resolve();
    const dashboard = new window.FlzRooms.OrganizationDashboard({
        root: byId('flzrooms-admin'),
        onChange: layout => {
            layoutSave = layoutSave.then(() => client.request('/api/admin/layout', {
                method: 'PUT',
                body: JSON.stringify({ layout }),
            })).catch(error => notice.error(error, translate('flzrooms', 'Das persönliche Kartenlayout konnte nicht gespeichert werden.')));
        },
    });

    const demoConfirmation = byId('flz-room-demo-confirm');
    const demoButton = byId('flz-room-demo-install');
    const demoNotice = byId('flz-room-demo-notice');
    demoConfirmation.addEventListener('change', () => { demoButton.disabled = !demoConfirmation.checked; });
    demoButton.addEventListener('click', async () => {
        if (!demoConfirmation.checked) return;
        demoButton.disabled = true;
        demoNotice.hidden = false;
        demoNotice.className = 'flz-room-notice';
        demoNotice.textContent = translate('flzrooms', 'Demo-Pack wird geprüft und installiert …');
        try {
            const response = await client.request('/api/admin/demo-pack/install', { method: 'POST', body: '{}' });
            demoNotice.classList.add('is-success');
            demoNotice.textContent = `${response.result.rooms} Räume synchronisiert; ${response.result.createdBookings} Buchungen angelegt.`;
            demoConfirmation.checked = false;
            if (demoStatus) demoStatus.textContent = response.active ? translate('flzrooms', 'Demo-Content ist aktiv.') : translate('flzrooms', 'Demo-Content ist inaktiv.');
            await load();
        } catch (error) {
            demoNotice.classList.add('is-error');
            demoNotice.textContent = error.message || translate('flzrooms', 'Das Demo-Pack konnte nicht installiert werden.');
            demoButton.disabled = false;
        }
    });

    const demoCleanupConfirmation = byId('flz-room-demo-cleanup-confirm');
    const demoCleanupButton = byId('flz-room-demo-cleanup');
    const demoStatus = byId('flz-room-demo-status');
    demoCleanupConfirmation.addEventListener('change', () => { demoCleanupButton.disabled = !demoCleanupConfirmation.checked; });
    demoCleanupButton.addEventListener('click', async () => {
        if (!demoCleanupConfirmation.checked) return;
        demoCleanupButton.disabled = true;
        demoNotice.hidden = false;
        demoNotice.className = 'flz-room-notice';
        demoNotice.textContent = translate('flzrooms', 'Demo-Pack wird entfernt …');
        try {
            const response = await client.request('/api/admin/demo-pack/cleanup', { method: 'POST', body: JSON.stringify({ confirm: true }) });
            demoNotice.classList.add('is-success');
            demoNotice.textContent = `${response.result.deletedRooms} Räume und ${response.result.deletedBookings} Buchungen entfernt.`;
            demoCleanupConfirmation.checked = false;
            if (demoStatus) demoStatus.textContent = response.active ? translate('flzrooms', 'Demo-Content ist aktiv.') : translate('flzrooms', 'Demo-Content ist inaktiv.');
            await load();
        } catch (error) {
            demoNotice.classList.add('is-error');
            demoNotice.textContent = error.message || translate('flzrooms', 'Das Demo-Pack konnte nicht entfernt werden.');
            demoCleanupButton.disabled = false;
        }
    });

    async function load() {
        try {
            const state = await repository.rooms();
            settings.render(state.rooms, true);
            firstStart.render(state.rooms);
        } catch (error) {
            notice.error(error, translate('flzrooms', 'Die Räume konnten nicht geladen werden.'));
            byId('flz-room-admin-room-form').querySelector('button[type="submit"]').disabled = true;
        }
    }

    async function loadAdminSettings() {
        try {
            const response = await client.request('/api/admin/settings');
            dashboard.set(response.dashboardLayout);
        } catch (error) {
            notice.error(error, translate('flzrooms', 'Die Admin-Einstellungen konnten nicht geladen werden.'));
        }
    }

    void Promise.all([load(), loadAdminSettings()]);
}());
