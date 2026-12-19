<?php
require_once __DIR__ . '/config/auth.php';
const MODES = ['General','Internship','Placement','Academic'];
const TEMPLATES = ['aurora','classic','editorial'];
const FONTS = ['modern','serif','mono'];
const COLORS = ['#6854db','#146d65','#244c85','#a34f38','#252833'];
const FIELDS = [
 'full_name'=>'Full name','email'=>'Email','phone'=>'Phone','address'=>'Address / City','dob'=>'Date of birth',
 'languages'=>'Languages','objective'=>'About / Career objective','education'=>'Education','skills'=>'Skills',
 'projects'=>'Projects','experience'=>'Experience / Activities','achievements'=>'Achievements / Certifications'
];
function blank_profile(): array {
    return array_merge(array_fill_keys(array_keys(FIELDS),''),[
        'title'=>'My biodata','profile_type'=>'Placement','template'=>'aurora','accent'=>COLORS[0],'font'=>'modern','photo'=>''
    ]);
}
function decode_profile($row): array {
    $data=json_decode($row['payload'] ?? '',true);
    $p=array_merge(blank_profile(),is_array($data)?$data:[]);
    $p['title']=$row['title']; $p['profile_type']=$row['profile_type'];
    return $p;
}
function get_profile($id) {
    global $pdo;
    $s=$pdo->prepare('SELECT b.*, c.payload, c.share_token FROM biodata b LEFT JOIN bioforge_content c ON b.biodata_id=c.biodata_id WHERE b.biodata_id=? AND b.user_id=?');
    $s->execute([$id,$_SESSION['user_id']]); return $s->fetch();
}
function score_profile(array $p): int {
    $keys=['full_name','email','phone','objective','education','skills','projects','experience','languages','achievements'];
    return count(array_filter($keys,function($k)use($p){return trim($p[$k]??'')!=='';}))*10;
}
function go($url) {header('Location: '.$url);exit;}
function profile_url($id){return 'studio.php?id='.(int)$id;}
function store_revision($id,$old){
    global $pdo;
    $s=$pdo->prepare('INSERT INTO bioforge_history(biodata_id,snapshot) VALUES(?,?)');
    $s->execute([$id,json_encode($old,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)]);
}
function write_profile($id,$profile) {
    global $pdo;
    $s=$pdo->prepare('UPDATE biodata SET title=?,profile_type=?,updated_at=CURRENT_TIMESTAMP WHERE biodata_id=? AND user_id=?');
    $s->execute([$profile['title'],$profile['profile_type'],$id,$_SESSION['user_id']]);
    $s=$pdo->prepare('INSERT INTO bioforge_content(biodata_id,payload) VALUES(?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload)');
    $s->execute([$id,json_encode($profile,JSON_UNESCAPED_UNICODE|JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR)]);
}
function navbar($back='dashboard.php') { ?>
<header class="topbar"><a class="brand" href="dashboard.php"><span class="brand-mark">B</span> BIOFORGE</a><a class="btn btn-outline btn-small" href="<?=e($back)?>">← Workspace</a></header>
<?php }
function csrf_field(){ ?><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><?php }
function page_head($title){ ?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?=e($title)?> | BIOFORGE</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/studio.css"></head>
<?php }
function resume($p,$public=false){
    $template=in_array($p['template'],TEMPLATES,true)?$p['template']:'aurora';
    $font=in_array($p['font'],FONTS,true)?$p['font']:'modern';
    $accent=in_array($p['accent'],COLORS,true)?$p['accent']:COLORS[0];
    $sections=['objective'=>'Profile','education'=>'Education','skills'=>'Skills','projects'=>'Projects','experience'=>'Experience','achievements'=>'Achievements','languages'=>'Languages'];
    $photo=$p['photo']??'';
    if (!preg_match('~^data:image/(jpeg|png|webp);base64,[A-Za-z0-9+/=]+$~D',$photo)) $photo='';
?>
<article id="paper" class="paper <?=e($template)?> <?=e($font)?>" style="--accent:<?=e($accent)?>">
 <div class="paper-head"><div><p class="paper-kicker" data-preview="profile_type"><?=e($p['profile_type'])?> PROFILE</p><h1 data-preview="full_name"><?=e($p['full_name']?:'Your name')?></h1>
 <?php if(!$public): ?><p class="contact"><span data-preview="email"><?=e($p['email'])?></span> <span data-preview="phone"><?=e($p['phone'])?></span></p><p class="contact" data-preview="address"><?=e($p['address'])?></p><?php endif;?>
 </div><img id="paperPhoto" class="paper-photo" alt="Profile photograph" <?= $photo?'src="'.e($photo).'"':'hidden'?>></div>
 <div class="paper-body">
 <?php foreach($sections as $key=>$heading): ?>
 <section class="paper-section" data-section="<?=e($key)?>" <?=trim($p[$key])===''?'hidden':''?>><h2><?=e($heading)?></h2><div class="paper-text" data-preview="<?=e($key)?>"><?=e($p[$key])?></div></section>
 <?php endforeach;?>
 <?php if(!$public): ?><section class="paper-section" data-section="dob" <?=trim($p['dob'])===''?'hidden':''?>><h2>Date of birth</h2><div class="paper-text" data-preview="dob"><?=e($p['dob'])?></div></section><?php endif;?>
 </div>
</article>
<?php }
