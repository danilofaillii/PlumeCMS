<?php
/**
 * 3.2.0: il modulo di una versione programmata (admin/palinsesto.php): $modulo 'crea' (Nuova versione) o 'aggiorna' (la scheda).
 * Usa $f (i valori), $campo, $err, $aria (gli errori per campo), $scheda, $tutte, $pagineScelta, $titoli dalla pagina che lo include.
 */
if (!isset($modulo, $f)) return;
$_pm_giorni = PALINSESTO_GIORNI;
$_pm_fasce = max(1, count($f['fascia_da']));
?>
<form method="post" class="pal-modulo" id="pal-modulo-<?= $modulo ?>" autocomplete="off" novalidate>
  <?= csrf_field() ?>
  <input type="hidden" name="azione" value="<?= $modulo ?>">
  <?php if ($modulo === 'aggiorna'): ?><input type="hidden" name="id" value="<?= (int)$scheda['id'] ?>"><?php endif; ?>
  <div class="pal-campi">
    <?php if ($modulo === 'crea'): ?>
    <div class="form-group<?= $campo('pagina') ?>"><label for="pal-pagina">Pagina</label><select name="pagina" id="pal-pagina" required<?= $aria('pagina') ?>><option value="">Scegli la pagina</option><?php foreach ($pagineScelta as $_pm_id => $_pm_t): ?><option value="<?= (int)$_pm_id ?>" <?= (int)$f['pagina'] === (int)$_pm_id ? 'selected' : '' ?>><?= h($_pm_t) ?></option><?php endforeach; ?></select><?= $err('pagina') ?><div class="hint">Le pagine pubblicate fatte con l'editor visuale.</div></div>
    <?php endif; ?>
    <div class="form-group<?= $campo('nome') ?>"><label for="pal-nome-<?= $modulo ?>">Nome della versione</label><input type="text" name="nome" id="pal-nome-<?= $modulo ?>" value="<?= h($f['nome']) ?>" maxlength="120" placeholder="per esempio: Serata del 14" required<?= $aria('nome') ?>><?= $err('nome') ?><div class="hint">Lo vedi solo tu, nel palinsesto e nell'editor.</div></div>
    <?php if ($modulo === 'crea'): ?>
    <div class="form-group<?= $campo('parti') ?>"><label for="pal-parti">Parti da</label><select name="parti" id="pal-parti"<?= $aria('parti') ?>><option value="pagina">La pagina pubblicata di adesso</option><?php foreach ($tutte as $_pm_v): ?><option value="v<?= (int)$_pm_v['id'] ?>" data-pagina="<?= (int)$_pm_v['contenuto_id'] ?>" <?= $f['parti'] === 'v' . $_pm_v['id'] ? 'selected' : '' ?>><?= h('La versione «' . $_pm_v['nome'] . '» (' . ($titoli[$_pm_v['contenuto_id']]['titolo'] ?? '') . ')') ?></option><?php endforeach; ?></select><?= $err('parti') ?><div class="hint">La versione nasce come copia di questa. Un'altra versione vale solo se è della stessa pagina.</div></div>
    <?php endif; ?>
    <div class="pal-fascia-titolo">Quando esce</div>
    <div class="form-group<?= $campo('dal') ?>"><label for="pal-dal-<?= $modulo ?>">Dal giorno</label><div class="pal-data"><input type="date" name="dal_giorno" id="pal-dal-<?= $modulo ?>" value="<?= h($f['dal_giorno']) ?>" required<?= $aria('dal') ?>><input type="time" name="dal_ora" id="pal-dal-ora-<?= $modulo ?>" value="<?= h($f['dal_ora']) ?>" aria-label="Dalle ore"></div><?= $err('dal') ?></div>
    <div class="form-group<?= $campo('al') ?>"><label for="pal-al-<?= $modulo ?>">Al giorno (facoltativo)</label><div class="pal-data"><input type="date" name="al_giorno" id="pal-al-<?= $modulo ?>" value="<?= h($f['al_giorno']) ?>"<?= $aria('al') ?>><input type="time" name="al_ora" id="pal-al-ora-<?= $modulo ?>" value="<?= h($f['al_ora']) ?>" aria-label="Fino alle ore"></div><?= $err('al') ?><div class="hint">Vuoto: senza fine. La fine è il momento in cui torna la pagina di sempre (per tutto il 14 scrivi il 15 alle 00:00).</div></div>
    <div class="form-group pal-largo"><label class="pal-interruttore"><input type="checkbox" name="solo_ore" value="1" id="pal-solo-ore-<?= $modulo ?>" data-pal-solo-ore <?= $f['solo_ore'] ? 'checked' : '' ?>> <span>Solo in certi giorni e ore</span></label><div class="hint">Spento: la versione vale tutto il tempo fra le due date. Acceso: solo nei giorni e nelle fasce che scegli (per esempio la domenica dalle 11 alle 15).</div></div>
    <fieldset class="form-group pal-largo pal-ore-campi<?= $campo('giorni') ?>" data-pal-ore-campi<?= $f['solo_ore'] ? '' : ' hidden' ?>>
      <legend>Giorni della settimana</legend>
      <div class="pal-giorni"><?php foreach ($_pm_giorni as $_pm_n => $_pm_g): ?><label><input type="checkbox" name="giorni[]" value="<?= $_pm_n ?>" <?= in_array($_pm_n, $f['giorni'], true) ? 'checked' : '' ?>><span><?= $_pm_g ?></span></label><?php endforeach; ?></div>
      <?= $err('giorni') ?>
    </fieldset>
    <fieldset class="form-group pal-largo pal-ore-campi<?= $campo('fasce') ?>" data-pal-ore-campi<?= $f['solo_ore'] ? '' : ' hidden' ?>>
      <legend>Fasce orarie (fino a <?= PALINSESTO_MAX_FASCE ?>; nessuna: tutto il giorno)</legend>
      <?php for ($_pm_i = 0; $_pm_i < PALINSESTO_MAX_FASCE; $_pm_i++): ?>
      <div class="pal-fascia" data-pal-fascia<?= $_pm_i >= $_pm_fasce ? ' data-vuota="1"' : '' ?>><label>dalle <input type="time" name="fascia_da[]" value="<?= h((string)($f['fascia_da'][$_pm_i] ?? '')) ?>"></label><label>alle <input type="time" name="fascia_a[]" value="<?= h((string)($f['fascia_a'][$_pm_i] ?? '')) ?>"></label></div>
      <?php endfor; ?>
      <?= $err('fasce') ?>
      <div class="hint">Le ore sono quelle del sito. Una fascia non passa la mezzanotte: per 22-02 usa due fasce (22:00-24:00 e 00:00-02:00).</div>
    </fieldset>
    <div class="form-group"><label for="pal-stato-<?= $modulo ?>">Stato</label><select name="stato" id="pal-stato-<?= $modulo ?>"><option value="programmata" <?= $f['stato'] !== 'bozza' ? 'selected' : '' ?>>Programmata: esce alle date scelte</option><option value="bozza" <?= $f['stato'] === 'bozza' ? 'selected' : '' ?>>Bozza: non esce mai</option></select></div>
  </div>
  <div class="pal-azioni"><button class="btn btn-primary" type="submit"><?= $modulo === 'crea' ? 'Prepara la versione' : 'Salva date e ore' ?></button><?php if ($modulo === 'crea'): ?><a class="btn btn-secondary" href="palinsesto.php">Annulla</a><?php endif; ?></div>
</form>
<?php unset($_pm_giorni, $_pm_fasce, $_pm_id, $_pm_t, $_pm_v, $_pm_n, $_pm_g, $_pm_i); ?>
