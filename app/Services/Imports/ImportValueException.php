<?php

namespace App\Services\Imports;

/** @internal A CSV cell that cannot be parsed (number, date, payment method). */
final class ImportValueException extends \Exception {}
