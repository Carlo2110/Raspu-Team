<?php
require_once __DIR__ . '/sicurezza.php';
require_once __DIR__ . '/campionato_dati.php';
require_once __DIR__ . '/campionato_excel.php';
require_once __DIR__ . '/dati_pagina.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Cache-Control: no-store');
if (!isset($_SESSION['user'])) {
    header('Location: admin.php');
    exit;
}

function testoAdminCampionato($valore): string
{
    return htmlspecialchars((string) $valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function excelCaricatoCampionato(): string
{
    $file = $_FILES['excel'] ?? [];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Seleziona un file Excel valido entro il limite di caricamento.');
    }
    if (!is_string($file['name'] ?? null) || !is_int($file['size'] ?? null) || !is_string($file['tmp_name'] ?? null)
        || strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) !== 'xlsx' || $file['size'] > 2 * 1024 * 1024
        || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Carica un file .xlsx di massimo 2 MB.');
    }
    return $file['tmp_name'];
}

function giornataConRisultatiCampionato(array $partite): bool
{
    foreach ($partite as $partita) {
        if (isset($partita['gol_casa']) || isset($partita['gol_fuori'])
            || isset($partita['punti_casa']) || isset($partita['punti_fuori'])) {
            return true;
        }
    }
    return false;
}

function versioneGiornataCampionato(array $partite): string
{
    return hash('sha256', json_encode($partite, JSON_THROW_ON_ERROR));
}

function punteggiManualiCampionato(array $partite): array
{
    $casa = $_POST['punti_casa'] ?? null;
    $fuori = $_POST['punti_fuori'] ?? null;
    if (!is_array($casa) || !is_array($fuori)
        || array_keys($casa) !== array_keys($partite) || array_keys($fuori) !== array_keys($partite)) {
        throw new InvalidArgumentException('Riapri la giornata e inserisci i fantapunti dei due avversari.');
    }
    $modificata = false;
    foreach ($partite as $indice => &$partita) {
        $valoreCasa = $casa[$indice] ?? null;
        $valoreFuori = $fuori[$indice] ?? null;
        if (is_string($valoreCasa) && is_string($valoreFuori) && trim($valoreCasa) === '' && trim($valoreFuori) === '') {
            continue;
        }
        if ($valoreCasa === fantapuntiVisibiliCampionato($partita['punti_casa'])
            && $valoreFuori === fantapuntiVisibiliCampionato($partita['punti_fuori'])) {
            continue;
        }
        $puntiCasa = fantapuntiCampionato($valoreCasa);
        $puntiFuori = fantapuntiCampionato($valoreFuori);
        if ($puntiCasa === null || $puntiFuori === null) {
            throw new InvalidArgumentException('Inserisci due fantapunti validi per ' . $partita['casa'] . ' – ' . $partita['fuori'] . '.');
        }
        if ($partita['gol_casa'] !== null && $partita['gol_fuori'] !== null
            && $partita['punti_casa'] !== null && (float) $partita['punti_casa'] === $puntiCasa
            && $partita['punti_fuori'] !== null && (float) $partita['punti_fuori'] === $puntiFuori) {
            continue;
        }
        $partita['punti_casa'] = $puntiCasa;
        $partita['punti_fuori'] = $puntiFuori;
        $partita['gol_casa'] = golDaFantapuntiCampionato($puntiCasa);
        $partita['gol_fuori'] = golDaFantapuntiCampionato($puntiFuori);
        $modificata = true;
    }
    unset($partita);
    if (!$modificata) {
        throw new InvalidArgumentException('Inserisci o modifica i fantapunti di almeno una partita.');
    }
    return $partite;
}

function fantapuntiVisibiliCampionato($punti): string
{
    return $punti === null ? '' : str_replace('.', ',', (string) $punti);
}

function risultatoAdminCampionato(array $partita): string
{
    return $partita['gol_casa'] === null || $partita['gol_fuori'] === null
        ? '–'
        : $partita['gol_casa'] . '–' . $partita['gol_fuori'];
}

$archivio = caricaArchivioCampionato();
$stagioni = $archivio['stagioni'] ?? [];
$attiva = $archivio['stagione_corrente'] ?? '';
$richiesta = $_SERVER['REQUEST_METHOD'] === 'POST' ? $_POST : $_GET;
$sezione = $richiesta['sezione'] ?? '';
if (!in_array($sezione, ['calcola', 'modifica'], true)) {
    $sezione = '';
}
$inModifica = $sezione === 'modifica';
$stagione = $richiesta['stagione'] ?? '';
if (!is_string($stagione) || !isset($stagioni[$stagione])) {
    $stagione = isset($stagioni[$attiva]) ? $attiva : (string) array_key_first($stagioni);
}
$competizioni = $stagioni[$stagione]['competizioni'] ?? [];
$competizione = $richiesta['competizione'] ?? '';
if (!is_string($competizione) || !isset($competizioni[$competizione])) {
    $competizione = (string) array_key_first($competizioni);
}
$giornate = $competizioni[$competizione]['giornate'] ?? [];
ksort($giornate, SORT_NUMERIC);
$giornateDisponibili = $sezione === '' ? $giornate : array_filter(
    $giornate,
    static fn (array $partite): bool => giornataConRisultatiCampionato($partite) === $inModifica
);
$giornata = $richiesta['giornata'] ?? '';
if (!is_string($giornata) || !ctype_digit($giornata) || !isset($giornateDisponibili[(int) $giornata])) {
    $giornata = $inModifica ? array_key_last($giornateDisponibili) : array_key_first($giornateDisponibili);
}
$giornata = (int) $giornata;
$partiteCorrenti = $giornateDisponibili[$giornata] ?? [];
$contesto = ['stagione' => $stagione, 'competizione' => $competizione];
$selezione = $contesto + ['sezione' => $sezione, 'giornata' => $giornata];
$urlMenu = 'admin_campionato.php?' . http_build_query($contesto);
$urlAdmin = 'admin_campionato.php?' . http_build_query($selezione);
$anteprima = null;
$avviso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_POST === [] && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 2 * 1024 * 1024) {
        http_response_code(413);
        $avviso = 'Carica un file .xlsx di massimo 2 MB.';
    } else {
        verificaCsrf();
        $azione = $_POST['azione'] ?? '';
        try {
            if ($sezione === '' || ($_POST['stagione'] ?? null) !== $stagione
                || ($_POST['competizione'] ?? null) !== $competizione) {
                throw new InvalidArgumentException('Riapri Gestione campionato e seleziona la stagione e la competizione.');
            }
            if ($azione === 'attiva_stagione') {
                salvaArchivioCampionato(static function (array &$dati) use ($stagione): void {
                    if (!isset($dati['stagioni'][$stagione])) {
                        throw new InvalidArgumentException('La stagione selezionata non è disponibile.');
                    }
                    $dati['stagione_corrente'] = $stagione;
                });
                header('Location: ' . $urlAdmin, true, 303);
                exit;
            }

            if ($azione === 'conferma' || $azione === 'annulla') {
                $pendente = $_SESSION['campionato_anteprima'] ?? [];
                $token = $_POST['anteprima'] ?? null;
                if (!is_string($token) || !isset($pendente['token']) || !hash_equals($pendente['token'], $token)
                    || ($pendente['sezione'] ?? null) !== $sezione) {
                    throw new InvalidArgumentException('Questa anteprima è scaduta. Prova di nuovo.');
                }
                if ($azione === 'annulla') {
                    unset($_SESSION['campionato_anteprima']);
                    header('Location: ' . $urlAdmin, true, 303);
                    exit;
                }
                salvaArchivioCampionato(static function (array &$dati) use ($pendente): void {
                    $turno = $dati['stagioni'][$pendente['stagione']]['competizioni'][$pendente['competizione']]['giornate'][$pendente['giornata']] ?? null;
                    if ($turno === null || versioneGiornataCampionato($turno) !== $pendente['versione']) {
                        throw new InvalidArgumentException('La giornata è stata aggiornata. Riaprila e controlla i risultati correnti.');
                    }
                    $dati['stagioni'][$pendente['stagione']]['competizioni'][$pendente['competizione']]['giornate'][$pendente['giornata']] = $pendente['partite'];
                });
                unset($_SESSION['campionato_anteprima']);
                $destinazione = array_intersect_key($pendente, array_flip(['stagione', 'competizione', 'giornata']));
                header('Location: ' . urlDopoAggiornamento('calendario.php?' . http_build_query($destinazione)), true, 303);
                exit;
            }

            $azzeraGiornata = $azione === 'azzera_giornata';
            if ($azione === 'excel') {
                $import = leggiExcelGiornataCampionato(excelCaricatoCampionato());
                $giornataExcel = $import['giornata'];
                if (!isset($giornate[$giornataExcel])) {
                    throw new InvalidArgumentException('La giornata del file non è presente nella stagione selezionata.');
                }
                if (!isset($giornateDisponibili[$giornataExcel])) {
                    throw new InvalidArgumentException($inModifica
                        ? 'La giornata del file è da calcolare. Apri Calcola giornata per importarla.'
                        : 'La giornata del file ha già risultati. Apri Modifica giornata per correggerla.');
                }
                $partiteNuove = verificaPartiteCampionato($giornateDisponibili[$giornataExcel], $import['partite']);
                $giornata = $giornataExcel;
                $partiteCorrenti = $giornateDisponibili[$giornata];
            } elseif ($azione === 'manuale' || ($azzeraGiornata && $inModifica)) {
                $versione = $_POST['versione_giornata'] ?? null;
                if (!$partiteCorrenti || ($_POST['giornata'] ?? null) !== (string) $giornata
                    || !is_string($versione) || $versione !== versioneGiornataCampionato($partiteCorrenti)) {
                    throw new InvalidArgumentException('La giornata è stata aggiornata. Controlla i risultati correnti.');
                }
                if ($azzeraGiornata) {
                    $partiteNuove = $partiteCorrenti;
                    foreach ($partiteNuove as &$partita) {
                        $partita['gol_casa'] = null;
                        $partita['gol_fuori'] = null;
                        $partita['punti_casa'] = null;
                        $partita['punti_fuori'] = null;
                    }
                    unset($partita);
                } else {
                    $partiteNuove = punteggiManualiCampionato($partiteCorrenti);
                }
            } else {
                throw new InvalidArgumentException('Operazione non disponibile.');
            }
            $selezione['giornata'] = $giornata;
            $anteprima = $selezione + [
                'versione' => versioneGiornataCampionato($partiteCorrenti),
                'partite' => $partiteNuove, 'azzera' => $azzeraGiornata,
                'token' => bin2hex(random_bytes(16)),
            ];
            $_SESSION['campionato_anteprima'] = $anteprima;
        } catch (InvalidArgumentException $errore) {
            http_response_code(400);
            $avviso = $errore->getMessage();
        } catch (Throwable $errore) {
            http_response_code(500);
            error_log($errore->getMessage());
            $avviso = 'Non è stato possibile aggiornare il campionato. Riprova.';
        }
    }
}

$urlCalendario = 'calendario.php?' . http_build_query($contesto + ['giornata' => $giornata]);

function campiSelezioneAdminCampionato(array $selezione): void
{
    foreach ($selezione as $chiave => $valore) {
        echo '<input type="hidden" name="' . testoAdminCampionato($chiave) . '" value="' . testoAdminCampionato($valore) . '">';
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gestione campionato - Raspu Team</title>
  <link rel="icon" type="image/png" href="img/stemma.png">
  <link rel="stylesheet" href="style.css">
  <style>
    .admin-campionato { display: grid; gap: 16px; }
    .admin-campionato h2 { margin: 0; }
    .admin-campionato .pannello { padding: 16px; }
    .admin-campionato .pannello h3 { margin-bottom: 12px; color: var(--amaranto); }
    .admin-campionato .azioni { display: flex; flex-wrap: wrap; align-items: end; gap: 10px; }
    .admin-campionato .campo { display: grid; gap: 4px; }
    .admin-campionato label { font-weight: bold; color: var(--amaranto); }
    .admin-campionato input:not([type=hidden]):not([type=checkbox]),
    .admin-campionato select { min-width: 0; max-width: 100%; padding: 8px; border: 1px solid var(--amaranto); border-radius: 4px; background: var(--bg-pergamena); color: inherit; }
    .admin-campionato .filtri-giornata { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; }
    .admin-campionato .filtri-giornata h3 { margin: 0; }
    .admin-campionato .selezione-giornata { gap: 10px 16px; }
    .admin-campionato .selezione-giornata .campo { flex: 1 1 auto; min-width: 0; font-size: 0.875rem; }
    .admin-campionato .selezione-giornata select { min-height: 44px; padding: 8px 12px; border-radius: 6px; color: var(--amaranto); font: inherit; font-weight: normal; cursor: pointer; }
    .admin-campionato .selezione-giornata select:hover { border-color: var(--amaranto-scuro); }
    .admin-campionato .selezione-giornata select:focus-visible { outline: 2px solid var(--oro); outline-offset: 2px; }
    .admin-campionato button,
    .admin-campionato .opzione { padding: 8px 12px; border: 1px solid var(--oro); border-radius: 4px; color: var(--oro); background: var(--amaranto); font-weight: bold; text-decoration: none; cursor: pointer; }
    .admin-campionato button:hover,
    .admin-campionato .opzione:hover { background: var(--amaranto-scuro); }
    .admin-campionato .secondario { border-color: var(--amaranto); background: var(--bg-pergamena); color: var(--amaranto); }
    .admin-campionato .secondario:hover { background: var(--bg-card); }
    .admin-campionato .gruppo-righe { display: grid; gap: 8px; margin-bottom: 12px; }
    .admin-campionato .riga-partita { display: grid; grid-template-columns: minmax(0, 1fr) auto minmax(0, 1fr); align-items: end; gap: 8px; padding: 8px 0; border-bottom: 1px solid var(--oro); }
    .admin-campionato .riga-partita > :nth-child(2) { min-width: 42px; text-align: center; padding-bottom: 8px; }
    .admin-campionato .riga-partita p { margin: 0; }
    .admin-campionato .riga-partita p:last-child { text-align: right; }
    .admin-campionato .guida { margin-bottom: 10px; }
    .admin-campionato .sezione-stagione { margin-top: 12px; }
    .admin-campionato [role=alert] { padding: 10px; border-left: 4px solid var(--amaranto); }
    @media (max-width: 580px) {
      .admin-campionato .pannello { padding: 10px; }
      .admin-campionato .riga-partita { gap: 5px; }
      .admin-campionato .selezione-giornata { width: 100%; }
      .admin-campionato .selezione-giornata .campo { flex-basis: 110px; }
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>
  <main class="container admin-campionato">
    <h2>Gestione campionato</h2>
    <div><a class="read-more" href="<?= testoAdminCampionato($sezione === '' ? $urlCalendario : $urlMenu) ?>"><?= $sezione === '' ? 'Torna al calendario' : 'Torna a Gestione campionato' ?></a></div>
    <?php if ($avviso !== ''): ?>
      <p class="card-sidebar" role="alert"><?= testoAdminCampionato($avviso) ?></p>
    <?php endif; ?>

    <?php if ($sezione === ''): ?>
      <div class="azioni">
        <a class="opzione" href="<?= testoAdminCampionato($urlMenu) ?>&amp;sezione=modifica">Modifica giornata</a>
        <a class="opzione" href="<?= testoAdminCampionato($urlMenu) ?>&amp;sezione=calcola">Calcola giornata</a>
      </div>
    <?php elseif ($anteprima): ?>
      <section class="card-sidebar pannello">
        <h3><?= $anteprima['azzera'] ? 'Azzera risultati' : 'Conferma risultati' ?> della <?= $giornata ?>ª giornata</h3>
        <p class="guida"><?= testoAdminCampionato($stagioni[$stagione]['nome']) ?> · <?= testoAdminCampionato($competizioni[$competizione]['nome']) ?></p>
        <?php if ($anteprima['azzera']): ?>
          <p class="guida">Verranno rimossi tutti i gol e i fantapunti della giornata. Le partite resteranno in calendario e potrai ricalcolarle da Calcola giornata.</p>
        <?php endif; ?>
        <div class="gruppo-righe">
          <?php foreach ($anteprima['partite'] as $indice => $partita): ?>
            <?php
            $prec = $partiteCorrenti[$indice];
            $risultato = risultatoAdminCampionato($partita);
            $risultatoPrima = risultatoAdminCampionato($prec);
            ?>
            <div class="riga-partita">
              <?php foreach (['casa', 'fuori'] as $lato): ?>
                <?php
                $punti = fantapuntiVisibiliCampionato($partita['punti_' . $lato]);
                $puntiPrima = fantapuntiVisibiliCampionato($prec['punti_' . $lato]);
                ?>
                <p>
                  <?= testoAdminCampionato($partita[$lato]) ?>
                  <br><small><?= testoAdminCampionato($punti) ?></small>
                  <?php if ($puntiPrima !== '' && $puntiPrima !== $punti): ?>
                    <br><small>Prima <?= testoAdminCampionato($puntiPrima) ?></small>
                  <?php endif; ?>
                </p>
                <?php if ($lato === 'casa'): ?>
                  <p>
                    <?= testoAdminCampionato($risultato) ?>
                    <?php if ($risultatoPrima !== '–' && $risultatoPrima !== $risultato): ?>
                      <br><small>Prima <?= testoAdminCampionato($risultatoPrima) ?></small>
                    <?php endif; ?>
                  </p>
                <?php endif; ?>
              <?php endforeach; ?>
            </div>
          <?php endforeach; ?>
        </div>
        <form method="post" class="azioni">
          <?= csrfCampo() ?>
          <?php campiSelezioneAdminCampionato($selezione); ?>
          <input type="hidden" name="anteprima" value="<?= testoAdminCampionato($anteprima['token']) ?>">
          <button type="submit" name="azione" value="conferma"><?= $anteprima['azzera'] ? 'Conferma azzeramento' : 'Conferma risultati' ?></button>
          <button type="submit" name="azione" value="annulla" class="secondario">Annulla</button>
        </form>
      </section>
    <?php else: ?>
      <?php if ($giornate): ?>
        <section class="card-sidebar pannello">
          <div class="filtri-giornata">
            <h3><?= $inModifica ? 'Modifica giornata' : 'Calcola giornata' ?></h3>
            <form method="get" class="azioni selezione-giornata">
              <input type="hidden" name="sezione" value="<?= testoAdminCampionato($sezione) ?>">
              <label class="campo">Stagione
                <select name="stagione" onchange="this.form.requestSubmit()">
                  <?php foreach ($stagioni as $id => $datiStagione): ?>
                    <option value="<?= testoAdminCampionato($id) ?>"<?= $id === $stagione ? ' selected' : '' ?>><?= testoAdminCampionato($datiStagione['nome']) ?><?= $id === $attiva ? ' · Corrente' : '' ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
              <?php if (count($competizioni) > 1): ?>
                <label class="campo">Competizione
                  <select name="competizione" onchange="this.form.requestSubmit()">
                    <?php foreach ($competizioni as $id => $datiCompetizione): ?>
                      <option value="<?= testoAdminCampionato($id) ?>"<?= $id === $competizione ? ' selected' : '' ?>><?= testoAdminCampionato($datiCompetizione['nome']) ?></option>
                    <?php endforeach; ?>
                  </select>
                </label>
              <?php else: ?>
                <input type="hidden" name="competizione" value="<?= testoAdminCampionato($competizione) ?>">
              <?php endif; ?>
              <?php if ($giornateDisponibili): ?>
                <label class="campo">Giornata
                  <select name="giornata" onchange="this.form.requestSubmit()">
                    <?php foreach ($giornateDisponibili as $numero => $incontri): ?>
                      <option value="<?= (int) $numero ?>"<?= (int) $numero === $giornata ? ' selected' : '' ?>><?= (int) $numero ?>ª</option>
                    <?php endforeach; ?>
                  </select>
                </label>
              <?php endif; ?>
              <noscript><button type="submit">Applica selezione</button></noscript>
            </form>
          </div>
          <?php if ($stagione !== $attiva): ?>
            <form method="post" class="sezione-stagione">
              <?= csrfCampo() ?>
              <?php campiSelezioneAdminCampionato($selezione); ?>
              <button type="submit" name="azione" value="attiva_stagione" class="secondario">Imposta come stagione corrente</button>
            </form>
          <?php endif; ?>
        </section>
      <?php endif; ?>

      <?php if ($partiteCorrenti): ?>
        <section class="card-sidebar pannello">
          <h3><?= $inModifica ? 'Sostituisci risultati da Excel' : 'Importa risultati da Excel' ?></h3>
          <p class="guida">Carica l’export «Formazioni» di Leghe Fantacalcio. La giornata viene riconosciuta dal file.</p>
          <form method="post" enctype="multipart/form-data" class="azioni">
            <?= csrfCampo() ?>
            <?php campiSelezioneAdminCampionato($selezione); ?>
            <label class="campo">File della giornata
              <input type="file" name="excel" accept=".xlsx" required>
            </label>
            <button type="submit" name="azione" value="excel">Controlla importazione</button>
          </form>
        </section>

        <section class="card-sidebar pannello">
          <h3><?= $inModifica ? 'Modifica fantapunti' : 'Inserisci fantapunti' ?> · <?= $giornata ?>ª giornata</h3>
          <p class="guida">Inserisci i due totali per ogni partita da aggiornare. Le soglie dei gol partono da 66 e aumentano di 6.</p>
          <form method="post" id="fantapunti-campionato">
            <?= csrfCampo() ?>
            <?php campiSelezioneAdminCampionato($selezione); ?>
            <input type="hidden" name="versione_giornata" value="<?= versioneGiornataCampionato($partiteCorrenti) ?>">
            <div class="gruppo-righe">
              <?php foreach ($partiteCorrenti as $partita): ?>
                <div class="riga-partita" data-risultato="<?= testoAdminCampionato(risultatoAdminCampionato($partita)) ?>">
                  <label class="campo"><?= testoAdminCampionato($partita['casa']) ?>
                    <input type="text" inputmode="decimal" name="punti_casa[]" maxlength="6" placeholder="Fantapunti" value="<?= testoAdminCampionato(fantapuntiVisibiliCampionato($partita['punti_casa'])) ?>">
                  </label>
                  <output aria-live="polite"><?= testoAdminCampionato(risultatoAdminCampionato($partita)) ?></output>
                  <label class="campo"><?= testoAdminCampionato($partita['fuori']) ?>
                    <input type="text" inputmode="decimal" name="punti_fuori[]" maxlength="6" placeholder="Fantapunti" value="<?= testoAdminCampionato(fantapuntiVisibiliCampionato($partita['punti_fuori'])) ?>">
                  </label>
                </div>
              <?php endforeach; ?>
            </div>
            <div class="azioni">
              <button type="submit" name="azione" value="manuale"><?= $inModifica ? 'Controlla modifiche' : 'Controlla risultati' ?></button>
              <?php if ($inModifica): ?>
                <button type="submit" name="azione" value="azzera_giornata" class="secondario">Azzera risultati della giornata</button>
              <?php endif; ?>
            </div>
          </form>
        </section>
      <?php else: ?>
        <p class="guida"><?= $inModifica ? 'Non ci sono giornate con risultati da modificare.' : 'Non ci sono giornate da calcolare.' ?></p>
      <?php endif; ?>
    <?php endif; ?>
  </main>
  <script>
    document.querySelectorAll('#fantapunti-campionato .riga-partita').forEach(riga => {
      const inputs = Array.from(riga.querySelectorAll('input'));
      const risultato = riga.querySelector('output');
      const gol = valore => {
        const testo = valore.trim();
        if (!/^\d{1,3}(?:[,.]\d{1,2})?$/.test(testo)) return null;
        const centesimi = Math.round(Number(testo.replace(',', '.')) * 100);
        return Math.max(0, Math.floor((centesimi - 6000) / 600));
      };
      riga.addEventListener('input', () => {
        if (inputs.every(input => input.value === input.defaultValue)) {
          risultato.textContent = riga.dataset.risultato;
          return;
        }
        const valori = inputs.map(input => gol(input.value));
        risultato.textContent = valori.includes(null) ? '–' : valori.join('–');
      });
    });
  </script>
</body>
</html>
