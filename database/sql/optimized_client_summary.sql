
WITH paged_clients AS (
    SELECT
        id,
        name,
        email,
        created_at
    FROM clients
    WHERE created_at >= '2026-01-01'
    ORDER BY created_at DESC, id DESC
    LIMIT 20 OFFSET 0
)
SELECT
    c.id,
    c.name,
    c.email,
    COUNT(a.id) AS accounts_count,
    COALESCE(SUM(a.balance), 0) AS total_balance
FROM paged_clients c
LEFT JOIN accounts a
    ON a.client_id = c.id
GROUP BY
    c.id,
    c.name,
    c.email,
    c.created_at
ORDER BY
    c.created_at DESC,
    c.id DESC;
