<?php
// Self-check unit test untuk Md_tracking_perizinan
define('BASEPATH', __DIR__ . '/');
if (!class_exists('CI_Model')) {
    class CI_Model { public function __construct() {} }
}

require_once __DIR__ . '/../application/models/Md_tracking_perizinan.php';

function assertEq($actual, $expected, $label)
{
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL [{$label}]: expected " . var_export($expected, true) . ", got " . var_export($actual, true) . "\n");
        exit(1);
    }
}

// 1. slugifyKode
assertEq(Md_tracking_perizinan::slugifyKode('Kemenkes RI'), 'kemenkes_ri', 'slug normal');
assertEq(Md_tracking_perizinan::slugifyKode('  BPOM / Alkes! '), 'bpom_alkes', 'slug special chars');
assertEq(Md_tracking_perizinan::slugifyKode('---'), 'instansi', 'slug empty fallback');

// 2. evaluateAklReminderMilestone (1 tahun, 6 bulan, 3 bulan sebelum habis)
$today = '2026-12-16';

// > 1 tahun -> null
assertEq(Md_tracking_perizinan::evaluateAklReminderMilestone('2028-01-01', $today), null, 'more than 1 year');

// Tepat 1 tahun sebelum habis -> 1_tahun
$m1y = Md_tracking_perizinan::evaluateAklReminderMilestone('2027-12-16', $today);
assertEq($m1y['code'] ?? null, '1_tahun', 'exact 1 year');
assertEq($m1y['dedup_key'] ?? null, '1_tahun:2027-12-16', 'dedup key 1 year');

// Antara 6 bulan dan 1 tahun -> 1_tahun
$m9m = Md_tracking_perizinan::evaluateAklReminderMilestone('2027-09-01', $today);
assertEq($m9m['code'] ?? null, '1_tahun', 'between 6m and 1y');

// Tepat 6 bulan sebelum habis -> 6_bulan
$m6m = Md_tracking_perizinan::evaluateAklReminderMilestone('2027-06-16', $today);
assertEq($m6m['code'] ?? null, '6_bulan', 'exact 6 months');

// Antara 3 bulan dan 6 bulan -> 6_bulan
$m4m = Md_tracking_perizinan::evaluateAklReminderMilestone('2027-04-20', $today);
assertEq($m4m['code'] ?? null, '6_bulan', 'between 3m and 6m');

// Tepat 3 bulan sebelum habis -> 3_bulan
$m3m = Md_tracking_perizinan::evaluateAklReminderMilestone('2027-03-16', $today);
assertEq($m3m['code'] ?? null, '3_bulan', 'exact 3 months');

// Hari terakhir masa berlaku -> 3_bulan (days_left = 0)
$m0d = Md_tracking_perizinan::evaluateAklReminderMilestone('2026-12-16', $today);
assertEq($m0d['code'] ?? null, '3_bulan', 'expiry day');
assertEq($m0d['days_left'] ?? null, 0, 'expiry day days_left');

// Sudah lewat -> null
assertEq(Md_tracking_perizinan::evaluateAklReminderMilestone('2026-12-15', $today), null, 'already expired');

// Tanggal invalid / placeholder -> null
assertEq(Md_tracking_perizinan::evaluateAklReminderMilestone('0000-00-00', $today), null, 'zero date');
assertEq(Md_tracking_perizinan::evaluateAklReminderMilestone('1970-01-01', $today), null, 'epoch fallback');
assertEq(Md_tracking_perizinan::evaluateAklReminderMilestone('', $today), null, 'empty date');

// 3. summarizeDocuments
$docs = [
    (object) ['nama_dokumen' => 'Data Administrasi', 'status_dokumen' => 'lengkap', 'verifikasi_status' => 'ok', 'is_tambahan' => 0, 'catatan' => 'Sudah lengkap', 'link_dokumen' => 'https://drive.example/1', 'link_bukti_verifikasi' => 'https://drive.example/v1'],
    (object) ['nama_dokumen' => 'Certificate of Free Sale', 'status_dokumen' => 'kendala', 'verifikasi_status' => 'revisi', 'is_tambahan' => 0, 'catatan' => 'Menunggu legalisasi', 'link_dokumen' => '', 'link_bukti_verifikasi' => ''],
    (object) ['nama_dokumen' => 'Surat Klarifikasi Tambahan', 'status_dokumen' => 'proses', 'verifikasi_status' => 'belum', 'is_tambahan' => 1, 'catatan' => '', 'link_dokumen' => '', 'link_bukti_verifikasi' => ''],
    (object) ['nama_dokumen' => 'IPAK', 'status_dokumen' => 'lengkap', 'verifikasi_status' => 'ok', 'is_tambahan' => 0, 'catatan' => '', 'link_dokumen' => 'https://drive.example/4', 'link_bukti_verifikasi' => ''],
];
$sum = Md_tracking_perizinan::summarizeDocuments($docs);
assertEq($sum['total'], 4, 'summary total');
assertEq($sum['lengkap'], 2, 'summary lengkap');
assertEq($sum['kendala'], 1, 'summary kendala');
assertEq($sum['proses'], 1, 'summary proses');
assertEq($sum['verif_ok'], 2, 'summary verif ok');
assertEq($sum['pct'], 50, 'summary pct');

// 4. buildTrackingWaMessage
$tracking = (object) [
    'kode_tracking' => 'TP-KEM-202612-001',
    'nama_instansi' => 'Kemenkes',
    'nama_jenis'    => 'AKL',
    'nama_produk'   => 'X-Ray Unit Model A',
    'no_pengajuan'  => 'REG-9988',
];
$waMsg = Md_tracking_perizinan::buildTrackingWaMessage($tracking, $docs, 'Afil', 'https://office.visiyosindo.id/tracking_perizinan/detail/abc');
assertEq(strpos($waMsg, 'TP-KEM-202612-001') !== false, true, 'wa msg has kode');
assertEq(strpos($waMsg, '2/4 Lengkap (50%)') !== false, true, 'wa msg has progress');
assertEq(strpos($waMsg, '[Tambahan]') !== false, true, 'wa msg marks additional doc');
assertEq(strpos($waMsg, 'Bukti Verifikasi: https://drive.example/v1') !== false, true, 'wa msg includes bukti verifikasi');

// 5. buildAklReminderMessage (AKL & AKD)
$aklMsg = Md_tracking_perizinan::buildAklReminderMessage([
    ['kategori' => 'AKL', 'nama_dokumen' => 'AKL X-Ray 123', 'tgl_akhir' => '2027-03-10', 'days_left' => 84, 'milestone_label' => '3 Bulan Sebelum Habis', 'file' => 'https://drive.example/akl'],
    ['kategori' => 'AKD', 'nama_dokumen' => 'AKD Monitor 456', 'tgl_akhir' => '2027-06-01', 'days_left' => 167, 'milestone_label' => '6 Bulan Sebelum Habis', 'file' => 'https://drive.example/akd'],
], 'Tim Regulatory', 'https://office.visiyosindo.id/tracking_perizinan/reminder_akl');
assertEq(strpos($aklMsg, 'AKL & AKD') !== false, true, 'akl/akd header');
assertEq(strpos($aklMsg, '[AKL] AKL X-Ray 123') !== false, true, 'akl msg has doc name');
assertEq(strpos($aklMsg, '[AKD] AKD Monitor 456') !== false, true, 'akd msg has doc name');
assertEq(strpos($aklMsg, '3 Bulan Sebelum Habis') !== false, true, 'akl msg has milestone');
assertEq(strpos($aklMsg, 'Sisa 84 hari') !== false, true, 'akl msg has days left');

// 5b. parseLinks, encodeLinks & buildSuratKontrolWaMessage
$legacyLinks = Md_tracking_perizinan::parseLinks('https://drive.google.com/file/d/old');
assertEq(count($legacyLinks), 1, 'legacy single url parsed');
assertEq($legacyLinks[0]['url'], 'https://drive.google.com/file/d/old', 'legacy url value');

$encoded = Md_tracking_perizinan::encodeLinks(
    ['https://drive.google.com/file/1', '', 'https://drive.google.com/file/2'],
    ['Surat Kontrol', 'Ignored', 'Lampiran Foto']
);
$parsedMulti = Md_tracking_perizinan::parseLinks($encoded);
assertEq(count($parsedMulti), 2, 'multi link count');
assertEq($parsedMulti[0]['label'], 'Surat Kontrol', 'multi link #1 label');
assertEq($parsedMulti[1]['url'], 'https://drive.google.com/file/2', 'multi link #2 url');

$skObj = (object) [
    'no_surat_kontrol'   => 'SK-KMK-01',
    'tgl_kunjungan'      => '2026-12-16',
    'nama_produk'        => 'X-Ray Unit Model A',
    'lokasi_tujuan'      => 'Kemenkes RI',
    'petugas_regulatory' => 'Afil',
    'pic_instansi'       => 'Ibu Evaluator',
    'detail_data'        => 'Konsultasi berkas CFS',
    'hasil_kunjungan'    => 'Berkas administrasi lengkap, lanjut evaluasi teknis',
    'tindak_lanjut'      => 'Upload lampiran tambahan',
    'status_kontrol'     => 'selesai',
    'link_dokumen'       => $encoded,
];
$skMsg = Md_tracking_perizinan::buildSuratKontrolWaMessage($tracking, $skObj, 'Afil', 'https://office.visiyosindo.id/tracking_perizinan/detail/abc');
assertEq(strpos($skMsg, 'SURAT KONTROL KEMENKES (AKL)') !== false, true, 'sk wa header dynamic kemenkes');
assertEq(strpos($skMsg, 'SK-KMK-01') !== false, true, 'sk wa no surat');
assertEq(strpos($skMsg, '*Tindak Lanjut:*') !== false, true, 'sk wa keeps tindak lanjut when distinct');
assertEq(strpos($skMsg, 'Surat Kontrol: https://drive.google.com/file/1') !== false, true, 'sk wa link 1');
assertEq(strpos($skMsg, 'Lampiran Foto: https://drive.google.com/file/2') !== false, true, 'sk wa link 2');

// Regression: hasil_kunjungan === tindak_lanjut must not duplicate text in WA message
$skDup = clone $skObj;
$skDup->hasil_kunjungan = "Arahan petugas Kemenkes.\r\nLampirkan statement letter.";
$skDup->tindak_lanjut   = "Arahan petugas Kemenkes.\nLampirkan statement letter.";
$skDup->link_dokumen    = 'https://drive.google.com/file/d/bukti-konsul';
$skDupMsg = Md_tracking_perizinan::buildSuratKontrolWaMessage($tracking, $skDup, 'Afylmardopila', 'https://office.visiyosindo.id/tracking_perizinan/detail/abc');
assertEq(strpos($skDupMsg, '*Tindak Lanjut:*') === false, true, 'sk wa skips duplicate tindak lanjut');
assertEq(substr_count($skDupMsg, 'Lampirkan statement letter.'), 1, 'sk wa body appears once');
assertEq(strpos($skDupMsg, '*Link Drive Bukti Konsultasi:*') !== false, true, 'sk wa bukti konsultasi heading');
assertEq(strpos($skDupMsg, '• https://drive.google.com/file/d/bukti-konsul') !== false, true, 'sk wa single bukti link');

// Non-Kemenkes instansi should NOT hardcode Kemenkes in WA message
$trackingBapeten = (object) [
    'kode_tracking'         => 'TP-BAP-202612-002',
    'nama_instansi'         => 'BAPETEN',
    'nama_instansi_lengkap' => 'Badan Pengawas Tenaga Nuklir',
    'nama_jenis'            => 'KTUN',
    'nama_produk'           => 'CT Scan Unit B',
];
$skBapeten = (object) [
    'no_surat_kontrol'   => 'SK-BAP-02',
    'tgl_kunjungan'      => '2026-12-18',
    'nama_produk'        => 'CT Scan Unit B',
    'lokasi_tujuan'      => '',
    'petugas_regulatory' => 'Afyl',
    'pic_instansi'       => 'Pak Evaluator',
    'detail_data'        => 'Konsultasi berkas KTUN',
    'hasil_kunjungan'    => 'Dokumen proteksi radiasi OK',
    'tindak_lanjut'      => '',
    'status_kontrol'     => 'disetujui',
    'link_dokumen'       => '',
];
$skMsgBap = Md_tracking_perizinan::buildSuratKontrolWaMessage($trackingBapeten, $skBapeten, 'Afyl', 'https://office.visiyosindo.id/tracking_perizinan/detail/xyz');
assertEq(strpos($skMsgBap, 'SURAT KONTROL BAPETEN (KTUN)') !== false, true, 'sk wa header dynamic bapeten');
assertEq(strpos($skMsgBap, 'PIC / Evaluator BAPETEN') !== false, true, 'sk wa pic dynamic bapeten');
assertEq(stripos($skMsgBap, 'kemenkes') === false, true, 'sk wa bapeten has no hardcoded kemenkes');

// 5c. encodeKontrolDokumen & parseKontrolDokumen
$dokEnc = Md_tracking_perizinan::encodeKontrolDokumen(
    ['FSC + Equivalency Product', '', 'MSDS'],
    ['https://drive.google.com/file/fsc', '', 'https://drive.google.com/file/msds'],
    ['Sudah sesuai', '', 'Sudah Sesuai']
);
$dokParsed = Md_tracking_perizinan::parseKontrolDokumen($dokEnc);
assertEq(count($dokParsed), 2, 'kontrol dok count');
assertEq($dokParsed[0]['nama'], 'FSC + Equivalency Product', 'kontrol dok #1 nama');
assertEq($dokParsed[1]['hasil'], 'Sudah Sesuai', 'kontrol dok #2 hasil');

// 6. Regression: CI3 CI_Model resolves $this->db via __get() (isset($this->db) === false)
class FakeDbResult {
    private $rows;
    public function __construct($rows = []) { $this->rows = $rows; }
    public function num_rows() { return count($this->rows); }
}
class FakeCiDb {
    public $conn_id = true;
    public $db_debug = true;
    public $created = [];
    public $inserted = [];
    private $existing = [];
    public function initialize() {}
    public function escape($v) { return "'" . $v . "'"; }
    public function query($sql) {
        if (preg_match("/SHOW TABLES LIKE '([^']+)'/", $sql, $m)) {
            return new FakeDbResult(isset($this->existing[$m[1]]) ? [$m[1]] : []);
        }
        if (preg_match('/CREATE TABLE IF NOT EXISTS `([^`]+)`/', $sql, $m)) {
            $this->created[] = $m[1];
            $this->existing[$m[1]] = true;
            return true;
        }
        return true;
    }
    public function count_all($tbl) { return 0; }
    public function insert($tbl, $data) { $this->inserted[] = $tbl; return true; }
    public function insert_id() { return count($this->inserted); }
    public function error() { return ['code' => 0, 'message' => '']; }
}
$fakeDb = new FakeCiDb();
$fakeCi = new stdClass();
$fakeCi->db = $fakeDb;
function get_instance() { global $fakeCi; return $fakeCi; }
class FakeCiModelProxy extends Md_tracking_perizinan {
    public function __get($k) { return get_instance()->$k; }
}
$model = new FakeCiModelProxy();
// 7. mergeUniqueDocNames (case-insensitive dedup + sort)
$merged = Md_tracking_perizinan::mergeUniqueDocNames(
    [(object) ['nama_dokumen' => 'Certificate of Free Sale'], (object) ['nama_dokumen' => 'Data Administrasi']],
    [(object) ['nama_dokumen' => '  data   administrasi '], (object) ['nama_dokumen' => 'Brochure'], (object) ['nama_dokumen' => '']]
);
assertEq(count($merged), 3, 'merged unique doc names count');
assertEq($merged[0]->nama_dokumen, 'Brochure', 'merged sorted #1');
assertEq($merged[1]->nama_dokumen, 'Certificate of Free Sale', 'merged sorted #2');
assertEq($merged[2]->nama_dokumen, 'Data Administrasi', 'merged sorted #3');

assertEq(isset($model->db), false, 'CI3 model isset($this->db) is false');
assertEq(in_array('tp_instansi', $fakeDb->created, true), true, 'ensureTables created tp_instansi via __get');
assertEq(in_array('tp_tracking_histori', $fakeDb->created, true), true, 'ensureTables created tp_tracking_histori');
assertEq(in_array('tp_permintaan_internal', $fakeDb->created, true), true, 'ensureTables created tp_permintaan_internal');
assertEq(in_array('tp_permintaan_histori', $fakeDb->created, true), true, 'ensureTables created tp_permintaan_histori');
assertEq(count($fakeDb->created), 11, 'ensureTables created all 11 tables');
assertEq(in_array('tp_instansi', $fakeDb->inserted, true), true, 'initial master seeded');

// 8. summarizePermintaanInternal
$reqList = [
    (object) ['status_permintaan' => 'diminta'],
    (object) ['status_permintaan' => 'proses'],
    (object) ['status_permintaan' => 'diserahkan'],
    (object) ['status_permintaan' => 'revisi'],
    (object) ['status_permintaan' => 'diterima'],
];
$reqSum = Md_tracking_perizinan::summarizePermintaanInternal($reqList);
assertEq($reqSum['total'], 5, 'req summary total');
assertEq($reqSum['menunggu'], 2, 'req summary menunggu');
assertEq($reqSum['diserahkan'], 1, 'req summary diserahkan');
assertEq($reqSum['revisi'], 1, 'req summary revisi');
assertEq($reqSum['diterima'], 1, 'req summary diterima');
assertEq($reqSum['open'], 3, 'req summary open');

// 9. buildPermintaanInternalWaMessage & buildResponInternalWaMessage
$reqObj = (object) [
    'nama_dokumen'       => 'Dokumen Proteksi',
    'target_nama'        => 'Budi Teknisi',
    'requested_by_nama'  => 'Afil Regulatory',
    'tgl_target'         => '2026-12-25',
    'catatan_regulatory' => 'Mohon lampirkan hasil uji paparan radiasi dan denah ruangan',
    'catatan_internal'   => 'Sudah diupload lengkap dengan foto ruangan',
    'catatan_diskusi'    => 'Disepakati format PDF bertanda tangan',
    'link_dokumen'       => 'https://drive.google.com/file/d/proteksi123',
    'status_permintaan'  => 'diminta',
];
$reqWa = Md_tracking_perizinan::buildPermintaanInternalWaMessage(
    $tracking,
    $reqObj,
    'https://office.visiyosindo.id/tracking_perizinan/detail/abc#pane-permintaan',
    'Wajib memuat: 1. Denah proteksi radiasi, 2. Hasil uji kebocoran'
);
assertEq(strpos($reqWa, 'PERMINTAAN DOKUMEN PERIZINAN KE PIHAK INTERNAL') !== false, true, 'req wa header');
assertEq(strpos($reqWa, 'Dokumen Proteksi') !== false, true, 'req wa doc name');
assertEq(strpos($reqWa, 'Budi Teknisi') !== false, true, 'req wa target name');
assertEq(strpos($reqWa, 'Denah proteksi radiasi') !== false, true, 'req wa includes petunjuk');
assertEq(strpos($reqWa, 'Catatan Hasil Diskusi') !== false, true, 'req wa includes diskusi');

$reqObjRevisi = clone $reqObj;
$reqObjRevisi->status_permintaan = 'revisi';
$revWa = Md_tracking_perizinan::buildPermintaanInternalWaMessage($tracking, $reqObjRevisi, 'https://office.visiyosindo.id/tracking_perizinan/detail/abc#pane-permintaan');
assertEq(strpos($revWa, 'REVISI PERMINTAAN DOKUMEN PERIZINAN') !== false, true, 'rev wa header');

$respWa = Md_tracking_perizinan::buildResponInternalWaMessage($tracking, $reqObj, 'https://office.visiyosindo.id/tracking_perizinan/detail/abc#pane-permintaan');
assertEq(strpos($respWa, 'DOKUMEN INTERNAL TELAH DISERAHKAN') !== false, true, 'resp wa header');
assertEq(strpos($respWa, 'https://drive.google.com/file/d/proteksi123') !== false, true, 'resp wa includes link');
assertEq(strpos($respWa, 'Sudah diupload lengkap dengan foto ruangan') !== false, true, 'resp wa includes catatan internal');

// 10. REQ-IT-202612-006: Jenis dokumen options, 2-tier summary & WA builders
$jenisOpts = Md_tracking_perizinan::getJenisDokumenPermintaanOptions();
assertEq(count($jenisOpts), 5, '5 kategori dokumen utama');
assertEq(count($jenisOpts['Dokumen SOP']), 8, '8 sub-jenis SOP');
assertEq(in_array('SOP Pengukuran Radiasi Pada Gedung Bertingkat', $jenisOpts['Dokumen SOP'], true), true, 'SOP gedung bertingkat exists');

$reqList2 = [
    (object) ['status_permintaan' => 'diminta'],
    (object) ['status_permintaan' => 'menunggu_checker'],
    (object) ['status_permintaan' => 'revisi_checker'],
    (object) ['status_permintaan' => 'menunggu_regulatory'],
    (object) ['status_permintaan' => 'diterima'],
];
$sum2 = Md_tracking_perizinan::summarizePermintaanInternal($reqList2);
assertEq($sum2['menunggu_checker'], 1, 'summary menunggu_checker');
assertEq($sum2['menunggu_regulatory'], 1, 'summary menunggu_regulatory');
assertEq($sum2['revisi'], 1, 'summary revisi includes revisi_checker');
assertEq($sum2['open'], 2, 'summary open includes diminta + revisi_checker');

$standaloneReq = (object) [
    'kode_tiket'         => 'REQ-DOK-202612-001',
    'tim_tujuan'         => 'teknisi',
    'nama_dokumen'       => 'SOP uji fungsi',
    'target_nama'        => 'Rizki Sabtu Perdana',
    'checker_nama'       => 'Anggi Saputra',
    'checker_status'     => 'approved',
    'checker_catatan'    => 'Prosedur pengujian sudah sesuai standar uji kesesuaian',
    'requested_by_nama'  => 'Afylmardopila',
    'tgl_target'         => '2026-12-30',
    'catatan_regulatory' => 'Mohon sesuaikan dengan tipe alat X-Ray terbaru',
    'catatan_internal'   => 'Draft final sudah diupload ke Drive',
    'link_dokumen'       => 'https://drive.google.com/file/d/sop-uji-fungsi',
    'status_permintaan'  => 'menunggu_checker',
];
$grupVymWa = Md_tracking_perizinan::buildPermintaanGroupWaMessage($standaloneReq, null, 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal');
assertEq(strpos($grupVymWa, 'REQ-DOK-202612-001') !== false, true, 'grup VYM WA includes kode_tiket');
assertEq(strpos($grupVymWa, 'Anggi Saputra') !== false, true, 'grup VYM WA includes checker');

$checkerWa = Md_tracking_perizinan::buildCheckerNotifWaMessage($standaloneReq, null, 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal?scope=mine');
assertEq(strpos($checkerWa, 'PENGECEKAN DOKUMEN PERIZINAN (TAHAP 1)') !== false, true, 'checker WA header');
assertEq(strpos($checkerWa, 'https://drive.google.com/file/d/sop-uji-fungsi') !== false, true, 'checker WA includes drive link');

$regAfterCheckWa = Md_tracking_perizinan::buildResponInternalWaMessage(null, $standaloneReq, 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal');
assertEq(strpos($regAfterCheckWa, 'APPROVED TIM') !== false, true, 'reg WA reflects checker approval');

$grupIzinWa = Md_tracking_perizinan::buildApprovedGroupPerizinanWaMessage($standaloneReq, null, 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal');
assertEq(strpos($grupIzinWa, 'DISETUJUI & DITERIMA REGULATORY') !== false, true, 'grup perizinan WA header');
assertEq(strpos($grupIzinWa, 'https://drive.google.com/file/d/sop-uji-fungsi') !== false, true, 'grup perizinan WA includes download link');

// 9. buildHistoriProsesWaMessage
$hsObj = (object) [
    'tgl_proses' => '2026-12-28',
    'tahap'      => 'Submit ke BAPETEN',
    'keterangan' => 'Pengajuan Pernyataan Bukan Sumber Radiasi Pengion untuk Flat Panel Detector 4343Z Wireless CsI',
    'oleh_nama'  => 'Afylmardopila',
    'link_bukti' => 'https://drive.google.com/file/d/bukti-bapeten',
];
$hsWa = Md_tracking_perizinan::buildHistoriProsesWaMessage($tracking, $hsObj, 'Afylmardopila', 'https://office.visiyosindo.id/tracking_perizinan/detail/4jybb2');
assertEq(strpos($hsWa, 'UPDATE HISTORI PROSES PERIZINAN') !== false, true, 'histori WA header');
assertEq(strpos($hsWa, 'Submit ke BAPETEN') !== false, true, 'histori WA includes tahap');
assertEq(strpos($hsWa, '28-Dec-2026') !== false, true, 'histori WA includes tgl_proses');
assertEq(strpos($hsWa, 'https://drive.google.com/file/d/bukti-bapeten') !== false, true, 'histori WA includes link_bukti');
assertEq(strpos($hsWa, 'https://office.visiyosindo.id/tracking_perizinan/detail/4jybb2') !== false, true, 'histori WA includes detail url');

echo "ALL TRACKING PERIZINAN TESTS PASSED\n";
