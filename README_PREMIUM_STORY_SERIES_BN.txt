DARK MEDIA — PREMIUM GOLPO / STORY SERIES PATCH
================================================

REPLACE:
- functions.php
- stories.php
- story.php
- admin/index.php

ADD:
- story-series.php (website root)

FEATURES:
- Premium Story Library design.
- Popular Story Series sorted by combined views; episode count breaks ties.
- Dedicated Series page listing all published episodes.
- Story reading page includes Previous / Next Episode and episode list.
- Admin Panel > Stories Management now has Series Name and Episode Number.
- Publish multiple stories with the exact same Series Name to create a series.
- For standalone stories, leave Series Name blank and Episode Number 0.

DATABASE:
- No SQL import is needed.
- On first page load, an additive migration adds series_name and episode_number to stories only if missing.
- Existing stories, unlock settings, points, views and content are preserved.

INSTALL:
1. Back up website and database.
2. Replace functions.php, stories.php, story.php and admin/index.php in their existing locations.
3. Add story-series.php to website root.
4. Open Admin Panel > Stories Management.
5. For each episode, enter the same Series Name and Episode Number (1, 2, 3...).

TEST:
- PHP syntax check passed for all 5 PHP files.
- Live hosting/database browser regression testing was not available in this environment.
- After upload, test a sample series, story unlock/ad return, points reward, episode navigation and mobile layout.
