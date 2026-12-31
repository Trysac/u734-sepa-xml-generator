<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * A validated IBAN in its compact upper-case form.
 */
final class Iban implements \Stringable
{
    /** Longest accepted input in bytes, spaces included. */
    public const int MAX_INPUT_LENGTH = 64;

    private const array LENGTHS = [
        'AD' => 24, 'AT' => 20, 'BE' => 16, 'BG' => 22, 'CH' => 21, 'CY' => 28, 'CZ' => 24,
        'DE' => 22, 'DK' => 18, 'EE' => 20, 'ES' => 24, 'FI' => 18, 'FR' => 27, 'GB' => 22,
        'GI' => 23, 'GR' => 27, 'HR' => 21, 'HU' => 28, 'IE' => 22, 'IS' => 26, 'IT' => 27,
        'LI' => 21, 'LT' => 20, 'LU' => 20, 'LV' => 21, 'MC' => 27, 'MT' => 31, 'NL' => 18,
        'NO' => 15, 'PL' => 28, 'PT' => 25, 'RO' => 24, 'SE' => 24, 'SI' => 19, 'SK' => 24,
        'SM' => 27, 'VA' => 22,
    ];

    /** The compact upper-case IBAN. */
    public readonly string $value;

    private function __construct(string $value)
    {
        $this->value = $value;
    }

    /**
     * Parses and validates an IBAN; spaces are removed and letters are upper-cased.
     *
     * @param string $input the IBAN, for example "DE89 3704 0044 0532 0130 00"
     *
     * @throws InvalidIban when the format, the country, the length for the country or the checksum is wrong
     */
    public static function parse(string $input): self
    {
        if (strlen($input) > self::MAX_INPUT_LENGTH) {
            throw new InvalidIban('IBAN is too long', [], 'iban_too_long');
        }
        $iban = strtoupper(str_replace(' ', '', $input));
        if (1 !== preg_match('/^[A-Z]{2}[0-9]{2}[A-Z0-9]{1,30}\z/', $iban)) {
            throw new InvalidIban('IBAN has an invalid format', [], 'iban_format');
        }
        $country = substr($iban, 0, 2);
        if (!isset(self::LENGTHS[$country])) {
            throw new InvalidIban('IBAN country is not supported', [], 'iban_country');
        }
        $expected = self::LENGTHS[$country];
        if (strlen($iban) !== $expected) {
            throw new InvalidIban(sprintf('IBAN length is %d, expected %d for %s', strlen($iban), $expected, $country), [], 'iban_length');
        }
        if (!self::checksumIsValid($iban)) {
            throw new InvalidIban('IBAN checksum is wrong', [], 'iban_checksum');
        }

        return new self($iban);
    }

    /**
     * Returns the compact IBAN.
     */
    public function __toString(): string
    {
        return $this->value;
    }

    private static function checksumIsValid(string $iban): bool
    {
        $rearranged = substr($iban, 4) . substr($iban, 0, 4);
        $rem = 0;
        for ($i = 0, $length = strlen($rearranged); $i < $length; ++$i) {
            $char = $rearranged[$i];
            if (ctype_digit($char)) {
                $rem = ($rem * 10 + (int) $char) % 97;
            } else {
                $rem = ($rem * 100 + ord($char) - 55) % 97;
            }
        }

        return 1 === $rem;
    }
}
