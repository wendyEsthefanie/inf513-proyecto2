@echo off
cd /d "%~dp0"
if not exist vendor\autoload.php (
 echo Primero ejecuta composer install y sigue README_WINDOWS.md.
 pause
 exit /b 1
)
if not exist .env (
 echo Configura primero el archivo .env siguiendo README_WINDOWS.md.
 pause
 exit /b 1
)
php artisan serve --host=127.0.0.1 --port=8092
pause
