@echo off
setlocal
cd /d "%~dp0"
where php >nul 2>&1 || (echo PHP 8.4 is required. & exit /b 1)
if not exist vendor\autoload.php (
    where composer >nul 2>&1 || (echo Composer is required. & exit /b 1)
    set "COMPOSER_HOME=%CD%\.composer"
    call composer install --no-interaction || exit /b 1
)
if not exist .env copy .env.example .env >nul
findstr /b /x "APP_KEY=" .env >nul && (php artisan key:generate || exit /b 1)
if not exist database\database.sqlite type nul > database\database.sqlite
if /i "%~1"=="tunnel" (
    set "APP_DEBUG=false"
    set "TRUSTED_PROXIES=127.0.0.1"
    set "SESSION_COOKIE=__Host-transitads_tunnel"
    set "SESSION_SECURE_COOKIE=true"
    set "SESSION_HTTP_ONLY=true"
    set "SESSION_SAME_SITE=lax"
    set "SESSION_DOMAIN=null"
    set "SESSION_PATH=/"
    set "SESSION_ENCRYPT=true"
    set "DEMO_SEED=false"
    php artisan config:clear || exit /b 1
)
php artisan migrate --force || exit /b 1
echo TransitAds: http://127.0.0.1:8000/
cd public
php -d upload_max_filesize=6M -d post_max_size=8M -S 127.0.0.1:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
