<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_jadwal_instalasi extends CI_Model
{
    protected $table = 'jadwal_instalasi_unit';

    const FORM_CUSTOMER_URL = 'https://docs.google.com/forms/d/1hbzLy6yq-XnAHJooouzI6UFErwuPH6w292XNhK1aKjM/viewform?edit_requested=true';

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

    public function ensureTable()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        if ($this->db->table_exists($this->table)) {
            return;
        }
        $sqlPath = FCPATH . 'sql_jadwal_instalasi_unit.sql';
        if (file_exists($sqlPath)) {
            $sql = file_get_contents($sqlPath);
            if ($sql) {
                $this->db->query($sql);
            }
        }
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

    public function getById($id)
    {
        $this->ensureTable();
        return $this->db->select('j.*, p.nama as teknisi_nama, pv.nama as verif_visilab_nama, pt.nama as verif_teknisi_nama, pc.nama as created_by_nama, pa.nama as akomodasi_verified_nama')
            ->from($this->table . ' j')
            ->join('pengguna p', 'p.pengguna_id = j.teknisi_id', 'left')
            ->join('pengguna pv', 'pv.pengguna_id = j.verif_visilab_by', 'left')
            ->join('pengguna pt', 'pt.pengguna_id = j.verif_teknisi_by', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = j.created_by', 'left')
            ->join('pengguna pa', 'pa.pengguna_id = j.akomodasi_verified_by', 'left')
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
            'status' => $row->status === 'selesai' ? 'selesai' : 'terjadwal',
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

        // Dari jadwal_instalasi_unit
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

        // Dari visilab_jadwal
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
     * Estimasi moda, waktu tempuh, dan biaya perjalanan berdasarkan jarak (km).
     */
    public static function estimateTravel($distanceKm)
    {
        if ($distanceKm <= 40) {
            return [
                'moda' => 'Transport Lokal',
                'jam_tempuh' => max(1, round($distanceKm / 25, 1)),
                'estimasi_biaya' => 150000,
                'perlu_pesawat' => 0
            ];
        }
        if ($distanceKm <= 550) {
            // Darat / Kereta (estimasi ~Rp 1.200/km + operasional)
            $biaya = round((150000 + ($distanceKm * 1200)) / 10000) * 10000;
            return [
                'moda' => 'Darat / Kereta',
                'jam_tempuh' => round(($distanceKm * 1.25) / 65, 1),
                'estimasi_biaya' => (int) $biaya,
                'perlu_pesawat' => 0
            ];
        }
        // Pesawat (estimasi tiket PP/sekali jalan + transport bandara)
        $biaya = round((1100000 + ($distanceKm * 850)) / 50000) * 50000;
        return [
            'moda' => 'Pesawat',
            'jam_tempuh' => round(2.5 + ($distanceKm / 700), 1),
            'estimasi_biaya' => (int) $biaya,
            'perlu_pesawat' => 1
        ];
    }

    /**
     * Rekomendasi teknisi berdasarkan ketersediaan, lokasi terakhir, jarak, dan estimasi biaya.
     */
    public function recommendTeknisi($teknisiList, $targetKota, $targetProvinsi, $startDate, $endDate = null, $excludeId = null)
    {
        $targetCoords = self::resolveCoords($targetKota, $targetProvinsi);
        $results = [];

        foreach ($teknisiList as $t) {
            $tid = isset($t->pengguna_id) ? (int) $t->pengguna_id : (int) $t->id;
            $conflict = $startDate ? $this->checkTeknisiConflict($tid, $startDate, $endDate, $excludeId) : false;
            $lastLoc = $startDate ? $this->getTeknisiLastLocation($tid, $startDate, $excludeId) : [
                'kota' => 'Jakarta', 'provinsi' => 'DKI Jakarta', 'tanggal' => null, 'sumber' => 'Basecamp / Kantor Pusat'
            ];

            $fromCoords = self::resolveCoords($lastLoc['kota'], $lastLoc['provinsi']);
            $distanceKm = self::haversineKm($fromCoords[0], $fromCoords[1], $targetCoords[0], $targetCoords[1]);
            $est = self::estimateTravel($distanceKm);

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
                'estimasi_biaya' => $est['estimasi_biaya'],
                'perlu_pesawat' => $est['perlu_pesawat'],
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
     * Ambil daftar pengguna_id berdasarkan divisi/role untuk pengiriman notifikasi.
     */
    public function getRecipientIdsByKeyword($keywords)
    {
        if (!$this->db->table_exists('pengguna')) {
            return [];
        }
        $this->db->select('pengguna_id')->from('pengguna')->where('status', 1);
        $this->db->group_start();
        foreach ((array) $keywords as $kw) {
            $this->db->or_like('level', $kw);
            $this->db->or_like('divisi', $kw);
        }
        $this->db->group_end();
        $rows = $this->db->get()->result();
        return array_map(function ($r) { return (int) $r->pengguna_id; }, $rows);
    }
}
