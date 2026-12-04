<?php
/**
 * I pezzi comuni delle pagine del pannello dell'addon Prenotazioni (addon-pagina.php?a=prenotazioni&p=...).
 * addon-pagina.php ha già controllato l'accesso (amministratore; dalla 2.51.0 l'Agenda anche per i ruoli degli addon, che lì
 * vedono solo le voci degli addon, pren_admin_tutto()) e caricato auth e CSRF.
 */
require_once __DIR__ . '/prenotazioni.php';
pren_schema();

function pren_admin_url(string $p, array $q = []): string {
    return 'addon-pagina.php?' . http_build_query(['a' => 'prenotazioni', 'p' => $p] + $q);
}

/** 2.51.0: chi vede le prenotazioni e le altre pagine dell'addon: solo l'amministratore. */
function pren_admin_tutto(): bool {
    return function_exists('is_admin') && is_admin();
}

/**
 * 2.51.0: le voci che gli addon accesi mettono nell'Agenda (filtro agenda_voci, chiamato con l'inizio e la fine del periodo
 * in secondi): ognuna con inizio e fine (secondi), titolo, dettaglio, indirizzo del pannello, gruppo ("CRM") e fatto. Ogni
 * addon dà solo quello che l'utente collegato può vedere (il Commerciale le sue attività). Prenotazioni non legge le tabelle
 * degli altri addon: mostra quello che riceve, con l'escape. Ritorna [giorno AAAA-MM-GG => [voci]].
 */
function pren_agenda_voci_extra(int $da, int $a, DateTimeZone $tz): array {
    $x = [];
    if (function_exists('cms_filtro')) {
        try { $x = cms_filtro('agenda_voci', [], $da, $a); } catch (Throwable $e) { error_log('agenda_voci: ' . $e->getMessage()); $x = []; }
    }
    $out = [];
    foreach (is_array($x) ? array_slice($x, 0, 3000) : [] as $v) {
        if (!is_array($v) || !is_int($v['inizio'] ?? null) || $v['inizio'] < $da || $v['inizio'] >= $a) continue;
        $url = is_string($v['url'] ?? null) && preg_match('~^addon-pagina\.php\?[A-Za-z0-9_=&%.-]*$~', $v['url']) ? $v['url'] : '';
        $fine = is_int($v['fine'] ?? null) && $v['fine'] > $v['inizio'] ? $v['fine'] : $v['inizio'];
        $out[(new DateTimeImmutable('@' . $v['inizio']))->setTimezone($tz)->format('Y-m-d')][] = ['inizio_ts' => $v['inizio'], 'fine_ts' => $fine, 'esterna' => true, 'url' => $url,
            'titolo' => mb_substr((string)($v['titolo'] ?? ''), 0, 200), 'dettaglio' => mb_substr((string)($v['dettaglio'] ?? ''), 0, 300),
            'gruppo' => mb_substr((string)($v['gruppo'] ?? 'Altro'), 0, 30), 'fatto' => !empty($v['fatto'])];
    }
    return $out;
}

/** 2.51.0: i collegamenti che gli addon mettono sopra l'Agenda (filtro agenda_azioni: [testo, indirizzo del pannello]). */
function pren_agenda_azioni_extra(): array {
    $x = [];
    if (function_exists('cms_filtro')) {
        try { $x = cms_filtro('agenda_azioni', []); } catch (Throwable $e) { error_log('agenda_azioni: ' . $e->getMessage()); $x = []; }
    }
    $out = [];
    foreach (is_array($x) ? array_slice($x, 0, 6) : [] as $v) {
        if (is_array($v) && is_string($v[0] ?? null) && is_string($v[1] ?? null) && preg_match('~^addon-pagina\.php\?[A-Za-z0-9_=&%.#-]*$~', $v[1])) $out[] = [mb_substr($v[0], 0, 60), $v[1]];
    }
    return $out;
}

/** Le schede in cima a ogni pagina, e il foglio di stile del pannello dell'addon. */
function pren_admin_schede(string $qui): void {
    $schede = ['agenda' => 'Agenda', 'elenco' => 'Prenotazioni', 'servizi' => 'Servizi', 'persone' => 'Persone e orari', 'impostazioni' => 'Impostazioni'];
    $f = dirname(__DIR__) . '/assets/admin.css';
    echo '<link rel="stylesheet" href="' . h(cms_base() . '/addon/prenotazioni/assets/admin.css?v=' . (is_file($f) ? filemtime($f) : 0)) . '">';
    if (!pren_admin_tutto()) return; // 2.51.0: un ruolo di un addon sull'Agenda: niente schede delle pagine che non apre

    echo '<nav class="pa-schede" aria-label="Prenotazioni">';
    foreach ($schede as $k => $n) echo '<a href="' . h(pren_admin_url($k)) . '"' . ($k === $qui ? ' class="attivo" aria-current="page"' : '') . '>' . h($n) . '</a>';
    // 2.1: la prenotazione presa al telefono o di persona, da ogni pagina dell'addon.
    if (pren_servizi(true)) echo '<a class="pa-nuova" id="pa-vai-nuova" href="' . h(pren_admin_url('nuova')) . '"' . ($qui === 'nuova' ? ' aria-current="page"' : '') . '>+ Nuova prenotazione</a>';
    echo '</nav>';
    if (!pren_servizi() || !pren_risorse()) {
        echo '<div class="pa-avviso"><b>Per cominciare:</b> ' . (!pren_risorse() ? 'aggiungi chi lavora e i suoi orari in <a href="' . h(pren_admin_url('persone')) . '">Persone e orari</a>' : '') . (!pren_risorse() && !pren_servizi() ? ', poi ' : '')
            . (!pren_servizi() ? 'scrivi i servizi che si possono prenotare in <a href="' . h(pren_admin_url('servizi')) . '">Servizi</a>' : '') . '. Poi metti il widget <b>Prenota</b> in una pagina con l\'editor.</div>';
    }
}

function pren_stato_badge(string $s): string {
    $cl = ['da_confermare' => 'badge-scheduled', 'confermata' => 'badge-published', 'svolta' => 'badge-draft', 'non_presentato' => 'badge-pillar', 'annullata' => 'badge-cluster'][$s] ?? 'badge-draft';
    return '<span class="badge ' . $cl . '">' . h(PREN_STATI[$s] ?? $s) . '</span>';
}

/** Le righe delle chiusure (dal, al, motivo) di un modulo del pannello: quelle salvate più tre vuote. */
function pren_admin_chiusure_campi(string $nome, array $chiusure): string {
    $righe = array_values(array_map(fn($c) => ['dal' => $c[0], 'al' => $c[1], 'motivo' => $c[2]], pren_chiusure($chiusure)));
    for ($i = 0; $i < 3; $i++) $righe[] = ['dal' => '', 'al' => '', 'motivo' => ''];
    $out = '<div class="pa-chiusure"><div class="pa-chiusura pa-chiusura-testa" aria-hidden="true"><span>Dal</span><span>Al (vuoto: un giorno)</span><span>Motivo</span></div>';
    foreach ($righe as $i => $r) {
        $out .= '<div class="pa-chiusura"><input type="date" name="' . $nome . '[' . $i . '][dal]" value="' . h($r['dal']) . '" aria-label="Dal"><input type="date" name="' . $nome . '[' . $i . '][al]" value="' . h($r['al'] !== $r['dal'] ? $r['al'] : '') . '" aria-label="Al">'
            . '<input name="' . $nome . '[' . $i . '][motivo]" value="' . h($r['motivo']) . '" maxlength="80" placeholder="Ferie" aria-label="Motivo"></div>';
    }
    return $out . '</div>';
}

/** Le chiusure arrivate da un modulo: solo date vere, al massimo 60. */
function pren_admin_chiusure_leggi(mixed $l): array {
    $out = [];
    foreach (is_array($l) ? $l : [] as $c) {
        if (!is_array($c)) continue;
        $da = (string)($c['dal'] ?? '');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $da)) continue;
        $a = (string)($c['al'] ?? '');
        $out[] = ['dal' => $da, 'al' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $a) && $a >= $da ? $a : $da, 'motivo' => pren_testo($c['motivo'] ?? '', 80)];
        if (count($out) >= 60) break;
    }
    return $out;
}

function pren_admin_vai(string $p, array $q = []): never {
    header('Location: ' . pren_admin_url($p, $q));
    exit;
}
