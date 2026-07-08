-- Migration: add customer login support to an EXISTING mr_soft_farm database.
-- Run this in phpMyAdmin (SQL tab) or via mysql CLI. Do NOT re-run schema.sql
-- over an existing database — it will fail trying to recreate tables that
-- already exist.

USE mr_soft_farm;

-- 1. Add a password column to customers.
ALTER TABLE customers
    ADD COLUMN password_hash VARCHAR(255) NOT NULL DEFAULT '' AFTER email;

-- 2. Before adding a UNIQUE constraint on email, check for duplicates.
-- Every checkout before this migration created a brand-new customer row,
-- so the same person ordering twice may already have two rows with the
-- same email. Run this first:
--
--   SELECT email, COUNT(*) AS times_used
--   FROM customers
--   GROUP BY email
--   HAVING COUNT(*) > 1;
--
-- If that returns rows, decide how to handle them (merge manually, or
-- just rename the duplicates) before running the ALTER TABLE below —
-- otherwise it will fail with a duplicate-key error.

ALTER TABLE customers
    ADD UNIQUE KEY uniq_customer_email (email);

-- 3. Let each order carry its own delivery address.
ALTER TABLE orders
    ADD COLUMN delivery_address VARCHAR(255) NOT NULL DEFAULT '' AFTER status;

-- 4. Backfill delivery_address on existing orders from the customer's
-- profile address, so old rows aren't left blank.
UPDATE orders o
JOIN customers c ON c.id = o.customer_id
SET o.delivery_address = c.address
WHERE o.delivery_address = '';
