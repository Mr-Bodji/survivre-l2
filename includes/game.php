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

// Liste des imprévus qui peuvent arriver au hasard après une action
function evenements() {
    return [
        ['texte' => "⚡ Coupure de courant dans ton quartier : -10 énergie.", 'energie' => -10, 'moral' => 0, 'projet' => 0],
        ['texte' => "🤝 Un camarade te partage ses notes : +10 projet.", 'energie' => 0, 'moral' => 0, 'projet' => 10],
        ['texte' => "🌧️ Il pleut à verse en Guyane : -10 moral.", 'energie' => 0, 'moral' => -10, 'projet' => 0],
        ['texte' => "🥭 Un voisin t'offre une mangue : +10 moral.", 'energie' => 0, 'moral' => 10, 'projet' => 0],
        ['texte' => "🐛 Un bug mystérieux efface une partie de ton code : -10 projet.", 'energie' => 0, 'moral' => 0, 'projet' => -10],
    ];
}

// Applique une action : met à jour les jauges, compte victoire/défaite, renvoie le message
function jouer_action($user, $action) {
    $effet_energie = (int) $action['energie'];
    $effet_moral = (int) $action['moral'];
    $effet_projet = (int) $action['projet'];
    $message = $action['message'];

    // CONDITION 1 : fatigue et motivation (uniquement pour les actions qui font avancer le projet)
    if ($effet_projet > 0) {
        if ((int) $user['energie'] < 20) {
            $effet_energie = $effet_energie * 2;   // trop fatigué : ça coûte le double
            $message .= ' 😮‍💨 Tu es épuisé : ça te coûte le double d\'énergie.';
        }
        if ((int) $user['moral'] > 80) {
            $effet_projet = $effet_projet + 5;     // très motivé : bonus
            $message .= ' 🔥 Tu es motivé : +5 projet.';
        }
    }

    // CONDITION 2 : événement aléatoire (1 chance sur 4)
    $evenement = null;
    if (random_int(1, 4) === 1) {
        $liste = evenements();
        $evenement = $liste[array_rand($liste)];
        $effet_energie += $evenement['energie'];
        $effet_moral += $evenement['moral'];
        $effet_projet += $evenement['projet'];
        $message .= ' ' . $evenement['texte'];
    }

    $energie = limiter($user['energie'] + $effet_energie);
    $moral = limiter($user['moral'] + $effet_moral);
    $projet = limiter($user['projet'] + $effet_projet);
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
