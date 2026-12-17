(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)


    const shared = window.OCA.FlzRooms.Shared;
    const byId = shared.ui.byId;
    const client = new shared.api.ApiClient({ appId: 'flzrooms' });
    const repository = new window.FlzRooms.RoomRepository(client);
    const notice = new shared.ui.Notice('flz-room-notice', { baseClass: 'flz-room-notice', typeClassPrefix: 'is-' });
    const calendar = new window.FlzRooms.MonthCalendar(byId('flz-room-calendar-head'), byId('flz-room-calendar-body'));
    let month = formatMonth(new Date());
    let loadSequence = 0;
    let workflow;
    const dialog = new window.FlzRooms.BookingDialog(
        byId('flz-room-booking-dialog'),
        byId('flz-room-booking-form'),
        data => workflow.save(data),
    );
    workflow = new window.FlzRooms.BookingWorkflow({ repository, notice, dialog, reload: load });

    async function load() {
        const sequence = ++loadSequence;
        const requestedMonth = month;
        try {
            const data = await repository.month(requestedMonth);
            if (sequence !== loadSequence) return;
            byId('flz-room-month').value = requestedMonth;
            calendar.render(data);
            dialog.setRooms(data.rooms);
        } catch (error) {
            if (sequence === loadSequence) notice.error(error, translate('flzrooms', 'Der Raumplan konnte nicht geladen werden.'));
        }
    }

    function shiftMonth(delta) {
        const [year, value] = month.split('-').map(Number);
        const next = new Date(year, value - 1 + delta, 1);
        month = formatMonth(next);
        void load();
    }

    function formatMonth(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`;
    }

    byId('flz-room-previous').addEventListener('click', () => shiftMonth(-1));
    byId('flz-room-next').addEventListener('click', () => shiftMonth(1));
    byId('flz-room-month').addEventListener('change', event => {
        if (!event.target.value) return;
        month = event.target.value;
        void load();
    });
    window.addEventListener('flzrooms:add-booking', event => dialog.create(event.detail.room, event.detail.date));
    window.addEventListener('flzrooms:edit-booking', event => dialog.edit(event.detail.booking));
    window.addEventListener('flzrooms:delete-booking', event => { void workflow.remove(event.detail.booking); });
    void load();
}());
