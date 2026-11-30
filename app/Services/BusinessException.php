<?php
declare(strict_types=1);

namespace App\Services;

/** A business-rule violation that should be shown to the user (optionally tied to a form field). */
final class BusinessException extends \RuntimeException
{
    public function __construct(string $message, public readonly ?string $field = null, public readonly ?string $reason = null)
    {
        parent::__construct($message);
    }
}
