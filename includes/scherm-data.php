<?php
// gegevens voor de schermen van de bezoekers (index.php)

require_once __DIR__ . '/db.php';

$punten = haal_punten($pdo);
$archiefBeelden = haal_archief_beelden($pdo);

// alleen de velden die het scherm nodig heeft
$puntenVoorScherm = array_map(fn ($p) => [
    'id'          => (int) $p['id'],
    'nummer'      => $p['nummer'] ?? '',
    'titel'       => $p['titel'],
    'tijd'        => (float) $p['tijd'],
    'lat'         => (float) $p['lat'],
    'lng'         => (float) $p['lng'],
    'tekstKort'   => $p['tekst_kort'],
    'tekstLang'   => $p['tekst_lang'],
    'titelEn'     => $p['titel_en'] ?? '',
    'tekstKortEn' => $p['tekst_kort_en'] ?? '',
    'tekstLangEn' => $p['tekst_lang_en'] ?? '',
    'foto'        => $p['foto'] ? 'uploads/' . $p['foto'] : null,
    'fotoSchaal'  => (float) $p['foto_schaal'],
    'fotoX'       => (float) $p['foto_x'],
    'fotoY'       => (float) $p['foto_y'],
    // foto's uit het archief bij dit punt
    'beelden'     => array_map(fn ($b) => [
        'src'          => 'uploads/archief/' . $b['bestand'],
        'omschrijving' => $b['omschrijving'],
        'maker'        => $b['maker'],
    ], $archiefBeelden[(int) $p['id']] ?? []),
], $punten);

$instellingen = [
    'eindTijd'       => $config['eind_tijd'],
    'attractEind'    => $config['attract_eind'],
    'idleReset'      => $config['idle_reset'],
    'puntAutoVerder' => $config['punt_auto_verder'],
    'routeEind'      => $config['route_eind'],
];

// fotografen en licenties voor het colofon
$fotoCredits = array_values(array_filter(array_map(fn ($p) => [
    'titel'    => $p['titel'],
    'auteur'   => $p['foto_auteur'],
    'licentie' => $p['foto_licentie'],
], $punten), fn ($c) => $c['auteur'] !== ''));

// de gegevens als javascript in de pagina zetten
function scherm_script(array $punten, array $instellingen): string
{
    return '<script>'
        . 'window.PUNTEN = ' . json_encode($punten, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) . ';'
        . 'window.INSTELLINGEN = ' . json_encode($instellingen, JSON_HEX_TAG) . ';'
        . '</script>';
}
