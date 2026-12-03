<?php // gedeeld stuk van de <head> voor het beheer: lettertype en opmaak, zelfde stijl als het scherm ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" href="../assets/img/hua/logo-web.svg">
    <?php if (preg_match('/^[a-z0-9]{5,12}$/', $config['adobe_fonts_kit'] ?? '')): ?>
        <link rel="stylesheet" href="https://use.typekit.net/<?= e($config['adobe_fonts_kit']) ?>.css" media="print" onload="this.media='all'">
    <?php endif; ?>
    <link rel="stylesheet" href="../assets/css/admin.css?v=<?= filemtime(__DIR__ . "/../assets/css/admin.css") ?>">
