<?php
require_once __DIR__ . '/sicurezza.php';
require_once __DIR__ . '/formato_comunicato.php';
require_once __DIR__ . '/dati_pagina.php';
require_once __DIR__ . '/immagini_comunicato.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Rome');

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaCsrf();
    $titolo = trim($_POST['titolo'] ?? '');
    $estratto = trim($_POST['estratto'] ?? '');
    $testoInput = normalizzaRigheComunicato($_POST['testo'] ?? '');

    if (!empty($titolo) && !empty($estratto) && trim($testoInput) !== '') {
        $giorniMese = [
            1 => 'Gennaio', 2 => 'Febbraio', 3 => 'Marzo', 4 => 'Aprile', 
            5 => 'Maggio', 6 => 'Giugno', 7 => 'Luglio', 8 => 'Agosto', 
            9 => 'Settembre', 10 => 'Ottobre', 11 => 'Novembre', 12 => 'Dicembre'
        ];
        $dataOggi = date('j') . ' ' . $giorniMese[(int)date('n')] . ' ' . date('Y') . ' • ' . date('H:i');

        aggiornaArchivioComunicati(static function (array &$comunicati, array &$caricate) use ($titolo, $estratto, $testoInput, $dataOggi): void {
            // Calcola il nuovo ID massimo
            $maxId = 0;
            foreach ($comunicati as $c) {
                if (isset($c['id']) && is_numeric($c['id'])) {
                    $maxId = max($maxId, intval($c['id']));
                }
            }
            $nuovoId = (string)($maxId + 1);

            // Crea il nuovo elemento
            $nuovoElemento = [
                "id" => $nuovoId,
                "titolo" => $titolo,
                "estratto" => $estratto,
                "testo" => formattaTestoComunicato($testoInput),
                "testo_originale" => $testoInput,
                "data" => $dataOggi,
            ];
            $immagini = caricaImmaginiComunicato([], $caricate);
            if ($immagini) {
                $nuovoElemento['immagini'] = $immagini;
            }

            // Inserisce il nuovo comunicato in cima alla lista
            array_unshift($comunicati, $nuovoElemento);

        });
        header('Location: ' . urlDopoAggiornamento('comunicazioni.php'), true, 303);
        exit;
    }
}

header("Location: comunicazioni.php");
exit;
?>
