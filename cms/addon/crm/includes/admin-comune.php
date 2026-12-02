<?php
/**
 * Addon CRM: i pezzi comuni delle pagine del pannello (indirizzi, schede in alto, foglio e script, moduli piccoli).
 * addon-pagina.php ha già controllato chi entra: amministratore, o commerciale sulle pagine di 'pannello_ruoli'.
 */
require_once __DIR__ . '/agganci.php';
require_once __DIR__ . '/calendario.php';
crm_tabelle_ok();

function crm_url(string $p, array $q = []): string {
    return 'addon-pagina.php?a=crm&p=' . $p . ($q ? '&' . http_build_query($q) : '');
}

/** Dopo un POST: torna alla pagina (303, senza memoria) con l'ancora. */
function crm_torna(string $url, string $ancora = ''): never {
    header('Cache-Control: no-store');
    header('Location: ' . $url . ($ancora !== '' ? '#' . $ancora : ''), true, 303);
    exit;
}

/** Una pagina che l'utente non può vedere (non c'è, o è di un altro commerciale): 404, la stessa risposta nei due casi. */
function crm_non_trovato(string $cosa = 'Questa scheda'): never {
    http_response_code(404);
    $adminTitle = 'CRM';
    require CMS_ADMIN . '/includes/admin-header.php';
    echo '<div class="form-card"><h3>Non trovato</h3><p>' . h($cosa) . ' non c\'è, oppure non è fra le tue.</p><p><a class="btn btn-secondary btn-sm" href="' . h(crm_url('oggi')) . '">Torna al CRM</a></p></div>';
    require CMS_ADMIN . '/includes/admin-footer.php';
    exit;
}

/** Un id dalla query o dal modulo (solo cifre; tutto il resto vale 0). */
function crm_id_da(string $k): int {
    $v = $_POST[$k] ?? $_GET[$k] ?? '';
    return crm_intero($v);
}

/** Le schede in alto in ogni pagina del CRM, e il foglio dell'addon. */
function crm_testa(string $qui): void {
    $voci = ['oggi' => 'Oggi', 'contatti' => 'Contatti', 'aziende' => 'Aziende', 'trattative' => 'Trattative', 'preventivi' => 'Preventivi', 'attivita' => 'Attività', 'calendario' => 'Calendario'];
    if (crm_admin()) $voci['impostazioni'] = 'Impostazioni'; // 2.51.0: l'importazione sta in Newsletter e form (con le colonne del CRM)
    $css = dirname(__DIR__) . '/assets/crm.css';
    echo '<link rel="stylesheet" href="' . h(cms_modulo_url('crm') . '/assets/crm.css?v=' . (int)@filemtime($css)) . '">';
    echo '<nav class="imp-schede crm-schede" aria-label="Le parti del CRM">';
    // 2.51.0: con Prenotazioni acceso il Calendario è la sua Agenda.
    foreach ($voci as $k => $n) echo '<a href="' . h($k === 'calendario' ? crm_calendario_url() : crm_url($k)) . '"' . ($k === $qui ? ' class="attiva" aria-current="page"' : '') . '>' . h($n) . '</a>';

    echo '</nav>';
}

function crm_script(): void {
    $js = dirname(__DIR__) . '/assets/crm.js';
    echo '<script src="' . h(cms_modulo_url('crm') . '/assets/crm.js?v=' . (int)@filemtime($js)) . '" defer></script>';
}

/** La tendina del commerciale (solo per l'amministratore; per il commerciale un testo). */
function crm_campo_commerciale(int $scelto, string $id = 'crm-comm'): string {
    if (!crm_admin()) return '';
    $o = '<option value="0">Nessuno</option>';
    foreach (crm_commerciali() as $k => $n) $o .= '<option value="' . $k . '"' . ($k === $scelto ? ' selected' : '') . '>' . h($n) . '</option>';
    return '<div class="form-group"><label for="' . h($id) . '">Commerciale</label><select id="' . h($id) . '" name="commerciale_id">' . $o . '</select></div>';
}

function crm_nome_commerciale(int $id): string {
    if (!$id) return 'nessuno';
    static $c = null;
    $c ??= crm_commerciali();
    return $c[$id] ?? 'utente tolto';
}

/** Il nome di una persona in parole (nome e cognome, o l'email). */
function crm_nome_persona(array $r): string {
    $n = trim(crm_vedi(($r['nome'] ?? '') . ' ' . ($r['cognome'] ?? '')));
    return $n !== '' ? $n : (string)($r['email'] ?? '');
}

/** La riga di un'attività (elenco di Oggi, Attività, schede), con "Fatto" e l'esito. */
function crm_riga_compito(array $c, string $ritorno): string {
    $scaduto = !$c['fatto_at'] && $c['scadenza'] && substr((string)$c['scadenza'], 0, 10) < date('Y-m-d');
    $chi = crm_nome_persona($c);
    $h = '<li class="crm-compito' . ($scaduto ? ' crm-scaduto' : '') . ($c['fatto_at'] ? ' crm-fatto' : '') . '" data-compito="' . (int)$c['id'] . '">';
    $h .= '<div class="crm-compito-testa"><span class="crm-tipo">' . h(CRM_TIPI_COMPITO[$c['tipo']] ?? '') . '</span> <a href="' . h(crm_url('attivita', ['id' => (int)$c['id']])) . '"><b>' . h(crm_vedi($c['titolo'])) . '</b></a></div>';
    $h .= '<div class="crm-compito-dati">';
    if ($chi !== '' && (int)$c['contatto_id']) $h .= '<a href="' . h(crm_url('contatti', ['id' => (int)$c['contatto_id']])) . '">' . h($chi) . '</a>';
    if (!empty($c['azienda'])) $h .= ' <span class="crm-muto">(' . h(crm_vedi($c['azienda'])) . ')</span>';
    if ($c['scadenza']) $h .= ' <span class="crm-quando">' . ($scaduto ? '<b>Scaduta:</b> ' : '') . h(date('d/m/Y H:i', strtotime((string)$c['scadenza']))) . '</span>';
    if (crm_admin()) $h .= ' <span class="crm-muto">&middot; ' . h(crm_nome_commerciale((int)$c['commerciale_id'])) . '</span>';
    if ($c['fatto_at']) $h .= ' <span class="crm-esito">&#10003; ' . h(crm_esito_testo((string)$c['esito'])) . ', ' . h(date('d/m H:i', strtotime((string)$c['fatto_at']))) . '</span>';
    $h .= '</div>';
    if (!$c['fatto_at']) {
        $id = (int)$c['id'];
        $o = '';
        foreach (CRM_ESITI as $k => $e) $o .= '<option value="' . $k . '">' . h($e[1]) . '</option>';
        $h .= '<form method="post" action="' . h(crm_url('attivita')) . '" class="crm-chiudi">' . csrf_field() . '<input type="hidden" name="azione" value="chiudi"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="ritorno" value="' . h($ritorno) . '">'
            . '<label class="sr-solo" for="crm-es-' . $id . '">Esito</label><select id="crm-es-' . $id . '" name="esito">' . $o . '</select>'
            . '<label class="sr-solo" for="crm-nt-' . $id . '">Nota (facoltativa)</label><input type="text" id="crm-nt-' . $id . '" name="nota" maxlength="2000" placeholder="nota, facoltativa">'
            . '<button type="submit" class="btn btn-primary btn-sm">Fatto</button></form>';
    }
    return $h . '</li>';
}

/** Un indirizzo di ritorno sicuro: solo una pagina del CRM. */
function crm_ritorno_sicuro($v, string $altrimenti): string {
    $s = is_string($v) ? $v : '';
    return preg_match('~^addon-pagina\.php\?a=crm&p=[a-z]+(&[A-Za-z0-9_=&%.-]*)?$~', $s) ? $s : $altrimenti;
}

/** 2.54.0: l'indirizzo intero dell'area dei commerciali fuori dal pannello (lo stesso di crm_area_indirizzo() di area.php). */
function crm_area_indirizzo_pannello(): string {
    return rtrim((string)cms_url_sito(), '/') . '/crm/';
}
