<?php
// 2.63.0: Google Fonts finto, per "Scarica i caratteri e servili dal sito" (Impostazioni > Velocità).
// uso: php -S 127.0.0.1:<porta> prove/caratteri-finto.php ; nel config del sito CMS_CARATTERI_URL = 'http://127.0.0.1:<porta>'.
// /css/css2?...  un foglio come quello di Google (commenti latin, latin-ext, cyrillic: il CMS deve prendere solo i primi due)
// /file/<...>.woff2  un file che comincia con wOF2
// Modo (file caratteri-finto.modo accanto a questo, oppure CARATTERI_MODO): ok | cattivo (nomi e indirizzi con codice dentro,
// un file che non è woff2) | rotto (il foglio risponde 500). Ogni richiesta finisce in caratteri-finto.log nella cartella temporanea.
$p = parse_url((string)$_SERVER['REQUEST_URI'], PHP_URL_PATH);
$modo = getenv('CARATTERI_MODO') ?: (is_file(__DIR__ . '/caratteri-finto.modo') ? trim((string)file_get_contents(__DIR__ . '/caratteri-finto.modo')) : 'ok');
@file_put_contents(sys_get_temp_dir() . '/caratteri-finto.log', date('H:i:s') . ' ' . $_SERVER['REQUEST_URI'] . "\n", FILE_APPEND);
if (str_starts_with($p, '/css/')) {
    if ($modo === 'rotto') { http_response_code(500); echo 'errore'; return true; }
    header('Content-Type: text/css');
    $fam = 'Inter';
    if (preg_match('/family=([A-Za-z+]+)/', (string)($_SERVER['QUERY_STRING'] ?? ''), $m)) $fam = str_replace('+', ' ', $m[1]);
    $faccia = fn($f, $peso, $file, $range) => "@font-face {\n  font-family: '$f';\n  font-style: normal;\n  font-weight: $peso;\n  font-display: swap;\n  src: url(https://fonts.gstatic.com/s/prova/$file) format('woff2');\n  unicode-range: $range;\n}\n";
    echo "/* cyrillic */\n" . $faccia($fam, '400', 'cirillico.woff2', 'U+0400-045F');
    echo "/* latin-ext */\n" . $faccia($fam, '400', 'latinoext.woff2', 'U+0100-02BA, U+02BD-02C5');
    echo "/* latin */\n" . $faccia($fam, '400 700', 'latino.woff2', 'U+0000-00FF, U+0131');
    if ($modo === 'cattivo') {
        echo "/* latin */\n@font-face { font-family: 'X</style><script>alert(1)</script>'; font-style: normal; font-weight: 400; src: url(https://fonts.gstatic.com/s/prova/x.woff2) format('woff2'); }\n";
        echo "/* latin */\n@font-face { font-family: 'Esca'; font-style: normal; font-weight: 400; src: url(https://altrove.test/s/x.woff2) format('woff2'); }\n";
        echo "/* latin */\n@font-face { font-family: 'Esca'; font-style: normal; font-weight: 400; src: url(https://fonts.gstatic.com/../../etc/passwd.woff2); }\n";
        echo "/* latin */\n@font-face { font-family: 'Esca'; font-style: normal; font-weight: 400;} body{background:url(javascript:alert(1))} @font-face{ unicode-range: U+0000;} \n";
    }
    return true;
}
if (str_starts_with($p, '/file/')) {
    header('Content-Type: font/woff2');
    if ($modo === 'cattivo' && str_contains($p, 'latino.woff2')) { echo '<?php echo "non sono un carattere"; ?>'; return true; }
    echo 'wOF2' . str_repeat(chr(0) . basename($p), 200);
    return true;
}
http_response_code(404); echo 'non c\'è';
return true;
