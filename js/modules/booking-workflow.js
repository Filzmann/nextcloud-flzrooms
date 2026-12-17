(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)


    /**
     * Zweck: Koordiniert Speichern und Löschen von Raumbuchungen einschließlich Rückmeldung und Neuladen.
     * Zusammenspiel: BookingDialog liefert Formulardaten; RoomRepository spricht die serverseitig geschützten Endpunkte an.
     * Vertrag: UI-Zustände erteilen keine Rechte. Eigentum, Adminrecht und Überschneidungen werden weiterhin serverseitig geprüft.
     */
    class BookingWorkflow {
        constructor(options) {
            this.repository = options.repository;
            this.notice = options.notice;
            this.dialog = options.dialog;
            this.reload = options.reload;
        }

        async save(data) {
            try {
                if (data.id) await this.repository.updateBooking(data.id, data.payload);
                else await this.repository.createBooking(data.payload);
                this.dialog.close();
                this.notice.success(translate('flzrooms', 'Buchung gespeichert.'));
                await this.reload();
            } catch (error) {
                this.dialog.showError(error, translate('flzrooms', 'Die Buchung konnte nicht gespeichert werden.'));
            }
        }

        async remove(booking) {
            if (!window.confirm(translate('flzrooms', 'Diese Raumbuchung löschen?'))) return;
            let reason = '';
            if (booking.requiresInterventionReason) {
                reason = window.prompt(translate('flzrooms', 'Begründung (10–500 Zeichen). Keine Namen, Gesundheits-, Fall- oder anderen unnötigen Drittpersonenangaben:')) ?? '';
                if (reason.trim().length < 10 || reason.trim().length > 500) {
                    this.notice.error(new Error(translate('flzrooms', 'Die Begründung muss 10 bis 500 Zeichen enthalten.')), translate('flzrooms', 'Die Buchung konnte nicht gelöscht werden.'));
                    return;
                }
            }
            try {
                await this.repository.deleteBooking(booking.id, { reason });
                this.notice.success(translate('flzrooms', 'Buchung gelöscht.'));
                await this.reload();
            } catch (error) {
                this.notice.error(error, translate('flzrooms', 'Die Buchung konnte nicht gelöscht werden.'));
            }
        }
    }

    window.FlzRooms = window.FlzRooms || {};
    window.FlzRooms.BookingWorkflow = BookingWorkflow;
}());
