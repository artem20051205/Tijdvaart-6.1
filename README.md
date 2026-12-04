# Ontmoet de Oudegracht – vaar mee in 1929

## 🎬 Video: zo werkt Tijdvaart (2:38)

[![Bekijk de video](docs/video/voorbeeld.jpg)](docs/video/tijdvaart.mp4)

**[▶ Bekijk de video (docs/video/tijdvaart.mp4)](docs/video/tijdvaart.mp4)**: de kiosk voor bezoekers, het CMS, stukjes code en hoe de site in stappen is gegroeid. Met Nederlandse ondertitels.

Interactieve webapplicatie voor de tentoonstelling *Ontmoet de Oudegracht* van Het Utrechts Archief (maart 2027).
De bezoeker vaart mee met de film uit 1929. Bij elk punt stopt de boot en sleept de bezoeker een lijn over het beeld: links 1929, rechts hoe het er nu uitziet.

- **Scherm voor bezoekers:** `index.php`. Huisstijl van Het Utrechts Archief, glazen bediening, logo, informatie en taal.
- **Beheer (CMS):** `admin/`, in dezelfde stijl als het scherm

### Huisstijl, logo en taal (index.php)

- **Huisstijl** van hetutrechtsarchief.nl:
  - **Kleuren:** rood `#d72f19` voor het logo en de belangrijkste knoppen, met een donkere onderrand `#cc4230`, zoals op de site van het archief. Groen `#247065` als tweede kleur.
  - **Vormen:** (bijna) rechte hoeken.
  - **Lettertype:** Akzidenz-Grotesk Next Pro (Regular, Medium, Bold), net als het archief. Die komt uit het Adobe Fonts webproject "Tijdvaart" (code `eei3sor`, staat in `includes/config.php`). Adobe levert de letter alleen online. Zonder internet wordt het vanzelf Inter (lokaal in `assets/vendor/inter`).
- **Logo:** wit op een rood vierkant, in de kop rechtsboven en groot in de wachtstand en de informatie (`assets/img/hua/`).
- **Informatie (i):** een pop-up over Het Utrechts Archief, de app en de maker, met alle bronnen (film, foto's, kaart).
- **Taal:** Nederlands en Engels. Kiezen in de uitleg bij de start of met de knop EN/NL in de kop. De teksten van de punten staan in het CMS (Engels mag leeg blijven, dan zie je Nederlands). De volgende bezoeker begint weer in het Nederlands.
- **Geluid:** geen. De film is stil, zoals in 1929.

### Glazen bediening ("liquid glass")

Gemaakt volgens de regels van Apple voor Liquid Glass (HIG: Materials, Color, Layout, Buttons):

- Glas alleen voor bediening en navigatie: de bedieningsbalk, de puntkaart, de labels en de vellen. De film en de kaart zijn inhoud en hebben geen glas.
- Helder glas boven het filmbeeld. Normaal, dikker glas waar veel tekst op staat.
- Een dimlaag van 35% achter de vellen.
- Kleur alleen op de belangrijkste knop (blauw, "prominent"). De rest is wit op glas.
- Capsules en ronde knoppen, minimaal 44pt om aan te raken. Elke knop reageert als je hem indrukt.
- De greep van de toen/nu lijn wordt een glazen lens zolang je hem vasthoudt: het beeld eronder wordt vergroot en gebogen, zoals bij schuifknoppen in iOS 26.
- Het licht van de film kleurt de achtergrond (zoals de "background extension" van Apple).
- Houdt rekening met de systeeminstellingen "minder beweging", "minder transparantie" en "meer contrast".

De lens werkt in Chrome en Edge. In andere browsers zie je een gewone glazen greep.
Lettertype: Inter (lokaal in `assets/vendor/inter`, licentie OFL), omdat SF Pro buiten Apple-apparaten niet gebruikt mag worden.


## Schooldocumenten

Planning: https://github.com/users/artem20051205/projects/4

- Week 1: [Debriefing](docs/Debriefing.txt), [Plan van aanpak](docs/plan-van-aanpak.md), [Offerte](docs/offerte.md), [Idee, film, punten en foto's](docs/week1.md), [Schetsen](docs/schetsen)
- Week 2: [Technisch ontwerp](docs/technisch-ontwerp.md), eerste versie van de website
- Week 3: kaart, CMS, inloggen, toen/nu, Nederlands en Engels, daarna de stijl en de werking van de eindversie
- [Testrapport](docs/testrapport.md) en [screenshots](docs/screenshots)

![Toen en nu](docs/screenshots/2-punt-toen-en-nu.jpg)

## Starten

**Met Docker** (dezelfde opzet als Module 5.1, vanuit de map `Yaar2`):

```
docker compose up
```

Open daarna http://localhost:8080/Module-6.1/

**Zonder Docker** (alleen PHP nodig):

```
./dev-server.ps1
```

Open daarna http://localhost:8000. Het script laadt `dev-router.php`. Die is nodig omdat de ingebouwde PHP-server zelf niet kan spoelen in de video. Met Apache (Docker of hosting) is de router niet nodig.

De database (SQLite, één bestand in `data/`) wordt bij de eerste keer openen vanzelf aangemaakt, met 9 startpunten.

## Beheer

Ga naar `/admin/`. De gebruikersnaam en het wachtwoord van de eerste beheerder staan in `includes/beheerder.php`.
Dat bestand staat niet op GitHub: kopieer `includes/beheerder.voorbeeld.php` naar `includes/beheerder.php` en kies een eigen wachtwoord.
Die worden alleen gebruikt als de database nog niet bestaat. **Kies een eigen wachtwoord vóór de oplevering.**

Een punt maken:

1. Speel de film af en zet hem stil op het goede beeld. Klik op **Zet punt hier**. De tijd wordt ingevuld en de speld springt al naar een goede plek op de kaart.
2. Sleep de speld naar de juiste plek op de gracht.
3. Upload een foto van nu en schuif hem met **Foto uitlijnen** over het filmbeeld.
4. Schrijf een korte tekst (ook voor kinderen) en eventueel meer uit het archief. Vul bij **Nummer** het nummer uit het bronmateriaal in (1, 1a, Start …).
5. Voeg bij **Foto's uit het archief** de foto's van hetutrechtsarchief.nl toe, met omschrijving, fotograaf en link.

Fotograaf en licentie komen automatisch in het colofon.

## Bronmateriaal van het archief

De punten volgen het bronmateriaal van Het Utrechts Archief (`Bronmateriaal_en_info.pdf`):

| Nr | Punt | Film |
|---|---|---|
| Start | Start van de vaart | 0:01,5 |
| 1 | Gaardbrug | 0:47 |
| 1a | De middeleeuwse werven en werfkelders | 0:59 |
| 1b | Café De Postillon | 1:04 |
| 1c | Lijnmarkt en Lichte Gaard | 1:18 |
| 2 | Maartensbrug | 1:36 |
| 2a | Vismarkt | 1:48,5 |
| 3 | Kalisbrug | 1:52 |
| 4 | Stadhuisbrug en het stadhuis (in de pdf nummer 5) | 2:28,5 |

- De lange teksten ("Meer uit het archief") zijn de teksten van het archief. De korte teksten en het Engels heb ik zelf gemaakt.
- Bij 1b en 1c staat in de pdf geen tekst. Die tekst komt uit de omschrijving van de foto's.
- 17 foto's uit het archief staan in `uploads/archief/` (maximaal 3 per punt). Ze verschijnen bij een punt links onder in beeld; tik erop voor de grote foto.
- Bij een punt zonder foto van nu is er geen toen/nu lijn, alleen de foto's uit het archief.
- Nieuwe installatie: punten, teksten en foto's komen uit `includes/startpunten.json`.

## Op het digibord

Open het scherm in Chrome in kioskmodus, bijvoorbeeld:

```
chrome.exe --kiosk --autoplay-policy=no-user-gesture-required http://localhost:8080/Module-6.1/
```

- **Wachtstand:** raakt niemand het scherm 90 seconden aan, dan gaat het terug naar «Raak aan om te varen».
- **Punten:** de boot vaart na 20 seconden vanzelf verder. Heeft de bezoeker de toen/nu lijn aangeraakt, dan alleen met de knop.
- **Stoppen:** de boot stopt alleen bij de bruggen (Start, 1, 2, 3, 4). De punten ertussen (1a, 1b, 1c, 2a) komen tijdens het varen even in beeld met een foto uit het archief. Tik erop om daar te stoppen.
- **Varen:** bovenin staat de volgende stop, met een balk die laat zien hoe ver het nog is.
- **Kaart:** bij een open punt zoomt de kaart in op dat punt, zodat de rondjes niet over elkaar vallen.
- Instellen kan in `includes/config.php`.

### De film

In de film is elk beeld een sleutelbeeld. Daardoor kan de film snel naar elk moment springen (2–30 ms in plaats van bijna een seconde), en het varen naar een punt loopt soepel. Zo gemaakt:

```
ffmpeg -i film-1929-vp9-origineel.mp4 -an -c:v libx264 -crf 24 -g 1 -pix_fmt yuv420p -movflags +faststart film-1929.mp4
```


## Mappen

```
index.php            scherm voor bezoekers
admin/               beheer: inloggen, punten, punt bewerken, verwijderen
includes/            config, database, inlog/csrf, gegevens voor de schermen (afgeschermd)
assets/js/kiosk.js   de werking van het scherm
assets/js/glass.js   licht van de film en de lens
assets/js/taal.js    Nederlands en Engels
assets/css           opmaak van het scherm (glass.css) en het beheer (admin.css)
assets/vendor/       Leaflet en Inter (lokaal, werkt zonder internet)
media/               de film uit 1929 (niet op GitHub, 96 MB)
docs/                schooldocumenten, testrapport en screenshots
uploads/             foto's van nu (geen php uitvoeren)
data/                sqlite database (afgeschermd)
punten-en-fotos.md   onderzoek: welke brug wanneer in de film, en foto's van nu
```

## Nog te doen

- **Kaart zonder internet:** de kaarttegels komen nu van OpenStreetMap (online). Vervang ze door een historische kaart uit het archief (`L.imageOverlay`), dan werkt alles offline.
- **Foto's van nu:** staan bij alle 6 punten en zijn uitgelijnd (Wikimedia Commons, makers in het colofon). Alleen "De werven" valt niet over het filmbeeld, die foto is van opzij genomen.
- **Teksten:** herschrijven met het bronmateriaal van het archief. Controleer of het dak op 1:50 bij de Vismarkt hoort.
- **Meer uit het archief:** daar kunnen ook foto's en kaarten bij.
- **Eindscherm «Straks»** en de introtekst: bewerkbaar maken in het beheer.
- **Wachtwoord wijzigen** in het beheer.
- **Testen op het echte digibord** (formaat, hoogte, aanraking).
