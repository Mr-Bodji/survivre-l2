<?php
// Profil : thème (cookie : ajout / modification / suppression) et suppression du compte.
require __DIR__ . '/../includes/init.php';

$moi = exiger_connexion();
$themes = ['jungle' => 'Jungle', 'nuit' => 'Nuit', 'mangue' => 'Mangue'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $operation = $_POST['operation'] ?? '';

    // COOKIE : choisir (ajout ou modification) le thème
    if ($operation === 'theme') {
        $choix = $_POST['theme'] ?? '';
        if (array_key_exists($choix, $themes)) {
            setcookie('theme', $choix, [
                'expires' => time() + 30 * 24 * 3600,   // valable 30 jours
                'path' => '/',
                'samesite' => 'Lax',
            ]);
            message_flash('Thème « ' . $themes[$choix] . ' » enregistré dans un cookie.', 'ok');
        }
        rediriger('pages/profil.php');
    }

    // COOKIE : supprimer le thème (on met une date d'expiration dans le passé)
    if ($operation === 'theme_reset') {
        setcookie('theme', '', ['expires' => time() - 3600, 'path' => '/']);
        message_flash('Cookie du thème supprimé.', 'ok');
        rediriger('pages/profil.php');
    }

    // Suppression du compte (avec confirmation par mot de passe)
    if ($operation === 'supprimer_compte') {
        $mot_de_passe = $_POST['mot_de_passe'] ?? '';
        $ligne = db_select_un('SELECT mot_de_passe FROM users WHERE id = ?', 'i', [$moi['id']]);
        if ($ligne && password_verify($mot_de_passe, $ligne['mot_de_passe'])) {
            db_executer('DELETE FROM users WHERE id = ?', 'i', [$moi['id']]);
            $_SESSION = [];
            session_destroy();
            session_start();
            message_flash('Ton compte a été supprimé.', 'ok');
            rediriger('index.php');
        }
        message_flash('Mot de passe incorrect : compte non supprimé.', 'erreur');
        rediriger('pages/profil.php');
    }
}

$titre = 'Profil';
$theme_actuel = $_COOKIE['theme'] ?? '';
include __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Profil</h1>
  <p>Pseudo : <strong><?= e($moi['pseudo']) ?></strong> · Email : <?= e($moi['email']) ?></p>
  <p>Victoires : <?= (int) $moi['victoires'] ?> · Défaites : <?= (int) $moi['defaites'] ?></p>
</section>

<section class="carte formulaire">
  <h2>Thème du site (cookie)</h2>
  <p>Cookie actuel : <strong><?= $theme_actuel !== '' ? e($theme_actuel) : 'aucun' ?></strong></p>
  <form method="post">
    <?= csrf_champ() ?>
    <input type="hidden" name="operation" value="theme">
    <label for="theme">Choisir un thème</label>
    <select id="theme" name="theme">
      <?php foreach ($themes as $cle => $nom): ?>
        <option value="<?= e($cle) ?>" <?= $cle === $theme_actuel ? 'selected' : '' ?>><?= e($nom) ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit">Enregistrer</button>
  </form>
  <form method="post">
    <?= csrf_champ() ?>
    <input type="hidden" name="operation" value="theme_reset">
    <button type="submit">Supprimer le cookie</button>
  </form>
</section>

<section class="carte formulaire">
  <h2>Supprimer mon compte</h2>
  <p>Action définitive : ta progression et tes badges seront effacés.</p>
  <form method="post" onsubmit="return confirm('Supprimer définitivement ton compte ?');">
    <?= csrf_champ() ?>
    <input type="hidden" name="operation" value="supprimer_compte">
    <label for="mdp">Confirme avec ton mot de passe</label>
    <input id="mdp" name="mot_de_passe" type="password" required>
    <button type="submit" class="danger">Supprimer mon compte</button>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
