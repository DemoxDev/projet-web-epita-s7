# Documentation complète – Plateforme Music School

## Sujet sur google docs
Projet 3 : système de gestion d’élèves pour prof de musique

Un professeur peut s'inscrire sur le site et proposer ses cours, les élèves peuvent s’inscrire auprès d’un prof pour avoir des cours.

Un calendrier sera proposé par le prof aux élèves, les élèves s’y inscrivent. Les élèves doivent pouvoir signaler leur absence.

Système de notation et commentaire des élèves envers les profs.

Créer un panel d'administration pour modérer les comptes et les commentaires

## 1. Vue d'ensemble

Cette application fournit un squelette MVC léger pour le projet « Music School ». Elle cible un hébergement Apache/PHP 8.1+ et une base MariaDB nommée `projet_web_3`. L'objectif est de proposer aux professeurs et aux élèves une interface commune pour gérer inscriptions, créneaux, absences et avis, tout en restant facilement extensible.

### Pile technique principale

- Backend : PHP 8.1+, Composer pour l'autoload PSR-4 et PHPMailer.
- Base de données : MariaDB/MySQL, schéma `database/schema.sql`.
- Serveur HTTP : Apache, racine exposée `public/`.
- Front-end : Bootstrap 5, Font Awesome 6, jQuery 3.7, FullCalendar 6 (CDN) + ressources locales `public/assets/`.

## 2. Arborescence et responsabilités

| Répertoire/Fichier                                        | Rôle principal                                                                                                          |
| --------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------- |
| `config/db.php`                                           | Constantes de connexion (hôte, port, utilisateur) + fonction `getDbConnection()` utilisée par les modèles/contrôleurs.  |
| `controllers/AuthController.php`                          | Logique métier d'inscription, connexion et vérification d'email.                                                        |
| `models/UserModel.php`                                    | Accès aux données `users` (création, recherche par email, mise à jour du token).                                        |
| `Includes/Layout.php`                                     | Classe utilitaire qui génère l'entête/le pied de page Bootstrap, charge les CDN et gère la navigation selon la session. |
| `public/*.php`                                            | Points d'entrée exposés par Apache (index, login, register, verify, dashboard, logout).                                 |
| `public/assets/css/main.css` & `public/assets/js/main.js` | Style de base et scripts front (fermeture automatique des flash messages, hooks FullCalendar).                          |
| `database/schema.sql`                                     | Création des tables (`users`, `appointments`, `reviews`) + données de démonstration.                                    |
| `scripts/deploy_debian.sh`                                | Script d'automatisation pour déployer l'application sur un serveur Debian/Apache.                                       |
| `README.md`                                               | Guide rapide anglophone (installation locale, comptes de test).                                                         |
| `vendor/`                                                 | Dépendances Composer, dont PHPMailer pour l'envoi d'e-mails de vérification.                                            |

## 3. Cycle de requête & files d'appel

1. **Entrée HTTP** – Un visiteur atteint `public/index.php`, `login.php`, `register.php`, etc. Chaque fichier :
   - active la session (`session_start()`),
   - charge l'autoloader Composer (`vendor/autoload.php`),
   - instancie les classes nécessaires (`AuthController`, `Layout`).
2. **Contrôleur** – Les formulaires POST (`login.php`, `register.php`) transmettent la charge utile à `AuthController` qui :
   - valide les données (`assertRegistrationPayload`, `assertLoginPayload`),
   - interagit avec `UserModel` pour la persistance,
   - retourne un couple `[bool $success, string $message]` interprété par la vue.
3. **Modèle** – `UserModel` sollicite `App\Config\getDbConnection()` défini dans `config/db.php`. Le PDO est partagé via un singleton basique.
4. **Layout** – Toutes les pages encapsulent le contenu entre `Layout::renderHeader()` et `Layout::renderFooter()` : cette classe gère la barre de navigation, charge les CDN Bootstrap/Font Awesome/FullCalendar/jQuery et inclut les assets locaux.
5. **Redirections & session** – Après authentification (`AuthController::login`), les informations utilisateur (id, email, rôle) sont stockées en session et utilisées dans `dashboard.php` ou la navbar pour adapter l'UI. `logout.php` détruit la session puis redirige vers `login.php`.

Voici un bloc Markdown prêt à **ajouter** dans votre `README.md` (par ex. après “## 3. Cycle de requête…” ou en section “Développement local”).  
Il documente l’usage DDEV, l’accès au site `http://projet-web-epita-s7.ddev.site/`, et l’accès à Mailpit (via `ddev mailpit` ou l’URL indiquée par DDEV, typiquement `https://<projet>.ddev.site:8026`).

## Développement local (DDEV)

Ce projet est prévu pour tourner facilement en local via **DDEV** (Docker) afin d'éviter d'installer MariaDB/SMTP/etc. sur la machine.  
URL locale DDEV (projet démarré) : http://projet-web-epita-s7.ddev.site/

### NOTE: referrez-vous sur le site officiel de ddev pour des étapes d'installation pour votre environnement de développement (windows, ubuntu, ...): [DDEV Installation Docs](https://docs.ddev.com/en/stable/users/install/ddev-installation/)

### Pré-requis

- Docker (daemon opérationnel, `docker ps` OK).
- Docker Compose (plugin `docker compose` ou binaire `docker-compose`).
- DDEV.
- mkcert + `mkcert -install` (recommandé pour HTTPS local).

> Un script d’aide existe : `./ddev_setup.sh` (ne fait qu’un check et vous dit quoi installer si manquant).

### Démarrage rapide

```sh
# depuis la racine du repo
chmod +x ddev_setup.sh
./ddev_setup.sh

# ou manuellement :
ddev start
ddev describe
```

### Base de données (MariaDB dans DDEV)

La base **par défaut** dans DDEV s'appelle `db` (host: `db`, user: `db`, pass: `db`).  
Deux options :

1) Importer un dump :
```sh
# exemple si vous avez un dump SQL
ddev import-db --src=database/dump.sql
```

2) Exécuter le schéma :
```sh
ddev mysql < database/schema.sql
```

> Si `schema.sql` contient un `DROP DATABASE/CREATE DATABASE projet_web_3`, il faudra l'adapter pour la base `db` (ou créer la base et importer dedans).

### Variables d'environnement (local)

Exemple `.env.local` (pour DDEV) :

```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://projet-web-epita-s7.ddev.site

DB_HOST=db
DB_PORT=3306
DB_NAME=db
DB_USER=db
DB_PASS=db
DB_CHARSET=utf8mb4
DB_SOCKET=

# SMTP local: Mailpit (capture d’emails)
SMTP_MODE=smtp
SMTP_HOST=mailpit
SMTP_PORT=1025
SMTP_SECURITY=null
SMTP_USER=null
SMTP_PASS=null

MAIL_FROM=no-reply@localhost
MAIL_FROM_NAME="Système Inscription"
```

### Emails (Mailpit)

DDEV intercepte les emails sortants via Mailpit.

- Ouvrir l'interface Mailpit :
```sh
ddev mailpit
```
- Alternative : aller sur l’URL fournie par `ddev describe` (souvent https://projet-web-epita-s7.ddev.site:8026)

Ports (info) :
- SMTP (app → Mailpit) : 1025
- UI Mailpit : 8025 (http) / 8026 (https)

### Commandes utiles

```sh
ddev start
ddev stop
ddev restart
ddev describe
ddev logs -f
ddev ssh
ddev mysql
```

### Dépannage rapide

Si vous voyez l'erreur `docker-credential-desktop: executable file not found` lors des pulls,
vérifiez `~/.docker/config.json` et supprimez `"credsStore": "desktop"` si vous n'utilisez pas Docker Desktop.


Mailpit écoute **par défaut** en SMTP sur `1025` (sans auth ni TLS), ce qui correspond bien à votre `SMTP_HOST=mailpit` / `SMTP_PORT=1025` en local.
Côté UI, DDEV expose Mailpit via le routeur et la doc indique l’accès typique sur `https://<projet>.ddev.site:8026`, ou via la commande `ddev mailpit`.

## 4. Détails du layout & des assets

- **`Includes/Layout.php`** commence par démarrer la session si nécessaire, définit la structure HTML5 et inclut les CDN :
  - Bootstrap CSS/JS (`cdn.jsdelivr.net/npm/bootstrap@5.3.3`).
  - Font Awesome (`cdnjs.cloudflare.com`).
  - FullCalendar (`cdn.jsdelivr.net/npm/fullcalendar@6.1.15`).
  - jQuery (`code.jquery.com`).
  - Fichiers locaux `assets/css/main.css` et `assets/js/main.js`.
- La barre de navigation adapte ses liens selon `$_SESSION['user_role']` : affichage de « Tableau de bord »/« Déconnexion » pour un utilisateur authentifié ou « Connexion »/« Inscription » dans le cas contraire.
- Le conteneur principal `<div class="container">` est ouvert dans `renderHeader()` et fermé dans `renderFooter()`.

## 5. Authentification et vérification

### 5.1 Inscription (`public/register.php` → `AuthController::register`)

- Valide nom, email, mot de passe (min 8 caractères) et confirmation.
- Vérifie si un utilisateur existe déjà, puis crée ou actualise l'enregistrement avec un `verification_token` généré via `random_bytes`.
- Hache le mot de passe avec `password_hash()`.
- Envoie un mail de vérification via PHPMailer (mode sendmail) ou fallback `mail()` si PHPMailer est absent.
- Retourne un message flash présenté dans un `<div class="alert">`.

### 5.2 Connexion (`public/login.php` → `AuthController::login`)

- Vérifie les identifiants, refuse les comptes non vérifiés (`verification_token` non nul).
- Enregistre `user_id`, `user_email`, `user_role`, `user_name` en session.
- Redirige vers `dashboard.php` en cas de succès.

### 5.3 Vérification (`public/verify.php`)

- Lit `$_GET['token']` et appelle `AuthController::verifyToken`.
- Si le token correspond à un utilisateur, met à jour `verification_token` à `NULL` via `UserModel::updateToken`.
- Affiche une carte de statut avec un emoji (✅ / ⚠️).

### 5.4 Déconnexion (`public/logout.php`)

- Efface la session puis redirige vers `login.php`.

## 6. Modèle de données MariaDB

Le fichier `database/schema.sql` reconstruit entièrement la base.

### 6.1 Tables

- **`users`** : profils (admin/teacher/student), biographie, tarif horaire, statut, token de vérification, timestamps.
- **`appointments`** : créneaux planifiés, statut (`open`, `booked`, `cancelled`, `absent`), clefs étrangères vers les enseignants/élèves.
- **`reviews`** : avis des élèves (note 1–5, commentaire) reliés aux enseignants.

### 6.2 Données de démonstration

- 5 utilisateurs pré-créés (1 admin, 2 professeurs, 2 élèves) avec le mot de passe `Password123!`.
- 2 rendez-vous exemples (un créneau libre, un créneau réservé).
- 1 avis positif pour Camille Dupont.

### 6.3 Procédure d'installation

```bash
# Création de la base et insertion des données
mariadb -u root -p < database/schema.sql
```

Si vous avez déjà une base existante, commentez les instructions `DROP DATABASE`/`CREATE DATABASE` avant d'exécuter le script.

## 7. Configuration applicative

- **`config/db.php`** fournit les constantes `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `DB_CHARSET` ainsi que `MAIL_FROM` / `MAIL_FROM_NAME`.
- La fonction `getDbConnection()` construit un DSN `mysql:` et renvoie un PDO configuré avec `ERRMODE_EXCEPTION` et `FETCH_ASSOC`.
- Le fichier est autoloadé via Composer (section `autoload.files` dans `composer.json`), garantissant que `getDbConnection()` est disponible dès que `vendor/autoload.php` est inclus.

## 8. Dépendances & Composer

`composer.json` définit :

- L'autoload PSR-4 `"App\\": ""` permettant de charger `App\Controllers`, `App\Models`, `App\Includes`.
- `require` : `phpmailer/phpmailer`.

Installation :

```bash
composer install
```

En production, le script `scripts/deploy_debian.sh` exécute `composer install --no-dev --optimize-autoloader` en tant qu'utilisateur `www-data`.

## 9. Front-end & Bootstrap

- Les pages reposent sur Bootstrap 5 pour la grille, les boutons et formulaires (`card card-auth`, `btn btn-primary`, etc.).
- Font Awesome fournit les icônes listées sur la page d'accueil.
- `public/assets/css/main.css` complète la charte : couleurs primaires, ombres, style des alertes.
- `public/assets/js/main.js` contient un script qui masque automatiquement les messages flash (`data-flash`) après quelques secondes et expose un hook pour initialiser FullCalendar lorsque le module sera branché.

## 10. Déploiement Debian/Apache

Le script `scripts/deploy_debian.sh` automatise :

1. Installation des paquets (`apache2`, `mariadb-{server,client}`, `php` + extensions, `git`, `curl`, `unzip`).
2. Installation globale de Composer si absent.
3. Clonage ou mise à jour du dépôt dans `/var/www/<APP_NAME>`.
4. Exécution de `composer install` côté serveur.
5. Attribution des permissions `www-data`.
6. Création/activation d'un vhost Apache pointant vers `public/` + activation de `mod_rewrite`.
7. Import optionnel du schéma (`IMPORT_SCHEMA=true`).

Variables personnalisables (via environnements ou édition du script) : `APP_DIR`, `APP_DOMAIN`, `DB_USER`, `DB_PASS`, `GIT_REPO`, etc.

## 11. Flux utilisateur résumé

1. **Visiteur** ouvre `index.php` (présentation + CTA).
2. **Inscription** via `register.php` : soumission → `AuthController::register` → mail avec lien `verify.php?token=...`.
3. **Vérification** du compte → token annulé → redirection manuelle vers `login.php`.
4. **Connexion** → `AuthController::login` → session → redirection `dashboard.php`.
5. **Tableau de bord** (`dashboard.php`) affiche le rôle et rappelle les prochaines intégrations (FullCalendar, modèles `Appointment`/`Review`).
6. **Déconnexion** via `logout.php` qui réinitialise la session.

## 12. Pistes d'extension

- Implémenter `AppointmentModel` et `ReviewModel` pour exploiter les tables existantes.
- Ajouter des vues dans `views/admin`, `views/teacher`, `views/student` (actuellement vides).
- Intégrer FullCalendar côté `dashboard.php` en s'appuyant sur l'asset déjà chargé.
- Renforcer la sécurité : CSRF tokens, contrôles de rôle sur les routes, politiques de mot de passe plus strictes.
- Externaliser les secrets (DB, SMTP) via variables d'environnement ou fichiers `.env` non versionnés.

---

Ce document sert de référence complète pour les nouveaux contributeurs qui doivent comprendre la structure, les flux et les points d'intégration du projet Music School.
