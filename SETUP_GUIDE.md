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
DB_HOST=localhost
DB_PORT=3306
DB_NAME=projet_web_3
DB_USER=musicSchool
DB_PASS=N!zXbEGcVjf36*X7W5nR
DB_CHARSET=utf8mb4
"@ | Out-File -FilePath .env.local -Encoding utf8
```

Or manually create `.env.local` with:
```env
DB_HOST=localhost
DB_PORT=3306
DB_NAME=projet_web_3
DB_USER=musicSchool
DB_PASS=N!zXbEGcVjf36*X7W5nR
DB_CHARSET=utf8mb4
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
