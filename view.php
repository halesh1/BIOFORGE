<?php
require_once __DIR__.'/studio_helpers.php';
$public=isset($_GET['share']);
if($public){
 $token=(string)$_GET['share'];
 if(!preg_match('/^[a-f0-9]{48}$/D',$token)){http_response_code(404);exit('Profile not available.');}
 $s=$pdo->prepare('SELECT b.*,c.payload FROM biodata b JOIN bioforge_content c ON b.biodata_id=c.biodata_id WHERE c.share_token=?');$s->execute([$token]);$row=$s->fetch();
}else{require_login();$row=get_profile((int)($_GET['id']??0));}
if(!$row){http_response_code(404);exit('Profile not available.');}
$p=decode_profile($row);page_head($public?$p['full_name']:$p['title']);
?>
<body class="app-page"><header class="topbar no-print"><a class="brand" href="<?=$public?'#':'dashboard.php'?>"><span class="brand-mark">B</span> BIOFORGE</a><div class="topbar-right"><?php if(!$public):?><a class="btn btn-outline btn-small" href="studio.php?id=<?=(int)$row['biodata_id']?>">Edit</a><?php endif;?><button class="btn btn-primary btn-small" onclick="window.print()">Save as PDF / Print</button></div></header><main class="view-wrap"><?php resume($p,$public);?></main></body></html>
