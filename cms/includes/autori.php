<?php
/**
 * 2.64.0 (proposta 7 del controllo SEO): gli autori veri. Ogni utente del pannello può avere un profilo pubblico (Utenti >
 * Modifica, riquadro "Profilo pubblico dell'autore"): nome, ruolo, foto, biografia, competenze, credenziali, profili sul web.
 * Un articolo sceglie l'autore e, per i temi delicati (salute, legge, soldi), chi lo ha rivisto (colonne autore_id e
 * revisore_id di articles, create da seo_c_installa in includes/seo-contenuti.php).
 *
 * Sul sito, solo con un profilo acceso: "Scritto da" e "Rivisto da" sotto il titolo dell'articolo, il riquadro dell'autore in fondo,
 * la pagina /autore/<nome>/ con la biografia e i suoi articoli, e nel JSON-LD una Person con il suo @id al posto della persona
 * generica (reviewedBy per il revisore). Senza profili, o con un articolo senza autore scelto, il sito esce come prima.
 */

require_once __DIR__ . '/seo-contenuti.php';

const AUTORI_PERCORSO = '/autore/';

/** Tutti i profili (una lettura per richiesta), per utente. Con $soloAttivi solo quelli accesi. */
function autori_tutti(bool $soloAttivi = false, bool $azzera = false): array {
    static $c = null;
    if ($c === null || $azzera) {
        $c = [];
        try {
            seo_c_installa();
            foreach (db()->query('SELECT * FROM ' . tbl('autori'))->fetchAll() as $r) $c[(int)$r['utente_id']] = $r;
        } catch (Throwable $e) { $c = []; }
    }
    return $soloAttivi ? array_filter($c, fn($a) => (int)$a['attivo'] === 1 && trim((string)$a['nome']) !== '' && trim((string)$a['slug']) !== '') : $c;
}

/** Il profilo acceso di un utente, oppure null. */
function autori_di(?int $uid): ?array {
    if (!$uid) return null;
    return autori_tutti(true)[$uid] ?? null;
}

/** Il profilo acceso con quell'indirizzo, oppure null. */
function autori_per_slug(string $slug): ?array {
    foreach (autori_tutti(true) as $a) if ($a['slug'] === $slug) return $a;
    return null;
}

function autori_url(array $a): string {
    return AUTORI_PERCORSO . $a['slug'] . '/';
}

/** Le righe di un campo "una per riga" (o separate da virgole, per le competenze). */
function autori_elenco(string $s, bool $virgole = false): array {
    $p = $virgole ? preg_split('/[,\n]+/u', $s) : preg_split('/\n+/u', $s);
    return array_values(array_filter(array_map('trim', $p ?: []), fn($x) => $x !== ''));
}

/** Un indirizzo di un profilo sul web: solo https, senza spazi. */
function autori_link_ok(string $u): bool {
    return (bool)preg_match('~^https://[^\s"<>]{3,400}$~i', $u) && filter_var($u, FILTER_VALIDATE_URL);
}

/** Una foto: un file del sito (/uploads/...) o un indirizzo https. */
function autori_foto_ok(string $u): bool {
    return $u === '' || (bool)preg_match('~^(/[^\s"<>]*uploads/[^\s"<>]+|https://[^\s"<>]+)$~i', $u);
}

/**
 * Salva il profilo pubblico di un utente. $d: attivo, nome, slug, ruolo, foto, bio, competenze, credenziali, profili.
 * Lancia RuntimeException con un messaggio da mostrare (il campo sbagliato in parole).
 */
function autori_salva(int $uid, array $d): void {
    seo_c_installa();
    require_once __DIR__ . '/contenuti.php';
    $pulisci = fn($s, $n) => mb_substr(sito_senza_4byte(trim(str_replace("\r\n", "\n", strip_tags((string)$s)))), 0, $n);
    $nome = $pulisci($d['nome'] ?? '', 150);
    $attivo = !empty($d['attivo']) ? 1 : 0;
    if ($attivo && $nome === '') throw new RuntimeException('Per mostrare il profilo sul sito scrivi il nome che i lettori vedono.');
    $slug = contenuti_slug((string)($d['slug'] ?? '')) ?: contenuti_slug($nome);
    $slug = mb_substr($slug, 0, 100);
    if ($attivo && $slug === '') throw new RuntimeException('L\'indirizzo della pagina dell\'autore non può restare vuoto.');
    if ($slug !== '') {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('autori') . ' WHERE slug = ? AND utente_id <> ?');
        $st->execute([$slug, $uid]);
        if ($st->fetchColumn()) throw new RuntimeException("C'è già un autore con l'indirizzo /autore/$slug/: cambia l'indirizzo.");
    }
    $foto = trim((string)($d['foto'] ?? ''));
    if (!autori_foto_ok($foto)) throw new RuntimeException('La foto deve essere un\'immagine dei Media (premi "Scegli dai Media") o un indirizzo che comincia con https://.');
    $profili = autori_elenco((string)($d['profili'] ?? ''));
    foreach ($profili as $u) if (!autori_link_ok($u)) throw new RuntimeException('Profili sul web: «' . mb_substr($u, 0, 60) . '» non è un indirizzo valido. Uno per riga, che comincia con https://.');
    if (count($profili) > 12) throw new RuntimeException('Profili sul web: al massimo 12 indirizzi.');
    $v = [
        ':u' => $uid, ':a' => $attivo, ':n' => $nome, ':s' => $slug, ':r' => $pulisci($d['ruolo'] ?? '', 150), ':f' => mb_substr($foto, 0, 500),
        ':b' => $pulisci($d['bio'] ?? '', 3000), ':c' => $pulisci($d['competenze'] ?? '', 1000), ':cr' => $pulisci($d['credenziali'] ?? '', 1000),
        ':p' => implode("\n", $profili),
    ];
    if ($slug === '') $v[':s'] = 'u' . $uid; // l'indice unico non accetta due profili spenti senza indirizzo
    db()->prepare('INSERT INTO ' . tbl('autori') . ' (utente_id, attivo, nome, slug, ruolo, foto, bio, competenze, credenziali, profili, aggiornato)
        VALUES (:u, :a, :n, :s, :r, :f, :b, :c, :cr, :p, NOW())
        ON DUPLICATE KEY UPDATE attivo = VALUES(attivo), nome = VALUES(nome), slug = VALUES(slug), ruolo = VALUES(ruolo), foto = VALUES(foto), bio = VALUES(bio),
        competenze = VALUES(competenze), credenziali = VALUES(credenziali), profili = VALUES(profili), aggiornato = NOW()')->execute($v);
    autori_tutti(false, true);
}

/** Le scelte per la tendina "Autore" di un articolo: [utente_id => nome] dei profili accesi. */
function autori_scelte(): array {
    $out = [];
    foreach (autori_tutti(true) as $uid => $a) $out[$uid] = $a['nome'] . ($a['ruolo'] !== '' ? ' (' . $a['ruolo'] . ')' : '');
    asort($out);
    return $out;
}

/** Salva autore e revisore di un articolo (solo profili accesi, o nessuno). */
function autori_articolo_salva(int $id, $autore, $revisore): void {
    seo_c_installa();
    if (!seo_c_pronto()) return;
    $ok = autori_tutti(true);
    $a = (int)$autore; $r = (int)$revisore;
    $a = isset($ok[$a]) ? $a : null; $r = isset($ok[$r]) && $r !== $a ? $r : null;
    db()->prepare('UPDATE ' . tbl('articles') . ' SET autore_id = ?, revisore_id = ?, updated_at = updated_at WHERE id = ?')->execute([$a, $r, $id]);
}

/** L'indirizzo intero della foto (per il JSON-LD). */
function autori_foto_assoluta(string $f): string {
    if ($f === '') return '';
    if (preg_match('~^https?://~', $f)) return $f;
    return function_exists('sito_immagine') ? (string)(sito_immagine($f)['url'] ?? '') : $f;
}

/** Il nodo Person di un autore per il JSON-LD. */
function autori_jsonld(array $a): array {
    $u = SITO_URL . autori_url($a);
    $cred = array_map(fn($c) => ['@type' => 'EducationalOccupationalCredential', 'name' => $c], autori_elenco((string)$a['credenziali']));
    return array_filter([
        '@type' => 'Person', '@id' => $u . '#persona', 'name' => (string)$a['nome'], 'url' => $u,
        'image' => autori_foto_assoluta((string)$a['foto']) ?: null, 'jobTitle' => (string)$a['ruolo'] ?: null,
        'description' => (string)$a['bio'] ?: null, 'knowsAbout' => autori_elenco((string)$a['competenze'], true) ?: null,
        'hasCredential' => $cred ?: null, 'sameAs' => autori_elenco((string)$a['profili']) ?: null,
    ], fn($x) => $x !== null && $x !== '');
}

/** "Scritto da" e "Rivisto da" sotto il titolo di un articolo (HTML), vuoto senza profili. */
function autori_meta_html(array $riga): string {
    $a = autori_di((int)($riga['autore_id'] ?? 0)); $r = autori_di((int)($riga['revisore_id'] ?? 0));
    $out = '';
    if ($a) $out .= '<span class="art-autore">Scritto da <a href="' . h(autori_url($a)) . '" rel="author">' . h($a['nome']) . '</a></span>';
    if ($r) $out .= '<span class="art-revisore">Rivisto da <a href="' . h(autori_url($r)) . '">' . h($r['nome']) . '</a></span>';
    return $out;
}

/** Il riquadro dell'autore in fondo all'articolo, vuoto senza profilo. */
function autori_box_html(array $riga): string {
    $a = autori_di((int)($riga['autore_id'] ?? 0));
    if (!$a) return '';
    $foto = trim((string)$a['foto']);
    $comp = autori_elenco((string)$a['competenze'], true);
    return '<aside class="autore-box" aria-label="Chi ha scritto questo articolo">'
        . ($foto !== '' ? '<img class="autore-foto" src="' . h($foto) . '" alt="' . h($a['nome']) . '" width="96" height="96" loading="lazy">' : '')
        . '<div><span class="autore-occhiello">Chi ha scritto</span><b class="autore-nome"><a href="' . h(autori_url($a)) . '" rel="author">' . h($a['nome']) . '</a></b>'
        . ($a['ruolo'] !== '' ? '<span class="autore-ruolo">' . h($a['ruolo']) . '</span>' : '')
        . ($a['bio'] !== '' ? '<p>' . nl2br(h(mb_substr((string)$a['bio'], 0, 400) . (mb_strlen((string)$a['bio']) > 400 ? '...' : ''))) . '</p>' : '')
        . ($comp ? '<p class="autore-competenze">' . h(implode(' · ', array_slice($comp, 0, 6))) . '</p>' : '')
        . '<a class="autore-tutti" href="' . h(autori_url($a)) . '">Tutti gli articoli di ' . h($a['nome']) . '</a></div></aside>';
}

/** Gli articoli usciti di un autore (dal più recente), dall'elenco pubblico del sito. */
function autori_articoli(int $uid): array {
    if (!function_exists('sito_contenuti_elenco')) return [];
    return array_values(array_filter(sito_contenuti_elenco('elenco'), fn($c) => $c['tipo'] === 'post' && !$c['rediretto'] && (int)($c['riga']['autore_id'] ?? 0) === $uid));
}

/** La pagina pubblica dell'autore: [corpo HTML, nodi JSON-LD]. */
function autori_pagina(array $a): array {
    $arts = autori_articoli((int)$a['utente_id']);
    $foto = trim((string)$a['foto']);
    $profili = autori_elenco((string)$a['profili']);
    $comp = autori_elenco((string)$a['competenze'], true);
    $cred = autori_elenco((string)$a['credenziali']);
    $nomeLink = function (string $u): string {
        $h = (string)parse_url($u, PHP_URL_HOST);
        $h = preg_replace('/^www\./', '', $h);
        return $h !== '' ? $h : $u;
    };
    $html = '<div class="wrap"><header class="autore-testa">'
        . ($foto !== '' ? '<img class="autore-foto" src="' . h($foto) . '" alt="' . h($a['nome']) . '" width="140" height="140">' : '')
        . '<div><span class="occhiello">Autore</span><h1>' . h($a['nome']) . '</h1>' . ($a['ruolo'] !== '' ? '<p class="autore-ruolo">' . h($a['ruolo']) . '</p>' : '') . '</div></header>'
        . '<div class="autore-corpo">'
        . ($a['bio'] !== '' ? '<p>' . nl2br(h((string)$a['bio'])) . '</p>' : '')
        . ($comp ? '<h2>Di cosa si occupa</h2><ul>' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $comp)) . '</ul>' : '')
        . ($cred ? '<h2>Titoli e credenziali</h2><ul>' . implode('', array_map(fn($x) => '<li>' . h($x) . '</li>', $cred)) . '</ul>' : '')
        . ($profili ? '<h2>Sul web</h2><ul class="autore-profili">' . implode('', array_map(fn($u) => '<li><a href="' . h($u) . '" rel="me noopener" target="_blank">' . h($nomeLink($u)) . '</a></li>', $profili)) . '</ul>' : '')
        . '<h2>Gli articoli</h2>';
    if (!$arts) $html .= '<p>Ancora nessun articolo pubblicato.</p>';
    else {
        $html .= '<ul class="autore-articoli">';
        foreach ($arts as $c) $html .= '<li><a href="' . h($c['percorso']) . '">' . h($c['titolo']) . '</a> <time datetime="' . h($c['data']) . '">' . h(function_exists('sito_data_estesa') ? sito_data_estesa($c['data']) : substr($c['data'], 0, 10)) . '</time></li>';
        $html .= '</ul>';
    }
    $html .= '</div></div>';
    $u = SITO_URL . autori_url($a);
    $persona = autori_jsonld($a);
    $pagina = ['@type' => 'ProfilePage', '@id' => $u . '#pagina', 'url' => $u, 'name' => (string)$a['nome'], 'isPartOf' => ['@id' => SITO_URL . '/#sito'], 'inLanguage' => 'it-IT', 'mainEntity' => ['@id' => $persona['@id']]];
    if ($a['aggiornato']) $pagina['dateModified'] = str_replace(' ', 'T', (string)$a['aggiornato']);
    return [$html, [$pagina, $persona]];
}
