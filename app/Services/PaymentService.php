<?php

final class PaymentService
{
    const AMOUNT = 200.00;

    private $db;

    public function __construct(Database $db = null)
    {
        $this->db = $db ?: Database::getInstance();
    }

    public function monthOptions()
    {
        $months = [];
        $now = new DateTime('now');
        $currentYear = (int) $now->format('Y');
        $currentMonth = (int) $now->format('n');
        $startYear = $currentMonth >= 7 ? $currentYear : $currentYear - 1;

        for ($month = 7; $month <= 12; $month++) {
            $key = sprintf('%d-%02d', $startYear, $month);
            if ($this->isMonthPastOrCurrent($key)) {
                $months[$key] = DateTime::createFromFormat('!Y-m', $key)->format('F Y');
            }
        }

        for ($month = 1; $month <= 6; $month++) {
            $key = sprintf('%d-%02d', $startYear + 1, $month);
            if ($this->isMonthPastOrCurrent($key)) {
                $months[$key] = DateTime::createFromFormat('!Y-m', $key)->format('F Y');
            }
        }

        return $months;
    }

    public function isValidMonth($month)
    {
        return array_key_exists((string) $month, $this->monthOptions());
    }

    public function monthLabel($month)
    {
        $date = DateTime::createFromFormat('!Y-m', (string) $month);

        return $date ? $date->format('F Y') : (string) $month;
    }

    public function hasPaymentForMonth($userId, $month, array $statuses = null)
    {
        if ($statuses === null) {
            $row = $this->db->fetchOne(
                'SELECT payment_id FROM payments WHERE user_id = ? AND payment_month = ? LIMIT 1',
                'is',
                $userId,
                $month
            );

            return $row !== null;
        }

        $statuses = array_values($statuses);

        if (!$statuses) {
            return false;
        }

        $placeholders = implode(', ', array_fill(0, count($statuses), '?'));
        $sql = 'SELECT payment_id FROM payments WHERE user_id = ? AND payment_month = ? AND status IN (' . $placeholders . ') LIMIT 1';
        $types = 'is' . str_repeat('s', count($statuses));
        $params = array_merge([$userId, $month], $statuses);
        $row = $this->db->fetchOne($sql, $types, ...$params);

        return $row !== null;
    }

    public function createPendingPayment($userId, $month)
    {
        $this->db->execute(
            "INSERT INTO payments (user_id, amount_paid, status, payment_date, payment_month) VALUES (?, ?, 'Pending', CURDATE(), ?)",
            'ids',
            $userId,
            self::AMOUNT,
            $month
        );

        return $this->db->insertId();
    }

    public function paymentForUser($paymentId, $userId)
    {
        return $this->db->fetchOne(
            'SELECT * FROM payments WHERE payment_id = ? AND user_id = ?',
            'ii',
            $paymentId,
            $userId
        );
    }

    private function isMonthPastOrCurrent($month)
    {
        return strtotime($month . '-01') <= strtotime(date('Y-m-01'));
    }
}
