<?php
// ============================================================
// includes/config.php — Konfiguracja + połączenie z bazą danych
// Dołącz ten plik jako PIERWSZY we wszystkich stronach.
// ============================================================

// --- Środowisko ---
define('APP_ENV',  'development');    // 'development' | 'production'
define('APP_NAME', 'FishStore');
define('APP_URL',  'http://localhost/fishstore');

// --- Ścieżki ---
define('ROOT_PATH',   __DIR__ . '/..');
define('UPLOAD_PATH', ROOT_PATH . '/uploads/');
define('UPLOAD_URL',  APP_URL  . '/uploads/');

// --- Wyświetlanie błędów ---
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(0);
    ini_set('display_errors', '0');
}

date_default_timezone_set('Europe/Warsaw');

// --- Sesja ---
if (session_status() === PHP_SESSION_NONE) {
    session_name('fishstore');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.use_strict_mode', '1');
    session_start();
}

// ============================================================
// Połączenie z MySQL (PDO)
// ============================================================
define('DB_HOST', 'localhost');
define('DB_NAME', 'fishstore');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    // W produkcji — zaloguj i pokaż przyjazny błąd
    if (APP_ENV === 'development') {
        die('<pre style="color:red">Błąd DB: ' . htmlspecialchars($e->getMessage()) . '</pre>');
    } else {
        die('Błąd połączenia z bazą danych. Spróbuj ponownie później.');
    }
}

// ============================================================
// Stałe aplikacji
// ============================================================
define('PRODUCTS_PER_PAGE', 9);
define('UPLOAD_MAX_MB',      3);
define('ALLOWED_IMG_TYPES',  serialize(['image/jpeg', 'image/png', 'image/webp']));
