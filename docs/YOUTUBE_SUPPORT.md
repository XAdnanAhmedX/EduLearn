# YouTube Link Support for EduLearn

This document explains the YouTube link support feature that has been added to EduLearn, allowing teachers to embed YouTube videos directly in their courses.

## Overview

Teachers can now add lessons to courses in three ways:
1. **Upload Video File** - Upload MP4/WebM/OGG files (traditional method)
2. **YouTube Link** - Embed videos from YouTube directly
3. **Reading Material (PDF)** - Add PDF documents

Students will see an embedded YouTube player when viewing lessons that use YouTube links.

## Database Changes

### For New Installations
If you're setting up EduLearn from scratch:
- The `database/schema.sql` file already includes YouTube support
- Simply import the schema as usual
- No additional migration needed

### For Existing Installations
If you're upgrading an existing EduLearn installation:

1. **Add the YouTube URL column:**
   ```sql
   ALTER TABLE lessons ADD COLUMN youtube_url VARCHAR(255) NULL AFTER pdf_path;
   ```

2. **Update the lesson_type enum to include 'youtube':**
   ```sql
   ALTER TABLE lessons MODIFY lesson_type ENUM('video', 'pdf', 'youtube') NOT NULL DEFAULT 'video';
   ```

3. **Or run the migration file:**
   ```bash
   mysql -u username -p database_name < database/migrations/001_add_youtube_support.sql
   ```

## Files Modified

### 1. Database Schema (`database/schema.sql`)
- Added `youtube_url VARCHAR(255) NULL` column to the `lessons` table
- Updated `lesson_type` ENUM to include 'youtube' option

### 2. Teacher Upload Form (`teacher/upload.php`)
- Added "YouTube Link" option to the Content Type dropdown
- Added dynamic form field visibility based on content type selection
- YouTube field appears/hides automatically when selected
- Included JavaScript for client-side form validation

**Features:**
- Content Type selector with three options: Upload Video, YouTube Link, PDF
- YouTube URL input field (visible only when YouTube option is selected)
- Accepts full YouTube URLs or video IDs
- File upload field (visible for video/PDF uploads)

### 3. Teacher Actions Handler (`teacher/actions.php`)
- Updated `upload_lesson` action to handle YouTube URLs
- Validates YouTube URLs using PHP's `filter_var()` with `FILTER_VALIDATE_URL`
- Stores YouTube URL in the `youtube_url` database column
- Maintains backward compatibility with file uploads

### 4. Student Course Viewer (`student/course-viewer.php`)
- Added support for displaying YouTube videos in an embedded iframe
- Included `extract_youtube_id()` helper function to handle multiple YouTube URL formats:
  - Full URLs: `https://www.youtube.com/watch?v=dQw4w9WgXcQ`
  - Short URLs: `https://youtu.be/dQw4w9WgXcQ`
  - Playlist URLs
  - Video IDs: `dQw4w9WgXcQ`
- Responsive YouTube embed with 16:9 aspect ratio
- YouTube icon display in lesson sidebar

## How to Use

### For Teachers

1. **Navigate to Upload Course Material** page
2. **Select Your Course** from the dropdown
3. **Choose Content Type:**
   - Select "YouTube Link" for YouTube videos
   - Select "Upload Video File" for uploaded videos
   - Select "Reading Material (PDF)" for PDFs
4. **Enter Lesson Title and Description**
5. **For YouTube Videos:**
   - Paste the full YouTube URL (e.g., `https://www.youtube.com/watch?v=VIDEO_ID`)
   - Or just paste the video ID (e.g., `VIDEO_ID`)
6. **Click "Publish to Course"**

### For Students

1. **Open a Course** from your enrolled courses
2. **Click on a Lesson** in the course content sidebar
3. **If it's a YouTube Video:**
   - A responsive embedded YouTube player will display
   - Use the player controls to play, pause, and adjust volume
   - The video can be watched in fullscreen
4. **Complete the Lesson** by clicking "Finish Lesson" button
5. **Progress is Tracked** like any other lesson type

## Technical Details

### YouTube URL Extraction
The `extract_youtube_id()` function uses regex to extract the video ID from various YouTube URL formats:
- Handles `youtube.com` and `youtu.be` domains
- Works with `youtube-nocookie.com` (privacy-enhanced version)
- Supports playlist URLs and embedded parameters
- Falls back to using the input if it can't extract an ID

### YouTube Embed Security
- Uses YouTube's official embed URL format
- Includes security parameters:
  - `rel=0` - Prevents related videos from other channels
  - `allow` attributes - Restricts access to device features
  - Responsive iframe for mobile compatibility

### URL Validation
- Uses PHP's built-in `filter_var()` with `FILTER_VALIDATE_URL`
- Ensures only valid URLs are stored
- Prevents malicious input

## Supported YouTube URL Formats

All of these formats will work:

```
https://www.youtube.com/watch?v=dQw4w9WgXcQ
https://youtu.be/dQw4w9WgXcQ
https://www.youtube.com/embed/dQw4w9WgXcQ
https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ
https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=10s
https://www.youtube.com/playlist?list=PLXXXXXX
dQw4w9WgXcQ (just the video ID)
```

## Lesson Completion Tracking

YouTube lessons are tracked just like regular video or PDF lessons:
- Students can mark lessons as complete
- Completion is recorded in the `lesson_completions` table
- Progress is reflected in the course progress statistics
- Lesson icons in the sidebar show completion status

## Browser Compatibility

YouTube embedded videos work on:
- ✅ Chrome/Edge
- ✅ Firefox
- ✅ Safari
- ✅ Mobile browsers (iOS Safari, Chrome Mobile)
- ✅ Opera

## Troubleshooting

### Video Not Playing
1. Verify the YouTube URL is correct and the video is public
2. Check if the video has embedding disabled (some videos don't allow embedding)
3. Try using the video ID directly instead of the full URL

### Form Field Not Showing
1. Clear browser cache and reload the page
2. Check browser console for JavaScript errors
3. Ensure JavaScript is enabled

### Database Column Missing
1. Run the migration SQL command for existing installations
2. Verify the column was added: `DESC lessons;`
3. Check if `youtube_url` column appears in the output

## Future Enhancements

Potential improvements to consider:
- Support for Vimeo, Dailymotion, and other video platforms
- Video transcripts/subtitles display
- Playback speed controls
- Video progress tracking (how far students watched)
- Offline video downloads for premium courses
