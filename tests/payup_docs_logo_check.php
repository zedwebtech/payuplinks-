<?php
// Regression: PayPal review pack logos (txn_info/fulfillment/supplier), logo uniqueness, services/terms/feedback local generators
$_SERVER['REQUEST_URI']='/'; $_SERVER['HTTP_HOST']='localhost';
require '/app/payup/bootstrap.php';
foreach (['controllers/admin.php','controllers/publicpay.php','controllers/staff.php','controllers/home.php'] as $f) require_once '/app/payup/'.$f;
$fail = 0; $pass = 0;
function ok($c, $m){ global $fail,$pass; if($c){$pass++; echo "PASS $m\n";} else {$fail++; echo "FAIL $m\n";} }

// --- PayPal review pack docs include logo
foreach ([1,2,3,537,538,547,548,562] as $cid) {
    $c = company_by_id($cid);
    if (!$c) { echo "SKIP company $cid not found\n"; continue; }
    $hasLogo = strpos((string)($c['logo'] ?? ''), 'data:image') === 0 || trim((string)($c['logo'] ?? '')) !== '';
    $st = db()->prepare("SELECT * FROM orders WHERE company_id=? ORDER BY (status='paid') DESC, id DESC LIMIT 1"); $st->execute([$cid]); $o = $st->fetch();
    if (!$o) { $o = ['uid'=>'testuid0000','company_id'=>$cid,'link_id'=>0,'amount'=>10,'currency'=>'USD','status'=>'paid','gateway'=>'paypal','customer_name'=>'TEST_Customer','customer_email'=>'test@example.com','created_at'=>gmdate('c'),'txn_id'=>'T1','items_json'=>'[]','billing_json'=>'{}','feedback_meta'=>'{}']; }
    $ls = db()->prepare('SELECT * FROM payment_links WHERE id=?'); $ls->execute([(int)($o['link_id'] ?? 0)]); $l = $ls->fetch() ?: ['title'=>'x','id'=>0,'token'=>'x'];
    $t = txn_info_html($c,$o,$l,'X1'); $f = fulfillment_html($c,$o,$l,'X1'); $s = supplier_info_html($c,$o,$l,'X1');
    $fam = function_exists('company_design') ? (company_design($cid)['name'] ?? (company_design($cid)['family'] ?? '?')) : '?';
    echo "company $cid '{$c['name']}' logo=".($hasLogo?'yes':'no')." family=".(is_string($fam)?$fam:json_encode($fam))."\n";
    if ($hasLogo) {
        ok(stripos($t,'<img')!==false, "txn_info_html has <img for $cid");
        ok(stripos($f,'<img')!==false, "fulfillment_html has <img for $cid");
        ok(stripos($s,'<img')!==false, "supplier_info_html has <img for $cid");
    }
}

// --- logo uniqueness
$a = ai_generate_logo('TEST_Same Name LLC'); $b = ai_generate_logo('TEST_Same Name LLC');
ok($a !== '' && $b !== '', 'logos non-empty');
ok($a !== $b, 'same name twice -> different logo');
ok(str_starts_with($a,'data:image/png;base64,'), 'logo is png data uri');

// --- services counts 20/40 + no dups
foreach ([20,40] as $n) foreach (['web development','pet grooming','bike repair','air conditioning repair','apparel boutique','plant care'] as $h) {
    $s = ai_generate_services($h, $n);
    $lc = array_map('strtolower',$s);
    ok(count($s)===$n && count(array_unique($lc))===$n, "services '$h' x$n count=".count($s)." uniq=".count(array_unique($lc)));
    if ($n===20) echo "   sample: ".implode(' | ', array_slice($s,0,8))."\n";
}

// --- terms mention merchant + gateway
$t1 = ai_generate_terms('ACME LLC','SEO','Five Code Lab LLC','','digital','NMI');
ok(str_contains($t1,'Five Code Lab LLC') && str_contains($t1,'NMI'), 'terms mention merchant + gateway');
$set=[]; for($i=0;$i<30;$i++) $set[] = ai_generate_terms('ACME LLC','SEO','Five Code Lab LLC','','digital','NMI');
echo "terms unique in 30 runs: ".count(array_unique($set))."\n";

// --- feedback unique
$o = db()->query("select * from orders where status='paid' order by id desc limit 1")->fetch();
$c = company_by_id((int)$o['company_id']);
$fb=[]; for($i=0;$i<10;$i++) $fb[] = ai_generate_feedback($c,$o,['title'=>'Web Design'],5,['Web Design','SEO']);
ok(count(array_unique($fb))===10 && !in_array('',$fb,true), 'feedback 10 letters all unique & non-empty');
$fb3 = ai_generate_feedback($c,$o,['title'=>'Web Design'],2,['Web Design']);
echo "low-rating letter: ".str_replace("\n",' / ',$fb3)."\n";

echo "\nRESULT pass=$pass fail=$fail\n";
