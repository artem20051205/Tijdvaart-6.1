// taal kiezen: nederlands of engels.
// teksten in de pagina hebben data-t="sleutel" (tekst) of data-t-aria="sleutel" (voor schermlezers).
// de teksten van de punten zelf komen uit het cms (kiosk.js kiest de goede taal).
(() => {
    'use strict';

    const teksten = {
        nl: {
            puntVan: 'Punt {n} van {totaal}',
            puntNr: 'Punt {nr}',
            startLabel: 'Start',
            uitArchief: 'Uit het archief',
            fotoVan: 'Foto: {maker}',
            archiefCollectie: 'Collectie Het Utrechts Archief',
            bekijkFoto: 'Bekijk foto {n} uit het archief',
            wachtOnder: 'Ontmoet de Oudegracht · Utrecht 1929',
            wachtTitel: 'Vaar mee door de Oudegracht',
            wachtEngels: 'Sail along the Oudegracht in 1929',
            wachtKnop: 'Raak aan om te varen',

            introOnder: 'Utrecht, 1929',
            introTitel: 'Vaar mee door de Oudegracht',
            stap1: 'De boot vaart vanzelf. Op de kaart zie je waar je bent.',
            stap2a: 'Bij een punt stopt de boot.',
            stap2b: 'Sleep de lijn',
            stap2c: 'en zie hoe het er nu uitziet.',
            stap3: 'Tik op een punt op de kaart om erheen te varen.',
            start: 'Start de vaart',

            jaarNu: 'Nu',
            fotoVolgt: 'Foto van nu volgt',
            sleepLijn: 'Sleep de lijn',
            volgende: 'Volgende stop',
            laatsteStuk: 'Laatste stuk',
            eindeVaart: 'Einde van de vaart',
            langsLabel: 'Je vaart langs · punt {nr}',
            langsTik: 'Tik om hier te stoppen',
            meerArchief: 'Meer uit het archief',
            verder: 'Verder varen',
            terug: 'Terug naar de vaart',

            eindeOnder: 'En straks?',
            eindeTitel: 'De Oudegracht blijft veranderen',
            eindeTekst: 'Je hebt gezien hoe de gracht er in 1929 uitzag en hoe het nu is. Hoe ziet de Oudegracht eruit over honderd jaar?',
            opnieuw: 'Opnieuw varen',

            infoOnder: 'Informatie',
            infoTitel: 'Over Tijdvaart',
            overArchief: 'Het Utrechts Archief',
            overArchiefTekst: 'Het Utrechts Archief is het geheugen van de stad en provincie Utrecht. Het archief bewaart documenten, foto\'s, films en kaarten over de geschiedenis van Utrecht en zorgt dat iedereen ze kan bekijken. Je vindt het archief aan de Hamburgerstraat 28 en op hetutrechtsarchief.nl.',
            overApp: 'Deze app',
            overAppTekst: 'Tijdvaart is gemaakt voor de tentoonstelling Ontmoet de Oudegracht. In 2027 is de Oudegracht 900 jaar oud. Je vaart mee met een film uit 1929. Bij elk punt zie je foto\'s uit het archief en vergelijk je toen en nu.',
            makers: 'Gemaakt door',
            makersTekst: 'Artem, student Webdevelopment, Grafisch Lyceum Utrecht, 2026.',
            bronnen: 'Bronnen',
            bronFilm: 'Film',
            bronFilmTekst: 'Een vaart door de Utrechtsche grachten, Polygoon-film, 1929. Collectie Het Utrechts Archief.',
            bronArchief: 'Foto\'s uit het archief',
            bronArchiefTekst: 'Collectie Het Utrechts Archief. Teksten uit het bronmateriaal van het archief.',
            bronFotos: 'Foto\'s van nu',
            bronKaart: 'Kaart',
            bronKaartTekst: '© OpenStreetMap-bijdragers',
            sluiten: 'Sluiten',

            afspelen: 'Afspelen of pauzeren',
            tijdlijn: 'Punten in de film',
            lijnAria: 'Lijn tussen toen en nu. Gebruik de pijltjestoetsen',
            lijnWaarde: '{n} procent 1929',
            fotoNu: '{titel}, nu',
            nogDaarTitel: 'Ben je er nog?',
            nogDaarTekst: 'Het scherm begint over {s} seconden opnieuw.',
            nogDaarKnop: 'Ik kijk nog',
            filmUitleg: 'Stille film uit 1929. Een boot vaart over de Oudegracht in Utrecht, van de Hamburgerbrug onder de Gaardbrug, Maartensbrug en Kalisbrug door tot de Stadhuisbrug. Je ziet de werven en werfkelders langs het water, de gevels van de huizen en mensen die vanaf de bruggen kijken. Bij elk punt staat wat je ziet.',
            info: 'Informatie over Het Utrechts Archief en deze app',
            andereTaal: 'English',
        },
        en: {
            puntVan: 'Point {n} of {totaal}',
            puntNr: 'Point {nr}',
            startLabel: 'Start',
            uitArchief: 'From the archive',
            fotoVan: 'Photo: {maker}',
            archiefCollectie: 'Collection of Het Utrechts Archief',
            bekijkFoto: 'View photo {n} from the archive',
            wachtOnder: 'Meet the Oudegracht · Utrecht 1929',
            wachtTitel: 'Sail along the Oudegracht',
            wachtEngels: 'Vaar mee door de Oudegracht in 1929',
            wachtKnop: 'Touch to set sail',

            introOnder: 'Utrecht, 1929',
            introTitel: 'Sail along the Oudegracht',
            stap1: 'The boat sails by itself. The map shows where you are.',
            stap2a: 'At each point the boat stops.',
            stap2b: 'Drag the line',
            stap2c: 'to see what it looks like today.',
            stap3: 'Tap a point on the map to sail there.',
            start: 'Start sailing',

            jaarNu: 'Now',
            fotoVolgt: 'Photo of today coming soon',
            sleepLijn: 'Drag the line',
            volgende: 'Next stop',
            laatsteStuk: 'Last stretch',
            eindeVaart: 'End of the trip',
            langsLabel: 'Passing by · point {nr}',
            langsTik: 'Tap to stop here',
            meerArchief: 'More from the archive',
            verder: 'Sail on',
            terug: 'Back to the trip',

            eindeOnder: 'And later?',
            eindeTitel: 'The Oudegracht keeps changing',
            eindeTekst: 'You have seen the canal in 1929 and what it looks like today. What will the Oudegracht look like in a hundred years?',
            opnieuw: 'Sail again',

            infoOnder: 'Information',
            infoTitel: 'About Tijdvaart',
            overArchief: 'Het Utrechts Archief',
            overArchiefTekst: 'Het Utrechts Archief is the memory of the city and province of Utrecht. The archive keeps documents, photos, films and maps about the history of Utrecht and makes them available to everyone. You can find the archive at Hamburgerstraat 28 and on hetutrechtsarchief.nl.',
            overApp: 'This app',
            overAppTekst: 'Tijdvaart was made for the exhibition Meet the Oudegracht. In 2027 the Oudegracht is 900 years old. You sail along with a film from 1929. At every point you see photos from the archive and compare then and now.',
            makers: 'Made by',
            makersTekst: 'Artem, Web Development student, Grafisch Lyceum Utrecht, 2026.',
            bronnen: 'Sources',
            bronFilm: 'Film',
            bronFilmTekst: 'A trip through the canals of Utrecht, Polygoon film, 1929. Collection of Het Utrechts Archief.',
            bronArchief: 'Photos from the archive',
            bronArchiefTekst: 'Collection of Het Utrechts Archief. Texts from the archive\'s source material.',
            bronFotos: 'Photos of today',
            bronKaart: 'Map',
            bronKaartTekst: '© OpenStreetMap contributors',
            sluiten: 'Close',

            afspelen: 'Play or pause',
            tijdlijn: 'Points in the film',
            lijnAria: 'Line between then and now. Use the arrow keys',
            lijnWaarde: '{n} percent 1929',
            fotoNu: '{titel}, today',
            nogDaarTitel: 'Are you still there?',
            nogDaarTekst: 'The screen will start again in {s} seconds.',
            nogDaarKnop: 'I am still watching',
            filmUitleg: 'Silent film from 1929. A boat sails along the Oudegracht in Utrecht, from the Hamburgerbrug under the Gaardbrug, Maartensbrug and Kalisbrug to the Stadhuisbrug. You see the wharves and wharf cellars along the water, the house fronts and people watching from the bridges. At every point you can read what you see.',
            info: 'Information about Het Utrechts Archief and this app',
            andereTaal: 'Nederlands',
        },
    };

    const Taal = {
        huidig: 'nl',

        t(sleutel, waarden) {
            let tekst = (teksten[this.huidig] && teksten[this.huidig][sleutel]) || teksten.nl[sleutel] || sleutel;
            if (waarden) {
                Object.keys(waarden).forEach((k) => { tekst = tekst.replace('{' + k + '}', waarden[k]); });
            }
            return tekst;
        },

        zet(code) {
            if (!teksten[code]) return;
            this.huidig = code;
            document.documentElement.lang = code;

            document.querySelectorAll('[data-t]').forEach((el) => { el.textContent = this.t(el.dataset.t); });
            document.querySelectorAll('[data-t-aria]').forEach((el) => {
                el.setAttribute('aria-label', this.t(el.dataset.tAria));
            });

            // knop die naar de andere taal wisselt
            const knop = document.getElementById('taalKnop');
            if (knop) {
                knop.textContent = code === 'nl' ? 'EN' : 'NL';
                knop.setAttribute('aria-label', knop.textContent + ' – ' + this.t('andereTaal')); // zichtbare tekst eerst (WCAG 2.5.3)
                knop.lang = code === 'nl' ? 'en' : 'nl';
            }
            // keuzeknoppen in de uitleg
            document.querySelectorAll('[data-taal-keuze]').forEach((el) => {
                el.setAttribute('aria-pressed', String(el.dataset.taalKeuze === code));
            });

            document.dispatchEvent(new CustomEvent('tijdvaart:taal', { detail: { taal: code } }));
        },
    };
    window.Taal = Taal;

    document.addEventListener('click', (e) => {
        const keuze = e.target.closest('[data-taal-keuze]');
        if (keuze) Taal.zet(keuze.dataset.taalKeuze);
        if (e.target.closest('#taalKnop')) Taal.zet(Taal.huidig === 'nl' ? 'en' : 'nl');
    });

    // de volgende bezoeker begint weer in het nederlands
    document.addEventListener('tijdvaart:staat', (e) => {
        if (e.detail && e.detail.staat === 'wachtstand' && Taal.huidig !== 'nl') Taal.zet('nl');
    });

    Taal.zet('nl');
})();
