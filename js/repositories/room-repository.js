(function() {
    'use strict';

    const BaseRepository = window.OCA.FlzRooms.Shared.repositories.Repository;

    /** Zweck: Kapselt Raum-, Buchungs- und Monatsendpunkte hinter dem app-lokal gebündelten Repositoryvertrag. */
    class RoomRepository extends BaseRepository {
        async month(month) {
            const data = await this.request(`/api/month/${this.encode(month)}`);
            return {
                ...data,
                rooms: window.FlzRooms.Room.get_all(data.rooms),
                bookings: window.FlzRooms.Booking.get_all(data.bookings),
            };
        }

        async rooms() {
            const data = await this.request('/api/rooms');
            return { ...data, rooms: window.FlzRooms.Room.get_all(data.rooms) };
        }

        createBooking(payload) {
            return this.post('/api/bookings', payload);
        }

        updateBooking(id, payload) {
            return this.request(`/api/bookings/${this.encode(id)}`, { method: 'PUT', body: JSON.stringify(payload) });
        }

        deleteBooking(id, payload = {}) {
            return this.request(`/api/bookings/${this.encode(id)}`, { method: 'DELETE', body: JSON.stringify(payload) });
        }

        createRoom(payload) {
            return this.post('/api/rooms', payload);
        }

        updateRoom(id, payload) {
            return this.request(`/api/rooms/${this.encode(id)}`, { method: 'PUT', body: JSON.stringify(payload) });
        }

        deleteRoom(id) {
            return this.request(`/api/rooms/${this.encode(id)}`, { method: 'DELETE' });
        }
    }

    window.FlzRooms = window.FlzRooms || {};
    window.FlzRooms.RoomRepository = RoomRepository;
}());
