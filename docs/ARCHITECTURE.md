# Architecture

`sepa-xml-generator` turns typed PHP objects into a pain.001 credit transfer file. It has no I/O and no runtime dependencies.

## Components

- `Iban`: parses and validates an IBAN (input length, format, country length table, mod-97 checksum) and stores the compact upper-case form in `value`. Throws `InvalidIban`.
- `SepaText`: converts UTF-8 text to the SEPA character set, enforces a maximum length and optionally truncates it. Throws `InvalidTransferFile` with a code.
- `Account` and `Payment`: immutable value objects that are not validated on their own, so that all problems of a file can be reported together. `Payment` refuses non-integer, non-string amounts with `TypeError`.
- `TransferFile`: validates the whole input in its constructor, collecting problems by path (at most 100), then renders the XML once. `toXml()` returns the stored string.
- `InvalidTransferFile`: the base error, with `getErrorCode()` and `getProblems()`. `InvalidIban` extends it.

## Decisions

- Money is handled as integer cents. Control sums are sums of integers formatted with two decimals, so there is no float rounding.
- Payments are grouped by execution date and debtor IBAN, in order of first appearance.
- Version 09 writes `BICFI` and wraps dates in `Dt`; version 03 writes `BIC` and a bare date.
- A debtor without BIC is written with `NOTPROVIDED` in `Othr`; a creditor without BIC has no agent element.
- The XML is built as a string with escaping (`htmlspecialchars` with `ENT_XML1`). The document is a deterministic function of the constructor arguments.
- The XSD is not bundled. Element order follows the standard and is tested, but each bank must confirm the file.
