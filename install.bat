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
    echo ❌ PHP not found. Please install PHP 8.1+ from https://php.net/downloads
    echo.
    echo Download PHP 8.1+ ZIP, extract to C:\php, add C:\php to PATH environment variable
    pause
    exit /b 1
)

for /f "tokens=2 delims= " %%i in ('php -r "echo PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;"') do set PHP_VERSION=%%i
echo ✅ PHP %PHP_VERSION% detected

REM Check if PHP version is 8.1+
for /f "tokens=1,2 delims=." %%a in ("%PHP_VERSION%") do (
    if %%a LSS 8 (
        echo ❌ PHP 8.1+ required, found %PHP_VERSION%
        pause
        exit /b 1
    )
    if %%a EQU 8 if %%b LSS 1 (
        echo ❌ PHP 8.1+ required, found %PHP_VERSION%
        pause
        exit /b 1
    )
)

REM Check Composer
echo Checking Composer...
composer --version >nul 2>&1
if %errorlevel% neq 0 (
    echo ❌ Composer not found. Please install from https://getcomposer.org/
    echo.
    echo Download Composer-Setup.exe and install globally
    pause
    exit /b 1
)
echo ✅ Composer detected

REM Install dependencies
echo.
echo Installing dependencies (this may take a few minutes)...
composer install --no-dev --optimize-autoloader
if %errorlevel% neq 0 (
    echo ❌ Failed to install dependencies
    echo.
    echo Try running: composer install --no-dev
    pause
    exit /b 1
)
echo ✅ Dependencies installed

REM Setup environment
echo.
echo Setting up environment...
if not exist ".env" (
    copy ".env.example" ".env" >nul
    echo ✅ Environment file created (.env)
    echo ⚠️  You can edit .env file to customize settings
) else (
    echo ⚠️  .env file already exists (keeping existing configuration)
)

REM Create directories
echo.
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
echo.
echo Setting up database...
php setup/install.php
if %errorlevel% neq 0 (
    echo ❌ Failed to setup database
    echo.
    echo Try running: php setup/install.php
    pause
    exit /b 1
)
echo ✅ Database initialized

REM Generate sample data
echo.
echo Setting up sample data...
if not exist "data\realistic_security_logs.log" (
    echo Creating sample log file...
    php -r "
    echo 'Creating sample security logs...' . PHP_EOL;
    $logEntries = [];
    $ips = ['203.0.113.45', '198.51.100.23', '192.168.1.100', '10.0.0.50'];
    $signatures = ['ET SCAN Potential SSH Scan', 'GPL ATTACK_RESPONSE id check returned root', 'TROJAN-ACTIVITY Suspicious Connection'];
    for(\$i = 0; \$i < 50; \$i++) {
        \$logEntry = sprintf('[%s] [**] [1:2000001:%d] %s [**] {TCP} %s:50000 -> 192.168.1.10:22',
            date('m/d/Y-H:i:s.') . rand(100000, 999999),
            rand(1, 10),
            \$signatures[array_rand(\$signatures)],
            \$ips[array_rand(\$ips)]
        );
        \$logEntries[] = \$logEntry;
    }
    file_put_contents('data/realistic_security_logs.log', implode(PHP_EOL, \$logEntries));
    echo 'Sample log file created: data/realistic_security_logs.log' . PHP_EOL;
    "
    echo ✅ Sample data generated
) else (
    echo ⚠️  Sample data already exists
)

echo.
echo 🎉 Installation completed successfully!
echo.
echo ==================================
echo  🚀 How to start CyberHunter:
echo ==================================
echo.
echo 1. Start the server:
echo    php -S localhost:3000 -t public/
echo.
echo 2. Open in browser:
echo    http://localhost:3000
echo.
echo 3. Upload a log file:
echo    - Use data\realistic_security_logs.log for testing
echo    - Or upload your own security logs
echo.
echo 4. View dashboard:
echo    - Click "Dashboard Live" after upload
echo    - Explore analysis and visualizations
echo.
echo ==================================
echo  📚 Additional Information:
echo ==================================
echo.
echo - Configuration file: .env
echo - Logs directory: logs\
echo - Upload directory: uploads\
echo - Sample data: data\
echo - Documentation: README.md
echo.
echo ⚠️  For production use:
echo - Edit .env file (change APP_KEY, set APP_DEBUG=false)
echo - Configure proper web server (Apache/Nginx)
echo - Set up SSL/HTTPS
echo.
echo 🆘 Need help?
echo - Read INSTALLATION_GUIDE.md for detailed instructions
echo - Visit: https://github.com/Mohamed-abidi-95/CyberHunter
echo.
pause
