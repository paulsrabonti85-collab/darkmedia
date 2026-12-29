DARK MEDIA — PREMIUM AUDIO STORY UPDATE
========================================

Replace:
- audio.php

Add new files in the website root:
- audio-player.php
- audio-series.php

What changed:
- Audio Story homepage redesigned with a premium dark listening-library layout.
- Published standalone stories are clickable cards; each opens its own dedicated player page.
- Audio Series cards open a dedicated series page listing all published episodes.
- Dedicated player includes custom play/pause, seek bar, elapsed/total time, volume, 15-second skip controls, and animated waveform while audio is playing.
- Popular Series are highlighted by published episode count (most episodes first). This is an objective popularity proxy because the current database does not track actual listens.
- Existing admin publishing, upload, URL, edit and delete workflow is unchanged.
- No database table or existing feature is removed or modified.

Install:
1. Back up the current site.
2. Upload audio.php and replace the existing file in the website root.
3. Upload audio-player.php and audio-series.php to the website root.
4. Do not replace functions.php or admin/index.php for this UI update.
5. Open audio.php and test a story and a series on desktop and mobile.

Note:
- Audio playback depends on a valid direct audio file URL and browser-supported codec.
- The "Popular" ordering uses the number of currently published episodes, not actual play counts.
