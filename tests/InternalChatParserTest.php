<?php
// Self-check for Md_internal_chat::parseGdriveUrl()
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
    assert($res['kind'] === $expectedKind, "Kind mismatch for $url: got {$res['kind']}");
    assert($res['file_id'] === $expectedId, "ID mismatch for $url: got {$res['file_id']}");
}

$invalid = [
    'javascript:alert(1)',
    'https://evil.com/file/d/123',
    'https://drive.google.com.evil.com/file/d/123',
    'ftp://drive.google.com/file/d/123',
    '',
];

foreach ($invalid as $url) {
    assert($m->parseGdriveUrl($url) === null, "Expected null for invalid URL: $url");
}

echo "ALL INTERNAL CHAT GDRIVE PARSER CHECKS PASSED (" . (count($cases) + count($invalid)) . " cases)\n";
