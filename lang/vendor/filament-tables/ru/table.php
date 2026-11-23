<?php

return [

    'actions' => [

        'toggle_columns' => [
            'label' => 'Столбцы',
        ],

    ],

    'empty' => [

        'heading' => ':model не найдены',

        'description' => 'Создайте первую запись, чтобы начать.',
    ],

    'filters' => [

        'actions' => [

            'apply' => [
                'label' => 'Применить фильтры',
            ],

            'remove' => [
                'label' => 'Удалить фильтр',
            ],

            'remove_all' => [
                'label' => 'Удалить все фильтры',
                'tooltip' => 'Удалить все фильтры',
            ],

            'reset' => [
                'label' => 'Сбросить',
            ],

        ],

        'heading' => 'Фильтры',

        'indicator' => 'Активные фильтры',

        'multi_select' => [
            'placeholder' => 'Все',
        ],

        'select' => [
            'placeholder' => 'Все',
        ],

        'trashed' => [

            'label' => 'Удалённые записи',

            'only_trashed' => 'Только удалённые записи',

            'with_trashed' => 'Со всеми записями',

            'without_trashed' => 'Без удалённых записей',

        ],

    ],

    'fields' => [

        'bulk_select_page' => [
            'label' => 'Выбрать/снять все элементы для массовых действий.',
        ],

        'bulk_select_record' => [
            'label' => 'Выбрать/снять элемент :key для массовых действий.',
        ],

        'bulk_select_group' => [
            'label' => 'Выбрать/снять группу :title для массовых действий.',
        ],

        'search' => [
            'label' => 'Поиск',
            'placeholder' => 'Поиск',
            'indicator' => 'Поиск',
        ],

    ],

    'grouping' => [

        'fields' => [

            'group' => [
                'label' => 'Сгруппировать по',
                'placeholder' => 'Сгруппировать по',
            ],

            'direction' => [

                'label' => 'Направление группировки',

                'options' => [
                    'asc' => 'По возрастанию',
                    'desc' => 'По убыванию',
                ],

            ],

        ],

    ],

    'reorder_indicator' => 'Перетащите записи в нужном порядке.',

    'selection_indicator' => [

        'selected_count' => '1 запись выбрана|:count записей выбрано',

        'actions' => [

            'select_all' => [
                'label' => 'Выбрать все :count',
            ],

            'deselect_all' => [
                'label' => 'Снять выделение со всех',
            ],

        ],

    ],

    'sorting' => [

        'fields' => [

            'column' => [
                'label' => 'Сортировать по',
            ],

            'direction' => [

                'label' => 'Направление сортировки',

                'options' => [
                    'asc' => 'По возрастанию',
                    'desc' => 'По убыванию',
                ],

            ],

        ],

    ],

];
