<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An RFQ workflow rule was violated (invalid status transition, ineligible PIC, unavailable attachment).
 * The message is safe to show to the admin user.
 */
class RfqRuleViolation extends RuntimeException {}
