<?php
// Self-check integrasi PO Indent <-> PO Forecast <-> PO Supplier (SOP VYM-007-HRGA-18-147)
if (!defined('BASEPATH')) {
    define('BASEPATH', __DIR__);
}
if (!class_exists('CI_Model')) {
    class CI_Model {
        public static $fakeDb = null;
        public function __get($key) {
            if ($key === 'db') {
                return self::$fakeDb;
            }
            return null;
        }
    }
}
require_once __DIR__ . '/../application/models/Md_po_system.php';
require_once __DIR__ . '/../application/models/Md_forecast.php';

// 1. Aturan kesiapan PO Indent untuk PO Supplier & izin edit (cegah bypass PIC Forecast)
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 0, 'forecast_status' => 'menunggu_konfirmasi']) === false);
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 0, 'forecast_status' => 'proses_forecast']) === false);
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 0, 'forecast_status' => 'disetujui_forecast']) === true);
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 0, 'forecast_status' => 'tanpa_forecast']) === true);
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 1, 'forecast_status' => 'tanpa_forecast']) === false);
assert(Md_po_system::isIndentReadyForPoSupplier((object)['status' => 2, 'forecast_status' => 'disetujui_forecast']) === false);

assert(Md_po_system::canIndentBeEdited((object)['status' => 0, 'forecast_status' => 'menunggu_konfirmasi']) === true);
assert(Md_po_system::canIndentBeEdited((object)['status' => 0, 'forecast_status' => 'proses_forecast']) === false);
assert(Md_po_system::canIndentBeEdited((object)['status' => 0, 'forecast_status' => 'tanpa_forecast']) === false);
assert(Md_po_system::canIndentBeEdited((object)['status' => 1, 'forecast_status' => 'menunggu_konfirmasi']) === false);

// 2. Hak akses PIC PO Forecast (GM, Regulatory, Director, Admin boleh; staf gudang biasa tidak boleh)
assert(Md_forecast::isUserPicForecast(33, 'General Manager', false, false) === true);
assert(Md_forecast::isUserPicForecast(84, 'Regulatory Affairs Officer', false, false) === true);
assert(Md_forecast::isUserPicForecast(23, 'Director of Corporate Planning', false, false) === true);
assert(Md_forecast::isUserPicForecast(54, 'Director', false, false) === true);
assert(Md_forecast::isUserPicForecast(999, 'Staff Warehouse', false, false) === false);
assert(Md_forecast::isUserPicForecast(999, 'Staff Gudang', false, false) === false);
assert(Md_forecast::isUserPicForecast(999, 'Staff Gudang', true, false) === true); // Admin override

// 3. Penggabungan item PO Indent ke tabel katalog Forecast tanpa double counting
$catalog = [
    (object)[
        'id_barang'            => 101,
        'kode_barang'          => 'APR-01',
        'nama_barang'          => 'Lead Apron Double Sided 0.50mmpb',
        'nama_satuan'          => 'Pcs',
        'terjual_tahun_lalu'   => 10,
        'terjual_tahun_ini'    => 12,
        'total_stok'           => 2,
        'jual_stok'            => 2,
        'demo_stok'            => 0,
        'barang_customer_stok' => 0,
    ],
    (object)[
        'id_barang'            => 102,
        'kode_barang'          => 'GLV-01',
        'nama_barang'          => 'Radiation Gloves',
        'nama_satuan'          => 'Pair',
        'terjual_tahun_lalu'   => 5,
        'terjual_tahun_ini'    => 4,
        'total_stok'           => 3,
        'jual_stok'            => 3,
        'demo_stok'            => 0,
        'barang_customer_stok' => 0,
    ],
];

$indents = [
    // Cocok via po_id_barang (101)
    (object)[
        'id'             => 1,
        'kode_indent'    => 'IND/2026/12/001',
        'nama_customer'  => 'RS A',
        'no_po_customer' => 'PO-01',
        'nama_barang'    => 'Lead Apron Double Sided 0.50mmpb',
        'kode_barang'    => 'APR-01',
        'po_id_barang'   => 101,
        'qty'            => 3,
    ],
    // Cocok via kode_barang (APR-01) -> harus digabung jadi qty 3 + 2 = 5 (bukan 2 baris terpisah)
    (object)[
        'id'             => 2,
        'kode_indent'    => 'IND/2026/12/002',
        'nama_customer'  => 'RS B',
        'no_po_customer' => 'PO-02',
        'nama_barang'    => 'Lead Apron 0.50',
        'kode_barang'    => 'apr-01',
        'po_id_barang'   => 0,
        'qty'            => 2,
    ],
    // Tidak ada di katalog kategori -> harus muncul di baris teratas dengan id_barang = 0
    (object)[
        'id'             => 3,
        'kode_indent'    => 'IND/2026/12/003',
        'nama_customer'  => 'RS C',
        'no_po_customer' => '',
        'nama_barang'    => 'Thyroid Shield Custom',
        'kode_barang'    => 'THY-99',
        'po_id_barang'   => 0,
        'qty'            => 4,
    ],
];

$merged = Md_forecast::mergeIndentItemsIntoForecastRows($catalog, $indents);
assert(count($merged) === 3);

// Baris 0: item unmatched diletakkan paling atas
assert($merged[0]->nama_barang === 'Thyroid Shield Custom');
assert($merged[0]->id_barang === 0);
assert((int)$merged[0]->prefill_permintaan === 4);
assert(strpos($merged[0]->prefill_keterangan, '#IND/2026/12/003') !== false);
assert($merged[0]->is_from_indent === true);

// Baris 1: item matched (101) digabung total qty = 5 dan memuat kedua kode indent
assert((int)$merged[1]->id_barang === 101);
assert((int)$merged[1]->prefill_permintaan === 5);
assert(strpos($merged[1]->prefill_keterangan, '#IND/2026/12/001') !== false);
assert(strpos($merged[1]->prefill_keterangan, '#IND/2026/12/002') !== false);
assert($merged[1]->is_from_indent === true);

// Baris 2: item katalog lain tetap ada dengan permintaan kosong
assert((int)$merged[2]->id_barang === 102);
assert($merged[2]->prefill_permintaan === '');
assert($merged[2]->is_from_indent === false);

// 4. ensureIntegrationSchema() tetap berjalan walau $this->db diakses via CI_Model::__get() tanpa __isset()
$executedSql = [];
CI_Model::$fakeDb = new class($executedSql) {
    public $db_debug = true;
    public $data_cache = ['field_names' => ['forecast' => ['id'], 'forecast_detail' => ['id']]];
    private $log;
    public function __construct(&$log) { $this->log = &$log; }
    public function table_exists($t) { return in_array($t, ['forecast', 'forecast_detail'], true); }
    public function query($sql) {
        $this->log[] = $sql;
        return new class { public function num_rows() { return 0; } };
    }
};
$fcModel = new Md_forecast();
assert(empty($fcModel->db) === true); // Pastikan stub meniru perilaku CI3 CI_Model
$fcModel->ensureIntegrationSchema();
$altersFc = array_values(array_filter($executedSql, function ($q) { return stripos($q, 'ALTER TABLE `forecast`') === 0; }));
$altersFd = array_values(array_filter($executedSql, function ($q) { return stripos($q, 'ALTER TABLE `forecast_detail`') === 0; }));
assert(count($altersFc) === 2);
assert(count($altersFd) === 2);
assert(!isset(CI_Model::$fakeDb->data_cache['field_names']['forecast']));
assert(!isset(CI_Model::$fakeDb->data_cache['field_names']['forecast_detail']));
assert(CI_Model::$fakeDb->db_debug === true);

// 5. Normalisasi Permintaan PO + sub-baris Permintaan Marketing / Stok pada Forecast
$normMixed = Md_forecast::normalizeForecastItemPayload([
    'permintaan_po'   => '4',
    'keterangan'      => 'PO Indent: Eka Hospital (4) #IND/2026/12/011',
    'marketing_items' => [
        ['qty' => 10, 'keterangan' => 'Kebutuhan stok marketing'],
        ['qty' => 5, 'keterangan' => 'Tambah 5 untuk stok'],
        ['qty' => 0, 'keterangan' => 'Abaikan qty nol'],
    ],
]);
assert($normMixed['permintaan_po'] === 4);
assert($normMixed['permintaan_marketing'] === 15);
assert($normMixed['permintaan'] === 19);
assert(count($normMixed['marketing_items']) === 2);
assert($normMixed['rincian_marketing'] !== null);

$normMktOnly = Md_forecast::normalizeForecastItemPayload([
    'permintaan_po'   => '',
    'keterangan'      => '',
    'marketing_items' => [['qty' => 7, 'keterangan' => 'Stok pameran']],
]);
assert($normMktOnly['permintaan_po'] === 0);
assert($normMktOnly['permintaan_marketing'] === 7);
assert($normMktOnly['permintaan'] === 7);

$normLegacy = Md_forecast::normalizeForecastItemPayload([
    'permintaan' => 13,
    'keterangan' => 'Forecast lama',
]);
assert($normLegacy['permintaan_po'] === 13);
assert($normLegacy['permintaan_marketing'] === 0);
assert($normLegacy['permintaan'] === 13);
assert($normLegacy['rincian_marketing'] === null);

// Enrich baris DB (legacy tanpa permintaan_po vs baru dengan rincian_marketing)
$enriched = Md_forecast::enrichForecastDetailRows([
    (object)['permintaan' => 13, 'permintaan_po' => null, 'keterangan' => 'Lama', 'rincian_marketing' => null],
    (object)['permintaan' => 19, 'permintaan_po' => 4, 'keterangan' => 'PO Indent: Eka (4)', 'rincian_marketing' => $normMixed['rincian_marketing']],
]);
assert($enriched[0]->permintaan_po === 13 && $enriched[0]->permintaan_marketing === 0 && empty($enriched[0]->marketing_items));
assert($enriched[1]->permintaan_po === 4 && $enriched[1]->permintaan_marketing === 15 && count($enriched[1]->marketing_items) === 2);

// Format detail PO Supplier dari Forecast
$poDetLegacy = Md_forecast::formatForecastDetailForPo('013/FC/VYM/XI/2026', $enriched[0]);
assert($poDetLegacy === 'Ref PO Forecast: 013/FC/VYM/XI/2026 | Lama');
$poDetMixed = Md_forecast::formatForecastDetailForPo('014/FC/VYM/XII/2026', $enriched[1]);
assert(strpos($poDetMixed, 'Permintaan PO (4): PO Indent: Eka (4)') !== false);
assert(strpos($poDetMixed, '+10 (Kebutuhan stok marketing)') !== false);
assert(strpos($poDetMixed, '+5 (Tambah 5 untuk stok)') !== false);

// 6. Deteksi anti-duplikat PO Indent (termasuk kasus Eka 011 vs 012)
$existingIndents = [
    (object)[
        'id'             => 11,
        'kode_indent'    => 'IND/2026/12/011',
        'nama_customer'  => 'Eka Hospital Puri Kembangan',
        'no_po_customer' => 'PRI-4210028893',
        'nama_barang'    => 'Head Protection , Model Helmet - Universal, Size Adult, 0.25mmpb, Leve - -',
        'kode_barang'    => '1789957451VYM',
        'qty'            => 4,
        'status'         => 0,
        'is_deleted'     => 0,
    ],
    (object)[
        'id'             => 20,
        'kode_indent'    => 'IND/2026/12/020',
        'nama_customer'  => 'RS Selesai',
        'no_po_customer' => null,
        'nama_barang'    => 'Apron Size L',
        'kode_barang'    => 'APR-L',
        'qty'            => 2,
        'status'         => 2,
        'is_deleted'     => 0,
    ],
    (object)[
        'id'             => 21,
        'kode_indent'    => 'IND/2026/12/021',
        'nama_customer'  => 'RS Batal',
        'no_po_customer' => 'PO-BATAL-1',
        'nama_barang'    => 'Thyroid Shield',
        'kode_barang'    => 'THY-1',
        'qty'            => 1,
        'status'         => 9,
        'is_deleted'     => 0,
    ],
];

// Duplikat Eka: No. PO sama, nama barang tanpa "- -", kode barang beda -> harus terdeteksi!
$dupEka = Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'Eka Hospital Puri Kembangan',
    'no_po_customer' => 'pri-4210028893',
    'nama_barang'    => 'Head Protection , Model Helmet - Universal, Size Adult, 0.25mmpb, Leve',
    'kode_barang'    => '101798',
]);
assert($dupEka !== null && $dupEka->kode_indent === 'IND/2026/12/011');

// Duplikat via kode_barang sama pada No. PO sama meski nama barang disingkat
$dupByKode = Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'Eka Hospital',
    'no_po_customer' => 'PRI-4210028893',
    'nama_barang'    => 'Head Shield',
    'kode_barang'    => '1789957451vym',
]);
assert($dupByKode !== null && $dupByKode->kode_indent === 'IND/2026/12/011');

// Edit baris 11 sendiri (excludeId = 11) tidak dianggap duplikat
assert(Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'Eka Hospital Puri Kembangan',
    'no_po_customer' => 'PRI-4210028893',
    'nama_barang'    => 'Head Protection , Model Helmet - Universal, Size Adult, 0.25mmpb, Leve - -',
    'kode_barang'    => '1789957451VYM',
], 11) === null);

// Barang berbeda pada No. PO sama bukan duplikat
assert(Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'Eka Hospital Puri Kembangan',
    'no_po_customer' => 'PRI-4210028893',
    'nama_barang'    => 'Gonad Shield, Adult, 1 mmpb, leve',
    'kode_barang'    => '1793699963VYM',
]) === null);

// Tanpa No. PO: cocokkan customer + barang saat status = 0, tapi tidak blokir baris yang sudah selesai (status = 2)
$dupNoPoOpen = Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'eka hospital puri kembangan',
    'no_po_customer' => '',
    'nama_barang'    => 'Head Protection , Model Helmet - Universal, Size Adult, 0.25mmpb, Leve',
    'kode_barang'    => '',
]);
assert($dupNoPoOpen !== null && $dupNoPoOpen->id === 11);

assert(Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'RS Selesai',
    'no_po_customer' => '',
    'nama_barang'    => 'Apron Size L',
    'kode_barang'    => 'APR-L',
]) === null);

// Baris dibatalkan (status = 9) tidak dianggap duplikat
assert(Md_po_system::findDuplicateIndentRow($existingIndents, [
    'nama_customer'  => 'RS Batal',
    'no_po_customer' => 'PO-BATAL-1',
    'nama_barang'    => 'Thyroid Shield',
    'kode_barang'    => 'THY-1',
]) === null);

echo "OK: po_indent_forecast_supplier_integration_test passed\n";
