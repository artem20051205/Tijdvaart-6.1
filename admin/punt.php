<?php
// punt toevoegen of bewerken
require_once __DIR__ . '/../includes/auth.php';
vereis_login();

$id = (int) ($_GET['id'] ?? 0);
$isNieuw = $id === 0;

$punt = [
    'nummer' => '', 'titel' => '', 'tijd' => '', 'lat' => '', 'lng' => '',
    'tekst_kort' => '', 'tekst_lang' => '',
    'titel_en' => '', 'tekst_kort_en' => '', 'tekst_lang_en' => '',
    'foto' => null, 'foto_auteur' => '', 'foto_licentie' => '', 'foto_bron' => '',
    'foto_schaal' => 1, 'foto_x' => 0, 'foto_y' => 0,
];

if (!$isNieuw) {
    $stmt = $pdo->prepare('SELECT * FROM punten WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $punt = $stmt->fetch();
    if (!$punt) {
        zet_melding('Dit punt bestaat niet (meer).');
        header('Location: punten.php');
        exit;
    }
}

// foto's uit het archief bij dit punt
$beelden = [];
if (!$isNieuw) {
    $stmt = $pdo->prepare('SELECT * FROM archief_beelden WHERE punt_id = :id ORDER BY volgorde, id');
    $stmt->execute([':id' => $id]);
    $beelden = $stmt->fetchAll();
}
$archiefMap = $config['uploads'] . '/archief';

// controleer een geüploade foto. geeft [tmp, extensie] terug, of null als er niets is gekozen
function controleer_foto(?array $upload, int $maxBytes, int $maxMb, array &$fouten): ?array
{
    if (!$upload || $upload['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($upload['error'] === UPLOAD_ERR_INI_SIZE || $upload['error'] === UPLOAD_ERR_FORM_SIZE || $upload['size'] > $maxBytes) {
        $fouten[] = 'De foto is te groot. Kies een foto kleiner dan ' . $maxMb . ' MB.';
        return null;
    }
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        $fouten[] = 'Het uploaden van de foto is mislukt. Probeer het opnieuw.';
        return null;
    }
    $info = @getimagesize($upload['tmp_name']);
    $extensies = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!$info || !isset($extensies[$info['mime']])) {
        $fouten[] = 'Dit bestand is geen foto. Gebruik een JPG, PNG of WebP.';
        return null;
    }
    return ['tmp' => $upload['tmp_name'], 'ext' => $extensies[$info['mime']]];
}

$fouten = [];
$maxBytes = $config['max_upload_mb'] * 1024 * 1024;
$licenties = ['CC0', 'Publiek domein', 'CC BY 3.0', 'CC BY 4.0', 'CC BY-SA 3.0', 'CC BY-SA 4.0', 'Eigen foto', 'Met toestemming'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // is het bestand groter dan de server toestaat, dan is $_POST helemaal leeg
    if (empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $fouten[] = 'De foto is te groot. Kies een foto kleiner dan ' . $config['max_upload_mb'] . ' MB.';
    } else {
        controleer_csrf();

        $invoer = [
            'nummer'        => trim($_POST['nummer'] ?? ''),
            'titel'         => trim($_POST['titel'] ?? ''),
            'tijd'          => trim($_POST['tijd'] ?? ''),
            'lat'           => trim($_POST['lat'] ?? ''),
            'lng'           => trim($_POST['lng'] ?? ''),
            'tekst_kort'    => trim($_POST['tekst_kort'] ?? ''),
            'tekst_lang'    => trim($_POST['tekst_lang'] ?? ''),
            'titel_en'      => trim($_POST['titel_en'] ?? ''),
            'tekst_kort_en' => trim($_POST['tekst_kort_en'] ?? ''),
            'tekst_lang_en' => trim($_POST['tekst_lang_en'] ?? ''),
            'foto_auteur'   => trim($_POST['foto_auteur'] ?? ''),
            'foto_licentie' => trim($_POST['foto_licentie'] ?? ''),
            'foto_bron'     => trim($_POST['foto_bron'] ?? ''),
            'foto_schaal'   => (float) ($_POST['foto_schaal'] ?? 1),
            'foto_x'        => (float) ($_POST['foto_x'] ?? 0),
            'foto_y'        => (float) ($_POST['foto_y'] ?? 0),
        ];

        if (mb_strlen($invoer['nummer']) > 8) $fouten[] = 'Het nummer is te lang (bijvoorbeeld 1, 1a of Start).';
        if ($invoer['titel'] === '') $fouten[] = 'Geef het punt een titel.';
        if (mb_strlen($invoer['titel']) > 80) $fouten[] = 'De titel is te lang (maximaal 80 tekens).';

        if ($invoer['tijd'] === '' || !is_numeric($invoer['tijd'])) {
            $fouten[] = 'Kies het moment in de film met de knop "Zet punt hier".';
        } elseif ((float) $invoer['tijd'] < 0 || (float) $invoer['tijd'] >= $config['eind_tijd']) {
            $fouten[] = 'Dit moment valt na het einde van de vaart. Kies een moment vóór de tunnel.';
        }

        if (!is_numeric($invoer['lat']) || !is_numeric($invoer['lng'])
            || abs((float) $invoer['lat'] - 52.09) > 0.1 || abs((float) $invoer['lng'] - 5.12) > 0.1) {
            $fouten[] = 'Zet de speld op de kaart op de juiste plek.';
        }

        if ($invoer['tekst_kort'] === '') $fouten[] = 'Schrijf een korte tekst voor de bezoekers.';
        if (mb_strlen($invoer['tekst_kort']) > 300) $fouten[] = 'De korte tekst is te lang (maximaal 300 tekens).';
        if (mb_strlen($invoer['titel_en']) > 80) $fouten[] = 'De Engelse titel is te lang (maximaal 80 tekens).';
        if (mb_strlen($invoer['tekst_kort_en']) > 300) $fouten[] = 'De Engelse korte tekst is te lang (maximaal 300 tekens).';

        if ($invoer['foto_bron'] !== '' && !preg_match('~^https?://~i', $invoer['foto_bron'])) {
            $fouten[] = 'De bron van de foto moet een link zijn die begint met http:// of https://.';
        }

        $invoer['foto_schaal'] = min(max($invoer['foto_schaal'], 0.5), 3);
        $invoer['foto_x'] = min(max($invoer['foto_x'], -50), 50);
        $invoer['foto_y'] = min(max($invoer['foto_y'], -50), 50);

        // foto controleren (nog niet opslaan)
        $nieuweFoto = controleer_foto($_FILES['foto'] ?? null, $maxBytes, $config['max_upload_mb'], $fouten);

        // foto's uit het archief: bestaande aanpassen en een nieuwe toevoegen
        $beeldInvoer = [];
        foreach ($beelden as $beeld) {
            $b = $_POST['beeld'][$beeld['id']] ?? [];
            $beeldInvoer[(int) $beeld['id']] = [
                'omschrijving' => trim($b['omschrijving'] ?? ''),
                'maker'        => trim($b['maker'] ?? ''),
                'bron'         => trim($b['bron'] ?? ''),
                'weg'          => !empty($b['weg']),
            ];
        }
        $nieuwArchief = controleer_foto($_FILES['archief_foto'] ?? null, $maxBytes, $config['max_upload_mb'], $fouten);
        $nieuwArchiefInvoer = [
            'omschrijving' => trim($_POST['archief_omschrijving'] ?? ''),
            'maker'        => trim($_POST['archief_maker'] ?? ''),
            'bron'         => trim($_POST['archief_bron'] ?? ''),
        ];
        foreach (array_merge(array_values($beeldInvoer), [$nieuwArchiefInvoer]) as $b) {
            if ($b['bron'] !== '' && !preg_match('~^https?://~i', $b['bron'])) {
                $fouten[] = 'De link naar een foto uit het archief moet beginnen met http:// of https://.';
                break;
            }
        }

        if (!$fouten) {
            $fotoBestand = $punt['foto'];
            $oudeFotoWeg = false;

            if ($nieuweFoto) {
                $naam = bin2hex(random_bytes(8)) . '.' . $nieuweFoto['ext'];
                if (!move_uploaded_file($nieuweFoto['tmp'], $config['uploads'] . '/' . $naam)) {
                    $fouten[] = 'De foto kon niet worden opgeslagen. Controleer of de map uploads schrijfbaar is.';
                } else {
                    $oudeFotoWeg = (bool) $fotoBestand;
                    $fotoBestand = $naam;
                }
            } elseif (!empty($_POST['foto_verwijderen']) && $fotoBestand) {
                $oudeFotoWeg = true;
                $fotoBestand = null;
            }

            if (!$fouten) {
                $velden = $invoer;
                $velden['tijd'] = round((float) $invoer['tijd'], 2);
                $velden['lat'] = (float) $invoer['lat'];
                $velden['lng'] = (float) $invoer['lng'];
                $velden['foto'] = $fotoBestand;

                if ($isNieuw) {
                    $sql = 'INSERT INTO punten (nummer, titel, tijd, lat, lng, tekst_kort, tekst_lang, titel_en, tekst_kort_en, tekst_lang_en,
                                                foto, foto_auteur, foto_licentie, foto_bron, foto_schaal, foto_x, foto_y)
                            VALUES (:nummer, :titel, :tijd, :lat, :lng, :tekst_kort, :tekst_lang, :titel_en, :tekst_kort_en, :tekst_lang_en,
                                    :foto, :foto_auteur, :foto_licentie, :foto_bron, :foto_schaal, :foto_x, :foto_y)';
                } else {
                    $sql = 'UPDATE punten SET nummer = :nummer, titel = :titel, tijd = :tijd, lat = :lat, lng = :lng, tekst_kort = :tekst_kort,
                                   tekst_lang = :tekst_lang, titel_en = :titel_en, tekst_kort_en = :tekst_kort_en,
                                   tekst_lang_en = :tekst_lang_en, foto = :foto, foto_auteur = :foto_auteur, foto_licentie = :foto_licentie,
                                   foto_bron = :foto_bron, foto_schaal = :foto_schaal, foto_x = :foto_x, foto_y = :foto_y,
                                   bijgewerkt = CURRENT_TIMESTAMP
                            WHERE id = :id';
                    $velden['id'] = $id;
                }
                $pdo->prepare($sql)->execute($velden);
                $puntId = $isNieuw ? (int) $pdo->lastInsertId() : $id;

                // foto's uit het archief bijwerken of verwijderen
                foreach ($beeldInvoer as $beeldId => $b) {
                    if ($b['weg']) {
                        $bestand = '';
                        foreach ($beelden as $beeld) if ((int) $beeld['id'] === $beeldId) $bestand = $beeld['bestand'];
                        $pdo->prepare('DELETE FROM archief_beelden WHERE id = :id AND punt_id = :punt')
                            ->execute([':id' => $beeldId, ':punt' => $puntId]);
                        if ($bestand !== '' && is_file($archiefMap . '/' . basename($bestand))) unlink($archiefMap . '/' . basename($bestand));
                    } else {
                        $pdo->prepare('UPDATE archief_beelden SET omschrijving = :o, maker = :m, bron = :b WHERE id = :id AND punt_id = :punt')
                            ->execute([':o' => $b['omschrijving'], ':m' => $b['maker'], ':b' => $b['bron'], ':id' => $beeldId, ':punt' => $puntId]);
                    }
                }

                // nieuwe foto uit het archief toevoegen
                if ($nieuwArchief) {
                    if (!is_dir($archiefMap)) mkdir($archiefMap, 0775, true);
                    $naam = 'hua-' . bin2hex(random_bytes(6)) . '.' . $nieuwArchief['ext'];
                    if (move_uploaded_file($nieuwArchief['tmp'], $archiefMap . '/' . $naam)) {
                        $volgende = $pdo->prepare('SELECT COALESCE(MAX(volgorde), 0) + 1 FROM archief_beelden WHERE punt_id = :id');
                        $volgende->execute([':id' => $puntId]);
                        $pdo->prepare('INSERT INTO archief_beelden (punt_id, bestand, omschrijving, maker, bron, volgorde)
                                       VALUES (:punt, :bestand, :o, :m, :b, :v)')
                            ->execute([':punt' => $puntId, ':bestand' => $naam, ':o' => $nieuwArchiefInvoer['omschrijving'],
                                       ':m' => $nieuwArchiefInvoer['maker'], ':b' => $nieuwArchiefInvoer['bron'],
                                       ':v' => (int) $volgende->fetchColumn()]);
                    }
                }

                if ($oudeFotoWeg && $punt['foto']) {
                    $oud = $config['uploads'] . '/' . basename($punt['foto']);
                    if (is_file($oud)) unlink($oud);
                }

                zet_melding('Punt "' . $invoer['titel'] . '" is opgeslagen.');
                header('Location: punten.php');
                exit;
            }
        }

        // bij een fout: ingevulde waarden laten staan
        $punt = array_merge($punt, $invoer);
    }
}

// voor de kaart en de gok van de plek: de andere punten
$anderePunten = array_values(array_map(fn ($p) => [
    'titel' => $p['titel'], 'tijd' => (float) $p['tijd'], 'lat' => (float) $p['lat'], 'lng' => (float) $p['lng'],
], array_filter(haal_punten($pdo), fn ($p) => (int) $p['id'] !== $id)));

$voorScript = [
    'tijd'       => $punt['tijd'] === '' ? null : (float) $punt['tijd'],
    'lat'        => $punt['lat'] === '' ? null : (float) $punt['lat'],
    'lng'        => $punt['lng'] === '' ? null : (float) $punt['lng'],
    'foto'       => $punt['foto'] ? '../uploads/' . $punt['foto'] : null,
    'anderen'    => $anderePunten,
    'routeEind'  => $config['route_eind'],
    'eindTijd'   => $config['eind_tijd'],
    'maxBytes'   => $maxBytes,
];
?>
<!DOCTYPE html>
<html lang="nl">
<head>
    <title><?= $isNieuw ? 'Nieuw punt' : 'Punt bewerken' ?> – Tijdvaart</title>
    <link rel="stylesheet" href="../assets/vendor/leaflet/leaflet.css">
<?php require __DIR__ . '/hoofd.php'; ?>
</head>
<body>
<?php require __DIR__ . '/kop.php'; ?>

<main class="inhoud" id="inhoud" tabindex="-1">
    <a class="terug" href="punten.php">← Alle punten</a>
    <h1><?= $isNieuw ? 'Nieuw punt' : e($punt['titel']) ?></h1>

    <?php if ($fouten): ?>
        <div class="melding melding-fout" role="alert">
            <p><strong>Nog niet opgeslagen:</strong></p>
            <ul><?php foreach ($fouten as $fout): ?><li><?= e($fout) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="punt-formulier" id="puntFormulier">
        <?= csrf_veld() ?>

        <div class="kolom">
            <section class="blok">
                <h2><span class="stap">1</span> Moment in de film</h2>

                <div class="film-kader" id="filmKader">
                    <video id="film" src="../<?= e($config['video']) ?>?v=<?= @filemtime(__DIR__ . '/../' . $config['video']) ?>" muted playsinline preload="auto"></video>
                    <div class="nu-laag" id="nuLaag" hidden><img id="nuFoto" alt="" draggable="false"></div>
                </div>

                <div class="uitlijnen" id="uitlijnen" hidden>
                    <p class="uitlijnen-tip">Sleep de foto over het filmbeeld. Scrollen = groter of kleiner.</p>
                    <label>Doorzichtig <input type="range" id="doorzicht" min="0" max="1" step="0.05" value="0.5"></label>
                    <label>Grootte <output id="schaalUit"></output>
                        <input type="range" name="foto_schaal" id="fotoSchaal" min="0.5" max="3" step="0.01" value="<?= e((string) $punt['foto_schaal']) ?>"></label>
                    <label>Links / rechts <output id="xUit"></output>
                        <input type="range" name="foto_x" id="fotoX" min="-50" max="50" step="0.5" value="<?= e((string) $punt['foto_x']) ?>"></label>
                    <label>Omhoog / omlaag <output id="yUit"></output>
                        <input type="range" name="foto_y" id="fotoY" min="-50" max="50" step="0.5" value="<?= e((string) $punt['foto_y']) ?>"></label>
                    <button type="button" class="knop knop-klein" id="uitlijnenReset">Terugzetten</button>
                </div>

                <div class="film-bediening">
                    <button type="button" class="knop knop-klein" id="afspelen">▶ Afspelen</button>
                    <input type="range" id="filmBalk" min="0" max="<?= (int) $config['eind_tijd'] ?>" step="0.1" value="0" aria-label="Plek in de film">
                    <span class="film-tijd" id="filmTijd">0:00.0</span>
                </div>
                <div class="film-stappen">
                    <button type="button" class="knop knop-klein" data-stap="-0.5">−½ s</button>
                    <button type="button" class="knop knop-klein" data-stap="0.5">+½ s</button>
                </div>

                <div class="zet-punt">
                    <button type="button" class="knop knop-hoofd knop-groot" id="zetPuntHier">Zet punt hier</button>
                    <p>Moment: <strong id="tijdTekst">nog niet gekozen</strong>
                        <button type="button" class="link-knop" id="naarMoment" hidden>bekijk</button></p>
                    <input type="hidden" name="tijd" id="tijd" value="<?= e((string) $punt['tijd']) ?>">
                </div>
            </section>

            <section class="blok">
                <h2><span class="stap">3</span> Foto van nu</h2>
                <label for="foto">Foto (max. <?= (int) $config['max_upload_mb'] ?> MB)</label>
                <input type="file" name="foto" id="foto" accept="image/jpeg,image/png,image/webp">
                <?php if ($punt['foto']): ?>
                    <label class="vinkje"><input type="checkbox" name="foto_verwijderen" value="1" id="fotoVerwijderen"> Huidige foto verwijderen</label>
                <?php endif; ?>

                <div class="velden-rij">
                    <div>
                        <label for="foto_auteur">Fotograaf</label>
                        <input id="foto_auteur" name="foto_auteur" value="<?= e($punt['foto_auteur']) ?>">
                    </div>
                    <div>
                        <label for="foto_licentie">Licentie</label>
                        <select id="foto_licentie" name="foto_licentie">
                            <option value="">Kies…</option>
                            <?php
                            $opties = $licenties;
                            if ($punt['foto_licentie'] !== '' && !in_array($punt['foto_licentie'], $opties, true)) $opties[] = $punt['foto_licentie'];
                            foreach ($opties as $licentie): ?>
                                <option <?= $licentie === $punt['foto_licentie'] ? 'selected' : '' ?>><?= e($licentie) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <label for="foto_bron">Bron (link)</label>
                <input id="foto_bron" name="foto_bron" type="url" placeholder="https://commons.wikimedia.org/…" value="<?= e($punt['foto_bron']) ?>">

            </section>

            <section class="blok">
                <h2><span class="stap">6</span> Foto's uit het archief</h2>
                <p class="uitleg">Deze foto's verschijnen in beeld als de boot bij dit punt is. Kies er het liefst niet meer dan drie.</p>

                <?php foreach ($beelden as $beeld): $bid = (int) $beeld['id']; ?>
                    <div class="archief-rij">
                        <img src="../uploads/archief/<?= e($beeld['bestand']) ?>" alt="">
                        <div>
                            <label for="b<?= $bid ?>o">Omschrijving</label>
                            <textarea id="b<?= $bid ?>o" name="beeld[<?= $bid ?>][omschrijving]" rows="2"><?= e($beeld['omschrijving']) ?></textarea>
                            <div class="velden-rij">
                                <div>
                                    <label for="b<?= $bid ?>m">Fotograaf</label>
                                    <input id="b<?= $bid ?>m" name="beeld[<?= $bid ?>][maker]" value="<?= e($beeld['maker']) ?>">
                                </div>
                                <div>
                                    <label for="b<?= $bid ?>b">Link naar het archief</label>
                                    <input id="b<?= $bid ?>b" name="beeld[<?= $bid ?>][bron]" type="url" value="<?= e($beeld['bron']) ?>">
                                </div>
                            </div>
                            <label class="vinkje"><input type="checkbox" name="beeld[<?= $bid ?>][weg]" value="1"> Deze foto verwijderen</label>
                        </div>
                    </div>
                <?php endforeach; ?>

                <h3>Foto toevoegen</h3>
                <label for="archief_foto">Foto (max. <?= (int) $config['max_upload_mb'] ?> MB)</label>
                <input type="file" name="archief_foto" id="archief_foto" accept="image/jpeg,image/png,image/webp">
                <label for="archief_omschrijving">Omschrijving</label>
                <textarea id="archief_omschrijving" name="archief_omschrijving" rows="2" placeholder="Wat zie je op de foto?"></textarea>
                <div class="velden-rij">
                    <div>
                        <label for="archief_maker">Fotograaf</label>
                        <input id="archief_maker" name="archief_maker">
                    </div>
                    <div>
                        <label for="archief_bron">Link naar het archief</label>
                        <input id="archief_bron" name="archief_bron" type="url" placeholder="https://hetutrechtsarchief.nl/beeld/…">
                    </div>
                </div>
            </section>
        </div>

        <div class="kolom">
            <section class="blok">
                <h2><span class="stap">2</span> Plek op de kaart</h2>
                <div class="beheer-kaart" id="kaart"></div>
                <input type="hidden" name="lat" id="lat" value="<?= e((string) $punt['lat']) ?>">
                <input type="hidden" name="lng" id="lng" value="<?= e((string) $punt['lng']) ?>">
            </section>

            <section class="blok">
                <h2><span class="stap">4</span> Teksten</h2>
                <label for="nummer">Nummer <span class="label">zoals in het bronmateriaal, bv. 1, 1a of Start</span></label>
                <input id="nummer" name="nummer" maxlength="8" value="<?= e($punt['nummer'] ?? '') ?>" placeholder="leeg = vanzelf tellen">

                <label for="titel">Titel</label>
                <input id="titel" name="titel" maxlength="80" required value="<?= e($punt['titel']) ?>" placeholder="Bijvoorbeeld: Maartensbrug">

                <label for="tekst_kort">Korte tekst <span class="teller" id="teller"></span></label>
                <textarea id="tekst_kort" name="tekst_kort" rows="4" maxlength="300" required
                          placeholder="Kort en simpel, zodat ook kinderen het snappen."><?= e($punt['tekst_kort']) ?></textarea>

                <label for="tekst_lang">Meer uit het archief</label>
                <textarea id="tekst_lang" name="tekst_lang" rows="8"
                          placeholder="Lege regel = nieuwe alinea"><?= e($punt['tekst_lang']) ?></textarea>
            </section>

            <section class="blok">
                <h2><span class="stap">5</span> Engels <span class="label">mag leeg</span></h2>

                <label for="titel_en">Titel</label>
                <input id="titel_en" name="titel_en" maxlength="80" lang="en" value="<?= e($punt['titel_en']) ?>" placeholder="For example: Maartensbrug">

                <label for="tekst_kort_en">Korte tekst</label>
                <textarea id="tekst_kort_en" name="tekst_kort_en" rows="4" maxlength="300" lang="en"><?= e($punt['tekst_kort_en']) ?></textarea>

                <label for="tekst_lang_en">Meer uit het archief</label>
                <textarea id="tekst_lang_en" name="tekst_lang_en" rows="6" lang="en"><?= e($punt['tekst_lang_en']) ?></textarea>
            </section>

            <div class="opslaan-balk">
                <a class="knop" href="punten.php">Annuleren</a>
                <button type="submit" class="knop knop-hoofd">Opslaan</button>
            </div>
        </div>
    </form>
</main>

<script>window.PUNT = <?= json_encode($voorScript, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;</script>
<script src="../assets/vendor/leaflet/leaflet.js"></script>
<script src="../assets/js/admin-punt.js?v=<?= filemtime(__DIR__ . "/../assets/js/admin-punt.js") ?>"></script>
</body>
</html>
