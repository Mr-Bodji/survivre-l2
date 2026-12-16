<?php
// CRUD des badges (admins uniquement).
require __DIR__ . '/../includes/init.php';
exiger_admin();

$titre = 'Admin : badges';
$erreur = null;
$edition = null;
$conditions = [
    'victoires' => 'Nombre de victoires',
    'defaites' => 'Nombre de défaites',
    'epuisees' => 'Victoires avec 0 énergie',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mode = $_POST['mode'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    // DELETE
    if ($mode === 'supprimer') {
        if ($id) {
            db_executer('DELETE FROM badges WHERE id = ?', 'i', [$id]);
            message_flash('Badge supprimé.', 'ok');
        }
        rediriger('admin/badges.php');
    }

    $nom = trim($_POST['nom'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $emoji = trim($_POST['emoji'] ?? '');
    $condition = $_POST['condition_type'] ?? '';
    $seuil = filter_var($_POST['seuil'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000]]);

    if ($nom === '' || mb_strlen($nom) > 60 || $description === '' || mb_strlen($description) > 255) {
        $erreur = 'Nom (60 max) et description (255 max) obligatoires.';
    } elseif ($emoji === '' || mb_strlen($emoji) > 4) {
        $erreur = 'Indique un emoji (4 caractères max).';
    } elseif (!array_key_exists($condition, $conditions)) {
        $erreur = 'Condition invalide.';
    } elseif ($seuil === false) {
        $erreur = 'Le seuil doit être un nombre entre 1 et 1000.';
    }

    if ($erreur === null) {
        if ($mode === 'creer') {
            db_executer(
                'INSERT INTO badges (nom, description, emoji, condition_type, seuil) VALUES (?, ?, ?, ?, ?)',
                'ssssi',
                [$nom, $description, $emoji, $condition, $seuil]
            );
            message_flash('Badge ajouté.', 'ok');
        } elseif ($mode === 'modifier' && $id) {
            db_executer(
                'UPDATE badges SET nom = ?, description = ?, emoji = ?, condition_type = ?, seuil = ? WHERE id = ?',
                'ssssii',
                [$nom, $description, $emoji, $condition, $seuil, $id]
            );
            message_flash('Badge modifié.', 'ok');
        }
        rediriger('admin/badges.php');
    }

    $edition = ['id' => $id ?: '', 'nom' => $nom, 'description' => $description, 'emoji' => $emoji,
                'condition_type' => $condition, 'seuil' => $_POST['seuil'] ?? 1];
} elseif (isset($_GET['edit'])) {
    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    $edition = $edit_id ? db_select_un('SELECT * FROM badges WHERE id = ?', 'i', [$edit_id]) : null;
}

// READ (avec le nombre de joueurs qui ont chaque badge : relation many-to-many)
$badges = db_select(
    'SELECT b.*, (SELECT COUNT(*) FROM user_badges ub WHERE ub.badge_id = b.id) AS nb_joueurs
     FROM badges b ORDER BY b.id'
);
$modification = $edition !== null && $edition['id'] !== '';

include __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Badges</h1>
  <div class="defilement">
    <table>
      <tr><th></th><th>Nom</th><th>Description</th><th>Condition</th><th>Joueurs</th><th></th></tr>
      <?php foreach ($badges as $b): ?>
        <tr>
          <td><?= e($b['emoji']) ?></td>
          <td><?= e($b['nom']) ?></td>
          <td><?= e($b['description']) ?></td>
          <td><?= e($conditions[$b['condition_type']] ?? '') ?> ≥ <?= (int) $b['seuil'] ?></td>
          <td><?= (int) $b['nb_joueurs'] ?></td>
          <td>
            <a class="bouton" href="<?= e(url('admin/badges.php?edit=' . (int) $b['id'])) ?>">Modifier</a>
            <form method="post" onsubmit="return confirm('Supprimer ce badge ?');">
              <?= csrf_champ() ?>
              <input type="hidden" name="mode" value="supprimer">
              <input type="hidden" name="id" value="<?= (int) $b['id'] ?>">
              <button type="submit" class="danger">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>

<section class="carte formulaire">
  <h2><?= $modification ? 'Modifier le badge' : 'Ajouter un badge' ?></h2>
  <?php if ($erreur): ?>
    <p class="flash flash-erreur"><?= e($erreur) ?></p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_champ() ?>
    <input type="hidden" name="mode" value="<?= $modification ? 'modifier' : 'creer' ?>">
    <input type="hidden" name="id" value="<?= e($edition['id'] ?? '') ?>">
    <label for="nom">Nom</label>
    <input id="nom" name="nom" type="text" value="<?= e($edition['nom'] ?? '') ?>" required>
    <label for="description">Description</label>
    <input id="description" name="description" type="text" value="<?= e($edition['description'] ?? '') ?>" required>
    <label for="emoji">Emoji</label>
    <input id="emoji" name="emoji" type="text" value="<?= e($edition['emoji'] ?? '') ?>" required>
    <label for="condition_type">Condition pour l'obtenir</label>
    <select id="condition_type" name="condition_type">
      <?php foreach ($conditions as $cle => $libelle): ?>
        <option value="<?= e($cle) ?>" <?= ($edition['condition_type'] ?? '') === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
      <?php endforeach; ?>
    </select>
    <label for="seuil">Seuil (à partir de combien)</label>
    <input id="seuil" name="seuil" type="number" min="1" max="1000" value="<?= e($edition['seuil'] ?? 1) ?>" required>
    <button type="submit"><?= $modification ? 'Enregistrer' : 'Ajouter' ?></button>
    <?php if ($modification): ?>
      <a class="bouton" href="<?= e(url('admin/badges.php')) ?>">Annuler</a>
    <?php endif; ?>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
