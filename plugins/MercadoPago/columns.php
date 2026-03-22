<?php

return [
    [
        'name'        => 'access_token',
        'label'       => 'Access Token',
        'type'        => 'string',
        'required'    => true,
        'rules'       => 'required',
        'description' => 'Access Token do Mercado Pago (Credenciais > Access Token)',
    ],
    [
        'name'        => 'test_mode',
        'label'       => 'Modo de Teste',
        'type'        => 'select',
        'options'     => [
            ['value' => '1', 'label' => 'Ativado'],
            ['value' => '0', 'label' => 'Desativado'],
        ],
        'required'    => true,
        'description' => 'Em modo de teste use o Access Token de teste (TEST-xxx)',
    ],
];
