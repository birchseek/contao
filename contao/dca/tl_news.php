<?php

$GLOBALS['TL_DCA']['tl_news']['config']['sql']['keys']['birchseekId'] = 'index';

$GLOBALS['TL_DCA']['tl_news']['fields']['birchseekId'] = [
    'eval' => ['doNotCopy' => true, 'doNotShow' => true],
    'sql' => ['type' => 'string', 'length' => 36, 'default' => ''],
];
$GLOBALS['TL_DCA']['tl_news']['fields']['birchseekSchema'] = [
    'eval' => ['doNotCopy' => true, 'doNotShow' => true],
    'sql' => ['type' => 'text', 'length' => 16777215, 'notnull' => false],
];
