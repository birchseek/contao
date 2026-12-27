<?php

// Marks the elements that BirchSeek made. An update replaces them and keeps all others.
$GLOBALS['TL_DCA']['tl_content']['fields']['birchseek'] = [
    'eval' => ['doNotCopy' => true, 'doNotShow' => true],
    'sql' => ['type' => 'boolean', 'default' => false],
];
