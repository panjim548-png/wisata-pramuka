<?php
declare(strict_types=1);

namespace App;

use RuntimeException;

final class LegacyRedirectException extends RuntimeException
{
    public function __construct(public readonly string $target)
    {
        parent::__construct('Legacy application redirect.');
    }
}
