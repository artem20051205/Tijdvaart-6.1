# Testrapport

Naam: Artem
Project: Tijdvaart
Datum: 3 december 2026

## Hoe ik getest heb

- Website: in de browser (Chromium) op `http://localhost:8080/Module-6.1/`, scherm 1280 x 800.
- CMS: in de browser en met `curl` (zo kan ik ook "foute" verzoeken sturen, zoals een formulier zonder code).
- Server: Docker met PHP 8.3 en SQLite.
- Ik heb de website naast de eindversie gelegd en de schermen vergeleken. Ze zien er hetzelfde uit en werken hetzelfde.

Bij elke test schrijf ik wat ik verwacht en wat er echt gebeurde.

## Scherm voor bezoekers

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 1 | Pagina openen | Wachtstand met logo, "Vaar mee door de Oudegracht" en de film op de achtergrond | Goed |
| 2 | Op de wachtstand tikken | Uitleg met 3 stappen en keuze Nederlands / English | Goed |
| 3 | "Start de vaart" | Uitleg weg, boot staat bij "Start van de vaart" | Goed |
| 4 | Toen/nu bij een punt | Links 1929, rechts de foto van nu, "Sleep de lijn" | Goed |
| 5 | "Verder varen" | Film speelt en stopt vanzelf bij het volgende punt (1a: werven) | Goed |
| 6 | Op punt 2 op de kaart tikken | Boot vaart snel door de film naar 1:36 en stopt bij de Maartensbrug | Goed |
| 7 | Foto's uit het archief bij een punt | Kleine foto's links onder in beeld | Goed (3 bij de Maartensbrug) |
| 8 | "Meer uit het archief" | Grote foto, kleine foto's eronder en de lange tekst | Goed |
| 9 | "Terug naar de vaart" | Venster weg | Goed |
| 10 | Knop EN | Titel en knoppen in het Engels ("Sail on") | Goed |
| 11 | i-knop | Informatie met logo, archief, app, maker en bronnen | Goed |
| 12 | Punt 20 seconden open laten | Boot vaart vanzelf verder | Goed |
| 13 | Tijdlijn | Rondjes voor alle 9 punten, het gevaren stuk wordt wit en het huidige punt rood | Goed |
| 14 | Foutmeldingen in de console | Geen | Goed, geen fouten |
| 14a | Van Start naar de Gaardbrug varen | Bovenin "Volgende stop: Gaardbrug" met een balk die vol loopt | Goed |
| 14b | Langs 1a, 1b, 1c en 2a varen | Boot stopt niet, kaartje "Je vaart langs" met foto, 8 seconden | Goed |
| 14c | Op het kaartje "Je vaart langs" tikken | Boot vaart terug en het punt gaat open | Goed (Vismarkt) |

## CMS

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 15 | Beheer-pagina's openen zonder in te loggen | Doorsturen naar de inlogpagina | Goed (punten, punt, verwijderen) |
| 16 | Punt verwijderen zonder in te loggen | Niets verwijderd | Goed, nog steeds 9 punten |
| 17 | Inloggen met fout wachtwoord | Melding "Gebruikersnaam of wachtwoord klopt niet." | Goed |
| 18 | Inloggen zonder CSRF-code | Geweigerd | Eerst fout, nu goed (zie hieronder) |
| 19 | Inloggen met goed wachtwoord | Lijst met 9 punten, met nummer en foto | Goed |
| 20 | Punt bewerken openen | 6 stappen: moment in de film, plek op de kaart, foto van nu, teksten, Engels, foto's uit het archief | Goed, geen PHP-fouten |
| 21 | Uitloggen | Terug naar inloggen | Goed |

## Beveiliging van mappen

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 22 | `data/oudegracht.sqlite` openen in de browser | Geweigerd (403) | Goed |
| 23 | `includes/config.php` en `includes/beheerder.php` openen | Geweigerd (403) | Goed |
| 24 | Map `uploads/` bekijken | Geen lijst met bestanden (403) | Goed |

## Wat ik heb gevonden en verbeterd

- **Lang niets, daarna steeds stoppen.** Na de start duurde het 45 seconden tot het eerste punt, daarna stopte de boot soms al na 5 seconden (1a en 1b, 2a en 3). Nu stopt de boot alleen bij de bruggen, de punten ertussen komen voorbij in een kaartje, en bovenin staat altijd de volgende stop.
- **Rondjes over elkaar op de kaart.** Bij een open punt is de kaart klein. Nu zoomt de kaart in op het punt en zijn de tussenpunten kleine stippen. De kleine overzichtskaart in de hoek is weg.
- **Foto van nu paste niet bij Vismarkt (2a) en Stadhuisbrug (4).** De foto's zijn dichter bij de brug genomen. Ik heb film en foto over elkaar gelegd (ffmpeg) en het punt iets later in de film gezet (1:48,5 en 2:28,5), en de foto vergroot en verschoven (Stadhuisbrug 1,3 keer, 14% omlaag).
- **"1929" viel buiten beeld.** Het label stond in het 4:3-beeld, dat links en rechts wordt afgesneden. Nu staat het in het zichtbare deel.

- **Inloggen zonder CSRF-code werkte.** Bij een nieuwe sessie is er nog geen code. Dan vergeleek de controle een lege code met een lege code, en dat is "gelijk". Nu telt een lege code als fout (`includes/auth.php`). Het formulier geeft dan "Ongeldig formulier".
- **Wachtwoord niet op GitHub.** In de eindversie stond het wachtwoord van de eerste beheerder in `config.php`. Nu staat het in `includes/beheerder.php`, en dat bestand staat in `.gitignore`.

## Toegankelijkheid (WCAG 2.1, niveau AA)

Ik heb de website en het CMS nagelopen met de 50 succescriteria van WCAG 2.1 AA.
De meeste criteria waren al goed (zoals `lang`, `<title>`, labels, `autocomplete`, zichtbare focus, meldingen met `role="status"` en bevestigen voor verwijderen).
Dit heb ik verbeterd:

| Nr | Criterium | Wat was fout | Wat ik heb gedaan | Getest |
|---|---|---|---|---|
| 1.1.1 | Niet-tekstuele content | Foto van nu had een lege `alt` | `alt` is nu bv. "Gaardbrug, nu" (ook in het Engels) | Goed |
| 1.2.1 | Alleen video | Geen beschrijving van de stille film | Beschrijving voor schermlezers, gekoppeld met `aria-describedby` | Goed |
| 1.4.4 | Tekst vergroten | Inzoomen met twee vingers maakt het kioskscherm onbruikbaar | Bewust uit (`user-scalable=no`): bezoekers zoomen per ongeluk in en kunnen niet terug. Het scherm is groot en de tekst is al groot. Inzoomen in de browser (Ctrl +) tot 200% werkt wel: dan staat alles onder elkaar | Bewuste keuze |
| 1.4.10 | Reflow | Op 320px viel de puntkaart weg | Op een smal scherm staat alles onder elkaar en kun je scrollen. CMS past ook | Goed, geen zijwaarts scrollen |
| 2.1.1 | Toetsenbord | Wachtstand, toen/nu lijn en kaart alleen met aanraken | Wachtstand met Enter of spatie, lijn met de pijltjes (Shift = grotere stap), punten op de kaart met Tab en Enter | Goed |
| 2.2.1 | Tijdslimiet | Na 90 seconden zonder waarschuwing terug naar het begin | 20 seconden ervoor: "Ben je er nog?" met aftellen en een knop. Elke aanraking of toets geeft weer de volle tijd | Goed |
| 2.2.2 | Pauzeren | Film in de wachtstand loopt altijd | Met "minder beweging" staat hij stil; tikken of Enter stopt hem | Goed |
| 2.4.1 | Blokken overslaan | Geen skip-link in het CMS | "Naar de inhoud" als eerste link, zichtbaar bij focus | Goed |
| 2.5.2 | Aanwijzer annuleren | Tijdlijn reageerde al bij indrukken | Reageert nu pas bij loslaten | Goed |
| 2.5.3 | Label in naam | Knop "NL" heette "Nederlands" | Naam is nu "NL – Nederlands" / "EN – English" | Goed |
| 4.1.2 | Naam, rol, waarde | Tijdlijn had `role="slider"` zonder waarde | Nu een groep met knoppen. De lijn is een echte slider met `aria-valuenow` | Goed |

Ook: bij het openen van een venster gaat de focus erin, bij sluiten terug naar waar je was.

Nog niet gemeten:

- **1.4.3 / 1.4.11 Contrast:** de rode knop met witte tekst is 4,9:1 (goed). Witte en grijze tekst op het glas boven de film hangt af van het beeld. Dat wil ik nog meten op screenshots.
- **1.3.4 Weergavestand:** een staand scherm (digibord rechtop) heb ik niet getest.

## Nog niet getest

- Op het echte touchscreen (digibord) van het archief. Dat doe ik voor de presentatie.
- Met een vinger: ik heb met de muis getest.
- 90 seconden niets doen: in deze versie niet opnieuw gemeten (de instelling staat in `includes/config.php`, `idle_reset`).
- Foto's uploaden in het nieuwe CMS.
- Zonder internet: dan laden de kaart en het lettertype van Adobe niet (Inter blijft wel).

## Screenshots

Zie de map [screenshots](screenshots).
