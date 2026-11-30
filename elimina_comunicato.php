<?php
require_once __DIR__ . '/sicurezza.php';
require_once __DIR__ . '/immagini_comunicato.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Controllo di sicurezza rigoroso: solo il presidente loggato può eliminare
if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit;
}
verificaCsrf();
$idDaEliminare = $_POST['id'] ?? null;

if (is_string($idDaEliminare)) {
    aggiornaArchivioComunicati(static function (array &$comunicati) use ($idDaEliminare): void {
        $comunicati = array_values(array_filter($comunicati, static function ($c) use ($idDaEliminare) {
            return $c['id'] !== $idDaEliminare;
        }));
    });
}

// Torna alla lista delle comunicazioni
header("Location: comunicazioni.php");
exit;
?>
