<?php

namespace App\Exceptions\Site;

use InvalidArgumentException;

/**
 * Something the person entered can't be saved. The message is shown to them as it is,
 * and the page they came from opens again (see bootstrap/exceptions.php).
 */
class UserError extends InvalidArgumentException {}
