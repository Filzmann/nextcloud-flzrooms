(function() {
    'use strict';
    const translate = typeof t === 'function' ? t : (_app, text, params) => Object.entries(params || {}).reduce((s, [k, v]) => s.split('{' + k + '}').join(String(v)), text)

    // Kanonische Aktions-Icons (shared.components.icons): Kernklasse "icon icon-<name>".
    const canonicalIcons = { '✓': 'checkmark', '✎': 'rename', '×': 'delete', '+': 'add', 'ℹ': 'info' };

    const pad = value => String(value).padStart(2, '0');
    // ZM-06/ROOM-L10N: Wochentags- und Datumsnamen folgen der Nextcloud-Nutzerlocale, nicht hartkodiertem Deutsch.
    const locale = () => String((window.OC && typeof window.OC.getLocale === 'function' && window.OC.getLocale()) || 'de').replace('_', '-');
    const dayName = index => new Intl.DateTimeFormat(locale(), {weekday: 'short'}).format(new Date(2024, 0, 7 + index)); // 07.01.2024 war ein Sonntag
    const formatDayLabel = date => `${dayName(date.getDay())}, ${new Intl.DateTimeFormat(locale(), {day: '2-digit', month: '2-digit'}).format(date)}`;

    /**
     * Zweck: Rendert die Monatsmatrix mit einer gemeinsamen vertikalen Zeitachse je Tag.
     * Zusammenspiel: BookingTimeline berechnet Grid-Linien; main.js reagiert auf die ausgelösten Buchungsereignisse.
     */
    class MonthCalendar {
        constructor(head, body) {
            this.head = head;
            this.body = body;
            this.state = null;
            this.timeline = new window.FlzRooms.BookingTimeline();
        }

        render(state) {
            this.state = state;
            this.renderHead();
            this.renderBody();
        }

        renderHead() {
            const row = document.createElement('tr');
            const day = document.createElement('th');
            day.scope = 'col';
            day.textContent = translate('flzrooms', 'Tag');
            row.append(day);
            for (const room of this.state.rooms) {
                const heading = document.createElement('th');
                heading.scope = 'col';
                heading.textContent = room.name;
                if (room.description) heading.title = room.description;
                row.append(heading);
            }
            this.head.replaceChildren(row);
        }

        renderBody() {
            const [year, month] = this.state.month.split('-').map(Number);
            if (this.state.rooms.length === 0) {
                const row = document.createElement('tr');
                const cell = document.createElement('td');
                cell.textContent = translate('flzrooms', 'Noch keine Räume angelegt.');
                row.append(cell);
                this.body.replaceChildren(row);
                return;
            }
            const days = new Date(year, month, 0).getDate();
            this.body.replaceChildren(...Array.from({ length: days }, (_, index) => this.dayRow(year, month, index + 1)));
        }

        dayRow(year, month, day) {
            const date = new Date(year, month - 1, day);
            const dateKey = `${year}-${pad(month)}-${pad(day)}`;
            const holiday = this.state.holidays[dateKey];
            const row = document.createElement('tr');
            if (date.getDay() === 6) row.classList.add('is-saturday');
            if (date.getDay() === 0) row.classList.add('is-sunday');
            if (holiday) row.classList.add('is-holiday');
            row.append(this.dayLabel(date, month, day, holiday));
            const scheduleCell = document.createElement('td');
            scheduleCell.colSpan = this.state.rooms.length;
            scheduleCell.className = 'flz-room-day-schedule-cell';
            scheduleCell.append(this.daySchedule(dateKey));
            row.append(scheduleCell);
            return row;
        }

        dayLabelText(date) {
            return formatDayLabel(date);
        }

        dayLabel(date, month, day, holiday) {
            const label = document.createElement('th');
            label.scope = 'row';
            const value = document.createElement('strong');
            value.textContent = this.dayLabelText(date);
            label.append(value);
            if (holiday) {
                const note = document.createElement('small');
                note.textContent = holiday;
                label.append(note);
            }
            return label;
        }

        daySchedule(dateKey) {
            const bookings = this.bookingsFor(dateKey);
            const points = this.timeline.points(bookings);
            const schedule = document.createElement('div');
            schedule.className = 'flz-room-day-schedule';
            schedule.setAttribute('role', 'group');
            schedule.setAttribute('aria-label', `Buchungen am ${dateKey}`);
            schedule.style.gridTemplateColumns = `repeat(${this.state.rooms.length}, minmax(150px, 1fr))`;
            schedule.style.gridTemplateRows = this.timeline.rows(points);
            this.state.rooms.forEach((room, index) => schedule.append(this.roomLane(room, index, dateKey, points.length)));
            for (const booking of bookings) this.appendBooking(schedule, booking, points);
            return schedule;
        }

        roomLane(room, index, dateKey, lineCount) {
            const lane = document.createElement('div');
            lane.className = 'flz-room-room-lane';
            lane.style.gridColumn = String(index + 1);
            lane.style.gridRow = `1 / ${lineCount}`;
            lane.setAttribute('aria-label', room.name);
            const add = this.iconButton('+', `Buchung für ${room.name} anlegen`);
            add.classList.add('flz-room-add');
            add.addEventListener('click', () => this.dispatch('flzrooms:add-booking', { room, date: dateKey }));
            lane.append(add);
            return lane;
        }

        appendBooking(schedule, booking, points) {
            const roomIndex = this.state.rooms.findIndex(room => room.id === booking.roomId);
            if (roomIndex < 0) return;
            const card = this.bookingCard(booking);
            card.style.gridColumn = String(roomIndex + 1);
            card.style.gridRow = `${this.timeline.line(points, this.timeline.minute(booking.startsAt))} / ${this.timeline.line(points, this.timeline.minute(booking.endsAt))}`;
            schedule.append(card);
        }

        bookingCard(booking) {
            const card = document.createElement('article');
            card.className = 'flz-room-booking';
            card.append(
                this.node('strong', `${this.time(booking.startsAt)}–${this.time(booking.endsAt)}`),
                this.node('span', booking.purpose, 'flz-room-booking-purpose'),
                this.node('span', booking.title, 'flz-room-booking-title'),
                this.node('small', booking.userName),
            );
            if (booking.canManage || booking.canDelete) {
                const actions = document.createElement('div');
                actions.className = 'flz-room-booking-actions';
                if (booking.canManage) {
                    actions.append(
                        this.actionButton('✎', translate('flzrooms', 'Buchung bearbeiten'), 'flzrooms:edit-booking', booking),
                    );
                }
                if (booking.canDelete) {
                    actions.append(
                        this.actionButton('×', translate('flzrooms', 'Buchung löschen'), 'flzrooms:delete-booking', booking, { danger: true }),
                    );
                }
                card.append(actions);
            }
            return card;
        }

        actionButton(icon, label, eventName, booking, options = {}) {
            const button = this.iconButton(icon, label, options);
            button.addEventListener('click', () => this.dispatch(eventName, { booking }));
            return button;
        }

        iconButton(icon, label, options = {}) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'flz-icon-btn flz-room-icon-button' + (options.danger ? ' flz-icon-btn--danger' : '');
            button.title = label;
            button.setAttribute('aria-label', label);
            const canonical = canonicalIcons[icon] || '';
            const symbol = document.createElement('span');
            symbol.setAttribute('aria-hidden', 'true');
            if (canonical) {
                symbol.className = `icon icon-${canonical}`;
            } else {
                symbol.textContent = icon;
            }
            button.append(symbol);
            return button;
        }

        bookingsFor(dateKey) {
            return this.state.bookings
                .filter(booking => this.dateKey(booking.startsAt) === dateKey)
                .sort((a, b) => this.timeline.minute(a.startsAt) - this.timeline.minute(b.startsAt));
        }

        node(tag, value, className) {
            const element = document.createElement(tag);
            element.textContent = value;
            if (className) element.className = className;
            return element;
        }

        dispatch(name, detail) {
            window.dispatchEvent(new CustomEvent(name, { detail }));
        }

        dateKey(value) {
            return window.FlzRooms.BookingWallTime.parts(value).date;
        }

        time(value) {
            return window.FlzRooms.BookingWallTime.parts(value).time;
        }
    }

    window.FlzRooms = window.FlzRooms || {};
    window.FlzRooms.MonthCalendar = MonthCalendar;
}());
