<?php
$hoods=['Jigjiga Yar','Masalaha','Xero Awr','Downtown','150-ka','Ibrahim Koodbuur'];
$cats=['House'=>'Houses','Land'=>'Blank Land','Business'=>'Business Places'];
function opts($a,$first){echo "<option value=''>$first</option>";foreach($a as $k=>$v){$k=is_int($k)?$v:$k;echo "<option value='$k'>$v</option>";}}
$prices=[300=>'Up to $300',600=>'Up to $600',1000=>'Up to $1,000',2500=>'Up to $2,500',5000=>'Up to $5,000'];
function priceOpts($p){echo "<option value=''>Any price</option>";foreach($p as $k=>$v)echo "<option value='$k'>$v/mo</option>";}
?><!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Hoyga: rentals in Hargeisa</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Plus+Jakarta+Sans:wght@700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css"></head><body>
<header><a class="logo" href="#">Hoyga</a>
<button id="menu" aria-label="Menu" aria-expanded="false">☰</button>
<nav><a href="#listings" data-cat="">Browse</a><?php foreach($cats as $k=>$v)echo "<a href='#listings' data-cat='$k'>".($k=='Land'?'Land':$v)."</a>";?><a id="adminlink" href="admin.php" hidden>Admin</a><button id="account">Sign in</button><button class="btn add">List a Property</button></nav></header>
<section class="hero"><div><h1>Find Houses, Land &amp; Business Spaces for Rent</h1><p>Rent directly from owners and agents across Hargeisa.</p>
<form id="search"><select name="cat" aria-label="Category"><?php opts($cats,'All Categories');?></select>
<select name="hood" aria-label="Neighborhood"><?php opts($hoods,'All neighborhoods');?></select>
<select name="max" aria-label="Max price"><?php priceOpts($prices);?></select>
<button class="btn amber">Search Rentals</button></form></div></section>
<main id="listings">
<div class="row"><h2 id="count" aria-live="polite">Loading properties…</h2><select id="sort" aria-label="Sort"><option value="new">Newest</option><option value="low">Price: Low to High</option><option value="high">Price: High to Low</option></select></div>
<div id="tabs"></div>
<div class="row filters"><input id="q" type="search" placeholder="Search by keyword" aria-label="Keyword"><select id="hood" aria-label="Neighborhood"><?php opts($hoods,'All neighborhoods');?></select><select id="max" aria-label="Max price"><?php priceOpts($prices);?></select><button id="reset" hidden>Reset</button></div>
<div id="grid"></div>
<div id="empty" hidden><p>No rentals match these filters.</p><button class="btn" id="all">Show All Rentals</button> <button class="add">List a Property</button></div>
</main>
<section class="values"><div><h3>1. Direct owner contact</h3><p>Message or call the person renting the property.</p></div><div><h3>2. Clear property specs</h3><p>Size, price and key features before you visit.</p></div><div><h3>3. Three markets, one place</h3><p>Homes, land and business space.</p></div></section>
<footer><div><b class="logo">Hoyga</b><p>Property rentals in Hargeisa, Somaliland.</p><button class="btn add">List a Property</button></div>
<div><?php foreach($cats as $k=>$v)echo "<a href='#listings' data-cat='$k'>$v</a>";?></div>
<div><?php foreach($hoods as $h)echo "<a href='#listings' data-hood='$h'>$h</a>";?></div>
<div><p>Downtown, Hargeisa<br><a href="tel:+252630000000">+252 63 0000000</a><br>hello@example.com<br>Sat–Thu, 8am–5pm</p></div>
<small>© <?=date('Y')?> Hoyga</small></footer>
<dialog id="detail"></dialog>
<dialog id="form"><form id="add" novalidate><button type="button" class="close" aria-label="Close">✕</button><h2>List a property</h2>
<label>Title<input name="title"></label><label>Category<select name="cat"><?php foreach($cats as $k=>$v)echo "<option value='$k'>$v</option>";?></select></label>
<label>Neighborhood<select name="hood"><?php foreach($hoods as $h)echo "<option>$h</option>";?></select></label>
<label>Monthly rent (USD)<input name="price" type="number" min="1" max="5000"></label><label>Size (sqm)<input name="size" type="number" min="1"></label>
<fieldset data-for="House"><label>Bedrooms<input name="beds" type="number" min="0"></label><label>Bathrooms<input name="baths" type="number" min="0"></label><label>Furnished<select name="furnished"><option>Unfurnished</option><option>Furnished</option></select></label></fieldset>
<fieldset data-for="Land"><label>Dimensions<input name="dims" placeholder="30m × 20m"></label><label>Road access<input name="road"></label><label>Boundary<select name="wall"><option>Fenced wall</option><option>Open markers</option></select></label></fieldset>
<fieldset data-for="Business"><label>Space type<select name="type"><option>Shop</option><option>Office</option><option>Warehouse</option></select></label><label>Floor<input name="floor"></label><label>Foot traffic<select name="traffic"><option>Low</option><option>Medium</option><option>High</option></select></label></fieldset>
<label>Landmark note<input name="note"></label><label>Owner name<input name="owner"></label><label>Phone / WhatsApp<input name="phone" type="tel" placeholder="+252 63 1234567"></label><label>Image URL (optional)<input name="image" type="url"></label><label>Description<textarea name="desc"></textarea></label>
<?php $pay=require __DIR__.'/config.php';?><h3>Listing fee: $<?=htmlspecialchars($pay['fee'])?></h3><p>Send it by Zaad to <b><?=htmlspecialchars($pay['zaad'])?></b> or eDahab to <b><?=htmlspecialchars($pay['edahab'])?></b>, then enter the details. Your listing appears after we confirm the payment.</p>
<label>Paid with<select name="method"><option>Zaad</option><option>eDahab</option></select></label><label>Phone you paid from<input name="payer" type="tel"></label><label>Transaction ID<input name="reference"></label><p id="error" role="alert"></p><button class="btn">Submit listing</button></form></dialog>
<dialog id="auth"><form id="login"><button type="button" class="close" aria-label="Close">✕</button><h2 id="authtitle">Sign in</h2>
<p id="namerow" hidden><label>Name <input name="name" autocomplete="name"></label></p><p><label>Email <input name="email" type="email" autocomplete="email" required></label></p><p><label>Password <input name="password" type="password" minlength="8" required></label></p>
<p id="autherror" role="alert"></p><button class="btn">Continue</button> <button type="button" id="switch">Create an account</button></form></dialog>
<div id="toast" role="status" hidden></div>
<script src="app.js"></script></body></html>
