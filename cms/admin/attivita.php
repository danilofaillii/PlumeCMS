<?php
/**
 * Impostazioni > Dati dell'attività (3.1.0, pacchetto B): i dati legali e dell'attività in un posto solo, e la riga che
 * esce in fondo a ogni pagina del sito. Solo amministratore. Motore in includes/attivita-dati.php e attivita-piede.php.
 *
 * Niente doppioni: nome, ragione sociale e Partita IVA sono quelli di SEO e AEO ("Chi sei sul web"); indirizzo, telefono,
 * email, scheda sulla mappa e fascia di prezzo sono quelli della sede principale (SEO e AEO > Sedi) se c'è, altrimenti quelli
 * dell'Organizzazione. Cambiarli qui li cambia anche là. Il resto (codice fiscale, REA, PEC, pagamenti, prenotazioni,
 * privacy e cookie, la riga in fondo al sito) sta nell'impostazione attivita_dati.
 */
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/admin-functions.php';
require_once dirname(__DIR__) . '/includes/sito-seo.php';
require_once dirname(__DIR__) . '/includes/seo.php';
require_once dirname(__DIR__) . '/includes/sedi.php';
require_once dirname(__DIR__) . '/includes/seo-aeo.php';
require_once dirname(__DIR__) . '/includes/contenuti.php';
require_once dirname(__DIR__) . '/includes/attivita-piede.php';
require_admin();
$adminTitle = 'Dati dell\'attività';
$errori = [];
$valori = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $azione = (string)($_POST['azione'] ?? '');
    $autore = (string)(current_user()['username'] ?? '');
    try {
        switch ($azione) {
            case 'salva':
                $in = is_array($_POST['at'] ?? null) ? $_POST['at'] : [];
                $s = fn(string $k, int $max) => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]+/u', ' ', strip_tags(is_scalar($in[$k] ?? null) ? (string)$in[$k] : ''))), 0, $max);
                $org = seo_cfg()['org'];
                $val = [];
                // 1. Chi è l'attività: nome, ragione sociale, Partita IVA (gruppo org della configurazione SEO).
                $nome = attivita_testo($in['nome'] ?? '', 160);
                if ($nome === '') $errori['nome'] = 'Scrivi il nome dell\'attività: è quello che Google mostra.'; else $val['nome'] = $nome;
                $val['nome_legale'] = attivita_testo($in['ragione'] ?? '', 160);
                $piva = $s('piva', 30);
                if ($piva !== '' && seo_aeo_piva($piva) === '') $errori['piva'] = 'Partita IVA: scrivi le 11 cifre (anche con IT davanti) o il numero europeo con la sigla del paese.';
                else $val['piva'] = $piva === '' ? '' : seo_aeo_piva($piva);
                // 2. Dove e come contattarvi: la sede principale se c'è, altrimenti l'Organizzazione (o una sede nuova con la città).
                $tel = (string)preg_replace('/[^\d\s+().\/-]/', '', $s('telefono', 40));
                $email = $s('email', 120);
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errori['email'] = 'L\'email non sembra giusta: controlla che abbia la @ e il punto, per esempio info@esempio.it.'; $email = null; }
                $mappa = $s('mappa', 500);
                $sede = sedi_principale();
                if ($sede) {
                    $nuova = $sede;
                    foreach (['via' => 120, 'cap' => 10, 'citta' => 80, 'provincia' => 40] as $k => $max) $nuova[$k] = $s($k, $max);
                    if ($nuova['citta'] === '') { $errori['citta'] = 'La città della sede principale non può restare vuota: serve a Google e ai titoli.'; $nuova['citta'] = $sede['citta']; }
                    $nuova['telefono'] = $tel;
                    if ($email !== null) $nuova['email'] = $email;
                    if ($mappa !== '' && !sedi_link_google_ok($mappa)) $errori['mappa'] = 'Il link alla scheda deve cominciare con https:// ed essere di Google: google.com, g.page oppure maps.app.goo.gl.';
                    else $nuova['google_scheda'] = $mappa;
                    $nuova['prezzo'] = in_array((string)($in['prezzo'] ?? ''), SEDI_PREZZI, true) ? (string)$in['prezzo'] : $sede['prezzo'];
                    sedi_salva($nuova);
                } elseif ($s('citta', 80) !== '') {
                    $v = sedi_valida(['nome' => $nome !== '' ? $nome : $org['nome'], 'tipo' => (string)($in['tipo'] ?? ''), 'tipo_testo' => (string)($in['tipo_testo'] ?? ''),
                        'via' => $s('via', 120), 'cap' => $s('cap', 10), 'citta' => $s('citta', 80), 'provincia' => $s('provincia', 40), 'paese' => 'Italia',
                        'telefono' => $tel, 'email' => (string)$email, 'google_scheda' => $mappa, 'prezzo' => (string)($in['prezzo'] ?? ''), 'principale' => 1]);
                    foreach ($v['errori'] as $k => $m) $errori[$k === 'google_scheda' ? 'mappa' : $k] = $m;
                    if (!$v['errori']) sedi_salva($v['sede']);
                } else {
                    $val['telefono'] = $tel;
                    if ($email !== null) $val['email'] = $email;
                    $val['indirizzo'] = $s('via', 200);
                    [$u, $e] = seo_aeo_profilo_valida('p_google', $mappa);
                    if ($e !== '') $errori['mappa'] = 'Il link alla scheda deve cominciare con https:// ed essere di Google: google.com, g.page oppure maps.app.goo.gl.'; else $val['p_google'] = $u;
                }
                seo_salva('org', $val);
                // 3. Il resto: codice fiscale, REA, PEC, pagamenti, prenotazioni, pagine, la riga in fondo al sito.
                $prima = attivita_valori();
                $dati = ['cf' => $in['cf'] ?? '', 'rea' => $in['rea'] ?? '', 'pec' => $in['pec'] ?? '', 'pagamenti' => is_array($in['pagamenti'] ?? null) ? array_map('strval', $in['pagamenti']) : [],
                    'pagamenti_altro' => $in['pagamenti_altro'] ?? '', 'prenota' => is_string($in['prenota'] ?? null) ? $in['prenota'] : '', 'prenota_url' => $in['prenota_url'] ?? '',
                    'prezzo' => $sede ? $prima['prezzo'] : ($in['prezzo'] ?? ''), 'privacy_pagina' => (int)($in['privacy_pagina'] ?? 0), 'cookie_pagina' => (int)($in['cookie_pagina'] ?? 0),
                    'piede' => !empty($in['piede']), 'senza_piva' => !empty($in['senza_piva'])];
                [$dati, $err2] = attivita_valida($dati, $prima);
                $errori += $err2;
                attivita_salva($dati);
                attivita_quadro(true);
                if ($errori) {
                    $valori = $in;
                    flash('error', 'Salvato il resto. ' . (count($errori) === 1 ? 'Un campo da sistemare: lo trovi segnato' : count($errori) . ' campi da sistemare: li trovi segnati') . ' in rosso qui sotto.');
                    break;
                }
                flash('success', 'Dati dell\'attività salvati. La riga in fondo a ogni pagina e i dati per Google li usano già.');
                header('Location: attivita.php'); exit;
            case 'crea_cookie':
                $p = attivita_pagina_cookie();
                if ($p) throw new RuntimeException('L\'informativa sui cookie c\'è già: la trovi in Pagine.');
                if (($b = attivita_cookie_bozza()) > 0) {
                    flash('info', 'L\'informativa sui cookie c\'è già in bozza: eccola. Rileggila e pubblicala.');
                    header('Location: contenuto.php?tipo=pagine&id=' . $b); exit;
                }
                $id = attivita_crea_cookie($autore);
                flash('success', 'Informativa sui cookie creata in bozza. Rileggila, completa le parti segnate "Da completare" e pubblicala: il link "Cookie" comparirà in fondo a ogni pagina.');
                header('Location: contenuto.php?tipo=pagine&id=' . $id); exit;
            case 'nome_titolo':
                $nt = attivita_nome_titolo();
                $nuovo = attivita_testo($_POST['nome'] ?? '', 160);
                if ($nuovo === '' || $nuovo !== $nt['proposta']) throw new RuntimeException('Il titolo della home è cambiato: ricarica la pagina.');
                seo_salva('org', ['nome' => $nuovo]);
                flash('success', 'Fatto: nei dati per Google il nome dell\'attività ora è «' . $nuovo . '», come nel titolo della home.');
                header('Location: attivita.php#at-controlli'); exit;
            case 'social_aggiungi':
                $c = attivita_social_confronto();
                if (!$c['solo_sito']) throw new RuntimeException('Non c\'è niente da aggiungere.');
                $righe = seo_righe((string)seo_cfg()['org']['sameas']);
                foreach ($c['solo_sito'] as $u) $righe[] = $u;
                seo_salva('org', ['sameas' => implode("\n", array_values(array_unique($righe)))]);
                flash('success', 'Fatto: ' . count($c['solo_sito']) . (count($c['solo_sito']) === 1 ? ' profilo aggiunto' : ' profili aggiunti') . ' ai profili dell\'attività (SEO e AEO, Organizzazione).');
                header('Location: attivita.php#at-controlli'); exit;
            default:
                throw new RuntimeException('Azione sconosciuta.');
        }
    } catch (RuntimeException | InvalidArgumentException $e) {
        flash('error', $e->getMessage());
        header('Location: attivita.php'); exit;
    } catch (Throwable $e) {
        error_log('attivita.php: ' . $e->getMessage());
        flash('error', 'Qualcosa non ha funzionato: ' . $e->getMessage());
        header('Location: attivita.php'); exit;
    }
}

$org = seo_cfg()['org'];
$d = attivita_valori();
$sede = sedi_principale();
$q = attivita_quadro(true);
// I valori nel modulo: quelli appena scritti (con errori) o quelli salvati.
$f = ['nome' => $org['nome'], 'ragione' => $org['nome_legale'], 'piva' => (string)$org['piva'],
    'cf' => $d['cf'], 'rea' => $d['rea'], 'pec' => $d['pec'],
    'via' => $sede ? $sede['via'] : (string)$org['indirizzo'], 'cap' => $sede['cap'] ?? '', 'citta' => $sede['citta'] ?? '', 'provincia' => $sede['provincia'] ?? '',
    'telefono' => $sede ? $sede['telefono'] : (string)$org['telefono'], 'email' => $sede ? $sede['email'] : (string)$org['email'],
    'mappa' => $sede ? $sede['google_scheda'] : (string)($org['p_google'] ?? ''), 'prezzo' => $sede ? $sede['prezzo'] : $d['prezzo'], 'tipo' => '', 'tipo_testo' => '',
    'pagamenti' => $d['pagamenti'], 'pagamenti_altro' => $d['pagamenti_altro'], 'prenota' => $d['prenota'], 'prenota_url' => $d['prenota_url'],
    'privacy_pagina' => $d['privacy_pagina'], 'cookie_pagina' => $d['cookie_pagina'], 'piede' => $d['piede'], 'senza_piva' => $d['senza_piva']];
if ($valori !== null) {
    foreach ($f as $k => $x) if (array_key_exists($k, $valori) && !is_array($valori[$k])) $f[$k] = (string)$valori[$k];
    $f['pagamenti'] = is_array($valori['pagamenti'] ?? null) ? array_map('strval', $valori['pagamenti']) : [];
    $f['piede'] = !empty($valori['piede']); $f['senza_piva'] = !empty($valori['senza_piva']);
}
$pagine = [];
foreach (db()->query('SELECT id, title, slug, status, cestino FROM ' . tbl('pages') . ' ORDER BY title')->fetchAll() as $r) if (empty($r['cestino'])) $pagine[(int)$r['id']] = $r['title'] . ' (/' . $r['slug'] . '/' . ($r['status'] === 'published' ? '' : ', bozza: non esce finché non la pubblichi') . ')';
$privacy = attivita_pagina_privacy($d); $cookie = attivita_pagina_cookie($d); $cookieBozza = $cookie ? 0 : attivita_cookie_bozza($d);
$mancano = attivita_mancano($q);
$nt = attivita_nome_titolo();
$soc = attivita_social_confronto();
$anteprima = attivita_piede_html('');
$campo = fn(string $k) => isset($errori[$k]) ? ' at-sbagliato' : '';
$aria = fn(string $k) => isset($errori[$k]) ? ' aria-invalid="true" aria-describedby="at-err-' . $k . '"' : '';
$err = fn(string $k) => isset($errori[$k]) ? '<div class="errore-campo at-errore" id="at-err-' . $k . '" role="alert">' . h($errori[$k]) . '</div>' : '';

require_once __DIR__ . '/includes/admin-header.php';
?>
<style>
.at-sotto{font-size:.88rem;color:var(--text-muted);margin:0 0 .9rem;line-height:1.55}
.at-sotto b{color:var(--text)}
.at-campi{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:0 1.4rem}
.at-campi .at-largo{grid-column:1/-1}
.at-fascia{grid-column:1/-1;margin:.6rem 0 .8rem;padding-top:.8rem;border-top:1px solid var(--border);font-size:.78rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:var(--text-muted)}
.at-campi .form-group.at-sbagliato input,.at-campi .form-group.at-sbagliato select{border:2px solid var(--errore)!important}
.at-errore{margin-top:.35rem;font-size:.84rem;color:var(--errore-testo)}
.at-spunte{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.1rem 1rem;margin:.2rem 0 .4rem}
.at-spunte label,.at-interruttore label{display:flex;gap:.55rem;align-items:flex-start;font-size:.92rem;padding:.4rem 0;min-height:44px;box-sizing:border-box}
.at-spunte input,.at-interruttore input{margin-top:.25rem;flex:none;width:1.1rem;height:1.1rem}
.at-interruttore small{display:block;color:var(--text-muted);margin-top:.15rem;line-height:1.45}
.at-anteprima{border:1px dashed var(--bordo-campo);border-radius:8px;padding:.9rem 1rem;background:var(--bg);font-size:.86rem;text-align:center;color:var(--text)}
.at-anteprima ul{list-style:none;margin:0;padding:0;display:flex;flex-wrap:wrap;justify-content:center}
.at-anteprima li+li::before{content:"\00B7";padding:0 .5em;color:var(--text-muted)}
.at-anteprima address{font-style:normal}
.at-anteprima .sr-solo{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0)}
.at-controllo{padding:.7rem 0;border-top:1px solid var(--border)}
.at-controllo:first-of-type{border-top:0}
.at-controllo p{margin:.2rem 0 .5rem;line-height:1.5}
.at-stato{display:inline-block;font-weight:700;margin-right:.3rem}
.at-ok{color:var(--successo-testo)}.at-att{color:var(--attenzione-testo)}
.at-elenco{margin:.3rem 0 .6rem 1.2rem;padding:0;font-size:.88rem;overflow-wrap:anywhere}
@media (max-width:760px){.at-campi,.at-spunte{grid-template-columns:minmax(0,1fr)}}
</style>

<div class="form-card" id="at-controlli">
  <h3>Cosa manca e cosa non torna</h3>
  <p class="at-sotto">La legge chiede in ogni pagina del sito di un'attività la <b>ragione sociale</b>, la <b>Partita IVA</b> e l'<b>indirizzo</b>, e un link all'<b>informativa sui cookie</b>. plumeCMS li mette in una riga in fondo a ogni pagina, sotto il footer, presi da questa pagina.</p>
  <div class="at-controllo" id="at-mancano">
    <?php if ($mancano): ?>
      <p><span class="at-stato at-att">Da completare:</span> <?= h(ucfirst(implode(', ', $mancano))) ?>.</p>
    <?php else: ?>
      <p><span class="at-stato at-ok">A posto:</span> ragione sociale, Partita IVA, indirizzo e informativa sui cookie ci sono.</p>
    <?php endif; ?>
  </div>
  <div class="at-controllo" id="at-nome">
    <?php if ($nt['uguale']): ?>
      <p><span class="at-stato at-ok">A posto:</span> il nome nei dati per Google («<?= h($nt['nome']) ?>») compare nel titolo della home.</p>
    <?php else: ?>
      <p><span class="at-stato at-att">Non torna:</span> nei dati per Google l'attività si chiama «<?= h($nt['nome']) ?>», ma il titolo della home è «<?= h($nt['titolo']) ?>». Google confronta i due nomi: se sono diversi capisce meno chi sei.</p>
      <?php if ($nt['proposta'] !== ''): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="nome_titolo"><input type="hidden" name="nome" value="<?= h($nt['proposta']) ?>"><button class="btn btn-secondary btn-sm" type="submit" id="at-nome-usa">Usa «<?= h($nt['proposta']) ?>» come nome nei dati per Google</button></form>
      <p class="at-sotto">Oppure cambia il titolo della home in <a href="seo.php?scheda=globale">SEO e AEO, Globale SEO</a> perché cominci con il nome dell'attività.</p><?php endif; ?>
    <?php endif; ?>
  </div>
  <div class="at-controllo" id="at-social">
    <?php if (!$soc['solo_sito'] && !$soc['solo_dati']): ?>
      <p><span class="at-stato at-ok">A posto:</span> i profili social che il sito mostra sono gli stessi dei dati per Google<?= attivita_social_visibili() ? '' : ' (nell\'header e nel footer non ci sono icone dei social)' ?>.</p>
    <?php else: ?>
      <p><span class="at-stato at-att">Non torna:</span> i profili social che il sito mostra nell'header o nel footer e quelli dei dati per Google sono diversi. I dati per Google prendono già anche quelli del sito; per avere un elenco solo:</p>
      <?php if ($soc['solo_sito']): ?><p>Nel sito ma non nei profili dell'attività:</p><ul class="at-elenco"><?php foreach ($soc['solo_sito'] as $u): ?><li><?= h($u) ?></li><?php endforeach; ?></ul>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="azione" value="social_aggiungi"><button class="btn btn-secondary btn-sm" type="submit" id="at-social-aggiungi">Aggiungi ai profili dell'attività</button></form><?php endif; ?>
      <?php if ($soc['solo_dati']): ?><p>Nei profili dell'attività ma non nel sito (aggiungili alle icone dei social da <a href="modelli.php">Header e footer</a>, o toglili da <a href="seo.php?scheda=schema#chi-sei">SEO e AEO</a> se non li usi più):</p><ul class="at-elenco"><?php foreach ($soc['solo_dati'] as $u): ?><li><?= h($u) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <?php endif; ?>
  </div>
</div>

<form method="post" class="form-card" id="at-modulo" autocomplete="off">
  <?= csrf_field() ?>
  <h3>Chi è l'attività</h3>
  <input type="hidden" name="azione" value="salva">
  <p class="at-sotto">Nome, ragione sociale e Partita IVA sono gli stessi di <a href="seo.php?scheda=schema#chi-sei">SEO e AEO, Chi sei sul web</a>: cambiarli qui li cambia anche là.</p>
  <div class="at-campi">
    <div class="form-group<?= $campo('nome') ?>"><label for="at-nome-campo">Nome dell'attività</label><input type="text" name="at[nome]" id="at-nome-campo" value="<?= h($f['nome']) ?>" maxlength="160" required<?= $aria('nome') ?>><?= $err('nome') ?><div class="hint">Il nome con cui ti cercano, lo stesso che apre il titolo della home.</div></div>
    <div class="form-group"><label for="at-ragione">Ragione sociale</label><input type="text" name="at[ragione]" id="at-ragione" value="<?= h($f['ragione']) ?>" maxlength="160" placeholder="per esempio: Bottega Rossi srl"><div class="hint">Il nome legale, come sta nella visura. Per una ditta individuale: nome e cognome del titolare.</div></div>
    <div class="form-group<?= $campo('piva') ?>"><label for="at-piva">Partita IVA</label><input type="text" name="at[piva]" id="at-piva" value="<?= h($f['piva']) ?>" maxlength="30" placeholder="per esempio: 01234567890" inputmode="text"<?= $aria('piva') ?>><?= $err('piva') ?><div class="hint">Undici cifre, anche con IT davanti.</div></div>
    <div class="form-group<?= $campo('cf') ?>"><label for="at-cf">Codice fiscale (se è diverso)</label><input type="text" name="at[cf]" id="at-cf" value="<?= h($f['cf']) ?>" maxlength="20" placeholder="per esempio: RSSMRA80A01A944X"<?= $aria('cf') ?>><?= $err('cf') ?><div class="hint">Per le società di solito è uguale alla Partita IVA: allora lascialo vuoto.</div></div>
    <div class="form-group<?= $campo('rea') ?>"><label for="at-rea">Numero REA (facoltativo)</label><input type="text" name="at[rea]" id="at-rea" value="<?= h($f['rea']) ?>" maxlength="20" placeholder="per esempio: BO-123456"<?= $aria('rea') ?>><?= $err('rea') ?><div class="hint">Le società iscritte al registro delle imprese lo scrivono di solito vicino alla Partita IVA.</div></div>
    <div class="form-group<?= $campo('pec') ?>"><label for="at-pec">PEC (facoltativa)</label><input type="text" name="at[pec]" id="at-pec" value="<?= h($f['pec']) ?>" maxlength="120" placeholder="per esempio: bottegarossi@pec.it"<?= $aria('pec') ?>><?= $err('pec') ?></div>
    <div class="form-group at-largo at-interruttore"><label><input type="checkbox" name="at[senza_piva]" value="1" <?= $f['senza_piva'] ? 'checked' : '' ?>><span>Questo sito non è di un'attività<small>Un blog personale o un'associazione senza Partita IVA: il pannello non ti ricorda più la Partita IVA, la ragione sociale e l'indirizzo.</small></span></label></div>

    <div class="at-fascia">Dove siete e come contattarvi</div>
    <?php if ($sede): ?>
      <p class="at-sotto at-largo">Sono i dati della sede principale «<b><?= h($sede['nome']) ?></b>»: cambiarli qui li cambia anche in <a href="sedi.php?modifica=<?= h($sede['id']) ?>">SEO e AEO, Sedi</a>, dove trovi anche orari, coordinate e zona servita.</p>
    <?php else: ?>
      <p class="at-sotto at-largo">Scrivi la città e il sito crea la <b>sede principale</b> (SEO e AEO, Sedi): indirizzo, telefono e orari escono così anche nei dati per Google. Senza città, l'indirizzo resta solo in fondo al sito e nei dati dell'Organizzazione.</p>
    <?php endif; ?>
    <div class="form-group"><label for="at-via">Via e numero</label><input type="text" name="at[via]" id="at-via" value="<?= h($f['via']) ?>" maxlength="200" placeholder="per esempio: Via Roma 12"></div>
    <div class="form-group"><label for="at-cap">CAP</label><input type="text" name="at[cap]" id="at-cap" value="<?= h($f['cap']) ?>" maxlength="10" placeholder="per esempio: 40121" inputmode="numeric"></div>
    <div class="form-group<?= $campo('citta') ?>"><label for="at-citta">Città</label><input type="text" name="at[citta]" id="at-citta" value="<?= h($f['citta']) ?>" maxlength="80" placeholder="per esempio: Bologna"<?= $aria('citta') ?>><?= $err('citta') ?></div>
    <div class="form-group"><label for="at-provincia">Provincia</label><input type="text" name="at[provincia]" id="at-provincia" value="<?= h($f['provincia']) ?>" maxlength="40" placeholder="per esempio: BO"></div>
    <?php if (!$sede): ?>
    <div class="form-group at-largo<?= $campo('tipo') ?>"><label for="at-tipo">Tipo di attività (serve per creare la sede)</label><select name="at[tipo]" id="at-tipo"<?= $aria('tipo') ?>><option value="">Scegli dall'elenco</option><?php foreach (sedi_tipi() as $k => $n): ?><option value="<?= h($k) ?>" <?= $f['tipo'] === $k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select><?= $err('tipo') ?><div class="hint">La categoria che Google riconosce. Se scegli l'ultima voce, scrivi tu che attività è qui sotto.</div></div>
    <div class="form-group at-largo<?= $campo('tipo_testo') ?>"><label for="at-tipo-testo">Che attività è (solo con "Altro")</label><input type="text" name="at[tipo_testo]" id="at-tipo-testo" value="<?= h($f['tipo_testo']) ?>" maxlength="60" placeholder="per esempio: centro di meditazione"<?= $aria('tipo_testo') ?>><?= $err('tipo_testo') ?></div>
    <?php endif; ?>
    <div class="form-group"><label for="at-telefono">Telefono</label><input type="text" name="at[telefono]" id="at-telefono" value="<?= h($f['telefono']) ?>" maxlength="40" placeholder="per esempio: +39 051 123456" inputmode="tel"><div class="hint">Sul sito si chiama con un tocco.</div></div>
    <div class="form-group<?= $campo('email') ?>"><label for="at-email">Email</label><input type="text" name="at[email]" id="at-email" value="<?= h($f['email']) ?>" maxlength="120" placeholder="per esempio: info@bottegarossi.it" inputmode="email"<?= $aria('email') ?>><?= $err('email') ?></div>
    <div class="form-group at-largo<?= $campo('mappa') ?>"><label for="at-mappa">Link alla scheda dell'attività sulla mappa</label><input type="text" name="at[mappa]" id="at-mappa" value="<?= h($f['mappa']) ?>" maxlength="500" placeholder="per esempio: https://maps.app.goo.gl/..."<?= $aria('mappa') ?>><?= $err('mappa') ?><div class="hint">Dal Profilo dell'attività su Google: Condividi, copia il link. Solo indirizzi https di google.com, g.page o maps.app.goo.gl. Vuoto: "Dove siamo" apre la mappa sull'indirizzo.</div></div>

    <div class="at-fascia">Pagamenti, prezzi e prenotazioni</div>
    <fieldset class="form-group at-largo" style="border:0;padding:0;margin:0 0 .6rem"><legend style="font-weight:600;font-size:.92rem;margin-bottom:.2rem">Come si paga</legend>
      <div class="at-spunte"><?php foreach (ATTIVITA_PAGAMENTI as $k => [$n]): ?><label><input type="checkbox" name="at[pagamenti][]" value="<?= h($k) ?>" <?= in_array($k, (array)$f['pagamenti'], true) ? 'checked' : '' ?>><span><?= h($n) ?></span></label><?php endforeach; ?></div>
    </fieldset>
    <div class="form-group"><label for="at-pag-altro">Altri modi di pagare</label><input type="text" name="at[pagamenti_altro]" id="at-pag-altro" value="<?= h($f['pagamenti_altro']) ?>" maxlength="120" placeholder="per esempio: Assegno"><div class="hint">Vanno nei dati per Google, dove chi cerca li vede.</div></div>
    <div class="form-group"><label for="at-prezzo">Fascia di prezzo</label><select name="at[prezzo]" id="at-prezzo"><?php foreach (SEDI_PREZZI as $pz): ?><option value="<?= h($pz) ?>" <?= $f['prezzo'] === $pz ? 'selected' : '' ?>><?= $pz === '' ? 'Non dirla' : h($pz) ?></option><?php endforeach; ?></select><div class="hint">Da &euro; (economico) a &euro;&euro;&euro;&euro;.</div></div>
    <div class="form-group"><label for="at-prenota">Prenotazioni</label><select name="at[prenota]" id="at-prenota"><?php foreach (ATTIVITA_PRENOTA as $k => $n): ?><option value="<?= h($k) ?>" <?= $f['prenota'] === $k ? 'selected' : '' ?>><?= h($n) ?></option><?php endforeach; ?></select></div>
    <div class="form-group<?= $campo('prenota_url') ?>"><label for="at-prenota-url">Link per prenotare online</label><input type="text" name="at[prenota_url]" id="at-prenota-url" value="<?= h($f['prenota_url']) ?>" maxlength="500" placeholder="per esempio: /prenota/"<?= $aria('prenota_url') ?>><?= $err('prenota_url') ?><div class="hint">Solo con "Anche online". Una pagina del sito (comincia con /) o un indirizzo https.</div></div>

    <div class="at-fascia">Privacy e cookie</div>
    <div class="form-group"><label for="at-privacy">Pagina dell'informativa privacy</label><select name="at[privacy_pagina]" id="at-privacy"><option value="0">Trovala da solo (/privacy-policy/)</option><?php foreach ($pagine as $pid => $pn): ?><option value="<?= $pid ?>" <?= (int)$f['privacy_pagina'] === $pid ? 'selected' : '' ?>><?= h($pn) ?></option><?php endforeach; ?></select><div class="hint"><?= $privacy ? 'Oggi il link "Privacy" porta a ' . h($privacy[1]) . '.' : 'Oggi nessuna pagina pubblicata: il link "Privacy" non esce.' ?></div></div>
    <div class="form-group"><label for="at-cookie">Pagina dell'informativa sui cookie</label><select name="at[cookie_pagina]" id="at-cookie"><option value="0">Trovala da solo (/cookie-policy/)</option><?php foreach ($pagine as $pid => $pn): ?><option value="<?= $pid ?>" <?= (int)$f['cookie_pagina'] === $pid ? 'selected' : '' ?>><?= h($pn) ?></option><?php endforeach; ?></select><div class="hint"><?= $cookie ? 'Oggi il link "Cookie" porta a ' . h($cookie[1]) . '.' : 'Oggi nessuna pagina pubblicata: il link "Cookie" non esce. Creala con il pulsante qui sotto.' ?></div></div>

    <div class="at-fascia">In fondo a ogni pagina</div>
    <div class="form-group at-largo at-interruttore"><label><input type="checkbox" name="at[piede]" value="1" <?= $f['piede'] ? 'checked' : '' ?>><span>Mostra i dati dell'attività in fondo a ogni pagina<small>Una riga sotto il footer: ragione sociale, Partita IVA, indirizzo, telefono e email che si toccano, "Dove siamo", Privacy e Cookie. I campi vuoti non escono; quello che il footer del sito mostra già non si ripete. Esce solo se c'è almeno la ragione sociale, la Partita IVA o l'indirizzo.</small></span></label></div>
  </div>
  <div style="margin-top:.6rem"><button class="btn btn-primary" type="submit" id="at-salva">Salva i dati dell'attività</button></div>
</form>

<div class="form-card" id="at-anteprima-card">
  <h3>Come esce in fondo al sito</h3>
  <?php if ($anteprima !== ''): ?>
    <p class="at-sotto">Così, sotto il footer, in ogni pagina (con i colori del tema del sito). Se il footer mostra già uno di questi dati, in quella pagina non si ripete.</p>
    <div class="at-anteprima" id="at-anteprima"><?= $anteprima ?></div>
  <?php elseif (!$q['piede']): ?>
    <p class="at-sotto">La riga è spenta: in fondo al sito non esce niente.</p>
  <?php else: ?>
    <p class="at-sotto empty-state">Ancora niente: scrivi almeno la ragione sociale, la Partita IVA o l'indirizzo e salva.</p>
  <?php endif; ?>
  <?php if (!$cookie && $cookieBozza): ?>
    <p class="at-sotto" style="margin-top:.8rem">L'informativa sui cookie è pronta <b>in bozza</b>: rileggila, completa le parti segnate "Da completare" e pubblicala.</p>
    <a class="btn btn-secondary" href="contenuto.php?tipo=pagine&amp;id=<?= (int)$cookieBozza ?>" id="at-apri-cookie">Apri la bozza dell'informativa</a>
  <?php elseif (!$cookie): ?>
    <form method="post" style="margin-top:.8rem"><?= csrf_field() ?><input type="hidden" name="azione" value="crea_cookie">
      <p class="at-sotto">Non c'è ancora l'informativa sui cookie. plumeCMS ne prepara una <b>in bozza</b>, con i cookie che il sito usa e i tuoi dati: la rileggi, completi le parti segnate e la pubblichi.</p>
      <button class="btn btn-secondary" type="submit" id="at-crea-cookie">Crea l'informativa sui cookie in bozza</button></form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>
