-- Normalize legacy mojibake value from old seed versions.
-- Safe/idempotent: only updates known corrupted variants.

UPDATE settings
SET title = 'Élection'
WHERE title IN ('Ã‰lection', 'Ãlection');
