<?php
declare(strict_types=1);

/* Phone numbers in one standard format everywhere: each country's own style, e.g.
 * +1 (614) 499-1477 (US / Canada), +44 20 7946 0958 (UK), +91 98765 43210 (India).
 * Uses Google's libphonenumber (lib/libphonenumber, Apache-2.0). */

use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberUtil;

spl_autoload_register(function (string $c): void {
    if (strncmp($c, 'libphonenumber\\', 15) !== 0) return;
    $f = __DIR__ . '/libphonenumber/' . str_replace('\\', '/', substr($c, 15)) . '.php';
    if (is_file($f)) require $f;
});

/* ISO code for a checkout country name ("United States") or code ("us"); US when unknown. */
function phone_region(string $country): string {
    $country = trim($country);
    if (preg_match('/^[A-Za-z]{2}$/', $country)) return strtoupper($country);
    return country_iso_map()[$country] ?? 'US';
}

/* The standard format of a phone number, or the text unchanged when it is not a phone number. */
function phone_format(?string $raw, string $country = ''): string {
    $raw = trim((string)$raw);
    $digits = preg_replace('/\D+/', '', $raw);
    if (strlen($digits) < 6 || strlen($digits) > 17) return $raw;
    $intl = $raw[0] === '+' || str_starts_with($digits, '00') && !str_starts_with($raw, '(');
    $util = PhoneNumberUtil::getInstance();
    try {
        $n = $util->parse($intl ? '+' . preg_replace('/^00/', '', $digits) : $raw, $intl ? null : phone_region($country));
        if (!$util->isValidNumber($n)) return $raw;
    } catch (NumberParseException $e) {
        return $raw;
    }
    return (int)$n->getCountryCode() === 1
        ? '+1 ' . $util->format($n, PhoneNumberFormat::NATIONAL)
        : $util->format($n, PhoneNumberFormat::INTERNATIONAL);
}

/* Digits of the number without the country code (what PayPal's national_number expects). */
function phone_national_digits(?string $raw, string $country = ''): string {
    $f = (string)preg_replace('/\s*ext\..*$/', '', phone_format($raw, $country));
    return (string)preg_replace('/\D+/', '', preg_match('/^\+\d{1,3} (.+)$/', $f, $m) ? $m[1] : $f);
}

/* One-time rewrite of saved customer phone numbers into the standard format. The original
 * values are kept in data/phone-format-backup-*.json, so nothing is lost. */
function phone_fmt_migrate(): void {
    if (global_get('phone_fmt_v1', '') === 'done') return;
    $lock = @fopen(DATA_DIR . '/.phone-fmt.lock', 'c');
    if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) return;
    try {
        if (global_get('phone_fmt_v1', '') === 'done') return;
        $backup = [];
        db()->beginTransaction();
        $updO = db()->prepare('UPDATE orders SET customer_phone=?, billing_json=? WHERE id=?');
        foreach (db()->query("SELECT id, customer_phone, billing_json FROM orders WHERE COALESCE(customer_phone,'')<>'' OR billing_json LIKE '%phone%'")->fetchAll() as $o) {
            $b = json_decode((string)$o['billing_json'], true);
            $b = is_array($b) ? $b : null;
            $country = (string)($b['country'] ?? '');
            $ph = (string)($o['customer_phone'] ?? '');
            $newPh = $ph !== '' ? phone_format($ph, $country) : $ph;
            $bj = (string)$o['billing_json'];
            if ($b !== null && isset($b['phone']) && is_string($b['phone']) && ($np = phone_format($b['phone'], $country)) !== $b['phone']) {
                $b['phone'] = $np;
                $bj = json_encode($b);
            }
            if ($newPh === $ph && $bj === (string)$o['billing_json']) continue;
            $backup[] = ['table' => 'orders', 'id' => (int)$o['id'], 'customer_phone' => $o['customer_phone'], 'billing_json' => $o['billing_json']];
            $updO->execute([$newPh === '' ? $o['customer_phone'] : $newPh, $bj, (int)$o['id']]);
        }
        $updD = db()->prepare('UPDATE pp_direct SET phone=? WHERE id=?');
        foreach (db()->query("SELECT id, phone FROM pp_direct WHERE COALESCE(phone,'')<>''")->fetchAll() as $d) {
            if (($np = phone_format((string)$d['phone'])) === (string)$d['phone']) continue;
            $backup[] = ['table' => 'pp_direct', 'id' => (int)$d['id'], 'phone' => $d['phone']];
            $updD->execute([$np, (int)$d['id']]);
        }
        if ($backup && file_put_contents(DATA_DIR . '/phone-format-backup-' . gmdate('Ymd-His') . '.json', json_encode($backup, JSON_PRETTY_PRINT)) === false) throw new \RuntimeException('could not write the phone backup file');
        db()->commit();
        global_set('phone_fmt_v1', 'done');
        if ($backup) error_log('[farepay phone] ' . count($backup) . ' saved phone numbers put into the standard format (originals in data/phone-format-backup-*.json)');
    } catch (\Throwable $e) {
        if (db()->inTransaction()) db()->rollBack();
        error_log('[farepay phone] ' . $e->getMessage());
    } finally {
        flock($lock, LOCK_UN); fclose($lock);
    }
}

/* Customer contact lines used by every list: e-mail, then phone, each on its own line. */
function cust_lines_html(?string $email, ?string $phone, string $emailTid, string $phoneTid, bool $masked = false): string {
    $email = trim((string)$email); $phone = trim((string)$phone);
    $ph = $phone === '' ? '-' : ($masked ? mask_phone($phone) : phone_format($phone));
    return '<div class="pl-cust-line truncate" title="' . h($email) . '" data-testid="' . $emailTid . '">' . h($email !== '' ? $email : '-') . '</div>'
        . '<div class="pl-cust-line tabular-nums whitespace-nowrap" data-testid="' . $phoneTid . '">' . h($ph) . '</div>';
}
