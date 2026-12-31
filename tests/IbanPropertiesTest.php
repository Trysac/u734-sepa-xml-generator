<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Trysac\SepaXmlGenerator\Iban;
use Trysac\SepaXmlGenerator\InvalidIban;

/**
 * Property tests of IBAN checks against a simple chunked modulo oracle.
 *
 * @internal
 */
final class IbanPropertiesTest extends TestCase
{
    public function testGeneratedGermanIbansAreAcceptedAndSingleDigitErrorsRefused(): void
    {
        $random = new Randomizer(new Mt19937(20240501));
        for ($round = 0; $round < 50; ++$round) {
            $bban = '';
            for ($i = 0; $i < 18; ++$i) {
                $bban .= (string) $random->getInt(0, 9);
            }
            $check = 98 - self::mod97($bban . '131400');
            $iban = 'DE' . sprintf('%02d', $check) . $bban;
            self::assertSame($iban, Iban::parse($iban)->value);

            $position = $random->getInt(0, 17);
            $digit = (int) substr($bban, $position, 1);
            $broken = 'DE' . sprintf('%02d', $check) . substr($bban, 0, $position) . (string) (($digit + 1) % 10) . substr($bban, $position + 1);
            try {
                Iban::parse($broken);
                self::fail('expected InvalidIban');
            } catch (InvalidIban $e) {
                self::assertStringContainsString('checksum', $e->getMessage());
            }
        }
    }

    private static function mod97(string $digits): int
    {
        $rem = 0;
        foreach (str_split($digits, 7) as $chunk) {
            $rem = (int) ((string) $rem . $chunk) % 97;
        }

        return $rem;
    }
}
