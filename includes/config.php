<?php
// algemene instellingen van de applicatie

return [
    // de film uit 1929 (Polygoon, collectie Het Utrechts Archief)
    'video'          => 'media/film-1929.mp4',

    // na deze seconde zit de boot in de donkere tunnel onder de Stadhuisbrug,
    // daar laten we het eindscherm ("Straks") zien
    'eind_tijd'      => 156,

    // in de wachtstand (attract mode) loopt de film tot hier en begint dan opnieuw
    'attract_eind'   => 150,

    // waar de boot is als de film eindigt. null = vanzelf: een klein stukje na het laatste punt
    // (de film eindigt onder de Stadhuisbrug). zelf instellen kan ook, bv. [52.0916, 5.1194]
    'route_eind'     => null,

    // seconden zonder aanraking voordat het scherm teruggaat naar de wachtstand
    'idle_reset'     => 90,

    // seconden dat een punt open blijft voordat de boot zelf verder vaart
    'punt_auto_verder' => 20,

    // lettertype van het archief (Akzidenz-Grotesk Next) via een eigen Adobe Fonts webproject.
    // vul hier de code van je project in, bijvoorbeeld 'abc1def' uit https://use.typekit.net/abc1def.css
    // leeg laten = Inter. zonder internet valt de site ook vanzelf terug op Inter
    'adobe_fonts_kit' => 'eei3sor',

    // sqlite database (één bestand, werkt zonder databaseserver en zonder internet)
    'database'       => __DIR__ . '/../data/oudegracht.sqlite',

    // map voor geüploade foto's "nu"
    'uploads'        => __DIR__ . '/../uploads',
    'max_upload_mb'  => 8,

    // eerste beheerder, wordt alleen aangemaakt als er nog geen beheerder is.
    // staat in beheerder.php (niet op GitHub). zie beheerder.voorbeeld.php
    'standaard_admin' => require (file_exists(__DIR__ . '/beheerder.php')
        ? __DIR__ . '/beheerder.php'
        : __DIR__ . '/beheerder.voorbeeld.php'),
];
