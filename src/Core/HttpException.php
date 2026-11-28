<?php
declare(strict_types=1);

namespace App\Core;

final class HttpException extends \RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message ?: match ($status) {
            403 => 'Bu işlem için yetkiniz yok.',
            404 => 'Sayfa bulunamadı.',
            419 => 'Oturum süresi doldu veya form geçersiz. Sayfayı yenileyip tekrar deneyin.',
            default => 'Hata',
        });
    }
}
