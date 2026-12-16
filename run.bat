@echo off
cd /d "%~dp0"
title TOEIC Dictation - Java Spring Boot 3 (http://localhost:8000)
echo =========================================================
echo Khoi dong TOEIC Dictation (Java Spring Boot 3 + Thymeleaf)
echo Dia chi: http://localhost:8000
echo =========================================================

:: Tu dong kiem tra va khoi dong MySQL tu XAMPP neu chua chay
netstat -ano | findstr :3306 >nul
if errorlevel 1 (
    echo [INFO] Dang khoi dong MySQL tu XAMPP...
    if exist "E:\Xampp\mysql\bin\mysqld.exe" (
        start /b "" "E:\Xampp\mysql\bin\mysqld.exe" --defaults-file="E:\Xampp\mysql\bin\my.ini" --standalone
        timeout /t 2 /nobreak >nul
    )
)

cd /d "%~dp0spring-app"
if exist "target\toeic-dictation-spring-1.0.0.jar" (
    echo [OK] Dang chay tu JAR da dong goi...
    start http://localhost:8000
    java -jar target\toeic-dictation-spring-1.0.0.jar
) else (
    echo [INFO] Chua co file JAR, dang build va khoi dong bang Maven Wrapper...
    call mvnw.cmd spring-boot:run
)
pause
