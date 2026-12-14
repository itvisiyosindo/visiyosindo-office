<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_detail_barang extends CI_Model
{
    const FOTO_UPLOAD_DIR = 'uploads/stock_produk/';
    const FOTO_MAX_BYTES  = 5242880; // 5 MB

    private static $schemaChecked = false;
    private static $columnsReady  = false;

    function __construct()
    {
        parent::__construct();
        $this->ensureStockInfoColumns();
    }

    /**
     * Pastikan kolom tgl_manufaktur, kondisi_produk, dan foto_produk tersedia pada tabel detail_barang & detail_barang_temp.
     */
    public function ensureStockInfoColumns()
    {
        if (self::$schemaChecked) {
            return self::$columnsReady;
        }

        // Hindari isset($this->db) karena CI_Model mengakses db lewat __get() tanpa __isset()
        $db = $this->db;
        if (!$db && $this->load) {
            $this->load->database();
            $db = $this->db;
        }
        if (!$db) {
            return false;
        }
        if (empty($db->conn_id) && method_exists($db, 'initialize')) {
            $db->initialize();
        }

        $origDebug = $db->db_debug;
        $db->db_debug = FALSE;

        $columns = [
            'tgl_manufaktur'   => 'DATE DEFAULT NULL',
            'tanpa_manufaktur' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'kondisi_produk'   => 'TEXT DEFAULT NULL',
            'foto_produk'      => 'TEXT DEFAULT NULL',
        ];

        $allPresent  = true;
        $relaxedMode = false;
        $origMode    = null;

        foreach (['detail_barang', 'detail_barang_temp'] as $table) {
            $tblChk = @$db->query("SHOW TABLES LIKE " . $db->escape($table));
            if (!$tblChk || $tblChk->num_rows() === 0) {
                continue;
            }
            foreach ($columns as $col => $def) {
                $chk = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE " . $db->escape($col));
                if ($chk && $chk->num_rows() > 0) {
                    if ($col === 'foto_produk') {
                        $colRow  = $chk->row();
                        $colType = strtolower((string)($colRow->Type ?? ''));
                        if (strpos($colType, 'varchar') !== false) {
                            $this->_runAlterWithModeFallback($db, "ALTER TABLE `{$table}` MODIFY COLUMN `foto_produk` TEXT DEFAULT NULL", $relaxedMode, $origMode);
                        }
                    }
                    continue;
                }
                $ok = $this->_runAlterWithModeFallback($db, "ALTER TABLE `{$table}` ADD COLUMN `{$col}` {$def}", $relaxedMode, $origMode);
                if (!$ok) {
                    $err = method_exists($db, 'error') ? $db->error() : [];
                    log_message('error', "Md_detail_barang ensureStockInfoColumns ALTER {$table}.{$col} failed: " . ($err['message'] ?? 'unknown'));
                    if ($table === 'detail_barang') {
                        $allPresent = false;
                    }
                }
            }
        }

        if ($relaxedMode && $origMode !== null) {
            @$db->query("SET SESSION sql_mode = " . $db->escape($origMode));
        }

        $db->db_debug = $origDebug;
        self::$columnsReady  = $allPresent;
        self::$schemaChecked = true;
        return self::$columnsReady;
    }

    private function _runAlterWithModeFallback($db, $sql, &$relaxedMode, &$origMode)
    {
        $ok = @$db->query($sql);
        if ($ok) {
            return true;
        }
        // Fallback jika data lama memiliki exp_date='0000-00-00' pada MySQL STRICT / NO_ZERO_DATE
        if (!$relaxedMode) {
            $modeQ    = @$db->query("SELECT @@SESSION.sql_mode AS m");
            $modeRow  = $modeQ ? $modeQ->row() : null;
            $origMode = $modeRow ? (string)$modeRow->m : null;
            @$db->query("SET SESSION sql_mode = ''");
            $relaxedMode = true;
        }
        return (bool)@$db->query($sql);
    }

    function add($data)
    {
        $this->db->insert('detail_barang', $data);
    }

    // function delete($id, $data)
    // {
    //     $this->db->where('id_detail_barang', $id);
    //     $this->db->update('detail_barang', $data);
    // }

    function getByWhere($where){
        $this->db->where('db.status',1);
        return $this->db->get_where('detail_barang db', $where)->result();
    }

    function getById($id){
        return $this->db->get_where('detail_barang db', ['db.id_detail_barang' => $id])->result();
    }

    function updateDetailBarang($id, $data)
    {
        $this->db->where('id_detail_barang', $id);
        $this->db->update('detail_barang', $data);
    }

    function deleteByIdPenerimaanBarang($data, $id)
    {
        $this->db->where('id_penerimaan_barang', $id);
        $this->db->update('detail_barang', $data);
    }

    function getByIdPenerimaanBarang($id)
    {
        $this->db->select('db.*, b.nama_barang, b.kode_barang, sb.nama_satuan');
        $this->db->join('barang b', 'b.id_barang = db.id_barang');
        $this->db->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang');
        $this->db->where('db.status', 1);
        return $this->db->get_where('detail_barang db', ['db.id_penerimaan_barang' => $id])->result();
    }

    function getPenerimaanBarangByIdBarang($id_barang, $id_gudang){
        $this->db->where('pb.id_gudang',$id_gudang);
        $this->db->where('db.id_barang',$id_barang);
        $this->db->where('db.current_stock >', 0);
        $this->db->where('db.status',1);
        $this->db->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'LEFT');
        return $this->db->get('detail_barang db')->result();
    }

    function getNoBatchByIdBarang($id_barang, $id_gudang){
        $this->db->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang');
        $this->db->where('pb.id_gudang', $id_gudang);
        $this->db->where('db.id_barang', $id_barang);
        $this->db->where('db.current_stock >=', 1);
        $this->db->where('db.status', 1);
        return $this->db->get('detail_barang db')->result();
    }

    function stockDetailBaranReduce (){
        
    }

    function getStockDetailBarang($id_detail_barang){
        return $this->db->get_where('detail_barang', ['id_detail_barang' =>$id_detail_barang])->result();
    }

    // function getDetailBarangforGudang()
    // {
    //     return $this->datatables
    //     ->select('  
    //         b.nama_barang,
    //         b.id_barang,
    //         b.id_penerimaan_barang
    //     ')
    //     ->from('detail_barang db')
    //     ->join('barang b', 'b.id_barang = db.id_barang')
    //     ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'LEFT')
    //     ->group_by('b.nama_barang')
    //     ->where('db.status = 1')
    //     ->generate(); 
    // }

    function getForStockGudang()
    {
        $this->db->select('id_detail_barang, id_barang, qty, id_penerimaan_barang');
        return $this->db->get_where('detail_barang', ['status' => 1])->result();
    }

    /**
     * Ambil daftar batch/unit aktif untuk 1 barang pada 1 gudang (digunakan saat klik jumlah stok).
     */
    public function getStockDetailByBarangGudang($id_barang, $id_gudang)
    {
        $this->db->select('
            db.id_detail_barang,
            db.id_penerimaan_barang,
            db.id_barang,
            db.no_batch,
            db.nie,
            db.fisik,
            db.qty,
            db.current_stock,
            db.exp_date,
            db.tgl_manufaktur,
            db.tanpa_manufaktur,
            db.kondisi_produk,
            db.foto_produk,
            pb.no_terima,
            pb.tgl_masuk,
            pb.id_gudang,
            g.nama_gudang,
            g.jenis as jenis_gudang,
            b.nama_barang,
            b.kode_barang,
            sb.nama_satuan
        ');
        $this->db->from('detail_barang db');
        $this->db->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'INNER');
        $this->db->join('gudang g', 'g.id_gudang = pb.id_gudang', 'LEFT');
        $this->db->join('barang b', 'b.id_barang = db.id_barang', 'LEFT');
        $this->db->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'LEFT');
        $this->db->where('db.id_barang', (int)$id_barang);
        $this->db->where('pb.id_gudang', (int)$id_gudang);
        $this->db->where('db.status', 1);
        $this->db->where('db.current_stock IS NOT NULL', null, false);
        $this->db->where("TRIM(db.current_stock) <> ''", null, false);
        $this->db->where('CAST(db.current_stock AS DECIMAL(10,2)) >', 0);
        $this->db->order_by('pb.tgl_masuk', 'DESC');
        $this->db->order_by('db.id_detail_barang', 'DESC');
        return $this->db->get()->result();
    }

    public function getDetailWithRelations($id_detail_barang)
    {
        $this->db->select('
            db.id_detail_barang,
            db.id_penerimaan_barang,
            db.id_barang,
            db.no_batch,
            db.nie,
            db.fisik,
            db.qty,
            db.current_stock,
            db.exp_date,
            db.tgl_manufaktur,
            db.tanpa_manufaktur,
            db.kondisi_produk,
            db.foto_produk,
            pb.no_terima,
            pb.tgl_masuk,
            pb.id_gudang,
            g.nama_gudang,
            g.jenis as jenis_gudang,
            b.nama_barang,
            b.kode_barang,
            sb.nama_satuan
        ');
        $this->db->from('detail_barang db');
        $this->db->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang', 'LEFT');
        $this->db->join('gudang g', 'g.id_gudang = pb.id_gudang', 'LEFT');
        $this->db->join('barang b', 'b.id_barang = db.id_barang', 'LEFT');
        $this->db->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'LEFT');
        $this->db->where('db.id_detail_barang', (int)$id_detail_barang);
        $this->db->where('db.status', 1);
        return $this->db->get()->row();
    }

    /**
     * Parse input tanggal (Y-m-d, d-m-Y, d/m/Y, Y/m/d).
     * Return: null jika kosong, 'Y-m-d' jika valid, false jika format tidak valid.
     */
    public static function parseDateInput($raw)
    {
        $val = trim((string)$raw);
        if ($val === '' || $val === '-' || $val === '0000-00-00' || $val === '00-00-0000') {
            return null;
        }
        foreach (['Y-m-d', 'd-m-Y', 'd/m/Y', 'Y/m/d'] as $fmt) {
            $dt = DateTime::createFromFormat('!' . $fmt, $val);
            if ($dt instanceof DateTime) {
                $err = DateTime::getLastErrors();
                $hasErr = is_array($err) && (!empty($err['warning_count']) || !empty($err['error_count']));
                if (!$hasErr && $dt->format($fmt) === $val) {
                    $year = (int)$dt->format('Y');
                    if ($year >= 1950 && $year <= 2100) {
                        return $dt->format('Y-m-d');
                    }
                }
            }
        }
        return false;
    }

    public static function formatDateDisplay($val)
    {
        $parsed = self::parseDateInput($val);
        if (empty($parsed)) {
            return '-';
        }
        $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $ts = strtotime($parsed);
        return date('d', $ts) . ' ' . $bulan[(int)date('n', $ts)] . ' ' . date('Y', $ts);
    }

    public static function formatDateDmy($val)
    {
        $parsed = self::parseDateInput($val);
        return $parsed ? date('d-m-Y', strtotime($parsed)) : '';
    }

    public static function isSafeFotoPath($path)
    {
        $p = trim((string)$path);
        if ($p === '' || strpos($p, '..') !== false || strpos($p, '\\') !== false) {
            return false;
        }
        if (strpos($p, self::FOTO_UPLOAD_DIR) !== 0) {
            return false;
        }
        $base = substr($p, strlen(self::FOTO_UPLOAD_DIR));
        return (bool)preg_match('/^[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp|gif)$/i', $base);
    }

    public static function resolveFotoUrl($path)
    {
        if (!self::isSafeFotoPath($path)) {
            return '';
        }
        return function_exists('base_url') ? base_url($path) : $path;
    }

    public static function isSafeExternalUrl($url)
    {
        $u = trim((string)$url);
        if ($u === '' || strlen($u) > 2000 || preg_match('/[\r\n\0]/', $u)) {
            return false;
        }
        if (!filter_var($u, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string)parse_url($u, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true);
    }

    /**
     * Ekstrak Google Drive file ID dari berbagai format URL Drive (file/d/ID, open?id=ID, uc?id=ID).
     */
    public static function extractGoogleDriveFileId($url)
    {
        $u = trim((string)$url);
        if ($u === '' || stripos($u, 'drive.google.com') === false) {
            return '';
        }
        if (preg_match('#/file/d/([a-zA-Z0-9_-]{10,})#', $u, $m)) {
            return $m[1];
        }
        if (preg_match('#[?&]id=([a-zA-Z0-9_-]{10,})#', $u, $m)) {
            return $m[1];
        }
        return '';
    }

    /**
     * Validasi & normalisasi input link foto produk (array input atau string multi-baris).
     * Return: ['ok' => bool, 'links' => string[], 'stored' => ?string, 'error' => ?string]
     */
    public static function parseFotoLinksInput($raw)
    {
        $candidates = [];
        if (is_array($raw)) {
            foreach ($raw as $item) {
                foreach (preg_split('/\r\n|\r|\n/', (string)$item) as $line) {
                    $candidates[] = trim($line);
                }
            }
        } else {
            foreach (preg_split('/\r\n|\r|\n/', (string)$raw) as $line) {
                $candidates[] = trim($line);
            }
        }

        $clean = [];
        foreach ($candidates as $entry) {
            if ($entry === '') {
                continue;
            }
            if (self::isSafeExternalUrl($entry) || self::isSafeFotoPath($entry)) {
                if (!in_array($entry, $clean, true)) {
                    $clean[] = $entry;
                }
            } else {
                return [
                    'ok'     => false,
                    'links'  => [],
                    'stored' => null,
                    'error'  => 'Link foto produk tidak valid (harus diawali https:// atau http://): ' . $entry,
                ];
            }
        }

        return [
            'ok'     => true,
            'links'  => $clean,
            'stored' => !empty($clean) ? implode("\n", $clean) : null,
            'error'  => null,
        ];
    }

    /**
     * Ubah nilai kolom foto_produk menjadi daftar item siap tampil di UI.
     */
    public static function extractFotoItems($stored)
    {
        $rawStr = trim((string)$stored);
        if ($rawStr === '') {
            return [];
        }

        $items = [];
        $seen  = [];
        $idx   = 1;
        foreach (preg_split('/\r\n|\r|\n/', $rawStr) as $line) {
            $entry = trim($line);
            if ($entry === '' || isset($seen[$entry])) {
                continue;
            }

            if (self::isSafeExternalUrl($entry)) {
                $seen[$entry] = true;
                $isDrive  = stripos($entry, 'drive.google.com') !== false;
                $isFolder = $isDrive && stripos($entry, '/folders/') !== false;
                $fileId   = $isFolder ? '' : self::extractGoogleDriveFileId($entry);
                $items[]  = [
                    'raw'         => $entry,
                    'url'         => $entry,
                    'preview_url' => $fileId !== '' ? ('https://drive.google.com/thumbnail?id=' . $fileId . '&sz=w400') : '',
                    'is_drive'    => $isDrive,
                    'is_folder'   => $isFolder,
                    'label'       => $isFolder ? ('Folder Drive ' . $idx) : ('Foto ' . $idx),
                ];
                $idx++;
            } elseif (self::isSafeFotoPath($entry)) {
                $seen[$entry] = true;
                $resolved = self::resolveFotoUrl($entry);
                $items[]  = [
                    'raw'         => $entry,
                    'url'         => $resolved,
                    'preview_url' => $resolved,
                    'is_drive'    => false,
                    'is_folder'   => false,
                    'label'       => 'Foto ' . $idx,
                ];
                $idx++;
            }
        }
        return $items;
    }

    public static function formatFisikLabel($fisik)
    {
        if ((string)$fisik === '1') {
            return 'Baik';
        }
        if ((string)$fisik === '2') {
            return 'Tidak Baik / Rusak';
        }
        return 'Belum diisi';
    }

    public static function formatJenisGudangLabel($jenis)
    {
        $map = [
            1 => 'Stock Jual',
            2 => 'Stock Demo',
            3 => 'Stock Rusak',
            4 => 'Stock Demo Marketing',
            5 => 'Stock Sparepart',
            6 => 'Barang Customer',
        ];
        $j = (int)$jenis;
        return isset($map[$j]) ? $map[$j] : 'Gudang Lainnya';
    }

    /**
     * Validasi & simpan upload foto produk ke uploads/stock_produk/.
     */
    public function uploadFotoProduk($fieldName, $prefix = 'stok')
    {
        if (!isset($_FILES[$fieldName]) || empty($_FILES[$fieldName]['name'])) {
            return ['ok' => true, 'uploaded' => false, 'path' => null];
        }

        $file = $_FILES[$fieldName];
        if (!empty($file['error']) && (int)$file['error'] !== UPLOAD_ERR_OK) {
            if ((int)$file['error'] === UPLOAD_ERR_INI_SIZE || (int)$file['error'] === UPLOAD_ERR_FORM_SIZE) {
                return ['ok' => false, 'error' => 'Ukuran foto melebihi batas maksimal (5 MB).'];
            }
            return ['ok' => false, 'error' => 'Gagal mengunggah foto produk (kode error: ' . (int)$file['error'] . ').'];
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return ['ok' => false, 'error' => 'File upload tidak valid.'];
        }

        if ((int)($file['size'] ?? 0) > self::FOTO_MAX_BYTES) {
            return ['ok' => false, 'error' => 'Ukuran foto produk maksimal 5 MB.'];
        }

        $ext = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if (!in_array($ext, $allowedExt, true)) {
            return ['ok' => false, 'error' => 'Format foto harus JPG, JPEG, PNG, WEBP, atau GIF.'];
        }

        $imgInfo = @getimagesize($tmpPath);
        $allowedMime = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if ($imgInfo === false || empty($imgInfo['mime']) || !in_array(strtolower($imgInfo['mime']), $allowedMime, true)) {
            return ['ok' => false, 'error' => 'File yang diunggah bukan file gambar yang valid.'];
        }

        $baseDir = defined('FCPATH') ? FCPATH : (dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR);
        $uploadDir = $baseDir . self::FOTO_UPLOAD_DIR;
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
            @file_put_contents($uploadDir . 'index.html', "<!DOCTYPE html><html><head><title>403 Forbidden</title></head><body></body></html>\n");
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$prefix) ?: 'stok';
        $rand = function_exists('random_bytes') ? bin2hex(random_bytes(8)) : md5(uniqid('', true));
        $fileName = $safePrefix . '_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
        $targetAbs = $uploadDir . $fileName;

        if (!@move_uploaded_file($tmpPath, $targetAbs)) {
            return ['ok' => false, 'error' => 'Gagal menyimpan file foto ke server.'];
        }

        return ['ok' => true, 'uploaded' => true, 'path' => self::FOTO_UPLOAD_DIR . $fileName];
    }

    /**
     * Hapus file foto dari disk hanya jika tidak dipakai oleh baris detail_barang / detail_barang_temp lain.
     */
    public function deleteFotoIfUnused($path, $excludeDetailId = 0, $excludeTempId = 0)
    {
        if (!self::isSafeFotoPath($path)) {
            return false;
        }

        $this->db->from('detail_barang')->where('foto_produk', $path);
        if ((int)$excludeDetailId > 0) {
            $this->db->where('id_detail_barang !=', (int)$excludeDetailId);
        }
        if ($this->db->count_all_results() > 0) {
            return false;
        }

        $this->db->from('detail_barang_temp')->where('foto_produk', $path);
        if ((int)$excludeTempId > 0) {
            $this->db->where('id_detail_barang_temp !=', (int)$excludeTempId);
        }
        if ($this->db->count_all_results() > 0) {
            return false;
        }

        $baseDir = defined('FCPATH') ? FCPATH : (dirname(dirname(__DIR__)) . DIRECTORY_SEPARATOR);
        $absPath = $baseDir . $path;
        if (is_file($absPath)) {
            return @unlink($absPath);
        }
        return false;
    }
}
