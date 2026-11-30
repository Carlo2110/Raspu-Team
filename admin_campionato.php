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

function chiaveNuovaStagioneCampionato($testo): string
{
    if (!is_string($testo) || !preg_match('/\A(\d{4})[\/-](\d{2}|\d{4})\z/', trim($testo), $anni)) {
        throw new InvalidArgumentException('Indica la stagione nel formato 2027/28.');
    }
    $successivo = (int) $anni[1] + 1;
    if (substr((string) $successivo, -strlen($anni[2])) !== $anni[2]) {
        throw new InvalidArgumentException('Gli anni della stagione devono essere consecutivi.');
    }
    return $anni[1] . '-' . substr($anni[2], -2);
}

function versioneGiornataCampionato(array $partite): string
{
    return hash('sha256', json_encode($partite, JSON_THROW_ON_ERROR));
}

function punteggiManualiCampionato(array $partite): array
{
    $casa = $_POST['punti_casa'] ?? null;
    $fuori = $_POST['punti_fuori'] ?? null;
    if (!is_array($casa) || !is_array($fuori) || count($casa) !== count($partite) || count($fuori) !== count($partite)) {
        throw new InvalidArgumentException('Riapri la giornata e inserisci i fantapunti dei due avversari.');
    }
    $compilata = false;
    foreach ($partite as $indice => &$partita) {
        $valoreCasa = $casa[$indice] ?? null;
        $valoreFuori = $fuori[$indice] ?? null;
        if (is_string($valoreCasa) && is_string($valoreFuori) && trim($valoreCasa) === '' && trim($valoreFuori) === '') {
            continue;
        }
        $puntiCasa = fantapuntiCampionato($valoreCasa);
        $puntiFuori = fantapuntiCampionato($valoreFuori);
        if ($puntiCasa === null || $puntiFuori === null) {
            throw new InvalidArgumentException('Inserisci due fantapunti validi per ' . $partita['casa'] . ' – ' . $partita['fuori'] . '.');
        }
        $compilata = true;
        if ($partita['gol_casa'] !== null && $partita['gol_fuori'] !== null
            && $partita['punti_casa'] !== null && (float) $partita['punti_casa'] === $puntiCasa
            && $partita['punti_fuori'] !== null && (float) $partita['punti_fuori'] === $puntiFuori) {
            continue;
        }
        $partita['punti_casa'] = $puntiCasa;
        $partita['punti_fuori'] = $puntiFuori;
        $partita['gol_casa'] = golDaFantapuntiCampionato($puntiCasa);
        $partita['gol_fuori'] = golDaFantapuntiCampionato($puntiFuori);
    }
    unset($partita);
    if (!$compilata) {
        throw new InvalidArgumentException('Inserisci i fantapunti di almeno una partita.');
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
$giornata = $richiesta['giornata'] ?? '';
if (!is_string($giornata) || !ctype_digit($giornata) || !isset($giornate[(int) $giornata])) {
    $giornata = (int) array_key_last($giornate);
    foreach ($giornate as $numero => $partite) {
        if (array_filter($partite, static function (array $partita): bool {
            return $partita['gol_casa'] === null || $partita['gol_fuori'] === null;
        })) {
            $giornata = (int) $numero;
            break;
        }
    }
}
$giornata = (int) $giornata;
$partiteCorrenti = $giornate[$giornata] ?? [];
$selezione = ['stagione' => $stagione, 'competizione' => $competizione, 'giornata' => $giornata];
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
                if (!is_string($token) || !isset($pendente['token']) || !hash_equals($pendente['token'], $token)) {
                    throw new InvalidArgumentException('Questa anteprima è scaduta. Prova di nuovo.');
                }
                if ($azione === 'annulla') {
                    unset($_SESSION['campionato_anteprima']);
                    header('Location: ' . $urlAdmin, true, 303);
                    exit;
                }
                if ($pendente['tipo'] === 'stagione') {
                    salvaArchivioCampionato(static function (array &$dati) use ($pendente): void {
                        if (isset($dati['stagioni'][$pendente['stagione']])) {
                            throw new InvalidArgumentException('Questa stagione esiste già.');
                        }
                        $dati['stagioni'][$pendente['stagione']] = [
                            'nome' => str_replace('-', '/', $pendente['stagione']),
                            'competizioni' => ['serie-a' => ['nome' => 'Serie A', 'giornate' => $pendente['giornate']]],
                        ];
                        if ($pendente['attiva'] || empty($dati['stagione_corrente'])) {
                            $dati['stagione_corrente'] = $pendente['stagione'];
                        }
                    });
                    unset($_SESSION['campionato_anteprima']);
                    header('Location: admin_campionato.php?' . http_build_query([
                        'stagione' => $pendente['stagione'], 'competizione' => 'serie-a',
                    ]), true, 303);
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

            if ($azione === 'nuova_stagione') {
                $nuova = chiaveNuovaStagioneCampionato($_POST['nuova_stagione'] ?? null);
                if (isset($stagioni[$nuova])) {
                    throw new InvalidArgumentException('Questa stagione esiste già.');
                }
                $turni = leggiExcelCalendarioCampionato(excelCaricatoCampionato());
                $anteprima = [
                    'tipo' => 'stagione', 'stagione' => $nuova, 'giornate' => $turni,
                    'attiva' => isset($_POST['imposta_corrente']),
                ];
            } elseif ($azione === 'excel' || $azione === 'manuale') {
                if ($azione === 'excel') {
                    $import = leggiExcelGiornataCampionato(excelCaricatoCampionato());
                    $giornata = $import['giornata'];
                    $partiteCorrenti = $giornate[$giornata] ?? [];
                    if (!$partiteCorrenti) {
                        throw new InvalidArgumentException('La giornata del file non è presente nella stagione selezionata.');
                    }
                    $partiteNuove = verificaPartiteCampionato($partiteCorrenti, $import['partite']);
                } else {
                    $versione = $_POST['versione_giornata'] ?? null;
                    if (!$partiteCorrenti || !is_string($versione) || $versione !== versioneGiornataCampionato($partiteCorrenti)) {
                        throw new InvalidArgumentException('La giornata è stata aggiornata. Controlla i risultati correnti.');
                    }
                    $partiteNuove = punteggiManualiCampionato($partiteCorrenti);
                }
                $anteprima = [
                    'tipo' => 'giornata', 'stagione' => $stagione, 'competizione' => $competizione,
                    'giornata' => $giornata, 'versione' => versioneGiornataCampionato($partiteCorrenti),
                    'partite' => $partiteNuove,
                ];
                $selezione['giornata'] = $giornata;
            } else {
                throw new InvalidArgumentException('Operazione non disponibile.');
            }
            $anteprima['token'] = bin2hex(random_bytes(16));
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

$urlCalendario = 'calendario.php?' . http_build_query($selezione);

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
    .admin-campionato button { padding: 8px 12px; border: 1px solid var(--oro); border-radius: 4px; color: var(--oro); background: var(--amaranto); font-weight: bold; cursor: pointer; }
    .admin-campionato button:hover { background: var(--amaranto-scuro); }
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
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/header.php'; ?>
  <main class="container admin-campionato">
    <h2>Gestione campionato</h2>
    <div><a class="read-more" href="<?= testoAdminCampionato($urlCalendario) ?>">Torna al calendario</a></div>
    <?php if ($avviso !== ''): ?>
      <p class="card-sidebar" role="alert"><?= testoAdminCampionato($avviso) ?></p>
    <?php endif; ?>

    <?php if ($anteprima): ?>
      <section class="card-sidebar pannello">
        <?php if ($anteprima['tipo'] === 'stagione'): ?>
          <h3>Nuova stagione <?= testoAdminCampionato(str_replace('-', '/', $anteprima['stagione'])) ?></h3>
          <p class="guida"><?= count($anteprima['giornate']) ?> giornate in calendario, <?= array_sum(array_map('count', $anteprima['giornate'])) ?> partite.</p>
          <?php if ($anteprima['attiva']): ?>
            <p class="guida">La nuova stagione sarà impostata come corrente.</p>
          <?php endif; ?>
        <?php else: ?>
          <h3>Conferma risultati della <?= $giornata ?>ª giornata</h3>
          <p class="guida"><?= testoAdminCampionato($stagioni[$stagione]['nome']) ?> · <?= testoAdminCampionato($competizioni[$competizione]['nome']) ?></p>
          <div class="gruppo-righe">
            <?php foreach ($anteprima['partite'] as $indice => $partita): ?>
              <?php $prec = $partiteCorrenti[$indice]; ?>
              <div class="riga-partita">
                <p><?= testoAdminCampionato($partita['casa']) ?><br><small><?= testoAdminCampionato(fantapuntiVisibiliCampionato($partita['punti_casa'])) ?></small></p>
                <p>
                  <?= testoAdminCampionato(risultatoAdminCampionato($partita)) ?>
                  <?php if (risultatoAdminCampionato($prec) !== '–' && risultatoAdminCampionato($prec) !== risultatoAdminCampionato($partita)): ?>
                    <br><small>Prima <?= testoAdminCampionato(risultatoAdminCampionato($prec)) ?></small>
                  <?php endif; ?>
                </p>
                <p><?= testoAdminCampionato($partita['fuori']) ?><br><small><?= testoAdminCampionato(fantapuntiVisibiliCampionato($partita['punti_fuori'])) ?></small></p>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
        <form method="post" class="azioni">
          <?= csrfCampo() ?>
          <?php campiSelezioneAdminCampionato($selezione); ?>
          <input type="hidden" name="anteprima" value="<?= testoAdminCampionato($anteprima['token']) ?>">
          <button type="submit" name="azione" value="conferma"><?= $anteprima['tipo'] === 'stagione' ? 'Crea stagione' : 'Conferma risultati' ?></button>
          <button type="submit" name="azione" value="annulla" class="secondario">Annulla</button>
        </form>
      </section>
    <?php else: ?>
      <?php if ($giornate): ?>
        <section class="card-sidebar pannello">
          <form method="get" class="azioni">
            <label class="campo">Stagione
              <select name="stagione">
                <?php foreach ($stagioni as $id => $datiStagione): ?>
                  <option value="<?= testoAdminCampionato($id) ?>"<?= $id === $stagione ? ' selected' : '' ?>><?= testoAdminCampionato($datiStagione['nome']) ?><?= $id === $attiva ? ' · Corrente' : '' ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <?php if (count($competizioni) > 1): ?>
              <label class="campo">Competizione
                <select name="competizione">
                  <?php foreach ($competizioni as $id => $datiCompetizione): ?>
                    <option value="<?= testoAdminCampionato($id) ?>"<?= $id === $competizione ? ' selected' : '' ?>><?= testoAdminCampionato($datiCompetizione['nome']) ?></option>
                  <?php endforeach; ?>
                </select>
              </label>
            <?php else: ?>
              <input type="hidden" name="competizione" value="<?= testoAdminCampionato($competizione) ?>">
            <?php endif; ?>
            <label class="campo">Giornata
              <select name="giornata">
                <?php foreach ($giornate as $numero => $incontri): ?>
                  <option value="<?= (int) $numero ?>"<?= (int) $numero === $giornata ? ' selected' : '' ?>><?= (int) $numero ?>ª</option>
                <?php endforeach; ?>
              </select>
            </label>
            <button type="submit">Mostra</button>
          </form>
          <?php if ($stagione !== $attiva): ?>
            <form method="post" class="sezione-stagione">
              <?= csrfCampo() ?>
              <?php campiSelezioneAdminCampionato($selezione); ?>
              <button type="submit" name="azione" value="attiva_stagione" class="secondario">Imposta come stagione corrente</button>
            </form>
          <?php endif; ?>
        </section>

        <section class="card-sidebar pannello">
          <h3>Importa risultati da Excel</h3>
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
          <h3>Inserisci fantapunti · <?= $giornata ?>ª giornata</h3>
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
            <button type="submit" name="azione" value="manuale">Controlla risultati</button>
          </form>
        </section>
      <?php endif; ?>

      <section class="card-sidebar pannello">
        <h3>Nuova stagione</h3>
        <form method="post" enctype="multipart/form-data" class="azioni">
          <?= csrfCampo() ?>
          <?php campiSelezioneAdminCampionato($selezione); ?>
          <label class="campo">Stagione
            <input type="text" name="nuova_stagione" placeholder="2027/28" maxlength="9" required>
          </label>
          <label class="campo">Calendario completo (.xlsx)
            <input type="file" name="excel" accept=".xlsx" required>
          </label>
          <label><input type="checkbox" name="imposta_corrente" value="1"> Imposta come corrente</label>
          <button type="submit" name="azione" value="nuova_stagione">Controlla calendario</button>
        </form>
      </section>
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
