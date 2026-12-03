<?php
// alles wat de beheer pagina's nodig hebben: sessie, inlogcheck en csrf

require_once __DIR__ . '/db.php';

session_start([
    'cookie_httponly' => true,
    'cookie_samesite' => 'Lax',
]);

function is_ingelogd(): bool
{
    return !empty($_SESSION['beheerder_id']);
}

// zet bovenaan elke beheer pagina (behalve de login)
function vereis_login(): void
{
    if (!is_ingelogd()) {
        header('Location: index.php');
        exit;
    }
}

// token tegen het vervalsen van formulieren
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_veld(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function controleer_csrf(): void
{
    // geen code in de sessie (nieuwe sessie) telt ook als fout, anders is '' gelijk aan ''
    if (empty($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Ongeldig formulier. Ververs de pagina en probeer het opnieuw.');
    }
}

// korte melding voor de volgende pagina (bv. "Punt opgeslagen")
function zet_melding(string $tekst): void
{
    $_SESSION['melding'] = $tekst;
}

function pak_melding(): ?string
{
    $tekst = $_SESSION['melding'] ?? null;
    unset($_SESSION['melding']);
    return $tekst;
}
