<?php
/**
 * Addon CRM (2.50.0): l'importazione dei contatti nel CRM (CSV, TXT, XLSX) e l'esportazione in CSV.
 *
 * Passi: 1. il file (letto con i lettori della newsletter: newsletter_csv_righe() e newsletter_xlsx_righe(), con le loro
 * difese: DTD, zip bomba, nomi interni) diventa righe JSON nella cartella privata dei contatti; 2. l'abbinamento delle
 * colonne ai campi del CRM e le scelte (doppioni, commerciale di partenza, fonte del consenso); 3. l'anteprima, obbligatoria:
 * senza scrivere niente dice cosa succederà riga per riga; 4. la conferma, poi i giri (dalla pagina e dal cron frequente),
 * a pezzi di CRM_IMP_PEZZO righe; 5. il resoconto e l'annullamento (toglie i contatti creati da quell'importazione e non
 * toccati dopo).
 *
 * Consenso: un contatto nuovo entra 'solo_crm', a meno che il file abbia la colonna del consenso con un sì E chi importa
 * scriva la fonte del consenso (riga in newsletter_consensi, tipo 'crm_import'). Chi c'è già non cambia mai stato di
 * iscrizione (disiscritti e lista nera restano come sono). Chi ha chiesto la cancellazione dei dati (newsletter_soppressi)
 * non rientra. Le automazioni non partono per l'importazione. Manuale tecnico, capitolo 61.12.
 */
require_once __DIR__ . '/crm.php';

const CRM_IMP_RIGHE_MAX = 20000;
const CRM_IMP_FILE_MAX = 10485760;  // 10 MB caricati
const CRM_IMP_PEZZO = 100;          // righe per transazione
const CRM_IMP_SCARTI_MAX = 500;     // righe scartate tenute per il resoconto
const CRM_IMP_CAMPI = [
    'email' => 'Email (obbligatoria)', 'nome' => 'Nome', 'cognome' => 'Cognome', 'telefono' => 'Telefono', 'azienda' => 'Azienda', 'ruolo' => 'Ruolo',
    'commerciale' => 'Commerciale (email o nome utente)', 'fase' => 'Fase della trattativa', 'trattativa' => 'Titolo della trattativa', 'note' => 'Note',
    'tag' => 'Tag (separati da virgola)', 'consenso' => 'Consenso alla newsletter (sì o no)',
];
const CRM_IMP_SINONIMI = [
    'email' => ['email', 'e-mail', 'mail', 'indirizzo email', 'posta elettronica'], 'nome' => ['nome', 'first name', 'firstname', 'name'],
    'cognome' => ['cognome', 'last name', 'lastname', 'surname'], 'telefono' => ['telefono', 'tel', 'cellulare', 'cell', 'phone', 'mobile', 'numero di telefono'],
    'azienda' => ['azienda', 'società', 'societa', 'ditta', 'company', 'organizzazione', 'ragione sociale'], 'ruolo' => ['ruolo', 'posizione', 'mansione', 'job title', 'role', 'qualifica'],
    'commerciale' => ['commerciale', 'venditore', 'assegnato a', 'assegnato', 'owner', 'responsabile'], 'fase' => ['fase', 'stato trattativa', 'stage', 'fase trattativa'],
    'trattativa' => ['trattativa', 'opportunità', 'opportunita', 'deal', 'titolo trattativa'], 'note' => ['note', 'nota', 'notes', 'commenti', 'commento'],
    'tag' => ['tag', 'tags', 'etichetta', 'etichette'], 'consenso' => ['consenso', 'newsletter', 'optin', 'opt-in', 'opt in', 'consenso newsletter', 'privacy marketing'],
];

function crm_imp_lettori(): void {
    if (!function_exists('newsletter_csv_righe')) require_once cms_radice() . '/includes/newsletter-importa.php';
    if (!function_exists('newsletter_tag_aggiungi')) require_once cms_radice() . '/includes/newsletter-tag.php';
}

/** Il percorso del file di un'importazione, solo se il nome è uno dei nostri. */
function crm_imp_file(string $nome): string {
    crm_imp_lettori();
    if (!preg_match('/^crmimp-\d+-[a-f0-9]{12}\.jsonl$/', $nome)) return '';
    return newsletter_dir_privata() . '/' . $nome;
}

/** Un valore "sì" della colonna del consenso. */
function crm_imp_si(string $v): bool {
    return in_array(mb_strtolower(trim($v)), ['si', 'sì', 'yes', 'y', 's', '1', 'true', 'vero', 'x', 'ok', 'iscritto', 'consenso'], true);
}

/** Passo 1: il file diventa un'importazione in bozza. Ritorna ['id' => n] oppure ['errore' => messaggio]. */
function crm_importa_prepara(string $percorso, string $nomeFile, int $uid): array {
    crm_tabelle_ok();
    crm_imp_lettori();
    $est = strtolower(pathinfo($nomeFile, PATHINFO_EXTENSION));
    if (!in_array($est, ['csv', 'txt', 'xlsx'], true)) return ['errore' => $est === 'xls' ? 'I file .xls (Excel vecchio) non si leggono: aprilo in Excel o LibreOffice e salvalo come .xlsx o .csv.' : 'Questo tipo di file non si legge: carica un file .csv, .txt o .xlsx.'];
    if (!is_file($percorso) || filesize($percorso) === 0) return ['errore' => 'Il file è vuoto: scegline un altro.'];
    if (filesize($percorso) > CRM_IMP_FILE_MAX) return ['errore' => 'Il file è troppo grande (oltre ' . (CRM_IMP_FILE_MAX >> 20) . ' MB): dividilo in più file.'];
    if ($est === 'xlsx' && (string)file_get_contents($percorso, false, null, 0, 4) !== "PK\x03\x04") return ['errore' => 'Il file ha il nome di un file Excel ma non lo è: salvalo di nuovo da Excel o LibreOffice come .xlsx, oppure come CSV.'];
    $ora = date('Y-m-d H:i:s');
    db()->prepare('INSERT INTO ' . tbl('crm_importazioni') . " (utente_id, nome_file, stato, creato, aggiornato) VALUES (?, ?, 'bozza', ?, ?)")
        ->execute([$uid, mb_substr(newsletter_testo_pulito(basename($nomeFile), 200), 0, 200), $ora, $ora]);
    $id = (int)db()->lastInsertId();
    $nome = 'crmimp-' . $id . '-' . bin2hex(random_bytes(6)) . '.jsonl';
    $dest = newsletter_dir_privata() . '/' . $nome;
    $o = @fopen($dest, 'wb');
    $righe = 0; $testa = null; $anteprima = [];
    try {
        if (!$o) throw new RuntimeException('Non riesco a scrivere nella cartella dei file (uploads): controlla i permessi delle cartelle con il tuo hosting.');
        foreach ($est === 'xlsx' ? newsletter_xlsx_righe($percorso) : newsletter_csv_righe($percorso) as $r) {
            $r = array_map('newsletter_importa_cella', array_slice($r, 0, 60));
            if (implode('', $r) === '') continue;
            if ($testa === null) { $testa = array_map(fn($c, $i) => $c !== '' ? $c : 'Colonna ' . ($i + 1), $r, array_keys($r)); continue; }
            if (++$righe > CRM_IMP_RIGHE_MAX) throw new RuntimeException('Il file ha più di ' . number_format(CRM_IMP_RIGHE_MAX, 0, ',', '.') . ' righe: dividilo in più file.');
            fwrite($o, json_encode($r, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) . "\n");
            if (count($anteprima) < 5) $anteprima[] = $r;
        }
        if ($testa === null || $righe === 0) throw new RuntimeException('Nel file non ci sono contatti: serve una riga con i nomi delle colonne (per esempio Email, Nome) e almeno una riga sotto.');
    } catch (Throwable $e) {
        if ($o) fclose($o);
        @unlink($dest);
        db()->prepare('DELETE FROM ' . tbl('crm_importazioni') . ' WHERE id = ?')->execute([$id]);
        if (!$e instanceof RuntimeException) error_log('crm importa: ' . $e->getMessage());
        return ['errore' => $e instanceof RuntimeException ? $e->getMessage() : 'Il file non si legge: controlla che sia un CSV, un TXT o un XLSX e riprova.'];
    }
    fclose($o);
    db()->prepare('UPDATE ' . tbl('crm_importazioni') . ' SET file = ?, intestazione = ?, anteprima = ?, righe = ?, mappatura = ? WHERE id = ?')
        ->execute([$nome, json_encode($testa, JSON_UNESCAPED_UNICODE), json_encode($anteprima, JSON_UNESCAPED_UNICODE), $righe, json_encode(crm_importa_abbina($testa)), $id]);
    return ['id' => $id];
}

/** L'abbinamento proposto: per ogni colonna il campo del CRM (dai nomi delle colonne), '' se nessuno. */
function crm_importa_abbina(array $testa): array {
    $out = []; $presi = [];
    foreach ($testa as $i => $n) {
        $k = mb_strtolower(trim(preg_replace('/[_.]+/', ' ', (string)$n) ?? ''));
        $campo = '';
        foreach (CRM_IMP_SINONIMI as $c => $sin) if (!isset($presi[$c]) && in_array($k, $sin, true)) { $campo = $c; break; }
        if ($campo !== '') $presi[$campo] = true;
        $out[$i] = $campo;
    }
    return $out;
}

function crm_importazione(int $id): ?array {
    crm_tabelle_ok();
    $st = db()->prepare('SELECT * FROM ' . tbl('crm_importazioni') . ' WHERE id = ?');
    $st->execute([$id]);
    $r = $st->fetch();
    if (!$r) return null;
    foreach (['intestazione' => [], 'anteprima' => [], 'mappatura' => [], 'opzioni' => [], 'conti' => [], 'scarti' => []] as $k => $v) {
        $j = json_decode((string)$r[$k], true);
        $r[$k] = is_array($j) ? $j : $v;
    }
    return $r;
}

function crm_importazioni(int $quante = 20): array {
    crm_tabelle_ok();
    return db()->query('SELECT i.*, u.display_name, u.username FROM ' . tbl('crm_importazioni') . ' i LEFT JOIN ' . tbl('users') . " u ON u.id = i.utente_id WHERE i.stato <> 'bozza' OR i.creato > DATE_SUB(NOW(), INTERVAL 1 DAY) ORDER BY i.id DESC LIMIT " . max(1, $quante))->fetchAll();
}

/**
 * Passo 2: abbinamento e scelte. $d: col (indice colonna => campo), doppioni (vuoti | tutto), commerciale (id),
 * fonte (la fonte del consenso). Ritorna '' se va bene, altrimenti il messaggio.
 */
function crm_importa_scelte(int $id, array $d): string {
    $imp = crm_importazione($id);
    if (!$imp || !in_array($imp['stato'], ['bozza', 'scelte', 'anteprima'], true)) return 'Questa importazione non si può più cambiare.';
    $map = [];
    $visti = [];
    foreach ($imp['intestazione'] as $i => $n) {
        $c = is_string($d['col'][$i] ?? null) ? $d['col'][$i] : '';
        if ($c !== '' && !isset(CRM_IMP_CAMPI[$c])) $c = '';
        if ($c !== '' && isset($visti[$c])) return 'Il campo «' . CRM_IMP_CAMPI[$c] . '» è scelto per due colonne: lascialo su una sola.';
        if ($c !== '') $visti[$c] = true;
        $map[$i] = $c;
    }
    if (!isset($visti['email'])) return 'Scegli quale colonna contiene l\'email: è obbligatoria.';
    $fonte = crm_pulito($d['fonte'] ?? '', 200);
    if (isset($visti['consenso']) && $fonte === '') return 'Hai abbinato la colonna del consenso: scrivi anche come le persone hanno dato il consenso (per esempio: modulo firmato alla fiera di ottobre). Senza la fonte nessuno diventa iscritto.';
    $comm = crm_intero($d['commerciale'] ?? 0);
    if ($comm && !isset(crm_commerciali()[$comm])) $comm = 0;
    $opz = ['doppioni' => ($d['doppioni'] ?? '') === 'tutto' ? 'tutto' : 'vuoti', 'commerciale' => $comm, 'fonte' => $fonte];
    db()->prepare("UPDATE " . tbl('crm_importazioni') . " SET mappatura = ?, opzioni = ?, stato = 'scelte', aggiornato = NOW() WHERE id = ?")->execute([json_encode($map), json_encode($opz, JSON_UNESCAPED_UNICODE), $id]);
    return '';
}

/** Le righe del file (generatore): [numero di riga del file, valori per campo]. */
function crm_importa_righe(array $imp, int $da = 0): Generator {
    $f = crm_imp_file((string)$imp['file']);
    if ($f === '' || !is_file($f)) throw new RuntimeException('Il file di questa importazione non c\'è più: ricomincia caricandolo di nuovo.');
    $h = fopen($f, 'rb');
    $n = 0;
    while (($l = fgets($h)) !== false) {
        if ($n++ < $da) continue;
        $r = json_decode($l, true);
        if (!is_array($r)) continue;
        $v = [];
        foreach ($imp['mappatura'] as $i => $c) if ($c !== '') $v[$c] = trim((string)($r[$i] ?? ''));
        yield [$n + 1, $v]; // il numero di riga del foglio di calcolo: la riga 1 è quella dei nomi delle colonne
    }
    fclose($h);
}

/** Il commerciale di una cella (email, nome utente o nome visualizzato di un amministratore o commerciale): id o 0. */
function crm_imp_commerciale(string $v): int {
    static $c = null;
    if ($c === null) {
        $c = [];
        foreach (db()->query('SELECT id, username, email, display_name FROM ' . tbl('users') . " WHERE role IN ('admin', 'commerciale')")->fetchAll() as $u) {
            foreach (['username', 'email', 'display_name'] as $k) if (trim((string)$u[$k]) !== '') $c[mb_strtolower(trim((string)$u[$k]))] ??= (int)$u['id'];
        }
    }
    return $c[mb_strtolower(trim($v))] ?? 0;
}

function crm_imp_fase(string $v): int {
    foreach (crm_fasi() as $id => $f) if (mb_strtolower(crm_vedi($f['nome'])) === mb_strtolower(trim($v))) return $id;
    return 0;
}

/** L'email di una riga, '' se non è valida. */
function crm_imp_email(string $v): string {
    $e = mb_strtolower(trim($v));
    return filter_var($e, FILTER_VALIDATE_EMAIL) && !preg_match('/[\x00-\x1F\x7F<>"]/', $e) && strlen($e) <= 190 ? $e : '';
}

/**
 * Passo 3, l'anteprima: senza scrivere niente, cosa succederà. Ritorna ['conti' => [...], 'righe' => [prime 30: riga, email,
 * cosa, perché]]. Segna l'importazione 'anteprima' con l'impronta delle scelte: la conferma vale solo per quelle.
 */
function crm_importa_anteprima(int $id): array {
    $imp = crm_importazione($id);
    if (!$imp || !in_array($imp['stato'], ['scelte', 'anteprima'], true)) throw new InvalidArgumentException('prima scegli le colonne.');
    $conti = ['nuovi' => 0, 'aggiornati' => 0, 'scartati' => 0, 'iscritti' => 0, 'stato_tenuto' => 0, 'avvisi' => 0];
    $righe = [];
    $visti = [];
    $consenso = isset(array_flip($imp['mappatura'])['consenso']) && (string)($imp['opzioni']['fonte'] ?? '') !== '';
    $pezzo = [];
    $giudica = function (array $pezzo) use (&$conti, &$righe, &$visti, $consenso) {
        $email = array_values(array_filter(array_map(fn($x) => $x[2], $pezzo)));
        $esistono = [];
        if ($email) {
            $st = db()->prepare('SELECT email, stato FROM ' . tbl('newsletter_iscritti') . ' WHERE email IN (' . implode(',', array_fill(0, count($email), '?')) . ')');
            $st->execute($email);
            foreach ($st->fetchAll() as $r) $esistono[mb_strtolower((string)$r['email'])] = (string)$r['stato'];
            $st = db()->prepare('SELECT impronta FROM ' . tbl('newsletter_soppressi') . ' WHERE impronta IN (' . implode(',', array_fill(0, count($email), '?')) . ')');
            $st->execute(array_map('newsletter_impronta', $email));
            $soppressi = array_flip($st->fetchAll(PDO::FETCH_COLUMN));
        }
        foreach ($pezzo as [$n, $v, $e]) {
            $avvisi = crm_imp_avvisi($v);
            if ($e === '') { $cosa = 'scarto'; $perche = 'email mancante o non valida'; }
            elseif (isset($visti[$e])) { $cosa = 'scarto'; $perche = 'email già nella riga ' . $visti[$e] . ' del file'; }
            elseif (isset($soppressi[newsletter_impronta($e)])) { $cosa = 'scarto'; $perche = 'ha chiesto la cancellazione dei suoi dati: non rientra'; }
            elseif (isset($esistono[$e])) { $cosa = 'aggiorna'; $perche = 'c\'è già: lo stato di iscrizione resta «' . crm_imp_stato_testo($esistono[$e]) . '»'; $conti['stato_tenuto'] += $consenso && crm_imp_si((string)($v['consenso'] ?? '')) && $esistono[$e] !== 'attivo' ? 1 : 0; }
            else { $cosa = 'nuovo'; $si = $consenso && crm_imp_si((string)($v['consenso'] ?? '')); $perche = $si ? 'entra iscritto alla newsletter (consenso con la fonte)' : 'entra solo nel CRM, senza consenso alla newsletter'; if ($si) $conti['iscritti']++; }
            if ($e !== '') $visti[$e] ??= $n;
            $conti[['scarto' => 'scartati', 'aggiorna' => 'aggiornati', 'nuovo' => 'nuovi'][$cosa]]++;
            if ($avvisi && $cosa !== 'scarto') $conti['avvisi']++;
            if (count($righe) < 30) $righe[] = ['riga' => $n, 'email' => $e !== '' ? $e : (string)($v['email'] ?? ''), 'nome' => trim(($v['nome'] ?? '') . ' ' . ($v['cognome'] ?? '')), 'azienda' => (string)($v['azienda'] ?? ''), 'cosa' => $cosa, 'perche' => $perche . ($avvisi && $cosa !== 'scarto' ? '; ' . implode('; ', $avvisi) : '')];
        }
    };
    foreach (crm_importa_righe($imp) as [$n, $v]) {
        $pezzo[] = [$n, $v, crm_imp_email((string)($v['email'] ?? ''))];
        if (count($pezzo) >= 500) { $giudica($pezzo); $pezzo = []; }
    }
    if ($pezzo) $giudica($pezzo);
    $opz = $imp['opzioni'];
    $opz['anteprima'] = ['conti' => $conti, 'impronta' => md5(json_encode([$imp['mappatura'], $opz['doppioni'] ?? '', $opz['commerciale'] ?? 0, $opz['fonte'] ?? '']))];
    db()->prepare("UPDATE " . tbl('crm_importazioni') . " SET opzioni = ?, stato = 'anteprima', aggiornato = NOW() WHERE id = ?")->execute([json_encode($opz, JSON_UNESCAPED_UNICODE), $id]);
    return ['conti' => $conti, 'righe' => $righe];
}

/** Gli avvisi di una riga che entra lo stesso: commerciale o fase che non ci sono. */
function crm_imp_avvisi(array $v): array {
    $a = [];
    if (trim((string)($v['commerciale'] ?? '')) !== '' && !crm_imp_commerciale((string)$v['commerciale'])) $a[] = 'il commerciale «' . mb_substr((string)$v['commerciale'], 0, 60) . '» non c\'è: vale quello scelto per tutti';
    if (trim((string)($v['fase'] ?? '')) !== '' && !crm_imp_fase((string)$v['fase'])) $a[] = 'la fase «' . mb_substr((string)$v['fase'], 0, 60) . '» non c\'è: niente trattativa';
    return $a;
}

function crm_imp_stato_testo(string $s): string {
    return ['attivo' => 'iscritto', 'solo_crm' => 'solo nel CRM', 'in_attesa' => 'in attesa di conferma'][$s] ?? 'in lista nera';
}

/** Passo 4: conferma. Solo dopo l'anteprima delle stesse scelte. */
function crm_importa_conferma(int $id): void {
    $imp = crm_importazione($id);
    if (!$imp || $imp['stato'] !== 'anteprima') throw new InvalidArgumentException('prima guarda l\'anteprima: senza anteprima l\'importazione non parte.');
    $opz = $imp['opzioni'];
    $atteso = md5(json_encode([$imp['mappatura'], $opz['doppioni'] ?? '', $opz['commerciale'] ?? 0, $opz['fonte'] ?? '']));
    if (($opz['anteprima']['impronta'] ?? '') !== $atteso) throw new InvalidArgumentException('le scelte sono cambiate dopo l\'anteprima: guardala di nuovo.');
    $st = db()->prepare("UPDATE " . tbl('crm_importazioni') . " SET stato = 'in_corso', posizione = 0, conti = ?, scarti = '[]', aggiornato = NOW() WHERE id = ? AND stato = 'anteprima'");
    $st->execute([json_encode(['nuovi' => 0, 'aggiornati' => 0, 'scartati' => 0, 'iscritti' => 0, 'aziende' => 0, 'trattative' => 0, 'avvisi' => 0]), $id]);
    if ($st->rowCount() !== 1) throw new InvalidArgumentException('l\'importazione è già partita.');
}

/**
 * Un giro dell'importazione: righe dalla posizione salvata, a pezzi di CRM_IMP_PEZZO in una transazione, fino a $fino
 * (microtime). Ritorna vero quando è finita.
 */
function crm_importa_giro(int $id, float $fino): bool {
    $imp = crm_importazione($id);
    if (!$imp || $imp['stato'] !== 'in_corso') return true;
    $blocco = 'plume_crm_imp_' . md5(DB_NAME . '|' . DB_PREFIX . '|' . $id);
    if ((int)db()->query('SELECT GET_LOCK(' . db()->quote($blocco) . ', 0)')->fetchColumn() !== 1) return false;
    try {
        $conti = $imp['conti']; $scarti = $imp['scarti'];
        $pos = (int)$imp['posizione'];
        $pezzo = [];
        $finita = true;
        $salva = function () use (&$pezzo, &$conti, &$scarti, &$pos, $imp, $id) {
            if (!$pezzo) return;
            db()->beginTransaction();
            try {
                foreach ($pezzo as [$n, $v]) crm_importa_riga($imp, $n, $v, $conti, $scarti);
                $pos += count($pezzo);
                db()->prepare('UPDATE ' . tbl('crm_importazioni') . ' SET posizione = ?, conti = ?, scarti = ?, aggiornato = NOW() WHERE id = ?')->execute([$pos, json_encode($conti), json_encode(array_slice($scarti, 0, CRM_IMP_SCARTI_MAX), JSON_UNESCAPED_UNICODE), $id]);
                db()->commit();
            } catch (Throwable $e) { db()->rollBack(); throw $e; }
            $pezzo = [];
        };
        foreach (crm_importa_righe($imp, $pos) as $r) {
            $pezzo[] = $r;
            if (count($pezzo) >= CRM_IMP_PEZZO) { $salva(); if (microtime(true) > $fino) { $finita = false; break; } }
        }
        if ($finita) $salva();
        if ($finita) {
            db()->prepare("UPDATE " . tbl('crm_importazioni') . " SET stato = 'finita', finita_at = NOW(), aggiornato = NOW() WHERE id = ?")->execute([$id]);
            $f = crm_imp_file((string)$imp['file']);
            if ($f !== '') @unlink($f); // il file non serve più: i dati sono nel CRM
        }
        return $finita;
    } finally {
        db()->query('SELECT RELEASE_LOCK(' . db()->quote($blocco) . ')');
    }
}

/** Le importazioni in corso, dal cron frequente. */
function crm_importa_giri(int $secondi = 20): string {
    crm_tabelle_ok();
    $fino = microtime(true) + $secondi;
    $ids = db()->query('SELECT id FROM ' . tbl('crm_importazioni') . " WHERE stato = 'in_corso' ORDER BY id LIMIT 5")->fetchAll(PDO::FETCH_COLUMN);
    $f = 0;
    foreach ($ids as $id) { if (microtime(true) > $fino) break; try { if (crm_importa_giro((int)$id, $fino)) $f++; } catch (Throwable $e) { error_log('crm importa, giro: ' . $e->getMessage()); } }
    return $ids ? 'importazioni: ' . count($ids) . ' in corso, ' . $f . ' finite' : '';
}

/** Una riga: crea o aggiorna il contatto, l'azienda, la trattativa, la nota e i tag; scrive la voce per l'annullamento. */
function crm_importa_riga(array $imp, int $n, array $v, array &$conti, array &$scarti): void {
    $scarta = function (string $perche) use (&$conti, &$scarti, $n, $v) { $conti['scartati']++; if (count($scarti) < CRM_IMP_SCARTI_MAX) $scarti[] = ['riga' => $n, 'email' => mb_substr((string)($v['email'] ?? ''), 0, 190), 'perche' => $perche]; };
    $e = crm_imp_email((string)($v['email'] ?? ''));
    if ($e === '') { $scarta('email mancante o non valida'); return; }
    $st = db()->prepare('SELECT * FROM ' . tbl('newsletter_iscritti') . ' WHERE email = ?');
    $st->execute([$e]);
    $c = $st->fetch();
    if ($c) {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_import_voci') . ' WHERE import_id = ? AND contatto_id = ?');
        $st->execute([(int)$imp['id'], (int)$c['id']]);
        if ((int)$st->fetchColumn()) { $scarta('email già vista in una riga prima, in questo file'); return; }
    } else {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('newsletter_soppressi') . ' WHERE impronta = ?');
        $st->execute([newsletter_impronta($e)]);
        if ((int)$st->fetchColumn()) { $scarta('ha chiesto la cancellazione dei suoi dati: non rientra'); return; }
    }
    $opz = $imp['opzioni'];
    $tutto = ($opz['doppioni'] ?? 'vuoti') === 'tutto';
    $avvisi = crm_imp_avvisi($v);
    if ($avvisi) { $conti['avvisi']++; if (count($scarti) < CRM_IMP_SCARTI_MAX) $scarti[] = ['riga' => $n, 'email' => $e, 'perche' => 'importato, ma ' . implode('; ', $avvisi)]; }
    $comm = trim((string)($v['commerciale'] ?? '')) !== '' ? crm_imp_commerciale((string)$v['commerciale']) : 0;
    if (!$comm) $comm = (int)($opz['commerciale'] ?? 0);
    $nome = crm_pulito($v['nome'] ?? '', 100); $cognome = crm_pulito($v['cognome'] ?? '', 100);
    $tel = crm_pulito($v['telefono'] ?? '', 40); $ruolo = crm_pulito($v['ruolo'] ?? '', 100);
    $nomeFile = (string)$imp['nome_file'];
    $chi = crm_email_nome_import((int)$imp['utente_id']);
    $aziendaNuova = 0;
    $azienda = 0;
    if (($az = crm_pulito($v['azienda'] ?? '', 190)) !== '') {
        $st = db()->prepare('SELECT id FROM ' . tbl('crm_aziende') . ' WHERE nome = ? ORDER BY id LIMIT 1');
        $st->execute([$az]);
        $azienda = (int)$st->fetchColumn();
        if (!$azienda) {
            db()->prepare('INSERT INTO ' . tbl('crm_aziende') . ' (nome, commerciale_id, creato, aggiornato) VALUES (?, ?, NOW(), NOW())')->execute([$az, $comm]);
            $azienda = $aziendaNuova = (int)db()->lastInsertId();
            $conti['aziende']++;
        }
    }
    if (!$c) {
        $si = crm_imp_si((string)($v['consenso'] ?? '')) && isset(array_flip($imp['mappatura'])['consenso']) && (string)($opz['fonte'] ?? '') !== '';
        $ora = date('Y-m-d H:i:s');
        db()->prepare('INSERT INTO ' . tbl('newsletter_iscritti') . ' (email, nome, cognome, stato, fonte, opt_in, consenso_at, consenso_versione, creato, aggiornato) VALUES (?, ?, ?, ?, \'crm\', ?, ?, ?, ?, ?)')
            ->execute([$e, $nome, $cognome, $si ? 'attivo' : 'solo_crm', $si ? 1 : 0, $si ? $ora : null, $si ? 'crm_import' : '', $ora, $ora]);
        $id = (int)db()->lastInsertId();
        newsletter_storia_scrivi($id, 'importato', mb_substr('Importato nel CRM dal file «' . $nomeFile . '»' . ($si ? ', con il consenso alla newsletter' : ', senza consenso alla newsletter'), 0, 255));
        if ($si) {
            db()->prepare('INSERT INTO ' . tbl('newsletter_consensi') . " (contatto_id, tipo, testo, form_id, ip, creato) VALUES (?, 'crm_import', ?, 0, '', NOW())")
                ->execute([$id, mb_substr(newsletter_4byte_dentro('Consenso dichiarato nell\'importazione del CRM dal file «' . $nomeFile . '», da ' . $chi . '. Fonte: ' . $opz['fonte'] . '. Valore nel file: ' . mb_substr((string)$v['consenso'], 0, 50)), 0, 2000)]);
            newsletter_in_lista($id, newsletter_lista_principale(), false);
            $conti['iscritti']++;
        }
        db()->prepare('INSERT INTO ' . tbl('crm_persone') . ' (contatto_id, telefono, ruolo, azienda_id, commerciale_id, creato, aggiornato) VALUES (?, ?, ?, ?, ?, NOW(), NOW())')->execute([$id, $tel, $ruolo, $azienda, $comm]);
        $azione = 'creato';
        $conti['nuovi']++;
    } else {
        $id = (int)$c['id'];
        $p = crm_persona_riga($id);
        $scegli = fn(string $nuovo, string $vecchio) => $nuovo !== '' && ($tutto || trim($vecchio) === '') ? $nuovo : $vecchio;
        db()->prepare('UPDATE ' . tbl('newsletter_iscritti') . ' SET nome = ?, cognome = ?, aggiornato = NOW() WHERE id = ?')->execute([$scegli($nome, (string)$c['nome']), $scegli($cognome, (string)$c['cognome']), $id]);
        $commNuovo = (int)$p['commerciale_id'];
        if ($comm && ($tutto || !$commNuovo)) $commNuovo = $comm;
        db()->prepare('UPDATE ' . tbl('crm_persone') . ' SET telefono = ?, ruolo = ?, azienda_id = ?, commerciale_id = ?, aggiornato = NOW() WHERE contatto_id = ?')
            ->execute([$scegli($tel, (string)$p['telefono']), $scegli($ruolo, (string)$p['ruolo']), $azienda && ($tutto || !(int)$p['azienda_id']) ? $azienda : (int)$p['azienda_id'], $commNuovo, $id]);
        newsletter_storia_scrivi($id, 'importato', mb_substr('Aggiornato dall\'importazione del CRM «' . $nomeFile . '»', 0, 255));
        $azione = 'aggiornato';
        $conti['aggiornati']++;
        $comm = $commNuovo;
    }
    // La trattativa: con una fase che c'è (o solo il titolo: la prima fase aperta), se la persona non ne ha già una aperta.
    $tratt = 0;
    $fase = trim((string)($v['fase'] ?? '')) !== '' ? crm_imp_fase((string)$v['fase']) : (trim((string)($v['trattativa'] ?? '')) !== '' ? crm_fase_prima_aperta() : 0);
    if ($fase) {
        $st = db()->prepare('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' WHERE contatto_id = ? AND chiusa_at IS NULL');
        $st->execute([$id]);
        if (!(int)$st->fetchColumn()) {
            $titolo = crm_pulito($v['trattativa'] ?? '', 190) ?: mb_substr('Trattativa con ' . (trim($nome . ' ' . $cognome) ?: $e), 0, 190);
            $chiude = crm_fasi()[$fase]['tipo'] !== 'aperta';
            db()->prepare('INSERT INTO ' . tbl('crm_trattative') . ' (titolo, contatto_id, azienda_id, commerciale_id, fase_id, ordine, chiusa_at, creato, aggiornato) VALUES (?, ?, ?, ?, ?, 0, ' . ($chiude ? 'NOW()' : 'NULL') . ', NOW(), NOW())')->execute([$titolo, $id, $azienda, $comm, $fase]);
            $tratt = (int)db()->lastInsertId();
            $conti['trattative']++;
        }
    }
    if (($nt = crm_pulito($v['note'] ?? '', 5000)) !== '') crm_nota_scrivi(['contatto_id' => $id], 'nota', 'Dall\'importazione «' . $nomeFile . '»: ' . $nt);
    if (($tg = trim((string)($v['tag'] ?? ''))) !== '') {
        $nomi = array_values(array_filter(array_map(fn($x) => mb_substr(trim(strip_tags($x)), 0, 60), preg_split('/[,;|]/', $tg) ?: [])));
        if ($nomi) newsletter_tag_aggiungi($id, array_slice($nomi, 0, 10), 'Importazione CRM', false);
    }
    $st = db()->prepare('SELECT i.stato, i.aggiornato, p.aggiornato AS pagg FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id WHERE i.id = ?');
    $st->execute([$id]);
    $dopo = $st->fetch();
    db()->prepare('INSERT INTO ' . tbl('crm_import_voci') . ' (import_id, contatto_id, azione, azienda_id, trattativa_id, stato, iscritto_agg, persona_agg) VALUES (?, ?, ?, ?, ?, ?, ?, ?)')
        ->execute([(int)$imp['id'], $id, $azione, $aziendaNuova, $tratt, (string)$dopo['stato'], $dopo['aggiornato'], $dopo['pagg']]);
}

/** Il nome di chi ha importato, per il registro dei consensi. */
function crm_email_nome_import(int $uid): string {
    static $c = [];
    if (isset($c[$uid])) return $c[$uid];
    $st = db()->prepare('SELECT display_name, username FROM ' . tbl('users') . ' WHERE id = ?');
    $st->execute([$uid]);
    $u = $st->fetch();
    return $c[$uid] = $u ? (string)($u['display_name'] ?: $u['username']) : 'il sito';
}

/**
 * Annulla un'importazione finita: toglie i contatti CREATI da lei se nessuno li ha toccati dopo (stessi stato e date di
 * aggiornamento, nessuna nota, compito, email, trattativa, apertura o clic dopo la fine), con le aziende e le trattative
 * nate lì e non usate. I contatti che c'erano già restano come sono. Ritorna [tolti, lasciati, aziende tolte, trattative tolte].
 */
function crm_importa_annulla(int $id): array {
    $imp = crm_importazione($id);
    if (!$imp || $imp['stato'] !== 'finita') throw new InvalidArgumentException('si annulla solo un\'importazione finita, una volta.');
    $fine = (string)$imp['finita_at'];
    $voci = db()->prepare('SELECT * FROM ' . tbl('crm_import_voci') . ' WHERE import_id = ?');
    $voci->execute([$id]);
    $tolti = 0; $lasciati = 0; $tratt = 0;
    $conta = function (string $sql, array $p) { $st = db()->prepare($sql); $st->execute($p); return (int)$st->fetchColumn(); };
    $aziende = [];
    foreach ($voci->fetchAll() as $v) {
        if ((int)$v['azienda_id']) $aziende[] = (int)$v['azienda_id'];
        if ($v['azione'] !== 'creato') continue;
        $cid = (int)$v['contatto_id'];
        $st = db()->prepare('SELECT i.stato, i.aggiornato, p.aggiornato AS pagg FROM ' . tbl('newsletter_iscritti') . ' i LEFT JOIN ' . tbl('crm_persone') . ' p ON p.contatto_id = i.id WHERE i.id = ?');
        $st->execute([$cid]);
        $ora = $st->fetch();
        if (!$ora) continue; // già tolto da qualcuno
        $toccato = $ora['stato'] !== $v['stato'] || (string)$ora['aggiornato'] !== (string)$v['iscritto_agg'] || (string)$ora['pagg'] !== (string)$v['persona_agg']
            || $conta('SELECT COUNT(*) FROM ' . tbl('crm_note') . ' WHERE contatto_id = ? AND creato > ?', [$cid, $fine])
            || $conta('SELECT COUNT(*) FROM ' . tbl('crm_compiti') . ' WHERE contatto_id = ?', [$cid])
            || $conta('SELECT COUNT(*) FROM ' . tbl('crm_email') . ' WHERE contatto_id = ?', [$cid])
            || $conta('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' WHERE contatto_id = ? AND (id <> ? OR aggiornato > ?)', [$cid, (int)$v['trattativa_id'], $fine])
            || $conta('SELECT COUNT(*) FROM ' . tbl('newsletter_eventi') . ' WHERE iscritto_id = ?', [$cid])
            || $conta('SELECT COUNT(*) FROM ' . tbl('newsletter_storia') . " WHERE contatto_id = ? AND creato > ? AND tipo NOT IN ('importato', 'tag_aggiunto', 'lista_aggiunto')", [$cid, $fine]);
        if ($toccato) { $lasciati++; continue; }
        db()->prepare('DELETE FROM ' . tbl('crm_trattative') . ' WHERE contatto_id = ?')->execute([$cid]);
        if ((int)$v['trattativa_id']) $tratt++;
        db()->prepare('DELETE FROM ' . tbl('crm_note') . ' WHERE contatto_id = ?')->execute([$cid]);
        db()->prepare('DELETE FROM ' . tbl('crm_persone') . ' WHERE contatto_id = ?')->execute([$cid]);
        newsletter_togli_iscritti([$cid]);
        $tolti++;
    }
    $azTolte = 0;
    foreach (array_unique($aziende) as $a) {
        if ($conta('SELECT COUNT(*) FROM ' . tbl('crm_persone') . ' WHERE azienda_id = ?', [$a]) || $conta('SELECT COUNT(*) FROM ' . tbl('crm_trattative') . ' WHERE azienda_id = ?', [$a])
            || $conta('SELECT COUNT(*) FROM ' . tbl('crm_compiti') . ' WHERE azienda_id = ?', [$a]) || $conta('SELECT COUNT(*) FROM ' . tbl('crm_aziende') . ' WHERE id = ? AND aggiornato > ?', [$a, $fine])) continue;
        db()->prepare('DELETE FROM ' . tbl('crm_aziende') . ' WHERE id = ?')->execute([$a]);
        db()->prepare('DELETE FROM ' . tbl('crm_note') . ' WHERE azienda_id = ?')->execute([$a]);
        $azTolte++;
    }
    $conti = $imp['conti'];
    $conti['annullo'] = ['tolti' => $tolti, 'lasciati' => $lasciati, 'aziende' => $azTolte, 'trattative' => $tratt];
    db()->prepare("UPDATE " . tbl('crm_importazioni') . " SET stato = 'annullata', annullata_at = NOW(), conti = ?, aggiornato = NOW() WHERE id = ?")->execute([json_encode($conti), $id]);
    return [$tolti, $lasciati, $azTolte, $tratt];
}

/** Toglie un'importazione in bozza (con il suo file). */
function crm_importa_elimina(int $id): void {
    $imp = crm_importazione($id);
    if (!$imp || !in_array($imp['stato'], ['bozza', 'scelte', 'anteprima'], true)) return;
    $f = crm_imp_file((string)$imp['file']);
    if ($f !== '') @unlink($f);
    db()->prepare('DELETE FROM ' . tbl('crm_importazioni') . ' WHERE id = ?')->execute([$id]);
}

// ------------------------------------------------------------
// Esportazione in CSV
// ------------------------------------------------------------

/** Una cella del CSV: un testo che comincia con = + - @ (o tab, a capo) prende un apostrofo davanti, così un foglio di calcolo non lo esegue come formula. */
function crm_csv_cella($v): string {
    $s = (string)$v;
    return $s !== '' && strpbrk($s[0], "=+-@\t\r\n") !== false ? "'" . $s : $s;
}

/** Scarica i contatti del filtro (solo quelli che l'utente vede) in CSV con il punto e virgola, per Excel. */
function crm_esporta_csv(array $f): never {
    if (!function_exists('newsletter_tag_di')) require_once cms_radice() . '/includes/newsletter-tag.php';
    $el = crm_persone_elenco($f + ['limite' => 50000]);
    while (ob_get_level()) ob_end_clean();
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="crm-contatti-' . date('Y-m-d') . '.csv"');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    $o = fopen('php://output', 'wb');
    fwrite($o, "\xEF\xBB\xBF");
    fputcsv($o, ['Email', 'Nome', 'Cognome', 'Telefono', 'Azienda', 'Ruolo', 'Commerciale', 'Fase', 'Punteggio', 'Newsletter', 'Tag'], ';', '"', '');
    $comm = crm_commerciali();
    foreach ($el['righe'] as $r) {
        $tag = function_exists('newsletter_tag_di') ? implode(', ', array_map('strval', newsletter_tag_di((int)$r['id']))) : '';
        fputcsv($o, array_map('crm_csv_cella', [$r['email'], crm_vedi($r['nome']), crm_vedi($r['cognome']), crm_vedi($r['telefono']), crm_vedi((string)$r['azienda']), crm_vedi((string)($r['ruolo'] ?? '')),
            $comm[(int)$r['commerciale_id']] ?? '', crm_vedi((string)$r['fase']), (int)$r['punteggio'], $r['stato'] === 'attivo' ? 'sì' : 'no', $tag]), ';', '"', '');
    }
    fclose($o);
    exit;
}
