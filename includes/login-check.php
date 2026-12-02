<?php
// zet dit bovenaan elke beheer-pagina
// niet ingelogd? dan naar de inlogpagina
require_once __DIR__ . '/db.php';

session_start();

if (empty($_SESSION['beheerder'])) {
    header('Location: login.php');
    exit;
}
