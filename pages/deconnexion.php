<?php
// Déconnexion (en POST, car cela modifie l'état de la session).
require __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $_SESSION = [];
    session_destroy();
    session_start();
    message_flash('Tu es déconnecté.', 'ok');
}
rediriger('index.php');
