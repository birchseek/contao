<?php

declare(strict_types=1);

namespace BirchSeek\Contao\Tests;

use BirchSeek\Contao\Settings\SecretBox;
use PHPUnit\Framework\TestCase;

final class SecretBoxTest extends TestCase
{
    public function testOpensWhatItSealed(): void
    {
        $box = new SecretBox('one');
        $sealed = $box->seal('whsec_test');

        self::assertStringNotContainsString('whsec', $sealed);
        self::assertSame('whsec_test', $box->open($sealed));
    }

    public function testGivesNothingForAnotherKeyOrAPlainValue(): void
    {
        self::assertSame('', (new SecretBox('two'))->open((new SecretBox('one'))->seal('whsec_test')));
        self::assertSame('', (new SecretBox('one'))->open('whsec_test'));
        self::assertSame('', (new SecretBox('one'))->open(''));
    }
}
