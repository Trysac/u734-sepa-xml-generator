<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator\Tests;

use PHPUnit\Framework\TestCase;
use Trysac\SepaXmlGenerator\Account;
use Trysac\SepaXmlGenerator\InvalidTransferFile;
use Trysac\SepaXmlGenerator\Payment;
use Trysac\SepaXmlGenerator\TransferFile;

/**
 * Tests of the transfer file.
 *
 * @internal
 */
final class TransferFileTest extends TestCase
{
    public function testTwoPaymentsMatchTheVersion09Fixture(): void
    {
        $xml = self::make(self::two())->toXml();
        self::assertSame(file_get_contents(__DIR__ . '/fixtures/two-payments.xml'), $xml);
        self::assertSame($xml, self::make(self::two())->toXml());
        self::assertSame(2, substr_count($xml, '<NbOfTxs>2</NbOfTxs>'));
        self::assertSame(2, substr_count($xml, '<CtrlSum>150.15</CtrlSum>'));
        self::assertStringContainsString('<Document xmlns="urn:iso:std:iso:20022:tech:xsd:pain.001.001.09"><CstmrCdtTrfInitn>', $xml);
    }

    public function testTwoPaymentsMatchTheVersion03Fixture(): void
    {
        $xml = self::make(self::two(), TransferFile::PAIN_001_001_03)->toXml();
        self::assertSame(file_get_contents(__DIR__ . '/fixtures/two-payments-pain.001.001.03.xml'), $xml);
    }

    public function testChildOrderFollowsTheStandard(): void
    {
        foreach ([TransferFile::PAIN_001_001_09, TransferFile::PAIN_001_001_03] as $version) {
            $doc = new \DOMDocument();
            $doc->loadXML(self::make(self::two(), $version)->toXml());
            $xpath = new \DOMXPath($doc);
            self::assertSame(
                ['PmtInfId', 'PmtMtd', 'NbOfTxs', 'CtrlSum', 'PmtTpInf', 'ReqdExctnDt', 'Dbtr', 'DbtrAcct', 'DbtrAgt', 'ChrgBr', 'CdtTrfTxInf', 'CdtTrfTxInf'],
                self::filtered($xpath, '//*[local-name()="PmtInf"][1]/*'),
            );
            self::assertSame(
                ['PmtId', 'Amt', 'CdtrAgt', 'Cdtr', 'CdtrAcct', 'RmtInf'],
                self::filtered($xpath, '//*[local-name()="CdtTrfTxInf"][1]/*'),
            );
        }
    }

    public function testChildOrderMatchesDocumentedLists(): void
    {
        $pmtInf = 'PmtInfId, PmtMtd, NbOfTxs, CtrlSum';
        $cdtTrf = 'PmtId, Amt, CdtrAgt, Cdtr, CdtrAcct, RmtInf';
        $doc = new \DOMDocument();
        $doc->loadXML(self::make(self::two())->toXml());
        $xpath = new \DOMXPath($doc);
        $first = array_slice(self::filtered($xpath, '//*[local-name()="PmtInf"][1]/*'), 0, 4);
        self::assertSame($pmtInf, implode(', ', $first));
        self::assertSame($cdtTrf, implode(', ', self::filtered($xpath, '//*[local-name()="CdtTrfTxInf"][1]/*')));
    }

    public function testGroupsByExecutionDateAndDebtor(): void
    {
        $xml = self::make([
            self::pay('A', '1.00', '2024-05-02'),
            self::pay('B', '1.00', '2024-05-03'),
            self::pay('C', '1.00', '2024-05-02'),
        ])->toXml();
        self::assertSame(2, substr_count($xml, '<PmtInf>'));
        self::assertStringContainsString('<CtrlSum>2.00</CtrlSum>', $xml);
        self::assertStringContainsString('<CtrlSum>1.00</CtrlSum>', $xml);
        self::assertStringContainsString('<CtrlSum>3.00</CtrlSum>', $xml);
        self::assertStringContainsString('<PmtInfId>MSG-0001-2</PmtInfId>', $xml);

        $other = new Payment(new Account('B', 'FR1420041010050500013M02606'), '2.00', '2024-05-02', null, null, 'EUR', new Account('Other', 'NL91ABNA0417164300'));
        $xml = self::make([self::pay('A', '1.00', '2024-05-02'), $other])->toXml();
        self::assertSame(2, substr_count($xml, '<PmtInf>'));
        self::assertStringContainsString('<IBAN>NL91ABNA0417164300</IBAN>', $xml);
    }

    public function testEndToEndIdLimits(): void
    {
        $problems = self::problems(static fn() => self::make([self::pay('A', '1.00', '2024-05-02', str_repeat('A', 36))]));
        self::assertArrayHasKey('payments[0].endToEndId', $problems);
        $xml = self::make([self::pay('A', '1.00', '2024-05-02', str_repeat('A', 35))])->toXml();
        self::assertStringContainsString('<EndToEndId>' . str_repeat('A', 35) . '</EndToEndId>', $xml);
        self::assertStringContainsString('<EndToEndId>NOTPROVIDED</EndToEndId>', self::make([self::pay()])->toXml());
    }

    public function testCollectsAllProblemsOfAFile(): void
    {
        $bad = new Payment(new Account('A', 'DE89370400440532013001'), '1.00', '2024-05-02');
        $badAmount = new Payment(new Account('A', 'NL91ABNA0417164300'), '0.00', '2024-05-02');
        $problems = self::problems(static fn() => self::make([$bad, self::pay(), self::pay(), $badAmount]));
        self::assertSame(['payments[0].iban', 'payments[3].amount'], array_keys($problems));
        self::assertStringContainsString('checksum', $problems['payments[0].iban'] ?? '');
    }

    public function testAmountReasons(): void
    {
        $cases = ['0.00' => 'greater than zero', '-1.00' => 'negative', '10.001' => 'decimals', 'abc' => 'not a decimal'];
        foreach ($cases as $amount => $reason) {
            $problems = self::problems(static fn() => self::make([self::pay('A', $amount)]));
            self::assertStringContainsString($reason, $problems['payments[0].amount'] ?? '');
        }
        $problems = self::problems(static fn() => self::make([new Payment(new Account('A', 'NL91ABNA0417164300'), -5, '2024-05-02')]));
        self::assertStringContainsString('negative', $problems['payments[0].amount'] ?? '');
        $problems = self::problems(static fn() => self::make([new Payment(new Account('A', 'NL91ABNA0417164300'), 0, '2024-05-02')]));
        self::assertStringContainsString('greater than zero', $problems['payments[0].amount'] ?? '');
        $problems = self::problems(static fn() => self::make([new Payment(new Account('A', 'NL91ABNA0417164300'), 100000000000, '2024-05-02')]));
        self::assertStringContainsString('too large', $problems['payments[0].amount'] ?? '');
    }

    public function testIntegerCentsAndShortDecimals(): void
    {
        $xml = self::make([
            new Payment(new Account('A', 'NL91ABNA0417164300'), 12345, '2024-05-02'),
            self::pay('B', '7', '2024-05-02'),
            self::pay('C', '0.5', '2024-05-02'),
        ])->toXml();
        self::assertStringContainsString('>123.45</InstdAmt>', $xml);
        self::assertStringContainsString('>7.00</InstdAmt>', $xml);
        self::assertStringContainsString('>0.50</InstdAmt>', $xml);
        self::assertStringContainsString('<CtrlSum>130.95</CtrlSum>', $xml);
    }

    public function testOnlyEuroIsAccepted(): void
    {
        $usd = new Payment(new Account('A', 'NL91ABNA0417164300'), '1.00', '2024-05-02', null, null, 'USD');
        $problems = self::problems(static fn() => self::make([$usd]));
        self::assertSame('must be EUR', $problems['payments[0].currency'] ?? '');
    }

    public function testNamesAreConvertedAndCutOnlyWhenTheOptionIsOn(): void
    {
        $long = str_repeat('A', 80);
        $problems = self::problems(static fn() => self::make([self::pay($long)]));
        self::assertStringContainsString('longer than 70', $problems['payments[0].name'] ?? '');
        $xml = self::make([self::pay($long)], TransferFile::PAIN_001_001_09, true)->toXml();
        self::assertStringContainsString('<Nm>' . str_repeat('A', 70) . '</Nm>', $xml);
        self::assertStringContainsString('<Nm>O&apos;Neil</Nm>', self::make([self::pay("O'Neil")])->toXml());
    }

    public function testRemainingFieldChecks(): void
    {
        $badBic = new Payment(new Account('A', 'NL91ABNA0417164300', 'bad'), '1.00', '2024-05-02', null, str_repeat('x', 141));
        $problems = self::problems(static fn() => self::make([$badBic, self::pay('A', '1.00', '2024-02-30'), self::pay('A', '1.00', 'tomorrow')]));
        self::assertArrayHasKey('payments[0].bic', $problems);
        self::assertArrayHasKey('payments[0].remittance', $problems);
        self::assertArrayHasKey('payments[1].executionDate', $problems);
        self::assertArrayHasKey('payments[2].executionDate', $problems);

        $problems = self::problems(static fn() => self::make([new Payment(new Account('A', 'NL91ABNA0417164300'), '1.00', '2024-05-02', null, null, 'EUR', new Account('', 'DE00'))]));
        self::assertArrayHasKey('payments[0].debtor.name', $problems);
        self::assertArrayHasKey('payments[0].debtor.iban', $problems);
    }

    public function testFileLevelChecks(): void
    {
        $now = new \DateTimeImmutable('2024-05-01T09:30:00+00:00');
        $debtor = new Account('', 'DE00');
        $problems = self::problems(static fn() => new TransferFile('has space', $now, '', $debtor, [], '1'));
        self::assertSame(['version', 'messageId', 'initiatingParty', 'debtor.name', 'debtor.iban', 'payments'], array_keys($problems));
        $problems = self::problems(static fn() => self::make([self::pay()], 'pain.001.001.09', false, new Account('A', 'NL91ABNA0417164300', 'x')));
        self::assertArrayHasKey('debtor.bic', $problems);
        $problems = self::problems(static fn() => new TransferFile(str_repeat('M', 29), $now, 'A', self::debtor(), [self::pay()]));
        self::assertArrayHasKey('messageId', $problems);
    }

    public function testLimits(): void
    {
        try {
            self::make(array_fill(0, 10001, self::pay()));
            self::fail('expected InvalidTransferFile');
        } catch (InvalidTransferFile $e) {
            self::assertSame('too_many_payments', $e->getErrorCode());
        }
        $usd = new Payment(new Account('A', 'NL91ABNA0417164300'), '1.00', '2024-05-02', null, null, 'USD');
        $problems = self::problems(static fn() => self::make(array_fill(0, 150, $usd)));
        self::assertCount(100, $problems);
    }

    public function testDebtorWithoutBicIsWrittenAsNotProvided(): void
    {
        $now = new \DateTimeImmutable('2024-05-01T11:30:00+02:00');
        $xml = new TransferFile('M1', $now, 'A', new Account('A', 'NL91ABNA0417164300'), [self::pay()])->toXml();
        self::assertStringContainsString('<DbtrAgt><FinInstnId><Othr><Id>NOTPROVIDED</Id></Othr></FinInstnId></DbtrAgt>', $xml);
        self::assertStringContainsString('<CreDtTm>2024-05-01T09:30:00Z</CreDtTm>', $xml);
    }

    public function testIdentifiersFollowTheSlashRule(): void
    {
        $now = new \DateTimeImmutable('2024-05-01T09:30:00+00:00');
        foreach (['/M1', 'M1/', 'M//1'] as $id) {
            $problems = self::problems(static fn() => new TransferFile($id, $now, 'A', self::debtor(), [self::pay()]));
            self::assertSame(['messageId'], array_keys($problems), $id);
            $problems = self::problems(static fn() => self::make([self::pay(endToEndId: $id)]));
            self::assertSame(['payments[0].endToEndId'], array_keys($problems), $id);
        }
        self::assertStringContainsString('<EndToEndId>E/1</EndToEndId>', self::make([self::pay(endToEndId: 'E/1')])->toXml());
    }

    public function testEmptyEndToEndIdIsRefused(): void
    {
        $problems = self::problems(static fn() => self::make([self::pay(endToEndId: '')]));
        self::assertSame(['payments[0].endToEndId'], array_keys($problems));
    }

    private static function debtor(): Account
    {
        return new Account('Acme GmbH', 'DE89370400440532013000', 'COBADEFFXXX');
    }

    /**
     * @param list<Payment> $payments
     */
    private static function make(array $payments, string $version = TransferFile::PAIN_001_001_09, bool $truncate = false, ?Account $debtor = null): TransferFile
    {
        return new TransferFile('MSG-0001', new \DateTimeImmutable('2024-05-01T09:30:00+00:00'), 'Acme GmbH', $debtor ?? self::debtor(), $payments, $version, $truncate);
    }

    private static function pay(string $name = 'Jane Roe', string $amount = '1.00', string $date = '2024-05-02', ?string $endToEndId = null): Payment
    {
        return new Payment(new Account($name, 'FR1420041010050500013M02606'), $amount, $date, $endToEndId);
    }

    /**
     * @return list<Payment>
     */
    private static function two(): array
    {
        return [
            new Payment(new Account("M\u{00fc}ller & S\u{00f6}hne", 'GB82WEST12345698765432', 'NWBKGB2L'), '100.10', '2024-05-02', 'INV-1', 'Invoice 1'),
            new Payment(new Account('Jane Roe', 'FR1420041010050500013M02606'), '50.05', '2024-05-02'),
        ];
    }

    /**
     * @param callable(): mixed $build
     *
     * @return array<string, string>
     */
    private static function problems(callable $build): array
    {
        try {
            $build();
        } catch (InvalidTransferFile $e) {
            return $e->getProblems();
        }
        self::fail('expected InvalidTransferFile');
    }

    /**
     * @return list<string>
     */
    private static function filtered(\DOMXPath $xpath, string $query): array
    {
        $list = $xpath->query($query);
        self::assertInstanceOf(\DOMNodeList::class, $list);
        $names = [];
        foreach ($list as $node) {
            $names[] = (string) $node->localName;
        }

        return $names;
    }
}
