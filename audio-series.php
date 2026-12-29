<?php
require 'functions.php';
ensure_audio_story_table();
$name = trim((string)($_GET['name'] ?? ''));
if ($name === '' || strlen($name) > 190) { http_response_code(404); $episodes=[]; }
else { $q=db()->prepare('SELECT * FROM dm_audio_stories WHERE active=1 AND series_name=? ORDER BY episode_number ASC,id ASC'); $q->execute([$name]); $episodes=$q->fetchAll(); if(!$episodes)http_response_code(404); }
$cover = $episodes ? trim((string)($episodes[0]['cover_path'] ?? '')) : '';
$coverUrl = $cover===''?'':(preg_match('~^https?://~i',$cover)?$cover:image_url($cover));
?>
<!doctype html><html lang="bn"><head><?=site_favicon_tag()?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover"><meta name="theme-color" content="#090a12">
<title><?=e($name ?: 'Audio Series')?> · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css">
<style>
.sr-page{max-width:1050px;padding-bottom:35px}.sr-back{display:inline-block;margin:18px 0;color:#b9a5ff;text-decoration:none;font-weight:750;font-size:13px}.sr-hero{display:grid;grid-template-columns:190px minmax(0,1fr);gap:25px;align-items:center;padding:25px;border-radius:23px;border:1px solid #a88cff35;background:radial-gradient(circle at 85% 20%,#7450aa55,transparent 45%),linear-gradient(130deg,#1b1930,#10121e)}.sr-cover{width:100%;aspect-ratio:1;overflow:hidden;border-radius:17px;background:linear-gradient(135deg,#7253c5,#16152a);display:grid;place-items:center;color:white;font-size:65px}.sr-cover img{width:100%;height:100%;object-fit:cover}.sr-kicker{font-size:10px;letter-spacing:.18em;font-weight:850;color:#b8a5ff}.sr-hero h1{color:white;font-size:clamp(25px,4vw,37px);margin:10px 0}.sr-hero p{color:#b7b8c7;margin:0}.sr-list{margin-top:25px;padding:20px;border:1px solid #ffffff14;border-radius:20px;background:#ffffff04}.sr-list h2{margin:0 0 12px;color:white;font-size:19px}.sr-episode{display:flex;align-items:center;gap:13px;padding:13px 5px;border-top:1px solid #ffffff10;text-decoration:none;color:#f2efff}.sr-num{width:38px;height:38px;border-radius:12px;display:grid;place-items:center;background:#8b5cf622;color:#c9b8ff;font-weight:800}.sr-episode-copy{flex:1;min-width:0}.sr-episode-copy strong{display:block;font-size:14px}.sr-episode-copy small{display:block;color:#999bad;font-size:11px;margin-top:4px}.sr-play{width:36px;height:36px;border-radius:50%;display:grid;place-items:center;background:#8b5cf6;color:white}.sr-empty{padding:45px;text-align:center;color:#b5b5c4}
@media(max-width:560px){.sr-hero{grid-template-columns:100px minmax(0,1fr);gap:14px;padding:15px}.sr-cover{border-radius:13px;font-size:40px}.sr-hero h1{font-size:22px}.sr-list{padding:14px}.sr-episode{gap:9px}.sr-num{width:32px;height:32px}.sr-episode-copy strong{font-size:13px}}
</style></head><body class="yt-body">
<?php site_header(); render_ads('audio_header'); ?>
<main class="yt-main sr-page"><a class="sr-back" href="audio.php">← সব Audio Story</a>
<?php if(!$episodes):?><div class="sr-empty">এই Audio Series বর্তমানে পাওয়া যাচ্ছে না।</div>
<?php else:?><section class="sr-hero"><div class="sr-cover"><?php if($coverUrl!==''):?><img src="<?=e($coverUrl)?>" alt="<?=e($name)?>"><?php else:?>🎧<?php endif;?></div><div><span class="sr-kicker">DARK MEDIA · AUDIO SERIES</span><h1><?=e($name)?></h1><p><?=count($episodes)?>টি Episode · একসঙ্গে সাজানো সম্পূর্ণ Series</p></div></section>
<section class="sr-list"><h2>All Episodes</h2><?php foreach($episodes as $i=>$ep):?><a class="sr-episode" href="audio-player.php?id=<?=(int)$ep['id']?>"><span class="sr-num"><?=($i+1)?></span><span class="sr-episode-copy"><strong><?=e($ep['title'])?></strong><small>EPISODE <?=((int)$ep['episode_number'] ?: ($i+1))?><?=!empty($ep['duration_label'])?' · '.e($ep['duration_label']):''?></small></span><span class="sr-play">▶</span></a><?php endforeach;?></section><?php endif;?>
<?php render_ads('audio_footer'); ?></main>
<?php site_footer(); mobile_nav('audio'); floating_telegram(); ?><?=device_ad_script()?>
</body></html>
