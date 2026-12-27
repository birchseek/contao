<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Article;

use Contao\Config;
use Contao\CoreBundle\ContaoCoreBundle;
use Contao\Input;
use Contao\InputEncodingMode;

/**
 * Writes a value in the form that the back end of this Contao version saves.
 */
final class FieldEncoder
{
    private const MAX_LENGTH = 5000;

    /**
     * A one-line field. Contao 5 saves special characters as entities and Contao 6 saves the plain text.
     */
    public function text(string $table, string $field, string $value): string
    {
        $config = $GLOBALS['TL_DCA'][$table]['fields'][$field]['eval'] ?? [];
        $maxLength = $config['maxlength'] ?? self::MAX_LENGTH;
        $value = mb_substr($value, 0, $maxLength);
        if (version_compare(ContaoCoreBundle::getVersion(), '6.0', '>=')) {
            return $value;
        }
        $mode = ($config['decodeEntities'] ?? false) ? InputEncodingMode::encodeLessThanSign : InputEncodingMode::encodeAll;
        // An entity is longer than its character, and the column has a limit.
        while (mb_strlen($encoded = Input::encodeInput($value, $mode)) > $maxLength) {
            $value = mb_substr($value, 0, -1);
        }

        return $encoded;
    }

    /**
     * A rich text field, with the tags that the settings of Contao allow.
     */
    public function html(string $html): string
    {
        // The filter reads its list of allowed tags from here.
        Config::getInstance();

        return Input::encodeInput($html, InputEncodingMode::sanitizeHtml);
    }
}
