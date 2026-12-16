<?php
require_once __DIR__ . '/archivi.php';

const LIMITE_IMMAGINI_COMUNICATO = 8;
const LIMITE_BYTE_IMMAGINE = 5 * 1024 * 1024;
const LIMITE_BYTE_CARICAMENTO = 7 * 1024 * 1024;
const CARTELLA_IMMAGINI_COMUNICATI = 'img/comunicati/';

function immaginiComunicato(array $comunicato): array
{
    $nomi = $comunicato['immagini'] ?? [];
    return is_array($nomi) ? array_values(array_filter($nomi, static function ($nome) {
        return is_string($nome) && preg_match('/\A[a-f0-9]{32}\.(jpg|png|webp)\z/', $nome);
    })) : [];
}

function immaginiInArchivioComunicati(array $comunicati): array
{
    $nomi = [];
    foreach ($comunicati as $comunicato) {
        foreach (immaginiComunicato($comunicato) as $nome) {
            $nomi[$nome] = true;
        }
    }
    return $nomi;
}

function caricaImmaginiComunicato(array $esistenti, array &$caricate): array
{
    $files = $_FILES['immagini'] ?? [];
    $nuove = [];
    $totale = 0;
    $estensioni = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'];
    foreach ($files['error'] ?? [] as $indice => $errore) {
        if ($errore === UPLOAD_ERR_NO_FILE) {
            continue;
        }
        if ($errore !== UPLOAD_ERR_OK || $files['size'][$indice] > LIMITE_BYTE_IMMAGINE) {
            throw new InvalidArgumentException('Immagine troppo grande o caricamento incompleto.');
        }
        $totale += $files['size'][$indice];
        if ($totale > LIMITE_BYTE_CARICAMENTO) {
            throw new InvalidArgumentException('Le nuove immagini possono occupare al massimo 7 MB in totale.');
        }
        $tmp = $files['tmp_name'][$indice];
        $tipo = @getimagesize($tmp)[2] ?? null;
        if (!isset($estensioni[$tipo])) {
            throw new InvalidArgumentException('Puoi caricare solo immagini JPG, PNG o WebP.');
        }
        $nuove[] = [$tmp, bin2hex(random_bytes(16)) . '.' . $estensioni[$tipo]];
    }

    $ordine = isset($_POST['gestisci_immagini'])
        ? ($_POST['ordine_immagini'] ?? [])
        : array_merge($esistenti, array_fill(0, count($nuove), 'nuova'));
    if (!is_array($ordine) || count($ordine) > LIMITE_IMMAGINI_COMUNICATO) {
        throw new InvalidArgumentException('Puoi allegare al massimo 8 immagini.');
    }

    $nomi = [];
    $indiceNuova = 0;
    foreach ($ordine as $nome) {
        if ($nome === 'nuova' && isset($nuove[$indiceNuova])) {
            $nomi[] = $nuove[$indiceNuova++][1];
        } elseif (in_array($nome, $esistenti, true) && !in_array($nome, $nomi, true)) {
            $nomi[] = $nome;
        } else {
            throw new InvalidArgumentException('L’elenco delle immagini è cambiato. Ricarica il modulo e riprova.');
        }
    }
    if ($indiceNuova !== count($nuove)) {
        throw new InvalidArgumentException('Caricamento delle immagini incompleto. Riseleziona le foto.');
    }

    $cartella = __DIR__ . '/' . CARTELLA_IMMAGINI_COMUNICATI;
    if ($nuove && !is_dir($cartella) && !@mkdir($cartella, 0755, true) && !is_dir($cartella)) {
        throw new RuntimeException('Impossibile creare la cartella delle immagini.');
    }
    foreach ($nuove as [$tmp, $nome]) {
        if (!move_uploaded_file($tmp, $cartella . $nome)) {
            throw new RuntimeException('Impossibile salvare le immagini.');
        }
        $caricate[] = $cartella . $nome;
    }
    return $nomi;
}

function aggiornaArchivioComunicati(callable $aggiorna): void
{
    $path = archivioSito('comunicati.json', true);
    $lock = fopen(dirname($path) . '/.comunicati.lock', 'c');
    $caricate = [];
    $temporaneo = false;
    try {
        if (!$lock || !flock($lock, LOCK_EX)) {
            throw new RuntimeException('Archivio non disponibile.');
        }
        $originale = archivioSito('comunicati.json');
        $json = file_get_contents($originale);
        $comunicati = $json === false ? null : json_decode($json, true);
        if (!is_array($comunicati)) {
            throw new RuntimeException('Archivio non leggibile.');
        }
        $immaginiPrima = immaginiInArchivioComunicati($comunicati);
        $aggiorna($comunicati, $caricate);
        $immaginiRimosse = array_diff_key($immaginiPrima, immaginiInArchivioComunicati($comunicati));
        $json = json_encode($comunicati, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temporaneo = tempnam(dirname($path), '.comunicati-');
        if ($temporaneo === false || file_put_contents($temporaneo, $json) !== strlen($json)
            || !chmod($temporaneo, fileperms($originale) & 0777) || !rename($temporaneo, $path)) {
            throw new RuntimeException('Impossibile salvare il comunicato.');
        }
        foreach (array_keys($immaginiRimosse) as $nome) {
            $file = __DIR__ . '/' . CARTELLA_IMMAGINI_COMUNICATI . $nome;
            if (is_file($file) && !@unlink($file)) {
                error_log('Impossibile eliminare la foto del comunicato: ' . $nome);
            }
        }
    } catch (Throwable $errore) {
        if ($temporaneo !== false && is_file($temporaneo)) {
            unlink($temporaneo);
        }
        foreach ($caricate as $file) {
            unlink($file);
        }
        if ($errore instanceof InvalidArgumentException) {
            http_response_code(400);
            exit($errore->getMessage());
        }
        error_log($errore->getMessage());
        http_response_code(500);
        exit('Impossibile aggiornare i comunicati.');
    } finally {
        if ($lock) {
            fclose($lock);
        }
    }
}

function campoImmaginiComunicato(array $nomi = []): void
{
    ?>
    <div class="form-group immagini-editor" data-immagini="<?= htmlspecialchars(json_encode($nomi), ENT_QUOTES, 'UTF-8') ?>">
      <label for="immagini-comunicato">Immagini (facoltative)</label>
      <input id="immagini-comunicato" type="file" name="immagini[]" accept="image/jpeg,image/png,image/webp" multiple>
      <small>Fino a 8 immagini JPG, PNG o WebP. Massimo 5 MB per file e 7 MB per caricamento. La prima è la copertina.</small>
      <p class="immagini-errore" role="status" hidden></p>
      <ol class="immagini-editor-lista"></ol>
    </div>
    <?php
}
