<?php
/**
 * Pannello, Licenze vendute > dettaglio di una licenza (addon licenze-vendita). Dati, stato, licenza firmata da copiare, pagamenti,
 * storia. Azioni: sospendi e riattiva, revoca, regala un mese, sposta su un altro dominio, rinnovo automatico acceso o annullato,
 * firma di nuovo. Ogni azione firma una licenza nuova: il sito la prende al suo prossimo controllo (o con "Controlla adesso").
 */
require_once __DIR__ . '/lv.php';
lv_schema();
$id = (int)($_GET['id'] ?? 0);
$qui = 'addon-pagina.php?a=licenze-vendita&p=licenza&id=' . $id;
$l = lv_licenza($id);
if (!$l) { http_response_code(404); exit('Licenza non trovata.'); }
$admin = (string)($_SESSION['admin_username'] ?? '');
$adminId = (int)($_SESSION['admin_user_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $az = (string)($_POST['azione'] ?? '');
    $up = fn(array $c) => db()->prepare('UPDATE ' . tbl('lv_licenze') . ' SET ' . implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($c))) . ' WHERE id = ?')->execute(array_merge(array_values($c), [$id]));
    try {
        $msg = '';
        switch ($az) {
            case 'sospendi':
                $up(['stato' => 'sospesa']);
                lv_storia($id, 'Sospesa da ' . $admin . '.');
                lv_emetti($id, 'sospensione');
                $msg = 'Licenza sospesa: al prossimo controllo il sito ferma i blocchi a pagamento. Il rinnovo automatico è fermo finché non la riattivi.';
                break;
            case 'riattiva':
                $up(['stato' => 'attiva']);
                lv_storia($id, 'Riattivata da ' . $admin . '.');
                lv_emetti($id, 'riattivazione');
                $msg = 'Licenza riattivata: il sito la riprende al prossimo controllo.';
                break;
            case 'revoca':
                $up(['stato' => 'revocata', 'rinnovo' => 0]);
                lv_storia($id, 'Revocata da ' . $admin . '.');
                lv_emetti($id, 'revoca');
                $msg = 'Licenza revocata: il sito ferma i blocchi al prossimo controllo e non si addebita più niente.';
                break;
            case 'regala':
                $da = max((string)$l['scade'], date('Y-m-d'));
                $nuova = lv_dopo($da, 'mensile');
                $up(['scade' => $nuova, 'tentativi' => 0, 'prossimo_tentativo' => null, 'promemoria_per' => null, 'scaduta_avvisata' => null]);
                lv_storia($id, 'Un mese regalato da ' . $admin . ': ora scade il ' . date('d/m/Y', strtotime($nuova)) . '.');
                lv_emetti($id, 'mese regalato');
                $msg = 'Un mese regalato: la licenza ora scade il ' . date('d/m/Y', strtotime($nuova)) . '. Il prossimo rinnovo si addebita a quella data.';
                break;
            case 'rinnovo':
                $acceso = !empty($_POST['acceso']);
                $up(['rinnovo' => $acceso ? 1 : 0]);
                lv_storia($id, 'Rinnovo automatico ' . ($acceso ? 'riacceso' : 'annullato') . ' da ' . $admin . '.');
                $msg = $acceso ? 'Rinnovo automatico acceso.' : 'Rinnovo automatico annullato: la licenza resta valida fino alla scadenza.';
                break;
            case 'firma':
                lv_emetti($id, 'firmata di nuovo da ' . $admin);
                $msg = 'Licenza firmata di nuovo.';
                break;
            case 'sposta':
                if (($l['tipo'] ?? 'sito') === 'hubble') throw new RuntimeException('Una licenza dell\'account Hubble non si sposta su un dominio.');
                $nuovo = lv_dominio(is_string($_POST['dominio'] ?? null) ? $_POST['dominio'] : '');
                if ($nuovo === '') throw new RuntimeException('Scrivi il dominio nuovo, per esempio esempio.it.');
                if ($nuovo === $l['dominio']) throw new RuntimeException('Il dominio nuovo è uguale a quello di adesso.');
                if (lv_licenza_dominio($nuovo)) throw new RuntimeException('Il dominio ' . $nuovo . ' ha già una sua licenza nel registro.');
                // Per il dominio vecchio una revoca firmata (blocchi vuoti), che il sito vecchio riceve al suo prossimo controllo.
                $t = time();
                if ($l['emessa'] && strtotime((string)$l['emessa']) >= $t) $t = strtotime((string)$l['emessa']) + 1;
                $vecchia = lv_firma(['v' => 1, 'id' => (string)$l['codice'], 'dominio' => (string)$l['dominio'], 'blocchi' => [], 'commerciali_extra' => 0,
                    'emessa' => date('Y-m-d H:i:s', $t), 'scade' => (string)$l['scade'], 'tolleranza_giorni' => LV_TOLLERANZA, 'stato' => 'revocata']);
                $up(['dominio_vecchio' => (string)$l['dominio'], 'licenza_vecchia' => $vecchia, 'dominio' => $nuovo, 'installazione_id' => null, 'ultimo_contatto' => null, 'versione' => '', 'codice_modificato' => 0, 'emessa' => date('Y-m-d H:i:s', $t)]);
                lv_storia($id, 'Spostata da ' . $l['dominio'] . ' a ' . $nuovo . ' da ' . $admin . '.');
                lv_emetti($id, 'spostata su ' . $nuovo);
                $msg = 'Licenza spostata su ' . $nuovo . '. Il sito nuovo la prende con "Controlla adesso"; il sito vecchio (' . $l['dominio'] . ') ferma i blocchi al suo prossimo controllo.';
                break;
            default:
                throw new RuntimeException('Azione sconosciuta.');
        }
        if (function_exists('sicurezza_log')) { try { sicurezza_log('licenze', $admin, $adminId, 'licenza ' . $l['codice'] . ' (' . $l['dominio'] . '): ' . $az); } catch (Throwable $e) {} }
        flash('success', $msg);
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    }
    header('Location: ' . $qui);
    exit;
}

$st = lv_stato($l);
$pag = db()->prepare('SELECT * FROM ' . tbl('lv_pagamenti') . ' WHERE licenza_id = ? ORDER BY quando DESC LIMIT 100');
$pag->execute([$id]);
$pagamenti = $pag->fetchAll();
$storia = json_decode((string)$l['storia'], true) ?: [];
$hubble = ($l['tipo'] ?? 'sito') === 'hubble';
$omaggio = (int)$l['omaggio'] === 1;
$adminTitle = 'Licenza ' . ($hubble ? 'Hubble ' . $l['account'] : $l['dominio']);
// 2.71.0: "Cambia l'omaggio" apre il modulo dell'omaggio già compilato con i valori di adesso.
$cambiaOmaggio = 'addon-pagina.php?a=licenze-vendita&p=omaggio' . ($hubble ? '&tipo=hubble&account=' . rawurlencode((string)$l['account']) : '&dominio=' . rawurlencode((string)$l['dominio']))
    . implode('', array_map(fn($b) => '&blocchi[]=' . rawurlencode($b), array_filter(explode(',', (string)$l['blocchi']))));
$daiProva = 'addon-pagina.php?a=licenze-vendita&p=prova' . ($hubble ? '&tipo=hubble&account=' . rawurlencode((string)$l['account']) : '&dominio=' . rawurlencode((string)$l['dominio']));
require CMS_ADMIN . '/includes/admin-header.php';
$d = fn($x) => $x ? date('d/m/Y', strtotime((string)$x)) : '-';
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<script src="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.js?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.js')) ?>" defer></script>
<p><a href="addon-pagina.php?a=licenze-vendita&amp;p=registro">&larr; Torna al registro</a></p>
<div class="sc-scatola"><h3>La licenza</h3><div class="sc-corpo">
  <p><span class="lv-stato lv-s-<?= h($st[0]) ?>" id="lv-stato"><?= h($st[1]) ?></span></p>
  <dl class="lv-dati">
    <?php if ($hubble): ?>
    <dt>Tipo</dt><dd id="lv-tipo">Licenza dell'account Hubble</dd>
    <dt>Account Hubble</dt><dd><?= h($l['account']) ?> <small>(console <?= h($l['console']) ?>)</small></dd>
    <?php else: ?>
    <dt>Tipo</dt><dd id="lv-tipo">Licenza di un sito</dd>
    <dt>Sito</dt><dd><?= h($l['dominio']) ?><?= $l['dominio_vecchio'] ? ' <small>(prima ' . h($l['dominio_vecchio']) . ')</small>' : '' ?></dd>
    <?php endif; ?>
    <dt>Codice</dt><dd><?= h($l['codice']) ?></dd>
    <dt>Blocchi</dt><dd id="lv-blocchi"><?= h(lv_blocchi_riga($l)) ?></dd>
    <?php if ($omaggio): ?><dt>Omaggio</dt><dd id="lv-omaggio"><?= $l['scade'] >= LV_OMAGGIO_SEMPRE ? 'senza scadenza' : 'fino al ' . h($d($l['scade'])) ?><?= (string)$l['nota'] !== '' ? ', nota: ' . h($l['nota']) : '' ?></dd><?php endif; ?>
    <?php if (!$omaggio && !lv_solo_prova($l)): ?>
    <dt>Periodo e importo</dt><dd><?= $l['periodo'] === 'annuale' ? 'annuale' : 'mensile' ?>, <?= h(lv_euro((int)$l['imponibile_cent'])) ?> + IVA <?= h(lv_euro((int)$l['iva_cent'])) ?></dd>
    <dt>Scade</dt><dd><?= h($d($l['scade'])) ?> (tolleranza fino al <?= h($d(date('Y-m-d', strtotime($l['scade'] . ' +' . LV_TOLLERANZA . ' days')))) ?>)</dd>
    <?php endif; ?>
    <?php if (trim((string)$l['prova_blocchi']) !== ''): ?><dt>Prova</dt><dd id="lv-prova"><?= h(lv_blocchi_testo((string)$l['prova_blocchi'], 0, (int)$l['prova_siti_extra'])) ?>, fino al <?= h($d($l['prova_scade'])) ?><?= lv_prova_in_corso($l) ? '' : ' (finita)' ?></dd><?php endif; ?>
    <dt>Rinnovo automatico</dt><dd><?= (int)$l['rinnovo'] === 1 ? 'acceso' : 'annullato' ?><?= (int)$l['tentativi'] > 0 ? ', ' . (int)$l['tentativi'] . ' tentativi non riusciti' . ($l['prossimo_tentativo'] ? ', prossimo il ' . h($d($l['prossimo_tentativo'])) : '') : '' ?></dd>
    <dt>Carta</dt><dd><?= h($l['carta'] ?: (trim((string)$l['sumup_token']) !== '' ? 'salvata' : 'nessuna')) ?></dd>
    <dt>Ultimo contatto del sito</dt><dd><?= $l['ultimo_contatto'] ? h(date('d/m/Y H:i', strtotime((string)$l['ultimo_contatto']))) : 'mai' ?><?= $l['versione'] ? ', plumeCMS ' . h($l['versione']) : '' ?><?= (int)$l['codice_modificato'] === 1 ? ', <b>codice delle licenze modificato</b>' : '' ?></dd>
    <dt>Comprata il</dt><dd><?= h($d($l['creata'])) ?></dd>
  </dl>
</div></div>
<div class="sc-scatola"><h3>Dati per la fattura</h3><div class="sc-corpo">
  <dl class="lv-dati"><dt>Cliente</dt><dd><?= h($l['ragione']) ?></dd><dt>Partita IVA o codice fiscale</dt><dd><?= h($l['piva_cf']) ?></dd><dt>Indirizzo</dt><dd><?= h($l['indirizzo']) ?></dd>
  <dt>Codice destinatario o PEC</dt><dd><?= h($l['sdi_pec']) ?></dd><dt>Email</dt><dd><?= h($l['email']) ?></dd></dl>
</div></div>
<div class="sc-scatola"><h3>Azioni</h3><div class="sc-corpo lv-azioni">
<?php if ($l['stato'] === 'attiva'): ?>
  <form method="post" data-conferma="Sospendere la licenza di <?= h($l['dominio']) ?>? Il sito ferma i blocchi a pagamento al prossimo controllo e il rinnovo si ferma finché non la riattivi." data-conferma-ok="Sospendi"><?= csrf_field() ?><input type="hidden" name="azione" value="sospendi"><button class="btn btn-secondary" type="submit">Sospendi</button></form>
<?php else: ?>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="riattiva"><button class="btn btn-primary" type="submit">Riattiva</button></form>
<?php endif; ?>
<?php if ($l['stato'] !== 'revocata'): ?>
  <form method="post" data-conferma="Revocare la licenza di <?= h($l['dominio']) ?>? Il sito ferma i blocchi e non si addebita più niente." data-conferma-ok="Revoca la licenza" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="revoca"><button class="btn btn-danger" type="submit">Revoca</button></form>
<?php endif; ?>
  <form method="post" data-conferma="Regalare un mese a <?= h($l['dominio']) ?>? La scadenza va avanti di un mese." data-conferma-ok="Regala un mese"><?= csrf_field() ?><input type="hidden" name="azione" value="regala"><button class="btn btn-secondary" type="submit">Regala un mese</button></form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="rinnovo"><input type="hidden" name="acceso" value="<?= (int)$l['rinnovo'] === 1 ? '' : '1' ?>"><button class="btn btn-secondary" type="submit"><?= (int)$l['rinnovo'] === 1 ? 'Annulla il rinnovo automatico' : 'Riaccendi il rinnovo automatico' ?></button></form>
  <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="firma"><button class="btn btn-secondary" type="submit">Firma di nuovo</button></form>
<?php if ($omaggio): ?>
  <a class="btn btn-primary" id="lv-cambia-omaggio" href="<?= h($cambiaOmaggio) ?>">Cambia l'omaggio</a>
<?php else: ?>
  <a class="btn btn-secondary" href="<?= h($daiProva) ?>">Dai una prova</a> <a class="btn btn-secondary" href="<?= h($cambiaOmaggio) ?>">Trasforma in omaggio</a>
<?php endif; ?>
<?php if (!$hubble): ?>
  <form method="post" class="lv-sposta" data-conferma="Spostare la licenza su un altro dominio? Il sito vecchio ferma i blocchi al suo prossimo controllo." data-conferma-ok="Sposta"><?= csrf_field() ?><input type="hidden" name="azione" value="sposta">
    <label for="lv-dominio-nuovo">Sposta su un altro dominio</label><input id="lv-dominio-nuovo" name="dominio" type="text" placeholder="esempio.it" required><button class="btn btn-secondary" type="submit">Sposta</button></form>
<?php endif; ?>
</div></div>
<div class="sc-scatola"><h3>La licenza firmata</h3><div class="sc-corpo">
  <p class="hint">Il sito la prende da solo. Se serve, mandala al cliente: la incolla in Impostazioni &gt; Licenze.</p>
  <label class="sr-solo" for="lv-licenza-testo">Licenza firmata</label><textarea id="lv-licenza-testo" rows="4" readonly class="lv-testo"><?= h((string)$l['licenza']) ?></textarea>
  <p><button type="button" class="btn btn-secondary" data-lv-copia="lv-licenza-testo">Copia</button> <span class="hint" data-lv-copiato hidden role="status">Copiata.</span></p>
  <p class="hint">Link per il cliente, valido 30 giorni: <a href="<?= h(lv_link($l, 'carta')) ?>" target="_blank" rel="noopener">cambia la carta</a> &middot; <a href="<?= h(lv_link($l, 'annulla')) ?>" target="_blank" rel="noopener">annulla il rinnovo</a>.</p>
</div></div>
<div class="sc-scatola"><h3>Pagamenti</h3><div class="sc-corpo">
<?php if (!$pagamenti): ?><p class="empty-state">Ancora nessun pagamento (una prova gratuita, o una licenza regalata).</p><?php else: ?>
  <div class="ad-tabella"><table class="table" id="lv-pagamenti"><thead><tr><th>Quando</th><th>Tipo</th><th>Esito</th><th>Totale</th><th>Periodo</th><th>Messaggio</th></tr></thead><tbody>
  <?php foreach ($pagamenti as $p): ?>
    <tr><td data-label="Quando"><?= h(date('d/m/Y H:i', strtotime((string)$p['quando']))) ?></td><td data-label="Tipo"><?= h($p['tipo']) ?></td>
    <td data-label="Esito"><span class="lv-stato lv-s-<?= $p['esito'] === 'riuscito' ? 'attiva' : 'scaduta' ?>"><?= h($p['esito']) ?></span></td><td data-label="Totale"><?= h(lv_euro((int)$p['totale_cent'])) ?></td>
    <td data-label="Periodo"><?= h($d($p['periodo_dal'])) ?> - <?= h($d($p['periodo_al'])) ?></td><td data-label="Messaggio"><?= h($p['messaggio']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table></div>
<?php endif; ?>
</div></div>
<div class="sc-scatola"><h3>Storia</h3><div class="sc-corpo">
<?php if (!$storia): ?><p class="empty-state">Niente ancora.</p><?php else: ?><ul class="lv-storia"><?php foreach ($storia as $s): ?><li><time><?= h(date('d/m/Y H:i', strtotime((string)$s['quando']))) ?></time> <?= h((string)$s['testo']) ?></li><?php endforeach; ?></ul><?php endif; ?>
</div></div>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
