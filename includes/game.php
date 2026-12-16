<?php
// La logique du jeu "Survivre en L2" (côté serveur).

function limiter($valeur) {
    return max(0, min(100, (int) $valeur));
}

// La partie est finie si on a gagné (projet 100) ou perdu (énergie ou moral à 0)
function est_finie($user) {
    return (int) $user['projet'] >= 100 || (int) $user['energie'] <= 0 || (int) $user['moral'] <= 0;
}

function visage($user) {
    $energie = (int) $user['energie'];
    $moral = (int) $user['moral'];
    if ((int) $user['projet'] >= 100) {
        return $energie <= 0 ? '🥹' : '😎';
    }
    if ($energie <= 0) {
        return '😵';
    }
    if ($moral <= 0) {
        return '😭';
    }
    if ($energie < 25 || $moral < 25) {
        return '😟';
    }
    return '🙂';
}

// Applique une action : met à jour les jauges, compte victoire/défaite, renvoie le message
function jouer_action($user, $action) {
    $energie = limiter($user['energie'] + $action['energie']);
    $moral = limiter($user['moral'] + $action['moral']);
    $projet = limiter($user['projet'] + $action['projet']);
    $message = $action['message'];
    $victoire = 0;
    $defaite = 0;
    $epuise = 0;

    if ($projet >= 100) {
        $victoire = 1;
        if ($energie <= 0) {
            $epuise = 1;
            $message = "Même si tu t'es gaspillé pour faire ce projet, tu as réussi, champion.";
        } else {
            $message = '🏆 Projet rendu à temps ! Tu es sauvé.';
        }
    } elseif ($energie <= 0) {
        $defaite = 1;
        $message = "Tu t'es endormi sur ton clavier. Fin de partie.";
    } elseif ($moral <= 0) {
        $defaite = 1;
        $message = 'Tu as tout abandonné pour devenir fermier. Fin de partie.';
    }

    db_executer(
        'UPDATE users SET energie = ?, moral = ?, projet = ?,
            victoires = victoires + ?, defaites = defaites + ?, victoires_epuisees = victoires_epuisees + ?
         WHERE id = ?',
        'iiiiiii',
        [$energie, $moral, $projet, $victoire, $defaite, $epuise, $user['id']]
    );

    return ['message' => $message, 'badges' => attribuer_badges($user['id'])];
}

// Donne au joueur les badges dont il remplit la condition. Renvoie les nouveaux badges.
// C'est ici qu'on utilise la relation many-to-many (table user_badges).
function attribuer_badges($user_id) {
    $user = db_select_un('SELECT * FROM users WHERE id = ?', 'i', [$user_id]);
    $manquants = db_select(
        'SELECT * FROM badges WHERE id NOT IN (SELECT badge_id FROM user_badges WHERE user_id = ?)',
        'i',
        [$user_id]
    );
    $colonnes = ['victoires' => 'victoires', 'defaites' => 'defaites', 'epuisees' => 'victoires_epuisees'];
    $gagnes = [];

    foreach ($manquants as $badge) {
        $colonne = $colonnes[$badge['condition_type']] ?? null;
        if ($colonne !== null && (int) $user[$colonne] >= (int) $badge['seuil']) {
            db_executer('INSERT IGNORE INTO user_badges (user_id, badge_id) VALUES (?, ?)', 'ii', [$user_id, $badge['id']]);
            $gagnes[] = $badge;
        }
    }
    return $gagnes;
}
