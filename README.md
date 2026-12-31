# sepa-xml-generator

Generates SEPA credit transfer files in pain.001 XML from typed PHP objects, with IBAN checks, exact totals and grouped payments.

A bank rejects the whole payment file for one invalid IBAN, one forbidden character or a control sum that is off by a cent. This library validates every payment first, reports all problems together, and writes the file with exact integer-cent totals and the element order of the standard.

## Install

The package is not published on Packagist yet. Install it from the repository:

```
composer config repositories.sepa vcs https://github.com/Trysac/u734-sepa-xml-generator
composer require trysac/u734-sepa-xml-generator:dev-main
```

Requires PHP 8.4 or newer. No runtime dependencies.

## Usage

```php
<?php
require 'vendor/autoload.php';
use Trysac\SepaXmlGenerator\{Account, Payment, TransferFile};

$file = new TransferFile('MSG-0001', new DateTimeImmutable('2024-05-01T09:30:00+00:00'), 'Acme GmbH',
    new Account('Acme GmbH', 'DE89 3704 0044 0532 0130 00'),
    [new Payment(new Account('Jane Roe', 'FR1420041010050500013M02606'), '50.05', '2024-05-02')]);
echo $file->toXml();
```

## Public API

- `new TransferFile(string $messageId, DateTimeImmutable $createdAt, string $initiatingParty, Account $debtor, array $payments, string $version = TransferFile::PAIN_001_001_09, bool $truncateNames = false)` with `toXml(): string`.
- `new Payment(Account $creditor, mixed $amount, string $executionDate, ?string $endToEndId = null, ?string $remittance = null, string $currency = 'EUR', ?Account $debtor = null)`.
- `new Account(string $name, string $iban, ?string $bic = null)`.
- `Iban::parse(string $input): Iban`, with the property `value` and `__toString()`.
- `SepaText::convert(string $text, ?int $maxLength = null, bool $truncate = false): string` and `SepaText::isAllowed(string $text): bool`.
- Errors: `InvalidTransferFile` (base error, with `getProblems()` keyed by path and `getErrorCode()`) and `InvalidIban`, which extends it.

Options and behaviour:

- Versions: `TransferFile::PAIN_001_001_09` (default, namespace `urn:iso:std:iso:20022:tech:xsd:pain.001.001.09`) and `TransferFile::PAIN_001_001_03`.
- Amounts: integers of cents or decimal strings with at most 2 decimals. A float or a boolean throws `TypeError`. Zero, negative values and more than 2 decimals are refused with their reason. The currency must be `EUR`.
- Identifiers: the message identifier and the creation time are arguments, so two runs with the same arguments give identical bytes. The creation time is written in UTC.
- `EndToEndId`: at most 35 characters; `NOTPROVIDED` when missing. An empty text is refused; pass `null` to leave it out.
- Slashes: the message identifier and the `EndToEndId` must not start or end with `/` nor contain `//`.
- Grouping: one `PmtInf` block per execution date and debtor account, in order of first appearance, each with its own `NbOfTxs` and `CtrlSum`.
- Errors: all problems of a file are collected, keyed by path such as `payments[0].iban` and `payments[3].amount`. At most 100 problems are kept.
- Limits: 10000 payments per file; 1024 bytes per text; 64 bytes per IBAN input (spaces included); message identifier 1 to 28 characters; names 70 characters; remittance information 140 characters.
- IBAN: the length is checked per country from a table of SEPA countries, then the mod-97 checksum.

## Character set

Names and references use the SEPA character set (`A-Z a-z 0-9 / - ? : ( ) . , ' +` and space). Other text is converted; names are cut at 70 characters only when the `truncateNames` option is on, otherwise they are refused.

| Input | Written as |
|---|---|
| ae, oe, ue umlauts (lower case) | `ae`, `oe`, `ue` |
| Upper case umlauts | `Ae`, `Oe`, `Ue` |
| sharp s | `ss` |
| `&` | `+` |
| common accented letters (e, a, c, i, n, o, u) | the plain letter |
| euro sign | `E` |
| `"` | `'` |
| `_` | `-` |
| tab, line break | space |

For example `Müller & Söhne` is written as `Mueller + Soehne`. Any other character is refused.

## Out of scope

Direct debits, sending files to a bank, instant transfers and reading statements.

## Status

The official XSD schema is not bundled or downloaded, so schema validation has not been run. Each bank must confirm the generated file. Output is checked against two fixtures (`tests/fixtures/two-payments.xml` for version 09 and `tests/fixtures/two-payments-pain.001.001.03.xml` for version 03) and against the child order of `PmtInf` and `CdtTrfTxInf`. Every IBAN in the examples is a public example number.

See [SECURITY.md](docs/SECURITY.md) for the threat model and its limits.

## How to verify

```
composer install
php vendor/bin/phpunit
php scripts/check.php
```

## License

MIT.
