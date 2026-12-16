<?php
// Point d'entrée du site : page d'accueil et jeu.
require __DIR__ . '/includes/init.php';

if (!site_installe()) {
    rediriger('install.php');
}

$moi = utilisateur_courant();
$titre = 'Accueil';

if ($moi) {
    $actions = db_select('SELECT * FROM actions ORDER BY id');
    $mes_badges = db_select(
        'SELECT b.nom, b.emoji, b.description
         FROM badges b JOIN user_badges ub ON ub.badge_id = b.id
         WHERE ub.user_id = ? ORDER BY ub.obtenu_le',
        'i',
        [$moi['id']]
    );
    $finie = est_finie($moi);
    $message_jeu = $_SESSION['message_jeu'] ?? 'Ta journée commence. Que fais-tu ?';
}

include __DIR__ . '/includes/header.php';
?>

<?php if (!$moi): ?>
  <section class="carte">
    <h1>Survivre en L2</h1>
    <p>Prends soin de ton étudiant : café, sommeil, code et séries. Rends ton projet avant que tout s'effondre !</p>
    <p>Crée un compte pour sauvegarder ta partie, gagner des badges et entrer dans le classement.</p>
    <a class="bouton" href="<?= e(url('pages/inscription.php')) ?>">Créer un compte</a>
    <a class="bouton" href="<?= e(url('pages/connexion.php')) ?>">Se connecter</a>
  </section>
<?php else: ?>
  <section class="console">
    <h1>Survivre en L2</h1>
    <div class="visage"><?= visage($moi) ?></div>
    <p class="bulle"><?= e($message_jeu) ?></p>

    <div class="jauge"><span>Énergie</span><div class="barre"><div class="remplissage energie" style="width: <?= (int) $moi['energie'] ?>%"></div></div></div>
    <div class="jauge"><span>Moral</span><div class="barre"><div class="remplissage moral" style="width: <?= (int) $moi['moral'] ?>%"></div></div></div>
    <div class="jauge"><span>Projet</span><div class="barre"><div class="remplissage projet" style="width: <?= (int) $moi['projet'] ?>%"></div></div></div>

    <div class="boutons">
      <?php foreach ($actions as $action): ?>
        <form method="post" action="<?= e(url('pages/jouer.php')) ?>">
          <?= csrf_champ() ?>
          <input type="hidden" name="action_id" value="<?= (int) $action['id'] ?>">
          <button type="submit" <?= $finie ? 'disabled' : '' ?>><?= e($action['nom']) ?></button>
        </form>
      <?php endforeach; ?>
    </div>

    <?php if ($finie): ?>
      <form method="post" action="<?= e(url('pages/jouer.php')) ?>">
        <?= csrf_champ() ?>
        <input type="hidden" name="recommencer" value="1">
        <button type="submit">Recommencer</button>
      </form>
    <?php endif; ?>

    <p>Victoires : <strong><?= (int) $moi['victoires'] ?></strong> · Défaites : <strong><?= (int) $moi['defaites'] ?></strong></p>

    <?php if ($mes_badges): ?>
      <div class="badges">
        <?php foreach ($mes_badges as $badge): ?>
          <span class="badge" title="<?= e($badge['description']) ?>"><?= e($badge['emoji']) ?> <?= e($badge['nom']) ?></span>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php'; ?>
