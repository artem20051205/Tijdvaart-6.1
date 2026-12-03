<?php
// alleen voor de ingebouwde php server (php -S), niet nodig met apache/docker.
// 1. de film moet "Range" verzoeken ondersteunen, anders kan de browser niet spoelen
// 2. data/ en includes/ afschermen, net als de .htaccess bij apache

$pad = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

if (preg_match('~^/(data|includes)/~', $pad)) {
    http_response_code(403);
    exit('Geen toegang');
}

$bestand = __DIR__ . $pad;
if (!preg_match('~\.(mp4|webm)$~i', $bestand) || !is_file($bestand)) {
    return false; // de ingebouwde server doet de rest
}

$grootte = filesize($bestand);
$start = 0;
$eind = $grootte - 1;

header('Accept-Ranges: bytes');
header('Content-Type: ' . (preg_match('~\.webm$~i', $bestand) ? 'video/webm' : 'video/mp4'));

if (isset($_SERVER['HTTP_RANGE']) && preg_match('/bytes=(\d*)-(\d*)/', $_SERVER['HTTP_RANGE'], $m)) {
    if ($m[1] === '') {
        $start = max(0, $grootte - (int) $m[2]);
    } else {
        $start = (int) $m[1];
        if ($m[2] !== '') $eind = min((int) $m[2], $grootte - 1);
    }
    if ($start > $eind) {
        http_response_code(416);
        header("Content-Range: bytes */$grootte");
        exit;
    }
    // per keer maximaal 2 MB sturen: deze server doet één verzoek tegelijk,
    // anders wachten foto's en andere bestanden tot de hele film binnen is
    $eind = min($eind, $start + 2 * 1024 * 1024 - 1);
    http_response_code(206);
    header("Content-Range: bytes $start-$eind/$grootte");
}

$over = $eind - $start + 1;
header('Content-Length: ' . $over);

$fp = fopen($bestand, 'rb');
fseek($fp, $start);
while ($over > 0 && !feof($fp) && !connection_aborted()) {
    $stuk = fread($fp, min(1048576, $over));
    echo $stuk;
    $over -= strlen($stuk);
    flush();
}
fclose($fp);
