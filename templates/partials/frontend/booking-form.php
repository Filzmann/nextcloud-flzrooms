    <dialog id="flz-room-booking-dialog" class="flz-room-dialog" aria-labelledby="flz-room-booking-title">
        <form id="flz-room-booking-form">
            <header><h2 id="flz-room-booking-title">Raumbuchung</h2><button type="button" class="flz-icon-btn flz-room-icon-button" data-dialog-close aria-label="Dialog schließen" title="Schließen"><span class="icon icon-close" aria-hidden="true"></span></button></header>
            <input name="id" type="hidden">
            <label>Raum <select name="roomId" required></select></label>
            <label>Datum <input name="date" type="date" required></label>
            <div class="flz-room-time-row">
                <label>Beginn <input name="startTime" type="time" step="300" required></label>
                <label>Ende <input name="endTime" type="time" step="300" required></label>
            </div>
            <label>Zweck <input name="purpose" list="flz-room-purpose-options" maxlength="255" required></label>
            <datalist id="flz-room-purpose-options"><option value="AT"><option value="Sitzung"><option value="BQ"><option value="Fortbildung"><option value="SV"><option value="HB"><option value="LG"></datalist>
            <label>Titel <input name="title" maxlength="255" aria-describedby="flz-room-title-hint" required></label>
            <small id="flz-room-title-hint">Nur notwendige Sachangaben, zum Beispiel Gremium oder Thema. Keine Namen, Gesundheits-, Fall- oder anderen unnötigen Drittpersonenangaben.</small>
            <div id="flz-room-intervention-reason-group" hidden>
                <label>Begründung des organisatorischen Fremdeingriffs
                    <textarea name="reason" minlength="10" maxlength="500" aria-describedby="flz-room-intervention-reason-hint"></textarea>
                </label>
                <small id="flz-room-intervention-reason-hint">10–500 Zeichen. Nur den organisatorischen Grund angeben. Keine Namen, Gesundheits-, Fall- oder anderen unnötigen Drittpersonenangaben.</small>
            </div>
            <div id="flz-room-booking-error" class="flz-room-notice is-error" role="alert" aria-live="assertive" tabindex="-1" hidden></div>
            <footer><button type="button" data-dialog-close>Abbrechen</button><button type="submit" class="primary">Speichern</button></footer>
        </form>
    </dialog>
