\set ON_ERROR_STOP on

SET TIME ZONE 'Asia/Ho_Chi_Minh';

\echo === Running Phase 3 database setup ===

BEGIN;
\ir 01_extensions.sql
\ir 02_enums.sql
\ir 03_core_tables.sql
\ir 04_indexes_and_constraints.sql
COMMIT;

\ir 05_seed_demo_data.sql

\echo === Phase 3 database setup completed ===
