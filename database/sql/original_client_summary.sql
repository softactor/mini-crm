
SELECT
    c.id,
    c.name,
    c.email,
    (
        SELECT COUNT(*)
        FROM accounts a
        WHERE a.client_id = c.id
    ) AS accounts_count,
    (
        SELECT COALESCE(SUM(a.balance), 0)
        FROM accounts a
        WHERE a.client_id = c.id
    ) AS total_balance
FROM clients c
WHERE c.created_at >= '2026-01-01'
ORDER BY c.created_at DESC
LIMIT 20 OFFSET 0;
