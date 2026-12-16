<?php
// Classement des 10 meilleurs joueurs (lecture seule).
require __DIR__ . '/../includes/init.php';

$titre = 'Classement';
$joueurs = db_select(
    "SELECT pseudo, victoires, defaites,
            (SELECT COUNT(*) FROM user_badges ub WHERE ub.user_id = users.id) AS nb_badges
     FROM users
     WHERE role = 'joueur'
     ORDER BY victoires DESC, defaites ASC
     LIMIT 10"
);

include __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Classement</h1>
  <?php if (!$joueurs): ?>
    <p>Personne n'a encore joué. Sois le premier !</p>
  <?php else: ?>
    <div class="defilement">
      <table>
        <tr><th>#</th><th>Joueur</th><th>Victoires</th><th>Défaites</th><th>Badges</th></tr>
        <?php foreach ($joueurs as $rang => $joueur): ?>
          <tr>
            <td><?= $rang + 1 ?></td>
            <td><?= e($joueur['pseudo']) ?></td>
            <td><?= (int) $joueur['victoires'] ?></td>
            <td><?= (int) $joueur['defaites'] ?></td>
            <td><?= (int) $joueur['nb_badges'] ?></td>
          </tr>
        <?php endforeach; ?>
      </table>
    </div>
  <?php endif; ?>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
