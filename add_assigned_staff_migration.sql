-- Migration to add assigned_staff_id column for staff ownership
-- Run this SQL to add the new column to the queue table

-- Check if column exists and add it if it doesn't
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'queue' AND COLUMN_NAME = 'assigned_staff_id') > 0,
    'SELECT "Column assigned_staff_id already exists" as message',
    'ALTER TABLE queue ADD COLUMN assigned_staff_id INT NULL AFTER staff_id'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraint if it doesn't exist
SET @fk_sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'queue' AND CONSTRAINT_NAME = 'fk_queue_assigned_staff') > 0,
    'SELECT "Foreign key fk_queue_assigned_staff already exists" as message',
    'ALTER TABLE queue ADD CONSTRAINT fk_queue_assigned_staff FOREIGN KEY (assigned_staff_id) REFERENCES users(id)'
));
PREPARE fk_stmt FROM @fk_sql;
EXECUTE fk_stmt;
DEALLOCATE PREPARE fk_stmt;

-- Update existing records where staff_id is set to also set assigned_staff_id
UPDATE queue SET assigned_staff_id = staff_id WHERE staff_id IS NOT NULL AND status IN ('in_progress', 'completed', 'to_be_claimed');

-- Add index for performance
CREATE INDEX IF NOT EXISTS idx_queue_assigned_staff ON queue(assigned_staff_id);
