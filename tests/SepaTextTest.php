<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\SepaXmlGenerator\InvalidTransferFile;
use Trysac\SepaXmlGenerator\SepaText;

/**
 * Tests of the SEPA character set conversion.
 *
 * @internal
 */
final class SepaTextTest extends TestCase
{
    public function testTransliteratesUmlautsAndAmpersand(): void
    {
        self::assertSame('Mueller + Soehne', SepaText::convert("M\u{00fc}ller & S\u{00f6}hne"));
        self::assertSame('Mueller + Soehne', SepaText::convert('Müller & Söhne'));
        self::assertSame('Strasse', SepaText::convert("Stra\u{00df}e"));
        self::assertSame('Cafe', SepaText::convert("Caf\u{00e9}"));
        self::assertSame('a b', SepaText::convert("a\tb"));
    }

    public function testTruncatesOnlyWhenAsked(): void
    {
        $long = str_repeat('A', 69) . ' BCD';
        self::assertSame(str_repeat('A', 69), SepaText::convert($long, 70, true));
        self::assertSame(str_repeat('A', 70), SepaText::convert(str_repeat('A', 80), 70, true));
        $this->expectException(InvalidTransferFile::class);
        $this->expectExceptionMessage('longer than 70');
        SepaText::convert($long, 70);
    }

    public function testAcceptsExactLength(): void
    {
        self::assertSame(str_repeat('A', 70), SepaText::convert(str_repeat('A', 70), 70));
    }

    public function testIsAllowed(): void
    {
        self::assertTrue(SepaText::isAllowed("Ab 1/-?:().,'+"));
        self::assertFalse(SepaText::isAllowed('a&b'));
        self::assertFalse(SepaText::isAllowed("a\n"));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function refused(): iterable
    {
        yield 'blank' => ['   ', 'blank'];

        yield 'empty' => ['', 'blank'];

        yield 'cjk' => ["\u{4e2d}", 'SEPA character set'];

        yield 'invalid utf-8' => ["\xff\xfe", 'UTF-8'];

        yield 'too long' => [str_repeat('a', 1025), '1024 bytes'];
    }

    #[DataProvider('refused')]
    public function testRefusesBadText(string $text, string $reason): void
    {
        $this->expectException(InvalidTransferFile::class);
        $this->expectExceptionMessage($reason);
        SepaText::convert($text);
    }
}
