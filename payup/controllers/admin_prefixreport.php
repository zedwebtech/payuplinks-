<?php
declare(strict_types=1);

/* Prefix report: which prefix (staff user / agent) brought how much business, company by company.
 * Counts portal sales (tagged by the staff link or the admin's tag) and PayPal Direct payments of tagged customers. */

const PR_RANGES = ['month' => 'This month', 'lastmonth' => 'Last month', '7' => 'Last 7 days', '15' => 'Last 15 days', '30' => 'Last 30 days', '3m' => 'Last 3 months', '6m' => 'Last 6 months', 'year' => 'This year', 'all' => 'All time'];

/* [from, to, range key, label] from the query string (default: this month). */
function pr_period(): array {
    $r = (string)($_GET['range'] ?? '');
    $from = trim((string)($_GET['from'] ?? '')); $to = trim((string)($_GET['to'] ?? ''));
    $ok = fn($d) => ($x = DateTime::createFromFormat('!Y-m-d', $d)) !== false && $x->format('Y-m-d') === $d;
    if (!isset(PR_RANGES[$r]) && ($ok($from) || $ok($to))) {
        return [$ok($from) ? $from : '', $ok($to) ? $to : '', 'custom', 'Custom range'];
    }
    if (!isset(PR_RANGES[$r])) $r = 'month';
    $t = gmdate('Y-m-d'); $now = time();
    $map = [
        'month' => [gmdate('Y-m-01'), $t],
        'lastmonth' => [gmdate('Y-m-01', strtotime('first day of last month', $now)), gmdate('Y-m-t', strtotime('first day of last month', $now))],
        '7' => [gmdate('Y-m-d', $now - 6 * 86400), $t], '15' => [gmdate('Y-m-d', $now - 14 * 86400), $t], '30' => [gmdate('Y-m-d', $now - 29 * 86400), $t],
        '3m' => [gmdate('Y-m-d', strtotime('-3 months', $now)), $t], '6m' => [gmdate('Y-m-d', strtotime('-6 months', $now)), $t],
        'year' => [gmdate('Y-01-01'), $t], 'all' => ['', ''],
    ];
    return [$map[$r][0], $map[$r][1], $r, PR_RANGES[$r]];
}

function pr_period_text(string $from, string $to, string $label): string {
    if ($from === '' && $to === '') return $label;
    $f = fn($d) => $d !== '' ? date('M j, Y', strtotime($d)) : '…';
    return $label . ' · ' . $f($from) . ' – ' . $f($to);
}

/* Every sale in the period: portal orders + PayPal Direct payments, each with its prefix id (0 = not tagged)
 * and, in USD, its fee, refund and chargeback (same rules as Finance). */
function pr_sales(string $from, string $to): array {
    $dw = fn(string $col) => ($from !== '' ? " AND date($col) >= date(:f)" : '') . ($to !== '' ? " AND date($col) <= date(:t)" : '');
    $bind = array_filter([':f' => $from, ':t' => $to], fn($v) => $v !== '');
    $u = "CASE WHEN COALESCE(d.currency,'USD') IN ('USD','') THEN 1 ELSE 0 END";
    $sql = "SELECT 'portal' src, o.uid, o.company_id, c.name company_name, o.customer_name name, o.customer_email email, COALESCE(o.customer_phone,'') phone, o.gateway, o.amount, o.currency, o.status, o.txn_id, o.created_at at, " . sql_amt('o') . " usd,
            COALESCE(o.prefix_id, cp.prefix_id, 0) pid, " . sql_fee('o') . " fee_usd,
            CASE WHEN " . sql_refund('o') . " THEN " . sql_refund_amt('o') . " ELSE 0 END refund_usd,
            CASE WHEN " . sql_cb('o') . " THEN " . sql_cb_amt('o') . " ELSE 0 END cb_usd, COALESCE(o.dispute_outcome,'') outcome
        FROM orders o JOIN companies c ON c.id=o.company_id
        LEFT JOIN customer_prefixes cp ON cp.company_id=o.company_id AND LOWER(cp.customer_email)=LOWER(o.customer_email)
        WHERE " . sql_sale('o') . $dw('o.created_at') . "
        UNION ALL
        SELECT 'direct' src, d.uid, d.company_id, c.name company_name, d.payer_name name, d.payer_email email, COALESCE(d.phone,'') phone, 'paypal' gateway, d.amount, d.currency, d.status, d.txn_id, d.paid_at at,
            d.amount*$u usd, COALESCE(cp.prefix_id, 0) pid, COALESCE(d.fee,0)*$u fee_usd,
            CASE WHEN d.status IN ('refunded','partially_refunded') THEN COALESCE(d.refunded_amount,0)*$u ELSE 0 END refund_usd,
            CASE WHEN d.status IN ('disputed','reversed') AND COALESCE(d.dispute_state,'')<>'won' THEN d.amount*$u ELSE 0 END cb_usd, COALESCE(d.dispute_state,'') outcome
        FROM pp_direct d JOIN companies c ON c.id=d.company_id
        LEFT JOIN customer_prefixes cp ON cp.company_id=d.company_id AND LOWER(cp.customer_email)=LOWER(d.payer_email)
        WHERE d.hidden=0 AND d.status NOT IN ('pending','denied')" . $dw('d.paid_at') . "
        ORDER BY at DESC";
    $st = db()->prepare($sql); $st->execute($bind);
    return $st->fetchAll();
}

/* Totals of a list of sales: charged (portal / outside portal), fees, refunds, chargebacks, net sale, customers. */
function pr_sum(array $rows): array {
    $t = ['n' => 0, 'charged' => 0.0, 'portal' => 0.0, 'direct' => 0.0, 'n_portal' => 0, 'n_direct' => 0, 'fees' => 0.0, 'refunds' => 0.0, 'cb' => 0.0, 'n_cb' => 0, 'cust' => [], 'cb_cust' => []];
    foreach ($rows as $s) {
        $usd = (float)$s['usd']; $e = strtolower((string)$s['email']);
        $t['n']++; $t['charged'] += $usd; $t[$s['src']] += $usd; $t['n_' . $s['src']]++;
        $t['fees'] += (float)$s['fee_usd']; $t['refunds'] += (float)$s['refund_usd']; $t['cust'][$e] = 1;
        if ((float)$s['cb_usd'] > 0) { $t['cb'] += (float)$s['cb_usd']; $t['n_cb']++; $t['cb_cust'][$e] = 1; }
    }
    $t['net'] = round($t['charged'] - $t['fees'] - $t['refunds'] - $t['cb'], 2);
    return $t;
}

/* Status shown for a sale (chargebacks in red). */
function pr_status_badge(array $s): string {
    if ((float)$s['cb_usd'] > 0) return '<span class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700 ring-1 ring-rose-200">&#9888; Chargeback</span>';
    $st = (string)$s['status'];
    if (in_array($st, ['refunded', 'partially_refunded'], true)) return '<span class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800 ring-1 ring-amber-200">' . ($st === 'refunded' ? 'Refunded' : 'Partly refunded') . '</span>';
    if ($st === 'disputed' || (string)$s['outcome'] === 'won') return '<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Chargeback won</span>';
    return '<span class="rounded-full bg-emerald-100 px-2 py-0.5 text-[11px] font-bold text-emerald-700 ring-1 ring-emerald-200">Paid</span>';
}

/* Declined portal attempts per prefix in the period. */
function pr_declines(string $from, string $to): array {
    $w = "o.status='failed' AND " . sql_visible_orders('o') . ($from !== '' ? ' AND date(o.created_at) >= date(?)' : '') . ($to !== '' ? ' AND date(o.created_at) <= date(?)' : '');
    $st = db()->prepare("SELECT COALESCE(o.prefix_id, cp.prefix_id, 0) pid, COUNT(*) n FROM orders o LEFT JOIN customer_prefixes cp ON cp.company_id=o.company_id AND LOWER(cp.customer_email)=LOWER(o.customer_email) WHERE $w GROUP BY 1");
    $st->execute(array_values(array_filter([$from, $to], fn($v) => $v !== '')));
    return array_column($st->fetchAll(), 'n', 'pid');
}

/* id => [code, who, archived] for every prefix (archived ones keep their history). */
function pr_prefixes(): array {
    $own = prefix_owner_map(); $out = [];
    foreach (db()->query('SELECT id, code, label, COALESCE(deleted,0) deleted FROM prefixes WHERE company_id=0 ORDER BY deleted, code')->fetchAll() as $p) {
        $out[(int)$p['id']] = ['code' => (string)$p['code'], 'who' => $own[(int)$p['id']] ?? trim((string)$p['label']), 'archived' => (int)$p['deleted'] === 1];
    }
    return $out;
}

function pr_url(array $ov = []): string {
    $q = array_merge(array_intersect_key($_GET, ['prefix' => 1, 'range' => 1, 'from' => 1, 'to' => 1]), $ov);
    if (isset($ov['range'])) unset($q['from'], $q['to']);
    return '/admin/prefix-report?' . http_build_query(array_filter($q, fn($v) => $v !== '' && $v !== null));
}

/* Horizontal bar chart: [[label, value], ...] (USD). */
function pr_bars(string $title, array $rows, string $tid): string {
    if (!$rows) return '';
    $max = max(array_map(fn($r) => (float)$r[1], $rows)) ?: 1.0;
    $o = '<div class="bg-white rounded-2xl border border-slate-100 shadow-sm p-5 mb-6" data-testid="' . $tid . '"><h3 class="font-bold text-slate-800 text-sm mb-4">' . h($title) . '</h3><div class="space-y-2.5">';
    $pal = ['#2563eb', '#059669', '#7c3aed', '#ea580c', '#0891b2', '#e11d48', '#d97706', '#0d9488', '#db2777', '#4f46e5', '#65a30d', '#c026d3'];
    foreach ($rows as $i => [$label, $val]) {
        $pct = max(1.5, round((float)$val / $max * 100, 1));
        $o .= '<div class="grid grid-cols-[minmax(90px,180px)_1fr] items-center gap-3" data-testid="' . $tid . '-row-' . $i . '"><span class="text-xs font-bold text-slate-600 text-right break-words" title="' . h($label) . '">' . h($label) . '</span>'
            . '<div class="flex items-center gap-2 min-w-0"><div class="h-6 rounded-lg transition-[width] duration-700" style="width:' . $pct . '%;background:' . $pal[$i % count($pal)] . '"></div><span class="text-xs font-extrabold text-slate-700 whitespace-nowrap">' . h(money((float)$val)) . '</span></div></div>';
    }
    return $o . '</div></div>';
}

function admin_prefix_report_page(): void {
    [$from, $to, $range, $rlabel] = pr_period();
    $pfx = pr_prefixes();
    $sel = (int)($_GET['prefix'] ?? 0);
    if ($sel > 0 && !isset($pfx[$sel])) $sel = 0;
    $sales = pr_sales($from, $to);
    if (($_GET['export'] ?? '') === '1' && $sel > 0) { pr_export($pfx[$sel]['code'], array_values(array_filter($sales, fn($s) => (int)$s['pid'] === $sel))); return; }
    $period = pr_period_text($from, $to, $rlabel);

    layout_head('Prefix report'); admin_topbar();
    echo '<main class="max-w-7xl mx-auto px-3 sm:px-4 py-8" data-testid="prefix-report-page">'; render_flashes();
    echo '<div class="text-xs text-slate-400 mb-1"><a href="/admin" class="hover:text-slate-600">Dashboard</a> &rsaquo; Prefix report</div>';
    echo '<h1 class="text-xl font-extrabold text-slate-800 flex items-center gap-2">&#127991;&#65039; Report by prefix</h1>';
    echo '<p class="text-sm text-slate-500 mb-5 max-w-3xl">Per user (prefix): what their customers paid inside the portal and outside it (PayPal direct), minus fees, refunds and chargebacks = <b>net sale</b>. Chargebacks are in red. Pick a prefix to see its customers company by company.</p>';

    // Filters
    $in = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm outline-none focus:ring-2 focus:ring-brand-500';
    echo '<form method="get" action="/admin/prefix-report" class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 mb-6" data-testid="prefix-report-filters">';
    echo '<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-[minmax(220px,1.4fr)_1fr_1fr_auto] gap-3 items-end">';
    echo '<div><label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-1">Prefix</label><select name="prefix" data-testid="prefix-report-select" class="' . $in . '"><option value="">All prefixes (ranking)</option>';
    foreach ($pfx as $id => $p) echo '<option value="' . $id . '"' . ($id === $sel ? ' selected' : '') . '>' . h($p['code'] . ($p['who'] !== '' ? ' - ' . $p['who'] : '') . ($p['archived'] ? ' (archived)' : '')) . '</option>';
    echo '</select></div>';
    echo '<div><label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-1">From</label><input type="date" name="from" value="' . h($from) . '" data-testid="prefix-report-from" class="' . $in . '"></div>';
    echo '<div><label class="block text-[11px] font-semibold uppercase tracking-wide text-slate-400 mb-1">To</label><input type="date" name="to" value="' . h($to) . '" data-testid="prefix-report-to" class="' . $in . '"></div>';
    echo '<button data-testid="prefix-report-show-btn" class="rounded-xl bg-brand-700 text-white text-sm font-bold px-5 py-2.5 hover:bg-brand-800">Show report</button></div>';
    echo '<div class="mt-3 flex flex-wrap items-center gap-1.5" data-testid="prefix-report-ranges"><span class="text-[11px] font-semibold uppercase tracking-wide text-slate-400 mr-1">Date range</span>';
    foreach (PR_RANGES as $k => $l) {
        $on = $k === $range;
        echo '<a href="' . h(pr_url(['range' => $k])) . '" data-testid="prefix-report-range-' . $k . '" class="rounded-full px-3 py-1 text-[11px] font-bold transition-colors ' . ($on ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-100') . '">' . h($l) . '</a>';
    }
    echo '</div></form>';

    if (!$pfx) {
        echo '<div class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center" data-testid="prefix-report-empty"><p class="font-bold text-slate-700">No prefixes yet</p><p class="text-sm text-slate-500 mt-1">Every staff user gets their own prefix when you create them. <a href="/admin/users" class="font-semibold text-brand-600 underline">Create a staff user</a></p></div>';
    } elseif ($sel > 0) {
        pr_single($sel, $pfx[$sel], $sales, $period, pr_declines($from, $to)[$sel] ?? 0);
    } else {
        pr_ranking($pfx, $sales, $period);
    }
    echo '</main>'; layout_foot();
}

function pr_kpi(string $label, string $value, string $sub, string $tid, string $cls = 'text-slate-800'): string {
    return '<div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-4 py-3.5"><p class="text-[11px] font-semibold uppercase tracking-wide text-slate-400">' . $label . '</p><p class="text-xl font-extrabold leading-tight ' . $cls . '" data-testid="' . $tid . '">' . $value . '</p><p class="text-[11px] text-slate-500 mt-0.5">' . $sub . '</p></div>';
}

function pr_ranking(array $pfx, array $sales, string $period): void {
    $by = []; $untag = [];
    foreach ($sales as $s) { $pid = (int)$s['pid']; if ($pid > 0 && isset($pfx[$pid])) $by[$pid][] = $s; else $untag[] = $s; }
    $agg = []; foreach ($pfx as $pid => $p) $agg[$pid] = pr_sum($by[$pid] ?? []);
    uasort($agg, fn($x, $y) => [$y['n'] > 0, $y['charged']] <=> [$x['n'] > 0, $x['charged']]);
    $all = pr_sum(array_merge(...array_values($by ?: [[]]))); $un = pr_sum($untag);
    $m = fn($v) => h(money((float)$v)); $neg = fn($v) => (float)$v > 0 ? '&minus; ' . h(money((float)$v)) : '<span class="text-slate-400">&mdash;</span>';
    echo '<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6" data-testid="prefix-report-kpis">';
    echo pr_kpi('Charged through prefixes', $m($all['charged']), $all['n'] . ' payment' . ($all['n'] === 1 ? '' : 's') . ' · not tagged ' . $m($un['charged']), 'pr-kpi-tagged', 'text-brand-700');
    echo pr_kpi('Fees', '&minus; ' . $m($all['fees']), 'PayPal &amp; card gateway fees', 'pr-kpi-fees', 'text-rose-600');
    echo pr_kpi('Refunds &amp; chargebacks', ($all['refunds'] + $all['cb']) > 0.004 ? '&minus; ' . $m($all['refunds'] + $all['cb']) : '&mdash;', $m($all['refunds']) . ' refunds · <span class="text-rose-600 font-semibold">' . $all['n_cb'] . ' chargeback' . ($all['n_cb'] === 1 ? '' : 's') . '</span>', 'pr-kpi-deductions', 'text-amber-600');
    echo pr_kpi('Net sale', $m($all['net']), 'charged &minus; fees &minus; refunds &minus; chargebacks', 'pr-kpi-net', 'text-emerald-700');
    echo '</div>';
    echo pr_bars('Charged by prefix (USD)', array_values(array_filter(array_map(fn($pid) => [$pfx[$pid]['code'], $agg[$pid]['charged']], array_keys($agg)), fn($r) => $r[1] > 0)), 'pr-chart-prefix');

    $ml = fn(string $l) => '<span class="pl-ml text-[10px] text-slate-400 uppercase mr-1">' . $l . '</span>';
    echo '<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden" data-testid="prefix-report-ranking"><div class="px-5 py-4 border-b border-slate-100"><h3 class="font-bold text-slate-800">Per user · ' . h($period) . '</h3><p class="text-xs text-slate-500">Sales of the customers each user (prefix) brought, inside the portal and outside it (PayPal direct). Click a prefix to see its customers; chargebacks are in red.</p></div>';
    echo '<div class="overflow-x-auto"><table class="w-full text-sm pl-cards pl-prt"><thead class="text-[11px] text-slate-400 uppercase bg-slate-50"><tr><th class="text-left px-4 py-2.5">User / prefix</th><th class="text-right px-3">Customers</th><th class="text-right px-3">Payments</th><th class="text-right px-3">Charged</th><th class="text-right px-3">Fees</th><th class="text-right px-3">Refunds</th><th class="text-right px-3">Chargebacks</th><th class="text-right px-3">Net sale</th><th class="text-right px-4">Open</th></tr></thead><tbody>';
    $row = function (string $tid, string $who, array $a, string $href, string $cls = '') use ($ml, $m, $neg) {
        $cb = $a['n_cb'] > 0 ? '<span class="font-bold text-rose-600">&minus; ' . $m($a['cb']) . '</span><span class="block text-[10px] font-semibold text-rose-500">' . $a['n_cb'] . ' sale' . ($a['n_cb'] === 1 ? '' : 's') . ' · ' . count($a['cb_cust']) . ' customer' . (count($a['cb_cust']) === 1 ? '' : 's') . '</span>' : '<span class="text-slate-400">&mdash;</span>';
        return '<tr class="border-t border-slate-50 ' . $cls . '" data-testid="' . $tid . '"><td class="px-4 py-3 pl-full"><div class="min-w-0 max-w-[15rem]">' . $who . '</div></td>'
            . '<td class="px-3 text-right">' . $ml('Customers') . count($a['cust']) . '</td><td class="px-3 text-right">' . $ml('Payments') . $a['n'] . '</td>'
            . '<td class="px-3 text-right font-semibold whitespace-nowrap">' . $ml('Charged') . $m($a['charged']) . '<span class="block text-[10px] font-normal text-slate-500">Portal ' . $m($a['portal']) . '</span><span class="block text-[10px] font-normal text-slate-500">Outside ' . $m($a['direct']) . '</span></td>'
            . '<td class="px-3 text-right whitespace-nowrap text-rose-600">' . $ml('Fees') . $neg($a['fees']) . '</td><td class="px-3 text-right whitespace-nowrap text-amber-700">' . $ml('Refunds') . $neg($a['refunds']) . '</td>'
            . '<td class="px-3 text-right whitespace-nowrap">' . $ml('Chargebacks') . $cb . '</td>'
            . '<td class="px-3 text-right whitespace-nowrap font-extrabold text-emerald-700" data-testid="' . $tid . '-net">' . $ml('Net sale') . $m($a['net']) . '</td>'
            . '<td class="px-4 text-right">' . ($href !== '' ? '<a href="' . h($href) . '" class="whitespace-nowrap text-xs font-bold text-brand-600 hover:underline">Customers &rarr;</a>' : '') . '</td></tr>';
    };
    foreach ($agg as $pid => $a) {
        $p = $pfx[$pid];
        $who = '<a href="' . h(pr_url(['prefix' => $pid])) . '" class="flex items-center gap-2 min-w-0" data-testid="pr-rank-link-' . $pid . '" title="' . h($p['code'] . ' - ' . $p['who']) . '"><span class="shrink-0 rounded-md bg-brand-50 text-brand-700 ring-1 ring-brand-200 font-extrabold text-xs px-2 py-0.5">' . h($p['code']) . '</span><span class="truncate font-semibold text-slate-700">' . h($p['who']) . '</span></a>' . ($p['archived'] ? '<div class="pl-cust-line italic mt-0.5">archived</div>' : '');
        echo $row('pr-rank-row-' . $pid, $who, $a, pr_url(['prefix' => $pid]), $a['n'] ? ($a['n_cb'] ? 'bg-rose-50/40' : '') : 'opacity-60');
    }
    echo $row('pr-rank-total', '<b class="text-slate-800">Total (all users)</b>', $all, '', 'bg-slate-50 font-semibold');
    if ($un['n']) echo $row('pr-rank-untagged', '<span class="text-slate-500">Not tagged to any user</span>', $un, '', $un['n_cb'] ? 'bg-rose-50/40' : '');
    echo '</tbody></table></div></div>';
}

function pr_single(int $pid, array $p, array $sales, string $period, int $declined): void {
    $mine = array_values(array_filter($sales, fn($s) => (int)$s['pid'] === $pid));
    $t = pr_sum($mine); $co = [];
    foreach ($mine as $s) { $co[(int)$s['company_id']]['name'] = $s['company_name']; $co[(int)$s['company_id']]['rows'][] = $s; }
    foreach ($co as &$c) $c['sum'] = pr_sum($c['rows']); unset($c);
    uasort($co, fn($x, $y) => $y['sum']['charged'] <=> $x['sum']['charged']);
    $m = fn($v) => h(money((float)$v));
    echo '<div class="flex flex-wrap items-center justify-between gap-3 mb-4"><div class="flex flex-wrap items-center gap-2"><span class="rounded-lg bg-brand-600 text-white font-extrabold px-2.5 py-1" data-testid="pr-single-code">' . h($p['code']) . '</span><span class="font-bold text-slate-700">' . h($p['who']) . '</span><span class="text-xs text-slate-500">· ' . h($period) . '</span></div>';
    echo '<a href="' . h(pr_url(['export' => '1'])) . '" data-testid="pr-export-csv" class="rounded-xl bg-emerald-600 text-white text-xs font-bold px-3.5 py-2 hover:bg-emerald-700 shadow-sm">&#8681; Download CSV</a></div>';
    echo '<div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-6" data-testid="pr-single-kpis">';
    echo pr_kpi('Total charged', $m($t['charged']), $t['n'] . ' payment' . ($t['n'] === 1 ? '' : 's') . ', before fees', 'pr-kpi-total', 'text-brand-700');
    echo pr_kpi('In the portal', $m($t['portal']), $t['n_portal'] . ' payment' . ($t['n_portal'] === 1 ? '' : 's') . ' through ' . h(brand_name()) . ($declined ? ' · <span class="text-rose-600 font-semibold">' . $declined . ' declined</span>' : ''), 'pr-kpi-portal');
    echo pr_kpi('Outside the portal', $m($t['direct']), $t['n_direct'] . ' payment' . ($t['n_direct'] === 1 ? '' : 's') . ' paid directly in PayPal', 'pr-kpi-direct', 'text-sky-700');
    echo pr_kpi('Customers', (string)count($t['cust']), count($co) . ' compan' . (count($co) === 1 ? 'y' : 'ies'), 'pr-kpi-customers');
    echo pr_kpi('Fees', '&minus; ' . $m($t['fees']), 'PayPal &amp; card gateway fees', 'pr-kpi-fees', 'text-rose-600');
    echo pr_kpi('Refunds', '&minus; ' . $m($t['refunds']), 'given back to customers', 'pr-kpi-refunds', 'text-amber-600');
    echo pr_kpi('Chargebacks', '&minus; ' . $m($t['cb']), $t['n_cb'] . ' sale' . ($t['n_cb'] === 1 ? '' : 's') . ' · ' . count($t['cb_cust']) . ' customer' . (count($t['cb_cust']) === 1 ? '' : 's'), 'pr-kpi-chargebacks', 'text-rose-600');
    echo pr_kpi('Net sale', $m($t['net']), 'charged &minus; fees &minus; refunds &minus; chargebacks', 'pr-kpi-net', 'text-emerald-700');
    echo '</div>';

    $cbRows = array_values(array_filter($mine, fn($s) => (float)$s['cb_usd'] > 0));
    if ($cbRows) {
        echo '<div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 mb-6" data-testid="pr-chargeback-customers"><h3 class="font-bold text-rose-800 text-sm mb-2">&#9888; Customers with a chargeback (' . count($t['cb_cust']) . ')</h3><div class="flex flex-wrap gap-2">';
        foreach ($cbRows as $s) echo '<a href="' . h(pr_sale_href($s)) . '" class="rounded-xl bg-white px-3 py-1.5 text-xs ring-1 ring-rose-200 hover:bg-rose-100"><b class="text-rose-700">' . h((string)($s['name'] ?: $s['email'])) . '</b> <span class="text-slate-500">' . h((string)$s['company_name']) . ' · ' . h(money((float)$s['amount'], (string)$s['currency'])) . '</span></a>';
        echo '</div></div>';
    }
    echo pr_bars('Charged by company (USD)', array_values(array_map(fn($c) => [$c['name'], $c['sum']['charged']], $co)), 'pr-chart-company');

    echo '<div class="bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden" data-testid="pr-by-company"><div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-3"><div><h3 class="font-bold text-slate-800">By company</h3><p class="text-xs text-slate-500">Click a company to see every customer and payment of ' . h($p['code']) . ' there. Chargebacks are in red.</p></div>';
    if ($co) echo '<button type="button" onclick="var d=document.querySelectorAll(\'[data-pr-co]\'),o=[].some.call(d,function(x){return !x.open});d.forEach(function(x){x.open=o});this.textContent=o?\'Close all\':\'Open all\'" data-testid="pr-open-all" class="shrink-0 whitespace-nowrap text-xs font-bold text-brand-600 hover:underline">Open all</button>';
    echo '</div>';
    if (!$co) echo '<p class="px-5 py-10 text-center text-sm text-slate-500" data-testid="pr-single-empty">No sales for ' . h($p['code']) . ' in this period.' . ($declined ? ' ' . $declined . ' declined attempt' . ($declined === 1 ? '' : 's') . '.' : '') . '</p>';
    foreach ($co as $cid => $c) {
        $a = $c['sum'];
        echo '<details data-pr-co class="group border-t border-slate-100 first:border-t-0" data-testid="pr-co-' . $cid . '"><summary class="list-none cursor-pointer select-none px-5 py-3.5 flex flex-wrap items-center gap-x-4 gap-y-1 hover:bg-slate-50/70"><span class="text-slate-400 text-xs transition-transform group-open:rotate-90">&#9654;</span><span class="font-extrabold text-slate-800 flex-1 min-w-[160px]">' . h($c['name']) . '</span>';
        echo '<span class="text-xs text-slate-500">' . count($a['cust']) . ' customer' . (count($a['cust']) === 1 ? '' : 's') . '</span><span class="text-xs text-slate-500">Portal <b class="text-slate-700">' . $m($a['portal']) . '</b></span><span class="text-xs text-slate-500">Outside <b class="text-slate-700">' . $m($a['direct']) . '</b></span><span class="text-xs text-rose-600">Fees <b>&minus; ' . $m($a['fees']) . '</b></span>' . ($a['n_cb'] ? '<span class="rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-bold text-rose-700">' . $a['n_cb'] . ' chargeback' . ($a['n_cb'] === 1 ? '' : 's') . '</span>' : '');
        echo '<span class="text-right"><span class="block font-extrabold text-emerald-700" data-testid="pr-co-total-' . $cid . '">' . $m($a['net']) . '</span><span class="block text-[11px] text-slate-500">net of ' . $m($a['charged']) . '</span></span></summary>';
        echo '<div class="px-5 pb-4 overflow-x-auto"><table class="w-full text-sm min-w-[640px] pl-cards"><thead class="text-[11px] uppercase tracking-wide text-slate-400"><tr><th class="text-left py-2">Date</th><th class="text-left">Customer</th><th class="text-left">Source</th><th class="text-right">Amount</th><th class="text-right">Fee</th><th class="text-left pl-4">Status</th></tr></thead><tbody>';
        foreach ($c['rows'] as $s) {
            $direct = $s['src'] === 'direct'; $cb = (float)$s['cb_usd'] > 0;
            echo '<tr class="border-t ' . ($cb ? 'border-rose-100 bg-rose-50' : 'border-slate-100') . '" data-testid="pr-pay-' . h((string)$s['uid']) . '"><td class="py-2 text-xs text-slate-500 whitespace-nowrap">' . h(date('M j, Y H:i', strtotime((string)$s['at']))) . '</td>';
            echo '<td class="py-2 pl-full"><a href="' . h(pr_sale_href($s)) . '" class="font-semibold ' . ($cb ? 'text-rose-800' : 'text-slate-800') . ' hover:text-brand-600">' . h((string)($s['name'] ?: 'Customer')) . '</a>' . cust_lines_html((string)$s['email'], (string)($s['phone'] ?? ''), 'pr-email-' . h((string)$s['uid']), 'pr-phone-' . h((string)$s['uid'])) . '</td>';
            echo '<td class="py-2"><span class="rounded-full px-2 py-0.5 text-[10px] font-bold ' . ($direct ? 'bg-sky-100 text-sky-700' : 'bg-brand-50 text-brand-700') . '">' . ($direct ? 'Outside · PayPal direct' : 'Portal · ' . h(gateway_display_name((string)$s['gateway']))) . '</span></td>';
            echo '<td class="py-2 text-right font-bold tabular-nums">' . h(money((float)$s['amount'], (string)$s['currency'])) . '</td>';
            echo '<td class="py-2 text-right text-xs text-rose-600 tabular-nums">' . ((float)$s['fee_usd'] > 0 ? '&minus; ' . $m($s['fee_usd']) : '<span class="text-slate-400">&mdash;</span>') . '</td>';
            echo '<td class="py-2 pl-4">' . pr_status_badge($s) . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
    echo '</div>';
}

function pr_sale_href(array $s): string {
    return $s['src'] === 'direct' ? '/admin/company/' . (int)$s['company_id'] . '/direct' : '/admin/company/' . (int)$s['company_id'] . '/txn/' . rawurlencode((string)$s['uid']);
}

function pr_export(string $code, array $rows): void {
    if (function_exists('header_remove')) { header_remove('Content-Encoding'); }
    header('Content-Type: text/csv; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Content-Disposition: attachment; filename="prefix-' . slugify($code) . '-' . gmdate('Ymd-His') . '.csv"');
    $out = fopen('php://output', 'w');
    $n2 = fn($v) => number_format((float)$v, 2, '.', '');
    fputcsv($out, ['Date (UTC)', 'Prefix', 'Company', 'Customer', 'Email', 'Source', 'Gateway', 'Amount', 'Currency', 'Amount USD', 'Fee USD', 'Refund USD', 'Chargeback USD', 'Net sale USD', 'Status', 'Transaction ID']);
    foreach ($rows as $s) {
        $net = (float)$s['usd'] - (float)$s['fee_usd'] - (float)$s['refund_usd'] - (float)$s['cb_usd'];
        fputcsv($out, [(string)$s['at'], $code, $s['company_name'], $s['name'], $s['email'], $s['src'] === 'direct' ? 'Outside portal (PayPal direct)' : 'Portal', gateway_display_name((string)$s['gateway']),
            $n2($s['amount']), $s['currency'], $n2($s['usd']), $n2($s['fee_usd']), $n2($s['refund_usd']), $n2($s['cb_usd']), $n2($net), (float)$s['cb_usd'] > 0 ? 'chargeback' : $s['status'], $s['txn_id']]);
    }
    fclose($out); exit;
}

/* Small "Totals by prefix" strip for All Customers (all time, all companies). */
function pr_totals_strip(): string {
    $pfx = pr_prefixes();
    if (!$pfx) return '';
    $agg = [];
    foreach (pr_sales('', '') as $s) { $pid = (int)$s['pid']; if ($pid > 0 && isset($pfx[$pid])) { $agg[$pid] = ($agg[$pid] ?? 0) + (float)$s['usd']; } }
    arsort($agg);
    $o = '<div class="bg-white rounded-2xl border border-slate-100 shadow-sm px-4 py-3 mb-4 flex flex-wrap items-center gap-2" data-testid="ac-prefix-totals"><span class="text-sm font-bold text-slate-700 mr-1">&#127991;&#65039; Totals by prefix</span><span class="text-[11px] text-slate-500 mr-2">All time · all companies</span>';
    foreach ($agg as $pid => $v) $o .= '<a href="/admin/prefix-report?prefix=' . $pid . '&amp;range=all" data-testid="ac-prefix-total-' . $pid . '" class="inline-flex items-center gap-1.5 rounded-full bg-brand-50 ring-1 ring-brand-200 px-2.5 py-1 text-xs hover:bg-brand-100"><b class="text-brand-700">' . h($pfx[$pid]['code']) . '</b><span class="font-semibold text-slate-700">' . h(money($v)) . '</span></a>';
    if (!$agg) $o .= '<span class="text-xs text-slate-500">No tagged sales yet.</span>';
    return $o . '<a href="/admin/prefix-report" class="ml-auto text-xs font-bold text-brand-600 hover:underline" data-testid="ac-prefix-report-link">Prefix report &rarr;</a></div>';
}
