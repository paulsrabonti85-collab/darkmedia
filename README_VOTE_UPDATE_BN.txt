DarkMedia Vote Button Update

এই প্যাচে পরিবর্তিত/প্রয়োজনীয় ফাইল:
- story.php: Reading Reward timer এবং timer-এর leave-warning সরানো হয়েছে; গল্পের content-এর নিচে ও Join Telegram-এর আগে vote button যুক্ত।
- audio-player.php: Audio Story player-এর নিচে vote button যুক্ত।
- vote.php: AJAX vote/count response; পুরোনো form/redirect flow-ও রাখা হয়েছে। লগইন ছাড়া ভোটের সংখ্যা দেখা যায়, ভোট দিতে login প্রয়োজন।
- assets/style.css: Vote button ও click animation style যুক্ত।

ইনস্টল:
ZIP Extract করে story.php, audio-player.php, vote.php Root Folder-এ replace করুন।
style.css ফাইলটি assets/ folder-এ replace করুন।

Voting policy:
একজন user একই content-এ প্রতি সপ্তাহে একবার ভোট দিতে পারবে (আগের dm_content_votes unique constraint ব্যবহার করে)। Vote count মোট জমা ভোট দেখায়। কোনো table drop বা পুরোনো data delete করা হয় না।
