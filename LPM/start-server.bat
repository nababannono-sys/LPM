@echo off
title LPM University System - Development Server
color 0A

echo ========================================
echo    LPM University System
echo    Development Server Starter
echo ========================================
echo.

:: Check if PHP is installed
where php >nul 2>nul
if %errorlevel% neq 0 (
    echo ERROR: PHP is not installed or not in PATH
    echo Please install PHP 8.0+ and add it to your system PATH
    pause
    exit /b 1
)

:: Check PHP version
for /f "tokens=2" %%i in ('php -v ^| findstr "PHP"') do set PHP_VERSION=%%i
echo PHP Version: %PHP_VERSION%
echo.

:: Create necessary directories if they don't exist
echo Creating necessary directories...
if not exist "uploads" mkdir uploads
if not exist "cache" mkdir cache
if not exist "logs" mkdir logs
if not exist "assets\css" mkdir assets\css
if not exist "assets\js" mkdir assets\js
if not exist "assets\img" mkdir assets\img

:: Set proper permissions (Windows equivalent)
echo Setting directory permissions...
icacls uploads /grant Everyone:F /T >nul 2>nul
icacls cache /grant Everyone:F /T >nul 2>nul
icacls logs /grant Everyone:F /T >nul 2>nul

:: Check if composer is installed
where composer >nul 2>nul
if %errorlevel% equ 0 (
    echo Installing dependencies with Composer...
    composer install --no-dev --optimize-autoloader
) else (
    echo WARNING: Composer not found. Please install dependencies manually.
)

:: Run database setup
echo.
echo Setting up database...
php setup-database.php
if %errorlevel% neq 0 (
    echo WARNING: Database setup failed. Please check your configuration.
    echo You can run setup-database.php manually later.
)

:: Test system
echo.
echo Testing system...
php test-system.php
if %errorlevel% neq 0 (
    echo WARNING: System test failed. Please check the errors above.
)

:: Start PHP built-in server
echo.
echo Starting PHP Development Server...
echo Server will be available at: http://localhost:8080
echo.
echo Press Ctrl+C to stop the server
echo ========================================
echo.

php -S localhost:8080 -t .

:: Keep window open after server stops
echo.
echo Server stopped.
echo.
pause