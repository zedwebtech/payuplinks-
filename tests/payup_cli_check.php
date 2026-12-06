<?php
$_SERVER['REQUEST_URI']='/'; $_SERVER['HTTP_HOST']='localhost';
require '/app/payup/bootstrap.php';
foreach (['controllers/admin.php','controllers/publicpay.php','controllers/staff.php','controllers/home.php'] as $f) require_once '/app/payup/'.$f;
foreach (['Nova Pixel Studio LLC','REBOOT HARDWARE LLC','Bright Path Media'] as $i=>$n){ $u=ai_generate_logo($n); $u2=sanitize_logo_data_uri($u); file_put_contents("/tmp/logo$i.".(str_contains($u2,'png')?'png':'jpg'), base64_decode(substr($u2,strpos($u2,',')+1))); echo strlen($u)," ",substr($u2,0,22),"\n";}
print_r(ai_generate_services('web development, pet grooming, seo', 12));
echo ai_generate_terms('COTECH MEDIA LLC','Web Design, SEO','Five Code Lab LLC','', 'digital','NMI'),"\n\n";
$o = db()->query("select * from orders where status='paid' and gateway='paypal' order by id desc limit 1")->fetch();
$c = company_by_id((int)$o['company_id']);
$ls = db()->prepare('SELECT * FROM payment_links WHERE id=?'); $ls->execute([(int)$o['link_id']]); $l=$ls->fetch()?:['title'=>'x'];
for($k=0;$k<3;$k++){ echo ai_generate_feedback($c,$o,$l,$k==2?4:5,['Web Design','SEO Optimization']),"\n----\n"; }
$t0=microtime(true);
render_pdf_to_file(invoice_html($c,$o,$l,'INV1',json_decode((string)$o['items_json'],true)?:[]),'/tmp/inv2.pdf');
render_pdf_to_file(receipt_html($c,$o,$l,'RC1',json_decode((string)$o['items_json'],true)?:[],true),'/tmp/rcp2.pdf');
render_pdf_to_file(authorization_html($c,$o,$l),'/tmp/auth.pdf');
render_pdf_to_file(supplier_info_html($c,$o,$l,'X1'),'/tmp/sup2.pdf');
echo microtime(true)-$t0,"\n";
