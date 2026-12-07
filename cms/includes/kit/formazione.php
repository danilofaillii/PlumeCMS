<?php
/**
 * Kit di partenza "Formazione" (2.57.0): il sito di chi forma (formatore, trainer, coach, docente, ente di formazione).
 * Percorsi con durata e prezzo, il calendario delle prossime date, le testimonianze, un test di partenza, i contatti.
 * Solo dati: la forma e spiegata in includes/kit-partenza.php.
 *
 * Usa solo widget del nucleo: gli addon (Eventi con iscrizione, Corsi online, Test, Prenotazioni, Recensioni) restano
 * spenti come negli altri kit. Il calendario e il widget Eventi scritto a mano (le date si tolgono da sole quando passano),
 * le testimonianze il widget Recensioni scritte a mano (senza dati per Google).
 * "Fai il test" e una pagina sempre presente: senza l'addon Test e un piccolo test da fare da soli (cinque domande con la
 * risposta che apre) e il pulsante porta ai Contatti; chi accende l'addon Test mette al posto delle domande un Riquadro in
 * evidenza verso il suo test (lo dice il manuale generale, capitolo 2).
 * Le date d'esempio partono dal giorno dell'installazione: sono sempre nel futuro quando il sito nasce.
 */
$giorno = fn(int $n) => date('Y-m-d', strtotime('+' . $n . ' days'));
return [
    'nome' => 'Formazione',
    'descrizione' => 'Per chi forma: percorsi e corsi con durata e prezzo, il calendario delle prossime date, le testimonianze, un test di partenza, i contatti.',
    'ordine' => 45,
    'form' => ['titolo' => 'Scrivimi', 'intro' => 'Raccontami chi sei e cosa vuoi imparare: ti rispondo entro un giorno lavorativo.'],
    'home' => [
        ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 40]], 'widget' => [
            ['hero', ['disposizione' => 'classica', 'occhiello' => 'Corsi in aula e online', 'titolo' => 'Impari oggi, *lo usi domani.*',
                'testo' => '{descrizione}',
                'pulsanti' => [['testo' => 'Guarda i percorsi', 'link' => '/percorsi/', 'stile' => 'viola'], ['testo' => 'Fai il test di partenza', 'link' => '/fai-il-test/', 'stile' => 'filo']],
                'immagine' => '{immagine:3}', 'foto_trattamento' => 'velo', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['imp' => ['sfondo' => 'vetro', 'spazio_sopra' => ['d' => 48], 'spazio_sotto' => ['d' => 48]], 'widget' => [
            ['numeri', ['voci' => [['valore' => '12', 'etichetta' => 'anni in aula'], ['valore' => '1.200', 'etichetta' => 'persone formate'], ['valore' => '12', 'etichetta' => 'posti al massimo per corso'], ['valore' => '24 h', 'etichetta' => 'per una risposta']],
                'colonne' => ['d' => 4, 't' => 2, 'm' => 2], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['widget' => [
            ['titolo', ['occhiello' => 'Percorsi', 'testo' => 'Tre modi per *imparare con me*', 'livello' => 'h2', 'sottotitolo' => 'Scrivi qui, in una frase, a chi si rivolgono i tuoi corsi e cosa sapranno fare alla fine.', 'margine_sotto' => ['d' => 28]]],
            ['schede', ['voci' => [
                ['titolo' => 'Il corso base', 'testo' => 'Sei incontri in piccolo gruppo, in aula o online. Per chi parte da zero.', 'link' => '/percorsi/', 'invito' => 'Vedi il programma', 'evidenza' => true],
                ['titolo' => 'Il corso avanzato', 'testo' => 'Otto incontri con esercizi sui casi veri di chi partecipa.', 'link' => '/percorsi/', 'invito' => 'Vedi il programma', 'evidenza' => false],
                ['titolo' => 'Per le aziende', 'testo' => 'Un percorso su misura per la tua squadra, nella tua sede.', 'link' => '/contatti/', 'invito' => 'Chiedi un preventivo', 'evidenza' => false],
            ], 'colonne' => ['d' => 3, 't' => 2, 'm' => 1], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['widget' => [
            ['titolo', ['occhiello' => 'Calendario', 'testo' => 'Le prossime date', 'livello' => 'h2', 'margine_sotto' => ['d' => 24]]],
            ['eventi', ['voci' => [
                ['data' => $giorno(14), 'ora' => '18:30', 'titolo' => 'Il corso base, prima lezione', 'luogo' => 'In aula e online', 'testo' => 'Sei incontri il martedì sera. Restano pochi posti.', 'prezzo' => '', 'immagine' => '', 'link' => '/contatti/'],
                ['data' => $giorno(28), 'ora' => '09:30', 'titolo' => 'Giornata intensiva', 'luogo' => 'In aula', 'testo' => 'Una giornata intera di esercizi, con il pranzo insieme.', 'prezzo' => '', 'immagine' => '', 'link' => '/contatti/'],
                ['data' => $giorno(45), 'ora' => '18:00', 'titolo' => 'Incontro di presentazione gratuito', 'luogo' => 'Online', 'testo' => 'Un\'ora per conoscerci e capire quale percorso fa per te.', 'prezzo' => 'Gratis', 'immagine' => '', 'link' => '/contatti/'],
            ], 'quanti' => 3, 'link_testo' => 'Iscriviti', 'margine_sotto' => ['d' => 20]]],
            ['pulsanti', ['voci' => [['testo' => 'Tutto il calendario', 'link' => '/calendario/', 'stile' => 'filo']], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['pronta' => 'testimonianze-tre'],
        ['imp' => ['sfondo' => 'gradiente', 'spazio_sopra' => ['d' => 64], 'spazio_sotto' => ['d' => 64]], 'widget' => [
            ['titolo', ['testo' => 'Non sai da quale corso partire?', 'livello' => 'h2', 'sottotitolo' => 'Fai il test di partenza, oppure scrivimi: in una risposta ti dico quale percorso fa per te.', 'allineamento' => ['d' => 'center'], 'margine_sotto' => ['d' => 28],
                'css_personalizzato' => 'selector .sez-intro{margin-left:auto;margin-right:auto}']],
            ['pulsanti', ['voci' => [['testo' => 'Scrivimi', 'link' => '/contatti/', 'stile' => 'viola', 'nuova' => false], ['testo' => 'Fai il test', 'link' => '/fai-il-test/', 'stile' => 'filo', 'nuova' => false]], 'allineamento' => ['d' => 'center'], 'margine_sotto' => ['d' => 0]]],
        ]],
    ],
    'pagine' => [
        ['titolo' => 'Chi sono', 'slug' => 'chi-sono', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Chi sono', 'titolo' => 'Piacere, sono {sito}', 'testo' => 'Una riga su chi sei e da quanto insegni.',
                    'pulsanti' => [['testo' => 'Scrivimi', 'link' => '/contatti/', 'stile' => 'viola']], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['imp' => ['larghezza' => 'stretta'], 'widget' => [
                ['presentazione', ['immagine' => '{immagine:3}', 'foto_trattamento' => 'velo', 'occhiello' => 'La mia storia', 'titolo' => 'Perché *insegno*',
                    'testo' => "Racconta in tre o quattro frasi come sei arrivato a fare formazione e cosa facevi prima.\nPoi di' cosa rende diverse le tue lezioni: un metodo, gli esercizi, il modo di stare in aula.",
                    'voci' => [['etichetta' => 'Insegno dal', 'valore' => 'l\'anno in cui hai cominciato'], ['etichetta' => 'Dove', 'valore' => 'la tua città, o online'], ['etichetta' => 'Per chi', 'valore' => 'le persone che formi']], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['pronta' => 'chi-valori'],
            ['pronta' => 'invito-lato'],
        ]],
        ['titolo' => 'Percorsi', 'slug' => 'percorsi', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Percorsi', 'titolo' => 'Cosa puoi imparare, e in quanto tempo', 'testo' => 'Ogni percorso dice prima quante ore dura, come si svolge e cosa saprai fare alla fine.',
                    'pulsanti' => [['testo' => 'Le prossime date', 'link' => '/calendario/', 'stile' => 'viola']], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['imp' => ['spazio_sotto' => ['d' => 0, 'm' => 0]], 'widget' => [
                ['titolo', ['occhiello' => 'I percorsi', 'testo' => 'Scegli il percorso *che ti serve*', 'livello' => 'h2', 'sottotitolo' => 'Il prezzo è per tutto il corso: lezioni, materiali ed esercizi. Scrivi qui cosa è sempre compreso.', 'allineamento' => ['d' => 'center'], 'margine_sotto' => ['d' => 44],
                    'css_personalizzato' => 'selector .sez-intro{margin-left:auto;margin-right:auto}']],
            ]],
            ['imp' => ['spazio_sopra' => ['d' => 0, 'm' => 0], 'allineamento_verticale' => 'center'], 'colonne' => [
                [['tabella_prezzi', ['titolo' => 'Corso base', 'sottotitolo' => 'Sei incontri, per partire', 'prezzo' => '290', 'valuta' => '€', 'periodo' => '/ corso', 'voci' => [['testo' => '12 ore in piccolo gruppo', 'icona' => 'spunta'], ['testo' => 'Dispense ed esercizi', 'icona' => 'spunta'], ['testo' => 'Attestato di partecipazione', 'icona' => 'spunta']], 'pulsante_testo' => 'Chiedi la prossima data', 'link' => ['url' => '/contatti/', 'nuova' => false], 'margine_sotto' => ['d' => 0]]]],
                [['tabella_prezzi', ['titolo' => 'Corso avanzato', 'sottotitolo' => 'Otto incontri sui casi veri', 'prezzo' => '450', 'valuta' => '€', 'periodo' => '/ corso', 'voci' => [['testo' => '16 ore in piccolo gruppo', 'icona' => 'spunta'], ['testo' => 'Esercizi sui tuoi esempi', 'icona' => 'spunta'], ['testo' => 'Un colloquio individuale', 'icona' => 'spunta'], ['testo' => 'Attestato di partecipazione', 'icona' => 'spunta']], 'pulsante_testo' => 'Chiedi la prossima data', 'link' => ['url' => '/contatti/', 'nuova' => false], 'nastro' => 'Il più scelto', 'evidenza' => true, 'margine_sotto' => ['d' => 0]]]],
                [['tabella_prezzi', ['titolo' => 'Per le aziende', 'sottotitolo' => 'Su misura per la squadra', 'prezzo' => 'Su preventivo', 'valuta' => '', 'periodo' => '', 'voci' => [['testo' => 'Analisi dei bisogni', 'icona' => 'spunta'], ['testo' => 'In azienda, in aula o online', 'icona' => 'spunta'], ['testo' => 'Rapporto finale per il personale', 'icona' => 'spunta']], 'pulsante_testo' => 'Parliamone', 'link' => ['url' => '/contatti/', 'nuova' => false], 'margine_sotto' => ['d' => 0]]]],
            ]],
            ['pronta' => 'servizi-passi'],
            ['pronta' => 'faq-due-colonne'],
        ]],
        ['titolo' => 'Calendario', 'slug' => 'calendario', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Calendario', 'titolo' => 'Le prossime date', 'testo' => 'Corsi, giornate e incontri gratuiti. Le date passate spariscono da sole.',
                    'pulsanti' => [], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['imp' => ['larghezza' => 'stretta'], 'widget' => [
                ['eventi', ['voci' => [
                    ['data' => $giorno(14), 'ora' => '18:30', 'titolo' => 'Il corso base, prima lezione', 'luogo' => 'In aula e online', 'testo' => 'Sei incontri il martedì sera, dalle 18:30 alle 20:30. Al massimo dodici persone.', 'prezzo' => '', 'immagine' => '', 'link' => '/contatti/'],
                    ['data' => $giorno(28), 'ora' => '09:30', 'titolo' => 'Giornata intensiva', 'luogo' => 'In aula', 'testo' => 'Dalle 9:30 alle 17:30, con il pranzo insieme. Si lavora sugli esempi portati da chi partecipa.', 'prezzo' => '', 'immagine' => '', 'link' => '/contatti/'],
                    ['data' => $giorno(45), 'ora' => '18:00', 'titolo' => 'Incontro di presentazione gratuito', 'luogo' => 'Online', 'testo' => 'Un\'ora per conoscerci, vedere come lavoro e capire quale percorso fa per te.', 'prezzo' => 'Gratis', 'immagine' => '', 'link' => '/contatti/'],
                    ['data' => $giorno(60), 'ora' => '18:30', 'titolo' => 'Il corso avanzato, prima lezione', 'luogo' => 'Online', 'testo' => 'Otto incontri il giovedì sera. Per chi ha già fatto il corso base o ha un\'esperienza simile.', 'prezzo' => '', 'immagine' => '', 'link' => '/contatti/'],
                ], 'quanti' => 0, 'link_testo' => 'Iscriviti', 'vuoto' => 'Le prossime date stanno per uscire. Scrivimi e ti avviso appena ci sono.', 'margine_sotto' => ['d' => 0]]],
            ]],
            ['pronta' => 'invito-lato'],
        ]],
        ['titolo' => 'Testimonianze', 'slug' => 'testimonianze', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Testimonianze', 'titolo' => 'Cosa dice chi ha fatto i corsi', 'testo' => 'Le parole di chi ha già imparato con me. Sostituisci questi esempi con le frasi vere dei tuoi corsisti, con il loro permesso.',
                    'pulsanti' => [], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['widget' => [
                ['recensioni', ['mostra_riepilogo' => false, 'fonte' => '', 'voci' => [
                    ['testo' => 'Finalmente qualcuno che spiega con calma. Il lunedì dopo usavo già quello che avevo imparato.', 'nome' => 'Giulia, corso base', 'stelle' => 5, 'quando' => ''],
                    ['testo' => 'Esercizi veri, sui nostri casi. La squadra ne parla ancora adesso.', 'nome' => 'Marco, responsabile di reparto', 'stelle' => 5, 'quando' => ''],
                    ['testo' => 'Pochi alla volta, e si vede: ognuno ha avuto le sue risposte.', 'nome' => 'Sara, corso avanzato', 'stelle' => 5, 'quando' => ''],
                    ['testo' => 'Ero scettico sull\'online. Mi sono ricreduto alla seconda lezione.', 'nome' => 'Luca, giornata intensiva', 'stelle' => 5, 'quando' => ''],
                ], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['pronta' => 'testimonianze-una'],
            ['pronta' => 'invito-lato'],
        ]],
        ['titolo' => 'Fai il test', 'slug' => 'fai-il-test', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Fai il test', 'titolo' => 'Da dove parti?', 'testo' => 'Cinque domande, due minuti. Rispondi da solo, con onestà: alla fine sai quale percorso fa per te.',
                    'pulsanti' => [], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['imp' => ['larghezza' => 'stretta'], 'widget' => [
                ['testo', ['contenuto' => '<ol><li><strong>Hai già usato questo argomento nel tuo lavoro?</strong> Anche solo qualche volta.</li>'
                    . '<li><strong>Sapresti spiegarlo in due minuti a un collega?</strong></li>'
                    . '<li><strong>Ti capita di cercare aiuto su internet ogni volta che ti serve?</strong></li>'
                    . '<li><strong>Hai un esempio concreto su cui vorresti lavorare?</strong></li>'
                    . '<li><strong>Quanto tempo puoi dedicarci ogni settimana?</strong> Un\'ora, due, di più.</li></ol>'
                    . '<p>Se hai risposto di no alle prime due, parti dal <strong>corso base</strong>. Se hai risposto di sì alle prime due e hai un esempio concreto, il <strong>corso avanzato</strong> fa per te. Hai ancora dubbi? Scrivimi le tue risposte: ti dico io da dove partire.</p>', 'margine_sotto' => ['d' => 24]]],
                ['pulsanti', ['voci' => [['testo' => 'Mandami le tue risposte', 'link' => '/contatti/', 'stile' => 'viola'], ['testo' => 'Guarda i percorsi', 'link' => '/percorsi/', 'stile' => 'filo']], 'margine_sotto' => ['d' => 0]]],
            ]],
        ]],
        ['titolo' => 'Contatti', 'slug' => 'contatti', 'sezioni' => [
            ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
                ['hero', ['disposizione' => 'banner', 'occhiello' => 'Contatti', 'titolo' => 'Parliamone', 'testo' => 'Per un corso, una data, un percorso per la tua azienda: scrivimi, ti rispondo io.',
                    'pulsanti' => [], 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['pronta' => 'contatti-form'],
            ['pronta' => 'faq-semplice'],
        ]],
    ],
    'articoli' => [
        ['titolo' => 'Come scegliere il corso giusto', 'slug' => 'come-scegliere-il-corso-giusto', 'estratto' => 'Tre domande da farsi prima di iscriversi, per non sbagliare livello.',
            'contenuto' => '<h2>Parti da quello che sai già</h2><p>Questo è un articolo d\'esempio: lo ha scritto il kit Formazione. Qui racconti come capire il livello da cui partire.</p><h2>Guarda il programma, non solo il titolo</h2><p>Ogni percorso dice quante ore dura e cosa saprai fare alla fine. Aprilo dal pannello, voce Articoli, e riscrivilo con parole tue.</p>'],
        ['titolo' => 'Cosa succede in una giornata di corso', 'slug' => 'una-giornata-di-corso', 'estratto' => 'Dall\'arrivo in aula all\'esercizio finale: com\'è fatta una giornata, ora per ora.',
            'contenuto' => '<h2>La mattina</h2><p>Questo è un articolo d\'esempio: racconta come lavori in aula, così chi legge sa cosa aspettarsi.</p><h2>Il pomeriggio</h2><p>Esercizi sui casi di chi partecipa e, alla fine, tre cose da fare il giorno dopo. Cambialo o cestinalo quando vuoi.</p>'],
    ],
    'menu' => [['Home', '/'], ['Percorsi', '/percorsi/'], ['Calendario', '/calendario/'], ['Chi sono', '/chi-sono/'], ['Testimonianze', '/testimonianze/'], ['Fai il test', '/fai-il-test/'], ['Contatti', '/contatti/']],
];
