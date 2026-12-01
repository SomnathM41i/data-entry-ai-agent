<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A failure we can explain to the user. The message is shown on screen,
 * so keep it plain and never include technical details.
 */
class ExtractionFailed extends RuntimeException
{
}
