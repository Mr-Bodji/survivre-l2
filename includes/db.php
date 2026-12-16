<?php
// Accès à la base de données avec mysqli en mode PROCÉDURAL (pas d'objets).
// Toutes les requêtes avec des données venant de l'utilisateur sont PRÉPARÉES
// (protection contre l'injection SQL).

// Ouvre la connexion une seule fois, puis la réutilise
function db() {
    static $lien = null;
    if ($lien === null) {
        $lien = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
        if (!$lien) {
            http_response_code(500);
            exit('Base de données indisponible. Vérifie config.php puis lance install.php.');
        }
        mysqli_set_charset($lien, 'utf8mb4');
    }
    return $lien;
}

// Vrai si les tables existent déjà (sinon on redirige vers install.php)
function site_installe() {
    $lien = @mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
    if (!$lien) {
        return false;
    }
    $resultat = mysqli_query($lien, "SHOW TABLES LIKE 'users'");
    $ok = $resultat && mysqli_num_rows($resultat) > 0;
    mysqli_close($lien);
    return $ok;
}

// Prépare puis exécute une requête. $types = "s" texte, "i" entier (ex: "si").
function db_preparer($sql, $types, $params) {
    $stmt = mysqli_prepare(db(), $sql);
    if (!$stmt) {
        return false;
    }
    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    if (!mysqli_stmt_execute($stmt)) {
        $GLOBALS['db_errno'] = mysqli_stmt_errno($stmt);
        mysqli_stmt_close($stmt);
        return false;
    }
    $GLOBALS['db_errno'] = 0;
    return $stmt;
}

// SELECT : renvoie un tableau de lignes
function db_select($sql, $types = '', $params = []) {
    $stmt = db_preparer($sql, $types, $params);
    if (!$stmt) {
        return [];
    }
    $resultat = mysqli_stmt_get_result($stmt);
    $lignes = $resultat ? mysqli_fetch_all($resultat, MYSQLI_ASSOC) : [];
    mysqli_stmt_close($stmt);
    return $lignes;
}

// SELECT : renvoie seulement la première ligne (ou null)
function db_select_un($sql, $types = '', $params = []) {
    $lignes = db_select($sql, $types, $params);
    return $lignes[0] ?? null;
}

// INSERT / UPDATE / DELETE : renvoie false si ça échoue, sinon ['lignes' => .., 'id' => ..]
function db_executer($sql, $types = '', $params = []) {
    $stmt = db_preparer($sql, $types, $params);
    if (!$stmt) {
        return false;
    }
    $resultat = ['lignes' => mysqli_stmt_affected_rows($stmt), 'id' => mysqli_insert_id(db())];
    mysqli_stmt_close($stmt);
    return $resultat;
}

// Code de la dernière erreur SQL (1062 = valeur en double, par exemple un pseudo déjà pris)
function db_derniere_erreur() {
    return $GLOBALS['db_errno'] ?? 0;
}
