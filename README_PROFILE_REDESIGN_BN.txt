DARK MEDIA — YOUTUBE-STYLE PROFILE & PERSONAL LIBRARY UPDATE
===========================================================

এই ZIP-এ শুধু এই Profile feature-এর জন্য পরিবর্তিত/নতুন ফাইল রয়েছে। এটি আপনার Hosting-এ আগের Story + Audio Story + Series + Story/Audio-only Homepage patch ইনস্টল থাকার ভিত্তিতে তৈরি।

REPLACE existing files (আগের একই path-এ):
1. functions.php
2. story.php
3. audio-player.php
4. download.php
5. assets/saved.js

ADD new files (website root-এ):
6. profile.php
7. login.php
8. register.php
9. logout.php
10. settings.php
11. history.php
12. wishlist.php
13. channel.php
14. search.php

PROFILE PAGE:
- পুরোনো Profile sidebar/Referral dashboard আর Profile landing page হিসেবে দেখাবে না।
- YouTube-style compact Profile layout: উপরে Login/Account icon, Notifications, Search, Settings icons।
- Profile picture URL থাকলে সেটি; না থাকলে নামের প্রথম অক্ষর Avatar হিসেবে দেখাবে।
- Display name, generated @handle এবং View Channel placeholder।
- History, Downloads, Wishlist-এর আলাদা page link।
- View Channel এখন placeholder; ভবিষ্যতে implement করার জন্য আলাদা channel.php আছে।

LOGIN / REGISTER / SETTINGS:
- Existing dm_users authentication এবং register_account/login_account/logout_account functions-ই ব্যবহার করা হয়েছে।
- login.php ও register.php আলাদা page।
- settings.php থেকে display name ও profile picture URL update করা যাবে।
- Logout আলাদা logout.php দিয়ে হবে।

HISTORY:
- Login করা user story.php-তে কোনো গল্প খুললে সেটি History-তে record হবে।
- Login করা user audio-player.php-তে Audio Story খুললে সেটিও History-তে record হবে।
- একই content বারবার খুললে duplicate row না বানিয়ে last viewed time update হবে।

DOWNLOADS:
- Audio Player-এ Download Audio button যোগ হয়েছে।
- download.php?audio_id=... দিয়ে download করলে user-এর Downloads list-এ save হবে।
- Local uploaded audio file হলে server attachment হিসেবে download করবে। External audio URL হলে সেই URL-এ forward করবে; remote server-এর header অনুযায়ী browser play বা download করতে পারে।
- download.php-এর পুরোনো Video ID + token unlock flow অক্ষত রাখা হয়েছে।

WISHLIST:
- Golpo ও Audio Story Wishlist-এ save করা যাবে।
- Existing saved.js localStorage data format বজায় রেখে Audio Story support যোগ হয়েছে।
- Wishlist বর্তমানে browser/device-local; আলাদা device-এ auto-sync হবে না।

DATABASE:
- কোনো SQL import দরকার নেই।
- প্রথমবার প্রয়োজন হলে additive migration dm_users-এ avatar_url column যোগ করবে এবং dm_media_history ও dm_audio_downloads table তৈরি করবে।
- পুরোনো user, points, referrals, story unlock, audio series, admin data বা video download flow delete/overwrite করা হয় না।

INSTALLATION:
1. Website files এবং MySQL database backup নিন।
2. উপরের ৫টি existing file একই path-এ replace করুন।
3. বাকি ৯টি PHP file website root-এ upload করুন।
4. নিশ্চিত করুন assets/saved.js সঠিক assets folder-এ replace হয়েছে।
5. Profile > Settings থেকে চাইলে Profile Picture URL দিন।
6. একটি Golpo খুলে History পরীক্ষা করুন; একটি Audio Story খুলে History ও Download পরীক্ষা করুন; Player থেকে Wishlist-এ save করে Wishlist page পরীক্ষা করুন।
7. Login ছাড়া History/Downloads/Settings খুললে Login page-এ যাবে।

VALIDATION:
- সব পরিবর্তিত PHP file php -l syntax check passed.
- assets/saved.js node --check passed.
- এই পরিবেশে আপনার live cPanel/MySQL hosting-এ browser regression test করা সম্ভব হয়নি। Upload-এর আগে backup রাখুন এবং live site-এ feature test করুন।
