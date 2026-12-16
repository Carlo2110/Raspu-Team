<?php
require_once __DIR__ . '/archivi.php';

function caricaArchivioCampionato(): array
{
    $file = archivioSito('campionato.json');
    if (!is_file($file)) {
        return [];
    }

    $json = file_get_contents($file);
    $archivio = $json === false ? null : json_decode($json, true);
    return is_array($archivio) ? $archivio : [];
}

function salvaArchivioCampionato(callable $aggiorna): void
{
    $file = archivioSito('campionato.json', true);
    $lock = fopen(dirname($file) . '/.campionato.lock', 'c');
    if ($lock === false) {
        throw new RuntimeException('Archivio del campionato non disponibile.');
    }
    $temporaneo = false;
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Archivio del campionato occupato.');
        }
        $archivio = caricaArchivioCampionato();
        if (!isset($archivio['stagioni'])) {
            throw new RuntimeException('Archivio del campionato illeggibile.');
        }
        $aggiorna($archivio);
        $json = json_encode($archivio, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temporaneo = tempnam(dirname($file), '.campionato-');
        if ($temporaneo === false || file_put_contents($temporaneo, $json) !== strlen($json)
            || !chmod($temporaneo, fileperms(archivioSito('campionato.json')) & 0777)
            || !rename($temporaneo, $file)) {
            throw new RuntimeException('Impossibile salvare il campionato.');
        }
    } finally {
        if ($temporaneo !== false && is_file($temporaneo)) {
            unlink($temporaneo);
        }
        fclose($lock);
    }
}

function nomeSquadraCampionato(string $nome): string
{
    $nome = preg_replace('/\s+/u', ' ', trim($nome));
    return function_exists('mb_strtolower') ? mb_strtolower($nome, 'UTF-8') : strtolower($nome);
}

function riepilogoRaspuCampionato(array $archivio): array
{
    $stagione = $archivio['stagione_corrente'] ?? '';
    $competizioni = $archivio['stagioni'][$stagione]['competizioni'] ?? [];
    $competizione = isset($competizioni['serie-a']) ? 'serie-a' : array_key_first($competizioni);
    $giornate = $competizioni[$competizione]['giornate'] ?? [];
    ksort($giornate, SORT_NUMERIC);

    $prossima = null;
    $ultima = null;
    foreach ($giornate as $giornata => $partite) {
        foreach ($partite as $partita) {
            if (nomeSquadraCampionato($partita['casa']) !== 'raspu team'
                && nomeSquadraCampionato($partita['fuori']) !== 'raspu team') {
                continue;
            }
            $partita['giornata'] = (int) $giornata;
            if ($partita['gol_casa'] !== null && $partita['gol_fuori'] !== null) {
                $ultima = $partita;
                $prossima = null;
            } elseif ($prossima === null) {
                $prossima = $partita;
            }
        }
    }

    $partita = $prossima ?? $ultima;
    return [
        'partita' => $partita,
        'ultima' => $ultima,
        'link' => $partita === null ? 'calendario.php' : 'calendario.php?' . http_build_query([
            'stagione' => $stagione,
            'competizione' => $competizione,
            'giornata' => $partita['giornata'],
        ]),
    ];
}

function fantapuntiCampionato($valore): ?float
{
    if (!is_scalar($valore) || !preg_match('/\A\d{1,3}(?:[,.]\d{1,2})?\z/', trim((string) $valore))) {
        return null;
    }
    return (float) str_replace(',', '.', trim((string) $valore));
}

function golDaFantapuntiCampionato(float $punti): int
{
    return max(0, intdiv((int) round($punti * 100) - 6000, 600));
}

function calcolaClassificaCampionato(array $giornate): array
{
    // I totali interi evitano che gli arrotondamenti incidano sui criteri di parità.
    $scalaFantapunti = 1000000;
    $righe = [];
    $scontri = [];
    foreach ($giornate as $partite) {
        foreach ($partite as $partita) {
            foreach (['casa', 'fuori'] as $lato) {
                $squadra = $partita[$lato];
                $righe[$squadra] ??= [
                    'squadra' => $squadra, 'giocate' => 0, 'vinte' => 0, 'pareggiate' => 0, 'perse' => 0,
                    'gol_fatti' => 0, 'gol_subiti' => 0, 'differenza_reti' => 0, 'punti' => 0,
                    'fantapunti' => 0, 'fantapunti_avversari' => 0, 'giocate_con_fantapunti' => 0,
                ];
            }
            if ($partita['gol_casa'] === null || $partita['gol_fuori'] === null) {
                continue;
            }
            foreach (['casa' => 'fuori', 'fuori' => 'casa'] as $lato => $altro) {
                $gol = $partita['gol_' . $lato];
                $subiti = $partita['gol_' . $altro];
                $squadra = $partita[$lato];
                $avversaria = $partita[$altro];
                $esito = $gol <=> $subiti;
                $punti = [1 => 3, 0 => 1, -1 => 0][$esito];
                $esitoCampo = [1 => 'vinte', 0 => 'pareggiate', -1 => 'perse'][$esito];
                $riga = &$righe[$squadra];
                $riga['giocate']++;
                $riga[$esitoCampo]++;
                $riga['gol_fatti'] += $gol;
                $riga['gol_subiti'] += $subiti;
                $riga['differenza_reti'] += $gol - $subiti;
                $riga['punti'] += $punti;
                if ($partita['punti_' . $lato] !== null && $partita['punti_' . $altro] !== null) {
                    $riga['fantapunti'] += (int) round($partita['punti_' . $lato] * $scalaFantapunti);
                    $riga['fantapunti_avversari'] += (int) round($partita['punti_' . $altro] * $scalaFantapunti);
                    $riga['giocate_con_fantapunti']++;
                }
                unset($riga);
                $scontri[$squadra][$avversaria] = ($scontri[$squadra][$avversaria] ?? 0) + $punti;
            }
        }
    }

    $gruppi = [];
    foreach ($righe as $nome => $riga) {
        $criteri = [$riga['punti'], $riga['fantapunti'], $riga['differenza_reti'], $riga['gol_fatti'], -$riga['gol_subiti']];
        $gruppi[implode(':', $criteri)][] = $nome;
        $righe[$nome]['criteri'] = $criteri;
    }
    foreach ($gruppi as $nomi) {
        foreach ($nomi as $nome) {
            $avulsa = 0;
            foreach ($nomi as $avversaria) {
                $avulsa += $scontri[$nome][$avversaria] ?? 0;
            }
            $righe[$nome]['criteri'][] = $avulsa;
        }
    }
    usort($righe, static function (array $prima, array $seconda): int {
        return ($seconda['criteri'] <=> $prima['criteri']) ?: strcasecmp($prima['squadra'], $seconda['squadra']);
    });

    $criteriPrecedenti = null;
    $posizione = 0;
    foreach ($righe as $indice => &$riga) {
        if ($riga['criteri'] !== $criteriPrecedenti) {
            $posizione = $indice + 1;
            $criteriPrecedenti = $riga['criteri'];
        }
        $riga['posizione'] = $posizione;
        $totale = $riga['giocate_con_fantapunti'];
        $riga['fantapunti'] /= $scalaFantapunti;
        $riga['media'] = $totale ? round($riga['fantapunti'] / $totale, 1, PHP_ROUND_HALF_UP) : null;
        $riga['media_avversari'] = $totale ? round($riga['fantapunti_avversari'] / ($scalaFantapunti * $totale), 1, PHP_ROUND_HALF_UP) : null;
        unset($riga['criteri'], $riga['fantapunti_avversari'], $riga['giocate_con_fantapunti']);
    }
    unset($riga);
    return $righe;
}

function verificaPartiteCampionato(array $attese, array $ricevute): array
{
    $perSquadre = [];
    foreach ($ricevute as $partita) {
        $chiave = nomeSquadraCampionato($partita['casa']) . '|' . nomeSquadraCampionato($partita['fuori']);
        if (isset($perSquadre[$chiave])) {
            throw new InvalidArgumentException('Il file contiene una partita ripetuta.');
        }
        $perSquadre[$chiave] = $partita;
    }
    if (count($perSquadre) !== count($attese)) {
        throw new InvalidArgumentException('Il file non contiene tutte le partite della giornata.');
    }
    $aggiornate = [];
    foreach ($attese as $partita) {
        $chiave = nomeSquadraCampionato($partita['casa']) . '|' . nomeSquadraCampionato($partita['fuori']);
        if (!isset($perSquadre[$chiave])) {
            throw new InvalidArgumentException('Le squadre o l’ordine casa–trasferta non corrispondono al calendario.');
        }
        $aggiornata = $perSquadre[$chiave];
        $aggiornata['casa'] = $partita['casa'];
        $aggiornata['fuori'] = $partita['fuori'];
        $aggiornate[] = $aggiornata;
    }
    return $aggiornate;
}
