<?php

namespace App\Services\Hub;

use RuntimeException;

/** Hub said no (message is safe to show) or could not be reached. */
class HubException extends RuntimeException
{
    public static function unavailable(): self
    {
        return new self('Anysio is not reachable right now. Please try again in a moment.');
    }
}
