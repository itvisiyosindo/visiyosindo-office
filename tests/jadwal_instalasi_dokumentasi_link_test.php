<?php
// Self-check link dokumentasi Google Drive pada Jadwal Instalasi
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}

// Stub minimal CI_Controller agar Jadwal_instalasi dapat dimuat tanpa bootstrap CI penuh
if (!class_exists('CI_Controller', false)) {
    class CI_Controller
    {
        public function __construct() {}
    }
}

require_once __DIR__ . '/../application/controllers/Jadwal_instalasi.php';

$ref = new ReflectionClass('Jadwal_instalasi');
$ctrl = $ref->newInstanceWithoutConstructor();
$norm = $ref->getMethod('normalizeLinkUrl');
$norm->setAccessible(true);

assert($norm->invoke($ctrl, 'https://drive.google.com/drive/folders/1AbCdEfGh?usp=sharing') === 'https://drive.google.com/drive/folders/1AbCdEfGh?usp=sharing');
assert($norm->invoke($ctrl, 'drive.google.com/file/d/12345/view') === 'https://drive.google.com/file/d/12345/view');
assert($norm->invoke($ctrl, '') === null);
assert($norm->invoke($ctrl, 'javascript:alert(1)') === false);
assert($norm->invoke($ctrl, 'not a url') === false);

// Pastikan endpoint, export, view, dan schema sudah konsisten pakai link (tetap aman untuk path file lama)
$ctrlSrc = file_get_contents(__DIR__ . '/../application/controllers/Jadwal_instalasi.php');
assert(strpos($ctrlSrc, "->post('dokumentasi_link')") !== false);
assert(strpos($ctrlSrc, 'do_upload(') === false);
assert(strpos($ctrlSrc, "preg_match('/^https?:\\/\\//i', \$r->dokumentasi)") !== false);

$modelSrc = file_get_contents(__DIR__ . '/../application/models/Md_jadwal_instalasi.php');
assert(strpos($modelSrc, "MODIFY COLUMN `dokumentasi` TEXT DEFAULT NULL") !== false);

$viewSrc = file_get_contents(__DIR__ . '/../application/views/pages/jadwal_instalasi/v_jadwal_instalasi.php');
assert(strpos($viewSrc, 'name="dokumentasi_link"') !== false);
assert(strpos($viewSrc, 'function dokumentasiHref(') !== false);

echo "OK: jadwal_instalasi_dokumentasi_link_test passed\n";
