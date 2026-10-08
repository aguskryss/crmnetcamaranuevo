@echo off
setlocal
cd /d "%~dp0"

echo.
echo =====================================
echo   CRM Netcamara - servidor local
echo =====================================
echo.

echo Liberando puerto 8000 si estaba ocupado...
for /f "tokens=5" %%a in ('netstat -ano ^| findstr ":8000" ^| findstr "LISTENING"') do (
    taskkill /F /PID %%a >nul 2>nul
)

echo Limpiando cache de Laravel...
php artisan config:clear
php artisan view:clear

echo.
echo Probando conexion a MySQL...
php artisan migrate:status >nul
if errorlevel 1 (
    echo.
    echo ERROR: No se pudo conectar a MySQL desde esta terminal.
    echo Revisa internet, firewall, credenciales o permisos del hosting.
    echo.
    pause
    exit /b 1
)

echo Conexion a MySQL OK.
echo.
echo Abriendo CRM en http://127.0.0.1:8000
echo Para diagnostico: http://127.0.0.1:8000/db-check
echo Deja esta ventana abierta mientras uses el sistema.
echo.

start "" http://127.0.0.1:8000/db-check
php -S 127.0.0.1:8000 -t public vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php

pause
