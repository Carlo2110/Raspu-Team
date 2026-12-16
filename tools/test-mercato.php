<?php
// Eseguire con php tools/test-mercato.php. Nessuna dipendenza da password o rete.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/../mercato.php';

function verifica(bool $ok, string $messaggio): void
{
    if (!$ok) {
        throw new LogicException($messaggio);
    }
}

function deveFallire(callable $prova, string $motivo): void
{
    try {
        $prova();
    } catch (RuntimeException $e) {
        verifica(str_contains($e->getMessage(), $motivo), $e->getMessage());
        return;
    }
    throw new LogicException('Controllo mancante: ' . $motivo);
}

function provaMercato(): void
{
    $rosa = [];
    foreach (REPARTI_MERCATO as $ruolo => $numero) {
        for ($i = 1; $i <= $numero; $i++) {
            $id = $ruolo . $i;
            $rosa[] = ['id' => $id, 'nome' => $id, 'ruolo' => $ruolo, 'club' => 'Roma', 'costo' => $i];
        }
    }
    $base = [
        'stagione' => '2026/27',
        'iniziale' => ['saldo' => 28, 'giocatori' => $rosa],
        'operazioni' => [],
    ];
    $file = archivioSito('rosa.json', true);
    file_put_contents($file, json_encode($base, JSON_THROW_ON_ERROR));
    $asta = movimentoMercato([
        'tipo' => 'asta', 'nome' => 'Prima asta', 'bonus' => 2,
        'uscite' => [['id' => 'D5', 'stella' => true], ['id' => 'C7'], ['id' => 'A1']],
        'entrate' => [
            ['nome' => 'Punta', 'club' => 'Como', 'ruolo' => 'A', 'costo' => 1],
            ['nome' => 'Mediano', 'club' => 'Inter', 'ruolo' => 'C', 'costo' => 18],
            ['nome' => 'Terzino', 'club' => 'Roma', 'ruolo' => 'D', 'costo' => 2],
        ],
    ], null, []);
    salvaMercato(versioneMercato($base), 0, $asta);
    deveFallire(fn() => salvaMercato(versioneMercato($base), 0, $asta), 'rosa è cambiata');
    $archivio = leggiMercato();
    $stato = calcolaMercato($archivio);
    verifica($stato['saldo'] === 18, 'Bilancio asta');
    verifica(array_column($stato['storico'][0]['uscite'], 'rimborso') === [5, 3, 1], 'Asterisco, arrotondamento e minimo');
    verifica(array_column($stato['giocatori'], 'ruolo') === array_column($rosa, 'ruolo'), 'Ordinamento per ruolo');

    $dati = [
        'tipo' => 'scambio', 'nome' => 'Avversaria', 'ceduti' => 2,
        'uscite' => [['id' => $asta['entrate'][1]['id']], ['id' => 'P1']],
        'entrate' => [
            ['nome' => 'Regista', 'club' => 'Napoli', 'ruolo' => 'C', 'costo' => 91],
            ['nome' => 'Portiere', 'club' => 'Milan', 'ruolo' => 'P', 'costo' => 10],
        ],
    ];
    $scambio = movimentoMercato($dati, null, ['Avversaria']);
    $prova = fn($op) => calcolaMercato(propostaMercato($archivio, 1, $op));
    $errato = $scambio;
    $errato['uscite'][1] = $errato['uscite'][0];
    deveFallire(fn() => $prova($errato), 'già selezionato');
    $errato = $scambio;
    $errato['entrate'][1]['ruolo'] = 'A';
    deveFallire(fn() => $prova($errato), 'stesso ruolo');
    $errato = $scambio;
    $errato['entrate'][1]['nome'] = 'regista';
    deveFallire(fn() => $prova($errato), 'duplicato');
    $errato['entrate'][1]['nome'] = 'P1';
    deveFallire(fn() => $prova($errato), 'sia ceduto sia ricevuto');
    deveFallire(fn() => $prova(array_replace($scambio, ['entrate' => []])), 'stesso numero');
    deveFallire(fn() => $prova(array_replace($scambio, ['ceduti' => 19])), 'insufficienti');
    deveFallire(fn() => movimentoMercato($dati, null, []), 'avversaria');
    deveFallire(fn() => movimentoMercato($dati + ['ricevuti' => 3], null, ['Avversaria']), 'direzione');

    salvaMercato(versioneMercato($archivio), 1, $scambio);
    $due = leggiMercato();
    $attuale = calcolaMercato($due);
    verifica($attuale['saldo'] === 16 && $attuale['giocatori'][0]['costo'] === 10, 'Conguaglio e prezzi');
    deveFallire(fn() => salvaMercato(versioneMercato($due), 0, null), 'Avversaria');
    verifica(leggiMercato() === $due, 'Annullamento incompatibile deve lasciare intatti i dati');
    verifica(calcolaMercato(propostaMercato($due, 1, null)) === $stato, 'Annullamento ripristina lo stato');

    $manuale = $attuale;
    $manuale['giocatori'][0]['costo'] = 7;
    $op = rettificaMercato($attuale, $manuale);
    verifica($op['delta'] === 0, 'Il prezzo manuale non cambia il saldo');
    $manuale['saldo'] = 25;
    $tre = propostaMercato($due, 2, rettificaMercato($attuale, $manuale));
    $asta['entrate'][2]['costo'] = 1;
    $corretto = propostaMercato($tre, 0, $asta);
    $finale = calcolaMercato($corretto);
    verifica($finale['saldo'] === 26 && $finale['giocatori'][0]['costo'] === 7, 'Ricalcolo con rettifiche');
    verifica(array_column($finale['storico'], 'saldo') === [19, 17], 'Storico pubblico e saldo corrente separati');
    verifica($corretto['operazioni'][0]['data'] === $due['operazioni'][0]['data'], 'Conservazione data');
    $manuale['giocatori'][0]['ruolo'] = 'A';
    deveFallire(fn() => rettificaMercato($attuale, $manuale), 'ruolo');
}

$dir = sys_get_temp_dir() . '/raspu-' . bin2hex(random_bytes(10));
if (!mkdir($dir, 0700) || !putenv('RASPU_LOCAL_DIR=' . $dir)) {
    throw new RuntimeException('Impossibile isolare i dati di prova.');
}
try {
    provaMercato();
    echo "Test mercato superati.\n";
} finally {
    foreach (['rosa.json', '.rosa.lock'] as $file) {
        if (is_file($dir . '/' . $file)) {
            unlink($dir . '/' . $file);
        }
    }
    rmdir($dir);
}
