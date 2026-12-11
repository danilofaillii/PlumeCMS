<?php
editor_registra_widget('offerta_giorno', ['etichetta' => 'Offerta del giorno', 'gruppo' => 'Altri', 'controlli' => []], function () {
    $n = (int)get_setting('bottega_ultima', '0');
    return '<div class="offerta-giorno">Offerta del giorno: pane casereccio</div>';
});
