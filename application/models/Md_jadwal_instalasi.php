<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_jadwal_instalasi extends CI_Model
{
    protected $table = 'jadwal_instalasi_unit';

    const FORM_CUSTOMER_URL = 'https://docs.google.com/forms/d/1hbzLy6yq-XnAHJooouzI6UFErwuPH6w292XNhK1aKjM/viewform?edit_requested=true';
    const TARIF_UANG_SAKU = 110000;
    const TARIF_HOTEL_MALAM = 300000;
    const TARIF_BAGASI = 500000;
    const TARIF_PULSA = 20000;
    const TARIF_TRANSPORT_LOKASI = 100000;

    // Koordinat kota/provinsi utama Indonesia (lat, lon) untuk estimasi jarak & efisiensi biaya.
    // shortcut: estimasi jarak lurus (Haversine) + tarif indikatif, upgrade ke API rute/tiket jika butuh harga real-time.
    protected static $cityCoords = [
        'jakarta' => [-6.2088, 106.8456],
        'dki jakarta' => [-6.2088, 106.8456],
        'bogor' => [-6.5971, 106.8060],
        'depok' => [-6.4025, 106.7942],
        'tangerang' => [-6.1783, 106.6319],
        'bekasi' => [-6.2383, 106.9756],
        'bandung' => [-6.9175, 107.6191],
        'jawa barat' => [-6.9175, 107.6191],
        'cirebon' => [-6.7320, 108.5523],
        'tasikmalaya' => [-7.3274, 108.2207],
        'semarang' => [-6.9667, 110.4167],
        'jawa tengah' => [-6.9667, 110.4167],
        'solo' => [-7.5755, 110.8243],
        'surakarta' => [-7.5755, 110.8243],
        'yogyakarta' => [-7.7956, 110.3695],
        'jogja' => [-7.7956, 110.3695],
        'di yogyakarta' => [-7.7956, 110.3695],
        'sleman' => [-7.7167, 110.3500],
        'bantul' => [-7.8897, 110.3289],
        'surabaya' => [-7.2575, 112.7521],
        'jawa timur' => [-7.2575, 112.7521],
        'malang' => [-7.9666, 112.6326],
        'sidoarjo' => [-7.4478, 112.7183],
        'banten' => [-6.1200, 106.1503],
        'serang' => [-6.1200, 106.1503],
        'bandar lampung' => [-5.4292, 105.2610],
        'lampung' => [-5.4292, 105.2610],
        'palembang' => [-2.9761, 104.7754],
        'sumatera selatan' => [-2.9761, 104.7754],
        'jambi' => [-1.6101, 103.6131],
        'bengkulu' => [-3.7928, 102.2608],
        'pekanbaru' => [0.5071, 101.4478],
        'riau' => [0.5071, 101.4478],
        'batam' => [1.0456, 104.0305],
        'kepulauan riau' => [0.9188, 104.4556],
        'padang' => [-0.9471, 100.4172],
        'sumatera barat' => [-0.9471, 100.4172],
        'medan' => [3.5952, 98.6722],
        'sumatera utara' => [3.5952, 98.6722],
        'banda aceh' => [5.5483, 95.3238],
        'aceh' => [5.5483, 95.3238],
        'denpasar' => [-8.6705, 115.2126],
        'bali' => [-8.6705, 115.2126],
        'mataram' => [-8.5833, 116.1167],
        'nusa tenggara barat' => [-8.5833, 116.1167],
        'kupang' => [-10.1772, 123.6070],
        'nusa tenggara timur' => [-10.1772, 123.6070],
        'pontianak' => [-0.0263, 109.3425],
        'kalimantan barat' => [-0.0263, 109.3425],
        'palangkaraya' => [-2.2161, 113.9139],
        'kalimantan tengah' => [-2.2161, 113.9139],
        'banjarmasin' => [-3.3186, 114.5944],
        'kalimantan selatan' => [-3.3186, 114.5944],
        'balikpapan' => [-1.2379, 116.8529],
        'samarinda' => [-0.5022, 117.1536],
        'kalimantan timur' => [-0.5022, 117.1536],
        'makassar' => [-5.1477, 119.4327],
        'sulawesi selatan' => [-5.1477, 119.4327],
        'palu' => [-0.8917, 119.8707],
        'sulawesi tengah' => [-0.8917, 119.8707],
        'kendari' => [-3.9985, 122.5129],
        'sulawesi tenggara' => [-3.9985, 122.5129],
        'manado' => [1.4748, 124.8421],
        'sulawesi utara' => [1.4748, 124.8421],
        'gorontalo' => [0.5435, 123.0568],
        'ambon' => [-3.6954, 128.1814],
        'maluku' => [-3.6954, 128.1814],
        'jayapura' => [-2.5916, 140.6690],
        'papua' => [-2.5916, 140.6690],
    ];

    /**
     * Buat tabel jika belum ada, dan tambahkan kolom SOP baru jika tabel versi awal sudah terpasang.
     */
    public function ensureTable()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        if (!$this->db->table_exists($this->table)) {
            $sql = "CREATE TABLE IF NOT EXISTS `{$this->table}` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `kode_jadwal` VARCHAR(32) NOT NULL,
                `jenis_po` ENUM('PO Mesin','PO Ukes & Upar','PO Kalibrasi') NOT NULL DEFAULT 'PO Mesin',
                `no_po` VARCHAR(100) DEFAULT NULL,
                `id_pelanggan` INT(11) DEFAULT NULL,
                `nama_customer` VARCHAR(200) NOT NULL,
                `alamat_customer` TEXT DEFAULT NULL,
                `provinsi` VARCHAR(100) DEFAULT NULL,
                `kota` VARCHAR(100) DEFAULT NULL,
                `unit_instalasi` VARCHAR(255) NOT NULL,
                `catatan` TEXT DEFAULT NULL,
                `tanggal_mulai` DATE DEFAULT NULL,
                `tanggal_selesai` DATE DEFAULT NULL,
                `teknisi_id` INT(11) DEFAULT NULL,
                `visilab_jadwal_id` INT(11) DEFAULT NULL,
                `form_customer_sent_at` DATETIME DEFAULT NULL,
                `form_customer_catatan` TEXT DEFAULT NULL,
                `verif_visilab_by` INT(11) DEFAULT NULL,
                `verif_visilab_at` DATETIME DEFAULT NULL,
                `verif_teknisi_by` INT(11) DEFAULT NULL,
                `verif_teknisi_at` DATETIME DEFAULT NULL,
                `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
                `surat_dinas_status` VARCHAR(32) NOT NULL DEFAULT 'belum',
                `surat_dinas_diajukan_by` INT(11) DEFAULT NULL,
                `surat_dinas_diajukan_at` DATETIME DEFAULT NULL,
                `surat_dinas_approved_by` INT(11) DEFAULT NULL,
                `surat_dinas_approved_at` DATETIME DEFAULT NULL,
                `surat_dinas_catatan_approval` TEXT DEFAULT NULL,
                `surat_dinas_nomor` VARCHAR(100) DEFAULT NULL,
                `surat_dinas_file` VARCHAR(255) DEFAULT NULL,
                `surat_dinas_ga_by` INT(11) DEFAULT NULL,
                `surat_dinas_ga_at` DATETIME DEFAULT NULL,
                `perlu_pesawat` TINYINT(1) NOT NULL DEFAULT 0,
                `opsi_jadwal_pesawat` TEXT DEFAULT NULL,
                `pesawat_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `pesawat_lampiran` VARCHAR(255) DEFAULT NULL,
                `pesawat_status` VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu',
                `pesawat_kode_booking` VARCHAR(120) DEFAULT NULL,
                `pesawat_approved_by` INT(11) DEFAULT NULL,
                `pesawat_approved_at` DATETIME DEFAULT NULL,
                `perlu_hotel` TINYINT(1) NOT NULL DEFAULT 0,
                `hotel_nama` VARCHAR(200) DEFAULT NULL,
                `hotel_checkin` DATE DEFAULT NULL,
                `hotel_checkout` DATE DEFAULT NULL,
                `hotel_malam` INT(11) NOT NULL DEFAULT 0,
                `hotel_nominal` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `hotel_status` VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu',
                `hotel_kode_booking` VARCHAR(120) DEFAULT NULL,
                `hotel_approved_by` INT(11) DEFAULT NULL,
                `hotel_approved_at` DATETIME DEFAULT NULL,
                `hari_dinas` INT(11) NOT NULL DEFAULT 1,
                `biaya_darat` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_bagasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_uang_saku` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_pulsa` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_transport_lokasi` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `biaya_lain` DECIMAL(14,2) NOT NULL DEFAULT 0,
                `estimasi_biaya` DECIMAL(14,2) DEFAULT NULL,
                `akomodasi_status` VARCHAR(32) NOT NULL DEFAULT 'belum',
                `akomodasi_catatan` TEXT DEFAULT NULL,
                `akomodasi_verified_by` INT(11) DEFAULT NULL,
                `akomodasi_verified_at` DATETIME DEFAULT NULL,
                `biaya_approved_by` INT(11) DEFAULT NULL,
                `biaya_approved_at` DATETIME DEFAULT NULL,
                `biaya_approval_catatan` TEXT DEFAULT NULL,
                `dokumentasi` VARCHAR(255) DEFAULT NULL,
                `status` VARCHAR(32) NOT NULL DEFAULT 'draft',
                `created_by` INT(11) DEFAULT NULL,
                `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) DEFAULT NULL,
                `updated_at` DATETIME DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_kode_jadwal` (`kode_jadwal`),
                KEY `idx_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
                KEY `idx_teknisi` (`teknisi_id`),
                KEY `idx_status` (`status`),
                KEY `idx_visilab_jadwal` (`visilab_jadwal_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
            @$this->db->query($sql);
        } else {
            // Upgrade otomatis jika tabel sudah dibuat dari versi sebelumnya
            $existingCols = array_flip($this->db->list_fields($this->table));
            $addCols = [
                'form_customer_catatan' => 'TEXT DEFAULT NULL',
                'surat_dinas_approved_by' => 'INT(11) DEFAULT NULL',
                'surat_dinas_approved_at' => 'DATETIME DEFAULT NULL',
                'surat_dinas_catatan_approval' => 'TEXT DEFAULT NULL',
                'surat_dinas_file' => 'VARCHAR(255) DEFAULT NULL',
                'surat_dinas_ga_by' => 'INT(11) DEFAULT NULL',
                'surat_dinas_ga_at' => 'DATETIME DEFAULT NULL',
                'pesawat_nominal' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'pesawat_lampiran' => 'VARCHAR(255) DEFAULT NULL',
                'pesawat_status' => "VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu'",
                'pesawat_kode_booking' => 'VARCHAR(120) DEFAULT NULL',
                'pesawat_approved_by' => 'INT(11) DEFAULT NULL',
                'pesawat_approved_at' => 'DATETIME DEFAULT NULL',
                'perlu_hotel' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'hotel_nama' => 'VARCHAR(200) DEFAULT NULL',
                'hotel_checkin' => 'DATE DEFAULT NULL',
                'hotel_checkout' => 'DATE DEFAULT NULL',
                'hotel_malam' => 'INT(11) NOT NULL DEFAULT 0',
                'hotel_nominal' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'hotel_status' => "VARCHAR(32) NOT NULL DEFAULT 'tidak_perlu'",
                'hotel_kode_booking' => 'VARCHAR(120) DEFAULT NULL',
                'hotel_approved_by' => 'INT(11) DEFAULT NULL',
                'hotel_approved_at' => 'DATETIME DEFAULT NULL',
                'hari_dinas' => 'INT(11) NOT NULL DEFAULT 1',
                'biaya_darat' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_bagasi' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_uang_saku' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_pulsa' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_transport_lokasi' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_lain' => 'DECIMAL(14,2) NOT NULL DEFAULT 0',
                'biaya_approved_by' => 'INT(11) DEFAULT NULL',
                'biaya_approved_at' => 'DATETIME DEFAULT NULL',
                'biaya_approval_catatan' => 'TEXT DEFAULT NULL',
            ];
            foreach ($addCols as $col => $def) {
                if (!isset($existingCols[$col])) {
                    @$this->db->query("ALTER TABLE `{$this->table}` ADD COLUMN `{$col}` {$def}");
                }
            }
            // Pastikan kolom status menampung status SOP baru (ubah dari ENUM lama ke VARCHAR(32))
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `surat_dinas_status` VARCHAR(32) NOT NULL DEFAULT 'belum'");
            @$this->db->query("ALTER TABLE `{$this->table}` MODIFY COLUMN `akomodasi_status` VARCHAR(32) NOT NULL DEFAULT 'belum'");
        }

        $this->db->db_debug = $origDebug;
    }

    public function generateKode()
    {
        $prefix = 'INST-' . date('Ym') . '-';
        $row = $this->db->select('kode_jadwal')
            ->from($this->table)
            ->like('kode_jadwal', $prefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $next = 1;
        if ($row && preg_match('/(\d+)$/', $row->kode_jadwal, $m)) {
            $next = (int) $m[1] + 1;
        }
        return $prefix . str_pad($next, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Aturan H-3: tanggal mulai minimal 3 hari dari hari ini.
     */
    public static function isValidHMinus3($tanggalMulai, $today = null)
    {
        if (empty($tanggalMulai)) {
            return false;
        }
        $base = $today ? strtotime($today) : strtotime(date('Y-m-d'));
        $minDate = strtotime('+3 days', $base);
        $target = strtotime($tanggalMulai);
        return $target !== false && $target >= $minDate;
    }

    /**
     * Hitung jumlah hari dinas inklusif (minimal 1 hari).
     */
    public static function countHariDinas($startDate, $endDate = null)
    {
        if (empty($startDate)) {
            return 1;
        }
        $s = strtotime($startDate);
        $e = !empty($endDate) ? strtotime($endDate) : $s;
        if ($s === false || $e === false || $e < $s) {
            return 1;
        }
        return max(1, (int) round(($e - $s) / 86400) + 1);
    }

    /**
     * Hitung Rincian Biaya Dinas sesuai SOP:
     * - Uang Saku & Makan: Rp 110.000 / hari
     * - Hotel / Penginapan: Rp 300.000 / malam (jika perlu hotel)
     * - Bagasi: Rp 500.000 (opsional via checkbox perlu_bagasi)
     * - Pulsa: Rp 20.000, Transport Lokal: Rp 100.000
     */
    public static function calculateSopBiayaDinas($input)
    {
        $hari = max(1, (int) ($input['hari_dinas'] ?? 1));
        $perluPesawat = !empty($input['perlu_pesawat']) ? 1 : 0;
        $perluHotel = !empty($input['perlu_hotel']) ? 1 : 0;
        $hasBagasiFlag = array_key_exists('perlu_bagasi', $input);
        $perluBagasi = $hasBagasiFlag ? (!empty($input['perlu_bagasi']) ? 1 : 0) : ((float) ($input['biaya_bagasi'] ?? 0) > 0 ? 1 : 0);

        $pesawat = $perluPesawat ? max(0, (float) ($input['pesawat_nominal'] ?? 0)) : 0;
        $darat = max(0, (float) ($input['biaya_darat'] ?? 0));
        $hotelMalam = $perluHotel ? max(1, (int) ($input['hotel_malam'] ?? max($hari - 1, 1))) : 0;
        $hotel = $perluHotel ? max(0, (float) ($input['hotel_nominal'] ?? ($hotelMalam * self::TARIF_HOTEL_MALAM))) : 0;

        if ($perluBagasi) {
            $bagasi = isset($input['biaya_bagasi']) && $input['biaya_bagasi'] !== '' && (float) $input['biaya_bagasi'] > 0
                ? (float) $input['biaya_bagasi']
                : self::TARIF_BAGASI;
        } else {
            $bagasi = 0;
        }

        $uangSaku = isset($input['biaya_uang_saku']) && $input['biaya_uang_saku'] !== ''
            ? max(0, (float) $input['biaya_uang_saku'])
            : ($hari * self::TARIF_UANG_SAKU);
        $pulsa = isset($input['biaya_pulsa']) && $input['biaya_pulsa'] !== ''
            ? max(0, (float) $input['biaya_pulsa'])
            : self::TARIF_PULSA;
        $transportLokasi = isset($input['biaya_transport_lokasi']) && $input['biaya_transport_lokasi'] !== ''
            ? max(0, (float) $input['biaya_transport_lokasi'])
            : self::TARIF_TRANSPORT_LOKASI;
        $lain = max(0, (float) ($input['biaya_lain'] ?? 0));

        $total = $pesawat + $darat + $hotel + $bagasi + $uangSaku + $pulsa + $transportLokasi + $lain;

        return [
            'hari_dinas' => $hari,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_nominal' => $pesawat,
            'perlu_hotel' => $perluHotel,
            'hotel_malam' => $hotelMalam,
            'hotel_nominal' => $hotel,
            'perlu_bagasi' => $perluBagasi,
            'biaya_darat' => $darat,
            'biaya_bagasi' => $bagasi,
            'biaya_uang_saku' => $uangSaku,
            'biaya_pulsa' => $pulsa,
            'biaya_transport_lokasi' => $transportLokasi,
            'biaya_lain' => $lain,
            'total' => $total,
        ];
    }

    public function getById($id)
    {
        $this->ensureTable();
        return $this->db->select(
            'j.*, '
            . 'p.nama as teknisi_nama, p.no_hp as teknisi_hp, '
            . 'pv.nama as verif_visilab_nama, pt.nama as verif_teknisi_nama, '
            . 'pc.nama as created_by_nama, '
            . 'psd.nama as surat_dinas_approved_nama, pga.nama as surat_dinas_ga_nama, '
            . 'pa.nama as akomodasi_verified_nama, pba.nama as biaya_approved_nama'
        )
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = j.verif_visilab_by', 'left')
            ->join('pengguna pt', 'pt.pengguna_id = j.verif_teknisi_by', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = j.created_by', 'left')
            ->join('pengguna psd', 'psd.pengguna_id = j.surat_dinas_approved_by', 'left')
            ->join('pengguna pga', 'pga.pengguna_id = j.surat_dinas_ga_by', 'left')
            ->join('pengguna pa', 'pa.pengguna_id = j.akomodasi_verified_by', 'left')
            ->join('pengguna pba', 'pba.pengguna_id = j.biaya_approved_by', 'left')
            ->where('j.id', (int) $id)
            ->get()
            ->row();
    }

    public function getList($filters = [])
    {
        $this->ensureTable();
        $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left');

        if (!empty($filters['status'])) {
            $this->db->where('j.status', $filters['status']);
        }
        if (!empty($filters['teknisi_id'])) {
            $this->db->where('j.teknisi_id', (int) $filters['teknisi_id']);
        }
        if (!empty($filters['month']) && !empty($filters['year'])) {
            $m = str_pad((int) $filters['month'], 2, '0', STR_PAD_LEFT);
            $y = (int) $filters['year'];
            $start = "$y-$m-01";
            $end = date('Y-m-t', strtotime($start));
            $this->db->where("(j.tanggal_mulai BETWEEN '$start' AND '$end' OR (j.tanggal_mulai IS NULL AND j.created_at BETWEEN '$start 00:00:00' AND '$end 23:59:59'))", null, false);
        } elseif (!empty($filters['year'])) {
            $y = (int) $filters['year'];
            $this->db->where("(YEAR(j.tanggal_mulai) = $y OR (j.tanggal_mulai IS NULL AND YEAR(j.created_at) = $y))", null, false);
        }

        $this->db->order_by('COALESCE(j.tanggal_mulai, DATE(j.created_at))', 'DESC', false);
        $this->db->order_by('j.id', 'DESC');
        return $this->db->get()->result();
    }

    /**
     * Ambil daftar jadwal yang sedang membutuhkan tindakan/approval dari user saat ini.
     */
    public function getApprovalQueue($roles)
    {
        $this->ensureTable();
        $all = $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->where_not_in('j.status', ['selesai', 'batal'])
            ->order_by('COALESCE(j.tanggal_mulai, DATE(j.created_at))', 'ASC', false)
            ->get()
            ->result();

        $queue = [];
        foreach ($all as $r) {
            $tasks = [];
            if ($r->status === 'rencana' && !$r->verif_visilab_at && !empty($roles['is_visilab_cro'])) {
                $tasks[] = 'Verifikasi Kelayakan (Admin Visilab)';
            }
            if ($r->status === 'rencana' && !$r->verif_teknisi_at && (!empty($roles['is_teknisi']) || !empty($roles['is_admin']))) {
                $tasks[] = 'Verifikasi Kelayakan (Teknisi)';
            }
            if ((int) $r->is_locked === 1 && $r->surat_dinas_status === 'diajukan' && !empty($roles['is_head_tech'])) {
                $tasks[] = 'Approval Pengajuan Dinas (Head of Technician)';
            }
            if ((int) $r->is_locked === 1 && in_array($r->surat_dinas_status, ['disetujui_atasan', 'diproses'], true) && !empty($roles['is_ga'])) {
                $tasks[] = 'Penerbitan Surat Dinas (GA)';
            }
            if ((int) $r->is_locked === 1 && $r->akomodasi_status === 'menunggu' && !empty($roles['is_accounting'])) {
                $tasks[] = 'Verifikasi Akomodasi Hotel/Pesawat & Biaya (Accounting)';
            }
            if ((int) $r->is_locked === 1 && $r->akomodasi_status === 'verifikasi_acc' && !empty($roles['is_head_accounting'])) {
                $tasks[] = 'Approval Final Biaya Dinas (Head of Accounting)';
            }
            if (!empty($tasks)) {
                $r->pending_tasks = $tasks;
                $queue[] = $r;
            }
        }
        return $queue;
    }

    public function getCalendarEvents($year)
    {
        $this->ensureTable();
        $y = (int) $year;
        $start = "$y-01-01";
        $end = "$y-12-31";
        return $this->db->select('j.*, p.nama as teknisi_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->where('j.tanggal_mulai IS NOT NULL', null, false)
            ->where('j.status !=', 'batal')
            ->where('j.tanggal_mulai <=', $end)
            ->where('COALESCE(j.tanggal_selesai, j.tanggal_mulai) >=', $start, false)
            ->order_by('j.tanggal_mulai', 'ASC')
            ->get()
            ->result();
    }

    public function insert($data)
    {
        $this->ensureTable();
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }

    public function update($id, $data)
    {
        $this->ensureTable();
        return $this->db->where('id', (int) $id)->update($this->table, $data);
    }

    /**
     * Cek bentrok teknisi di jadwal_instalasi_unit DAN visilab_jadwal.
     */
    public function checkTeknisiConflict($teknisiId, $startDate, $endDate = null, $excludeId = null, $excludeVisilabId = null)
    {
        $this->ensureTable();
        $teknisiId = (int) $teknisiId;
        if ($teknisiId <= 0 || empty($startDate)) {
            return false;
        }
        $endDate = !empty($endDate) ? $endDate : $startDate;

        // 1. Cek di jadwal_instalasi_unit
        $this->db->select('id, kode_jadwal, nama_customer, tanggal_mulai, tanggal_selesai')
            ->from($this->table)
            ->where('teknisi_id', $teknisiId)
            ->where('status !=', 'batal')
            ->where('tanggal_mulai IS NOT NULL', null, false)
            ->where('tanggal_mulai <=', $endDate)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) >=', $startDate, false);
        if ($excludeId) {
            $this->db->where('id !=', (int) $excludeId);
        }
        $c1 = $this->db->get()->row();
        if ($c1) {
            return [
                'source' => 'Jadwal Instalasi',
                'label' => $c1->kode_jadwal . ' - ' . $c1->nama_customer . ' (' . $c1->tanggal_mulai . ')'
            ];
        }

        // 2. Cek di visilab_jadwal (integrasi kalender Visilab)
        if ($this->db->table_exists('visilab_jadwal')) {
            $fields = $this->db->list_fields('visilab_jadwal');
            $hasRange = in_array('tanggal_mulai', $fields, true);
            $startCol = $hasRange ? 'COALESCE(tanggal_mulai, tanggal)' : 'tanggal';
            $endCol = (in_array('tanggal_selesai', $fields, true) && $hasRange)
                ? 'COALESCE(tanggal_selesai, tanggal_mulai, tanggal)'
                : $startCol;

            $this->db->select('id, jenis_jadwal, lokasi_alamat')
                ->from('visilab_jadwal')
                ->where('teknisi_id', $teknisiId)
                ->where("$startCol <= " . $this->db->escape($endDate), null, false)
                ->where("$endCol >= " . $this->db->escape($startDate), null, false);
            if ($excludeVisilabId) {
                $this->db->where('id !=', (int) $excludeVisilabId);
            }
            $c2 = $this->db->get()->row();
            if ($c2) {
                return [
                    'source' => 'Kalender Visilab',
                    'label' => trim(($c2->jenis_jadwal ?: 'Jadwal Visilab') . ' - ' . substr((string) $c2->lokasi_alamat, 0, 40))
                ];
            }
        }

        return false;
    }

    /**
     * Sinkronisasi jadwal terkunci ke tabel visilab_jadwal agar tampil di kalender Visilab & anti-bentrok.
     */
    public function syncToVisilabJadwal($row)
    {
        if (!$row || empty($row->tanggal_mulai) || !$this->db->table_exists('visilab_jadwal')) {
            return null;
        }
        $fields = array_flip($this->db->list_fields('visilab_jadwal'));
        $payload = array_intersect_key([
            'jenis_jadwal' => 'Instalasi - ' . $row->jenis_po,
            'teknisi_id' => $row->teknisi_id,
            'lokasi_pelanggan_id' => $row->id_pelanggan,
            'provinsi' => $row->provinsi,
            'kab_kota' => $row->kota,
            'lokasi_alamat' => $row->nama_customer . ($row->alamat_customer ? ' - ' . $row->alamat_customer : ''),
            'tanggal' => $row->tanggal_mulai,
            'tanggal_mulai' => $row->tanggal_mulai,
            'tanggal_selesai' => $row->tanggal_selesai ?: $row->tanggal_mulai,
            'status' => $row->status === 'selesai' ? 'Selesai' : 'On Proses',
        ], $fields);

        if (!empty($row->visilab_jadwal_id)) {
            $this->db->where('id', (int) $row->visilab_jadwal_id)->update('visilab_jadwal', $payload);
            return (int) $row->visilab_jadwal_id;
        }

        $this->db->insert('visilab_jadwal', $payload);
        $vjId = (int) $this->db->insert_id();
        if ($vjId > 0) {
            $this->update($row->id, ['visilab_jadwal_id' => $vjId]);
        }
        return $vjId;
    }

    /**
     * Deteksi lokasi terakhir teknisi sebelum tanggal target (dari jadwal_instalasi_unit & visilab_jadwal).
     */
    public function getTeknisiLastLocation($teknisiId, $beforeDate, $excludeId = null)
    {
        $teknisiId = (int) $teknisiId;
        $windowStart = date('Y-m-d', strtotime($beforeDate . ' -14 days'));
        $candidates = [];

        $this->db->select('kota, provinsi, nama_customer, COALESCE(tanggal_selesai, tanggal_mulai) as tgl_akhir', false)
            ->from($this->table)
            ->where('teknisi_id', $teknisiId)
            ->where('status !=', 'batal')
            ->where('tanggal_mulai IS NOT NULL', null, false)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) <=', $beforeDate, false)
            ->where('COALESCE(tanggal_selesai, tanggal_mulai) >=', $windowStart, false);
        if ($excludeId) {
            $this->db->where('id !=', (int) $excludeId);
        }
        $r1 = $this->db->order_by('tgl_akhir', 'DESC')->limit(1)->get()->row();
        if ($r1 && (!empty($r1->kota) || !empty($r1->provinsi))) {
            $candidates[] = [
                'kota' => $r1->kota ?: $r1->provinsi,
                'provinsi' => $r1->provinsi ?: '',
                'tanggal' => $r1->tgl_akhir,
                'sumber' => 'Instalasi: ' . $r1->nama_customer
            ];
        }

        if ($this->db->table_exists('visilab_jadwal')) {
            $fields = $this->db->list_fields('visilab_jadwal');
            if (in_array('kab_kota', $fields, true) || in_array('provinsi', $fields, true)) {
                $endCol = in_array('tanggal_selesai', $fields, true)
                    ? 'COALESCE(tanggal_selesai, tanggal_mulai, tanggal)'
                    : (in_array('tanggal_mulai', $fields, true) ? 'COALESCE(tanggal_mulai, tanggal)' : 'tanggal');
                $r2 = $this->db->select('kab_kota, provinsi, lokasi_alamat, ' . $endCol . ' as tgl_akhir', false)
                    ->from('visilab_jadwal')
                    ->where('teknisi_id', $teknisiId)
                    ->where("$endCol <= " . $this->db->escape($beforeDate), null, false)
                    ->where("$endCol >= " . $this->db->escape($windowStart), null, false)
                    ->order_by('tgl_akhir', 'DESC')
                    ->limit(1)
                    ->get()
                    ->row();
                if ($r2 && (!empty($r2->kab_kota) || !empty($r2->provinsi))) {
                    $candidates[] = [
                        'kota' => $r2->kab_kota ?: $r2->provinsi,
                        'provinsi' => $r2->provinsi ?: '',
                        'tanggal' => $r2->tgl_akhir,
                        'sumber' => 'Visilab: ' . substr((string) $r2->lokasi_alamat, 0, 35)
                    ];
                }
            }
        }

        if (!empty($candidates)) {
            usort($candidates, function ($a, $b) {
                return strcmp($b['tanggal'], $a['tanggal']);
            });
            return $candidates[0];
        }

        return [
            'kota' => 'Jakarta',
            'provinsi' => 'DKI Jakarta',
            'tanggal' => null,
            'sumber' => 'Basecamp / Kantor Pusat'
        ];
    }

    public static function resolveCoords($kota, $provinsi = '')
    {
        $tries = [strtolower(trim((string) $kota)), strtolower(trim((string) $provinsi))];
        foreach ($tries as $raw) {
            if ($raw === '') {
                continue;
            }
            $clean = trim(preg_replace('/^(kota|kabupaten|kab\.?|adm\.?)\s+/i', '', $raw));
            if (isset(self::$cityCoords[$clean])) {
                return self::$cityCoords[$clean];
            }
            foreach (self::$cityCoords as $key => $coords) {
                if (strpos($clean, $key) !== false || strpos($key, $clean) !== false) {
                    return $coords;
                }
            }
        }
        return self::$cityCoords['jakarta'];
    }

    public static function haversineKm($lat1, $lon1, $lat2, $lon2)
    {
        $R = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) * sin($dLat / 2)
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
        return round($R * 2 * atan2(sqrt($a), sqrt(1 - $a)));
    }

    /**
     * Ambil rata-rata biaya transport & hotel real dari jadwal yang sudah disetujui untuk kota tujuan yang sama.
     */
    public function getHistoricalCityAvg($targetKota)
    {
        $kota = trim((string) $targetKota);
        if ($kota === '') {
            return null;
        }
        $this->ensureTable();
        $row = $this->db->select('COUNT(*) as cnt, AVG(pesawat_nominal + biaya_darat) as avg_transport, AVG(CASE WHEN perlu_hotel = 1 AND hotel_malam > 0 THEN hotel_nominal / hotel_malam ELSE NULL END) as avg_hotel_malam', false)
            ->from($this->table)
            ->where('akomodasi_status', 'disetujui')
            ->like('kota', $kota)
            ->where('(pesawat_nominal + biaya_darat) > 0', null, false)
            ->get()
            ->row();
        if ($row && (int) $row->cnt > 0 && (float) $row->avg_transport > 0) {
            return [
                'count' => (int) $row->cnt,
                'avg_transport' => (int) round((float) $row->avg_transport),
                'avg_hotel_malam' => $row->avg_hotel_malam ? (int) round((float) $row->avg_hotel_malam) : null,
            ];
        }
        return null;
    }

    /**
     * Estimasi moda, waktu tempuh, dan biaya perjalanan + komponen SOP (hotel 300rb, uang saku 110rb, pulsa 20rb).
     */
    public static function estimateTravel($distanceKm, $hariDinas = 1, $historical = null)
    {
        $hari = max(1, (int) $hariDinas);
        $perluHotel = $distanceKm > 80 ? 1 : 0;
        $hotelMalam = $perluHotel ? max($hari - 1, 1) : 0;
        $sumberEstimasi = 'Estimasi Jarak';

        if ($distanceKm <= 40) {
            $moda = 'Transport Lokal';
            $jam = max(1, round($distanceKm / 25, 1));
            $transport = 150000;
            $perluPesawat = 0;
        } elseif ($distanceKm <= 550) {
            $moda = 'Darat / Kereta';
            $jam = round(($distanceKm * 1.25) / 65, 1);
            $transport = (int) (round((150000 + ($distanceKm * 1200)) / 10000) * 10000);
            $perluPesawat = 0;
        } else {
            $moda = 'Pesawat';
            $jam = round(2.5 + ($distanceKm / 700), 1);
            $transport = (int) (round((1100000 + ($distanceKm * 850)) / 50000) * 50000);
            $perluPesawat = 1;
        }

        // Jika sudah ada histori real yang disetujui untuk kota tujuan & berangkat dari Basecamp/jarak jauh, pakai rata-rata real
        $hotelTarifMalam = self::TARIF_HOTEL_MALAM;
        if (is_array($historical) && !empty($historical['avg_transport']) && $distanceKm > 80) {
            $transport = (int) $historical['avg_transport'];
            if (!empty($historical['avg_hotel_malam'])) {
                $hotelTarifMalam = (int) $historical['avg_hotel_malam'];
            }
            $sumberEstimasi = 'Historis Real (' . $historical['count'] . 'x)';
        }

        $sop = self::calculateSopBiayaDinas([
            'hari_dinas' => $hari,
            'perlu_pesawat' => $perluPesawat,
            'pesawat_nominal' => $perluPesawat ? $transport : 0,
            'biaya_darat' => $perluPesawat ? 0 : $transport,
            'perlu_hotel' => $perluHotel,
            'hotel_malam' => $hotelMalam,
            'hotel_nominal' => $perluHotel ? ($hotelMalam * $hotelTarifMalam) : 0,
            'perlu_bagasi' => 0,
        ]);

        return [
            'moda' => $moda,
            'jam_tempuh' => $jam,
            'biaya_transport' => $transport,
            'estimasi_biaya' => (int) $sop['total'],
            'perlu_pesawat' => $perluPesawat,
            'perlu_hotel' => $perluHotel,
            'sumber_estimasi' => $sumberEstimasi,
            'sop_rincian' => $sop,
        ];
    }

    /**
     * Rekomendasi teknisi berdasarkan ketersediaan, lokasi terakhir, jarak, dan total estimasi biaya SOP.
     */
    public function recommendTeknisi($teknisiList, $targetKota, $targetProvinsi, $startDate, $endDate = null, $excludeId = null)
    {
        $targetCoords = self::resolveCoords($targetKota, $targetProvinsi);
        $hariDinas = self::countHariDinas($startDate, $endDate);
        $historical = $this->getHistoricalCityAvg($targetKota);
        $results = [];

        foreach ($teknisiList as $t) {
            $tid = isset($t->pengguna_id) ? (int) $t->pengguna_id : (int) $t->id;
            $conflict = $startDate ? $this->checkTeknisiConflict($tid, $startDate, $endDate, $excludeId) : false;
            $lastLoc = $startDate ? $this->getTeknisiLastLocation($tid, $startDate, $excludeId) : [
                'kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta', 'tanggal' => null, 'sumber' => 'Basecamp / Kantor Pusat'
            ];

            $fromCoords = self::resolveCoords($lastLoc['kota'], $lastLoc['provinsi']);
            $distanceKm = self::haversineKm($fromCoords[0], $fromCoords[1], $targetCoords[0], $targetCoords[1]);
            // Hanya pakai histori rata-rata kota jika teknisi berangkat dari Basecamp Jakarta agar perbandingan antar kota tetap akurat
            $useHist = (stripos((string) $lastLoc['kota'], 'jakarta') !== false) ? $historical : null;
            $est = self::estimateTravel($distanceKm, $hariDinas, $useHist);

            $results[] = [
                'teknisi_id' => $tid,
                'nama' => $t->nama,
                'tersedia' => $conflict === false,
                'conflict_info' => $conflict ? $conflict['label'] : null,
                'lokasi_terakhir' => $lastLoc['kota'],
                'lokasi_sumber' => $lastLoc['sumber'],
                'lokasi_tanggal' => $lastLoc['tanggal'],
                'jarak_km' => $distanceKm,
                'moda' => $est['moda'],
                'jam_tempuh' => $est['jam_tempuh'],
                'biaya_transport' => $est['biaya_transport'],
                'estimasi_biaya' => $est['estimasi_biaya'],
                'perlu_pesawat' => $est['perlu_pesawat'],
                'perlu_hotel' => $est['perlu_hotel'],
                'sumber_estimasi' => $est['sumber_estimasi'],
                'is_recommended' => false
            ];
        }

        usort($results, function ($a, $b) {
            if ($a['tersedia'] !== $b['tersedia']) {
                return $a['tersedia'] ? -1 : 1;
            }
            if ($a['estimasi_biaya'] !== $b['estimasi_biaya']) {
                return $a['estimasi_biaya'] <=> $b['estimasi_biaya'];
            }
            return $a['jarak_km'] <=> $b['jarak_km'];
        });

        foreach ($results as &$r) {
            if ($r['tersedia']) {
                $r['is_recommended'] = true;
                break;
            }
        }
        unset($r);

        return $results;
    }

    /**
     * Ambil pengguna_id penerima notifikasi sesuai struktur kolom pengguna yang sebenarnya.
     */
    public function getRecipientIdsByRole($role)
    {
        $staticMap = [
            'ga' => [58, 771, 69, 744],
            'accounting' => [54, 110, 79, 106, 107, 714, 764, 777, 87, 23, 64, 29, 70, 81],
            'head_accounting' => [106, 107],
            'head_tech' => [755],
            'visilab' => [33, 72, 74, 725, 754],
        ];
        $ids = $staticMap[$role] ?? [];

        if (!$this->db->table_exists('pengguna')) {
            return $ids;
        }
        $fields = array_flip($this->db->list_fields('pengguna'));
        if (!isset($fields['pengguna_id'])) {
            return $ids;
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        $this->db->select('pengguna_id')->from('pengguna');
        if (isset($fields['is_active'])) {
            $this->db->where('is_active', 1);
        }

        if ($role === 'ga' && isset($fields['jabatan'])) {
            $this->db->group_start()
                ->like('jabatan', 'general affair')
                ->or_where_in('pengguna_id', $ids)
                ->group_end();
        } elseif ($role === 'accounting' && isset($fields['jabatan'])) {
            $this->db->group_start()
                ->like('jabatan', 'accounting')
                ->or_like('jabatan', 'finance')
                ->or_where_in('pengguna_id', $ids)
                ->group_end();
        } elseif (!empty($ids)) {
            $this->db->where_in('pengguna_id', $ids);
        }

        $rows = @$this->db->get()->result();
        $this->db->db_debug = $origDebug;

        if (is_array($rows)) {
            foreach ($rows as $r) {
                $ids[] = (int) $r->pengguna_id;
            }
        }
        return array_values(array_unique(array_filter($ids)));
    }
}
