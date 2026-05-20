\set ON_ERROR_STOP on

-- Run this file while connected to the maintenance database (usually "postgres").
-- Example:
--   psql -U postgres -d postgres -f Database/00_create_database.sql

SELECT 'CREATE DATABASE workforce_ai'
WHERE NOT EXISTS (
    SELECT 1
    FROM pg_database
    WHERE datname = 'workforce_ai'
)\gexec
