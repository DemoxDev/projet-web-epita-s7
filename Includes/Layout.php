<?php

namespace App\Includes;

class Layout
{
    public static function renderHeader(string $pageTitle = 'Music School'): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
        if ($basePath === '/') {
            $basePath = '';
        }
        ?>
        <!DOCTYPE html>
        <html lang="fr">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
            <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" integrity="sha512-SnH5WK+bZxgPHs44uWIX+LLJAJ9/2PkPKZ5QiAj6Ta86w+fsb2TkcmfRyVX3pBnMFcV7oQPJkl9QevSCWr3W6A==" crossorigin="anonymous" referrerpolicy="no-referrer" />
            <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css">
            <link rel="stylesheet" href="<?php echo $basePath; ?>/assets/css/main.css">
        </head>
        <body>
        <nav class="navbar navbar-expand-lg bg-body-tertiary border-bottom mb-4">
          <div class="container-fluid">
            <a class="navbar-brand" href="<?php echo $basePath; ?>/index.php">Music School</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
              <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
              <ul class="navbar-nav ms-auto">
                <?php if (!empty($_SESSION['user_role'])): ?>
                  <?php if (($_SESSION['user_role'] ?? '') === 'admin'): ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/admin.php">Administration</a></li>
                  <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/dashboard.php">Tableau de bord</a></li>
                  <?php endif; ?>
                  <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/teachers_list.php">Nos professeurs</a></li>
                  <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/my_schedule.php">Mon planning</a></li>
                  <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/logout.php">Se déconnecter</a></li>
                <?php else: ?>
                  <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/login.php">Connexion</a></li>
                  <li class="nav-item"><a class="nav-link" href="<?php echo $basePath; ?>/register.php">Inscription</a></li>
                <?php endif; ?>
              </ul>
            </div>
          </div>
        </nav>
        <div class="container">
        <?php
    }

    public static function renderFooter(): void
    {
        ?>
        </div>
        <script src="https://code.jquery.com/jquery-3.7.1.min.js" integrity="sha256-3fu41gkR7G8G6gtijgCta0VJ5Y8dE2XG3P3p3uHc9VY=" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
        <script src="<?php echo $basePath; ?>/assets/js/main.js"></script>
        </body>
        </html>
        <?php
    }
}
