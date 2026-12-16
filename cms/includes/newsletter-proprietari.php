<?php
/**
 * 3.13.0: i proprietari dei contatti (gli spazi email dei professionisti). Manuale tecnico, capitolo 101.
 *
 * Regola di Danilo (30 novembre 2026): niente doppioni. Un contatto di un professionista è una riga di newsletter_iscritti con
 * proprietario_id > 0; 0 è il sito (l'amministratore, come sempre). La stessa email c'è una volta per proprietario: l'indice
 * unico `email` diventa (`email`, `proprietario_id`). Avviso, stato, disiscrizione, tag, attributi, liste e cronologia restano
 * separati per proprietario perché tutto il resto si appoggia all'id del contatto. Anche modelli, sezioni salvate, campagne,
 * automazioni e tag hanno proprietario_id (0 = sito).
 *
 * Il contesto: nl_prop() dice per quale proprietario sta lavorando la richiesta (0 di partenza, sempre nel pannello e nel sito;
 * l'area di uno spazio e l'API con "proprietario" lo cambiano con nl_prop_imposta()). Le funzioni della newsletter che cercano
 * per email o elencano contatti, tag, modelli, sezioni, campagne e automazioni guardano solo quel proprietario: così il pannello
 * vede solo il sito e lo spazio vede solo il suo, con gli stessi motori.
 *
 * Fatti dell'indirizzo, che valgono per tutti i proprietari della stessa email: lista nera dell'amministratore, rimbalzo duro,
 * cinque rimbalzi temporanei, segnalazione di spam (NL_BLOCCHI_GLOBALI). La disiscrizione no: vale solo per la riga da cui la
 * persona è uscita. I dati dei proprietari (nome, email, attivo) li dà l'addon degli spazi con il filtro newsletter_proprietario:
 * con l'addon spento le email di uno spazio non partono (restano in coda).
 */

/** I motivi della lista nera che sono fatti dell'indirizzo, non del rapporto: valgono per ogni proprietario dell'email. */
const NL_BLOCCHI_GLOBALI = ['hardBounce', 'softBounce', 'contactFlaggedAsSpam', 'adminBlocked', 'import'];

/** Il proprietario per cui lavora la richiesta (0 = il sito). */
function nl_prop(): int {
    return (int)($GLOBALS['nl_prop_corrente'] ?? 0);
}

/** Cambia il proprietario della richiesta; ritorna quello di prima (per rimetterlo). */
function nl_prop_imposta(int $p): int {
    $prima = nl_prop();
    $GLOBALS['nl_prop_corrente'] = max(0, $p);
    return $prima;
}

/** Esegue $fn con il proprietario $p e poi rimette quello di prima, anche se $fn lancia un errore. */
function nl_prop_con(int $p, callable $fn) {
    $prima = nl_prop_imposta($p);
    try { return $fn(); } finally { nl_prop_imposta($prima); }
}

/** Il pezzo di SQL "del proprietario della richiesta": "i.proprietario_id = 3". */
function nl_prop_sql(string $alias = ''): string {
    return ($alias !== '' ? $alias . '.' : '') . 'proprietario_id = ' . nl_prop();
}

/**
 * Le colonne e gli indici nuovi, una volta sola (impostazione newsletter_proprietari_schema). Le tabelle della newsletter
 * nascono prima con le loro funzioni, così una tabella creata dopo non resta senza colonna.
 */
function nl_prop_schema(): void {
    static $fatto = false;
    if ($fatto) return;
    $fatto = true;
    try { if (get_setting('newsletter_proprietari_schema', '') === '4') return; } catch (Throwable $e) { return; }
    try {
        newsletter_schema();
        // Le tabelle dei tag, dei modelli e delle automazioni nascono al primo uso: si fanno qui, se no una tabella creata
        // dopo questo passo resterebbe senza la colonna del proprietario.
        foreach (['newsletter-campagne.php', 'newsletter-design.php', 'newsletter-tag.php', 'newsletter-flussi.php'] as $f) require_once __DIR__ . '/' . $f;
        if (function_exists('newsletter_campagne_schema')) newsletter_campagne_schema();
        if (function_exists('nd_schema')) nd_schema();
        if (function_exists('newsletter_tag_schema')) newsletter_tag_schema();
        if (function_exists('newsletter_flussi_schema')) newsletter_flussi_schema();
        $col = fn(string $t) => db()->query('SHOW COLUMNS FROM ' . tbl($t))->fetchAll(PDO::FETCH_COLUMN);
        $ind = fn(string $t) => db()->query('SHOW INDEX FROM ' . tbl($t))->fetchAll(PDO::FETCH_COLUMN, 2);
        foreach (['newsletter_iscritti', 'newsletter_campagne', 'newsletter_modelli', 'newsletter_sezioni_salvate', 'newsletter_flussi', 'newsletter_tag'] as $t) {
            if (!in_array('proprietario_id', $col($t), true)) db()->exec('ALTER TABLE ' . tbl($t) . ' ADD COLUMN `proprietario_id` INT UNSIGNED NOT NULL DEFAULT 0');
        }
        // L'email: una volta per proprietario. Prima si crea l'indice nuovo, poi si toglie quello vecchio (mai senza indice).
        $t = tbl('newsletter_iscritti');
        $i = $ind('newsletter_iscritti');
        if (!in_array('email_proprietario', $i, true)) db()->exec("ALTER TABLE $t ADD UNIQUE KEY `email_proprietario` (`email`, `proprietario_id`)");
        if (in_array('email', $i, true)) db()->exec("ALTER TABLE $t DROP INDEX `email`");
        if (!in_array('proprietario', $i, true)) db()->exec("ALTER TABLE $t ADD KEY `proprietario` (`proprietario_id`, `stato`)");
        $c = $col('newsletter_iscritti');
        if (!in_array('avviso_data', $c, true)) db()->exec("ALTER TABLE $t ADD COLUMN `avviso_data` DATE DEFAULT NULL");
        if (!in_array('avviso_fonte', $c, true)) db()->exec("ALTER TABLE $t ADD COLUMN `avviso_fonte` VARCHAR(190) NOT NULL DEFAULT ''");
        // L'id esterno è dell'API del sito: con i proprietari resta unico (gli spazi non lo usano).
        // I tag: lo stesso nome una volta per proprietario.
        $tt = tbl('newsletter_tag');
        $i = $ind('newsletter_tag');
        if (!in_array('nome_proprietario', $i, true)) db()->exec("ALTER TABLE $tt ADD UNIQUE KEY `nome_proprietario` (`nome`, `proprietario_id`)");
        if (in_array('nome', $i, true)) db()->exec("ALTER TABLE $tt DROP INDEX `nome`");
        // Campagne: di servizio (solo del sito), i destinatari di uno spazio (JSON), condivisi (modelli e automazioni).
        $tc = tbl('newsletter_campagne');
        $c = $col('newsletter_campagne');
        if (!in_array('servizio', $c, true)) db()->exec("ALTER TABLE $tc ADD COLUMN `servizio` TINYINT(1) NOT NULL DEFAULT 0");
        if (!in_array('prop_dest', $c, true)) db()->exec("ALTER TABLE $tc ADD COLUMN `prop_dest` TEXT NULL");
        if (!in_array('proprietario', $ind('newsletter_campagne'), true)) db()->exec("ALTER TABLE $tc ADD KEY `proprietario` (`proprietario_id`, `stato`)");
        foreach (['newsletter_modelli', 'newsletter_flussi'] as $x) {
            if (!in_array('condiviso', $col($x), true)) db()->exec('ALTER TABLE ' . tbl($x) . ' ADD COLUMN `condiviso` TINYINT(1) NOT NULL DEFAULT 0');
        }
        // L'impronta di chi è stato cancellato: per proprietario (cancellare un contatto di uno spazio non tocca il sito).
        $ts = tbl('newsletter_soppressi');
        if (!in_array('proprietario_id', $col('newsletter_soppressi'), true)) {
            db()->exec("ALTER TABLE $ts ADD COLUMN `proprietario_id` INT UNSIGNED NOT NULL DEFAULT 0");
            db()->exec("ALTER TABLE $ts DROP PRIMARY KEY, ADD PRIMARY KEY (`impronta`, `proprietario_id`)");
        }
        save_setting('newsletter_proprietari_schema', '4');
    } catch (Throwable $e) {
        error_log('newsletter, proprietari: ' . $e->getMessage());
    }
}

/**
 * Il blocco dell'indirizzo che vale per tutti (lista nera, rimbalzo, spam), da qualunque proprietario: [stato, motivo] o null.
 */
function nl_prop_blocco_globale(string $email): ?array {
    $in = "'" . implode("','", NL_BLOCCHI_GLOBALI) . "'";
    $st = db()->prepare('SELECT stato, blocco_motivo FROM ' . tbl('newsletter_iscritti') . " WHERE email = ? AND blocco_motivo IN ($in) ORDER BY blocco_at DESC LIMIT 1");
    $st->execute([mb_strtolower(trim($email))]);
    $r = $st->fetch();
    return $r ? [(string)$r['stato'], (string)$r['blocco_motivo']] : null;
}

/**
 * Dopo un blocco globale del contatto $id: lo stesso blocco sugli altri proprietari della stessa email (le loro email in coda
 * non partono). Ritorna quante righe ha cambiato.
 */
function nl_prop_propaga_blocco(int $id, string $motivo): int {
    if (!in_array($motivo, NL_BLOCCHI_GLOBALI, true)) return 0;
    $st = db()->prepare('SELECT email FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
    $st->execute([$id]);
    $email = (string)$st->fetchColumn();
    if ($email === '') return 0;
    $stato = NL_MOTIVI[$motivo][1];
    $altri = db()->prepare('SELECT id FROM ' . tbl('newsletter_iscritti') . " WHERE email = ? AND id <> ? AND blocco_motivo NOT IN ('" . implode("','", NL_BLOCCHI_GLOBALI) . "')");
    $altri->execute([$email, $id]);
    $n = 0;
    foreach (array_map('intval', $altri->fetchAll(PDO::FETCH_COLUMN)) as $a) {
        db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . " SET stato = ?, blocco_motivo = ?, blocco_at = NOW(), rimbalzato_at = IF(? = 'rimbalzato', NOW(), rimbalzato_at), aggiornato = NOW() WHERE id = ?")
            ->execute([$stato, $motivo, $stato, $a]);
        db()->prepare('UPDATE ' . tbl('newsletter_coda') . " SET stato = 'saltata' WHERE iscritto_id = ? AND stato = 'attesa'")->execute([$a]);
        newsletter_storia_scrivi($a, 'bloccato', NL_MOTIVI[$motivo][0] . ' (vale per l\'indirizzo, da un altro elenco)');
        if (function_exists('nl_avviso_contatto')) nl_avviso_contatto($a, $motivo); // 3.14.0: un avviso per ogni proprietario, coi dati suoi
        $n++;
    }
    return $n;
}

/** I dati di un proprietario dall'addon degli spazi: ['nome', 'email', 'attivo'] oppure null (addon spento o spazio che non c'è). */
function nl_prop_info(int $p): ?array {
    if ($p <= 0 || !function_exists('cms_filtro')) return null;
    static $cache = [];
    if (array_key_exists($p, $cache)) return $cache[$p];
    $r = cms_filtro('newsletter_proprietario', null, $p);
    return $cache[$p] = is_array($r) && isset($r['nome'], $r['email']) ? $r : null;
}

/**
 * Può ricevere le email del suo proprietario? [bool, perché in parole]. Per i contatti di uno spazio: iscritto, oppure con un
 * avviso registrato (data e fonte); mai chi si è disiscritto da quel proprietario, chi è rimbalzato o in lista nera, chi ha
 * segnalato spam. Con $servizio (campagna di servizio del sito): anche chi è solo nel CRM e chi si è disiscritto dal marketing;
 * saltano solo lista nera, rimbalzi e reclami.
 */
function nl_prop_puo_ricevere(array $c, bool $servizio = false): array {
    $stato = (string)($c['stato'] ?? '');
    $motivo = (string)($c['blocco_motivo'] ?? '');
    if ($stato === 'rimbalzato') return [false, 'Il suo indirizzo rifiuta le email (rimbalzo)'];
    if ($stato === 'spam') return [false, 'Ha segnalato un\'email come spam'];
    if ($stato === 'bloccato') return [false, 'In lista nera'];
    if ($servizio) {
        if (in_array($stato, ['attivo', 'solo_crm', 'uscito'], true)) return [true, 'Comunicazione di servizio'];
        return [false, 'Non ha ancora confermato l\'indirizzo'];
    }
    if ($stato === 'uscito') return [false, in_array($motivo, ['unsubscribedViaEmail', 'unsubscribedViaMA', 'unsubscribedViaApi', ''], true) ? 'Si è disiscritto' : 'Non riceve più email'];
    if ($stato === 'attivo') return [true, 'Iscritto'];
    if (!empty($c['avviso_data']) && (string)($c['avviso_fonte'] ?? '') !== '') return [true, 'Avviso registrato il ' . date('d/m/Y', strtotime((string)$c['avviso_data']))];
    return [false, 'Né iscritto né con un avviso registrato'];
}

/** La stessa regola in SQL, per contare e mettere in coda (alias del contatto $a). */
function nl_prop_sql_ricevibile(string $a = 'i', bool $servizio = false): string {
    if ($servizio) return "$a.stato IN ('attivo', 'solo_crm', 'uscito')";
    return "($a.stato = 'attivo' OR ($a.stato IN ('solo_crm', 'in_attesa') AND $a.avviso_data IS NOT NULL AND $a.avviso_fonte <> ''))";
}

/**
 * Le intestazioni e il piede di un'email di uno spazio: il nome del professionista nel mittente (l'indirizzo resta quello
 * confermato del sito: la consegna), Rispondi a = la sua email. Ritorna ['mittente' => intestazione From, 'rispondi' => email,
 * 'nome' => nome] oppure null se lo spazio non c'è o è chiuso.
 */
function nl_prop_mittente(int $p): ?array {
    $i = nl_prop_info($p);
    if (!$i || empty($i['attivo'])) return null;
    $da = function_exists('posta_mittente') ? (string)(posta_mittente()[0] ?? '') : '';
    $nome = newsletter_4byte_fuori((string)$i['nome']);
    $from = $da !== '' && function_exists('posta_nome_indirizzo') ? 'From: ' . posta_nome_indirizzo($nome, $da) . "\r\n" : '';
    return ['mittente' => $from, 'rispondi' => filter_var((string)$i['email'], FILTER_VALIDATE_EMAIL) ? (string)$i['email'] : '', 'nome' => $nome];
}

/** Il piede di un'email di uno spazio (HTML): da chi arriva e il link per uscire da quel professionista. */
function nl_prop_piede(int $p, string $uscita): string {
    $i = nl_prop_info($p);
    $nome = $i ? h(newsletter_4byte_fuori((string)$i['nome'])) : '';
    return '<tr><td style="padding:18px 30px 26px;border-top:1px solid #eee;font-size:12px;line-height:1.6;color:#6b6b76">'
        . 'Ricevi questa email da ' . $nome . ', attraverso ' . h((string)cms_impostazione('sito_nome', CMS_NOME)) . '. '
        . '<a href="' . h($uscita) . '" style="color:#6b6b76">Non ricevere più email da ' . $nome . '</a>, basta un clic.</td></tr>';
}

/** Il proprietario di un contatto (id), o null se il contatto non c'è. */
function nl_prop_di(int $contatto): ?int {
    $st = db()->prepare('SELECT proprietario_id FROM ' . tbl('newsletter_iscritti') . ' WHERE id = ?');
    $st->execute([$contatto]);
    $p = $st->fetchColumn();
    return $p === false ? null : (int)$p;
}

/**
 * I destinatari della campagna di uno spazio (SQL sul contatto i, valori in $par): sempre e solo i contatti di quello spazio, e
 * fra loro quelli di prop_dest (JSON): {"tipo":"tutti"}, {"tipo":"tag","tag":ID} (un tag dello spazio), {"tipo":"persone","ids":[...]}.
 * Chi riceve davvero lo decide poi nl_prop_sql_ricevibile(). '' = nessuno.
 */
function nl_prop_dest(array $c): array {
    $d = json_decode((string)($c['prop_dest'] ?? ''), true);
    if (!is_array($d)) return ['tipo' => ''];
    $tipo = in_array($d['tipo'] ?? '', ['tutti', 'tag', 'persone'], true) ? $d['tipo'] : '';
    return ['tipo' => $tipo, 'tag' => max(0, (int)($d['tag'] ?? 0)),
        'ids' => array_values(array_unique(array_filter(array_map('intval', is_array($d['ids'] ?? null) ? array_slice($d['ids'], 0, 2000) : []), fn($x) => $x > 0)))];
}

function nl_prop_dest_where(array $c, array &$par): string {
    $p = (int)($c['proprietario_id'] ?? 0);
    if ($p <= 0) return '';
    $d = nl_prop_dest($c);
    $w = 'i.proprietario_id = ' . $p;
    if ($d['tipo'] === 'tutti') return $w;
    if ($d['tipo'] === 'tag' && $d['tag'] > 0) {
        $par[] = $d['tag']; $par[] = $p;
        return $w . ' AND EXISTS (SELECT 1 FROM ' . tbl('newsletter_contatti_tag') . ' ct JOIN ' . tbl('newsletter_tag') . ' tg ON tg.id = ct.tag_id WHERE ct.contatto_id = i.id AND ct.tag_id = ? AND tg.proprietario_id = ?)';
    }
    if ($d['tipo'] === 'persone' && $d['ids']) return $w . ' AND i.id IN (' . implode(',', $d['ids']) . ')';
    return '';
}

/**
 * 3.14.0: quante email può ancora mandare adesso il proprietario $p (limite all'ora e al mese dello spazio, filtro
 * newsletter_proprietario_resto dell'addon). Una volta per richiesta, poi si scala con nl_prop_resto_usa(). Il sito (0) e un
 * proprietario senza addon: senza limite qui (il limite del sito vale come sempre).
 */
function nl_prop_resto(int $p): int {
    if ($p <= 0) return PHP_INT_MAX;
    $r = &$GLOBALS['nl_prop_resti'];
    $r ??= [];
    if (!array_key_exists($p, $r)) {
        $v = function_exists('cms_filtro') ? cms_filtro('newsletter_proprietario_resto', null, $p) : null;
        $r[$p] = is_int($v) ? max(0, $v) : 0; // addon spento: lo spazio non manda
    }
    return $r[$p];
}

function nl_prop_resto_usa(int $p, int $n = 1): void {
    if ($p <= 0) return;
    nl_prop_resto($p);
    $GLOBALS['nl_prop_resti'][$p] = max(0, $GLOBALS['nl_prop_resti'][$p] - $n);
}

/** Dimentica i resti calcolati (le prove che fanno più giri nella stessa richiesta). */
function nl_prop_resto_azzera(): void { $GLOBALS['nl_prop_resti'] = []; }

/**
 * 3.14.0: il lucchetto per i contatti nuovi di uno spazio: due chiamate insieme non passano il limite dei contatti. Si prende
 * con nl_prop_lucchetto($p, true) e si lascia con nl_prop_lucchetto($p, false).
 */
function nl_prop_lucchetto(int $p, bool $prendi): bool {
    $nome = db()->quote('plume_spazio_' . md5(DB_NAME . '|' . DB_PREFIX) . '_' . $p);
    try {
        if ($prendi) return (int)db()->query("SELECT GET_LOCK($nome, 10)")->fetchColumn() === 1;
        db()->query("SELECT RELEASE_LOCK($nome)");
    } catch (Throwable $e) { error_log('spazi, lucchetto: ' . $e->getMessage()); }
    return false;
}

if (function_exists('newsletter_schema')) nl_prop_schema();
