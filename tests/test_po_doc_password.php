<?php
// Self-check for 2-tier Invoice/PI password classification (Bob Ariyos / Yolanda / CRO vs lainnya)
define('BASEPATH', __DIR__ . '/../system/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}
require_once __DIR__ . '/../application/models/Md_po_system.php';

$cases = [
    ['label' => 'Bob Ariyos by ID 54',          'po' => (object)['id_sales' => 54,  'nama_sales' => 'Bob Ariyos'],            'expected' => 'khusus'],
    ['label' => 'Bob Ariyos by ID 69',          'po' => (object)['id_sales' => 69,  'nama_sales' => 'Bob'],                   'expected' => 'khusus'],
    ['label' => 'Yolanda by ID 33',             'po' => (object)['id_sales' => 33,  'nama_sales' => 'Yolanda Pratiwi'],       'expected' => 'khusus'],
    ['label' => 'Yolanda by name only',         'po' => (object)['id_sales' => 999, 'nama_sales' => 'Yolanda'],               'expected' => 'khusus'],
    ['label' => 'CRO by ID 725',                'po' => (object)['id_sales' => 725, 'nama_sales' => 'CRO (Syarifah Annisa)'], 'expected' => 'khusus'],
    ['label' => 'CRO by name only',             'po' => (object)['id_sales' => 0,   'nama_sales' => 'Tim CRO Pusat'],         'expected' => 'khusus'],
    ['label' => 'Agata bukan marketing khusus', 'po' => (object)['id_sales' => 0,   'nama_sales' => 'Agata'],                 'expected' => 'umum'],
    ['label' => 'ID 747 non-After Sales',       'po' => (object)['id_sales' => 747, 'nama_sales' => 'CRO'],                   'expected' => 'khusus'],
    ['label' => 'ID 747 After Sales excluded',  'po' => (object)['id_sales' => 747, 'nama_sales' => 'After Sales'],           'expected' => 'umum'],
    ['label' => 'Tamrin Personal Marketing',    'po' => (object)['id_sales' => 105, 'nama_sales' => 'Muhammad Tamrin'],       'expected' => 'umum'],
    ['label' => 'Nurdiansyah Marketing',        'po' => (object)['id_sales' => 745, 'nama_sales' => 'Nurdiansyah'],           'expected' => 'umum'],
    ['label' => 'Buldani (not Bob/Yolanda/CRO)','po' => (object)['id_sales' => 77,  'nama_sales' => 'Buldani'],               'expected' => 'umum'],
    ['label' => 'After Sales / Teknisi',        'po' => (object)['id_sales' => 755, 'nama_sales' => 'Teknisi After Sales'],   'expected' => 'umum'],
    ['label' => 'Visilab Office',               'po' => (object)['id_sales' => 754, 'nama_sales' => 'Visilab'],               'expected' => 'umum'],
    ['label' => 'Null PO fallback',             'po' => null,                                                                 'expected' => 'umum'],
];

$failed = 0;
foreach ($cases as $c) {
    $actual = Md_po_system::getInvoicePasswordTier($c['po']);
    if ($actual !== $c['expected']) {
        echo "FAIL [{$c['label']}]: expected {$c['expected']}, got {$actual}\n";
        $failed++;
    }
}

if ($failed > 0) {
    exit(1);
}

$samples = ['visipassword', 'visidokumen', 'P@ssw0rd! #2026'];
foreach ($samples as $sample) {
    $enc = Md_po_system::encryptDocPasswordPlain($sample);
    $dec = Md_po_system::decryptDocPasswordPlain($enc);
    if ($enc === null || $enc === $sample || $dec !== $sample) {
        echo "FAIL [encrypt/decrypt round-trip for {$sample}]\n";
        exit(1);
    }
}
if (Md_po_system::decryptDocPasswordPlain('invalid-base64') !== null) {
    echo "FAIL [invalid ciphertext should return null]\n";
    exit(1);
}

echo "OK: " . count($cases) . " password tier test cases + encryption round-trip passed.\n";
