<?php
/**
 * 3.13.0: la pagina dell'editor delle email a blocchi, con due ingressi: il pannello (admin/newsletter-design.php) e lo spazio di
 * un professionista (addon Spazi dei professionisti, /spazio/email/<id>/editor/). Un solo editor: stessa vista, stesse azioni,
 * stesso script (admin/assets/newsletter-design.js); chi la apre dice cosa si salva, dove e con quali permessi (le chiusure in
 * $o). Il design si pulisce sempre con nd_pulisci() e nd_design(). Manuale tecnico, capitoli 21 e 101.
 */
require_once __DIR__ . '/newsletter-design.php';

/**
 * Le azioni in POST dell'editor (rispondono in JSON ed escono). $o:
 *   csrf_ok        bool, il gettone giusto (lo controlla chi apre la pagina, con il suo)
 *   modificabile   bool
 *   salva          fn(array $design): string   '' se salvato, altrimenti il messaggio
 *   anteprima      fn(array $design): array    [oggetto, html]
 *   modello        fn(string $nome, array $design, bool $attivo): array|null   la risposta di "Salva come modello" (null: non c'è)
 */
function nd_pagina_post(array $o): never {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    if (empty($o['csrf_ok'])) { http_response_code(403); exit(json_encode(['errore' => 'Sessione scaduta: ricarica la pagina (le modifiche non salvate restano nella tela finché non la chiudi).'])); }
    $risposta = function (array $r) { echo json_encode($r + ['sezioni' => nd_sezioni()], JSON_UNESCAPED_UNICODE); exit; };
    $leggi = function (string $k): ?array {
        $j = is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        if (strlen($j) > ND_MAX_JSON) return null;
        $a = json_decode($j, true, 16);
        return is_array($a) ? $a : null;
    };
    $azione = is_string($_POST['azione'] ?? null) ? $_POST['azione'] : '';
    $d = [];
    if (in_array($azione, ['salva', 'anteprima', 'modello'], true)) {
        $in = $leggi('design');
        if (!$in) $risposta(['errore' => 'Il design non è leggibile o è troppo grande: ricarica la pagina e riprova.']);
        $d = nd_pulisci($in);
    }
    switch ($azione) {
        case 'salva':
            if (empty($o['modificabile'])) $risposta(['errore' => 'Questa email è già partita: il design non si cambia più.']);
            $e = ($o['salva'])($d);
            $risposta($e === '' ? ['ok' => true, 'ora' => date('H:i'), 'design' => $d] : ['errore' => $e]);
        case 'anteprima':
            [$ogg, $html] = ($o['anteprima'])($d);
            $risposta(['html' => $html, 'oggetto' => $ogg]);
        case 'modello':
            $r = isset($o['modello']) ? ($o['modello'])(is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '', $d, !empty($_POST['attivo'])) : null;
            $risposta($r ?? ['errore' => 'Azione sconosciuta.']);
        case 'sezione_salva':
            $r = nd_sezione_crea(is_string($_POST['nome'] ?? null) ? $_POST['nome'] : '', $leggi('sezione'), !empty($_POST['sincronizzata']));
            $risposta(is_int($r) ? ['ok' => true, 'id' => $r] : ['errore' => $r]);
        case 'sezione_aggiorna':
            $r = nd_sezione_aggiorna((int)($_POST['id'] ?? 0), $leggi('sezione'));
            $risposta(is_array($r) ? ['ok' => true, 'messaggio' => 'Sezione aggiornata ovunque: ' . $r[0] . ($r[0] === 1 ? ' campagna in bozza' : ' campagne in bozza') . ' e ' . $r[1] . ($r[1] === 1 ? ' modello' : ' modelli') . '. Le campagne già partite restano come sono.'] : ['errore' => $r]);
        case 'sezione_elimina':
            nd_sezione_elimina((int)($_POST['id'] ?? 0));
            $risposta(['ok' => true]);
    }
    $risposta(['errore' => 'Azione sconosciuta.']);
}

/** I dati per lo script dell'editor (il JSON di #nd-dati). */
function nd_pagina_dati(array $design, bool $campagna, bool $modificabile, string $csrf): array {
    $colori = [];
    foreach ((function () { require_once __DIR__ . '/editor.php'; return editor_globali()['colori'] ?? []; })() as $g) if (nd_colore($g['valore'] ?? '')) $colori[] = ['nome' => (string)$g['nome'], 'valore' => nd_colore($g['valore'])];
    return [
        'design' => $design, 'stile' => nd_spec_stile(), 'sezione' => nd_spec_sezione(), 'blocchi' => nd_spec_blocchi(),
        'layout' => ND_LAYOUT, 'reti' => ND_RETI, 'font' => ND_FONT, 'icone' => nd_asset('email/'), 'colori' => $colori, 'sezioni' => nd_sezioni(),
        'indirizzo' => nl_prop() > 0 ? '' : newsletter_indirizzo_azienda(), 'campagna' => $campagna, 'modificabile' => $modificabile, 'csrf' => $csrf, 'spazio' => nl_prop() > 0,
    ];
}

/**
 * La pagina dell'editor (HTML completo). $v:
 *   nome, sottotitolo, indietro (indirizzo), torna (testo), modificabile, partita (avviso "già partita"), come_modello (pulsante),
 *   dati (nd_pagina_dati), file fn(string $rel): string (l'indirizzo di un file di admin/, già con la versione), aspetto,
 *   link_sito (bool: "Scegli dal sito", solo nel pannello), testa (HTML in più nella testa), nonce (per lo spazio)
 */
function nd_pagina_vista(array $v): void {
    $f = $v['file'];
    $hh = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="it" data-pannello="<?= $hh($v['aspetto'] ?? 'aria') ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Editor dell'email: <?= $hh($v['nome']) ?></title>
<link rel="stylesheet" href="<?= $f('assets/quill/quill.snow.css') ?>">
<link rel="stylesheet" href="<?= $f('assets/css/aspetti.css') ?>">
<link rel="stylesheet" href="<?= $f('assets/css/admin.css') ?>">
<link rel="stylesheet" href="<?= $f('assets/editor/editor.css') ?>">
<?php if (!empty($v['link_sito'])): ?><link rel="stylesheet" href="<?= $f('assets/css/scegli-link.css') ?>">
<?php endif; ?>
<link rel="stylesheet" href="<?= $f('assets/newsletter-design.css') ?>">
<?= $v['testa'] ?? '' ?>
<meta name="pn-csrf" content="<?= $hh($v['dati']['csrf']) ?>">
<script src="<?= $f('assets/campi-protetti.js') ?>"></script>
</head>
<body class="ed-app nd-app">
<a class="admin-salta" href="#nd-tela">Vai alla tela dell'email</a>
<header class="ed-barra">
  <a class="ed-indietro" href="<?= $hh($v['indietro']) ?>" aria-label="<?= $hh($v['torna']) ?>" title="<?= $hh($v['torna']) ?>">&larr;</a>
  <div class="ed-nome"><b><?= $hh($v['nome']) ?></b><small><?= $v['sottotitolo'] ?></small></div>
  <div class="ed-misure nd-misure" role="group" aria-label="Larghezza della tela">
    <button type="button" data-nd-misura="pc" class="attivo" aria-pressed="true" title="Come su un computer">&#128421;<span class="sr-solo">Computer</span></button>
    <button type="button" data-nd-misura="tel" aria-pressed="false" title="Come su un telefono (390 px)">&#9647;<span class="sr-solo">Telefono</span></button>
  </div>
  <div class="ed-storia">
    <button type="button" id="nd-annulla" title="Annulla (Ctrl+Z)" aria-label="Annulla l'ultima modifica" disabled>&#8630;</button>
    <button type="button" id="nd-ripeti" title="Ripeti (Ctrl+Y)" aria-label="Ripeti la modifica annullata" disabled>&#8631;</button>
  </div>
  <span class="ed-stato" id="nd-stato" role="status"></span>
  <button type="button" class="ed-b" id="nd-anteprima">Anteprima</button>
  <?php if (!empty($v['come_modello'])): ?><button type="button" class="ed-b nd-largo" id="nd-come-modello">Salva come modello</button><?php endif; ?>
  <button type="button" class="ed-b ed-b-primo" id="nd-salva"<?= !empty($v['modificabile']) ? '' : ' disabled' ?>>Salva</button>
</header>
<?php if (!empty($v['partita'])): ?><p class="nd-avviso" role="status">Questa email è già partita: puoi guardare il design ma non cambiarlo. Per una nuova versione usa «Duplica» nell'elenco.</p><?php endif; ?>
<div class="ed-corpo">
  <aside class="ed-pannello" aria-label="Pannello dell'editor">
    <nav class="ed-schede-pannello" role="tablist" aria-label="Pannello dell'editor">
      <button type="button" role="tab" id="nd-scheda-contenuti" aria-controls="nd-p-contenuti" data-nd-scheda="contenuti" class="attivo" aria-selected="true" tabindex="0">Contenuti</button>
      <button type="button" role="tab" id="nd-scheda-modifica" aria-controls="nd-p-modifica" data-nd-scheda="modifica" aria-selected="false" tabindex="-1">Modifica</button>
      <button type="button" role="tab" id="nd-scheda-stile" aria-controls="nd-p-stile" data-nd-scheda="stile" aria-selected="false" tabindex="-1">Stile</button>
      <button type="button" role="tab" id="nd-scheda-salvati" aria-controls="nd-p-salvati" data-nd-scheda="salvati" aria-selected="false" tabindex="-1">Salvati</button>
    </nav>
    <section class="ed-pannello-vista" id="nd-p-contenuti" role="tabpanel" aria-labelledby="nd-scheda-contenuti">
      <p class="ed-aiuto ed-aiuto-sopra">Trascina un blocco o una sezione nella tela, oppure fai clic (o premi Invio): entra dopo l'elemento selezionato.</p>
      <h2 class="nd-titoletto">Blocchi</h2>
      <div class="ed-griglia-widget" id="nd-tavolozza-blocchi"></div>
      <h2 class="nd-titoletto">Sezioni a colonne</h2>
      <div class="nd-griglia-sezioni" id="nd-tavolozza-sezioni"></div>
    </section>
    <section class="ed-pannello-vista" id="nd-p-modifica" role="tabpanel" aria-labelledby="nd-scheda-modifica" hidden>
      <div class="ed-modifica-testa"><b id="nd-modifica-nome">Niente selezionato</b></div>
      <div id="nd-controlli"><p class="ed-aiuto">Fai clic su un blocco o su una sezione della tela per cambiarli.</p></div>
    </section>
    <section class="ed-pannello-vista" id="nd-p-stile" role="tabpanel" aria-labelledby="nd-scheda-stile" hidden>
      <p class="ed-aiuto ed-aiuto-sopra">Lo stile vale per tutta l'email: ogni blocco lo segue, se non ha un colore suo.</p>
      <div id="nd-controlli-stile"></div>
    </section>
    <section class="ed-pannello-vista" id="nd-p-salvati" role="tabpanel" aria-labelledby="nd-scheda-salvati" hidden>
      <p class="ed-aiuto ed-aiuto-sopra">Le sezioni salvate si riusano in ogni email. Quelle sincronizzate, se le cambi e premi «Aggiorna in tutte le email», cambiano in ogni campagna in bozza e in ogni modello che le usa.</p>
      <div id="nd-elenco-salvati"></div>
    </section>
  </aside>
  <main class="ed-tela-cornice nd-cornice" id="nd-cornice">
    <div class="nd-fondo" id="nd-fondo"><div class="nd-tela" id="nd-tela" tabindex="-1" aria-label="L'email"></div></div>
  </main>
</div>

<dialog id="nd-dlg-anteprima" class="ed-dialogo ed-dialogo-largo" aria-labelledby="nd-anteprima-titolo">
  <h2 id="nd-anteprima-titolo">Anteprima dell'email</h2>
  <p class="ed-aiuto">Così la riceve chi legge (con il nome «Giulia» al posto dei dati veri). <span id="nd-anteprima-oggetto"></span></p>
  <div class="ed-misure nd-misure-anteprima" role="group" aria-label="Larghezza dell'anteprima">
    <button type="button" data-nd-ant="pc" class="attivo" aria-pressed="true">Computer</button><button type="button" data-nd-ant="tel" aria-pressed="false">Telefono</button>
  </div>
  <div class="nd-ant-cornice"><iframe id="nd-anteprima-iframe" title="Anteprima dell'email" sandbox></iframe></div>
  <div class="ed-dialogo-azioni"><button type="button" class="ed-b" data-chiudi-dialogo="#nd-dlg-anteprima">Chiudi</button></div>
</dialog>
<dialog id="nd-dlg-nome" class="ed-dialogo" aria-labelledby="nd-nome-titolo">
  <form method="dialog" id="nd-form-nome">
    <h2 id="nd-nome-titolo">Salva</h2>
    <label>Nome<input name="nome" id="nd-nome-campo" required maxlength="150"></label>
    <label class="ed-spunta"><input type="checkbox" name="spunta" id="nd-nome-spunta" checked> <span id="nd-nome-spunta-testo"></span></label>
    <p class="ed-aiuto" id="nd-nome-aiuto"></p>
    <p class="ed-errore" id="nd-nome-errore" role="alert" hidden></p>
    <div class="ed-dialogo-azioni"><button type="button" class="ed-b" data-chiudi-dialogo="#nd-dlg-nome">Annulla</button><button type="submit" class="ed-b ed-b-primo" id="nd-nome-ok">Salva</button></div>
  </form>
</dialog>

<script id="nd-dati" type="application/json"><?= str_replace('</', '<\/', json_encode($v['dati'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></script>
<script src="<?= $f('assets/pannello.js') ?>"></script>
<script src="<?= $f('assets/quill/quill.js') ?>"></script>
<script src="<?= $f('assets/editor/Sortable.min.js') ?>"></script>
<?php if (!empty($v['link_sito'])): ?><script src="<?= $f('assets/scegli-link.js') ?>"></script>
<?php endif; ?>
<script src="<?= $f('assets/newsletter-design.js') ?>"></script>
</body>
</html>
<?php
}
