DARK MEDIA — WEEKLY VOTING & TOP 5 UPDATE

এই প্যাচে পরিবর্তিত ফাইল:
1) index.php — Homepage-এর পুরোনো বড় Voting box সরিয়ে আগের সপ্তাহের Golpo Top 5 এবং Audio Story Top 5, live weekly countdown এবং Vote করুন button যোগ করা হয়েছে।
2) voting.php — Golpo ও Audio Story-এর আলাদা published Top 5 এবং আলাদা current-week voting list.
3) admin/index.php — Admin sidebar-এ Voting & Weekly Results; live category-wise ranking, last published Top 5 এবং recent 12 weeks result history.
4) functions.php — week/category-aware Top 5 helpers এবং previous-week helper.

INSTALL:
- ZIP extract করুন।
- `index.php`, `voting.php`, `functions.php` Website Root Folder-এ upload করে replace করুন।
- ZIP-এর `admin/index.php` ফাইলটি hosting-এর `admin/` folder-এ upload করে replace করুন।
- অন্য কোনো ফাইল replace বা delete করবেন না।

DATABASE:
- আলাদা SQL import প্রয়োজন নেই। বিদ্যমান `ensure_community_tables()` additive `CREATE TABLE IF NOT EXISTS` migration ব্যবহার করে।
- কোনো table drop, পুরোনো vote delete বা content data reset করা হয় না।
- `dm_content_votes`-এর আগের ভোটগুলো week_start অনুযায়ী থেকেই যাবে। Homepage ও Voting page গত সম্পূর্ণ সপ্তাহের Top 5 দেখাবে; Admin-এ চলতি সপ্তাহের live rank এবং সাম্প্রতিক 12 সপ্তাহের history দেখা যাবে।

VOTING RULE:
- Login করা user একই content-এ প্রতি সপ্তাহে একবার ভোট দিতে পারবে।
- Golpo এবং Audio Story আলাদা category; তাদের Top 5 আলাদা হিসাব হবে।
- Voting period Monday 00:00 থেকে পরবর্তী Monday 00:00 (সাইটের PHP timezone অনুযায়ী)।

SAFETY / REGRESSION:
- কেবল উপরের চারটি ফাইল পরিবর্তিত।
- Existing story/audio pages, upload flow, player, referral, ads, profile এবং user data পরিবর্তন করা হয়নি।
- Upload-এর আগে hosting-এর বর্তমান চারটি ফাইলের backup রাখুন।
