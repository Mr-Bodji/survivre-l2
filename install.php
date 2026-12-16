<?php
// ============================================================
// install.php : crée la base de données, les tables et les données de départ.
// À lancer une fois dans le navigateur. On peut le relancer sans danger.
// ============================================================
require __DIR__ . '/includes/init.php';

$etapes = [];
$erreur = null;

// 1. Connexion au serveur MySQL (sans choisir de base) et création de la base
if (!preg_match('/^[A-Za-z0-9_]+$/', DB_NAME)) {
    $erreur = 'DB_NAME ne doit contenir que des lettres, chiffres et _.';
} else {
    $serveur = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, null, DB_PORT);
    if (!$serveur) {
        $erreur = 'Connexion MySQL impossible. Vérifie que WAMP est vert, puis DB_HOST / DB_PORT / DB_USER / DB_PASS dans config.php.';
    } elseif (!mysqli_query($serveur, 'CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4')) {
        $erreur = 'Impossible de créer la base : ' . mysqli_error($serveur);
    } else {
        $etapes[] = 'Base « ' . DB_NAME . ' » prête';
        mysqli_close($serveur);
    }
}

// 2. Création des tables
if (!$erreur) {
    $tables = [
        'users' => 'CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            pseudo VARCHAR(20) NOT NULL UNIQUE,
            email VARCHAR(255) NOT NULL UNIQUE,
            mot_de_passe VARCHAR(255) NOT NULL,
            role ENUM(\'joueur\', \'admin\') NOT NULL DEFAULT \'joueur\',
            energie INT NOT NULL DEFAULT 60,
            moral INT NOT NULL DEFAULT 60,
            projet INT NOT NULL DEFAULT 0,
            victoires INT NOT NULL DEFAULT 0,
            defaites INT NOT NULL DEFAULT 0,
            victoires_epuisees INT NOT NULL DEFAULT 0,
            cree_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        'actions' => 'CREATE TABLE IF NOT EXISTS actions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(60) NOT NULL,
            energie INT NOT NULL DEFAULT 0,
            moral INT NOT NULL DEFAULT 0,
            projet INT NOT NULL DEFAULT 0,
            message VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        'badges' => 'CREATE TABLE IF NOT EXISTS badges (
            id INT AUTO_INCREMENT PRIMARY KEY,
            nom VARCHAR(60) NOT NULL,
            description VARCHAR(255) NOT NULL,
            emoji VARCHAR(10) NOT NULL,
            condition_type ENUM(\'victoires\', \'defaites\', \'epuisees\') NOT NULL,
            seuil INT NOT NULL DEFAULT 1
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',

        // Table de liaison : relation MANY-TO-MANY entre users et badges
        'user_badges' => 'CREATE TABLE IF NOT EXISTS user_badges (
            user_id INT NOT NULL,
            badge_id INT NOT NULL,
            obtenu_le TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, badge_id),
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            FOREIGN KEY (badge_id) REFERENCES badges(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ];
    foreach ($tables as $nom => $sql) {
        if (mysqli_query(db(), $sql)) {
            $etapes[] = "Table « $nom » prête";
        } else {
            $erreur = "Erreur sur la table $nom : " . mysqli_error(db());
            break;
        }
    }
}

// 3. Données de départ (seulement si les tables sont vides)
if (!$erreur) {
    $nb_actions = db_select_un('SELECT COUNT(*) AS n FROM actions');
    if ((int) $nb_actions['n'] === 0) {
        $actions = [
            ['☕ Boire un café', 25, 5, 0, 'Ton cœur bat à 180 bpm. Tu te sens invincible.'],
            ['😴 Dormir', 40, 10, -5, "Tu rêves de points-virgules. Le projet n'a pas avancé."],
            ['💻 Coder', -20, -5, 20, "Tu écris du code. Il marche. Tu ne sais pas pourquoi."],
            ['📺 Regarder une série', -5, 25, -10, '« Juste un épisode. » Il est 3h du matin.'],
        ];
        foreach ($actions as $a) {
            db_executer('INSERT INTO actions (nom, energie, moral, projet, message) VALUES (?, ?, ?, ?, ?)', 'siiis', $a);
        }
        $etapes[] = 'Actions de départ ajoutées';
    }

    $nb_badges = db_select_un('SELECT COUNT(*) AS n FROM badges');
    if ((int) $nb_badges['n'] === 0) {
        $badges = [
            ['Premier projet rendu', 'Gagner une partie', '🎓', 'victoires', 1],
            ['Champion épuisé', 'Gagner avec 0 énergie', '🥹', 'epuisees', 1],
            ['Habitué de la fac', 'Gagner 5 parties', '🏆', 'victoires', 5],
            ['Tombé au combat', 'Perdre 3 parties', '💀', 'defaites', 3],
        ];
        foreach ($badges as $b) {
            db_executer('INSERT INTO badges (nom, description, emoji, condition_type, seuil) VALUES (?, ?, ?, ?, ?)', 'ssssi', $b);
        }
        $etapes[] = 'Badges de départ ajoutés';
    }

    $admin = db_select_un('SELECT id FROM users WHERE pseudo = ?', 's', [ADMIN_PSEUDO]);
    if (!$admin) {
        db_executer(
            "INSERT INTO users (pseudo, email, mot_de_passe, role) VALUES (?, ?, ?, 'admin')",
            'sss',
            [ADMIN_PSEUDO, ADMIN_EMAIL, password_hash(ADMIN_PASSWORD, PASSWORD_DEFAULT)]
        );
        $etapes[] = 'Compte admin « ' . ADMIN_PSEUDO . ' » créé';
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <title>Installation | Survivre en L2</title>
  <link rel="stylesheet" href="<?= e(url('assets/style.css')) ?>">
</head>
<body class="theme-jungle">
  <main class="contenu">
    <section class="carte">
      <h1>Installation</h1>
      <?php if ($erreur): ?>
        <p class="flash flash-erreur"><?= e($erreur) ?></p>
      <?php else: ?>
        <?php foreach ($etapes as $etape): ?>
          <p>✅ <?= e($etape) ?></p>
        <?php endforeach; ?>
        <p class="flash flash-ok">Installation terminée !</p>
        <a class="bouton" href="<?= e(url('index.php')) ?>">Aller sur le site</a>
      <?php endif; ?>
    </section>
  </main>
</body>
</html>
