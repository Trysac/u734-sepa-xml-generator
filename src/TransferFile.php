<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * A validated SEPA credit transfer file (pain.001) that renders to XML.
 */
final class TransferFile
{
    /** Version pain.001.001.09. */
    public const string PAIN_001_001_09 = 'pain.001.001.09';

    /** Version pain.001.001.03. */
    public const string PAIN_001_001_03 = 'pain.001.001.03';

    /** Largest number of payments in one file. */
    public const int MAX_PAYMENTS = 10000;

    private const int MAX_PROBLEMS = 100;

    private readonly string $xml;

    /**
     * Validates every payment and builds the file.
     *
     * @param string $messageId message identifier, 1 to 28 characters of the SEPA set without spaces
     * @param \DateTimeImmutable $createdAt creation time, written in UTC
     * @param string $initiatingParty name of the initiating party
     * @param Account $debtor default debtor account
     * @param list<Payment> $payments the payments
     * @param string $version pain.001.001.09 or pain.001.001.03
     * @param bool $truncateNames cut names at 70 characters instead of refusing them
     *
     * @throws InvalidTransferFile with every problem keyed by path, for example payments[0].iban
     */
    public function __construct(
        string $messageId,
        \DateTimeImmutable $createdAt,
        string $initiatingParty,
        Account $debtor,
        array $payments,
        string $version = self::PAIN_001_001_09,
        bool $truncateNames = false,
    ) {
        if (count($payments) > self::MAX_PAYMENTS) {
            throw new InvalidTransferFile('too many payments, the limit is 10000', [], 'too_many_payments');
        }
        /** @var array<string, string> $problems */
        $problems = [];
        $v09 = self::PAIN_001_001_09 === $version;
        if (!$v09 && self::PAIN_001_001_03 !== $version) {
            self::note($problems, 'version', 'must be pain.001.001.09 or pain.001.001.03');
        }
        if (1 !== preg_match('/^[A-Za-z0-9\/\-?:().,\'+]{1,28}\z/', $messageId)) {
            self::note($problems, 'messageId', 'must be 1 to 28 characters of the SEPA set without spaces');
        }
        self::checkSlashes($messageId, 'messageId', $problems);
        $initiator = self::clean($initiatingParty, 70, $truncateNames, 'initiatingParty', $problems);
        $fileDebtor = self::account($debtor, 'debtor', $truncateNames, $problems);
        if ([] === $payments) {
            self::note($problems, 'payments', 'at least one payment is required');
        }

        /** @var array<string, array{date: string, debtor: array{name: string, iban: string, bic: string|null}, cents: int, txs: list<string>}> $groups */
        $groups = [];
        $total = 0;
        $count = 0;
        foreach ($payments as $index => $payment) {
            $path = sprintf('payments[%d]', $index);
            $creditor = self::account($payment->creditor, $path, $truncateNames, $problems);
            $payDebtor = null === $payment->debtor ? $fileDebtor : self::account($payment->debtor, $path . '.debtor', $truncateNames, $problems);
            if ('EUR' !== $payment->currency) {
                self::note($problems, $path . '.currency', 'must be EUR');
            }
            $cents = 0;
            try {
                $cents = self::cents($payment->amount);
            } catch (InvalidTransferFile $e) {
                self::note($problems, $path . '.amount', $e->getMessage());
            }
            $date = $payment->executionDate;
            if (!self::validDate($date)) {
                self::note($problems, $path . '.executionDate', 'must be a valid date as YYYY-MM-DD');
            }
            $endToEnd = null === $payment->endToEndId ? 'NOTPROVIDED' : self::clean($payment->endToEndId, 35, false, $path . '.endToEndId', $problems);
            self::checkSlashes($endToEnd, $path . '.endToEndId', $problems);
            $remittance = null === $payment->remittance ? null : self::clean($payment->remittance, 140, false, $path . '.remittance', $problems);
            if ([] !== $problems) {
                continue;
            }
            $agentTag = $v09 ? 'BICFI' : 'BIC';
            $tx = self::tag(
                'CdtTrfTxInf',
                self::tag('PmtId', self::tag('EndToEndId', self::esc($endToEnd)))
                . self::tag('Amt', self::tag('InstdAmt', self::money($cents), ' Ccy="EUR"'))
                . self::agent('CdtrAgt', $creditor['bic'], $agentTag, false)
                . self::tag('Cdtr', self::tag('Nm', self::esc($creditor['name'])))
                . self::tag('CdtrAcct', self::tag('Id', self::tag('IBAN', $creditor['iban'])))
                . (null === $remittance ? '' : self::tag('RmtInf', self::tag('Ustrd', self::esc($remittance))))
            );
            $key = $date . '|' . $payDebtor['iban'];
            if (!isset($groups[$key])) {
                $groups[$key] = ['date' => $date, 'debtor' => $payDebtor, 'cents' => 0, 'txs' => []];
            }
            $groups[$key]['cents'] += $cents;
            $groups[$key]['txs'][] = $tx;
            $total += $cents;
            ++$count;
        }
        if ([] !== $problems) {
            throw InvalidTransferFile::fromProblems($problems);
        }

        $agentTag = $v09 ? 'BICFI' : 'BIC';
        $blocks = '';
        $number = 0;
        foreach ($groups as $group) {
            ++$number;
            $date = $v09 ? self::tag('ReqdExctnDt', self::tag('Dt', $group['date'])) : self::tag('ReqdExctnDt', $group['date']);
            $blocks .= self::tag(
                'PmtInf',
                self::tag('PmtInfId', sprintf('%s-%d', self::esc($messageId), $number))
                . self::tag('PmtMtd', 'TRF')
                . self::tag('NbOfTxs', (string) count($group['txs']))
                . self::tag('CtrlSum', self::money($group['cents']))
                . self::tag('PmtTpInf', self::tag('SvcLvl', self::tag('Cd', 'SEPA')))
                . $date
                . self::tag('Dbtr', self::tag('Nm', self::esc($group['debtor']['name'])))
                . self::tag('DbtrAcct', self::tag('Id', self::tag('IBAN', $group['debtor']['iban'])))
                . self::agent('DbtrAgt', $group['debtor']['bic'], $agentTag, true)
                . self::tag('ChrgBr', 'SLEV')
                . implode('', $group['txs'])
            );
        }
        $header = self::tag(
            'GrpHdr',
            self::tag('MsgId', self::esc($messageId))
            . self::tag('CreDtTm', $createdAt->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\\TH:i:s\\Z'))
            . self::tag('NbOfTxs', (string) $count)
            . self::tag('CtrlSum', self::money($total))
            . self::tag('InitgPty', self::tag('Nm', self::esc($initiator)))
        );
        $namespace = 'urn:iso:std:iso:20022:tech:xsd:' . $version;
        $this->xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . self::tag('Document', self::tag('CstmrCdtTrfInitn', $header . $blocks), ' xmlns="' . $namespace . '"') . "\n";
    }

    /**
     * Returns the XML document; the bytes depend only on the constructor arguments.
     */
    public function toXml(): string
    {
        return $this->xml;
    }

    /**
     * @param array<string, string> $problems
     */
    private static function note(array &$problems, string $path, string $message): void
    {
        if (count($problems) < self::MAX_PROBLEMS) {
            $problems[$path] = $message;
        }
    }

    /**
     * Applies the EPC rule for slashes in identifiers.
     *
     * @param array<string, string> $problems
     */
    private static function checkSlashes(string $identifier, string $path, array &$problems): void
    {
        if (str_starts_with($identifier, '/') || str_ends_with($identifier, '/') || str_contains($identifier, '//')) {
            self::note($problems, $path, 'must not start or end with a slash or contain two slashes in a row');
        }
    }

    /**
     * @param array<string, string> $problems
     */
    private static function clean(string $value, int $max, bool $truncate, string $path, array &$problems): string
    {
        try {
            return SepaText::convert($value, $max, $truncate);
        } catch (InvalidTransferFile $e) {
            self::note($problems, $path, $e->getMessage());

            return '';
        }
    }

    /**
     * @param array<string, string> $problems
     *
     * @return array{name: string, iban: string, bic: string|null}
     */
    private static function account(Account $account, string $prefix, bool $truncate, array &$problems): array
    {
        $name = self::clean($account->name, 70, $truncate, $prefix . '.name', $problems);
        $iban = '';
        try {
            $iban = Iban::parse($account->iban)->value;
        } catch (InvalidIban $e) {
            self::note($problems, $prefix . '.iban', $e->getMessage());
        }
        $bic = null;
        if (null !== $account->bic) {
            if (1 === preg_match('/^[A-Z]{6}[A-Z0-9]{2}(?:[A-Z0-9]{3})?\z/', $account->bic)) {
                $bic = $account->bic;
            } else {
                self::note($problems, $prefix . '.bic', 'is not a valid BIC');
            }
        }

        return ['name' => $name, 'iban' => $iban, 'bic' => $bic];
    }

    private static function cents(int|string $amount): int
    {
        if (is_int($amount)) {
            $cents = $amount;
        } else {
            if (1 !== preg_match('/^(-?)(\d{1,9})(?:\.(\d+))?\z/', $amount, $m)) {
                throw new InvalidTransferFile('amount is not a decimal number', [], 'amount_format');
            }
            $fraction = $m[3] ?? '';
            if (strlen($fraction) > 2) {
                throw new InvalidTransferFile('amount has more than 2 decimals', [], 'amount_decimals');
            }
            $cents = (int) $m[2] * 100 + (int) str_pad($fraction, 2, '0');
            if ('-' === $m[1]) {
                $cents = -$cents;
            }
        }
        if ($cents < 0) {
            throw new InvalidTransferFile('amount must not be negative', [], 'amount_negative');
        }
        if (0 === $cents) {
            throw new InvalidTransferFile('amount must be greater than zero', [], 'amount_zero');
        }
        if ($cents > 99999999999) {
            throw new InvalidTransferFile('amount is too large', [], 'amount_too_large');
        }

        return $cents;
    }

    private static function money(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    private static function validDate(string $date): bool
    {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        return false !== $parsed && $parsed->format('Y-m-d') === $date;
    }

    private static function agent(string $tag, ?string $bic, string $bicTag, bool $fallback): string
    {
        if (null !== $bic) {
            return self::tag($tag, self::tag('FinInstnId', self::tag($bicTag, $bic)));
        }
        if ($fallback) {
            return self::tag($tag, self::tag('FinInstnId', self::tag('Othr', self::tag('Id', 'NOTPROVIDED'))));
        }

        return '';
    }

    private static function tag(string $name, string $inner, string $attributes = ''): string
    {
        return '<' . $name . $attributes . '>' . $inner . '</' . $name . '>';
    }

    private static function esc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
