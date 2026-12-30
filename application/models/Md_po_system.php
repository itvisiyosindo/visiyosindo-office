<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_po_system extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->ensureSchema();
    }

    /**
     * Pastikan kolom tambahan DP (persen / nominal) tersedia di tabel po_masuk
     */
    private function ensureSchema()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $db = $this->db;
        if (empty($db)) {
            return;
        }
        if (empty($db->conn_id)) {
            $db->initialize();
        }
        if (empty($db->conn_id)) {
            return;
        }
        $checked = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if ($this->db->table_exists('po_masuk')) {
            $colPay = $this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'sistem_pembayaran'")->row();
            if ($colPay && isset($colPay->Type) && stripos($colPay->Type, 'enum') !== false && stripos($colPay->Type, 'COD') === false) {
                @$this->db->query("ALTER TABLE `po_masuk` MODIFY COLUMN `sistem_pembayaran` VARCHAR(50) DEFAULT 'Cash'");
            }
            $colSp = $this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'status_proses'")->row();
            if ($colSp && isset($colSp->Type) && stripos($colSp->Type, 'enum') !== false) {
                @$this->db->query("ALTER TABLE `po_masuk` MODIFY COLUMN `status_proses` VARCHAR(50) DEFAULT 'BELUM DI PROSES'");
            }
            if (!$this->db->field_exists('cicilan_dp_tipe', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `cicilan_dp_tipe` VARCHAR(20) DEFAULT 'persen' AFTER `sistem_pembayaran`");
            }
            if (!$this->db->field_exists('cicilan_dp_nominal', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `cicilan_dp_nominal` DECIMAL(18,2) DEFAULT 0.00 AFTER `cicilan_dp_persen`");
            }
            if (!$this->db->field_exists('cro_alasan_terlambat', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `cro_alasan_terlambat` TEXT NULL DEFAULT NULL AFTER `cro_catatan`");
            }
            if (!$this->db->field_exists('acc_alasan_terlambat', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `acc_alasan_terlambat` TEXT NULL DEFAULT NULL AFTER `acc_catatan`");
            }
            if (!$this->db->field_exists('pajak_alasan_terlambat', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `pajak_alasan_terlambat` TEXT NULL DEFAULT NULL AFTER `pajak_catatan`");
            }
            if (!$this->db->field_exists('gm_alasan_terlambat', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `gm_alasan_terlambat` TEXT NULL DEFAULT NULL AFTER `gm_catatan`");
            }
            if (!$this->db->field_exists('id_member_afiliasi', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `id_member_afiliasi` INT NULL DEFAULT NULL");
            }
            if (!$this->db->field_exists('persen_komisi_afiliasi', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `persen_komisi_afiliasi` DECIMAL(5,2) NOT NULL DEFAULT 2.00");
            }
            if (!$this->db->field_exists('id_deal_afiliasi', 'po_masuk')) {
                @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `id_deal_afiliasi` INT NULL DEFAULT NULL");
            }

            // Kolom Release CRO -> Warehouse & Tracking Pengiriman Customer
            $releaseCols = [
                'release_wh_status'  => "VARCHAR(30) NOT NULL DEFAULT 'belum_release'",
                'release_wh_user_id' => "INT(11) NULL",
                'release_wh_date'    => "DATETIME NULL",
                'release_wh_catatan' => "TEXT NULL",
                'wh_proses_user_id'  => "INT(11) NULL",
                'wh_proses_date'     => "DATETIME NULL",
                'wh_kirim_date'      => "DATETIME NULL",
                'wh_ekspedisi'       => "VARCHAR(150) NULL",
                'wh_no_resi'         => "VARCHAR(120) NULL",
                'wh_terkirim_date'   => "DATETIME NULL",
                'wh_penerima_nama'   => "VARCHAR(150) NULL",
                'wh_catatan'         => "TEXT NULL",
                'wh_updated_by'      => "INT(11) NULL",
                'wh_updated_at'      => "DATETIME NULL",
                // Kolom Pause/Resume Timer CRO (Hold Pending Dokumen), Bukti Bayar CRO (Cash/DP), & Flag Produk Visilab
                'cro_timer_elapsed_sec'   => "INT(11) NOT NULL DEFAULT 0",
                'cro_timer_started_at'    => "DATETIME NULL",
                'cro_timer_paused_at'     => "DATETIME NULL",
                'doc_cro_bukti_bayar'     => "TEXT NULL",
                'cro_bukti_bayar_date'    => "DATETIME NULL",
                'cro_bukti_bayar_user_id' => "INT(11) NULL",
                'cro_bukti_bayar_catatan' => "TEXT NULL",
                'is_visilab'              => "TINYINT(1) NOT NULL DEFAULT 0",
                'is_proses_visilab'       => "TINYINT(1) NOT NULL DEFAULT 0",
                'visilab_notified_at'     => "DATETIME NULL",
                'visilab_notified_by'     => "INT(11) NULL",
                'visilab_jenis'           => "VARCHAR(30) NULL",
                'doc_visilab_pi'          => "TEXT NULL",
                'visilab_pi_date'         => "DATETIME NULL",
                'visilab_pi_user_id'      => "INT(11) NULL",
                'finance_bayar_status'    => "VARCHAR(30) NULL",
                'finance_bayar_jenis'     => "VARCHAR(20) NULL",
                'finance_bayar_nominal'   => "DECIMAL(15,2) NULL",
                'finance_bayar_user_id'   => "INT(11) NULL",
                'finance_bayar_date'      => "DATETIME NULL",
                'finance_bayar_catatan'   => "TEXT NULL",
                'doc_finance_bukti_mutasi' => "TEXT NULL",
                'visilab_ops_json'        => "TEXT NULL",
                'doc_gudang_dokumentasi'  => "TEXT NULL",
                // Kolom Tujuan Release PO Jasa (Warehouse / Ticketing / Instalasi + Mode Perapian Arsip) & Pembatalan PO Belum DP
                'release_target'          => "VARCHAR(30) NOT NULL DEFAULT 'warehouse'",
                'release_sub_target'      => "VARCHAR(30) NULL",
                'release_mode'            => "VARCHAR(20) NOT NULL DEFAULT 'baru'",
                'release_tiket_id'        => "INT(11) NULL",
                'release_tiket_kode'      => "VARCHAR(64) NULL",
                'release_jadwal_id'       => "INT(11) NULL",
                'release_jadwal_kode'     => "VARCHAR(64) NULL",
                'release_teknisi_status'  => "VARCHAR(30) NULL",
                'release_teknisi_user_id' => "INT(11) NULL",
                'release_teknisi_date'    => "DATETIME NULL",
                'release_teknisi_catatan' => "TEXT NULL",
                'batal_user_id'           => "INT(11) NULL",
                'batal_date'              => "DATETIME NULL",
                'batal_alasan'            => "TEXT NULL",
                'revisi_gm_user_id'       => "INT(11) NULL",
                'revisi_gm_date'          => "DATETIME NULL",
                'revisi_gm_alasan'        => "TEXT NULL",
            ];
            foreach ($releaseCols as $colName => $colDef) {
                $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE " . $this->db->escape($colName));
                if (!$chk || $chk->num_rows() === 0) {
                    @$this->db->query("ALTER TABLE `po_masuk` ADD COLUMN `{$colName}` {$colDef}");
                }
            }
        }

        // Kolom pemenuhan parsial per item (Qty Ready vs Sisa Inden dalam 1 baris barang)
        if ($this->db->table_exists('po_masuk_item')) {
            $chkQtyReady = @$this->db->query("SHOW COLUMNS FROM `po_masuk_item` LIKE 'qty_ready'");
            if (!$chkQtyReady || $chkQtyReady->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `po_masuk_item` ADD COLUMN `qty_ready` DECIMAL(12,2) NULL DEFAULT NULL AFTER `status_item`");
            }
        }

        $chkDocPwTbl = @$this->db->query("SHOW TABLES LIKE 'po_doc_password_settings'");
        if (!$chkDocPwTbl || $chkDocPwTbl->num_rows() === 0) {
            @$this->db->query("
                CREATE TABLE IF NOT EXISTS `po_doc_password_settings` (
                    `tier` VARCHAR(20) NOT NULL,
                    `password_hash` VARCHAR(255) NOT NULL,
                    `password_enc` TEXT NULL DEFAULT NULL,
                    `updated_by` INT(11) NULL DEFAULT NULL,
                    `updated_by_nama` VARCHAR(150) NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`tier`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
            ");
            unset($this->db->data_cache['table_names']);
        } else {
            $chkEncCol = @$this->db->query("SHOW COLUMNS FROM `po_doc_password_settings` LIKE 'password_enc'");
            if (!$chkEncCol || $chkEncCol->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `po_doc_password_settings` ADD COLUMN `password_enc` TEXT NULL DEFAULT NULL AFTER `password_hash`");
                unset($this->db->data_cache['field_names']['po_doc_password_settings']);
            }
        }

        $this->db->db_debug = $origDebug;
    }

    public function hasReleaseWhColumns()
    {
        static $hasCols = null;
        if ($hasCols !== null) {
            return $hasCols;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'release_wh_status'");
        $hasCols = ($chk && $chk->num_rows() > 0);
        return $hasCols;
    }

    public function hasWorkflowEnhancementColumns()
    {
        static $hasEnh = null;
        if ($hasEnh !== null) {
            return $hasEnh;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'doc_cro_bukti_bayar'");
        $hasEnh = ($chk && $chk->num_rows() > 0);
        return $hasEnh;
    }

    public function hasProsesVisilabColumns()
    {
        static $hasVis = null;
        if ($hasVis !== null) {
            return $hasVis;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'is_proses_visilab'");
        $hasVis = ($chk && $chk->num_rows() > 0);
        return $hasVis;
    }

    public function hasFinanceBayarColumns()
    {
        static $hasFin = null;
        if ($hasFin !== null) {
            return $hasFin;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'finance_bayar_status'");
        $hasFin = ($chk && $chk->num_rows() > 0);
        return $hasFin;
    }

    public function hasReleaseJasaColumns()
    {
        static $hasRelJasa = null;
        if ($hasRelJasa !== null) {
            return $hasRelJasa;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'release_target'");
        $hasRelJasa = ($chk && $chk->num_rows() > 0);
        return $hasRelJasa;
    }

    public function hasBatalColumns()
    {
        static $hasBatal = null;
        if ($hasBatal !== null) {
            return $hasBatal;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'batal_user_id'");
        $hasBatal = ($chk && $chk->num_rows() > 0);
        return $hasBatal;
    }

    public function hasRevisiGmColumns()
    {
        static $hasRevGm = null;
        if ($hasRevGm !== null) {
            return $hasRevGm;
        }
        $chk = @$this->db->query("SHOW COLUMNS FROM `po_masuk` LIKE 'revisi_gm_user_id'");
        $hasRevGm = ($chk && $chk->num_rows() > 0);
        return $hasRevGm;
    }

    /**
     * Deteksi indikasi item barang/layanan milik unit Visilab berdasarkan kata kunci
     */
    public static function isItemNameVisilab($namaBarang, $tipeBarang = '')
    {
        $text = trim((string)$namaBarang . ' ' . (string)$tipeBarang);
        if ($text === '') {
            return false;
        }
        return (bool)preg_match('/\b(visilab|kalibrasi|ukes|uji\s*kesesuaian|upar|uji\s*paparan|uji\s*kebocoran|uji\s*fungsi|pengujian|tld|dosimetri|dosimeter|osld|paparan\s*radiasi|kalibrator|film\s*badge|soca|surveymeter|survey\s*meter|bapeten|perizinan\s*radiasi|ppr)\b/i', $text);
    }

    /**
     * Deteksi apakah PO terindikasi milik unit Visilab (flag, pengaju Visilab, keterangan, atau rincian item)
     */
    public static function hasPoVisilabHint($po, $items = [])
    {
        if (!$po) {
            return false;
        }
        if (!empty($po->is_proses_visilab) || !empty($po->is_visilab)) {
            return true;
        }
        if (
            (int)($po->id_sales ?? 0) === 754 ||
            stripos((string)($po->nama_sales ?? ''), 'visilab') !== false ||
            stripos((string)($po->jabatan_pembuat ?? ''), 'visilab') !== false
        ) {
            return true;
        }
        if (self::isItemNameVisilab(trim((string)($po->keterangan ?? '') . ' ' . (string)($po->no_po ?? '') . ' ' . (string)($po->nama_customer ?? '')))) {
            return true;
        }
        foreach ((array)$items as $it) {
            $nama = is_object($it) ? ($it->nama_barang ?? '') : ($it['nama_barang'] ?? '');
            $tipe = is_object($it) ? ($it->tipe_barang ?? '') : ($it['tipe_barang'] ?? '');
            $cat  = is_object($it) ? ($it->catatan ?? '') : ($it['catatan'] ?? '');
            if (self::isItemNameVisilab($nama, trim((string)$tipe . ' ' . (string)$cat))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Deteksi PO Penjualan Kantor (Kantor Pusat / CRO: Yolanda, Bob Ariyos, Buldani, CRO, Agata).
     */
    public static function isPoPenjualanKantor($po)
    {
        if (!is_object($po)) {
            return false;
        }
        if (!empty($po->is_visilab) || !empty($po->is_proses_visilab)) {
            return false;
        }
        $namaSales = strtolower(trim((string)($po->nama_sales ?? '')));
        if (strpos($namaSales, 'after sales') !== false || strpos($namaSales, 'teknisi') !== false || strpos($namaSales, 'visilab') !== false) {
            return false;
        }
        $idSales = (int)($po->id_sales ?? 0);
        if (in_array($idSales, [105, 745, 754, 755, 737], true)) {
            return false;
        }
        if (in_array($idSales, [33, 54, 72, 77, 725, 747], true)) {
            return true;
        }
        if ($namaSales === '' || strpos($namaSales, 'tamrin') !== false || strpos($namaSales, 'nurdiansyah') !== false) {
            return false;
        }
        return (bool)preg_match('/kantor\s*pusat|\bcro\b|customer\s*relation|yolanda|bob\s*ariyos|buldani|syarifah|agata/i', $namaSales);
    }

    /**
     * Sembunyikan angka PO Penjualan Kantor (tampil "Rp xxxx") bagi Personal Marketing
     * (bukan Admin/CRO/Eksekutif/GM/Director/Head Regional).
     */
    public static function shouldHidePoNominalForUser($po, $penggunaId, $isTeamMarketing, $isPrivileged = false)
    {
        if (!self::isPoPenjualanKantor($po)) {
            return false;
        }
        $uid = (int)$penggunaId;
        if ($isPrivileged || in_array($uid, [33, 54, 72, 77, 725], true)) {
            return false;
        }
        return (bool)$isTeamMarketing || in_array($uid, [105, 745], true);
    }

    /**
     * Klasifikasi tier password dokumen Invoice/PI berdasarkan tanda marketing PO:
     * - 'khusus': Marketing Bob Ariyos / Yolanda / CRO
     * - 'umum'  : Selain tanda marketing di atas
     */
    public static function getInvoicePasswordTier($po)
    {
        if (!is_object($po)) {
            return 'umum';
        }
        $namaSales = strtolower(trim((string)($po->nama_sales ?? '')));
        if (strpos($namaSales, 'after sales') !== false || strpos($namaSales, 'teknisi') !== false) {
            return 'umum';
        }
        $idSales = (int)($po->id_sales ?? 0);
        if (in_array($idSales, [54, 33, 69, 744, 725, 72, 747], true)) {
            return 'khusus';
        }
        if ($namaSales !== '' && preg_match('/bob\s*ariyos|yolanda|\bcro\b|customer\s*relation|syarifah/i', $namaSales)) {
            return 'khusus';
        }
        return 'umum';
    }

    private static function getDocPasswordCipherKey()
    {
        $appKey = function_exists('config_item') ? (string)config_item('encryption_key') : '';
        return hash('sha256', $appKey . '|visiyosindo_po_doc_pw_v1', true);
    }

    public static function encryptDocPasswordPlain($plain)
    {
        $plain = (string)$plain;
        if ($plain === '') {
            return null;
        }
        $key = self::getDocPasswordCipherKey();
        $iv  = random_bytes(16);
        if (function_exists('openssl_encrypt')) {
            $raw = openssl_encrypt($plain, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
            if ($raw !== false) {
                return 'v1:' . base64_encode($iv . $raw);
            }
        }
        // Fallback jika ekstensi openssl tidak aktif: XOR keystream berbasis HMAC-SHA256 + MAC
        $cipher = '';
        $len    = strlen($plain);
        for ($i = 0; $i < $len; $i += 32) {
            $block  = substr($plain, $i, 32);
            $stream = hash_hmac('sha256', $iv . pack('N', (int)($i / 32)), $key, true);
            $cipher .= ($block ^ substr($stream, 0, strlen($block)));
        }
        $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
        return 'v2:' . base64_encode($iv . $mac . $cipher);
    }

    public static function decryptDocPasswordPlain($encoded)
    {
        $encoded = trim((string)$encoded);
        if ($encoded === '') {
            return null;
        }
        $key = self::getDocPasswordCipherKey();
        if (strpos($encoded, 'v2:') === 0) {
            $bin = base64_decode(substr($encoded, 3), true);
            if ($bin === false || strlen($bin) <= 48) {
                return null;
            }
            $iv     = substr($bin, 0, 16);
            $mac    = substr($bin, 16, 32);
            $cipher = substr($bin, 48);
            $calc   = hash_hmac('sha256', $iv . $cipher, $key, true);
            if (!hash_equals($mac, $calc)) {
                return null;
            }
            $plain = '';
            $len   = strlen($cipher);
            for ($i = 0; $i < $len; $i += 32) {
                $block  = substr($cipher, $i, 32);
                $stream = hash_hmac('sha256', $iv . pack('N', (int)($i / 32)), $key, true);
                $plain .= ($block ^ substr($stream, 0, strlen($block)));
            }
            return $plain;
        }
        if (!function_exists('openssl_decrypt')) {
            return null;
        }
        $b64 = (strpos($encoded, 'v1:') === 0) ? substr($encoded, 3) : $encoded;
        $bin = base64_decode($b64, true);
        if ($bin === false || strlen($bin) <= 16) {
            return null;
        }
        $iv  = substr($bin, 0, 16);
        $raw = substr($bin, 16);
        $dec = openssl_decrypt($raw, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
        return ($dec === false) ? null : $dec;
    }

    private function hasDocPasswordTable()
    {
        $chk = @$this->db->query("SHOW TABLES LIKE 'po_doc_password_settings'");
        return ($chk && $chk->num_rows() > 0);
    }

    public function getDocPasswordSettings($includePlainTiers = [])
    {
        $out = ['khusus' => null, 'umum' => null];
        if (!$this->hasDocPasswordTable()) {
            return $out;
        }
        $rows = $this->db->get('po_doc_password_settings')->result();
        foreach ($rows as $row) {
            if (array_key_exists($row->tier, $out)) {
                $row->password_plain = in_array($row->tier, (array)$includePlainTiers, true)
                    ? self::decryptDocPasswordPlain($row->password_enc ?? '')
                    : null;
                $out[$row->tier] = $row;
            }
        }
        return $out;
    }

    public function saveDocPassword($tier, $plainPassword, $userId, $userName)
    {
        if (!in_array($tier, ['khusus', 'umum'], true) || trim((string)$plainPassword) === '') {
            return false;
        }
        if (!$this->hasDocPasswordTable()) {
            return false;
        }
        $hash = password_hash((string)$plainPassword, PASSWORD_DEFAULT);
        $enc  = self::encryptDocPasswordPlain((string)$plainPassword);
        $now  = date('Y-m-d H:i:s');
        $exists = $this->db->where('tier', $tier)->get('po_doc_password_settings')->row();
        $data = [
            'password_hash'   => $hash,
            'updated_by'      => (int)$userId,
            'updated_by_nama' => (string)$userName,
            'updated_at'      => $now,
        ];
        $chkEncCol = @$this->db->query("SHOW COLUMNS FROM `po_doc_password_settings` LIKE 'password_enc'");
        if ($chkEncCol && $chkEncCol->num_rows() > 0) {
            $data['password_enc'] = $enc;
        }
        if ($exists) {
            return (bool)$this->db->where('tier', $tier)->update('po_doc_password_settings', $data);
        }
        $data['tier'] = $tier;
        return (bool)$this->db->insert('po_doc_password_settings', $data);
    }

    public function verifyDocPassword($tier, $plainPassword)
    {
        if (!in_array($tier, ['khusus', 'umum'], true) || (string)$plainPassword === '') {
            return false;
        }
        if (!$this->hasDocPasswordTable()) {
            return false;
        }
        $row = $this->db->where('tier', $tier)->get('po_doc_password_settings')->row();
        if (!$row || empty($row->password_hash)) {
            return false;
        }
        return password_verify((string)$plainPassword, (string)$row->password_hash);
    }

    /**
     * Rekomendasikan jenis PO Visilab (jasa, barang, tld, tld_soca) dari daftar item & keterangan
     */
    public static function detectVisilabJenis($items = [], $keterangan = '')
    {
        $parts = [(string)$keterangan];
        foreach ((array)$items as $it) {
            if (is_object($it)) {
                $parts[] = ($it->nama_barang ?? '') . ' ' . ($it->tipe_barang ?? '') . ' ' . ($it->catatan ?? '');
            } elseif (is_array($it)) {
                $parts[] = ($it['nama_barang'] ?? '') . ' ' . ($it['tipe_barang'] ?? '') . ' ' . ($it['catatan'] ?? '');
            }
        }
        $hay = implode(' ', $parts);
        if (preg_match('/\bsoca\b/i', $hay)) {
            return 'tld_soca';
        }
        if (preg_match('/\b(tld|film\s*badge|dosimetri)\b/i', $hay)) {
            return 'tld';
        }
        if (preg_match('/\b(kalibrasi|ukes|uji\s*kesesuaian|upar|uji\s*paparan|paparan\s*radiasi|pengujian|jasa)\b/i', $hay)) {
            return 'jasa';
        }
        return 'barang';
    }

    /**
     * Label human-readable jenis PO Visilab
     */
    public static function getVisilabJenisLabel($jenis)
    {
        $map = [
            'jasa'     => 'Jasa (Kalibrasi / UKES / UPAR)',
            'barang'   => 'Barang Unit Visilab',
            'tld'      => 'Barang — TLD',
            'tld_soca' => 'Barang — TLD Soca Mata',
        ];
        return $map[$jenis] ?? 'Unit Visilab';
    }

    /**
     * Apakah PO menggunakan sistem pembayaran DP / Cash yang mewajibkan bukti pembayaran sebelum diproses penuh
     */
    public static function isRequiresPaymentBeforeProcess($po)
    {
        if (!$po) {
            return false;
        }
        $pay = strtolower(trim((string)($po->sistem_pembayaran ?? '')));
        if ($pay === '' || $pay === 'cod' || $pay === 'tempo') {
            return false;
        }
        if ($pay === 'cash' || $pay === 'cicilan' || $pay === 'dp' || strpos($pay, 'cash') !== false || strpos($pay, 'dp') !== false) {
            return true;
        }
        return false;
    }

    /**
     * Apakah pembayaran PO sudah disetujui Team Accounting / Finance (Lunas atau DP).
     * Backward-compatible: data lama dengan doc_cro_bukti_bayar dan finance_bayar_status NULL dianggap sudah sah.
     */
    public static function isPaymentProofApproved($po)
    {
        if (!$po) {
            return false;
        }
        $finSt = strtolower(trim((string)($po->finance_bayar_status ?? '')));
        if ($finSt === 'disetujui') {
            return true;
        }
        if (!empty($po->doc_cro_bukti_bayar) && $finSt === '') {
            return true;
        }
        return false;
    }

    /**
     * Jenis approval pembayaran Accounting: 'lunas', 'dp', atau '' (belum/legacy)
     */
    public static function getPaymentApprovalJenis($po)
    {
        if (!$po || !self::isPaymentProofApproved($po)) {
            return '';
        }
        $jenis = strtolower(trim((string)($po->finance_bayar_jenis ?? '')));
        return in_array($jenis, ['lunas', 'dp'], true) ? $jenis : '';
    }

    /**
     * Label singkat status approval pembayaran Accounting ('LUNAS', 'DP', 'DANA MASUK')
     */
    public static function getPaymentApprovalLabel($po)
    {
        $jenis = self::getPaymentApprovalJenis($po);
        if ($jenis === 'lunas') {
            return 'LUNAS';
        }
        if ($jenis === 'dp') {
            return 'DP';
        }
        return 'DANA MASUK';
    }

    /**
     * Apakah Bukti Pembayaran sudah diupload namun masih menunggu approval Finance (Pak Dirangga)
     */
    public static function isPaymentProofPendingFinance($po)
    {
        if (!$po || empty($po->doc_cro_bukti_bayar)) {
            return false;
        }
        return strtolower(trim((string)($po->finance_bayar_status ?? ''))) === 'menunggu_approval';
    }

    /**
     * Apakah PO saat ini sedang menunggu pembayaran / approval bukti bayar Finance (pasca-ACC Final untuk DP / Cash)
     */
    public static function isWaitingPayment($po)
    {
        if (!$po) {
            return false;
        }
        $gmAcc = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $sp    = strtoupper(trim((string)($po->status_proses ?? '')));
        return ($gmAcc && $sp === 'MENUNGGU PEMBAYARAN' && !self::isPaymentProofApproved($po));
    }

    /**
     * Apakah PO terkunci dari Release / Pengiriman Warehouse karena pembayaran Cash/DP belum di-approve Finance (Pak Dirangga)
     */
    public static function isPaymentBlockingWarehouse($po)
    {
        if (!$po) {
            return false;
        }
        if (self::isWaitingPayment($po)) {
            return true;
        }
        return self::isRequiresPaymentBeforeProcess($po) && !self::isPaymentProofApproved($po);
    }

    /**
     * Apakah PO dibatalkan (khususnya pembatalan pasca-verif GM karena DP/pembayaran belum diterima)
     */
    public static function isPoCancelled($po)
    {
        if (!$po) {
            return false;
        }
        $sp = strtoupper(trim((string)($po->status_proses ?? '')));
        return ($sp === 'DIBATALKAN' || !empty($po->batal_date));
    }

    /**
     * Validasi apakah PO yang sudah diverifikasi GM tetapi DP/pembayarannya belum diterima boleh dibatalkan.
     * Mengembalikan ['allowed' => bool, 'reason' => string].
     */
    public static function canCancelUnpaidPo($po, array $ctx = [])
    {
        if (!$po) {
            return ['allowed' => false, 'reason' => 'Data PO tidak ditemukan.'];
        }
        if (self::isPoCancelled($po) || strtolower(trim((string)($po->status ?? ''))) === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak') {
            return ['allowed' => false, 'reason' => 'PO ini sudah berstatus ditolak / dibatalkan.'];
        }

        $isGmApproved = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        if (!$isGmApproved) {
            return ['allowed' => false, 'reason' => 'PO belum diverifikasi GM (dapat langsung ditolak/diedit pada alur verifikasi normal).'];
        }

        $isWaitingPay = self::isWaitingPayment($po) || self::isRequiresPaymentBeforeProcess($po);
        if (!$isWaitingPay) {
            return ['allowed' => false, 'reason' => 'Opsi pembatalan ini khusus untuk PO dengan pembayaran DP / Cash yang belum diterima.'];
        }

        if (self::isPaymentProofApproved($po)) {
            return ['allowed' => false, 'reason' => 'Pembayaran PO sudah di-approve Accounting/Finance sehingga tidak dapat dibatalkan dengan opsi DP belum diterima.'];
        }

        $relTarget = self::getReleaseTarget($po);
        $relStatus = !empty($po->release_wh_status) ? strtolower(trim((string)$po->release_wh_status)) : 'belum_release';
        if ($relTarget === 'warehouse' && in_array($relStatus, ['dalam_pengiriman', 'terkirim'], true)) {
            return ['allowed' => false, 'reason' => 'PO sudah dalam pengiriman / terkirim oleh Warehouse sehingga tidak dapat dibatalkan.'];
        }

        $canActor = !empty($ctx['can_cro']) || !empty($ctx['can_gm']) || !empty($ctx['can_mgr_visilab']) || !empty($ctx['is_admin']);
        if (!$canActor) {
            return ['allowed' => false, 'reason' => 'Hanya CRO, GM / Manager Visilab, atau Administrator yang berhak membatalkan PO yang DP-nya belum diterima.'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Validasi apakah PO yang sudah disetujui GM / Manager Visilab boleh dibuka kembali untuk revisi.
     * Mengembalikan ['allowed' => bool, 'reason' => string].
     */
    public static function canRevisiPostGmPo($po, array $ctx = [])
    {
        if (!$po) {
            return ['allowed' => false, 'reason' => 'Data PO tidak ditemukan.'];
        }
        if (self::isPoCancelled($po) || strtolower(trim((string)($po->status ?? ''))) === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak') {
            return ['allowed' => false, 'reason' => 'PO yang sudah ditolak / dibatalkan tidak dapat dibuka revisi pasca-GM.'];
        }

        $isGmApproved = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        if (!$isGmApproved) {
            return ['allowed' => false, 'reason' => 'PO belum disetujui GM / Manager Visilab (dapat langsung diedit pada alur normal).'];
        }

        $isVisilabFlow = !empty($po->is_proses_visilab);
        $canActor = !empty($ctx['can_cro'])
            || !empty($ctx['can_gm'])
            || !empty($ctx['can_mgr_visilab'])
            || !empty($ctx['is_admin'])
            || ($isVisilabFlow && !empty($ctx['can_admin_visilab']));

        if (!$canActor) {
            return ['allowed' => false, 'reason' => 'Hanya CRO, GM / Manager Visilab, atau Administrator yang berhak membuka revisi PO pasca-approval GM.'];
        }

        return ['allowed' => true, 'reason' => ''];
    }

    /**
     * Tujuan release PO: 'warehouse' (default), 'ticketing', atau 'instalasi'
     */
    public static function getReleaseTarget($po)
    {
        $raw = is_object($po) ? strtolower(trim((string)($po->release_target ?? ''))) : '';
        if (in_array($raw, ['ticketing', 'instalasi', 'warehouse'], true)) {
            return $raw;
        }
        return 'warehouse';
    }

    /**
     * Ringkasan label & metadata status release PO untuk daftar & detail PO
     */
    public static function getReleaseMeta($po)
    {
        $target    = self::getReleaseTarget($po);
        $subTarget = is_object($po) ? strtolower(trim((string)($po->release_sub_target ?? ''))) : '';
        $mode      = is_object($po) ? strtolower(trim((string)($po->release_mode ?? 'baru'))) : 'baru';
        $relStatus = (is_object($po) && !empty($po->release_wh_status)) ? strtolower(trim((string)$po->release_wh_status)) : 'belum_release';
        $tknStatus = is_object($po) ? strtolower(trim((string)($po->release_teknisi_status ?? ''))) : '';
        $isArsip   = ($mode === 'arsip');

        $subLabelMap = [
            'teknisi'         => 'Teknisi',
            'visilab'         => 'Visilab',
            'teknisi_visilab' => 'Teknisi & Visilab',
        ];
        $subLabel = $subLabelMap[$subTarget] ?? ($target === 'instalasi' ? 'Teknisi / Visilab' : 'Teknisi');

        if ($relStatus === 'belum_release') {
            return [
                'target'       => $target,
                'sub_target'   => $subTarget,
                'sub_label'    => $subLabel,
                'mode'         => $mode,
                'is_arsip'     => false,
                'status'       => 'belum_release',
                'is_released'  => false,
                'is_done'      => false,
                'short_label'  => 'Belum Release',
                'banner_title' => 'Belum Di-Release (Warehouse / Ticketing / Instalasi)',
                'badge_class'  => 'po-b-slate',
                'banner_class' => 'is-belum',
                'badge_bg'     => '#64748b',
                'icon'         => 'fas fa-clock',
            ];
        }

        if ($target === 'ticketing') {
            if ($tknStatus === 'ditolak') {
                return [
                    'target'       => 'ticketing',
                    'sub_target'   => $subTarget,
                    'sub_label'    => $subLabel,
                    'mode'         => $mode,
                    'is_arsip'     => $isArsip,
                    'status'       => $relStatus,
                    'is_released'  => true,
                    'is_done'      => false,
                    'short_label'  => 'Ticketing Ditolak',
                    'banner_title' => 'APPROVAL TICKETING DITOLAK ' . strtoupper($subLabel),
                    'badge_class'  => 'po-b-red',
                    'banner_class' => 'is-belum',
                    'badge_bg'     => '#dc2626',
                    'icon'         => 'fas fa-times-circle',
                ];
            }
            if ($relStatus === 'terkirim' || $tknStatus === 'selesai' || $isArsip) {
                return [
                    'target'       => 'ticketing',
                    'sub_target'   => $subTarget,
                    'sub_label'    => $subLabel,
                    'mode'         => $mode,
                    'is_arsip'     => $isArsip,
                    'status'       => 'terkirim',
                    'is_released'  => true,
                    'is_done'      => true,
                    'short_label'  => $isArsip ? 'Ticketing Selesai (Arsip)' : 'Ticketing Selesai',
                    'banner_title' => $isArsip ? 'PERAPIAN ARSIP: TERTAUT KE SISTEM TICKETING (SELESAI)' : 'SISTEM TICKETING SELESAI',
                    'badge_class'  => 'po-b-green',
                    'banner_class' => 'is-terkirim',
                    'badge_bg'     => '#16a34a',
                    'icon'         => 'fas fa-ticket-alt',
                ];
            }
            if ($relStatus === 'diproses_gudang' || $tknStatus === 'disetujui') {
                return [
                    'target'       => 'ticketing',
                    'sub_target'   => $subTarget,
                    'sub_label'    => $subLabel,
                    'mode'         => $mode,
                    'is_arsip'     => false,
                    'status'       => 'diproses_gudang',
                    'is_released'  => true,
                    'is_done'      => false,
                    'short_label'  => 'Ticketing Approved',
                    'banner_title' => 'TICKETING DISETUJUI ' . strtoupper($subLabel) . ' (SUPPORT TICKETING AKTIF)',
                    'badge_class'  => 'po-b-sky',
                    'banner_class' => 'is-kirim',
                    'badge_bg'     => '#0284c7',
                    'icon'         => 'fas fa-ticket-alt',
                ];
            }
            return [
                'target'       => 'ticketing',
                'sub_target'   => $subTarget,
                'sub_label'    => $subLabel,
                'mode'         => $mode,
                'is_arsip'     => false,
                'status'       => 'released',
                'is_released'  => true,
                'is_done'      => false,
                'short_label'  => 'Ticketing (Tunggu Teknisi)',
                'banner_title' => 'RELEASED KE SISTEM TICKETING — MENUNGGU APPROVAL ' . strtoupper($subLabel),
                'badge_class'  => 'po-b-amber',
                'banner_class' => 'is-diproses',
                'badge_bg'     => '#d97706',
                'icon'         => 'fas fa-ticket-alt',
            ];
        }

        if ($target === 'instalasi') {
            if ($relStatus === 'terkirim' || $tknStatus === 'selesai' || $isArsip) {
                return [
                    'target'       => 'instalasi',
                    'sub_target'   => $subTarget,
                    'sub_label'    => $subLabel,
                    'mode'         => $mode,
                    'is_arsip'     => $isArsip,
                    'status'       => 'terkirim',
                    'is_released'  => true,
                    'is_done'      => true,
                    'short_label'  => $isArsip ? 'Instalasi Selesai (Arsip)' : 'Instalasi Selesai',
                    'banner_title' => $isArsip ? 'PERAPIAN ARSIP: TERTAUT KE SISTEM INSTALASI (SELESAI)' : 'PROSES SISTEM INSTALASI SELESAI',
                    'badge_class'  => 'po-b-green',
                    'banner_class' => 'is-terkirim',
                    'badge_bg'     => '#16a34a',
                    'icon'         => 'fas fa-tools',
                ];
            }
            if ($relStatus === 'diproses_gudang' || $tknStatus === 'disetujui') {
                return [
                    'target'       => 'instalasi',
                    'sub_target'   => $subTarget,
                    'sub_label'    => $subLabel,
                    'mode'         => $mode,
                    'is_arsip'     => false,
                    'status'       => 'diproses_gudang',
                    'is_released'  => true,
                    'is_done'      => false,
                    'short_label'  => 'Open Instalasi (' . $subLabel . ')',
                    'banner_title' => 'OPEN SISTEM INSTALASI (' . strtoupper($subLabel) . ')',
                    'badge_class'  => 'po-b-sky',
                    'banner_class' => 'is-kirim',
                    'badge_bg'     => '#0284c7',
                    'icon'         => 'fas fa-tools',
                ];
            }
            return [
                'target'       => 'instalasi',
                'sub_target'   => $subTarget,
                'sub_label'    => $subLabel,
                'mode'         => $mode,
                'is_arsip'     => false,
                'status'       => 'released',
                'is_released'  => true,
                'is_done'      => false,
                'short_label'  => 'Instalasi (' . $subLabel . ')',
                'banner_title' => 'RELEASED KE SISTEM INSTALASI — GRUP ' . strtoupper($subLabel),
                'badge_class'  => 'po-b-purple',
                'banner_class' => '',
                'badge_bg'     => '#7c3aed',
                'icon'         => 'fas fa-tools',
            ];
        }

        // Default: Warehouse
        $whMap = [
            'released'         => ['Released ke WH', 'NOTICE RELEASE: CRO ➔ WAREHOUSE (Menunggu Diproses Gudang)', 'po-b-indigo', '', '#4f46e5', 'fas fa-paper-plane', false],
            'diproses_gudang'  => ['Diproses Gudang', 'SEDANG DIPROSES / PACKING OLEH WAREHOUSE', 'po-b-amber', 'is-diproses', '#d97706', 'fas fa-box-open', false],
            'dalam_pengiriman' => ['Pengiriman', 'DALAM PENGIRIMAN KE CUSTOMER', 'po-b-sky', 'is-kirim', '#0284c7', 'fas fa-truck', false],
            'terkirim'         => ['Terkirim', 'TERKIRIM / SUDAH DITERIMA CUSTOMER', 'po-b-green', 'is-terkirim', '#16a34a', 'fas fa-check-double', true],
        ];
        $m = $whMap[$relStatus] ?? $whMap['released'];
        return [
            'target'       => 'warehouse',
            'sub_target'   => '',
            'sub_label'    => 'Warehouse',
            'mode'         => 'baru',
            'is_arsip'     => false,
            'status'       => $relStatus,
            'is_released'  => true,
            'is_done'      => $m[6],
            'short_label'  => $m[0],
            'banner_title' => $m[1],
            'badge_class'  => $m[2],
            'banner_class' => $m[3],
            'badge_bg'     => $m[4],
            'icon'         => $m[5],
        ];
    }

    /**
     * Apakah KTP User untuk PO TLD sudah dilengkapi (status diterima atau file/link terlampir)
     */
    public static function isTldKtpComplete($po)
    {
        if (!$po || empty($po->visilab_ops_json)) {
            return false;
        }
        $ops = is_array($po->visilab_ops_json) ? $po->visilab_ops_json : json_decode((string)$po->visilab_ops_json, true);
        if (!is_array($ops)) {
            return false;
        }
        return (($ops['ktp_status'] ?? '') === 'diterima') || !empty($ops['ktp_link']);
    }

    /**
     * Validasi ketat SOP Visilab saat CRO menyetujui / mengalihkan PO ke jalur Visilab.
     * Mengembalikan pesan error (string) jika melanggar aturan, atau null jika valid.
     */
    public static function validateVisilabCroRules($po, $visilabJenis, $customerTipe, $spStatus, $ktpComplete = false)
    {
        $visilabJenis = strtolower(trim((string)$visilabJenis));
        $customerTipe = strtolower(trim((string)$customerTipe));
        $spStatus     = strtolower(trim((string)$spStatus));
        $payRaw       = trim((string)($po->sistem_pembayaran ?? ''));
        $isTld        = in_array($visilabJenis, ['tld', 'tld_soca'], true);

        if (!in_array($customerTipe, ['swasta', 'rsud'], true)) {
            return 'Kategori Customer (Swasta atau RSUD / Pemerintah) wajib dipilih untuk PO jalur Visilab!';
        }

        if ($customerTipe === 'swasta') {
            if (!self::isRequiresPaymentBeforeProcess($po)) {
                return 'Sesuai SOP Visilab, Customer Swasta wajib pembayaran Cash (bukan ' . ($payRaw ?: 'Tempo') . '). Mohon edit/revisi sistem pembayaran PO terlebih dahulu.';
            }
            if ($isTld && stripos($payRaw, 'cash') === false) {
                return 'Sesuai SOP Visilab, pembelian barang TLD untuk Customer Swasta WAJIB pembayaran Cash (bukan ' . ($payRaw ?: '-') . '). Mohon edit sistem pembayaran PO menjadi Cash.';
            }
        }

        if ($customerTipe === 'rsud') {
            if (!self::isRequiresPaymentBeforeProcess($po) && !in_array($spStatus, ['ecatalog', 'manual_ttd'], true)) {
                return 'Sesuai SOP Visilab, Customer RSUD dengan pembayaran Tempo WAJIB dilengkapi SP (e-Catalog atau Manual Cap TTD Direktur). Jika SP belum ada, gunakan status HOLD PENDING atau Revisi.';
            }
            if ($isTld && !$ktpComplete) {
                return 'Sesuai SOP TLD Visilab, untuk Customer RSUD KTP User TLD wajib dilengkapi terlebih dahulu (di panel KTP User TLD) sebelum PO dinyatakan dapat diproses.';
            }
        }

        return null;
    }

    /**
     * Cek apakah timer SLA CRO sedang dijeda (HOLD PENDING, HOLD / INDENT, REVISI, atau memiliki timestamp jeda)
     */
    public static function isCroTimerPaused($po)
    {
        if (!$po) {
            return false;
        }
        $st = strtolower(trim((string)($po->cro_status ?? '')));
        return in_array($st, ['hold_pending', 'hold_indent', 'revisi'], true)
            || !empty($po->cro_timer_paused_at);
    }

    /**
     * Hitung durasi kerja aktif CRO berdasarkan riwayat log jeda/lanjut (multi-siklus HOLD PENDING, HOLD / INDENT, REVISI).
     * Mengembalikan null jika PO tidak pernah mengalami jeda/revisi pada tahap CRO.
     */
    public static function computeCroActiveHoursFromLogs($po, $logs, $endDt = null, $hoursCalc = null)
    {
        if (!$po || empty($logs) || !is_array($logs)) {
            return null;
        }

        $stageStart = (!empty($po->created_at) && strpos((string)$po->created_at, '0000-00-00') === false)
            ? $po->created_at
            : (!empty($po->tanggal_po) ? ($po->tanggal_po . ' 08:00:00') : null);
        if (empty($stageStart)) {
            return null;
        }

        $croSt = strtolower(trim((string)($po->cro_status ?? '')));
        $stageEnd = $endDt;
        if (empty($stageEnd)) {
            if (in_array($croSt, ['sesuai', 'ditolak'], true) && !empty($po->cro_date) && strpos((string)$po->cro_date, '0000-00-00') === false) {
                $stageEnd = $po->cro_date;
            } else {
                $stageEnd = date('Y-m-d H:i:s');
            }
        }

        // Pastikan log terurut kronologis (ASC)
        $sorted = array_values($logs);
        usort($sorted, function ($a, $b) {
            $ta = (string)($a->created_at ?? '');
            $tb = (string)($b->created_at ?? '');
            if ($ta === $tb) {
                return ((int)($a->id_log ?? 0)) <=> ((int)($b->id_log ?? 0));
            }
            return strcmp($ta, $tb);
        });

        $calcFn = is_callable($hoursCalc)
            ? $hoursCalc
            : function ($s, $e) {
                return function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($s, $e) : 0.0;
            };

        $hasPauseEvent = false;
        $paused        = false;
        $activeStart   = $stageStart;
        $totalWh       = 0.0;

        foreach ($sorted as $l) {
            $lTime = (string)($l->created_at ?? '');
            if ($lTime === '' || $lTime < $stageStart || $lTime > $stageEnd) {
                continue;
            }
            $cat   = (string)($l->catatan ?? '');
            $stNew = strtolower(trim((string)($l->status_baru ?? '')));

            $isCroPause = (
                stripos($cat, 'HOLD PENDING') !== false
                || stripos($cat, 'hold_indent') !== false
                || stripos($cat, 'HOLD / INDENT') !== false
                || (($stNew === 'revisi' || stripos($cat, '(REVISI)') !== false) && stripos($cat, 'CRO') !== false)
            );
            $isCroResume = (
                stripos($cat, 'Dokumen PO dilengkapi') !== false
                || stripos($cat, 'diedit/direvisi') !== false
                || stripos($cat, 'Pembaruan Dokumen') !== false
                || ($stNew === 'menunggu_kroscek' && stripos($cat, 'PO baru diinput') === false)
            );

            if (!$paused && $isCroPause) {
                $hasPauseEvent = true;
                if ($activeStart !== null && $lTime > $activeStart) {
                    $totalWh += (float)$calcFn($activeStart, $lTime);
                }
                $paused      = true;
                $activeStart = null;
            } elseif ($paused && $isCroResume) {
                $paused      = false;
                $activeStart = $lTime;
            }
        }

        if (!$hasPauseEvent) {
            return null;
        }

        if (!$paused && $activeStart !== null && $stageEnd > $activeStart) {
            $totalWh += (float)$calcFn($activeStart, $stageEnd);
        }

        return round(max(0.0, $totalWh), 2);
    }

    /**
     * Hitung total durasi kerja (jam) aktif timer CRO dengan dukungan jeda saat HOLD PENDING, HOLD / INDENT, & REVISI
     */
    public static function getCroActiveWaitHours($po, $nowDt = null, $logs = null)
    {
        if (!$po) {
            return 0.0;
        }
        $croSt      = strtolower(trim((string)($po->cro_status ?? '')));
        $elapsedSec = max(0, (int)($po->cro_timer_elapsed_sec ?? 0));
        $isPaused   = self::isCroTimerPaused($po);

        if ($isPaused) {
            if ($elapsedSec > 0 || !empty($po->cro_timer_paused_at)) {
                $timerHours = round($elapsedSec / 3600, 2);
            } elseif (!empty($po->cro_date) && strpos((string)$po->cro_date, '0000-00-00') === false) {
                // Data lama sebelum kolom cro_timer_paused_at diisi: hitung sampai waktu jeda (cro_date)
                $legacyStart = $po->created_at ?? ($po->tanggal_po ?? null);
                $timerHours  = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($legacyStart, $po->cro_date) : 0.0;
            } else {
                $timerHours = 0.0;
            }
        } else {
            $segStart = !empty($po->cro_timer_started_at) ? $po->cro_timer_started_at : ($po->created_at ?? ($po->tanggal_po ?? null));
            $segEnd   = $nowDt;
            if (in_array($croSt, ['sesuai', 'ditolak'], true) && !empty($po->cro_date)) {
                $segEnd = $po->cro_date;
            }
            $segHours   = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($segStart, $segEnd) : 0.0;
            $timerHours = round(($elapsedSec / 3600) + $segHours, 2);
        }

        // Rekonsiliasi dengan log jeda/lanjut agar PO historis (misal hold_indent lama) tidak terhitung terlambat
        if (!empty($logs) && is_array($logs)) {
            $logHours = self::computeCroActiveHoursFromLogs($po, $logs, $nowDt);
            if ($logHours !== null) {
                return round(min($timerHours, $logHours), 2);
            }
        }

        return $timerHours;
    }

    /**
     * Ambil semua PO masuk dengan filter status, status proses, sales/marketing, tanggal, dan status release/pengiriman warehouse
     */
    public function getAllPo($filter_status = null, $filter_status_proses = null, $filter_sales = null, $tgl_awal = null, $tgl_akhir = null, $bulan = null, $tahun = null, $filter_release_wh = null, $filter_jalur = null)
    {
        $hasAfiliasiMember = $this->db->table_exists('va_member') && $this->db->field_exists('id_member_afiliasi', 'po_masuk');
        $hasReleaseWh      = $this->hasReleaseWhColumns();
        $hasReleaseJasa    = $this->hasReleaseJasaColumns();
        $hasBatalCols      = $this->hasBatalColumns();
        $hasRevisiGmCols   = $this->hasRevisiGmColumns();
        $hasProsesVisilab  = $this->hasProsesVisilabColumns();
        $hasFinanceBayar   = $this->hasFinanceBayarColumns();
        $select = '
            p.*,
            c.nama_customer as master_nama_customer,
            c.contact as master_contact,
            c.alamat_customer as master_alamat,
            pl.identitas_pelanggan as master_pelanggan_nama,
            pl.alamat as master_pelanggan_alamat,
            pl.npwp as master_pelanggan_npwp,
            u.nama as nama_pembuat,
            u.jabatan as jabatan_pembuat,
            cro.nama as nama_kroscek,
            acc.nama as nama_acc,
            pjk.nama as nama_pajak,
            gm.nama as nama_gm,
            (SELECT COUNT(*) FROM po_masuk_item WHERE id_po = p.id_po) as total_item';
        if ($hasReleaseWh) {
            $select .= ',
            rel_u.nama as nama_release_wh,
            wh_u.nama as nama_wh_updater';
        }
        if ($hasReleaseJasa) {
            $select .= ',
            rel_tkn.nama as nama_release_teknisi';
        }
        if ($hasBatalCols) {
            $select .= ',
            btl_u.nama as nama_pembatal';
        }
        if ($hasRevisiGmCols) {
            $select .= ',
            rev_u.nama as nama_perevisi_gm';
        }
        if ($hasFinanceBayar) {
            $select .= ',
            fin_u.nama as nama_finance_bayar';
        }
        if ($hasAfiliasiMember) {
            $select .= ',
            va.nama_member as nama_afiliator,
            va.kode_member as kode_afiliator';
        }

        $this->db->select($select);
        $this->db->from('po_masuk p');
        $this->db->join('customer c', 'p.id_customer = c.id_customer', 'left');
        $this->db->join('pelanggan pl', 'p.id_pelanggan = pl.id_pelanggan', 'left');
        $this->db->join('pengguna u', 'p.created_by = u.pengguna_id', 'left');
        $this->db->join('pengguna cro', 'p.cro_user_id = cro.pengguna_id', 'left');
        $this->db->join('pengguna acc', 'p.acc_user_id = acc.pengguna_id', 'left');
        $this->db->join('pengguna pjk', 'p.pajak_user_id = pjk.pengguna_id', 'left');
        $this->db->join('pengguna gm', 'p.gm_user_id = gm.pengguna_id', 'left');
        if ($hasReleaseWh) {
            $this->db->join('pengguna rel_u', 'p.release_wh_user_id = rel_u.pengguna_id', 'left');
            $this->db->join('pengguna wh_u', 'p.wh_updated_by = wh_u.pengguna_id', 'left');
        }
        if ($hasReleaseJasa) {
            $this->db->join('pengguna rel_tkn', 'p.release_teknisi_user_id = rel_tkn.pengguna_id', 'left');
        }
        if ($hasBatalCols) {
            $this->db->join('pengguna btl_u', 'p.batal_user_id = btl_u.pengguna_id', 'left');
        }
        if ($hasRevisiGmCols) {
            $this->db->join('pengguna rev_u', 'p.revisi_gm_user_id = rev_u.pengguna_id', 'left');
        }
        if ($hasFinanceBayar) {
            $this->db->join('pengguna fin_u', 'p.finance_bayar_user_id = fin_u.pengguna_id', 'left');
        }
        if ($hasAfiliasiMember) {
            $this->db->join('va_member va', 'p.id_member_afiliasi = va.id_member', 'left');
        }
        $this->db->where('p.deleted', 0);

        if (!empty($filter_status)) {
            $this->db->where('p.status', $filter_status);
        }

        if (!empty($filter_status_proses)) {
            $this->db->where('p.status_proses', $filter_status_proses);
        }

        if ($hasReleaseWh && !empty($filter_release_wh)) {
            if ($filter_release_wh === 'all_released') {
                $this->db->where_in('p.release_wh_status', ['released', 'diproses_gudang', 'dalam_pengiriman', 'terkirim']);
            } elseif ($filter_release_wh === 'belum_release') {
                $this->db->group_start();
                $this->db->where('p.release_wh_status', 'belum_release');
                $this->db->or_where('p.release_wh_status IS NULL', null, false);
                $this->db->or_where('p.release_wh_status', '');
                $this->db->group_end();
            } elseif ($hasReleaseJasa && in_array($filter_release_wh, ['ticketing', 'instalasi'], true)) {
                $this->db->where('p.release_target', $filter_release_wh);
                $this->db->where_in('p.release_wh_status', ['released', 'diproses_gudang', 'dalam_pengiriman', 'terkirim']);
            } else {
                $this->db->where('p.release_wh_status', $filter_release_wh);
                if ($hasReleaseJasa) {
                    $this->db->group_start();
                    $this->db->where('p.release_target', 'warehouse');
                    $this->db->or_where('p.release_target IS NULL', null, false);
                    $this->db->or_where('p.release_target', '');
                    $this->db->group_end();
                }
            }
        }

        if ($hasProsesVisilab && !empty($filter_jalur)) {
            if ($filter_jalur === 'visilab') {
                $this->db->where('p.is_proses_visilab', 1);
            } elseif ($filter_jalur === 'reguler') {
                $this->db->group_start();
                $this->db->where('p.is_proses_visilab', 0);
                $this->db->or_where('p.is_proses_visilab IS NULL', null, false);
                $this->db->group_end();
            }
        }

        if (!empty($filter_sales)) {
            $this->applyCanonicalSalesFilter($filter_sales, 'p');
        }

        if (!empty($tgl_awal) && !empty($tgl_akhir)) {
            $this->db->where('p.tanggal_po >=', $tgl_awal);
            $this->db->where('p.tanggal_po <=', $tgl_akhir);
        }

        if (!empty($bulan)) {
            $this->db->where('MONTH(p.tanggal_po)', (int)$bulan);
        }

        if (!empty($tahun)) {
            $this->db->where('YEAR(p.tanggal_po)', (int)$tahun);
        }

        $this->db->order_by('p.id_po', 'DESC');
        return $this->db->get()->result();
    }

    /**
     * Ambil 1 PO by ID
     */
    public function getPoById($id_po)
    {
        $hasAfiliasiMember = $this->db->table_exists('va_member') && $this->db->field_exists('id_member_afiliasi', 'po_masuk');
        $hasAfiliasiDeal   = $this->db->table_exists('va_member_deal') && $this->db->field_exists('id_deal_afiliasi', 'po_masuk');
        $hasReleaseWh      = $this->hasReleaseWhColumns();
        $hasReleaseJasa    = $this->hasReleaseJasaColumns();
        $hasBatalCols      = $this->hasBatalColumns();
        $hasRevisiGmCols   = $this->hasRevisiGmColumns();
        $hasEnhCols        = $this->hasWorkflowEnhancementColumns();
        $hasProsesVisilab  = $this->hasProsesVisilabColumns();
        $hasFinanceBayar   = $this->hasFinanceBayarColumns();

        $select = '
            p.*,
            c.nama_customer as master_nama_customer,
            c.contact as master_contact,
            c.alamat_customer as master_alamat,
            pl.identitas_pelanggan as master_pelanggan_nama,
            pl.alamat as master_pelanggan_alamat,
            pl.npwp as master_pelanggan_npwp,
            u.nama as nama_pembuat,
            u.jabatan as jabatan_pembuat,
            cro.nama as nama_kroscek,
            cro.jabatan as jabatan_kroscek,
            acc.nama as nama_acc,
            acc.jabatan as jabatan_acc,
            pjk.nama as nama_pajak,
            pjk.jabatan as jabatan_pajak,
            gm.nama as nama_gm,
            gm.jabatan as jabatan_gm';
        if ($hasReleaseWh) {
            $select .= ',
            rel_u.nama as nama_release_wh,
            rel_u.jabatan as jabatan_release_wh,
            wh_p.nama as nama_wh_proses,
            wh_u.nama as nama_wh_updater';
        }
        if ($hasReleaseJasa) {
            $select .= ',
            rel_tkn.nama as nama_release_teknisi';
        }
        if ($hasBatalCols) {
            $select .= ',
            btl_u.nama as nama_pembatal';
        }
        if ($hasRevisiGmCols) {
            $select .= ',
            rev_u.nama as nama_perevisi_gm';
        }
        if ($hasEnhCols) {
            $select .= ',
            bb_u.nama as nama_bukti_bayar';
        }
        if ($hasProsesVisilab) {
            $select .= ',
            vis_n.nama as nama_visilab_notifier';
        }
        if ($hasFinanceBayar) {
            $select .= ',
            fin_u.nama as nama_finance_bayar,
            pi_u.nama as nama_visilab_pi';
        }
        if ($hasAfiliasiMember) {
            $select .= ',
            va.nama_member as nama_afiliator,
            va.kode_member as kode_afiliator,
            va.institusi_asal as institusi_afiliator';
        }
        if ($hasAfiliasiDeal) {
            $select .= ',
            vad.status_deal as afiliasi_status_deal,
            vad.estimasi_nilai as afiliasi_nilai_deal,
            vad.persen_komisi as afiliasi_persen_komisi,
            vad.nominal_komisi as afiliasi_nominal_komisi,
            vad.status_bayar as afiliasi_status_bayar';
        }

        $this->db->select($select);
        $this->db->from('po_masuk p');
        $this->db->join('customer c', 'p.id_customer = c.id_customer', 'left');
        $this->db->join('pelanggan pl', 'p.id_pelanggan = pl.id_pelanggan', 'left');
        $this->db->join('pengguna u', 'p.created_by = u.pengguna_id', 'left');
        $this->db->join('pengguna cro', 'p.cro_user_id = cro.pengguna_id', 'left');
        $this->db->join('pengguna acc', 'p.acc_user_id = acc.pengguna_id', 'left');
        $this->db->join('pengguna pjk', 'p.pajak_user_id = pjk.pengguna_id', 'left');
        $this->db->join('pengguna gm', 'p.gm_user_id = gm.pengguna_id', 'left');
        if ($hasReleaseWh) {
            $this->db->join('pengguna rel_u', 'p.release_wh_user_id = rel_u.pengguna_id', 'left');
            $this->db->join('pengguna wh_p', 'p.wh_proses_user_id = wh_p.pengguna_id', 'left');
            $this->db->join('pengguna wh_u', 'p.wh_updated_by = wh_u.pengguna_id', 'left');
        }
        if ($hasReleaseJasa) {
            $this->db->join('pengguna rel_tkn', 'p.release_teknisi_user_id = rel_tkn.pengguna_id', 'left');
        }
        if ($hasBatalCols) {
            $this->db->join('pengguna btl_u', 'p.batal_user_id = btl_u.pengguna_id', 'left');
        }
        if ($hasRevisiGmCols) {
            $this->db->join('pengguna rev_u', 'p.revisi_gm_user_id = rev_u.pengguna_id', 'left');
        }
        if ($hasEnhCols) {
            $this->db->join('pengguna bb_u', 'p.cro_bukti_bayar_user_id = bb_u.pengguna_id', 'left');
        }
        if ($hasProsesVisilab) {
            $this->db->join('pengguna vis_n', 'p.visilab_notified_by = vis_n.pengguna_id', 'left');
        }
        if ($hasFinanceBayar) {
            $this->db->join('pengguna fin_u', 'p.finance_bayar_user_id = fin_u.pengguna_id', 'left');
            $this->db->join('pengguna pi_u', 'p.visilab_pi_user_id = pi_u.pengguna_id', 'left');
        }
        if ($hasAfiliasiMember) {
            $this->db->join('va_member va', 'p.id_member_afiliasi = va.id_member', 'left');
        }
        if ($hasAfiliasiDeal) {
            $this->db->join('va_member_deal vad', 'p.id_deal_afiliasi = vad.id_deal', 'left');
        }
        $this->db->where('p.id_po', $id_po);
        $this->db->where('p.deleted', 0);
        return $this->db->get()->row();
    }

    /**
     * Ambil rincian item barang PO
     */
    public function getItemsByPoId($id_po)
    {
        return $this->db->get_where('po_masuk_item', ['id_po' => $id_po])->result();
    }

    /**
     * Ambil riwayat log kroscek
     */
    public function getLogsByPoId($id_po)
    {
        $this->db->order_by('created_at', 'DESC');
        return $this->db->get_where('po_masuk_log', ['id_po' => $id_po])->result();
    }

    /**
     * Insert PO baru
     */
    public function insertPo($data)
    {
        $this->db->insert('po_masuk', $data);
        return $this->db->insert_id();
    }

    /**
     * Insert batch item PO
     */
    public function insertItems($items)
    {
        if (!empty($items)) {
            $this->db->insert_batch('po_masuk_item', $items);
        }
    }

    /**
     * Hapus item lama PO
     */
    public function deleteItems($id_po)
    {
        $this->db->delete('po_masuk_item', ['id_po' => $id_po]);
    }

    /**
     * Update data 1 item PO
     */
    public function updateItem($id_item, $data)
    {
        $this->db->where('id_item', $id_item);
        return $this->db->update('po_masuk_item', $data);
    }

    /**
     * Hitung rincian qty_total, qty_ready, qty_indent, dan state item PO (backward-compatible untuk data lama qty_ready NULL)
     */
    public static function resolveItemQty($it)
    {
        $qtyTotal = max(0.0, (float)($it->qty ?? 0));
        if (isset($it->qty_ready) && $it->qty_ready !== null && $it->qty_ready !== '') {
            $qtyReady = max(0.0, min($qtyTotal, (float)$it->qty_ready));
        } else {
            $qtyReady = (($it->status_item ?? 'ready') === 'indent') ? 0.0 : $qtyTotal;
        }
        $qtyIndent = max(0.0, round($qtyTotal - $qtyReady, 2));
        if ($qtyIndent <= 0.0) {
            $state = 'ready';
        } elseif ($qtyReady > 0.0) {
            $state = 'partial';
        } else {
            $state = 'indent';
        }
        return [
            'qty_total'  => $qtyTotal,
            'qty_ready'  => $qtyReady,
            'qty_indent' => $qtyIndent,
            'state'      => $state,
        ];
    }

    /**
     * Hitung sisa barang inden (penuh maupun parsial) dalam 1 PO
     */
    public function countIndentItems($id_po)
    {
        return count($this->getIndentItemsByPoId($id_po));
    }

    /**
     * Ambil item yang masih memiliki sisa inden (penuh maupun parsial) dalam 1 PO
     */
    public function getIndentItemsByPoId($id_po)
    {
        $items = $this->getItemsByPoId($id_po);
        $indents = [];
        foreach ($items as $it) {
            $q = self::resolveItemQty($it);
            if ($q['qty_indent'] > 0.0) {
                $it->qty_ready_resolved  = $q['qty_ready'];
                $it->qty_indent_resolved = $q['qty_indent'];
                $it->qty_state           = $q['state'];
                $indents[] = $it;
            }
        }
        return $indents;
    }

    /**
     * Update PO
     */
    public function updatePo($id_po, $data)
    {
        $this->db->where('id_po', $id_po);
        return $this->db->update('po_masuk', $data);
    }

    /**
     * Soft delete PO
     */
    public function deletePo($id_po)
    {
        $this->db->where('id_po', $id_po);
        return $this->db->update('po_masuk', ['deleted' => 1]);
    }

    /**
     * Catat log aktivitas kroscek
     */
    public function addLog($id_po, $status_sebelumnya, $status_baru, $catatan, $user_id, $user_nama)
    {
        $data = [
            'id_po'             => $id_po,
            'status_sebelumnya' => $status_sebelumnya,
            'status_baru'       => $status_baru,
            'catatan'           => $catatan,
            'user_id'           => $user_id,
            'user_nama'         => $user_nama,
            'created_at'        => date('Y-m-d H:i:s')
        ];
        return $this->db->insert('po_masuk_log', $data);
    }

    /**
     * Ringkasan statistik status PO
     */
    public function getStatistik($bulan = null, $tahun = null, $sales = null)
    {
        $hasReleaseWh     = $this->hasReleaseWhColumns();
        $hasReleaseJasa   = $this->hasReleaseJasaColumns();
        $hasProsesVisilab = $this->hasProsesVisilabColumns();
        $visSelect = $hasProsesVisilab
            ? ", SUM(CASE WHEN is_proses_visilab = 1 THEN 1 ELSE 0 END) as total_proses_visilab"
            : ", 0 as total_proses_visilab";
        $whCond = $hasReleaseJasa ? "AND (release_target IS NULL OR release_target = '' OR release_target = 'warehouse')" : "";
        $jasaSelect = ($hasReleaseWh && $hasReleaseJasa) ? ",
            SUM(CASE WHEN release_target = 'ticketing' AND release_wh_status IN ('released','diproses_gudang','dalam_pengiriman','terkirim') THEN 1 ELSE 0 END) as total_rel_ticketing,
            SUM(CASE WHEN release_target = 'instalasi' AND release_wh_status IN ('released','diproses_gudang','dalam_pengiriman','terkirim') THEN 1 ELSE 0 END) as total_rel_instalasi" : ",
            0 as total_rel_ticketing,
            0 as total_rel_instalasi";
        $whSelect = $hasReleaseWh ? ",
            SUM(CASE WHEN release_wh_status = 'released' {$whCond} THEN 1 ELSE 0 END) as total_wh_released,
            SUM(CASE WHEN release_wh_status = 'diproses_gudang' {$whCond} THEN 1 ELSE 0 END) as total_wh_diproses,
            SUM(CASE WHEN release_wh_status = 'dalam_pengiriman' {$whCond} THEN 1 ELSE 0 END) as total_wh_kirim,
            SUM(CASE WHEN release_wh_status = 'terkirim' {$whCond} THEN 1 ELSE 0 END) as total_wh_terkirim,
            SUM(CASE WHEN release_wh_status IN ('released','diproses_gudang','dalam_pengiriman','terkirim') THEN 1 ELSE 0 END) as total_wh_all_released" . $jasaSelect . $visSelect : ",
            0 as total_wh_released,
            0 as total_wh_diproses,
            0 as total_wh_kirim,
            0 as total_wh_terkirim,
            0 as total_wh_all_released" . $jasaSelect . $visSelect;

        $this->db->select("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'menunggu_kroscek' THEN 1 ELSE 0 END) as total_menunggu,
            SUM(CASE WHEN status = 'sesuai' THEN 1 ELSE 0 END) as total_sesuai,
            SUM(CASE WHEN status = 'revisi' THEN 1 ELSE 0 END) as total_revisi,
            SUM(CASE WHEN status = 'ditolak' THEN 1 ELSE 0 END) as total_ditolak,
            SUM(CASE WHEN status_proses = 'BELUM DI PROSES' THEN 1 ELSE 0 END) as total_belum,
            SUM(CASE WHEN status_proses = 'PROSES SEBAGIAN' THEN 1 ELSE 0 END) as total_sebagian,
            SUM(CASE WHEN status_proses = 'SUDAH DI PROSES' THEN 1 ELSE 0 END) as total_sudah,
            SUM(CASE WHEN status_proses = 'HOLD / INDENT' THEN 1 ELSE 0 END) as total_hold,
            SUM(CASE WHEN status_proses = 'HOLD PENDING' THEN 1 ELSE 0 END) as total_hold_pending,
            SUM(CASE WHEN status_proses = 'MENUNGGU PEMBAYARAN' THEN 1 ELSE 0 END) as total_menunggu_bayar,
            SUM(CASE WHEN status_proses = 'DIBATALKAN' THEN 1 ELSE 0 END) as total_dibatalkan" . $whSelect, false);
        $this->db->from('po_masuk');
        $this->db->where('deleted', 0);
        if (!empty($bulan)) {
            $this->db->where('MONTH(tanggal_po)', (int)$bulan);
        }
        if (!empty($tahun)) {
            $this->db->where('YEAR(tanggal_po)', (int)$tahun);
        }
        if (!empty($sales)) {
            $this->applyCanonicalSalesFilter($sales, '');
        }
        return $this->db->get()->row();
    }

    /**
     * Filter PO berdasarkan daftar kanonik (termasuk 105_visilab & 745_visilab).
     */
    private function applyCanonicalSalesFilter($salesGroup, $alias = '')
    {
        $col = $alias !== '' ? ($alias . '.') : '';
        $str = trim((string)$salesGroup);
        if ($str === '105_visilab' || $str === '745_visilab') {
            $this->db->where($col . 'id_sales', (int)$str);
            $this->db->where($col . 'is_visilab', 1);
            return;
        }
        $salesGroupId = (int)$str;
        if ($salesGroupId === 754) {
            $this->db->group_start();
            $this->db->where($col . 'id_sales', 754);
            $this->db->or_group_start();
                $this->db->where($col . 'is_visilab', 1);
                $this->db->where_not_in($col . 'id_sales', [105, 745]);
            $this->db->group_end();
            $this->db->group_end();
        } elseif ($salesGroupId === 725) {
            $this->db->where($col . 'is_visilab', 0);
            $this->db->group_start();
            $this->db->where_in($col . 'id_sales', [725, 72]);
            $this->db->or_group_start();
                $this->db->where($col . 'id_sales', 747);
                $this->db->not_like($col . 'nama_sales', 'After Sales');
            $this->db->group_end();
            $this->db->group_end();
        } elseif ($salesGroupId === 755) {
            $this->db->where($col . 'is_visilab', 0);
            $this->db->group_start();
            $this->db->where_in($col . 'id_sales', [755, 737]);
            $this->db->or_like($col . 'nama_sales', 'After Sales');
            $this->db->or_like($col . 'nama_sales', 'Teknisi');
            $this->db->group_end();
        } elseif (in_array($salesGroupId, [105, 745, 54, 33, 77], true)) {
            $this->db->where($col . 'is_visilab', 0);
            $this->db->where($col . 'id_sales', $salesGroupId);
        } else {
            $this->db->group_start();
            $this->db->where($col . 'id_sales', $salesGroupId);
            $this->db->or_where($col . 'created_by', $salesGroupId);
            $this->db->group_end();
        }
    }

    /**
     * Ambil daftar pengguna aktif PIC PO Forecast (GM & Regulatory) untuk notifikasi in-app Office
     */
    public function getPicForecastUsers()
    {
        // shortcut: deteksi PIC PO Forecast memakai ID GM/Regulatory tetap (33, 84, 766) + pola jabatan karena DB produksi tidak dicek lokal; sesuaikan ke pengguna_id tetap bila PIC berubah
        return $this->db->select('pengguna_id, nama, jabatan, no_hp, email')
            ->from('pengguna')
            ->where('is_active', 1)
            ->group_start()
                ->where_in('pengguna_id', [33, 84, 766])
                ->or_like('jabatan', 'General Manager', 'both')
                ->or_like('jabatan', 'Regulatory', 'both')
                ->or_like('jabatan', 'Forecast', 'both')
            ->group_end()
            ->get()
            ->result();
    }

    /**
     * Kirim notifikasi in-app ke PIC PO Forecast saat ada PO Indent baru yang perlu konfirmasi
     */
    public function notifyPicForecastNewIndents($insertedItems, $senderId = null)
    {
        if (empty($insertedItems) || !$this->db->table_exists('notifikasipengguna')) {
            return 0;
        }
        if (!isset($this->md_notifikasi)) {
            $this->load->model('md_notifikasi');
        }
        $picUsers = $this->getPicForecastUsers();
        if (empty($picUsers)) {
            return 0;
        }
        $count = count($insertedItems);
        $first = is_array($insertedItems[0]) ? $insertedItems[0] : (array)$insertedItems[0];
        $cust  = trim((string)($first['nama_customer'] ?? '-'));
        $brg   = trim((string)($first['nama_barang'] ?? '-'));
        $kode  = trim((string)($first['kode_indent'] ?? ''));
        $ket   = $count === 1
            ? "PO Indent baru ({$kode}) - {$cust}: {$brg} menunggu konfirmasi PO Forecast"
            : "{$count} item PO Indent baru (a.n. {$cust}, dkk) menunggu konfirmasi PO Forecast";

        $senderId = $senderId ? (int)$senderId : (function_exists('sessPenggunaId') ? (int)sessPenggunaId() : 1);
        $sent = 0;
        foreach ($picUsers as $u) {
            $uid = (int)$u->pengguna_id;
            if ($uid > 0 && $this->md_notifikasi->pushInboxNotif($uid, $ket, 'forecast/show/list', $senderId ?: 1, 0, 3)) {
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * Apakah baris PO Indent sudah dikonfirmasi PIC Forecast & siap diajukan ke PO Supplier
     */
    public static function isIndentReadyForPoSupplier($row)
    {
        if (!$row) {
            return false;
        }
        $status = (int)(is_object($row) ? ($row->status ?? -1) : ($row['status'] ?? -1));
        $fcSt   = strtolower(trim((string)(is_object($row) ? ($row->forecast_status ?? 'menunggu_konfirmasi') : ($row['forecast_status'] ?? 'menunggu_konfirmasi'))));
        return $status === 0 && in_array($fcSt, ['disetujui_forecast', 'tanpa_forecast'], true);
    }

    /**
     * Apakah baris PO Indent masih boleh diedit/dihapus sebelum masuk proses Forecast / PO Supplier
     */
    public static function canIndentBeEdited($row)
    {
        if (!$row) {
            return false;
        }
        $status = (int)(is_object($row) ? ($row->status ?? -1) : ($row['status'] ?? -1));
        $fcSt   = strtolower(trim((string)(is_object($row) ? ($row->forecast_status ?? 'menunggu_konfirmasi') : ($row['forecast_status'] ?? 'menunggu_konfirmasi'))));
        return $status === 0 && $fcSt === 'menunggu_konfirmasi';
    }

    /**
     * Normalisasi teks umum untuk perbandingan anti-duplikat PO Indent.
     */
    public static function normalizeIndentText($val)
    {
        return strtolower(preg_replace('/\s+/', ' ', trim((string) $val)));
    }

    /**
     * Normalisasi nama barang PO Indent (buang akhiran placeholder " - -" / " -" dari PO Masuk CRO).
     */
    public static function normalizeIndentItemName($val)
    {
        $s = preg_replace('/\s+/', ' ', trim((string) $val));
        $s = preg_replace('/(\s*-\s*)+$/', '', $s);
        return strtolower(trim($s));
    }

    /**
     * Cari baris PO Indent aktif yang duplikat dengan kandidat (berdasarkan No. PO / Customer + Barang / Kode).
     * Mencegah duplikasi antara input manual, tarik arsip, dan sinkronisasi otomatis PO Masuk CRO.
     */
    public static function findDuplicateIndentRow($existingRows, $candidate, $excludeId = 0)
    {
        $candArr   = is_object($candidate) ? (array) $candidate : (array) $candidate;
        $candNoPo  = self::normalizeIndentText($candArr['no_po_customer'] ?? '');
        $candCust  = self::normalizeIndentText($candArr['nama_customer'] ?? '');
        $candBrg   = self::normalizeIndentItemName($candArr['nama_barang'] ?? '');
        $candKode  = self::normalizeIndentText($candArr['kode_barang'] ?? '');
        if ($candKode === '-') {
            $candKode = '';
        }

        foreach ((array) $existingRows as $row) {
            $rowObj = is_array($row) ? (object) $row : $row;
            $rowId  = (int) ($rowObj->id ?? 0);
            if ($excludeId > 0 && $rowId === (int) $excludeId) {
                continue;
            }
            if ((int) ($rowObj->is_deleted ?? 0) === 1 || (int) ($rowObj->status ?? 0) === 9) {
                continue;
            }

            $rowNoPo = self::normalizeIndentText($rowObj->no_po_customer ?? '');
            $rowCust = self::normalizeIndentText($rowObj->nama_customer ?? '');
            $rowBrg  = self::normalizeIndentItemName($rowObj->nama_barang ?? '');
            $rowKode = self::normalizeIndentText($rowObj->kode_barang ?? '');
            if ($rowKode === '-') {
                $rowKode = '';
            }

            $itemMatched = ($candBrg !== '' && $rowBrg !== '' && $candBrg === $rowBrg)
                || ($candKode !== '' && $rowKode !== '' && $candKode === $rowKode);
            if (!$itemMatched) {
                continue;
            }

            // Kasus 1: No. PO Customer sama (berlaku untuk semua status aktif agar tidak diinput ulang)
            if ($candNoPo !== '' && $rowNoPo !== '' && $candNoPo === $rowNoPo) {
                return $rowObj;
            }

            // Kasus 2: Salah satu No. PO kosong -> cocokkan Customer + Barang pada baris yang masih open (status = 0)
            if (($candNoPo === '' || $rowNoPo === '')
                && (int) ($rowObj->status ?? 0) === 0
                && $candCust !== '' && $rowCust !== '' && $candCust === $rowCust) {
                return $rowObj;
            }
        }
        return null;
    }

    /**
     * Ambil daftar pengguna aktif tim Warehouse / Gudang / Logistik untuk notifikasi in-app Office
     */
    public function getWarehouseUsers()
    {
        // shortcut: ikutkan Sinta Kartika & Sulistyo Harmoko (Pak Moko) via pola nama karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila ada duplikat nama
        return $this->db->select('pengguna_id, nama, jabatan, no_hp, email')
            ->from('pengguna')
            ->where('is_active', 1)
            ->group_start()
                ->like('jabatan', 'warehouse', 'both')
                ->or_like('jabatan', 'gudang', 'both')
                ->or_like('jabatan', 'logistik', 'both')
                ->or_like('jabatan', 'pjt', 'both')
                ->or_like('nama', 'Sinta Kartika', 'both')
                ->or_like('nama', 'Sulistyo', 'both')
                ->or_like('nama', 'Harmoko', 'both')
            ->group_end()
            ->get()
            ->result();
    }

    /**
     * Ambil daftar pengguna aktif Admin Visilab untuk notifikasi in-app Office
     */
    public function getAdminVisilabUsers()
    {
        // shortcut: deteksi Admin Visilab memakai ID 754 + pola jabatan/divisi karena DB produksi tidak bisa dicek dari lokal; persempit ke pengguna_id tetap jika struktur akun berubah
        return $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.no_hp, p.email')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.is_active', 1)
            ->where('p.status', 1)
            ->group_start()
                ->where('p.pengguna_id', 754)
                ->or_like('p.jabatan', 'Admin Visilab', 'both')
                ->or_like('p.jabatan', 'Administrasi Visilab', 'both')
                ->or_like('p.jabatan', 'Staff Visilab', 'both')
                ->or_group_start()
                    ->like('d.nama', 'Visilab', 'both')
                    ->like('p.jabatan', 'Admin', 'both')
                ->group_end()
            ->group_end()
            ->get()
            ->result();
    }

    /**
     * Ambil daftar PIC Teknisi / Head of Technician (atau Visilab) untuk approval & notifikasi Release PO Jasa
     */
    public function getTeknisiApproverUsers($subTarget = 'teknisi')
    {
        $subTarget = strtolower(trim((string)$subTarget));
        $out = [];
        $seen = [];
        $pushRows = function ($rows) use (&$out, &$seen) {
            foreach ((array)$rows as $r) {
                $id = (int)($r->pengguna_id ?? 0);
                if ($id > 0 && !isset($seen[$id])) {
                    $seen[$id] = true;
                    $out[] = $r;
                }
            }
        };

        if ($subTarget === 'teknisi' || $subTarget === 'teknisi_visilab' || $subTarget === '') {
            // shortcut: deteksi Head of Technician (Arifa ID 755 + pola jabatan Head of Tech/After Sales) karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila berubah
            $tknRows = $this->db->select('pengguna_id, nama, jabatan, no_hp, email')
                ->from('pengguna')
                ->where('is_active', 1)
                ->where('status', 1)
                ->group_start()
                    ->where('pengguna_id', 755)
                    ->or_like('jabatan', 'Head of Tech', 'both')
                    ->or_like('jabatan', 'Head Tech', 'both')
                    ->or_like('jabatan', 'After Sales', 'both')
                ->group_end()
                ->get()
                ->result();
            $pushRows($tknRows);
        }

        if ($subTarget === 'visilab' || $subTarget === 'teknisi_visilab') {
            $pushRows($this->getAdminVisilabUsers());
            $yuliRows = $this->db->select('pengguna_id, nama, jabatan, no_hp, email')
                ->from('pengguna')
                ->where('is_active', 1)
                ->where('status', 1)
                ->group_start()
                    ->where('pengguna_id', 770)
                    ->or_like('nama', 'Yuliannisa', 'both')
                ->group_end()
                ->get()
                ->result();
            $pushRows($yuliRows);
        }

        return $out;
    }

    /**
     * Pencarian read-only tiket yang sudah ada di sistem Ticketing (untuk mode perapian / tautkan arsip PO Jasa)
     */
    public function searchExistingTickets($keyword = '', $limit = 20)
    {
        if (!$this->db->table_exists('tiket')) {
            return [];
        }
        $limit = max(1, min(50, (int)$limit));
        $keyword = trim((string)$keyword);
        $fields = array_flip($this->db->list_fields('tiket'));

        $this->db->select('t.id_tiket, t.kode_tiket, t.subject, t.status_tiket, t.created_at, COALESCE(p.identitas_pelanggan, t.pelanggan) as nama_pelanggan', false)
            ->from('tiket t')
            ->join('pelanggan p', 't.id_pelanggan = p.id_pelanggan', 'left');
        if (isset($fields['status_data'])) {
            $this->db->where('t.status_data', 1);
        }
        if ($keyword !== '') {
            $this->db->group_start()
                ->like('t.kode_tiket', $keyword)
                ->or_like('t.subject', $keyword)
                ->or_like('t.pelanggan', $keyword)
                ->or_like('p.identitas_pelanggan', $keyword)
            ->group_end();
        }
        return $this->db->order_by('t.id_tiket', 'DESC')->limit($limit)->get()->result();
    }

    /**
     * Ambil info read-only 1 tiket tertaut dari tabel tiket
     */
    public function getLinkedTiketById($id_tiket)
    {
        $id_tiket = (int)$id_tiket;
        if ($id_tiket <= 0 || !$this->db->table_exists('tiket')) {
            return null;
        }
        return $this->db->select('t.id_tiket, t.kode_tiket, t.subject, t.status_tiket, t.created_at, COALESCE(p.identitas_pelanggan, t.pelanggan) as nama_pelanggan', false)
            ->from('tiket t')
            ->join('pelanggan p', 't.id_pelanggan = p.id_pelanggan', 'left')
            ->where('t.id_tiket', $id_tiket)
            ->limit(1)
            ->get()
            ->row();
    }

    /**
     * Pencarian read-only jadwal instalasi yang sudah ada di sistem Jadwal Instalasi Unit
     */
    public function searchExistingJadwalInstalasi($keyword = '', $limit = 20)
    {
        if (!$this->db->table_exists('jadwal_instalasi_unit')) {
            return [];
        }
        $limit = max(1, min(50, (int)$limit));
        $keyword = trim((string)$keyword);

        $this->db->select('id, kode_jadwal, kode_tiket, jenis_po, no_po, nama_customer, unit_instalasi, tanggal_mulai, status')
            ->from('jadwal_instalasi_unit')
            ->where('status !=', 'batal');
        if ($keyword !== '') {
            $this->db->group_start()
                ->like('kode_jadwal', $keyword)
                ->or_like('no_po', $keyword)
                ->or_like('nama_customer', $keyword)
                ->or_like('unit_instalasi', $keyword)
                ->or_like('kode_tiket', $keyword)
            ->group_end();
        }
        return $this->db->order_by('id', 'DESC')->limit($limit)->get()->result();
    }

    /**
     * Ambil info read-only 1 jadwal instalasi tertaut
     */
    public function getLinkedJadwalById($id_jadwal)
    {
        $id_jadwal = (int)$id_jadwal;
        if ($id_jadwal <= 0 || !$this->db->table_exists('jadwal_instalasi_unit')) {
            return null;
        }
        return $this->db->select('id, kode_jadwal, id_tiket, kode_tiket, jenis_po, no_po, nama_customer, unit_instalasi, tanggal_mulai, tanggal_selesai, status')
            ->from('jadwal_instalasi_unit')
            ->where('id', $id_jadwal)
            ->limit(1)
            ->get()
            ->row();
    }

    /**
     * Kirim notifikasi in-app (lonceng header Office) via tabel notifikasipengguna
     */
    public function sendInAppNotif($targetUserIds, $id_po, $id_encrypted, $keterangan, $senderId = null)
    {
        if (empty($targetUserIds) || !$this->db->table_exists('notifikasipengguna')) {
            return 0;
        }
        if (!function_exists('encryptvym')) {
            $this->load->helper('encrypt_helper');
        }
        $senderId = $senderId ? (int)$senderId : (int)sessPenggunaId();
        $ids = [];
        foreach ((array)$targetUserIds as $uid) {
            $uid = (int)$uid;
            if ($uid > 0 && $uid !== $senderId) {
                $ids[$uid] = $uid;
            }
        }
        if (empty($ids)) {
            return 0;
        }

        $sent = 0;
        foreach ($ids as $uid) {
            if ($this->md_notifikasi->pushInboxNotif($uid, (string)$keterangan, 'po_system/detail/' . $id_encrypted, $senderId ?: 1, (int)$id_po, 3)) {
                $sent++;
            }
        }
        return $sent;
    }

    /**
     * Ambil daftar tahun unik dari PO Masuk untuk dropdown filter
     */
    public function getTahunPoList()
    {
        $rows = $this->db->select('DISTINCT YEAR(tanggal_po) as tahun', false)
            ->from('po_masuk')
            ->where('deleted', 0)
            ->where('tanggal_po IS NOT NULL', null, false)
            ->where('tanggal_po !=', '0000-00-00')
            ->order_by('tahun', 'DESC')
            ->get()
            ->result();
        $years = [];
        if (!empty($rows)) {
            foreach ($rows as $r) {
                if (!empty($r->tahun)) $years[] = (int)$r->tahun;
            }
        }
        $curYear = (int)date('Y');
        if (!in_array($curYear, $years)) {
            $years[] = $curYear;
        }
        rsort($years);
        return $years;
    }

    /**
     * Generate kode masuk PO otomatis (e.g. PO-202610-001)
     */
    public function generateKodeMasuk()
    {
        $prefix = 'PO-' . date('Ym') . '-';
        $this->db->select('kode_masuk');
        $this->db->like('kode_masuk', $prefix, 'after');
        $this->db->order_by('id_po', 'DESC');
        $this->db->limit(1);
        $last = $this->db->get('po_masuk')->row();

        if ($last && !empty($last->kode_masuk)) {
            $parts = explode('-', $last->kode_masuk);
            $last_num = (int) end($parts);
            $new_num = sprintf('%03d', $last_num + 1);
        } else {
            $new_num = '001';
        }
        return $prefix . $new_num;
    }

    /**
     * Pastikan tabel po_indent & kolom pelacak PO Masuk CRO tersedia
     */
    public function ensurePoPendingSchema()
    {
        static $done = false;
        if ($done) {
            return;
        }
        $done = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $sql = "CREATE TABLE IF NOT EXISTS `po_indent` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `kode_indent` varchar(50) NOT NULL,
            `nama_customer` varchar(255) NOT NULL,
            `no_po_customer` varchar(100) DEFAULT NULL,
            `tgl_po_customer` date DEFAULT NULL,
            `nama_marketing` varchar(150) DEFAULT NULL,
            `kategori_indent` varchar(100) DEFAULT NULL,
            `nama_barang` varchar(255) NOT NULL,
            `kode_barang` varchar(100) DEFAULT NULL,
            `qty` int(11) NOT NULL DEFAULT 1,
            `estimasi_impor` varchar(120) DEFAULT NULL,
            `supplier_rencana` varchar(200) DEFAULT NULL,
            `keterangan` text DEFAULT NULL,
            `status` tinyint(2) NOT NULL DEFAULT 0 COMMENT '0=Menunggu Konsolidasi, 1=Sudah Masuk PO Supplier, 2=Selesai, 9=Batal',
            `forecast_status` varchar(30) NOT NULL DEFAULT 'menunggu_konfirmasi' COMMENT 'menunggu_konfirmasi, proses_forecast, disetujui_forecast, tanpa_forecast',
            `id_forecast` int(11) DEFAULT NULL,
            `kode_forecast` varchar(100) DEFAULT NULL,
            `forecast_confirmed_by` int(11) DEFAULT NULL,
            `forecast_confirmed_at` datetime DEFAULT NULL,
            `forecast_catatan` text DEFAULT NULL,
            `id_po_supplier` int(11) DEFAULT NULL,
            `kode_po_supplier` varchar(100) DEFAULT NULL,
            `id_po_pending` int(11) DEFAULT NULL,
            `po_pending_slot` tinyint(2) DEFAULT NULL,
            `id_po_masuk` int(11) DEFAULT NULL,
            `id_po_masuk_item` int(11) DEFAULT NULL,
            `created_by` int(11) DEFAULT NULL,
            `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
            `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `is_deleted` tinyint(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (`id`),
            KEY `idx_status` (`status`),
            KEY `idx_forecast_status` (`forecast_status`),
            KEY `idx_id_forecast` (`id_forecast`),
            KEY `idx_po_supplier` (`id_po_supplier`),
            KEY `idx_po_pending` (`id_po_pending`, `po_pending_slot`),
            KEY `idx_po_masuk_item` (`id_po_masuk`, `id_po_masuk_item`),
            KEY `idx_kategori` (`kategori_indent`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;";
        @$this->db->query($sql);

        foreach ([
            'forecast_status'       => "VARCHAR(30) NOT NULL DEFAULT 'menunggu_konfirmasi' AFTER `status`",
            'id_forecast'           => "INT(11) DEFAULT NULL AFTER `forecast_status`",
            'kode_forecast'         => "VARCHAR(100) DEFAULT NULL AFTER `id_forecast`",
            'forecast_confirmed_by' => "INT(11) DEFAULT NULL AFTER `kode_forecast`",
            'forecast_confirmed_at' => "DATETIME DEFAULT NULL AFTER `forecast_confirmed_by`",
            'forecast_catatan'      => "TEXT DEFAULT NULL AFTER `forecast_confirmed_at`",
            'id_po_pending'         => "INT(11) DEFAULT NULL AFTER `kode_po_supplier`",
            'po_pending_slot'       => "TINYINT(2) DEFAULT NULL AFTER `id_po_pending`",
            'id_po_masuk'           => "INT(11) DEFAULT NULL AFTER `po_pending_slot`",
            'id_po_masuk_item'      => "INT(11) DEFAULT NULL AFTER `id_po_masuk`"
        ] as $col => $def) {
            $chk = @$this->db->query("SHOW COLUMNS FROM `po_indent` LIKE '{$col}'");
            if ($chk && $chk->num_rows() === 0) {
                @$this->db->query("ALTER TABLE `po_indent` ADD COLUMN `{$col}` {$def}");
            }
        }

        $this->db->db_debug = $origDebug;
    }

    /**
     * Sinkronisasi otomatis barang inden dari PO Masuk (update CRO) ke tabel po_indent (PO Pending).
     * Jika $id_po diisi, hanya menyinkronkan 1 PO; jika null, menyinkronkan semua PO inden aktif.
     */
    public function syncIndentItemsToPoPending($id_po = null)
    {
        if (!$this->db->table_exists('po_masuk') || !$this->db->table_exists('po_masuk_item')) {
            return;
        }
        $this->ensurePoPendingSchema();

        $this->db->select('i.id_item, i.id_po, i.id_barang, i.nama_barang, i.tipe_barang, i.qty, i.qty_ready, i.status_item, i.catatan, i.catatan_item,
            p.kode_masuk, p.no_po, p.tanggal_po, p.nama_customer, p.nama_sales, p.cro_user_id, p.created_by, p.created_at, p.status AS po_status, p.deleted AS po_deleted,
            c.nama_customer AS master_nama_customer,
            b.kode_barang AS master_kode_barang');
        $this->db->from('po_masuk_item i');
        $this->db->join('po_masuk p', 'p.id_po = i.id_po', 'inner');
        $this->db->join('customer c', 'c.id_customer = p.id_customer', 'left');
        $this->db->join('barang b', 'b.id_barang = i.id_barang', 'left');

        if ($id_po !== null) {
            $this->db->where('p.id_po', (int)$id_po);
        } else {
            $this->db->where('p.deleted', 0);
            $this->db->where('p.status !=', 'ditolak');
            $this->db->group_start()
                ->where('i.status_item', 'indent')
                ->or_where('(i.qty_ready IS NOT NULL AND i.qty_ready < i.qty)', null, false)
            ->group_end();
        }

        $sourceItems = $this->db->get()->result();

        // Ambil baris po_indent existing yang berasal dari po_masuk_item
        $this->db->from('po_indent')
            ->where('id_po_masuk_item IS NOT NULL', null, false)
            ->where('is_deleted', 0);
        if ($id_po !== null) {
            $this->db->where('id_po_masuk', (int)$id_po);
        }
        $existingRows = $this->db->get()->result();
        $existingByItemId = [];
        foreach ($existingRows as $er) {
            $existingByItemId[(int)$er->id_po_masuk_item] = $er;
        }

        // Ambil baris PO Indent manual/arsip yang masih open (belum tertaut PO Masuk) untuk auto-gabung anti-duplikat
        $unlinkedOpenRows = $this->db->from('po_indent')
            ->where('id_po_masuk_item IS NULL', null, false)
            ->where('is_deleted', 0)
            ->where('status', 0)
            ->get()
            ->result();

        // Hitung nomor urut terakhir untuk kode IND/YYYY/MM/NNN
        $ymPrefix = 'IND/' . date('Y/m') . '/';
        $lastRow = $this->db->select('kode_indent')
            ->from('po_indent')
            ->like('kode_indent', $ymPrefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $nextSeq = 1;
        if ($lastRow && preg_match('/(\d+)$/', $lastRow->kode_indent, $m)) {
            $nextSeq = ((int)$m[1]) + 1;
        }

        $activeIndentItemIds = [];
        $newlyInserted = [];
        foreach ($sourceItems as $it) {
            $itemId   = (int)$it->id_item;
            $poActive = ((int)$it->po_deleted === 0 && strtolower((string)$it->po_status) !== 'ditolak');
            $q        = self::resolveItemQty($it);
            $qtyInd   = (int)ceil($q['qty_indent']);

            if ($poActive && $q['qty_indent'] > 0.0) {
                $activeIndentItemIds[$itemId] = true;
                $namaCust = trim((string)($it->nama_customer ?: ($it->master_nama_customer ?? '')));
                if ($namaCust === '') {
                    $namaCust = '-';
                }
                $noPoCust = trim((string)($it->no_po ?: $it->kode_masuk));
                $tglPo    = !empty($it->tanggal_po) ? date('Y-m-d', strtotime($it->tanggal_po)) : (!empty($it->created_at) ? date('Y-m-d', strtotime($it->created_at)) : date('Y-m-d'));
                $kodeBrg  = trim((string)($it->master_kode_barang ?? ''));
                $ketParts = [];
                if (!empty($it->tipe_barang)) {
                    $ketParts[] = 'Tipe: ' . trim((string)$it->tipe_barang);
                }
                if (!empty($it->catatan_item)) {
                    $ketParts[] = trim((string)$it->catatan_item);
                } elseif (!empty($it->catatan)) {
                    $ketParts[] = trim((string)$it->catatan);
                }
                $ketStr = !empty($ketParts) ? implode(' | ', $ketParts) : null;

                if (isset($existingByItemId[$itemId])) {
                    $ex = $existingByItemId[$itemId];
                    $st = (int)$ex->status;
                    if ($st === 0 || $st === 2 || $st === 9) {
                        $upd = [
                            'nama_customer'  => $namaCust,
                            'no_po_customer' => $noPoCust !== '' ? $noPoCust : null,
                            'tgl_po_customer'=> $tglPo,
                            'nama_marketing' => !empty($it->nama_sales) ? $it->nama_sales : $ex->nama_marketing,
                            'nama_barang'    => $it->nama_barang,
                            'qty'            => max(1, $qtyInd),
                        ];
                        if ($kodeBrg !== '' && empty($ex->kode_barang)) {
                            $upd['kode_barang'] = $kodeBrg;
                        }
                        if ($st === 2 || $st === 9) {
                            $upd['status'] = 0;
                            if (empty($ex->id_forecast)) {
                                $upd['forecast_status'] = 'menunggu_konfirmasi';
                            }
                        }
                        $this->db->where('id', (int)$ex->id)->update('po_indent', $upd);
                    }
                } else {
                    $matchedManual = self::findDuplicateIndentRow($unlinkedOpenRows, [
                        'no_po_customer' => $noPoCust,
                        'nama_customer'  => $namaCust,
                        'nama_barang'    => $it->nama_barang,
                        'kode_barang'    => $kodeBrg,
                    ]);
                    if ($matchedManual) {
                        $linkUpd = [
                            'nama_customer'    => $namaCust,
                            'no_po_customer'   => $noPoCust !== '' ? $noPoCust : $matchedManual->no_po_customer,
                            'tgl_po_customer'  => $tglPo,
                            'nama_marketing'   => !empty($it->nama_sales) ? $it->nama_sales : $matchedManual->nama_marketing,
                            'nama_barang'      => $it->nama_barang,
                            'qty'              => max(1, $qtyInd),
                            'id_po_masuk'      => (int)$it->id_po,
                            'id_po_masuk_item' => $itemId,
                        ];
                        if ($kodeBrg !== '' && empty($matchedManual->kode_barang)) {
                            $linkUpd['kode_barang'] = $kodeBrg;
                        }
                        $this->db->where('id', (int)$matchedManual->id)->update('po_indent', $linkUpd);
                        $unlinkedOpenRows = array_values(array_filter($unlinkedOpenRows, function ($ur) use ($matchedManual) {
                            return (int)$ur->id !== (int)$matchedManual->id;
                        }));
                    } else {
                        $kodeIndent = $ymPrefix . str_pad((string)$nextSeq, 3, '0', STR_PAD_LEFT);
                        $nextSeq++;
                        $rowInsert = [
                            'kode_indent'      => $kodeIndent,
                            'nama_customer'    => $namaCust,
                            'no_po_customer'   => $noPoCust !== '' ? $noPoCust : null,
                            'tgl_po_customer'  => $tglPo,
                            'nama_marketing'   => !empty($it->nama_sales) ? $it->nama_sales : null,
                            'nama_barang'      => $it->nama_barang,
                            'kode_barang'      => $kodeBrg !== '' ? $kodeBrg : null,
                            'qty'              => max(1, $qtyInd),
                            'keterangan'       => $ketStr,
                            'status'           => 0,
                            'forecast_status'  => 'menunggu_konfirmasi',
                            'id_po_masuk'      => (int)$it->id_po,
                            'id_po_masuk_item' => $itemId,
                            'created_by'       => !empty($it->cro_user_id) ? (int)$it->cro_user_id : (!empty($it->created_by) ? (int)$it->created_by : null),
                        ];
                        $this->db->insert('po_indent', $rowInsert);
                        $newlyInserted[] = $rowInsert;
                    }
                }
            }
        }

        if ($id_po !== null && !empty($newlyInserted)) {
            $this->notifyPicForecastNewIndents($newlyInserted);
        }

        // Tandai selesai / batal untuk baris po_indent dari PO Masuk yang sumbernya sudah ready atau dibatalkan
        foreach ($existingByItemId as $itemId => $ex) {
            if (isset($activeIndentItemIds[$itemId])) {
                continue;
            }
            $st = (int)$ex->status;
            if (!in_array($st, [0, 1], true)) {
                continue;
            }
            $src = $this->db->select('i.id_item, i.qty, i.qty_ready, i.status_item, p.status AS po_status, p.deleted AS po_deleted')
                ->from('po_masuk_item i')
                ->join('po_masuk p', 'p.id_po = i.id_po', 'inner')
                ->where('i.id_item', $itemId)
                ->limit(1)
                ->get()
                ->row();
            if (!$src || (int)$src->po_deleted === 1 || strtolower((string)$src->po_status) === 'ditolak') {
                if ($st === 0) {
                    $this->db->where('id', (int)$ex->id)->update('po_indent', ['status' => 9]);
                }
            } else {
                $qSrc = self::resolveItemQty($src);
                if ($qSrc['qty_indent'] <= 0.0) {
                    $this->db->where('id', (int)$ex->id)->update('po_indent', ['status' => 2]);
                }
            }
        }
    }
}
