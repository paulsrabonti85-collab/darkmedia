Dark Media — Voting Blank Page Fix

পরিবর্তিত ফাইল:
- voting.php

কী ঠিক করা হয়েছে:
- Voting পেজে database/schema query ব্যর্থ হলেও সম্পূর্ণ সাদা পেজ না দেখিয়ে পেজের বাকি অংশ render করার ব্যবস্থা।
- Community table migration-এ shared hosting permission সমস্যা হলে error_log-এ কারণ রাখা হয়; আগে থেকে থাকা voting data ব্যবহার করে পেজ চালু রাখার চেষ্টা করা হয়।
- Story, Audio Story, weekly Top 5 এবং vote count query আলাদা try/catch-এ রাখা হয়েছে।
- আগের vote.php action, CSRF protection, weekly vote rules, login requirement, site header/footer এবং mobile navigation অপরিবর্তিত।
- কোনো database table drop, data delete বা existing content modify করা হয়নি.

ইনস্টল:
1. ZIP extract করুন।
2. voting.php ফাইলটি আপনার hosting-এর website root folder-এ upload করে পুরোনো voting.php replace করুন।
3. অন্য কোনো ফাইল replace করার প্রয়োজন নেই।

নোট:
যদি পেজে database warning দেখায়, hosting-এর PHP error_log-এ [DarkMedia Voting] দিয়ে শুরু হওয়া লাইনটি দেখুন। ওই error line থেকে database permission বা missing-column সমস্যার নির্দিষ্ট সমাধান করা যাবে।
