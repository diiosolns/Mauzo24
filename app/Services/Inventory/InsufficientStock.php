<?php

namespace App\Services\Inventory;

/** Raised when an issue would make stock negative and the business does not allow it. */
class InsufficientStock extends \RuntimeException {}
