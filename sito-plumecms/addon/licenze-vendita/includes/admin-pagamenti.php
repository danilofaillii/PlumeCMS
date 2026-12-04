<?php
/**
 * Pannello, Licenze vendute > Pagamenti (addon licenze-vendita): gli addebiti riusciti e rifiutati di un mese, con i dati di fatturazione
 * del momento, e il CSV per fare le fatture (separatore punto e virgola, UTF-8 con BOM, si apre in Excel). Niente invio allo SdI.
 */
require_once __DIR__ . '/lv.php';
lv_schema();
$mese = (string)($_GET['mese'] ?? date('Y-m'));
if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $mese)) $mese = date('Y-m');
$soloRiusciti = ($_GET['esito'] ?? 'riuscito') !== 'tutti';
$dal = $mese . '-01 00:00:00';
$al = date('Y-m-d H:i:s', strtotime($dal . ' +1 month'));
$s = db()->prepare('SELECT * FROM ' . tbl('lv_pagamenti') . ' WHERE quando >= ? AND quando < ?' . ($soloRiusciti ? " AND esito = 'riuscito'" : '') . ' ORDER BY quando ASC');
$s->execute([$dal, $al]);
$righe = $s->fetchAll();

if (($_GET['csv'] ?? '') === '1') {
    // Una cella che comincia con = + - @ diventa testo (niente formule aperte da Excel).
    $cella = function ($v): string {
        $v = (string)$v;
        if ($v !== '' && in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true)) $v = "'" . $v;
        return '"' . str_replace('"', '""', $v) . '"';
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="pagamenti-licenze-' . $mese . '.csv"');
    header('Cache-Control: no-store');
    echo "\xEF\xBB\xBF";
    echo implode(';', array_map($cella, ['Data', 'Esito', 'Tipo', 'Dominio', 'Blocchi', 'Periodo dal', 'Periodo al', 'Imponibile', 'IVA', 'Totale', 'Ragione sociale o nome', 'Partita IVA o codice fiscale', 'Indirizzo', 'Codice destinatario o PEC', 'Email', 'Transazione SumUp'])) . "\r\n";
    $n = fn(int $c) => number_format($c / 100, 2, ',', '');
    foreach ($righe as $p) {
        echo implode(';', array_map($cella, [date('d/m/Y H:i', strtotime((string)$p['quando'])), $p['esito'], $p['tipo'], $p['dominio'], lv_blocchi_testo((string)$p['blocchi']),
            $p['periodo_dal'] ? date('d/m/Y', strtotime((string)$p['periodo_dal'])) : '', $p['periodo_al'] ? date('d/m/Y', strtotime((string)$p['periodo_al'])) : '',
            $n((int)$p['imponibile_cent']), $n((int)$p['iva_cent']), $n((int)$p['totale_cent']), $p['ragione'], $p['piva_cf'], $p['indirizzo'], $p['sdi_pec'], $p['email'], $p['transazione']])) . "\r\n";
    }
    exit;
}

$tot = 0;
foreach ($righe as $p) if ($p['esito'] === 'riuscito') $tot += (int)$p['totale_cent'];
$adminTitle = 'Pagamenti delle licenze';
require CMS_ADMIN . '/includes/admin-header.php';
$base = 'addon-pagina.php?a=licenze-vendita&p=pagamenti&mese=' . $mese . ($soloRiusciti ? '' : '&esito=tutti');
?>
<link rel="stylesheet" href="<?= h(cms_modulo_url('licenze-vendita') . '/assets/lv-admin.css?v=' . (int)@filemtime(dirname(__DIR__) . '/assets/lv-admin.css')) ?>">
<p><a href="addon-pagina.php?a=licenze-vendita&amp;p=registro">&larr; Torna al registro</a></p>
<form method="get" class="lv-cerca"><input type="hidden" name="a" value="licenze-vendita"><input type="hidden" name="p" value="pagamenti">
  <label for="lv-mese">Mese</label><input id="lv-mese" type="month" name="mese" value="<?= h($mese) ?>">
  <label for="lv-esito">Quali</label><select id="lv-esito" name="esito"><option value="riuscito"<?= $soloRiusciti ? ' selected' : '' ?>>Solo i pagamenti riusciti</option><option value="tutti"<?= $soloRiusciti ? '' : ' selected' ?>>Anche i rifiutati</option></select>
  <button class="btn btn-secondary" type="submit">Mostra</button></form>
<p>Incassato nel mese: <b id="lv-incassato"><?= h(lv_euro($tot)) ?></b> (IVA compresa). <a class="btn btn-primary" href="<?= h($base . '&csv=1') ?>" id="lv-csv">Scarica il CSV per le fatture</a></p>
<p class="hint">Il CSV ha una riga per pagamento con i dati di fatturazione scritti dal cliente; si apre in Excel o nel programma delle fatture. Le fatture elettroniche non partono da qui.</p>
<?php if (!$righe): ?><p class="empty-state">Nessun pagamento in questo mese.</p><?php else: ?>
<div class="ad-tabella"><table class="table"><thead><tr><th>Data</th><th>Dominio</th><th>Cliente</th><th>Tipo</th><th>Esito</th><th>Totale</th></tr></thead><tbody>
<?php foreach ($righe as $p): ?>
  <tr><td data-label="Data"><?= h(date('d/m/Y H:i', strtotime((string)$p['quando']))) ?></td><td data-label="Dominio"><a href="addon-pagina.php?a=licenze-vendita&amp;p=licenza&amp;id=<?= (int)$p['licenza_id'] ?>"><?= h($p['dominio']) ?></a></td>
  <td data-label="Cliente"><?= h($p['ragione']) ?></td><td data-label="Tipo"><?= h($p['tipo']) ?></td><td data-label="Esito"><span class="lv-stato lv-s-<?= $p['esito'] === 'riuscito' ? 'attiva' : 'scaduta' ?>"><?= h($p['esito']) ?></span></td><td data-label="Totale"><?= h(lv_euro((int)$p['totale_cent'])) ?></td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php endif; ?>
<?php require CMS_ADMIN . '/includes/admin-footer.php';
