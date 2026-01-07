-- Update all course prices to 1000 pesos
-- Run this SQL script to update existing courses in the database

USE clutchflow_db;

UPDATE courses SET price = 1000.00 WHERE price = 0.00 OR price IS NULL;

-- Verify the update
SELECT id, name, price FROM courses;

