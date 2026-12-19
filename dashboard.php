<?php
require_once __DIR__.'/studio_helpers.php';
require_login();
try {
 $s=$pdo->prepare('SELECT b.*,c.payload,c.share_token FROM biodata b LEFT JOIN bioforge_content c ON b.biodata_id=c.biodata_id WHERE b.user_id=? ORDER BY b.updated_at DESC,b.biodata_id DESC');
 $s->execute([$_SESSION['user_id']]);$rows=$s->fetchAll();
} catch(PDOException $ex) { exit('Upgrade database first: open phpMyAdmin, select bioforge, import database/upgrade.sql. Then refresh.'); }
$published=count(array_filter($rows,function($r){return !empty($r['share_token']);}));
$best=0;foreach($rows as $r){$best=max($best,score_profile(decode_profile($r)));}
page_head('Workspace');
?>
<body class="app-page">
<header class="topbar"><a class="brand" href="dashboard.php"><span class="brand-mark">B</span> BIOFORGE</a><div class="topbar-right"><span class="welcome"><?=e($_SESSION['user_name'])?></span><form method="post" action="logout.php"><?php csrf_field();?><button class="btn btn-outline btn-small">Log out</button></form></div></header>
<main class="workspace">
 <section class="studio-hero"><div><p class="eyebrow">YOUR CAREER PROFILE STUDIO</p><h1>Welcome, <?=e(explode(' ',trim($_SESSION['user_name']))[0])?>.</h1><p>One workspace for every version of you.</p><a class="btn btn-light" href="studio.php">＋ Create biodata</a></div><div class="hero-art" aria-hidden="true"><div class="mock-paper"><div class="mock-avatar"></div><b></b><i></i><i></i><hr><i></i><i></i><i></i></div><span class="hero-chip">✦ Your next opportunity</span></div></section>
 <div class="metric-grid"><div><small>Saved biodata</small><strong><?=count($rows)?></strong></div><div><small>Best profile strength</small><strong><?=$best?>%</strong></div><div><small>Published profiles</small><strong><?=$published?></strong></div></div>
 <div class="workspace-title"><div><h2>My biodata</h2><p class="muted">Create a different profile for every opportunity.</p></div><a class="btn btn-primary" href="studio.php">＋ New profile</a></div>
 <?php if(!$rows): ?><div class="empty-state"><span>▤</span><h2>Your first profile awaits</h2><p>Start with a blank document or use the example inside the editor.</p><a class="btn btn-primary" href="studio.php">Open live studio →</a></div><?php endif;?>
 <div class="documents">
 <?php foreach($rows as $r): $p=decode_profile($r);$id=(int)$r['biodata_id'];?>
 <article class="doc-card"><div class="doc-thumb" style="--accent:<?=e(in_array($p['accent'],COLORS,true)?$p['accent']:COLORS[0])?>"><div class="tiny-paper"><h3><?=e($p['full_name']?:'Your name')?></h3><i></i><i></i><i></i><i></i><i></i></div></div><div class="doc-info"><small><?=e($p['profile_type'])?> · <?=$r['share_token']?'Shared':'Private'?></small><h3><?=e($r['title'])?></h3><div class="progress"><i style="width:<?=score_profile($p)?>%"></i></div><small><?=score_profile($p)?>% complete</small><div class="doc-actions"><a class="btn btn-primary" href="studio.php?id=<?=$id?>">Edit / share</a><a class="btn btn-outline" href="view.php?id=<?=$id?>">View</a></div></div></article>
 <?php endforeach;?>
 </div>
</main></body></html>
