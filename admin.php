<?php
require __DIR__.'/db.php';
$u=me();
if(!$u||$u['role']!=='admin'){http_response_code(403);exit('<p>Admins only. <a href="index.php">Sign in on the website</a> with an admin account, then return here.</p>');}
$_SESSION['csrf']??=bin2hex(random_bytes(16));
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES);}
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!hash_equals($_SESSION['csrf'],$_POST['csrf']??'')){http_response_code(400);exit('Form expired or file too large. Reload the page.');}
 $id=(int)($_POST['id']??0);$do=$_POST['do']??'';$msg='Saved.';
 if($do==='photo'){
  $f=$_FILES['photo']??null;
  $info=$f&&$f['error']===0&&$f['size']<=2000000?getimagesize($f['tmp_name']):false;
  $ext=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'][$info['mime']??'']??null;
  $path='uploads/'.bin2hex(random_bytes(8)).".$ext";
  if($ext&&move_uploaded_file($f['tmp_name'],__DIR__."/$path"))run('UPDATE listings SET image_url=? WHERE id=?',[$path,$id]);
  else $msg='Photo not saved. Use a JPG, PNG or WebP under 2 MB.';
 }elseif($do==='approve'||$do==='reject'){
  $p=run("SELECT listing_id FROM payments WHERE id=? AND status='waiting'",[$id])->fetch();
  if($p){
   run('UPDATE payments SET status=? WHERE id=?',[$do==='approve'?'approved':'rejected',$id]);
   if($do==='approve')run("UPDATE listings SET status='Available' WHERE id=?",[$p['listing_id']]);
  }
 }else{
  $sql=['rented'=>"UPDATE listings SET status='Rented' WHERE id=?",'available'=>"UPDATE listings SET status='Available' WHERE id=?",
   'delete'=>"DELETE FROM listings WHERE id=?",'block'=>"UPDATE users SET status='blocked' WHERE id=? AND role='customer'",'unblock'=>"UPDATE users SET status='active' WHERE id=?"][$do]??null;
  if($sql)run($sql,[$id]);
 }
 $_SESSION['msg']=$msg;header('Location: admin.php');exit;
}
function form($id,$inner,$extra=''){return "<form method='post' $extra><input type='hidden' name='csrf' value='".e($_SESSION['csrf'])."'><input type='hidden' name='id' value='".(int)$id."'>$inner</form>";}
function btn($do,$id,$label,$class=''){return form($id,"<button class='$class' name='do' value='$do'>$label</button>");}
$listings=run('SELECT v.*,x.email FROM listing_view v JOIN listings l ON l.id=v.id LEFT JOIN users x ON x.id=l.user_id ORDER BY v.id DESC')->fetchAll();
$users=run('SELECT * FROM users ORDER BY id DESC')->fetchAll();
$pays=run('SELECT p.*,l.title FROM payments p LEFT JOIN listings l ON l.id=p.listing_id ORDER BY p.id DESC')->fetchAll();
$sum=0;$wait=0;foreach($pays as $p){if($p['status']==='approved')$sum+=$p['amount'];if($p['status']==='waiting')$wait++;}
$msg=$_SESSION['msg']??'';unset($_SESSION['msg']);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Hoyga admin</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="style.css">
<style>
body{display:grid;grid-template-columns:220px minmax(0,1fr);background:var(--s);min-height:100vh}
aside{background:var(--ink);color:#fff;padding:1.5rem}aside .logo{color:#fff}aside a{display:block;color:#cbd5e1;text-decoration:none;padding:.5rem 0}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:1rem}
.stats div,.panel{background:#fff;border:1px solid var(--l);border-radius:12px;padding:1rem}.stats b{display:block;font-size:1.8rem;color:var(--g)}
.panel{overflow-x:auto;margin-bottom:2rem}table{width:100%;border-collapse:collapse}td,th{padding:.7rem;border-bottom:1px solid var(--l);text-align:left}th{color:var(--m);font-size:.85rem}
td form{display:inline-block;margin:2px}td img{width:72px;height:54px;object-fit:cover;border-radius:6px}.go{background:var(--g);color:#fff}.bad{color:#b91c1c}
@media(max-width:700px){body{grid-template-columns:1fr}}
</style></head><body>
<aside><a class="logo" href="index.php">Hoyga</a><p><?=e($u['name'])?></p><a href="#payments">Payments</a><a href="#props">Listings</a><a href="#people">Users</a><a href="index.php">View website</a></aside>
<main><h1>Dashboard</h1><p role="status"><?=e($msg)?></p>
<div class="stats"><div>Listings<b><?=count($listings)?></b></div><div>Users<b><?=count($users)?></b></div><div>Payments to check<b><?=$wait?></b></div><div>Fees received<b>$<?=number_format($sum,2)?></b></div></div>
<h2 id="payments">Payments</h2><div class="panel"><table><tr><th>Listing<th>Method<th>Payer<th>Transaction ID<th>Amount<th>Status<th>Action</tr>
<?php foreach($pays as $p)echo '<tr><td>'.e($p['title']??'Deleted').'<td>'.e($p['method']).'<td>'.e($p['payer_phone']).'<td>'.e($p['reference']).'<td>$'.e($p['amount']).'<td>'.e($p['status']).'<td>'.($p['status']==='waiting'?btn('approve',$p['id'],'Approve','go').btn('reject',$p['id'],'Reject','bad'):'');
if(!$pays)echo '<tr><td colspan="7">No payments yet.';?></table></div>
<h2 id="props">Listings</h2><div class="panel"><table><tr><th>Photo<th>Property<th>Rent<th>Posted by<th>Status<th>Actions</tr>
<?php foreach($listings as $l){$r=$l['status']==='Rented';
echo '<tr><td>'.($l['image']?"<img src='".e($l['image'])."' alt=''>":'None').'<td><b>'.e($l['title']).'</b><br>'.e($l['cat'].' · '.$l['hood']).'<td>$'.e($l['price']).'<td>'.e($l['email']??'Sample').'<td>'.e($l['status']).'<td>'
.form($l['id'],"<input type='file' name='photo' accept='image/jpeg,image/png,image/webp' required aria-label='Photo'> <button name='do' value='photo'>Upload</button>","enctype='multipart/form-data'").'<br>'
.btn($r?'available':'rented',$l['id'],$r?'Mark available':'Mark rented').btn('delete',$l['id'],'Delete','bad');}?></table></div>
<h2 id="people">Users</h2><div class="panel"><table><tr><th>Name<th>Email<th>Role<th>Status<th>Action</tr>
<?php foreach($users as $x){$b=$x['status']==='blocked';
echo '<tr><td>'.e($x['name']).'<td>'.e($x['email']).'<td>'.e($x['role']).'<td>'.e($x['status']).'<td>'.($x['role']==='admin'?'':btn($b?'unblock':'block',$x['id'],$b?'Unblock':'Block'));}?></table></div></main></body></html>
