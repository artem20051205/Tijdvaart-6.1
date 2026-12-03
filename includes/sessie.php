<?php
// sessie starten en formulieren beveiligen tegen CSRF
// CSRF = een andere website laat jouw browser stiekem een formulier naar ons CMS sturen
// daarom krijgt elk formulier een geheime code (token) die alleen wij kennen
require_once __DIR__ . '/db.php';

session_start();

// een geheime code maken, één keer per sessie
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// elk formulier dat verstuurd wordt (POST) moet de goede code hebben
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Dit formulier is verlopen. Ga terug en probeer het opnieuw.');
    }
}

// het verborgen veld met de code, zet dit in elk formulier
function csrf_veld()
{
    return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
}
