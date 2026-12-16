<?php

// Il controller fornisce lo stato precedente all'operazione anche in fase di correzione.
function formMercato(array $stato, array $op, array $avversarie): void
{
    $tipo = $op['tipo'];
    $asta = $tipo === 'asta';
    $scambio = $tipo === 'scambio';
    $reparti = ['P' => 'Portieri', 'D' => 'Difensori', 'C' => 'Centrocampisti', 'A' => 'Attaccanti'];
    ?>
    <script type="application/json" id="dati-mercato"><?= json_encode(
        ['stato' => ['giocatori' => $stato['giocatori'], 'saldo' => $stato['saldo']], 'operazione' => $op],
        JSON_HEX_TAG | JSON_THROW_ON_ERROR
    ) ?></script>
    <input type="hidden" name="operazione">
    <noscript>Per gestire la rosa abilita JavaScript nel browser.</noscript>
    <?php if ($scambio): ?>
      <div class="coppia squadre">
        <div>Raspu Team cede</div>
        <label>
          <select id="avversaria" aria-label="Squadra avversaria" required>
            <option value="">Scegli squadra</option>
            <?php foreach ($avversarie as $squadra): ?>
              <option><?= hMercato($squadra) ?></option>
            <?php endforeach; ?>
          </select>
          <span>cede</span>
        </label>
      </div>
    <?php elseif ($asta): ?>
      <label class="nome-sessione">Nome della sessione
        <input id="sessione" placeholder="Es. Sessione di Riparazione (Febbraio)" maxlength="100" required>
      </label>
      <h3>1. Svincoli e crediti aggiuntivi</h3>
      <div class="impostazioni">
        <span>Saldo precedente · <?= (int) $stato['saldo'] ?> cr</span>
        <label>Crediti aggiuntivi
          <input id="bonus" type="number" min="0" max="999999" placeholder="0">
        </label>
      </div>
    <?php else: ?>
      <div class="impostazioni">
        <label>Saldo crediti corrente
          <input id="saldo" type="number" min="0" max="999999" required>
        </label>
        <small>Correggere un prezzo lascia invariato il saldo.</small>
      </div>
    <?php endif; ?>

    <?php if (!$scambio): ?>
      <?php foreach ($reparti as $ruolo => $titolo): ?>
        <section class="reparto">
          <h4><?= $titolo ?></h4>
          <?php foreach ($stato['giocatori'] as $i => $g): ?>
            <?php if ($g['ruolo'] !== $ruolo) continue; ?>
            <?php if ($asta): ?>
              <div class="svincolo" data-indice="<?= (int) $i ?>">
                <label>
                  <input type="checkbox" class="selezione">
                  <span><?= hMercato($g['nome']) ?> <small>· <?= hMercato($g['club']) ?></small> (<?= (int) $g['costo'] ?>)</span>
                </label>
                <label><input type="checkbox" class="stella" disabled> Fuori Serie A *</label>
                <output>—</output>
              </div>
            <?php else: ?>
              <div class="correzione" data-indice="<?= (int) $i ?>"></div>
            <?php endif; ?>
          <?php endforeach; ?>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($asta): ?>
      <dl class="riepilogo" aria-live="polite">
        <dt>Totale svincoli</dt><dd id="rimborsi"></dd>
        <dt>Crediti aggiuntivi</dt><dd id="aggiuntivi"></dd>
        <dt>Totale entrate</dt><dd id="entrate"></dd>
        <dt>Saldo precedente</dt><dd><?= (int) $stato['saldo'] ?> cr</dd>
        <dt class="totale">Budget disponibile</dt><dd class="totale" id="budget"></dd>
      </dl>
      <h3>2. Acquisti</h3>
    <?php endif; ?>

    <template id="modello-mercato">
      <div class="riga-mercato<?= $scambio ? ' coppia' : '' ?>">
        <?php if ($scambio): ?>
          <label class="ceduto">
            <span>Giocatore ceduto</span>
            <select aria-label="Giocatore ceduto">
              <option value="">Scegli giocatore</option>
              <?php foreach ($stato['giocatori'] as $g): ?>
                <option value="<?= hMercato($g['id']) ?>">
                  <?= hMercato($g['ruolo'] . ' · ' . $g['nome'] . ' · ' . $g['club']) ?> (<?= (int) $g['costo'] ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </label>
        <?php endif; ?>
        <div class="campi-giocatore">
          <label><?= $scambio ? 'Giocatore ricevuto' : 'Giocatore' ?>
            <input class="nome" placeholder="Nome" maxlength="80">
          </label>
          <?php if ($asta): ?>
            <label>Ruolo
              <select class="ruolo">
                <option value="">—</option>
                <?php foreach ($reparti as $ruolo => $titolo): ?>
                  <option><?= $ruolo ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          <?php elseif ($scambio): ?>
            <label>Ruolo<output class="ruolo"></output></label>
          <?php endif; ?>
          <label>Squadra<input class="club" placeholder="Serie A" maxlength="80"></label>
          <label>Costo<input class="costo" type="number" min="1" max="999999" placeholder="Cr"></label>
          <?php if ($asta || $scambio): ?>
            <button type="button" class="rimuovi secondario" aria-label="Rimuovi riga" title="Rimuovi riga">×</button>
          <?php endif; ?>
        </div>
      </div>
    </template>
    <?php if ($asta || $scambio): ?>
      <div id="righe-mercato"></div>
      <?php if ($scambio): ?>
        <div class="coppia conguaglio">
          <label>Crediti ceduti <input id="ceduti" type="number" min="0" max="999999" placeholder="0"></label>
          <label>Crediti ricevuti <input id="ricevuti" type="number" min="0" max="999999" placeholder="0"></label>
        </div>
      <?php else: ?>
        <button type="button" class="secondario" id="aggiungi">+ Aggiungi acquisto</button>
        <h3>3. Riepilogo</h3>
        <div id="composizione"></div>
      <?php endif; ?>
      <?php if ($asta): ?>
        <dl class="bilancio-asta" aria-live="polite">
          <div><dt>Svincoli</dt><dd id="somma-svincoli"></dd></div>
          <div><dt>Entrate</dt><dd id="somma-entrate"></dd></div>
          <div><dt>Budget</dt><dd id="disponibile"></dd></div>
          <div><dt>Acquisti</dt><dd id="spesa"></dd></div>
          <div><dt>Residui</dt><dd id="residui"></dd></div>
        </dl>
      <?php else: ?>
        <dl class="riepilogo" aria-live="polite">
          <dt>Saldo precedente</dt><dd><?= (int) $stato['saldo'] ?> cr</dd>
          <dt>Conguaglio</dt><dd id="conguaglio"></dd>
          <dt class="totale">Crediti residui finali</dt><dd class="totale" id="residui"></dd>
        </dl>
      <?php endif; ?>
    <?php endif; ?>
    <div class="azioni">
      <button type="submit" disabled>Anteprima</button>
      <a class="pulsante secondario" href="rosa_2026-27.php">Annulla</a>
    </div>
    <?php
}
