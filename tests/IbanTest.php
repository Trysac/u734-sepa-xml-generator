<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Trysac\SepaXmlGenerator\Iban;
use Trysac\SepaXmlGenerator\InvalidIban;

/**
 * Tests of IBAN parsing.
 *
 * @internal
 */
final class IbanTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function validIbans(): iterable
    {
        yield 'DE' => ['DE89370400440532013000'];

        yield 'GB' => ['GB82WEST12345698765432'];

        yield 'FR' => ['FR1420041010050500013M02606'];

        yield 'NL' => ['NL91ABNA0417164300'];

        yield 'ES' => ['ES9121000418450200051332'];

        yield 'IT' => ['IT60X0542811101000000123456'];
    }

    #[DataProvider('validIbans')]
    public function testAcceptsPublicExampleNumbers(string $iban): void
    {
        self::assertSame($iban, Iban::parse($iban)->value);
    }

    public function testRemovesSpacesAndUppercases(): void
    {
        $iban = Iban::parse('DE89 3704 0044 0532 0130 00');
        self::assertSame('DE89370400440532013000', $iban->value);
        self::assertSame('DE89370400440532013000', (string) $iban);
        self::assertSame('GB82WEST12345698765432', Iban::parse('gb82 west 1234 5698 7654 32')->value);
    }

    public function testRejectsAWrongChecksum(): void
    {
        try {
            Iban::parse('DE89370400440532013001');
            self::fail('expected InvalidIban');
        } catch (InvalidIban $e) {
            self::assertStringContainsString('checksum', $e->getMessage());
            self::assertSame('iban_checksum', $e->getErrorCode());
        }
    }

    public function testChecksPerCountryLength(): void
    {
        $this->expectException(InvalidIban::class);
        $this->expectExceptionMessage('expected 22');
        Iban::parse('DE8937040044053201300');
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function malformed(): iterable
    {
        yield 'unknown country' => ['XX89370400440532013000', 'not supported'];

        yield 'format' => ['DE89-3704', 'invalid format'];

        yield 'empty' => ['', 'invalid format'];

        yield 'too long' => [str_repeat('1', 65), 'too long'];

        yield 'trailing newline' => ["DE89370400440532013000\n", 'invalid format'];
    }

    #[DataProvider('malformed')]
    public function testRejectsMalformedInput(string $input, string $reason): void
    {
        $this->expectException(InvalidIban::class);
        $this->expectExceptionMessage($reason);
        Iban::parse($input);
    }
}
