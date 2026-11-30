<?php
/**
 * CRM > Aziende: elenco con la ricerca, "Nuova azienda" e la scheda (?id=) con i dati, le persone, le trattative, i compiti
 * e le note. Il commerciale vede le sue aziende (e quelle di nessuno, se l'amministratore lo permette).
 */
require_once __DIR__ . '/admin-comune.php';
$id = crm_id_da('id');
$base = crm_url('aziende');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $ancora = '';
    try {
        if ($azione === 'salva') {
            if ($id && !crm_azienda($id)) crm_non_trovato('Questa azienda');
            $id = crm_azienda_salva($id, $_POST);
            flash('success', 'Azienda salvata.');
        } else {
            if (!crm_azienda($id)) crm_non_trovato('Questa azienda');
            if ($azione === 'nota') { crm_nota_aggiungi(['azienda_id' => $id], 'nota', $_POST['testo'] ?? ''); flash('success', 'Nota salvata.'); $ancora = 'crm-note'; }
            elseif ($azione === 'trattativa') { crm_trattativa_salva(0, ['azienda_id' => $id] + $_POST); flash('success', 'Trattativa creata.'); $ancora = 'crm-trattative'; }
            elseif ($azione === 'persona') {
                $p = crm_intero($_POST['contatto_id'] ?? 0);
                if (!crm_persona($p)) throw new InvalidArgumentException('scegli una persona fra i tuoi contatti.');
                crm_persona_riga($p);
                db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET azienda_id = ?, aggiornato = NOW() WHERE contatto_id = ?')->execute([$id, $p]);
                flash('success', 'Persona collegata all\'azienda.'); $ancora = 'crm-persone';
            } else throw new InvalidArgumentException('azione sconosciuta.');
        }
    } catch (InvalidArgumentException $e) {
        flash('error', 'Non fatto: ' . $e->getMessage());
        if (!$id) crm_torna(crm_url('aziende', ['nuovo' => 1]));
    }
    crm_torna($id ? crm_url('aziende', ['id' => $id]) : $base, $ancora);
}

$adminTitle = 'CRM, aziende';
$campi = function (array $a): string {
    $v = fn($k) => h(crm_vedi($a[$k] ?? ''));
    return '<div class="crm-campi">'
        . '<div class="form-group"><label for="crm-an">Nome</label><input type="text" id="crm-an" name="nome" required maxlength="190" value="' . $v('nome') . '" placeholder="per esempio: Ristorante Da Mario"></div>'
        . '<div class="form-group"><label for="crm-ap">Partita IVA (facoltativa)</label><input type="text" id="crm-ap" name="piva" maxlength="20" value="' . $v('piva') . '"></div>'
        . '<div class="form-group"><label for="crm-as">Sito</label><input type="text" id="crm-as" name="sito" maxlength="255" inputmode="url" value="' . $v('sito') . '" placeholder="per esempio: https://esempio.it"></div>'
        . '<div class="form-group"><label for="crm-at">Telefono</label><input type="tel" id="crm-at" name="telefono" maxlength="40" value="' . $v('telefono') . '"></div>'
        . '<div class="form-group crm-largo"><label for="crm-ai">Indirizzo</label><input type="text" id="crm-ai" name="indirizzo" maxlength="255" value="' . $v('indirizzo') . '"></div>'
        . '<div class="form-group crm-largo"><label for="crm-ano">Note</label><textarea id="crm-ano" name="note" rows="3" maxlength="5000">' . $v('note') . '</textarea></div>'
        . crm_campo_commerciale((int)($a['commerciale_id'] ?? 0), 'crm-acomm') . '</div>';
};

if (!empty($_GET['nuovo'])) {
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('aziende'); ?>
<form method="post" action="<?= h($base) ?>" class="form-card crm-modulo" id="crm-nuova-azienda"><h3>Nuova azienda</h3><?= csrf_field() ?><input type="hidden" name="azione" value="salva">
<?= $campi([]) ?><p><button type="submit" class="btn btn-primary">Crea l'azienda</button> <a class="btn btn-secondary" href="<?= h($base) ?>">Annulla</a></p></form>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

if ($id) {
    $a = crm_azienda($id);
    if (!$a) crm_non_trovato('Questa azienda');
    $persone = crm_azienda_persone($id);
    $tratt = crm_trattative_di('azienda_id', $id);
    $compiti = crm_compiti(['azienda' => $id]);
    $note = crm_note_di('azienda_id', $id);
    $adminTitle = 'CRM, ' . crm_vedi($a['nome']);
    require CMS_ADMIN . '/includes/admin-header.php';
    crm_testa('aziende'); ?>
<p class="crm-briciole"><a href="<?= h($base) ?>">&larr; Tutte le aziende</a></p>
<section class="form-card" id="crm-azienda"><h3><?= h(crm_vedi($a['nome'])) ?></h3>
  <p class="crm-testata"><?= $a['sito'] !== '' ? '<a href="' . h($a['sito']) . '" target="_blank" rel="noopener noreferrer">' . h($a['sito']) . '</a>' : '' ?><?= $a['telefono'] !== '' ? ' &middot; <a href="tel:' . h(preg_replace('/[^0-9+]/', '', crm_vedi($a['telefono']))) . '">' . h(crm_vedi($a['telefono'])) . '</a>' : '' ?><?= $a['piva'] !== '' ? ' &middot; P. IVA ' . h($a['piva']) : '' ?></p>
  <?= $a['indirizzo'] !== '' ? '<p>' . h(crm_vedi($a['indirizzo'])) . '</p>' : '' ?>
  <p>Commerciale: <b><?= h(crm_nome_commerciale((int)$a['commerciale_id'])) ?></b></p>
  <details class="crm-modifica"><summary>Modifica i dati</summary><form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="salva"><?= $campi($a) ?><button type="submit" class="btn btn-primary btn-sm">Salva l'azienda</button></form></details>
</section>
<section class="form-card" id="crm-persone"><h3>Persone</h3>
  <?php if (!$persone): ?><p class="empty-state">Nessuna persona collegata: collegane una qui sotto, o scegli l'azienda nella scheda del contatto.</p><?php else: ?>
  <ul class="crm-lista-semplice"><?php foreach ($persone as $p): ?><li><a href="<?= h(crm_url('contatti', ['id' => (int)$p['id']])) ?>"><?= h(crm_nome_persona($p)) ?></a> <span class="crm-muto"><?= h(crm_vedi($p['ruolo'])) ?> <?= h($p['email']) ?></span></li><?php endforeach; ?></ul><?php endif; ?>
  <form method="post" class="crm-riga-form"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><label for="crm-collega">Collega un contatto (gli ultimi 50 aggiornati)</label>
  <?php $tutti = crm_persone_elenco(['ordine' => '', 'pagina' => 1])['righe']; ?>
  <select id="crm-collega" name="contatto_id"><?php foreach ($tutti as $p): ?><option value="<?= (int)$p['id'] ?>"><?= h(crm_nome_persona($p)) ?> (<?= h($p['email']) ?>)</option><?php endforeach; ?></select>
  <button class="btn btn-secondary btn-sm" name="azione" value="persona">Collega</button></form>
</section>
<section class="form-card" id="crm-trattative"><h3>Trattative</h3>
  <?php if (!$tratt): ?><p class="empty-state">Nessuna trattativa con questa azienda.</p><?php else: ?>
  <ul class="crm-lista-semplice"><?php foreach ($tratt as $t): ?><li><a href="<?= h(crm_url('trattative', ['id' => (int)$t['id']])) ?>"><?= h(crm_vedi($t['titolo'])) ?></a> <span class="crm-fase-etichetta"><?= h(crm_fase_nome((int)$t['fase_id'])) ?></span><?= $t['valore'] !== null ? ' <span class="crm-muto">' . h(crm_euro_testo($t['valore'])) . '</span>' : '' ?></li><?php endforeach; ?></ul><?php endif; ?>
  <details><summary>Nuova trattativa</summary><form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="azione" value="trattativa">
    <div class="crm-campi"><div class="form-group"><label for="crm-tt">Titolo</label><input type="text" id="crm-tt" name="titolo" required maxlength="190"></div>
    <div class="form-group"><label for="crm-tv">Valore in euro (facoltativo)</label><input type="text" id="crm-tv" name="valore" inputmode="decimal"></div>
    <div class="form-group"><label for="crm-tc">Chiusura prevista</label><input type="date" id="crm-tc" name="chiusura"></div><?= crm_campo_commerciale((int)$a['commerciale_id'], 'crm-tcomm') ?></div>
    <button type="submit" class="btn btn-primary btn-sm">Crea la trattativa</button></form></details>
</section>
<section class="form-card" id="crm-acompiti"><h3>Compiti aperti</h3>
  <?php if (!$compiti): ?><p class="empty-state">Nessun compito aperto con questa azienda.</p><?php else: ?><ul class="crm-compiti"><?php foreach ($compiti as $k) echo crm_riga_compito($k, crm_url('aziende', ['id' => $id])); ?></ul><?php endif; ?>
</section>
<section class="form-card" id="crm-note"><h3>Note</h3>
  <form method="post" class="crm-modulo"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><div class="form-group"><label for="crm-nota">Nota</label><textarea id="crm-nota" name="testo" rows="2" maxlength="5000"></textarea></div><button type="submit" class="btn btn-secondary btn-sm" name="azione" value="nota">Salva la nota</button></form>
  <?php if ($note): ?><ol class="crm-cron"><?php foreach ($note as $n): ?><li><time><?= h(date('d/m/Y H:i', strtotime((string)$n['creato']))) ?></time> <span class="crm-cron-testo"><?= h(crm_vedi($n['testo'])) ?></span> <span class="crm-muto"><?= h((string)($n['display_name'] ?: $n['username'])) ?></span></li><?php endforeach; ?></ol><?php endif; ?>
</section>
<?php require CMS_ADMIN . '/includes/admin-footer.php'; return;
}

$cerca = is_string($_GET['cerca'] ?? null) ? $_GET['cerca'] : '';
$el = crm_aziende_elenco($cerca, crm_intero($_GET['pagina'] ?? 1));
require CMS_ADMIN . '/includes/admin-header.php';
crm_testa('aziende'); ?>
<div class="crm-testa-elenco"><form method="get" class="crm-riga-form" role="search"><input type="hidden" name="a" value="crm"><input type="hidden" name="p" value="aziende"><label for="crm-acerca">Cerca un'azienda</label><input type="search" id="crm-acerca" name="cerca" value="<?= h($cerca) ?>" placeholder="nome, partita IVA, sito"><button class="btn btn-secondary btn-sm">Cerca</button></form><a class="btn btn-primary" href="<?= h(crm_url('aziende', ['nuovo' => 1])) ?>">+ Nuova azienda</a></div>
<?php if (!$el['righe']): ?><p class="empty-state"><?= trim($cerca) !== '' ? 'Nessuna azienda con "' . h($cerca) . '": prova una parola più corta.' : 'Ancora nessuna azienda: crea la prima con "Nuova azienda".' ?></p>
<?php else: ?><div class="admin-table-wrap"><table class="crm-tabella"><thead><tr><th>Azienda</th><th>Persone</th><th>Trattative aperte</th><th>Telefono</th></tr></thead><tbody>
<?php foreach ($el['righe'] as $a): ?><tr><td><a href="<?= h(crm_url('aziende', ['id' => (int)$a['id']])) ?>"><b><?= h(crm_vedi($a['nome'])) ?></b></a></td><td><?= (int)$a['persone'] ?></td><td><?= (int)$a['aperte'] ?></td><td><?= h(crm_vedi($a['telefono'])) ?></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
