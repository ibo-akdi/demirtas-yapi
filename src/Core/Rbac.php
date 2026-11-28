<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Rol → yetki matrisi. Menü görünürlüğü de, sunucu tarafı engelleme de buradan okunur;
 * böylece "ekranda gizli ama URL ile erişilebilir" açığı oluşmaz.
 */
final class Rbac
{
    public const ROLES = [
        'patron'   => 'Patron',
        'muhasebe' => 'Muhasebe',
        'depo'     => 'Depo',
        'satisci'  => 'Satışçı',
    ];

    /** yetki => izinli roller */
    private const MATRIX = [
        'dashboard.view'      => ['patron'],
        'ai.use'              => ['patron'],
        'orders.approve'      => ['patron'],
        'users.manage'        => ['patron'],
        'audit.view'          => ['patron'],

        'accounts.view'       => ['patron', 'muhasebe', 'satisci'], // satışçı yalnız kendi carilerini görür
        'accounts.edit'       => ['patron', 'muhasebe'],
        'accounts.statement'  => ['patron', 'muhasebe', 'satisci'],
        'reports.aging'       => ['patron', 'muhasebe'],
        'reports.fx'          => ['patron', 'muhasebe'],
        'reports.cashflow'    => ['patron', 'muhasebe'],

        'products.view'       => ['patron', 'muhasebe', 'depo', 'satisci'],
        'products.edit'       => ['patron', 'muhasebe'],
        'stock.view'          => ['patron', 'muhasebe', 'depo'],
        'stock.transfer'      => ['patron', 'depo'],
        'stock.count'         => ['patron', 'depo'],

        'orders.view'         => ['patron', 'muhasebe', 'depo', 'satisci'],
        'orders.create'       => ['patron', 'muhasebe', 'satisci'],
        'orders.cancel'       => ['patron', 'muhasebe'],
        'dispatch.create'     => ['patron', 'depo'],
        'dispatch.view'       => ['patron', 'muhasebe', 'depo'],
        'invoices.view'       => ['patron', 'muhasebe'],
        'invoices.create'     => ['patron', 'muhasebe'],
        'payments.view'       => ['patron', 'muhasebe'],
        'payments.create'     => ['patron', 'muhasebe'],
        'cheques.manage'      => ['patron', 'muhasebe'],
        'rates.manage'        => ['patron', 'muhasebe'],

        'import.run'          => ['patron', 'muhasebe'],
        'demo_requests.view'  => ['patron'],
    ];

    public static function can(?array $user, string $permission): bool
    {
        if (!$user) {
            return false;
        }
        $roles = self::MATRIX[$permission] ?? null;
        if ($roles === null) {
            throw new \LogicException("Tanımsız yetki: $permission");
        }
        return in_array($user['role'], $roles, true);
    }

    public static function permissions(): array
    {
        return self::MATRIX;
    }
}
