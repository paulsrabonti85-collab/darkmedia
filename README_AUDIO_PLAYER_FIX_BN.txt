DARK MEDIA — AUDIO PLAYER FIX
============================

শুধু এই একটি ফাইল Replace করুন:
- audio-player.php (website root)

এই Fix-এ:
- Premium Audio Player layout এবং animated waveform রাখা হয়েছে।
- Waveform render-এর PHP loop error ঠিক করা হয়েছে, যেটির কারণে player page render ভেঙে যাচ্ছিল।
- Profile integration-এর Audio History, Download এবং Wishlist controls রাখা হয়েছে।
- Database বা অন্য কোনো ফাইল পরিবর্তন লাগবে না।

Install:
1. বর্তমান audio-player.php backup নিন।
2. ZIP থেকে audio-player.php website root-এ replace করুন।
3. Browser cache clear করে Audio Story খুলে Play পরীক্ষা করুন।

PHP syntax validation passed. Live hosting-এ playback পরীক্ষা করা হয়নি।
যদি Audio load error থাকে, Admin Panel-এ ঐ Audio Story-এর uploaded file/path ঠিক আছে কি না দেখুন।
