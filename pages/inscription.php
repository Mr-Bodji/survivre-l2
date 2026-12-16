<?php
// Création d'un compte utilisateur + mail de bienvenue (SMTP).
require __DIR__ . '/../includes/init.php';

$titre = 'Inscription';
$erreurs = [];
$pseudo = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $pseudo = trim($_POST['pseudo'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $mot_de_passe = $_POST['mot_de_passe'] ?? '';

    // Validation des données
    if (!preg_match('/^[A-Za-z0-9_-]{3,20}$/', $pseudo)) {
        $erreurs[] = 'Pseudo : 3 à 20 caractères (lettres, chiffres, - et _).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $erreurs[] = 'Adresse email invalide.';
    }
    if (strlen($mot_de_passe) < 8) {
        $erreurs[] = 'Mot de passe : 8 caractères minimum.';
    }

    if (!$erreurs) {
        $cree = db_executer(
            'INSERT INTO users (pseudo, email, mot_de_passe) VALUES (?, ?, ?)',
            'sss',
            [$pseudo, $email, password_hash($mot_de_passe, PASSWORD_DEFAULT)]
        );

        if ($cree) {
            // Connexion automatique
            session_regenerate_id(true);
            $_SESSION['user_id'] = $cree['id'];

            // Mail de bienvenue
            $corps = "Bienvenue $pseudo !\n\nTon compte Survivre en L2 est créé. Rends ton projet avant que tout s'effondre.\n";
            if (envoyer_mail($email, 'Bienvenue dans Survivre en L2', $corps)) {
                message_flash('Compte créé, un mail de bienvenue t\'a été envoyé.', 'ok');
            } else {
                message_flash('Compte créé, mais le mail n\'a pas pu être envoyé.', 'erreur');
            }
            rediriger('index.php');
        } elseif (db_derniere_erreur() === 1062) {
            $erreurs[] = 'Ce pseudo ou cet email est déjà utilisé.';
        } else {
            $erreurs[] = 'Erreur technique, réessaie plus tard.';
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>
<section class="carte formulaire">
  <h1>Inscription</h1>
  <?php foreach ($erreurs as $erreur): ?>
    <p class="flash flash-erreur"><?= e($erreur) ?></p>
  <?php endforeach; ?>
  <form method="post">
    <?= csrf_champ() ?>
    <label for="pseudo">Pseudo</label>
    <input id="pseudo" name="pseudo" type="text" value="<?= e($pseudo) ?>" required>
    <label for="email">Email</label>
    <input id="email" name="email" type="email" value="<?= e($email) ?>" required>
    <label for="mot_de_passe">Mot de passe (8 caractères minimum)</label>
    <input id="mot_de_passe" name="mot_de_passe" type="password" required>
    <button type="submit">Créer mon compte</button>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
