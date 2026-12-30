<?php
/**
 * Issue #43: attachment pages must not 301 to an unpublished parent.
 *
 * GOAL: AttachmentRedirects::targetFor() uses the parent's permalink only when the parent
 *       is published; for a draft / private / trash / pending / future / missing parent it
 *       falls back to the attachment's file URL. Published parent and orphan keep working.
 *
 * Self-contained shims (no bootstrap): get_permalink() returns a non-empty URL for any ID,
 * exactly the case the issue describes.
 *
 * @package ErfanSanat\Theme\Tests
 */

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

define('ABSPATH', sys_get_temp_dir() . '/');

class WP_Post { public int $ID = 0; public int $post_parent = 0; }

$GLOBALS['__i43_status'] = [];
function add_action(...$a): void {}
function get_permalink($id) { return 'https://erfansanat.test/?p=' . (int) $id; }
function get_post_status($id = null) { return $GLOBALS['__i43_status'][(int) $id] ?? false; }
function wp_get_attachment_url(int $id) { return 'https://erfansanat.test/wp-content/uploads/file-' . $id . '.jpg'; }

require_once dirname(__DIR__) . '/inc/SEO/AttachmentRedirects.php';

use ErfanSanat\Theme\SEO\AttachmentRedirects;

$passed = 0;
$failed = 0;
function i43_check(bool $ok, string $label, string $detail = ''): void {
    global $passed, $failed;
    $ok ? $passed++ : $failed++;
    echo ($ok ? ' [PASS] ' : ' [FAIL] ') . $label . (!$ok && $detail !== '' ? " — {$detail}" : '') . "\n";
}
function i43_att(int $id, int $parent): WP_Post { $p = new WP_Post(); $p->ID = $id; $p->post_parent = $parent; return $p; }

echo "=== Issue #43: attachment redirect only to a published parent ===\n\n";

$file = static fn(int $id): string => wp_get_attachment_url($id);

$GLOBALS['__i43_status'] = [5 => 'publish'];
$t = AttachmentRedirects::targetFor(i43_att(10, 5));
i43_check($t === get_permalink(5), 'published parent → parent permalink', $t);

foreach (['draft', 'private', 'trash', 'pending', 'future'] as $i => $status) {
    $parent = 20 + $i;
    $GLOBALS['__i43_status'] = [$parent => $status];
    $t = AttachmentRedirects::targetFor(i43_att(30 + $i, $parent));
    i43_check($t === $file(30 + $i), "{$status} parent → attachment file URL (not the parent)", $t);
}

$GLOBALS['__i43_status'] = [];
$t = AttachmentRedirects::targetFor(i43_att(40, 99));
i43_check($t === $file(40), 'missing/deleted parent → attachment file URL', $t);

$t = AttachmentRedirects::targetFor(i43_att(41, 0));
i43_check($t === $file(41), 'orphan attachment → attachment file URL (unchanged)', $t);

echo "\nResult: {$passed} passed, {$failed} failed\n";
exit($failed > 0 ? 1 : 0);
