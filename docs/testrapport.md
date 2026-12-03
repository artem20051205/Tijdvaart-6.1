# Testrapport

Naam: Artem
Project: Tijdvaart
Datum: 2 december 2026

## Hoe ik getest heb

- Website: in de browser (Chromium) op `http://localhost:8080/Module-6.1/`, scherm 1280 x 800.
- CMS: in de browser en met `curl` (zo kan ik ook "foute" verzoeken sturen, zoals een formulier zonder code).
- Server: Docker met PHP 8.3 en SQLite.

Bij elke test schrijf ik wat ik verwacht en wat er echt gebeurde.

## Website

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 1 | Pagina openen | Startscherm "Raak aan om te varen" | Goed |
| 2 | Op het startscherm tikken | Startscherm weg, film speelt | Goed |
| 3 | Op knop 3 (Kalisbrug) tikken | Film springt naar 1:52 en stopt, tekst van de Kalisbrug | Goed |
| 4 | Film loopt over een punt | Film stopt vanzelf bij het punt | Goed (stopt op 1:52) |
| 5 | Toen/nu-lijn verslepen met de muis | Links 1929, rechts de foto van nu, lijn volgt de muis | Goed |
| 6 | "Verder varen" | Foto weg, film speelt verder en stopt niet meteen weer | Goed |
| 7 | Boot op de kaart | Boot vaart mee met de film | Goed |
| 8 | Play/pauze-knop onder de film | Film start en stopt, teken wisselt (▶ / ❚❚) | Goed |
| 9 | Tijdlijn naar 1:00 schuiven | Film springt naar 1:00, tekst van het goede punt | Goed |
| 10 | Knop "English" | Alle teksten in het Engels, knop wordt "Nederlands" | Goed |
| 11 | Punt zonder Engelse tekst | Nederlandse tekst blijft staan | Goed |
| 12 | "Meer uit het archief" | Venster met lange tekst (3 alinea's) en 3 oude foto's | Goed |
| 13 | Op een oude foto tikken | Foto wordt groot, nog een keer tikken = klein | Goed |
| 14 | Venster sluiten | Venster weg | Goed |
| 15 | i-knop | Colofon met archief, app, maker en bronnen (NL en EN) | Goed |
| 16 | 90 seconden niets doen (film stil) | Startscherm terug, film op 0:00, taal Nederlands, vensters dicht | Goed (echt 90 seconden gewacht) |
| 17 | 90 seconden niets doen terwijl de film speelt | Niet opnieuw beginnen | Goed |
| 18 | Foutmeldingen in de console | Geen | Goed, geen fouten |

## CMS

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 19 | Beheer-pagina's openen zonder in te loggen | Doorsturen naar de inlogpagina | Goed (alle pagina's) |
| 20 | Inloggen met fout wachtwoord | Melding "Gebruikersnaam of wachtwoord klopt niet." | Goed |
| 21 | Inloggen met goed wachtwoord | Lijst met punten | Goed |
| 22 | Wachtwoord in de database | Niet leesbaar (hash) | Goed |
| 23 | Formulier sturen zonder CSRF-code | Geweigerd (403) | Goed (inloggen, verwijderen) |
| 24 | Formulier sturen met een foute CSRF-code | Geweigerd (403) | Goed |
| 25 | Punt verwijderen zonder in te loggen | Niets verwijderd | Goed |
| 26 | Punt bewerken en opslaan | Wijziging staat op de website | Goed |
| 27 | Lange tekst NL en EN opslaan | Staat goed op de website | Goed |
| 28 | Foto van nu uploaden | Foto staat bij het punt en op de website | Goed |
| 29 | PHP-bestand uploaden als foto (`x.jpg`) | Geweigerd: "Alleen JPG, PNG of WEBP." | Goed |
| 30 | Foto uit het archief toevoegen | Foto in de lijst en op de website | Goed |
| 31 | Archief-foto met link `javascript:...` | Geweigerd: link moet met https:// beginnen | Goed |
| 32 | Archief-foto verwijderen | Weg uit de lijst én het bestand is weg | Goed |
| 33 | Punt verwijderen | Punt, foto van nu en archief-foto's weg | Goed |
| 34 | Tekst met `<script>` als titel | Komt als gewone tekst op de pagina, wordt niet uitgevoerd | Goed |
| 35 | Uitloggen | Terug naar inloggen, beheer niet meer open | Goed |
| 36 | Uitloggen via een link (GET) | Werkt niet, alleen met de knop (POST) | Goed |

## Beveiliging van mappen

| Nr | Wat test ik | Verwacht | Resultaat |
|---|---|---|---|
| 37 | `data/tijdvaart.sqlite` openen in de browser | Geweigerd (403) | Goed |
| 38 | `includes/config.php` openen | Geweigerd (403) | Goed |
| 39 | Een PHP-bestand in `uploads/` uitvoeren | Geweigerd (403) | Goed |

## Wat ik heb gevonden en verbeterd

- In de lijst met punten stond de lijn onder "Acties" niet recht. Dat kwam door `display: flex` op een tabelcel. Ik heb de knoppen in een `div` gezet. Nu is het goed.
- De gewone knoppen van de video zaten onder de toen/nu-foto en waren te klein voor een vinger. Ik heb eigen, grote knoppen onder de film gemaakt.
- Uitloggen ging eerst met een link. Een andere website kon je dan uitloggen. Nu gaat het met een formulier met CSRF-code.

## Nog niet getest

- Op het echte touchscreen (digibord) van het archief. Dat doe ik voor de presentatie.
- Met een vinger: ik heb met de muis getest. De knoppen zijn minstens 48 px groot.
- Wat er gebeurt als het internet uitvalt: dan laadt de kaart (OpenStreetMap) niet.

## Screenshots

Zie de map [screenshots](screenshots).
