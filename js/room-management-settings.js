(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)


    const byId = window.OCA.FlzRooms.Shared.ui.byId;
    const section = byId('flz-room-settings-rooms');
    const body = byId('flz-room-settings-room-body');
    const form = byId('flz-room-settings-room-form');
    if (!section || !body || !form) return;

    const client = new window.OCA.FlzRooms.Shared.api.ApiClient({ appId: 'flzrooms' });
    const repository = new window.FlzRooms.RoomRepository(client);
    const notice = new window.OCA.FlzRooms.Shared.ui.Notice('flz-room-notice', { baseClass: 'flz-room-notice', typeClassPrefix: 'is-' });
    const workflow = new window.FlzRooms.RoomWorkflow({ repository, notice, reload: load });
    const settings = new window.FlzRooms.RoomSettings({
        section,
        body,
        form,
        onCreate: payload => workflow.create(payload),
        onUpdate: (id, payload) => workflow.update(id, payload),
        onRemove: room => workflow.remove(room),
    });

    async function load() {
        try {
            const state = await repository.rooms();
            settings.render(state.rooms, true);
        } catch (error) {
            notice.error(error, translate('flzrooms', 'Die Räume konnten nicht geladen werden.'));
            form.querySelector('button[type="submit"]').disabled = true;
        }
    }

    void load();
}());
