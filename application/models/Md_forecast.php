<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_forecast extends CI_Model
{
    public function ensureIntegrationSchema()
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        // Hindari empty($this->db) karena CI_Model mengakses db lewat __get() tanpa __isset()
        $db = $this->db;
        if (!$db || !$db->table_exists('forecast')) {
            return;
        }
        $checked = true;
        $origDebug = $db->db_debug;
        $db->db_debug = FALSE;
        $added = false;
        $chk1 = @$db->query("SHOW COLUMNS FROM `forecast` LIKE 'id_po_supplier'");
        if ($chk1 && $chk1->num_rows() === 0) {
            @$db->query("ALTER TABLE `forecast` ADD COLUMN `id_po_supplier` INT(11) DEFAULT NULL");
            $added = true;
        }
        $chk2 = @$db->query("SHOW COLUMNS FROM `forecast` LIKE 'kode_po_supplier'");
        if ($chk2 && $chk2->num_rows() === 0) {
            @$db->query("ALTER TABLE `forecast` ADD COLUMN `kode_po_supplier` VARCHAR(100) DEFAULT NULL AFTER `id_po_supplier`");
            $added = true;
        }
        if ($added && isset($db->data_cache['field_names']['forecast'])) {
            unset($db->data_cache['field_names']['forecast']);
        }
        if ($db->table_exists('forecast_detail')) {
            $addedDet = false;
            $chk3 = @$db->query("SHOW COLUMNS FROM `forecast_detail` LIKE 'permintaan_po'");
            if ($chk3 && $chk3->num_rows() === 0) {
                @$db->query("ALTER TABLE `forecast_detail` ADD COLUMN `permintaan_po` INT(11) DEFAULT NULL AFTER `permintaan`");
                $addedDet = true;
            }
            $chk4 = @$db->query("SHOW COLUMNS FROM `forecast_detail` LIKE 'rincian_marketing'");
            if ($chk4 && $chk4->num_rows() === 0) {
                @$db->query("ALTER TABLE `forecast_detail` ADD COLUMN `rincian_marketing` TEXT DEFAULT NULL AFTER `keterangan`");
                $addedDet = true;
            }
            if ($addedDet && isset($db->data_cache['field_names']['forecast_detail'])) {
                unset($db->data_cache['field_names']['forecast_detail']);
            }
        }
        $db->db_debug = $origDebug;
    }

    /**
     * Parse daftar tambahan permintaan marketing/stok (JSON atau array) menjadi array rapi.
     */
    public static function decodeMarketingItems($raw)
    {
        if (is_string($raw)) {
            $trim = trim($raw);
            if ($trim === '') {
                return [];
            }
            $decoded = json_decode($trim, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }
        $items = [];
        foreach ($raw as $entry) {
            if (is_object($entry)) {
                $entry = (array) $entry;
            }
            if (!is_array($entry)) {
                continue;
            }
            $qty = max(0, (int) ($entry['qty'] ?? 0));
            $ket = trim((string) ($entry['keterangan'] ?? ''));
            if ($qty <= 0) {
                continue;
            }
            $items[] = [
                'qty'        => $qty,
                'keterangan' => $ket,
            ];
        }
        return $items;
    }

    /**
     * Normalisasi payload 1 baris detail Forecast (Permintaan PO + tambahan Marketing/Stok).
     * Kolom `permintaan` selalu menyimpan total gabungan agar kompatibel dengan rekap & PO Supplier.
     */
    public static function normalizeForecastItemPayload($row)
    {
        if (is_object($row)) {
            $row = (array) $row;
        }
        $hasPoField = is_array($row) && array_key_exists('permintaan_po', $row);
        $rawPo = $hasPoField ? $row['permintaan_po'] : ($row['permintaan'] ?? 0);
        $permintaanPo = max(0, (int) $rawPo);

        $rawMarketing = $row['marketing_items'] ?? ($row['rincian_marketing'] ?? []);
        $marketingItems = self::decodeMarketingItems($rawMarketing);
        $marketingTotal = 0;
        foreach ($marketingItems as $mi) {
            $marketingTotal += (int) $mi['qty'];
        }

        return [
            'permintaan_po'        => $permintaanPo,
            'permintaan_marketing' => $marketingTotal,
            'permintaan'           => $permintaanPo + $marketingTotal,
            'keterangan'           => trim((string) ($row['keterangan'] ?? '')),
            'marketing_items'      => $marketingItems,
            'rincian_marketing'    => !empty($marketingItems)
                ? json_encode($marketingItems, JSON_UNESCAPED_UNICODE)
                : null,
        ];
    }

    /**
     * Lengkapi baris detail Forecast dari DB dengan properti `permintaan_po`, `marketing_items`, dan `permintaan_marketing`.
     */
    public static function enrichForecastDetailRows($rows)
    {
        foreach ((array) $rows as $r) {
            $mItems = self::decodeMarketingItems($r->rincian_marketing ?? null);
            $mTotal = 0;
            foreach ($mItems as $mi) {
                $mTotal += (int) $mi['qty'];
            }
            $totalPerm = max(0, (int) ($r->permintaan ?? 0));
            if (isset($r->permintaan_po) && $r->permintaan_po !== null && $r->permintaan_po !== '') {
                $poQty = max(0, (int) $r->permintaan_po);
            } else {
                $poQty = max(0, $totalPerm - $mTotal);
            }
            $r->permintaan_po        = $poQty;
            $r->marketing_items      = $mItems;
            $r->permintaan_marketing = $mTotal;
        }
        return $rows;
    }

    /**
     * Susun teks kolom Detail saat item PO Forecast disetujui ditarik ke form PO Supplier.
     */
    public static function formatForecastDetailForPo($kodeForecast, $row)
    {
        $parts = ['Ref PO Forecast: ' . trim((string) $kodeForecast)];
        $poQty = isset($row->permintaan_po) && $row->permintaan_po !== null && $row->permintaan_po !== ''
            ? max(0, (int) $row->permintaan_po)
            : max(0, (int) ($row->permintaan ?? 0));
        $mItems = isset($row->marketing_items) && is_array($row->marketing_items)
            ? $row->marketing_items
            : self::decodeMarketingItems($row->rincian_marketing ?? null);
        $ketPo = trim((string) ($row->keterangan ?? ''));

        if (empty($mItems)) {
            if ($ketPo !== '') {
                $parts[] = $ketPo;
            }
            return implode(' | ', $parts);
        }

        if ($poQty > 0 || $ketPo !== '') {
            $poLabel = 'Permintaan PO (' . $poQty . ')';
            if ($ketPo !== '') {
                $poLabel .= ': ' . $ketPo;
            }
            $parts[] = $poLabel;
        }

        $mNotes = [];
        foreach ($mItems as $mi) {
            $q = (int) ($mi['qty'] ?? 0);
            if ($q <= 0) {
                continue;
            }
            $k = trim((string) ($mi['keterangan'] ?? ''));
            $mNotes[] = $k !== '' ? ('+' . $q . ' (' . $k . ')') : ('+' . $q);
        }
        if (!empty($mNotes)) {
            $parts[] = 'Tambahan Marketing/Stok: ' . implode('; ', $mNotes);
        }
        return implode(' | ', $parts);
    }

    /**
     * Cek apakah user berwenang sebagai PIC PO Forecast (GM, Regulatory, Director, Admin)
     */
    public static function isUserPicForecast($uid, $jabatan = '', $isAdmin = false, $isEksekutif = false)
    {
        if ($isAdmin || $isEksekutif) {
            return true;
        }
        $uid = (int) $uid;
        // shortcut: daftar ID PIC PO Forecast (GM 33, Director 23/54, Regulatory 84/756/766) mengacu pada ID produksi saat ini; sesuaikan bila PIC berganti
        if (in_array($uid, [1, 23, 33, 54, 84, 756, 766], true)) {
            return true;
        }
        $jab = strtolower(trim((string) $jabatan));
        if ($jab === '') {
            return false;
        }
        return (bool) preg_match('/(general manager|director|direktur|corporate planning|business management|regulatory|forecast)/i', $jab);
    }

    /**
     * Gabungkan item PO Indent terpilih ke baris katalog barang Forecast tanpa double counting.
     * Item yang cocok di katalog diisi otomatis permintaan & keterangan; item yang tidak ada di katalog disisipkan di atas.
     */
    public static function mergeIndentItemsIntoForecastRows($catalogRows, $indentRows)
    {
        $rows = [];
        foreach ((array) $catalogRows as $r) {
            $clone = clone $r;
            $clone->prefill_permintaan = '';
            $clone->prefill_keterangan = '';
            $clone->is_from_indent     = false;
            $rows[] = $clone;
        }

        if (empty($indentRows)) {
            return $rows;
        }

        $idxById   = [];
        $idxByKode = [];
        $idxByName = [];
        foreach ($rows as $i => $r) {
            $bid = (int) ($r->id_barang ?? 0);
            if ($bid > 0) {
                $idxById[$bid] = $i;
            }
            $bk = strtolower(trim((string) ($r->kode_barang ?? '')));
            if ($bk !== '' && !isset($idxByKode[$bk])) {
                $idxByKode[$bk] = $i;
            }
            $bn = strtolower(preg_replace('/\s+/', ' ', trim((string) ($r->nama_barang ?? ''))));
            if ($bn !== '' && !isset($idxByName[$bn])) {
                $idxByName[$bn] = $i;
            }
        }

        $unmatchedGroups = [];
        foreach ($indentRows as $ir) {
            $qty = max(1, (int) ($ir->qty ?? 1));
            $notePart = trim((string) ($ir->nama_customer ?? '-')) . ' (' . $qty . ')';
            if (!empty($ir->no_po_customer)) {
                $notePart .= ' [PO: ' . trim((string) $ir->no_po_customer) . ']';
            }
            if (!empty($ir->kode_indent)) {
                $notePart .= ' #' . trim((string) $ir->kode_indent);
            }

            $matchIdx = null;
            $srcIdBrg = (int) ($ir->po_id_barang ?? 0);
            $srcKode  = strtolower(trim((string) ($ir->kode_barang ?? '')));
            $srcName  = strtolower(preg_replace('/\s+/', ' ', trim((string) ($ir->nama_barang ?? ''))));

            if ($srcIdBrg > 0 && isset($idxById[$srcIdBrg])) {
                $matchIdx = $idxById[$srcIdBrg];
            } elseif ($srcKode !== '' && isset($idxByKode[$srcKode])) {
                $matchIdx = $idxByKode[$srcKode];
            } elseif ($srcName !== '' && isset($idxByName[$srcName])) {
                $matchIdx = $idxByName[$srcName];
            }

            if ($matchIdx !== null) {
                $cur = $rows[$matchIdx];
                $cur->prefill_permintaan = (int) ($cur->prefill_permintaan ?: 0) + $qty;
                $cur->prefill_keterangan = $cur->prefill_keterangan !== ''
                    ? ($cur->prefill_keterangan . '; ' . $notePart)
                    : ('PO Indent: ' . $notePart);
                $cur->is_from_indent = true;
            } else {
                $gKey = $srcKode . '||' . $srcName;
                if (!isset($unmatchedGroups[$gKey])) {
                    $unmatchedGroups[$gKey] = (object) [
                        'id_barang'            => $srcIdBrg > 0 ? $srcIdBrg : 0,
                        'kode_barang'          => trim((string) ($ir->kode_barang ?? '')),
                        'nama_barang'          => trim((string) ($ir->nama_barang ?? '-')),
                        'nama_satuan'          => 'Unit',
                        'terjual_tahun_lalu'   => 0,
                        'terjual_tahun_ini'    => 0,
                        'total_stok'           => 0,
                        'jual_stok'            => 0,
                        'demo_stok'            => 0,
                        'barang_customer_stok' => 0,
                        'prefill_permintaan'   => 0,
                        'prefill_keterangan'   => '',
                        'is_from_indent'       => true,
                    ];
                }
                $u = $unmatchedGroups[$gKey];
                $u->prefill_permintaan += $qty;
                $u->prefill_keterangan = $u->prefill_keterangan !== ''
                    ? ($u->prefill_keterangan . '; ' . $notePart)
                    : ('PO Indent: ' . $notePart);
            }
        }

        // Letakkan item PO Indent (unmatched + matched) di bagian atas agar langsung terlihat PIC Forecast
        $matchedTop = [];
        $others     = [];
        foreach ($rows as $r) {
            if (!empty($r->is_from_indent)) {
                $matchedTop[] = $r;
            } else {
                $others[] = $r;
            }
        }
        return array_merge(array_values($unmatchedGroups), $matchedTop, $others);
    }

    function getAll()
    {
        $this->ensureIntegrationSchema();
        $this->db->order_by('id', 'DESC');
        return $this->datatables
            ->select('
				f.id,
                f.kode,
				f.status,
                f.id_kategori,
                f.id_po_supplier,
                f.kode_po_supplier,
                p.nama,
                k.nama_kategori
            ')
            ->from('forecast f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->join('kategori_barang k', 'f.id_kategori=k.id_kategori')
            ->generate();
    }

    public function getAllTampil($id_kategori)
    {
        $tahun_sekarang = date('Y');
        $tahun_lalu     = $tahun_sekarang - 1;

        $this->db->select("
            b.id_barang,
            b.kode_barang,
            b.nama_barang,
            sb.nama_satuan,

            -- Total terjual tahun lalu
            IFNULL(SUM(CASE WHEN YEAR(pbk.tgl_keluar) = {$tahun_lalu} THEN dbk.qty ELSE 0 END),0) AS terjual_tahun_lalu,

            -- Total terjual tahun ini
            IFNULL(SUM(CASE WHEN YEAR(pbk.tgl_keluar) = {$tahun_sekarang} THEN dbk.qty ELSE 0 END),0) AS terjual_tahun_ini
        ", FALSE);

        $this->db->from('barang b');
        $this->db->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left');

        $this->db->join('detail_barang_keluar dbk', 'dbk.id_barang = b.id_barang AND dbk.status = 1', 'left');
        $this->db->join('pengeluaran_barang pbk', 'pbk.id_pengeluaran_barang = dbk.id_pengeluaran_barang AND pbk.status = 1', 'left');

        $this->db->where('b.status', 1);
        $this->db->where('b.id_kategori', $id_kategori);

        $this->db->group_by('b.id_barang, b.kode_barang, b.nama_barang, sb.nama_satuan');

        

        // ✅ Urutkan berdasarkan nama barang (A-Z)
        $this->db->order_by('b.nama_barang', 'ASC');

        $result = $this->db->get()->result();

        // Tambahkan stok manual (pakai getBarangStock-style)
        foreach ($result as &$row) {
            $stok = $this->getStokBarang($row->id_barang);

            $row->total_stok          = $stok['total'];
            $row->jual_stok           = $stok['jual'];
            $row->demo_stok           = $stok['demo'];
            $row->barang_customer_stok= $stok['customer'];
        }

        return $result;
    }

private function getStokBarang($id_barang)
{
    $rows = $this->db->select("
            db.current_stock,
            pb.id_gudang
        ")
        ->from('detail_barang db')
        ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'left')
        ->where('db.id_barang', $id_barang)
        ->where('db.status', 1)
        ->where('db.current_stock IS NOT NULL')
        ->get()
        ->result();

    $total = 0;
    $jual = 0;
    $demo = 0;
    $customer = 0;

    foreach ($rows as $r) {
        $stok = is_numeric($r->current_stock) ? (float)$r->current_stock : 0;

        $total += $stok;

        if (in_array($r->id_gudang, [1,2,3])) {
            $jual += $stok;
        }
        if (in_array($r->id_gudang, [6,10,11,23,26,30])) {
            $demo += $stok;
        }
        if (in_array($r->id_gudang, [24,28,32])) {
            $customer += $stok;
        }
    }

    return [
        'total'    => $total,
        'jual'     => $jual,
        'demo'     => $demo,
        'customer' => $customer,
    ];
}

public function getKategoriById($id_kategori)
{
    return $this->db->where('id_kategori', $id_kategori)->get('kategori_barang')->row();
}



function getKodeId(){
		return $this->db->select("COUNT(*) as id")->limit(1)->order_by('id',"DESC")->get_where('forecast',array('YEAR(`created_at`)' => date('Y')))->row();
}

function reset_increment($tabel){
		$this->db->query("ALTER TABLE ".$tabel." AUTO_INCREMENT = 1");
}

public function getForecastByKategori($id_kategori, $id_pengaju, $tahun)
{
    $this->db->where('id_kategori', $id_kategori);
    $this->db->where('id_pengaju', $id_pengaju);
    $this->db->where('tahun_b', $tahun); // forecast tahun berjalan
    return $this->db->get('forecast')->row();
}

public function getDetailForecast($id_forecast, $forecast_status)
{
    $this->ensureIntegrationSchema();
    $this->db->select("
        id,
        id_barang,
        nama_barang,
        satuan AS nama_satuan,
        terjual_a AS terjual_tahun_lalu,
        terjual_b AS terjual_tahun_ini,
        stok AS total_stok,
        demo AS demo_stok,
        customer AS barang_customer_stok,
        permintaan,
        permintaan_po,
        keterangan,
        rincian_marketing
    ");
    $this->db->from('forecast_detail');
    $this->db->where('id_forecast', $id_forecast);
    $this->db->where('status', 1); // ini tetap filter data aktif

    // kalau kondisi A ($forecast->status != 0)
    if ($forecast_status != 0) {
        $this->db->where('permintaan !=', 0); // filter permintaan tidak boleh 0
    }

    // Urutkan nama_barang A - Z
    $this->db->order_by('nama_barang', 'ASC');

    return self::enrichForecastDetailRows($this->db->get()->result());
}


public function getDetailForecastOLD($id_forecast)
{
    return $this->db->select("
            id_barang,
            nama_barang,
            satuan AS nama_satuan,
            terjual_a AS terjual_tahun_lalu,
            terjual_b AS terjual_tahun_ini,
            stok AS total_stok,
            demo AS demo_stok,
            customer AS barang_customer_stok,
            permintaan,
            keterangan
        ")
        ->from('forecast_detail')
        ->where('id_forecast', $id_forecast)
        ->where('status', 1)
        ->get()
        ->result();
}

public function getForecastById($id_forecast)
{
    return $this->db->where('id', $id_forecast)
                    ->get('forecast')
                    ->row();
}

public function getById($id)
{
    $this->ensureIntegrationSchema();
    return $this->db->select('
            f.id,
            f.kode,
            f.id_kategori,
            f.id_pengaju,
            f.tahun_a,
            f.tahun_b,
            f.status,
            f.link_lampiran,
            f.id_po_supplier,
            f.kode_po_supplier,
            f.created_at,
            f.ttd_1,
            f.ttd_2,
            f.ttd_3,
            p.pengguna_id,
            p.nama,
            p.jabatan,
            p.no_pegawai,
            k.nama_kategori
        ')
        ->from('forecast f')
        ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left')
		->join('kategori_barang k', 'f.id_kategori=k.id_kategori', 'left')
        ->where('f.id', $id)
        ->get()
        ->row();
}


function updateForecast($id, $data)
{
    $this->db->where('id', $id);
    $this->db->update('forecast', $data);
}

/**
 * Ambil antrean PO Indent aktif (status = 0) untuk daftar konfirmasi PIC PO Forecast
 */
public function getPendingIndentQueue($filterForecastStatus = null)
{
    if (!$this->db->table_exists('po_indent')) {
        return [];
    }
    $this->db->select('pi.*, p.nama AS nama_pembuat, pc.nama AS nama_konfirmator, pmi.id_barang AS po_id_barang, b.id_kategori AS detected_id_kategori')
        ->from('po_indent pi')
        ->join('pengguna p', 'p.pengguna_id = pi.created_by', 'left')
        ->join('pengguna pc', 'pc.pengguna_id = pi.forecast_confirmed_by', 'left')
        ->join('po_masuk_item pmi', 'pmi.id_item = pi.id_po_masuk_item', 'left')
        ->join('barang b', 'b.id_barang = pmi.id_barang', 'left')
        ->where('pi.is_deleted', 0)
        ->where('pi.status', 0);

    if ($filterForecastStatus !== null && $filterForecastStatus !== '' && $filterForecastStatus !== 'all') {
        $this->db->where('pi.forecast_status', $filterForecastStatus);
    }

    return $this->db->order_by("FIELD(pi.forecast_status, 'menunggu_konfirmasi', 'proses_forecast', 'disetujui_forecast', 'tanpa_forecast')", '', false)
        ->order_by('pi.id', 'DESC')
        ->get()
        ->result();
}

/**
 * Ambil daftar PO Indent berdasarkan ID untuk pre-fill pembuatan PO Forecast
 */
public function getIndentsByIds($ids, $onlyWaiting = true)
{
    if (empty($ids) || !$this->db->table_exists('po_indent')) {
        return [];
    }
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', (array) $ids), function ($v) {
        return $v > 0;
    })));
    if (empty($cleanIds)) {
        return [];
    }
    $this->db->select('pi.*, pmi.id_barang AS po_id_barang, b.id_kategori AS detected_id_kategori')
        ->from('po_indent pi')
        ->join('po_masuk_item pmi', 'pmi.id_item = pi.id_po_masuk_item', 'left')
        ->join('barang b', 'b.id_barang = pmi.id_barang', 'left')
        ->where_in('pi.id', $cleanIds)
        ->where('pi.is_deleted', 0)
        ->where('pi.status', 0);
    if ($onlyWaiting) {
        $this->db->where('pi.forecast_status', 'menunggu_konfirmasi');
    }
    return $this->db->order_by('pi.id', 'ASC')->get()->result();
}

/**
 * Ambil daftar PO Indent yang terhubung dengan suatu PO Forecast
 */
public function getIndentsByForecastId($id_forecast)
{
    $id_forecast = (int) $id_forecast;
    if ($id_forecast <= 0 || !$this->db->table_exists('po_indent')) {
        return [];
    }
    return $this->db->select('pi.*, pc.nama AS nama_konfirmator')
        ->from('po_indent pi')
        ->join('pengguna pc', 'pc.pengguna_id = pi.forecast_confirmed_by', 'left')
        ->where('pi.id_forecast', $id_forecast)
        ->where('pi.is_deleted', 0)
        ->order_by('pi.id', 'ASC')
        ->get()
        ->result();
}

/**
 * Tautkan PO Indent ke PO Forecast baru (status proses_forecast)
 */
public function linkIndentsToForecast($indentIds, $id_forecast, $kode_forecast, $userId)
{
    if (empty($indentIds) || (int) $id_forecast <= 0 || !$this->db->table_exists('po_indent')) {
        return 0;
    }
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', (array) $indentIds), function ($v) {
        return $v > 0;
    })));
    if (empty($cleanIds)) {
        return 0;
    }
    $this->db->where_in('id', $cleanIds)
        ->where('is_deleted', 0)
        ->where('status', 0)
        ->where('forecast_status', 'menunggu_konfirmasi')
        ->update('po_indent', [
            'forecast_status'       => 'proses_forecast',
            'id_forecast'           => (int) $id_forecast,
            'kode_forecast'         => (string) $kode_forecast,
            'forecast_confirmed_by' => (int) $userId,
            'forecast_confirmed_at' => date('Y-m-d H:i:s'),
        ]);
    return (int) $this->db->affected_rows();
}

/**
 * Tandai PO Indent terhubung sebagai "Sudah Masuk PO Forecast" (disetujui_forecast) saat Forecast disetujui final (ttd_3)
 */
public function markForecastIndentsApproved($id_forecast, $kode_forecast = null)
{
    $id_forecast = (int) $id_forecast;
    if ($id_forecast <= 0 || !$this->db->table_exists('po_indent')) {
        return 0;
    }
    $upd = ['forecast_status' => 'disetujui_forecast'];
    if ($kode_forecast !== null && $kode_forecast !== '') {
        $upd['kode_forecast'] = (string) $kode_forecast;
    }
    $this->db->where('id_forecast', $id_forecast)
        ->where('is_deleted', 0)
        ->where('status', 0)
        ->update('po_indent', $upd);
    return (int) $this->db->affected_rows();
}

/**
 * Kembalikan PO Indent terhubung ke menunggu_konfirmasi jika PO Forecast ditolak approver
 */
public function releaseForecastIndentsOnReject($id_forecast)
{
    $id_forecast = (int) $id_forecast;
    if ($id_forecast <= 0 || !$this->db->table_exists('po_indent')) {
        return 0;
    }
    $this->db->where('id_forecast', $id_forecast)
        ->where('is_deleted', 0)
        ->where('status', 0)
        ->update('po_indent', [
            'forecast_status' => 'menunggu_konfirmasi',
            'id_forecast'     => null,
            'kode_forecast'   => null,
        ]);
    return (int) $this->db->affected_rows();
}

/**
 * Konfirmasi PO Indent sebagai "Tidak Ada Forecast" agar langsung siap diajukan PO Supplier oleh Warehouse
 */
public function confirmIndentsWithoutForecast($indentIds, $userId, $catatan = '')
{
    if (empty($indentIds) || !$this->db->table_exists('po_indent')) {
        return [];
    }
    $cleanIds = array_values(array_unique(array_filter(array_map('intval', (array) $indentIds), function ($v) {
        return $v > 0;
    })));
    if (empty($cleanIds)) {
        return [];
    }
    $targets = $this->db->from('po_indent')
        ->where_in('id', $cleanIds)
        ->where('is_deleted', 0)
        ->where('status', 0)
        ->where('forecast_status', 'menunggu_konfirmasi')
        ->get()
        ->result();
    if (empty($targets)) {
        return [];
    }
    $targetIds = array_map(function ($r) { return (int) $r->id; }, $targets);
    $this->db->where_in('id', $targetIds)->update('po_indent', [
        'forecast_status'       => 'tanpa_forecast',
        'id_forecast'           => null,
        'kode_forecast'         => null,
        'forecast_confirmed_by' => (int) $userId,
        'forecast_confirmed_at' => date('Y-m-d H:i:s'),
        'forecast_catatan'      => trim((string) $catatan) !== '' ? trim((string) $catatan) : null,
    ]);
    return $targets;
}

/**
 * Ambil daftar PO Forecast yang sudah disetujui final (status = 4) & belum diajukan ke PO Supplier
 */
public function getApprovedForecastsReadyForPo()
{
    $this->ensureIntegrationSchema();
    $rows = $this->db->select('
            f.id,
            f.kode,
            f.id_kategori,
            f.id_pengaju,
            f.created_at,
            f.link_lampiran,
            p.nama AS nama_pengaju,
            k.nama_kategori,
            (SELECT COUNT(*) FROM forecast_detail fd WHERE fd.id_forecast = f.id AND fd.status = 1 AND fd.permintaan > 0) AS jumlah_item,
            (SELECT IFNULL(SUM(fd.permintaan), 0) FROM forecast_detail fd WHERE fd.id_forecast = f.id AND fd.status = 1 AND fd.permintaan > 0) AS total_qty
        ', FALSE)
        ->from('forecast f')
        ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left')
        ->join('kategori_barang k', 'k.id_kategori = f.id_kategori', 'left')
        ->where('f.status', 4)
        ->group_start()
            ->where('f.id_po_supplier IS NULL', null, false)
            ->or_where('f.id_po_supplier', 0)
        ->group_end()
        ->order_by('f.id', 'DESC')
        ->get()
        ->result();

    if (empty($rows) || !$this->db->table_exists('po_indent')) {
        return $rows;
    }

    $fcIds = array_map(function ($r) { return (int) $r->id; }, $rows);
    $indents = $this->db->select('id, id_forecast, kode_indent, nama_customer, nama_barang, qty')
        ->from('po_indent')
        ->where_in('id_forecast', $fcIds)
        ->where('is_deleted', 0)
        ->get()
        ->result();
    $indentMap = [];
    foreach ($indents as $ind) {
        $indentMap[(int) $ind->id_forecast][] = $ind;
    }
    foreach ($rows as $r) {
        $r->linked_indents = $indentMap[(int) $r->id] ?? [];
    }
    return $rows;
}

/**
 * Ambil detail item PO Forecast (permintaan > 0) beserta kode_barang dari master barang untuk prefill PO Supplier
 */
public function getForecastItemsForPoSupplier($id_forecast)
{
    $this->ensureIntegrationSchema();
    $rows = $this->db->select('fd.id_barang, fd.nama_barang, fd.satuan, fd.stok, fd.permintaan, fd.permintaan_po, fd.keterangan, fd.rincian_marketing, b.kode_barang')
        ->from('forecast_detail fd')
        ->join('barang b', 'b.id_barang = fd.id_barang', 'left')
        ->where('fd.id_forecast', (int) $id_forecast)
        ->where('fd.status', 1)
        ->where('fd.permintaan >', 0)
        ->order_by('fd.nama_barang', 'ASC')
        ->get()
        ->result();
    return self::enrichForecastDetailRows($rows);
}



























 public function getBarangStock($id_barang)
{
    if (empty($id_barang)) {
        return [];
    }

    return $this->db
        ->select('
            db.no_batch,
            db.current_stock,
            b.nama_barang,
            g.nama_gudang,
            g.id_gudang,
            pb.id_penerimaan_barang,
            pb.no_terima
        ')
        ->from('detail_barang db')
        ->join('barang b', 'db.id_barang = b.id_barang', 'left')
        ->join('penerimaan_barang pb', 'db.id_penerimaan_barang = pb.id_penerimaan_barang', 'left')
        ->join('gudang g', 'pb.id_gudang = g.id_gudang', 'left')
        ->where('db.id_barang', $id_barang)
        ->where('db.status', 1) // hanya ambil yang aktif
        ->where('db.current_stock IS NOT NULL')
        ->where("TRIM(db.current_stock) <> ''")
        ->where("CAST(db.current_stock AS DECIMAL(10,2)) >", 0)
        ->order_by('pb.no_terima', 'ASC')
        ->get()
        ->result();
}








    

}
