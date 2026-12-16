<?php
// CRUD des actions du jeu : Create / Read / Update / Delete (admins uniquement).
require __DIR__ . '/../includes/init.php';
exiger_admin();

$titre = 'Admin : actions';
$erreur = null;
$edition = null;   // l'action en cours de modification (pour pré-remplir le formulaire)

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verifier();
    $mode = $_POST['mode'] ?? '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    // DELETE
    if ($mode === 'supprimer') {
        if ($id) {
            db_executer('DELETE FROM actions WHERE id = ?', 'i', [$id]);
            message_flash('Action supprimée.', 'ok');
        }
        rediriger('admin/actions.php');
    }

    // Lecture et validation du formulaire (pour CREATE et UPDATE)
    $plage = ['options' => ['min_range' => -100, 'max_range' => 100]];
    $nom = trim($_POST['nom'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $energie = filter_var($_POST['energie'] ?? null, FILTER_VALIDATE_INT, $plage);
    $moral = filter_var($_POST['moral'] ?? null, FILTER_VALIDATE_INT, $plage);
    $projet = filter_var($_POST['projet'] ?? null, FILTER_VALIDATE_INT, $plage);

    if ($nom === '' || mb_strlen($nom) > 60 || $message === '' || mb_strlen($message) > 255) {
        $erreur = 'Nom (60 caractères max) et message (255 max) obligatoires.';
    } elseif ($energie === false || $moral === false || $projet === false) {
        $erreur = 'Les effets doivent être des nombres entre -100 et 100.';
    }

    if ($erreur === null) {
        if ($mode === 'creer') {
            db_executer(
                'INSERT INTO actions (nom, energie, moral, projet, message) VALUES (?, ?, ?, ?, ?)',
                'siiis',
                [$nom, $energie, $moral, $projet, $message]
            );
            message_flash('Action ajoutée.', 'ok');
        } elseif ($mode === 'modifier' && $id) {
            db_executer(
                'UPDATE actions SET nom = ?, energie = ?, moral = ?, projet = ?, message = ? WHERE id = ?',
                'siiisi',
                [$nom, $energie, $moral, $projet, $message, $id]
            );
            message_flash('Action modifiée.', 'ok');
        }
        rediriger('admin/actions.php');
    }

    // En cas d'erreur, on garde ce que l'admin a tapé
    $edition = ['id' => $id ?: '', 'nom' => $nom, 'energie' => $_POST['energie'] ?? 0,
                'moral' => $_POST['moral'] ?? 0, 'projet' => $_POST['projet'] ?? 0, 'message' => $message];
} elseif (isset($_GET['edit'])) {
    $edit_id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    $edition = $edit_id ? db_select_un('SELECT * FROM actions WHERE id = ?', 'i', [$edit_id]) : null;
}

// READ
$actions = db_select('SELECT * FROM actions ORDER BY id');
$modification = $edition !== null && $edition['id'] !== '';

include __DIR__ . '/../includes/header.php';
?>
<section class="carte">
  <h1>Actions du jeu</h1>
  <div class="defilement">
    <table>
      <tr><th>Nom</th><th>Énergie</th><th>Moral</th><th>Projet</th><th>Message</th><th></th></tr>
      <?php foreach ($actions as $a): ?>
        <tr>
          <td><?= e($a['nom']) ?></td>
          <td><?= (int) $a['energie'] ?></td>
          <td><?= (int) $a['moral'] ?></td>
          <td><?= (int) $a['projet'] ?></td>
          <td><?= e($a['message']) ?></td>
          <td>
            <a class="bouton" href="<?= e(url('admin/actions.php?edit=' . (int) $a['id'])) ?>">Modifier</a>
            <form method="post" onsubmit="return confirm('Supprimer cette action ?');">
              <?= csrf_champ() ?>
              <input type="hidden" name="mode" value="supprimer">
              <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
              <button type="submit" class="danger">Supprimer</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
  </div>
</section>

<section class="carte formulaire">
  <h2><?= $modification ? 'Modifier l\'action' : 'Ajouter une action' ?></h2>
  <?php if ($erreur): ?>
    <p class="flash flash-erreur"><?= e($erreur) ?></p>
  <?php endif; ?>
  <form method="post">
    <?= csrf_champ() ?>
    <input type="hidden" name="mode" value="<?= $modification ? 'modifier' : 'creer' ?>">
    <input type="hidden" name="id" value="<?= e($edition['id'] ?? '') ?>">
    <label for="nom">Nom (avec un emoji)</label>
    <input id="nom" name="nom" type="text" value="<?= e($edition['nom'] ?? '') ?>" required>
    <label for="energie">Effet sur l'énergie (-100 à 100)</label>
    <input id="energie" name="energie" type="number" min="-100" max="100" value="<?= e($edition['energie'] ?? 0) ?>" required>
    <label for="moral">Effet sur le moral</label>
    <input id="moral" name="moral" type="number" min="-100" max="100" value="<?= e($edition['moral'] ?? 0) ?>" required>
    <label for="projet">Effet sur le projet</label>
    <input id="projet" name="projet" type="number" min="-100" max="100" value="<?= e($edition['projet'] ?? 0) ?>" required>
    <label for="message">Message affiché</label>
    <input id="message" name="message" type="text" value="<?= e($edition['message'] ?? '') ?>" required>
    <button type="submit"><?= $modification ? 'Enregistrer' : 'Ajouter' ?></button>
    <?php if ($modification): ?>
      <a class="bouton" href="<?= e(url('admin/actions.php')) ?>">Annuler</a>
    <?php endif; ?>
  </form>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
