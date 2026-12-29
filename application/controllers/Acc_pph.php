<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pph
 * Bukti Potong PPh (21 Salary, 22 Impor/Bendaharawan, 23 Jasa/Ekspedisi, 4(2) Final)
 * + Generator .XML e-Bupot Unifikasi (`BpuBulk`) & e-Bupot PPh 21 (`Bp21Bulk`) Coretax DJP.
 */
class Acc_pph extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_tax', 'md_acc_tax');
        $this->load->library('Coretax_xml_generator', null, 'coretax_xml');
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
            show_error('Gagal inisialisasi Bukti Potong PPh: ' . htmlspecialchars($this->md_acc_tax->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_pph';
        $page_data['page_title']    = 'Bukti Potong PPh & e-Bupot Coretax';
        $page_data['page_desc']     = 'Rekapitulasi PPh 21 (Salary), PPh 22 (PIB/Bendaharawan), PPh 23 (Ekspedisi/Jasa), PPh 4(2) & Export XML e-Bupot Coretax';
        $page_data['default_masa']  = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->get_post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $jenis = trim((string) $this->input->get_post('jenis_pph', true));
        $rows  = $this->md_acc_tax->getPphList($masa, $tahun, $jenis);

        $stats = ['pph21' => 0.0, 'pph22' => 0.0, 'pph23' => 0.0, 'pph42' => 0.0];
        foreach ($rows as $r) {
            $k = strtolower($r->jenis_pph);
            if (isset($stats[$k])) {
                $stats[$k] = round($stats[$k] + (float) $r->pph_idr, 2);
            }
        }
        ajaxReturnDie('success', 'OK', ['rows' => $rows, 'stats' => $stats]);
    }

    public function ajax_sync()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_tax->syncPphTransactions($masa, $tahun, (int) sessPenggunaId());
        addlog('Sync PPh Transaksi', "Sync {$res['inserted']} PPh masa {$masa}/{$tahun}");
        ajaxReturnDie('success', $res['inserted'] . ' transaksi PPh (Salary, PIB, AP & AR) berhasil ditarik.', $res);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $id    = (int) $this->input->post('id', true);
        $tgl   = trim((string) $this->input->post('tgl_potong', true)) ?: date('Y-m-d');
        $jenis = strtoupper(trim((string) $this->input->post('jenis_pph', true)));
        $dpp   = (float) str_replace(',', '', (string) $this->input->post('dpp_bruto_idr', true));
        $rate  = (float) $this->input->post('tarif_persen', true);
        $pph   = (float) str_replace(',', '', (string) $this->input->post('pph_idr', true));
        if ($pph <= 0 && $dpp > 0 && $rate > 0) {
            $pph = round($dpp * ($rate / 100), 2);
        }
        $now     = date('Y-m-d H:i:s');
        $payload = [
            'jenis_pph'        => in_array($jenis, ['PPH21', 'PPH22', 'PPH23', 'PPH42', 'PPH26'], true) ? $jenis : 'PPH23',
            'arah'             => trim((string) $this->input->post('arah', true)) ?: 'POTONG_SENDIRI',
            'masa_pajak'       => (int) date('n', strtotime($tgl)),
            'tahun_pajak'      => (int) date('Y', strtotime($tgl)),
            'tgl_potong'       => $tgl,
            'no_bukti_potong'  => trim((string) $this->input->post('no_bukti_potong', true)) ?: null,
            'no_dokumen_ref'   => trim((string) $this->input->post('no_dokumen_ref', true)) ?: null,
            'kode_objek_pajak' => trim((string) $this->input->post('kode_objek_pajak', true)) ?: ($jenis === 'PPH26' ? '27-100-04' : '24-104-01'),
            'nama_objek_pajak' => trim((string) $this->input->post('nama_objek_pajak', true)) ?: null,
            'npwp_lawan'       => trim((string) $this->input->post('npwp_lawan', true)) ?: null,
            'nama_lawan'       => trim((string) $this->input->post('nama_lawan', true)) ?: 'Lawan Transaksi',
            'status_ptkp'      => trim((string) $this->input->post('status_ptkp', true)) ?: null,
            'country_code'     => strtoupper(trim((string) $this->input->post('country_code', true))) ?: null,
            'dgt_number'       => trim((string) $this->input->post('dgt_number', true)) ?: null,
            'dpp_bruto_idr'    => $dpp,
            'tarif_persen'     => $rate,
            'pph_idr'          => $pph,
            'catatan'          => trim((string) $this->input->post('catatan', true)) ?: null,
            'updated_at'       => $now,
        ];

        if ($id > 0) {
            $old = $this->db->where('id', $id)->get('acc_pph_transaksi')->row();
            if (!$old) {
                ajaxReturnDie('error', 'Bukti potong PPh tidak ditemukan.');
            }
            if ($old->status_lapor === 'REPORTED') {
                ajaxReturnDie('error', 'Bukti potong PPh berstatus REPORTED sudah dilaporkan ke DJP dan terkunci dari edit.');
            }
            $this->db->where('id', $id)->update('acc_pph_transaksi', $payload);
            addlog('Update Bukti Potong PPh', 'Update PPh #' . $id . ' (' . $payload['kode_objek_pajak'] . ')');
            ajaxReturnDie('success', 'Bukti potong PPh berhasil diperbarui.', true);
        }

        $maxManual = $this->db->select_max('sumber_id')->where('sumber_modul', 'MANUAL')->get('acc_pph_transaksi')->row();
        $payload['sumber_modul'] = 'MANUAL';
        $payload['sumber_id']    = max(time(), (int) ($maxManual->sumber_id ?? 0) + 1);
        $payload['status_lapor'] = 'DRAFT';
        $payload['created_by']   = (int) sessPenggunaId();
        $payload['created_at']   = $now;
        $this->db->insert('acc_pph_transaksi', $payload);
        addlog('Tambah Bukti Potong PPh', $payload['jenis_pph'] . ' - ' . $payload['nama_lawan']);
        ajaxReturnDie('success', 'Bukti potong PPh berhasil ditambahkan.', true);
    }

    public function ajax_mark_lapor($id = 0)
    {
        $this->_requireAjaxAccess();
        if (isAccountingReadOnly()) {
            ajaxReturnDie('error', 'Role AUDITOR hanya memiliki akses baca (read-only).');
        }
        $noBp = trim((string) $this->input->post('no_bukti_potong', true));
        $this->db->where('id', (int) $id)->update('acc_pph_transaksi', [
            'no_bukti_potong' => $noBp ?: null,
            'status_lapor'    => 'REPORTED',
            'updated_at'      => date('Y-m-d H:i:s'),
        ]);
        ajaxReturnDie('success', 'Status bukti potong ditandai REPORTED.', true);
    }

    public function export_bpu_xml()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $rows  = $this->db->where('masa_pajak', $masa)->where('tahun_pajak', $tahun)
            ->where('arah', 'POTONG_SENDIRI')->where_in('jenis_pph', ['PPH23', 'PPH42', 'PPH22'])
            ->where('status_lapor !=', 'CANCELLED')
            ->get('acc_pph_transaksi')->result_array();

        $peng   = $this->md_acc_core->getPengaturan();
        $seller = ['npwp_16' => $peng->npwp_16 ?? '', 'nitku_22' => $peng->nitku_22 ?? ''];
        $val    = Coretax_xml_generator::validateBupotForCoretax($seller, $rows, 'BPU');
        if (!$val['valid']) {
            show_error('Validasi e-Bupot Unifikasi Gagal:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $val['errors'])), 400);
            return;
        }
        $xml = Coretax_xml_generator::buildBpuBulkXml($seller, $rows);

        if (!empty($rows)) {
            $ids = array_column($rows, 'id');
            $this->db->where_in('id', $ids)->where('status_lapor', 'DRAFT')->update('acc_pph_transaksi', ['status_lapor' => 'EXPORTED', 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $fname = sprintf('Coretax_eBupot_Unifikasi_%04d_%02d.xml', $tahun, $masa);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo $xml;
        exit;
    }

    public function export_bp21_xml()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $rows  = $this->db->where('masa_pajak', $masa)->where('tahun_pajak', $tahun)
            ->where('jenis_pph', 'PPH21')->where('status_lapor !=', 'CANCELLED')
            ->get('acc_pph_transaksi')->result_array();

        $peng   = $this->md_acc_core->getPengaturan();
        $seller = ['npwp_16' => $peng->npwp_16 ?? '', 'nitku_22' => $peng->nitku_22 ?? ''];
        $val    = Coretax_xml_generator::validateBupotForCoretax($seller, $rows, 'BP21');
        if (!$val['valid']) {
            show_error('Validasi e-Bupot PPh 21 Gagal:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $val['errors'])), 400);
            return;
        }
        $xml = Coretax_xml_generator::buildBp21BulkXml($seller, $rows);

        if (!empty($rows)) {
            $ids = array_column($rows, 'id');
            $this->db->where_in('id', $ids)->where('status_lapor', 'DRAFT')->update('acc_pph_transaksi', ['status_lapor' => 'EXPORTED', 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $fname = sprintf('Coretax_eBupot_PPh21_%04d_%02d.xml', $tahun, $masa);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo $xml;
        exit;
    }

    public function export_bpnr_xml()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $rows  = $this->db->where('masa_pajak', $masa)->where('tahun_pajak', $tahun)
            ->where('jenis_pph', 'PPH26')->where('status_lapor !=', 'CANCELLED')
            ->get('acc_pph_transaksi')->result_array();

        $peng   = $this->md_acc_core->getPengaturan();
        $seller = ['npwp_16' => $peng->npwp_16 ?? '', 'nitku_22' => $peng->nitku_22 ?? ''];
        $val    = Coretax_xml_generator::validateBupotForCoretax($seller, $rows, 'BPNR');
        if (!$val['valid']) {
            show_error('Validasi e-Bupot PPh 26 (WPLN) Gagal:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $val['errors'])), 400);
            return;
        }
        $xml = Coretax_xml_generator::buildBpNrBulkXml($seller, $rows);

        if (!empty($rows)) {
            $ids = array_column($rows, 'id');
            $this->db->where_in('id', $ids)->where('status_lapor', 'DRAFT')->update('acc_pph_transaksi', ['status_lapor' => 'EXPORTED', 'updated_at' => date('Y-m-d H:i:s')]);
        }
        $fname = sprintf('Coretax_eBupot_PPh26_BpNr_%04d_%02d.xml', $tahun, $masa);
        header('Content-Type: application/xml; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fname . '"');
        echo $xml;
        exit;
    }

    public function export_excel()
    {
        $this->_requirePageAccess();
        $masa  = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->get('tahun', true) ?: date('Y'));
        $rows  = $this->md_acc_tax->getPphList($masa, $tahun);

        $headers = ['Tgl Potong', 'Jenis PPh', 'Arah', 'Kode Objek', 'No. Dokumen Ref', 'No. Bukti Potong', 'Lawan Transaksi', 'NPWP', 'Bruto / DPP (IDR)', 'Tarif %', 'PPh (IDR)', 'Status'];
        $data    = [];
        foreach ($rows as $r) {
            $data[] = [$r->tgl_potong, $r->jenis_pph, $r->arah, $r->kode_objek_pajak, $r->no_dokumen_ref, $r->no_bukti_potong ?: '-', $r->nama_lawan, $r->npwp_lawan ?: '-', $r->dpp_bruto_idr, $r->tarif_persen, $r->pph_idr, $r->status_lapor];
        }
        $filename = sprintf('Rekap_PPh_%04d_%02d', $tahun, $masa);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Rekap PPh');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($data, null, 'A2');
            $sh->getStyle('A1:L1')->getFont()->setBold(true);
            foreach (range('A', 'L') as $col) {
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
