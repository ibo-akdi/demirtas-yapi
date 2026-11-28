<?php
declare(strict_types=1);

namespace App\Domain;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Db;
use App\Core\Money;
use App\Core\ValidationException;

/**
 * Tahsilat (müşteriden) ve ödeme (tedarikçiye).
 * Yöntemler: nakit, havale/EFT, kredi kartı, çek.
 *  - Müşteri çeki alındığında cari alacaklandırılır, çek "portföyde" olarak vadesiyle izlenir.
 *    Çek karşılıksız çıkarsa cari tekrar borçlandırılır (ChequeService::bounce).
 *  - Tedarikçiye ödeme: kendi çekimiz (verilen çek) veya portföydeki müşteri çekinin cirosu.
 *  - EUR cariye TL ödeme: TL tutar ödeme günü kuruyla EUR'ya çevrilip EUR bakiyeden düşülür.
 */
final class PaymentService
{
    public const METHODS = ['cash', 'transfer', 'card', 'cheque'];

    public static function record(array $in): int
    {
        $acc = AccountService::find((int) ($in['account_id'] ?? 0));
        $direction = $acc['type'] === 'customer' ? 'in' : 'out';
        $method = $in['method'] ?? '';
        if (!in_array($method, self::METHODS, true)) {
            throw new ValidationException('Ödeme yöntemi seçilmeli.');
        }
        $date = $in['payment_date'] ?? date('Y-m-d');
        $amount = Money::normalizeInput((string) ($in['amount'] ?? ''));
        if ($amount === null || Money::toInt($amount, 2) <= 0) {
            throw new ValidationException('Tutar sıfırdan büyük olmalı.');
        }
        $payCurrency = $in['currency'] ?? 'TRY';

        // ---- tutarı cari dövizine çevir
        $accCur = $acc['currency'];
        $rate = '1';
        if ($accCur !== 'TRY') {
            $rate = Money::normalizeInput((string) ($in['fx_rate'] ?? '')) ?? ExchangeRateService::rate($accCur, $date);
        }
        if ($payCurrency === $accCur) {
            $amountAcc = $amount;
            $amountTry = $accCur === 'TRY' ? $amount : Money::toStr(Money::divRound(Money::toInt($amount, 2) * Money::toInt($rate, 6), 1000000), 2);
        } elseif ($payCurrency === 'TRY') {
            $amountTry = $amount;
            $amountAcc = Money::toStr(Money::divRound(Money::toInt($amount, 2) * 1000000, Money::toInt($rate, 6)), 2);
        } else {
            throw new ValidationException('Ödeme dövizi TL veya cari dövizi olmalı.');
        }

        return Db::transaction(function () use ($in, $acc, $direction, $method, $date, $amount, $payCurrency, $rate, $amountAcc, $amountTry) {
            $chequeId = null;
            if ($method === 'cheque') {
                if (!empty($in['endorse_cheque_id'])) {
                    // portföydeki müşteri çekini tedarikçiye ciro et
                    if ($direction !== 'out') {
                        throw new ValidationException('Ciro yalnızca tedarikçi ödemesinde yapılır.');
                    }
                    $c = Db::one("SELECT * FROM cheques WHERE id = ? AND direction = 'in' AND status = 'portfolio' FOR UPDATE", [(int) $in['endorse_cheque_id']]);
                    if (!$c) {
                        throw new ValidationException('Ciro edilecek çek portföyde değil.');
                    }
                    if (Money::toInt($c['amount'], 2) !== Money::toInt($amountTry, 2)) {
                        throw new ValidationException('Ciro tutarı çek tutarına eşit olmalı (' . Money::fmt($c['amount']) . ' TL).');
                    }
                    Db::update('cheques', ['status' => 'endorsed', 'endorsed_to_account_id' => $acc['id'], 'status_changed_at' => date('Y-m-d H:i:s')], 'id = ?', [$c['id']]);
                    $chequeId = (int) $c['id'];
                } else {
                    foreach (['cheque_no' => 'Çek no', 'bank_name' => 'Banka', 'due_date' => 'Vade'] as $k => $label) {
                        if (empty($in[$k])) {
                            throw new ValidationException("Çek için $label zorunlu.");
                        }
                    }
                    $chequeId = Db::insert('cheques', [
                        'direction' => $direction, 'account_id' => $acc['id'], 'cheque_no' => trim($in['cheque_no']),
                        'bank_name' => trim($in['bank_name']), 'due_date' => $in['due_date'], 'amount' => $amountTry,
                        'currency' => 'TRY', 'status' => 'portfolio', 'created_by' => Auth::id(),
                    ]);
                }
            }
            $no = Sequence::doc($direction === 'in' ? 'TAH' : 'ODM', $date);
            $pid = Db::insert('payments', [
                'payment_no' => $no, 'direction' => $direction, 'account_id' => $acc['id'], 'method' => $method,
                'payment_date' => $date, 'amount' => $amount, 'currency' => $payCurrency, 'fx_rate' => $rate,
                'amount_try' => $amountTry, 'cheque_id' => $chequeId,
                'description' => isset($in['description']) ? mb_substr((string) $in['description'], 0, 255) : null,
                'created_by' => Auth::id(),
            ]);
            $desc = ($direction === 'in' ? 'Tahsilat ' : 'Ödeme ') . $no . ' (' . status_label($method) . ')';
            AccountService::post([
                'account_id' => $acc['id'], 'movement_date' => $date, 'due_date' => $date,
                'type' => $direction === 'in' ? 'collection' : 'payment',
                'source_type' => 'payment', 'source_id' => $pid, 'description' => $desc,
                'currency' => $acc['currency'], 'fx_rate' => $rate,
                'debit' => $direction === 'out' ? $amountAcc : '0',
                'credit' => $direction === 'in' ? $amountAcc : '0',
                'debit_try' => $direction === 'out' ? $amountTry : '0',
                'credit_try' => $direction === 'in' ? $amountTry : '0',
            ]);
            Audit::log('create', 'payment', $pid, null, ['payment_no' => $no, 'amount' => $amount, 'method' => $method]);
            return $pid;
        });
    }

    public static function list(array $f = []): array
    {
        $w = ['1=1'];
        $p = [];
        if (!empty($f['direction'])) {
            $w[] = 'p.direction = ?';
            $p[] = $f['direction'];
        }
        return Db::all('SELECT p.*, a.title account_title, a.code account_code, c.cheque_no, c.due_date cheque_due
                        FROM payments p JOIN accounts a ON a.id = p.account_id LEFT JOIN cheques c ON c.id = p.cheque_id
                        WHERE ' . implode(' AND ', $w) . ' ORDER BY p.id DESC LIMIT 300', $p);
    }
}
