DARK MEDIA — AUDIO STORY UPDATE

এই আপডেটে যা যোগ হয়েছে:
1. Mobile bottom navigation এবং desktop navigation-এ Guide-এর জায়গায় Audio Story যুক্ত হয়েছে।
2. audio.php-তে standalone Audio Story এবং Series/episode অনুযায়ী audio list দেখায়।
3. HTML5 audio player controls (play/pause, seek, volume) দিয়ে audio চালানো যায়। একই সময়ে একটি audio player চালু থাকে।
4. Admin Panel → Audio Story Management থেকে audio publish, edit, unpublish এবং delete করা যায়।
5. MP3, M4A, WAV, OGG, WEBM upload (সর্বোচ্চ 50 MB) অথবা HTTPS audio URL ব্যবহার করা যায়।
6. একই Series Name ব্যবহার করলে episode-গুলো একটি Audio Series-এর অধীনে সাজানো হয়।
7. আগের Guide পেজ অক্ষত রাখা হয়েছে এবং Profile-এর sidebar থেকে Guide খোলা যাবে।
8. dm_audio_stories নামে additive table প্রথমবার Audio Story/Admin page খোলার সময় CREATE TABLE IF NOT EXISTS দিয়ে তৈরি হবে। Existing tables alter/drop করা হয়নি।

INSTALLATION
- আগে সম্পূর্ণ website files + database backup নিন।
- ZIP extract করে সব files পুরোনো website root-এ upload/overwrite করুন।
- uploads/ folder-এ write permission থাকতে হবে (সাধারণত 755)। uploads/audio/ folder প্রথম audio upload-এর সময় তৈরি হবে।
- Admin Panel-এ login করে Audio Story Management খুলুন এবং প্রথম Audio Story publish করুন।
- MP3 file বা direct audio URL দিন। Series তৈরি করতে Series Name একই রাখুন এবং Episode Number দিন।

NOTES
- এই প্যাকেজে পুরোনো referral, points, wallet, login, secret channel, stories, ads ও video files-এ business logic পরিবর্তন করা হয়নি; navigation ও audio feature-এর জন্য প্রয়োজনীয় additive changes করা হয়েছে।
- PHP syntax ও ZIP integrity পরীক্ষা করা হয়েছে। Live InfinityFree hosting-এ upload/playback, upload size limit এবং DB CREATE permission আলাদাভাবে যাচাই করতে হবে।
