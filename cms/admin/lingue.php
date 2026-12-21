<?php
/**
 * Impostazioni > Lingue (3.16.0): la lingua principale, le lingue in più (con l'ordine), il selettore nella testata e le parole
 * fisse del sito da correggere. Motore in includes/lingue.php, manuale tecnico capitolo 108. Solo per l'amministratore; ogni azione
 * è un POST con il gettone. Spegnere una lingua non cancella niente: i suoi contenuti restano nel pannello e tornano accendendola.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/lingue.php';
require_admin();

$adminTitle = 'Lingue';
$utente = (string)($_SESSION['admin_username'] ?? '');

/** Quanti contenuti ha ogni lingua (pagine e articoli fuori dal cestino): [codice => n]; '' è la principale. */
function lingue_pannello_conti(): array {
    $c = [];
    if (!lingue_schema_pronto()) return $c;
    foreach (['pages', 'articles'] as $t) {
        foreach (db()->query('SELECT lingua, COUNT(*) n FROM ' . tbl($t) . ' WHERE cestino IS NULL GROUP BY lingua')->fetchAll() as $r) {
            $c[(string)$r['lingua']] = ($c[(string)$r['lingua']] ?? 0) + (int)$r['n'];
        }
    }
    return $c;
}

/** Un testo scritto dall'amministratore per una parola fissa: una riga, senza caratteri di controllo, al massimo 200 caratteri. */
function lingue_pannello_parola(string $s): string {
    $s = preg_replace('/[\x00-\x1F\x7F\x{2028}\x{2029}]/u', ' ', $s) ?? '';
    $s = preg_replace('/[\x{10000}-\x{10FFFF}]/u', '', $s) ?? ''; // niente caratteri a 4 byte (impostazioni in utf8 a 3 byte)
    return mb_substr(trim($s), 0, 200);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $vai = 'lingue.php';
    $cfg = lingue_cfg(true);
    if ($azione === 'salva') {
        $conti = lingue_pannello_conti();
        $traduzioni = array_sum(array_filter($conti, fn($k) => $k !== '', ARRAY_FILTER_USE_KEY));
        $principale = (string)($_POST['principale'] ?? $cfg['principale']);
        if (!isset(LINGUE_ELENCO[$principale])) $principale = $cfg['principale'];
        // La lingua principale si cambia solo finché non ci sono contenuti in altre lingue (altrimenti cambierebbe di posto).
        if ($principale !== $cfg['principale'] && $traduzioni > 0) {
            flash('error', 'La lingua principale non si cambia quando ci sono già contenuti in altre lingue: resta ' . lingue_nome($cfg['principale'], false) . '.');
            $principale = $cfg['principale'];
        }
        $scelte = [];
        foreach ((array)($_POST['extra'] ?? []) as $code) {
            $code = (string)$code;
            if (!isset(LINGUE_ELENCO[$code]) || $code === $principale) continue;
            $ord = (int)(($_POST['ordine'] ?? [])[$code] ?? 99);
            $scelte[$code] = max(1, min(99, $ord));
        }
        asort($scelte, SORT_NUMERIC);
        $extra = array_slice(array_keys($scelte), 0, LINGUE_MAX_EXTRA);
        if (count($scelte) > LINGUE_MAX_EXTRA) flash('error', 'Al massimo ' . LINGUE_MAX_EXTRA . ' lingue in più: tenute le prime ' . LINGUE_MAX_EXTRA . '.');
        try {
            if ($extra && !lingue_schema_pronto()) lingue_installa();
            lingue_salva_cfg(['principale' => $principale, 'extra' => $extra, 'header' => !empty($_POST['header'])]);
            $spente = array_diff($cfg['extra'], $extra);
            sicurezza_log('impostazioni', $utente, (int)($_SESSION['admin_user_id'] ?? 0), 'lingue: principale ' . $principale . ', in più ' . ($extra ? implode(', ', $extra) : 'nessuna'));
            if (function_exists('pp_svuota')) pp_svuota('lingue');
            $msg = $extra ? 'Lingue salvate. Il sito ora è in ' . implode(', ', array_map(fn($l) => lingue_nome($l, false), lingue_tutte())) . '.' : 'Lingue salvate: il sito ha una lingua sola, come prima.';
            if ($spente) $msg .= ' Le pagine in ' . implode(', ', array_map(fn($l) => lingue_nome($l, false), $spente)) . ' restano nel pannello e non escono sul sito finché non riaccendi la lingua.';
            flash('success', $msg);
        } catch (Throwable $e) {
            error_log('lingue (salva): ' . $e->getMessage());
            flash('error', 'Non sono riuscito a preparare il database per le lingue: ' . $e->getMessage());
        }
    } elseif ($azione === 'parole') {
        $code = (string)($_POST['lingua'] ?? '');
        if (in_array($code, lingue_tutte(), true)) {
            $tutte = json_decode((string)get_setting('lingue_parole', ''), true);
            if (!is_array($tutte)) $tutte = [];
            $chiavi = lingue_parole_chiavi();
            $mie = [];
            foreach ((array)($_POST['parola'] ?? []) as $i => $v) {
                $k = $chiavi[(int)$i] ?? null;
                if ($k === null || !is_string($v)) continue;
                $v = lingue_pannello_parola($v);
                if ($v !== '') $mie[$k] = $v;
            }
            $tutte[$code] = $mie;
            save_setting('lingue_parole', json_encode($tutte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            sicurezza_log('impostazioni', $utente, (int)($_SESSION['admin_user_id'] ?? 0), 'lingue: parole fisse in ' . $code . ' (' . count($mie) . ' corrette)');
            flash('success', count($mie) ? 'Parole salvate: ' . count($mie) . ' scritte da te in ' . lingue_nome($code, false) . '.' : 'Parole salvate: in ' . lingue_nome($code, false) . ' valgono quelle di partenza.');
            $vai = 'lingue.php?parole=' . rawurlencode($code) . '#parole';
        } else {
            flash('error', 'Questa lingua non è accesa.');
        }
    }
    header('Location: ' . $vai, true, 303);
    exit;
}

$cfg = lingue_cfg(true);
$conti = lingue_pannello_conti();
$traduzioni = array_sum(array_filter($conti, fn($k) => $k !== '', ARRAY_FILTER_USE_KEY));
$ordine = array_flip($cfg['extra']);
$codeParole = (string)($_GET['parole'] ?? ($cfg['extra'][0] ?? $cfg['principale']));
if (!in_array($codeParole, lingue_tutte(), true)) $codeParole = $cfg['principale'];
$chiavi = lingue_parole_chiavi();
$partenza = $codeParole === 'it' ? [] : (static function (string $f) { return is_file($f) ? include $f : []; })(dirname(__DIR__) . '/includes/lingue/' . $codeParole . '.php');
$corrette = (array)((json_decode((string)get_setting('lingue_parole', ''), true) ?: [])[$codeParole] ?? []);

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.lg-largo{max-width:900px}
.lg-largo > .form-card{margin-bottom:1.4rem}
.lg-nota{font-size:.88rem;color:var(--text-muted);line-height:1.55;margin:.4rem 0 0}
.lg-griglia{display:grid;grid-template-columns:repeat(auto-fill,minmax(230px,1fr));gap:.5rem .9rem;margin:.6rem 0}
.lg-voce{display:flex;align-items:center;gap:.55rem;min-height:44px;border:1px solid var(--border);border-radius:8px;padding:.2rem .6rem;background:var(--surface)}
.lg-voce input[type=checkbox]{width:1.15rem;height:1.15rem;flex:0 0 auto}
.lg-voce label{flex:1 1 auto;cursor:pointer;margin:0;font-weight:600}
.lg-voce label small{display:block;font-weight:400;color:var(--text-muted)}
.lg-voce input[type=number]{width:4.2rem;min-height:36px}
.lg-spunta{display:flex;gap:.6rem;align-items:flex-start;min-height:44px;margin:.6rem 0 .2rem;cursor:pointer}
.lg-spunta input{flex:0 0 auto;width:1.15rem;height:1.15rem;margin-top:.2rem}
.lg-spunta span{font-weight:600}
.lg-conti{display:flex;flex-wrap:wrap;gap:.6rem 1.6rem;margin:.4rem 0}
.lg-conti div b{display:block;font-size:1.4rem;color:var(--text)}
.lg-conti div span{color:var(--text-muted);font-size:.86rem}
.lg-parole{width:100%;border-collapse:collapse;margin-top:.6rem}
.lg-parole th,.lg-parole td{border-bottom:1px solid var(--border);padding:.45rem .4rem;text-align:left;vertical-align:middle;font-size:.9rem}
.lg-parole td:first-child{width:42%;color:var(--text)}
.lg-parole input{width:100%;min-height:40px}
.lg-schede{display:flex;flex-wrap:wrap;gap:.4rem;margin:.4rem 0 .2rem}
.lg-schede a{display:inline-flex;align-items:center;min-height:40px;padding:0 .8rem;border:1px solid var(--border);border-radius:999px;text-decoration:none;color:var(--text)}
.lg-schede a[aria-current]{background:var(--coral);border-color:var(--coral);color:var(--su-accento);font-weight:600}
.lg-azioni{display:flex;flex-wrap:wrap;gap:.6rem;align-items:center;margin-top:1rem}
@media (max-width:640px){.lg-parole td:first-child{width:auto}.lg-parole tr{display:grid;grid-template-columns:1fr}.lg-parole th{display:none}}
</style>
<div class="lg-largo">

<form method="post" class="form-card" id="lingue-sito">
  <h3>Le lingue del sito</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="salva">
  <p class="lg-nota" style="margin-top:0">La lingua principale usa gli indirizzi di sempre (<code>/chi-siamo/</code>). Ogni lingua in più ha i suoi indirizzi con la sigla davanti: <code>/en/</code> per la home inglese, <code>/en/about-us/</code> per una pagina. Una pagina che non è ancora tradotta non esce in quella lingua. Con una lingua sola il sito resta com'è.</p>
  <div class="form-group" style="margin-top:1rem">
    <label for="lg-principale">Lingua principale</label>
    <select id="lg-principale" name="principale" aria-describedby="lg-principale-aiuto"<?= $traduzioni > 0 ? ' disabled' : '' ?>>
      <?php foreach (LINGUE_ELENCO as $code => $l): ?><option value="<?= h($code) ?>"<?= $cfg['principale'] === $code ? ' selected' : '' ?>><?= h($l[1]) ?><?= $l[0] !== $l[1] ? ' (' . h($l[0]) . ')' : '' ?></option><?php endforeach; ?>
    </select>
    <?php if ($traduzioni > 0): ?><input type="hidden" name="principale" value="<?= h($cfg['principale']) ?>"><?php endif; ?>
    <p class="hint" id="lg-principale-aiuto"><?= $traduzioni > 0 ? 'Non si cambia: ci sono già contenuti in altre lingue.' : 'La lingua in cui è scritto il sito di oggi.' ?></p>
  </div>
  <fieldset style="border:0;padding:0;margin:1rem 0 0">
    <legend style="font-weight:600">Lingue in più</legend>
    <p class="hint" style="margin:.2rem 0 .4rem">Spunta le lingue da accendere e scrivi il numero per l'ordine in cui le mostra il selettore. Al massimo <?= (int)LINGUE_MAX_EXTRA ?>. Spegnere una lingua non cancella niente.</p>
    <div class="lg-griglia">
      <?php $i = 0; foreach (LINGUE_ELENCO as $code => $l): if ($code === $cfg['principale']) continue; $acc = isset($ordine[$code]); ?>
        <div class="lg-voce">
          <input type="checkbox" name="extra[]" value="<?= h($code) ?>" id="lg-x-<?= h($code) ?>"<?= $acc ? ' checked' : '' ?>>
          <label for="lg-x-<?= h($code) ?>"><span lang="<?= h($code) ?>"><?= h($l[0]) ?></span><small><?= h($l[1]) ?>, indirizzi /<?= h($code) ?>/<?= isset($conti[$code]) ? ', ' . (int)$conti[$code] . ' contenuti' : '' ?></small></label>
          <input type="number" name="ordine[<?= h($code) ?>]" min="1" max="99" value="<?= $acc ? (int)$ordine[$code] + 1 : 10 + (++$i) ?>" aria-label="Ordine di <?= h($l[1]) ?>">
        </div>
      <?php endforeach; ?>
    </div>
  </fieldset>
  <label class="lg-spunta"><input type="checkbox" name="header" value="1" id="lg-header"<?= $cfg['header'] ? ' checked' : '' ?> aria-describedby="lg-header-aiuto"> <span>Mostra il selettore delle lingue sopra la testata</span></label>
  <p class="hint" id="lg-header-aiuto">Una fascia sottile in cima a ogni pagina con le lingue, ognuna scritta nella sua lingua. In alternativa metti il widget Lingue dove vuoi (nell'header fatto con l'editor, nel piede, in una pagina).</p>
  <div class="lg-azioni"><button type="submit" class="btn btn-primary">Salva le lingue</button></div>
</form>

<?php if ($cfg['extra']): ?>
<section class="form-card" id="riepilogo">
  <h3>Contenuti per lingua</h3>
  <div class="lg-conti">
    <?php foreach (lingue_tutte() as $l): $k = $l === $cfg['principale'] ? '' : $l; ?>
      <div><b><?= (int)($conti[$k] ?? 0) ?></b><span><?= h(lingue_nome($l, false)) ?><?= $k === '' ? ' (principale)' : '' ?></span></div>
    <?php endforeach; ?>
  </div>
  <p class="lg-nota">Per tradurre una pagina o un articolo apri la sua scheda: nel riquadro Lingua c'è "Crea la versione in ...". La copia nasce in bozza, con lo stesso disegno, da tradurre. Gli elenchi di <a href="contenuti.php?tipo=pagine">Pagine</a> e <a href="contenuti.php?tipo=articoli">Articoli</a> mostrano le sigle delle traduzioni e si filtrano per lingua. Il menu di ogni lingua si fa in <a href="menu.php">Menu di navigazione</a>.</p>
  <p class="lg-nota">Restano in una lingua sola: newsletter ed email, form avanzati e moduli di iscrizione, CRM, negozio, prenotazioni, eventi e gli altri addon. Le loro pagine escono nella lingua principale.</p>
</section>

<form method="post" class="form-card" id="parole">
  <h3>Le parole fisse del sito</h3>
  <?= csrf_field() ?><input type="hidden" name="azione" value="parole"><input type="hidden" name="lingua" value="<?= h($codeParole) ?>">
  <p class="lg-nota" style="margin-top:0">Sono le parole che il sito scrive da solo: "Vai al contenuto", "Precedenti", "Cerca", la pagina che non c'è, i mesi delle date. Per inglese, tedesco, francese e spagnolo sono già tradotte; per le altre lingue scrivile qui. Una casella vuota usa la parola di partenza.</p>
  <nav class="lg-schede" aria-label="Lingua delle parole">
    <?php foreach (lingue_tutte() as $l): ?><a href="lingue.php?parole=<?= h($l) ?>#parole"<?= $l === $codeParole ? ' aria-current="page"' : '' ?>><?= h(lingue_nome($l, false)) ?></a><?php endforeach; ?>
  </nav>
  <table class="lg-parole">
    <thead><tr><th scope="col">Parola in italiano</th><th scope="col">In <?= h(lingue_nome($codeParole, false)) ?></th></tr></thead>
    <tbody>
      <?php foreach ($chiavi as $i => $k): $base = (string)($partenza[$k] ?? ($codeParole === 'it' ? $k : '')); ?>
        <tr><td id="lg-p-<?= (int)$i ?>"><?= h(str_starts_with($k, 'mese:') ? 'Mese: ' . substr($k, 5) : ($k === 'data:forma' ? 'Forma della data ({g} giorno, {mese}, {a} anno)' : $k)) ?></td>
          <td><input type="text" name="parola[<?= (int)$i ?>]" value="<?= h((string)($corrette[$k] ?? '')) ?>" placeholder="<?= h($base) ?>" maxlength="200" aria-labelledby="lg-p-<?= (int)$i ?>"></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  <div class="lg-azioni"><button type="submit" class="btn btn-primary">Salva le parole in <?= h(lingue_nome($codeParole, false)) ?></button></div>
</form>
<?php endif; ?>

</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
