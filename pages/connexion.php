<?php
// Connexion : on vérifie le mot de passe, puis on ouvre une session.
require __DIR__ . '/../includes/init.php';

$titre = 'Connexion';
$erreur = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $pseudo = trim($_POST['pseudo'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    $user = db_select_un('SELECT id, mot_de_passe FROM users WHERE pseudo = ?', 's', [$pseudo]);

    if ($user && password_verify($mot_de_passe, $user['mot_de_passe'])) {
        session_regenerate_id(true);   // nouvel identifiant de session (sécurité)
        $_SESSION['user_id'] = $user['id'];
        rediriger('index.php');
    }
    $erreur = 'Pseudo ou mot de passe incorrect.';
}

include __DIR__ . '/../includes/header.php';
?>
<section class="carte formulaire">
  <h1>Connexion</h1>
  <?php if ($erreur): ?>
    <p class="flash flash-erreur"><?= e($erreur) ?></p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_champ() ?>
    <label for="pseudo">Pseudo</label>
    <input id="pseudo" name="pseudo" type="text" required>
    <label for="mot_de_passe">Mot de passe</label>
    <input id="mot_de_passe" name="mot_de_passe" type="password" required>
    <button type="submit">Se connecter</button>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
