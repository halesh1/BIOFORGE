<?php
require_once __DIR__.'/studio_helpers.php';
require_login();
$id=max(0,(int)($_GET['id']??0));
$row=$id?get_profile($id):null;
if($id&&!$row){http_response_code(404);exit('Profile not found.');}
$p=$row?decode_profile($row):blank_profile();$p['full_name']=$row?$p['full_name']:$_SESSION['user_name'];
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=$_POST['action']??'save';
 try{
  if($action==='delete'&&$id){
    $s=$pdo->prepare('DELETE FROM biodata WHERE biodata_id=? AND user_id=?');$s->execute([$id,$_SESSION['user_id']]);go('dashboard.php');
  }
  if(in_array($action,['publish','unpublish'],true)&&$id){
    $s=$pdo->prepare('UPDATE bioforge_content SET share_token=? WHERE biodata_id=?');
    $s->execute([$action==='publish'?($row['share_token']?:bin2hex(random_bytes(24))):null,$id]);go(profile_url($id));
  }
  if($action==='restore'&&$id){
    $s=$pdo->prepare('SELECT snapshot FROM bioforge_history WHERE history_id=? AND biodata_id=?');
    $s->execute([(int)($_POST['history_id']??0),$id]);$snap=$s->fetchColumn();
    if(!$snap) throw new RuntimeException('Revision not found.');
    $restored=json_decode($snap,true,512,JSON_THROW_ON_ERROR);
    $pdo->beginTransaction();store_revision($id,$p);write_profile($id,$restored);$pdo->commit();go(profile_url($id));
  }
  if(!in_array($action,['save','duplicate'],true))throw new RuntimeException('Invalid action.');
  $old=$p;
  foreach(array_merge(['title'],array_keys(FIELDS)) as $k){
    $p[$k]=trim((string)($_POST[$k]??''));
    if(strlen($p[$k])>($k==='title'||$k==='full_name'?120:6000))throw new RuntimeException('A field is too long.');
  }
  foreach(['profile_type'=>MODES,'template'=>TEMPLATES,'accent'=>COLORS,'font'=>FONTS] as $k=>$choices){
    $p[$k]=in_array($_POST[$k]??'', $choices,true)?$_POST[$k]:$choices[0];
  }
  if($p['title']===''||$p['full_name']==='')throw new RuntimeException('Title and full name are required.');
  if($p['email']&&!filter_var($p['email'],FILTER_VALIDATE_EMAIL))throw new RuntimeException('Enter a valid email.');
  if($p['dob']){
    $d=DateTime::createFromFormat('!Y-m-d',$p['dob']);
    if(!$d||$d->format('Y-m-d')!==$p['dob']||$d>new DateTime('today'))throw new RuntimeException('Enter a valid date of birth.');
  }
  if(isset($_POST['remove_photo']))$p['photo']='';
  if(isset($_FILES['photo'])&&$_FILES['photo']['error']!==UPLOAD_ERR_NO_FILE){
    $f=$_FILES['photo'];if($f['error']!==UPLOAD_ERR_OK||$f['size']>1024*1024)throw new RuntimeException('Use a photograph smaller than 1 MB.');
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if(!in_array($mime,['image/jpeg','image/png','image/webp'],true)||!getimagesize($f['tmp_name']))throw new RuntimeException('Use a valid JPG, PNG or WEBP.');
    $p['photo']='data:'.$mime.';base64,'.base64_encode(file_get_contents($f['tmp_name']));
  }
  $pdo->beginTransaction();
  if(!$id||$action==='duplicate'){
    if($action==='duplicate')$p['title']=substr($p['title'],0,110).' (copy)';
    $s=$pdo->prepare('INSERT INTO biodata(user_id,title,profile_type) VALUES(?,?,?)');$s->execute([$_SESSION['user_id'],$p['title'],$p['profile_type']]);$new=(int)$pdo->lastInsertId();
  }else{$new=$id;store_revision($id,$old);}
  write_profile($new,$p);$pdo->commit();go(profile_url($new));
 }catch(Throwable $ex){
    if($pdo->inTransaction())$pdo->rollBack();
    $error=($ex instanceof RuntimeException && !($ex instanceof PDOException))?$ex->getMessage():'Could not save. Confirm the database upgrade was imported.';
 }
}
$history=[];
if($id){$s=$pdo->prepare('SELECT history_id,created_at FROM bioforge_history WHERE biodata_id=? ORDER BY history_id DESC LIMIT 15');$s->execute([$id]);$history=$s->fetchAll();}
page_head('Live studio');
?>
<body class="app-page"><?php navbar();?>
<main class="studio-layout">
 <div class="studio-heading"><div><h1>Live biodata studio</h1><p class="muted">Edit your profile and personalize your document.</p></div><?php if($id):?><a class="btn btn-outline" href="view.php?id=<?=$id?>">View / Save PDF ↗</a><?php endif;?></div>
 <?php if($error):?><div class="alert"><?=e($error)?></div><?php endif;?>
 <div class="editor-grid">
 <div class="editor-panel">
 <form id="editor" method="post" enctype="multipart/form-data"><?php csrf_field();?>
 <div class="editor-card"><div class="editor-title"><h2>Document settings</h2><?php if(!$id):?><button type="button" class="text-button" id="sample">Load example</button><?php endif;?></div>
 <label>Profile title<input name="title" maxlength="120" value="<?=e($p['title'])?>" required></label>
 <label>Purpose<select name="profile_type"><?php foreach(MODES as $v):?><option <?= $p['profile_type']===$v?'selected':''?>><?=e($v)?></option><?php endforeach;?></select></label>
 <label>Template<select name="template"><?php foreach(TEMPLATES as $v):?><option value="<?=$v?>" <?= $p['template']===$v?'selected':''?>><?=ucfirst($v)?></option><?php endforeach;?></select></label>
 <div class="setting-row"><label>Accent<select name="accent"><?php foreach(COLORS as $i=>$v):?><option value="<?=$v?>" <?=$p['accent']===$v?'selected':''?>><?=['Violet','Teal','Navy','Terracotta','Charcoal'][$i]?></option><?php endforeach;?></select></label>
 <label>Font<select name="font"><?php foreach(FONTS as $v):?><option value="<?=$v?>" <?=$p['font']===$v?'selected':''?>><?=ucfirst($v)?></option><?php endforeach;?></select></label></div></div>
 <div class="editor-card"><h2>Personal information</h2>
 <label>Profile photograph<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"><small>Optional • maximum 1 MB</small></label>
 <?php if($p['photo']):?><label class="check"><input type="checkbox" name="remove_photo"> Remove saved photograph</label><?php endif;?>
 <?php foreach(['full_name','email','phone','address','dob'] as $key):?><label><?=e(FIELDS[$key])?><input name="<?=$key?>" type="<?=['email'=>'email','dob'=>'date','phone'=>'tel'][$key]??'text'?>" value="<?=e($p[$key])?>" <?=$key==='full_name'?'required maxlength="120"':''?>></label><?php endforeach;?></div>
 <div class="editor-card"><h2>Professional details</h2>
 <?php foreach(['objective','education','skills','projects','experience','achievements','languages'] as $key):?><label><?=e(FIELDS[$key])?><textarea name="<?=$key?>" rows="<?=$key==='skills'||$key==='languages'?2:3?>" maxlength="6000"><?=e($p[$key])?></textarea></label><?php endforeach;?></div>
 <div class="sticky-actions"><button class="btn btn-primary" name="action" value="save">Save biodata</button><?php if($id):?><button class="btn btn-outline" name="action" value="duplicate">Save as copy</button><?php endif;?></div>
 </form>
 <?php if($id):?>
 <div class="editor-card"><h2>Sharing & privacy</h2><p class="muted">Public view includes your name, photo and professional sections. Email, phone, address and date of birth are hidden. Review all free-text content before publishing.</p>
 <?php if($row['share_token']):?><div id="qr"></div><label>Profile link<input readonly id="shareLink" data-token="<?=e($row['share_token'])?>"></label><button type="button" class="btn btn-outline" id="copyLink">Copy link</button> <a class="btn btn-outline" href="view.php?share=<?=e($row['share_token'])?>" target="_blank" rel="noopener">Public view</a><p class="muted">For other devices, open BIOFORGE using a reachable server address (not localhost).</p><?php endif;?>
 <form method="post"><?php csrf_field();?><button class="btn <?=$row['share_token']?'btn-outline':'btn-primary'?>" name="action" value="<?=$row['share_token']?'unpublish':'publish'?>"><?=$row['share_token']?'Make private':'Publish saved profile'?></button></form></div>
 <div class="editor-card"><h2>Version history</h2><?php if(!$history):?><p class="muted">Previous versions appear after your next save.</p><?php endif;?>
 <?php foreach($history as $h):?><form method="post" class="history-row" onsubmit="return confirm('Restore this version? Your current version will be kept in history.')"><?php csrf_field();?><input type="hidden" name="history_id" value="<?=$h['history_id']?>"><span><?=e($h['created_at'])?></span><button class="text-button" name="action" value="restore">Restore</button></form><?php endforeach;?></div>
 <form method="post" onsubmit="return confirm('Permanently delete this biodata and its history?')"><?php csrf_field();?><button class="danger-button" name="action" value="delete">Delete this biodata</button></form>
 <?php endif;?>
 </div>
 <aside class="preview-panel"><div class="score-card"><div class="score-ring" id="scoreRing" style="--score:<?=score_profile($p)?>%"><strong id="score"><?=score_profile($p)?>%</strong></div><div><h2>Profile strength</h2><p id="suggestion">Complete more fields to improve your score.</p></div></div><div class="preview-label"><span>LIVE PREVIEW</span><small>Changes update as you type</small></div><?php resume($p);?></aside>
 </div>
</main><script src="assets/js/qr-local.js"></script><script src="assets/js/studio.js"></script></body></html>
