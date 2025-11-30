@echo off
REM CyberHunter Windows Installation Script

echo.
echo 🛡️  CyberHunter Installation Script
echo ==================================
echo.

REM Check PHP
echo Checking PHP version...
php -v >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ PHP not found. Please install PHP 8.1+
    pause
    exit /b 1
)

for /f "tokens=2 delims= " %%i in ('php -r "echo PHP_VERSION;"') do set PHP_VERSION=%%i
echo ✅ PHP %PHP_VERSION% detected

REM Check Composer
echo Checking Composer...
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ⚠️  Composer not found. Please install Composer from https://getcomposer.org/
    pause
    exit /b 1
)
echo ✅ Composer detected

REM Install dependencies
echo Installing dependencies...
composer install --no-dev --optimize-autoloader
if %errorlevel% neq 0 (
    echo ❌ Failed to install dependencies
    pause
    exit /b 1
)
echo ✅ Dependencies installed

REM Setup environment
echo Setting up environment...
if not exist ".env" (
    copy ".env.example" ".env"
    echo ✅ Environment file created
    echo ⚠️  Please edit .env file with your configuration
) else (
    echo ⚠️  .env file already exists
)

REM Create directories
echo Creating directories...
if not exist "logs" mkdir logs
if not exist "uploads" mkdir uploads
if not exist "cache" mkdir cache
if not exist "temp" mkdir temp
if not exist "data\geoip" mkdir data\geoip
if not exist "reports" mkdir reports
if not exist "exports" mkdir exports
echo. > logs\.gitkeep
echo. > uploads\.gitkeep
echo ✅ Directories created

REM Setup database
echo Setting up database...
php setup/install.php
if %errorlevel% neq 0 (
    echo ❌ Failed to setup database
    pause
    exit /b 1
)
echo ✅ Database initialized

REM Generate sample data
echo Setting up sample data...
if not exist "data\sample_security_logs.log" (
    php setup/generate-sample-data.php
    echo ✅ Sample data generated
) else (
    echo ⚠️  Sample data already exists
)

echo.
echo 🎉 Installation completed successfully!
echo.
echo Next steps:
echo 1. Edit .env file with your configuration
echo 2. Start the server: php -S localhost:3000 -t public/
echo 3. Open http://localhost:3000 in your browser
echo.
echo For more information, see README.md
echo.
pause
