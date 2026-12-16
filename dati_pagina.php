<?php
require_once __DIR__ . '/archivi.php';

function leggiDatiPagina(string $file): array
{
    $percorso = archivioSito($file);
    if (!is_file($percorso)) {
        return [];
    }

    $json = file_get_contents($percorso);
    $dati = $json === false ? null : json_decode($json, true);
    return is_array($dati) ? $dati : [];
}

function stampaDatiPagina(array $dati): void
{
    $json = json_encode($dati, JSON_HEX_TAG | JSON_INVALID_UTF8_SUBSTITUTE);
    echo '<script id="dati-pagina" type="application/json">' . $json . '</script>';
}

function stampaAnteprimaCondivisione(
    string $titolo,
    string $descrizione,
    string $pagina,
    ?string $copertina = null,
    string $tipo = 'website'
): void {
    $base = 'https://rasputeam.altervista.org/';
    $dimensioni = $copertina !== null && is_file(__DIR__ . '/' . $copertina)
        ? @getimagesize(__DIR__ . '/' . $copertina)
        : false;
    $immagine = $copertina;
    $testoImmagine = 'Copertina del comunicato';
    if ($dimensioni === false) {
        $immagine = 'img/stemma.jpg';
        $testoImmagine = 'Stemma del Raspu Team';
        $dimensioni = @getimagesize(__DIR__ . '/' . $immagine);
    }

    $tag = [
        'og:title' => $titolo,
        'og:description' => $descrizione,
        'og:type' => $tipo,
        'og:url' => $base . $pagina,
        'og:site_name' => 'Raspu Team',
        'og:locale' => 'it_IT',
        'og:image' => $base . $immagine,
        'og:image:secure_url' => $base . $immagine,
        'og:image:alt' => $testoImmagine,
    ];
    if ($dimensioni !== false) {
        $tag['og:image:type'] = $dimensioni['mime'];
        $tag['og:image:width'] = (string) $dimensioni[0];
        $tag['og:image:height'] = (string) $dimensioni[1];
    }
    foreach ($tag as $proprieta => $valore) {
        echo '<meta property="' . $proprieta . '" content="'
            . htmlspecialchars($valore, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">' . "\n";
    }
}

function urlDopoAggiornamento(string $url): string
{
    $separatore = strpos($url, '?') === false ? '?' : '&';
    return $url . $separatore . 'aggiornato=' . bin2hex(random_bytes(8));
}
