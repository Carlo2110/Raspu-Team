<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');
require_once __DIR__ . '/dati_pagina.php';
require_once __DIR__ . '/mercato.php';

function titoloMovimento(array $movimento): string
{
    return ($movimento['tipo'] === 'scambio' ? 'Scambio con ' : '') . $movimento['nome'];
}

function dataScambio(string $data): string
{
    $mesi = [1 => 'gennaio', 'febbraio', 'marzo', 'aprile', 'maggio', 'giugno',
        'luglio', 'agosto', 'settembre', 'ottobre', 'novembre', 'dicembre'];
    $giorno = (new DateTimeImmutable($data))->setTimezone(new DateTimeZone('Europe/Rome'));
    return $giorno->format('j') . ' ' . $mesi[$giorno->format('n')] . ' ' . $giorno->format('Y');
}

function giocatoreScambio(array $giocatore): void
{
    ?>
    <b><?= hMercato($giocatore['nome']) ?></b> (<?= (int) $giocatore['costo'] ?>)
    <small><?= hMercato($giocatore['club']) ?> · <?= hMercato($giocatore['ruolo']) ?></small>
    <?php
}

$descrizione = 'La rosa ufficiale del Raspu Team per la stagione 2026/27.';
try {
    $rosa = calcolaMercato(leggiMercato());
    $storico = array_reverse($rosa['storico']);
    $descrizione .= ' Crediti residui ' . $rosa['saldo'] . ' su 500.';
    if ($storico) {
        $descrizione .= ' Ultima operazione di mercato · ' . titoloMovimento($storico[0]);
    }
} catch (RuntimeException $errore) {
    error_log($errore->getMessage());
    http_response_code(503);
    $rosa = null;
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Rosa 2026/2027 - Raspu Team FC</title>
  <?php stampaAnteprimaCondivisione('Raspu Team - Rosa 2026/2027', $descrizione, 'rosa_2026-27.php'); ?>
  <link rel="icon" type="image/png" href="img/stemma.png">
  <link rel="apple-touch-icon" href="img/stemma.png">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="rosa.css?v=<?= filemtime(__DIR__ . '/rosa.css') ?>">
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>

  <div class="container rosa-stagione">
    <main class="main-content">
      <h2>ROSA UFFICIALE - STAGIONE 2026/2027</h2>

      <?php if ($rosa === null): ?>
        <p>La rosa è temporaneamente indisponibile. Riprova tra poco.</p>
      <?php else: ?>
        <?php foreach (['P' => 'Portieri', 'D' => 'Difensori', 'C' => 'Centrocampisti', 'A' => 'Attaccanti'] as $ruolo => $reparto): ?>
          <section class="rosa-reparto">
            <h3><?= $reparto ?><?php if ($ruolo === 'P'): ?><span>Costo</span><?php endif; ?></h3>
            <ul>
              <?php foreach ($rosa['giocatori'] as $giocatore): ?>
                <?php if ($giocatore['ruolo'] !== $ruolo) continue; ?>
                <li>
                  <span><?= hMercato($giocatore['nome']) ?> <small>(<?= hMercato($giocatore['club']) ?>)</small></span>
                  <strong><?= (int) $giocatore['costo'] ?></strong>
                </li>
              <?php endforeach; ?>
            </ul>
          </section>
        <?php endforeach; ?>

        <div class="rosa-saldo">Crediti residui attuali <strong><?= (int) $rosa['saldo'] ?> / 500</strong></div>

        <?php if ($storico): ?>
          <h2 class="rosa-storico">MOVIMENTI DI MERCATO</h2>
        <?php endif; ?>
        <?php foreach ($storico as $movimento): ?>
          <?php $asta = $movimento['tipo'] === 'asta'; ?>
          <section class="rosa-movimento" id="mercato-<?= hMercato($movimento['id']) ?>">
            <h3>
              <?= hMercato(titoloMovimento($movimento)) ?>
              <?php if ($asta): ?>
                <small>Mercato</small>
              <?php else: ?>
                <time datetime="<?= hMercato($movimento['data']) ?>"><?= dataScambio($movimento['data']) ?></time>
              <?php endif; ?>
            </h3>
            <?php if ($asta): ?>
              <ul>
                <li>
                  <span>💰 <b>Crediti aggiuntivi</b></span>
                  <span class="<?= $movimento['bonus'] ? 'rosa-entrata' : 'rosa-zero' ?>">+<?= (int) $movimento['bonus'] ?> cr</span>
                </li>
                <?php foreach ($movimento['uscite'] as $g): ?>
                  <li>
                    <span>🔴 Svincolato: <b><?= hMercato($g['nome']) ?><?= $g['stella'] ? '*' : '' ?></b>
                      <small>(<?= hMercato($g['club']) ?>)</small> (<?= (int) $g['costo'] ?>)</span>
                    <span class="rosa-entrata">+<?= (int) $g['rimborso'] ?> cr</span>
                  </li>
                <?php endforeach; ?>
                <?php foreach ($movimento['entrate'] as $g): ?>
                  <li>
                    <span>🟢 Acquistato: <b><?= hMercato($g['nome']) ?></b>
                      <small>(<?= hMercato($g['club']) ?>)</small></span>
                    <span class="rosa-uscita">-<?= (int) $g['costo'] ?> cr</span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php else: ?>
              <table class="rosa-scambio">
                <thead>
                  <tr>
                    <th scope="col">Raspu Team</th>
                    <th scope="col" aria-label="Scambio">⇄</th>
                    <th scope="col"><?= hMercato($movimento['nome']) ?></th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($movimento['uscite'] as $i => $ceduto): ?>
                    <tr>
                      <td><?php giocatoreScambio($ceduto); ?></td>
                      <td>
                        <svg viewBox="0 0 40 30" role="img" aria-label="ceduto dal Raspu Team in cambio di">
                          <path stroke="#b53a32" d="M3 8H36M30 2L36 8L30 14"/>
                          <path stroke="#20804a" d="M37 22H4M10 16L4 22L10 28"/>
                        </svg>
                      </td>
                      <td><?php giocatoreScambio($movimento['entrate'][$i]); ?></td>
                    </tr>
                  <?php endforeach; ?>
                  <?php foreach (['ceduti', 'ricevuti'] as $direzione): ?>
                    <?php
                    $numero = (int) $movimento[$direzione];
                    if (!$numero) continue;
                    $crediti = $numero . ($numero === 1 ? ' credito' : ' crediti');
                    $ricevuti = $direzione === 'ricevuti';
                    ?>
                    <tr class="<?= $ricevuti ? 'rosa-entrata' : 'rosa-uscita' ?>">
                      <td><?= $ricevuti ? '—' : $crediti ?></td>
                      <td>
                        <svg viewBox="0 0 40 16" role="img" aria-label="Crediti <?= $direzione ?> dal Raspu Team">
                          <path stroke="currentColor" d="<?= $ricevuti ? 'M37 8H4M10 2L4 8L10 14' : 'M3 8H36M30 2L36 8L30 14' ?>"/>
                        </svg>
                      </td>
                      <td><?= $ricevuti ? $crediti : '—' ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            <?php endif; ?>

            <?php if ($asta): ?>
              <div class="rosa-note">
                <p>Il numero tra parentesi indica il prezzo d'acquisto originale del calciatore svincolato.</p>
                <p>* Partito / Ceduto all'estero o fuori Serie A.</p>
              </div>
            <?php endif; ?>
            <?php if (isset($_SESSION['user'])): ?>
              <div class="rosa-azioni">
                <a href="admin_mercato.php?modifica=<?= rawurlencode($movimento['id']) ?>">Modifica</a>
                <a href="admin_mercato.php?annulla=<?= rawurlencode($movimento['id']) ?>">Annulla operazione</a>
              </div>
            <?php endif; ?>
          </section>
        <?php endforeach; ?>
      <?php endif; ?>
    </main>
  </div>

  <?php include __DIR__ . '/rosa-menu.php'; ?>
</body>
</html>
