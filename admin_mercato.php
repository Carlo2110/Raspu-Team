<?php
require_once __DIR__ . '/sicurezza.php';
require_once __DIR__ . '/dati_pagina.php';
require_once __DIR__ . '/mercato.php';
require_once __DIR__ . '/mercato_form.php';

session_start();
header('Cache-Control: no-store');
if (!isset($_SESSION['user'])) {
    header('Location: admin.php');
    exit;
}
$post = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($post) {
    verificaCsrf();
}

function descriviGiocatore(array $g): string
{
    return hMercato($g['nome'] . ' · ' . $g['club'] . ' (' . $g['costo'] . ' cr)');
}

function titoloOperazione(array $op): string
{
    if ($op['tipo'] === 'modifica') {
        return 'Modifica rosa';
    }
    return ($op['tipo'] === 'scambio' ? 'Scambio con ' : '') . $op['nome'];
}

function anteprimaMercato(array $prima, array $dopo, ?array $movimento, bool $annulla): void
{
    if ($movimento && $movimento['tipo'] !== 'modifica') {
        $asta = $movimento['tipo'] === 'asta';
        ?>
        <h3><?= $annulla ? 'Da annullare · ' : '' ?><?= hMercato(titoloOperazione($movimento)) ?></h3>
        <dl class="riepilogo">
          <dt>Saldo prima dell’operazione</dt><dd><?= $movimento['precedente'] ?> cr</dd>
          <?php if ($asta): ?>
            <dt>Crediti aggiuntivi</dt><dd>+<?= $movimento['bonus'] ?> cr</dd>
          <?php endif; ?>
          <?php foreach ($movimento['uscite'] as $i => $g): ?>
            <?php if ($asta): ?>
              <dt>Svincolo · <?= descriviGiocatore($g) ?><?= $g['stella'] ? ' *' : '' ?></dt>
              <dd>+<?= $g['rimborso'] ?> cr</dd>
            <?php else: ?>
              <dt><?= descriviGiocatore($g) ?> ⇄ <?= descriviGiocatore($movimento['entrate'][$i]) ?></dt>
              <dd><?= hMercato($g['ruolo']) ?></dd>
            <?php endif; ?>
          <?php endforeach; ?>
          <?php if ($asta): ?>
            <?php foreach ($movimento['entrate'] as $g): ?>
              <dt>Acquisto · <?= hMercato($g['nome'] . ' · ' . $g['club']) ?></dt><dd>−<?= $g['costo'] ?> cr</dd>
            <?php endforeach; ?>
          <?php else: ?>
            <dt>Conguaglio</dt><dd><?= sprintf('%+d', $movimento['ricevuti'] - $movimento['ceduti']) ?> cr</dd>
          <?php endif; ?>
          <dt class="totale">Saldo dopo l’operazione</dt><dd class="totale"><?= $movimento['saldo'] ?> cr</dd>
        </dl>
        <?php
    }
    ?>
    <h3>Effetto sulla rosa attuale</h3>
    <dl class="riepilogo">
      <dt>Saldo attuale</dt><dd><?= $prima['saldo'] ?> cr</dd>
      <dt class="totale">Saldo dopo la conferma</dt><dd class="totale"><?= $dopo['saldo'] ?> cr</dd>
    </dl>
    <?php
    $storico = array_column($prima['storico'], null, 'id');
    foreach ($dopo['storico'] as $successivo) {
        $vecchio = $storico[$successivo['id']] ?? null;
        if ($vecchio && $successivo['id'] !== ($movimento['id'] ?? null) && $vecchio['saldo'] !== $successivo['saldo']) {
            echo '<p>' . hMercato(titoloOperazione($successivo)) . ' · ' . $vecchio['saldo'] . ' → ' . $successivo['saldo'] . ' cr</p>';
        }
    }
    $vecchi = array_column($prima['giocatori'], null, 'id');
    $nuovi = array_column($dopo['giocatori'], null, 'id');
    foreach (array_diff_key($vecchi, $nuovi) as $g) {
        echo '<p>Esce · ' . descriviGiocatore($g) . '</p>';
    }
    foreach ($nuovi as $id => $g) {
        if (!isset($vecchi[$id])) {
            echo '<p>Entra · ' . descriviGiocatore($g) . '</p>';
        } elseif ($vecchi[$id] != $g) {
            echo '<p>' . descriviGiocatore($vecchi[$id]) . ' → ' . descriviGiocatore($g) . '</p>';
        }
    }
    ?>
    <details class="pannello">
      <summary>Rosa dopo la conferma · 3 P / 8 D / 8 C / 6 A</summary>
      <dl class="riepilogo">
        <?php foreach ($dopo['giocatori'] as $g): ?>
          <dt><?= hMercato($g['ruolo'] . ' · ' . $g['nome'] . ' (' . $g['club'] . ')') ?></dt>
          <dd><?= $g['costo'] ?> cr</dd>
        <?php endforeach; ?>
      </dl>
    </details>
    <?php
}

$errore = '';
$titolo = 'Gestione rosa';
$mostraForm = false;
$token = null;
$annulla = isset($_GET['annulla']);
try {
    $archivio = leggiMercato();
    $versione = versioneMercato($archivio);
    $attuale = calcolaMercato($archivio);
    $avversarie = avversarieMercato($archivio['stagione']);
    $indice = count($archivio['operazioni']);
    $originale = null;
    if ($annulla || isset($_GET['modifica'])) {
        $id = $_GET['annulla'] ?? $_GET['modifica'];
        $indice = array_search($id, array_column($archivio['operazioni'], 'id'), true);
        if ($indice === false) {
            throw new RuntimeException('Operazione non trovata. Riapri la rosa aggiornata.');
        }
        $originale = $archivio['operazioni'][$indice];
        if (!$annulla && $originale['tipo'] === 'modifica') {
            throw new RuntimeException('Per rettificare un dato apri Modifica rosa.');
        }
    }
    $tipo = $originale['tipo'] ?? $_GET['tipo'] ?? '';
    if (!in_array($tipo, ['asta', 'scambio', 'modifica'], true)) {
        throw new RuntimeException('Seleziona un’operazione dal menu della rosa.');
    }
    $stato = $originale ? calcolaMercato($archivio, $indice) : $attuale;
    $titolo = $originale
        ? ($annulla ? 'Annulla operazione' : 'Modifica ' . $tipo)
        : ['asta' => 'Nuova asta di riparazione', 'scambio' => 'Nuovo scambio', 'modifica' => 'Modifica rosa'][$tipo];
    $op = $originale ?? ['tipo' => $tipo];
    $azione = $post ? ($_POST['azione'] ?? 'anteprima') : ($annulla ? 'anteprima' : 'form');
    if ($post && ($_POST['versione'] ?? null) !== $versione) {
        throw new RuntimeException('La rosa è cambiata. Riaprila per lavorare sui dati aggiornati.');
    }
    // Solo operazioni già validate e mostrate in anteprima possono essere confermate.
    if ($azione === 'conferma' || $azione === 'indietro') {
        $chiave = $_POST['token'] ?? '';
        $bozza = is_string($chiave) ? ($_SESSION['mercato'][$chiave] ?? null) : null;
        if (!$bozza || $bozza['versione'] !== $versione || $bozza['indice'] !== $indice
            || $bozza['tipo'] !== $tipo || $bozza['annulla'] !== $annulla) {
            throw new RuntimeException('Anteprima non più valida. Riapri la rosa.');
        }
        unset($_SESSION['mercato'][$chiave]);
        if ($azione === 'conferma') {
            salvaMercato($versione, $indice, $bozza['nuova']);
            header('Location: ' . urlDopoAggiornamento('rosa_2026-27.php'), true, 303);
            exit;
        }
        $op = $bozza['op'];
    }
    $mostraForm = !$annulla;
    if ($azione === 'anteprima') {
        $nuova = null;
        if (!$annulla) {
            $input = $_POST['operazione'] ?? null;
            $input = is_string($input) && strlen($input) <= 65536 ? json_decode($input, true, 10) : null;
            if (($input['tipo'] ?? null) !== $tipo) {
                throw new RuntimeException('Modulo incompleto. Ricarica la pagina e riprova.');
            }
            $op = $input;
            $nuova = $tipo === 'modifica'
                ? rettificaMercato($stato, $input)
                : movimentoMercato($input, $originale, $avversarie);
        }
        $proposta = propostaMercato($archivio, $indice, $nuova);
        $dopo = calcolaMercato($proposta);
        $movimento = null;
        if ($tipo !== 'modifica') {
            $idMovimento = $originale['id'] ?? $proposta['operazioni'][$indice]['id'];
            $movimento = array_column($annulla ? $attuale['storico'] : $dopo['storico'], null, 'id')[$idMovimento];
        }
        $token = bin2hex(random_bytes(16));
        $_SESSION['mercato'][$token] = compact('versione', 'indice', 'tipo', 'annulla', 'nuova', 'op');
        $_SESSION['mercato'] = array_slice($_SESSION['mercato'], -6, null, true);
        $mostraForm = false;
        if (!$annulla) {
            $titolo = 'Anteprima · ' . $titolo;
        }
    }
} catch (RuntimeException $e) {
    $errore = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title><?= hMercato($titolo) ?> - Raspu Team</title>
  <link rel="icon" href="img/stemma.png">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="mercato.css?v=<?= filemtime(__DIR__ . '/mercato.css') ?>">
  <script defer src="mercato.js?v=<?= filemtime(__DIR__ . '/mercato.js') ?>"></script>
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>
  <div class="container">
    <main class="main-content mercato">
      <h2><?= hMercato($titolo) ?></h2>
      <?php if ($errore !== ''): ?>
        <p role="alert"><?= hMercato($errore) ?></p>
      <?php endif; ?>
      <?php if ($mostraForm): ?>
        <form id="mercato-form" method="post" autocomplete="off">
          <?= csrfCampo() ?>
          <input type="hidden" name="versione" value="<?= $versione ?>">
          <?php formMercato($stato, $op, $avversarie); ?>
        </form>
        <?php if ($tipo === 'modifica'): ?>
          <?php $rettifiche = array_filter($archivio['operazioni'], static fn($r) => $r['tipo'] === 'modifica'); ?>
          <?php if ($rettifiche): ?>
            <details class="pannello">
              <summary>Correzioni manuali · Solo amministratori</summary>
              <?php foreach (array_reverse($rettifiche) as $r): ?>
                <p><?= hMercato((new DateTimeImmutable($r['data']))->format('d/m/Y H:i')) ?>
                  · <?= count($r['campi']) ?> giocatori · <?= sprintf('%+d', $r['delta']) ?> cr
                  <a href="?annulla=<?= rawurlencode($r['id']) ?>">Annulla correzione</a>
                </p>
              <?php endforeach; ?>
            </details>
          <?php endif; ?>
        <?php endif; ?>
      <?php elseif ($token): ?>
        <?php if ($annulla): ?>
          <p>Controlla l’effetto dell’annullamento sulle operazioni successive prima di confermare.</p>
        <?php endif; ?>
        <?php anteprimaMercato($attuale, $dopo, $movimento, $annulla); ?>
        <form method="post" class="azioni">
          <?= csrfCampo() ?>
          <input type="hidden" name="token" value="<?= $token ?>">
          <input type="hidden" name="versione" value="<?= $versione ?>">
          <button name="azione" value="conferma"><?= $annulla ? 'Conferma annullamento' : 'Conferma operazione' ?></button>
          <?php if (!$annulla): ?>
            <button class="secondario" name="azione" value="indietro">Torna alla modifica</button>
          <?php endif; ?>
          <a class="pulsante secondario" href="rosa_2026-27.php"><?= $annulla ? 'Mantieni operazione' : 'Annulla' ?></a>
        </form>
      <?php else: ?>
        <a class="pulsante" href="rosa_2026-27.php">Torna alla rosa</a>
      <?php endif; ?>
    </main>
  </div>
</body>
</html>
