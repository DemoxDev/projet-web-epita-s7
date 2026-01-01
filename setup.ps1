# ===============================
# CONFIGURATION
# ===============================

$PROJECT_ROOT = "C:\Users\admin\Desktop\PWEB\projet-web-epita-s7"
$PHP_EXE      = "C:\xampp\php\php.exe"
$MYSQL_START  = "C:\xampp\mysql_start.bat"

# ===============================
# 1. START MYSQL
# ===============================

Write-Host "Starting MySQL..."
Start-Process -FilePath $MYSQL_START -WindowStyle Hidden
Start-Sleep -Seconds 5

$mysqlOk = Test-NetConnection -ComputerName localhost -Port 3306 -InformationLevel Quiet
if (-not $mysqlOk) {
    Write-Error "MySQL is not running on port 3306"
    exit 1
}
Write-Host "MySQL is running OK"

# ===============================
# 2. CREATE .env.local
# ===============================

Write-Host "Creating .env.local..."

$envContent = @"
DB_HOST=localhost
DB_PORT=3306
DB_NAME=projet_web_3
DB_USER=musicSchool
DB_PASS=N!zXbEGcVjf36*X7W5nR
DB_CHARSET=utf8mb4
"@

$envPath = Join-Path $PROJECT_ROOT ".env.local"
$envContent | Out-File -FilePath $envPath -Encoding utf8

Write-Host ".env.local created"

# ===============================
# 3. COMPOSER INSTALL
# ===============================

Write-Host "Running composer install..."

Set-Location $PROJECT_ROOT

& $PHP_EXE composer.phar install

if ($LASTEXITCODE -ne 0) {
    Write-Error "Composer install failed"
    exit 1
}

Write-Host "Composer install finished"

# ===============================
# 4. START PHP SERVER
# ===============================

Write-Host "Starting PHP server on http://localhost:8000"

Start-Process `
    -FilePath $PHP_EXE `
    -ArgumentList "-S localhost:8000 -t public" `
    -WorkingDirectory $PROJECT_ROOT

Start-Sleep -Seconds 2

# ===============================
# 5. OPEN BROWSER
# ===============================

Start-Process "http://localhost:8000"

Write-Host "Setup complete"
