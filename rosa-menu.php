<?php if (isset($_SESSION['user'])): ?>
  <details class="rosa-menu">
    <summary aria-label="Gestione rosa e mercato"><span aria-hidden="true">+</span></summary>
    <div>
      <a href="admin_mercato.php?tipo=modifica"><span aria-hidden="true">✏️</span> Modifica rosa</a>
      <a href="admin_mercato.php?tipo=asta"><span aria-hidden="true">🔨</span> Nuova asta di riparazione</a>
      <a href="admin_mercato.php?tipo=scambio"><span aria-hidden="true">🔄</span> Nuovo scambio</a>
    </div>
  </details>
  <script src="rosa-menu.js?v=<?= filemtime(__DIR__ . '/rosa-menu.js') ?>" defer></script>
<?php endif; ?>
