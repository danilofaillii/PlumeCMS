<?php
/**
 * 3.1.0 (velocità rifinita): il punto d'ingresso del pacchetto. Manuale tecnico, capitolo "Velocità rifinita".
 *
 *  - velocita_nel_html(): chiamata da sito_html() (sito/index.php) sull'HTML finito, dopo le foto e dopo "Fogli leggeri".
 *    Prima foto con loading="eager", segni data-pl-sz tolti, foto dei temi in WebP, fogli uniti, icona per iPhone,
 *    anteprima per i social a 1200x630. Ogni passo, se qualcosa va storto, lascia la pagina com'era.
 *  - velocita_giro(): dal cron frequente (cron_newsletter) e dal giro quotidiano (giro_esegui). Il .htaccess con il rimando
 *    unico, e "Converti le foto vecchie" a giri (acceso da solo una volta dopo l'aggiornamento alla 3.1.0).
 */

foreach (['velocita-foto.php', 'velocita-css.php', 'velocita-icona.php', 'velocita-indirizzo.php'] as $velFile) {
    if (is_file(__DIR__ . '/' . $velFile)) require_once __DIR__ . '/' . $velFile;
}
unset($velFile);

/** L'HTML finito della pagina del sito con i passi della velocità rifinita (vedi in testa). */
function velocita_nel_html(string $html): string {
    try {
        if (function_exists('vel_prima_eager')) $html = vel_prima_eager($html);
        if (function_exists('vel_togli_segni')) $html = vel_togli_segni($html);
        if (function_exists('vel_temi_webp_nel_html') && function_exists('foto_browser_webp') && foto_browser_webp()
            && function_exists('foto_impostazioni') && foto_impostazioni()['attivo']) $html = vel_temi_webp_nel_html($html);
        if (function_exists('vel_css_unisci')) $html = vel_css_unisci($html);
        if (function_exists('vel_icona_nel_html')) $html = vel_icona_nel_html($html);
        if (function_exists('vel_og_nel_html')) $html = vel_og_nel_html($html);
    } catch (Throwable $e) {
        error_log('velocità: ' . $e->getMessage());
    }
    return $html;
}

/** Il passo del cron e del giro quotidiano. Ritorna le righe per il registro (vuoto: niente da dire). */
function velocita_giro(float $secondi = 6.0): array {
    $righe = [];
    foreach (['foto.php', 'foto-misure.php'] as $f) if (is_file(__DIR__ . '/' . $f)) require_once __DIR__ . '/' . $f;
    try {
        if (function_exists('vel_indirizzo_aggiorna')) {
            $r = vel_indirizzo_aggiorna();
            if ($r === 'scritto') $righe[] = 'Indirizzo unico: .htaccess aggiornato con il rimando in un salto solo';
        }
    } catch (Throwable $e) { $righe[] = 'ERRORE indirizzo unico: ' . $e->getMessage(); }
    try {
        if (function_exists('vel_converti_avvia')) {
            if (get_setting('vel310_auto', '') === '') {
                save_setting('vel310_auto', (string)time());
                $st = vel_converti_stato();
                if ($st['da_fare'] > 0 && $st['webp']) { vel_converti_avvia(); $righe[] = 'Foto vecchie: conversione avviata da sola (' . $st['da_fare'] . ' da preparare)'; }
            }
            $g = vel_converti_giro($secondi);
            if ($g['fatte'] || $g['errori']) $righe[] = 'Foto vecchie: ' . $g['fatte'] . ' preparate' . ($g['errori'] ? ', ' . $g['errori'] . ' non riuscite' : '') . ($g['finito'] ? ', finito' : ', ne restano ' . $g['restano']);
        }
    } catch (Throwable $e) { $righe[] = 'ERRORE foto vecchie: ' . $e->getMessage(); }
    return $righe;
}
