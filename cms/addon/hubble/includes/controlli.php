<?php
/**
 * Hubble, la console: i controlli e gli avvisi.
 *  - dal rapporto: aggiornamento fallito o tornato indietro, file del CMS cambiati, noindex di tutto il sito (hc_eventi_rapporto);
 *  - ogni 5 minuti (cron_spesso): la home di ogni sito, codice e tempo; avviso dopo 10 minuti giù e quando torna (hc_giro_online);
 *  - una volta al giorno (cron): la scadenza del certificato, avviso a 30 e a 7 giorni (hc_giro_certificati), pulizia dello storico.
 * Le email vanno solo al tecnico proprietario del sito, una per evento: lo stato di ciò che è già stato detto sta in hc_siti.avvisi.
 * 2.44.0: ogni controllo online si conta in hc_online_giorni (disponibilità del rapporto mensile) e il giro quotidiano manda, dal
 * giorno 1 del mese, i rapporti mensili accesi dai tecnici (hc_mensile_giro(), includes/mensile.php).
 * 2.60.0: il tempo di ogni controllo online riuscito va in hc_tempi e decide se il sito è lento (hc_tempi_registra(), includes/salute.php);
 * il giro quotidiano toglie i tempi, i pesi e gli accessi vecchi (hc_salute_pulisci()).
 * Prove: CMS_HUBBLE_CERT_HOST="127.0.0.1:9765" nel config fa leggere il certificato da quel server (un sito http non ne ha).
 */
require_once __DIR__ . '/console.php';

/** Il tecnico proprietario del sito, se attivo (solo a lui vanno le email). */
function hc_proprietario(array $s): ?array {
    $a = hc_account((int)$s['tecnico_id']);
    return $a && $a['stato'] === 'attivo' && $a['ruolo'] === 'tecnico' ? $a : null;
}

function hc_avvisa(array $s, string $oggetto, string $titolo, string $corpo): bool {
    if (hc_sito_ridotto($s)) return false; // 2.46.0: un sito oltre i siti consentiti non manda email di eventi
    $a = hc_proprietario($s);
    if (!$a) return false;
    $nome = hc_testo((string)$s['nome'], 80);
    return hc_manda((string)$a['email'], $oggetto . ': ' . $nome, $titolo, '<p>Sito: <b>' . h($nome) . '</b> (' . h((string)$s['sito_url']) . ')</p>' . $corpo, 'Apri il sito nella console', hc_url('/hubble/sito/' . $s['sito_id'] . '/'));
}

/** Dopo un rapporto: un'email per ogni evento nuovo (non a ogni rapporto). */
function hc_eventi_rapporto(array $s, array $r): void {
    $av = hc_avvisi($s);
    $prima = $av;
    // Aggiornamento fallito o tornato indietro: una volta per quel tentativo (versione e ora).
    $u = $r['aggiornamenti']['ultimo'] ?? null;
    if (is_array($u) && $u['esito'] !== '' && $u['esito'] !== 'ok') {
        $chiave = $u['versione'] . '|' . $u['quando'] . '|' . $u['esito'];
        if (($av['agg'] ?? '') !== $chiave) {
            $av['agg'] = $chiave;
            hc_avvisa($s, 'Aggiornamento non riuscito', 'L\'aggiornamento non è riuscito',
                '<p>Il sito ha provato a installare la versione <b>' . h($u['versione'] ?: '?') . '</b> e non ci è riuscito' . ($u['esito'] === 'indietro' || str_contains($u['motivo'], 'tornato') ? ': è tornato com\'era prima' : '') . '.</p>'
                . ($u['motivo'] !== '' ? '<p>Motivo: ' . h($u['motivo']) . '</p>' : '') . '<p>Il sito non riprova la stessa versione da solo. Dalla console puoi premere "Aggiorna ora" dopo aver guardato il motivo.</p>');
        }
    }
    // File del CMS cambiati, mancanti o in più: una volta per lo stesso elenco; quando l'elenco si svuota si riparte.
    $fc = $r['sicurezza']['file_cms'];
    $elenco = array_merge(array_map(fn($x) => 'c:' . $x, $fc['cambiati']), array_map(fn($x) => 'm:' . $x, $fc['mancanti']), array_map(fn($x) => 'p:' . $x, $fc['in_piu']));
    sort($elenco);
    $impronta = $elenco ? hash('sha256', implode("\n", $elenco)) : '';
    if ($impronta !== '' && ($av['file'] ?? '') !== $impronta) {
        $righe = '';
        foreach (array_slice($fc['cambiati'], 0, 15) as $x) $righe .= '<li>cambiato: ' . h($x) . '</li>';
        foreach (array_slice($fc['mancanti'], 0, 10) as $x) $righe .= '<li>mancante: ' . h($x) . '</li>';
        foreach (array_slice($fc['in_piu'], 0, 10) as $x) $righe .= '<li>in più: ' . h($x) . '</li>';
        hc_avvisa($s, 'File del CMS cambiati', 'Alcuni file del CMS sono cambiati',
            '<p>Il controllo dei file ha trovato file diversi da quelli della versione ufficiale. Se non li ha cambiati nessuno di voi, controlla il sito: può essere un attacco.</p><ul>' . $righe . '</ul>');
    }
    $av['file'] = $impronta;
    // noindex su tutto il sito: una volta finché resta acceso.
    if (!empty($r['seo']['noindex_sito'])) {
        if (empty($av['noindex'])) {
            hc_avvisa($s, 'Il sito non si fa trovare da Google', 'Il sito ha il noindex su tutte le pagine',
                '<p>Il sito chiede ai motori di ricerca di non mostrare nessuna pagina (impostazione "noindex" per tutto il sito). Va bene solo mentre il sito è in costruzione.</p><p>Si cambia nel pannello del sito: SEO e AEO, Motori di ricerca.</p>');
        }
        $av['noindex'] = 1;
    } else unset($av['noindex']);
    if ($av !== $prima) hc_avvisi_salva((int)$s['id'], $av);
}

// ------------------------------------------------------------ Online (ogni 5 minuti)

/** Controlla la home di un sito e scrive l'esito; manda gli avvisi "giù" (dopo 10 minuti) e "tornato". Ritorna l'esito. */
function hc_controlla_online(array $s): array {
    $r = hc_http('GET', rtrim((string)$s['sito_url'], '/') . '/', '', ['Accept: text/html'], 10, 65536);
    $su = $r['codice'] > 0 && $r['codice'] < 500;
    $motivo = $su ? '' : ($r['errore'] !== '' ? $r['errore'] : 'risponde con l\'errore ' . $r['codice']);
    $giuDal = $su ? null : ((string)($s['giu_dal'] ?? '') !== '' ? $s['giu_dal'] : date('Y-m-d H:i:s'));
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET online = ?, online_codice = ?, online_ms = ?, online_motivo = ?, online_controllato = NOW(), giu_dal = ? WHERE id = ?')
        ->execute([$su ? 1 : 0, $r['codice'], $r['ms'], hc_testo($motivo, 190), $giuDal, (int)$s['id']]);
    // 2.60.0: il tempo della home, per l'andamento e il "sito lento" (solo quando risponde: il tempo di un errore non dice niente).
    if ($su) { try { hc_tempi_registra(hc_sito((int)$s['id']) ?? $s, (int)$r['ms']); } catch (Throwable $e) { error_log('hubble: tempi ' . (int)$s['id'] . ': ' . $e->getMessage()); } }
    // 2.44.0: il conteggio del giorno per la disponibilità del mese (un controllo, e se il sito era su).
    db()->prepare('INSERT INTO ' . tbl('hc_online_giorni') . ' (sito, giorno, controlli, su) VALUES (?, CURDATE(), 1, ?) ON DUPLICATE KEY UPDATE controlli = controlli + 1, su = su + ?')
        ->execute([(int)$s['id'], $su ? 1 : 0, $su ? 1 : 0]);
    $av = hc_avvisi($s);
    if (!$su && empty($av['giu']) && strtotime((string)$giuDal) <= time() - HC_MINUTI_GIU * 60) {
        $av['giu'] = (string)$giuDal;
        hc_avvisi_salva((int)$s['id'], $av);
        hc_avvisa($s, 'Sito giù', 'Il sito non risponde',
            '<p>Dalle ' . h(date('H:i', strtotime((string)$giuDal))) . ' del ' . h(date('d/m/Y', strtotime((string)$giuDal))) . ' la home del sito non risponde: ' . h($motivo) . '.</p><p>Ti scriviamo di nuovo quando torna.</p>');
    } elseif ($su && !empty($av['giu'])) {
        $da = (string)$av['giu'];
        unset($av['giu']);
        hc_avvisi_salva((int)$s['id'], $av);
        $min = max(1, (int)round((time() - strtotime($da)) / 60));
        hc_avvisa($s, 'Sito di nuovo online', 'Il sito è tornato online', '<p>La home risponde di nuovo (codice ' . (int)$r['codice'] . ', ' . (int)$r['ms'] . ' ms). È rimasta giù circa ' . $min . ' minuti.</p>');
    }
    return ['online' => $su, 'codice' => $r['codice'], 'ms' => $r['ms'], 'motivo' => $motivo];
}

/** Il giro frequente: i siti non controllati da almeno 5 minuti, al massimo 50 per giro e 40 secondi. */
function hc_giro_online(bool $tutti = false): string {
    hc_schema();
    $st = db()->query('SELECT * FROM ' . tbl('hc_siti') . ($tutti ? '' : ' WHERE online_controllato IS NULL OR online_controllato <= DATE_SUB(NOW(), INTERVAL ' . (HC_MINUTI_ONLINE * 60 - 20) . ' SECOND)') . ' ORDER BY online_controllato IS NOT NULL, online_controllato LIMIT 50');
    $inizio = microtime(true); $n = 0; $giu = 0;
    foreach ($st->fetchAll() as $s) {
        if (microtime(true) - $inizio > 40) break;
        if (hc_sito_ridotto($s)) continue; // 2.46.0: niente controllo online per i siti oltre i siti consentiti
        try { $e = hc_controlla_online($s); $n++; if (!$e['online']) $giu++; } catch (Throwable $e) { error_log('hubble: online ' . $s['id'] . ': ' . $e->getMessage()); }
    }
    return $n ? "$n siti controllati" . ($giu ? ", $giu giù" : '') : '';
}

// ------------------------------------------------------------ Certificato (una volta al giorno)

/**
 * Legge il certificato HTTPS del sito: ['scade' => timestamp|0, 'valido' => bool, 'motivo'].
 * Prima con la verifica (catena e nome), poi, se non passa, senza verifica solo per leggere la scadenza.
 */
function hc_leggi_certificato(array $s): array {
    $p = parse_url((string)$s['sito_url']);
    $host = strtolower((string)($p['host'] ?? ''));
    $dest = '';
    if (defined('CMS_HUBBLE_CERT_HOST') && (string)CMS_HUBBLE_CERT_HOST !== '') $dest = (string)CMS_HUBBLE_CERT_HOST;
    elseif (strtolower((string)($p['scheme'] ?? '')) === 'https') {
        $k = hc_url_controlla('https://' . $host . (isset($p['port']) ? ':' . (int)$p['port'] : ''));
        if ($k['errore'] !== '') return ['scade' => 0, 'valido' => false, 'motivo' => $k['errore']];
        if ($k['ip'] === '') return ['scade' => 0, 'valido' => false, 'motivo' => 'il nome non si trova'];
        $dest = (str_contains($k['ip'], ':') ? '[' . $k['ip'] . ']' : $k['ip']) . ':' . $k['porta'];
    } else return ['scade' => 0, 'valido' => false, 'motivo' => 'il sito non usa https'];
    $leggi = function (bool $verifica) use ($dest, $host): array {
        $ctx = stream_context_create(['ssl' => ['capture_peer_cert' => true, 'verify_peer' => $verifica, 'verify_peer_name' => $verifica, 'allow_self_signed' => !$verifica, 'peer_name' => $host, 'SNI_enabled' => true]]);
        $c = @stream_socket_client('ssl://' . $dest, $eno, $estr, 8, STREAM_CLIENT_CONNECT, $ctx);
        if (!$c) return [null, $estr];
        $par = stream_context_get_params($c);
        fclose($c);
        $cert = $par['options']['ssl']['peer_certificate'] ?? null;
        return [$cert ? openssl_x509_parse($cert) : null, ''];
    };
    [$info, $err] = $leggi(true);
    if (is_array($info)) return ['scade' => (int)($info['validTo_time_t'] ?? 0), 'valido' => true, 'motivo' => ''];
    [$info] = $leggi(false);
    if (is_array($info)) return ['scade' => (int)($info['validTo_time_t'] ?? 0), 'valido' => false, 'motivo' => 'il certificato non è valido per questo nome o non è firmato da un\'autorità riconosciuta'];
    return ['scade' => 0, 'valido' => false, 'motivo' => 'la connessione https non riesce' . ($err !== '' ? ' (' . hc_testo($err, 80) . ')' : '')];
}

function hc_controlla_certificato(array $s): array {
    $c = hc_leggi_certificato($s);
    db()->prepare('UPDATE ' . tbl('hc_siti') . ' SET cert_scade = ?, cert_valido = ?, cert_motivo = ?, cert_controllato = NOW() WHERE id = ?')
        ->execute([$c['scade'] > 0 ? date('Y-m-d H:i:s', $c['scade']) : null, $c['valido'] ? 1 : 0, hc_testo($c['motivo'], 190), (int)$s['id']]);
    if ($c['scade'] > 0) {
        $giorni = (int)floor(($c['scade'] - time()) / 86400);
        $av = hc_avvisi($s);
        $giorno = date('Y-m-d', $c['scade']);
        foreach ([7, 30] as $soglia) {
            if ($giorni > $soglia) continue;
            // Una volta per soglia e per certificato (un certificato rinnovato ha un'altra scadenza e riparte da capo).
            if (($av['cert' . $soglia] ?? '') === $giorno) break;
            $av['cert' . $soglia] = $giorno;
            if ($soglia === 7) $av['cert30'] = $giorno;
            hc_avvisi_salva((int)$s['id'], $av);
            hc_avvisa($s, $giorni < 0 ? 'Certificato scaduto' : 'Certificato in scadenza', $giorni < 0 ? 'Il certificato HTTPS è scaduto' : 'Il certificato HTTPS sta per scadere',
                '<p>' . ($giorni < 0 ? 'Il certificato è scaduto il ' : 'Il certificato scade il ') . h(date('d/m/Y', $c['scade'])) . ($giorni >= 0 ? ', fra ' . $giorni . ' giorni' : '') . '. Senza un certificato valido i browser mostrano un avviso a chi apre il sito.</p>'
                . '<p>Di solito lo rinnova da solo l\'hosting (in cPanel: SSL/TLS Status, AutoSSL). Se non succede, rinnovalo a mano.</p>');
            break;
        }
    }
    return $c;
}

/** Il giro quotidiano: certificati controllati da più di 20 ore, storico oltre 90 giorni, codici e link scaduti. */
function hc_giro_quotidiano(): string {
    hc_schema();
    $n = 0;
    $inizio = microtime(true);
    foreach (db()->query('SELECT * FROM ' . tbl('hc_siti') . ' WHERE cert_controllato IS NULL OR cert_controllato <= DATE_SUB(NOW(), INTERVAL 20 HOUR) ORDER BY cert_controllato IS NOT NULL, cert_controllato LIMIT 200')->fetchAll() as $s) {
        if (microtime(true) - $inizio > 60) break;
        if (hc_sito_ridotto($s)) continue; // 2.46.0: niente certificato per i siti oltre i siti consentiti
        try { hc_controlla_certificato($s); $n++; } catch (Throwable $e) { error_log('hubble: certificato ' . $s['id'] . ': ' . $e->getMessage()); }
    }
    $r = db()->exec('DELETE FROM ' . tbl('hc_rapporti') . ' WHERE ricevuto < DATE_SUB(NOW(), INTERVAL ' . HC_GIORNI_STORICO . ' DAY)');
    db()->exec('DELETE FROM ' . tbl('hc_comandi') . ' WHERE creato < DATE_SUB(NOW(), INTERVAL ' . HC_GIORNI_STORICO . ' DAY)');
    db()->exec('DELETE FROM ' . tbl('hc_sessioni') . ' WHERE scade < NOW()');
    db()->exec('DELETE FROM ' . tbl('hc_token') . ' WHERE scade < NOW()');
    db()->exec('DELETE FROM ' . tbl('hc_codici') . ' WHERE usato IS NULL AND scade < DATE_SUB(NOW(), INTERVAL 7 DAY)');
    db()->exec('DELETE FROM ' . tbl('hc_visti') . ' WHERE quando < DATE_SUB(NOW(), INTERVAL 10 MINUTE)');
    // 2.44.0: i conteggi online di ogni giorno restano quanto i mesi che si possono scegliere nel rapporto mensile (quattro).
    db()->exec('DELETE FROM ' . tbl('hc_online_giorni') . ' WHERE giorno < DATE_SUB(CURDATE(), INTERVAL 130 DAY)');
    // Le registrazioni mai confermate dopo sette giorni.
    db()->exec('DELETE FROM ' . tbl('hc_account') . " WHERE stato = 'da_confermare' AND creato < DATE_SUB(NOW(), INTERVAL 7 DAY)");
    // 2.44.0: i rapporti mensili accesi dai tecnici, dal giorno 1 del mese.
    $mens = '';
    try { require_once __DIR__ . '/mensile.php'; $mens = hc_mensile_giro(); } catch (Throwable $e) { error_log('hubble: rapporti mensili: ' . $e->getMessage()); }
    // 2.60.0: tempi, pesi e accessi vecchi.
    try { hc_salute_pulisci(); } catch (Throwable $e) { error_log('hubble: pulizia dei tempi e dei pesi: ' . $e->getMessage()); }
    // 2.53.0: i lanci dell'aggiornamento in blocco più vecchi di 90 giorni.
    try { require_once __DIR__ . '/lanci.php'; hc_lanci_pulisci(); } catch (Throwable $e) { error_log('hubble: lanci vecchi: ' . $e->getMessage()); }
    // 2.46.0: le scadenze degli ampliamenti dei siti (applicate anche al volo: qui i promemoria e le scadute di chi non entra).
    $scad = '';
    try { $scad = hc_scadenze_giro(); } catch (Throwable $e) { error_log('hubble: scadenze: ' . $e->getMessage()); }
    // 2.71.0: le licenze degli account (includes/licenza.php): una richiesta al giorno al sito ufficiale per chi ne ha una o la aspetta.
    $lic = '';
    try { $lic = hc_licenze_giro(); } catch (Throwable $e) { error_log('hubble: licenze: ' . $e->getMessage()); }
    return "$n certificati controllati, $r rapporti vecchi tolti" . ($mens !== '' ? ", $mens" : '') . ($scad !== '' ? ", $scad" : '') . ($lic !== '' ? ", $lic" : '');
}
