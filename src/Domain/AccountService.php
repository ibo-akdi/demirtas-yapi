<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/** Cari hesaplar: kart, bakiye, ekstre, risk. */
final class AccountService
{
    public const EDITABLE = ['title', 'type', 'tax_number', 'tax_office', 'phone', 'email', 'city', 'district', 'address',
        'currency', 'risk_limit', 'risk_unlimited', 'payment_term_days', 'salesperson_id', 'sales_blocked', 'block_reason',
        'e_invoice_registered', 'is_active', 'notes'];

    public static function find(int $id): array
    {
        $a = Db::one('SELECT a.*, u.full_name AS salesperson_name FROM accounts a LEFT JOIN users u ON u.id = a.salesperson_id WHERE a.id = ?', [$id]);
        if (!$a) {
            throw new ValidationException('Cari bulunamadı.');
        }
        return $a;
    }

    /** Satışçı yalnızca kendisine atanmış carileri görebilir. */
    public static function assertVisible(array $account, array $user): void
    {
        if ($user['role'] === 'satisci' && (int) $account['salesperson_id'] !== (int) $user['id']) {
            throw new \App\Core\HttpException(403, 'Bu cari size atanmamış.');
        }
    }

    /** ['fx' => hesap dövizinde, 'try' => TL] ; pozitif = cari bize borçlu */
    public static function balance(int $id, ?string $until = null): array
    {
        $sql = 'SELECT COALESCE(SUM(debit - credit),0) fx, COALESCE(SUM(debit_try - credit_try),0) t FROM account_movements WHERE account_id = ?';
        $p = [$id];
        if ($until) {
            $sql .= ' AND movement_date <= ?';
            $p[] = $until;
        }
        $r = Db::one($sql, $p);
        return ['fx' => $r['fx'], 'try' => $r['t']];
    }

    public static function list(array $f, array $user): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['q'])) {
            $w[] = '(a.title LIKE ? OR a.code LIKE ? OR a.tax_number LIKE ?)';
            $q = '%' . $f['q'] . '%';
            array_push($p, $q, $q, $q);
        }
        if (!empty($f['type'])) {
            $w[] = 'a.type = ?';
            $p[] = $f['type'];
        }
        if (empty($f['all'])) {
            $w[] = 'a.is_active = 1';
        }
        if ($user['role'] === 'satisci') {
            $w[] = 'a.salesperson_id = ?';
            $p[] = $user['id'];
        }
        return Db::all(
            'SELECT a.id, a.code, a.title, a.type, a.city, a.district, a.currency, a.risk_limit, a.risk_unlimited, a.sales_blocked, a.is_active,
                    u.full_name salesperson_name,
                    COALESCE(SUM(m.debit - m.credit),0) balance, COALESCE(SUM(m.debit_try - m.credit_try),0) balance_try
             FROM accounts a LEFT JOIN account_movements m ON m.account_id = a.id LEFT JOIN users u ON u.id = a.salesperson_id
             WHERE ' . implode(' AND ', $w) . ' GROUP BY a.id ORDER BY a.title LIMIT 500',
            $p
        );
    }

    public static function save(?int $id, array $in): int
    {
        $d = array_intersect_key($in, array_flip(self::EDITABLE));
        $d['title'] = trim((string) ($d['title'] ?? ''));
        if ($d['title'] === '') {
            throw new ValidationException('Ünvan zorunlu.');
        }
        if (!in_array($d['type'] ?? '', ['customer', 'supplier'], true)) {
            throw new ValidationException('Cari tipi seçilmeli.');
        }
        if (!empty($d['tax_number'])) {
            $t = preg_replace('/\D/', '', (string) $d['tax_number']);
            $ok = strlen($t) === 10 ? \App\Import\Normalizer::validVkn($t) : (strlen($t) === 11 && \App\Import\Normalizer::validTckn($t));
            if (!$ok) {
                throw new ValidationException('VKN (10 hane) veya TCKN (11 hane) geçersiz.');
            }
            $d['tax_number'] = $t;
        } else {
            $d['tax_number'] = null;
        }
        if (!empty($d['email']) && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('E-posta geçersiz.');
        }
        $d['risk_limit'] = isset($d['risk_limit']) && $d['risk_limit'] !== '' ? Money::normalizeInput((string) $d['risk_limit']) : null;
        foreach (['risk_unlimited', 'sales_blocked', 'e_invoice_registered', 'is_active'] as $b) {
            $d[$b] = !empty($d[$b]) ? 1 : 0;
        }
        $d['salesperson_id'] = !empty($d['salesperson_id']) ? (int) $d['salesperson_id'] : null;
        $d['payment_term_days'] = (int) ($d['payment_term_days'] ?? 30);
        if (!in_array($d['currency'] ?? 'TRY', ['TRY', 'EUR', 'USD'], true)) {
            throw new ValidationException('Geçersiz döviz.');
        }
        foreach ($d as $k => $v) {
            if ($v === '') {
                $d[$k] = null;
            }
        }
        return Db::transaction(function () use ($id, $d) {
            if ($id) {
                $old = self::find($id);
                if ($old['currency'] !== ($d['currency'] ?? 'TRY') && Db::value('SELECT COUNT(*) FROM account_movements WHERE account_id = ?', [$id])) {
                    throw new ValidationException('Hareket görmüş carinin döviz cinsi değiştirilemez.');
                }
                Db::update('accounts', $d, 'id = ?', [$id]);
                Audit::log('update', 'account', $id, $old, $d);
                return $id;
            }
            $prefix = $d['type'] === 'customer' ? '120.01' : '320.01';
            $max = (int) Db::value("SELECT MAX(CAST(SUBSTRING(code, 8) AS UNSIGNED)) FROM accounts WHERE code LIKE ?", [$prefix . '.%']);
            $d['code'] = sprintf('%s.%03d', $prefix, $max + 1);
            $newId = Db::insert('accounts', $d);
            Audit::log('create', 'account', $newId, null, $d);
            return $newId;
        });
    }

    /**
     * Ekstre: dönem başı devir + hareketler + yürüyen bakiye.
     * @return array{opening:string,rows:array,closing:string,debit:string,credit:string}
     */
    public static function statement(int $id, string $from, string $to, bool $try = false): array
    {
        $dc = $try ? 'debit_try' : 'debit';
        $cc = $try ? 'credit_try' : 'credit';
        $open = (string) Db::value("SELECT COALESCE(SUM($dc - $cc),0) FROM account_movements WHERE account_id = ? AND movement_date < ?", [$id, $from]);
        $rows = Db::all(
            "SELECT id, movement_date, due_date, type, description, currency, fx_rate, $dc debit, $cc credit, source_type, source_id
             FROM account_movements WHERE account_id = ? AND movement_date BETWEEN ? AND ? ORDER BY movement_date, id",
            [$id, $from, $to]
        );
        $bal = Money::toInt($open, 2);
        $td = $tc = 0;
        foreach ($rows as &$r) {
            $d = Money::toInt($r['debit'], 2);
            $c = Money::toInt($r['credit'], 2);
            $bal += $d - $c;
            $td += $d;
            $tc += $c;
            $r['balance'] = Money::toStr($bal, 2);
        }
        unset($r);
        return ['opening' => $open, 'rows' => $rows, 'closing' => Money::toStr($bal, 2),
                'debit' => Money::toStr($td, 2), 'credit' => Money::toStr($tc, 2)];
    }

    /** Cari hareket kaydı (tüm servisler buradan yazar). */
    public static function post(array $m): int
    {
        $m += ['currency' => 'TRY', 'fx_rate' => '1', 'debit' => '0', 'credit' => '0', 'created_by' => \App\Core\Auth::id()];
        $rate = Money::toInt($m['fx_rate'], 6);
        $m['debit_try'] ??= Money::toStr(Money::divRound(Money::toInt($m['debit'], 2) * $rate, 1000000), 2);
        $m['credit_try'] ??= Money::toStr(Money::divRound(Money::toInt($m['credit'], 2) * $rate, 1000000), 2);
        $id = Db::insert('account_movements', $m);
        Audit::log('create', 'account_movement', $id, null, $m);
        return $id;
    }

    /** Tek hesap için yaşlandırma (TL). */
    public static function aging(int $id, string $asOf, string $basis = 'due'): array
    {
        $acc = self::find($id);
        $rows = Db::all('SELECT id, movement_date, due_date, description, debit_try debit, credit_try credit FROM account_movements WHERE account_id = ? AND movement_date <= ?', [$id, $asOf]);
        if ($acc['type'] === 'supplier') {
            foreach ($rows as &$r) {
                [$r['debit'], $r['credit']] = [$r['credit'], $r['debit']];
            }
            unset($r);
        }
        return AgingCalculator::forAccount($rows, $asOf, $basis);
    }

    /** Tüm müşteriler (veya tedarikçiler) için yaşlandırma raporu. */
    public static function agingReport(string $asOf, string $basis = 'due', string $type = 'customer', ?int $salespersonId = null): array
    {
        $p = [$asOf, $type];
        $extra = '';
        if ($salespersonId) {
            $extra = ' AND a.salesperson_id = ?';
            $p[] = $salespersonId;
        }
        $movs = Db::all(
            "SELECT m.id, m.account_id, m.movement_date, m.due_date, m.description, m.debit_try, m.credit_try
             FROM account_movements m JOIN accounts a ON a.id = m.account_id
             WHERE m.movement_date <= ? AND a.type = ? $extra ORDER BY m.account_id, m.movement_date, m.id",
            $p
        );
        $by = [];
        foreach ($movs as $m) {
            $by[$m['account_id']][] = $type === 'supplier'
                ? ['id' => $m['id'], 'movement_date' => $m['movement_date'], 'due_date' => $m['due_date'], 'description' => $m['description'], 'debit' => $m['credit_try'], 'credit' => $m['debit_try']]
                : ['id' => $m['id'], 'movement_date' => $m['movement_date'], 'due_date' => $m['due_date'], 'description' => $m['description'], 'debit' => $m['debit_try'], 'credit' => $m['credit_try']];
        }
        $accounts = [];
        foreach (Db::all('SELECT a.id, a.code, a.title, u.full_name salesperson_name FROM accounts a LEFT JOIN users u ON u.id=a.salesperson_id WHERE a.type = ?', [$type]) as $a) {
            $accounts[$a['id']] = $a;
        }
        $rows = [];
        $tot = array_fill_keys(AgingCalculator::BUCKETS, 0);
        $grand = 0;
        foreach ($by as $accId => $list) {
            $ag = AgingCalculator::forAccount($list, $asOf, $basis);
            if (Money::toInt($ag['total'], 2) === 0) {
                continue;
            }
            foreach ($ag['buckets'] as $k => $v) {
                $tot[$k] += Money::toInt($v, 2);
            }
            $grand += Money::toInt($ag['total'], 2);
            $rows[] = $accounts[$accId] + ['buckets' => $ag['buckets'], 'total' => $ag['total']];
        }
        usort($rows, static fn($a, $b) => Money::toInt($b['total'], 2) <=> Money::toInt($a['total'], 2));
        return ['rows' => $rows, 'totals' => array_map(static fn($v) => Money::toStr($v, 2), $tot), 'grand' => Money::toStr($grand, 2)];
    }
}
