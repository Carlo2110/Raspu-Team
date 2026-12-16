<?php
require_once __DIR__ . '/sicurezza.php';
require_once __DIR__ . '/formato_comunicato.php';
require_once __DIR__ . '/dati_pagina.php';
require_once __DIR__ . '/immagini_comunicato.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

date_default_timezone_set('Europe/Rome');

if (!isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

$idDaModificare = $_GET['id'] ?? null;
if (!is_string($idDaModificare)) {
    header("Location: comunicazioni.php");
    exit;
}

$jsonPath = archivioSito('comunicati.json');
$titoloAttuale = '';
$estrattoAttuale = '';
$testoGrezzoAttuale = '';
$immaginiAttuali = [];

if (file_exists($jsonPath)) {
    $jsonContent = file_get_contents($jsonPath);
    $comunicati = json_decode($jsonContent, true);
    
    if (is_array($comunicati)) {
        foreach ($comunicati as $c) {
            if ($c['id'] === $idDaModificare) {
                $titoloAttuale = $c['titolo'];
                $estrattoAttuale = $c['estratto'];
                $testoGrezzoAttuale = testoPerEditorComunicato($c);
                $immaginiAttuali = immaginiComunicato($c);
                break;
            }
        }
    }
}

// Se viene inviato il form di modifica
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaCsrf();
    $nuovoTitolo = trim($_POST['titolo'] ?? '');
    $nuovoEstratto = trim($_POST['estratto'] ?? '');
    $nuovoTestoInput = normalizzaRigheComunicato($_POST['testo'] ?? '');

    if (!empty($nuovoTitolo) && !empty($nuovoEstratto) && trim($nuovoTestoInput) !== '') {
        aggiornaArchivioComunicati(static function (array &$comunicati, array &$caricate) use ($idDaModificare, $nuovoTitolo, $nuovoEstratto, $nuovoTestoInput): void {
            foreach ($comunicati as &$c) {
                if ($c['id'] !== $idDaModificare) {
                    continue;
                }
                $c['titolo'] = $nuovoTitolo;
                $c['estratto'] = $nuovoEstratto;
                if ($nuovoTestoInput !== testoPerEditorComunicato($c)) {
                    $c['testo'] = formattaTestoComunicato($nuovoTestoInput);
                    $c['testo_originale'] = $nuovoTestoInput;
                }
                $immagini = caricaImmaginiComunicato(immaginiComunicato($c), $caricate);
                if ($immagini) {
                    $c['immagini'] = $immagini;
                } else {
                    unset($c['immagini']);
                }
                return;
            }
            throw new InvalidArgumentException('Il comunicato non è più disponibile.');
        });

        header('Location: ' . urlDopoAggiornamento('comunicato.php?id=' . rawurlencode($idDaModificare)), true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifica Comunicato - Raspu Team FC</title>
  
  <!-- FAVICON RASPU TEAM -->
  <link rel="icon" type="image/png" href="img/stemma.png">
  <link rel="apple-touch-icon" href="img/stemma.png">
  
  <link rel="stylesheet" href="style.css">
  <link rel="stylesheet" href="immagini-comunicato.css?v=2">
  <style>
    .form-container {
      background: var(--bianco-sporco, #f4eee1);
      padding: 30px;
      border-radius: 8px;
      color: #000;
      max-width: 800px;
      margin: 20px auto;
      box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }
    .form-group {
      margin-bottom: 20px;
    }
    .form-group label {
      display: block;
      font-weight: bold;
      margin-bottom: 8px;
      color: var(--amaranto, #6b1d1d);
    }
    .form-group input[type="text"],
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ccc;
      border-radius: 4px;
      font-family: inherit;
      font-size: 1rem;
      box-sizing: border-box;
    }
    .form-group textarea {
      height: 200px;
      resize: vertical;
    }
    .btn-salva {
      background-color: var(--amaranto, #6b1d1d);
      color: #fff;
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      font-size: 1rem;
      font-weight: bold;
      cursor: pointer;
      transition: background-color 0.2s;
    }
    .btn-salva:hover {
      background-color: #440f0f;
    }
    .btn-annulla {
      background-color: #666;
      color: #fff;
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      font-size: 1rem;
      font-weight: bold;
      text-decoration: none;
      margin-left: 10px;
      display: inline-block;
    }
    .btn-annulla:hover {
      background-color: #444;
    }
  </style>
</head>
<body>

  <?php include 'header.php'; ?>

  <div class="container">
    <div class="form-container">
      <h2>Modifica Comunicato Ufficiale (N. <?php echo htmlspecialchars($idDaModificare); ?>)</h2>
      <form action="modifica_comunicato.php?id=<?php echo htmlspecialchars($idDaModificare); ?>" method="POST" enctype="multipart/form-data">
        <?= csrfCampo() ?>
        
        <div class="form-group">
          <label for="titolo">Titolo del Comunicato:</label>
          <input type="text" id="titolo" name="titolo" value="<?php echo htmlspecialchars($titoloAttuale, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>

        <div class="form-group">
          <label for="estratto">Estratto (Breve riassunto per la lista):</label>
          <input type="text" id="estratto" name="estratto" value="<?php echo htmlspecialchars($estrattoAttuale, ENT_QUOTES, 'UTF-8'); ?>" required>
        </div>

        <div class="form-group">
          <label for="testo">Testo (Ogni riga andrà a capo in automatico):</label>
          <textarea id="testo" name="testo" required><?php echo "\n" . htmlspecialchars($testoGrezzoAttuale, ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <?php campoImmaginiComunicato($immaginiAttuali); ?>

        <div>
          <button type="submit" class="btn-salva">Salva Modifiche</button>
          <a href="comunicato.php?id=<?php echo htmlspecialchars($idDaModificare); ?>" class="btn-annulla">Annulla</a>
        </div>

      </form>
    </div>
  </div>

  <script src="immagini-comunicato.js" defer></script>
</body>
</html>
