<?php
defined('BASEPATH') or exit('No direct script access allowed');

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class Kompetitor extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_kompetitor');
    }

    private function id_navbar()
    {
        return 'marketing';
    }

    private function _hasMarketingAccess()
    {
        $uid = (int)sessPenggunaId();
        return isAdmin()
            || isHrd()
            || isEksekutif()
            || isTeamMarketing()
            || isCRO()
            || isGa()
            || in_array($uid, [64, 75, 747, 754, 755], true);
    }

    private function _requireMarketingAccess($isJson = false)
    {
        grantAccessFor('all');
        if (!$this->_hasMarketingAccess()) {
            if ($isJson || $this->input->is_ajax_request()) {
                return $this->_jsonResponse([
                    'status' => 'error',
                    'msg'    => 'Anda tidak memiliki akses ke menu Database Kompetitor.',
                ], 403);
            }
            $this->session->set_flashdata('error', 'Anda tidak memiliki akses ke menu Database Kompetitor.');
            redirect(base_url('dashboard'));
            exit;
        }
    }

    private function _canManageRow($row)
    {
        if (isAdmin() || isHrd() || isEksekutif() || (int)sessPenggunaId() === 754) {
            return true;
        }
        $uid = (int)sessPenggunaId();
        return ($uid > 0 && (int)($row->created_by_id ?? 0) === $uid);
    }

    private function _getCurrentUserName()
    {
        $nama = trim((string)sessNama());
        if ($nama !== '') {
            return $nama;
        }
        $uid = (int)sessPenggunaId();
        if ($uid > 0) {
            $u = $this->db->select('nama')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
            if ($u && trim((string)$u->nama) !== '') {
                return trim((string)$u->nama);
            }
            return 'User #' . $uid;
        }
        return 'System';
    }

    private function _jsonResponse($payload, $statusCode = 200)
    {
        $this->output
            ->set_status_header($statusCode)
            ->set_content_type('application/json', 'utf-8')
            ->set_output(json_encode($payload))
            ->_display();
        exit;
    }

    /**
     * Parse input nominal Rupiah (mendukung 1.500.000, 1500000, 1.500.000,50, Rp 2.000.000).
     * Mengembalikan null jika kosong, float jika valid, atau false jika tidak valid/negatif.
     */
    public static function parseRupiah($raw)
    {
        if ($raw === null) {
            return null;
        }
        $str = trim((string)$raw);
        if ($str === '') {
            return null;
        }
        $str = preg_replace('/^rp\.?\s*/i', '', $str);
        $str = str_replace(' ', '', $str);
        if ($str === '') {
            return null;
        }
        if (strpos($str, '-') !== false) {
            return false;
        }

        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d{1,2})?$/', $str)) {
            $normalized = str_replace('.', '', $str);
            $normalized = str_replace(',', '.', $normalized);
        } elseif (preg_match('/^\d{1,3}(,\d{3})+(\.\d{1,2})?$/', $str)) {
            $normalized = str_replace(',', '', $str);
        } elseif (preg_match('/^\d+(,\d{1,2})$/', $str)) {
            $normalized = str_replace(',', '.', $str);
        } elseif (preg_match('/^\d+(\.\d{1,2})?$/', $str)) {
            $normalized = $str;
        } else {
            return false;
        }

        if (!is_numeric($normalized)) {
            return false;
        }
        $val = (float)$normalized;
        return ($val < 0) ? false : round($val, 2);
    }

    /**
     * Normalisasi dan validasi URL agar hanya mengizinkan skema http/https.
     * Mengembalikan ['url' => string|null, 'error' => string|null].
     */
    public static function normalizeUrl($raw, $label = 'URL')
    {
        $str = trim((string)$raw);
        if ($str === '') {
            return ['url' => null, 'error' => null];
        }
        if (preg_match('/^(javascript|data|vbscript|file):/i', $str)) {
            return ['url' => null, 'error' => "{$label} tidak valid."];
        }
        if (!preg_match('/^https?:\/\//i', $str)) {
            $str = 'https://' . $str;
        }
        if (strlen($str) > 500) {
            return ['url' => null, 'error' => "{$label} terlalu panjang (maksimal 500 karakter)."];
        }
        if (!filter_var($str, FILTER_VALIDATE_URL)) {
            return ['url' => null, 'error' => "{$label} harus berupa tautan URL yang valid."];
        }
        $scheme = strtolower((string)parse_url($str, PHP_URL_SCHEME));
        $host   = (string)parse_url($str, PHP_URL_HOST);
        if (!in_array($scheme, ['http', 'https'], true) || $host === '' || strpos($host, '.') === false) {
            return ['url' => null, 'error' => "{$label} harus menggunakan alamat domain http:// atau https:// yang valid."];
        }
        return ['url' => $str, 'error' => null];
    }

    private static function _strLen($str)
    {
        return function_exists('mb_strlen') ? mb_strlen($str, 'UTF-8') : strlen($str);
    }

    /**
     * Validasi payload form kompetitor terhadap struktur dokumen referensi.
     */
    public static function validatePayload($post)
    {
        $errors = [];

        $namaPerusahaan = trim((string)($post['nama_perusahaan'] ?? ''));
        $kategori       = trim((string)($post['kategori_alat'] ?? ''));
        $kategoriLain   = trim((string)($post['kategori_alat_lainnya'] ?? ''));
        $subkategori    = trim((string)($post['subkategori_alat'] ?? ''));
        $subkategoriLain = trim((string)($post['subkategori_alat_lainnya'] ?? ''));
        $namaProduk     = trim((string)($post['nama_produk'] ?? ''));
        $brand          = trim((string)($post['brand'] ?? ''));
        $modelTipe      = trim((string)($post['model_tipe'] ?? ''));
        $manufacturer   = trim((string)($post['manufacturer'] ?? ''));
        $negaraAsal     = trim((string)($post['negara_asal'] ?? ''));
        $lokalImport    = trim((string)($post['lokal_import'] ?? ''));
        $spesifikasi    = trim((string)($post['spesifikasi'] ?? ''));
        $garansi        = trim((string)($post['garansi_produk'] ?? ''));
        $keterangan     = trim((string)($post['keterangan_tambahan'] ?? ''));

        if ($namaPerusahaan === '') {
            $errors[] = 'Nama Perusahaan wajib diisi.';
        } elseif (self::_strLen($namaPerusahaan) > 200) {
            $errors[] = 'Nama Perusahaan maksimal 200 karakter.';
        }

        $kategoriList = Md_kompetitor::getKategoriList();
        $subMap       = Md_kompetitor::getSubkategoriMap();

        if ($kategori === '' || !in_array($kategori, $kategoriList, true)) {
            $errors[] = 'Kategori Alat wajib dipilih.';
        }

        if ($kategori === 'Other') {
            if ($kategoriLain === '') {
                $errors[] = 'Mohon tuliskan Kategori Alat secara manual untuk pilihan Other.';
            } elseif (self::_strLen($kategoriLain) > 150) {
                $errors[] = 'Kategori Alat (Other) maksimal 150 karakter.';
            }
        } else {
            $kategoriLain = null;
        }

        if ($kategori !== '' && isset($subMap[$kategori])) {
            if ($subkategori === '' || !in_array($subkategori, $subMap[$kategori], true)) {
                $errors[] = 'Subkategori wajib dipilih untuk kategori ' . $kategori . '.';
            }
            if ($subkategori === 'Other') {
                if ($subkategoriLain === '') {
                    $errors[] = 'Mohon ketikkan Subkategori secara manual untuk pilihan Other.';
                } elseif (self::_strLen($subkategoriLain) > 150) {
                    $errors[] = 'Subkategori (Other) maksimal 150 karakter.';
                }
            } else {
                $subkategoriLain = null;
            }
        } else {
            $subkategori = null;
            $subkategoriLain = null;
        }

        if ($namaProduk === '') {
            $errors[] = 'Nama Produk wajib diisi.';
        } elseif (self::_strLen($namaProduk) > 200) {
            $errors[] = 'Nama Produk maksimal 200 karakter.';
        }

        if ($brand === '') {
            $errors[] = 'Brand wajib diisi.';
        } elseif (self::_strLen($brand) > 150) {
            $errors[] = 'Brand maksimal 150 karakter.';
        }

        if (self::_strLen($modelTipe) > 150) {
            $errors[] = 'Model / Tipe maksimal 150 karakter.';
        }
        if (self::_strLen($manufacturer) > 180) {
            $errors[] = 'Manufacturer maksimal 180 karakter.';
        }
        if (self::_strLen($negaraAsal) > 100) {
            $errors[] = 'Negara Asal maksimal 100 karakter.';
        }
        if (!in_array($lokalImport, ['Lokal', 'Import'], true)) {
            $errors[] = 'Pilihan Lokal / Import wajib dipilih.';
        }
        if (self::_strLen($garansi) > 150) {
            $errors[] = 'Garansi Produk maksimal 150 karakter.';
        }

        $hargaEkatalog = self::parseRupiah($post['harga_ekatalog'] ?? null);
        if ($hargaEkatalog === false) {
            $errors[] = 'Format Harga E-Katalog tidak valid.';
        }

        $hargaReguler = self::parseRupiah($post['harga_reguler'] ?? null);
        if ($hargaReguler === false) {
            $errors[] = 'Format Harga Reguler / Pricelist tidak valid.';
        }

        $linkEkatalogRes = self::normalizeUrl($post['link_ekatalog'] ?? '', 'Link E-Katalog');
        if ($linkEkatalogRes['error'] !== null) {
            $errors[] = $linkEkatalogRes['error'];
        }

        $linkBrosurRes = self::normalizeUrl($post['link_brosur'] ?? '', 'Link Brosur Produk');
        if ($linkBrosurRes['error'] !== null) {
            $errors[] = $linkBrosurRes['error'];
        }

        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors, 'data' => null];
        }

        return [
            'ok'     => true,
            'errors' => [],
            'data'   => [
                'nama_perusahaan'          => $namaPerusahaan,
                'kategori_alat'            => $kategori,
                'kategori_alat_lainnya'    => $kategoriLain,
                'subkategori_alat'         => $subkategori,
                'subkategori_alat_lainnya' => $subkategoriLain,
                'nama_produk'              => $namaProduk,
                'brand'                    => $brand,
                'model_tipe'               => $modelTipe !== '' ? $modelTipe : null,
                'manufacturer'             => $manufacturer !== '' ? $manufacturer : null,
                'negara_asal'              => $negaraAsal !== '' ? $negaraAsal : null,
                'lokal_import'             => $lokalImport,
                'spesifikasi'              => $spesifikasi !== '' ? $spesifikasi : null,
                'harga_ekatalog'           => $hargaEkatalog,
                'harga_reguler'            => $hargaReguler,
                'link_ekatalog'            => $linkEkatalogRes['url'],
                'link_brosur'              => $linkBrosurRes['url'],
                'garansi_produk'           => $garansi !== '' ? $garansi : null,
                'keterangan_tambahan'      => $keterangan !== '' ? $keterangan : null,
            ],
        ];
    }

    private function _extractFiltersFromGet()
    {
        $hargaMin = self::parseRupiah($this->input->get('harga_min'));
        $hargaMax = self::parseRupiah($this->input->get('harga_max'));

        return [
            'q'                => trim((string)$this->input->get('q')),
            'nama_perusahaan'  => trim((string)$this->input->get('nama_perusahaan')),
            'kategori_alat'    => trim((string)$this->input->get('kategori_alat')),
            'subkategori_alat' => trim((string)$this->input->get('subkategori_alat')),
            'brand'            => trim((string)$this->input->get('brand')),
            'model_tipe'       => trim((string)$this->input->get('model_tipe')),
            'manufacturer'     => trim((string)$this->input->get('manufacturer')),
            'lokal_import'     => trim((string)$this->input->get('lokal_import')),
            'harga_min'        => ($hargaMin === false) ? null : $hargaMin,
            'harga_max'        => ($hargaMax === false) ? null : $hargaMax,
        ];
    }

    private function _formatRowForApi($row)
    {
        return [
            'id'                       => (int)$row->id,
            'nama_perusahaan'          => (string)$row->nama_perusahaan,
            'kategori_alat'            => (string)$row->kategori_alat,
            'kategori_alat_lainnya'    => (string)($row->kategori_alat_lainnya ?? ''),
            'kategori_display'         => Md_kompetitor::formatKategoriDisplay($row),
            'subkategori_alat'         => (string)($row->subkategori_alat ?? ''),
            'subkategori_alat_lainnya' => (string)($row->subkategori_alat_lainnya ?? ''),
            'subkategori_display'      => Md_kompetitor::formatSubkategoriDisplay($row),
            'nama_produk'              => (string)$row->nama_produk,
            'brand'                    => (string)$row->brand,
            'model_tipe'               => (string)($row->model_tipe ?? ''),
            'manufacturer'             => (string)($row->manufacturer ?? ''),
            'negara_asal'              => (string)($row->negara_asal ?? ''),
            'lokal_import'             => (string)$row->lokal_import,
            'spesifikasi'              => (string)($row->spesifikasi ?? ''),
            'harga_ekatalog'           => $row->harga_ekatalog !== null ? (float)$row->harga_ekatalog : null,
            'harga_reguler'            => $row->harga_reguler !== null ? (float)$row->harga_reguler : null,
            'link_ekatalog'            => (string)($row->link_ekatalog ?? ''),
            'link_brosur'              => (string)($row->link_brosur ?? ''),
            'garansi_produk'           => (string)($row->garansi_produk ?? ''),
            'keterangan_tambahan'      => (string)($row->keterangan_tambahan ?? ''),
            'created_by_id'            => $row->created_by_id !== null ? (int)$row->created_by_id : null,
            'created_by_name'          => (string)$row->created_by_name,
            'created_at'               => (string)$row->created_at,
            'created_at_fmt'           => !empty($row->created_at) ? date('d/m/Y H:i', strtotime($row->created_at)) : '-',
            'updated_by_name'          => (string)($row->updated_by_name ?? ''),
            'updated_at'               => (string)$row->updated_at,
            'updated_at_fmt'           => !empty($row->updated_at) ? date('d/m/Y H:i', strtotime($row->updated_at)) : '-',
            'can_manage'               => $this->_canManageRow($row),
        ];
    }

    public function index()
    {
        $this->_requireMarketingAccess(false);

        $page_data['switch']             = $this->id_navbar();
        $page_data['page_name']          = 'marketing/v_kompetitor';
        $page_data['page_title']         = 'Database Kompetitor';
        $page_data['page_desc']          = 'Database Produk & Harga Kompetitor PT Visi Yosindo Medikal';
        $page_data['kategori_list']      = Md_kompetitor::getKategoriList();
        $page_data['subkategori_map']    = Md_kompetitor::getSubkategoriMap();
        $page_data['negara_suggestions'] = Md_kompetitor::getNegaraSuggestions();
        $page_data['current_user_name']  = $this->_getCurrentUserName();
        $page_data['stats']              = $this->Md_kompetitor->getSummaryStats();
        $page_data['suggestions']        = $this->Md_kompetitor->getDistinctSuggestions();

        $this->load->view('index', $page_data);
    }

    public function list_json()
    {
        $this->_requireMarketingAccess(true);

        $filters = $this->_extractFiltersFromGet();
        $rows    = $this->Md_kompetitor->getFiltered($filters);

        $formatted = [];
        foreach ($rows as $row) {
            $formatted[] = $this->_formatRowForApi($row);
        }

        $stats = $this->Md_kompetitor->getSummaryStats();
        $stats['last_update_fmt'] = !empty($stats['last_update'])
            ? date('d/m/Y H:i', strtotime($stats['last_update']))
            : '-';

        $this->_jsonResponse([
            'status'         => 'ok',
            'rows'           => $formatted,
            'total_filtered' => count($formatted),
            'stats'          => $stats,
            'suggestions'    => $this->Md_kompetitor->getDistinctSuggestions(),
        ]);
    }

    public function detail_json($id = 0)
    {
        $this->_requireMarketingAccess(true);

        $row = $this->Md_kompetitor->getById((int)$id);
        if (!$row) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Data kompetitor tidak ditemukan.'], 404);
        }

        $this->_jsonResponse([
            'status' => 'ok',
            'data'   => $this->_formatRowForApi($row),
        ]);
    }

    public function save()
    {
        $this->_requireMarketingAccess(true);

        if (strtoupper($this->input->method()) !== 'POST') {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Method tidak diizinkan.'], 405);
        }

        $id   = (int)$this->input->post('id');
        $post = $this->input->post(null, false);
        $val  = self::validatePayload($post);

        if (!$val['ok']) {
            $this->_jsonResponse([
                'status' => 'error',
                'msg'    => implode("\n", $val['errors']),
                'errors' => $val['errors'],
            ], 422);
        }

        $now      = date('Y-m-d H:i:s');
        $userId   = (int)sessPenggunaId();
        $userName = $this->_getCurrentUserName();
        $data     = $val['data'];

        if ($id > 0) {
            $existing = $this->Md_kompetitor->getById($id);
            if (!$existing) {
                $this->_jsonResponse(['status' => 'error', 'msg' => 'Data kompetitor tidak ditemukan.'], 404);
            }
            if (!$this->_canManageRow($existing)) {
                $this->_jsonResponse(['status' => 'error', 'msg' => 'Anda hanya dapat mengedit data yang Anda input sendiri.'], 403);
            }

            $data['updated_by_id']   = $userId ?: null;
            $data['updated_by_name'] = $userName;
            $data['updated_at']      = $now;

            $ok = $this->Md_kompetitor->update($id, $data);
            if (!$ok) {
                $this->_jsonResponse(['status' => 'error', 'msg' => 'Gagal memperbarui data kompetitor.'], 500);
            }

            $saved = $this->Md_kompetitor->getById($id);
            $this->_jsonResponse([
                'status' => 'ok',
                'msg'    => 'Data kompetitor berhasil diperbarui.',
                'data'   => $saved ? $this->_formatRowForApi($saved) : null,
            ]);
        }

        $data['created_by_id']   = $userId ?: null;
        $data['created_by_name'] = $userName;
        $data['created_at']      = $now;
        $data['updated_by_id']   = $userId ?: null;
        $data['updated_by_name'] = $userName;
        $data['updated_at']      = $now;
        $data['deleted']         = 0;

        $newId = $this->Md_kompetitor->insert($data);
        if (!$newId) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Gagal menyimpan data kompetitor.'], 500);
        }

        $saved = $this->Md_kompetitor->getById($newId);
        $this->_jsonResponse([
            'status' => 'ok',
            'msg'    => 'Data kompetitor berhasil disimpan.',
            'data'   => $saved ? $this->_formatRowForApi($saved) : null,
        ]);
    }

    public function delete()
    {
        $this->_requireMarketingAccess(true);

        if (strtoupper($this->input->method()) !== 'POST') {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Method tidak diizinkan.'], 405);
        }

        $id = (int)$this->input->post('id');
        if ($id <= 0) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'ID data tidak valid.'], 422);
        }

        $existing = $this->Md_kompetitor->getById($id);
        if (!$existing) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Data kompetitor tidak ditemukan.'], 404);
        }
        if (!$this->_canManageRow($existing)) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Anda hanya dapat menghapus data yang Anda input sendiri.'], 403);
        }

        $ok = $this->Md_kompetitor->softDelete($id, (int)sessPenggunaId() ?: null, $this->_getCurrentUserName());
        if (!$ok) {
            $this->_jsonResponse(['status' => 'error', 'msg' => 'Gagal menghapus data kompetitor.'], 500);
        }

        $this->_jsonResponse([
            'status' => 'ok',
            'msg'    => 'Data kompetitor berhasil dihapus.',
        ]);
    }

    public function export_excel()
    {
        $this->_requireMarketingAccess(false);

        if (!class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            show_error('Library PhpSpreadsheet belum terpasang. Jalankan composer install terlebih dahulu.', 500);
            return;
        }

        $mode    = strtolower(trim((string)$this->input->get('mode')));
        $filters = ($mode === 'all') ? [] : $this->_extractFiltersFromGet();
        $rows    = $this->Md_kompetitor->getFiltered($filters);

        $filterDesc = self::buildFilterSummary($mode, $filters);
        $spreadsheet = self::buildSpreadsheet($rows, $filterDesc);

        $suffix   = ($mode === 'all' || empty(array_filter($filters, function ($v) {
            return $v !== null && $v !== '';
        }))) ? 'Semua' : 'Filter';
        $filename = 'Database_Kompetitor_VYM_' . $suffix . '_' . date('Ymd_His') . '.xlsx';

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public static function buildFilterSummary($mode, $filters)
    {
        if ($mode === 'all') {
            return 'Cakupan: Seluruh Data';
        }
        $parts = [];
        $labels = [
            'q'                => 'Kata Kunci',
            'nama_perusahaan'  => 'Perusahaan',
            'kategori_alat'    => 'Kategori',
            'subkategori_alat' => 'Subkategori',
            'brand'            => 'Brand',
            'model_tipe'       => 'Model',
            'manufacturer'     => 'Manufacturer',
            'lokal_import'     => 'Asal Produk',
        ];
        foreach ($labels as $key => $label) {
            if (isset($filters[$key]) && trim((string)$filters[$key]) !== '') {
                $parts[] = $label . ': ' . trim((string)$filters[$key]);
            }
        }
        $hasMin = isset($filters['harga_min']) && $filters['harga_min'] !== null && $filters['harga_min'] !== '';
        $hasMax = isset($filters['harga_max']) && $filters['harga_max'] !== null && $filters['harga_max'] !== '';
        if ($hasMin || $hasMax) {
            $minTxt = $hasMin ? 'Rp ' . number_format((float)$filters['harga_min'], 0, ',', '.') : '0';
            $maxTxt = $hasMax ? 'Rp ' . number_format((float)$filters['harga_max'], 0, ',', '.') : 'Tanpa batas';
            $parts[] = 'Rentang Harga: ' . $minTxt . ' - ' . $maxTxt;
        }
        if (empty($parts)) {
            return 'Cakupan: Seluruh Data';
        }
        return 'Filter Aktif: ' . implode(' | ', $parts);
    }

    public static function buildSpreadsheet($rows, $filterSummary = 'Cakupan: Seluruh Data')
    {
        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Database Kompetitor');

        $headers = [
            'No',
            'Nama Perusahaan',
            'Kategori Alat',
            'Subkategori',
            'Nama Produk',
            'Brand',
            'Model / Tipe',
            'Manufacturer',
            'Negara Asal',
            'Lokal / Import',
            'Spesifikasi',
            'Harga E-Katalog (Rp)',
            'Harga Reguler / Pricelist (Rp)',
            'Link E-Katalog',
            'Link Brosur Produk',
            'Garansi Produk',
            'Keterangan Tambahan',
            'Tanggal Input',
            'Tanggal Update Terakhir',
            'Nama Penginput',
        ];
        $lastCol = Coordinate::stringFromColumnIndex(count($headers)); // T

        // Judul & keterangan filter
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValueExplicit('A1', 'DATABASE KOMPETITOR - PT VISI YOSINDO MEDIKAL', DataType::TYPE_STRING);
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '0F172A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $sheet->mergeCells("A2:{$lastCol}2");
        $metaLine = 'Diekspor: ' . date('d/m/Y H:i') . ' WIB  |  Total Data: ' . count($rows) . '  |  ' . $filterSummary;
        $sheet->setCellValueExplicit('A2', $metaLine, DataType::TYPE_STRING);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['italic' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(19);

        // Header tabel (baris 4)
        $headerRow = 4;
        foreach ($headers as $idx => $title) {
            $col = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValueExplicit($col . $headerRow, $title, DataType::TYPE_STRING);
        }
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A8A']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
                'wrapText'   => true,
            ],
            'borders'   => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']],
            ],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(28);

        $rowNum = $headerRow + 1;
        $no     = 1;
        foreach ($rows as $row) {
            $katDisp = Md_kompetitor::formatKategoriDisplay($row);
            $subDisp = Md_kompetitor::formatSubkategoriDisplay($row);
            if ($subDisp === '') {
                $subDisp = '-';
            }

            $sheet->setCellValue("A{$rowNum}", $no);
            $sheet->setCellValueExplicit("B{$rowNum}", (string)($row->nama_perusahaan ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$rowNum}", $katDisp, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowNum}", $subDisp, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", (string)($row->nama_produk ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$rowNum}", (string)($row->brand ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("G{$rowNum}", (string)($row->model_tipe ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$rowNum}", (string)($row->manufacturer ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("I{$rowNum}", (string)($row->negara_asal ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("J{$rowNum}", (string)($row->lokal_import ?? ''), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("K{$rowNum}", (string)($row->spesifikasi ?? '-'), DataType::TYPE_STRING);

            if ($row->harga_ekatalog !== null && $row->harga_ekatalog !== '') {
                $sheet->setCellValue("L{$rowNum}", (float)$row->harga_ekatalog);
                $sheet->getStyle("L{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValueExplicit("L{$rowNum}", '-', DataType::TYPE_STRING);
                $sheet->getStyle("L{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            if ($row->harga_reguler !== null && $row->harga_reguler !== '') {
                $sheet->setCellValue("M{$rowNum}", (float)$row->harga_reguler);
                $sheet->getStyle("M{$rowNum}")->getNumberFormat()->setFormatCode('#,##0');
            } else {
                $sheet->setCellValueExplicit("M{$rowNum}", '-', DataType::TYPE_STRING);
                $sheet->getStyle("M{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            $linkEk = trim((string)($row->link_ekatalog ?? ''));
            if ($linkEk !== '' && preg_match('/^https?:\/\//i', $linkEk)) {
                $sheet->setCellValueExplicit("N{$rowNum}", $linkEk, DataType::TYPE_STRING);
                $sheet->getCell("N{$rowNum}")->getHyperlink()->setUrl($linkEk);
                $sheet->getStyle("N{$rowNum}")->getFont()->setUnderline(true)->getColor()->setRGB('1D4ED8');
            } else {
                $sheet->setCellValueExplicit("N{$rowNum}", '-', DataType::TYPE_STRING);
            }

            $linkBr = trim((string)($row->link_brosur ?? ''));
            if ($linkBr !== '' && preg_match('/^https?:\/\//i', $linkBr)) {
                $sheet->setCellValueExplicit("O{$rowNum}", $linkBr, DataType::TYPE_STRING);
                $sheet->getCell("O{$rowNum}")->getHyperlink()->setUrl($linkBr);
                $sheet->getStyle("O{$rowNum}")->getFont()->setUnderline(true)->getColor()->setRGB('1D4ED8');
            } else {
                $sheet->setCellValueExplicit("O{$rowNum}", '-', DataType::TYPE_STRING);
            }

            $sheet->setCellValueExplicit("P{$rowNum}", (string)($row->garansi_produk ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("Q{$rowNum}", (string)($row->keterangan_tambahan ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("R{$rowNum}", !empty($row->created_at) ? date('d/m/Y H:i', strtotime($row->created_at)) : '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("S{$rowNum}", !empty($row->updated_at) ? date('d/m/Y H:i', strtotime($row->updated_at)) : '-', DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("T{$rowNum}", (string)($row->created_by_name ?? '-'), DataType::TYPE_STRING);

            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP],
                'borders'   => [
                    'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']],
                ],
            ]);
            if ($no % 2 === 0) {
                $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFill()
                    ->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('F8FAFC');
            }

            $sheet->getStyle("A{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("J{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("R{$rowNum}:S{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("K{$rowNum}")->getAlignment()->setWrapText(true);
            $sheet->getStyle("Q{$rowNum}")->getAlignment()->setWrapText(true);

            $rowNum++;
            $no++;
        }

        if (empty($rows)) {
            $sheet->mergeCells("A{$rowNum}:{$lastCol}{$rowNum}");
            $sheet->setCellValueExplicit("A{$rowNum}", 'Belum ada data kompetitor sesuai kriteria filter.', DataType::TYPE_STRING);
            $sheet->getStyle("A{$rowNum}")->applyFromArray([
                'font'      => ['italic' => true, 'color' => ['rgb' => '64748B']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            ]);
            $sheet->getRowDimension($rowNum)->setRowHeight(24);
        }

        // Lebar kolom proporsional agar rapi saat diolah dan dicetak
        $widths = [
            'A' => 6,
            'B' => 24,
            'C' => 24,
            'D' => 22,
            'E' => 26,
            'F' => 18,
            'G' => 18,
            'H' => 22,
            'I' => 15,
            'J' => 13,
            'K' => 38,
            'L' => 20,
            'M' => 22,
            'N' => 28,
            'O' => 28,
            'P' => 16,
            'Q' => 30,
            'R' => 17,
            'S' => 19,
            'T' => 22,
        ];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $lastDataRow = max($headerRow, $rowNum - 1);
        $sheet->setAutoFilter("A{$headerRow}:{$lastCol}{$lastDataRow}");
        $sheet->freezePane('A5');

        // Print setup Landscape A4 fit 1 page wide
        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
        $sheet->getSheetView()->setZoomScale(90);

        return $spreadsheet;
    }
}
