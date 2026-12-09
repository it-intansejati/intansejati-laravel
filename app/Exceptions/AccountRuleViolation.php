<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A user-management business rule was violated (e.g. removing the last Super Admin).
 * The message is safe to show to the admin user.
 */
class AccountRuleViolation extends RuntimeException {}
