<?php
require 'functions.php';
ensure_community_tables();
ensure_audio_story_table();
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT * FROM dm_audio_stories WHERE id=? AND active=1 LIMIT 1');
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); }
$seriesName = trim((string)($item['series_name'] ?? ''));
$episodes = [];
$prev = $next = null;
if ($item && $seriesName !== '') {
    $q = db()->prepare('SELECT * FROM dm_audio_stories WHERE active=1 AND series_name=? ORDER BY episode_number ASC,id ASC');
    $q->execute([$seriesName]); $episodes = $q->fetchAll();
    foreach ($episodes as $i => $ep) {
        if ((int)$ep['id'] === $id) {
            $prev = $episodes[$i-1] ?? null;
            $next = $episodes[$i+1] ?? null;
            break;
        }
    }
}
$cover = $item ? trim((string)($item['cover_path'] ?? '')) : '';
$coverUrl = $cover === '' ? '' : (preg_match('~^https?://~i',$cover) ? $cover : image_url($cover));
$audioUrl = $item ? audio_public_url($item['audio_path']) : '';
if($item) record_media_history('audio',$id,$item['title'],$coverUrl,'audio-player.php?id='.$id);
?>
<!doctype html><html lang="bn"><head><?=site_favicon_tag()?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover"><meta name="theme-color" content="#090a12">
<title><?= $item ? e($item['title']).' · Audio Story' : 'Audio Not Found' ?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css?v=20261223-vote-fix">
<style>
.ap-page{max-width:1000px;padding-bottom:35px}.ap-back{display:inline-flex;gap:8px;align-items:center;margin:18px 0 15px;color:#b8a5ff;text-decoration:none;font-size:13px;font-weight:750}.ap-shell{position:relative;overflow:hidden;padding:clamp(20px,4vw,42px);border:1px solid rgba(170,146,255,.22);border-radius:28px;background:radial-gradient(ellipse at 50% -5%,rgba(126,83,255,.28),transparent 47%),linear-gradient(145deg,#1b1a2d,#10121e 70%);box-shadow:0 25px 75px #0006}.ap-topline{display:flex;align-items:center;justify-content:space-between;gap:12px;color:#b6a5ff;font-size:10px;font-weight:850;letter-spacing:.18em}.ap-chip{padding:7px 10px;border-radius:30px;background:#8b5cf620;border:1px solid #a88cff40;color:#d6caff;letter-spacing:.06em}.ap-main{display:grid;grid-template-columns:minmax(220px,330px) minmax(0,1fr);gap:clamp(22px,5vw,48px);align-items:center;padding:32px 0 22px}.ap-art-wrap{position:relative;max-width:330px;width:100%;margin:auto}.ap-art{position:relative;aspect-ratio:1;border-radius:22px;overflow:hidden;background:linear-gradient(135deg,#6045b5,#171629);box-shadow:0 24px 55px #0008}.ap-art img{width:100%;height:100%;object-fit:cover}.ap-art-fallback{width:100%;height:100%;display:grid;place-items:center;color:#e4dcff;font-size:88px}.ap-art-glow{position:absolute;inset:-12px;border-radius:30px;background:#8b5cf6;filter:blur(40px);opacity:.14;z-index:0}.ap-art{z-index:1}.ap-copy .ap-label{color:#b39fff;font-size:10px;font-weight:850;letter-spacing:.17em}.ap-copy h1{font-size:clamp(25px,4vw,38px);line-height:1.2;color:#fff;margin:11px 0}.ap-copy .ap-series{color:#c5b7ff;font-size:14px;font-weight:700;margin:0 0 12px}.ap-copy .ap-description{color:#b4b5c5;line-height:1.8;font-size:14px;margin:0}.ap-player{padding:20px 0 5px}.ap-wave{height:56px;display:flex;align-items:center;justify-content:center;gap:4px;margin:0 0 14px;overflow:hidden}.ap-wave i{display:block;width:4px;height:var(--h);max-height:48px;border-radius:5px;background:linear-gradient(180deg,#c2aaff,#7954e8);opacity:.62;transform-origin:center;transition:opacity .2s}.ap-shell.is-playing .ap-wave i{opacity:1;animation:ap-wave .72s ease-in-out infinite alternate;animation-delay:var(--d)}@keyframes ap-wave{0%{transform:scaleY(.35)}100%{transform:scaleY(1)}}.ap-progress{display:flex;align-items:center;gap:12px;color:#a8a9ba;font-size:11px;font-variant-numeric:tabular-nums}.ap-progress input{flex:1;min-width:0;accent-color:#a78bfa;cursor:pointer}.ap-controls{display:flex;align-items:center;justify-content:center;gap:17px;margin-top:17px}.ap-skip{border:0;background:transparent;color:#c6c1d8;cursor:pointer;font-size:12px;font-weight:800;padding:9px}.ap-play{width:64px;height:64px;border:0;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#b18aff,#7041df);color:#fff;font-size:24px;cursor:pointer;box-shadow:0 8px 30px #8855ef66, inset 0 1px #ffffff66;transition:transform .2s,box-shadow .2s}.ap-play:hover{transform:scale(1.06);box-shadow:0 10px 36px #8855ef99}.ap-volume{display:flex;justify-content:center;align-items:center;gap:8px;margin-top:14px;color:#a9aabb;font-size:12px}.ap-volume input{width:110px;accent-color:#a78bfa}.ap-status{text-align:center;min-height:18px;margin-top:8px;color:#aaa5c1;font-size:11px}.ap-episode-nav{display:flex;justify-content:space-between;gap:12px;margin-top:22px}.ap-episode-nav a{max-width:48%;padding:12px 15px;border:1px solid #ffffff16;border-radius:13px;background:#ffffff06;color:#e8e5f4;text-decoration:none;font-size:12px}.ap-episode-nav a span{display:block;color:#a89bce;font-size:10px;margin-bottom:4px}.ap-episode-list{margin-top:26px;padding:20px;border:1px solid #ffffff14;border-radius:20px;background:#ffffff04}.ap-episode-list h2{margin:0 0 13px;color:white;font-size:18px}.ap-episode{display:flex;align-items:center;gap:12px;padding:11px 0;border-top:1px solid #ffffff0d;color:#e6e4ef;text-decoration:none}.ap-episode b{width:30px;height:30px;display:grid;place-items:center;border-radius:9px;background:#8b5cf620;color:#c8b5ff;font-size:12px}.ap-episode span{flex:1;font-size:13px}.ap-episode small{color:#a7a5b8;font-size:11px}.ap-episode.current span{color:#c3aaff;font-weight:800}.ap-notfound{text-align:center;padding:55px 20px;color:#c6c3d3}
@media(max-width:700px){.ap-main{grid-template-columns:1fr;gap:22px;padding:25px 0 10px}.ap-art-wrap{max-width:min(72vw,290px)}.ap-copy{text-align:center}.ap-copy h1{font-size:27px}.ap-copy .ap-description{font-size:13px}.ap-shell{border-radius:21px;padding:19px}.ap-wave{height:45px}.ap-episode-list{padding:15px}}
</style></head><body class="yt-body">
<?php site_header(); render_ads('audio_header'); ?>
<main class="yt-main ap-page">
<a class="ap-back" href="<?= $seriesName!=='' ? 'audio-series.php?name='.rawurlencode($seriesName) : 'audio.php' ?>">← <?= $seriesName!=='' ? 'Series-এ ফিরে যান' : 'সব Audio Story' ?></a>
<?php if(!$item): ?><div class="ap-shell ap-notfound"><h1>Audio Story পাওয়া যায়নি</h1><p>গল্পটি সরানো হয়েছে অথবা বর্তমানে প্রকাশিত নেই।</p><a class="btn" href="audio.php">Audio Story দেখুন</a></div>
<?php else: ?>
<section class="ap-shell" id="apShell">
<div class="ap-topline"><span>DARK MEDIA · PREMIUM PLAYER</span><span class="ap-chip">♫ NOW PLAYING</span></div>
<div class="ap-main"><div class="ap-art-wrap"><div class="ap-art-glow"></div><div class="ap-art"><?php if($coverUrl!==''):?><img src="<?=e($coverUrl)?>" alt="<?=e($item['title'])?>"><?php else:?><div class="ap-art-fallback">♫</div><?php endif;?></div></div>
<div class="ap-copy"><span class="ap-label"><?= $seriesName!=='' ? 'AUDIO SERIES · EPISODE '.(int)$item['episode_number'] : 'DARK MEDIA AUDIO STORY' ?></span><h1><?=e($item['title'])?></h1><?php if($seriesName!==''):?><p class="ap-series"><?=e($seriesName)?></p><?php endif;?><?php if(trim((string)$item['description'])!==''):?><p class="ap-description"><?=nl2br(e($item['description']))?></p><?php endif;?></div></div>
<div class="ap-player"><div class="ap-wave" id="apWave" aria-hidden="true"><?php for($i=0;$i<60;$i++): ?><i style="--h:<?=mt_rand(12,48)?>px;--d:<?=number_format(($i%13)*-.055,3,'.','')?>s"></i><?php endfor;?></div>
<div class="ap-progress"><span id="apCurrent">0:00</span><input id="apSeek" type="range" min="0" max="1000" value="0" aria-label="Audio progress"><span id="apDuration"><?=e($item['duration_label'] ?: '0:00')?></span></div>
<div class="ap-controls"><button class="ap-skip" id="apBack" type="button" aria-label="Back 15 seconds">↶ 15</button><button class="ap-play" id="apPlay" type="button" aria-label="Play audio">▶</button><button class="ap-skip" id="apForward" type="button" aria-label="Forward 15 seconds">15 ↷</button></div>
<div class="ap-volume">🔊 <input id="apVolume" type="range" min="0" max="1" step=".01" value="1" aria-label="Volume"></div><div class="ap-status" id="apStatus">Play বাটনে চাপ দিয়ে শুনুন</div>
<audio id="apAudio" preload="metadata" src="<?=e($audioUrl)?>"></audio></div>
<div class="ap-episode-nav" style="justify-content:center"><a href="download.php?audio_id=<?=(int)$item['id']?>">↓ Download Audio</a><button type="button" class="save-toggle" data-save-type="audio" data-save-id="<?=(int)$item['id']?>" data-save-title="<?=e($item['title'])?>" data-save-image="<?=e($coverUrl)?>" style="padding:12px 16px;border:1px solid #ffffff16;border-radius:13px;background:#ffffff06;color:#eee;cursor:pointer">♡ Add to Wishlist</button></div>
</section>
<?php if($prev||$next):?><nav class="ap-episode-nav"><?php if($prev):?><a href="audio-player.php?id=<?=(int)$prev['id']?>"><span>← PREVIOUS EPISODE</span><?=e($prev['title'])?></a><?php else:?><span></span><?php endif;?><?php if($next):?><a href="audio-player.php?id=<?=(int)$next['id']?>" style="text-align:right"><span>NEXT EPISODE →</span><?=e($next['title'])?></a><?php endif;?></nav><?php endif;?>
<?php if($episodes):?><section class="ap-episode-list"><h2><?=e($seriesName)?> · সব Episode</h2><?php foreach($episodes as $ep):?><a class="ap-episode <?=((int)$ep['id']===$id?'current':'')?>" href="audio-player.php?id=<?=(int)$ep['id']?>"><b><?=((int)$ep['id']===$id?'♫':(int)$ep['episode_number'])?></b><span><?=e($ep['title'])?></span><small><?=e($ep['duration_label'] ?: 'Audio')?></small></a><?php endforeach;?></section><?php endif;?>
<?php endif;?>
<?php render_ads('audio_footer'); ?><section id="comments" style="margin:28px 0;padding:18px;border:1px solid #ffffff20;border-radius:16px;background:#ffffff08"><h2>মন্তব্য</h2><?php $cq=db()->prepare("SELECT c.comment,c.created_at,u.name FROM dm_content_comments c JOIN dm_users u ON u.id=c.user_id WHERE c.content_type='audio' AND c.content_id=? ORDER BY c.created_at DESC LIMIT 50");$cq->execute([(int)($_GET['id']??0)]);$cr=$cq->fetchAll();foreach($cr as $cc):?><p><strong><?=e($cc['name'])?></strong><br><?=nl2br(e($cc['comment']))?><br><small><?=e($cc['created_at'])?></small></p><?php endforeach;if(account_user()):?><form method="post" action="comment.php"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="type" value="audio"><input type="hidden" name="id" value="<?=(int)($_GET['id']??0)?>"><textarea required name="comment" maxlength="3000" placeholder="আপনার মন্তব্য লিখুন"></textarea><button class="btn">মন্তব্য করুন</button></form><?php else:?><a href="login.php">Login করে মন্তব্য করুন</a><?php endif;?></section></main>

<?php site_footer(); mobile_nav('audio'); floating_telegram(); ?>
<style>
.dm-floating-vote{position:fixed!important;right:16px!important;left:auto!important;bottom:82px!important;z-index:9002!important;display:flex!important;flex-direction:column!important;align-items:center!important;width:64px!important;max-width:64px!important;margin:0!important;padding:0!important;pointer-events:none!important}
.dm-floating-vote .dm-vote-button{position:relative!important;pointer-events:auto!important;display:flex!important;width:58px!important;height:58px!important;min-height:58px!important;padding:5px 3px!important;flex-direction:column!important;gap:0!important;align-items:center!important;justify-content:center!important;border-radius:50%!important;border:1px solid rgba(210,185,255,.72)!important;background:linear-gradient(145deg,#7043d5,#342064)!important;color:#fff!important;box-shadow:0 8px 26px rgba(0,0,0,.42)!important}
.dm-floating-vote .dm-vote-icon{color:#fff!important;font-size:23px!important}.dm-floating-vote .dm-vote-label{display:block!important;color:#fff!important;font-size:10px!important;line-height:1.1!important;font-weight:900!important}.dm-floating-vote .dm-vote-count{position:absolute!important;right:-5px!important;top:-5px!important;min-width:21px!important;padding:2px 5px!important;border-radius:20px!important;background:#171326!important;color:#fff!important;font-size:10px!important}
.dm-floating-vote .dm-vote-feedback{position:absolute!important;right:0!important;top:calc(100% + 5px)!important;width:max-content!important;max-width:220px!important;padding:4px 7px!important;border-radius:8px!important;background:rgba(15,17,31,.94)!important;color:#fff!important;font-size:10px!important}
@media(max-width:700px){.dm-floating-vote{right:12px!important;bottom:80px!important}}
</style>
<div class="dm-inline-vote dm-floating-vote" data-vote-widget data-vote-type="audio" data-vote-id="<?=(int)$item['id']?>" data-vote-csrf="<?=e(csrf())?>">
 <button class="dm-vote-button" type="button" aria-label="Vote দিন" title="Vote দিন"><span class="dm-vote-icon" aria-hidden="true">♥</span><span class="dm-vote-label">Vote</span><strong class="dm-vote-count" data-vote-count>0</strong></button>
 <span class="dm-vote-feedback" data-vote-feedback aria-live="polite"></span>
</div>
<?=device_ad_script()?>
<script>
(function(){document.querySelectorAll('[data-vote-widget]').forEach(function(widget){var btn=widget.querySelector('button'),count=widget.querySelector('[data-vote-count]'),feedback=widget.querySelector('[data-vote-feedback]');var type=widget.dataset.voteType,id=widget.dataset.voteId;function refresh(){fetch('vote.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded'},body:new URLSearchParams({type:type,id:id,csrf:widget.dataset.voteCsrf,mode:'count'})}).then(function(r){return r.json()}).then(function(j){if(j.success)count.textContent=String(j.votes)}).catch(function(){});}refresh();btn.addEventListener('click',function(){if(btn.disabled)return;btn.disabled=true;btn.classList.add('is-voting');fetch('vote.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded','X-Requested-With':'XMLHttpRequest'},body:new URLSearchParams({type:type,id:id,csrf:widget.dataset.voteCsrf})}).then(function(r){if(r.status===401){location.href='login.php?next='+encodeURIComponent(location.pathname+location.search);throw new Error('login')}return r.json()}).then(function(j){if(!j.success)throw new Error(j.error||'ভোট দেওয়া যায়নি');count.textContent=String(j.votes);if(j.voted){btn.classList.add('is-voted');feedback.textContent='আপনার ভোট গণনা হয়েছে';}else{feedback.textContent='এই Audio Story-তে এই সপ্তাহে আপনার ভোট আগেই দেওয়া হয়েছে';}btn.classList.remove('is-voting');}).catch(function(e){btn.classList.remove('is-voting');if(e.message!=='login')feedback.textContent=e.message||'আবার চেষ্টা করুন';}).finally(function(){btn.disabled=false;});});});})();
</script>
<script>
(function(){
 const audio=document.getElementById('apAudio'); if(!audio)return;
 const shell=document.getElementById('apShell'), play=document.getElementById('apPlay'), seek=document.getElementById('apSeek');
 const current=document.getElementById('apCurrent'), duration=document.getElementById('apDuration'), status=document.getElementById('apStatus');
 const fmt=n=>{if(!Number.isFinite(n))return '0:00';n=Math.max(0,Math.floor(n));return Math.floor(n/60)+':'+String(n%60).padStart(2,'0')};
 function update(){current.textContent=fmt(audio.currentTime);if(Number.isFinite(audio.duration)&&audio.duration>0){duration.textContent=fmt(audio.duration);if(!seek.matches(':active'))seek.value=String(Math.round(audio.currentTime/audio.duration*1000));}}
 function setPlaying(on){shell.classList.toggle('is-playing',on);play.textContent=on?'Ⅱ':'▶';play.setAttribute('aria-label',on?'Pause audio':'Play audio');}
 play.addEventListener('click',async()=>{try{if(audio.paused){await audio.play();}else{audio.pause();}}catch(e){status.textContent='Audio চালানো যাচ্ছে না। Audio URL বা ফাইলটি পরীক্ষা করুন।';}});
 audio.addEventListener('play',()=>{setPlaying(true);status.textContent='এখন Audio Story চলছে…';});
 audio.addEventListener('pause',()=>{setPlaying(false);if(!audio.ended)status.textContent='Paused';});
 audio.addEventListener('ended',()=>{setPlaying(false);status.textContent='Episode শেষ হয়েছে';});
 audio.addEventListener('timeupdate',update);audio.addEventListener('loadedmetadata',update);
 audio.addEventListener('error',()=>{status.textContent='Audio load হয়নি। Admin Panel-এ Audio File/URL পরীক্ষা করুন।';});
 seek.addEventListener('input',()=>{if(Number.isFinite(audio.duration)&&audio.duration>0){audio.currentTime=(Number(seek.value)/1000)*audio.duration;update();}});
 document.getElementById('apBack').addEventListener('click',()=>{audio.currentTime=Math.max(0,audio.currentTime-15);});
 document.getElementById('apForward').addEventListener('click',()=>{if(Number.isFinite(audio.duration))audio.currentTime=Math.min(audio.duration,audio.currentTime+15);});
 document.getElementById('apVolume').addEventListener('input',e=>{audio.volume=Number(e.target.value);});
})();
</script><script src="assets/saved.js" defer></script></body></html>
