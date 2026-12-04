<?php
/**
 * Addon licenze-vendita (2.68.0): gli ordini (acquisto e cambio di carta) e la loro conferma.
 * Un ordine nasce dal modulo d'acquisto con gli importi calcolati SOLO sul server (lv_prezzo): il browser manda blocchi, periodo,
 * commerciali in più e dati di fatturazione, mai un prezzo. La conferma legge l'esito dall'API di SumUp (lv_sumup_leggi), mai
 * dal browser: un "ritorno" finto non fa nascere niente. Una conferma alla volta per ordine (GET_LOCK) e una volta sola.
 */
require_once __DIR__ . '/lv.php';
require_once __DIR__ . '/sumup.php';

function lv_ordine(string $ref): ?array {
    if (!preg_match('/^[a-f0-9]{32}$/', $ref)) return null;
    lv_schema();
    $s = db()->prepare('SELECT * FROM ' . tbl('lv_ordini') . ' WHERE ref = ?');
    $s->execute([$ref]);
    return $s->fetch() ?: null;
}

/** L'impronta dell'IP (per il limite degli acquisti all'ora): mai l'IP in chiaro. */
function lv_ip_impronta(): string {
    if (!function_exists('moduli_segreto')) require_once cms_radice() . '/includes/moduli.php';
    $ip = function_exists('sicurezza_ip') ? sicurezza_ip() : (string)($_SERVER['REMOTE_ADDR'] ?? '');
    return substr(hash_hmac('sha256', 'lv-ip|' . $ip, moduli_segreto()), 0, 16);
}

/**
 * Controlla i campi del modulo d'acquisto. Ritorna [dati puliti, errori per campo].
 */
function lv_modulo_controlla(array $p): array {
    $e = [];
    $t = fn(string $k, int $max) => mb_substr(trim((string)preg_replace('/[\x00-\x1F\x7F]/u', ' ', is_string($p[$k] ?? null) ? $p[$k] : '')), 0, $max);
    $d = [];
    // 2.71.0: tipo hubble (account del tecnico + console) oltre al sito.
    $d['tipo'] = ($p['tipo'] ?? '') === 'hubble' ? 'hubble' : 'sito';
    if ($d['tipo'] === 'hubble') {
        $d['account'] = lv_account($t('account', 190));
        $d['console'] = lv_console($t('console', 200) !== '' ? $t('console', 200) : lv_console_ammessa());
        if ($d['account'] === '') $e['account'] = 'Scrivi l\'email con cui entri nella console Hubble.';
        if ($d['console'] === '') $e['account'] = 'La console Hubble è solo ' . lv_console_ammessa() . '.';
        $d['dominio'] = $d['account'] !== '' && $d['console'] !== '' ? lv_chiave_hubble($d['account'], $d['console']) : '';
        $d['pacchetti'] = max(1, min(40, (int)($p['pacchetti'] ?? 1)));
    } else {
        $d['dominio'] = lv_dominio($t('dominio', 200));
        if ($d['dominio'] === '') $e['dominio'] = 'Scrivi il dominio del sito, per esempio esempio.it (senza https:// e senza www).';
    }
    $d['blocchi'] = lv_blocchi_puliti(is_array($p['blocchi'] ?? null) ? $p['blocchi'] : [], $d['tipo']);
    if (!$d['blocchi']) $e['blocchi'] = 'Scegli almeno un blocco.';
    $d['extra'] = $d['tipo'] === 'hubble' ? 0 : max(0, min(100, (int)($p['extra'] ?? 0)));
    $d['periodo'] = ($p['periodo'] ?? '') === 'annuale' ? 'annuale' : 'mensile';
    $d['ragione'] = $t('ragione', 150);
    if (mb_strlen($d['ragione']) < 2) $e['ragione'] = 'Scrivi la ragione sociale, oppure nome e cognome.';
    $d['piva_cf'] = strtoupper((string)preg_replace('/\s+/', '', $t('piva_cf', 30)));
    if (!preg_match('/^(IT)?\d{11}$/', $d['piva_cf']) && !preg_match('/^[A-Z]{6}\d{2}[A-Z]\d{2}[A-Z]\d{3}[A-Z]$/', $d['piva_cf']) && !preg_match('/^[A-Z]{2}[A-Z0-9]{5,15}$/', $d['piva_cf']))
        $e['piva_cf'] = 'Scrivi la partita IVA (11 cifre) o il codice fiscale (16 caratteri).';
    $d['indirizzo'] = $t('indirizzo', 250);
    if (mb_strlen($d['indirizzo']) < 8) $e['indirizzo'] = 'Scrivi l\'indirizzo completo: via, numero, CAP, città e provincia.';
    $d['sdi_pec'] = $t('sdi_pec', 190);
    if (!preg_match('/^[A-Za-z0-9]{6,7}$/', $d['sdi_pec']) && !filter_var($d['sdi_pec'], FILTER_VALIDATE_EMAIL)) $e['sdi_pec'] = 'Scrivi il codice destinatario (7 caratteri) oppure l\'indirizzo PEC.';
    else $d['sdi_pec'] = preg_match('/^[A-Za-z0-9]{6,7}$/', $d['sdi_pec']) ? strtoupper($d['sdi_pec']) : strtolower($d['sdi_pec']);
    $d['email'] = strtolower($t('email', 190));
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $e['email'] = 'Scrivi un indirizzo email valido: lì arriva la licenza.';
    if (empty($p['accetto_licenza'])) $e['accetto_licenza'] = 'Per comprare serve accettare la licenza di plumeCMS.';
    if (empty($p['accetto_condizioni'])) $e['accetto_condizioni'] = 'Per comprare servono le condizioni di vendita.';
    return [$d, $e];
}

/**
 * Crea l'ordine e il suo checkout su SumUp (primo pagamento e carta salvata insieme). Ritorna la riga dell'ordine.
 * RuntimeException con una frase per il cliente se non si può.
 */
function lv_ordine_crea(array $d, string $tipo = 'acquisto', ?array $lic = null): array {
    lv_schema();
    $l = lv_listino();
    if (!$l['attivo']) throw new RuntimeException('La vendita delle licenze è chiusa in questo momento. Riprova più tardi.');
    if (!lv_sumup_pronto()) throw new RuntimeException('Il pagamento online non è ancora attivo. Riprova più tardi.');
    if (!lv_chiavi()) throw new RuntimeException('La vendita delle licenze non è pronta (manca la chiave delle licenze). Riprova più tardi.');
    $ip = lv_ip_impronta();
    $n = db()->prepare('SELECT COUNT(*) FROM ' . tbl('lv_ordini') . ' WHERE ip = ? AND creato > (NOW() - INTERVAL 1 HOUR)');
    $n->execute([$ip]);
    if ((int)$n->fetchColumn() >= LV_ORDINI_ORA) throw new RuntimeException('Troppi tentativi d\'acquisto in poco tempo da questa connessione. Riprova fra un\'ora.');
    $oggi = date('Y-m-d');
    if ($tipo === 'acquisto') {
        $es = lv_licenza_dominio($d['dominio']);
        $hubble = ($d['tipo'] ?? 'sito') === 'hubble';
        $chi = $hubble ? 'Questo account Hubble' : 'Il dominio ' . $d['dominio'];
        if ($es && in_array($es['stato'], ['sospesa', 'revocata'], true)) throw new RuntimeException('Per ' . ($hubble ? 'questo account Hubble' : 'questo dominio') . ' la licenza è ' . $es['stato'] . ': scrivi al sito ufficiale di plumeCMS per riattivarla.');
        if ($es && (int)($es['omaggio'] ?? 0) === 1 && $es['scade'] >= $oggi) throw new RuntimeException($chi . ' ha una licenza omaggio: non serve comprarla.');
        if ($es && (int)$es['rinnovo'] === 1 && $es['scade'] >= $oggi && trim((string)$es['sumup_token']) !== '')
            throw new RuntimeException($chi . ' ha già una licenza attiva fino al ' . date('d/m/Y', strtotime($es['scade'])) . ', che si rinnova da sola. Per cambiare i blocchi scrivi al sito ufficiale di plumeCMS.');
        $prezzo = $hubble ? lv_prezzo_hubble($d['blocchi'], (int)$d['pacchetti'], $d['periodo'], $l) : lv_prezzo($d['blocchi'], $d['extra'], $d['periodo'], $l);
        $netto = $prezzo;
        $prova = !$es && $l['prova_giorni'] > 0;
        if ($prova) $prezzo = ['imponibile' => 0, 'iva' => 0, 'totale' => 0] + $prezzo;
        $cliente = $es && $es['sumup_cliente'] !== '' ? (string)$es['sumup_cliente'] : 'plume-' . bin2hex(random_bytes(8));
        $descr = 'Licenza plumeCMS ' . ($hubble ? 'Hubble ' . $d['account'] : $d['dominio']) . ' (' . $d['periodo'] . ')' . ($prova ? ', prova gratuita di ' . $l['prova_giorni'] . ' giorni' : '');
        $d['prova_giorni'] = $prova ? $l['prova_giorni'] : 0;
        $d['prezzo_righe'] = $prezzo['righe'];
        $d['prezzo_netto'] = ['imponibile' => $netto['imponibile'], 'iva_perc' => $l['iva']];
        $licId = $es ? (int)$es['id'] : null;
    } else {
        // Cambio di carta: se la licenza è già scaduta (in tolleranza o oltre) si paga subito il rinnovo, altrimenti solo la carta.
        if (!$lic) throw new RuntimeException('Licenza non trovata.');
        $dovuto = $lic['scade'] < $oggi;
        $prezzo = $dovuto ? lv_prezzo_riga($lic) : ['imponibile' => 0, 'iva' => 0, 'totale' => 0];
        $cliente = $lic['sumup_cliente'] !== '' ? (string)$lic['sumup_cliente'] : 'plume-' . bin2hex(random_bytes(8));
        $descr = 'Licenza plumeCMS ' . $lic['dominio'] . ($dovuto ? ', rinnovo e carta nuova' : ', carta nuova');
        $d = ['dominio' => $lic['dominio'], 'ragione' => $lic['ragione'], 'email' => $lic['email']];
        $licId = (int)$lic['id'];
    }
    $ref = bin2hex(random_bytes(16));
    lv_sumup_cliente($cliente, $d);
    $ritorno = rtrim(cms_url_sito(), '/') . '/licenze/ritorno/' . $ref . '/';
    $co = lv_sumup_checkout($ref, (int)$prezzo['totale'], $descr, $cliente, 'SETUP_RECURRING_PAYMENT', $ritorno);
    db()->prepare('INSERT INTO ' . tbl('lv_ordini') . ' (ref, tipo, licenza_id, dati, imponibile_cent, iva_cent, totale_cent, checkout_id, cliente, stato, ip, creato, aggiornato)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, \'nuovo\', ?, NOW(), NOW())')
        ->execute([$ref, $tipo, $licId, json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), (int)$prezzo['imponibile'], (int)$prezzo['iva'], (int)$prezzo['totale'],
            (string)$co['id'], $cliente, $ip]);
    return lv_ordine($ref);
}

/** Un checkout nuovo per riprovare un ordine non pagato (un checkout rifiutato non si riusa). */
function lv_ordine_riprova(array $o): array {
    if ($o['stato'] === 'pagato') return $o;
    $d = json_decode((string)$o['dati'], true) ?: [];
    $co = lv_sumup_checkout($o['ref'] . '-' . bin2hex(random_bytes(3)), (int)$o['totale_cent'], 'Licenza plumeCMS ' . ($d['dominio'] ?? ''), (string)$o['cliente'], 'SETUP_RECURRING_PAYMENT',
        rtrim(cms_url_sito(), '/') . '/licenze/ritorno/' . $o['ref'] . '/');
    db()->prepare('UPDATE ' . tbl('lv_ordini') . " SET checkout_id = ?, stato = 'nuovo', messaggio = '', aggiornato = NOW() WHERE id = ? AND stato <> 'pagato'")->execute([(string)$co['id'], (int)$o['id']]);
    return lv_ordine((string)$o['ref']);
}

/**
 * La conferma dopo il widget (o a ogni visita della pagina di ritorno): l'esito si legge da SumUp. Pagato: nasce o si rinnova la
 * licenza, si registra il pagamento, si firma la licenza, partono le email. Ritorna ['ok', 'messaggio', 'licenza' (riga), 'testo'].
 */
function lv_ordine_conferma(string $ref): array {
    $no = fn(string $m) => ['ok' => false, 'messaggio' => $m, 'licenza' => null, 'testo' => '', 'attesa' => false];
    $o = lv_ordine($ref);
    if (!$o) return $no('Ordine non trovato.');
    $nomeBlocco = 'lv_ordine_' . substr(hash('sha256', DB_NAME . '|' . DB_PREFIX . '|' . $ref), 0, 32);
    $b = db()->prepare('SELECT GET_LOCK(?, 15)');
    $b->execute([$nomeBlocco]);
    if ((int)$b->fetchColumn() !== 1) return $no('La conferma è già in corso: ricarica la pagina fra qualche secondo.');
    try {
        $o = lv_ordine($ref);
        if ($o['stato'] === 'pagato') {
            $l = lv_licenza((int)$o['licenza_id']);
            return ['ok' => true, 'messaggio' => '', 'licenza' => $l, 'testo' => (string)($l['licenza'] ?? ''), 'attesa' => false];
        }
        $co = lv_sumup_leggi((string)$o['checkout_id']);
        $tot = (int)$o['totale_cent'];
        $e = lv_sumup_esito($co, $tot);
        $statoCo = strtoupper((string)($co['status'] ?? ''));
        if ($e['token'] === '' && in_array($statoCo, ['PAID', 'SUCCESSFUL'], true)) {
            foreach (lv_sumup_strumenti((string)$o['cliente']) as $pi) if (is_array($pi) && !empty($pi['active']) && is_string($pi['token'] ?? null)) {
                $e['token'] = $pi['token'];
                if ($e['carta'] === '' && is_array($pi['card'] ?? null)) $e['carta'] = trim(($pi['card']['type'] ?? 'carta') . ' **** ' . ($pi['card']['last_4_digits'] ?? ''));
            }
        }
        if ($statoCo === 'PENDING' || $statoCo === '') return ['attesa' => true] + $no('Il pagamento non è ancora concluso.');
        $trans = $e['transazione'];
        if ($tot > 0 && !$e['pagato']) {
            // La carta è stata salvata ma l'importo non è stato preso (se SumUp tratta il checkout di salvataggio come sola verifica):
            // si addebita subito con la carta appena salvata. Senza carta salvata: pagamento non riuscito.
            if ($e['token'] !== '' && $statoCo !== 'FAILED') {
                $tmp = ['sumup_token' => lv_cifra($e['token']), 'sumup_cliente' => (string)$o['cliente'], 'codice' => 'ordine-' . substr($ref, 0, 8)];
                $r = lv_addebita($tmp, $tot, 'Licenza plumeCMS, primo pagamento');
                if (!$r['ok']) { lv_ordine_fallito($o, $r['messaggio']); return $no('Il pagamento non è andato a buon fine: ' . $r['messaggio'] . '.'); }
                $trans = $r['transazione'];
            } else {
                lv_ordine_fallito($o, $e['motivo'] ?: 'pagamento non riuscito');
                return $no('Il pagamento non è andato a buon fine' . ($e['motivo'] !== '' ? ' (' . $e['motivo'] . ')' : '') . '.');
            }
        }
        if ($tot === 0 && $e['token'] === '') { lv_ordine_fallito($o, 'carta non salvata'); return $no('La carta non è stata salvata.'); }
        $d = json_decode((string)$o['dati'], true) ?: [];
        $oggi = date('Y-m-d');
        if ($o['tipo'] === 'acquisto') {
            $es = lv_licenza_dominio((string)$d['dominio']);
            $periodo = (string)$d['periodo'];
            if (!empty($d['prova_giorni'])) $scade = date('Y-m-d', strtotime($oggi . ' +' . (int)$d['prova_giorni'] . ' days'));
            // 2.71.0: dopo una riga di sola prova (niente di pagato) il periodo pagato parte da oggi; la prova resta fino alla sua fine.
            else $scade = lv_dopo($es && trim((string)$es['blocchi']) !== '' && (int)($es['omaggio'] ?? 0) !== 1 && $es['scade'] >= $oggi ? (string)$es['scade'] : $oggi, $periodo);
            $hubble = ($d['tipo'] ?? 'sito') === 'hubble';
            $netto = $hubble ? lv_prezzo_hubble((array)$d['blocchi'], (int)($d['pacchetti'] ?? 1), $periodo) : lv_prezzo((array)$d['blocchi'], (int)$d['extra'], $periodo);
            $campi = ['blocchi' => implode(',', lv_blocchi_puliti((array)$d['blocchi'], $hubble ? 'hubble' : 'sito')), 'commerciali_extra' => (int)$netto['extra'], 'periodo' => $periodo,
                'tipo' => $hubble ? 'hubble' : 'sito', 'account' => $hubble ? (string)$d['account'] : '', 'console' => $hubble ? (string)$d['console'] : '',
                'siti_extra' => (int)($netto['siti_extra'] ?? 0), 'omaggio' => 0,
                'imponibile_cent' => (int)$netto['imponibile'], 'iva_cent' => (int)$netto['iva'], 'stato' => 'attiva', 'rinnovo' => 1, 'scade' => $scade, 'tentativi' => 0,
                'prossimo_tentativo' => null, 'promemoria_per' => null, 'scaduta_avvisata' => null, 'ragione' => (string)$d['ragione'], 'piva_cf' => (string)$d['piva_cf'],
                'indirizzo' => (string)$d['indirizzo'], 'sdi_pec' => (string)$d['sdi_pec'], 'email' => (string)$d['email'], 'sumup_cliente' => (string)$o['cliente'],
                'sumup_token' => lv_cifra($e['token']), 'carta' => mb_substr($e['carta'], 0, 40)];
            if ($es) {
                $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($campi)));
                db()->prepare('UPDATE ' . tbl('lv_licenze') . " SET $set WHERE id = ?")->execute(array_merge(array_values($campi), [(int)$es['id']]));
                $id = (int)$es['id'];
            } else {
                $campi = ['codice' => 'PL-' . strtoupper(bin2hex(random_bytes(5))), 'dominio' => (string)$d['dominio'], 'creata' => date('Y-m-d H:i:s')] + $campi;
                $col = implode(', ', array_map(fn($k) => "`$k`", array_keys($campi)));
                db()->prepare('INSERT INTO ' . tbl('lv_licenze') . " ($col) VALUES (" . implode(', ', array_fill(0, count($campi), '?')) . ')')->execute(array_values($campi));
                $id = (int)db()->lastInsertId();
            }
            $l = lv_licenza($id);
            if ($tot > 0) lv_pagamento($l, 'acquisto', 'riuscito', ['imponibile' => (int)$o['imponibile_cent'], 'iva' => (int)$o['iva_cent'], 'totale' => $tot], $oggi, $scade, (string)$o['checkout_id'], $trans, 'pagamento riuscito');
            lv_storia($id, ($es ? 'Riacquistata' : 'Acquistata') . ' online: ' . lv_blocchi_testo($l['blocchi'], (int)$l['commerciali_extra'], (int)$l['siti_extra']) . ', ' . $periodo . (!empty($d['prova_giorni']) ? ', prova gratuita di ' . (int)$d['prova_giorni'] . ' giorni' : ', ' . lv_euro($tot)));
            $testo = lv_emetti($id, $es ? 'riacquisto' : 'acquisto');
            lv_email_evento(lv_licenza($id), 'acquisto', ['totale' => $tot, 'licenza' => $testo]);
        } else {
            $l = lv_licenza((int)$o['licenza_id']);
            if (!$l) return $no('Licenza non trovata.');
            $id = (int)$l['id'];
            $agg = ['sumup_token' => lv_cifra($e['token']), 'sumup_cliente' => (string)$o['cliente'], 'carta' => mb_substr($e['carta'], 0, 40), 'tentativi' => 0, 'prossimo_tentativo' => null];
            if ($tot > 0) { $agg['scade'] = lv_dopo((string)$l['scade'], (string)$l['periodo']); $agg['promemoria_per'] = null; $agg['scaduta_avvisata'] = null; }
            $set = implode(', ', array_map(fn($k) => "`$k` = ?", array_keys($agg)));
            db()->prepare('UPDATE ' . tbl('lv_licenze') . " SET $set WHERE id = ?")->execute(array_merge(array_values($agg), [$id]));
            if ($tot > 0) lv_pagamento($l, 'rinnovo', 'riuscito', lv_prezzo_riga($l), (string)$l['scade'], $agg['scade'], (string)$o['checkout_id'], $trans, 'rinnovo con la carta nuova');
            lv_storia($id, 'Carta cambiata dal cliente' . ($tot > 0 ? ' e rinnovo pagato' : '') . '.');
            $testo = lv_emetti($id, 'carta cambiata' . ($tot > 0 ? ' e rinnovo' : ''));
            lv_email_evento(lv_licenza($id), 'carta', []);
            if ($tot > 0) lv_email_evento(lv_licenza($id), 'rinnovo', ['totale' => $tot, 'licenza' => $testo]);
        }
        db()->prepare('UPDATE ' . tbl('lv_ordini') . " SET stato = 'pagato', licenza_id = ?, messaggio = '', aggiornato = NOW() WHERE id = ?")->execute([$id, (int)$o['id']]);
        $l = lv_licenza($id);
        return ['ok' => true, 'messaggio' => '', 'licenza' => $l, 'testo' => (string)$l['licenza'], 'attesa' => false];
    } catch (Throwable $e) {
        error_log('licenze-vendita, conferma ' . $ref . ': ' . $e->getMessage());
        return $no('Non riesco a controllare il pagamento adesso: ricarica la pagina fra un minuto. Se è stato addebitato, la licenza arriva lo stesso.');
    } finally {
        db()->prepare('SELECT RELEASE_LOCK(?)')->execute([$nomeBlocco]);
    }
}

function lv_ordine_fallito(array $o, string $msg): void {
    db()->prepare('UPDATE ' . tbl('lv_ordini') . " SET stato = 'fallito', messaggio = ?, aggiornato = NOW() WHERE id = ? AND stato <> 'pagato'")->execute([mb_substr($msg, 0, 250), (int)$o['id']]);
}
