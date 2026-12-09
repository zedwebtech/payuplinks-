<?php
declare(strict_types=1);

/* ---------------------------------------------------------------------------
 * GENUINE CUSTOMER FEEDBACK BY EMAIL
 *
 * A real feedback-request email is sent from the company mailbox to the
 * customer, a copy is kept in the company mailbox, and the customer's REAL
 * reply is pulled back from that mailbox over IMAP. Nothing is ever written on
 * the customer's behalf - the reply only appears once the customer actually
 * sends one. The admin panel then shows the two messages as an email thread.
 * ------------------------------------------------------------------------- */

function feedback_table_ensure(): void {
    static $done = false;
    if ($done) return;
    if (function_exists('db_is_mysql') && db_is_mysql()) {
        db()->exec('CREATE TABLE IF NOT EXISTS feedback_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            company_id INT NOT NULL,
            order_uid VARCHAR(64) NOT NULL,
            token VARCHAR(64) NOT NULL,
            customer_email VARCHAR(190) NOT NULL,
            customer_name VARCHAR(190),
            subject TEXT NOT NULL,
            request_html MEDIUMTEXT NOT NULL,
            request_text MEDIUMTEXT,
            sent_at VARCHAR(40),
            reply_text MEDIUMTEXT,
            reply_from VARCHAR(190),
            reply_at VARCHAR(40),
            reply_uid INT DEFAULT 0,
            created_at VARCHAR(40) NOT NULL,
            email_edited INT DEFAULT 0,
            INDEX idx_fbreq (company_id, order_uid)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } else {
        db()->exec('CREATE TABLE IF NOT EXISTS feedback_requests (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            company_id INTEGER NOT NULL,
            order_uid TEXT NOT NULL,
            token TEXT NOT NULL,
            customer_email TEXT NOT NULL,
            customer_name TEXT,
            subject TEXT NOT NULL,
            request_html TEXT NOT NULL,
            request_text TEXT,
            sent_at TEXT,
            reply_text TEXT,
            reply_from TEXT,
            reply_at TEXT,
            reply_uid INTEGER DEFAULT 0,
            created_at TEXT NOT NULL,
            email_edited INTEGER DEFAULT 0
        )');
    }
    // Added later: 1 when the request was sent to a MANUALLY EDITED address.
    // The genuine email thread is then NOT eligible for the dispute pack.
    try {
        $cols = [];
        if (function_exists('db_is_mysql') && db_is_mysql()) {
            foreach (db()->query('SHOW COLUMNS FROM feedback_requests')->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[] = $c['Field'];
        } else {
            foreach (db()->query('PRAGMA table_info(feedback_requests)')->fetchAll(PDO::FETCH_ASSOC) as $c) $cols[] = $c['name'];
        }
        if (!in_array('email_edited', $cols, true)) db()->exec('ALTER TABLE feedback_requests ADD COLUMN email_edited INTEGER DEFAULT 0');
    } catch (Throwable $e) { /* best effort */ }
    feedback_table_allow_many();
    $done = true;
    feedback_repair_edited_emails();
}

/* Older installs allowed ONE request per order (unique key); now an order can be
 * asked for feedback several times, so that key is replaced by a plain index. */
function feedback_table_allow_many(): void {
    try {
        if (function_exists('db_is_mysql') && db_is_mysql()) {
            if (db()->query("SHOW INDEX FROM feedback_requests WHERE Key_name='uq_fbreq'")->fetch()) db()->exec('ALTER TABLE feedback_requests DROP INDEX uq_fbreq');
            if (!db()->query("SHOW INDEX FROM feedback_requests WHERE Key_name='idx_fbreq'")->fetch()) db()->exec('ALTER TABLE feedback_requests ADD INDEX idx_fbreq (company_id, order_uid)');
            return;
        }
        $sql = (string)db()->query("SELECT sql FROM sqlite_master WHERE type='table' AND name='feedback_requests'")->fetchColumn();
        if (stripos($sql, 'UNIQUE') !== false) {
            $cols = 'id,company_id,order_uid,token,customer_email,customer_name,subject,request_html,request_text,sent_at,reply_text,reply_from,reply_at,reply_uid,created_at,email_edited';
            db()->beginTransaction();
            db()->exec('CREATE TABLE feedback_requests_new (id INTEGER PRIMARY KEY AUTOINCREMENT, company_id INTEGER NOT NULL, order_uid TEXT NOT NULL, token TEXT NOT NULL, customer_email TEXT NOT NULL, customer_name TEXT, subject TEXT NOT NULL, request_html TEXT NOT NULL, request_text TEXT, sent_at TEXT, reply_text TEXT, reply_from TEXT, reply_at TEXT, reply_uid INTEGER DEFAULT 0, created_at TEXT NOT NULL, email_edited INTEGER DEFAULT 0)');
            db()->exec("INSERT INTO feedback_requests_new ($cols) SELECT $cols FROM feedback_requests");
            db()->exec('DROP TABLE feedback_requests');
            db()->exec('ALTER TABLE feedback_requests_new RENAME TO feedback_requests');
            db()->commit();
        }
        db()->exec('CREATE INDEX IF NOT EXISTS idx_fbreq ON feedback_requests (company_id, order_uid)');
    } catch (Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('[farepay feedback schema] ' . $e->getMessage());
    }
}

/* One-time fix: an earlier version overwrote the ORDER's email when a feedback
 * request was sent to an edited address. Restore the original address (the one
 * the customer's receipt was emailed to) so documents keep the real email. */
function feedback_repair_edited_emails(): void {
    try {
        if (setting_get(0, 'fb_email_repair_v1') === '1') return;
        $rows = db()->query('SELECT f.company_id, f.order_uid, f.customer_email FROM feedback_requests f JOIN orders o ON o.uid=f.order_uid AND o.company_id=f.company_id WHERE f.email_edited=1 AND LOWER(o.customer_email)=LOWER(f.customer_email)')->fetchAll();
        $mq = db()->prepare("SELECT to_email FROM mail_queue WHERE thread_key=? AND subject LIKE 'Your receipt from%' ORDER BY id ASC LIMIT 1");
        foreach ($rows as $r) {
            $mq->execute(['order-' . $r['order_uid']]);
            $orig = trim((string)($mq->fetchColumn() ?: ''));
            if ($orig !== '' && filter_var($orig, FILTER_VALIDATE_EMAIL) && strcasecmp($orig, (string)$r['customer_email']) !== 0) {
                db()->prepare('UPDATE orders SET customer_email=? WHERE uid=? AND company_id=?')->execute([$orig, $r['order_uid'], (int)$r['company_id']]);
            }
        }
        setting_set(0, 'fb_email_repair_v1', '1');
    } catch (Throwable $e) { error_log('[farepay feedback repair] ' . $e->getMessage()); }
}

/* Latest feedback request for an order (an order may have several). */
function feedback_get(int $cid, string $uid): ?array {
    $all = feedback_all($cid, $uid);
    return $all[0] ?? null;
}

/* Every feedback request sent for an order, newest first. */
function feedback_all(int $cid, string $uid): array {
    feedback_table_ensure();
    $st = db()->prepare('SELECT * FROM feedback_requests WHERE company_id=? AND order_uid=? ORDER BY id DESC');
    $st->execute([$cid, $uid]);
    return $st->fetchAll() ?: [];
}

function feedback_has_reply(?array $row): bool {
    return $row !== null && trim((string)($row['reply_text'] ?? '')) !== '';
}

/* The replied request to show as THE thread: prefer one sent to the order's
 * original address (dispute-pack eligible), else the latest replied one. */
function feedback_thread_row(int $cid, string $uid, int $fid = 0): ?array {
    $any = null;
    foreach (feedback_all($cid, $uid) as $r) {
        if (!feedback_has_reply($r)) continue;
        if ($fid > 0) { if ((int)$r['id'] === $fid) return $r; continue; }
        if ((int)($r['email_edited'] ?? 0) === 0) return $r;
        $any = $any ?? $r;
    }
    return $any;
}

/* Milestones of ONE feedback request, built only from what really happened:
 * requested -> email sent -> delivered -> customer responded. Each row:
 * ['at','title','detail','tone'] where tone = done | todo. When $mask is true
 * (staff view) the customer's reply address is obfuscated. */
function feedback_timeline_steps(array $row, bool $mask = false): array {
    $created = trim((string)($row['created_at'] ?? ''));
    $sent = trim((string)($row['sent_at'] ?? ''));
    $replyAt = trim((string)($row['reply_at'] ?? ''));
    $hasReply = trim((string)($row['reply_text'] ?? '')) !== '';
    $from = trim((string)($row['reply_from'] ?? ''));
    if ($mask && $from !== '' && function_exists('mask_email')) $from = mask_email($from);
    $first = $created !== '' ? $created : $sent;
    $steps = [];
    $steps[] = [$first, 'Feedback requested', 'Feedback request created for this customer', $first !== '' ? 'done' : 'todo'];
    $steps[] = [$sent, 'Request email sent', $sent !== '' ? 'Sent to the customer from the company mailbox' : 'Not sent yet', $sent !== '' ? 'done' : 'todo'];
    $steps[] = [$sent, 'Email delivered', 'Delivered to the mail server &middot; a copy saved to the company mailbox', $sent !== '' ? 'done' : 'todo'];
    if ($hasReply) $steps[] = [$replyAt, 'Customer responded', 'Genuine reply received' . ($from !== '' ? ' from ' . $from : '') . ' &middot; shown in the thread below', 'done'];
    else $steps[] = ['', 'Customer responded', 'Waiting for the customer to reply by email', 'todo'];
    return $steps;
}

/* Renders the feedback-request milestones as a compact vertical timeline. */
function feedback_timeline_html(array $steps, string $uid): string {
    $box = ['done' => 'border-emerald-200 bg-emerald-50', 'todo' => 'border-dashed border-slate-300 bg-white'];
    $mark = ['done' => ['bg-emerald-500 text-white', '&#10003;'], 'todo' => ['bg-white ring-2 ring-inset ring-slate-300', '']];
    $ink = ['done' => 'text-emerald-800', 'todo' => 'text-slate-500'];
    $sub = ['done' => 'text-emerald-700', 'todo' => 'text-slate-400'];
    $uidH = h($uid);
    $o = '<ol class="relative space-y-1.5" data-testid="feedback-timeline-' . $uidH . '">';
    foreach ($steps as $i => [$at, $title, $detail, $tone]) {
        [$mk, $ic] = $mark[$tone];
        $when = $at !== '' ? date('M j, Y g:i A', strtotime($at)) . ' UTC' : '';
        $o .= '<li class="flex items-start gap-2.5 rounded-xl border ' . $box[$tone] . ' px-2.5 py-1.5" data-testid="feedback-step-' . $uidH . '-' . $i . '">';
        $o .= '<span class="mt-0.5 grid h-5 w-5 shrink-0 place-items-center rounded-full text-[11px] font-bold ' . $mk . '">' . $ic . '</span>';
        $o .= '<div class="min-w-0 flex-1"><div class="flex flex-wrap items-baseline justify-between gap-x-2"><span class="text-xs font-bold ' . $ink[$tone] . '">' . h($title) . '</span>' . ($when !== '' ? '<span class="text-[10px] ' . $sub[$tone] . '">' . h($when) . '</span>' : '') . '</div>';
        if ($detail !== '') $o .= '<p class="text-[11px] ' . $sub[$tone] . ' mt-0.5 break-words">' . $detail . '</p>';
        $o .= '</div></li>';
    }
    return $o . '</ol>';
}

/* Build a UNIQUE request (subject + body) for this order. Wording varies
 * deterministically by order id so no two customers get the same message; the
 * match token is random so replies can be tied back to this exact request. */
function feedback_request_build(array $company, array $order): array {
    $name = trim((string)($order['customer_name'] ?? ''));
    $first = $name !== '' ? preg_split('/\s+/', $name)[0] : 'there';
    $seed = abs((int)crc32((string)$order['uid']));

    $cats = [
        'the digital services', 'the web development work', 'the design work',
        'the online services', 'the development work we delivered',
        'your recent project', 'the services we provided', 'the work on your project',
    ];
    $cat = $cats[$seed % count($cats)];

    $subjects = [
        'Quick question about ' . $cat,
        'How was your experience with us, ' . $first . '?',
        'We would love your feedback, ' . $first,
        'A moment of your time on ' . $cat . '?',
        'Your thoughts on ' . $cat,
        'Mind sharing some feedback, ' . $first . '?',
    ];
    $greetings = ['Hi ' . $first . ',', 'Hello ' . $first . ',', 'Dear ' . $first . ',', 'Hi ' . $first . ', hope you are well.'];
    $intros = [
        'Thank you again for choosing ' . $company['name'] . '. Now that ' . $cat . ' is complete, we would really value a few words on how it went for you.',
        'It was a pleasure working with you on ' . $cat . '. We are always trying to improve, and your honest feedback would mean a lot to us.',
        'We hope everything with ' . $cat . ' has met your expectations. If you have a moment, we would love to hear your thoughts.',
        'Now that ' . $cat . ' has been delivered, we would be grateful to know how you found the whole experience.',
    ];
    $asks = [
        'Could you simply reply to this email with a sentence or two about your experience?',
        'Whenever you get a minute, just hit reply and let us know what you thought.',
        'If you could reply to this message with any feedback, good or bad, it would help us a great deal.',
        'A quick reply to this email with your thoughts would be hugely appreciated.',
    ];
    $closings = ['Warm regards,', 'Many thanks,', 'With appreciation,', 'Kind regards,'];

    $subject = $subjects[$seed % count($subjects)];
    $greeting = $greetings[($seed >> 2) % count($greetings)];
    $intro = $intros[($seed >> 4) % count($intros)];
    $ask = $asks[($seed >> 6) % count($asks)];
    $closing = $closings[($seed >> 8) % count($closings)];

    $token = 'FB-' . strtoupper(substr(bin2hex(random_bytes(5)), 0, 8));
    $subjectFull = $subject . ' [' . $token . ']';

    $bodyParas = [$greeting, $intro, $ask, $closing . "\n" . $company['name']];
    $text = implode("\n\n", $bodyParas);
    $html = feedback_request_email_html($company, $greeting, $intro, $ask, $closing);
    return ['token' => $token, 'subject' => $subjectFull, 'html' => $html, 'text' => $text];
}

function feedback_request_email_html(array $company, string $greeting, string $intro, string $ask, string $closing): string {
    $logo = function_exists('doc_logo_img') ? doc_logo_img($company, 'max-height:46px;max-width:170px;margin-bottom:14px;display:block;') : '';
    $name = h((string)$company['name']);
    $contact = trim(implode(' &middot; ', array_filter([h((string)($company['email'] ?? '')), h((string)($company['phone'] ?? ''))])));
    return '<!doctype html><html><head><meta charset="utf-8"></head>'
        . '<body style="margin:0;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#1e293b">'
        . '<div style="max-width:560px;margin:0 auto;padding:28px 22px">'
        . '<div style="background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:28px 26px">'
        . $logo
        . '<div style="font-size:18px;font-weight:700;color:#0f172a">' . $name . '</div>'
        . ($contact !== '' ? '<div style="font-size:12px;color:#64748b;margin-top:2px">' . $contact . '</div>' : '')
        . '<hr style="border:none;border-top:1px solid #e2e8f0;margin:18px 0">'
        . '<p style="font-size:15px;line-height:1.6;margin:0 0 14px">' . h($greeting) . '</p>'
        . '<p style="font-size:15px;line-height:1.6;margin:0 0 14px">' . h($intro) . '</p>'
        . '<p style="font-size:15px;line-height:1.6;margin:0 0 14px">' . h($ask) . '</p>'
        . '<p style="font-size:15px;line-height:1.6;margin:22px 0 0">' . h($closing) . '<br><b>' . $name . '</b></p>'
        . '</div>'
        . '<p style="font-size:11px;color:#94a3b8;text-align:center;margin:16px 0 0">You can reply directly to this email.</p>'
        . '</div></body></html>';
}

/* Send a real feedback-request email from the company mailbox. Re-sends the
 * pending request to the same address, otherwise starts a new request, so an
 * order can be asked for feedback as many times as needed. $emailOverride (admin
 * only) sends to a corrected address WITHOUT changing the order's own email. */
function feedback_request_send(array $company, array $order, string $emailOverride = ''): array {
    feedback_table_ensure();
    $cid = (int)$company['id']; $uid = (string)$order['uid'];
    if (!in_array((string)($order['status'] ?? ''), ['paid', 'disputed', 'refunded', 'partially_refunded'], true)) return ['ok' => false, 'error' => 'Feedback can only be requested for a completed payment.'];
    $override = trim($emailOverride);
    if ($override !== '' && !filter_var($override, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'error' => 'That email address is not valid.'];
    $orig = trim((string)($order['customer_email'] ?? ''));
    $to = $override !== '' ? $override : $orig;
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return ['ok' => false, 'error' => 'This customer has no valid email address on file.'];
    if (!smtp_configured()) return ['ok' => false, 'error' => 'Email sending (SMTP) is not configured for this account.'];

    $row = null;
    foreach (feedback_all($cid, $uid) as $r) {
        if (!feedback_has_reply($r) && strcasecmp((string)$r['customer_email'], $to) === 0) { $row = $r; break; }
    }
    $built = $row
        ? ['token' => (string)$row['token'], 'subject' => (string)$row['subject'], 'html' => (string)$row['request_html'], 'text' => (string)$row['request_text']]
        : feedback_request_build($company, $order);

    // Replies must land in - and the copy must be saved to - the company's own mailbox.
    $box = company_imap_settings($cid)['user'];
    $replyTo = filter_var($box, FILTER_VALIDATE_EMAIL) ? $box : trim((string)($company['email'] ?? ''));

    $r = feedback_mail_send_direct($company, $to, (string)($order['customer_name'] ?? ''), $built['subject'], $built['html'], $replyTo, $replyTo);
    if (!$r['ok']) return $r;

    $edited = strcasecmp($to, $orig) !== 0 ? 1 : 0;
    $now = gmdate('c');
    if ($row) {
        db()->prepare('UPDATE feedback_requests SET sent_at=? WHERE id=?')->execute([$now, (int)$row['id']]);
    } else {
        db()->prepare('INSERT INTO feedback_requests (company_id,order_uid,token,customer_email,customer_name,subject,request_html,request_text,sent_at,created_at,email_edited) VALUES (?,?,?,?,?,?,?,?,?,?,?)')
            ->execute([$cid, $uid, $built['token'], $to, (string)($order['customer_name'] ?? ''), $built['subject'], $built['html'], $built['text'], $now, $now, $edited]);
    }
    return ['ok' => true, 'resent' => (bool)$row, 'to' => $to, 'edited' => (bool)$edited];
}

/* PHPMailer send with a per-company Reply-To (the mailbox we scan) and a BCC
 * copy to that same mailbox. Mirrors mailer_send_via's image handling. */
function feedback_mail_send_direct(array $company, string $toEmail, string $toName, string $subject, string $html, string $replyTo, string $bcc): array {
    if (isset($GLOBALS['PL_MAIL_MOCK'])) return ['ok' => true, 'error' => ''];
    $s = smtp_settings();
    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->CharSet = \PHPMailer\PHPMailer\PHPMailer::CHARSET_UTF8;
        $mail->Encoding = \PHPMailer\PHPMailer\PHPMailer::ENCODING_QUOTED_PRINTABLE;
        $mail->XMailer = ' ';
        $mail->Host = $s['host'];
        $mail->SMTPAuth = true;
        $mail->Username = $s['user'];
        $mail->Password = $s['pass'];
        if ($s['secure'] === 'ssl') { $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS; $mail->Port = $s['port'] ?: 465; }
        elseif ($s['secure'] === 'none') { $mail->SMTPSecure = ''; $mail->SMTPAutoTLS = false; $mail->Port = $s['port'] ?: 25; }
        else { $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS; $mail->Port = $s['port'] ?: 587; }
        $mail->Timeout = 30;
        if (!$s['strict_tls']) $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
        $fromEmail = $s['from_email'] !== '' ? $s['from_email'] : $s['user'];
        $mail->setFrom($fromEmail, (string)$company['name']);
        if (filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $mail->addReplyTo($replyTo, (string)$company['name']);
        $mail->addAddress($toEmail, $toName);
        if (filter_var($bcc, FILTER_VALIDATE_EMAIL)) $mail->addBCC($bcc);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $n = 0;
        $html = preg_replace_callback('/src="data:(image\/[a-z0-9.+-]+);base64,([A-Za-z0-9+\/=\s]+)"/i', function ($m) use ($mail, &$n) {
            $bin = base64_decode(preg_replace('/\s+/', '', $m[2]), true);
            if ($bin === false || $bin === '') return $m[0];
            $n++; $cid = 'img' . $n . '@farepay';
            $ext = explode('/', $m[1])[1] ?? 'png'; if ($ext === 'svg+xml') $ext = 'svg'; if ($ext === 'jpeg') $ext = 'jpg';
            $mail->addStringEmbeddedImage($bin, $cid, 'image' . $n . '.' . $ext, \PHPMailer\PHPMailer\PHPMailer::ENCODING_BASE64, $m[1]);
            return 'src="cid:' . $cid . '"';
        }, $html) ?? $html;
        $mail->Body = $html;
        $mail->AltBody = function_exists('mail_html_to_text') ? mail_html_to_text($html) : strip_tags($html);
        $mail->send();
        return ['ok' => true, 'error' => ''];
    } catch (\Throwable $e) {
        $err = $mail->ErrorInfo ?: $e->getMessage();
        error_log('[farepay feedback-mail] ' . $err);
        return ['ok' => false, 'error' => function_exists('mail_err_clean') ? mail_err_clean($err) : $err];
    }
}

/* Keep only what the customer actually wrote: drop quoted history and signatures. */
function feedback_reply_clean(string $raw): string {
    $t = $raw;
    if (stripos($t, '<') !== false && stripos($t, '>') !== false && preg_match('/<(p|div|br|table|html|body)\b/i', $t)) {
        $t = preg_replace('/<(style|script)\b[^>]*>.*?<\/\1>/is', ' ', $t) ?? $t;
        $t = preg_replace('/<\/(p|div|tr|h[1-6]|li)>/i', "\n", $t) ?? $t;
        $t = preg_replace('/<br\s*\/?>/i', "\n", $t) ?? $t;
        $t = html_entity_decode(strip_tags($t), ENT_QUOTES, 'UTF-8');
    }
    $t = str_replace(["\r\n", "\r"], "\n", $t);
    // Cut quoted history at the usual markers.
    $cuts = [
        '/\n\s*On .+ wrote:\s*/is',
        '/\n\s*-+\s*Original Message\s*-+/is',
        '/\n\s*From:\s.+\n/is',
        '/\n\s*_{5,}\s*\n/s',
        '/\n(?:>.*\n?)+/s',
    ];
    foreach ($cuts as $re) {
        if (preg_match($re, $t, $m, PREG_OFFSET_CAPTURE)) $t = substr($t, 0, $m[0][1]);
    }
    $t = preg_replace("/\n{3,}/", "\n\n", $t) ?? $t;
    return trim($t);
}

/* Read the company mailbox and attach any genuine replies to pending requests. */
function feedback_reply_scan(array $company, int $lookback = 80): array {
    feedback_table_ensure();
    $cid = (int)$company['id'];
    if (!company_imap_configured($cid)) return ['ok' => false, 'error' => 'No mailbox is configured for this company, so replies cannot be read.'];
    $pend = db()->prepare('SELECT * FROM feedback_requests WHERE company_id=? AND (reply_text IS NULL OR reply_text="")');
    $pend->execute([$cid]);
    $byToken = [];
    foreach ($pend->fetchAll() as $p) $byToken[strtoupper((string)$p['token'])] = $p;
    if (!$byToken) return ['ok' => true, 'captured' => 0];

    try { $client = $GLOBALS['PL_IMAP_MOCK'] ?? imap_connect_for_company($cid, 12); }
    catch (\Throwable $e) { return ['ok' => false, 'error' => $e->getMessage()]; }

    $own = strtolower(trim((string)company_imap_settings($cid)['user']));
    $captured = 0;
    try {
        $items = $client->listMessages($lookback);
        foreach ($items as $it) {
            $subject = (string)($it['subject'] ?? '');
            if (!preg_match('/\[(FB-[A-Z0-9]{4,})\]/i', $subject, $m)) continue;
            $tok = strtoupper($m[1]);
            if (!isset($byToken[$tok])) continue;
            $row = $byToken[$tok];
            $fromEmail = strtolower(trim((string)($it['from_email'] ?? '')));
            if ($fromEmail === '' || $fromEmail === $own) continue;               // skip our own copy
            if ($fromEmail !== strtolower(trim((string)$row['customer_email']))) continue; // only the customer's reply
            $msg = $client->fetchMessage((int)$it['seq'], 'INBOX', false);
            $body = feedback_reply_clean((string)($msg['content'] ?? ''));
            if ($body === '') continue;
            $when = !empty($it['date']) ? gmdate('c', (int)$it['date']) : gmdate('c');
            db()->prepare('UPDATE feedback_requests SET reply_text=?, reply_from=?, reply_at=?, reply_uid=? WHERE id=? AND (reply_text IS NULL OR reply_text="")')
                ->execute([$body, $fromEmail, $when, (int)($it['uid'] ?? 0), (int)$row['id']]);
            $captured++;
            unset($byToken[$tok]);
        }
    } catch (\Throwable $e) {
        $client->close();
        return ['ok' => false, 'error' => $e->getMessage()];
    }
    $client->close();
    return ['ok' => true, 'captured' => $captured];
}

/* Email-thread document (request + the customer's genuine reply). Returns null
 * until a real reply has been captured. */
/* Renders the REAL feedback exchange (the email we actually sent + the reply the
 * customer actually sent back) as a natural email-client conversation - like a
 * screenshot of an inbox thread, not a branded document. */
function feedback_thread_html(array $company, array $order, array $row): string {
    $cid = (int)$company['id'];
    $box = company_imap_settings($cid)['user'];
    $companyEmail = filter_var($box, FILTER_VALIDATE_EMAIL) ? $box : (string)($company['email'] ?? '');
    $cust = trim((string)$row['customer_name']) ?: (string)$row['customer_email'];
    $custEmail = (string)($row['reply_from'] ?: $row['customer_email']);
    $sentAt = $row['sent_at'] ? date('D, M j, Y, g:i A', strtotime((string)$row['sent_at'])) : '';
    $replyAt = $row['reply_at'] ? date('D, M j, Y, g:i A', strtotime((string)$row['reply_at'])) : '';
    $subjClean = trim(preg_replace('/\s*\[FB-[A-Z0-9]+\]\s*$/i', '', (string)$row['subject']));

    $bodyParas = function (string $text, string $color) {
        $out = '';
        foreach (preg_split('/\n{1,}/', $text) as $p) { $p = trim($p); if ($p !== '') $out .= '<p style="margin:0 0 12px;line-height:1.7;color:' . $color . '">' . h($p) . '</p>'; }
        return $out !== '' ? $out : '<p style="margin:0;color:' . $color . '">&nbsp;</p>';
    };

    // Palette of avatar colours (Gmail-like), picked from the sender's initial.
    $avatarColor = function (string $s) {
        $colors = ['#1a73e8', '#d93025', '#188038', '#e37400', '#9334e6', '#1967d2', '#c5221f', '#b06000'];
        $s = trim($s); $c = $s !== '' ? ord(strtoupper($s[0])) : 65;
        return $colors[$c % count($colors)];
    };

    $message = function (string $fromName, string $fromEmail, string $toName, string $toEmail, string $when, string $bodyHtml, bool $isReply) use ($avatarColor) {
        $init = strtoupper(substr(trim($fromName) !== '' ? $fromName : $fromEmail, 0, 1));
        $bg = $avatarColor($fromName !== '' ? $fromName : $fromEmail);
        $toLabel = $toName !== '' ? $toName : $toEmail;
        return '<div style="padding:18px 24px;border-bottom:1px solid #f1f3f4">'
            . '<table style="width:100%;border-collapse:collapse"><tr>'
            . '<td style="width:46px;vertical-align:top"><div style="width:38px;height:38px;border-radius:50%;background:' . $bg . ';color:#fff;font-weight:700;text-align:center;line-height:38px;font-size:17px;font-family:Arial,Helvetica,sans-serif">' . h($init) . '</div></td>'
            . '<td style="vertical-align:top;padding-left:12px">'
            . '<table style="width:100%;border-collapse:collapse"><tr>'
            . '<td style="vertical-align:top">'
            . '<div style="font-size:14px;color:#202124"><b>' . h($fromName) . '</b> <span style="color:#5f6368">&lt;' . h($fromEmail) . '&gt;</span></div>'
            . '<div style="font-size:12px;color:#5f6368;margin-top:2px">to ' . h($toLabel) . ' &lt;' . h($toEmail) . '&gt;</div>'
            . '</td>'
            . '<td style="vertical-align:top;text-align:right;white-space:nowrap">'
            . '<span style="font-size:12px;color:#5f6368">' . h($when) . '</span>'
            . ' <span style="color:#dadce0;font-size:14px">&#9734;</span>'
            . ' <span style="color:#5f6368;font-size:14px">&#8617;</span>'
            . '</td>'
            . '</tr></table>'
            . '<div style="font-size:14px;color:#3c4043;margin-top:12px">' . $bodyHtml . '</div>'
            . '</td></tr></table></div>';
    };

    $requestBody = $bodyParas((string)$row['request_text'], '#3c4043');
    $replyBody = $bodyParas((string)$row['reply_text'], '#202124');

    return '<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>'
        . '<body style="margin:0;font-family:Roboto,Arial,Helvetica,sans-serif;background:#f6f8fc">'
        . '<div style="max-width:760px;margin:0 auto;padding:24px 16px">'
        . '<div style="background:#fff;border:1px solid #e8eaed;border-radius:12px;overflow:hidden;box-shadow:0 1px 3px rgba(60,64,67,.15)">'
        // toolbar / subject header - like an opened email conversation
        . '<div style="padding:16px 24px;border-bottom:1px solid #e8eaed">'
        . '<table style="width:100%;border-collapse:collapse"><tr>'
        . '<td style="vertical-align:middle"><div style="font-size:20px;color:#202124;font-weight:400">' . h($subjClean) . '</div></td>'
        . '<td style="vertical-align:middle;text-align:right;white-space:nowrap"><span style="font-size:12px;background:#e8f0fe;color:#1967d2;border-radius:4px;padding:3px 8px;font-weight:500">Inbox</span></td>'
        . '</tr></table></div>'
        . $message((string)$company['name'], $companyEmail, $cust, (string)$row['customer_email'], $sentAt, $requestBody, false)
        . $message($cust, $custEmail, (string)$company['name'], $companyEmail, $replyAt, $replyBody, true)
        . '</div>'
        . '</div></body></html>';
}

/* Renders the natural email thread to a PDF file (used to attach the real
 * exchange to the dispute evidence pack). Returns null unless the customer
 * genuinely replied - nothing is produced for a request with no reply. */
function feedback_thread_document(array $company, array $order, array $link): ?array {
    $cid = (int)$company['id']; $uid = (string)$order['uid'];
    $row = feedback_thread_row($cid, $uid);
    if (!$row) return null;
    $ex = db()->prepare('SELECT doc_number FROM documents WHERE order_uid=? AND company_id=? AND type="feedback_thread" LIMIT 1');
    $ex->execute([$uid, $cid]); $drow = $ex->fetch();
    $no = $drow['doc_number'] ?? next_doc_number($cid, 'feedback_thread');
    $path = docs_dir() . '/' . $uid . '-feedback_thread.pdf';
    if (!render_pdf_to_file(feedback_thread_html($company, $order, $row), $path)) return null;
    if (!$drow) db()->prepare('INSERT INTO documents (order_uid,company_id,type,doc_number,pdf_path,created_at) VALUES (?,?,?,?,?,?)')->execute([$uid, $cid, 'feedback_thread', $no, $path, gmdate('c')]);
    else db()->prepare('UPDATE documents SET pdf_path=? WHERE order_uid=? AND company_id=? AND type="feedback_thread"')->execute([$path, $uid, $cid]);
    return ['no' => $no, 'path' => $path];
}

function feedback_thread_document_available(int $cid, string $uid): bool {
    return feedback_thread_row($cid, $uid) !== null;
}

/* The genuine email thread may enter the dispute pack ONLY when the customer
 * actually replied to a request sent to the order's ORIGINAL address (not a
 * manually edited one). Otherwise the auto-generated feedback letter is used. */
function feedback_thread_pack_eligible(int $cid, string $uid): bool {
    $row = feedback_thread_row($cid, $uid);
    return $row !== null && (int)($row['email_edited'] ?? 0) === 0;
}
