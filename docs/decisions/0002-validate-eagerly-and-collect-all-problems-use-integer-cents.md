# Validate eagerly and collect all problems; use integer cents

Status: accepted (generated, pending human review)

## Context

A bank rejects a whole payment file for one bad IBAN, one forbidden character or a control sum off by a cent. Users need every problem at once, and totals must be exact and reproducible.

## Decision

Payment and Account are plain value objects. TransferFile validates all of them in its constructor, collects problems keyed by path (payments[0].iban), and renders the XML once with integer-cent arithmetic, group by execution date and debtor IBAN, and caller-supplied message id and time.

## Consequences

Errors are complete and exact, and output bytes are reproducible. A built TransferFile is always valid. The cost is that construction does all the work, the problem list is capped at 100, and no XSD validation is bundled, so each bank must confirm the file.
