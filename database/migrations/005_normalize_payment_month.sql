UPDATE payments
SET payment_month = CONCAT(YEAR(payment_date), '-', LPAD(payment_month, 2, '0'))
WHERE payment_month REGEXP '^[0-9]{1,2}$'
  AND payment_date IS NOT NULL;
