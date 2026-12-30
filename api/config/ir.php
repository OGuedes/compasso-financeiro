<?php

/*
| Atalhos da tela simples ("Comprei um carro") para grupo e código de Bens e Direitos.
| A CONFIRMAR com a tabela oficial da Receita do ano da declaração antes de usar de verdade.
| A API aceita qualquer grupo/código no formato numérico; isto só preenche o formulário.
*/
return [
    'asset_types' => [
        'car' => ['label' => 'Carro, moto ou outro veículo', 'group' => '02', 'code' => '01'],
        'apartment' => ['label' => 'Apartamento', 'group' => '01', 'code' => '11'],
        'house' => ['label' => 'Casa', 'group' => '01', 'code' => '12'],
        'land' => ['label' => 'Terreno', 'group' => '01', 'code' => '13'],
        'stocks' => ['label' => 'Ações', 'group' => '03', 'code' => '01'],
        'savings' => ['label' => 'Poupança', 'group' => '04', 'code' => '01'],
        'other' => ['label' => 'Outro (informo o código)', 'group' => null, 'code' => null],
    ],

    'deductible_types' => [
        'saude' => 'Saúde (médico, dentista, plano, exames)',
        'educacao' => 'Educação (escola, faculdade)',
        'dependente' => 'Dependente',
        'pension' => 'Pensão alimentícia',
    ],
];
