# Quick Setup Guide

## 1. Start MySQL

```powershell
C:\xampp\mysql_start.bat
```

Verify MySQL is running:
```powershell
Test-NetConnection -ComputerName localhost -Port 3306 -InformationLevel Quiet
```
Should return `True`

## 2. Configure .env.local

Create `.env.local` file in project root:

```powershell
@"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_HOST=db
DB_PORT=3306
DB_NAME=db
DB_USER=db
DB_PASS=db
DB_CHARSET=utf8mb4
DB_SOCKET=

SMTP_MODE=smtp
SMTP_HOST=mailpit
SMTP_PORT=1025
SMTP_SECURITY=null
SMTP_USER=null
SMTP_PASS=null

MAIL_FROM=no-reply@localhost
MAIL_FROM_NAME="Système Inscription"
"@ | Out-File -FilePath .env.local -Encoding utf8
```

Or manually create `.env.local` with:
```env
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost

DB_HOST=db
DB_PORT=3306
DB_NAME=db
DB_USER=db
DB_PASS=db
DB_CHARSET=utf8mb4
DB_SOCKET=

SMTP_MODE=smtp
SMTP_HOST=mailpit
SMTP_PORT=1025
SMTP_SECURITY=null
SMTP_USER=null
SMTP_PASS=null

MAIL_FROM=no-reply@localhost
MAIL_FROM_NAME="Système Inscription"
```

## 3. Start PHP Server

```powershell
C:\xampp\php\php.exe -S localhost:8000 -t public
```

Keep this terminal open. Server runs in foreground.

## 4. Open Browser

```powershell
Start-Process "http://localhost:8000"
```

Or manually go to: **http://localhost:8000**
