<?php
require_once __DIR__ . '/includes/db.php';

$punten = haal_punten($pdo);
$archief = haal_archief($pdo);

// bij elk punt de foto's uit het archief zetten
foreach ($punten as $i => $punt) {
    $punten[$i]['archief'] = $archief[$punt['id']] ?? [];
}
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tijdvaart</title>
    <link rel="stylesheet" href="assets/leaflet/leaflet.css">
    <link rel="stylesheet" href="style.css?v=2">
</head>

<body>
    <header class="kop">
        <h1>Tijdvaart</h1>
        <p data-woord="ondertitel">Vaar mee over de Oudegracht in 1929</p>
        <button class="taal" id="taal">English</button>
        <button class="info-knop" id="info-knop" aria-label="Colofon">i</button>
    </header>

    <div class="container">
        <div class="videodiv">
            <div class="beeld">
                <!-- geen controls: we maken eigen, grote knoppen (zie bediening.js) -->
                <video id="film" src="assets/film-1929.mp4" playsinline></video>

                <!-- toen en nu: de foto van nu ligt over de film -->
                <div class="vergelijk" id="vergelijk" hidden>
                    <img id="nu-foto" src="" alt="Dezelfde plek nu">
                    <div class="lijn"></div>
                    <span class="label label-toen">1929</span>
                    <span class="label label-nu" data-woord="nu">Nu</span>
                    <button class="verder" id="verder" data-woord="verder">Verder varen ▶</button>
                </div>
            </div>

            <!-- eigen knoppen voor de film -->
            <div class="bediening">
                <button class="speel" id="speel" aria-label="Afspelen / pauze">▶</button>
                <input class="tijdlijn" id="tijdlijn" type="range" min="0" max="183" step="0.1" value="0" aria-label="Tijd in de film">
                <span class="tijd" id="tijd">0:00</span>
            </div>
        </div>

        <div class="kaartdiv">
            <div class="kaart" id="kaart"></div>

            <div class="punten" id="punten"></div>

            <div class="info">
                <h2 id="titel">Welkom aan boord</h2>
                <p id="tekst">Druk op play of kies een punt.</p>
                <button class="meer-knop" id="meer-knop" data-woord="meer" hidden>Meer uit het archief</button>
            </div>
        </div>
    </div>

    <!-- venster: meer uit het archief (lange tekst en oude foto's) -->
    <div class="venster" id="meer-venster" hidden>
        <div class="venster-inhoud">
            <button class="sluiten" data-woord="sluiten">Sluiten ✕</button>
            <h2 id="meer-titel"></h2>
            <div id="meer-tekst"></div>
            <div class="galerij" id="galerij"></div>
        </div>
    </div>

    <!-- venster: colofon (wie heeft dit gemaakt, waar komt alles vandaan) -->
    <div class="venster" id="colofon" hidden>
        <div class="venster-inhoud">
            <button class="sluiten" data-woord="sluiten">Sluiten ✕</button>
            <h2 data-woord="colofon">Over Tijdvaart</h2>

            <h3>Het Utrechts Archief</h3>
            <p data-woord="overArchief"></p>

            <h3 data-woord="deApp">Deze app</h3>
            <p data-woord="overApp"></p>

            <h3 data-woord="gemaaktDoor">Gemaakt door</h3>
            <p data-woord="maker"></p>

            <h3 data-woord="bronnen">Bronnen</h3>
            <ul>
                <li data-woord="bronFilm"></li>
                <li data-woord="bronArchief"></li>
                <li data-woord="bronNu"></li>
                <li data-woord="bronKaart"></li>
            </ul>
        </div>
    </div>

    <!-- startscherm: staat er als niemand de film gebruikt -->
    <div class="start" id="start">
        <div class="start-inhoud">
            <h1>Tijdvaart</h1>
            <p>Vaar mee over de Oudegracht in 1929</p>
            <p class="start-en">Sail along the Oudegracht in 1929</p>
            <span class="start-knop">Raak aan om te varen<small>Touch to start</small></span>
        </div>
    </div>

    <script src="assets/leaflet/leaflet.js"></script>
    <script>
        // de punten van php naar javascript
        const punten = <?= json_encode($punten, JSON_HEX_TAG) ?>;
    </script>
    <script src="script.js?v=5"></script>
    <script src="kaart.js?v=4"></script>
    <script src="vergelijk.js?v=2"></script>
    <script src="taal.js?v=2"></script>
    <script src="bediening.js?v=1"></script>
    <script src="archief.js?v=1"></script>
    <script src="start.js?v=1"></script>
    <script src="reset.js?v=2"></script>
</body>

</html>
