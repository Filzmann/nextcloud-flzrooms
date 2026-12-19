(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)


    /** Zweck: Zeigt das Buchungsformular und übergibt Formularwerte an den Buchungsworkflow. */
    class BookingDialog {
        constructor(dialog, form, onSubmit) {
            this.dialog = dialog;
            this.form = form;
            this.onSubmit = onSubmit;
            this.errorNode = this.dialog.querySelector('#flz-room-booking-error');
            this.reasonGroup = this.dialog.querySelector('#flz-room-intervention-reason-group');
            this.opener = null;
            this.form.addEventListener('submit', event => this.submit(event));
            this.dialog.addEventListener('cancel', event => { event.preventDefault(); this.close(); });
            this.dialog.querySelectorAll('[data-dialog-close]').forEach(button => button.addEventListener('click', () => this.close()));
        }

        setRooms(rooms) {
            const options = rooms.map(room => {
                const option = document.createElement('option');
                option.value = String(room.id);
                option.textContent = room.name;
                return option;
            });
            this.form.elements.roomId.replaceChildren(...options);
        }

        create(room, date) {
            this.form.reset();
            this.form.elements.id.value = '';
            this.form.elements.roomId.value = String(room.id);
            this.form.elements.date.value = date;
            this.form.elements.startTime.value = '08:00';
            this.form.elements.endTime.value = '09:00';
            this.configureReason(false);
            this.open(translate('flzrooms', 'Raumbuchung anlegen'));
        }

        edit(booking) {
            const start = this.localParts(booking.startsAt);
            const end = this.localParts(booking.endsAt);
            this.form.elements.id.value = String(booking.id);
            this.form.elements.roomId.value = String(booking.roomId);
            this.form.elements.date.value = start.date;
            this.form.elements.startTime.value = start.time;
            this.form.elements.endTime.value = end.time;
            this.form.elements.purpose.value = booking.purpose;
            this.form.elements.title.value = booking.title;
            this.configureReason(booking.requiresInterventionReason);
            this.open(translate('flzrooms', 'Raumbuchung bearbeiten'));
        }

        open(title) {
            this.opener = document.activeElement;
            this.clearError();
            this.dialog.querySelector('h2').textContent = title;
            if (!this.dialog.open) this.dialog.showModal();
        }

        close() {
            if (this.dialog.open) this.dialog.close();
            this.clearError();
            this.opener?.focus();
            this.opener = null;
        }

        showError(error, fallback) {
            this.errorNode.textContent = error?.message || fallback;
            this.errorNode.hidden = false;
            this.errorNode.focus();
        }

        clearError() {
            this.errorNode.textContent = '';
            this.errorNode.hidden = true;
        }

        async submit(event) {
            event.preventDefault();
            const values = new FormData(this.form);
            const date = values.get('date');
            await this.onSubmit({
                id: Number(values.get('id') || 0),
                payload: {
                    roomId: Number(values.get('roomId')),
                    start: `${date}T${values.get('startTime')}`,
                    end: `${date}T${values.get('endTime')}`,
                    purpose: String(values.get('purpose') || ''),
                    title: String(values.get('title') || ''),
                    reason: String(values.get('reason') || ''),
                },
            });
        }

        localParts(value) {
            return window.FlzRooms.BookingWallTime.parts(value);
        }

        configureReason(required) {
            const input = this.form.elements.reason;
            this.reasonGroup.hidden = !required;
            input.required = required;
            input.disabled = !required;
            input.value = '';
        }
    }

    window.FlzRooms = window.FlzRooms || {};
    window.FlzRooms.BookingDialog = BookingDialog;
}());
