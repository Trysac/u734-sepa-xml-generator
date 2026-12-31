<?php

declare(strict_types=1);

namespace Trysac\SepaXmlGenerator;

/**
 * An IBAN failed validation (format, country, length or checksum).
 */
final class InvalidIban extends InvalidTransferFile {}
