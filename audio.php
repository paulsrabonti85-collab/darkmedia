<?php
require 'functions.php';
ensure_audio_story_table();

$rows = db()->query("SELECT * FROM dm_audio_stories WHERE active=1 ORDER BY created_at DESC, id DESC")->fetchAll();
$seriesMap = [];
$standalone = [];
foreach ($rows as $row) {
    $name = trim((string)($row['series_name'] ?? ''));
    if ($name !== '') $seriesMap[$name][] = $row;
    else $standalone[] = $row;
}
$popular = $seriesMap;
uasort($popular, function($a, $b) {
    $cmp = count($b) <=> count($a);
    if ($cmp !== 0) return $cmp;
    return strcmp((string)($b[0]['created_at'] ?? ''), (string)($a[0]['created_at'] ?? ''));
});
$popular = array_slice($popular, 0, 4, true);
$latest = array_slice($standalone, 0, 8);
function audio_cover_src($row) {
    $cover = trim((string)($row['cover_path'] ?? ''));
    return $cover === '' ? '' : (preg_match('~^https?://~i', $cover) ? $cover : image_url($cover));
}
function audio_story_tile($row) {
    $cover = audio_cover_src($row);
    $url = 'audio-player.php?id='.(int)$row['id'];
    echo '<a class="as-story-tile" href="'.e($url).'">';
    echo '<span class="as-cover">';
    if ($cover !== '') echo '<img loading="lazy" src="'.e($cover).'" alt="'.e($row['title']).'">';
    else echo '<span class="as-cover-placeholder">♫</span>';
    echo '<span class="as-cover-play">▶</span></span>';
    echo '<span class="as-tile-copy"><small>'.(!empty($row['episode_number'])?'EPISODE '.(int)$row['episode_number']:'AUDIO STORY').'</small><strong>'.e($row['title']).'</strong><span>'.e($row['duration_label'] ?: 'Audio story').'</span></span>';
    echo '</a>';
}
?>
<!doctype html><html lang="bn"><head><?=site_favicon_tag()?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no,viewport-fit=cover"><meta name="theme-color" content="#090a12">
<title>Audio Story · <?=e(setting('site_name','Dark Media'))?></title><link rel="stylesheet" href="assets/style.css">
<style>
.as-page{max-width:1220px;padding-bottom:30px}.as-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:minmax(0,1.25fr) minmax(220px,.75fr);gap:24px;align-items:center;padding:clamp(24px,5vw,54px);margin:20px 0 30px;border:1px solid rgba(166,143,255,.24);border-radius:28px;background:radial-gradient(ellipse at 78% 48%,rgba(126,82,255,.32),transparent 40%),linear-gradient(120deg,#19172e 0%,#101321 68%,#17132a 100%);box-shadow:0 22px 65px rgba(0,0,0,.25)}
.as-kicker{display:inline-flex;align-items:center;gap:8px;color:#b9a8ff;font-size:11px;font-weight:850;letter-spacing:.2em}.as-hero h1{font-size:clamp(30px,5vw,48px);line-height:1.12;margin:14px 0 12px;color:#fff}.as-hero p{max-width:650px;color:#c1c2d1;line-height:1.85;margin:0}.as-hero-art{min-height:190px;display:grid;place-items:center;position:relative}.as-disc{width:min(220px,65vw);aspect-ratio:1;border-radius:50%;background:radial-gradient(circle,#28243e 0 8%,#090a12 9% 17%,#30275b 18% 19%,#151322 20% 34%,#3b2c72 35% 36%,#11111d 37% 57%,#6047b7 58% 59%,#161424 60%);box-shadow:0 18px 55px #0009;display:grid;place-items:center;animation:as-float 5s ease-in-out infinite}.as-disc span{width:52px;height:52px;border-radius:50%;display:grid;place-items:center;background:linear-gradient(135deg,#9b6cff,#6335d6);color:white;font-size:22px;box-shadow:0 0 32px #865aff80}@keyframes as-float{50%{transform:translateY(-9px) rotate(4deg)}}.as-section{margin:30px 0}.as-section-head{display:flex;align-items:end;justify-content:space-between;gap:12px;margin-bottom:16px}.as-section-head h2{margin:0;color:#fff;font-size:clamp(20px,3vw,25px)}.as-section-head p{margin:5px 0 0;color:var(--muted,#9b9caf);font-size:13px}.as-popular-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:15px}.as-series-card{position:relative;overflow:hidden;display:block;min-width:0;text-decoration:none;color:inherit;border:1px solid rgba(255,255,255,.09);border-radius:19px;background:linear-gradient(145deg,#1b1b2a,#11131d);transition:transform .22s,border-color .22s,box-shadow .22s}.as-series-card:hover{transform:translateY(-4px);border-color:#8d70e7;box-shadow:0 16px 35px #0005}.as-series-art{aspect-ratio:16/10;position:relative;overflow:hidden;background:radial-gradient(circle at 70% 25%,#8a5aff,#27204c 42%,#11131d 75%);display:grid;place-items:center}.as-series-art img{width:100%;height:100%;object-fit:cover;position:absolute;inset:0}.as-series-art:after{content:"";position:absolute;inset:0;background:linear-gradient(0deg,#090a12b8,transparent 70%)}.as-series-art .as-series-icon{position:relative;z-index:1;font-size:42px;text-shadow:0 4px 20px #000}.as-popular-badge{position:absolute;top:12px;left:12px;z-index:2;padding:6px 9px;border-radius:20px;background:#21183dcc;border:1px solid #b59cff66;color:#e4d9ff;font-size:10px;font-weight:800;letter-spacing:.08em}.as-series-info{padding:14px}.as-series-info strong{display:block;color:#fff;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.as-series-info small{display:block;margin-top:6px;color:#a7a8b8;font-size:12px}.as-series-info .as-open{display:inline-block;margin-top:13px;color:#b9a4ff;font-size:12px;font-weight:800}.as-story-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:16px}.as-story-tile{display:flex;flex-direction:column;gap:10px;min-width:0;padding:10px;border:1px solid rgba(255,255,255,.08);border-radius:17px;background:rgba(255,255,255,.025);text-decoration:none;color:inherit;transition:transform .2s,border-color .2s}.as-story-tile:hover{transform:translateY(-3px);border-color:#8d70e7}.as-cover{position:relative;display:block;aspect-ratio:1;border-radius:12px;overflow:hidden;background:linear-gradient(135deg,#5940a9,#161629);}.as-cover img{width:100%;height:100%;object-fit:cover}.as-cover-placeholder{display:grid;place-items:center;width:100%;height:100%;font-size:48px;color:#d9ceff}.as-cover-play{position:absolute;right:10px;bottom:10px;width:36px;height:36px;display:grid;place-items:center;border-radius:50%;background:#8b5cf6;color:white;box-shadow:0 5px 18px #0008}.as-tile-copy{display:grid;gap:5px}.as-tile-copy small{color:#aa98ff;font-size:9px;font-weight:850;letter-spacing:.13em}.as-tile-copy strong{color:#f6f5ff;font-size:14px;line-height:1.45}.as-tile-copy>span{color:#9698aa;font-size:11px}.as-empty{padding:35px 20px;text-align:center;border:1px dashed #ffffff30;border-radius:18px;color:#aeb0bf}.as-empty strong{display:block;color:white;margin-bottom:7px}
@media(max-width:900px){.as-popular-grid,.as-story-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.as-hero{grid-template-columns:1fr .55fr}}
@media(max-width:560px){.as-page{padding-left:14px;padding-right:14px}.as-hero{grid-template-columns:1fr;padding:25px 20px;border-radius:21px}.as-hero-art{min-height:125px}.as-disc{width:130px}.as-popular-grid,.as-story-grid{gap:10px}.as-series-info{padding:11px}.as-series-info strong{font-size:14px}.as-story-tile{padding:8px}.as-tile-copy strong{font-size:13px}}
</style></head><body class="yt-body">
<?php site_header(); render_ads('audio_header'); ?>
<main class="yt-main as-page">
<section class="as-hero"><div><span class="as-kicker">DARK MEDIA · AUDIO EXPERIENCE</span><h1>গল্প শুনুন,<br>হারিয়ে যান অন্য জগতে।</h1><p>নতুন অডিও গল্প আবিষ্কার করুন, প্রিয় Audio Series-এর প্রতিটি Episode শুনুন—একটি Premium Listening Experience-এ।</p></div><div class="as-hero-art" aria-hidden="true"><div class="as-disc"><span>♫</span></div></div></section>
<?php if(!$rows): ?><div class="as-empty"><strong>এখনো কোনো Audio Story প্রকাশিত হয়নি।</strong>নতুন গল্প প্রকাশ হলে এখানে দেখতে পাবেন।</div>
<?php else: ?>
<?php if($popular): ?><section class="as-section"><div class="as-section-head"><div><h2>জনপ্রিয় Audio Series</h2><p>সবচেয়ে বেশি Episode-সহ Series আগে দেখানো হচ্ছে</p></div></div><div class="as-popular-grid">
<?php foreach($popular as $name=>$episodes): $coverRow=$episodes[0]; $cover=audio_cover_src($coverRow); ?>
<a class="as-series-card" href="audio-series.php?name=<?=rawurlencode($name)?>"><div class="as-series-art"><?php if($cover!==''):?><img loading="lazy" src="<?=e($cover)?>" alt="<?=e($name)?>"><?php endif;?><span class="as-series-icon">🎧</span><span class="as-popular-badge">POPULAR SERIES</span></div><div class="as-series-info"><strong><?=e($name)?></strong><small><?=count($episodes)?> Episodes · Audio Series</small><span class="as-open">Series শুনুন →</span></div></a>
<?php endforeach; ?></div></section><?php endif; ?>
<?php if($standalone): ?><section class="as-section"><div class="as-section-head"><div><h2>একক Audio Stories</h2><p>আপনার পছন্দের গল্প বেছে নিয়ে শুনুন</p></div></div><div class="as-story-grid"><?php foreach($latest as $item) audio_story_tile($item); ?></div></section><?php endif; ?>
<?php if($seriesMap): ?><section class="as-section"><div class="as-section-head"><div><h2>সব Audio Series</h2><p>প্রতিটি Series-এর সব Episode এক জায়গায়</p></div></div><div class="as-story-grid"><?php foreach($seriesMap as $episodes) audio_story_tile($episodes[0]); ?></div></section><?php endif; ?>
<?php endif; ?>
<?php render_ads('audio_footer'); ?></main>
<?php site_footer(); mobile_nav('audio'); floating_telegram(); ?><?=device_ad_script()?>
</body></html>
