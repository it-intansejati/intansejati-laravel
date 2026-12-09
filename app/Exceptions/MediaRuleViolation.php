<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A media library rule was violated (invalid image, media still in use).
 * The message is safe to show to the admin user.
 */
class MediaRuleViolation extends RuntimeException {}
