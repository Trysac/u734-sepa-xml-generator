# Stack

## Used

| Tool | Why |
|---|---|
| PHP 8.4 | Typed class constants, `declare(strict_types=1)` in every file, `Random\Randomizer` for seeded property tests. |
| Composer | Package metadata and PSR-4 autoloading for `Trysac\SepaXmlGenerator`. No runtime dependencies. |
| PHPUnit | Unit tests, data-provider tests and seeded property tests in `tests/`. |

## Discarded

| Tool | Why not |
|---|---|
| XML schema libraries | The XSD is not bundled or downloaded; the document is built as a string with escaping and tested against fixtures. |
| Float arithmetic for money | Amounts are integer cents; float values are refused. |
