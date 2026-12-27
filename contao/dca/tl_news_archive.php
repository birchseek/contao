<?php

use Contao\CoreBundle\DataContainer\PaletteManipulator;

PaletteManipulator::create()
    ->addLegend('birchseek_legend', 'title_legend', PaletteManipulator::POSITION_AFTER)
    ->addField('birchseek', 'birchseek_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_news_archive');

$GLOBALS['TL_DCA']['tl_news_archive']['palettes']['__selector__'][] = 'birchseek';
$GLOBALS['TL_DCA']['tl_news_archive']['subpalettes']['birchseek'] =
    'birchseekInfo,birchseekSecret,birchseekAuthor,birchseekPublish';

$GLOBALS['TL_DCA']['tl_news_archive']['fields']['birchseek'] = [
    'filter' => true,
    'inputType' => 'checkbox',
    'eval' => ['submitOnChange' => true, 'doNotCopy' => true],
    'sql' => ['type' => 'boolean', 'default' => false],
];
$GLOBALS['TL_DCA']['tl_news_archive']['fields']['birchseekInfo'] = [
    'eval' => ['doNotShow' => true],
];
$GLOBALS['TL_DCA']['tl_news_archive']['fields']['birchseekSecret'] = [
    'inputType' => 'text',
    'eval' => ['hideInput' => true, 'doNotCopy' => true, 'doNotShow' => true, 'maxlength' => 128, 'tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 512, 'default' => ''],
];
$GLOBALS['TL_DCA']['tl_news_archive']['fields']['birchseekAuthor'] = [
    'inputType' => 'select',
    'foreignKey' => 'tl_user.name',
    'eval' => ['mandatory' => true, 'includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];
$GLOBALS['TL_DCA']['tl_news_archive']['fields']['birchseekPublish'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 clr'],
    'sql' => ['type' => 'boolean', 'default' => false],
];
