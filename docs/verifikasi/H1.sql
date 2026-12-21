-- Verifikasi H1: Skema PostgreSQL HAKKU
-- Jalankan: psql -h 127.0.0.1 -p 5434 -U hakku -d hakku -v ON_ERROR_STOP=1 -f docs/verifikasi/H1.sql

-- HARUS: menampilkan tepat 6 tabel inti HAKKU (evidence, bukan evidences)
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'public'
  AND table_name IN ('dispute_cases', 'evidence', 'rule_packs', 'complaints', 'approvals', 'escalations')
ORDER BY table_name;

-- HARUS: tidak ada tabel 'evidences' (0 baris)
SELECT table_name
FROM information_schema.tables
WHERE table_schema = 'public'
  AND table_name = 'evidences';

-- HARUS: seluruh kolom JSON untuk facts/citations/tool_log/dll tersedia
SELECT table_name, column_name, data_type
FROM information_schema.columns
WHERE table_schema = 'public'
  AND table_name IN ('dispute_cases', 'evidence', 'rule_packs', 'complaints', 'approvals', 'escalations')
  AND data_type IN ('json', 'jsonb')
ORDER BY table_name, column_name;

-- HARUS: index status, user_id, deadline_at, sla_due_at, slug, case_number tersedia
SELECT tablename, indexname
FROM pg_indexes
WHERE schemaname = 'public'
  AND tablename IN ('dispute_cases', 'evidence', 'rule_packs', 'complaints', 'approvals', 'escalations')
ORDER BY tablename, indexname;

-- HARUS: semua foreign key antar tabel inti dan users terdaftar
SELECT
    tc.table_name,
    kcu.column_name,
    ccu.table_name AS foreign_table_name,
    ccu.column_name AS foreign_column_name
FROM information_schema.table_constraints AS tc
JOIN information_schema.key_column_usage AS kcu
    ON tc.constraint_name = kcu.constraint_name
    AND tc.table_schema = kcu.table_schema
JOIN information_schema.constraint_column_usage AS ccu
    ON ccu.constraint_name = tc.constraint_name
    AND ccu.table_schema = tc.table_schema
WHERE tc.constraint_type = 'FOREIGN KEY'
  AND tc.table_schema = 'public'
  AND tc.table_name IN ('dispute_cases', 'evidence', 'complaints', 'approvals', 'escalations')
ORDER BY tc.table_name, kcu.column_name;

-- HARUS: jumlah baris tabel inti awal = 0 (sebelum seeder H2)
SELECT 'dispute_cases' AS tbl, COUNT(*) AS cnt FROM dispute_cases
UNION ALL SELECT 'evidence', COUNT(*) FROM evidence
UNION ALL SELECT 'rule_packs', COUNT(*) FROM rule_packs
UNION ALL SELECT 'complaints', COUNT(*) FROM complaints
UNION ALL SELECT 'approvals', COUNT(*) FROM approvals
UNION ALL SELECT 'escalations', COUNT(*) FROM escalations
ORDER BY tbl;
