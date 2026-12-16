<?php

// In locale si legge la versione Git fino al primo salvataggio di ciascun archivio.
// La destinazione delle scritture è sempre separata, anche se la copia non esiste ancora.
function archivioSito(string $nome, bool $scrittura = false): string
{
    $ufficiale = __DIR__ . '/' . $nome;
    $cartella = getenv('RASPU_LOCAL_DIR');
    if ($cartella === false || $cartella === '') {
        // Server PHP di AVVIO_LOCALE, test da terminale e Laragon su Windows.
        if (PHP_SAPI !== 'cli-server' && PHP_SAPI !== 'cli' && PHP_OS_FAMILY !== 'Windows') {
            return $ufficiale;
        }
        $cartella = __DIR__ . '/.dati-locali';
    }

    $locale = $cartella . '/' . $nome;
    if (!$scrittura) {
        return is_file($locale) ? $locale : $ufficiale;
    }
    if (!is_dir($cartella) && !@mkdir($cartella, 0700, true) && !is_dir($cartella)) {
        throw new RuntimeException('Impossibile creare la cartella dei dati di prova.');
    }
    return $locale;
}
