<?php
declare(strict_types=1);

namespace App\Core;

/** İş kuralı ihlali: kullanıcıya gösterilecek anlaşılır mesaj taşır. */
final class ValidationException extends \RuntimeException
{
    public function __construct(string $message, public readonly array $errors = [])
    {
        parent::__construct($message);
    }
}
