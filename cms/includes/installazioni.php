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
 */

const INSTALLAZIONI_NUOVE_GIORNO = 2000;

function installazioni_installa(): void {
    static $fatto = false;
    if ($fatto) return;
    db()->exec('CREATE TABLE IF NOT EXISTS ' . tbl('installazioni') . " (
        `id` CHAR(32) NOT NULL,
        `versione` VARCHAR(20) NOT NULL DEFAULT '',
        `php` VARCHAR(10) NOT NULL DEFAULT '',
        `primo` DATETIME NOT NULL,
        `ultimo` DATETIME NOT NULL,
        PRIMARY KEY (`id`),
        KEY `ultimo` (`ultimo`),
        KEY `primo` (`primo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $fatto = true;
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
            db()->prepare("UPDATE $t SET versione = ?, php = ?, ultimo = NOW() WHERE id = ?")->execute([$v['cms'], $v['php'], $v['i']]);
            return true;
        }
        $nuove = (int)db()->query("SELECT COUNT(*) FROM $t WHERE primo >= CURDATE()")->fetchColumn();
        if ($nuove >= INSTALLAZIONI_NUOVE_GIORNO) return false;
        db()->prepare("INSERT INTO $t (id, versione, php, primo, ultimo) VALUES (?, ?, ?, NOW(), NOW())
            ON DUPLICATE KEY UPDATE versione = ?, php = ?, ultimo = NOW()")->execute([$v['i'], $v['cms'], $v['php'], $v['cms'], $v['php']]);
        return true;
    } catch (Throwable $e) {
        error_log('installazioni: ' . $e->getMessage());
        return false;
    }
}

/** I numeri per il pannello, o null se la tabella non c'è o è vuota (allora il riquadro non si mostra). */
function installazioni_numeri(): ?array {
    try {
        $t = tbl('installazioni');
        $esiste = db()->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?');
        $esiste->execute([trim($t, '`')]);
        if (!$esiste->fetchColumn()) return null;
        $tot = (int)db()->query("SELECT COUNT(*) FROM $t")->fetchColumn();
        if ($tot === 0) return null;
        $attive = (int)db()->query("SELECT COUNT(*) FROM $t WHERE ultimo >= (NOW() - INTERVAL 30 DAY)")->fetchColumn();
        $per = function (string $col) use ($t): array {
            $r = db()->query("SELECT `$col` AS v, COUNT(*) AS n FROM $t WHERE ultimo >= (NOW() - INTERVAL 30 DAY) GROUP BY `$col`")->fetchAll();
            $out = [];
            foreach ($r as $x) $out[(string)$x['v'] === '' ? 'non detta' : (string)$x['v']] = (int)$x['n'];
            // la più nuova in cima, "non detta" in fondo
            uksort($out, fn($a, $b) => $a === 'non detta' ? 1 : ($b === 'non detta' ? -1 : version_compare((string)$b, (string)$a)));
            return $out;
        };
        return ['totale' => $tot, 'attive' => $attive, 'versioni' => $per('versione'), 'php' => $per('php')];
    } catch (Throwable $e) {
        error_log('installazioni, numeri: ' . $e->getMessage());
        return null;
    }
}
