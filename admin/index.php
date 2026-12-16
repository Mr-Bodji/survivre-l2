<?php
// Tableau de bord de l'administration (accès réservé aux admins).
require __DIR__ . '/../includes/init.php';
exiger_admin();

$titre = 'Administration';
$nb_users = db_select_un('SELECT COUNT(*) AS n FROM users');
$nb_actions = db_select_un('SELECT COUNT(*) AS n FROM actions');
$nb_badges = db_select_un('SELECT COUNT(*) AS n FROM badges');

include __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Administration</h1>
  <p>Joueurs inscrits : <strong><?= (int) $nb_users['n'] ?></strong></p>
  <p>Actions du jeu : <strong><?= (int) $nb_actions['n'] ?></strong> · Badges : <strong><?= (int) $nb_badges['n'] ?></strong></p>
  <a class="bouton" href="<?= e(url('admin/actions.php')) ?>">Gérer les actions</a>
  <a class="bouton" href="<?= e(url('admin/badges.php')) ?>">Gérer les badges</a>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
