<?php
require 'functions.php';
// Audio Story download flow is additive. The existing video download token flow remains intact.
if(isset($_GET['audio_id'])){
  $u=account_user();if(!$u){header('Location: login.php?next=download.php',true,303);exit;}
  ensure_audio_story_table();ensure_profile_media_tables();$audioId=(int)$_GET['audio_id'];
  $q=db()->prepare('SELECT id,title,audio_path FROM dm_audio_stories WHERE id=? AND active=1 LIMIT 1');$q->execute([$audioId]);$audio=$q->fetch();
  if(!$audio){http_response_code(404);exit('Audio Story not found.');}
  db()->prepare('INSERT INTO dm_audio_downloads(user_id,audio_id,title,audio_path) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),audio_path=VALUES(audio_path),downloaded_at=CURRENT_TIMESTAMP')->execute([(int)$u['id'],$audioId,$audio['title'],$audio['audio_path']]);
  $path=trim((string)$audio['audio_path']);$localRoot=realpath(UPLOAD_DIR);$localFile=realpath(UPLOAD_DIR.$path);
  if($localRoot&&$localFile&&strpos($localFile,$localRoot.DIRECTORY_SEPARATOR)===0&&is_file($localFile)){
    $mime=function_exists('mime_content_type')?mime_content_type($localFile):'application/octet-stream';$ext=pathinfo($localFile,PATHINFO_EXTENSION);$safeName=preg_replace('/[^a-zA-Z0-9._-]+/','-',(string)$audio['title']).($ext?'.'.$ext:'');
    header('Content-Type: '.($mime?:'application/octet-stream'));header('Content-Length: '.filesize($localFile));header('Content-Disposition: attachment; filename="'.str_replace('"','',$safeName).'"');header('X-Content-Type-Options: nosniff');readfile($localFile);exit;
  }
  $url=audio_public_url($path);if(!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(404);exit('Audio file is unavailable.');}
  header('Cache-Control: no-store');header('Location: '.$url,true,302);exit;
}
// No video id means this endpoint displays the signed-in user's Audio Story downloads.
if(!isset($_GET['id'])){
  $u=account_user();if(!$u){header('Location: login.php?next=download.php',true,303);exit;}ensure_audio_story_table();ensure_profile_media_tables();
  $q=db()->prepare('SELECT d.*,a.cover_path,a.series_name FROM dm_audio_downloads d LEFT JOIN dm_audio_stories a ON a.id=d.audio_id AND a.active=1 WHERE d.user_id=? ORDER BY d.downloaded_at DESC');$q->execute([(int)$u['id']]);$items=$q->fetchAll();
  ?><!doctype html><html lang="bn"><head><?=site_favicon_tag()?><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,maximum-scale=1,user-scalable=no"><title>Downloads · Dark Media</title><link rel="stylesheet" href="assets/style.css"><style>.dm-downloads{max-width:850px;padding:24px 16px 60px}.dm-downloads h1{color:#fff}.dm-down-item{display:flex;align-items:center;gap:14px;padding:13px 0;border-bottom:1px solid #ffffff13;color:#eee;text-decoration:none}.dm-down-cover{width:92px;height:70px;flex:0 0 92px;border-radius:11px;overflow:hidden;background:#252238;display:grid;place-items:center;color:#c5b1ff;font-size:25px}.dm-down-cover img{width:100%;height:100%;object-fit:cover}.dm-down-copy{flex:1;min-width:0}.dm-down-copy strong{display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.dm-down-copy small{display:block;color:#999;margin-top:6px;font-size:12px}.dm-empty{padding:35px 18px;border:1px dashed #ffffff25;border-radius:15px;text-align:center;color:#aaa}</style></head><body class="yt-body"><?php site_header();?><main class="yt-main dm-downloads"><a class="back-link" href="profile.php">← Profile</a><h1>Downloads</h1><p style="color:#aaa">আপনার Download করা Audio Stories।</p><?php if(!$items):?><div class="dm-empty">এখনো কোনো Audio Story Download করেননি।</div><?php else:foreach($items as $it):$cover=trim((string)($it['cover_path']??''));$coverUrl=$cover? (preg_match('~^https?://~i',$cover)?$cover:image_url($cover)):'';?><div class="dm-down-item"><span class="dm-down-cover"><?php if($coverUrl):?><img src="<?=e($coverUrl)?>" alt=""><?php else:?>♫<?php endif;?></span><span class="dm-down-copy"><strong><?=e($it['title'])?></strong><small><?=e($it['series_name']?:'Audio Story')?> · <?=e(date('M j, Y',strtotime($it['downloaded_at'])))?></small></span><a href="audio-player.php?id=<?=(int)$it['audio_id']?>" aria-label="Listen">▶</a><a href="download.php?audio_id=<?=(int)$it['audio_id']?>" aria-label="Download again">↓</a></div><?php endforeach;endif;?></main><?php site_footer();mobile_nav('profile');?></body></html><?php exit;
}
// Original video download unlock flow — deliberately preserved.
$id=(int)($_GET['id']??0);$token=(string)($_GET['token']??'');
$s=db()->prepare('SELECT id FROM media WHERE id=? AND active=1');$s->execute([$id]);
if(!$s->fetchColumn()){http_response_code(404);exit('Video not found.');}
$state=$_SESSION['download_unlocked'][$id]??null;
if(!is_array($state)||!hash_equals((string)($state['nonce']??''),$token)){header('Location: post.php?id='.$id,true,303);exit;}
unset($_SESSION['download_unlocked'][$id]);
$url=trim((string)setting('download_global_url',''));
if(!$url||!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['http','https'],true)){http_response_code(503);exit('Global download link is not configured.');}
header('Cache-Control: no-store');header('Location: '.$url,true,302);exit;
