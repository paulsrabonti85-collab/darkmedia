<?php
require 'functions.php';
ensure_community_tables();
ensure_story_series_schema();
$id=max(0,(int)($_GET['id']??0));
$s=db()->prepare('SELECT * FROM stories WHERE id=? AND active=1');$s->execute([$id]);$story=$s->fetch();
if(!$story){http_response_code(404);?><!doctype html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"><link rel="stylesheet" href="assets/style.css?v=20261223-vote-fix"><body class="yt-body"><?php site_header(); ?><main class="yt-empty"><h1>গল্পটি পাওয়া যায়নি</h1><a href="stories.php">গল্পে ফিরে যান</a></main><?php exit;}
$seriesName=trim((string)($story['series_name']??''));$seriesEpisodes=[];$seriesPrev=$seriesNext=null;
if($seriesName!==''){$sq=db()->prepare('SELECT id,title,episode_number FROM stories WHERE active=1 AND series_name=? ORDER BY episode_number ASC,id ASC');$sq->execute([$seriesName]);$seriesEpisodes=$sq->fetchAll();foreach($seriesEpisodes as $si=>$se){if((int)$se['id']===$id){$seriesPrev=$seriesEpisodes[$si-1]??null;$seriesNext=$seriesEpisodes[$si+1]??null;break;}}}
$unlocked=!empty($_SESSION['story_unlocked_once'][$id]);
if($unlocked) unset($_SESSION['story_unlocked_once'][$id]);
$storyTelegram=trim((string)setting('story_unlock_telegram_url',''));
$validStoryTelegram=filter_var($storyTelegram,FILTER_VALIDATE_URL)&&in_array(strtolower((string)parse_url($storyTelegram,PHP_URL_SCHEME)),['http','https'],true);

// Create a server-side page nonce for this story. It is used exactly like the
// proven Download unlock flow: the ad opens in a new tab and the original
// story page verifies the return through an AJAX request.
$storyPageNonce=bin2hex(random_bytes(24));
$_SESSION['story_pages'][$storyPageNonce]=['story_id'=>$id,'created'=>time()];
foreach((array)($_SESSION['story_pages']??[]) as $n=>$v){if(($v['created']??0)<time()-3600)unset($_SESSION['story_pages'][$n]);}

db()->prepare('UPDATE stories SET views=views+1 WHERE id=?')->execute([$id]);$story['views']=(int)$story['views']+1;
record_media_history('story',$id,$story['title'],$story['image_path']?image_url($story['image_path']):'','story.php?id='.$id);
?><!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover"><title><?=e($story['title'])?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css?v=20261223-vote-fix"></head><body class="yt-body"><main class="yt-main story-reading"><a class="back-link" href="stories.php">← সব গল্প</a><?php if($story['image_path']):?><img class="story-hero" src="<?=e(image_url($story['image_path']))?>" alt="<?=e($story['title'])?>"><?php endif;?><article><div class="section-kicker">DARK MEDIA STORY</div><h1><?=e($story['title'])?></h1><div class="story-meta"><?=number_format((int)$story['views'])?> views · <?=e(date('M j, Y',strtotime($story['created_at'])))?></div><?php if($story['excerpt']):?><p class="story-lead"><?=e($story['excerpt'])?></p><?php endif;?><?php if(!$unlocked):?><div class="story-unlock-modal story-direct-lock" id="storyDirectLock"><div class="story-unlock-backdrop"></div><section class="story-unlock-box" role="dialog" aria-modal="true"><div class="unlock-icon" aria-hidden="true">♧</div><div class="section-kicker">DARK MEDIA READS</div><h2>গল্প <span>Unlock</span> করুন</h2><p class="unlock-description">গল্পটি পড়তে বিজ্ঞাপনের লিংকটি খুলে ফিরে আসুন।</p><?php render_ads('story_unlock'); ?><?php if(setting('story_unlock_url')):?><button class="story-continue" type="button" id="storyUnlockStart">বিজ্ঞাপন দেখে গল্প Unlock করুন <span>→</span></button><?php else:?><p class="unlock-warning">Admin Panel → Ads → Story Unlock Direct Link-এ আগে লিংক দিন।</p><?php endif;?><small class="unlock-footnote" id="storyUnlockStatus">বিজ্ঞাপনের Tab থেকে ফিরে এলে Unlock হবে</small><a class="unlock-back" href="stories.php">পরে পড়ব</a></section></div><?php else:?>
<?php render_ads('story_reading_top'); ?><div class="story-content"><?php $paragraphs=preg_split("/\R{2,}/",(string)$story['content']);foreach($paragraphs as $i=>$para){if($i>0 && $i%3===0)render_ads('story_reading_middle');echo '<p>'.nl2br(e(trim($para))).'</p>';}?></div><?php render_ads('story_reading_bottom'); ?>
<?php if($unlocked&&$validStoryTelegram):?><div class="story-unlock-telegram"><div class="section-kicker">DARK MEDIA • ACCESS GRANTED</div><h2>গল্প Unlock হয়েছে 🎉</h2><p>Unlock-এর পর আমাদের Telegram Channel-এ Join করতে পারেন।</p><a class="story-continue" href="<?=e($storyTelegram)?>" target="_blank" rel="noopener noreferrer">Join Telegram <span>↗</span></a></div><?php endif;?><?php endif;?>
<button class="story-save save-toggle" type="button" data-save-type="story" data-save-id="<?=(int)$story['id']?>" data-save-title="<?=e($story['title'])?>" data-save-image="<?=e($story['image_path']?image_url($story['image_path']):'')?>">♡</button></article><?php if($seriesName!==''&&$seriesEpisodes):?><section class="story-series-panel"><style>.story-series-panel{max-width:850px;margin:25px auto;padding:20px;border:1px solid #ffffff18;border-radius:18px;background:#ffffff05}.story-series-panel h2{color:#fff;margin:0 0 12px}.story-series-panel .ss-nav{display:flex;justify-content:space-between;gap:12px;margin-bottom:14px}.story-series-panel a{color:#c5b1ff;text-decoration:none}.story-series-panel .ss-row{display:flex;gap:10px;align-items:center;padding:10px 0;border-top:1px solid #ffffff12;color:#eee}.story-series-panel .ss-row.current{color:#bba4ff;font-weight:800}.story-series-panel .ss-num{width:28px;height:28px;border-radius:8px;display:grid;place-items:center;background:#8b5cf622}</style><h2><?=e($seriesName)?> · Episode <?= (int)$story['episode_number'] ?></h2><div class="ss-nav"><?php if($seriesPrev):?><a href="story.php?id=<?=(int)$seriesPrev['id']?>">← Previous Episode</a><?php else:?><span></span><?php endif;?><?php if($seriesNext):?><a href="story.php?id=<?=(int)$seriesNext['id']?>">Next Episode →</a><?php endif;?></div><a href="story-series.php?name=<?=rawurlencode($seriesName)?>">সব Episode দেখুন →</a><?php foreach($seriesEpisodes as $sei=>$sep):?><a class="ss-row <?=((int)$sep['id']===$id?'current':'')?>" href="story.php?id=<?=(int)$sep['id']?>"><span class="ss-num"><?=((int)$sep['episode_number']?:($sei+1))?></span><?=e($sep['title'])?></a><?php endforeach;?></section><?php endif;?><?php if(!account_user()):?><a class="dm-guest-earn" href="referral.php" aria-label="Point Earn"><span class="dm-guest-earn-icon">✦</span><span>Point Earn</span></a><?php endif;?><section id="comments" style="margin:28px 0;padding:18px;border:1px solid #ffffff20;border-radius:16px;background:#ffffff08"><h2>মন্তব্য</h2><?php $cq=db()->prepare("SELECT c.comment,c.created_at,u.name FROM dm_content_comments c JOIN dm_users u ON u.id=c.user_id WHERE c.content_type='story' AND c.content_id=? ORDER BY c.created_at DESC LIMIT 50");$cq->execute([(int)($_GET['id']??0)]);$cr=$cq->fetchAll();foreach($cr as $cc):?><p><strong><?=e($cc['name'])?></strong><br><?=nl2br(e($cc['comment']))?><br><small><?=e($cc['created_at'])?></small></p><?php endforeach;if(account_user()):?><form method="post" action="comment.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="type" value="story"><input type="hidden" name="id" value="<?=(int)($_GET['id']??0)?>"><textarea required name="comment" maxlength="3000" placeholder="আপনার মন্তব্য লিখুন"></textarea><button class="btn">মন্তব্য করুন</button></form><?php else:?><a href="login.php">Login করে মন্তব্য করুন</a><?php endif;?></section></main>
<?php site_footer();mobile_nav('golpo');floating_telegram();?>
<style>
.dm-floating-vote{position:fixed!important;right:16px!important;left:auto!important;bottom:82px!important;z-index:9002!important;display:flex!important;flex-direction:column!important;align-items:center!important;width:64px!important;max-width:64px!important;margin:0!important;padding:0!important;pointer-events:none!important}
.yt-body .float.float-left~.dm-floating-vote{left:16px!important;right:auto!important}
.dm-floating-vote .dm-vote-button{position:relative!important;pointer-events:auto!important;display:flex!important;width:58px!important;height:58px!important;min-height:58px!important;padding:5px 3px!important;flex-direction:column!important;gap:0!important;align-items:center!important;justify-content:center!important;border-radius:50%!important;border:1px solid rgba(210,185,255,.72)!important;background:linear-gradient(145deg,#7043d5,#342064)!important;color:#fff!important;box-shadow:0 8px 26px rgba(0,0,0,.42)!important}
.dm-floating-vote .dm-vote-icon{color:#fff!important;font-size:23px!important}.dm-floating-vote .dm-vote-label{display:block!important;color:#fff!important;font-size:10px!important;line-height:1.1!important;font-weight:900!important}.dm-floating-vote .dm-vote-count{position:absolute!important;right:-5px!important;top:-5px!important;min-width:21px!important;padding:2px 5px!important;border-radius:20px!important;background:#171326!important;color:#fff!important;font-size:10px!important}
.dm-floating-vote .dm-vote-feedback{position:absolute!important;right:0!important;top:calc(100% + 5px)!important;width:max-content!important;max-width:220px!important;padding:4px 7px!important;border-radius:8px!important;background:rgba(15,17,31,.94)!important;color:#fff!important;font-size:10px!important}
@media(max-width:700px){.dm-floating-vote{right:12px!important;bottom:80px!important}.yt-body .float.float-left~.dm-floating-vote{left:12px!important;right:auto!important}}
</style>
<div class="dm-inline-vote dm-floating-vote" data-vote-widget data-vote-type="story" data-vote-id="<?=(int)$story['id']?>" data-vote-csrf="<?=e(csrf())?>">
 <button class="dm-vote-button" type="button" aria-label="Vote দিন" title="Vote দিন"><span class="dm-vote-icon" aria-hidden="true">♥</span><span class="dm-vote-label">Vote</span><strong class="dm-vote-count" data-vote-count>0</strong></button>
 <span class="dm-vote-feedback" data-vote-feedback aria-live="polite"></span>
</div>
<?=device_ad_script()?>
<script>
(function(){document.querySelectorAll('[data-vote-widget]').forEach(function(widget){var btn=widget.querySelector('button'),count=widget.querySelector('[data-vote-count]'),feedback=widget.querySelector('[data-vote-feedback]');var type=widget.dataset.voteType,id=widget.dataset.voteId;function refresh(){var body=new URLSearchParams({type:type,id:id,csrf:widget.dataset.voteCsrf,mode:'count'});fetch('vote.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:body}).then(function(r){return r.json()}).then(function(j){if(j.success)count.textContent=String(j.votes)}).catch(function(){});}refresh();btn.addEventListener('click',function(){if(btn.disabled)return;btn.disabled=true;btn.classList.remove('is-voted');btn.classList.add('is-voting');var body=new URLSearchParams({type:type,id:id,csrf:widget.dataset.voteCsrf});fetch('vote.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:body}).then(function(r){if(r.status===401){location.href='login.php?next='+encodeURIComponent(location.pathname+location.search);throw new Error('login')}return r.json()}).then(function(j){if(!j.success)throw new Error(j.error||'ভোট দেওয়া যায়নি');count.textContent=String(j.votes);if(j.voted){btn.classList.add('is-voted');feedback.textContent='আপনার ভোট গণনা হয়েছে';}else{feedback.textContent='এই কনটেন্টে এই সপ্তাহে আপনার ভোট আগেই দেওয়া হয়েছে';}btn.classList.remove('is-voting');}).catch(function(e){btn.classList.remove('is-voting');if(e.message!=='login')feedback.textContent=e.message||'আবার চেষ্টা করুন';}).finally(function(){btn.disabled=false;});});});})();
</script>
<script>
(function(){
 var start=document.getElementById('storyUnlockStart'),status=document.getElementById('storyUnlockStatus');
 var nonce=<?=json_encode($storyPageNonce)?>,pending=false,busy=false;
 if(!start)return;
 function setStatus(t){if(status)status.textContent=t;}
 start.addEventListener('click',function(){
   if(busy||pending)return;
   var w=window.open('story-ad-gate.php?nonce='+encodeURIComponent(nonce)+'&id=<?= (int)$id ?>','_blank');
   if(!w){alert('নতুন Tab খোলা যায়নি। Browser-এর Pop-up permission চালু করে আবার চেষ্টা করুন।');return;}
   pending=true;start.disabled=true;start.textContent='বিজ্ঞাপন খুলেছে · ফিরে আসুন';setStatus('বিজ্ঞাপনের Tab থেকে এই পেজে ফিরে আসুন…');
 });
 async function verify(){
   if(!pending||busy)return;busy=true;
   try{
     var r=await fetch('story-return.php',{method:'POST',headers:{'Content-Type':'application/json','X-Requested-With':'XMLHttpRequest'},body:JSON.stringify({nonce:nonce}),credentials:'same-origin',cache:'no-store'});
     var j=await r.json();
     if(j&&j.success){pending=false;setStatus('Unlock সফল হয়েছে…');window.location.reload();}
     else if(j&&j.error==='expired'){pending=false;start.disabled=false;start.textContent='বিজ্ঞাপন দেখে গল্প Unlock করুন →';setStatus('Unlock session expired. আবার বিজ্ঞাপনটি খুলুন।');}
   }catch(e){setStatus('ফিরে আসার পর আবার একটু অপেক্ষা করুন…');}
   finally{busy=false;}
 }
 window.addEventListener('focus',verify);window.addEventListener('pageshow',verify);document.addEventListener('visibilitychange',function(){if(!document.hidden)verify();});
})();
</script><script src="assets/saved.js" defer></script></body></html>
