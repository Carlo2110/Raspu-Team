<?php
require_once __DIR__ . '/archivi.php';
require_once __DIR__ . '/campionato_dati.php';

const REPARTI_MERCATO = ['P' => 3, 'D' => 8, 'C' => 8, 'A' => 6];

function hMercato(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function avversarieMercato(string $stagione): array
{
    $campionato = caricaArchivioCampionato();
    $serie = $campionato['stagioni'][str_replace('/', '-', $stagione)]['competizioni']['serie-a'] ?? [];
    $squadre = [];
    foreach ($serie['giornate'] ?? [] as $partite) {
        foreach ($partite as $partita) {
            foreach (['casa', 'fuori'] as $lato) {
                $nome = $partita[$lato];
                $chiave = nomeSquadraCampionato($nome);
                if ($chiave !== 'raspu team') {
                    $squadre[$chiave] = $nome;
                }
            }
        }
    }
    ksort($squadre);
    return array_values($squadre);
}

function leggiMercato(): array
{
    $json = @file_get_contents(archivioSito('rosa.json'));
    $archivio = $json === false ? null : json_decode($json, true);
    if (($archivio['stagione'] ?? '') !== '2026/27' || !is_array($archivio['iniziale']['giocatori'] ?? null)
        || !is_int($archivio['iniziale']['saldo'] ?? null)
        || !is_array($archivio['operazioni'] ?? null)) {
        throw new RuntimeException('Archivio della rosa non disponibile.');
    }
    $ids = [];
    foreach ($archivio['operazioni'] as $i => $op) {
        if ($i !== count($ids) || !is_string($op['id'] ?? null) || isset($ids[$op['id']])
            || !is_string($op['data'] ?? null) || strtotime($op['data']) === false
            || !in_array($op['tipo'] ?? null, ['asta', 'scambio', 'modifica'], true)) {
            throw new RuntimeException('Storico della rosa non valido.');
        }
        $ids[$op['id']] = true;
    }
    return $archivio;
}

function versioneMercato(array $archivio): string
{
    return hash('sha256', json_encode($archivio, JSON_THROW_ON_ERROR));
}

function creditiMercato($numero, int $minimo = 0): int
{
    if (!is_int($numero) || $numero < $minimo || $numero > 999999) {
        throw new RuntimeException("Inserisci un importo intero compreso tra $minimo e 999999 crediti.");
    }
    return $numero;
}

function testoMercato($testo, int $max = 80): string
{
    $testo = is_string($testo) ? trim(preg_replace('/\s+/u', ' ', $testo)) : '';
    if ($testo === '' || !preg_match('/^.{1,' . $max . '}$/u', $testo)) {
        throw new RuntimeException("Compila nomi e squadre con un massimo di $max caratteri.");
    }
    return $testo;
}

function giocatoreMercato(array $dati, string $id): array
{
    if (!is_string($dati['ruolo'] ?? null) || !isset(REPARTI_MERCATO[$dati['ruolo']])) {
        throw new RuntimeException('Seleziona un ruolo valido per ogni giocatore.');
    }
    return [
        'id' => $id,
        'nome' => testoMercato($dati['nome'] ?? null),
        'club' => testoMercato($dati['club'] ?? null),
        'ruolo' => $dati['ruolo'],
        'costo' => creditiMercato($dati['costo'] ?? null, 1),
    ];
}

function verificaRosaMercato(array $rosa): void
{
    $nomi = $ids = [];
    $conteggi = array_fill_keys(array_keys(REPARTI_MERCATO), 0);
    foreach ($rosa as $g) {
        if (!is_array($g) || !is_string($g['id'] ?? null) || $g['id'] === '' || isset($ids[$g['id']])) {
            throw new RuntimeException('Ogni giocatore può essere selezionato una volta sola.');
        }
        $g = giocatoreMercato($g, $g['id']);
        $nome = nomeSquadraCampionato($g['nome']);
        if (isset($nomi[$nome])) {
            throw new RuntimeException('Giocatore duplicato in rosa: ' . $g['nome'] . '.');
        }
        $nomi[$nome] = $ids[$g['id']] = true;
        $conteggi[$g['ruolo']]++;
    }
    if ($conteggi !== REPARTI_MERCATO) {
        throw new RuntimeException('Mantieni 3 portieri, 8 difensori, 8 centrocampisti e 6 attaccanti.');
    }
}

// Le rettifiche registrano solo le differenze. Correggere una vecchia asta
// non deve sovrascrivere campi indipendenti né azzerare le variazioni di saldo successive.
function rettificaMercato(array $stato, array $dati): array
{
    $rosa = $dati['giocatori'] ?? null;
    if (!is_array($rosa) || count($rosa) !== count($stato['giocatori'])) {
        throw new RuntimeException('La modifica richiede tutti i giocatori della rosa.');
    }
    $campi = [];
    foreach ($stato['giocatori'] as $i => $g) {
        $riga = $rosa[$i] ?? null;
        if (($riga['id'] ?? null) !== $g['id'] || ($riga['ruolo'] ?? null) !== $g['ruolo']) {
            throw new RuntimeException('Non puoi aggiungere, rimuovere o cambiare il ruolo dei giocatori.');
        }
        $differenze = array_diff_assoc(giocatoreMercato($riga, $g['id']), $g);
        if ($differenze) {
            $campi[$g['id']] = $differenze;
        }
    }
    $delta = creditiMercato($dati['saldo'] ?? null) - $stato['saldo'];
    if (!$campi && !$delta) {
        throw new RuntimeException('Nessuna variazione da salvare.');
    }
    return ['tipo' => 'modifica', 'campi' => $campi, 'delta' => $delta];
}

// Gli ID degli acquisti restano stabili nelle correzioni. Un nuovo arrivo
// non può ereditare l'identità di un altro giocatore o di un'altra operazione.
function movimentoMercato(array $dati, ?array $originale, array $avversarie): array
{
    $tipo = $dati['tipo'] ?? null;
    if (!in_array($tipo, ['asta', 'scambio'], true) || ($originale && $tipo !== $originale['tipo'])) {
        throw new RuntimeException('Operazione non valida.');
    }
    $nome = testoMercato($dati['nome'] ?? null, 100);
    $op = ['tipo' => $tipo, 'nome' => $nome, 'uscite' => [], 'entrate' => []];
    if ($tipo === 'asta') {
        $op['bonus'] = creditiMercato($dati['bonus'] ?? 0);
    } else {
        if (!in_array($nome, $avversarie, true)) {
            throw new RuntimeException('Seleziona una squadra avversaria del campionato.');
        }
        $op['ceduti'] = creditiMercato($dati['ceduti'] ?? 0);
        $op['ricevuti'] = creditiMercato($dati['ricevuti'] ?? 0);
        if ($op['ceduti'] && $op['ricevuti']) {
            throw new RuntimeException('Indica il conguaglio in una sola direzione.');
        }
    }
    if (!is_array($dati['uscite'] ?? null) || !is_array($dati['entrate'] ?? null)
        || count($dati['uscite']) > 25 || count($dati['entrate']) > 25) {
        throw new RuntimeException('Elenco dei movimenti non valido.');
    }
    foreach ($dati['uscite'] as $riga) {
        if (!is_string($riga['id'] ?? null) || !is_bool($riga['stella'] ?? false)) {
            throw new RuntimeException('Controlla i giocatori in uscita.');
        }
        $op['uscite'][] = ['id' => $riga['id'], 'stella' => $tipo === 'asta' && !empty($riga['stella'])];
    }
    $esistenti = array_column($originale['entrate'] ?? [], 'id');
    foreach ($dati['entrate'] as $riga) {
        $id = $riga['id'] ?? '';
        if (!is_array($riga) || ($id !== '' && !in_array($id, $esistenti, true))) {
            throw new RuntimeException('Giocatore in entrata non valido.');
        }
        $op['entrate'][] = giocatoreMercato($riga, $id === '' ? bin2hex(random_bytes(10)) : $id);
    }
    return $op;
}

function applicaMovimentoMercato(array &$stato, array $op): void
{
    $scambio = $op['tipo'] === 'scambio';
    if (!in_array($op['tipo'], ['asta', 'scambio'], true) || !is_array($op['uscite'] ?? null)
        || !is_array($op['entrate'] ?? null) || count($op['uscite']) !== count($op['entrate'])) {
        throw new RuntimeException('Indica lo stesso numero di giocatori in entrata e in uscita.');
    }
    $op += ['bonus' => 0, 'ceduti' => 0, 'ricevuti' => 0];
    if (!$op['uscite'] && ($scambio || !$op['bonus'])) {
        throw new RuntimeException('Inserisci almeno un movimento.');
    }
    $op['precedente'] = $stato['saldo'];
    $stato['saldo'] += $scambio ? $op['ricevuti'] - $op['ceduti'] : $op['bonus'];
    $rosa = &$stato['giocatori'];
    $posti = array_flip(array_column($rosa, 'id'));
    $disponibili = $nomiCeduti = [];
    foreach ($op['uscite'] as $i => $uscita) {
        $id = $uscita['id'];
        if (!isset($posti[$id])) {
            throw new RuntimeException('Un giocatore in uscita è già selezionato o non fa più parte della rosa.');
        }
        $indice = $posti[$id];
        unset($posti[$id]);
        $g = $rosa[$indice];
        $nomiCeduti[nomeSquadraCampionato($g['nome'])] = true;
        $disponibili[$g['ruolo']][] = $indice;
        $stella = !$scambio && !empty($uscita['stella']);
        $rimborso = $scambio ? 0 : ($stella ? $g['costo'] : max(1, intdiv($g['costo'], 2)));
        $stato['saldo'] += $rimborso;
        $op['uscite'][$i] = $g + compact('stella', 'rimborso');
    }
    foreach ($op['entrate'] as $i => $g) {
        $ruolo = $g['ruolo'];
        if ($scambio && isset($nomiCeduti[nomeSquadraCampionato($g['nome'])])) {
            throw new RuntimeException('Uno stesso giocatore non può essere sia ceduto sia ricevuto.');
        }
        if (empty($disponibili[$ruolo]) || ($scambio && $op['uscite'][$i]['ruolo'] !== $ruolo)) {
            throw new RuntimeException('Sostituisci ogni giocatore con uno dello stesso ruolo (3-8-8-6).');
        }
        $indice = array_shift($disponibili[$ruolo]);
        $rosa[$indice] = $g;
        if (!$scambio) {
            $stato['saldo'] -= $g['costo'];
        }
    }
    $op['saldo'] = $stato['saldo'];
    $stato['storico'][] = $op;
}

function calcolaMercato(array $archivio, ?int $finoA = null): array
{
    $stato = $archivio['iniziale'];
    $stato['storico'] = [];
    verificaRosaMercato($stato['giocatori']);
    creditiMercato($stato['saldo']);
    foreach ($archivio['operazioni'] as $i => $op) {
        if ($i === $finoA) {
            break;
        }
        try {
            if ($op['tipo'] === 'modifica') {
                $posti = array_flip(array_column($stato['giocatori'], 'id'));
                foreach ($op['campi'] as $id => $campi) {
                    if (!isset($posti[$id])) {
                        throw new RuntimeException('Il giocatore corretto non è più presente. Annulla prima la rettifica da Modifica rosa.');
                    }
                    $posto = $posti[$id];
                    $stato['giocatori'][$posto] = array_replace($stato['giocatori'][$posto], $campi);
                }
                $stato['saldo'] += $op['delta'];
            } else {
                applicaMovimentoMercato($stato, $op);
            }
            verificaRosaMercato($stato['giocatori']);
            if ($stato['saldo'] < 0) {
                throw new RuntimeException('Crediti insufficienti. Mancano ' . -$stato['saldo'] . ' cr.');
            }
            creditiMercato($stato['saldo']);
        } catch (RuntimeException $e) {
            $titolo = $op['nome'] ?? 'Modifica rosa';
            throw new RuntimeException($titolo . ' (' . substr($op['data'], 0, 10) . '): ' . $e->getMessage());
        }
    }
    return $stato;
}

function oraMercato(): string
{
    return (new DateTimeImmutable('now', new DateTimeZone('Europe/Rome')))->format(DATE_ATOM);
}

function propostaMercato(array $archivio, int $indice, ?array $nuova): array
{
    $originale = $archivio['operazioni'][$indice] ?? null;
    if ($nuova === null) {
        if (!$originale) {
            throw new RuntimeException('Operazione da annullare non trovata.');
        }
        array_splice($archivio['operazioni'], $indice, 1);
    } else {
        $archivio['operazioni'][$indice] = [
            'id' => $originale['id'] ?? bin2hex(random_bytes(10)),
            'data' => $originale['data'] ?? oraMercato(),
        ] + $nuova;
    }
    return $archivio;
}

// Il blocco include la rilettura: due schede aperte sulla stessa versione non
// possono sovrascriversi. Il file completo sostituisce il precedente in un solo passo.
function salvaMercato(string $versione, int $indice, ?array $nuova): void
{
    $file = archivioSito('rosa.json', true);
    $cartella = dirname($file);
    $lock = @fopen($cartella . '/.rosa.lock', 'c');
    if (!$lock) {
        throw new RuntimeException('Impossibile aprire la rosa in scrittura.');
    }
    $temp = false;
    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Archivio occupato. Riprova.');
        }
        clearstatcache();
        $archivio = leggiMercato();
        if ($versione !== versioneMercato($archivio)) {
            throw new RuntimeException('La rosa è cambiata. Riaprila prima di riprovare.');
        }
        $archivio = propostaMercato($archivio, $indice, $nuova);
        calcolaMercato($archivio);
        $json = json_encode($archivio, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
        $temp = tempnam($cartella, '.rosa-');
        if (!$temp || file_put_contents($temp, $json) !== strlen($json)
            || !chmod($temp, fileperms(archivioSito('rosa.json')) & 0777) || !rename($temp, $file)) {
            throw new RuntimeException('Impossibile salvare la rosa.');
        }
    } finally {
        if ($temp && is_file($temp)) {
            unlink($temp);
        }
        fclose($lock);
    }
}
