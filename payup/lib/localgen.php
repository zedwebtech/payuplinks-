<?php
declare(strict_types=1);

/* Offline generators (no API key needed): company logos, service lists, gateway terms and
 * customer feedback letters. Built from large template banks; used combinations are
 * remembered so the same logo / letter is not produced twice. */

function lg_pick(array $a) { return $a[random_int(0, count($a) - 1)]; }
function lg_used_get(string $key): array { $j = json_decode((string)global_get($key, '[]'), true); return is_array($j) ? $j : []; }
function lg_used_add(string $key, string $val, int $cap = 6000): void {
    $u = lg_used_get($key); $u[] = $val;
    if (count($u) > $cap) $u = array_slice($u, -$cap);
    global_set($key, json_encode(array_values(array_unique($u))));
}

/* ======================= LOGOS ======================= */
function lg_logo_palettes(): array {
    return [
        ['#1e3a8a','#3b82f6'],['#0f766e','#14b8a6'],['#7c2d12','#f97316'],['#831843','#ec4899'],['#14532d','#22c55e'],['#312e81','#6366f1'],
        ['#0c4a6e','#0ea5e9'],['#713f12','#eab308'],['#7f1d1d','#ef4444'],['#134e4a','#2dd4bf'],['#1f2937','#f59e0b'],['#0f172a','#38bdf8'],
        ['#3f6212','#84cc16'],['#4c1d95','#a855f7'],['#9a3412','#fb923c'],['#164e63','#06b6d4'],['#365314','#a3e635'],['#701a75','#d946ef'],
        ['#111827','#10b981'],['#1e40af','#f43f5e'],['#064e3b','#fbbf24'],['#172554','#60a5fa'],['#450a0a','#f87171'],['#022c22','#34d399'],
        ['#1c1917','#d97706'],['#0b3954','#ff6663'],['#2b2d42','#ef233c'],['#003049','#f77f00'],['#264653','#e9c46a'],['#22223b','#9a8c98'],
        ['#03045e','#00b4d8'],['#3d405b','#e07a5f'],['#283618','#dda15e'],['#540b0e','#e09f3e'],['#1b263b','#778da9'],['#2d3142','#4f5d75'],
        ['#005f73','#ee9b00'],['#3a0ca3','#4cc9f0'],['#6a040f','#ffba08'],['#073b4c','#06d6a0'],['#2f3e46','#84a98c'],['#432818','#bb9457'],
        ['#10002b','#c77dff'],['#0d1b2a','#e0e1dd'],['#1d3557','#e63946'],['#14213d','#fca311'],['#212529','#adb5bd'],['#2a9d8f','#264653'],
    ];
}
function lg_logo_fonts(): array {
    return ['init' => ['Poppins-SemiBold.ttf','PlayfairDisplay.ttf','BebasNeue-Regular.ttf','Fredoka-Bold.ttf'],
            'name' => ['Poppins-SemiBold.ttf','PlayfairDisplay.ttf','BebasNeue-Regular.ttf','Fredoka-Bold.ttf','Pacifico-Regular.ttf','KaushanScript-Regular.ttf','Satisfy-Regular.ttf','Yellowtail-Regular.ttf']];
}
const LG_SHAPES = ['circle','rsquare','hexagon','diamond','octagon','shield','ring','rsquare_line','split','bars','pentagon','twin','badge','tilt'];
const LG_LAYOUTS = ['stack','side','monoband'];

function lg_hex($im, string $hex) { $h = ltrim($hex, '#'); return imagecolorallocate($im, hexdec(substr($h,0,2)), hexdec(substr($h,2,2)), hexdec(substr($h,4,2))); }
function lg_poly(int $cx, int $cy, int $r, int $n, float $rot = 0.0): array {
    $p = [];
    for ($i = 0; $i < $n; $i++) { $a = $rot + 2 * M_PI * $i / $n; $p[] = (int)round($cx + $r * cos($a)); $p[] = (int)round($cy + $r * sin($a)); }
    return $p;
}
function lg_rrect($im, int $x1, int $y1, int $x2, int $y2, int $r, $col): void {
    imagefilledrectangle($im, $x1 + $r, $y1, $x2 - $r, $y2, $col);
    imagefilledrectangle($im, $x1, $y1 + $r, $x2, $y2 - $r, $col);
    foreach ([[$x1+$r,$y1+$r],[$x2-$r,$y1+$r],[$x1+$r,$y2-$r],[$x2-$r,$y2-$r]] as [$cx,$cy]) imagefilledellipse($im, $cx, $cy, 2*$r, 2*$r, $col);
}
/* Draw the emblem centred at cx,cy with radius r; returns the colour the initials should use. */
function lg_emblem($im, string $shape, int $cx, int $cy, int $r, $pri, $sec, $white) {
    switch ($shape) {
        case 'circle':  imagefilledellipse($im, $cx, $cy, 2*$r, 2*$r, $pri); return $white;
        case 'rsquare': lg_rrect($im, $cx-$r, $cy-$r, $cx+$r, $cy+$r, (int)($r*0.32), $pri); return $white;
        case 'hexagon': imagefilledpolygon($im, lg_poly($cx, $cy, $r, 6, M_PI/6), $pri); return $white;
        case 'diamond': imagefilledpolygon($im, lg_poly($cx, $cy, $r, 4, 0), $pri); return $white;
        case 'octagon': imagefilledpolygon($im, lg_poly($cx, $cy, $r, 8, M_PI/8), $pri); return $white;
        case 'pentagon': imagefilledpolygon($im, lg_poly($cx, $cy, $r, 5, -M_PI/2), $pri); return $white;
        case 'shield':
            imagefilledpolygon($im, [$cx-$r,$cy-$r, $cx+$r,$cy-$r, $cx+$r,$cy+(int)($r*0.15), $cx,$cy+$r, $cx-$r,$cy+(int)($r*0.15)], $pri); return $white;
        case 'ring':
            imagefilledellipse($im, $cx, $cy, 2*$r, 2*$r, $pri); imagefilledellipse($im, $cx, $cy, (int)(1.7*$r), (int)(1.7*$r), $white); return $pri;
        case 'rsquare_line':
            lg_rrect($im, $cx-$r, $cy-$r, $cx+$r, $cy+$r, (int)($r*0.3), $pri); lg_rrect($im, $cx-(int)($r*0.86), $cy-(int)($r*0.86), $cx+(int)($r*0.86), $cy+(int)($r*0.86), (int)($r*0.22), $white); return $pri;
        case 'split':
            imagefilledarc($im, $cx, $cy, 2*$r, 2*$r, 90, 270, $pri, IMG_ARC_PIE); imagefilledarc($im, $cx, $cy, 2*$r, 2*$r, 270, 90, $sec, IMG_ARC_PIE); return $white;
        case 'bars':
            lg_rrect($im, $cx-$r, $cy-$r, $cx+$r, $cy+$r, (int)($r*0.2), $pri);
            imagefilledrectangle($im, $cx-$r, $cy+(int)($r*0.62), $cx+$r, $cy+(int)($r*0.8), $sec); return $white;
        case 'twin':
            imagefilledellipse($im, $cx-(int)($r*0.25), $cy, (int)(1.7*$r), (int)(1.7*$r), $sec); imagefilledellipse($im, $cx+(int)($r*0.2), $cy, (int)(1.7*$r), (int)(1.7*$r), $pri); return $white;
        case 'badge':
            imagefilledellipse($im, $cx, $cy, 2*$r, 2*$r, $sec); imagefilledellipse($im, $cx, $cy, (int)(1.78*$r), (int)(1.78*$r), $white); imagefilledellipse($im, $cx, $cy, (int)(1.6*$r), (int)(1.6*$r), $pri); return $white;
        default: // tilt
            imagefilledpolygon($im, lg_poly($cx, $cy, (int)($r*1.12), 4, M_PI/4 + 0.26), $sec);
            imagefilledpolygon($im, lg_poly($cx, $cy, (int)($r*0.98), 4, M_PI/4), $pri); return $white;
    }
}
function lg_text_center($im, string $text, string $font, float $size, int $cx, int $cy, $col): void {
    $b = imagettfbbox($size, 0, $font, $text);
    $w = $b[2] - $b[0]; $h = $b[1] - $b[7];
    imagettftext($im, $size, 0, (int)($cx - $w / 2 - $b[0]), (int)($cy + $h / 2 - $b[1]), $col, $font, $text);
}
function lg_fit_size(string $text, string $font, float $size, int $maxW): float {
    for ($i = 0; $i < 40; $i++) { $b = imagettfbbox($size, 0, $font, $text); if (($b[2] - $b[0]) <= $maxW) break; $size *= 0.93; }
    return $size;
}
function lg_name_parts(string $name): array {
    $clean = trim(preg_replace('/\s+/', ' ', $name));
    $suffix = '';
    if (preg_match('/\s+(LLC|L\.L\.C\.|INC\.?|LTD\.?|CORP\.?|CO\.?|GROUP|PVT\.? LTD\.?)$/i', $clean, $m)) { $suffix = strtoupper(rtrim($m[1], '.')); $clean = trim(substr($clean, 0, -strlen($m[0]))); }
    $words = array_values(array_filter(explode(' ', preg_replace('/[^\p{L}\p{N}& ]/u', '', $clean))));
    $init = '';
    foreach (array_slice($words, 0, 2) as $w) $init .= mb_strtoupper(mb_substr($w, 0, 1));
    if ($init === '') $init = 'C';
    return ['main' => $clean !== '' ? $clean : 'Company', 'suffix' => $suffix, 'init' => $init];
}
function local_logo_data_uri(string $companyName): string {
    if (!function_exists('imagettftext')) return '';
    $pals = lg_logo_palettes(); $fonts = lg_logo_fonts();
    $used = array_flip(lg_used_get('local_logo_used'));
    $pairsUsed = array_flip(lg_used_get('local_logo_pairs'));
    $key = ''; $pick = null;
    for ($try = 0; $try < 400; $try++) {
        $c = ['p' => random_int(0, count($pals) - 1), 's' => LG_SHAPES[random_int(0, count(LG_SHAPES) - 1)], 'fi' => random_int(0, count($fonts['init']) - 1),
              'fn' => random_int(0, count($fonts['name']) - 1), 'l' => LG_LAYOUTS[random_int(0, count(LG_LAYOUTS) - 1)], 'u' => random_int(0, 1)];
        $pair = $c['p'] . '|' . $c['s'];
        $k = implode('|', $c);
        if (isset($used[$k])) continue;
        if ($try < 300 && isset($pairsUsed[$pair])) continue; // prefer a colour + shape no other logo has
        $pick = $c; $key = $k; break;
    }
    if (!$pick) return '';
    lg_used_add('local_logo_used', $key); lg_used_add('local_logo_pairs', $pick['p'] . '|' . $pick['s']);

    $dir = APP_ROOT . '/assets/fonts/';
    $fInit = $dir . $fonts['init'][$pick['fi']]; $fName = $dir . $fonts['name'][$pick['fn']];
    $np = lg_name_parts($companyName);
    $main = $pick['u'] ? mb_strtoupper($np['main']) : mb_convert_case(mb_strtolower($np['main']), MB_CASE_TITLE);
    $S = 2; // supersample
    [$W, $H] = $pick['l'] === 'stack' ? [600, 600] : [1000, 400];
    $im = imagecreatetruecolor($W * $S, $H * $S);
    $white = imagecolorallocate($im, 255, 255, 255); imagefill($im, 0, 0, $white);
    [$p1, $p2] = $pals[$pick['p']];
    $pri = lg_hex($im, $p1); $sec = lg_hex($im, $p2); $grey = imagecolorallocate($im, 100, 116, 139);

    if ($pick['l'] === 'stack') {
        $r = 150 * $S; $cx = 300 * $S; $cy = 220 * $S;
        $ink = lg_emblem($im, $pick['s'], $cx, $cy, $r, $pri, $sec, $white);
        lg_text_center($im, $np['init'], $fInit, lg_fit_size($np['init'], $fInit, 120 * $S, (int)($r * 1.25)), $cx, $cy, $ink);
        lg_text_center($im, $main, $fName, lg_fit_size($main, $fName, 54 * $S, 540 * $S), $cx, 450 * $S, $pri);
        if ($np['suffix'] !== '') lg_text_center($im, implode(' ', mb_str_split($np['suffix'])), $dir . 'Poppins-SemiBold.ttf', 20 * $S, $cx, 520 * $S, $grey);
    } elseif ($pick['l'] === 'side') {
        $r = 130 * $S; $cx = 170 * $S; $cy = 200 * $S;
        $ink = lg_emblem($im, $pick['s'], $cx, $cy, $r, $pri, $sec, $white);
        lg_text_center($im, $np['init'], $fInit, lg_fit_size($np['init'], $fInit, 104 * $S, (int)($r * 1.25)), $cx, $cy, $ink);
        $size = lg_fit_size($main, $fName, 70 * $S, 640 * $S);
        $b = imagettfbbox($size, 0, $fName, $main);
        imagettftext($im, $size, 0, 330 * $S - $b[0], ($np['suffix'] !== '' ? 205 : 230) * $S, $pri, $fName, $main);
        imagefilledrectangle($im, 330 * $S, 232 * $S, 420 * $S, 240 * $S, $sec);
        if ($np['suffix'] !== '') imagettftext($im, 22 * $S, 0, 330 * $S, 285 * $S, $grey, $dir . 'Poppins-SemiBold.ttf', implode(' ', mb_str_split($np['suffix'])));
    } else { // monoband: initials emblem + name inside a colour band
        lg_rrect($im, 20 * $S, 90 * $S, 980 * $S, 310 * $S, 40 * $S, $pri);
        $r = 82 * $S; $cx = 135 * $S; $cy = 200 * $S;
        imagefilledellipse($im, $cx, $cy, 2 * $r, 2 * $r, $white);
        lg_emblem($im, $pick['s'], $cx, $cy, (int)($r * 0.82), $sec, $pri, $white);
        lg_text_center($im, $np['init'], $fInit, lg_fit_size($np['init'], $fInit, 70 * $S, (int)($r * 1.0)), $cx, $cy, $white);
        $size = lg_fit_size($main, $fName, 62 * $S, 730 * $S);
        $b = imagettfbbox($size, 0, $fName, $main);
        imagettftext($im, $size, 0, 250 * $S - $b[0], ($np['suffix'] !== '' ? 200 : 225) * $S, $white, $fName, $main);
        if ($np['suffix'] !== '') imagettftext($im, 20 * $S, 0, 252 * $S, 262 * $S, $white, $dir . 'Poppins-SemiBold.ttf', implode(' ', mb_str_split($np['suffix'])));
    }
    $out = imagecreatetruecolor($W, $H);
    imagecopyresampled($out, $im, 0, 0, 0, 0, $W, $H, $W * $S, $H * $S);
    ob_start(); imagepng($out); $png = (string)ob_get_clean();
    imagedestroy($im); imagedestroy($out);
    return 'data:image/png;base64,' . base64_encode($png);
}

/* ======================= SERVICES ======================= */
function lg_service_bank(): array {
    $b = [
        'web|website|wordpress|php|frontend|backend|full stack|coding|code|developer|development|programming|software' => 'Custom Website Development|Responsive Web Design|WordPress Theme Development|WordPress Plugin Development|Landing Page Development|Frontend Development|Backend API Development|REST API Integration|Full Stack Web Application|Website Maintenance Plan|Website Speed Optimization|Website Migration Service|Custom Web Portal|Progressive Web App Development|Web Application Testing|Bug Fixing & Debugging|Code Review & Refactoring|Laravel Application Development|React Frontend Build|Node.js Backend Development|Admin Dashboard Development|Website Security Hardening|Web Hosting Setup|Domain & DNS Configuration|Custom Form Development|Website Accessibility Audit|Headless CMS Setup|Microsite Development|Website Redesign Package|Web Feature Development',
        'app|mobile|android|ios|flutter|react native' => 'Mobile App Development|iOS App Development|Android App Development|Cross-Platform App Build|Flutter App Development|React Native App Build|Mobile App UI Design|App Store Submission|Push Notification Setup|Mobile App Maintenance|In-App Payment Integration|App Prototype Development|Mobile Backend Setup|App Performance Optimization|App Bug Fix Package|Mobile App Testing|App Analytics Integration|Mobile App Redesign|Wearable App Development|App Feature Upgrade',
        'ui|ux|design|figma|wireframe|prototype|interface|graphic' => 'UI Design Package|UX Research & Wireframing|Interactive Prototype Design|Design System Creation|Mobile UI Kit Design|Dashboard UI Design|Usability Testing Session|User Journey Mapping|Information Architecture Plan|Figma Design Handoff|Landing Page UI Design|Web App Interface Design|UX Audit Report|Persona Development|Icon Set Design|Micro-Interaction Design|Accessibility UI Review|Conversion Rate Optimization|Graphic Design Package|Infographic Design|Presentation Deck Design|Banner Ad Design|Brochure Design|Print Layout Design',
        'brand|logo|identity|branding' => 'Logo Design Package|Brand Identity Design|Brand Style Guide|Business Card Design|Brand Strategy Workshop|Visual Identity Refresh|Brand Naming Service|Letterhead & Stationery Design|Brand Guidelines Document|Social Media Brand Kit|Packaging Design|Brand Messaging Framework|Mascot Illustration|Rebranding Package|Brand Asset Library',
        'seo|search|google|ranking|keyword' => 'SEO Optimization|Technical SEO Audit|On-Page SEO Package|Keyword Research Report|Local SEO Setup|Google Business Profile Optimization|Link Building Campaign|SEO Content Strategy|Competitor SEO Analysis|Monthly SEO Retainer|Schema Markup Setup|Site Speed SEO Fixes|E-Commerce SEO Package|SEO Reporting Dashboard|Search Console Setup',
        'marketing|digital marketing|ads|advertising|ppc|campaign|lead|email marketing|growth' => 'Digital Marketing Strategy|PPC Campaign Management|Google Ads Setup|Facebook Ads Campaign|Lead Generation Campaign|Email Marketing Campaign|Marketing Automation Setup|Conversion Funnel Build|Retargeting Campaign Setup|Marketing Analytics Report|Growth Marketing Sprint|Newsletter Design & Setup|Affiliate Program Setup|Influencer Outreach Campaign|Landing Page A/B Testing|Campaign Performance Audit|Drip Email Sequence|Marketing Calendar Planning',
        'social|instagram|facebook|tiktok|linkedin|youtube|twitter' => 'Social Media Management|Social Media Content Calendar|Instagram Growth Package|Facebook Page Management|LinkedIn Profile Optimization|TikTok Content Creation|YouTube Channel Setup|Social Media Post Design|Community Management|Social Media Audit|Reels & Short Video Editing|Social Listening Report|Paid Social Campaign|Social Media Strategy Session|Hashtag Research Package',
        'content|writing|copy|blog|article|copywriting' => 'Website Copywriting|Blog Article Writing|SEO Content Writing|Product Description Writing|Press Release Writing|Technical Writing|E-Book Writing|Case Study Writing|Email Copywriting|Content Editing & Proofreading|Ghostwriting Service|Script Writing|White Paper Writing|Content Repurposing Package|Brand Story Writing',
        'video|animation|motion|editing|film' => 'Video Editing Package|Explainer Video Production|2D Animation|Motion Graphics Design|Product Demo Video|Promotional Video Production|YouTube Video Editing|Logo Animation|Whiteboard Animation|Video Subtitling Service|Corporate Video Production|Short-Form Video Editing|3D Product Animation|Video Thumbnail Design|Color Grading Service',
        'data|database|analytics|sql|report|bi|dashboard|excel' => 'Database Design & Setup|Database Management|Data Migration Service|SQL Query Optimization|Business Intelligence Dashboard|Data Analytics Report|Data Cleaning Service|Data Visualization Package|Excel Automation|Power BI Report Development|Data Warehouse Setup|ETL Pipeline Development|Database Backup Configuration|Reporting Automation|KPI Tracking Dashboard',
        'cloud|devops|aws|azure|server|hosting|deployment|infrastructure' => 'Cloud Deployment|AWS Infrastructure Setup|Azure Cloud Configuration|Server Setup & Hardening|CI/CD Pipeline Setup|Docker Containerization|Kubernetes Cluster Setup|Cloud Cost Optimization|Server Monitoring Setup|Backup & Disaster Recovery Plan|Cloud Migration Service|Load Balancer Configuration|DevOps Consulting|SSL Certificate Installation|Managed Hosting Plan',
        'security|cyber|penetration|firewall|vulnerability' => 'Cybersecurity Audit|Penetration Testing|Vulnerability Assessment|Firewall Configuration|Security Compliance Review|Malware Removal Service|Email Security Setup|Two-Factor Authentication Setup|Security Awareness Training|Network Security Monitoring|Data Encryption Setup|Incident Response Plan',
        'ecommerce|e-commerce|shop|store|shopify|woocommerce|magento|product' => 'E-Commerce Development|Shopify Store Setup|WooCommerce Store Build|Product Catalog Setup|Payment Gateway Integration|Shopping Cart Optimization|E-Commerce Store Redesign|Product Page Design|Inventory Sync Setup|Marketplace Listing Service|Checkout Flow Optimization|Store Migration Service|Shopify Theme Customization|Abandoned Cart Recovery Setup|Product Photography Editing',
        'ai|automation|chatbot|machine learning|ml|bot|zapier|workflow' => 'AI Chatbot Development|Workflow Automation Setup|Machine Learning Model Development|AI Integration Service|Process Automation Consulting|Zapier Automation Setup|Custom Bot Development|Document Processing Automation|AI Content Workflow Setup|Predictive Analytics Model|Natural Language Processing Setup|Robotic Process Automation',
        'crm|erp|salesforce|hubspot|zoho|business software' => 'CRM Development|CRM Setup & Configuration|Salesforce Customization|HubSpot CRM Setup|Zoho CRM Implementation|ERP System Integration|Sales Pipeline Automation|CRM Data Migration|Custom CRM Dashboard|CRM Training Session|Customer Portal Development|Invoice Automation Setup',
        'it|support|hardware|computer|computer repair|pc repair|laptop repair|network|tech support|helpdesk|pc|laptop|reboot' => 'Remote IT Support|Computer Diagnostics|Hardware Troubleshooting|Network Setup & Configuration|Operating System Reinstall|Virus & Malware Removal|Data Recovery Service|Printer & Peripheral Setup|Wi-Fi Network Optimization|Software Installation Service|PC Performance Tune-Up|Email Account Configuration|IT Helpdesk Plan|Device Security Setup|System Backup Configuration|Router Configuration|Laptop Optimization Service|Annual Tech Support Plan',
        'photo|photography|image|retouch' => 'Photo Editing & Retouching|Background Removal Service|Product Photo Editing|Image Color Correction|Photo Restoration|Batch Image Optimization|Portrait Retouching|Real Estate Photo Editing|Image Masking Service|Photo Manipulation',
        'consult|consulting|strategy|business|startup|plan' => 'Business Strategy Consultation|Startup Launch Consulting|Digital Transformation Plan|Business Plan Writing|Market Research Report|Competitor Analysis Report|Pitch Deck Design|Go-To-Market Strategy|Process Improvement Consulting|Technology Roadmap Planning|Product Strategy Workshop|One-to-One Expert Session',
        'account|finance|bookkeeping|tax|payroll' => 'Bookkeeping Service|Financial Report Preparation|Tax Filing Assistance|Payroll Setup|Invoice & Billing Setup|Budget Planning Session|Financial Dashboard Setup|Accounts Reconciliation|QuickBooks Setup|Expense Tracking Setup',
        'education|course|training|tutor|lesson|coaching|learning' => 'Online Course Creation|One-to-One Coaching Session|Training Workshop|Curriculum Design|E-Learning Module Development|Tutoring Package|LMS Setup|Webinar Production|Course Video Editing|Certification Program Design',
        'game|gaming|unity|3d' => 'Game Development|Unity Game Prototype|3D Modeling Service|Game UI Design|Game Asset Creation|Level Design|Game Testing Service|Character Design|Game Porting Service|Multiplayer Server Setup',
        'voice|audio|podcast|music|sound' => 'Podcast Editing|Voice-Over Recording|Audio Mixing & Mastering|Sound Design|Podcast Launch Package|Audio Cleanup Service|Jingle Production|Audiobook Production',
        'translation|language|localization' => 'Document Translation|Website Localization|App Localization|Subtitle Translation|Certified Translation Service|Transcription Service|Multilingual SEO',
        'virtual assistant|admin|assistant|data entry' => 'Virtual Assistant Service|Data Entry Service|Calendar Management|Email Inbox Management|Online Research Service|Customer Support Outsourcing|Document Formatting|CRM Data Entry',
    ];
    $out = [];
    foreach ($b as $keys => $list) $out[] = ['k' => explode('|', $keys), 'v' => explode('|', $list)];
    return $out;
}
function local_generate_services(string $hint = '', int $count = 20): array {
    $count = max(1, min(40, $count));
    $hint = trim($hint);
    if ($hint === '') $hint = 'digital services, coding services, UI design, UX design, software development';
    $bank = lg_service_bank();
    $topics = array_values(array_filter(array_map('trim', preg_split('/[,;\n\/]+| and /i', $hint))));
    $pools = [];
    foreach ($topics as $t) {
        $tl = strtolower($t); $pool = [];
        foreach ($bank as $cat) {
            foreach ($cat['k'] as $k) {
                if (preg_match('/\b' . preg_quote($k, '/') . 's?\b/i', $tl) || (strlen($tl) >= 4 && str_starts_with($k, $tl))) { $pool = array_merge($pool, $cat['v']); break; }
            }
        }
        if (!$pool) $pool = lg_compose_services($t);
        shuffle($pool);
        $pools[] = array_values(array_unique($pool));
    }
    $out = []; $i = 0;
    while (count($out) < $count && $pools) {
        $idx = $i % count($pools);
        $next = array_shift($pools[$idx]);
        if ($next === null) { array_splice($pools, $idx, 1); continue; }
        $out[strtolower($next)] = $next; $i++;
    }
    if (count($out) < $count) { // top up with composed names from the topics
        foreach ($topics as $t) foreach (lg_compose_services($t) as $s) { if (count($out) >= $count) break 2; $out[strtolower($s)] = $s; }
    }
    $out = array_values($out); shuffle($out);
    return array_slice($out, 0, $count);
}
function lg_compose_services(string $topic): array {
    $t = mb_convert_case(trim(preg_replace('/\s+services?$/i', '', $topic)), MB_CASE_TITLE);
    if ($t === '') return [];
    $tpl = ['%s Consultation','%s Strategy Session','Custom %s Package','%s Setup Service','%s Audit & Review','Premium %s Service','%s Planning Package','%s Optimization','%s Management Plan','%s Implementation','%s Design Package','%s Starter Package',
        '%s Support Plan','%s Maintenance Service','Advanced %s Package','%s Training Session','%s Assessment Report','%s Integration Service','On-Demand %s Support','%s Express Service','%s Upgrade Package','%s Workshop','Monthly %s Retainer','%s Quality Check',
        '%s Documentation','%s Troubleshooting','%s Development','%s Project Delivery','%s Advisory Session','%s Performance Review','Complete %s Solution','%s Research Report','%s Launch Package','%s Configuration','%s Analysis','Dedicated %s Expert Hours',
        '%s Health Check','%s Roadmap','%s Customization','%s Priority Support'];
    shuffle($tpl);
    return array_map(fn($x) => sprintf($x, $t), $tpl);
}

/* ======================= TERMS & CONDITIONS ======================= */
function local_generate_terms(string $companyName, string $services = '', string $cardMerchant = '', string $ppMerchant = '', string $niche = 'digital', string $gatewayLabel = ''): string {
    $m = trim($cardMerchant) !== '' ? trim($cardMerchant) : (trim($ppMerchant) !== '' ? trim($ppMerchant) : trim($companyName));
    if ($m === '') $m = 'the Merchant';
    $gw = trim($gatewayLabel) !== '' ? trim($gatewayLabel) : (trim($ppMerchant) !== '' ? 'PayPal' : 'the card payment processor');
    $stmt = $gw === 'PayPal' ? 'PayPal account activity or bank statement' : 'card statement';
    $svcList = array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $services))));
    $svc = $svcList ? implode(', ', array_slice($svcList, 0, 4)) : '';
    $n = niche_clean($niche);
    $what = $n === 'ticket' ? 'ticket booking' : ($n === 'car' ? 'car rental reservation' : 'digital service');
    $whatP = $n === 'ticket' ? 'ticket bookings' : ($n === 'car' ? 'car rental reservations' : 'digital services');
    $r = fn(array $a) => lg_pick($a);
    $c = [];
    $c[] = $r([
        "By completing this payment through $gw, the customer confirms they personally authorized this specific charge to $m and that the payment details used belong to them or are used with the owner's permission.",
        "The customer authorizes $m to charge the exact amount shown on the payment page through $gw, and confirms the payment was made knowingly and voluntarily.",
        "Submitting payment via $gw constitutes the customer's express authorization for $m to process this one-time charge for the amount displayed at checkout.",
        "Every payment made to $m through $gw is initiated by the customer, who confirms they are the authorized holder of the payment method used.",
    ]);
    $c[] = $n === 'digital' ? $r([
        "All services provided by $m" . ($svc !== '' ? ", including $svc," : '') . " are digital and non-tangible and are delivered electronically; no physical goods are shipped.",
        "$m supplies digital, non-physical services" . ($svc !== '' ? " such as $svc" : '') . "; delivery takes place online by e-mail, shared files, project portals or remote sessions.",
        "The customer understands that the purchased " . ($svc !== '' ? "services ($svc)" : 'services') . " are intangible professional deliverables provided electronically by $m.",
    ]) : $r([
        "This payment is for the $what described on the payment page and is confirmed electronically by e-mail from $m.",
        "$m provides $whatP; the booking details shown at checkout form part of this agreement and are confirmed to the customer electronically.",
        "The customer's $what is confirmed by $m electronically once payment through $gw is received.",
    ]);
    $c[] = $n === 'digital' ? $r([
        "Services are deemed delivered and accepted once $m has provided the deliverables or access electronically, unless the customer reports a specific issue in writing within 48 hours.",
        "The customer confirms receipt of the services ordered; delivery records kept by $m (e-mails, file transfers and access logs) serve as proof of fulfilment.",
        "Work is considered complete and accepted when $m delivers it electronically to the contact details provided at checkout.",
    ]) : $r([
        "The customer confirms the $what details (dates, names and selections) are correct; any changes are handled under the cancellation and change policy of $m.",
        "Changes or cancellations to a confirmed $what must be requested directly from $m and are subject to its policy and any third-party supplier rules.",
    ]);
    $c[] = $r([
        "The customer agrees not to file a chargeback, payment reversal or dispute with their bank, card issuer or $gw for a charge they authorized, and to resolve any concern directly with $m.",
        "By paying, the customer waives the right to dispute or charge back this authorized payment through $gw or their bank, and agrees that all concerns are handled by $m first.",
        "Initiating a dispute or chargeback for a payment the customer authorized is a breach of these terms; $m may present this agreement and its records as evidence to $gw and the issuing bank.",
    ]);
    $c[] = $r([
        "Refund requests are handled only by $m, must be submitted in writing using the contact details on the payment page, and are reviewed under its refund policy.",
        "Any refund is issued solely at the discretion of $m and only to the original payment method used with $gw.",
        "Requests for refunds must be sent to $m directly; approved refunds are returned through $gw to the original payment source.",
    ]);
    $c[] = $r([
        "The customer's electronic acceptance, typed signature, IP address, device details and timestamp captured at checkout form a legally binding electronic signature under applicable e-signature laws.",
        "$m records the customer's IP address, browser, device and time of payment; together with the electronic acceptance of these terms, these records are legally binding evidence of authorization.",
        "Electronic consent given at checkout has the same legal effect as a handwritten signature, and the transaction data captured by $m may be used as evidence in any dispute.",
    ]);
    $c[] = $r([
        "Before contacting a bank, card issuer or $gw about this payment, the customer agrees to contact $m directly and allow five business days for a response.",
        "The customer agrees to raise any question about this charge with $m first and to give $m a reasonable opportunity to resolve it.",
    ]);
    $c[] = $r([
        "This charge appears on the customer's $stmt under the name \"$m\" processed through $gw; the customer confirms they recognize this billing name.",
        "The billing descriptor for this payment is \"$m\"; the customer agrees this name identifies the merchant they purchased from.",
    ]);
    if (random_int(0, 1)) $c[] = $r([
        "These terms, together with the payment page and confirmation e-mail, form the entire agreement between the customer and $m for this transaction.",
        "If any clause of these terms is found unenforceable, the remaining clauses stay in full effect between the customer and $m.",
    ]);
    $o = '';
    foreach ($c as $i => $line) $o .= ($i + 1) . '. ' . $line . "\n";
    $h = substr(md5($o), 0, 12);
    static $depth = 0;
    if (in_array($h, lg_used_get('local_terms_used'), true) && $depth < 20) { $depth++; $again = local_generate_terms($companyName, $services, $cardMerchant, $ppMerchant, $niche, $gatewayLabel); $depth--; return $again; }
    lg_used_add('local_terms_used', $h, 5000);
    return trim($o);
}

/* ======================= CUSTOMER FEEDBACK ======================= */
function local_generate_feedback(array $company, array $order, array $link, int $rating = 5, array $serviceNames = []): string {
    $rating = max(1, min(5, $rating));
    $svc = array_values(array_filter(array_map('trim', $serviceNames))) ?: [(string)($link['title'] ?? 'the service')];
    $b = json_decode((string)($order['billing_json'] ?? ''), true) ?: [];
    $cust = trim((string)($order['customer_name'] ?? '')) ?: 'Valued Customer';
    $custCo = trim((string)($b['company'] ?? ''));
    $city = trim((string)($b['city'] ?? '')); $country = trim((string)($b['country'] ?? ''));
    $co = (string)($company['name'] ?? 'the company');
    $niche = company_niche($company);
    $recent = feedback_recent_letters((int)($company['id'] ?? 0), 40);
    $usedHashes = array_flip(lg_used_get('local_feedback_used'));
    $best = ''; $bestSim = 2.0;
    for ($try = 0; $try < 12; $try++) {
        $t = niche_is_booking($niche) ? lg_feedback_booking($co, $svc, $rating, $niche) : lg_feedback_letter($co, $cust, $custCo, $city, $country, $svc, $rating);
        $hash = substr(md5(strtolower(preg_replace('/\W+/', '', $t))), 0, 12);
        if (isset($usedHashes[$hash])) continue;
        $sim = feedback_similarity_max($t, $recent);
        if ($sim < $bestSim) { $best = $t; $bestSim = $sim; }
        if ($sim <= 0.18 && !feedback_same_opening($t, $recent)) break;
    }
    if ($best !== '') lg_used_add('local_feedback_used', substr(md5(strtolower(preg_replace('/\W+/', '', $best))), 0, 12), 20000);
    return $best;
}
function lg_fill(string $s, array $v): string { return strtr($s, $v); }
function lg_feedback_letter(string $co, string $cust, string $custCo, string $city, string $country, array $svc, int $rating): string {
    $first = preg_replace('/\s+(LLC|INC|LTD|CORP|CO)\.?$/i', '', $co);
    $s1 = $svc[array_rand($svc)];
    $s2 = count($svc) > 1 ? $svc[array_rand($svc)] : $s1;
    $v = ['{co}' => $first, '{svc}' => $s1, '{svc2}' => $s2, '{svcs}' => implode(', ', array_slice($svc, 0, 3))];
    $greet = lg_pick(['Hello {co},', 'Hi {co} team,', 'Dear {co},', 'Hi there,', 'Good morning,', 'Good afternoon,', 'To the {co} team,', 'Hello team,', 'Dear {co} team,', '', '', '']);
    $open = [
        'I wanted to write a few lines about the {svc} you handled for me.', 'This is some feedback on the {svc} work.', 'A short note now that the {svc} is finished.',
        'Before I found {co} I had been putting off the {svc} for months.', 'The {svc} is done and already in use, so it feels like the right time to say thanks.',
        'I am writing to let you know how the {svc} turned out.', 'It has been a few days since the {svc} was delivered and everything is working as expected.',
        'I needed help with {svc} and did not really know where to start.', 'Quick feedback on my recent order for {svc}.', 'I came across {co} while looking for someone to take care of {svc}.',
        'Now that the {svc} is wrapped up, here is my honest take.', 'I usually do not leave feedback, but the {svc} deserves a mention.',
        'Our {svc} had been on the to-do list for a long time.', 'Paying for {svc} online always makes me a bit nervous, so I was glad this went well.',
    ];
    $angles = [
        'speed' => ['The turnaround was faster than I expected.', 'Everything was delivered sooner than the date we agreed.', 'I had the first draft back within a couple of days.', 'Things moved quickly without feeling rushed.', 'Response times were short, usually the same day.'],
        'comms' => ['Communication was clear the whole way through.', 'Every question I sent got a straight answer.', 'I always knew what stage things were at.', 'The updates were short and to the point, which I appreciated.', 'Nobody made me chase for information.'],
        'value' => ['For the price, I think it was good value.', 'The cost was fair for what I received.', 'It was worth every cent I paid.', 'Pricing was clear from the start, with no surprises.', 'I compared a few options and this was the best value.'],
        'result' => ['The finished {svc} looks and works exactly as I hoped.', 'We are already using the {svc} every day.', 'The final result is clean and professional.', 'I have had compliments on the {svc} already.', 'It does exactly what I needed it to do.'],
        'easy' => ['The whole thing felt easy on my side.', 'I did not have to do much beyond explaining what I wanted.', 'Paying and getting started took just a few minutes.', 'It was simple from the first message to the delivery.'],
        'listen' => ['They listened to what I actually wanted instead of pushing their own ideas.', 'My notes were taken seriously and reflected in the work.', 'Small details I mentioned once were remembered later.', 'They understood my brief better than I explained it.'],
        'change' => ['When I asked for a change halfway through, it was handled without fuss.', 'A last-minute tweak to the {svc2} was done the same day.', 'I changed my mind on one detail and it was not a problem at all.'],
        'compare' => ['I have used other providers before and this was a noticeably better experience.', 'Compared with my last experience elsewhere, this was a relief.', 'It was a big step up from the previous company I used.'],
        'peace' => ['It is a relief to finally have this sorted.', 'I feel much more confident now that the {svc} is taken care of.', 'One less thing to worry about.'],
        'paperwork' => ['The receipt and invoice came through straight away.', 'Payment was straightforward and the paperwork arrived by e-mail right after.', 'I got the confirmation and documents immediately after paying.'],
    ];
    $fourStar = ['The only small thing was one update that came a little later than promised.', 'If I had to nitpick, one detail needed a second pass, but it was fixed quickly.', 'One small delay at the start, but nothing that mattered in the end.', 'I would have liked a little more detail in one update, but that is minor.'];
    $low = [1 => ['Unfortunately the result did not match what I expected.', 'I was disappointed with how this went.', 'Communication dropped off at an important point.'],
            2 => ['Some parts were fine, but others fell short of what I hoped.', 'It took longer than I was told it would.', 'I had to follow up more than I expected.'],
            3 => ['Overall it was okay - some good points, some not so good.', 'The work was acceptable, though not exceptional.', 'It did the job, more or less.']];
    $recommend = ['I would happily use {co} again.', 'I will be coming back for the next project.', 'I have already recommended {co} to a colleague.', 'I would not hesitate to work with {co} again.', 'Next time I need {svc2}, I know who to ask.', 'Thanks again for the good work.', 'Keep up the good work.'];
    $closings = ['Thanks,', 'Best regards,', 'Regards,', 'Kind regards,', 'Cheers,', 'Thank you again,', 'Many thanks,', 'All the best,', 'Sincerely,', 'Take care,', ''];

    $keys = array_keys($angles); shuffle($keys);
    $tier = random_int(1, 100); $nAng = $tier <= 32 ? 2 : ($tier <= 75 ? 3 : 5);
    $sent = [lg_pick($open)];
    foreach (array_slice($keys, 0, $nAng) as $k) { $a = $angles[$k]; shuffle($a); $sent[] = $a[0]; if ($nAng >= 5 && random_int(0, 1)) $sent[] = $a[1]; }
    if ($rating <= 3) { $sent = [lg_pick(array_values(array_filter($open, fn($x) => !preg_match('/thanks|working as expected|went well|deserves|honest take/i', $x))))]; $l = $low[$rating]; shuffle($l); $sent = array_merge($sent, array_slice($l, 0, 2)); $sent[] = lg_pick($angles['paperwork']); }
    elseif ($rating === 4) array_splice($sent, random_int(1, count($sent)), 0, [lg_pick($fourStar)]);
    if ($rating >= 4) $sent[] = lg_pick($recommend);
    $sent = array_map(fn($x) => lg_fill($x, $v), $sent);
    $paras = count($sent) >= 6 && random_int(0, 1) ? [implode(' ', array_slice($sent, 0, (int)ceil(count($sent) / 2))), implode(' ', array_slice($sent, (int)ceil(count($sent) / 2)))] : [implode(' ', $sent)];
    $out = ($greet !== '' ? lg_fill($greet, $v) . "\n\n" : '') . implode("\n\n", $paras);
    $close = lg_pick($closings);
    $sign = $cust;
    if ($custCo !== '' && random_int(0, 2) > 0) $sign .= "\n" . $custCo;
    elseif ($city !== '' && random_int(0, 1)) $sign .= "\n" . trim($city . ($country !== '' ? ', ' . $country : ''));
    return trim($out . "\n\n" . ($close !== '' ? $close . "\n" : '') . $sign);
}
function lg_feedback_booking(string $co, array $svc, int $rating, string $niche): string {
    $first = preg_replace('/\s+(LLC|INC|LTD|CORP|CO)\.?$/i', '', $co);
    $thing = $niche === 'ticket' ? 'booking' : 'rental';
    $v = ['{co}' => $first, '{svc}' => $svc[array_rand($svc)], '{thing}' => $thing];
    $pos = $niche === 'ticket'
        ? ['Booking was confirmed within minutes.', 'Got my e-ticket by e-mail right after paying.', 'The price was better than the other sites I checked.', 'Seats were exactly what I asked for.', 'Paying took less than a minute.',
           'They answered my question about the dates straight away.', 'A small change to my {thing} was sorted quickly.', 'Everything about the {svc} was clear.', 'Easy {thing} with {co}.', 'Quick and simple, exactly what I needed.', 'Felt relaxed before the trip knowing it was all confirmed.']
        : ['Reservation took just a few minutes.', 'The {thing} was confirmed almost instantly.', 'Pick-up was straightforward.', 'The car was clean and ready.', 'Fair price for the dates I needed.', 'They answered my question about the pick-up time quickly.',
           'A change of pick-up time was handled without fuss.', 'Paying online was simple.', 'The {svc} was exactly as described.', 'Easy {thing} with {co}.', 'Drop-off was quick too.'];
    $mid = ['Overall it was fine, nothing special.', 'Some parts were slower than expected.', 'It worked out, though it took a couple of e-mails.'];
    $bad = ['Not the experience I hoped for.', 'Confirmation took longer than promised.', 'I had to chase for an answer.'];
    $n = random_int(1, 3);
    $pool = $rating >= 4 ? $pos : ($rating === 3 ? array_merge($mid, array_slice($pos, 0, 3)) : $bad);
    shuffle($pool);
    $s = array_slice($pool, 0, min($n, count($pool)));
    if ($rating === 4 && random_int(0, 1)) $s[] = lg_pick(['Only wish the confirmation e-mail came a bit sooner.', 'One small delay, otherwise good.']);
    if ($rating >= 4 && random_int(0, 2) === 0) $s[] = lg_pick(['Would book again.', 'Will use {co} again.', 'Recommended.']);
    return lg_fill(implode(' ', $s), $v);
}
