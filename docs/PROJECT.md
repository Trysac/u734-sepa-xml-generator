# Project record

## Objective

Generate SEPA credit transfer files in pain.001 XML from typed PHP objects, validating every payment first so that one bad value does not reject the whole file, with exact control sums and grouped payments.

## Scope

- In scope: the public API documented in [README.md](../README.md): `TransferFile`, `Payment`, `Account`, `Iban`, `SepaText`, `InvalidTransferFile` and `InvalidIban`; pain.001.001.09 and pain.001.001.03 output; IBAN checks; SEPA character set conversion; grouping by execution date and debtor account.
- Out of scope: direct debits, sending files to a bank, instant transfers and reading statements.

## Timeline

| Date | Event                                                 |
| ---- | ----------------------------------------------------- |
| 2026 | Repository created from the factory utility template. |

## Effort metrics

Measured values only; a value that has not been measured stays "pending measurement".

| Metric                  | Value               |
| ----------------------- | ------------------- |
| Tokens (input / output) | 373953 / 70563      |
| Hours (human)           | pending measurement |
| Cost (USD)              | 0.5249              |
