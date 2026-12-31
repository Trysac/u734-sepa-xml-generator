<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * Conversion of free text to the SEPA character set.
 */
final class SepaText
{
    /** Longest accepted input in bytes. */
    public const int MAX_INPUT_LENGTH = 1024;

    private const array MAP = [
        "\u{00e4}" => 'ae', "\u{00f6}" => 'oe', "\u{00fc}" => 'ue', "\u{00c4}" => 'Ae', "\u{00d6}" => 'Oe', "\u{00dc}" => 'Ue',
        "\u{00df}" => 'ss', '&' => '+', "\u{00e9}" => 'e', "\u{00e8}" => 'e', "\u{00ea}" => 'e', "\u{00c9}" => 'E',
        "\u{00e1}" => 'a', "\u{00e0}" => 'a', "\u{00e2}" => 'a', "\u{00e7}" => 'c', "\u{00ed}" => 'i', "\u{00f1}" => 'n',
        "\u{00f3}" => 'o', "\u{00f4}" => 'o', "\u{00fa}" => 'u', "\u{20ac}" => 'E', '"' => "'", '_' => '-',
    ];

    /**
     * Tells whether the text only uses the SEPA character set.
     *
     * @param string $text the text to check
     */
    public static function isAllowed(string $text): bool
    {
        return 1 === preg_match('/^[A-Za-z0-9\/\-?:().,\'+ ]*\z/', $text);
    }

    /**
     * Converts text to the SEPA character set and enforces a length.
     *
     * @param string $text UTF-8 text, at most 1024 bytes
     * @param int|null $maxLength maximum length of the result, or null for no limit
     * @param bool $truncate cut the result at the maximum length instead of refusing it
     *
     * @throws InvalidTransferFile when the text is too long, not UTF-8, blank, has a character that cannot be converted or exceeds the length without truncation
     */
    public static function convert(string $text, ?int $maxLength = null, bool $truncate = false): string
    {
        if (strlen($text) > self::MAX_INPUT_LENGTH) {
            throw new InvalidTransferFile('text is longer than 1024 bytes', [], 'text_too_long');
        }
        $chars = 1 === preg_match('//u', $text) ? preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) : false;
        if (false === $chars) {
            throw new InvalidTransferFile('text is not valid UTF-8', [], 'invalid_utf8');
        }
        $out = '';
        foreach ($chars as $char) {
            if (self::isAllowed($char)) {
                $out .= $char;
            } elseif (isset(self::MAP[$char])) {
                $out .= self::MAP[$char];
            } elseif ("\t" === $char || "\n" === $char || "\r" === $char) {
                $out .= ' ';
            } else {
                throw new InvalidTransferFile('text has a character that is not in the SEPA character set', [], 'unsupported_character');
            }
        }
        $out = trim($out);
        if ('' === $out) {
            throw new InvalidTransferFile('text is blank', [], 'text_blank');
        }
        if (null !== $maxLength && strlen($out) > $maxLength) {
            if (!$truncate) {
                throw new InvalidTransferFile(sprintf('text is longer than %d characters', $maxLength), [], 'text_too_long');
            }
            $out = rtrim(substr($out, 0, $maxLength));
        }

        return $out;
    }
}
