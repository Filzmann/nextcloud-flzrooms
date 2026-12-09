(function() {
    'use strict';

    window.FlzRooms = window.FlzRooms || {};

    // Auto-Init der ARIA-Tablist ueber das app-lokal gebündelte flz_shared-Tabs
    // (window.OCA.FlzRooms.Shared.ui.Tabs, Browser-Paket 0.4.0). hash:true wegen
    // der bestehenden Location-Hash-Initialwahl.
    const shared = window.OCA && window.OCA.FlzRooms && window.OCA.FlzRooms.Shared;
    if (!shared || !shared.ui || typeof shared.ui.Tabs !== 'function') {
        return;
    }
    const tabs = new shared.ui.Tabs({ root: document, hash: true });
    // Initialwahl wie bisher: Ein Location-Hash auf ein Element in einem
    // Tabpanel hat Vorrang vor dem serverseitig markierten (aria-selected) Tab.
    const hashTarget = tabs.hashTarget((window.location && window.location.hash) || '');
    const initial = (hashTarget && tabs.tabs.find(tab => {
        const panel = tabs.panelFor(tab);
        return panel && (panel === hashTarget || panel.contains(hashTarget));
    })) || tabs.tabs.find(tab => tab.getAttribute('aria-selected') === 'true') || tabs.tabs[0];
    if (initial) {
        tabs.activate(initial, false);
    }
    window.FlzRooms.settingsTabs = tabs;
}());
