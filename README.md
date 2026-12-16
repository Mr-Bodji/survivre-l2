# Survivre en L2 : projet PHP

Un jeu de survie d'étudiant : gère ton énergie, ton moral et l'avancement de ton projet.
Comptes joueurs, badges, classement, administration, cookies et mail SMTP.

## Fonctionnalités
- **Gestion des données** : actions et badges stockés dans MySQL, modifiables dans l'administration (CRUD complet).
- **Comptes** : inscription, connexion, suppression du compte (mot de passe hashé).
- **Cookies** : thème du site, choisi, modifié et supprimé depuis la page Profil.
- **Many-to-many** : `users` ↔ `badges` (table `user_badges`).
- **Administration protégée** : réservée au rôle `admin`.
- **Mail SMTP** : mail de bienvenue à l'inscription.
- **Sécurité** : requêtes préparées (pas d'injection SQL), échappement de l'affichage, jetons CSRF.
- PHP procédural uniquement (mysqli procédural), sans framework ni librairie JavaScript.

## Installation
1. Installer WAMP (Apache + PHP + MySQL) et le démarrer (icône verte).
2. Cloner ce dépôt dans le dossier `www` (UwAmp : `UwAmp/www`, WAMP : `C:/wamp64/www`).
3. La configuration par défaut convient à **UwAmp** (MySQL `root` / `root`). Pour WAMP ou XAMPP (mot de passe vide) : copier `config.example.php` en `config.php` et mettre `DB_PASS` à `''`. On y règle aussi le port MySQL et le SMTP.
4. Ouvrir `http://localhost/<nom-du-dossier>/install.php` : la base, les tables et le compte admin sont créés.
5. Ouvrir `http://localhost/<nom-du-dossier>/`. L'adresse de base du site est détectée automatiquement.

Compte administrateur par défaut : `admin` / `ChangeMoi123!` (modifiable dans la configuration avant `install.php`).

Sans serveur local : `php -S localhost:8000` dans le dossier du projet.

## Mails
Par défaut (`SMTP_ACTIF = false`), les mails sont écrits dans `logs/mails.log`.
Pour de vrais envois, renseigner `SMTP_*` dans `config.php` et passer `SMTP_ACTIF` à `true`.

## Arborescence
```
index.php        point d'entrée (accueil et jeu)
install.php      création de la base, des tables et des données de départ
includes/        configuration, base de données, sécurité, jeu, SMTP, en-tête et pied de page
pages/           inscription, connexion, profil, classement, traitement des actions
admin/           administration (CRUD actions et badges)
assets/          feuille de style
```
