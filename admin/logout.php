<?php
// uitloggen: de sessie leegmaken
// alleen met het formulier (POST), dan kan een andere site je niet uitloggen
require_once __DIR__ . '/../includes/sessie.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $_SESSION = [];
    session_destroy();
}

header('Location: login.php');
