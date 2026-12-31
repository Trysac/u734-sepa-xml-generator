# Testing

## Running

```sh
php vendor/bin/phpunit   # PHPUnit tests, property tests included
php scripts/check.php    # the quality gates
```

## Policy

- Tests exercise the public API and assert returned values, thrown exceptions (`expectException`), exception messages and error codes.
- Property tests state invariants: generated German IBANs are accepted and a single-digit change is refused; the control sum equals the exact sum of the amounts. They use `Random\Randomizer` over a seeded `Mt19937` engine, so every run checks the same cases.
- Tests use no network and no wall clock; they do not depend on order.

## Test files

- `tests/IbanTest.php`: public example IBANs for DE, GB, FR, NL, ES and IT; space removal and upper-casing; wrong checksum; per-country length; malformed input (unknown country, format, empty, too long, trailing newline).
- `tests/IbanPropertiesTest.php`: 50 seeded random German IBANs are accepted; a changed digit is refused with a checksum message.
- `tests/SepaTextTest.php`: transliteration of umlauts, sharp s, accents, ampersand and tabs; truncation only when asked; exact length accepted; `isAllowed`; refusal of blank, non-SEPA, invalid UTF-8 and too long text.
- `tests/TransferFileTest.php`: byte equality with `tests/fixtures/two-payments.xml` (version 09) and `tests/fixtures/two-payments-pain.001.001.03.xml` (version 03); child order of `PmtInf` and `CdtTrfTxInf` checked with DOM; grouping by date and debtor; `EndToEndId` limits and `NOTPROVIDED`; collection of several problems in one error; amount reasons; integer cents; currency; name limits and the `truncateNames` option; BIC, remittance and date checks; file-level checks; payment and problem limits; `NOTPROVIDED` debtor agent and UTC creation time.
- `tests/TransferFilePropertiesTest.php`: the control sum and the number of transactions are exact for seeded random payment sets.
- `tests/InvalidTransferFileTest.php`: error code, problems and previous exception; `fromProblems`; `InvalidIban` is a transfer file error; `TypeError` for float and boolean amounts; `Payment` keeps its values.

## Fixtures

Golden files are in `tests/fixtures/` and are read with `__DIR__ . '/fixtures/...'`.

## Layout

Tests live in `tests/` in the namespace `Trysac\SepaXmlGenerator\Tests`, one `*Test.php` class per area.
