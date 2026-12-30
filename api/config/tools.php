<?php

/*
| Ferramentas do primeiro acesso. "ready" = já tem telas no app; as outras ficam salvas
| como interesse e aparecem como "em breve" (etapas 2, 3 e 5).
*/
return [
    'planning' => ['label' => 'Planejamento do mês', 'hint' => 'Renda, gastos fixos, compras, dívidas e meta', 'ready' => true, 'always' => true],
    'ir' => ['label' => 'Preparar o IR', 'hint' => 'Bens, investimentos e dedutíveis no formato da declaração', 'ready' => true],
    'das' => ['label' => 'DAS e faturamento', 'hint' => 'Faturamento do MEI, DAS e limite anual', 'ready' => true, 'pj_only' => true],
    'receipts_ai' => ['label' => 'Ler comprovantes', 'hint' => 'Foto ou PDF vira lançamento', 'ready' => false],
    'banking' => ['label' => 'Conectar bancos', 'hint' => 'Extratos entram sozinhos', 'ready' => false],
    'accountant_sharing' => ['label' => 'Compartilhar com o contador', 'hint' => 'Seu escritório vê o que você liberar', 'ready' => false],
];
