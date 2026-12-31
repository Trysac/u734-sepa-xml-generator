<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * One credit transfer. Values are validated when the TransferFile is built, so all problems are reported together.
 */
final class Payment
{
    /** The creditor. */
    public readonly Account $creditor;

    /** Integer of cents or a decimal string such as "100.10". */
    public readonly int|string $amount;

    /** Requested execution date as YYYY-MM-DD. */
    public readonly string $executionDate;

    /** Optional end-to-end identifier, at most 35 characters. */
    public readonly ?string $endToEndId;

    /** Optional unstructured remittance information, at most 140 characters. */
    public readonly ?string $remittance;

    /** Currency code, only EUR is accepted. */
    public readonly string $currency;

    /** Optional debtor that replaces the debtor of the file. */
    public readonly ?Account $debtor;

    /**
     * Creates a payment.
     *
     * @param Account $creditor the creditor
     * @param mixed $amount integer of cents or decimal string; a float is refused
     * @param string $executionDate the execution date as YYYY-MM-DD
     * @param string|null $endToEndId the end-to-end identifier, NOTPROVIDED when null
     * @param string|null $remittance the remittance information
     * @param string $currency the currency, EUR only
     * @param Account|null $debtor a debtor for this payment instead of the file debtor
     *
     * @throws \TypeError when the amount is not an integer or a string
     */
    public function __construct(
        Account $creditor,
        mixed $amount,
        string $executionDate,
        ?string $endToEndId = null,
        ?string $remittance = null,
        string $currency = 'EUR',
        ?Account $debtor = null,
    ) {
        if (!is_int($amount) && !is_string($amount)) {
            throw new \TypeError('amount must be an integer of cents or a decimal string, ' . get_debug_type($amount) . ' given');
        }
        $this->creditor = $creditor;
        $this->amount = $amount;
        $this->executionDate = $executionDate;
        $this->endToEndId = $endToEndId;
        $this->remittance = $remittance;
        $this->currency = $currency;
        $this->debtor = $debtor;
    }
}
