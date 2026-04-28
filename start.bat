@echo off
title Lunara Sports - Dev Server
echo =============================================
echo   LUNARA SPORTS - Starting Development Server
echo =============================================
echo.

echo [1/2] Starting Backend (Laravel - Port 8000)...
start "Lunara Backend" cmd /k "cd /d c:\laragon\www\LunaraSportsFix\backend && php artisan serve"

echo [2/2] Starting Frontend (React/Vite - Port 5173)...
start "Lunara Frontend" cmd /k "cd /d c:\laragon\www\LunaraSportsFix\frontend && npm run dev"

echo.
echo =============================================
echo  Backend  : http://localhost:8000
echo  Frontend : http://localhost:5173
echo =============================================
echo.
echo Kedua server sudah berjalan di jendela terpisah.
echo Tutup jendela ini jika mau.
pause
