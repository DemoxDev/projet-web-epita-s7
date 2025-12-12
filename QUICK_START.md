# Quick Start Guide - How to Run the App

## Prerequisites

Before running the app, you need:

1. **PHP 8.1 or higher** installed and added to your PATH
2. **Composer** installed and added to your PATH
3. **MySQL/MariaDB** database server running

## Step-by-Step Instructions

### 1. Install PHP (if not already installed)

**Windows:**
- Download PHP from https://windows.php.net/download/
- Extract to a folder (e.g., `C:\php`)
- Add PHP to your system PATH:
  - Open System Properties → Environment Variables
  - Add `C:\php` to the PATH variable
- Restart your terminal/PowerShell

**Or use XAMPP/WAMP:**
- Download XAMPP from https://www.apachefriends.org/
- PHP will be available at `C:\xampp\php\php.exe`

### 2. Install Composer (if not already installed)

- Download from https://getcomposer.org/download/
- Run the Windows installer
- Or download `composer.phar` and use it directly

### 3. Install Project Dependencies

Open PowerShell in the project directory and run:

```powershell
composer install
```

This will install PHPMailer and set up the autoloader.

### 4. Set Up the Database

1. Make sure MySQL/MariaDB is running
2. Create the database and import the schema:

```powershell
# Using MySQL command line (adjust credentials as needed)
mysql -u root -p < database/schema.sql
```

Or manually:
- Open MySQL/MariaDB client
- Create database: `CREATE DATABASE projet_web_3;`
- Import: `source database/schema.sql;`

3. **Update database credentials** in `config/db.php` if needed:
   - Default user: `musicSchool`
   - Default password: `N!zXbEGcVjf36*X7W5nR`
   - Database: `projet_web_3`

### 5. Start the PHP Built-in Server

From the project root directory, run:

```powershell
php -S localhost:8000 -t public
```

**If PHP is not in PATH**, use the full path:
```powershell
# For XAMPP:
C:\xampp\php\php.exe -S localhost:8000 -t public

# Or wherever your PHP is installed:
C:\php\php.exe -S localhost:8000 -t public
```

### 6. Open in Browser

Open your web browser and navigate to:

```
http://localhost:8000
```

You should see the home page!

## Alternative: Using XAMPP/WAMP

If you're using XAMPP or WAMP:

1. Copy the project to `C:\xampp\htdocs\projet-web-epita-s7\` (or your WAMP www directory)
2. Configure Apache to point to the `public` folder
3. Or access via: `http://localhost/projet-web-epita-s7/public/`

## Test Accounts

After setting up the database, you can use these test accounts (password: `Password123!`):

- **Admin**: `admin@example.com`
- **Teacher**: `camille.dupont@example.com`
- **Student**: `lea.bernard@example.com`

## Troubleshooting

### "PHP is not recognized"
- Make sure PHP is installed and added to your system PATH
- Or use the full path to `php.exe` when running commands

### "Composer is not recognized"
- Install Composer and add it to your PATH
- Or download `composer.phar` and use: `php composer.phar install`

### Database connection errors
- Check that MySQL/MariaDB is running
- Verify credentials in `config/db.php`
- Make sure the database `projet_web_3` exists

### Port 8000 already in use
- Use a different port: `php -S localhost:8080 -t public`
- Then access: `http://localhost:8080`

### Login as teacher
camille.dupont@example.com
Password123!