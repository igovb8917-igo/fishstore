<?php
/**
 * reset_passwords.php
 * Uruchom TEN PLIK JEDEN RAZ po imporcie bazy danych,
 * aby ustawić prawidłowe hasze haseł dla kont demo.
 *
 * Uruchomienie: http://localhost/fishstore/reset_passwords.php
 * Następnie usuń ten plik z serwera!
 */

require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/helpers.php';

$accounts = [
    'admin@fishstore.pl' => 'Admin123!',
    'marek@example.com'  => 'Admin123!',
];

echo '<pre style="font-family:monospace;background:#0d0f12;color:#eef0f5;padding:20px;">';
echo "FishStore — Reset haseł demo\n";
echo str_repeat('─', 40) . "\n\n";

foreach ($accounts as $email => $password) {
    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $pdo->prepare('UPDATE users SET password = ? WHERE email = ?');
    $stmt->execute([$hash, $email]);

    $rows = $stmt->rowCount();
    if ($rows > 0) {
        echo "✓ {$email} — hasło ustawione: {$password}\n";
    } else {
        echo "✗ {$email} — nie znaleziono konta\n";
    }
}

echo "\n✅ Gotowe! Usuń ten plik (reset_passwords.php) z serwera.\n";
echo '</pre>';
