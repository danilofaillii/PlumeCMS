<?php
/**
 * 3.4.0: i riquadri nuovi della dashboard, da aggiungere con "Personalizza la dashboard". Spenti di partenza: un sito che si aggiorna
 * vede la dashboard di prima. Si include dentro admin/index.php (usa $dbOn, $dbX, $dbPuo, $dbAdmin); ogni riquadro fa le sue query
 * solo se è acceso, e sono query leggere (LIMIT, conti per giorno, valori già ricordati). Nomi con il prefisso $_n e unset alla fine.
 */
if (!isset($dbOn, $dbX)) return;
$_nData = fn($s) => $s ? date('d/m H:i', strtotime((string)$s)) : '';

if ($dbOn('scorciatoie')): ?>
  <div class="db-scatola db-rq" id="rq-scorciatoie">
    <h3>Scorciatoie</h3>
    <div class="db-scorciatoie">
      <a class="btn btn-secondary btn-sm" href="editor.php?nuova=1&amp;tipo=pagine"><?= icona_svg('documento-piu', 'nav-svg') ?> Nuova pagina</a>
      <a class="btn btn-secondary btn-sm" href="editor.php?nuova=1&amp;tipo=articoli"><?= icona_svg('documento-testo', 'nav-svg') ?> Nuovo articolo</a>
<?php if ($dbPuo('media.php')): ?>      <a class="btn btn-secondary btn-sm" href="media.php"><?= icona_svg('immagine', 'nav-svg') ?> Media</a>
<?php endif; ?>
    </div>
    <?= $dbX('scorciatoie') ?>
  </div>
<?php endif;

// Articoli e pagine insieme, dal più recente: due query da 6 righe, unite qui.
if ($dbOn('ultimi-contenuti') || $dbOn('bozze')) {
    $_nPrendi = function (string $dove) {
        $out = [];
        foreach (['articoli' => 'articles', 'pagine' => 'pages'] as $tipo => $tab) {
            try {
                foreach (db()->query('SELECT id, title, updated_at, status FROM ' . tbl($tab) . ' WHERE cestino IS NULL' . $dove . ' ORDER BY updated_at DESC LIMIT 6')->fetchAll() as $r) $out[] = $r + ['tipo' => $tipo];
            } catch (Throwable $e) { error_log('dashboard, contenuti: ' . $e->getMessage()); }
        }
        usort($out, fn($a, $b) => strcmp((string)$b['updated_at'], (string)$a['updated_at']));
        return array_slice($out, 0, 6);
    };
    foreach (['ultimi-contenuti' => ['', 'Ultimi contenuti modificati', 'Ancora niente: scrivi la prima pagina o il primo articolo con Nuova pagina o + Articolo.'],
              'bozze' => [" AND status = 'draft'", 'Bozze da finire', 'Nessuna bozza: tutto quello che hai scritto è pubblicato o programmato.']] as $_nId => [$_nDove, $_nTit, $_nVuoto]) {
        if (!$dbOn($_nId)) continue;
        $_nRighe = $_nPrendi($_nDove); ?>
  <div class="db-scatola db-rq" id="rq-<?= $_nId ?>">
    <h3><?= h($_nTit) ?> <a href="contenuti.php?tipo=articoli<?= $_nId === 'bozze' ? '&amp;stato=bozza' : '' ?>">tutti</a></h3>
    <ul class="db-lista">
      <?php if (!$_nRighe): ?><li><span class="db-vuoto"><?= h($_nVuoto) ?></span></li><?php endif; ?>
      <?php foreach ($_nRighe as $_nr): ?><li><a href="contenuto.php?tipo=<?= $_nr['tipo'] ?>&amp;id=<?= (int)$_nr['id'] ?>"><?= h((string)$_nr['title'] !== '' ? (string)$_nr['title'] : '(senza titolo)') ?></a><small><?= $_nr['tipo'] === 'pagine' ? 'pagina' : 'articolo' ?><?= $_nId !== 'bozze' && $_nr['status'] === 'draft' ? ', bozza' : '' ?> &middot; <?= h($_nData($_nr['updated_at'])) ?></small></li><?php endforeach; ?>
    </ul>
    <?= $dbX($_nId) ?>
  </div>
<?php }
    unset($_nPrendi, $_nId, $_nDove, $_nTit, $_nVuoto, $_nRighe, $_nr);
}

if ($dbOn('messaggi-form')):
    $_nInv = [];
    try { $_nInv = db()->query('SELECT i.id, i.nome, i.email, i.creato, i.letto, m.nome AS form FROM ' . tbl('moduli_invii') . ' i LEFT JOIN ' . tbl('moduli') . ' m ON m.id = i.modulo_id ORDER BY i.id DESC LIMIT 6')->fetchAll(); } catch (Throwable $e) { error_log('dashboard, messaggi dei form: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-messaggi-form">
    <h3>Messaggi dei form recenti <a href="form-submissions.php">tutti</a></h3>
    <ul class="db-lista">
      <?php if (!$_nInv): ?><li><span class="db-vuoto">Ancora nessun messaggio. Quando qualcuno compila un form del sito, lo trovi qui e in Invii dei form.</span></li><?php endif; ?>
      <?php foreach ($_nInv as $_ni): $_nChi = trim((string)$_ni['nome']) !== '' ? (string)$_ni['nome'] : ((string)$_ni['email'] !== '' ? (string)$_ni['email'] : 'Senza nome'); ?><li><a href="form-submissions.php"><?= h($_nChi) ?><?= !(int)$_ni['letto'] ? ' <b class="db-nuovo">nuovo</b>' : '' ?></a><small><?= h((string)($_ni['form'] ?? '')) ?> &middot; <?= h($_nData($_ni['creato'])) ?></small></li><?php endforeach; ?>
    </ul>
    <?= $dbX('messaggi-form') ?>
  </div>
<?php unset($_nInv, $_ni, $_nChi); endif;

if ($dbOn('iscritti')):
    // Le iscrizioni delle ultime 8 settimane, una barra per settimana (dalla più vecchia). Un conto per giorno, al massimo 56 righe.
    $_nSett = array_fill(0, 8, 0);
    $_nOggi = strtotime('today');
    try {
        foreach (db()->query('SELECT DATE(creato) AS g, COUNT(*) AS n FROM ' . tbl('newsletter_iscritti') . ' WHERE creato >= DATE_SUB(CURDATE(), INTERVAL 55 DAY) GROUP BY DATE(creato)')->fetchAll() as $_nr) {
            $_nk = 7 - intdiv(max(0, (int)round(($_nOggi - strtotime((string)$_nr['g'])) / 86400)), 7);
            if ($_nk >= 0 && $_nk <= 7) $_nSett[$_nk] += (int)$_nr['n'];
        }
    } catch (Throwable $e) { error_log('dashboard, iscritti: ' . $e->getMessage()); }
    $_nMax = max(1, ...$_nSett);
    $_nTot = array_sum($_nSett); ?>
  <div class="db-scatola db-rq" id="rq-iscritti">
    <h3>Iscritti alla newsletter <a href="newsletter-contatti.php">contatti</a></h3>
    <div class="db-numeri">
      <div><b><?= (int)($nl['attivo'] ?? 0) ?></b><span>iscritti attivi</span></div>
      <div><b><?= $_nTot ?></b><span>nuovi in 8 settimane</span></div>
    </div>
    <ol class="db-barre" aria-label="Nuovi iscritti per settimana, dalla più vecchia">
<?php foreach ($_nSett as $_nk => $_nv): $_nDa = $_nOggi - (7 - $_nk) * 7 * 86400 - 6 * 86400; ?>
      <li><span class="db-barra" style="height:<?= max(3, (int)round($_nv / $_nMax * 80)) ?>px" aria-hidden="true"></span><b><?= $_nv ?></b><small><span class="sr-solo">settimana dal </span><?= date('d/m', $_nDa) ?></small></li>
<?php endforeach; ?>
    </ol>
    <?= $dbX('iscritti') ?>
  </div>
<?php unset($_nSett, $_nOggi, $_nr, $_nk, $_nv, $_nMax, $_nTot, $_nDa); endif;

if ($dbOn('visite-oggi')):
    $_nVis = null;
    try {
        $_nst = db()->prepare('SELECT COALESCE(SUM(visite), 0) FROM ' . tbl('stat_visite') . ' WHERE giorno = ?');
        $_nsp = db()->prepare('SELECT COUNT(*) FROM ' . tbl('stat_impronte') . ' WHERE giorno = ?');
        $_nVis = [];
        foreach (['oggi' => date('Y-m-d'), 'ieri' => date('Y-m-d', strtotime('-1 day'))] as $_nk => $_ng) {
            $_nst->execute([$_ng]); $_nsp->execute([$_ng]);
            $_nVis[$_nk] = [(int)$_nst->fetchColumn(), (int)$_nsp->fetchColumn()];
        }
    } catch (Throwable $e) { $_nVis = null; error_log('dashboard, visite: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-visite-oggi">
    <h3>Visite di oggi <a href="addon-pagina.php?a=statistiche&amp;p=visite">statistiche</a></h3>
    <?php if ($_nVis === null): ?><p class="db-vuoto">Le Statistiche non hanno ancora contato niente: le prime visite arrivano appena qualcuno apre il sito.</p>
    <?php else: ?><div class="db-numeri">
      <div><b><?= $_nVis['oggi'][0] ?></b><span>visite oggi</span></div>
      <div><b><?= $_nVis['oggi'][1] ?></b><span>visitatori oggi</span></div>
      <div><b><?= $_nVis['ieri'][0] ?></b><span>visite ieri</span></div>
    </div><?php endif; ?>
    <?= $dbX('visite-oggi') ?>
  </div>
<?php unset($_nVis, $_nst, $_nsp, $_nk, $_ng); endif;

if ($dbOn('spazio')):
    $_nSp = null;
    try { require_once dirname(__DIR__, 2) . '/includes/pulizia.php'; $_nSp = pulizia_spazio(); } catch (Throwable $e) { error_log('dashboard, spazio: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-spazio">
    <h3>Spazio usato <a href="pulizia.php">pulizia</a></h3>
    <?php if (!$_nSp): ?><p class="db-vuoto">Non sono riuscito a misurare lo spazio: aprilo dalla Pulizia.</p>
    <?php else: $_nFile = array_sum(array_map('intval', (array)$_nSp['file'])); ?><div class="db-numeri">
      <div><b><?= h(pulizia_peso((int)$_nSp['db_byte'])) ?></b><span>database</span></div>
      <div><b><?= h(pulizia_peso($_nFile)) ?></b><span>file<?= empty($_nSp['file_finito']) ? ' (almeno)' : '' ?></span></div>
      <div><b><?= h(pulizia_peso((int)($_nSp['liberabile']['byte'] ?? 0))) ?></b><span>si possono liberare</span></div>
    </div>
    <p class="hint">Misurato il <?= h(date('d/m/Y H:i', (int)$_nSp['quando'])) ?>; si rifà una volta al giorno.</p><?php endif; ?>
    <?= $dbX('spazio') ?>
  </div>
<?php unset($_nSp, $_nFile); endif;

if ($dbOn('palinsesto')):
    $_nCambi = [];
    try {
        if (get_setting('palinsesto_schema', '') !== '') {
            require_once dirname(__DIR__, 2) . '/includes/palinsesto.php';
            $_nAdesso = palinsesto_adesso();
            foreach (palinsesto_programmate() as $_nv) {
                if ($_nv['dal_ts'] > $_nAdesso) $_nCambi[] = [$_nv['dal_ts'], 'comincia', $_nv];
                elseif ($_nv['al_ts'] !== null && $_nv['al_ts'] > $_nAdesso) $_nCambi[] = [$_nv['al_ts'], 'finisce', $_nv];
            }
            usort($_nCambi, fn($a, $b) => $a[0] <=> $b[0]);
            $_nCambi = array_slice($_nCambi, 0, 5);
            $_nIds = array_values(array_unique(array_map(fn($c) => (int)$c[2]['contenuto_id'], $_nCambi)));
            $_nTitoli = [];
            if ($_nIds) foreach (db()->query('SELECT id, title FROM ' . tbl('pages') . ' WHERE id IN (' . implode(',', $_nIds) . ')')->fetchAll() as $_nr) $_nTitoli[(int)$_nr['id']] = (string)$_nr['title'];
        }
    } catch (Throwable $e) { $_nCambi = []; error_log('dashboard, palinsesto: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-palinsesto">
    <h3>Prossimi cambi del palinsesto <a href="palinsesto.php">palinsesto</a></h3>
    <ul class="db-lista">
      <?php if (!$_nCambi): ?><li><span class="db-vuoto">Nessun cambio in programma. Le versioni programmate delle pagine le prepari in Pagine, Palinsesto.</span></li><?php endif; ?>
      <?php foreach ($_nCambi as [$_nt, $_nCosa, $_nv]): ?><li><a href="palinsesto.php?id=<?= (int)$_nv['id'] ?>"><?= h($_nv['nome']) ?> (<?= h($_nTitoli[(int)$_nv['contenuto_id']] ?? 'pagina') ?>)</a><small><?= $_nCosa ?> <?= h(date('d/m H:i', $_nt)) ?></small></li><?php endforeach; ?>
    </ul>
    <?= $dbX('palinsesto') ?>
  </div>
<?php unset($_nCambi, $_nAdesso, $_nv, $_nIds, $_nTitoli, $_nr, $_nt, $_nCosa); endif;

if ($dbOn('link-rotti')):
    $_nRotti = null;
    try {
        require_once dirname(__DIR__, 2) . '/includes/seo.php';
        require_once dirname(__DIR__, 2) . '/includes/sito-seo.php';
        require_once dirname(__DIR__, 2) . '/includes/seo310-pannello.php';
        $_nStato = seo310_link_stato();
        $_nRotti = (array)($_nStato['voci'] ?? []);
    } catch (Throwable $e) { error_log('dashboard, link rotti: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-link-rotti">
    <h3>Link rotti <a href="seo-link.php#rotti">correggi</a></h3>
    <?php if ($_nRotti === null): ?><p class="db-vuoto">Non sono riuscito a leggere l'ultimo controllo: apri SEO e AEO, Salute dei link.</p>
    <?php elseif (!$_nRotti): ?><p class="db-vuoto"><?= (int)($_nStato['quando'] ?? 0) ? 'Nessun link interno rotto all\'ultimo controllo del ' . h(date('d/m/Y', (int)$_nStato['quando'])) . '.' : 'Il primo controllo arriva con il giro quotidiano; puoi farlo subito da SEO e AEO, Salute dei link.' ?></p>
    <?php else: ?><p class="hint"><?= count($_nRotti) ?> <?= count($_nRotti) === 1 ? 'link interno rotto' : 'link interni rotti' ?> all'ultimo controllo.</p>
    <ul class="db-lista"><?php foreach (array_slice($_nRotti, 0, 5) as $_nr): ?><li><span><?= h(mb_substr((string)($_nr['titolo'] ?? ''), 0, 60)) ?></span><small><?= h(mb_substr((string)($_nr['link'] ?? ''), 0, 40)) ?></small></li><?php endforeach; ?></ul><?php endif; ?>
    <?= $dbX('link-rotti') ?>
  </div>
<?php unset($_nRotti, $_nStato, $_nr); endif;

if ($dbOn('installazioni')):
    // 3.8.0: i siti plumeCMS online (visti in almeno due giorni, vivi negli ultimi 7), dal conteggio anonimo (includes/installazioni.php).
    $_nIn = null;
    try { require_once dirname(__DIR__, 2) . '/includes/installazioni.php'; $_nIn = installazioni_numeri(); } catch (Throwable $e) { error_log('dashboard, installazioni: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-installazioni">
    <h3>Installazioni di plumeCMS <a href="scaricabili.php#dl-installazioni">dettagli</a></h3>
    <?php if (!$_nIn): ?><p class="db-vuoto">Nessun sito si è ancora fatto vivo<?= ($_nDal = (string)get_setting('installazioni_azzerate', '')) !== '' ? ' dall\'azzeramento del ' . h(date('d/m/Y', strtotime($_nDal))) : '' ?>: i siti chiedono la versione una volta al giorno.</p>
    <?php else: ?><div class="db-numeri">
      <div><b><?= number_format($_nIn['online'], 0, ',', '.') ?></b><span>online adesso</span></div>
      <div><b><?= number_format($_nIn['nuove'], 0, ',', '.') ?></b><span>nuove in 7 giorni</span></div>
      <div><b><?= number_format($_nIn['una_volta'], 0, ',', '.') ?></b><span>visti una volta sola</span></div>
    </div>
<?php if (count($_nIn['storico']) > 1): $_nMx = max(1, ...array_column($_nIn['storico'], 'online')); ?>
    <ol class="db-barre" aria-label="Siti online giorno per giorno, dal più vecchio">
<?php foreach (array_slice($_nIn['storico'], -14) as $_nr): ?>
      <li><span class="db-barra" style="height:<?= max(3, (int)round($_nr['online'] / $_nMx * 80)) ?>px" aria-hidden="true"></span><b><?= (int)$_nr['online'] ?></b><small><span class="sr-solo">giorno </span><?= h(date('d/m', strtotime($_nr['giorno']))) ?></small></li>
<?php endforeach; ?>
    </ol>
<?php endif; ?>
<?php if ($_nIn['versioni']): ?>
    <ul class="db-lista"><?php foreach (array_slice($_nIn['versioni'], 0, 4, true) as $_nv => $_nn): ?><li><span>plumeCMS <?= h((string)$_nv) ?></span><small><?= (int)$_nn ?> <?= $_nn === 1 ? 'sito' : 'siti' ?></small></li><?php endforeach; ?></ul>
<?php endif; ?>
    <p class="hint">Online: si è fatto vivo negli ultimi 7 giorni e in almeno due giorni diversi. I siti di prova e in locale non si contano<?= $_nIn['dal'] !== '' ? '; conto ripartito il ' . h(date('d/m/Y', strtotime($_nIn['dal']))) : '' ?>.</p><?php endif; ?>
    <?= $dbX('installazioni') ?>
  </div>
<?php unset($_nIn, $_nMx, $_nr, $_nv, $_nn, $_nDal); endif;
if ($dbOn('moduli-sito')):
    // 3.9.0: i moduli personalizzati del sito, con lo stato e cosa fanno in breve (includes/moduli-sito.php).
    $_nMo = [];
    try { foreach (moduli_sito_nomi() as $_nm) { $_ns = moduli_sito_scheda($_nm); if ($_ns) $_nMo[] = $_ns; } } catch (Throwable $e) { error_log('dashboard, moduli: ' . $e->getMessage()); } ?>
  <div class="db-scatola db-rq" id="rq-moduli-sito">
    <h3>Moduli personalizzati <a href="moduli-personalizzati.php">apri</a></h3>
    <p>Questo sito ha <?= count($_nMo) === 1 ? 'un modulo scritto' : count($_nMo) . ' moduli scritti' ?> apposta per lui: codice che non arriva con plumeCMS e che gli aggiornamenti non toccano.</p>
    <ul class="db-lista"><?php foreach ($_nMo as $_ns): ?><li style="display:block"><a href="moduli-personalizzati.php?m=<?= h(rawurlencode($_ns['nome'])) ?>"><?= h($_ns['etichetta']) ?></a> <small class="badge <?= $_ns['fermo'] ? 'badge-draft' : 'badge-published' ?>"><?= $_ns['fermo'] ? 'Fermo' : 'Acceso' ?></small><br><small><?= h(moduli_sito_riassunto($_ns)) ?></small></li><?php endforeach; ?></ul>
    <p class="hint">Se qualcosa nel sito non va, apri il modulo: puoi vedere cosa fa e fermarlo per provare il sito senza di lui.</p>
    <?= $dbX('moduli-sito') ?>
  </div>
<?php unset($_nMo, $_nm, $_ns); endif;
unset($_nData);
