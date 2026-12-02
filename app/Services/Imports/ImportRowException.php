<?php

namespace App\Services\Imports;

use RuntimeException;

/** A record the domain service refused during an import; carries the CSV line number. */
final class ImportRowException extends RuntimeException
{
    public function __construct(public int $line, string $message)
    {
        parent::__construct($message);
    }
}
