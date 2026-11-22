@echo off
cd /d "%~dp0"
title DictaFlow - Minimalist English Dictation Platform
echo ===================================================
echo Khoi dong DictaFlow tren http://localhost:8000
echo Pure White - Sharp Edges - Ho tro MySQL va Mobile
echo ===================================================

:: Tu dong kiem tra va khoi dong MySQL neu chua chay
netstat -ano | findstr :3306 >nul
if errorlevel 1 (
    echo [INFO] Dang khoi dong MySQL daemon tu XAMPP...
    if exist "E:\Xampp\mysql\bin\mysqld.exe" (
        start /b "" "E:\Xampp\mysql\bin\mysqld.exe" --defaults-file="E:\Xampp\mysql\bin\my.ini" --standalone
        timeout /t 2 /nobreak >nul
    )
)

echo [OK] May chu san sang.
start http://localhost:8000
"E:\Xampp\php\php.exe" -S localhost:8000 -t public public/index.php
pause
