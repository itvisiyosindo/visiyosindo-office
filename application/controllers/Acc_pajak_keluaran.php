<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_pajak_keluaran
 * Faktur Pajak Keluaran sinkron dengan `invoice` & `customer`
 * Dilengkapi Validasi & Generator .XML Coretax DJP (`TaxInvoiceBulk`).
 */
class Acc_pajak_keluaran extends CI_Controller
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
            show_error('Gagal inisialisasi tabel Pajak Keluaran: ' . htmlspecialchars($this->md_acc_tax->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return;
        }

        $page_data['switch']        = 'accounting';
        $page_data['page_name']     = 'acc_core/v_pajak_keluaran';
        $page_data['page_title']    = 'Faktur Pajak Keluaran & XML Coretax';
        $page_data['page_desc']     = 'Sinkronisasi Invoice Penjualan (01-08), Validasi NPWP/NITKU Pembeli & Export .XML TaxInvoiceBulk Coretax DJP';
        $page_data['pengaturan']    = $this->md_acc_core->getPengaturan();
        $page_data['default_masa']  = (int) date('n');
        $page_data['default_tahun'] = (int) date('Y');

        $this->load->view('index', $page_data);
    }

    public function ajax_list()
    {
        $this->_requireAjaxAccess();
        $masa    = (int) ($this->input->get_post('masa', true) ?: date('n'));
        $tahun   = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        $kode    = trim((string) $this->input->get_post('kode_trx', true));
        $status  = trim((string) $this->input->get_post('status', true));
        $rows    = $this->md_acc_tax->getFakturList('KELUARAN', $masa, $tahun, $kode, $status);

        $stats = ['cnt' => 0, 'dpp' => 0.0, 'ppn_sendiri' => 0.0, 'ppn_pemungut' => 0.0];
        foreach ($rows as $r) {
            if ($r->status_coretax === 'CANCELLED') {
                continue;
            }
            $stats['cnt']++;
            $stats['dpp'] = round($stats['dpp'] + (float) $r->dpp_idr, 2);
            if (in_array($r->kode_trx, ['02', '03'], true) || (int) $r->is_dipungut_pemungut === 1) {
                $stats['ppn_pemungut'] = round($stats['ppn_pemungut'] + (float) $r->ppn_idr, 2);
            } elseif (!in_array($r->kode_trx, ['07', '08'], true)) {
                $stats['ppn_sendiri'] = round($stats['ppn_sendiri'] + (float) $r->ppn_idr, 2);
            }
        }
        ajaxReturnDie('success', 'OK', ['rows' => $rows, 'stats' => $stats]);
    }

    public function ajax_sync()
    {
        $this->_requireAjaxAccess();
        $masa  = (int) ($this->input->post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_tax->syncFakturKeluaranFromInvoices($masa, $tahun, (int) sessPenggunaId());
        addlog('Sync Pajak Keluaran', "Sync {$res['inserted']} faktur masa {$masa}/{$tahun}");
        ajaxReturnDie('success', $res['inserted'] . ' Invoice Posted baru berhasil ditarik ke Faktur Pajak Keluaran.', $res);
    }

    public function ajax_detail($id = 0)
    {
        $this->_requireAjaxAccess();
        $row = $this->md_acc_tax->getFakturWithItems((int) $id);
        if (!$row) {
            ajaxReturnDie('error', 'Faktur pajak tidak ditemukan.');
        }
        ajaxReturnDie('success', 'OK', $row);
    }

    public function ajax_save()
    {
        $this->_requireAjaxAccess();
        $id       = (int) $this->input->post('id', true);
        $kodeTrx  = str_pad(trim((string) $this->input->post('kode_trx', true)), 2, '0', STR_PAD_LEFT);
        $opsi     = trim((string) $this->input->post('opsi_faktur', true)) ?: 'Normal';
        $noFp     = trim((string) $this->input->post('no_faktur_pajak', true)) ?: null;
        $jenisId  = trim((string) $this->input->post('lawan_jenis_id', true)) ?: 'TIN';
        $npwp     = trim((string) $this->input->post('lawan_npwp', true)) ?: null;
        $nitku    = trim((string) $this->input->post('lawan_nitku', true)) ?: null;
        $noDok    = trim((string) $this->input->post('lawan_no_dokumen', true)) ?: null;
        $alamat   = trim((string) $this->input->post('lawan_alamat', true)) ?: '-';
        $email    = trim((string) $this->input->post('lawan_email', true)) ?: null;
        $addInfo  = trim((string) $this->input->post('add_info', true)) ?: null;
        $facStamp = trim((string) $this->input->post('facility_stamp', true)) ?: null;
        $status   = trim((string) $this->input->post('status_coretax', true)) ?: 'DRAFT';

        $old = $this->db->where('id', $id)->get('acc_faktur_pajak')->row();
        if (!$old) {
            ajaxReturnDie('error', 'Data faktur pajak tidak ditemukan.');
        }

        $upd = [
            'kode_trx'             => $kodeTrx,
            'opsi_faktur'          => $opsi,
            'no_faktur_pajak'      => $noFp,
            'lawan_jenis_id'       => $jenisId,
            'lawan_npwp'           => $npwp,
            'lawan_nitku'          => $nitku,
            'lawan_no_dokumen'     => $noDok,
            'lawan_alamat'         => $alamat,
            'lawan_email'          => $email,
            'add_info'             => $addInfo,
            'facility_stamp'       => $facStamp,
            'is_dipungut_pemungut' => in_array($kodeTrx, ['02', '03'], true) ? 1 : 0,
            'status_coretax'       => $status,
            'updated_at'           => date('Y-m-d H:i:s'),
        ];
        $this->db->where('id', $id)->update('acc_faktur_pajak', $upd);

        // Sync back NPWP/NITKU/Email to customer master if linked to INVOICE
        if ($old->sumber_modul === 'INVOICE' && !empty($old->sumber_id)) {
            $inv = $this->db->select('id_customer')->where('id_invoice', (int) $old->sumber_id)->get('invoice')->row();
            if ($inv && !empty($inv->id_customer)) {
                $this->db->where('id_customer', (int) $inv->id_customer)->update('customer', [
                    'npwp_16'        => $jenisId === 'TIN' ? $npwp : null,
                    'nik'            => $jenisId !== 'TIN' ? ($noDok ?: $npwp) : null,
                    'nitku_22'       => $nitku,
                    'jenis_id_pajak' => $jenisId,
                    'alamat_pajak'   => $alamat,
                    'email_pajak'    => $email,
                ]);
            }
        }

        addlog('Update Faktur Pajak Keluaran', 'Memperbarui FP #' . $id);
        ajaxReturnDie('success', 'Data Faktur Pajak Keluaran & Identitas Coretax Pembeli berhasil diperbarui.', true);
    }

    public function ajax_validate_xml()
    {
        $this->_requireAjaxAccess();
        $ids   = array_filter(array_map('intval', (array) $this->input->post('ids')));
        $masa  = (int) ($this->input->post('masa', true) ?: date('n'));
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));

        $peng     = $this->md_acc_core->getPengaturan();
        $seller   = ['npwp_16' => $peng->npwp_16 ?? '', 'nitku_22' => $peng->nitku_22 ?? ''];
        $invoices = $this->md_acc_tax->getInvoicesForCoretaxExport($ids, $masa, $tahun);
        $val      = Coretax_xml_generator::validateTaxInvoicesForCoretax($seller, $invoices);

        ajaxReturnDie($val['valid'] ? 'success' : 'error', $val['valid'] ? ('Siap export ' . count($invoices) . ' Faktur Pajak ke Coretax DJP!') : implode(' | ', $val['errors']), $val);
    }

    public function export_coretax_xml()
    {
        $this->_requirePageAccess();
        $idsRaw = trim((string) $this->input->get('ids', true));
        $ids    = $idsRaw !== '' ? array_filter(array_map('intval', explode(',', $idsRaw))) : [];
        $masa   = (int) ($this->input->get('masa', true) ?: date('n'));
        $tahun  = (int) ($this->input->get('tahun', true) ?: date('Y'));

        $peng     = $this->md_acc_core->getPengaturan();
        $seller   = ['npwp_16' => $peng->npwp_16 ?? '', 'nitku_22' => $peng->nitku_22 ?? ''];
        $invoices = $this->md_acc_tax->getInvoicesForCoretaxExport($ids, $masa, $tahun);
        $val      = Coretax_xml_generator::validateTaxInvoicesForCoretax($seller, $invoices);

        if (!$val['valid']) {
            show_error('Validasi Coretax Gagal:<br>- ' . implode('<br>- ', array_map('htmlspecialchars', $val['errors'])), 400);
            return;
        }

        $xml = Coretax_xml_generator::buildTaxInvoiceBulkXml($seller, $invoices);
        $exportedIds = array_column($invoices, 'id');
        $this->md_acc_tax->markExported($exportedIds);
        addlog('Export XML Coretax PPN', 'Export ' . count($invoices) . ' Faktur Pajak Keluaran (.XML)');

        $fname = sprintf('Coretax_TaxInvoiceBulk_%04d_%02d.xml', $tahun, $masa);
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
        $rows  = $this->md_acc_tax->getFakturList('KELUARAN', $masa, $tahun);

        $headers = ['Tgl Faktur', 'Kode Trx', 'No. Invoice', 'No. Faktur Pajak', 'Pembeli', 'NPWP / NIK', 'DPP (IDR)', 'DPP Nilai Lain', 'PPN (IDR)', 'Status Coretax'];
        $data    = [];
        foreach ($rows as $r) {
            $data[] = [$r->tgl_faktur, $r->kode_trx, $r->no_dokumen_sumber, $r->no_faktur_pajak ?: '-', $r->lawan_nama, $r->lawan_npwp ?: '-', $r->dpp_idr, $r->dpp_nilai_lain_idr, $r->ppn_idr, $r->status_coretax];
        }
        $filename = sprintf('Faktur_Pajak_Keluaran_%04d_%02d', $tahun, $masa);
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->setTitle('Pajak Keluaran');
            $sh->fromArray($headers, null, 'A1');
            $sh->fromArray($data, null, 'A2');
            $sh->getStyle('A1:J1')->getFont()->setBold(true);
            foreach (range('A', 'J') as $col) {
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
