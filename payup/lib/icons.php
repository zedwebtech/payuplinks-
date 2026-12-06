<?php
declare(strict_types=1);
/* Line icons (24px grid, stroke = currentColor). Pages get one hidden sprite; the panel's
 * emoji entities (&#128276; ...) are swapped for these icons when a page is sent. */

const PL_ICONS = [
    'bell' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
    'bell-off' => '<path d="M8.7 3A6 6 0 0 1 18 8a21.3 21.3 0 0 0 .6 5"/><path d="M17 17H3s3-2 3-9a4.67 4.67 0 0 1 .3-1.7"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/><path d="m2 2 20 20"/>',
    'alert' => '<path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
    'mail' => '<rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/>',
    'lock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    'unlock' => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 9.9-1"/>',
    'shield' => '<path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"/><path d="m9 12 2 2 4-4"/>',
    'card' => '<rect width="20" height="14" x="2" y="5" rx="2"/><path d="M2 10h20"/>',
    'hourglass' => '<path d="M5 22h14"/><path d="M5 2h14"/><path d="M17 22v-4.17a2 2 0 0 0-.59-1.42L12 12l-4.41 4.41A2 2 0 0 0 7 17.83V22"/><path d="M7 2v4.17a2 2 0 0 0 .59 1.42L12 12l4.41-4.41A2 2 0 0 0 17 6.17V2"/>',
    'sparkles' => '<path d="M9.94 15.5A2 2 0 0 0 8.5 14.06l-6.14-1.58a.5.5 0 0 1 0-.96L8.5 9.94A2 2 0 0 0 9.94 8.5l1.58-6.14a.5.5 0 0 1 .96 0l1.58 6.14a2 2 0 0 0 1.44 1.44l6.14 1.58a.5.5 0 0 1 0 .96l-6.14 1.58a2 2 0 0 0-1.44 1.44l-1.58 6.14a.5.5 0 0 1-.96 0z"/><path d="M20 3v4"/><path d="M22 5h-4"/>',
    'trash' => '<path d="M3 6h18"/><path d="M19 6v14c0 1-1 2-2 2H7c-1 0-2-1-2-2V6"/><path d="M8 6V4c0-1 1-2 2-2h4c1 0 2 1 2 2v2"/>',
    'link' => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
    'send' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
    'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/>',
    'trending-up' => '<path d="M22 7 13.5 15.5 8.5 10.5 2 17"/><path d="M16 7h6v6"/>',
    'eye' => '<path d="M2.06 12.35a1 1 0 0 1 0-.7 10.75 10.75 0 0 1 19.88 0 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-19.88 0"/><circle cx="12" cy="12" r="3"/>',
    'eye-off' => '<path d="M10.73 5.08a10.74 10.74 0 0 1 11.2 6.57 1 1 0 0 1 0 .7 10.75 10.75 0 0 1-1.44 2.49"/><path d="M14.08 14.16a3 3 0 0 1-4.24-4.24"/><path d="M17.48 17.5a10.75 10.75 0 0 1-15.42-5.15 1 1 0 0 1 0-.7 10.75 10.75 0 0 1 4.45-5.14"/><path d="m2 2 20 20"/>',
    'bank' => '<path d="M3 22h18"/><path d="M6 18v-7"/><path d="M10 18v-7"/><path d="M14 18v-7"/><path d="M18 18v-7"/><path d="M12 2 20 7H4z"/>',
    'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>',
    'calendar' => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/>',
    'wallet' => '<path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/>',
    'ban' => '<circle cx="12" cy="12" r="10"/><path d="m4.9 4.9 14.2 14.2"/>',
    'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
    'signal' => '<path d="M4.9 19.1C1 15.2 1 8.8 4.9 4.9"/><path d="M7.8 16.2c-2.3-2.3-2.3-6.1 0-8.5"/><circle cx="12" cy="12" r="2"/><path d="M16.2 7.8c2.3 2.3 2.3 6.1 0 8.5"/><path d="M19.1 4.9C23 8.8 23 15.1 19.1 19"/>',
    'clipboard' => '<rect width="8" height="4" x="8" y="2" rx="1"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>',
    'chart' => '<path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/>',
    'save' => '<path d="M15.2 3a2 2 0 0 1 1.4.6l3.8 3.8a2 2 0 0 1 .6 1.4V19a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2z"/><path d="M17 21v-7a1 1 0 0 0-1-1H8a1 1 0 0 0-1 1v7"/><path d="M7 3v4a1 1 0 0 0 1 1h7"/>',
    'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
    'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    'tag' => '<path d="M12.59 2.59A2 2 0 0 0 11.17 2H4a2 2 0 0 0-2 2v7.17a2 2 0 0 0 .59 1.42l8.7 8.7a2.43 2.43 0 0 0 3.42 0l6.58-6.58a2.43 2.43 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r="1"/>',
    'x-circle' => '<circle cx="12" cy="12" r="10"/><path d="m15 9-6 6"/><path d="m9 9 6 6"/>',
    'pencil' => '<path d="M21.17 6.81a1 1 0 0 0-3.99-3.99L3.84 16.17a2 2 0 0 0-.5.83l-1.32 4.35a.5.5 0 0 0 .62.62l4.35-1.32a2 2 0 0 0 .83-.5z"/><path d="m15 5 4 4"/>',
    'phone' => '<path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/>',
    'power' => '<path d="M12 2v10"/><path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>',
    'eraser' => '<path d="m7 21-4.3-4.3c-1-1-1-2.5 0-3.4l9.6-9.6c1-1 2.5-1 3.4 0l5.6 5.6c1 1 1 2.5 0 3.4L13 21"/><path d="M22 21H7"/><path d="m5 11 9 9"/>',
    'monitor' => '<rect width="20" height="14" x="2" y="3" rx="2"/><path d="M8 21h8"/><path d="M12 17v4"/>',
    'dot' => '<circle cx="12" cy="12" r="5" fill="currentColor" stroke="none"/>',
    'key' => '<path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4"/><path d="m21 2-9.6 9.6"/><circle cx="7.5" cy="15.5" r="5.5"/>',
    'refresh' => '<path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/><path d="M21 3v5h-5"/><path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/><path d="M8 16H3v5"/>',
    'paperclip' => '<path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"/>',
    'banknote' => '<rect width="20" height="12" x="2" y="6" rx="2"/><circle cx="12" cy="12" r="2"/><path d="M6 12h.01M18 12h.01"/>',
    'message' => '<path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>',
    'building' => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4"/><path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
    'globe' => '<circle cx="12" cy="12" r="10"/><path d="M12 2a14.5 14.5 0 0 0 0 20 14.5 14.5 0 0 0 0-20"/><path d="M2 12h20"/>',
    'pen' => '<path d="M12 20h9"/><path d="M16.38 3.62a1 1 0 0 1 3 3L7.37 18.64a2 2 0 0 1-.86.5l-2.87.84a.5.5 0 0 1-.62-.62l.84-2.87a2 2 0 0 1 .5-.86z"/>',
    'scissors' => '<circle cx="6" cy="6" r="3"/><path d="M8.12 8.12 12 12"/><path d="M20 4 8.12 15.88"/><circle cx="6" cy="18" r="3"/><path d="M14.8 14.8 20 20"/>',
    'zap' => '<path d="M4 14a1 1 0 0 1-.78-1.63l9.9-10.2a.5.5 0 0 1 .86.46l-1.92 6.02A1 1 0 0 0 13 10h7a1 1 0 0 1 .78 1.63l-9.9 10.2a.5.5 0 0 1-.86-.46l1.92-6.02A1 1 0 0 0 11 14z"/>',
    'settings' => '<path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/><circle cx="12" cy="12" r="3"/>',
    'scale' => '<path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/><path d="M7 21h10"/><path d="M12 3v18"/><path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>',
    'car' => '<path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2"/><circle cx="7" cy="17" r="2"/><path d="M9 17h6"/><circle cx="17" cy="17" r="2"/>',
    'rocket' => '<path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09z"/><path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2z"/><path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/><path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>',
    'frown' => '<circle cx="12" cy="12" r="10"/><path d="M16 16s-1.5-2-4-2-4 2-4 2"/><path d="M9 9h.01M15 9h.01"/>',
    'clock' => '<circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>',
    'plug' => '<path d="M12 22v-5"/><path d="M9 8V2"/><path d="M15 8V2"/><path d="M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
    'pin' => '<path d="M20 10c0 4.99-5.54 10.19-7.4 11.8a1 1 0 0 1-1.2 0C9.54 20.19 4 14.99 4 10a8 8 0 0 1 16 0"/><circle cx="12" cy="10" r="3"/>',
    'file' => '<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/><path d="M16 13H8"/><path d="M16 17H8"/><path d="M10 9H8"/>',
    'briefcase' => '<path d="M16 20V4a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/><rect width="20" height="14" x="2" y="6" rx="2"/>',
    'receipt' => '<path d="M4 2v20l2-1 2 1 2-1 2 1 2-1 2 1 2-1 2 1V2l-2 1-2-1-2 1-2-1-2 1-2-1-2 1Z"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><path d="M12 17.5v-11"/>',
    'star' => '<path d="M12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26z"/>',
    'arrow-down' => '<path d="M12 5v14"/><path d="m19 12-7 7-7-7"/>',
    'arrow-up' => '<path d="m5 12 7-7 7 7"/><path d="M12 19V5"/>',
    'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4"/><path d="M12 8h.01"/>',
    'megaphone' => '<path d="m3 11 18-5v12L3 14v-3z"/><path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>',
    'coins' => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18"/><path d="M7 6h1v4"/><path d="m16.71 13.88.7.71-2.82 2.82"/>',
    'grid' => '<rect width="7" height="9" x="3" y="3" rx="1"/><rect width="7" height="5" x="14" y="3" rx="1"/><rect width="7" height="9" x="14" y="12" rx="1"/><rect width="7" height="5" x="3" y="16" rx="1"/>',
    'hash' => '<path d="M4 9h16"/><path d="M4 15h16"/><path d="M10 3 8 21"/><path d="M16 3l-2 18"/>',
    'activity' => '<path d="M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2"/>',
    'log-out' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/>',
];

/* Emoji entity (decimal code point) => [icon, extra class]. Anything pictographic not listed is dropped. */
const PL_EMOJI_ICONS = [
    9888 => ['alert'], 9993 => ['mail'], 128274 => ['lock'], 128275 => ['unlock'], 128737 => ['shield'], 128276 => ['bell'],
    128277 => ['bell-off'], 128179 => ['card'], 8987 => ['hourglass'], 8986 => ['clock'], 10024 => ['sparkles'], 128465 => ['trash'],
    128279 => ['link'], 128228 => ['send'], 9989 => ['check-circle'], 128200 => ['trending-up'], 128065 => ['eye'], 128064 => ['eye'],
    127974 => ['bank'], 127881 => ['sparkles'], 128236 => ['inbox'], 128235 => ['inbox'], 128197 => ['calendar'], 128198 => ['calendar'],
    128176 => ['wallet'], 9940 => ['ban'], 128683 => ['ban'], 128269 => ['search'], 128270 => ['search'], 128231 => ['mail'], 128140 => ['mail'],
    128225 => ['signal'], 128203 => ['clipboard'], 128202 => ['chart'], 128190 => ['save'], 128100 => ['user'], 128101 => ['users'],
    127991 => ['tag'], 10060 => ['x-circle'], 9998 => ['pencil'], 9999 => ['pencil'], 9742 => ['phone'], 128222 => ['phone'], 128241 => ['phone'],
    9211 => ['power'], 129529 => ['eraser'], 128421 => ['monitor'], 128187 => ['monitor'], 128308 => ['dot', 'text-rose-600'],
    128992 => ['dot', 'text-amber-500'], 128994 => ['dot', 'text-emerald-600'], 128993 => ['dot', 'text-amber-400'],
    128273 => ['key'], 128260 => ['refresh'], 128259 => ['refresh'], 128206 => ['paperclip'], 128181 => ['banknote'], 128184 => ['banknote'],
    128172 => ['message'], 127970 => ['building'], 127760 => ['globe'], 127758 => ['globe'], 9997 => ['pen'], 9986 => ['scissors'], 9889 => ['zap'],
    9881 => ['settings'], 9878 => ['scale'], 128663 => ['car'], 128640 => ['rocket'], 128533 => ['frown'], 128339 => ['clock'], 128336 => ['clock'],
    128268 => ['plug'], 128205 => ['pin'], 128196 => ['file'], 128195 => ['file'], 128209 => ['file'], 128188 => ['briefcase'], 127915 => ['receipt'],
    129534 => ['receipt'], 11088 => ['star'], 11015 => ['arrow-down'], 11014 => ['arrow-up'], 9432 => ['info'], 8505 => ['info'],
    128227 => ['megaphone'], 8962 => ['pin'], 128226 => ['megaphone'], 129689 => ['coins'], 127359 => ['wallet'], 129302 => ['sparkles'], 129504 => ['sparkles'],
];

function pl_icon(string $name, string $cls = ''): string {
    return '<svg class="pl-i' . ($cls !== '' ? ' ' . $cls : '') . '" aria-hidden="true"><use href="#pi-' . $name . '"/></svg>';
}

function pl_icon_sprite(): string {
    static $s = null;
    if ($s !== null) return $s;
    $s = '<svg xmlns="http://www.w3.org/2000/svg" style="position:absolute;width:0;height:0;overflow:hidden" aria-hidden="true" focusable="false"><defs>';
    foreach (PL_ICONS as $n => $p) $s .= '<symbol id="pi-' . $n . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">' . $p . '</symbol>';
    return $s .= '</defs></svg>';
}

/* Standalone SVG of one icon (CSS masks, data URIs). */
function pl_icon_svg(string $name, string $stroke = '#000'): string {
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="' . $stroke . '" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">'
        . str_replace('currentColor', $stroke, PL_ICONS[$name] ?? '') . '</svg>';
}

function pl_emoji_swap(string $text, bool $strip): string {
    return (string)preg_replace_callback('/&#(x[0-9a-fA-F]+|\d+);(?:&#65039;|&#xFE0F;)?/', static function (array $m) use ($strip): string {
        $cp = $m[1][0] === 'x' ? (int)hexdec(substr($m[1], 1)) : (int)$m[1];
        if ($cp === 65039) return '';
        $pict = ($cp >= 0x1F000 && $cp <= 0x1FAFF) || ($cp >= 0x2600 && $cp <= 0x27BF && !in_array($cp, [0x2713, 0x2717, 0x2715, 0x2605, 0x2606], true))
            || ($cp >= 0x2B00 && $cp <= 0x2BFF) || in_array($cp, [0x231A, 0x231B, 0x23F0, 0x23F3, 0x23FB, 0x2139, 0x24D8], true);
        if (!isset(PL_EMOJI_ICONS[$cp])) return $pict ? '' : $m[0];
        if ($strip) return '';
        [$n, $c] = PL_EMOJI_ICONS[$cp] + [1 => ''];
        return pl_icon($n, $c);
    }, $text);
}

/* Swap emoji entities in page text for line icons; scripts, styles, form fields and attributes are left alone. */
function pl_icon_html(string $html, int $phase = 0): string {
    if (strpos($html, '&#') === false) return $html;
    $keep = [];
    $html = (string)preg_replace_callback('#<(script|style|textarea)\b[^>]*>.*?</\1\s*>#is', static function (array $m) use (&$keep): string {
        $keep[] = $m[0]; return "\x01" . (count($keep) - 1) . "\x01";
    }, $html);
    $html = (string)preg_replace_callback('#(<(option|title)\b[^>]*>)(.*?)(</\2\s*>)#is', static fn(array $m): string => $m[1] . pl_emoji_swap($m[3], true) . $m[4], $html);
    $parts = preg_split('/(<[^>]*>)/', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
    foreach ($parts as $i => $p) if ($p !== '' && $p[0] !== '<' && strpos($p, '&#') !== false) $parts[$i] = pl_emoji_swap($p, false);
    $html = implode('', $parts);
    return $keep ? (string)preg_replace_callback("/\x01(\d+)\x01/", static fn(array $m): string => $keep[(int)$m[1]], $html) : $html;
}

/* Send the buffered page now (with its length) so the browser finishes loading before any after-response work runs. */
function pl_page_send(): void {
    if (empty($GLOBALS['pl_page_ob']) || ob_get_level() < 1) return;
    $GLOBALS['pl_page_ob'] = false;
    $html = pl_icon_html((string)ob_get_clean());
    $html = (string)preg_replace('/<body\b[^>]*>/', '$0' . pl_icon_sprite(), $html, 1);
    $plain = !ini_get('zlib.output_compression') && !array_diff(ob_list_handlers(), ['default output handler']);
    // Pages are ~200 KB of HTML; gzip makes them ~30 KB, so they arrive much faster on any connection.
    if ($plain && !headers_sent() && strlen($html) > 2048 && function_exists('gzencode') && stripos((string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? ''), 'gzip') !== false
        && !array_filter(headers_list(), fn($h) => stripos($h, 'content-encoding') === 0)) {
        $gz = gzencode($html, 5);
        if ($gz !== false) { header('Content-Encoding: gzip'); header('Vary: Accept-Encoding', false); $html = $gz; }
    }
    if ($plain && !headers_sent()) header('Content-Length: ' . strlen($html));
    echo $html;
    if ($plain) { while (ob_get_level() > 0 && @ob_end_flush()); @flush(); }
    if (session_status() === PHP_SESSION_ACTIVE) @session_write_close();
}

/* Colour families: [icon, tint background, ring, text (light mode), icon (dark mode)]. */
const PL_TONES = [
    'indigo' => ['#4f46e5', '#eef2ff', '#c7d2fe', '#3730a3', '#a5b4fc'], 'blue' => ['#2563eb', '#eff6ff', '#bfdbfe', '#1d4ed8', '#93c5fd'],
    'sky' => ['#0284c7', '#f0f9ff', '#bae6fd', '#075985', '#7dd3fc'], 'cyan' => ['#0891b2', '#ecfeff', '#a5f3fc', '#155e75', '#67e8f9'],
    'teal' => ['#0d9488', '#f0fdfa', '#99f6e4', '#115e59', '#5eead4'], 'emerald' => ['#059669', '#ecfdf5', '#a7f3d0', '#065f46', '#6ee7b7'],
    'amber' => ['#d97706', '#fffbeb', '#fde68a', '#92400e', '#fcd34d'], 'orange' => ['#ea580c', '#fff7ed', '#fed7aa', '#9a3412', '#fdba74'],
    'rose' => ['#e11d48', '#fff1f2', '#fecdd3', '#9f1239', '#fda4af'], 'pink' => ['#db2777', '#fdf2f8', '#fbcfe8', '#9d174d', '#f9a8d4'],
    'violet' => ['#7c3aed', '#f5f3ff', '#ddd6fe', '#5b21b6', '#c4b5fd'], 'fuchsia' => ['#c026d3', '#fdf4ff', '#f5d0fe', '#86198f', '#f0abfc'],
    'slate' => ['#475569', '#f8fafc', '#cbd5e1', '#334155', '#cbd5e1'],
];
/* Which colour family an icon badge gets. */
function pl_icon_tone(string $icon): string {
    return ['sparkles' => 'indigo', 'search' => 'indigo', 'link' => 'indigo', 'rocket' => 'indigo', 'shield' => 'rose', 'alert' => 'rose', 'ban' => 'rose', 'x-circle' => 'rose', 'frown' => 'rose', 'pin' => 'rose',
        'mail' => 'amber', 'inbox' => 'amber', 'coins' => 'amber', 'bell' => 'amber', 'key' => 'amber', 'star' => 'amber', 'zap' => 'amber', 'users' => 'emerald', 'user' => 'emerald', 'phone' => 'emerald',
        'check-circle' => 'emerald', 'trending-up' => 'emerald', 'building' => 'sky', 'briefcase' => 'sky', 'message' => 'sky', 'info' => 'sky', 'eye' => 'sky', 'receipt' => 'blue', 'card' => 'blue', 'grid' => 'blue',
        'wallet' => 'teal', 'banknote' => 'teal', 'bank' => 'teal', 'globe' => 'teal', 'chart' => 'violet', 'clipboard' => 'violet', 'hash' => 'violet', 'scale' => 'violet', 'calendar' => 'orange', 'clock' => 'orange',
        'hourglass' => 'orange', 'activity' => 'orange', 'send' => 'cyan', 'refresh' => 'cyan', 'megaphone' => 'pink', 'tag' => 'pink', 'plug' => 'fuchsia', 'file' => 'slate', 'lock' => 'slate', 'settings' => 'slate',
        'paperclip' => 'slate', 'eye-off' => 'slate'][$icon] ?? '';
}
function pl_rgba(string $hex, float $a): string {
    [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . $a . ')';
}

/* Colourful line icons on soft tinted tiles for the navigation tabs (light + dark mode). */
function pl_icons_css(): string {
    static $css = null;
    if ($css !== null) return $css;
    $map = [
        'grid' => ['[data-testid$=tab-dashboard]', 'blue'],
        'users' => ['[data-testid$=tab-all-customers],a[data-testid=company-tab-customers],a[data-testid=staff-tab-customers]', 'emerald'],
        'wallet' => ['[data-testid$=tab-all-finance],a[data-testid=company-tab-finance]', 'teal'],
        'building' => ['[data-testid$=tab-active],a[data-testid=company-tab-overview]', 'sky'],
        'eye-off' => ['[data-testid$=tab-hidden]', 'slate'],
        'hash' => ['[data-testid$=tab-prefix-report]', 'violet'],
        'mail' => ['[data-testid$=tab-all-emails]', 'amber'],
        'inbox' => ['a[data-testid=company-tab-inbox]', 'amber'],
        'shield' => ['[data-testid$=tab-chargebacks],a[data-testid=company-tab-chargebacks]', 'rose'],
        'activity' => ['[data-testid$=tab-updates]', 'orange'],
        'link' => ['a[data-testid=company-tab-links],a[data-testid=staff-tab-links]', 'indigo'],
        'receipt' => ['a[data-testid=company-tab-transactions],a[data-testid=staff-tab-transactions]', 'blue'],
        'send' => ['a[data-testid=company-tab-direct]', 'cyan'],
        'plug' => ['a[data-testid=company-tab-gateway]', 'fuchsia'],
    ];
    $css = '[data-testid=company-view-tabs]>a::before,[data-testid=main-tabs-mobile-grid]>a::before,a[data-testid^=company-tab-]::before,a[data-testid^=staff-tab-]::before{width:24px;height:24px;border-radius:7px;-webkit-mask-image:none;mask-image:none;vertical-align:-7px}';
    foreach ($map as $icon => [$sel, $tone]) {
        [$ic, $bg, $ring, , $icD] = PL_TONES[$tone];
        $on = fn(string $pre) => implode(',', array_map(fn($x) => $pre . $x . '::before', explode(',', $sel)));
        $img = fn(string $col) => 'url("data:image/svg+xml,' . rawurlencode(pl_icon_svg($icon, $col)) . '")';
        $css .= $on('') . '{--pl-tc:' . $ic . ';background:' . $bg . ' ' . $img($ic) . ' center/15px no-repeat;box-shadow:inset 0 0 0 1px ' . $ring . '}';
        $css .= $on('html.dark ') . '{--pl-tc:' . $icD . ';background:' . pl_rgba($icD, .15) . ' ' . $img($icD) . ' center/15px no-repeat;box-shadow:inset 0 0 0 1px ' . pl_rgba($icD, .32) . '}';
    }
    // The open tab: its tile gets a ring in its own colour.
    $css .= 'a.border-brand-500::before,[data-testid=main-tabs-mobile-grid]>a.ring-2::before{box-shadow:inset 0 0 0 1.5px var(--pl-tc)!important}';
    return $css;
}

/* Colour families for icon badges (.pl-mascot), header pills (.pl-pc) and stat cards (.pl-stat). */
function pl_colors_css(): string {
    static $css = null;
    if ($css !== null) return $css;
    $css = '.pl-pc{background:var(--pc-bg);color:var(--pc-t);box-shadow:inset 0 0 0 1px var(--pc-r)}.pl-pc:hover{background:var(--pc-h)}.pl-pc .pl-i{color:var(--pc-i)}'
        . 'html.dark :is(a,button).pl-pc.pl-pc{background:var(--pc-bg);color:var(--pc-t)}html.dark :is(a,button).pl-pc.pl-pc:hover{background:var(--pc-h)}'
        . '.pl-stat{border-top:3px solid var(--pc-i)!important}'
        . 'body .kpi{border-top:3px solid var(--kpi,#1e3a8a)}'
        . 'body .kpi .kpi-ico{background:color-mix(in srgb,var(--kpi,#1e3a8a) 11%,#fff);color:var(--kpi,#1e3a8a);border-color:color-mix(in srgb,var(--kpi,#1e3a8a) 28%,#fff)}'
        . 'html.dark body .kpi.kpi{border-top:3px solid var(--kpi,#9cb3ec)}html.dark body .kpi.kpi .kpi-ico{background:color-mix(in srgb,var(--kpi,#9cb3ec) 16%,#1a2540);color:var(--kpi,#9cb3ec);border-color:color-mix(in srgb,var(--kpi,#9cb3ec) 35%,#1a2540)}';
    foreach (PL_TONES as $t => [$ic, $bg, $ring, $tx, $icD]) {
        $css .= '.pl-t-' . $t . '{--pc-bg:' . $bg . ';--pc-r:' . $ring . ';--pc-t:' . $tx . ';--pc-i:' . $ic . ';--pc-h:color-mix(in srgb,' . $ic . ' 14%,#fff)}'
            . 'html.dark .pl-t-' . $t . '{--pc-bg:' . pl_rgba($icD, .14) . ';--pc-r:' . pl_rgba($icD, .32) . ';--pc-t:' . $icD . ';--pc-i:' . $icD . ';--pc-h:' . pl_rgba($icD, .24) . '}'
            . '.pl-mascot.pl-t-' . $t . ',html.dark .pl-mascot.pl-t-' . $t . '{background:var(--pc-bg);color:var(--pc-i);border-color:var(--pc-r)}'
            . '.pl-mascot-plain.pl-t-' . $t . ',html.dark .pl-mascot-plain.pl-t-' . $t . '{color:var(--pc-i)}';
    }
    return $css;
}
