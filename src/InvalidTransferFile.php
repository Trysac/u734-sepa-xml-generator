<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * Base error of the library: the input cannot be turned into a valid transfer file.
 */
class InvalidTransferFile extends \InvalidArgumentException
{
    /** @var array<string, string> */
    private readonly array $problems;

    private readonly string $errorCode;

    /**
     * Creates the error.
     *
     * @param string $message a short message that never embeds more than a few characters of input
     * @param array<string, string> $problems problems keyed by the path of the faulty field
     * @param string $errorCode a stable machine-readable code
     */
    public function __construct(string $message, array $problems = [], string $errorCode = 'invalid_transfer_file', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->problems = $problems;
        $this->errorCode = $errorCode;
    }

    /**
     * Builds the error of a whole file from every collected problem.
     *
     * @param array<string, string> $problems problems keyed by field path
     */
    public static function fromProblems(array $problems): self
    {
        $parts = [];
        foreach ($problems as $path => $message) {
            $parts[] = $path . ': ' . $message;
        }

        return new self(count($problems) . ' problem(s) in the transfer file: ' . implode('; ', $parts), $problems);
    }

    /**
     * Returns the problems keyed by field path, for example payments[0].iban.
     *
     * @return array<string, string>
     */
    public function getProblems(): array
    {
        return $this->problems;
    }

    /**
     * Returns the stable machine-readable code of the error.
     */
    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
