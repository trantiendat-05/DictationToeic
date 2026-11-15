@echo off
cd /d "%~dp0"
title DictaFlow - Minimalist English Dictation Platform
echo ===================================================
echo Starting DictaFlow on http://localhost:8000
echo Pure White - Sharp Edges - Distraction-Free
echo ===================================================
start http://localhost:8000
"E:\Xampp\php\php.exe" -S localhost:8000 -t public
pause

