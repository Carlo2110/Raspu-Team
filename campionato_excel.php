<?php

const CAMPIONATO_XML_FOGLIO = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
const CAMPIONATO_XML_RELAZIONI = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

/**
 * L'export «Formazioni» ha una testata per partita (A, Q, R) e i totali due righe sotto (F, W).
 */
function leggiExcelGiornataCampionato(string $percorso): array
{
    [$foglio, $righe] = leggiFoglioExcelCampionato($percorso);
    if (!preg_match('/\AGiornata\s+([1-9]\d{0,2})\z/ui', $foglio, $nomeGiornata)) {
        throw new InvalidArgumentException('Scegli l’Excel della singola giornata scaricato da Formazioni.');
    }

    $testate = [];
    foreach ($righe as $numero => $celle) {
        if (isset($celle['Q'])) {
            $testate[$numero] = true;
        }
        if (($celle['E'] ?? '') === 'Totale' || ($celle['V'] ?? '') === 'Totale') {
            $testate[$numero - 2] = true;
        }
    }
    ksort($testate, SORT_NUMERIC);

    $partite = [];
    foreach (array_keys($testate) as $numero) {
        $testata = $righe[$numero] ?? [];
        $totali = $righe[$numero + 2] ?? [];
        if (($totali['E'] ?? '') !== 'Totale' || ($totali['V'] ?? '') !== 'Totale') {
            throw new InvalidArgumentException('Mancano i totali di una delle partite nel file della giornata.');
        }
        $partite[] = leggiPartitaExcelCampionato(
            $testata['A'] ?? '', $testata['R'] ?? '', $testata['Q'] ?? '',
            $totali['F'] ?? '', $totali['W'] ?? '', false
        );
    }
    verificaSquadreExcelCampionato($partite);

    return ['giornata' => (int) $nomeGiornata[1], 'partite' => $partite];
}

/**
 * L'export del calendario completo dispone due blocchi per riga, nelle colonne A:E e G:K.
 */
function leggiExcelCalendarioCampionato(string $percorso): array
{
    [$foglio, $righe] = leggiFoglioExcelCampionato($percorso);
    if (strcasecmp($foglio, 'Calendario') !== 0) {
        throw new InvalidArgumentException('Scegli l’Excel del calendario completo della competizione.');
    }

    $giornate = [];
    foreach ([['A', 'B', 'C', 'D', 'E'], ['G', 'H', 'I', 'J', 'K']] as $colonne) {
        [$colCasa, $colPuntiCasa, $colPuntiFuori, $colFuori, $colRisultato] = $colonne;
        $colonne = array_flip($colonne);
        $giornata = null;
        foreach ($righe as $celle) {
            $casa = $celle[$colCasa] ?? '';
            if (preg_match('/\A([1-9]\d{0,2})\s*[ªº]?\s*Giornata\s+lega\z/ui', $casa, $intestazione)) {
                $giornata = (int) $intestazione[1];
                if (isset($giornate[$giornata])) {
                    throw new InvalidArgumentException('Il calendario contiene una giornata duplicata.');
                }
                $giornate[$giornata] = [];
                continue;
            }
            if ($giornata === null || !array_intersect_key($celle, $colonne)) {
                continue;
            }
            $giornate[$giornata][] = leggiPartitaExcelCampionato(
                $casa, $celle[$colFuori] ?? '', $celle[$colRisultato] ?? '',
                $celle[$colPuntiCasa] ?? '', $celle[$colPuntiFuori] ?? '', true
            );
        }
    }
    if (!$giornate) {
        throw new InvalidArgumentException('Nel file non ci sono giornate di lega.');
    }
    ksort($giornate, SORT_NUMERIC);
    foreach ($giornate as $partite) {
        verificaSquadreExcelCampionato($partite);
    }

    return $giornate;
}

function leggiPartitaExcelCampionato(
    string $casa,
    string $fuori,
    string $risultato,
    string $puntiCasa,
    string $puntiFuori,
    bool $ammettiFutura
): array {
    if ($casa === '' || $fuori === '' || strlen($casa) > 200 || strlen($fuori) > 200) {
        throw new InvalidArgumentException('Il file contiene una partita senza entrambe le squadre.');
    }
    $futura = in_array($risultato, ['', '-', '–'], true);
    $partita = ['casa' => $casa, 'fuori' => $fuori];
    if ($futura && $ammettiFutura) {
        foreach ([$puntiCasa, $puntiFuori] as $punti) {
            if ($punti !== '' && !preg_match('/\A0(?:[.,]0+)?\z/', $punti)) {
                throw new InvalidArgumentException('Il calendario contiene una partita con fantapunti ma senza risultato.');
            }
        }
        return $partita + ['gol_casa' => null, 'gol_fuori' => null, 'punti_casa' => null, 'punti_fuori' => null];
    }
    if (!preg_match('/\A(\d{1,3})\s*[-–−]\s*(\d{1,3})\z/u', $risultato, $gol)) {
        throw new InvalidArgumentException('Il file contiene una partita senza risultato definitivo.');
    }
    foreach ([$puntiCasa, $puntiFuori] as $punti) {
        if (!preg_match('/\A-?\d{1,4}(?:[.,]\d{1,6})?\z/', $punti)) {
            throw new InvalidArgumentException('Il file contiene una partita senza fantapunti validi.');
        }
    }

    return $partita + [
        'gol_casa' => (int) $gol[1],
        'gol_fuori' => (int) $gol[2],
        'punti_casa' => (float) str_replace(',', '.', $puntiCasa),
        'punti_fuori' => (float) str_replace(',', '.', $puntiFuori),
    ];
}

function verificaSquadreExcelCampionato(array $partite): void
{
    if (!$partite) {
        throw new InvalidArgumentException('Non ci sono partite da importare nella giornata.');
    }
    $squadre = [];
    foreach ($partite as $partita) {
        foreach ([$partita['casa'], $partita['fuori']] as $nome) {
            $chiave = function_exists('mb_strtolower') ? mb_strtolower($nome, 'UTF-8') : strtolower($nome);
            if (isset($squadre[$chiave])) {
                throw new InvalidArgumentException('Una squadra compare più di una volta nella stessa giornata.');
            }
            $squadre[$chiave] = true;
        }
    }
}

function leggiFoglioExcelCampionato(string $percorso): array
{
    $usaZip = class_exists(ZipArchive::class);
    $usaPhar = PHP_VERSION_ID >= 80000 && class_exists(PharData::class);
    if (!class_exists(DOMDocument::class) || (!$usaZip && !$usaPhar)) {
        throw new RuntimeException('Il server non dispone delle estensioni PHP richieste per gli Excel.');
    }
    $file = realpath($percorso);
    if ($file === false || !is_file($file) || filesize($file) > 5 * 1024 * 1024
        || @file_get_contents($file, false, null, 0, 4) !== "PK\x03\x04") {
        throw new InvalidArgumentException('Scegli un file Excel .xlsx valido, di massimo 5 MB.');
    }

    if ($usaZip) {
        $archivio = new ZipArchive();
        if (@$archivio->open($file, ZipArchive::RDONLY) !== true) {
            throw new InvalidArgumentException('Il file Excel non si apre.');
        }
    } else {
        try {
            // PharData legge gli ZIP anche quando il file temporaneo dell’upload non ha estensione.
            $archivio = new PharData($file, 0, null, Phar::ZIP);
        } catch (UnexpectedValueException $errore) {
            throw new InvalidArgumentException('Il file Excel non si apre.', 0, $errore);
        }
    }

    try {
        $libro = leggiXmlExcelCampionato($archivio, 'xl/workbook.xml');
        $fogli = $libro->getElementsByTagNameNS(CAMPIONATO_XML_FOGLIO, 'sheet');
        if ($fogli->length !== 1) {
            throw new InvalidArgumentException('L’Excel deve contenere il singolo foglio esportato da Leghe Fantacalcio.');
        }
        $foglio = $fogli->item(0);
        $id = $foglio->getAttributeNS(CAMPIONATO_XML_RELAZIONI, 'id');
        $relazioni = leggiXmlExcelCampionato($archivio, 'xl/_rels/workbook.xml.rels');
        $parteFoglio = null;
        foreach ($relazioni->getElementsByTagNameNS('http://schemas.openxmlformats.org/package/2006/relationships', 'Relationship') as $relazione) {
            if ($id !== '' && $relazione->getAttribute('Id') === $id
                && $relazione->getAttribute('Type') === CAMPIONATO_XML_RELAZIONI . '/worksheet'
                && in_array($relazione->getAttribute('TargetMode'), ['', 'Internal'], true)
                && preg_match('~\A(?:/xl/)?(worksheets/sheet[1-9]\d*\.xml)\z~', $relazione->getAttribute('Target'), $parte)) {
                $parteFoglio = 'xl/' . $parte[1];
                break;
            }
        }
        if ($parteFoglio === null) {
            throw new InvalidArgumentException('Il foglio dell’Excel selezionato non è valido.');
        }

        $testi = [];
        $stringhe = leggiXmlExcelCampionato($archivio, 'xl/sharedStrings.xml', false);
        if ($stringhe !== null) {
            foreach ($stringhe->getElementsByTagNameNS(CAMPIONATO_XML_FOGLIO, 'si') as $stringa) {
                $testi[] = testoCellaExcelCampionato($stringa);
            }
        }

        $dati = leggiXmlExcelCampionato($archivio, $parteFoglio);
        $xpath = new DOMXPath($dati);
        $xpath->registerNamespace('x', CAMPIONATO_XML_FOGLIO);
        $righe = [];
        foreach ($xpath->query('/x:worksheet/x:sheetData/x:row/x:c') as $cella) {
            if (!preg_match('/\A([A-Z]+)([1-9]\d{0,4})\z/', $cella->getAttribute('r'), $coordinate)) {
                continue;
            }
            $valore = $cella->getElementsByTagNameNS(CAMPIONATO_XML_FOGLIO, 'v')->item(0);
            $valore = $valore === null ? '' : $valore->textContent;
            if ($cella->getAttribute('t') === 's') {
                if (!ctype_digit($valore) || !isset($testi[(int) $valore])) {
                    throw new InvalidArgumentException('Il foglio contiene un riferimento a una cella non valido.');
                }
                $valore = $testi[(int) $valore];
            } elseif ($cella->getAttribute('t') === 'inlineStr') {
                $valore = testoCellaExcelCampionato($cella);
            }
            $valore = trim($valore);
            if ($valore !== '') {
                $righe[(int) $coordinate[2]][$coordinate[1]] = $valore;
            }
        }
        ksort($righe, SORT_NUMERIC);

        return [$foglio->getAttribute('name'), $righe];
    } finally {
        if ($archivio instanceof ZipArchive) {
            $archivio->close();
        }
    }
}

function leggiXmlExcelCampionato($archivio, string $nome, bool $obbligatorio = true): ?DOMDocument
{
    $limite = 4 * 1024 * 1024;
    if ($archivio instanceof ZipArchive) {
        $stat = $archivio->statName($nome);
        $dimensione = $stat === false ? null : $stat['size'];
    } else {
        $dimensione = isset($archivio[$nome]) ? $archivio[$nome]->getSize() : null;
    }
    if ($dimensione === null && !$obbligatorio) {
        return null;
    }
    if ($dimensione === null || $dimensione <= 0 || $dimensione > $limite) {
        throw new InvalidArgumentException('Il file Excel è incompleto o troppo grande.');
    }
    $contenuto = $archivio instanceof ZipArchive
        ? @$archivio->getFromName($nome, $limite + 1)
        : @$archivio[$nome]->getContent();
    $xml = new DOMDocument();
    if (!is_string($contenuto) || strlen($contenuto) !== $dimensione
        || !@$xml->loadXML($contenuto, LIBXML_NONET | LIBXML_COMPACT) || $xml->doctype !== null) {
        throw new InvalidArgumentException('Il file Excel contiene dati non validi.');
    }

    return $xml;
}

function testoCellaExcelCampionato(DOMElement $elemento): string
{
    $testo = '';
    foreach ($elemento->getElementsByTagNameNS(CAMPIONATO_XML_FOGLIO, 't') as $parte) {
        $testo .= $parte->textContent;
    }
    return $testo;
}
