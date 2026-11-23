<?php

return [

    'label' => 'Навигация по страницам',

    'overview' => '{1} Показано 1|[2,*] Показано с :first по :last из :total',

    'fields' => [

        'records_per_page' => [

            'label' => 'На страницу',

            'options' => [
                'all' => 'Все',
            ],

        ],

    ],

    'actions' => [

        'first' => [
            'label' => 'Первая',
        ],

        'go_to_page' => [
            'label' => 'Перейти на страницу :page',
        ],

        'last' => [
            'label' => 'Последняя',
        ],

        'next' => [
            'label' => 'Далее',
        ],

        'previous' => [
            'label' => 'Назад',
        ],

    ],

];
