// de kaart met de punten en de boot (Leaflet)
// film en gaNaar() komen uit script.js, punten komt uit index.php

const kaart = L.map('kaart');

// plaatjes van de kaart
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap',
}).addTo(kaart);

// de route: eerst het begin, daarna alle punten
const route = [{ tijd: 0, lat: 52.0884, lng: 5.121449 }, ...punten];

// lijn van de route, en de kaart zoomt zo dat alles past
const lijn = L.polyline(route.map((p) => [p.lat, p.lng]), { color: '#d72f19', weight: 4 }).addTo(kaart);
kaart.fitBounds(lijn.getBounds(), { padding: [30, 30] });

// een rondje voor elk punt
punten.forEach((punt) => {
    const icoon = L.divIcon({ className: 'kaart-punt', html: punt.nummer, iconSize: [48, 48] }); // groot genoeg voor een vinger
    const marker = L.marker([punt.lat, punt.lng], { icon: icoon, title: punt.titel }).addTo(kaart);
    marker.on('click', () => gaNaar(punt));
});

// de boot
const boot = L.marker([route[0].lat, route[0].lng], {
    icon: L.divIcon({ className: 'boot', iconSize: [22, 22] }),
    interactive: false,
    zIndexOffset: 1000,
}).addTo(kaart);

// waar is de boot op dit moment van de film?
function plekVanBoot(tijd) {
    const volgende = route.findIndex((p) => p.tijd > tijd);

    // na het laatste punt blijft de boot daar liggen
    if (volgende === -1) {
        const laatste = route[route.length - 1];
        return [laatste.lat, laatste.lng];
    }

    const a = route[volgende - 1];
    const b = route[volgende];
    const deel = (tijd - a.tijd) / (b.tijd - a.tijd); // 0 = bij a, 1 = bij b

    return [
        a.lat + (b.lat - a.lat) * deel,
        a.lng + (b.lng - a.lng) * deel,
    ];
}

// de boot vaart mee met de film
film.addEventListener('timeupdate', () => {
    boot.setLatLng(plekVanBoot(film.currentTime));
});
