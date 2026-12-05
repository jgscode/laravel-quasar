<?php

// Labels of the RBAC permissions, shown in the roles editor. The key is the route name;
// `_group` is the heading of the section holding every permission that starts with that name.
// `php artisan permissions:sync` reads this file and warns about routes missing here.
return [
    'users' => [
        '_group' => 'Usuários',
        'index' => 'Listar usuários',
        'store' => 'Criar usuários',
        'update' => 'Editar usuários',
        'destroy' => 'Excluir usuários',
    ],

    // Test subject (local and testing environments only).
    'guineapigs' => [
        '_group' => 'Cobaias',
        'index' => 'Listar cobaias',
        'show' => 'Ver cobaia',
        'store' => 'Criar cobaias',
        'update' => 'Editar cobaias',
        'destroy' => 'Excluir cobaias',
    ],
];
