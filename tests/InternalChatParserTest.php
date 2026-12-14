<?php
// Self-check for Md_internal_chat helpers: parseGdriveUrl, buildLinkGroups, mergeUsersByLinks, canModifyMessage
define('BASEPATH', __DIR__);

class CI_Model
{
    public function __construct() {}
}

require_once __DIR__ . '/../application/models/Md_internal_chat.php';

class TestableInternalChatModel extends Md_internal_chat
{
    public function __construct() {}
}

$m = new TestableInternalChatModel();

// 1. GDrive URL Parser
$cases = [
    ['https://drive.google.com/file/d/1AbC_dEf-123456/view?usp=sharing', 'file', '1AbC_dEf-123456'],
    ['https://drive.google.com/open?id=9XyZ_0001', 'file', '9XyZ_0001'],
    ['https://drive.google.com/drive/u/0/folders/1FolderIdXYZ', 'folder', '1FolderIdXYZ'],
    ['https://docs.google.com/document/d/1DocIdABC/edit', 'doc', '1DocIdABC'],
    ['https://docs.google.com/spreadsheets/d/1SheetIdABC/edit#gid=0', 'sheet', '1SheetIdABC'],
    ['https://docs.google.com/presentation/d/1SlideIdABC/edit', 'slide', '1SlideIdABC'],
];
foreach ($cases as [$url, $expectedKind, $expectedId]) {
    $res = $m->parseGdriveUrl($url);
    assert(is_array($res), "Expected array for $url");
    assert($res['kind'] === $expectedKind, "Kind mismatch for $url");
    assert($res['file_id'] === $expectedId, "ID mismatch for $url");
}
foreach (['javascript:alert(1)', 'https://evil.com/file/d/123', 'https://drive.google.com.evil.com/file/d/123', 'ftp://drive.google.com/file/d/123', ''] as $url) {
    assert($m->parseGdriveUrl($url) === null, "Expected null for invalid URL: $url");
}

// 2. Account Linking & Merging (Akun Jabatan <-> Akun Pribadi)
$linkMap = $m->buildLinkGroups([
    (object) ['jabatan_pengguna_id' => 58, 'pribadi_pengguna_id' => 771],
]);
assert($linkMap['to_canonical'][58] === 771, 'GA 58 should map to 771');
assert($linkMap['to_canonical'][771] === 771, 'Novem 771 should map to 771');
assert($linkMap['groups'][771] === [771, 58], 'Group 771 should contain [771, 58]');

$merged = $m->mergeUsersByLinks([
    (object) ['pengguna_id' => 58, 'nama' => 'GA', 'jabatan' => 'General Affair', 'nama_divisi' => 'GA'],
    (object) ['pengguna_id' => 771, 'nama' => 'Novemby Ardiansyah Putra', 'jabatan' => 'Staff GA', 'nama_divisi' => 'GA'],
    (object) ['pengguna_id' => 10, 'nama' => 'Budi', 'jabatan' => 'Teknisi', 'nama_divisi' => 'Teknisi'],
], $linkMap);
assert(count($merged) === 2, 'Expected 2 unified users');
assert($merged[0]->pengguna_id === 771, 'Unified ID should be canonical 771');
assert($merged[0]->nama === 'Novemby Ardiansyah Putra (GA)', 'Unified name mismatch: ' . $merged[0]->nama);
assert(in_array(58, $merged[0]->linked_ids, true) && in_array(771, $merged[0]->linked_ids, true), 'Both IDs must be tracked');

// 3. Edit / Delete 1-hour limit + Linked Account ownership
$baseTs = strtotime('2026-12-14 10:00:00');
$msg = (object) ['sender_id' => 58, 'is_system' => 0, 'is_deleted' => 0, 'created_at' => '2026-12-14 10:00:00'];
assert($m->canModifyMessage($msg, [771, 58], $baseTs + 1800)['ok'] === true, 'Linked account within 30m should be allowed');
assert($m->canModifyMessage($msg, [771, 58], $baseTs + 3600)['ok'] === true, 'Exactly 1 hour should be allowed');
assert($m->canModifyMessage($msg, [771, 58], $baseTs + 3601)['ok'] === false, 'Over 1 hour must be rejected');
assert($m->canModifyMessage($msg, [99], $baseTs + 60)['ok'] === false, 'Other user must be rejected');
$deletedMsg = (object) ['sender_id' => 58, 'is_system' => 0, 'is_deleted' => 1, 'created_at' => '2026-12-14 10:00:00'];
assert($m->canModifyMessage($deletedMsg, [58], $baseTs + 60)['ok'] === false, 'Deleted message must be rejected');

// 4. Ephemeral 24h image expiration helper
assert($m->isImageExpired('2026-12-15 10:00:00', $baseTs + 86399) === false, 'Before 24h must not be expired');
assert($m->isImageExpired('2026-12-15 10:00:00', $baseTs + 86400) === true, 'At 24h must be expired');
assert($m->isImageExpired('2026-12-15 10:00:00', $baseTs + 90000) === true, 'After 24h must be expired');
assert($m->isImageExpired(null, $baseTs) === false, 'Null expiry must return false');

echo "ALL INTERNAL CHAT SELF-CHECKS PASSED (GDrive + Account Links + 1h Edit/Delete + 24h Photo Expiry)\n";
