<?php
header('Content-Type: application/json');
function out($d, $c = 200)
{
    http_response_code($c);
    echo json_encode($d);
    exit;
}
set_exception_handler(function ($e) {
    error_log($e->getMessage());
    out(['error' => 'Database error. Check config.php and that hoyga.sql is imported.'], 500);
});
require __DIR__ . '/db.php';
function shape($r)
{
    $r['id'] = (string) $r['id'];
    $r['price'] = (float) $r['price'];
    $r['size'] = (float) $r['size'];
    $r['created'] = (int) $r['created'];
    return $r;
}

$u = me();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (isset($_GET['me']))
        out(['user' => $u]);
    $rows = run("SELECT v.*,l.user_id FROM listing_view v JOIN listings l ON l.id=v.id LEFT JOIN users x ON x.id=l.user_id WHERE v.status='Available' AND (x.status IS NULL OR x.status='active') ORDER BY v.created DESC, v.id DESC")->fetchAll();
    out(array_map(function ($r) use ($u) {
        $r['mine'] = $u && $r['user_id'] == $u['id'];
        unset($r['user_id']);
        return shape($r); }, $rows));
}
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0)
    out(['error' => 'Send JSON.'], 415);
$in = json_decode(file_get_contents('php://input'), true);
if (!is_array($in))
    out(['error' => 'Invalid request.'], 400);
$t = fn($k, $n = 120) => is_scalar($in[$k] ?? null) ? mb_substr(trim((string) $in[$k]), 0, $n) : '';

$act = $t('action');
if ($act === 'register' || $act === 'login') {
    $email = strtolower($t('email', 190));
    $pass = is_string($in['password'] ?? null) ? $in['password'] : '';
    if ($act === 'register') {
        if ($t('name') === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || strlen($pass) > 72)
            out(['error' => 'Enter your name, a valid email and a password of 8 to 72 characters.'], 422);
        if (run('SELECT 1 FROM users WHERE email=?', [$email])->fetch())
            out(['error' => 'That email already has an account. Sign in instead.'], 409);
        run('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)', [$t('name'), $email, password_hash($pass, PASSWORD_DEFAULT)]);
    }
    $row = run("SELECT id,password_hash FROM users WHERE email=? AND status='active'", [$email])->fetch();
    if (!$row || !password_verify($pass, $row['password_hash'])) {
        sleep(1);
        out(['error' => 'Wrong email or password.'], 401);
    }
    session_regenerate_id(true);
    $_SESSION['uid'] = $row['id'];
    out(['user' => me()]);
}
if ($act === 'logout') {
    $_SESSION = [];
    session_destroy();
    out(['ok' => true]);
}
if (!$u)
    out(['error' => 'Please sign in first.'], 401);
if ($act === 'delete') {
    $s = run('DELETE FROM listings WHERE id=? AND user_id=?', [$t('id'), $u['id']]);
    $s->rowCount() ? out(['ok' => true]) : out(['error' => 'You can only remove your own listing.'], 403);
}

$cat = $t('cat');
$types = [
    'House' => ['house_details', ['beds' => 'bedrooms', 'baths' => 'bathrooms', 'furnished' => 'furnished']],
    'Land' => ['land_details', ['dims' => 'dimensions', 'road' => 'road_access', 'wall' => 'boundary']],
    'Business' => ['business_details', ['type' => 'space_type', 'floor' => 'floor_level', 'traffic' => 'foot_traffic']]
];
if (!isset($types[$cat]))
    out(['error' => 'Choose a category.'], 422);
[$table, $map] = $types[$cat];
foreach (array_merge(['title', 'hood', 'price', 'size', 'owner', 'phone', 'desc'], array_keys($map)) as $k)
    if ($t($k) === '')
        out(['error' => "Please fill in: $k"], 422);
foreach (['furnished' => ['Furnished', 'Unfurnished'], 'wall' => ['Fenced wall', 'Open markers'], 'type' => ['Shop', 'Office', 'Warehouse'], 'traffic' => ['Low', 'Medium', 'High']] as $k => $ok)
    if (isset($map[$k]) && !in_array($t($k), $ok, true))
        out(['error' => "Invalid value: $k"], 422);
foreach (['beds', 'baths'] as $k)
    if (isset($map[$k]) && (!ctype_digit($t($k)) || $t($k) > 50))
        out(['error' => "$k must be a whole number from 0 to 50."], 422);
$price = (float) $t('price');
$size = (float) $t('size');
if ($price < 1 || $price > 5000 || $size <= 0 || $size > 1000000)
    out(['error' => 'Check the rent ($1–5,000) and size.'], 422);
if (!preg_match('/^\+252\s?63[\s\d]{6,10}$/', $t('phone')))
    out(['error' => 'Use a +252 63 phone number.'], 422);
$image = $t('image', 500);
if ($image !== '' && !preg_match('#^https://#', $image))
    out(['error' => 'Image URL must start with https://'], 422);
$hood = run('SELECT id FROM neighborhoods WHERE name=?', [$t('hood')])->fetchColumn();
if (!$hood)
    out(['error' => 'Choose a neighborhood.'], 422);

$method = $t('method');
$payer = $t('payer', 20);
$ref = strtoupper($t('reference', 40));
if (!in_array($method, ['Zaad', 'eDahab'], true) || !preg_match('/^\+?[\d\s]{7,15}$/', $payer) || !preg_match('/^[A-Z0-9.\-]{6,40}$/', $ref))
    out(['error' => 'Enter the payment method, paying phone number and transaction ID.'], 422);
if (run('SELECT 1 FROM payments WHERE reference=?', [$ref])->fetch())
    out(['error' => 'That transaction ID was already used.'], 409);
$fee = (require __DIR__ . '/config.php')['fee'];
$db->beginTransaction();
run(
    'INSERT INTO listings (category,neighborhood_id,title,price,size_sqm,note,description,owner_name,phone,image_url,user_id,status) VALUES (?,?,?,?,?,?,?,?,?,?,?,\'Pending\')',
    [$cat, $hood, $t('title'), $price, $size, $t('note'), $t('desc', 800), $t('owner'), $t('phone', 20), $image ?: null, $u['id']]
);
$id = $db->lastInsertId();
$limits = ['dims' => 40, 'floor' => 30];
$vals = [$id];
foreach (array_keys($map) as $k)
    $vals[] = $t($k, $limits[$k] ?? 120);
run("INSERT INTO $table (listing_id," . implode(',', $map) . ") VALUES (?,?,?,?)", $vals);
run('INSERT INTO payments (listing_id,user_id,method,payer_phone,reference,amount) VALUES (?,?,?,?,?,?)', [$id, $u['id'], $method, $payer, $ref, $fee]);
$db->commit();
out(['listing' => shape(run('SELECT * FROM listing_view WHERE id=?', [$id])->fetch()) + ['mine' => true]], 201);
