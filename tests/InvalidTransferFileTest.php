<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\SepaXmlGenerator\Account;
use Trysac\SepaXmlGenerator\InvalidIban;
use Trysac\SepaXmlGenerator\InvalidTransferFile;
use Trysac\SepaXmlGenerator\Payment;

/**
 * Tests of the error classes and of value objects.
 *
 * @internal
 */
final class InvalidTransferFileTest extends TestCase
{
    public function testKeepsCodeProblemsAndCause(): void
    {
        $cause = new \RuntimeException('cause');
        $error = new InvalidTransferFile('boom', ['a' => 'b'], 'some_code', $cause);
        self::assertSame('boom', $error->getMessage());
        self::assertSame(['a' => 'b'], $error->getProblems());
        self::assertSame('some_code', $error->getErrorCode());
        self::assertSame($cause, $error->getPrevious());
    }

    public function testFromProblemsListsEveryPath(): void
    {
        $error = InvalidTransferFile::fromProblems(['payments[0].iban' => 'x', 'payments[3].amount' => 'y']);
        self::assertStringContainsString('2 problem(s)', $error->getMessage());
        self::assertStringContainsString('payments[3].amount: y', $error->getMessage());
        self::assertSame('invalid_transfer_file', $error->getErrorCode());
    }

    public function testInvalidIbanIsATransferFileError(): void
    {
        self::assertSame('invalid_transfer_file', new InvalidIban('x')->getErrorCode());
    }

    public function testPaymentRefusesAFloatAmount(): void
    {
        $this->expectException(\TypeError::class);
        new Payment(new Account('A', 'NL91ABNA0417164300'), 1.5, '2024-05-02');
    }

    public function testPaymentRefusesABooleanAmount(): void
    {
        $this->expectException(\TypeError::class);
        new Payment(new Account('A', 'NL91ABNA0417164300'), true, '2024-05-02');
    }

    public function testPaymentKeepsItsValues(): void
    {
        $account = new Account('A', 'NL91ABNA0417164300', 'ABNANL2A');
        $payment = new Payment($account, 100, '2024-05-02', 'E1', 'R', 'EUR', $account);
        self::assertSame(100, $payment->amount);
        self::assertSame($account, $payment->creditor);
        self::assertSame($account, $payment->debtor);
        self::assertSame('ABNANL2A', $account->bic);
        self::assertSame('E1', $payment->endToEndId);
        self::assertSame('R', $payment->remittance);
        self::assertSame('2024-05-02', $payment->executionDate);
        self::assertSame('EUR', $payment->currency);
    }
}
