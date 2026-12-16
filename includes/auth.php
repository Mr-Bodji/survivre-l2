<?php
// Fonctions utiles : sécurité, sessions, messages, accès protégés.

// Protège l'affichage (empêche l'injection de HTML / JavaScript)
function e($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Construit une adresse du site : url('pages/connexion.php')
function url($chemin) {
    return BASE_URL . '/' . ltrim($chemin, '/');
}

function rediriger($chemin) {
    header('Location: ' . url($chemin));
    exit;
}

// ---------- Messages affichés une seule fois ----------
function message_flash($texte, $type = 'info') {
    $_SESSION['flash'][] = ['texte' => $texte, 'type' => $type];
}

function flash_lire() {
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

// ---------- Utilisateur connecté ----------
function utilisateur_courant() {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $user = db_select_un('SELECT * FROM users WHERE id = ?', 'i', [$_SESSION['user_id']]);
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

// Route protégée : il faut être connecté
function exiger_connexion() {
    $user = utilisateur_courant();
    if (!$user) {
        message_flash('Connecte-toi pour continuer.', 'erreur');
        rediriger('pages/connexion.php');
    }
    return $user;
}

// Route protégée : il faut être administrateur
function exiger_admin() {
    $user = exiger_connexion();
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Accès réservé aux administrateurs.');
    }
    return $user;
}

// ---------- Protection CSRF (un jeton secret dans chaque formulaire) ----------
function csrf_token() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_champ() {
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verifier() {
    $ok = isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
    if (!$ok) {
        http_response_code(400);
        exit('Requête invalide (jeton de sécurité manquant). Retourne en arrière et réessaie.');
    }
}
