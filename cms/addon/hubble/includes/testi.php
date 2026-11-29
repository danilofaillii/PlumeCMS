<?php
/**
 * Hubble, la console: le bozze dell'informativa sui dati e delle condizioni d'uso.
 * BOZZE da far rivedere a un legale prima di aprire la console al pubblico: lo dice anche il riquadro in cima a ogni pagina.
 * Il titolare e i recapiti si leggono dalle impostazioni del sito (nome del sito, email per gli avvisi).
 */

function hc_titolare(): string {
    return hc_testo((string)cms_impostazione('sito_nome', CMS_NOME), 120);
}

function hc_bozza_avviso(): string {
    return '<p class="hc-avviso" role="note"><span class="hc-segno" aria-hidden="true">!</span> Bozza da far rivedere a un legale prima di aprire la console al pubblico. Non è un testo definitivo.</p>';
}

function hc_testo_informativa(): string {
    $t = h(hc_titolare());
    $email = h((string)(function_exists('posta_notifica_email') ? posta_notifica_email() : ''));
    return hc_bozza_avviso()
        . '<h2>Chi tratta i dati</h2><p>La console Hubble è gestita da ' . $t . '. Per i dati dei tecnici e dei clienti che si registrano, ' . $t . ' è titolare del trattamento.'
        . ' Per i dati tecnici dei siti collegati, ' . $t . ' li tratta per conto del tecnico che collega il sito (responsabile del trattamento), che a sua volta lo fa per conto del proprietario del sito.</p>'
        . '<h2>Quali dati</h2><ul>'
        . '<li><b>Dell\'account</b>: nome, email, password (salvata solo come impronta), la chiave del secondo fattore (cifrata), data dell\'ultimo accesso e indirizzo IP della registrazione.</li>'
        . '<li><b>Dei siti collegati</b>: solo dati tecnici, mandati dal sito stesso una volta al giorno: indirizzo e nome del sito, versione di plumeCMS e di PHP, esito degli aggiornamenti, numeri della sicurezza (accessi sbagliati, amministratori, file del CMS diversi da quelli ufficiali), numeri delle visite e dei motori di ricerca, indirizzi delle pagine più viste e di quelle non trovate.</li>'
        . '<li><b>Dei controlli</b>: se la home del sito risponde, in quanto tempo, e la scadenza del certificato HTTPS.</li></ul>'
        . '<p>Il sito non manda mai dati dei suoi visitatori, iscritti o clienti: niente nomi, email, indirizzi IP o messaggi.</p>'
        . '<h2>Perché</h2><p>Per dare al tecnico il quadro dei siti che segue, avvisarlo per email quando qualcosa non va e permettergli di chiedere al sito di aggiornarsi o di mandare il rapporto. Base giuridica: il contratto (le condizioni d\'uso) e, per i siti, l\'incarico che il proprietario dà al tecnico, confermato quando incolla il codice di collegamento nel suo pannello.</p>'
        . '<h2>Per quanto tempo</h2><ul><li>I rapporti dei siti: ' . HC_GIORNI_STORICO . ' giorni, poi si cancellano da soli.</li>'
        . '<li>Tutti i dati di un sito si cancellano quando il sito viene scollegato, dalla console o dal suo pannello.</li>'
        . '<li>L\'account e i suoi siti si cancellano quando lo chiedi da Account, Cancella il mio account. Le registrazioni mai confermate si cancellano dopo sette giorni.</li></ul>'
        . '<h2>A chi</h2><p>A nessuno, tranne il fornitore dell\'hosting della console e il servizio che spedisce le email, che trattano i dati per conto di ' . $t . '. I dati non si vendono e non si usano per pubblicità.</p>'
        . '<h2>I tuoi diritti</h2><p>Puoi chiedere di vedere, correggere o cancellare i tuoi dati, limitarne il trattamento, opporti e riceverne una copia, e puoi rivolgerti al Garante per la protezione dei dati personali.'
        . ($email !== '' ? ' Per scrivere al titolare: <a href="mailto:' . $email . '">' . $email . '</a>.' : '') . '</p>';
}

function hc_testo_condizioni(): string {
    $t = h(hc_titolare());
    return hc_bozza_avviso()
        . '<h2>Il servizio</h2><p>Hubble è una console per tecnici che seguono siti fatti con plumeCMS: mostra lo stato dei siti collegati e permette di chiedere a un sito di aggiornarsi all\'ultima versione ufficiale o di mandare il rapporto. Non manda mai codice ai siti e non fa altre azioni a distanza.</p>'
        . '<h2>Gratis fino a ' . HC_SITI_GRATIS . ' siti</h2><p>Ogni account da tecnico collega fino a ' . HC_SITI_GRATIS . ' siti senza costi. Oggi non ci sono piani a pagamento; se arriveranno, nessun costo partirà senza la tua scelta esplicita.</p>'
        . '<h2>Il tuo impegno</h2><ul><li>Colleghi solo siti che gestisci con l\'accordo del proprietario: il codice lo incolla nel pannello chi ne ha l\'accesso.</li>'
        . '<li>Custodisci password, codici di recupero e telefono del secondo fattore.</li>'
        . '<li>Inviti come clienti solo persone che hanno diritto di vedere lo stato di quel sito.</li></ul>'
        . '<h2>Responsabilità</h2><p>' . $t . ' fa il possibile perché la console funzioni e i controlli siano giusti, ma non garantisce che ogni problema di un sito venga visto o segnalato in tempo. L\'aggiornamento lo esegue il sito, con la copia di sicurezza e il ritorno indietro automatico; la responsabilità dei siti resta di chi li gestisce.</p>'
        . '<h2>Sospensione e cancellazione</h2><p>Un account usato contro queste condizioni può essere sospeso. Puoi cancellare il tuo account quando vuoi da Account, Cancella il mio account: i tuoi siti vengono scollegati e i loro dati cancellati.</p>'
        . '<h2>Modifiche</h2><p>Se le condizioni cambiano lo diciamo per email ai tecnici registrati prima che valgano.</p>';
}
