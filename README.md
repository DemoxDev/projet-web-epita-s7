# Music School Management Skeleton

Starter MVC-style scaffolding for the "Projet 3" music teacher/student platform. It focuses on clean organization without full-stack frameworks so you can iterate quickly on authentication, scheduling, reviews, and administration features.

## Stack

- PHP 8.1+
- MySQL/MariaDB (`projet_web_3` database)
- Apache (Serve the `public/` directory)
- Composer dependencies: `phpmailer/phpmailer`
- Front-end utilities: Bootstrap 5, Font Awesome, jQuery, FullCalendar (via CDN)

## Project structure

```text
config/                 # PDO + mail configuration (App\Config namespace)
controllers/            # Business logic (AuthController)
database/schema.sql     # DDL + demo data for projet_web_3
includes/Layout.php     # Layout helper class (navbar + assets)
models/                 # Data-access layer (UserModel)
public/                 # Web root (index/login/register/dashboard/...)
public/assets/          # Static CSS/JS bundled with the public root
vendor/                 # Composer dependencies
```

## Getting started

```bash
# 1. Install dependencies
authenticated-shell➜ cd /path/to/projet-web-epita-s7
composer install

# 2. Prepare the database (adjust credentials first)
mariadb -u root -p < database/schema.sql

# 3. Configure credentials
cp config/db.php config/db.local.php # optional backup
# edit config/db.php: set DB_USER, DB_PASS, MAIL_FROM, etc.

# 4. Serve the app
# Point Apache/Nginx document root to /path/to/projet-web-epita-s7/public
# or run PHP's built-in server for quick testing
php -S localhost:8000 -t public
```

Default seed accounts (password `Password123!`):

| Role    | Email                        |
| ------- | ---------------------------- |
| Admin   | `admin@example.com`          |
| Teacher | `camille.dupont@example.com` |
| Teacher | `hugo.martin@example.com`    |
| Student | `lea.bernard@example.com`    |
| Student | `noah.petit@example.com`     |

## Next steps

- Implement controllers/models for appointments and reviews.
- Integrate FullCalendar in `dashboard.php` and expose AJAX endpoints.
- Build admin views inside `views/admin` for moderating users/comments.
- Extend email templates (still using sendmail/PHPMailer from reference project).
- Add CSRF protection + form request classes once flows stabilise.

With this scaffold in place you can focus on the calendar, absence reporting, rating workflow, and moderation UI required by the project brief.
