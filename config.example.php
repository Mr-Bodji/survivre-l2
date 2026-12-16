<?php
// ============================================================
// CONFIGURATION (valeurs par défaut pour UwAmp)
// Pour personnaliser : copie ce fichier en "config.php" et modifie-le.
// (config.php n'est pas envoyé sur Git : il peut contenir des mots de passe.)
// Sans config.php, le site utilise ce fichier tel quel.
// ============================================================

// Adresse du site (BASE_URL) : elle est détectée automatiquement, quel que soit le nom du dossier.
// Pour la forcer, décommente la ligne suivante :
// define('BASE_URL', '/mon-dossier');

// Base de données (voir le port dans phpMyAdmin, en haut : localhost:3306 ou 3307)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_USER', 'root');
// UwAmp : mot de passe 'root' / WAMP et XAMPP : mettre '' (vide)
define('DB_PASS', 'root');
define('DB_NAME', 'survivre_l2');

// Compte administrateur créé par install.php
define('ADMIN_PSEUDO', 'admin');
define('ADMIN_EMAIL', 'admin@example.com');
define('ADMIN_PASSWORD', 'ChangeMoi123!');

// Envoi de mails (SMTP)
// SMTP_ACTIF = false : les mails sont écrits dans logs/mails.log (pratique pour tester)
define('SMTP_ACTIF', false);
define('SMTP_HOST', 'smtp.example.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');   // 'tls' (port 587), 'ssl' (port 465) ou '' (aucun chiffrement)
define('SMTP_USER', '');
define('SMTP_PASS', '');
define('SMTP_FROM', 'noreply@example.com');
