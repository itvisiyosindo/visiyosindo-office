<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pajak_masukan
 * Faktur Pajak Masukan (e-Faktur Pembelian Lokal & PIB Impor dari Tracking Import / Landed Cost).
 */
class Acc_pajak_masukan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_tax', 'md_acc_tax');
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
        if (!empty($this->md_acc_tax->lastSchemaError)) {
            show_error('Gagal inisialisasi tabel Pajak Masukan: ' . htmlspecialchars($this->md_acc_tax->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_pajak_masukan';
        $page_data['page_title']    = 'Faktur Pajak Masukan (Lokal & PIB Impor)';
        $page_data['page_desc']     = 'Kredit Pajak Masukan dari Faktur Pembelian Lokal & Dokumen PIB Impor (Landed Cost)';
        $page_data['default_masa']  = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->get_post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $rows  = $this->md_acc_tax->getFakturList('MASUKAN', $masa, $tahun);

        $stats = ['lokal' => 0.0, 'impor' => 0.0, 'kredit' => 0.0, 'non_kredit' => 0.0];
        foreach ($rows as $r) {
            if ($r->status_coretax === 'CANCELLED') {
                continue;
            }
            $ppn = (float) $r->ppn_idr;
            if ($r->sumber_modul === 'LANDED_COST' || $r->sumber_modul === 'PIB_IMPOR') {
                $stats['impor'] = round($stats['impor'] + $ppn, 2);
            } else {
                $stats['lokal'] = round($stats['lokal'] + $ppn, 2);
            }
            if ((int) $r->is_dikreditkan === 1) {
                $stats['kredit'] = round($stats['kredit'] + $ppn, 2);
            } else {
                $stats['non_kredit'] = round($stats['non_kredit'] + $ppn, 2);
            }
        }
        ajaxReturnDie('success', 'OK', ['rows' => $rows, 'stats' => $stats]);
    }

    public function ajax_sync()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_tax->syncFakturMasukan($masa, $tahun, (int) sessPenggunaId());
        addlog('Sync Pajak Masukan', "Sync {$res['inserted']} PM masa {$masa}/{$tahun}");
        ajaxReturnDie('success', $res['inserted'] . ' Faktur Pajak Masukan / PIB baru berhasil ditarik.', $res);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $id     = (int) $this->input->post('id', true);
        $tgl    = trim((string) $this->input->post('tgl_faktur', true)) ?: date('Y-m-d');
        $dpp    = (float) str_replace(',', '', (string) $this->input->post('dpp_idr', true));
        $ppn    = (float) str_replace(',', '', (string) $this->input->post('ppn_idr', true));
        $sumber = trim((string) $this->input->post('sumber_modul', true)) ?: 'MANUAL';
        $now    = date('Y-m-d H:i:s');

        $payload = [
            'no_faktur_pajak'   => trim((string) $this->input->post('no_faktur_pajak', true)),
            'no_dokumen_sumber' => trim((string) $this->input->post('no_dokumen_sumber', true)) ?: ('PM-' . time()),
            'tgl_faktur'        => $tgl,
            'masa_pajak'        => (int) ($this->input->post('masa_pajak', true) ?: date('n', strtotime($tgl))),
            'tahun_pajak'       => (int) ($this->input->post('tahun_pajak', true) ?: date('Y', strtotime($tgl))),
            'lawan_nama'        => trim((string) $this->input->post('lawan_nama', true)) ?: 'Supplier PKP',
            'lawan_npwp'        => trim((string) $this->input->post('lawan_npwp', true)) ?: null,
            'dpp_idr'           => $dpp,
            'ppn_idr'           => $ppn,
            'is_dikreditkan'    => $this->input->post('is_dikreditkan', true) === '0' ? 0 : 1,
            'catatan'           => trim((string) $this->input->post('catatan', true)) ?: null,
            'updated_at'        => $now,
        ];

        if ($id > 0) {
            $old = $this->db->where('id', $id)->where('arah', 'MASUKAN')->get('acc_faktur_pajak')->row();
            if (!$old) {
                ajaxReturnDie('error', 'Faktur Pajak Masukan tidak ditemukan.');
            }
            if ($old->status_coretax === 'CANCELLED') {
                ajaxReturnDie('error', 'Faktur Pajak Masukan yang sudah dibatalkan tidak dapat diedit.');
            }
            $this->db->where('id', $id)->where('arah', 'MASUKAN')->update('acc_faktur_pajak', $payload);
        } else {
            $payload['arah']          = 'MASUKAN';
            $payload['sumber_modul']  = $sumber;
            $payload['sumber_id']     = time();
            $payload['kode_trx']      = $sumber === 'PIB_IMPOR' ? '01' : '04';
            $payload['status_coretax']= 'APPROVED';
            $payload['created_by']    = (int) sessPenggunaId();
            $payload['created_at']    = $now;
            $this->db->insert('acc_faktur_pajak', $payload);
        }
        ajaxReturnDie('success', 'Faktur Pajak Masukan berhasil disimpan.', true);
    }

    public function ajax_toggle_kredit($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $row = $this->db->where('id', (int) $id)->where('arah', 'MASUKAN')->get('acc_faktur_pajak')->row();
        if (!$row) {
            ajaxReturnDie('error', 'Data tidak ditemukan.');
        }
        $next = (int) $row->is_dikreditkan === 1 ? 0 : 1;
        $this->db->where('id', (int) $id)->update('acc_faktur_pajak', ['is_dikreditkan' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        ajaxReturnDie('success', $next === 1 ? 'Diubah menjadi Dapat Dikreditkan.' : 'Diubah menjadi Tidak Dikreditkan.', ['is_dikreditkan' => $next]);
    }

    public function ajax_delete($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $this->db->where('id', (int) $id)->where('arah', 'MASUKAN')->update('acc_faktur_pajak', ['status_coretax' => 'CANCELLED', 'updated_at' => date('Y-m-d H:i:s')]);
        ajaxReturnDie('success', 'Faktur Pajak Masukan dibatalkan.', true);
    }

    public function export_excel()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $rows  = $this->md_acc_tax->getFakturList('MASUKAN', $masa, $tahun);

        $headers = ['Tgl Faktur', 'Sumber', 'No. Dokumen / PIB', 'No. Faktur Pajak', 'Penjual / BC', 'NPWP', 'DPP (IDR)', 'PPN Masukan (IDR)', 'Dikreditkan?'];
        $data    = [];
        foreach ($rows as $r) {
            $data[] = [$r->tgl_faktur, $r->sumber_modul, $r->no_dokumen_sumber, $r->no_faktur_pajak ?: '-', $r->lawan_nama, $r->lawan_npwp ?: '-', $r->dpp_idr, $r->ppn_idr, $r->is_dikreditkan ? 'YA' : 'TIDAK'];
        }
        $filename = sprintf('Faktur_Pajak_Masukan_%04d_%02d', $tahun, $masa);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Pajak Masukan');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($data, null, 'A2');
            $sh->getStyle('A1:I1')->getFont()->setBold(true);
            foreach (range('A', 'I') as $col) {
                $sh->getColumnDimension($col)->setAutoSize(true);
            }
            $wr = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($ss);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment;filename="' . $filename . '.xlsx"');
            $wr->save('php://output');
            exit;
        }
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment;filename="' . $filename . '.csv"');
        $out = fopen('php://output', 'w');
        fputcsv($out, $headers);
        foreach ($data as $d) {
            fputcsv($out, $d);
        }
        fclose($out);
        exit;
    }
}
