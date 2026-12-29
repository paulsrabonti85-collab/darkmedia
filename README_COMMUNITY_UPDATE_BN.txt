Dark Media - community upload/voting update
===========================================

Upload the files in this patch ZIP to the same paths in your website root,
overwriting only the matching files. Keep a backup of the current files first.

New files:
- upload.php (mobile + menu upload chooser)
- upload-story.php
- upload-audio.php
- vote.php
- voting.php
- comment.php

Updated:
- functions.php: additive CREATE TABLE IF NOT EXISTS migrations and audio/story created_by/views columns.
- channel.php: channel statistics and comments
- story.php / audio-player.php: comments UI
- index.php: weekly voting countdown below homepage sections
- assets/style.css: mobile upload button and zoom restriction
- profile.php: existing View channel link now opens the functional channel.php
- remaining updated PHP pages: viewport meta set to disable mobile zoom.

Database:
No separate SQL import is required. On first page request, functions.php adds
the new tables/columns without dropping or rebuilding existing tables:
dm_channel_follows, dm_content_comments, dm_content_votes, created_by and
audio views. Existing content remains intact.

Notes:
- User uploads are published active immediately, using existing story/audio storage.
- Weekly voting period starts Monday (server timezone) and ends the following Monday.
- A logged-in user can cast one vote per content item per week.
- Story/audio uploads are limited by existing image/audio validators.
- Newly uploaded items are associated with their uploader. Older items have no
  created_by owner value and therefore are not included in an individual channel's
  uploaded-content view totals.
