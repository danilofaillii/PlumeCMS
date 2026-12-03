<?php
/**
 * Addon CRM (2.50.0): un lettore MIME per le email ricevute (le risposte lette dalla casella IMAP). Senza librerie: legge le
 * intestazioni (con le parole codificate RFC 2047), le parti multipart (al massimo CRM_MIME_PARTI, profondità CRM_MIME_PROF),
 * quoted-printable e base64, e porta ogni testo in UTF-8 dal suo charset (uno sconosciuto vale Windows-1252). Dell'email
 * tiene solo il testo: la parte text/plain, o quella text/html ridotta a testo con posta_testo_da_html() (niente script,
 * stili, immagini, link nascosti). Gli allegati non si salvano: si contano. Manuale tecnico, capitolo 61.10.
 */

const CRM_MIME_PARTI = 60;
const CRM_MIME_PROF = 8;
const CRM_MIME_TESTO_MAX = 100000;

/**
 * Legge un messaggio grezzo. Ritorna ['h' => [nome minuscolo => [valori grezzi]], 'testo' => testo UTF-8, 'allegati' => n].
 */
function crm_mime(string $raw): array {
    $stato = ['parti' => 0, 'allegati' => 0, 'piano' => null, 'html' => null];
    [$h, $corpo] = crm_mime_dividi($raw);
    crm_mime_parte($h, $corpo, 0, $stato);
    $testo = $stato['piano'] ?? ($stato['html'] !== null ? posta_testo_da_html($stato['html']) : '');
    $testo = str_replace(["\r\n", "\r"], "\n", $testo);
    $testo = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $testo) ?? '';
    $testo = preg_replace("/\n{4,}/", "\n\n\n", $testo) ?? $testo;
    return ['h' => $h, 'testo' => trim(mb_substr($testo, 0, CRM_MIME_TESTO_MAX)), 'allegati' => $stato['allegati']];
}

/** Intestazioni e corpo. Le intestazioni ripiegate (riga che comincia con spazio o tab) si riuniscono; al massimo 300. */
function crm_mime_dividi(string $raw): array {
    $p = preg_split("/\r?\n\r?\n/", $raw, 2);
    $testa = substr((string)($p[0] ?? ''), 0, 65536);
    $corpo = (string)($p[1] ?? '');
    $h = [];
    $riga = '';
    $righe = preg_split("/\r?\n/", $testa);
    $righe[] = '';
    foreach ($righe as $l) {
        if ($l !== '' && ($l[0] === ' ' || $l[0] === "\t")) { $riga .= ' ' . ltrim($l); continue; }
        if ($riga !== '' && preg_match('/^([A-Za-z0-9!#$%&\'*+.^_`|~-]{1,80}):\s*(.*)$/s', $riga, $m) && count($h, COUNT_RECURSIVE) < 400) {
            $h[strtolower($m[1])][] = trim($m[2]);
        }
        $riga = $l;
    }
    return [$h, $corpo];
}

/** Il primo valore di un'intestazione, '' se manca. */
function crm_mime_h(array $h, string $nome): string { return (string)($h[strtolower($nome)][0] ?? ''); }

/** Content-Type in [tipo/sottotipo, [parametri]]. */
function crm_mime_tipo(string $v): array {
    $parti = explode(';', $v);
    $tipo = strtolower(trim((string)array_shift($parti)));
    $par = [];
    if (preg_match_all('/([A-Za-z0-9_*-]+)\s*=\s*("((?:[^"\\\\]|\\\\.)*)"|[^;\s]+)/', $v, $mm, PREG_SET_ORDER)) {
        foreach ($mm as $m) $par[strtolower($m[1])] = isset($m[3]) && $m[3] !== '' ? stripcslashes($m[3]) : trim($m[2], '"');
    }
    return [$tipo === '' ? 'text/plain' : $tipo, $par];
}

function crm_mime_parte(array $h, string $corpo, int $prof, array &$stato): void {
    if (++$stato['parti'] > CRM_MIME_PARTI || $prof > CRM_MIME_PROF) return;
    [$tipo, $par] = crm_mime_tipo(crm_mime_h($h, 'content-type') ?: 'text/plain; charset=us-ascii');
    $disp = strtolower(crm_mime_h($h, 'content-disposition'));
    if (str_starts_with($tipo, 'multipart/')) {
        $confine = (string)($par['boundary'] ?? '');
        if ($confine === '' || strlen($confine) > 200) return;
        $pezzi = explode('--' . $confine, $corpo);
        array_shift($pezzi); // il preambolo
        foreach ($pezzi as $pz) {
            if (str_starts_with($pz, '--')) break; // la chiusura
            $pz = preg_replace('/^[ \t]*\r?\n/', '', $pz) ?? $pz;
            [$hp, $cp] = crm_mime_dividi($pz);
            $cp = preg_replace('/\r?\n$/', '', $cp) ?? $cp;
            crm_mime_parte($hp, $cp, $prof + 1, $stato);
            if ($stato['parti'] > CRM_MIME_PARTI) break;
        }
        return;
    }
    $allegato = str_starts_with($disp, 'attachment') || (!str_starts_with($tipo, 'text/plain') && !str_starts_with($tipo, 'text/html'));
    if ($allegato) { $stato['allegati']++; return; }
    $dati = crm_mime_decodifica($corpo, strtolower(crm_mime_h($h, 'content-transfer-encoding')));
    $dati = crm_mime_utf8($dati, (string)($par['charset'] ?? ''));
    if ($tipo === 'text/plain' && $stato['piano'] === null) $stato['piano'] = $dati;
    elseif ($tipo === 'text/html' && $stato['html'] === null) $stato['html'] = $dati;
}

function crm_mime_decodifica(string $s, string $cte): string {
    $cte = trim($cte);
    if ($cte === 'base64') return (string)base64_decode(preg_replace('/[^A-Za-z0-9+\/=]/', '', $s) ?? '');
    if ($cte === 'quoted-printable') return quoted_printable_decode($s);
    return $s;
}

/** Un testo in UTF-8 dal suo charset. Un charset sconosciuto o sbagliato vale Windows-1252; i byte rotti diventano "?". */
function crm_mime_utf8(string $s, string $cs): string {
    $cs = strtoupper(trim($cs, " \"'"));
    if ($cs === '' || $cs === 'UTF-8' || $cs === 'UTF8' || $cs === 'US-ASCII' || $cs === 'ASCII') {
        return mb_check_encoding($s, 'UTF-8') ? $s : (string)mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    }
    $alias = ['LATIN1' => 'ISO-8859-1', 'CP1252' => 'Windows-1252', 'WINDOWS-1252' => 'Windows-1252', 'ISO8859-1' => 'ISO-8859-1', 'ISO8859-15' => 'ISO-8859-15'];
    $cs = $alias[$cs] ?? $cs;
    if (!preg_match('/^[A-Z0-9_.:-]{1,40}$/', $cs)) $cs = 'Windows-1252';
    try {
        $r = mb_convert_encoding($s, 'UTF-8', $cs);
    } catch (Throwable $e) {
        $r = mb_convert_encoding($s, 'UTF-8', 'Windows-1252');
    }
    return mb_scrub((string)$r, 'UTF-8');
}

/** Un'intestazione in chiaro: le parole codificate (=?charset?B|Q?...?=) diventano testo; fra due parole codificate lo spazio sparisce. */
function crm_mime_testo_h(string $v): string {
    $v = preg_replace('/(=\?[^?\s]{1,40}\?[BbQq]\?[^?\s]*\?=)\s+(?==\?)/', '$1', $v) ?? $v;
    $v = preg_replace_callback('/=\?([^?\s]{1,40})\?([BbQq])\?([^?\s]*)\?=/', function ($m) {
        $cs = preg_replace('/\*.*$/', '', $m[1]);
        $b = strtoupper($m[2]) === 'B' ? (string)base64_decode($m[3]) : quoted_printable_decode(str_replace('_', ' ', $m[3]));
        return crm_mime_utf8($b, (string)$cs);
    }, $v) ?? $v;
    if (!mb_check_encoding($v, 'UTF-8')) $v = (string)mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
    return trim(preg_replace('/[\x00-\x1F\x7F]+/', ' ', $v) ?? '');
}

/** L'indirizzo di un'intestazione From o Reply-To: [nome, email minuscola] (email '' se non c'è). */
function crm_mime_indirizzo(string $v): array {
    $t = crm_mime_testo_h($v);
    $email = '';
    if (preg_match('/<([^<>\s]+@[^<>\s]+)>/', $t, $m)) $email = $m[1];
    elseif (preg_match('/([A-Za-z0-9._%+\'-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,})/', $t, $m)) $email = $m[1];
    $email = mb_strtolower(trim($email));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) $email = '';
    $nome = trim(preg_replace('/<[^>]*>/', '', $t) ?? '', " \t\"'");
    if ($nome === $email) $nome = '';
    return [mb_substr($nome, 0, 190), $email];
}

/** Gli identificativi <...> di Message-ID, In-Reply-To, References (solo quelli scritti bene, al massimo 50). */
function crm_mime_ids(string $v): array {
    preg_match_all('/<([^<>\s]{1,250})>/', $v, $m);
    return array_slice(array_values(array_unique($m[1])), 0, 50);
}

/**
 * Una risposta automatica o un rimbalzo? Auto-Submitted diverso da "no", X-Autoreply, X-Autorespond, Precedence bulk, junk,
 * list o auto_reply, rapporti di consegna (multipart/report), mittente MAILER-DAEMON o postmaster, Return-Path vuoto,
 * oggetti tipici ("Risposta automatica", "Fuori sede", "Out of office", "Undeliverable", "Delivery Status Notification").
 */
function crm_mime_automatica(array $h): bool {
    $as = strtolower(crm_mime_h($h, 'auto-submitted'));
    if ($as !== '' && $as !== 'no') return true;
    if (isset($h['x-autoreply']) || isset($h['x-autorespond']) || isset($h['x-autoresponder'])) return true;
    if (in_array(strtolower(crm_mime_h($h, 'precedence')), ['bulk', 'junk', 'list', 'auto_reply'], true)) return true;
    if (str_starts_with(strtolower(crm_mime_h($h, 'content-type')), 'multipart/report')) return true;
    if (trim(crm_mime_h($h, 'return-path')) === '<>') return true;
    [, $da] = crm_mime_indirizzo(crm_mime_h($h, 'from'));
    if (preg_match('/^(mailer-daemon|postmaster|no-?reply|noreply)@/i', $da)) return true;
    $ogg = crm_mime_testo_h(crm_mime_h($h, 'subject'));
    return (bool)preg_match('/^(risposta automatica|fuori sede|assente|out of office|automatic reply|auto(matic)?[- ]?reply|undeliverable|undelivered|delivery status notification|mail delivery (failed|subsystem)|returned mail|non recapitabile|messaggio non recapitato)/i', $ogg);
}

/**
 * Il testo di un'email per la scheda: [la parte nuova, la parte citata]. La citazione comincia alla prima riga "> ...", o a
 * "Il ... ha scritto:", "On ... wrote:", "-----Original Message-----", "-----Messaggio originale-----", "Da: ... " seguito da
 * "Inviato:"/"Data:". Solo per la visualizzazione: nel database resta tutto.
 */
function crm_mime_citazione(string $t): array {
    $righe = explode("\n", $t);
    foreach ($righe as $i => $l) {
        $x = trim($l);
        $prossima = trim((string)($righe[$i + 1] ?? ''));
        if ($i > 0 && ($x !== '' && $x[0] === '>' || preg_match('/^(il|on)\b.{3,200}\b(ha scritto|wrote)\s*:\s*$/i', $x) || preg_match('/^-{2,}\s*(original message|messaggio originale|messaggio inoltrato)\s*-{2,}$/i', $x)
            || (preg_match('/^(da|from)\s*:/i', $x) && preg_match('/^(inviato|data|sent|date|a|to)\s*:/i', $prossima)))) {
            $nuovo = rtrim(implode("\n", array_slice($righe, 0, $i)));
            if ($nuovo === '') break;
            return [$nuovo, implode("\n", array_slice($righe, $i))];
        }
    }
    return [$t, ''];
}
