<?php
/**
 * 3.1.0 (pacchetto B): i dati dell'attività e gli obblighi di legge, in un posto solo.
 *
 * Niente doppioni: quello che il CMS sa già si legge da dove sta.
 *  - nome dell'attività, ragione sociale (nome_legale), Partita IVA (piva), telefono, email, indirizzo e profili: gruppo "org"
 *    della configurazione SEO (SEO e AEO > Schema e AEO, "Chi sei sul web");
 *  - indirizzo a campi, telefono, email, scheda sulla mappa (google_scheda), fascia di prezzo e orari: la sede principale
 *    (includes/sedi.php), quando c'è.
 * Qui (impostazione attivita_dati, JSON) solo quello che mancava: codice fiscale, REA, PEC, pagamenti accettati, prenotazioni,
 * fascia di prezzo per chi non ha sedi, pagine dell'informativa privacy e cookie, la riga in fondo al sito accesa o spenta,
 * e "questo sito non è di un'attività" (niente avviso della Partita IVA).
 *
 * Usato da: includes/attivita-piede.php (la riga in fondo a ogni pagina), seo_jsonld_fissi() (dati per Google completi),
 * admin/attivita.php (Impostazioni > Dati dell'attività), admin/index.php (avviso in dashboard). Manuale tecnico 3.1.0,
 * pacchetto B (docs-sviluppo/3.1.0/attivita/tecnico.md).
 */

const ATTIVITA_IMPOSTAZIONE = 'attivita_dati';

/** I modi di pagare che si spuntano: chiave => [nome nel pannello, testo per Google (paymentAccepted)]. */
const ATTIVITA_PAGAMENTI = [
    'contanti' => ['Contanti', 'Contanti'],
    'carte' => ['Carte di credito e di debito', 'Carte di credito, Carte di debito'],
    'bancomat' => ['Bancomat', 'Bancomat'],
    'telefono' => ['Pagamento con il telefono', 'Pagamento con il telefono'],
    'bonifico' => ['Bonifico bancario', 'Bonifico bancario'],
    'buoni' => ['Buoni pasto', 'Buoni pasto'],
    'rate' => ['Pagamento a rate', 'Pagamento a rate'],
];

/** Come si prenota: chiave => nome nel pannello. */
const ATTIVITA_PRENOTA = ['' => 'Non si prenota (o non lo dico)', 'telefono' => 'Su appuntamento, per telefono o email', 'online' => 'Anche online, da una pagina del sito o da un servizio'];

/** I tipi di schema.org che sono un'attività con un luogo (LocalBusiness e sottotipi): solo loro prendono orari, geo e prezzi. */
const ATTIVITA_TIPI_LOCALI = ['LocalBusiness', 'ProfessionalService', 'Store', 'FoodEstablishment', 'Restaurant', 'BarOrPub', 'CafeOrCoffeeShop',
    'FastFoodRestaurant', 'Bakery', 'IceCreamShop', 'Winery', 'Brewery', 'HealthAndBeautyBusiness', 'BeautySalon', 'HairSalon', 'DaySpa',
    'NailSalon', 'TattooParlor', 'MedicalBusiness', 'Dentist', 'Physician', 'MedicalClinic', 'Optician', 'Pharmacy', 'LegalService', 'Attorney',
    'Notary', 'AccountingService', 'FinancialService', 'InsuranceAgency', 'RealEstateAgent', 'TravelAgency', 'EmploymentAgency',
    'HomeAndConstructionBusiness', 'Plumber', 'Electrician', 'HVACBusiness', 'HousePainter', 'Locksmith', 'RoofingContractor',
    'GeneralContractor', 'MovingCompany', 'AutomotiveBusiness', 'AutoRepair', 'AutoDealer', 'LodgingBusiness', 'Hotel', 'BedAndBreakfast',
    'Hostel', 'Campground', 'SportsActivityLocation', 'HealthClub', 'SportsClub', 'EntertainmentBusiness', 'ChildCare', 'DryCleaningOrLaundry',
    'AnimalShelter', 'ArchiveOrganization', 'EmergencyService', 'GovernmentOffice', 'Library', 'RadioStation', 'RecyclingCenter',
    'SelfStorage', 'ShoppingCenter', 'TouristInformationCenter', 'ClothingStore', 'BookStore', 'Florist', 'FurnitureStore', 'GardenStore',
    'GroceryStore', 'HardwareStore', 'JewelryStore', 'PetStore', 'ShoeStore', 'SportingGoodsStore', 'ToyStore', 'ElectronicsStore',
    'BikeStore', 'ComputerStore', 'ConvenienceStore', 'HobbyShop', 'LiquorStore', 'MensClothingStore', 'MusicStore', 'OfficeEquipmentStore',
    'OutletStore', 'PawnShop', 'TireShop', 'WholesaleStore', 'VeterinaryCare', 'EducationalOrganization', 'School'];

/** I tipi che prendono acceptsReservations (FoodEstablishment e sottotipi). */
const ATTIVITA_TIPI_PRENOTA = ['FoodEstablishment', 'Restaurant', 'BarOrPub', 'CafeOrCoffeeShop', 'FastFoodRestaurant', 'Bakery', 'IceCreamShop', 'Winery', 'Brewery'];

/** Le reti che sono profili (sameAs) nei widget dei social: non email, telefono, WhatsApp, feed, sito. */
const ATTIVITA_RETI_PROFILO = ['facebook', 'instagram', 'linkedin', 'youtube', 'x-social', 'telegram', 'tiktok', 'pinterest', 'spotify', 'github'];

function attivita_predefiniti(): array {
    return ['cf' => '', 'rea' => '', 'pec' => '', 'pagamenti' => [], 'pagamenti_altro' => '', 'prenota' => '', 'prenota_url' => '', 'prezzo' => '',
        'privacy_pagina' => 0, 'cookie_pagina' => 0, 'piede' => 1, 'senza_piva' => 0];
}

/** Testo semplice: senza tag, senza caratteri a 4 byte, senza a capo, fino a $max caratteri. */
function attivita_testo($x, int $max): string {
    $s = is_scalar($x) ? (string)$x : '';
    $s = html_entity_decode(strip_tags($s), ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $s = (string)preg_replace(['/[\x{10000}-\x{10FFFF}]/u', '/[\x00-\x1F\x7F]+/u', '/\s+/u'], ['', ' ', ' '], $s);
    return mb_substr(trim(str_replace(['<', '>'], '', $s)), 0, $max);
}

/** Il codice fiscale: 16 caratteri (persona) o 11 cifre (società); '' se non lo è. */
function attivita_cf(string $c): string {
    $c = strtoupper((string)preg_replace('/[\s.\-]/', '', $c));
    if (preg_match('/^[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z]$/', $c) || preg_match('/^\d{11}$/', $c)) return $c;
    return '';
}

/** Il numero REA: sigla della provincia e numero, "BO-123456"; '' se non lo è. */
function attivita_rea(string $r): string {
    $r = strtoupper(trim($r));
    if (preg_match('/^(?:REA\s*)?([A-Z]{2})\s*[-\s]?\s*(\d{1,8})$/', $r, $m)) return $m[1] . '-' . $m[2];
    return '';
}

/** La Partita IVA pulita (come seo_aeo_piva(), senza dipendere da seo-aeo.php). */
function attivita_piva(string $p): string {
    if (function_exists('seo_aeo_piva')) return seo_aeo_piva($p);
    $p = strtoupper((string)preg_replace('/[\s.\-]/', '', $p));
    if (preg_match('/^(IT)?(\d{11})$/', $p, $m)) return 'IT' . $m[2];
    if (preg_match('/^[A-Z]{2}[A-Z0-9]{8,12}$/', $p)) return $p;
    return '';
}

/** Come si scrive la Partita IVA sul sito: le 11 cifre italiane senza IT davanti, un numero europeo com'è. */
function attivita_piva_testo(string $p): string {
    $p = attivita_piva($p);
    return str_starts_with($p, 'IT') ? substr($p, 2) : $p;
}

/** Un link per prenotare: https:// intero o un percorso del sito (/prenota/); '' se no. */
function attivita_link_ok(string $u): string {
    $u = trim($u);
    if ($u === '') return '';
    if (preg_match('~^/(?!/)[^\s"\'<>\\\\]{0,300}$~', $u)) return $u;
    if (preg_match('~^https://[^\s"\'<>\\\\]{4,490}$~i', $u) && filter_var($u, FILTER_VALIDATE_URL)) return $u;
    return '';
}

/** I dati salvati, ripuliti, sopra i predefiniti. */
function attivita_valori(): array {
    $j = json_decode((string)(function_exists('get_setting') ? get_setting(ATTIVITA_IMPOSTAZIONE, '') : ''), true);
    return attivita_pulisci(is_array($j) ? $j : []);
}

function attivita_pulisci(array $p): array {
    $v = attivita_predefiniti();
    $v['cf'] = attivita_cf(is_scalar($p['cf'] ?? null) ? (string)$p['cf'] : '');
    $v['rea'] = attivita_rea(is_scalar($p['rea'] ?? null) ? (string)$p['rea'] : '');
    $pec = attivita_testo($p['pec'] ?? '', 120);
    $v['pec'] = filter_var($pec, FILTER_VALIDATE_EMAIL) ? $pec : '';
    $pag = is_array($p['pagamenti'] ?? null) ? $p['pagamenti'] : [];
    $v['pagamenti'] = array_values(array_filter(array_keys(ATTIVITA_PAGAMENTI), fn($k) => in_array($k, $pag, true)));
    $v['pagamenti_altro'] = attivita_testo($p['pagamenti_altro'] ?? '', 120);
    $v['prenota'] = isset(ATTIVITA_PRENOTA[(string)($p['prenota'] ?? '')]) && is_string($p['prenota'] ?? '') ? (string)($p['prenota'] ?? '') : '';
    $v['prenota_url'] = $v['prenota'] === 'online' ? attivita_link_ok(is_scalar($p['prenota_url'] ?? null) ? (string)$p['prenota_url'] : '') : '';
    $prezzi = defined('SEDI_PREZZI') ? SEDI_PREZZI : ['', '€', '€€', '€€€', '€€€€'];
    $pz = is_scalar($p['prezzo'] ?? null) ? (string)$p['prezzo'] : '';
    $v['prezzo'] = in_array($pz, $prezzi, true) ? $pz : '';
    $v['privacy_pagina'] = max(0, (int)($p['privacy_pagina'] ?? 0));
    $v['cookie_pagina'] = max(0, (int)($p['cookie_pagina'] ?? 0));
    $v['piede'] = array_key_exists('piede', $p) ? (empty($p['piede']) ? 0 : 1) : 1;
    $v['senza_piva'] = empty($p['senza_piva']) ? 0 : 1;
    return $v;
}

/**
 * Controlla i campi del pannello. Ritorna [dati puliti, errori per campo]. Un campo sbagliato non si salva (resta com'era),
 * gli altri sì.
 */
function attivita_valida(array $in, array $prima): array {
    $err = [];
    $out = attivita_pulisci($in + $prima);
    foreach (['cf' => 'Codice fiscale: 16 caratteri (persona) o 11 cifre (società).', 'rea' => 'REA: la sigla della provincia e il numero, per esempio BO-123456.',
        'pec' => 'PEC: scrivi un indirizzo email intero, per esempio nome@pec.it.'] as $k => $msg) {
        if (trim((string)($in[$k] ?? '')) !== '' && $out[$k] === '') { $err[$k] = $msg; $out[$k] = $prima[$k]; }
    }
    if (($in['prenota'] ?? '') === 'online' && trim((string)($in['prenota_url'] ?? '')) !== '' && $out['prenota_url'] === '') {
        $err['prenota_url'] = 'Il link per prenotare deve cominciare con https:// oppure essere una pagina del sito che comincia con /, per esempio /prenota/.';
        $out['prenota_url'] = $prima['prenota_url'];
    }
    return [$out, $err];
}

function attivita_salva(array $v): array {
    $v = attivita_pulisci($v);
    save_setting(ATTIVITA_IMPOSTAZIONE, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    return $v;
}

// ------------------------------------------------------------
// Le pagine dell'informativa privacy e cookie
// ------------------------------------------------------------

/** Una pagina pubblicata: [id, percorso] dall'id scelto, oppure dal primo slug dell'elenco che c'è; null se nessuna. */
function attivita_pagina(int $id, array $slug): ?array {
    if (!function_exists('contenuti_leggi')) require_once __DIR__ . '/contenuti.php';
    try {
        if ($id > 0 && ($r = contenuti_leggi('pagine', $id)) && contenuti_stato('pagine', $r) === 'pubblicato') return [(int)$r['id'], contenuti_percorso('pagine', $r)];
        $ph = implode(',', array_fill(0, count($slug), '?'));
        $st = db()->prepare('SELECT * FROM ' . tbl('pages') . " WHERE slug IN ($ph) AND cestino IS NULL AND status = 'published'");
        $st->execute($slug);
        $righe = $st->fetchAll();
        foreach ($slug as $s) foreach ($righe as $r) if ($r['slug'] === $s && contenuti_stato('pagine', $r) === 'pubblicato') return [(int)$r['id'], contenuti_percorso('pagine', $r)];
    } catch (Throwable $e) { error_log('dati dell\'attività, pagina: ' . $e->getMessage()); }
    return null;
}

const ATTIVITA_SLUG_PRIVACY = ['privacy-policy', 'privacy', 'informativa-privacy'];
const ATTIVITA_SLUG_COOKIE = ['cookie-policy', 'cookie', 'informativa-cookie', 'cookies'];

function attivita_pagina_privacy(?array $d = null): ?array { $d = $d ?? attivita_valori(); return attivita_pagina($d['privacy_pagina'], ATTIVITA_SLUG_PRIVACY); }
function attivita_pagina_cookie(?array $d = null): ?array { $d = $d ?? attivita_valori(); return attivita_pagina($d['cookie_pagina'], ATTIVITA_SLUG_COOKIE); }

/** L'informativa sui cookie creata qui e non ancora pubblicata (fuori dal cestino): il suo id, o 0. */
function attivita_cookie_bozza(?array $d = null): int {
    $d = $d ?? attivita_valori();
    if ($d['cookie_pagina'] <= 0) return 0;
    try {
        $st = db()->prepare('SELECT id FROM ' . tbl('pages') . " WHERE id = ? AND cestino IS NULL AND status <> 'published'");
        $st->execute([$d['cookie_pagina']]);
        return (int)$st->fetchColumn();
    } catch (Throwable $e) { return 0; }
}

/** Il testo di partenza dell'informativa sui cookie (HTML semplice), con i dati che il sito conosce. */
function attivita_cookie_testo(): string {
    $q = attivita_quadro();
    $h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $titolare = $q['ragione'] !== '' ? $q['ragione'] : $q['nome'];
    $chi = $h($titolare) . ($q['piva'] !== '' ? ', Partita IVA ' . $h($q['piva']) : '') . ($q['indirizzo'] !== '' ? ', ' . $h($q['indirizzo']) : '');
    $scrivi = $q['email'] !== '' ? ' Per qualunque domanda scrivi a <a href="mailto:' . $h($q['email']) . '">' . $h($q['email']) . '</a>.' : '';
    $esterni = [];
    try {
        $a = function_exists('seo_cfg') ? (array)(seo_cfg()['analisi'] ?? []) : [];
        foreach (['ga4' => 'Google Analytics', 'gtm' => 'Google Tag Manager', 'pixel' => 'Meta Pixel', 'clarity' => 'Microsoft Clarity'] as $k => $n) if (trim((string)($a[$k] ?? '')) !== '') $esterni[] = $n;
    } catch (Throwable $e) {}
    $html = '<p><strong>Da rileggere prima di pubblicare.</strong> Questo è un testo di partenza preparato da plumeCMS con i dati del sito: controlla che descriva quello che il sito usa davvero.</p>'
        . '<h2>Chi è il titolare</h2><p>Il titolare del trattamento è ' . $chi . '.' . $scrivi . '</p>'
        . '<h2>Che cosa sono i cookie</h2><p>I cookie sono piccoli file che un sito salva nel browser di chi lo visita, per ricordare qualcosa fra una pagina e l\'altra. Alcuni sono necessari perché il sito funzioni, altri servono a contare le visite o a mostrare pubblicità e si usano solo con il tuo consenso.</p>'
        . '<h2>I cookie tecnici di questo sito</h2><p>Questi cookie servono al funzionamento del sito e non chiedono il consenso:</p><ul>'
        . '<li><strong>plume_rifiuta</strong>: ricorda per un anno la scelta che hai fatto sul banner dei cookie, così non te la chiediamo a ogni pagina.</li>'
        . '<li><strong>Cookie di sessione</strong>: si usano solo se entri in un\'area riservata o se metti qualcosa nel carrello; si cancellano quando chiudi il browser o esci.</li></ul>'
        . '<h2>Le statistiche</h2><p>Il sito conta le visite in forma anonima, senza cookie di profilazione e senza dati che permettano di riconoscerti.</p>'
        . '<h2>Servizi esterni</h2>'
        . ($esterni ? '<p>Il sito usa questi servizi, che possono salvare cookie loro solo dopo il tuo consenso sul banner: ' . $h(implode(', ', $esterni)) . '. <strong>Da completare</strong>: per ognuno scrivi a cosa serve e il link alla sua informativa.</p>'
            : '<p>Oggi il sito non usa servizi esterni che salvano cookie. <strong>Da completare</strong> se ne aggiungi uno (statistiche di terzi, video incorporati, mappe, pubblicità): scrivi quale, a cosa serve e il link alla sua informativa.</p>')
        . '<h2>Come cambiare la tua scelta</h2><p>Puoi cambiare idea quando vuoi: cancella i cookie del sito dalle impostazioni del browser e il banner ti chiederà di nuovo il consenso. Dalle impostazioni del browser puoi anche bloccare tutti i cookie, ma alcune parti del sito potrebbero non funzionare.</p>'
        . '<h2>I tuoi diritti</h2><p>Puoi chiedere di vedere, correggere o cancellare i tuoi dati e opporti al loro uso, scrivendo al titolare. Puoi anche rivolgerti al Garante per la protezione dei dati personali.</p>'
        . '<p>Ultimo aggiornamento: ' . date('d/m/Y') . '.</p>';
    return $html;
}

/** Crea in bozza la pagina "Informativa sui cookie" (se manca) e la sceglie come pagina dei cookie. Ritorna l'id. */
function attivita_crea_cookie(string $autore = ''): int {
    if (!function_exists('contenuti_salva')) require_once __DIR__ . '/contenuti.php';
    $slug = 'cookie-policy'; $n = 2;
    while (!contenuti_slug_libero('pagine', $slug, 0)) $slug = 'cookie-policy-' . $n++;
    $id = contenuti_salva('pagine', 0, ['title' => 'Informativa sui cookie', 'slug' => $slug, 'stato' => 'bozza', 'data' => date('Y-m-d'),
        'contenuto' => attivita_cookie_testo(), 'content_format' => 'html', 'robots' => 'index',
        'seo_description' => 'Quali cookie usa il sito, a cosa servono e come cambiare la tua scelta.'], $autore);
    $d = attivita_valori();
    $d['cookie_pagina'] = $id;
    attivita_salva($d);
    return $id;
}

// ------------------------------------------------------------
// Il quadro: tutti i dati dell'attività, da dove stanno
// ------------------------------------------------------------

/**
 * Tutti i dati in un array, presi da dove stanno (configurazione SEO, sede principale, dati in più). Le chiavi ci sono
 * sempre, vuote se il dato manca. Una lettura per richiesta ($azzera dopo un salvataggio).
 */
function attivita_quadro(bool $azzera = false): array {
    static $c = null;
    if ($c !== null && !$azzera) return $c;
    if (!function_exists('seo_cfg')) require_once __DIR__ . '/seo.php';
    $o = (array)(seo_cfg($azzera)['org'] ?? []);
    $d = attivita_valori();
    $sede = null;
    try { if (function_exists('sedi_tutte')) { sedi_tutte($azzera); $sede = sedi_principale(); } } catch (Throwable $e) { error_log('dati dell\'attività, sede: ' . $e->getMessage()); }
    $q = ['nome' => attivita_testo($o['nome'] ?? '', 160), 'ragione' => attivita_testo($o['nome_legale'] ?? '', 160), 'piva' => attivita_piva_testo((string)($o['piva'] ?? '')),
        'cf' => $d['cf'], 'rea' => $d['rea'], 'pec' => $d['pec'], 'sede' => $sede ? $sede['id'] : '',
        'via' => '', 'cap' => '', 'citta' => '', 'provincia' => '', 'indirizzo' => '', 'telefono' => '', 'email' => '', 'mappa' => '',
        'prezzo' => $d['prezzo'], 'pagamenti' => [], 'prenota' => $d['prenota'], 'prenota_url' => $d['prenota_url'], 'privacy' => '', 'cookie' => '',
        'piede' => (bool)$d['piede'], 'senza_piva' => (bool)$d['senza_piva']];
    // Il codice fiscale si scrive solo se è diverso dalla Partita IVA (per le società di solito sono uguali).
    if ($q['cf'] !== '' && $q['cf'] === preg_replace('/^IT/', '', $q['piva'])) $q['cf'] = '';
    if ($sede) {
        foreach (['via', 'cap', 'citta', 'provincia', 'telefono', 'email'] as $k) $q[$k] = (string)$sede[$k];
        if ((string)$sede['prezzo'] !== '') $q['prezzo'] = (string)$sede['prezzo'];
        $q['indirizzo'] = attivita_indirizzo_testo($sede);
        $q['mappa'] = (string)$sede['google_scheda'];
    } else {
        $q['indirizzo'] = attivita_testo($o['indirizzo'] ?? '', 200);
    }
    if ($q['telefono'] === '') $q['telefono'] = attivita_testo($o['telefono'] ?? '', 40);
    if ($q['email'] === '') { $e = attivita_testo($o['email'] ?? '', 120); $q['email'] = filter_var($e, FILTER_VALIDATE_EMAIL) ? $e : ''; }
    if ($q['mappa'] === '') $q['mappa'] = attivita_link_mappa_ok((string)($o['p_google'] ?? ''));
    if ($q['mappa'] === '' && $sede && function_exists('sedi_link_mappa')) $q['mappa'] = sedi_link_mappa($sede);
    if ($q['mappa'] === '' && $q['indirizzo'] !== '') $q['mappa'] = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($q['indirizzo']);
    foreach ($d['pagamenti'] as $k) $q['pagamenti'][] = ATTIVITA_PAGAMENTI[$k][1];
    if ($d['pagamenti_altro'] !== '') $q['pagamenti'][] = $d['pagamenti_altro'];
    if ($p = attivita_pagina_privacy($d)) $q['privacy'] = $p[1];
    if ($p = attivita_pagina_cookie($d)) $q['cookie'] = $p[1];
    return $c = $q;
}

/** "Via Roma 12, 40121 Bologna (BO)": l'indirizzo di una sede in una riga. */
function attivita_indirizzo_testo(array $s): string {
    $citta = trim(trim((string)($s['cap'] ?? '')) . ' ' . trim((string)($s['citta'] ?? '')));
    $prov = trim((string)($s['provincia'] ?? ''));
    if ($citta !== '' && $prov !== '' && mb_strtolower($prov) !== mb_strtolower(trim((string)($s['citta'] ?? '')))) $citta .= ' (' . $prov . ')';
    return implode(', ', array_filter([trim((string)($s['via'] ?? '')), $citta], fn($x) => $x !== ''));
}

/** Un link alla scheda dell'attività sulla mappa: solo https e host delle mappe conosciute; '' se no. */
function attivita_link_mappa_ok(string $u): string {
    $u = trim($u);
    if ($u === '' || !preg_match('~^https://[^\s"\'<>\\\\]{4,490}$~i', $u) || !filter_var($u, FILTER_VALIDATE_URL)) return '';
    $host = strtolower((string)parse_url($u, PHP_URL_HOST));
    foreach (['google.com', 'google.it', 'g.page', 'goo.gl', 'openstreetmap.org', 'apple.com', 'bing.com', 'waze.com'] as $a) {
        if ($host === $a || str_ends_with($host, '.' . $a)) return $u;
    }
    return '';
}

/** Il numero per il link tel: solo cifre e il + davanti. */
function attivita_tel_href(string $t): string {
    $t = (string)preg_replace('/[^\d+]/', '', $t);
    $t = ($t !== '' && $t[0] === '+') ? '+' . str_replace('+', '', substr($t, 1)) : str_replace('+', '', $t);
    return strlen(preg_replace('/\D/', '', $t)) >= 5 ? $t : '';
}

/** Quello che manca per gli obblighi di legge (Partita IVA, ragione sociale, indirizzo, informativa cookie), in parole. */
function attivita_mancano(?array $q = null): array {
    $q = $q ?? attivita_quadro();
    $m = [];
    if ($q['piva'] === '' && !$q['senza_piva']) $m['piva'] = 'la Partita IVA';
    if ($q['ragione'] === '' && !$q['senza_piva']) $m['ragione'] = 'la ragione sociale';
    if ($q['indirizzo'] === '' && !$q['senza_piva']) $m['indirizzo'] = 'l\'indirizzo';
    if ($q['cookie'] === '') $m['cookie'] = 'l\'informativa sui cookie';
    return $m;
}

/** La riga per la dashboard (solo amministratore), o null se non manca niente. [testo, link]. */
function attivita_avviso_dashboard(): ?array {
    try {
        $q = attivita_quadro();
        $m = attivita_mancano($q);
        if (!$m) return null;
        if (isset($m['piva'])) return ['Completa i dati dell\'attività: la legge chiede la partita IVA in ogni pagina' . (count($m) > 1 ? ' (mancano anche ' . implode(', ', array_diff_key($m, ['piva' => 1])) . ')' : '') . '.', 'attivita.php'];
        return ['Dati dell\'attività: ' . (count($m) === 1 ? 'manca ' : 'mancano ') . implode(', ', $m) . '. Servono in fondo a ogni pagina.', 'attivita.php'];
    } catch (Throwable $e) { error_log('dati dell\'attività, avviso: ' . $e->getMessage()); return null; }
}

// ------------------------------------------------------------
// Social visibili e profili dell'Organizzazione
// ------------------------------------------------------------

/** Un indirizzo per i confronti: minuscolo, senza www., senza barra finale, senza query. */
function attivita_url_norma(string $u): string {
    $p = parse_url(trim($u));
    if (empty($p['host'])) return strtolower(rtrim(trim($u), '/'));
    return preg_replace('/^www\./', '', strtolower($p['host'])) . rtrim((string)($p['path'] ?? ''), '/');
}

/**
 * I profili social che il sito mostra: i link dei widget dei social (Icone social e simili) nell'header e nel footer
 * pubblicati. Solo https con un percorso (un "https://www.facebook.com/" senza pagina è il segnaposto del widget), reti che
 * sono profili (niente email, telefono, WhatsApp). Una lettura per richiesta.
 */
function attivita_social_visibili(): array {
    static $c = null;
    if ($c !== null) return $c;
    $c = [];
    try {
        $q = db()->query('SELECT struttura FROM ' . tbl('modelli') . " WHERE tipo IN ('header', 'footer') AND status = 'published' AND cestino IS NULL AND struttura LIKE '%rete%'");
        $trova = function ($x) use (&$trova, &$c) {
            if (!is_array($x)) return;
            if (isset($x['rete']) && is_string($x['rete']) && in_array($x['rete'], ATTIVITA_RETI_PROFILO, true)) {
                $u = trim((string)($x['link'] ?? ($x['url'] ?? '')));
                $p = parse_url($u);
                if (preg_match('~^https://[^\s"\'<>]+$~i', $u) && filter_var($u, FILTER_VALIDATE_URL) && trim((string)($p['path'] ?? ''), '/') !== '') {
                    $c[attivita_url_norma($u)] = $u;
                }
            }
            foreach ($x as $y) if (is_array($y)) $trova($y);
        };
        foreach ($q->fetchAll(PDO::FETCH_COLUMN) as $s) $trova(json_decode((string)$s, true));
    } catch (Throwable $e) { error_log('dati dell\'attività, social: ' . $e->getMessage()); }
    return $c = array_values($c);
}

/** I profili dei dati dell'Organizzazione: sameAs (uno per riga) più quelli di "Chi sei sul web". */
function attivita_profili_org(): array {
    if (!function_exists('seo_cfg')) require_once __DIR__ . '/seo.php';
    $o = (array)(seo_cfg()['org'] ?? []);
    $l = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string)($o['sameas'] ?? '')) ?: []), fn($x) => $x !== ''));
    if (!function_exists('seo_aeo_profili') && is_file(__DIR__ . '/seo-aeo.php')) require_once __DIR__ . '/seo-aeo.php';
    if (function_exists('seo_aeo_profili')) $l = array_merge($l, array_values(seo_aeo_profili($o)));
    return $l;
}

/**
 * Il confronto fra i social che il sito mostra e i profili dei dati per Google:
 * ['solo_sito' => [...], 'solo_dati' => [...]] (solo_dati: soltanto i profili delle reti social, non Google, albi, Wikidata).
 */
function attivita_social_confronto(): array {
    $vis = attivita_social_visibili();
    $dati = attivita_profili_org();
    $nv = array_map('attivita_url_norma', $vis); $nd = array_map('attivita_url_norma', $dati);
    $solo_sito = []; foreach ($vis as $i => $u) if (!in_array($nv[$i], $nd, true)) $solo_sito[] = $u;
    $solo_dati = [];
    if ($vis) {
        $social = '~(^|\.)(facebook\.com|fb\.com|instagram\.com|linkedin\.com|youtube\.com|x\.com|twitter\.com|t\.me|tiktok\.com|pinterest\.[a-z.]+|spotify\.com|github\.com)$~';
        foreach ($dati as $i => $u) if (!in_array($nd[$i], $nv, true) && preg_match($social, preg_replace('/^www\./', '', strtolower((string)parse_url($u, PHP_URL_HOST))))) $solo_dati[] = $u;
    }
    return ['solo_sito' => $solo_sito, 'solo_dati' => $solo_dati];
}

// ------------------------------------------------------------
// Il nome dell'attività e il titolo della home
// ------------------------------------------------------------

/**
 * Il nome nei dati per Google e il titolo della home: ['titolo', 'nome', 'uguale' (il titolo contiene il nome), 'proposta']
 * (la proposta è il primo pezzo del titolo, prima del separatore).
 */
function attivita_nome_titolo(): array {
    if (!function_exists('seo_cfg')) require_once __DIR__ . '/seo.php';
    $base = (string)cms_impostazione('home_titolo', cms_impostazione('sito_nome', CMS_NOME));
    $titolo = function_exists('seo_titolo_home') ? seo_titolo_home($base) : $base;
    $nome = trim((string)(seo_cfg()['org']['nome'] ?? ''));
    $norma = fn($s) => mb_strtolower(trim((string)preg_replace('/\s+/u', ' ', html_entity_decode((string)$s, ENT_QUOTES | ENT_HTML5, 'UTF-8'))));
    $uguale = $nome !== '' && str_contains($norma($titolo), $norma($nome));
    $sep = trim((string)(seo_cfg()['titolo']['sep'] ?? '-'));
    $pezzi = preg_split('/\s+(?:' . preg_quote($sep !== '' ? $sep : '-', '/') . '|\||-|–|·|:)\s+/u', $titolo) ?: [$titolo];
    $proposta = attivita_testo($pezzi[0] ?? $titolo, 160);
    return ['titolo' => $titolo, 'nome' => $nome, 'uguale' => $uguale, 'proposta' => $proposta];
}

// ------------------------------------------------------------
// Dati per Google: il nodo dell'Organizzazione completo
// ------------------------------------------------------------

function attivita_tipo_locale(string $t): bool {
    if (in_array($t, ATTIVITA_TIPI_LOCALI, true)) return true;
    if (defined('SEDI_TIPI')) foreach (SEDI_TIPI as $x) if (($x[1] ?? '') === $t) return true;
    return false;
}

/**
 * Completa il nodo dell'Organizzazione (seo_jsonld_fissi()) con i dati dell'attività. Senza sede, senza dati in più e senza
 * social nell'header o nel footer il nodo esce identico, chiave per chiave.
 *  - sempre: sameAs con i social che il sito mostra (un elenco solo), taxID dal codice fiscale se diverso dalla Partita IVA;
 *  - se il tipo è un'attività con un luogo (LocalBusiness e sottotipi): indirizzo a campi con città e CAP, geo, orari,
 *    telefono ed email (dalla sede principale), hasMap, priceRange, paymentAccepted, acceptsReservations;
 *  - le sedi (location) prendono paymentAccepted e acceptsReservations.
 */
function attivita_jsonld_org(array $org): array {
    try {
        $d = attivita_valori();
        $sede = function_exists('sedi_principale') ? sedi_principale() : null;
        // Social visibili e profili: un elenco solo.
        // Un profilo scritto a mano nel database (copia, import) che non è un indirizzo web resta fuori.
        if (!empty($org['sameAs']) && is_array($org['sameAs'])) {
            $buoni = array_values(array_filter($org['sameAs'], fn($u) => is_string($u) && preg_match('~^https?://[^\s"\'<>]+$~i', $u)));
            if (count($buoni) !== count($org['sameAs'])) { if ($buoni) $org['sameAs'] = $buoni; else unset($org['sameAs']); }
        }
        $vis = attivita_social_visibili();
        if ($vis) {
            $same = array_values((array)($org['sameAs'] ?? []));
            $norme = array_map('attivita_url_norma', $same);
            foreach ($vis as $u) if (!in_array(attivita_url_norma($u), $norme, true)) { $same[] = $u; $norme[] = attivita_url_norma($u); }
            if ($same) $org['sameAs'] = $same;
        }
        $o = function_exists('seo_cfg') ? (array)(seo_cfg()['org'] ?? []) : [];
        if ($d['cf'] !== '' && $d['cf'] !== preg_replace('/^IT/', '', attivita_piva((string)($o['piva'] ?? '')))) $org['taxID'] = $d['cf'];
        $pagamenti = [];
        foreach ($d['pagamenti'] as $k) $pagamenti[] = ATTIVITA_PAGAMENTI[$k][1];
        if ($d['pagamenti_altro'] !== '') $pagamenti[] = $d['pagamenti_altro'];
        $tipo = (string)($org['@type'] ?? '');
        if (attivita_tipo_locale($tipo)) {
            if ($sede) {
                $ind = (array)($org['address'] ?? []);
                if ((!$ind || empty($ind['postalCode']) || empty($ind['addressLocality'])) && ($sede['via'] !== '' || $sede['citta'] !== '')) {
                    $paese = $sede['paese'] === '' || mb_strtolower($sede['paese']) === 'italia' ? 'IT' : $sede['paese'];
                    $org['address'] = array_filter(['@type' => 'PostalAddress', 'streetAddress' => $sede['via'], 'postalCode' => $sede['cap'], 'addressLocality' => $sede['citta'], 'addressRegion' => $sede['provincia'], 'addressCountry' => $paese], fn($x) => $x !== '');
                }
                if (empty($org['telephone']) && $sede['telefono'] !== '') $org['telephone'] = $sede['telefono'];
                if (empty($org['email']) && $sede['email'] !== '') $org['email'] = $sede['email'];
                if (empty($org['geo']) && function_exists('sedi_ha_coordinate') && sedi_ha_coordinate($sede)) $org['geo'] = ['@type' => 'GeoCoordinates', 'latitude' => (float)$sede['lat'], 'longitude' => (float)$sede['lng']];
                if (empty($org['openingHoursSpecification']) && function_exists('sedi_orari_schema') && ($or = sedi_orari_schema($sede))) $org['openingHoursSpecification'] = $or;
                if (empty($org['hasMap'])) { $m = $sede['google_scheda'] !== '' ? $sede['google_scheda'] : (function_exists('sedi_link_mappa') ? sedi_link_mappa($sede) : ''); if ($m !== '') $org['hasMap'] = $m; }
                if (empty($org['priceRange']) && $sede['prezzo'] !== '') $org['priceRange'] = $sede['prezzo'];
            }
            if (empty($org['hasMap']) && ($m = attivita_link_mappa_ok((string)($o['p_google'] ?? ''))) !== '') $org['hasMap'] = $m;
            if (empty($org['priceRange']) && $d['prezzo'] !== '') $org['priceRange'] = $d['prezzo'];
            if ($pagamenti) { $org['paymentAccepted'] = implode(', ', $pagamenti); $org['currenciesAccepted'] = 'EUR'; }
            if ($d['prenota'] !== '' && in_array($tipo, ATTIVITA_TIPI_PRENOTA, true)) $org['acceptsReservations'] = $d['prenota_url'] !== '' && str_starts_with($d['prenota_url'], 'https://') ? $d['prenota_url'] : true;
        }
        if (!empty($org['location']) && is_array($org['location']) && ($pagamenti || $d['prenota'] !== '')) {
            foreach ($org['location'] as $i => $n) {
                if (!is_array($n)) continue;
                if ($pagamenti) { $org['location'][$i]['paymentAccepted'] = implode(', ', $pagamenti); $org['location'][$i]['currenciesAccepted'] = 'EUR'; }
                if ($d['prenota'] !== '' && in_array((string)($n['@type'] ?? ''), ATTIVITA_TIPI_PRENOTA, true)) $org['location'][$i]['acceptsReservations'] = $d['prenota_url'] !== '' && str_starts_with($d['prenota_url'], 'https://') ? $d['prenota_url'] : true;
            }
        }
    } catch (Throwable $e) { error_log('dati dell\'attività, dati per Google: ' . $e->getMessage()); }
    return $org;
}
