<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;
use Trysac\SepaXmlGenerator\Account;
use Trysac\SepaXmlGenerator\Payment;
use Trysac\SepaXmlGenerator\TransferFile;

/**
 * Property test: the control sum is the exact sum of the amounts.
 *
 * @internal
 */
final class TransferFilePropertiesTest extends TestCase
{
    public function testControlSumIsExact(): void
    {
        $random = new Randomizer(new Mt19937(42));
        for ($round = 0; $round < 30; ++$round) {
            $count = $random->getInt(1, 20);
            $payments = [];
            $sum = 0;
            for ($i = 0; $i < $count; ++$i) {
                $cents = $random->getInt(1, 99999999);
                $sum += $cents;
                $payments[] = new Payment(new Account('Jane Roe', 'FR1420041010050500013M02606'), $cents, '2024-05-02');
            }
            $file = new TransferFile('MSG-1', new \DateTimeImmutable('2024-05-01T09:30:00+00:00'), 'Acme', new Account('Acme', 'DE89370400440532013000'), $payments);
            $expected = sprintf('<CtrlSum>%d.%02d</CtrlSum>', intdiv($sum, 100), $sum % 100);
            self::assertSame(2, substr_count($file->toXml(), $expected));
            self::assertSame(2, substr_count($file->toXml(), '<NbOfTxs>' . $count . '</NbOfTxs>'));
        }
    }
}
