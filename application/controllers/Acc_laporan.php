<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Acc_laporan
 * Katalog Laporan Keuangan Lengkap (Accurate Online Style):
 * Laba Rugi, Laba Rugi 12 Bulan, Neraca (Balance Check), Arus Kas, Perubahan Ekuitas,
 * Analisa Laba Kotor (Produk/Customer/Marketing), Cetak A4/PDF, Export Excel & Tutup Buku Tahunan.
 */
class Acc_laporan extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('Md_acc_core', 'md_acc_core');
        $this->load->model('Md_acc_reports', 'md_acc_reports');
        $this->load->model('Md_acc_closing', 'md_acc_closing');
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
        $page_data['switch']         = 'accounting';
        $page_data['page_name']      = 'acc_core/v_laporan';
        $page_data['page_title']     = 'Daftar Laporan Keuangan';
        $page_data['page_desc']      = 'Laba Rugi, Neraca, Arus Kas, Perubahan Ekuitas, Analisa Laba Kotor & Tutup Buku Tahunan';
        $page_data['default_dari']   = date('Y-01-01');
        $page_data['default_sampai'] = date('Y-m-d');
        $page_data['default_tahun']  = (int) date('Y');
        $page_data['divisi_list']    = $this->md_acc_closing->getDivisiList(true);

        $this->load->view('index', $page_data);
    }

    public function ajax_laba_rugi()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        $compare  = strtoupper(trim((string) $this->input->get_post('compare', true))) ?: 'NONE';
        $data     = ($compare !== 'NONE')
            ? $this->md_acc_reports->getLabaRugiComparative($dari, $sampai, $compare, $idDivisi)
            : $this->md_acc_reports->getLabaRugi($dari, $sampai, $idDivisi);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_save_divisi()
    {
        $this->_requireAjaxAccess();
        $res = $this->md_acc_closing->saveDivisi([
            'kode_divisi' => trim((string) $this->input->post('kode_divisi', true)),
            'nama_divisi' => trim((string) $this->input->post('nama_divisi', true)),
            'keterangan'  => trim((string) $this->input->post('keterangan', true)),
        ]);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        ajaxReturnDie('success', 'Divisi berhasil ditambahkan.', $this->md_acc_closing->getDivisiList(true));
    }

    public function ajax_laba_rugi_bulanan()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getLabaRugiBulanan($tahun));
    }

    public function ajax_neraca()
    {
        $this->_requireAjaxAccess();
        $asOf    = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        $compare = strtoupper(trim((string) $this->input->get_post('compare', true))) ?: 'NONE';
        $data    = ($compare !== 'NONE')
            ? $this->md_acc_reports->getNeracaComparative($asOf, $compare)
            : $this->md_acc_reports->getNeraca($asOf);
        ajaxReturnDie('success', 'OK', $data);
    }

    public function ajax_rasio_keuangan()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getFinancialRatios($dari, $sampai, $idDivisi));
    }

    public function ajax_health_check()
    {
        $this->_requireAjaxAccess();
        $asOf = trim((string) $this->input->get_post('as_of', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getPreClosingHealthCheck($asOf));
    }

    public function ajax_real_omset_ppn_cost()
    {
        $this->_requireAjaxAccess();
        $dari     = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai   = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $idDivisi = (int) $this->input->get_post('id_divisi', true);
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getRealOmsetPpnCost($dari, $sampai, $idDivisi));
    }

    public function ajax_update_coa_pajak()
    {
        $this->_requireAjaxAccess();
        $idCoa = (int) $this->input->post('id_coa', true);
        $klas  = strtoupper(trim((string) $this->input->post('klasifikasi_pajak', true)));
        if ($idCoa <= 0 || !in_array($klas, ['DIAKUI_PPN', 'DIAKUI_PAJAK', 'TIDAK_DIAKUI_PAJAK'], true)) {
            ajaxReturnDie('error', 'Parameter akun atau klasifikasi pajak tidak valid.');
        }
        $coa = $this->md_acc_core->getCoaById($idCoa);
        if (!$coa) {
            ajaxReturnDie('error', 'Akun COA tidak ditemukan.');
        }
        $this->md_acc_core->saveCoa(['klasifikasi_pajak' => $klas], $idCoa);
        addlog('Klasifikasi Pajak COA', "Ubah {$coa->kode_akun} ({$coa->nama_akun}) -> {$klas}");
        ajaxReturnDie('success', 'Klasifikasi pajak akun diperbarui.');
    }

    public function ajax_arus_kas()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getArusKas($dari, $sampai));
    }

    public function ajax_ekuitas()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->get_post('tahun', true) ?: date('Y'));
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getPerubahanEkuitas($tahun));
    }

    public function ajax_laba_kotor()
    {
        $this->_requireAjaxAccess();
        $dari   = trim((string) $this->input->get_post('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get_post('tgl_sampai', true)) ?: date('Y-m-d');
        $grp    = trim((string) $this->input->get_post('group_by', true)) ?: 'PRODUK';
        ajaxReturnDie('success', 'OK', $this->md_acc_reports->getLabaKotorAnalisa($dari, $sampai, $grp));
    }

    public function ajax_tutup_buku_tahunan()
    {
        $this->_requireAjaxAccess();
        $tahun = (int) ($this->input->post('tahun', true) ?: date('Y'));
        $res   = $this->md_acc_closing->postYearEndClosing($tahun, (int) sessPenggunaId(), $this->acc_engine);
        if (!$res['ok']) {
            ajaxReturnDie('error', $res['error']);
        }
        addlog('Tutup Buku Tahunan', "Year-End Closing Tahun {$tahun} -> {$res['no_jurnal']}");
        ajaxReturnDie('success', "Tutup Buku Tahunan {$tahun} berhasil diposting ({$res['no_jurnal']}).", $res);
    }

    public function print_report()
    {
        $this->_requirePageAccess();
        $type   = strtolower(trim((string) $this->input->get('type', true))) ?: 'laba_rugi';
        $dari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-d');
        $tahun  = (int) ($this->input->get('tahun', true) ?: date('Y'));

        $data = [
            'type'       => $type,
            'pengaturan' => $this->md_acc_core->getPengaturan(),
            'tgl_dari'   => $dari,
            'tgl_sampai' => $sampai,
            'tahun'      => $tahun,
        ];

        if ($type === 'neraca') {
            $data['report'] = $this->md_acc_reports->getNeraca($sampai);
        } elseif ($type === 'arus_kas') {
            $data['report'] = $this->md_acc_reports->getArusKas($dari, $sampai);
        } elseif ($type === 'ekuitas') {
            $data['report'] = $this->md_acc_reports->getPerubahanEkuitas($tahun);
        } else {
            $data['type']   = 'laba_rugi';
            $idDivisi       = (int) $this->input->get('id_divisi', true);
            $data['report'] = $this->md_acc_reports->getLabaRugi($dari, $sampai, $idDivisi);
        }

        $this->load->view('pages/acc_core/v_print_laporan', $data);
    }

    public function export_excel()
    {
        $this->_requirePageAccess();
        $type   = strtolower(trim((string) $this->input->get('type', true))) ?: 'laba_rugi';
        $dari   = trim((string) $this->input->get('tgl_dari', true)) ?: date('Y-01-01');
        $sampai = trim((string) $this->input->get('tgl_sampai', true)) ?: date('Y-m-d');
        $tahun  = (int) ($this->input->get('tahun', true) ?: date('Y'));

        $rows = [];
        if ($type === 'neraca') {
            $r = $this->md_acc_reports->getNeraca($sampai);
            $rows[] = ['NERACA (BALANCE SHEET) PER ' . $sampai, '', ''];
            $rows[] = ['Kode Akun', 'Nama Akun', 'Saldo (IDR)'];
            foreach (['aset_lancar' => 'ASET LANCAR', 'aset_tidak_lancar' => 'ASET TIDAK LANCAR', 'liabilitas_pendek' => 'LIABILITAS JANGKA PENDEK', 'liabilitas_panjang' => 'LIABILITAS JANGKA PANJANG', 'ekuitas' => 'EKUITAS'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'TOTAL ASET', $r['total_aset']];
            $rows[] = ['', 'TOTAL LIABILITAS + EKUITAS', $r['total_liabilitas_ekuitas']];
        } elseif ($type === 'arus_kas') {
            $r = $this->md_acc_reports->getArusKas($dari, $sampai);
            $rows[] = ["LAPORAN ARUS KAS ({$dari} s/d {$sampai})", ''];
            $rows[] = ['Aktivitas', 'Kas Masuk / (Keluar)'];
            foreach (['operasi' => 'Aktivitas Operasi', 'investasi' => 'Aktivitas Investasi', 'pendanaan' => 'Aktivitas Pendanaan'] as $k => $lbl) {
                $rows[] = [$lbl, ''];
                foreach ($r['sections'][$k] as $it) {
                    $rows[] = [$it['label'], $it['nilai']];
                }
            }
            $rows[] = ['Saldo Kas Awal', $r['opening_cash']];
            $rows[] = ['Kenaikan / (Penurunan) Kas', $r['net_change']];
            $rows[] = ['Saldo Kas Akhir', $r['closing_cash']];
        } elseif ($type === 'real_ppn_cost') {
            $idDivisi = (int) $this->input->get('id_divisi', true);
            $r = $this->md_acc_reports->getRealOmsetPpnCost($dari, $sampai, $idDivisi);
            $rows[] = ["LAPORAN REAL OMSET, REAL PPN & COST FISKAL ({$dari} s/d {$sampai})", '', ''];
            $rows[] = ['Kategori / Kode Akun', 'Uraian', 'Nilai (IDR)'];
            $rows[] = ['A. REAL OMSET & PPN', '', ''];
            $rows[] = ['', 'Omset Kena PPN (DPP Invoice)', $r['omset']['omset_ppn_idr']];
            $rows[] = ['', 'Omset Non-PPN (Invoice)', $r['omset']['omset_non_ppn_idr']];
            $rows[] = ['', 'TOTAL REAL OMSET (GL / Komersial)', $r['omset']['real_omset_idr']];
            $rows[] = ['', 'Real PPN Keluaran', $r['ppn']['ppn_keluaran_idr']];
            $rows[] = ['', 'Real PPN Masukan', $r['ppn']['ppn_masukan_idr']];
            $rows[] = ['', 'PPN Net (' . $r['ppn']['status_ppn'] . ')', $r['ppn']['ppn_net_idr']];
            $rows[] = ['B. PEMBELIAN (PPN vs NON-PPN)', '', ''];
            $rows[] = ['', 'Pembelian Diakui PPN (DPP)', $r['pembelian']['beli_ppn_idr']];
            $rows[] = ['', 'Pembelian Non-PPN', $r['pembelian']['beli_non_ppn_idr']];
            foreach (['DIAKUI_PPN' => 'C1. COST REAL DIAKUI PPN', 'DIAKUI_PAJAK' => 'C2. COST DIAKUI PAJAK (NON-PPN / DEDUCTIBLE)', 'TIDAK_DIAKUI_PAJAK' => 'C3. COST TIDAK DIAKUI PAJAK (KOREKSI FISKAL)'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['cost']['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'TOTAL COST FISKAL (DIAKUI PAJAK)', $r['cost']['total_cost_fiskal_idr']];
            $rows[] = ['', 'TOTAL COST TIDAK DIAKUI PAJAK', $r['cost']['tidak_diakui_pajak_idr']];
            $rows[] = ['', 'TOTAL REAL COST (KOMERSIAL)', $r['cost']['total_real_cost_idr']];
            $rows[] = ['D. REKONSILIASI LABA', '', ''];
            $rows[] = ['', 'Laba Komersial (Real)', $r['rekonsiliasi']['laba_komersial_idr']];
            $rows[] = ['', 'Koreksi Fiskal Positif', $r['rekonsiliasi']['koreksi_fiskal_positif_idr']];
            $rows[] = ['', 'Laba Fiskal (Dasar PPh Badan)', $r['rekonsiliasi']['laba_fiskal_idr']];
        } else {
            $idDivisi = (int) $this->input->get('id_divisi', true);
            $r = $this->md_acc_reports->getLabaRugi($dari, $sampai, $idDivisi);
            $rows[] = ["LAPORAN LABA RUGI ({$dari} s/d {$sampai})", '', ''];
            $rows[] = ['Kode Akun', 'Nama Akun', 'Nilai (IDR)'];
            foreach (['pendapatan' => 'PENDAPATAN', 'hpp' => 'HPP', 'beban_operasional' => 'BEBAN OPERASIONAL', 'pendapatan_lain' => 'PENDAPATAN LAIN', 'beban_lain' => 'BEBAN LAIN'] as $k => $lbl) {
                $rows[] = [$lbl, '', ''];
                foreach ($r['sections'][$k] as $it) {
                    $rows[] = [$it['kode_akun'], $it['nama_akun'], $it['nilai']];
                }
            }
            $rows[] = ['', 'LABA KOTOR', $r['laba_kotor']];
            $rows[] = ['', 'LABA OPERASIONAL', $r['laba_operasional']];
            $rows[] = ['', 'LABA BERSIH', $r['laba_bersih']];
        }

        $filename = 'Laporan_' . ucfirst($type) . '_' . date('Ymd');
        if (class_exists('\PhpOffice\PhpSpreadsheet\Spreadsheet')) {
            $ss = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
            $sh = $ss->getActiveSheet();
            $sh->fromArray($rows, null, 'A1');
            $sh->getStyle('A1:C2')->getFont()->setBold(true);
            foreach (['A', 'B', 'C'] as $col) {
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
        foreach ($rows as $r) {
            fputcsv($out, $r);
        }
        fclose($out);
        exit;
    }
}
