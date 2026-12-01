<?php
require_once __DIR__ . '/campionato_dati.php';
require_once __DIR__ . '/dati_pagina.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');

function testoCampionato($valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function sceltaCampionato(string $parametro, array $opzioni, string $predefinita): string
{
    $valore = $_GET[$parametro] ?? null;
    return is_string($valore) && isset($opzioni[$valore]) ? $valore : $predefinita;
}

function giornoCampionato(string $parametro, array $giorni, int $predefinito): int
{
    $valore = $_GET[$parametro] ?? null;
    if (is_string($valore) && ctype_digit($valore) && in_array((int) $valore, $giorni, true)) {
        return (int) $valore;
    }
    return $predefinito;
}

function numeroCampionato($valore): string
{
    return $valore === null ? '—' : rtrim(rtrim(number_format((float) $valore, 2, ',', '.'), '0'), ',');
}

$archivioCampionato = caricaArchivioCampionato();
$stagioni = $archivioCampionato['stagioni'] ?? [];
$stagioneCorrente = $archivioCampionato['stagione_corrente'] ?? (string) array_key_first($stagioni);
$stagione = sceltaCampionato('stagione', $stagioni, $stagioneCorrente);
$competizioni = $stagioni[$stagione]['competizioni'] ?? [];
$competizione = sceltaCampionato('competizione', $competizioni, (string) array_key_first($competizioni));
$giornate = $competizioni[$competizione]['giornate'] ?? [];
ksort($giornate, SORT_NUMERIC);
$numeriGiornate = array_map('intval', array_keys($giornate));
$ultimaGiornataConRisultati = null;
$prossimaGiornata = null;
foreach ($giornate as $numero => $incontri) {
    $giocate = 0;
    foreach ($incontri as $incontro) {
        if ($incontro['gol_casa'] !== null && $incontro['gol_fuori'] !== null) {
            $giocate++;
        }
    }
    if ($giocate > 0) {
        $ultimaGiornataConRisultati = (int) $numero;
    }
    if ($prossimaGiornata === null && $giocate < count($incontri)) {
        $prossimaGiornata = (int) $numero;
    }
}

$ultimaGiornata = $numeriGiornate ? $numeriGiornate[count($numeriGiornate) - 1] : 0;
$giornataIniziale = $stagione === $stagioneCorrente
    ? ($prossimaGiornata ?? $ultimaGiornata)
    : $ultimaGiornata;
$giornata = giornoCampionato('giornata', $numeriGiornate, $giornataIniziale);
$calendario = $vistaCampionato === 'calendario';
$pagina = $calendario ? 'calendario.php' : 'classifica.php';
$titoloPagina = $calendario ? 'Calendario' : 'Classifica';
$selezione = ['stagione' => $stagione, 'competizione' => $competizione];
$contestoMeta = trim(($competizioni[$competizione]['nome'] ?? '') . ' ' . ($stagioni[$stagione]['nome'] ?? ''));
$titoloMeta = trim($titoloPagina . ' ' . $contestoMeta);
$parametriMeta = $selezione;
if ($calendario && $giornata > 0) {
    $titoloMeta .= ' · ' . $giornata . 'ª giornata';
    $descrizioneMeta = 'Incontri e risultati della ' . $giornata . 'ª giornata di ' . $contestoMeta . '.';
    $parametriMeta['giornata'] = $giornata;
} elseif (!$calendario && $ultimaGiornataConRisultati !== null) {
    $descrizioneMeta = 'Classifica di ' . $contestoMeta . ' aggiornata alla ' . $ultimaGiornataConRisultati . 'ª giornata, con punti, gol e fantapunti.';
} else {
    $descrizioneMeta = $titoloMeta . ' sul sito ufficiale del Raspu Team.';
}
$titoloMeta .= ' - Raspu Team';
$queryMeta = http_build_query(array_filter($parametriMeta));
$paginaMeta = $queryMeta === '' ? $pagina : $pagina . '?' . $queryMeta;
$querySelezione = testoCampionato(http_build_query($selezione));
$posizioneGiornata = array_search($giornata, $numeriGiornate, true);
$precedente = $posizioneGiornata !== false && $posizioneGiornata > 0 ? $numeriGiornate[$posizioneGiornata - 1] : null;
$successiva = $posizioneGiornata !== false ? ($numeriGiornate[$posizioneGiornata + 1] ?? null) : null;
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $titoloPagina ?> - Raspu Team</title>
  <?php stampaAnteprimaCondivisione($titoloMeta, $descrizioneMeta, $paginaMeta); ?>
  <link rel="icon" type="image/png" href="img/stemma.png">
  <link rel="apple-touch-icon" href="img/stemma.png">
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="campionato.css?v=5">
  <?php if ($calendario && $numeriGiornate): ?>
    <script src="calendario.js?v=2" defer></script>
  <?php endif; ?>
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>
  <main class="container campionato">
    <div class="campionato-intestazione">
      <h2>Campionato</h2>
      <?php if ($stagioni): ?>
        <form class="campionato-controlli" method="get" action="<?= $pagina ?>">
          <label for="stagione-campionato">Stagione</label>
          <select id="stagione-campionato" name="stagione" onchange="this.form.requestSubmit()">
            <?php foreach (array_reverse($stagioni, true) as $idStagione => $datiStagione): ?>
              <option value="<?= testoCampionato($idStagione) ?>"<?= $idStagione === $stagione ? ' selected' : '' ?>><?= testoCampionato($datiStagione['nome']) ?><?= $idStagione === $stagioneCorrente ? ' · In corso' : ' · Archivio' ?></option>
            <?php endforeach; ?>
          </select>
          <?php if (count($competizioni) > 1): ?>
            <label for="competizione-campionato">Competizione</label>
            <select id="competizione-campionato" name="competizione" onchange="this.form.requestSubmit()">
              <?php foreach ($competizioni as $idCompetizione => $datiCompetizione): ?>
                <option value="<?= testoCampionato($idCompetizione) ?>"<?= $idCompetizione === $competizione ? ' selected' : '' ?>><?= testoCampionato($datiCompetizione['nome']) ?></option>
              <?php endforeach; ?>
            </select>
          <?php else: ?>
            <input type="hidden" name="competizione" value="<?= testoCampionato($competizione) ?>">
          <?php endif; ?>
          <noscript><button class="campionato-pulsante" type="submit">Mostra</button></noscript>
        </form>
      <?php endif; ?>
    </div>

    <div class="campionato-viste" role="group" aria-label="Pagine del campionato">
      <a class="campionato-pulsante" href="calendario.php?<?= $querySelezione ?>"<?= $calendario ? ' aria-current="page"' : '' ?>>Calendario</a>
      <a class="campionato-pulsante" href="classifica.php?<?= $querySelezione ?>"<?= !$calendario ? ' aria-current="page"' : '' ?>>Classifica</a>
      <?php if (isset($_SESSION['user'])): ?>
        <a class="campionato-pulsante campionato-amministra" href="admin_campionato.php?<?= $querySelezione ?>">Gestione campionato</a>
      <?php endif; ?>
    </div>

    <?php if ($calendario && $numeriGiornate): ?>
      <span class="campionato-stato" id="calendario-stato" role="status"></span>
      <section id="calendario-giornata" aria-label="Incontri in calendario">
        <form class="campionato-controlli campionato-filtri" method="get" action="calendario.php">
          <input type="hidden" name="stagione" value="<?= testoCampionato($stagione) ?>">
          <input type="hidden" name="competizione" value="<?= testoCampionato($competizione) ?>">
          <?php if ($precedente !== null): ?>
            <a class="campionato-pulsante campionato-freccia" href="calendario.php?<?= $querySelezione ?>&amp;giornata=<?= $precedente ?>" aria-label="Giornata precedente" data-calendario-controllo="precedente">‹</a>
          <?php endif; ?>
          <strong id="etichetta-giornata-campionato">Giornata</strong>
          <select id="giornata-campionato" name="giornata" aria-labelledby="etichetta-giornata-campionato" data-calendario-controllo="giornata" onchange="this.form.requestSubmit()">
            <?php foreach ($numeriGiornate as $numero): ?>
              <option value="<?= $numero ?>"<?= $numero === $giornata ? ' selected' : '' ?>><?= $numero ?>ª<?= $numero === $prossimaGiornata && $stagione === $stagioneCorrente ? ' · Prossima' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?php if ($successiva !== null): ?>
            <a class="campionato-pulsante campionato-freccia" href="calendario.php?<?= $querySelezione ?>&amp;giornata=<?= $successiva ?>" aria-label="Giornata successiva" data-calendario-controllo="successiva">›</a>
          <?php endif; ?>
          <noscript><button class="campionato-pulsante" type="submit">Mostra</button></noscript>
        </form>
        <ul class="campionato-partite" aria-label="Incontri della <?= $giornata ?>ª giornata">
          <?php foreach ($giornate[$giornata] as $incontro): ?>
            <?php
            $casaRaspu = strcasecmp($incontro['casa'], 'Raspu Team') === 0;
            $fuoriRaspu = strcasecmp($incontro['fuori'], 'Raspu Team') === 0;
            $esito = $incontro['gol_casa'] === null || $incontro['gol_fuori'] === null
                ? '—'
                : $incontro['gol_casa'] . ' – ' . $incontro['gol_fuori'];
            ?>
            <li class="card-sidebar<?= $casaRaspu ? ' campionato-raspu-casa' : ($fuoriRaspu ? ' campionato-raspu-trasferta' : '') ?>">
              <div class="campionato-squadra">
                <strong><?= testoCampionato($incontro['casa']) ?></strong>
              </div>
              <div class="campionato-punteggio">
                <strong class="campionato-esito"><?= testoCampionato($esito) ?></strong>
                <?php if ($esito !== '—' && $incontro['punti_casa'] !== null && $incontro['punti_fuori'] !== null): ?>
                  <small><?= numeroCampionato($incontro['punti_casa']) ?> – <?= numeroCampionato($incontro['punti_fuori']) ?></small>
                <?php endif; ?>
              </div>
              <div class="campionato-squadra campionato-trasferta">
                <strong><?= testoCampionato($incontro['fuori']) ?></strong>
              </div>
            </li>
          <?php endforeach; ?>
        </ul>
      </section>
    <?php elseif (!$calendario && $ultimaGiornataConRisultati !== null): ?>
      <p class="campionato-aggiornamento">Classifica aggiornata alla <?= $ultimaGiornataConRisultati ?>ª giornata</p>
      <div class="campionato-tabella" role="region" aria-label="Classifica della stagione <?= testoCampionato($stagioni[$stagione]['nome']) ?>" tabindex="0">
        <table aria-label="Classifica">
          <thead>
            <tr>
              <th scope="col">Pos.</th>
              <th scope="col">Squadra</th>
              <th scope="col" title="Punti in classifica">Pt</th>
              <th scope="col" title="Partite giocate">G</th>
              <th scope="col" title="Vittorie">V</th>
              <th scope="col" title="Pareggi">N</th>
              <th scope="col" title="Sconfitte">P</th>
              <th scope="col" title="Gol fatti">GF</th>
              <th scope="col" title="Gol subiti">GS</th>
              <th scope="col" title="Differenza reti">DR</th>
              <th scope="col" title="Fantapunti totali">Fpt</th>
              <th scope="col" title="Media fantapunti">FM</th>
              <th scope="col" title="Media fantapunti degli avversari">FMa</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (calcolaClassificaCampionato($giornate) as $riga): ?>
              <tr<?= strcasecmp($riga['squadra'], 'Raspu Team') === 0 ? ' class="campionato-raspu"' : '' ?>>
                <td><?= testoCampionato($riga['posizione']) ?></td>
                <th scope="row"><?= testoCampionato($riga['squadra']) ?></th>
                <td class="campionato-punti"><?= testoCampionato($riga['punti']) ?></td>
                <td><?= testoCampionato($riga['giocate']) ?></td>
                <td><?= testoCampionato($riga['vinte']) ?></td>
                <td><?= testoCampionato($riga['pareggiate']) ?></td>
                <td><?= testoCampionato($riga['perse']) ?></td>
                <td><?= testoCampionato($riga['gol_fatti']) ?></td>
                <td><?= testoCampionato($riga['gol_subiti']) ?></td>
                <td><?= $riga['differenza_reti'] > 0 ? '+' : '' ?><?= testoCampionato($riga['differenza_reti']) ?></td>
                <td><?= numeroCampionato($riga['fantapunti']) ?></td>
                <td><?= numeroCampionato($riga['media']) ?></td>
                <td><?= numeroCampionato($riga['media_avversari']) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php else: ?>
      <p><?= $calendario ? 'Non ci sono incontri in calendario.' : 'La classifica sarà disponibile dopo il primo risultato.' ?></p>
    <?php endif; ?>
  </main>
</body>
</html>
