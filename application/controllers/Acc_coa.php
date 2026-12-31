<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_coa
 * Master Akun Perkiraan (Chart of Accounts) + Import/Export Excel Accurate
 */
class Acc_coa extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->library('Accounting_engine', null, 'acc_engine');
    }

    private function _requirePageAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            redirect(base_url('dashboard'));
        }
    }

    private function _requireAjaxAccess()
    {
        if (!isAccountingUser() && !isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya tim Accounting atau Administrator.');
        }
    }

    public function index()
    {
        $this->_requirePageAccess();
        if (!empty($this->md_acc_core->lastSchemaError)) {
            show_error('Gagal inisialisasi database Accounting: ' . htmlspecialchars($this->md_acc_core->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']          = 'accounting';
        $page_data['page_name']       = 'acc_core/v_coa';
        $page_data['page_title']      = 'Akun Perkiraan (COA)';
        $page_data['page_desc']       = 'Daftar Akun Perkiraan Standar Accurate & Import Excel COA';
        $page_data['coa_types']       = $this->md_acc_core->getCoaTypesCatalog();
        $page_data['currencies']      = $this->md_acc_core->getMataUangList(true);
        $page_data['parent_options']  = $this->md_acc_core->getCoaHeaderOptions();
        $page_data['stats']           = $this->md_acc_core->getCoaStats();

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();

        $filters = [
            'tipe_akun'        => $this->input->get_post('tipe_akun', true),
            'kategori_laporan' => $this->input->get_post('kategori_laporan', true),
            'is_active'        => $this->input->get_post('is_active', true),
            'keyword'          => $this->input->get_post('keyword', true),
        ];

        $rows    = $this->md_acc_core->getCoaList($filters);
        $catalog = $this->md_acc_core->getCoaTypesCatalog();

        foreach ($rows as $r) {
            $r->tipe_label = isset($catalog[$r->tipe_akun]) ? $catalog[$r->tipe_akun]['label'] : $r->tipe_akun;
        }

        ajaxReturnDie('success', 'OK', [
            'rows'  => $rows,
            'stats' => $this->md_acc_core->getCoaStats(),
        ]);
    }

    public function ajax_get($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_core->getCoaById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Akun Perkiraan tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();

        $id         = (int) $this->input->post('id', true);
        $kodeAkun   = trim((string) $this->input->post('kode_akun', true));
        $namaAkun   = trim((string) $this->input->post('nama_akun', true));
        $tipeAkun   = strtoupper(trim((string) $this->input->post('tipe_akun', true)));
        $parentId   = (int) $this->input->post('parent_id', true);
        $isHeader   = $this->input->post('is_header', true) === '1' ? 1 : 0;
        $currency   = strtoupper(trim((string) $this->input->post('currency_code', true))) ?: 'IDR';
        $klasPajak  = strtoupper(trim((string) $this->input->post('klasifikasi_pajak', true))) ?: 'DIAKUI_PAJAK';
        if (!in_array($klasPajak, ['DIAKUI_PPN', 'DIAKUI_PAJAK', 'TIDAK_DIAKUI_PAJAK'], true)) {
            $klasPajak = 'DIAKUI_PAJAK';
        }
        $kodeAcc    = trim((string) $this->input->post('kode_accurate', true));
        $catatan    = trim((string) $this->input->post('catatan', true));
        $isActive   = $this->input->post('is_active', true) === '0' ? 0 : 1;

        if ($id === 0 && $kodeAkun === '' && $namaAkun !== '') {
            $sug = $this->md_acc_core->suggestNextCoaCode($parentId, '', $tipeAkun, [], [], $isHeader === 1);
            $kodeAkun = $sug['kode_akun'];
            if ($parentId <= 0 && !empty($sug['parent_id'])) {
                $parentId = (int) $sug['parent_id'];
            }
            if ($tipeAkun === '' && !empty($sug['tipe_akun'])) {
                $tipeAkun = (string) $sug['tipe_akun'];
            }
        }

        if ($kodeAkun === '' || $namaAkun === '' || $tipeAkun === '') {
            ajaxReturnDie('error', 'Nama Akun dan Tipe Akun wajib diisi (Kode Akun boleh dikosongkan untuk otomatis).');
        }

        $meta = $this->md_acc_core->resolveCoaType($tipeAkun);
        if (!$meta) {
            ajaxReturnDie('error', 'Tipe Akun tidak valid.');
        }

        $dup = $this->md_acc_core->getCoaByKode($kodeAkun);
        if ($dup && (int) $dup->id !== $id) {
            ajaxReturnDie('error', 'Kode Akun "' . $kodeAkun . '" sudah digunakan oleh akun "' . $dup->nama_akun . '".');
        }

        if ($id > 0 && $parentId === $id) {
            ajaxReturnDie('error', 'Akun Induk tidak boleh sama dengan akun itu sendiri.');
        }

        if ($id > 0 && $isHeader === 1 && $this->md_acc_core->isCoaUsedInJournal($id)) {
            ajaxReturnDie('error', 'Akun ini sudah memiliki transaksi jurnal sehingga tidak boleh diubah menjadi Header/Induk.');
        }

        $level = 1;
        if ($parentId > 0) {
            $parent = $this->md_acc_core->getCoaById($parentId);
            if ($parent) {
                if ((int) $parent->is_header === 0 && $this->md_acc_core->isCoaUsedInJournal((int) $parent->id)) {
                    ajaxReturnDie('error', 'Akun induk "' . $parent->kode_akun . ' - ' . $parent->nama_akun . '" sudah dipakai pada jurnal dan tidak boleh dijadikan Header.');
                }
                $level = min(5, (int) $parent->level_akun + 1);
                if ((int) $parent->is_header === 0) {
                    $this->md_acc_core->saveCoa(['is_header' => 1], (int) $parent->id);
                }
            } else {
                $parentId = 0;
            }
        }

        $payload = [
            'kode_akun'        => $kodeAkun,
            'nama_akun'        => $namaAkun,
            'tipe_akun'        => $meta['kode'],
            'kategori_laporan' => $meta['kategori_laporan'],
            'saldo_normal'     => $meta['saldo_normal'],
            'parent_id'        => $parentId > 0 ? $parentId : null,
            'level_akun'       => $level,
            'is_header'        => $isHeader,
            'currency_code'    => $currency,
            'klasifikasi_pajak'=> $klasPajak,
            'kode_accurate'    => $kodeAcc !== '' ? $kodeAcc : $kodeAkun,
            'catatan'          => $catatan !== '' ? $catatan : null,
            'is_active'        => $isActive,
        ];

        if ($id === 0) {
            $payload['created_by'] = (int) sessPenggunaId();
        }

        $savedId = $this->md_acc_core->saveCoa($payload, $id);
        // Auto-sync new active KAS_BANK posting COA into acc_rekening_bank
        if ($meta['kode'] === 'KAS_BANK' && $isHeader === 0 && $isActive === 1 && $this->db->table_exists('acc_rekening_bank')) {
            $hasRek = $this->db->where('id_coa', (int) $savedId)->count_all_results('acc_rekening_bank') > 0;
            if (!$hasRek) {
                $isKas = (stripos($namaAkun, 'kas') !== false && stripos($namaAkun, 'bank') === false);
                $now   = date('Y-m-d H:i:s');
                $this->db->insert('acc_rekening_bank', [
                    'id_coa'        => (int) $savedId,
                    'nama_rekening' => $namaAkun,
                    'nama_bank'     => $isKas ? 'Kas Tunai' : $namaAkun,
                    'atas_nama'     => 'PT. Visi Yosindo Medika',
                    'jenis'         => $isKas ? 'KAS' : 'BANK',
                    'currency_code' => $currency,
                    'is_active'     => 1,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
        addlog($id > 0 ? 'Edit COA' : 'Tambah COA', ($id > 0 ? 'Mengedit' : 'Menambahkan') . ' akun ' . $kodeAkun . ' - ' . $namaAkun);

        ajaxReturnDie('success', 'Akun Perkiraan berhasil disimpan (' . $kodeAkun . ').', [
            'id'             => $savedId,
            'kode_akun'      => $kodeAkun,
            'parent_options' => $this->md_acc_core->getCoaHeaderOptions(),
        ]);
    }

    public function ajax_next_kode()
    {
        $this->_requireAjaxAccess();
        $parentId = (int) $this->input->get_post('parent_id', true);
        $tipeAkun = trim((string) $this->input->get_post('tipe_akun', true));
        $isHeader = $this->input->get_post('is_header', true) === '1';
        $sug = $this->md_acc_core->suggestNextCoaCode($parentId, '', $tipeAkun, [], [], $isHeader);
        ajaxReturnDie('success', 'OK', $sug);
    }

    public function ajax_toggle($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_core->getCoaById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Akun tidak ditemukan.');
        }
        $newState = ((int) $row->is_active === 1) ? 0 : 1;
        $this->md_acc_core->saveCoa(['is_active' => $newState], (int) $row->id);
        addlog('Status COA', ($newState ? 'Mengaktifkan' : 'Menonaktifkan') . ' akun ' . $row->kode_akun);
        ajaxReturnDie('success', 'Status akun diperbarui.', ['is_active' => $newState]);
    }

    public function ajax_delete($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_core->getCoaById((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Akun tidak ditemukan.');
        }
        if ($this->md_acc_core->hasCoaChildren($row->id)) {
            ajaxReturnDie('error', 'Akun ini memiliki sub-akun. Hapus atau pindahkan sub-akun terlebih dahulu.');
        }
        if ($this->md_acc_core->isCoaUsedInJournal($row->id)) {
            ajaxReturnDie('error', 'Akun sudah memiliki transaksi jurnal sehingga tidak bisa dihapus.');
        }

        $this->md_acc_core->deleteCoa($row->id);
        addlog('Hapus COA', 'Menghapus akun ' . $row->kode_akun . ' - ' . $row->nama_akun);
        ajaxReturnDie('success', 'Akun Perkiraan berhasil dihapus.', true);
    }

    public function ajax_bulk_delete()
    {
        $this->_requireAjaxAccess();
        $rawIds = $this->input->post('ids');
        if (!is_array($rawIds)) {
            $rawIds = array_filter(explode(',', (string) $rawIds));
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $rawIds), function ($v) { return $v > 0; })));
        if (empty($ids)) {
            ajaxReturnDie('error', 'Pilih minimal 1 akun untuk dihapus.');
        }

        // Urutkan level terdalam dulu agar bila induk + anak sama-sama dicentang, anak terhapus lebih dulu
        $rows = $this->db->where_in('id', $ids)
            ->order_by('level_akun', 'DESC')
            ->order_by('id', 'DESC')
            ->get('acc_coa')
            ->result();

        $deleted = 0;
        $skipped = [];
        foreach ($rows as $row) {
            if ($this->md_acc_core->hasCoaChildren($row->id)) {
                $skipped[] = $row->kode_akun . ' (masih punya sub-akun)';
                continue;
            }
            if ($this->md_acc_core->isCoaUsedInJournal($row->id)) {
                $skipped[] = $row->kode_akun . ' (sudah dipakai di jurnal)';
                continue;
            }
            $this->md_acc_core->deleteCoa($row->id);
            $deleted++;
        }

        if ($deleted === 0) {
            ajaxReturnDie('error', 'Tidak ada akun yang bisa dihapus. ' . implode(', ', array_slice($skipped, 0, 5)));
        }

        addlog('Hapus COA Massal', 'Menghapus ' . $deleted . ' akun COA terpilih');
        $msg = $deleted . ' akun berhasil dihapus.';
        if (!empty($skipped)) {
            $msg .= ' ' . count($skipped) . ' akun dilewati (' . implode(', ', array_slice($skipped, 0, 4)) . (count($skipped) > 4 ? ', ...' : '') . ').';
        }
        ajaxReturnDie('success', $msg, [
            'deleted'        => $deleted,
            'skipped'        => count($skipped),
            'parent_options' => $this->md_acc_core->getCoaHeaderOptions(),
        ]);
    }

    public function download_template()
    {
        $this->_requirePageAccess();

        $headers = ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Sub Akun Dari', 'Header (Ya/Tidak)', 'Mata Uang', 'Kode Mapping Accurate', 'Catatan'];
        $samples = [
            ['', 'Bank BNI Operasional (Kosongkan No. Akun = Otomatis)', 'Kas & Bank', '1-1100', 'Tidak', 'IDR', '1101.04', 'Nomor akun otomatis berurut'],
            ['6-1008', 'Beban Alat Tulis & Kantor', 'Beban', '6-0000', 'Tidak', 'IDR', '6101.08', 'ATK operasional'],
        ];

        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Template COA Accurate');

            $sheet->fromArray($headers, null, 'A1');
            $sheet->fromArray($samples, null, 'A2');

            $sheet->getStyle('A1:H1')->getFont()->setBold(true);
            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="Template_Import_COA_Accurate_VYM.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="Template_Import_COA_Accurate_VYM.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($samples as $s) {
            fputcsv($out, $s);
        }
        fclose($out);
        exit;
    }

    public function export_excel()
    {
        $this->_requirePageAccess();

        $rows    = $this->md_acc_core->getCoaList([]);
        $catalog = $this->md_acc_core->getCoaTypesCatalog();
        $headers = ['No. Akun', 'Nama Akun', 'Tipe Akun', 'Laporan', 'Saldo Normal', 'Sub Akun Dari', 'Header', 'Mata Uang', 'Kode Mapping Accurate', 'Status'];

        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle('Daftar Akun VYM');
            $sheet->fromArray($headers, null, 'A1');

            $rIdx = 2;
            foreach ($rows as $r) {
                $tipeLabel = isset($catalog[$r->tipe_akun]) ? $catalog[$r->tipe_akun]['label'] : $r->tipe_akun;
                $sheet->fromArray([
                    $r->kode_akun,
                    $r->nama_akun,
                    $tipeLabel,
                    $r->kategori_laporan,
                    $r->saldo_normal === 'D' ? 'Debit' : 'Kredit',
                    $r->parent_kode ?: '',
                    (int) $r->is_header === 1 ? 'Ya' : 'Tidak',
                    $r->currency_code,
                    $r->kode_accurate ?: '',
                    (int) $r->is_active === 1 ? 'Aktif' : 'Nonaktif',
                ], null, 'A' . $rIdx);
                $rIdx++;
            }

            $sheet->getStyle('A1:J1')->getFont()->setBold(true);
            foreach (range('A', 'J') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="COA_Office_VYM_' . date('Ymd') . '.xlsx"');
            header('Cache-Control: max-age=0');
            $writer->save('php://output');
            exit;
        }

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="COA_Office_VYM_' . date('Ymd') . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($rows as $r) {
            $tipeLabel = isset($catalog[$r->tipe_akun]) ? $catalog[$r->tipe_akun]['label'] : $r->tipe_akun;
            fputcsv($out, [
                $r->kode_akun,
                $r->nama_akun,
                $tipeLabel,
                $r->kategori_laporan,
                $r->saldo_normal === 'D' ? 'Debit' : 'Kredit',
                $r->parent_kode ?: '',
                (int) $r->is_header === 1 ? 'Ya' : 'Tidak',
                $r->currency_code,
                $r->kode_accurate ?: '',
                (int) $r->is_active === 1 ? 'Aktif' : 'Nonaktif',
            ]);
        }
        fclose($out);
        exit;
    }

    public function ajax_import_excel()
    {
        $this->_requireAjaxAccess();

        if (empty($_FILES['file_coa']['tmp_name'])) {
            ajaxReturnDie('error', 'Pilih file Excel (.xlsx/.xls) atau CSV Daftar Akun Accurate terlebih dahulu.');
        }

        $tmpPath = $_FILES['file_coa']['tmp_name'];
        $orig    = strtolower((string) $_FILES['file_coa']['name']);
        $ext     = pathinfo($orig, PATHINFO_EXTENSION);

        if (!in_array($ext, ['xlsx', 'xls', 'csv'], true)) {
            ajaxReturnDie('error', 'Format file harus .xlsx, .xls, atau .csv.');
        }

        $rawRows = [];
        try {
            if ($ext === 'csv') {
                if (($fh = fopen($tmpPath, 'r')) !== false) {
                    while (($data = fgetcsv($fh, 0, ',')) !== false) {
                        $rawRows[] = $data;
                    }
                    fclose($fh);
                }
            } else {
                if (!class_exists('\PhpOffice\PhpSpreadsheet\IOFactory')) {
                    ajaxReturnDie('error', 'Library PhpSpreadsheet tidak tersedia. Silakan simpan file sebagai .CSV lalu import ulang.');
                }
                $spreadsheet = \PhpOffice\PhpSpreadsheet\IOFactory::load($tmpPath);
                $sheet       = $spreadsheet->getActiveSheet();
                $rawRows     = $sheet->toArray(null, true, true, false);
            }
        } catch (\Throwable $e) {
            ajaxReturnDie('error', 'Gagal membaca file: ' . $e->getMessage());
        }

        if (count($rawRows) < 2) {
            ajaxReturnDie('error', 'File kosong atau tidak memiliki baris data.');
        }

        // Detect header columns flexibly (Accurate Indonesian & English exports; No. Akun boleh kosong/otomatis)
        $headerIdx = 0;
        $colMap    = [];
        for ($i = 0; $i < min(5, count($rawRows)); $i++) {
            $candidate = $this->_mapImportHeaderRow($rawRows[$i]);
            if (isset($candidate['nama_akun']) && (isset($candidate['kode_akun']) || isset($candidate['parent_kode']) || isset($candidate['tipe_akun']))) {
                $colMap    = $candidate;
                $headerIdx = $i;
                break;
            }
        }

        if (!isset($colMap['nama_akun'])) {
            ajaxReturnDie('error', 'Kolom header "Nama Akun" tidak ditemukan. Gunakan template atau file export COA Accurate.');
        }

        $parsed = [];
        for ($i = $headerIdx + 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $kode = isset($colMap['kode_akun']) ? trim((string) ($row[$colMap['kode_akun']] ?? '')) : '';
            $nama = trim((string) ($row[$colMap['nama_akun']] ?? ''));
            if ($kode === '' && $nama === '') {
                continue;
            }
            $headerFlagRaw = isset($colMap['is_header']) ? strtolower(trim((string) ($row[$colMap['is_header']] ?? ''))) : '';
            $isHeader      = in_array($headerFlagRaw, ['1', 'ya', 'yes', 'true', 'y'], true) ? 1 : 0;

            $parsed[] = [
                'kode_akun'     => $kode,
                'nama_akun'     => $nama,
                'tipe_akun'     => isset($colMap['tipe_akun']) ? trim((string) ($row[$colMap['tipe_akun']] ?? '')) : '',
                'parent_kode'   => isset($colMap['parent_kode']) ? trim((string) ($row[$colMap['parent_kode']] ?? '')) : '',
                'is_header'     => $isHeader,
                'currency_code' => isset($colMap['currency_code']) ? trim((string) ($row[$colMap['currency_code']] ?? 'IDR')) : 'IDR',
                'kode_accurate' => isset($colMap['kode_accurate']) ? trim((string) ($row[$colMap['kode_accurate']] ?? '')) : '',
                'catatan'       => isset($colMap['catatan']) ? trim((string) ($row[$colMap['catatan']] ?? '')) : '',
            ];
        }

        if (empty($parsed)) {
            ajaxReturnDie('error', 'Tidak ada baris akun valid untuk diimport.');
        }

        $res = $this->md_acc_core->importCoaRows($parsed, (int) sessPenggunaId());
        addlog('Import COA Accurate', 'Import COA: ' . $res['inserted'] . ' baru, ' . $res['updated'] . ' diperbarui, ' . $res['skipped'] . ' dilewati.');

        ajaxReturnDie('success', 'Import COA selesai: ' . $res['inserted'] . ' baru, ' . $res['updated'] . ' diperbarui.', $res);
    }

    private function _mapImportHeaderRow(array $row)
    {
        $map = [];
        foreach ($row as $idx => $cell) {
            $h = strtolower(trim((string) $cell));
            if ($h === '') {
                continue;
            }
            if (!isset($map['kode_accurate']) && (strpos($h, 'mapping') !== false || strpos($h, 'kode accurate') !== false || strpos($h, 'accurate') !== false)) {
                $map['kode_accurate'] = $idx;
            } elseif (!isset($map['kode_akun']) && (strpos($h, 'no. akun') !== false || strpos($h, 'no akun') !== false || strpos($h, 'kode akun') !== false || strpos($h, 'kode perkiraan') !== false || $h === 'account no' || $h === 'kode')) {
                $map['kode_akun'] = $idx;
            } elseif (!isset($map['nama_akun']) && (strpos($h, 'nama akun') !== false || strpos($h, 'nama perkiraan') !== false || $h === 'account name' || $h === 'nama')) {
                $map['nama_akun'] = $idx;
            } elseif (!isset($map['tipe_akun']) && (strpos($h, 'tipe') !== false || strpos($h, 'account type') !== false || $h === 'kategori')) {
                $map['tipe_akun'] = $idx;
            } elseif (!isset($map['parent_kode']) && (strpos($h, 'sub akun') !== false || strpos($h, 'induk') !== false || strpos($h, 'parent') !== false)) {
                $map['parent_kode'] = $idx;
            } elseif (!isset($map['is_header']) && (strpos($h, 'header') !== false || strpos($h, 'grup') !== false)) {
                $map['is_header'] = $idx;
            } elseif (!isset($map['currency_code']) && (strpos($h, 'mata uang') !== false || strpos($h, 'currency') !== false)) {
                $map['currency_code'] = $idx;
            } elseif (!isset($map['catatan']) && (strpos($h, 'catatan') !== false || strpos($h, 'memo') !== false || strpos($h, 'keterangan') !== false)) {
                $map['catatan'] = $idx;
            }
        }
        return $map;
    }
}
