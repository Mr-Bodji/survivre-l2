<?php
// Point de départ commun à toutes les pages : configuration, session, fonctions.
define('ROOT', dirname(__DIR__));

// On utilise config.php s'il existe, sinon le modèle config.example.php
require is_file(ROOT . '/config.php') ? ROOT . '/config.php' : ROOT . '/config.example.php';

// BASE_URL : si elle n'est pas fixée dans la configuration, on la déduit de l'emplacement du site
// (ex : le site est dans www/survivre-l2 -> BASE_URL = '/survivre-l2')
if (!defined('BASE_URL')) {
    $racine_web = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $racine_site = str_replace('\\', '/', (string) realpath(ROOT));
    $base = '';
    if ($racine_web !== '' && stripos($racine_site, $racine_web) === 0) {
        $base = substr($racine_site, strlen($racine_web));
    }
    define('BASE_URL', rtrim($base, '/'));
}

// Pas d'exceptions : on teste nous-mêmes les erreurs (style procédural)
mysqli_report(MYSQLI_REPORT_OFF);

session_start();

require ROOT . '/includes/db.php';
require ROOT . '/includes/auth.php';
require ROOT . '/includes/smtp.php';
require ROOT . '/includes/game.php';
