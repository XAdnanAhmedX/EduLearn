<?php
/**
 * Migration Script: Add YouTube Support
 * Run this once to add the youtube_url column to the lessons table
 */

require_once __DIR__ . '/includes/db.php';

// Check if youtube_url column already exists
$check = $conn->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_NAME = 'lessons' AND COLUMN_NAME = 'youtube_url'");

if ($check && $check->num_rows > 0) {
    echo "✓ Column 'youtube_url' already exists. No action needed.\n";
} else {
    echo "Adding 'youtube_url' column to lessons table...\n";
    
    // Add the column
    if ($conn->query("ALTER TABLE lessons ADD COLUMN youtube_url VARCHAR(255) NULL AFTER pdf_path")) {
        echo "✓ Successfully added youtube_url column\n";
    } else {
        echo "✗ Error adding youtube_url column: " . $conn->error . "\n";
        exit(1);
    }
}

// Check if lesson_type enum includes 'youtube'
echo "Updating lesson_type enum to include 'youtube' option...\n";

if ($conn->query("ALTER TABLE lessons MODIFY lesson_type ENUM('video', 'pdf', 'youtube') NOT NULL DEFAULT 'video'")) {
    echo "✓ Successfully updated lesson_type enum\n";
} else {
    echo "✗ Error updating lesson_type enum: " . $conn->error . "\n";
    exit(1);
}

echo "\n✓ All migrations completed successfully!\n";
echo "You can now upload lessons with YouTube links.\n";

$conn->close();
?>
