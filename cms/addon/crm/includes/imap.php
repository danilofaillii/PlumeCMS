<?php
/**
 * Addon CRM (2.50.0): un client IMAP minimo, in PHP puro con i socket (stream_socket_client), per leggere le risposte alle
 * email mandate dal CRM. Non usa l'estensione imap di PHP (spesso assente sugli hosting, e tolta da PHP 8.4).
 *
 * Solo lettura, sempre: la cartella si apre con EXAMINE (sola lettura per il server), i messaggi si leggono con BODY.PEEK
 * (non diventano "letti"), e il client non ha comandi per cancellare, spostare o segnare (niente STORE, COPY, MOVE, EXPUNGE).
 *
 * Difese contro un server che risponde male o troppo: tempo massimo per ogni lettura, righe e dati letterali con un tetto
 * (CRM_IMAP_RIGA_MAX, il letterale chiesto più un margine), un tetto a tutta la risposta di un comando (CRM_IMAP_RISPOSTA_MAX).
 * Ogni guaio è una CrmImapErrore con un messaggio in parole semplici. Manuale tecnico, capitolo 61.10.
 */

const CRM_IMAP_RIGA_MAX = 2097152;      // una riga di risposta (anche l'elenco di una ricerca): 2 MB
const CRM_IMAP_RISPOSTA_MAX = 8388608;  // tutta la risposta a un comando: 8 MB

class CrmImapErrore extends RuntimeException {}

class CrmImap {
    private $s = null;
    private int $n = 0;
    private int $letterale = 1048576;

    public function __construct(private string $host, private int $porta, private string $sicurezza, private int $attesa = 15) {}

    /** Si collega e legge il saluto del server. $sicurezza: ssl (porta 993), starttls (porta 143), nessuna (solo in rete locale). */
    public function collega(): void {
        if (function_exists('cms_demo') && cms_demo()) throw new CrmImapErrore('Nella demo il collegamento a una casella di posta è spento: nel tuo sito funziona.'); // 3.16.0
        if (!preg_match('/^[A-Za-z0-9.-]{1,190}$/', $this->host)) throw new CrmImapErrore('Il nome del server di posta non è valido (per esempio: mail.esempio.it).');
        if ($this->porta < 1 || $this->porta > 65535) throw new CrmImapErrore('La porta non è valida (di solito 993).');
        $ssl = $this->sicurezza === 'ssl';
        $ctx = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $this->host, 'SNI_enabled' => true]]);
        $errno = 0; $errstr = '';
        $s = @stream_socket_client(($ssl ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->porta, $errno, $errstr, $this->attesa, STREAM_CLIENT_CONNECT, $ctx);
        if (!$s) {
            $d = trim($errstr ?: (string)(error_get_last()['message'] ?? ''));
            if ($ssl && stripos($d, 'certificate') !== false) throw new CrmImapErrore("Connessione sicura a {$this->host}:{$this->porta} non riuscita: il certificato del server non porta questo nome. Su cPanel di solito va usato il nome del server indicato in Account email, Connetti dispositivi. ($d)");
            throw new CrmImapErrore("Il server di posta {$this->host}:{$this->porta} non risponde: controlla il nome del server e la porta. ($d)");
        }
        stream_set_timeout($s, $this->attesa);
        $this->s = $s;
        $saluto = $this->riga();
        if (str_starts_with($saluto, '* BYE')) throw new CrmImapErrore('Il server di posta ha chiuso la connessione appena aperta: ' . self::pulisci(substr($saluto, 5)));
        if (!str_starts_with($saluto, '* OK') && !str_starts_with($saluto, '* PREAUTH')) throw new CrmImapErrore('Questo non sembra un server IMAP (risponde: ' . self::pulisci($saluto) . '). Controlla la porta: di solito 993.');
        if ($this->sicurezza === 'starttls') {
            $this->comando('STARTTLS');
            stream_context_set_option($s, 'ssl', 'peer_name', $this->host);
            stream_context_set_option($s, 'ssl', 'verify_peer', true);
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new CrmImapErrore('STARTTLS non riuscito: il certificato del server di posta non porta il nome "' . $this->host . '" o il server non parla TLS.');
        }
    }

    public function accedi(string $utente, string $password): void {
        if ($utente === '' || $password === '') throw new CrmImapErrore('Scrivi utente e password della casella di posta.');
        try {
            $this->comando('LOGIN', $this->stringa($utente), $this->stringa($password));
        } catch (CrmImapErrore $e) {
            throw new CrmImapErrore('Utente o password della casella non accettati: controlla di averli scritti bene (l\'utente di solito è l\'indirizzo email intero). (' . $e->getMessage() . ')');
        }
    }

    /** Apre la cartella in sola lettura (EXAMINE). Ritorna ['esistono' => n, 'uidvalidity' => n, 'uidnext' => n]. */
    public function apri(string $cartella): array {
        $nome = $cartella === '' ? 'INBOX' : $cartella;
        if (preg_match('/[\x00-\x1F\x7F]/', $nome) || strlen($nome) > 200) throw new CrmImapErrore('Il nome della cartella non è valido.');
        // I nomi con lettere accentate vanno in UTF-7 modificato (RFC 3501, 5.1.3).
        if (preg_match('/[^\x20-\x7E]/', $nome)) $nome = (string)mb_convert_encoding($nome, 'UTF7-IMAP', 'UTF-8');
        try {
            $r = $this->comando('EXAMINE', $this->stringa($nome));
        } catch (CrmImapErrore $e) {
            throw new CrmImapErrore('La cartella «' . $cartella . '» non c\'è nella casella: di solito è INBOX. (' . $e->getMessage() . ')');
        }
        $out = ['esistono' => 0, 'uidvalidity' => 0, 'uidnext' => 0];
        foreach ($r as $x) {
            if (preg_match('/^\* (\d{1,10}) EXISTS/i', $x['riga'], $m)) $out['esistono'] = (int)$m[1];
            if (preg_match('/UIDVALIDITY (\d{1,10})/i', $x['riga'], $m)) $out['uidvalidity'] = (int)$m[1];
            if (preg_match('/UIDNEXT (\d{1,10})/i', $x['riga'], $m)) $out['uidnext'] = (int)$m[1];
        }
        return $out;
    }

    /** UID SEARCH: gli UID (interi, in ordine). $criteri già scritti (solo lettere, cifre, spazi, due punti, asterisco, trattini). */
    public function cerca(string $criteri): array {
        if (!preg_match('/^[A-Za-z0-9 :*\-]{1,100}$/', $criteri)) throw new CrmImapErrore('Ricerca non valida.');
        $uid = [];
        foreach ($this->comando('UID SEARCH ' . $criteri) as $x) {
            if (!preg_match('/^\* SEARCH\b(.*)$/i', $x['riga'], $m)) continue;
            foreach (preg_split('/\s+/', trim($m[1])) as $v) if (preg_match('/^\d{1,10}$/', $v)) $uid[] = (int)$v;
        }
        $uid = array_values(array_unique($uid));
        sort($uid);
        return $uid;
    }

    /** Il messaggio grezzo (al massimo $max byte, dall'inizio), senza segnarlo come letto (BODY.PEEK). null se il server non lo dà. */
    public function messaggio(int $uid, int $max = 1048576): ?string {
        $this->letterale = max(1024, $max);
        foreach ($this->comando('UID FETCH ' . $uid . ' (UID BODY.PEEK[]<0.' . $this->letterale . '>)') as $x) {
            if (!preg_match('/^\* \d+ FETCH \(/i', $x['riga'])) continue;
            if (preg_match('/\bUID (\d+)/i', $x['riga'], $m) && (int)$m[1] !== $uid) continue;
            if ($x['dati']) return $x['dati'][0];
        }
        return null;
    }

    public function esci(): void {
        if (!$this->s) return;
        try { $this->comando('LOGOUT'); } catch (Throwable $e) {}
        @fclose($this->s);
        $this->s = null;
    }

    public function __destruct() { if ($this->s) @fclose($this->s); }

    // ------------------------------------------------------------

    /** Una stringa IMAP: fra virgolette se è ASCII semplice, altrimenti un letterale {n} (il server risponde "+" prima dei dati). */
    private function stringa(string $s): string|array {
        if (preg_match('/^[\x20-\x7E]*$/', $s) && strlen($s) < 500) return '"' . addcslashes($s, '"\\') . '"';
        return ['letterale' => $s];
    }

    /**
     * Manda un comando e legge la risposta fino alla riga con la sua etichetta. Ritorna le risposte senza etichetta:
     * [['riga' => testo, 'dati' => [letterali]]]. NO e BAD diventano CrmImapErrore.
     */
    private function comando(string|array ...$pezzi): array {
        if (!$this->s) throw new CrmImapErrore('Non collegato al server di posta.');
        $tag = 'C' . (++$this->n);
        // Un pezzo letterale (password con lettere accentate): si manda {n}, si aspetta "+", poi i byte.
        $testo = $tag;
        foreach ($pezzi as $p) {
            if (is_array($p)) {
                $this->scrivi($testo . ' {' . strlen($p['letterale']) . '}' . "\r\n");
                $r = $this->riga();
                if (!str_starts_with($r, '+')) throw new CrmImapErrore('Il server di posta non accetta il dato: ' . self::pulisci($r));
                $testo = $p['letterale'];
                continue;
            }
            $testo .= ' ' . $p;
        }
        $this->scrivi($testo . "\r\n");
        $primo = (string)(is_string($pezzi[0] ?? null) ? $pezzi[0] : '');
        $risposte = []; $totale = 0;
        while (true) {
            $riga = $this->riga();
            $totale += strlen($riga);
            $dati = [];
            // Un letterale alla fine della riga: {n} e poi n byte, poi il resto della riga.
            while (preg_match('/\{(\d{1,10})\}$/', $riga, $m)) {
                $n = (int)$m[1];
                if ($n > $this->letterale + 65536) throw new CrmImapErrore('Il server di posta manda un dato più grande di quello chiesto (' . $n . ' byte): letto fino a qui e lasciato stare.');
                $dati[] = $this->leggi($n);
                $totale += $n;
                if ($totale > CRM_IMAP_RISPOSTA_MAX) throw new CrmImapErrore('Il server di posta manda una risposta troppo grande: letto fino a qui e lasciato stare.');
                $riga = substr($riga, 0, -strlen($m[0])) . '{}' . $this->riga();
            }
            if ($totale > CRM_IMAP_RISPOSTA_MAX) throw new CrmImapErrore('Il server di posta manda una risposta troppo grande: letto fino a qui e lasciato stare.');
            if (str_starts_with($riga, $tag . ' ')) {
                $esito = substr($riga, strlen($tag) + 1);
                if (preg_match('/^OK\b/i', $esito)) return $risposte;
                throw new CrmImapErrore('il server risponde: ' . self::pulisci($esito));
            }
            if (str_starts_with($riga, '* BYE') && $primo !== 'LOGOUT') throw new CrmImapErrore('Il server di posta ha chiuso la connessione: ' . self::pulisci(substr($riga, 5)));
            if (count($risposte) > 100000) throw new CrmImapErrore('Il server di posta manda troppe righe: lasciato stare.');
            if ($riga !== '' && ($riga[0] === '*' || $riga[0] === '+')) $risposte[] = ['riga' => $riga, 'dati' => $dati];
            elseif (!preg_match('/^C\d+ /', $riga)) throw new CrmImapErrore('Il server di posta risponde in un modo che non capisco: ' . self::pulisci($riga));
        }
    }

    private function scrivi(string $s): void {
        $fatti = 0; $n = strlen($s);
        while ($fatti < $n) {
            $w = @fwrite($this->s, substr($s, $fatti));
            if ($w === false || $w === 0) throw new CrmImapErrore('La connessione con il server di posta si è interrotta.');
            $fatti += $w;
        }
    }

    /** Una riga (senza l'a capo), con un tetto alla lunghezza e al tempo. */
    private function riga(): string {
        $r = '';
        while (true) {
            $p = fgets($this->s, 65536);
            if ($p === false) {
                $m = stream_get_meta_data($this->s);
                throw new CrmImapErrore(!empty($m['timed_out']) ? 'Il server di posta non risponde più (tempo scaduto).' : 'La connessione con il server di posta si è interrotta.');
            }
            $r .= $p;
            if (strlen($r) > CRM_IMAP_RIGA_MAX) throw new CrmImapErrore('Il server di posta manda una riga troppo lunga: lasciato stare.');
            if (str_ends_with($r, "\n")) return rtrim($r, "\r\n");
        }
    }

    /** Esattamente $n byte. */
    private function leggi(int $n): string {
        $out = '';
        while (strlen($out) < $n) {
            $p = fread($this->s, min(65536, $n - strlen($out)));
            if ($p === false || $p === '') {
                $m = stream_get_meta_data($this->s);
                if (!empty($m['timed_out'])) throw new CrmImapErrore('Il server di posta non risponde più (tempo scaduto).');
                if (feof($this->s)) throw new CrmImapErrore('La connessione con il server di posta si è interrotta a metà di un messaggio.');
            }
            $out .= (string)$p;
        }
        return $out;
    }

    /** Un testo del server da mostrare: senza controlli, corto. */
    public static function pulisci(string $s): string {
        $s = preg_replace('/[^\x20-\x7E]/', '?', $s) ?? '';
        return mb_substr(trim($s), 0, 200);
    }
}
