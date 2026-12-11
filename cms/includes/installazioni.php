<?php
/**
 * 2.42.0: il conteggio anonimo delle installazioni di plumeCMS (decisione di Danilo: sempre, senza consenso e senza
 * interruttore, ma davvero anonimo). Vale solo sul sito ufficiale, che è un plumeCMS come gli altri.
 *
 * Ogni sito, una volta al giorno, chiede al sito ufficiale l'ultima versione (includes/versione-nuova.php) e aggiunge tre
 * valori: i (32 esadecimali casuali nati sul sito al primo uso, impostazione installazione_id), cms (la sua versione) e
 * php (maggiore e minore, per esempio 8.4). api/versione.php li passa qui, solo se il sito offre davvero la serie chiesta
 * (cioè è un sito che distribuisce plumeCMS): una riga per installazione nella tabella <prefisso>installazioni, con la
 * prima e l'ultima volta. Mai l'IP, mai l'indirizzo del sito, mai altro. Valori validati e corti.
 *
 * Contro chi riempie la tabella con numeri inventati: al massimo INSTALLAZIONI_NUOVE_GIORNO righe nuove al giorno (le
 * installazioni già note si aggiornano sempre).
 *
 * Il pannello del sito ufficiale (Download, admin/scaricabili.php) mostra il riquadro "Installazioni di plumeCMS" con
 * installazioni_numeri(), solo all'amministratore e solo se la tabella ha righe.
 *
 * 3.8.0 (decisione di Danilo: il numero di prima era troppo alto): si conta meglio.
 * - giorni e ultimo_giorno: in quanti giorni diversi il sito si è fatto vivo. Un sito visto un giorno solo (una prova, un sito
 *   rifatto, un'installazione abbandonata) non conta fra quelli online: va in "visti una volta sola".
 * - "online" = si è fatto vivo negli ultimi 7 giorni ed è stato visto in almeno due giorni diversi.
 * - i siti di prova e quelli in locale (localhost, 127.x, .local, .test, reti private) non mandano più il conteggio
 *   (versione_conteggio_ammesso() in includes/versione-nuova.php).
 * - la tabella si azzera una volta sola dopo l'aggiornamento (impostazione installazioni_azzerate con la data).
 * - storico per giorno in <prefisso>installazioni_storico, per l'andamento nel riquadro della dashboard.
 */

const INSTALLAZIONI_NUOVE_GIORNO = 2000;
const INSTALLAZIONI_ONLINE_GIORNI = 7;

function installazioni_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('installazioni') . " (
        `id` CHAR(32) NOT NULL,
        `versione` VARCHAR(20) NOT NULL DEFAULT '',
        `php` VARCHAR(10) NOT NULL DEFAULT '',
        `primo` DATETIME NOT NULL,
        `ultimo` DATETIME NOT NULL,
        `giorni` INT UNSIGNED NOT NULL DEFAULT 1,
        `ultimo_giorno` DATE NULL,
        PRIMARY KEY (`id`),
        KEY `ultimo` (`ultimo`),
        KEY `primo` (`primo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    // 3.8.0: le due colonne nuove anche sulle tabelle nate prima
    $col = db()->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');
    $nome = trim(tbl('installazioni'), '`');
    $col->execute([$nome, 'giorni']);
    if (!$col->fetchColumn()) db()->exec('ALTER TABLE ' . tbl('installazioni') . ' ADD COLUMN `giorni` INT UNSIGNED NOT NULL DEFAULT 1, ADD COLUMN `ultimo_giorno` DATE NULL');
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('installazioni_storico') . " (
        `giorno` DATE NOT NULL,
        `online` INT UNSIGNED NOT NULL DEFAULT 0,
        `attive` INT UNSIGNED NOT NULL DEFAULT 0,
        `una_volta` INT UNSIGNED NOT NULL DEFAULT 0,
        `totale` INT UNSIGNED NOT NULL DEFAULT 0,
        PRIMARY KEY (`giorno`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    installazioni_azzera_una_volta();
    $fatto = true;
}

/** 3.8.0: azzera il conteggio una volta sola (decisione di Danilo): dentro c'erano i siti di prova e quelli visti un giorno. */
function installazioni_azzera_una_volta(): void {
    if ((string)get_setting('installazioni_azzerate', '') !== '') return;
    db()->exec('TRUNCATE TABLE ' . tbl('installazioni'));
    db()->exec('TRUNCATE TABLE ' . tbl('installazioni_storico'));
    save_setting('installazioni_azzerate', date('Y-m-d H:i:s'));
}

/** 3.8.0: i quattro numeri di oggi. */
function installazioni_conti(): array {
    $t = tbl('installazioni');
    $o = INSTALLAZIONI_ONLINE_GIORNI;
    $r = db()->query("SELECT
        COALESCE(SUM(ultimo >= (NOW() - INTERVAL $o DAY) AND giorni >= 2), 0) AS online,
        COALESCE(SUM(ultimo >= (NOW() - INTERVAL 30 DAY) AND giorni >= 2), 0) AS attive,
        COALESCE(SUM(ultimo >= (NOW() - INTERVAL 30 DAY) AND giorni < 2), 0) AS una_volta,
        COUNT(*) AS totale FROM $t")->fetch();
    return ['online' => (int)$r['online'], 'attive' => (int)$r['attive'], 'una_volta' => (int)$r['una_volta'], 'totale' => (int)$r['totale']];
}

/** 3.8.0: la riga di oggi dello storico (scritta di nuovo a ogni chiamata: resta l'ultima fotografia del giorno). */
function installazioni_storico_oggi(?array $c = null): void {
    $c = $c ?? installazioni_conti();
    db()->prepare('INSERT INTO ' . tbl('installazioni_storico') . ' (giorno, online, attive, una_volta, totale) VALUES (CURDATE(), ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE online = VALUES(online), attive = VALUES(attive), una_volta = VALUES(una_volta), totale = VALUES(totale)')
        ->execute([$c['online'], $c['attive'], $c['una_volta'], $c['totale']]);
}

/** I valori della richiesta, controllati: ['i' => ..., 'cms' => ..., 'php' => ...] oppure null se il numero non va. */
function installazioni_valori(array $q): ?array {
    $i = $q['i'] ?? null;
    if (!is_string($i) || !preg_match('/^[0-9a-f]{32}$/D', $i)) return null;
    $cms = $q['cms'] ?? '';
    $php = $q['php'] ?? '';
    $cms = is_string($cms) && strlen($cms) <= 20 && preg_match('/^\d{1,4}(\.\d{1,4}){1,3}$/D', $cms) ? $cms : '';
    $php = is_string($php) && preg_match('/^\d{1,2}\.\d{1,2}$/D', $php) ? $php : '';
    return ['i' => $i, 'cms' => $cms, 'php' => $php];
}

/** Registra (o aggiorna) un'installazione. Non lancia mai eccezioni: un errore va nel log e la risposta resta quella di sempre. */
function installazioni_registra(array $q): bool {
    try {
        $v = installazioni_valori($q);
        if (!$v) return false;
        installazioni_installa();
        $t = tbl('installazioni');
        $c = db()->prepare("SELECT 1 FROM $t WHERE id = ?");
        $c->execute([$v['i']]);
        if ($c->fetchColumn()) {
            // 3.8.0: un giorno in più solo se l'ultima volta era un altro giorno
            db()->prepare("UPDATE $t SET versione = ?, php = ?, ultimo = NOW(),
                giorni = giorni + IF(ultimo_giorno IS NULL OR ultimo_giorno < CURDATE(), 1, 0), ultimo_giorno = CURDATE() WHERE id = ?")
                ->execute([$v['cms'], $v['php'], $v['i']]);
            installazioni_storico_se_manca();
            return true;
        }
        $nuove = (int)db()->query("SELECT COUNT(*) FROM $t WHERE primo >= CURDATE()")->fetchColumn();
        if ($nuove >= INSTALLAZIONI_NUOVE_GIORNO) return false;
        db()->prepare("INSERT INTO $t (id, versione, php, primo, ultimo, giorni, ultimo_giorno) VALUES (?, ?, ?, NOW(), NOW(), 1, CURDATE())
            ON DUPLICATE KEY UPDATE versione = ?, php = ?, ultimo = NOW()")->execute([$v['i'], $v['cms'], $v['php'], $v['cms'], $v['php']]);
        installazioni_storico_se_manca();
        return true;
    } catch (Throwable $e) {
        error_log('installazioni: ' . $e->getMessage());
        return false;
    }
}

/** 3.8.0: la prima richiesta del giorno scrive la riga di oggi dello storico (una lettura sola nelle altre). */
function installazioni_storico_se_manca(): void {
    $c = db()->query('SELECT 1 FROM ' . tbl('installazioni_storico') . ' WHERE giorno = CURDATE()');
    if (!$c->fetchColumn()) installazioni_storico_oggi();
}

/** I numeri per il pannello, o null se la tabella non c'è o è vuota (allora il riquadro non si mostra). */
function installazioni_numeri(): ?array {
    try {
        $t = tbl('installazioni');
        $esiste = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $esiste->execute([trim($t, '`')]);
        if (!$esiste->fetchColumn()) return null;
        installazioni_installa();
        $tot = (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        if ($tot === 0) return null;
        $c = installazioni_conti();
        installazioni_storico_oggi($c);
        $o = INSTALLAZIONI_ONLINE_GIORNI;
        // versioni e PHP dei siti online (visti almeno due giorni, vivi negli ultimi 7)
        $per = function (string $col) use ($t, $o): array {
            $r = db()->query("SELECT `$col` AS v, COUNT(*) AS n FROM $t WHERE ultimo >= (NOW() - INTERVAL $o DAY) AND giorni >= 2 GROUP BY `$col`")->fetchAll();
            $out = [];
            foreach ($r as $x) $out[(string)$x['v'] === '' ? 'non detta' : (string)$x['v']] = (int)$x['n'];
            // la più nuova in cima, "non detta" in fondo
            uksort($out, fn($a, $b) => $a === 'non detta' ? 1 : ($b === 'non detta' ? -1 : version_compare((string)$b, (string)$a)));
            return $out;
        };
        $nuove = (int)db()->query("SELECT COUNT(*) FROM $t WHERE primo >= (NOW() - INTERVAL 7 DAY) AND giorni >= 2")->fetchColumn();
        $storico = db()->query('SELECT giorno, online FROM ' . tbl('installazioni_storico') . ' WHERE giorno >= (CURDATE() - INTERVAL 29 DAY) ORDER BY giorno')->fetchAll();
        return $c + ['nuove' => $nuove, 'versioni' => $per('versione'), 'php' => $per('php'),
            'storico' => array_map(fn($x) => ['giorno' => (string)$x['giorno'], 'online' => (int)$x['online']], $storico),
            'dal' => (string)get_setting('installazioni_azzerate', '')];
    } catch (Throwable $e) {
        error_log('installazioni, numeri: ' . $e->getMessage());
        return null;
    }
}
