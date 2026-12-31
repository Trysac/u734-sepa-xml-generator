# Security notes

## Threat model

`trysac/u734-sepa-xml-generator` is a library without I/O and without runtime dependencies. It builds XML strings from caller data. The risks are:

- **Untrusted input**: callers may pass hostile strings. Defended: IBAN input is limited to 64 bytes and checked by format, country length and checksum; text is limited to 1024 bytes, must be valid UTF-8 and is restricted to the SEPA character set; names, references and identifiers are length-checked; all values written into the XML are escaped with `htmlspecialchars` (`ENT_XML1 | ENT_QUOTES`, UTF-8); the file is refused when any problem is found.
- **Injection into the XML**: element names and the namespace are fixed in the code; caller data is never used as a tag or attribute name.
- **Amount manipulation**: floats and booleans are refused with `TypeError`; decimal strings are limited to 2 decimals and 9 integer digits; control sums are computed from integer cents.

Not defended:

- The library does not check that an IBAN or BIC belongs to a real, open or reachable account. The IBAN check is format, country length and checksum only; the BIC check is format only.
- The XML is not validated against the official XSD; a schema violation that the code does not test for is not detected.
- The library does not sign, encrypt or authenticate the file, and does not check the sender or the recipient.
- The message identifier and creation time are caller-supplied; the library does not guarantee uniqueness across files.
- Limits are enforced per call: at most 10000 payments per file, and at most 100 problems are reported in one error.
- The library does not defend the transport of the file to the bank.

## Reporting

To report a vulnerability, open a private advisory on the GitHub repository of the project.
