<?php

function csrfCampo(): string
{
    if (!isset($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return '<input type="hidden" name="csrf" value="' . htmlspecialchars($_SESSION['csrf'], ENT_QUOTES, 'UTF-8') . '">';
}

function verificaCsrf(): void
{
    $ricevuto = $_POST['csrf'] ?? null;
    $atteso = $_SESSION['csrf'] ?? null;
    if (!is_string($ricevuto) || !is_string($atteso) || !hash_equals($atteso, $ricevuto)) {
        http_response_code(403);
        exit('Richiesta non valida. Ricarica la pagina e riprova.');
    }
}
