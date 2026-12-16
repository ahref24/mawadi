<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when a reading or billing action would violate a Mawadi billing rule.
 */
class BillingRuleException extends RuntimeException {}
