<?php
/**
 * Kit di partenza "Dojo" (2.58.0): il sito di una scuola di arti marziali. Discipline, l'orario della settimana in una
 * tabella, i maestri, la lezione di prova, gare ed esami, contatti con mappa e orari della segreteria. Solo widget del
 * nucleo, nessun addon: sta bene con i dieci temi delle arti marziali (Tatami, Inchiostro, Rete, Ring, Cintura, Montagna,
 * Cerchio, Scudo, Podio, Mosaico) e con tutti gli altri. Solo dati: la forma e spiegata in includes/kit-partenza.php.
 * Le date di gare ed esami si calcolano quando il kit si costruisce, così escono sempre nel futuro.
 */
$dojoData = fn(int $giorni): string => date('Y-m-d', strtotime('+' . $giorni . ' days'));
$dojoBanner = fn(string $occhiello, string $titolo, string $testo, array $pulsanti = []): array => ['imp' => ['spazio_sopra' => ['d' => 40], 'spazio_sotto' => ['d' => 24]], 'widget' => [
    ['hero', ['disposizione' => 'banner', 'occhiello' => $occhiello, 'titolo' => $titolo, 'testo' => $testo, 'pulsanti' => $pulsanti, 'immagine' => '', 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
]];
$dojoTitolo = fn(string $occhiello, string $testo, string $sotto = '', bool $centro = false): array => ['titolo', ['occhiello' => $occhiello, 'testo' => $testo, 'livello' => 'h2', 'sottotitolo' => $sotto,
    'allineamento' => ['d' => $centro ? 'center' : 'left'], 'margine_sotto' => ['d' => 28]]];
$dojoDiscipline = [
    ['titolo' => 'Judo', 'testo' => 'Cadute, prese e proiezioni. Si comincia dai giochi di equilibrio, si arriva alle gare. Dai 5 anni.', 'link' => '/discipline/', 'invito' => 'Scopri il corso →', 'evidenza' => true],
    ['titolo' => 'Karate', 'testo' => 'Tecnica, kata e combattimento controllato. Concentrazione e rispetto prima della forza.', 'link' => '/discipline/', 'invito' => 'Scopri il corso →', 'evidenza' => false],
    ['titolo' => 'Difesa personale', 'testo' => 'Per adulti, anche senza esperienza: riconoscere il pericolo, evitarlo, liberarsi.', 'link' => '/discipline/', 'invito' => 'Scopri il corso →', 'evidenza' => false],
];
return [
    'nome' => 'Dojo',
    'descrizione' => 'Per una scuola di arti marziali: discipline, orario della settimana, maestri, lezione di prova, gare ed esami.',
    'ordine' => 25,
    'form' => ['titolo' => 'Prenota la lezione di prova', 'intro' => 'Scegli il corso e il giorno che ti va meglio: ti rispondiamo per confermare.'],
    'home' => [
        ['imp' => ['spazio_sopra' => ['d' => 32], 'spazio_sotto' => ['d' => 40]], 'widget' => [
            ['hero', ['disposizione' => 'classica', 'occhiello' => 'Judo · Karate · Difesa personale', 'titolo' => 'Si entra con un inchino. *Si esce più forti.*',
                'testo' => '{descrizione}',
                'pulsanti' => [['testo' => 'Prenota la lezione di prova', 'link' => '/lezione-di-prova/', 'stile' => 'viola'], ['testo' => 'Vedi gli orari', 'link' => '/orari/', 'stile' => 'filo']],
                'immagine' => '{immagine:4}', 'foto_trattamento' => 'naturale', 'onda_mostra' => false, 'etichetta_onda' => '', 'barre' => [], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['widget' => [
            ['numeri', ['voci' => [['valore' => '5', 'etichetta' => 'anni: l\'età per cominciare'], ['valore' => '3', 'etichetta' => 'discipline sullo stesso tatami'], ['valore' => '1', 'etichetta' => 'lezione di prova gratuita']], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['widget' => [
            $dojoTitolo('Le discipline', 'Trova la tua strada', 'Corsi per bambini, ragazzi e adulti, divisi per età e per livello.'),
            ['schede', ['voci' => $dojoDiscipline, 'colonne' => ['d' => 3, 't' => 2, 'm' => 1], 'margine_sotto' => ['d' => 0]]],
        ]],
        ['colonne' => [
            ['imp' => ['larghezza' => ['d' => 45, 'm' => 100]], 'widget' => [
                $dojoTitolo('Oggi sul tatami', 'Un orario che si ricorda', 'Lo stesso orario tutte le settimane, da settembre a giugno. In estate i corsi del mattino.'),
                ['pulsanti', ['voci' => [['testo' => 'L\'orario completo', 'link' => '/orari/', 'stile' => 'filo']], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['imp' => ['larghezza' => ['d' => 55, 'm' => 100]], 'widget' => [
                ['tabella', ['intestazione' => true, 'righe' => [
                    ['celle' => 'Ora | Corso | Per chi'],
                    ['celle' => '**17:00** | Judo bambini | 5-8 anni'],
                    ['celle' => '**18:00** | Karate ragazzi | 9-14 anni'],
                    ['celle' => '**19:30** | Judo adulti | tutti i livelli'],
                    ['celle' => '**21:00** | Difesa personale | adulti'],
                ], 'margine_sotto' => ['d' => 0]]],
            ]],
        ]],
        ['widget' => [
            ['cta', ['titolo' => 'La prima lezione la offriamo noi', 'testo' => 'Vieni con una tuta comoda e una bottiglia d\'acqua: il resto lo trovi qui. I genitori possono guardare.', 'pulsante_testo' => 'Prenota la prova', 'pulsante_link' => '/lezione-di-prova/', 'margine_sotto' => ['d' => 0]]],
        ]],
    ],
    'pagine' => [
        ['titolo' => 'Discipline', 'slug' => 'discipline', 'sezioni' => [
            $dojoBanner('Discipline', 'Cosa si pratica nel nostro dojo', 'Tre discipline, un solo modo di stare sul tatami: con rispetto, con calma, con tanta pratica.',
                [['testo' => 'Prenota la prova', 'link' => '/lezione-di-prova/', 'stile' => 'viola']]),
            ['widget' => [['schede', ['voci' => $dojoDiscipline, 'colonne' => ['d' => 3, 't' => 2, 'm' => 1], 'margine_sotto' => ['d' => 0]]]]],
            ['widget' => [
                $dojoTitolo('Come si comincia', 'Dal primo giorno alla prima cintura'),
                ['passi', ['voci' => [
                    ['titolo' => 'La lezione di prova', 'testo' => 'Vieni a provare una lezione del corso giusto per la tua età. È gratuita e non impegna.'],
                    ['titolo' => 'L\'iscrizione', 'testo' => 'Ti iscrivi in segreteria con il certificato medico. Il kimono lo puoi prendere da noi.'],
                    ['titolo' => 'Il primo esame', 'testo' => 'Dopo qualche mese di pratica il maestro ti propone il primo passaggio di cintura.'],
                ], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['widget' => [
                $dojoTitolo('Domande', 'Prima di cominciare'),
                ['faq', ['voci' => [
                    ['domanda' => 'Serve essere già allenati?', 'risposta' => 'No. Ogni corso parte da zero e il maestro adatta gli esercizi a chi c\'è sul tatami.'],
                    ['domanda' => 'Da che età si può cominciare?', 'risposta' => 'Dai 5 anni per il judo, dai 7 per il karate. Per gli adulti non c\'è un limite.'],
                    ['domanda' => 'Cosa serve per la lezione di prova?', 'risposta' => 'Una tuta comoda e una bottiglia d\'acqua. Sul tatami si sta a piedi nudi.'],
                ], 'margine_sotto' => ['d' => 0]]],
            ]],
        ]],
        ['titolo' => 'Orari', 'slug' => 'orari', 'sezioni' => [
            $dojoBanner('Orari', 'L\'orario della settimana', 'Da settembre a giugno. Le lezioni durano un\'ora, quella degli adulti un\'ora e mezza.'),
            ['widget' => [
                ['tabella', ['intestazione' => true, 'righe' => [
                    ['celle' => 'Giorno | Bambini e ragazzi | Adulti'],
                    ['celle' => '**Lunedì** | 17:00 Judo bambini, 18:00 Karate ragazzi | 19:30 Judo, 21:00 Karate'],
                    ['celle' => '**Martedì** | 17:00 Karate bambini | 19:30 Difesa personale'],
                    ['celle' => '**Mercoledì** | 17:00 Judo bambini, 18:00 Karate ragazzi | 19:30 Judo, 21:00 Karate'],
                    ['celle' => '**Giovedì** | 17:00 Karate bambini | 19:30 Difesa personale'],
                    ['celle' => '**Venerdì** | 17:00 Judo ragazzi, 18:00 Karate gara | 19:30 Judo'],
                    ['celle' => '**Sabato** | 10:00 Judo bambini | Tatami libero'],
                ], 'margine_sotto' => ['d' => 24]]],
                ['testo', ['contenuto' => '<p>Domenica il dojo è chiuso, tranne nei giorni di gare ed esami. Per sapere quale corso fa per te, scrivici o vieni alla lezione di prova.</p>', 'margine_sotto' => ['d' => 0]]],
            ]],
            ['widget' => [
                ['cta', ['titolo' => 'Hai trovato l\'orario giusto?', 'testo' => 'Prenota la lezione di prova nel giorno che preferisci.', 'pulsante_testo' => 'Prenota la prova', 'pulsante_link' => '/lezione-di-prova/', 'margine_sotto' => ['d' => 0]]],
            ]],
        ]],
        ['titolo' => 'Maestri', 'slug' => 'maestri', 'sezioni' => [
            $dojoBanner('Maestri', 'Chi ti insegna', 'Maestri e istruttori diplomati, che sul tatami ci salgono ancora tutti i giorni.'),
            ['widget' => [
                ['squadra', ['voci' => [
                    ['immagine' => '', 'nome' => 'Nome Cognome', 'ruolo' => 'Maestro di judo, cintura nera', 'testo' => 'Due righe su come insegna e da quanti anni pratica.', 'email' => '', 'telefono' => '', 'linkedin' => '', 'instagram' => '', 'facebook' => '', 'sito' => ''],
                    ['immagine' => '', 'nome' => 'Nome Cognome', 'ruolo' => 'Istruttrice di karate', 'testo' => 'Due righe su come insegna e cosa le piace del karate.', 'email' => '', 'telefono' => '', 'linkedin' => '', 'instagram' => '', 'facebook' => '', 'sito' => ''],
                    ['immagine' => '', 'nome' => 'Nome Cognome', 'ruolo' => 'Istruttore di difesa personale', 'testo' => 'Due righe sui corsi per adulti e per i gruppi.', 'email' => '', 'telefono' => '', 'linkedin' => '', 'instagram' => '', 'facebook' => '', 'sito' => ''],
                ], 'margine_sotto' => ['d' => 0]]],
            ]],
            ['pronta' => 'chi-valori'],
        ]],
        ['titolo' => 'Lezione di prova', 'slug' => 'lezione-di-prova', 'sezioni' => [
            $dojoBanner('Lezione di prova', 'Vieni a provare, è gratis', 'Una lezione vera, nel corso giusto per la tua età. Senza impegno.'),
            ['colonne' => [
                ['imp' => ['larghezza' => ['d' => 40, 'm' => 100]], 'widget' => [
                    $dojoTitolo('Cosa portare', 'Pochissimo'),
                    ['elenco', ['voci' => [['testo' => 'Una tuta comoda o una maglietta e dei pantaloncini.'], ['testo' => 'Una bottiglia d\'acqua.'], ['testo' => 'Ciabatte per arrivare al tatami: lì si sta a piedi nudi.'], ['testo' => 'Per i bambini, un genitore che può guardare.']], 'margine_sotto' => ['d' => 0]]],
                ]],
                ['imp' => ['larghezza' => ['d' => 60, 'm' => 100]], 'widget' => [
                    ['modulo', ['tipo' => 'form:contatti', 'margine_sotto' => ['d' => 0]]],
                ]],
            ]],
        ]],
        ['titolo' => 'Gare ed esami', 'slug' => 'gare-ed-esami', 'sezioni' => [
            $dojoBanner('Gare ed esami', 'Le prossime date', 'Passaggi di cintura, gare e stage. Gli appuntamenti passati spariscono da soli.'),
            ['widget' => [
                ['eventi', ['voci' => [
                    ['data' => $dojoData(14), 'ora' => '10:00', 'titolo' => 'Esami di cintura dei bambini', 'luogo' => 'Nel nostro dojo', 'testo' => 'I passaggi di cintura dei corsi bambini e ragazzi. Famiglie benvenute.', 'prezzo' => '', 'immagine' => '', 'link' => ''],
                    ['data' => $dojoData(35), 'ora' => '09:00', 'titolo' => 'Gara regionale', 'luogo' => 'Palazzetto dello sport', 'testo' => 'Gli atleti convocati li trovi in bacheca e li avvisa il maestro.', 'prezzo' => '', 'immagine' => '', 'link' => ''],
                    ['data' => $dojoData(60), 'ora' => '15:00', 'titolo' => 'Stage aperto a tutti', 'luogo' => 'Nel nostro dojo', 'testo' => 'Un pomeriggio con un maestro ospite, aperto anche a chi non è iscritto.', 'prezzo' => 'Ingresso libero', 'immagine' => '', 'link' => '/lezione-di-prova/'],
                ], 'link_testo' => 'Iscriviti', 'margine_sotto' => ['d' => 0]]],
            ]],
        ]],
        ['titolo' => 'Contatti', 'slug' => 'contatti', 'sezioni' => [
            $dojoBanner('Contatti', 'Come trovarci', 'Passa in segreteria negli orari di apertura, oppure chiamaci o scrivici.',
                [['testo' => 'Prenota la prova', 'link' => '/lezione-di-prova/', 'stile' => 'viola']]),
            ['pronta' => 'contatti-riquadri'],
            ['colonne' => [
                ['imp' => ['larghezza' => ['d' => 60, 'm' => 100]], 'widget' => [
                    ['mappa', ['sede' => '', 'fornitore' => 'google', 'indirizzo' => 'Via Esempio 1, Città', 'come_arrivare' => 'sotto', 'margine_sotto' => ['d' => 0]]],
                ]],
                ['imp' => ['larghezza' => ['d' => 40, 'm' => 100]], 'widget' => [
                    ['orari', ['sede' => '', 'titolo' => 'Segreteria', 'lun' => '16:30-20:30', 'mar' => '16:30-20:30', 'mer' => '16:30-20:30', 'gio' => '16:30-20:30', 'ven' => '16:30-20:30', 'sab' => '9:30-12:00', 'dom' => 'Chiuso', 'margine_sotto' => ['d' => 0]]],
                ]],
            ]],
        ]],
    ],
    'menu' => [['Home', '/'], ['Discipline', '/discipline/'], ['Orari', '/orari/'], ['Maestri', '/maestri/'], ['Gare ed esami', '/gare-ed-esami/'], ['Lezione di prova', '/lezione-di-prova/'], ['Contatti', '/contatti/']],
];
