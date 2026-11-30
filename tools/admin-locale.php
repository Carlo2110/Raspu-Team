<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = getenv('RASPU_LOCAL_DB');
if ($db === false || $db === '') {
    fwrite(STDERR, "Avvia questo script tramite avvia-locale.ps1.\n");
    exit(1);
}

$pdo = new PDO('sqlite:' . $db);
$pdo->exec('CREATE TABLE IF NOT EXISTS utenti (username TEXT PRIMARY KEY, password TEXT NOT NULL)');
$username = 'admin-locale';
$query = $pdo->prepare('SELECT 1 FROM utenti WHERE username = ?');
$query->execute([$username]);
$scegliPassword = in_array('--password-da-stdin', $argv, true);
if (!$query->fetchColumn() || in_array('--reset', $argv, true) || $scegliPassword) {
    $password = $scegliPassword ? base64_decode(trim((string) fgets(STDIN)), true) : bin2hex(random_bytes(12));
    if ($password === false || $password === '' || strlen($password) > 72 || str_contains($password, "\0")) {
        fwrite(STDERR, "La password deve contenere da 1 a 72 byte, senza caratteri nulli.\n");
        exit(1);
    }
    $save = $pdo->prepare('INSERT OR REPLACE INTO utenti (username, password) VALUES (?, ?)');
    $save->execute([$username, password_hash($password, PASSWORD_DEFAULT)]);
    echo $scegliPassword ? "Password aggiornata per $username.\n" : "Utente: $username\nPassword locale: $password\n";
} else {
    echo "Utente: $username (per una nuova password usa -ResetPassword).\n";
}
