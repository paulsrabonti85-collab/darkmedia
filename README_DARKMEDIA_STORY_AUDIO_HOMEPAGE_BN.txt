DARK MEDIA — STORY & AUDIO ONLY HOMEPAGE PATCH
==============================================

এই আপডেটে শুধু ২টি বিদ্যমান ফাইল Replace করতে হবে:
1. index.php
2. functions.php

কী পরিবর্তন হয়েছে:
- Homepage থেকে Video Feed, Video Cards, Video Latest/Popular Filter সরানো হয়েছে।
- নতুন Homepage-এ চারটি প্রধান Section:
  1) সর্বশেষ গল্প (Latest Golpo)
  2) সর্বশেষ Audio Stories
  3) জনপ্রিয় Golpo Series
  4) জনপ্রিয় Audio Series
- Story card ক্লিক করলে story.php-তে যাবে; বিদ্যমান Story Unlock flow সেখানেই থাকবে।
- Audio card ক্লিক করলে audio-player.php-তে যাবে; আগের Premium Audio Player ব্যবহার হবে।
- Popular Golpo Series মোট Story Views অনুযায়ী সাজানো হয়।
- Popular Audio Series বর্তমানে প্রকাশিত Episode সংখ্যার ভিত্তিতে সাজানো হয়; বর্তমান Audio schema-তে play-count নেই।
- Header search placeholder-এ Videos-এর বদলে Stories and Audio দেখানো হয়েছে।
- Existing video backend/admin/data delete বা alter করা হয়নি; শুধু public homepage থেকে video feed সরানো হয়েছে।

INSTALL:
1. প্রথমে website files ও database backup নিন।
2. ZIP extract করুন।
3. index.php ও functions.php website root-এ আগের একই ফাইলের ওপর Replace করুন।
4. আগের Audio Story patch-এর audio-player.php এবং audio-series.php এবং Story Series patch-এর story-series.php website-এ থাকা নিশ্চিত করুন।
5. Homepage Desktop ও Mobile—দুই জায়গায় পরীক্ষা করুন।

DATABASE:
- এই patch-এ কোনো SQL query চালানো, table/column তৈরি বা database data পরিবর্তন করা হয় না।
- Homepage read-only ভাবে existing stories ও dm_audio_stories table থেকে data নেয়।

VALIDATION:
- index.php: PHP syntax passed.
- functions.php: PHP syntax passed.
- Live hosting browser/database regression test এই environment-এ করা হয়নি।
