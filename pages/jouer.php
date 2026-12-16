<?php
// Traite un clic sur une action (ou sur "Recommencer"), puis revient à l'accueil.
require __DIR__ . '/../includes/init.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    rediriger('index.php');
}
csrf_verifier();
$moi = exiger_connexion();

// Recommencer une partie : on remet les jauges à zéro (les victoires et badges restent)
if (isset($_POST['recommencer'])) {
    db_executer('UPDATE users SET energie = 60, moral = 60, projet = 0 WHERE id = ?', 'i', [$moi['id']]);
    unset($_SESSION['message_jeu']);
    rediriger('index.php');
}

if (est_finie($moi)) {
    message_flash('La partie est finie. Clique sur Recommencer.', 'erreur');
    rediriger('index.php');
}

$action_id = filter_var($_POST['action_id'] ?? null, FILTER_VALIDATE_INT);
$action = $action_id ? db_select_un('SELECT * FROM actions WHERE id = ?', 'i', [$action_id]) : null;
if (!$action) {
    message_flash('Action inconnue.', 'erreur');
    rediriger('index.php');
}

$resultat = jouer_action($moi, $action);
$_SESSION['message_jeu'] = $resultat['message'];
foreach ($resultat['badges'] as $badge) {
    message_flash('Nouveau badge : ' . $badge['emoji'] . ' ' . $badge['nom'], 'ok');
}
rediriger('index.php');
