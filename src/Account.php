<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * A party with an account: a name, an IBAN and an optional BIC. Validation happens in TransferFile.
 */
final class Account
{
    /** Name of the account holder. */
    public readonly string $name;

    /** IBAN as given, spaces allowed. */
    public readonly string $iban;

    /** Optional BIC of the bank. */
    public readonly ?string $bic;

    /**
     * Creates an account.
     *
     * @param string $name the account holder name
     * @param string $iban the IBAN, spaces allowed
     * @param string|null $bic the optional BIC
     */
    public function __construct(string $name, string $iban, ?string $bic = null)
    {
        $this->name = $name;
        $this->iban = $iban;
        $this->bic = $bic;
    }
}
