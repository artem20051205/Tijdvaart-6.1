<?php
require_once __DIR__ . '/includes/db.php';

$punten = haal_punten($pdo);
?>
<!DOCTYPE html>
<html lang="nl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tijdvaart</title>
    <link rel="stylesheet" href="assets/leaflet/leaflet.css">
    <link rel="stylesheet" href="style.css">
</head>

<body>
    <header class="kop">
        <h1>Tijdvaart</h1>
        <p data-woord="ondertitel">Vaar mee over de Oudegracht in 1929</p>
        <button class="taal" id="taal">English</button>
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
            </div>
        </div>
    </div>

    <script src="assets/leaflet/leaflet.js"></script>
    <script>
        // de punten van php naar javascript
        const punten = <?= json_encode($punten, JSON_HEX_TAG) ?>;
    </script>
    <script src="script.js?v=4"></script>
    <script src="kaart.js?v=4"></script>
    <script src="vergelijk.js?v=2"></script>
    <script src="taal.js?v=1"></script>
    <script src="bediening.js?v=1"></script>
    <script src="reset.js?v=1"></script>
</body>

</html>