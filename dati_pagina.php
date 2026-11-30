<?php

function leggiDatiPagina(string $file): array
{
    $percorso = __DIR__ . '/' . $file;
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

function urlDopoAggiornamento(string $url): string
{
    $separatore = strpos($url, '?') === false ? '?' : '&';
    return $url . $separatore . 'aggiornato=' . bin2hex(random_bytes(8));
}
