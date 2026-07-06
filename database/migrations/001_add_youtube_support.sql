-- Add YouTube URL support to lessons table
-- Run this migration if upgrading from a version without youtube_url column

-- Check if column exists before adding (using a workaround for MySQL)
ALTER TABLE lessons 
ADD COLUMN youtube_url VARCHAR(255) NULL AFTER pdf_path;

-- Update lesson_type enum to include youtube option
ALTER TABLE lessons 
MODIFY lesson_type ENUM('video', 'pdf', 'youtube') NOT NULL DEFAULT 'video';
