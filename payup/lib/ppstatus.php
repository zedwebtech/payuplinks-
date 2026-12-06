<?php
declare(strict_types=1);

/* PayPal account status per company, read by AI from PayPal's e-mails in the company inbox:
 * under review (orange), permanently limited (dim red), restored / normal (white). An admin override wins. */

const PPST_SCAN_EVERY = 900;
const PPST_LIVE_EVERY = 10800;
const PPST_LABELS = ['' => 'Normal', 'review' => 'PayPal under review', 'limited' => 'PayPal permanently limited'];
const PPST_SUBJECTS = ['limit', 'review', 'restor', 'lifted', 'permanent', 'suspend', 'reinstat', 'account access', 'information', 'action required', 'unlock', 'closed', 'resolved', 'verify'];
/* PayPal's answers that mean "this account may not take payments". */
const PPST_LIVE_BAD = ['PAYEE_ACCOUNT_RESTRICTED' => 'restricted', 'ACCOUNT_RESTRICTED' => 'restricted', 'COMPLIANCE_VIOLATION' => 'restricted', 'PAYEE_BLOCKED_TRANSACTION' => 'restricted', 'PAYEE_ACCOUNT_LOCKED_OR_CLOSED' => 'closed', 'PAYEE_ACCOUNT_INVALID' => 'closed', 'ACCOUNT_LOCKED_OR_CLOSED' => 'closed'];

function ppst_get(int $cid): array {
    $j = json_decode((string)setting_get($cid, 'ppst', ''), true);
    return (is_array($j) ? $j : []) + ['ai' => '', 'manual' => 'auto', 'reason' => '', 'subject' => '', 'mail_at' => '', 'at' => '', 'live' => [], 'decided_at' => ''];
}
function ppst_put(int $cid, array $s): void { setting_set($cid, 'ppst', json_encode($s)); }
/* '' | review | limited - what the colour shows. */
function ppst_state(int $cid): string { return paypal_active($cid) ? ppst_state_of(ppst_get($cid)) : ''; } // no PayPal: nothing to be limited
function ppst_state_of(array $s): string {
    $m = (string)$s['manual'];
    if ($m === 'normal') return '';
    if (in_array($m, ['review', 'limited'], true)) return $m;
    $l = (string)($s['live']['state'] ?? '');
    return $l === 'restricted' ? 'review' : ($l === 'closed' ? 'limited' : '');
}
/* What PayPal's latest e-mail said the account can't do: blocked = receive|withdraw|send|refund, info = documents asked. */
const PPST_CAP_NAMES = ['receive' => 'receive payments', 'withdraw' => 'withdraw to bank', 'send' => 'send money', 'refund' => 'refund customers'];
function ppst_caps_bad(array $s): bool { $c = (array)($s['caps'] ?? []); return !empty($c['blocked']) || !empty($c['info']); }
/* Heading text: what the account really is right now. */
function ppst_label(int $cid): string {
    $st = ppst_state($cid); $s = ppst_get($cid); $l = (string)($s['live']['state'] ?? ''); $set = (string)$s['manual'] !== 'auto';
    if ($st === '') return 'Normal';
    if ($set) return PPST_LABELS[$st];
    if ($l === 'closed') return 'PayPal account locked / closed';
    return 'PayPal limited - account restricted';
}
function ppst_eff(string $manual, string $ai): string {
    if ($manual === 'normal') return '';
    if (in_array($manual, ['review', 'limited'], true)) return $manual;
    return in_array($ai, ['review', 'limited'], true) ? $ai : '';
}
/* Tailwind classes for a card / row / bar in this state. */
function ppst_tone(string $st): string {
    return ['review' => 'bg-orange-50 border-orange-300', 'limited' => 'bg-red-50 border-red-200'][$st] ?? 'bg-white border-slate-100';
}
function ppst_badge(int $cid): string {
    $st = ppst_state($cid);
    if ($st === '') return '';
    $c = $st === 'review' ? 'bg-orange-100 text-orange-700 ring-orange-200' : 'bg-red-100 text-red-600 ring-red-200';
    return '<span class="inline-flex items-center gap-1 text-[11px] font-bold px-2 py-0.5 rounded-full ring-1 ' . $c . '" data-testid="ppst-badge-' . $cid . '">' . ($st === 'review' ? '&#9888;' : '&#9940;') . ' ' . h(ppst_label($cid)) . '</span>';
}

/* Rules first (fast, no AI needed); the AI decides the e-mails the rules cannot. */
function ppst_rule(string $subject, string $text): string {
    $t = mb_strtolower($subject . ' ' . mb_substr($text, 0, 4000));
    if (preg_match('/permanently limited|permanent(ly)? limitation|account (has been |is )?(permanently )?closed|we.{0,20}(will|can) no longer (offer|provide).{0,40}(service|paypal)|decided to permanently/', $t)) return 'limited';
    if (preg_match('/limitation (has been |was )?(lifted|removed)|(access|account).{0,30}(restored|reinstated|unlocked)|no longer limited|limitation.{0,15}resolved|you can (now )?use your account (again|as usual)/', $t)) return 'restored';
    if (preg_match('/account (access )?(has been |is |was )?(temporarily )?limited|under review|we.{0,10}reviewing your account|(limited|restricted) (your |some )?account|account (is )?on hold|need(s)? more information|action required on your account|suspended/', $t)) return 'review';
    return '';
}
function ppst_rule_caps(string $subject, string $text): array {
    $t = mb_strtolower($subject . ' ' . mb_substr($text, 0, 6000));
    $neg = '(can.?t|cannot|can no longer|unable to|won.?t be able to|not (be )?able to|no longer able to|isn.?t possible to|limited (your )?ability to)';
    $bl = [];
    $tc = preg_replace_callback('/\b(but|however)\b[^.;!?]*/', fn($m) => preg_match('/\b(still|continue to)\b/', $m[0]) && !preg_match('/' . $neg . '/', $m[0]) ? '' : $m[0], $t); // drop only "but you can still ..." parts
    foreach (['withdraw' => 'withdraw|transfer (money |funds )?to (your )?bank', 'send' => 'send (money|payments)|make payments', 'refund' => 'refund|issue refunds', 'receive' => 'receive (money|payments)|accept payments'] as $k => $w)
        if (preg_match('/' . $neg . '[^.;!?]{0,50}?\b(' . $w . ')/', $tc)
            || (preg_match('/\b(' . $w . ')[^.;!?,]{0,30}(limited|restricted|unavailable|on hold|disabled)/', $tc) && !preg_match('/\b(' . $w . ')[^.;!?]{0,40}(not affected|unaffected)/', $t))) $bl[] = $k;
    $still = ['withdraw' => 'withdraw', 'send' => 'send', 'refund' => 'refund', 'receive' => 'receive|accept'];
    $bl = array_values(array_filter($bl, fn($k) => !preg_match('/\b(still|continue to)\b[^.;!?]{0,25}(' . $still[$k] . ')|\b(' . $still[$k] . ')[^.;!?]{0,40}(not affected|unaffected)/', $t)));
    $info = (bool)preg_match('/(provide|upload|submit|send us|confirm)[^.;!?]{0,60}(information|documents?|business details|\bid\b|identity)|need(s)? more information|action (is )?(needed|required)|quick account review|resolution cent(er|re)/', $t);
    return ['blocked' => $bl, 'info' => $info];
}
function ppst_ai(string $subject, string $text): array {
    if (!empty($GLOBALS['PPST_NO_AI']) || !ai_available()) return [];
    $sys = 'You read e-mails a merchant received from PayPal about their PayPal BUSINESS ACCOUNT standing. Reply with ONE JSON object only.';
    $prompt = "Classify this e-mail. Return JSON {\"status\": one of \"under_review\" (account limited / restricted / on hold / under review / PayPal asks for documents or more information to keep using the account), \"restored\" (limitation lifted, access restored, account back to normal), \"permanently_limited\" (account permanently limited / closed / PayPal will no longer do business), \"unrelated\" (payments received, receipts, transfers, invoices, disputes about one sale, marketing, security codes, policy updates, anything not about the account's standing)}, \"cannot\": list of what the e-mail says the account can NOT do right now, using only \"receive\" (receive payments), \"withdraw\" (withdraw / transfer to bank), \"send\" (send money / make payments), \"refund\" (issue refunds) - [] when it says nothing about it, \"info_requested\": true when PayPal asks for documents or information, \"reason\": short plain reason (max 15 words)}.\n"
        . "Only list a restriction the e-mail really states. Do not guess.\n"
        . "Only an e-mail really sent by PayPal about THIS account counts; forwarded tips or newsletters are unrelated.\n\nSubject: " . $subject . "\n\nE-mail:\n" . mb_substr($text, 0, 6000);
    $out = ai_generate($prompt, $sys, 0.0, 40);
    if (!preg_match('/\{.*\}/s', $out, $m) || !is_array($j = json_decode($m[0], true))) return [];
    $map = ['under_review' => 'review', 'restored' => 'restored', 'permanently_limited' => 'limited', 'unrelated' => ''];
    $st = strtolower(trim((string)($j['status'] ?? '')));
    if (!isset($map[$st])) return [];
    $bl = array_values(array_intersect(array_keys(PPST_CAP_NAMES), array_map('strtolower', array_map('strval', (array)($j['cannot'] ?? [])))));
    return ['status' => $map[$st], 'reason' => mb_substr(trim((string)($j['reason'] ?? '')), 0, 160), 'blocked' => $bl, 'info' => !empty($j['info_requested'])];
}
/* review | restored | limited | '' for one e-mail. */
function ppst_classify(string $subject, string $text): array {
    $ai = ppst_ai($subject, $text);
    if ($ai) return $ai + ['by' => 'ai'];
    $st = ppst_rule($subject, $text);
    return ['status' => $st, 'reason' => '', 'by' => 'rules'] + (in_array($st, ['review', 'limited'], true) ? ppst_rule_caps($subject, $text) : ['blocked' => [], 'info' => false]);
}
function ppst_is_paypal(string $fromEmail): bool { return (bool)preg_match('/@([a-z0-9-]+\.)*paypal\.[a-z.]+$/i', trim($fromEmail)); }

/* Read new PayPal e-mails in the company inbox (oldest first) and move the status. $client: IMAP client or a test mock. */
function ppst_scan(array $company, $client = null): array {
    $cid = (int)$company['id'];
    $lock = @fopen(DATA_DIR . '/.ppst-' . $cid . '.lock', 'c');
    if ($lock && !flock($lock, LOCK_EX | LOCK_NB)) { fclose($lock); return ['ok' => true, 'read' => 0, 'state' => ppst_state($cid), 'changed' => false, 'busy' => true]; }
    try { return ppst_scan_locked($company, $client); }
    finally { if ($lock) { flock($lock, LOCK_UN); fclose($lock); } }
}
function ppst_scan_locked(array $company, $client): array {
    $cid = (int)$company['id'];
    $client = $client ?? ($GLOBALS['PL_IMAP_MOCK'] ?? imap_connect_for_company($cid, 15));
    $first = setting_get($cid, 'ppst_first', '') !== '1';
    $done = json_decode((string)setting_get($cid, 'ppst_uids', ''), true) ?: [];
    $items = $client->listFromSubjects('paypal', PPST_SUBJECTS, $first ? strtotime('-120 days') : time() - 21 * 86400, 120);
    usort($items, fn($a, $b) => ((int)($a['date'] ?? 0) <=> (int)($b['date'] ?? 0)) ?: ((int)$a['uid'] <=> (int)$b['uid']));
    $s = ppst_get($cid); $oldS = $s; $read = 0;
    $fails = json_decode((string)setting_get($cid, 'ppst_fails', ''), true) ?: [];
    try {
        foreach ($items as $it) {
            $uid = (int)($it['uid'] ?? 0);
            if ($uid > 0 && isset($done[$uid])) continue;
            if (!ppst_is_paypal((string)($it['from_email'] ?? ''))) { if ($uid > 0) $done[$uid] = 1; continue; }
            $at = (int)($it['date'] ?? 0);
            if ($at > 0 && $at < max(strtotime((string)$s['mail_at']) ?: 0, strtotime((string)$s['decided_at']) ?: 0)) { if ($uid > 0) $done[$uid] = 1; unset($fails[$uid]); continue; } // older than what decided the status
            $subject = (string)($it['subject'] ?? '');
            try {
                $msg = $client->fetchMessage((int)$it['seq'], 'INBOX', false); $read++;
                $c = ppst_classify($subject, html_entity_decode(strip_tags((string)($msg['content'] ?? '')), ENT_QUOTES, 'UTF-8'));
            } catch (\Throwable $e) { if ($uid <= 0) continue; // retried on the next scans; an e-mail that keeps failing is skipped after 3 tries
                $fails[$uid] = (int)($fails[$uid] ?? 0) + 1;
                if ($fails[$uid] >= 3 && $uid > 0) { $done[$uid] = 1; unset($fails[$uid]); }
                error_log('[farepay ppst] ' . $cid . ' uid ' . $uid . ': ' . $e->getMessage());
                continue;
            }
            unset($fails[$uid]);
            if ($uid > 0) $done[$uid] = 1;
            if ($c['status'] === '') continue;
            $s['ai'] = $c['status'] === 'restored' ? '' : $c['status'];
            $s['reason'] = $c['reason']; $s['subject'] = mb_substr($subject, 0, 200); $s['by'] = $c['by'];
            $s['mail_at'] = gmdate('c', $at ?: time()); $s['at'] = gmdate('c');
            $s['caps'] = $c['status'] === 'restored' ? [] : ['blocked' => (array)($c['blocked'] ?? []), 'info' => !empty($c['info']), 'subject' => mb_substr($subject, 0, 200), 'at' => $s['mail_at']];
        }
    } finally { $client->close(); }
    if (count($done) > 2000) $done = array_slice($done, -2000, null, true);
    setting_set($cid, 'ppst_uids', json_encode($done));
    setting_set($cid, 'ppst_fails', json_encode($fails));
    setting_set($cid, 'ppst_scan_at', (string)time());
    setting_set($cid, 'ppst_first', '1');
    $now = ppst_get($cid); $s['manual'] = $now['manual']; $s['manual_at'] = $now['manual_at'] ?? ''; // an override saved during the scan wins
    $s['live'] = $now['live']; $s['decided_at'] = $now['decided_at']; if (isset($now['bal'])) $s['bal'] = $now['bal']; if (isset($now['live_error'])) $s['live_error'] = $now['live_error']; // so does a live PayPal check
    ppst_put($cid, $s);
    $before = paypal_active($cid) ? ppst_state_of(['manual' => $s['manual']] + $oldS) : ''; // only what the e-mails changed raises an alert
    $after = ppst_state($cid);
    if ($after !== $before) ppst_alert($company, $before, $after, $s, $first);
    return ['ok' => true, 'read' => $read, 'state' => $after, 'changed' => $after !== $before];
}
/* One-time: read the recent PayPal e-mails again only to learn what the account can't do (status history is not replayed). */
function ppst_caps_backfill(array $company, $client = null): void {
    $cid = (int)$company['id'];
    $client = $client ?? ($GLOBALS['PL_IMAP_MOCK'] ?? imap_connect_for_company($cid, 15));
    $caps = null;
    try {
        $items = array_values(array_filter($client->listFromSubjects('paypal', PPST_SUBJECTS, strtotime('-120 days'), 120), fn($it) => ppst_is_paypal((string)($it['from_email'] ?? ''))));
        usort($items, fn($a, $b) => ((int)($a['date'] ?? 0) <=> (int)($b['date'] ?? 0)) ?: ((int)$a['uid'] <=> (int)$b['uid']));
        foreach (array_slice($items, -30) as $it) {
            try { $msg = $client->fetchMessage((int)$it['seq'], 'INBOX', false); } catch (\Throwable $e) { continue; }
            $subject = (string)($it['subject'] ?? '');
            $c = ppst_classify($subject, html_entity_decode(strip_tags((string)($msg['content'] ?? '')), ENT_QUOTES, 'UTF-8'));
            if ($c['status'] === '') continue;
            $caps = $c['status'] === 'restored' ? [] : ['blocked' => (array)($c['blocked'] ?? []), 'info' => !empty($c['info']), 'subject' => mb_substr($subject, 0, 200), 'at' => gmdate('c', (int)($it['date'] ?? 0) ?: time())];
        }
    } finally { $client->close(); }
    $before = ppst_state($cid);
    if ($caps !== null) { $s = ppst_get($cid); $s['caps'] = $caps; ppst_put($cid, $s); }
    setting_set($cid, 'ppst_caps_v', '1');
    $after = ppst_state($cid);
    if ($after !== $before) ppst_alert($company, $before, $after, ['reason' => 'From PayPal\'s e-mail: ' . ($caps['subject'] ?? '')] + ppst_get($cid), true);
}
/* Phone alert + Updates feed entry for a status change (the very first read of the inbox is only filed). */
function ppst_alert(array $company, string $from, string $to, array $s, bool $quiet = false): void {
    $cid = (int)$company['id'];
    if (!paypal_active($cid)) return; // no PayPal on this company: nothing to report
    $title = (string)$company['name'] . ' - ' . ($to === '' ? 'PayPal account restored' : ppst_label($cid));
    $detail = trim(($s['reason'] ?? '') !== '' ? (string)$s['reason'] : (string)($s['subject'] ?? ''));
    try {
        $have = upd_existing($cid);
        upd_put($cid, $have, 'pp_status', ($to ?: 'restored') . '-' . str_replace('.', '', sprintf('%.4f', microtime(true))), ['title' => $title, 'detail' => $detail, 'state' => $to ?: 'restored', 'url' => '/admin/company/' . $cid, 'at' => gmdate('c')], $quiet);
    } catch (\Throwable $e) { error_log('[farepay ppst upd] ' . $e->getMessage()); }
}
/* Admin pick: auto | normal | review | limited. */
function ppst_set_manual(array $company, string $pick): void {
    if (!in_array($pick, ['auto', 'normal', 'review', 'limited'], true)) return;
    $cid = (int)$company['id']; $before = ppst_state($cid);
    $s = ppst_get($cid); $s['manual'] = $pick; $s['manual_at'] = gmdate('c'); ppst_put($cid, $s);
    $after = ppst_state($cid);
    if ($after !== $before) ppst_alert($company, $before, $after, ['reason' => 'Set by you on the company page'] + $s, true);
}
function ppst_scan_due(): bool {
    if (!pp_on_primary_host()) return false;
    foreach (db()->query('SELECT id FROM companies WHERE enabled=1')->fetchAll(PDO::FETCH_COLUMN) as $id) {
        if (paypal_configured((int)$id) && time() - (int)setting_get((int)$id, 'ppst_live_at', '0') >= PPST_LIVE_EVERY) return true;
    }
    return false;
}
function ppst_scan_run(int $max = 2): array {
    $out = [];
    if (!pp_on_primary_host()) return $out;
    foreach (db()->query('SELECT * FROM companies WHERE enabled=1')->fetchAll() as $c) {
        $id = (int)$c['id'];
        if (count($out) >= $max) break;
        if (paypal_configured($id) && time() - (int)setting_get($id, 'ppst_live_at', '0') >= PPST_LIVE_EVERY) {
            setting_set($id, 'ppst_live_at', (string)time());
            try { $r = ppst_live_probe($id); ppst_live_apply($c, $r); $out[$id]['live'] = $r['state']; ppst_balance_check($id); } catch (\Throwable $e) { $out[$id]['live'] = 'error: ' . $e->getMessage(); }
        }
    }
    return $out;
}

/* Ask PayPal directly: create a $1.00 order that nobody approves - it is never charged and simply
 * expires. PayPal refuses it when the account may not take payments. -> ok | restricted | closed | error */
function ppst_live_probe(int $cid): array {
    if (!paypal_configured($cid)) return ['state' => 'error', 'issue' => 'NOT_CONFIGURED', 'message' => 'No PayPal API keys are saved for this company.'];
    $body = json_encode(['intent' => 'CAPTURE', 'purchase_units' => [['reference_id' => 'account-check', 'description' => 'Account status check - not a payment', 'amount' => ['currency_code' => 'USD', 'value' => '1.00']]]]);
    try { [$st, $raw] = paypal_call(paypal_cfg($cid), 'POST', '/v2/checkout/orders', ['PayPal-Request-Id: ppst-' . bin2hex(random_bytes(12))], $body); }
    catch (\Throwable $e) { return ['state' => 'error', 'issue' => 'AUTH', 'message' => 'PayPal refused the API keys: ' . $e->getMessage()]; }
    $d = json_decode((string)$raw, true) ?: [];
    if ($st >= 200 && $st < 300 && !empty($d['id'])) return ['state' => 'ok', 'issue' => '', 'message' => 'PayPal accepted a test order - the account can take payments.'];
    $issue = strtoupper((string)($d['details'][0]['issue'] ?? ($d['name'] ?? '')));
    $msg = (string)($d['details'][0]['description'] ?? ($d['message'] ?? ('HTTP ' . $st)));
    if (isset(PPST_LIVE_BAD[$issue])) return ['state' => PPST_LIVE_BAD[$issue], 'issue' => $issue, 'message' => $msg];
    return ['state' => 'error', 'issue' => $issue !== '' ? $issue : 'HTTP_' . $st, 'message' => $msg];
}

/* Money PayPal is holding back (withheld) vs available, from PayPal's Balances API. Needs "Transaction search" on the PayPal app. */
function ppst_balance_probe(int $cid): array {
    try { [$st, $raw] = paypal_call(paypal_cfg($cid), 'GET', '/v1/reporting/balances?currency_code=ALL'); }
    catch (\Throwable $e) { return ['ok' => false, 'msg' => 'PayPal refused the API keys', 'at' => gmdate('c')]; }
    $d = json_decode((string)$raw, true) ?: [];
    if ($st < 200 || $st >= 300) return ['ok' => false, 'msg' => in_array($st, [401, 403], true) ? 'PayPal does not allow this app to read the balance (turn on "Transaction search" for the app in PayPal Developer)' : 'PayPal answered ' . ($d['message'] ?? ('HTTP ' . $st)), 'at' => gmdate('c')];
    $bals = (array)($d['balances'] ?? []); $w = $a = 0.0; $other = [];
    $pri = null; foreach ($bals as $b) if (!empty($b['primary'])) { $pri = $b; break; }
    $pri = $pri ?? ($bals[0] ?? null); $cur = strtoupper((string)($pri['currency'] ?? 'USD'));
    foreach ($bals as $b) {
        $bc = strtoupper((string)($b['currency'] ?? '')); $bw = (float)($b['withheld_balance']['value'] ?? 0);
        if ($bc === $cur) { $w += $bw; $a += (float)($b['available_balance']['value'] ?? 0); }
        elseif ($bw > 0) $other[] = $bc . ' ' . number_format($bw, 2);
    }
    return ['ok' => true, 'withheld' => round($w, 2), 'available' => round($a, 2), 'currency' => $cur, 'other' => implode(', ', $other), 'at' => gmdate('c')];
}
function ppst_balance_check(int $cid): array { $r = ppst_balance_probe($cid); $s = ppst_get($cid); $s['bal'] = $r; ppst_put($cid, $s); return $r; }

/* Fold PayPal's live answer into the status: refused -> under review (closed / already permanent ->
 * permanently limited); accepted again after a refusal -> restored, even when PayPal never e-mails. */
function ppst_live_apply(array $company, array $r, string $via = 'check'): void {
    $cid = (int)$company['id'];
    $s = ppst_get($cid);
    if (!in_array($r['state'], ['ok', 'restricted', 'closed'], true)) {
        $s['live_error'] = ['issue' => (string)$r['issue'], 'message' => mb_substr((string)$r['message'], 0, 200), 'at' => gmdate('c')];
        ppst_put($cid, $s);
        return;
    }
    $before = ppst_state($cid);
    $prev = (string)($s['live']['state'] ?? '');
    $s['live'] = ['state' => $r['state'], 'issue' => (string)$r['issue'], 'message' => mb_substr((string)$r['message'], 0, 200), 'at' => gmdate('c'),
        'since' => $prev === $r['state'] ? (string)($s['live']['since'] ?? gmdate('c')) : gmdate('c'), 'via' => $via];
    unset($s['live_error']);
    if ($r['state'] !== 'ok' && ($prev !== $r['state'] || $s['ai'] === '')) {
        $s['ai'] = ($r['state'] === 'closed' || $s['ai'] === 'limited') ? 'limited' : 'review';
        $s['reason'] = $r['state'] === 'closed' ? 'PayPal says the account is locked or closed' : 'PayPal refused a payment - the account is restricted';
        $s['by'] = 'live'; $s['decided_at'] = gmdate('c');
    } elseif ($r['state'] === 'ok' && in_array($prev, ['restricted', 'closed'], true)) {
        $s['ai'] = ''; $s['reason'] = 'PayPal accepts payments again - the limitation was lifted';
        $s['by'] = 'live'; $s['decided_at'] = gmdate('c');
    }
    ppst_put($cid, $s);
    $after = ppst_state($cid);
    if ($after !== $before) ppst_alert($company, $before, $after, $s);
}

/* A real checkout told us something about the account (never breaks the checkout). */
function ppst_live_seen(int $cid, string $state, string $issue = '', string $message = ''): void {
    try {
        $s = ppst_get($cid);
        if ($state === 'ok' && (string)($s['live']['state'] ?? '') === 'ok' && time() - (strtotime((string)($s['live']['at'] ?? '')) ?: 0) < 600) return;
        $c = company_by_id($cid);
        if ($c) ppst_live_apply($c, ['state' => $state, 'issue' => $issue, 'message' => $message !== '' ? $message : ($state === 'ok' ? 'A customer checkout was accepted by PayPal.' : 'PayPal refused a customer checkout.')], 'checkout');
    } catch (\Throwable $e) { error_log('[farepay ppst live] ' . $e->getMessage()); }
}

/* "PayPal live check: ..." line for the company card. */
function ppst_live_line(array $s): string {
    $l = (array)($s['live'] ?? []);
    $ago = fn(string $t) => ($t !== '' && ($ts = strtotime($t))) ? (time() - $ts < 3600 ? max(1, intdiv(time() - $ts, 60)) . ' min ago' : (time() - $ts < 86400 ? intdiv(time() - $ts, 3600) . ' h ago' : date('M j', $ts))) : '';
    $o = '';
    if (($l['state'] ?? '') === 'ok') $o = '<span class="font-bold text-emerald-700">&#10003; Can take payments</span> - PayPal accepted a test order';
    elseif (($l['state'] ?? '') === 'restricted') $o = '<span class="font-bold text-red-700">&#9940; Restricted</span> - PayPal refused a payment' . (!empty($l['message']) ? ': ' . h((string)$l['message']) : '') . ' (since ' . h(date('M j', strtotime((string)$l['since']) ?: time())) . ')';
    elseif (($l['state'] ?? '') === 'closed') $o = '<span class="font-bold text-red-700">&#9940; Locked / closed</span> - ' . h((string)($l['message'] ?? ''));
    if ($o !== '') $o .= ' <span class="text-slate-400">(' . h(($l['via'] ?? '') === 'checkout' ? 'customer checkout' : 'checked') . ' ' . h($ago((string)$l['at'])) . ')</span>';
    if (!empty($s['live_error'])) $o .= ($o !== '' ? '<br>' : '') . '<span class="text-amber-700">Last live check could not run: ' . h((string)$s['live_error']['message']) . '</span>';
    return '<p class="text-xs text-slate-600 mt-1" data-testid="ppst-live">PayPal live check: ' . ($o !== '' ? $o : '<span class="text-slate-400">not run yet - runs every 3 hours, or press Check now</span>') . '</p>';
}
/* One line per thing the account can / cannot do, each from a real source (PayPal API or PayPal's e-mail). */
function ppst_checklist(int $cid, array $s): string {
    $row = function (string $key, string $ok, string $label, string $detail) {
        [$ic, $col] = ['ok' => ['&#10003;', 'text-emerald-700'], 'bad' => ['&#10007;', 'text-red-700'], 'warn' => ['&#9888;', 'text-amber-700'], 'unk' => ['?', 'text-slate-500']][$ok];
        return '<li class="flex items-start gap-1.5" data-testid="ppst-cap-' . $key . '" data-cap="' . $ok . '"><span class="font-extrabold ' . $col . ' w-3 text-center">' . $ic . '</span><span><b class="text-slate-700">' . $label . '</b> <span class="text-slate-500">' . $detail . '</span></span></li>';
    };
    $l = (string)($s['live']['state'] ?? ''); $msg = h((string)($s['live']['message'] ?? ''));
    $when = !empty($s['live']['at']) ? ' <span class="text-slate-400">(checked ' . h(date('M j, g:i A', strtotime((string)$s['live']['at']) ?: time())) . ')</span>' : '';
    $o = '<ul class="text-xs mt-2 space-y-1" data-testid="ppst-checklist">';
    if ($l === '') $o .= $row('receive', 'unk', 'Account check', '- not checked with PayPal yet (press Check now)');
    elseif ($l === 'ok') $o .= $row('receive', 'ok', 'Takes payments', '- PayPal accepted a test order' . $when);
    else {
        $o .= $row('receive', 'bad', 'Payments blocked', '- PayPal refused a test order: ' . $msg . $when);
        $o .= $row('restricted', 'bad', 'Account restricted', '- while PayPal blocks payments, withdrawals, refunds and sending money are restricted too');
    }
    $b = (array)($s['bal'] ?? []);
    if (!$b) $o .= $row('hold', 'unk', 'Balance', '- not checked with PayPal yet (press Check now)');
    elseif (empty($b['ok'])) $o .= $row('hold', 'unk', 'Balance', '- ' . h((string)$b['msg']));
    elseif ((float)$b['withheld'] > 0 || !empty($b['other'])) $o .= $row('hold', 'warn', 'Money on hold', '- ' . h(money((float)$b['withheld'], (string)$b['currency'])) . (!empty($b['other']) ? ' + ' . h((string)$b['other']) : '') . ' held by PayPal, ' . h(money((float)$b['available'], (string)$b['currency'])) . ' available');
    else $o .= $row('hold', 'ok', 'Balance', '- nothing held by PayPal, ' . h(money((float)$b['available'], (string)$b['currency'])) . ' available');
    $o .= '</ul>';
    if (!empty($s['live_error'])) $o .= '<p class="text-xs text-amber-700 mt-1">Last PayPal check could not run: ' . h((string)$s['live_error']['message']) . '</p>';
    if ($l === 'ok' && ppst_state($cid) === '' && !empty($b['ok']) && (float)$b['withheld'] <= 0 && empty($b['other'])) $o .= '<p class="text-xs font-extrabold text-emerald-700 mt-1.5" data-testid="ppst-good">&#10003; All clear - PayPal accepts payments and holds no money.</p>';
    return $o;
}
/* Company page card: current status, what decided it, manual override and "check now". */
function ppst_card_html(array $company): string {
    $cid = (int)$company['id']; $s = ppst_get($cid); $st = ppst_state($cid);
    $o = '<div class="rounded-2xl border shadow-sm p-4 sm:p-5 mb-6 ' . ppst_tone($st) . '" data-testid="ppst-card">';
    $o .= '<div class="flex flex-wrap items-center justify-between gap-3"><div class="min-w-0"><h3 class="text-sm font-extrabold text-slate-800">PayPal account status: <span data-testid="ppst-state">' . h(!paypal_active($cid) ? 'PayPal not configured' : ppst_label($cid)) . '</span>' . ($s['manual'] !== 'auto' ? ' <span class="text-[11px] font-semibold text-slate-500">(set by you)</span>' : '') . '</h3>';
    $o .= '<p class="text-xs text-slate-500 mt-1" data-testid="ppst-source">' . (paypal_configured($cid) ? 'Checked directly with your PayPal account (test order + balance) every 3 hours, or press Check now.' : 'Save the PayPal API keys so the account can be checked directly with PayPal.');
    $o .= '</p>' . (paypal_active($cid) ? ppst_checklist($cid, $s) : '') . '</div><div class="flex flex-wrap items-center gap-2">';
    $o .= '<form method="post" action="/admin/company/' . $cid . '/ppstatus" class="flex items-center gap-2">' . csrf_field() . '<select name="pick" class="text-xs rounded-xl border border-slate-200 bg-white px-2 py-2" data-testid="ppst-pick">';
    foreach (['auto' => 'Automatic (checked with PayPal)', 'normal' => 'Normal (white)', 'review' => 'Under review (orange)', 'limited' => 'Permanently limited (red)'] as $k => $lbl) $o .= '<option value="' . $k . '"' . ((string)$s['manual'] === $k ? ' selected' : '') . '>' . $lbl . '</option>';
    $o .= '</select><button class="text-xs font-bold rounded-xl bg-brand-700 text-white px-3 py-2 hover:bg-brand-800" data-testid="ppst-save">Save</button></form>';
    if (paypal_configured($cid)) $o .= '<form method="post" action="/admin/company/' . $cid . '/ppstatus">' . csrf_field() . '<input type="hidden" name="check" value="1"><button class="text-xs font-bold rounded-xl border border-slate-300 bg-white text-slate-700 px-3 py-2 hover:bg-slate-50" data-testid="ppst-check">&#8635; Check now</button></form>';
    return $o . '</div></div></div>';
}
function admin_ppst_post(array $company): void {
    csrf_check();
    if (!empty($_POST['check'])) {
        $cid = (int)$company['id']; $msg = [];
        if (paypal_configured($cid)) {
            setting_set($cid, 'ppst_live_at', (string)time());
            $r = ppst_live_probe($cid); ppst_live_apply($company, $r); ppst_balance_check($cid);
            $msg[] = 'PayPal: ' . (['ok' => 'takes payments', 'restricted' => 'restricted', 'closed' => 'locked / closed'][$r['state']] ?? ('check failed - ' . $r['message']));
        } else $msg[] = 'no PayPal API keys saved';
        flash_set('success', 'Checked - ' . implode(', ', $msg) . '. Status: ' . ppst_label($cid) . '.');
    } else {
        ppst_set_manual($company, (string)($_POST['pick'] ?? 'auto'));
        flash_set('success', 'PayPal account status saved.');
    }
    redirect('/admin/company/' . (int)$company['id']);
}
/* Dashboard: every company whose PayPal account is under review / permanently limited (shown even with no sales yet). */
function ppst_dashboard_strip(): string {
    $o = '';
    foreach (db()->query('SELECT id, name FROM companies WHERE enabled=1 ORDER BY name')->fetchAll() as $c) {
        $st = ppst_state((int)$c['id']);
        if ($st === '') continue;
        $o .= '<a href="/admin/company/' . (int)$c['id'] . '" class="flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 ' . ppst_tone($st) . ' hover:shadow-sm" data-testid="dash-ppst-' . (int)$c['id'] . '" data-ppst="' . $st . '"><span class="font-bold text-slate-800">' . h((string)$c['name']) . '</span>' . ppst_badge((int)$c['id']) . '</a>';
    }
    return $o === '' ? '' : '<div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 mb-6" data-testid="dash-ppst-strip">' . $o . '</div>';
}
