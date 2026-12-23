<?php
// Self-check for Checklist Kebersihan Ruangan X-Ray logic (no DB required)
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
if (!class_exists('CI_Model')) {
    class CI_Model {}
}
if (!class_exists('CI_Controller')) {
    class CI_Controller {}
}

require_once __DIR__ . '/../application/models/Md_checklist_xray.php';
require_once __DIR__ . '/../application/controllers/Checklist_xray.php';

$defaults = Md_checklist_xray::defaultItems();
assert(count($defaults) === 10, 'Expected 10 default checklist items');

// 1. Valid submission: 8 ya, 2 tidak
$statuses = [];
$kets = [];
for ($i = 1; $i <= 10; $i++) {
    $statuses[$i] = ($i <= 8) ? 'ya' : 'tidak';
    $kets[$i] = ($i === 9) ? '  Perlu dirapikan  ' : '';
}
$res = Md_checklist_xray::normalizeItems($statuses, $kets);
assert($res['error'] === null, 'Expected no validation error');
assert($res['total_ya'] === 8, 'Expected 8 ya');
assert($res['total_tidak'] === 2, 'Expected 2 tidak');
assert(count($res['items']) === 10, 'Expected 10 normalized items');
assert($res['items'][8]['keterangan'] === 'Perlu dirapikan', 'Expected trimmed keterangan on item 9');

// 2. Missing item status must fail
unset($statuses[5]);
$bad = Md_checklist_xray::normalizeItems($statuses, $kets);
assert($bad['error'] !== null && strpos($bad['error'], '5') !== false, 'Expected error mentioning item 5');

// 3. Invalid status value must fail
$statuses[5] = 'mungkin';
$bad2 = Md_checklist_xray::normalizeItems($statuses, $kets);
assert($bad2['error'] !== null, 'Expected error for invalid status');

// 4. Indonesian date formatting
assert(Checklist_xray::formatBulanTahunIndo('2026-12-23') === 'Desember 2026', 'Expected Desember 2026');
assert(Checklist_xray::formatTanggalIndo('2026-12-23') === 'Rabu, 23 Desember 2026', 'Expected Rabu, 23 Desember 2026');

echo "OK: checklist_xray self-check passed\n";
