<?php
// En-tête commun à toutes les pages. Variable attendue : $titre
$theme = $_COOKIE['theme'] ?? 'jungle';   // le thème choisi est mémorisé dans un cookie
if (!in_array($theme, ['jungle', 'nuit', 'mangue'], true)) {
    $theme = 'jungle';
}
$moi = utilisateur_courant();
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($titre ?? 'Jeu') ?> | Survivre en L2</title>
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="theme-<?= e($theme) ?>">
  <nav class="menu">
    <a class="logo" href="<?= e(url('index.php')) ?>">🎓 Survivre en L2</a>
    <a href="<?= e(url('pages/classement.php')) ?>">Classement</a>
    <?php if ($moi): ?>
      <a href="<?= e(url('pages/profil.php')) ?>">Profil (<?= e($moi['pseudo']) ?>)</a>
      <?php if ($moi['role'] === 'admin'): ?>
        <a href="<?= e(url('admin/index.php')) ?>">Admin</a>
      <?php endif; ?>
      <form class="en-ligne" method="post" action="<?= e(url('pages/deconnexion.php')) ?>">
        <?= csrf_champ() ?>
        <button type="submit" class="lien">Déconnexion</button>
      </form>
    <?php else: ?>
      <a href="<?= e(url('pages/connexion.php')) ?>">Connexion</a>
      <a href="<?= e(url('pages/inscription.php')) ?>">Inscription</a>
    <?php endif; ?>
  </nav>
  <main class="contenu">
    <?php foreach (flash_lire() as $flash): ?>
      <p class="flash flash-<?= e($flash['type']) ?>"><?= e($flash['texte']) ?></p>
    <?php endforeach; ?>
