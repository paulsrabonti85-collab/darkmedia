<?php
require 'functions.php';
$u=account_user();
$isCount=(($_POST['mode']??'')==='count');
$isAjax=strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH']??''))==='xmlhttprequest'||$isCount;
ensure_community_tables();
if(!$u&&!$isCount){if($isAjax){http_response_code(401);header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'error'=>'LOGIN_REQUIRED']);exit;}header('Location: login.php');exit;}
if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals(csrf(),(string)($_POST['csrf']??''))){http_response_code(403);if($isAjax){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'error'=>'INVALID_REQUEST']);exit;}exit('Invalid request');}
$type=(string)($_POST['type']??'');$id=(int)($_POST['id']??0);
if(!in_array($type,['story','audio'],true)||$id<1){http_response_code(400);if($isAjax){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'error'=>'INVALID_CONTENT']);exit;}exit('Invalid content');}
$table=$type==='story'?'stories':'dm_audio_stories';$q=db()->prepare("SELECT id FROM `$table` WHERE id=? AND active=1");$q->execute([$id]);
if(!$q->fetchColumn()){http_response_code(404);if($isAjax){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>false,'error'=>'CONTENT_NOT_FOUND']);exit;}exit('Content not found');}
$voted=false;
if(!$isCount){$q=db()->prepare('INSERT IGNORE INTO dm_content_votes(content_type,content_id,user_id,week_start) VALUES(?,?,?,?)');$q->execute([$type,$id,(int)$u['id'],dm_week_start()]);$voted=$q->rowCount()>0;}
$q=db()->prepare('SELECT COUNT(*) FROM dm_content_votes WHERE content_type=? AND content_id=?');$q->execute([$type,$id]);$votes=(int)$q->fetchColumn();
if($isAjax){header('Content-Type: application/json; charset=utf-8');echo json_encode(['success'=>true,'voted'=>$voted,'votes'=>$votes],JSON_UNESCAPED_UNICODE);exit;}
header('Location: voting.php?'.($voted?'voted=1':'already=1'));exit;
