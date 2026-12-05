<?php
/**
 * 3.0.0, gruppo "locali": la pagina del pannello Locali e prenotazioni (admin/locali.php la include). Solo amministratore.
 *   locali.php                         Richieste (date e tavoli): conferma, rifiuta, riapri
 *   locali.php?scheda=disponibilita    i giorni dei calendari (libero, occupato, su richiesta, prezzo, nota)
 *   locali.php?scheda=piantine         le piantine delle sale: tavoli su una griglia
 *   locali.php?scheda=attesa           le liste d'attesa: chi c'è, avvisa il primo, togli
 *   locali.php?scheda=cap              i CAP e i comuni chiesti al widget Arriviamo da te? (con le Statistiche accese)
 * Variabili con il prefisso $wlp: admin-header.php ha le sue (trappola della 2.3.2).
 */
require_once dirname(__DIR__) . '/admin/includes/auth.php';
require_once dirname(__DIR__) . '/admin/includes/admin-functions.php';
require_once __DIR__ . '/moduli.php';
require_once __DIR__ . '/locali-motore.php';
require_admin();
$adminTitle = 'Locali e prenotazioni';
$wlpSchede = ['richieste' => 'Richieste', 'disponibilita' => 'Disponibilità', 'piantine' => 'Piantine', 'attesa' => 'Liste d\'attesa', 'cap' => 'CAP chiesti'];
$wlpScheda = is_string($_GET['scheda'] ?? null) && isset($wlpSchede[$_GET['scheda']]) ? $_GET['scheda'] : 'richieste';
wl_installa();
wl_attesa_giro();

/** Torna alla scheda (Post/Redirect/Get). */
function wlp_vai(string $scheda, array $q = []): never {
    header('Location: locali.php?' . http_build_query(['scheda' => $scheda] + $q), true, 303);
    exit;
}

/** Svuota le pagine pronte: i giorni e i tavoli cambiano quello che il sito mostra. */
function wlp_cache(): void {
    if (function_exists('pp_svuota')) pp_svuota('locali e prenotazioni');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    verify_csrf();
    $wlpAzione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    try {
        switch ($wlpAzione) {
            case 'richiesta':
                $wlpId = (int)($_POST['id'] ?? 0);
                $wlpStato = is_string($_POST['stato'] ?? null) && isset(WL_STATI_RICHIESTA[$_POST['stato']]) ? $_POST['stato'] : '';
                if (!$wlpId || $wlpStato === '') throw new RuntimeException('Richiesta non valida.');
                $st = db()->prepare('SELECT * FROM ' . tbl('wl_richieste') . ' WHERE id = ?');
                $st->execute([$wlpId]);
                $wlpR = $st->fetch();
                if (!$wlpR) throw new RuntimeException('La richiesta non c\'è più.');
                if ($wlpStato === 'confermata' && $wlpR['tipo'] === 'tavolo') {
                    $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('wl_richieste') . " WHERE tipo = 'tavolo' AND chiave = ? AND dal = ? AND fascia = ? AND tavolo = ? AND stato = 'confermata' AND id <> ?");
                    $st->execute([$wlpR['chiave'], $wlpR['dal'], $wlpR['fascia'], $wlpR['tavolo'], $wlpId]);
                    if ((int)$st->fetchColumn() > 0) throw new RuntimeException('Quel tavolo per quel turno è già confermato a un\'altra persona.');
                }
                db()->prepare('UPDATE ' . tbl('wl_richieste') . ' SET stato = ?, aggiornato = ? WHERE id = ?')->execute([$wlpStato, date('Y-m-d H:i:s'), $wlpId]);
                wlp_cache();
                flash('success', 'Richiesta segnata come «' . WL_STATI_RICHIESTA[$wlpStato] . '». La persona non riceve email da qui: scrivile tu (rispondi all\'avviso che ti è arrivato).');
                wlp_vai('richieste');
            case 'giorni':
                $wlpCal = wl_nome_calendario($_POST['calendario'] ?? '');
                $wlpStato = is_string($_POST['stato'] ?? null) && isset(WL_STATI_GIORNO[$_POST['stato']]) ? $_POST['stato'] : 'libero';
                $wlpPrezzo = wl_testo($_POST['prezzo'] ?? '', 40); $wlpNota = wl_testo($_POST['nota'] ?? '', 120);
                $wlpN = 0;
                foreach (array_slice(is_array($_POST['giorni'] ?? null) ? $_POST['giorni'] : [], 0, 400) as $g) {
                    if (($d = wl_data($g))) $wlpN += wl_segna_giorni($wlpCal, $d->format('Y-m-d'), $d->format('Y-m-d'), $wlpStato, $wlpPrezzo, $wlpNota);
                }
                if (is_string($_POST['dal'] ?? null) && $_POST['dal'] !== '') {
                    $a = is_string($_POST['al'] ?? null) && $_POST['al'] !== '' ? $_POST['al'] : $_POST['dal'];
                    if (!wl_data($_POST['dal']) || !wl_data($a) || $a < $_POST['dal']) throw new RuntimeException('Controlla le date: il "dal" deve venire prima dell\'"al".');
                    $wlpN += wl_segna_giorni($wlpCal, $_POST['dal'], $a, $wlpStato, $wlpPrezzo, $wlpNota);
                }
                if (!$wlpN) throw new RuntimeException('Spunta almeno un giorno, oppure scrivi le date dal e al.');
                wlp_cache();
                flash('success', $wlpN . ($wlpN === 1 ? ' giorno segnato' : ' giorni segnati') . ' come «' . WL_STATI_GIORNO[$wlpStato] . '» nel calendario «' . $wlpCal . '».');
                wlp_vai('disponibilita', ['calendario' => $wlpCal, 'mese' => is_string($_POST['mese'] ?? null) ? wl_mese($_POST['mese'])->format('Y-m') : date('Y-m')]);
            case 'piantina':
                $wlpId = (int)($_POST['id'] ?? 0);
                $wlpT = [];
                foreach (array_slice(is_array($_POST['t'] ?? null) ? $_POST['t'] : [], 0, WL_PIANTINA_MAX_TAVOLI + 10) as $t) if (is_array($t) && trim((string)($t['numero'] ?? '')) !== '') $wlpT[] = $t;
                $wlpDati = ['larghezza' => (int)($_POST['larghezza'] ?? 16), 'altezza' => (int)($_POST['altezza'] ?? 10), 'note' => (string)($_POST['note'] ?? ''), 'tavoli' => $wlpT];
                if ($wlpId && !wl_piantina((string)$wlpId)) throw new RuntimeException('La piantina non c\'è più.');
                $wlpId = wl_piantina_salva($wlpId, (string)($_POST['nome'] ?? ''), $wlpDati);
                $wlpP = wl_piantina((string)$wlpId);
                wlp_cache();
                $wlpScartati = count($wlpT) - count($wlpP['tavoli']);
                flash('success', 'Piantina salvata con ' . count($wlpP['tavoli']) . ' tavoli.' . ($wlpScartati > 0 ? ' ' . $wlpScartati . ' righe non sono entrate (numero ripetuto o oltre il massimo di ' . WL_PIANTINA_MAX_TAVOLI . ').' : ''));
                wlp_vai('piantine', ['id' => $wlpId]);
            case 'piantina_elimina':
                $wlpId = (int)($_POST['id'] ?? 0);
                db()->prepare('DELETE FROM ' . tbl('wl_piantine') . ' WHERE id = ?')->execute([$wlpId]);
                wlp_cache();
                flash('success', 'Piantina eliminata. Le richieste già arrivate restano in Richieste.');
                wlp_vai('piantine');
            case 'attesa_offri':
                $wlpL = is_string($_POST['lista'] ?? null) ? $_POST['lista'] : '';
                $wlpId = wl_offri_al_primo($wlpL);
                flash($wlpId ? 'success' : 'error', $wlpId ? 'Il posto è offerto al primo della lista: ha ricevuto l\'email con il link.' : 'Nessuno a cui offrirlo: la lista è vuota, oppure c\'è già un\'offerta aperta.');
                wlp_vai('attesa', ['lista' => $wlpL]);
            case 'attesa_stato':
                $wlpId = (int)($_POST['id'] ?? 0);
                $wlpStato = in_array($_POST['stato'] ?? '', ['tolto', 'attesa'], true) ? (string)$_POST['stato'] : '';
                if (!$wlpId || $wlpStato === '') throw new RuntimeException('Richiesta non valida.');
                db()->prepare('UPDATE ' . tbl('wl_attesa') . " SET stato = ?, token = '', offerta_scade = NULL, aggiornato = ? WHERE id = ?")->execute([$wlpStato, date('Y-m-d H:i:s'), $wlpId]);
                flash('success', $wlpStato === 'tolto' ? 'Tolto dalla lista.' : 'Rimesso in lista, al suo posto di prima.');
                wlp_vai('attesa', ['lista' => is_string($_POST['lista'] ?? null) ? $_POST['lista'] : '']);
        }
        throw new RuntimeException('Azione sconosciuta.');
    } catch (RuntimeException $e) {
        flash('error', $e->getMessage());
    } catch (Throwable $e) {
        error_log('locali, pannello: ' . $e->getMessage());
        flash('error', 'Qualcosa non ha funzionato. Riprova; se succede ancora, guarda il registro degli errori.');
    }
    wlp_vai($wlpScheda);
}

require_once dirname(__DIR__) . '/admin/includes/admin-header.php';
$wlpJs = cms_base() . '/sito/assets/locali-pannello.js';
$wlpJsFile = dirname(__DIR__) . '/sito/assets/locali-pannello.js';
?>
<style>
.wlp-sotto{font-size:.88rem;color:var(--text-muted);margin:0 0 1rem;line-height:1.5}
.wlp-azioni{display:flex;flex-wrap:wrap;gap:.35rem;align-items:center}
.wlp-azioni form{display:inline}
.wlp-filtri{display:flex;flex-wrap:wrap;gap:.6rem;align-items:end;margin-bottom:1rem}
.wlp-filtri .form-group{margin:0}
.wlp-stato{display:inline-block;padding:.1rem .55rem;border-radius:999px;font-size:.75rem;font-weight:700;border:1px solid var(--border);background:var(--fondo-2)}
.wlp-stato-confermata,.wlp-stato-preso{background:var(--sage-light);color:var(--successo-testo);border-color:var(--successo-bordo)}
.wlp-stato-rifiutata,.wlp-stato-tolto,.wlp-stato-scaduto{color:var(--text-muted)}
.wlp-stato-offerto,.wlp-stato-chiesta{background:var(--mustard-light);color:var(--attenzione-testo)}
.wlp-mesi{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:1rem;margin:1rem 0}
.wlp-mese table{width:100%;border-collapse:collapse;table-layout:fixed}
.wlp-mese caption{font-weight:700;text-align:left;padding:.3rem 0}
.wlp-mese th{font-size:.72rem;color:var(--text-muted);font-weight:600;padding:.2rem 0}
.wlp-mese td{padding:2px}
.wlp-giorno{display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:46px;border:1px solid var(--border);border-radius:6px;cursor:pointer;font-size:.85rem;position:relative;background:var(--bg)}
.wlp-giorno input{position:absolute;opacity:0;inset:0;margin:0;cursor:pointer}
.wlp-giorno:has(input:focus-visible){outline:3px solid var(--focus,#2563eb);outline-offset:1px}
.wlp-giorno:has(input:checked){box-shadow:inset 0 0 0 3px var(--coral);font-weight:700}
.wlp-giorno small{font-size:.66rem;line-height:1.1;color:var(--text-muted);max-width:100%;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.wlp-g-occupato{background:var(--coral-light);color:var(--accento-testo)}.wlp-g-richiesta{background:var(--mustard-light);color:var(--attenzione-testo)}.wlp-g-passato{opacity:.45}
.wlp-legenda{display:flex;flex-wrap:wrap;gap:1rem;font-size:.82rem;color:var(--text-muted);margin:.4rem 0}
.wlp-legenda i{display:inline-block;width:14px;height:14px;border-radius:4px;border:1px solid var(--border);vertical-align:-2px;margin-right:.3rem;background:var(--bg)}
.wlp-legenda .o{background:var(--coral-light)}.wlp-legenda .r{background:var(--mustard-light)}
.wlp-campi{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:0 1rem}
.wlp-tavoli{width:100%;border-collapse:collapse}
.wlp-tavoli th{font-size:.75rem;text-align:left;color:var(--text-muted);font-weight:600;padding:.2rem .3rem}
.wlp-tavoli td{padding:.2rem .3rem}
.wlp-tavoli input,.wlp-tavoli select{width:100%;min-width:0;padding:.35rem .4rem}
.wlp-tavoli .n{width:4.5rem}
.wlp-pianta{position:relative;display:grid;grid-template-columns:repeat(var(--col),minmax(0,1fr));grid-template-rows:repeat(var(--righe),minmax(0,1fr));aspect-ratio:var(--col)/var(--righe);max-width:760px;border:1px solid var(--border);border-radius:8px;background:repeating-linear-gradient(0deg,transparent 0 calc(100%/var(--righe) - 1px),var(--border) calc(100%/var(--righe) - 1px) calc(100%/var(--righe))),repeating-linear-gradient(90deg,transparent 0 calc(100%/var(--col) - 1px),var(--border) calc(100%/var(--col) - 1px) calc(100%/var(--col)));margin:1rem 0;touch-action:none;user-select:none}
.wlp-t{display:flex;flex-direction:column;align-items:center;justify-content:center;margin:3px;border-radius:8px;background:var(--coral-light);border:2px solid var(--coral);font-weight:700;font-size:.85rem;cursor:grab;line-height:1.1;text-align:center}
.wlp-t small{font-weight:400;font-size:.7rem}
.wlp-t.tondo{border-radius:50%}
.wlp-t.wlp-trascino{opacity:.7;cursor:grabbing}
@media (max-width:760px){.wlp-tavoli thead{display:none}.wlp-tavoli tr{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:.3rem;border-bottom:1px solid var(--border);padding:.4rem 0}.wlp-tavoli td{padding:0}}
[hidden]{display:none!important}
</style>

<nav class="imp-schede" aria-label="Schede di Locali e prenotazioni">
  <?php foreach ($wlpSchede as $k => $n): ?><a href="locali.php?scheda=<?= $k ?>"<?= $k === $wlpScheda ? ' class="attiva" aria-current="page"' : '' ?>><?= h($n) ?></a><?php endforeach; ?>
</nav>

<?php if ($wlpScheda === 'richieste'):
    $wlpFiltro = is_string($_GET['stato'] ?? null) && isset(WL_STATI_RICHIESTA[$_GET['stato']]) ? $_GET['stato'] : '';
    $st = db()->prepare('SELECT * FROM ' . tbl('wl_richieste') . ($wlpFiltro !== '' ? ' WHERE stato = ?' : '') . ' ORDER BY (stato = \'chiesta\') DESC, dal, id DESC LIMIT 300');
    $st->execute($wlpFiltro !== '' ? [$wlpFiltro] : []);
    $wlpRighe = $st->fetchAll();
    $wlpPiantine = wl_piantine();
?>
<div class="form-card" id="wlp-richieste">
  <h3>Richieste di date e di tavoli</h3>
  <p class="wlp-sotto">Le richieste arrivate dai widget <b>Calendario disponibilità</b> e <b>Piantina della sala</b>. Ognuna ti è arrivata anche per email (rispondi a quella per scrivere alla persona) e sta in <b>Invii dei form</b>. Una data o un tavolo diventano occupati sul sito quando la richiesta è <b>confermata</b>; un tavolo chiesto resta già occupato finché non lo rifiuti.</p>
  <form class="wlp-filtri" method="get"><input type="hidden" name="scheda" value="richieste"><div class="form-group"><label for="wlp-stato">Mostra</label><select id="wlp-stato" name="stato" data-invia-al-cambio><option value="">Tutte</option><?php foreach (WL_STATI_RICHIESTA as $k => $n): ?><option value="<?= $k ?>"<?= $k === $wlpFiltro ? ' selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></div><noscript><button class="btn btn-secondary btn-sm" type="submit">Mostra</button></noscript></form>
  <?php if (!$wlpRighe): ?><div class="empty-state">Ancora nessuna richiesta. Arrivano quando una persona usa "Chiedi queste date" o sceglie un tavolo sul sito.</div>
  <?php else: ?>
  <table class="table"><thead><tr><th>Quando</th><th>Cosa</th><th>Chi</th><th>Stato</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($wlpRighe as $r):
      $cosa = $r['tipo'] === 'tavolo' ? 'Tavolo ' . (function () use ($r, $wlpPiantine) { foreach ($wlpPiantine[(int)$r['chiave']]['tavoli'] ?? [] as $t) if ($t['id'] === $r['tavolo']) return $t['numero']; return '?'; })() . ' (' . ($wlpPiantine[(int)$r['chiave']]['nome'] ?? 'sala tolta') . '), ' . $r['fascia'] : 'Calendario «' . $r['chiave'] . '»';
      $quando = $r['tipo'] === 'tavolo' ? wl_data_estesa((string)$r['dal']) : wl_data_estesa((string)$r['dal'], false) . ' - ' . wl_data_estesa((string)$r['al']); ?>
    <tr><td data-label="Quando"><?= h($quando) ?></td><td data-label="Cosa"><?= h($cosa) ?><br><small><?= (int)$r['persone'] ?> persone</small><?= trim((string)$r['note']) !== '' ? '<br><small>' . h(mb_strimwidth((string)$r['note'], 0, 140, '...')) . '</small>' : '' ?></td>
      <td data-label="Chi"><?= h((string)$r['nome']) ?><br><small><a href="mailto:<?= h((string)$r['email']) ?>"><?= h((string)$r['email']) ?></a><?= (string)$r['telefono'] !== '' ? ' · ' . h((string)$r['telefono']) : '' ?></small></td>
      <td data-label="Stato"><span class="wlp-stato wlp-stato-<?= h((string)$r['stato']) ?>"><?= h(WL_STATI_RICHIESTA[$r['stato']] ?? (string)$r['stato']) ?></span></td>
      <td data-label="Azioni"><div class="wlp-azioni"><?php foreach (['confermata' => ['Conferma', 'btn-primary'], 'rifiutata' => ['Rifiuta', 'btn-secondary'], 'chiesta' => ['Rimetti da confermare', 'btn-secondary']] as $k => [$eti, $cl]): if ($k === $r['stato']) continue; ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="richiesta"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="stato" value="<?= $k ?>"><button class="btn <?= $cl ?> btn-sm" type="submit"><?= h($eti) ?></button></form><?php endforeach; ?></div></td></tr>
  <?php endforeach; ?>
  </tbody></table><?php endif; ?>
</div>

<?php elseif ($wlpScheda === 'disponibilita'):
    $wlpCal = wl_nome_calendario($_GET['calendario'] ?? 'principale');
    $wlpMese = wl_mese(is_string($_GET['mese'] ?? null) ? $_GET['mese'] : date('Y-m'));
    $wlpCalendari = array_unique(array_merge(['principale', $wlpCal], wl_calendari()));
    $wlpOggi = date('Y-m-d');
?>
<form class="form-card" method="get" id="wlp-scegli-cal"><input type="hidden" name="scheda" value="disponibilita">
  <h3>Quale calendario</h3>
  <p class="wlp-sotto">Un calendario per ogni casa, camera o sala. Il nome è quello che scrivi nel widget <b>Calendario disponibilità</b>, campo "Nome del calendario". Per farne uno nuovo scrivi un nome e premi Apri.</p>
  <div class="wlp-filtri"><div class="form-group"><label for="wlp-cal">Calendario</label><input id="wlp-cal" name="calendario" value="<?= h($wlpCal) ?>" list="wlp-cal-elenco" maxlength="60" required><datalist id="wlp-cal-elenco"><?php foreach ($wlpCalendari as $c): ?><option value="<?= h($c) ?>"><?php endforeach; ?></datalist></div>
  <div class="form-group"><label for="wlp-mese">Dal mese</label><input id="wlp-mese" type="month" name="mese" value="<?= h($wlpMese->format('Y-m')) ?>"></div><button class="btn btn-secondary" type="submit">Apri</button></div>
</form>
<form class="form-card" method="post" id="wlp-giorni"><?= csrf_field() ?><input type="hidden" name="azione" value="giorni"><input type="hidden" name="calendario" value="<?= h($wlpCal) ?>"><input type="hidden" name="mese" value="<?= h($wlpMese->format('Y-m')) ?>">
  <h3>Segna i giorni di «<?= h($wlpCal) ?>»</h3>
  <p class="wlp-sotto">1. Spunta i giorni (con la tastiera: Tab e barra spaziatrice), oppure scrivi le date dal e al. 2. Scegli come segnarli. 3. Premi <b>Segna i giorni</b>. "Libero" senza prezzo né nota toglie il segno. Le date delle richieste confermate sono occupate da sole.</p>
  <ul class="wlp-legenda"><li><i></i>Libero (o non segnato)</li><li><i class="r"></i>Su richiesta</li><li><i class="o"></i>Occupato</li></ul>
  <div class="wlp-mesi">
  <?php for ($i = 0; $i < 3; $i++):
      $m = $wlpMese->modify('+' . $i . ' month');
      $fine = $m->modify('last day of this month');
      $giorni = wl_giorni($wlpCal, $m->format('Y-m-d'), $fine->format('Y-m-d')); ?>
    <div class="wlp-mese"><table><caption><?= h(ucfirst(WL_MESI[(int)$m->format('n') - 1]) . ' ' . $m->format('Y')) ?></caption><thead><tr><?php foreach (WL_GIORNI as $n): ?><th scope="col"><?= h(mb_substr($n, 0, 3)) ?></th><?php endforeach; ?></tr></thead><tbody><tr>
    <?php echo str_repeat('<td></td>', (int)$m->format('N') - 1); $col = (int)$m->format('N') - 1;
      for ($d = $m; $d <= $fine; $d = $d->modify('+1 day')):
        $k = $d->format('Y-m-d'); [$s, $pz, $nt] = $giorni[$k] ?? ['libero', '', ''];
        $cl = $k < $wlpOggi ? 'wlp-g-passato' : ($s !== 'libero' ? 'wlp-g-' . $s : ''); ?>
      <td><label class="wlp-giorno <?= $cl ?>"><input type="checkbox" name="giorni[]" value="<?= $k ?>"<?= $k < $wlpOggi ? ' disabled' : '' ?> aria-label="<?= h(wl_data_estesa($k) . ', ' . (WL_STATI_GIORNO[$s] ?? $s) . ($pz !== '' ? ', ' . $pz : '') . ($nt !== '' ? ', ' . $nt : '')) ?>"><span><?= (int)$d->format('j') ?></span><?= $pz !== '' ? '<small>' . h($pz) . '</small>' : '' ?></label></td>
      <?php if (++$col % 7 === 0 && $d < $fine) echo '</tr><tr>'; endfor; echo str_repeat('<td></td>', (7 - $col % 7) % 7); ?>
    </tr></tbody></table></div>
  <?php endfor; ?>
  </div>
  <div class="wlp-campi">
    <div class="form-group"><label for="wlp-dal">Oppure dal</label><input id="wlp-dal" type="date" name="dal" min="<?= $wlpOggi ?>"></div>
    <div class="form-group"><label for="wlp-al">al</label><input id="wlp-al" type="date" name="al" min="<?= $wlpOggi ?>"></div>
    <div class="form-group"><label for="wlp-stato-g">Come</label><select id="wlp-stato-g" name="stato"><?php foreach (WL_STATI_GIORNO as $k => $n): ?><option value="<?= $k ?>"><?= h($n) ?></option><?php endforeach; ?></select></div>
    <div class="form-group"><label for="wlp-prezzo">Prezzo (facoltativo)</label><input id="wlp-prezzo" name="prezzo" maxlength="40" placeholder="per esempio 120 euro"></div>
    <div class="form-group"><label for="wlp-nota">Nota (facoltativa)</label><input id="wlp-nota" name="nota" maxlength="120" placeholder="per esempio minimo 2 notti"></div>
  </div>
  <button class="btn btn-primary" type="submit">Segna i giorni</button>
  <a class="btn btn-secondary" href="locali.php?<?= h(http_build_query(['scheda' => 'disponibilita', 'calendario' => $wlpCal, 'mese' => $wlpMese->modify('+3 month')->format('Y-m')])) ?>">Tre mesi dopo</a>
</form>

<?php elseif ($wlpScheda === 'piantine'):
    $wlpTutte = wl_piantine();
    $wlpId = (int)($_GET['id'] ?? 0);
    $wlpP = $wlpId ? ($wlpTutte[$wlpId] ?? null) : null;
    $wlpNuova = !$wlpP;
    if ($wlpNuova) $wlpP = ['id' => 0, 'nome' => 'Sala', 'larghezza' => 12, 'altezza' => 8, 'note' => '', 'tavoli' => [
        ['numero' => '1', 'posti' => 2, 'forma' => 'tondo', 'x' => 1, 'y' => 1, 'l' => 2, 'a' => 2, 'zona' => 'Finestra'], ['numero' => '2', 'posti' => 4, 'forma' => 'quadrato', 'x' => 4, 'y' => 1, 'l' => 2, 'a' => 2, 'zona' => ''],
        ['numero' => '3', 'posti' => 6, 'forma' => 'lungo', 'x' => 7, 'y' => 1, 'l' => 4, 'a' => 2, 'zona' => ''], ['numero' => '4', 'posti' => 4, 'forma' => 'quadrato', 'x' => 1, 'y' => 5, 'l' => 2, 'a' => 2, 'zona' => 'Dehors']]];
    $wlpRighe = array_merge($wlpP['tavoli'], array_fill(0, 4, ['numero' => '', 'posti' => 4, 'forma' => 'quadrato', 'x' => 0, 'y' => 0, 'l' => 2, 'a' => 2, 'zona' => '']));
?>
<div class="form-card">
  <h3>Le sale</h3>
  <p class="wlp-sotto">Ogni piantina è una sala vista dall'alto, divisa in caselle. I tavoli si mettono sulla griglia: sul sito la persona sceglie un tavolo libero per il giorno e il turno che vuole. La usa il widget <b>Piantina della sala</b>.</p>
  <?php if ($wlpTutte): ?><ul><?php foreach ($wlpTutte as $x): ?><li><a href="locali.php?scheda=piantine&amp;id=<?= (int)$x['id'] ?>"<?= $x['id'] === $wlpP['id'] ? ' aria-current="page"' : '' ?>><?= h($x['nome']) ?></a> (<?= count($x['tavoli']) ?> tavoli)</li><?php endforeach; ?></ul><?php endif; ?>
  <a class="btn btn-secondary btn-sm" href="locali.php?scheda=piantine&amp;id=0">Nuova piantina</a>
</div>
<form class="form-card" method="post" id="wlp-piantina" data-wlp-piantina><?= csrf_field() ?><input type="hidden" name="azione" value="piantina"><input type="hidden" name="id" value="<?= (int)$wlpP['id'] ?>">
  <h3><?= $wlpNuova ? 'Nuova piantina (un esempio da cambiare)' : 'Piantina «' . h($wlpP['nome']) . '»' ?></h3>
  <p class="wlp-sotto">1. Dai un nome e la grandezza della sala in caselle. 2. Scrivi i tavoli: numero, posti, forma, dove stanno (colonna e riga, da 0) e quanto sono grandi. 3. Nell'anteprima puoi anche trascinare i tavoli con il mouse o col dito: colonna e riga si aggiornano da sole. 4. Salva. Una riga senza numero non conta.</p>
  <div class="wlp-campi">
    <div class="form-group"><label for="wlp-nome">Nome della sala</label><input id="wlp-nome" name="nome" value="<?= h($wlpP['nome']) ?>" maxlength="100" required></div>
    <div class="form-group"><label for="wlp-larg">Larghezza (caselle)</label><input id="wlp-larg" type="number" name="larghezza" min="4" max="<?= WL_PIANTINA_LATO_MAX ?>" value="<?= (int)$wlpP['larghezza'] ?>" data-wlp-larg></div>
    <div class="form-group"><label for="wlp-alt">Altezza (caselle)</label><input id="wlp-alt" type="number" name="altezza" min="4" max="<?= WL_PIANTINA_LATO_MAX ?>" value="<?= (int)$wlpP['altezza'] ?>" data-wlp-alt></div>
    <div class="form-group"><label for="wlp-note">Nota per chi prenota (facoltativa)</label><input id="wlp-note" name="note" value="<?= h($wlpP['note']) ?>" maxlength="200" placeholder="per esempio: il dehors è aperto da maggio"></div>
  </div>
  <div class="wlp-pianta" data-wlp-pianta style="--col:<?= (int)$wlpP['larghezza'] ?>;--righe:<?= (int)$wlpP['altezza'] ?>" aria-label="Anteprima della sala" role="img"></div>
  <table class="wlp-tavoli"><thead><tr><th>Numero</th><th>Posti</th><th>Forma</th><th>Colonna</th><th>Riga</th><th>Larghezza</th><th>Altezza</th><th>Zona</th></tr></thead><tbody>
  <?php foreach ($wlpRighe as $i => $t): ?>
    <tr data-wlp-riga><td><input class="n" name="t[<?= $i ?>][numero]" value="<?= h((string)$t['numero']) ?>" maxlength="12" aria-label="Numero del tavolo, riga <?= $i + 1 ?>"></td>
      <td><input type="number" name="t[<?= $i ?>][posti]" min="1" max="40" value="<?= (int)$t['posti'] ?>" aria-label="Posti, riga <?= $i + 1 ?>"></td>
      <td><select name="t[<?= $i ?>][forma]" aria-label="Forma, riga <?= $i + 1 ?>"><?php foreach (['quadrato' => 'Quadrato', 'tondo' => 'Tondo', 'lungo' => 'Lungo'] as $k => $n): ?><option value="<?= $k ?>"<?= $t['forma'] === $k ? ' selected' : '' ?>><?= $n ?></option><?php endforeach; ?></select></td>
      <td><input type="number" name="t[<?= $i ?>][x]" min="0" max="<?= WL_PIANTINA_LATO_MAX ?>" value="<?= (int)$t['x'] ?>" data-wlp-x aria-label="Colonna, riga <?= $i + 1 ?>"></td>
      <td><input type="number" name="t[<?= $i ?>][y]" min="0" max="<?= WL_PIANTINA_LATO_MAX ?>" value="<?= (int)$t['y'] ?>" data-wlp-y aria-label="Riga della sala, riga <?= $i + 1 ?>"></td>
      <td><input type="number" name="t[<?= $i ?>][l]" min="1" max="8" value="<?= (int)$t['l'] ?>" data-wlp-l aria-label="Larghezza, riga <?= $i + 1 ?>"></td>
      <td><input type="number" name="t[<?= $i ?>][a]" min="1" max="8" value="<?= (int)$t['a'] ?>" data-wlp-a aria-label="Altezza, riga <?= $i + 1 ?>"></td>
      <td><input name="t[<?= $i ?>][zona]" value="<?= h((string)$t['zona']) ?>" maxlength="40" aria-label="Zona, riga <?= $i + 1 ?>"></td></tr>
  <?php endforeach; ?>
  </tbody></table>
  <p class="wlp-sotto">Servono più righe? Salva: dopo il salvataggio ne trovi altre quattro vuote. Al massimo <?= WL_PIANTINA_MAX_TAVOLI ?> tavoli.</p>
  <button class="btn btn-primary" type="submit">Salva la piantina</button>
</form>
<?php if (!$wlpNuova): ?><form method="post" class="form-card" data-conferma="Vuoi eliminare la piantina «<?= h($wlpP['nome']) ?>»? Il widget che la usa non mostrerà più niente sul sito." data-conferma-ok="Elimina" data-conferma-pericolo><?= csrf_field() ?><input type="hidden" name="azione" value="piantina_elimina"><input type="hidden" name="id" value="<?= (int)$wlpP['id'] ?>"><button class="btn btn-danger btn-sm" type="submit">Elimina questa piantina</button></form><?php endif; ?>
<script src="<?= h($wlpJs . (is_file($wlpJsFile) ? '?v=' . filemtime($wlpJsFile) : '')) ?>" defer></script>

<?php elseif ($wlpScheda === 'attesa'):
    $wlpListe = wl_liste();
    $wlpL = is_string($_GET['lista'] ?? null) && isset($wlpListe[$_GET['lista']]) ? $_GET['lista'] : (array_key_first($wlpListe) ?? '');
?>
<div class="form-card">
  <h3>Liste d'attesa</h3>
  <p class="wlp-sotto">Chi entra in lista dal widget <b>Lista d'attesa</b>. Per un evento dell'addon Eventi, quando si libera un posto il primo riceve da solo un link che vale qualche ora; se non lo usa, il posto passa al secondo. Per le altre liste lo offri tu con <b>Avvisa il primo</b>. Le persone stanno anche nei Contatti della newsletter, <b>senza essere iscritte</b>: ricevono solo le email della lista.</p>
  <?php if (!$wlpListe): ?><div class="empty-state">Ancora nessuno in lista.</div><?php else: ?>
  <ul><?php foreach ($wlpListe as $k => $x): ?><li><a href="locali.php?scheda=attesa&amp;lista=<?= h(rawurlencode($k)) ?>"<?= $k === $wlpL ? ' aria-current="page"' : '' ?>><?= h($x['titolo']) ?></a>: <?= $x['attesa'] ?> in attesa<?= $x['offerti'] ? ', 1 offerta aperta' : '' ?></li><?php endforeach; ?></ul>
  <?php endif; ?>
</div>
<?php if ($wlpL !== ''): $wlpChi = wl_lista($wlpL); $pos = 0; ?>
<div class="form-card" id="wlp-lista">
  <h3><?= h($wlpListe[$wlpL]['titolo']) ?></h3>
  <form method="post" class="wlp-azioni" style="margin-bottom:1rem"><?= csrf_field() ?><input type="hidden" name="azione" value="attesa_offri"><input type="hidden" name="lista" value="<?= h($wlpL) ?>"><button class="btn btn-primary btn-sm" type="submit">Avvisa il primo: si è liberato un posto</button></form>
  <table class="table"><thead><tr><th>#</th><th>Chi</th><th>Entrato</th><th>Stato</th><th>Azioni</th></tr></thead><tbody>
  <?php foreach ($wlpChi as $r): $inFila = in_array($r['stato'], ['attesa', 'offerto'], true); if ($inFila) $pos++; ?>
    <tr><td data-label="#"><?= $inFila ? $pos : '' ?></td><td data-label="Chi"><?= h((string)$r['nome']) ?><br><small><a href="mailto:<?= h((string)$r['email']) ?>"><?= h((string)$r['email']) ?></a></small></td>
      <td data-label="Entrato"><?= h(date('d/m/Y H:i', strtotime((string)$r['creato']))) ?></td>
      <td data-label="Stato"><span class="wlp-stato wlp-stato-<?= h((string)$r['stato']) ?>"><?= h(WL_STATI_ATTESA[$r['stato']] ?? (string)$r['stato']) ?></span><?= $r['stato'] === 'offerto' && $r['offerta_scade'] ? '<br><small>fino al ' . h(date('d/m H:i', strtotime((string)$r['offerta_scade']))) . '</small>' : '' ?></td>
      <td data-label="Azioni"><div class="wlp-azioni"><?php if ($inFila): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="attesa_stato"><input type="hidden" name="lista" value="<?= h($wlpL) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="stato" value="tolto"><button class="btn btn-secondary btn-sm" type="submit">Togli</button></form>
        <?php elseif (in_array($r['stato'], ['tolto', 'scaduto'], true)): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="attesa_stato"><input type="hidden" name="lista" value="<?= h($wlpL) ?>"><input type="hidden" name="id" value="<?= (int)$r['id'] ?>"><input type="hidden" name="stato" value="attesa"><button class="btn btn-secondary btn-sm" type="submit">Rimetti in lista</button></form><?php endif; ?></div></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</div>
<?php endif; ?>

<?php else: /* cap */ ?>
<div class="form-card">
  <h3>CAP e comuni chiesti</h3>
  <?php if (!wl_statistiche_accese()): ?>
  <p class="wlp-sotto">Il conteggio parte solo con l'addon <b>Statistiche</b> acceso (Impostazioni, Addon). Si conta solo il CAP o il comune scritto e la risposta (sì, forse, no), giorno per giorno: niente indirizzo IP, niente persona.</p>
  <?php else: $wlpCap = wl_cap_chiesti(90); ?>
  <p class="wlp-sotto">Quello che le persone hanno scritto nel widget <b>Arriviamo da te?</b> negli ultimi 90 giorni, prima i <b>non serviti</b>: se un CAP che non servite torna spesso, forse vale la pena arrivarci. Solo il testo scritto e la risposta, niente dati delle persone.</p>
  <?php if (!$wlpCap): ?><div class="empty-state">Ancora nessuna domanda.</div><?php else: ?>
  <table class="table"><thead><tr><th>CAP o comune</th><th>Risposta</th><th>Quante volte</th></tr></thead><tbody>
  <?php foreach ($wlpCap as $r): ?><tr><td data-label="CAP o comune"><?= h((string)$r['chiave']) ?></td><td data-label="Risposta"><?= h(['si' => 'Sì', 'forse' => 'Forse', 'no' => 'No, non servito'][$r['esito']] ?? (string)$r['esito']) ?></td><td data-label="Quante volte"><?= (int)$r['n'] ?></td></tr><?php endforeach; ?>
  </tbody></table><?php endif; endif; ?>
</div>
<?php endif; ?>
<?php require_once dirname(__DIR__) . '/admin/includes/admin-footer.php'; ?>
