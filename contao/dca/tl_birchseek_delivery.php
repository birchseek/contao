<?php

$GLOBALS['TL_DCA']['tl_birchseek_delivery'] = [
    'config' => [
        'sql' => [
            'keys' => ['id' => 'primary', 'pid,deliveryId' => 'index'],
        ],
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'deliveryId' => ['sql' => ['type' => 'string', 'length' => 64, 'default' => '']],
        'title' => ['sql' => ['type' => 'string', 'length' => 255, 'default' => '']],
        'accepted' => ['sql' => ['type' => 'boolean', 'default' => false]],
        'result' => ['sql' => ['type' => 'text', 'length' => 65535, 'notnull' => false]],
    ],
];
