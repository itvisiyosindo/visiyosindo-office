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

// 2b. Transitive / Chained & Reversed Account Links (misal 58->771 + 100->58 atau 58->771 + 771->58)
$chainMap = $m->buildLinkGroups([
    (object) ['jabatan_pengguna_id' => 58, 'pribadi_pengguna_id' => 771],
    (object) ['jabatan_pengguna_id' => 100, 'pribadi_pengguna_id' => 58],
]);
assert($chainMap['to_canonical'][100] === 771 && $chainMap['to_canonical'][58] === 771 && $chainMap['to_canonical'][771] === 771, 'Chained links must share one canonical ID');
assert(count($chainMap['groups'][771]) === 3 && in_array(100, $chainMap['groups'][771], true) && in_array(58, $chainMap['groups'][771], true), 'All 3 chained accounts must be in one group');

$revMap = $m->buildLinkGroups([
    (object) ['jabatan_pengguna_id' => 58, 'pribadi_pengguna_id' => 771],
    (object) ['jabatan_pengguna_id' => 771, 'pribadi_pengguna_id' => 58],
]);
assert($revMap['to_canonical'][58] === $revMap['to_canonical'][771], 'Reversed duplicate links must share same canonical');
assert(count($revMap['groups'][$revMap['to_canonical'][58]]) === 2, 'Reversed duplicate links must contain both IDs');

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

// 4. Ephemeral 30-day image retention & <100KB target constants
assert(Md_internal_chat::IMAGE_RETENTION_SECONDS === 30 * 86400, 'Image retention must be 30 days');
assert(Md_internal_chat::IMAGE_TARGET_MAX_BYTES < 102400, 'Image compression target must be under 100 KB');
$exp30d = date('Y-m-d H:i:s', $baseTs + Md_internal_chat::IMAGE_RETENTION_SECONDS);
assert($m->isImageExpired($exp30d, $baseTs + (29 * 86400)) === false, 'Before 30d must not be expired');
assert($m->isImageExpired($exp30d, $baseTs + (30 * 86400)) === true, 'At 30d must be expired');
assert($m->isImageExpired($exp30d, $baseTs + (31 * 86400)) === true, 'After 30d must be expired');
assert($m->isImageExpired(null, $baseTs) === false, 'Null expiry must return false');

// 5. Mention Matching & Deep Link Builder
assert($m->doesMentionMatch('[771, 10]', [58, 771]) === true, 'Should match linked canonical ID');
assert($m->doesMentionMatch('[10, 20]', [58, 771]) === false, 'Should not match absent ID');
assert($m->doesMentionMatch('', [771]) === false, 'Empty mention JSON must be false');
assert($m->buildMentionDeepLink(12, 345) === 'https://office.visiyosindo.id/internal_chat/app?chat_room=12&chat_msg=345', 'Deep link with msg mismatch');
assert($m->buildMentionDeepLink(12, 0) === 'https://office.visiyosindo.id/internal_chat/app?chat_room=12', 'Deep link without msg mismatch');

// 6. Smart Card Payload Parser (/po, /stok, /task, /izin)
$card = $m->parseCardPayload([
    'type'   => 'po',
    'id'     => '105',
    'code'   => 'PO-2026-001',
    'title'  => 'PO-2026-001 — PT Supplier',
    'status' => 'Approved Lengkap',
    'badge'  => 'success',
    'meta'   => [['label' => 'Pengaju', 'value' => 'Budi']],
    'url'    => 'purchase_order/show/detail/purchase_order/105',
]);
assert(is_array($card) && $card['type'] === 'po' && count($card['meta']) === 1, 'Valid PO card should parse');
$xssCard = $m->parseCardPayload(['type' => 'stok', 'title' => 'Alat X', 'url' => 'javascript:alert(1)']);
assert(is_array($xssCard) && $xssCard['url'] === '', 'javascript: URL must be stripped from Smart Card');
assert($m->parseCardPayload(['type' => 'unknown', 'title' => 'Test']) === null, 'Unknown card type must return null');
assert($m->parseCardPayload(['type' => 'it', 'title' => 'Removed IT']) === null, 'Removed /it card type must return null');
assert(count($m->getAllowedSlashCommands()) === 14, 'Expected 14 slash commands');
foreach (['pomasuk', 'tracking', 'visilab', 'tiket', 'training', 'funnel', 'pelanggan', 'karyawan', 'kompetitor', 'forecast'] as $newCmd) {
    $parsedNew = $m->parseCardPayload(['type' => $newCmd, 'title' => 'Sample ' . $newCmd]);
    assert(is_array($parsedNew) && $parsedNew['type'] === $newCmd, "Slash command card $newCmd must parse");
}

// 7. Mini Polling & Checklist Payload Parser
$poll = $m->parsePollOrChecklistPayload([
    'kind'     => 'poll',
    'question' => 'Jam meeting?',
    'multi'    => true,
    'options'  => [['text' => '09:00'], ['text' => '13:00'], ['text' => '']],
]);
assert(is_array($poll) && $poll['kind'] === 'poll' && count($poll['options']) === 2 && $poll['multi'] === true, 'Valid poll should parse');
assert($m->parsePollOrChecklistPayload(['kind' => 'poll', 'question' => 'Satu opsi?', 'options' => ['Hanya 1']]) === null, 'Poll < 2 options must return null');

$chk = $m->parsePollOrChecklistPayload([
    'kind'  => 'checklist',
    'title' => 'Berkas RSUD',
    'items' => [['text' => 'Invoice'], ['text' => 'Surat Jalan']],
]);
assert(is_array($chk) && $chk['kind'] === 'checklist' && count($chk['items']) === 2 && $chk['items'][0]['done'] === false, 'Valid checklist should parse');
assert($m->parsePollOrChecklistPayload(['kind' => 'checklist', 'title' => 'Kosong', 'items' => []]) === null, 'Empty checklist must return null');

// 8. Allowed Reactions & @semua Mention All Parser
assert(in_array('👍', $m->getAllowedReactions(), true) && in_array('✅', $m->getAllowedReactions(), true), 'Quick reactions must include thumbs up and check');
assert($m->hasMentionAll('@semua tolong cek ya') === true, '@semua at start must match');
assert($m->hasMentionAll('Halo @Semua, rapat jam 10') === true, 'Case-insensitive @Semua with comma must match');
assert($m->hasMentionAll('Info penting @all!') === true, '@all with punctuation must match');
assert($m->hasMentionAll('email@semua.com') === false, 'Email address must not trigger @semua');
assert($m->hasMentionAll('halo @semuanya') === false, 'Partial word @semuanya must not trigger @semua');

// 8b. Reply auto-mention target helper
assert($m->resolveReplyMentionTarget((object) ['sender_id' => 25, 'is_system' => 0], [10]) === 25, 'Replying to another user must auto-tag original sender');
assert($m->resolveReplyMentionTarget((object) ['sender_id' => 58, 'is_system' => 0], [771, 58]) === 0, 'Replying to own linked account must not self-tag');
assert($m->resolveReplyMentionTarget((object) ['sender_id' => 0, 'is_system' => 0], [10]) === 0, 'Replying to bot/system sender_id=0 must not tag');
assert($m->resolveReplyMentionTarget((object) ['sender_id' => 25, 'is_system' => 1], [10]) === 0, 'Replying to system message must not tag');

// 9. WA Mention Anti-Spam Cooldown
assert($m->isMentionWaCooldownElapsed(0, $baseTs, 90) === true, 'Never sent before must allow');
assert($m->isMentionWaCooldownElapsed($baseTs - 30, $baseTs, 90) === false, 'Within 90s cooldown must skip');
assert($m->isMentionWaCooldownElapsed($baseTs - 90, $baseTs, 90) === true, 'At 90s cooldown must allow');

// 10. WA Group Target Normalization & Message Formatting (Mirror WA Group -> Internal Chat)
$g1 = $m->normalizeWaGroupTarget('6281261457547-1569293240@g.us');
assert(is_array($g1) && $g1['key'] === 'wa_marketing_vym' && $g1['name'] === 'MARKETING PT. VYM', 'Marketing JID must map');
$g2 = $m->normalizeWaGroupTarget(urlencode('TEKNISI MEDIKAL PT. VYM'));
assert(is_array($g2) && $g2['key'] === 'wa_teknisi_vym', 'URL-encoded Teknisi group must map');
$g3 = $m->normalizeWaGroupTarget('IZIN K3 ISO CDAKB VYM');
assert(is_array($g3) && $g3['key'] === 'wa_izin_k3_iso_cdakb', 'Izin K3 ISO CDAKB must map');
$g4 = $m->normalizeWaGroupTarget('Medikal Import');
assert(is_array($g4) && $g4['key'] === null && $g4['name'] === 'Medikal Import', 'Custom named group should pass through');
assert($m->normalizeWaGroupTarget('Notifikasi tes') === null, 'Test group must be ignored');
assert($m->normalizeWaGroupTarget('120363429248456823@g.us') === null, 'Test JID must be ignored');
assert($m->normalizeWaGroupTarget('081234567890') === null, 'Personal phone number must be ignored');
assert($m->normalizeWaGroupTarget('999999999999@g.us') === null, 'Unknown raw JID must be ignored');

$fmt1 = $m->formatWaTextForChat('*Notifikasi+Tiket*%0A%0AHubungi+%2B628123456%0A_Sistem Office PT Visi Yosindo Medikal_');
assert($fmt1 === "*Notifikasi Tiket*\n\nHubungi +628123456", 'URL-encoded WA text with +62 & footer must clean properly: ' . $fmt1);
$fmt2 = $m->formatWaTextForChat(rawurlencode("*Tracking Import*\nCP: +62812345\n_Sistem Office PT Visi Yosindo Medikal_"));
assert($fmt2 === "*Tracking Import*\nCP: +62812345", 'rawurlencode WA text with +62 must preserve +62: ' . $fmt2);

// 11. Slash Command Role Access & Shared-Room Inheritance
$uTeknisi = (object) ['pengguna_id' => 201, 'level' => 'User', 'hirarki' => '4', 'id_divisi' => 7, 'jabatan' => 'Teknisi Medikal', 'nama_divisi' => 'Teknisi'];
$uMarketing = (object) ['pengguna_id' => 202, 'level' => 'User', 'hirarki' => '4', 'id_divisi' => 3, 'jabatan' => 'Sales Marketing', 'nama_divisi' => 'Marketing'];
$uAdmin = (object) ['pengguna_id' => 1, 'level' => 'Administrator', 'hirarki' => '1', 'id_divisi' => 0, 'jabatan' => 'Administrator', 'nama_divisi' => ''];
$uStaffUmum = (object) ['pengguna_id' => 203, 'level' => 'User', 'hirarki' => '4', 'id_divisi' => 99, 'jabatan' => 'Staff Umum', 'nama_divisi' => 'Umum'];

$detTek = $m->detectUserSlashRoles($uTeknisi);
assert($detTek['is_super'] === false && in_array('teknisi', $detTek['roles'], true), 'Teknisi role must be detected');
$detAdm = $m->detectUserSlashRoles($uAdmin);
assert($detAdm['is_super'] === true, 'Admin must be detected as super user');

// Teknisi sendiri + Admin di room yang sama: Admin is_super TIDAK bocor ke Teknisi
$aclTekOnly = $m->computeAllowedSlashCommands([$uTeknisi], [$uTeknisi, $uAdmin], false);
assert(in_array('tiket', $aclTekOnly['commands'], true) && in_array('stok', $aclTekOnly['commands'], true), 'Teknisi must have tiket & stok');
assert(in_array('task', $aclTekOnly['commands'], true) && in_array('karyawan', $aclTekOnly['commands'], true), 'Teknisi must have universal commands');
assert(!in_array('kompetitor', $aclTekOnly['commands'], true) && !in_array('funnel', $aclTekOnly['commands'], true), 'Admin wildcard must not leak kompetitor/funnel to Teknisi');
assert(empty($aclTekOnly['shared_commands']), 'No shared commands expected with only Admin');

// Teknisi satu grup dengan Marketing: Teknisi ikut bisa pakai /kompetitor, /funnel, /po, /izin sebagai shared_commands
$aclTekWithMkt = $m->computeAllowedSlashCommands([$uTeknisi], [$uTeknisi, $uMarketing], false);
assert(in_array('kompetitor', $aclTekWithMkt['commands'], true) && in_array('kompetitor', $aclTekWithMkt['shared_commands'], true), 'Teknisi in room with Marketing must inherit /kompetitor');
assert(in_array('funnel', $aclTekWithMkt['commands'], true) && in_array('funnel', $aclTekWithMkt['shared_commands'], true), 'Teknisi in room with Marketing must inherit /funnel');
assert(in_array('tiket', $aclTekWithMkt['commands'], true) && !in_array('tiket', $aclTekWithMkt['shared_commands'], true), 'Own command /tiket must not be marked shared');

// Staff umum tanpa role khusus di room sendiri -> hanya /task dan /karyawan
$aclUmum = $m->computeAllowedSlashCommands([$uStaffUmum], [$uStaffUmum], false);
assert($aclUmum['commands'] === ['task', 'karyawan'], 'General staff alone must only get universal commands');

// Admin sendiri di room kosong -> tetap dapat semua 14 command
$aclAdm = $m->computeAllowedSlashCommands([$uAdmin], [], true);
assert(count($aclAdm['commands']) === 14 && empty($aclAdm['shared_commands']), 'Admin must have all 14 slash commands');

// 12. Discussion Quality Helpers: Acknowledge Statuses & Follow-Up Reminder Offset Parser
assert($m->getAllowedAckStatuses() === ['paham', 'setuju', 'diskusi'], 'Ack statuses must be paham/setuju/diskusi');
assert($m->parseReminderOffset('30m', '', $baseTs) === date('Y-m-d H:i:s', $baseTs + 1800), '30m preset mismatch');
assert($m->parseReminderOffset('1h', '', $baseTs) === date('Y-m-d H:i:s', $baseTs + 3600), '1h preset mismatch');
assert($m->parseReminderOffset('3h', '', $baseTs) === date('Y-m-d H:i:s', $baseTs + 10800), '3h preset mismatch');
assert($m->parseReminderOffset('tomorrow_9', '', $baseTs) === date('Y-m-d 09:00:00', strtotime('tomorrow', $baseTs)), 'tomorrow_9 preset mismatch');
assert($m->parseReminderOffset('custom', '2026-12-14T15:30', $baseTs) === '2026-12-14 15:30:00', 'Future custom reminder must parse');
assert($m->parseReminderOffset('custom', '2026-12-14T09:00', $baseTs) === null, 'Past custom reminder must be rejected');

// 13. Administrator display name override
assert($m->formatChatDisplayName(1, 'Administrator') === 'Dimas Chandra Winata', 'Admin ID 1 must display as Dimas Chandra Winata');
assert($m->formatChatDisplayName(99, 'Administrator') === 'Dimas Chandra Winata', 'Name Administrator must display as Dimas Chandra Winata');
assert($m->formatChatDisplayName(25, 'Budi Santoso') === 'Budi Santoso', 'Regular user name must remain unchanged');
$mergedAdmin = $m->mergeUsersByLinks([
    (object) ['pengguna_id' => 1, 'nama' => 'Administrator', 'jabatan' => 'IT', 'nama_divisi' => 'IT'],
    (object) ['pengguna_id' => 777, 'nama' => 'Dimas Chandra Winata', 'jabatan' => 'IT', 'nama_divisi' => 'IT'],
], $m->buildLinkGroups([(object) ['jabatan_pengguna_id' => 1, 'pribadi_pengguna_id' => 777]]));
assert(count($mergedAdmin) === 1 && $mergedAdmin[0]->nama === 'Dimas Chandra Winata', 'Linked Admin + Dimas must merge cleanly without (Administrator) suffix');

// 14. Mandatory Director (Bob Ariyos) detection for Open Case rooms
assert($m->isBobAriyosRow((object) ['pengguna_id' => 54, 'nama' => 'Direktur', 'email' => 'dir@visiyosindo.id']) === true, 'ID 54 must match Bob Ariyos');
assert($m->isBobAriyosRow((object) ['pengguna_id' => 888, 'nama' => 'Bob Ariyos', 'email' => 'other@vym.id']) === true, 'Alternate account named Bob Ariyos must match');
assert($m->isBobAriyosRow((object) ['pengguna_id' => 889, 'nama' => 'Direksi', 'email' => 'bob.ariyos@visiyosindo.id']) === true, 'Alternate email bob.ariyos must match');
assert($m->isBobAriyosRow((object) ['pengguna_id' => 25, 'nama' => 'Budi Santoso', 'email' => 'budi@visiyosindo.id']) === false, 'Regular user must not match Bob Ariyos');
assert($m->isBobAriyosRow(null) === false, 'Null row must return false');

// 15. Ephemeral Typing Indicator pruner & self-exclusion
$typingSample = [
    '10' => ['name' => 'Budi Santoso', 'expires_at' => $baseTs + 5, 'updated_at' => $baseTs],
    '20' => ['name' => 'Sari Dewi', 'expires_at' => $baseTs + 4, 'updated_at' => $baseTs + 1],
    '30' => ['name' => 'Kadaluwarsa', 'expires_at' => $baseTs - 1, 'updated_at' => $baseTs - 7],
    '40' => ['name' => 'Pas Habis', 'expires_at' => $baseTs, 'updated_at' => $baseTs - 6],
];
$prunedAll = $m->pruneTypingEntries($typingSample, $baseTs, 0);
assert(count($prunedAll['active']) === 2, 'Only non-expired entries should remain active');
assert($prunedAll['names'] === ['Sari Dewi', 'Budi Santoso'], 'Most recently updated typer must come first');
$prunedSelf = $m->pruneTypingEntries($typingSample, $baseTs, 20);
assert($prunedSelf['names'] === ['Budi Santoso'], 'Viewer own canonical ID must be excluded from visible names');
assert(count($prunedSelf['active']) === 2, 'Active map must keep viewer entry so file write does not wipe self');
assert($m->pruneTypingEntries(null, $baseTs, 10)['names'] === [], 'Invalid input must return empty names');

// 16. PDF Attachment helpers (30-day retention shared with IMAGE_RETENTION_SECONDS)
assert(Md_internal_chat::PDF_MAX_BYTES === 10 * 1024 * 1024, 'PDF max size must be 10 MB');
assert($m->isPdfAttachmentPath('uploads/internal_chat/ic_20261217_150000_abcdef123456__Penawaran_RSUD.pdf') === true, 'PDF path must be detected');
assert($m->isPdfAttachmentPath('uploads/internal_chat/ic_20261217_150000_abcdef123456.jpg') === false, 'JPG path must not be detected as PDF');
assert($m->sanitizePdfDisplayName('../Penawaran RSUD (Final)!.PDF') === 'Penawaran_RSUD_Final.pdf', 'Unsafe PDF name must sanitize cleanly');
assert($m->sanitizePdfDisplayName('   .pdf') === 'dokumen.pdf', 'Blank PDF name must fall back to dokumen.pdf');
assert($m->extractAttachmentDisplayName('uploads/internal_chat/ic_20261217_150000_abcdef123456__SPH_1569_RS_Bedah.pdf', 99) === 'SPH_1569_RS_Bedah.pdf', 'Must extract original sanitized PDF filename');
assert($m->extractAttachmentDisplayName('uploads/internal_chat/ic_20261217_150000_abcdef123456.pdf', 99) === 'chat_dokumen_99.pdf', 'Legacy PDF path must fall back to chat_dokumen_<id>.pdf');
assert($m->extractAttachmentDisplayName('uploads/internal_chat/ic_20261217_150000_abcdef123456.jpg', 99) === 'chat_foto_99.jpg', 'Photo path must produce chat_foto_<id>.jpg');

// 17. Search Calendar Date & Month Validators
assert($m->parseSearchDate('2026-12-17') === '2026-12-17', 'Valid YYYY-MM-DD must pass');
assert($m->parseSearchDate('2026-02-29') === '', 'Non-leap Feb 29 must be rejected');
assert($m->parseSearchDate('2024-02-29') === '2024-02-29', 'Leap Feb 29 must pass');
assert($m->parseSearchDate('2026-13-01') === '', 'Invalid month 13 must be rejected');
assert($m->parseSearchDate('invalid') === '', 'Garbage date must be rejected');
assert($m->parseSearchMonth('2026-12') === '2026-12', 'Valid YYYY-MM must pass');
assert($m->parseSearchMonth('2026-00') === '', 'Month 00 must be rejected');
assert($m->parseSearchMonth('2026-13') === '', 'Month 13 must be rejected');

// 18. Legacy client PDF adaptation (stale browser tabs never get broken <img src="...pdf">)
$pdfMsg = (object) [
    'id'               => 501,
    'message'          => 'Mohon tanda tangan',
    'image_path'       => 'uploads/internal_chat/ic_20261217_152300_abcdef123456__037_-_NCK_RSUD_Batang.pdf',
    'image_expires_at' => date('Y-m-d H:i:s', $baseTs + 30 * 86400),
    'card'             => null,
];
$legacyPdf = $m->adaptMessageForLegacyClient($pdfMsg, $baseTs);
assert($legacyPdf->image_path === null && $legacyPdf->image_expires_at === null, 'Legacy client must not receive PDF in image_path');
assert(is_array($legacyPdf->card) && $legacyPdf->card['title'] === '037_-_NCK_RSUD_Batang.pdf', 'Legacy client must receive clickable PDF card');
assert($legacyPdf->card['url'] === 'internal_chat/download_image/501?inline=1', 'Legacy PDF card URL mismatch');
assert($pdfMsg->image_path !== null, 'Original message object must not be mutated');

$photoMsg = (object) [
    'id'               => 502,
    'message'          => '',
    'image_path'       => 'uploads/internal_chat/ic_20261217_152300_abcdef123456.jpg',
    'image_expires_at' => date('Y-m-d H:i:s', $baseTs + 30 * 86400),
    'card'             => null,
];
$legacyPhoto = $m->adaptMessageForLegacyClient($photoMsg, $baseTs);
assert($legacyPhoto->image_path === $photoMsg->image_path, 'Regular photo must stay untouched for legacy client');

$expiredPdf = (object) [
    'id'               => 503,
    'message'          => '',
    'image_path'       => 'uploads/internal_chat/ic_20261101_100000_abcdef123456__Old.pdf',
    'image_expires_at' => date('Y-m-d H:i:s', $baseTs - 60),
    'card'             => null,
];
$legacyExpPdf = $m->adaptMessageForLegacyClient($expiredPdf, $baseTs);
assert($legacyExpPdf->card === null && strpos($legacyExpPdf->message, 'dihapus otomatis') !== false, 'Expired PDF must not get active download card');

// 19. Multi-word Search Tokenizer (WhatsApp-style "kas bank" matches "kas / bank")
assert($m->extractSearchTerms('kas bank') === ['kas', 'bank'], 'Multi-word query must split into tokens');
assert($m->extractSearchTerms('  kas   BANK  kas  ') === ['kas', 'BANK'], 'Duplicate case-insensitive tokens must dedupe');
assert(count($m->extractSearchTerms('a b c d e f g h', 6)) === 6, 'Tokens must be capped at maxTerms');
assert($m->extractSearchTerms('   ') === [], 'Blank query must return empty array');

// 20. Purge Without Trace privilege check (Dimas Chandra Winata & Administrator only)
assert($m->canPurgeMessagesRow((object) ['pengguna_id' => 1, 'nama' => 'Administrator', 'level' => 'Administrator'], false) === true, 'Admin ID 1 must be allowed to purge');
assert($m->canPurgeMessagesRow((object) ['pengguna_id' => 777, 'nama' => 'Dimas Chandra Winata', 'level' => 'User'], false) === true, 'Dimas Chandra Winata must be allowed to purge');
assert($m->canPurgeMessagesRow((object) ['pengguna_id' => 99, 'nama' => 'Other User', 'level' => 'User'], true) === true, 'Session admin flag must allow purge');
assert($m->canPurgeMessagesRow((object) ['pengguna_id' => 54, 'nama' => 'Bob Ariyos', 'level' => 'Direktur'], false) === false, 'Non-admin non-Dimas user must not be allowed to purge');
assert($m->canPurgeMessagesRow((object) ['pengguna_id' => 25, 'nama' => 'Budi Santoso', 'level' => 'User'], false) === false, 'Regular staff must not be allowed to purge');

// 21. Edit Message Mention Merge & New-Only Diff
$diff1 = $m->mergeEditedMentionIds('[10, 20]', [20, 30, 30, 0, -5]);
assert($diff1['merged'] === [10, 20, 30], 'Edited mentions must preserve existing and append new unique IDs');
assert($diff1['added'] === [30], 'Only newly added mentions should be flagged for notification');
$diff2 = $m->mergeEditedMentionIds('', [54]);
assert($diff2['merged'] === [54] && $diff2['added'] === [54], 'Adding mention to message without prior mentions must work');
$diff3 = $m->mergeEditedMentionIds('[10]', [10]);
assert($diff3['merged'] === [10] && $diff3['added'] === [], 'Re-tagging existing mention must not emit duplicate added IDs');

// 22. Member Removal Exclusion (kicked member must not be re-added by division sync)
class FakeChatDb
{
    public $db_debug = true;
    public $queries = [];
    public $deletedTables = [];
    private $_affected = 0;

    public function select($s = '*') { return $this; }
    public function from($t) { return $this; }
    public function where($k, $v = null, $e = true) { return $this; }
    public function where_in($k, $v) { return $this; }
    public function limit($n) { return $this; }
    public function get_where($t, $w = [])
    {
        return new class {
            public function row() { return (object) ['nama' => 'Budi', 'pengguna_id' => 25, 'room_type' => 'division']; }
            public function result() { return []; }
        };
    }
    public function get()
    {
        return new class {
            public function row() { return (object) ['nama' => 'Budi', 'pengguna_id' => 25]; }
            public function result() { return []; }
        };
    }
    public function delete($table)
    {
        $this->deletedTables[] = $table;
        $this->_affected = ($table === 'internal_chat_members') ? 1 : 0;
        return true;
    }
    public function affected_rows() { return $this->_affected; }
    public function query($sql, $binds = [])
    {
        $this->queries[] = [$sql, $binds];
        return new class {
            public function row() { return null; }
            public function result() { return []; }
            public function num_rows() { return 0; }
        };
    }
}

$mEx = new class extends TestableInternalChatModel {
    public $db;
    public function getCanonicalUserId($id) { return (int) $id; }
    public function getLinkedUserIds($id) { return [(int) $id]; }
    public function getRoomById($roomId, $forceRefresh = false) { return (object) ['id' => (int) $roomId, 'room_type' => 'division']; }
    public function isMember($roomId, $penggunaId, $allowAdmin = false) { return false; }
    public function insertSystemMessage($roomId, $actorId, $text) { return true; }
};
$mEx->db = new FakeChatDb();
$remOk = $mEx->removeMember(7, 25, 1, 'Admin');
assert($remOk === true, 'removeMember must return true when member is deleted');
$recordedExcl = false;
foreach ($mEx->db->queries as [$sql, $binds]) {
    if (stripos($sql, 'internal_chat_member_exclusions') !== false && $binds[0] === 7 && $binds[1] === 25) {
        $recordedExcl = true;
    }
}
assert($recordedExcl === true, 'removeMember must record exclusion in internal_chat_member_exclusions');

$mEx->addMembers(7, [25], 1, 'Admin');
assert(in_array('internal_chat_member_exclusions', $mEx->db->deletedTables, true), 'addMembers must clear exclusion when member is re-added');

$modelSrc = file_get_contents(__DIR__ . '/../application/models/Md_internal_chat.php');
$syncPos = strpos($modelSrc, 'function syncDefaultDivisionRooms');
$syncEnd = strpos($modelSrc, 'public function isMember', $syncPos);
$syncBody = substr($modelSrc, $syncPos, $syncEnd - $syncPos);
assert(substr_count($syncBody, 'INSERT IGNORE INTO `internal_chat_members`') === substr_count($syncBody, 'internal_chat_member_exclusions'), 'Every INSERT IGNORE in syncDefaultDivisionRooms must check internal_chat_member_exclusions');

// 23. Hide Dimas & Administrator membership in restricted groups
$hiddenRooms = [
    (object) ['title' => 'Kepegawaian VYM', 'wa_group_key' => 'wa_kepegawaian_vym'],
    (object) ['title' => 'Finance & Accounting PT. VYM', 'wa_group_key' => 'wa_finance_accounting'],
    (object) ['title' => 'SGM Accounting', 'wa_group_key' => null],
    (object) ['title' => 'IZIN K3 ISO CDAKB VYM', 'wa_group_key' => 'wa_izin_k3_iso_cdakb'],
    (object) ['title' => 'Medikal Import', 'wa_group_key' => null],
    (object) ['title' => 'Aplicant', 'wa_group_key' => null],
    (object) ['title' => 'Applicant Tracking', 'wa_group_key' => null],
    (object) ['title' => 'SGM Production', 'wa_group_key' => null],
];
foreach ($hiddenRooms as $hr) {
    assert($m->isHiddenAdminMembershipRoom($hr) === true, 'Room must hide Dimas/Admin: ' . $hr->title);
}
foreach (['MARKETING PT. VYM', 'TEKNISI MEDIKAL PT. VYM', 'Visi Yosindo Medical', 'Gudang PT. VYM'] as $visTitle) {
    assert($m->isHiddenAdminMembershipRoom((object) ['title' => $visTitle, 'wa_group_key' => null]) === false, 'Room must NOT hide Dimas/Admin: ' . $visTitle);
}

$sampleMembers = [
    (object) ['pengguna_id' => 1, 'nama' => 'Administrator', 'level' => 'Administrator'],
    (object) ['pengguna_id' => 778, 'nama' => 'Dimas Chandra Winata', 'level' => 'Karyawan'],
    (object) ['pengguna_id' => 777, 'nama' => 'Mulia', 'level' => 'Karyawan'],
    (object) ['pengguna_id' => 25, 'nama' => 'Budi Santoso', 'level' => 'User'],
    (object) ['pengguna_id' => 54, 'nama' => 'Bob Ariyos', 'level' => 'Direktur'],
];
$emptyLinkMap = ['to_canonical' => [], 'groups' => []];
$filteredHidden = $m->filterHiddenAdminMemberRows((object) ['title' => 'SGM Accounting'], $sampleMembers, $emptyLinkMap);
assert(count($filteredHidden) === 3, 'Only non-Dimas non-Admin members (including Mulia #777) must remain in SGM Accounting');
assert(array_map(function ($r) { return $r->pengguna_id; }, $filteredHidden) === [777, 25, 54], 'Visible members must be [777, 25, 54]');

$filteredNormal = $m->filterHiddenAdminMemberRows((object) ['title' => 'MARKETING PT. VYM'], $sampleMembers, $emptyLinkMap);
assert(count($filteredNormal) === 5, 'Normal room must keep all members visible');

// 24. Thread @mention autocomplete, payload, and thread mention jump wiring
$widgetSrc = file_get_contents(__DIR__ . '/../application/views/includes_internal_chat_widget.php');
assert(strpos($widgetSrc, 'id="icw-thread-mention-popup"') !== false, 'Thread modal must include mention autocomplete popup');
assert(strpos($widgetSrc, 'function checkThreadMentionTrigger()') !== false, 'Widget must define checkThreadMentionTrigger');
assert(strpos($widgetSrc, 'function pickThreadMention(idx)') !== false, 'Widget must define pickThreadMention');
$sendThreadPos = strpos($widgetSrc, 'function sendThreadReply()');
$sendThreadBody = substr($widgetSrc, $sendThreadPos, 1200);
assert(strpos($sendThreadBody, 'mention_ids:') !== false && strpos($sendThreadBody, 'mention_all:') !== false, 'sendThreadReply must send mention_ids and mention_all');
assert(strpos($modelSrc, "'resolved_thread_root_id'") !== false, 'getMessagesPage must return resolved_thread_root_id for thread mention jumps');
$ctrlSrc = file_get_contents(__DIR__ . '/../application/controllers/Internal_chat.php');
assert(strpos($ctrlSrc, "'resolved_thread_root_id'") !== false, 'Internal_chat::messages must expose resolved_thread_root_id');

echo "ALL INTERNAL CHAT SELF-CHECKS PASSED (GDrive + Account Links + 1h Edit/Delete + 30d Photo/PDF + Legacy PDF Fallback + Mentions/DeepLink/@semua + WA Cooldown + WA Group Mirror + SmartCard + Slash Role ACL + Ack/Reminder + Poll/Checklist + Reactions + Mandatory Bob Ariyos + Typing Indicator + Search Calendar & Multi-Word + Purge Without Trace + Edit Mentions + Member Removal Exclusion + Hidden Admin Membership + Thread Mentions)\n";
