<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * @property CI_Input $input
 * @property CI_Session $session
 * @property CI_Upload $upload
 * @property Md_pengajuan_demo $md_pengajuan_demo
 */
class Pengajuan_demo extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_pengajuan_demo');
        $this->load->model('md_notifikasi');
        $this->load->helper(['tanggal_helper', 'encrypt_helper']);
    }

    // Daftar akun resmi pihak Warehouse: Febrimon (7), Sulistyo Harmoko (68), Sinta Kartika (743), Fitri Andriani (769)
    // Administrator (1) & General Affair (58) juga diizinkan melakukan approval & pengujian
    private $warehouse_ids = [7, 68, 743, 769, 58];
    private $approval_ids  = [1, 33, 58];

    private function _canWarehouseAction()
    {
        $uid = (int) sessPenggunaId();
        return isAdmin() || $uid === 1 || $uid === 58 || in_array($uid, $this->warehouse_ids, true);
    }

    private function _getTtdUrl($userId)
    {
        $uid = (int) $userId;
        if ($uid <= 0) {
            return '';
        }
        return base_url('uploads/file_karyawan/ttd/ttd_' . $uid . '.png');
    }

    private function _notifyUsers($userIds, $pesan, $refId, $fromId = 0)
    {
        $fromId = $fromId > 0 ? (int) $fromId : (int) sessPenggunaId();
        $link   = 'pengajuan_demo/detail/' . (int) $refId;
        $sent   = [];
        foreach ((array) $userIds as $uid) {
            $uid = (int) $uid;
            if ($uid <= 0 || isset($sent[$uid])) {
                continue;
            }
            $sent[$uid] = true;
            try {
                if (method_exists($this->md_notifikasi, 'pushInboxNotif')) {
                    $this->md_notifikasi->pushInboxNotif($uid, $pesan, $link, $fromId, (int) $refId, 0);
                }
            } catch (\Throwable $e) {
                // Jangan gagalkan transaksi utama jika notifikasi bermasalah
            }
        }
    }

    private function id_navbar()
    {
        return 'marketing';
    }

    public function index()
    {
        grantAccessFor('all');

        $status = $this->input->get('status');
        $filter = [];
        if (!empty($status)) {
            $filter['status'] = $status;
        }

        $allList = $this->md_pengajuan_demo->getAll([]);
        $statusCounts = [
            'total'               => count($allList),
            'menunggu_approval'   => 0,
            'aktif'               => 0,
            'selesai'             => 0,
            'ditolak'             => 0,
        ];
        foreach ($allList as $ar) {
            $st = (string)($ar->status ?? '');
            if ($st === 'menunggu_approval') {
                $statusCounts['menunggu_approval']++;
            } elseif (in_array($st, ['persiapan_warehouse', 'siap_serah_terima', 'sedang_demo', 'proses_pengembalian'], true)) {
                $statusCounts['aktif']++;
            } elseif ($st === 'selesai') {
                $statusCounts['selesai']++;
            } elseif ($st === 'ditolak') {
                $statusCounts['ditolak']++;
            }
        }

        $page_data['switch']        = $this->id_navbar();
        $page_data['page_name']     = 'pengajuan_demo/v_index';
        $page_data['page_title']    = 'Pengajuan Presentasi / Demo Unit';
        $page_data['page_desc']     = 'Workflow Pengajuan Demo, Approval, Serah Terima Warehouse & Persetujuan Risiko';
        $page_data['list']          = !empty($filter) ? $this->md_pengajuan_demo->getAll($filter) : $allList;
        $page_data['status_counts'] = $statusCounts;
        $page_data['filter_status'] = $status;
        $this->load->view('index', $page_data);
    }

    public function warehouse()
    {
        grantAccessFor('all');

        $list = $this->md_pengajuan_demo->getAll(['butuh_unit' => 'Ya']);
        foreach ($list as $item) {
            $item->units = $this->md_pengajuan_demo->getUnits($item->id_pengajuan_demo);
        }
        $page_data['switch']     = 'inventory';
        $page_data['page_name']  = 'pengajuan_demo/v_warehouse';
        $page_data['page_title'] = 'Antrian Unit Demo (Warehouse)';
        $page_data['page_desc']  = 'Persiapan, Serah Terima, dan Pengembalian Unit Demo Marketing';
        $page_data['list']       = $list;
        $this->load->view('index', $page_data);
    }

    public function create()
    {
        grantAccessFor('all');

        $page_data['switch']         = $this->id_navbar();
        $page_data['page_name']      = 'pengajuan_demo/v_create';
        $page_data['page_title']     = 'Form Pengajuan Presentasi / Demo';
        $page_data['page_desc']      = 'Ajukan jadwal presentasi/demo dan kebutuhan unit demo';
        $page_data['list_pelanggan'] = $this->md_pengajuan_demo->getCustomersList();
        $page_data['list_unit_stok'] = $this->md_pengajuan_demo->getWarehouseUnitsList();
        $this->load->view('index', $page_data);
    }

    public function store()
    {
        grantAccessFor('all');

        $id_pengguna = (int) sessPenggunaId();
        $butuh_unit  = $this->input->post('butuh_unit') === 'Ya' ? 'Ya' : 'Tidak';

        $data = [
            'kode_pengajuan'    => $this->md_pengajuan_demo->generateKode(),
            'id_pengguna'       => $id_pengguna,
            'judul_kegiatan'    => trim((string) $this->input->post('judul_kegiatan', true)),
            'nama_instansi'     => trim((string) $this->input->post('nama_instansi', true)),
            'lokasi_demo'       => trim((string) $this->input->post('lokasi_demo', true)),
            'tanggal_mulai'     => !empty($this->input->post('tanggal_mulai')) ? str_replace('T', ' ', $this->input->post('tanggal_mulai')) : null,
            'tanggal_selesai'   => !empty($this->input->post('tanggal_selesai')) ? str_replace('T', ' ', $this->input->post('tanggal_selesai')) : null,
            'butuh_unit'        => $butuh_unit,
            'catatan_marketing' => trim((string) $this->input->post('catatan_marketing', true)),
            'status'            => 'menunggu_approval',
        ];
        // Field tambahan sesuai SOP (disimpan jika kolom tersedia di DB)
        foreach (['pic_pelanggan', 'jenis_kegiatan', 'tujuan_kegiatan'] as $optField) {
            if ($this->db->field_exists($optField, 'tb_pengajuan_demo')) {
                $data[$optField] = trim((string) $this->input->post($optField, true));
            }
        }

        $units = [];
        if ($butuh_unit === 'Ya') {
            $nama_units = $this->input->post('nama_unit');
            $jumlahs    = $this->input->post('jumlah');
            $kets       = $this->input->post('keterangan_unit');

            if (is_array($nama_units)) {
                foreach ($nama_units as $idx => $nama) {
                    $nama = trim((string) $nama);
                    if ($nama === '') {
                        continue;
                    }
                    $units[] = [
                        'nama_unit'  => $nama,
                        'jumlah'     => max(1, (int) ($jumlahs[$idx] ?? 1)),
                        'keterangan' => trim((string) ($kets[$idx] ?? '')),
                    ];
                }
            }
        }

        $id = $this->md_pengajuan_demo->insertPengajuan($data, $units);
        if ($id) {
            $pengajuNama = sessNama() ?: 'Marketing';
            $notifMsg = "Pengajuan Presentasi/Demo baru ({$data['kode_pengajuan']}) dari {$pengajuNama} - {$data['nama_instansi']}. Menunggu approval.";
            $this->_notifyUsers($this->approval_ids, $notifMsg, $id, $id_pengguna);
            if ($butuh_unit === 'Ya') {
                $this->_notifyUsers($this->warehouse_ids, "Permintaan Unit Demo baru ({$data['kode_pengajuan']}) dari {$pengajuNama} (menunggu approval atasan).", $id, $id_pengguna);
            }
            $this->session->set_flashdata('success', 'Pengajuan Presentasi / Demo berhasil dibuat.');
            redirect('pengajuan_demo/detail/' . $id);
        } else {
            $this->session->set_flashdata('error', 'Gagal menyimpan pengajuan demo.');
            redirect('pengajuan_demo/create');
        }
    }

    public function detail($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $page_data['switch']     = $this->id_navbar();
        $page_data['page_name']  = 'pengajuan_demo/v_detail';
        $page_data['page_title'] = 'Detail Pengajuan Demo: ' . $row->kode_pengajuan;
        $page_data['page_desc']  = 'Tracking Workflow & Serah Terima Unit Demo';
        $page_data['demo_row']   = $row;
        $page_data['units']      = $this->md_pengajuan_demo->getUnits($row->id_pengajuan_demo);
        $this->load->view('index', $page_data);
    }

    /**
     * Cetak Form Pernyataan Tanggung Jawab & Risiko Unit Demo (A4)
     */
    public function print_pernyataan($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $data['row']   = $row;
        $data['units'] = $this->md_pengajuan_demo->getUnits($row->id_pengajuan_demo);

        $data['pengaju_ttd']     = !empty($row->id_pengguna) ? 'uploads/file_karyawan/ttd/ttd_' . (int)$row->id_pengguna . '.png' : '';
        $data['has_pengaju_ttd'] = ($data['pengaju_ttd'] !== '' && file_exists(FCPATH . $data['pengaju_ttd']));
        $data['wh_ttd']          = !empty($row->warehouse_by) ? 'uploads/file_karyawan/ttd/ttd_' . (int)$row->warehouse_by . '.png' : '';
        $data['has_wh_ttd']      = ($data['wh_ttd'] !== '' && file_exists(FCPATH . $data['wh_ttd']));

        $this->load->view('pages/pengajuan_demo/v_print_pernyataan', $data);
    }

    public function approve($id = 0)
    {
        grantAccessFor('all');
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $aksi = $this->input->post('aksi'); // setuju | tolak
        $catatan = trim((string) $this->input->post('catatan_approval', true));
        $next_status = 'ditolak';

        if ($aksi === 'setuju') {
            $next_status = ($row->butuh_unit === 'Ya') ? 'persiapan_warehouse' : 'sedang_demo';
        }

        $this->md_pengajuan_demo->updatePengajuan($id, [
            'status'           => $next_status,
            'approved_by'      => (int) sessPenggunaId(),
            'approved_at'      => date('Y-m-d H:i:s'),
            'catatan_approval' => $catatan,
        ]);

        $approverNama = sessNama() ?: 'Atasan';
        if ($aksi === 'setuju') {
            $this->_notifyUsers([$row->id_pengguna], "Pengajuan Demo ({$row->kode_pengajuan}) DISETUJUI oleh {$approverNama}.", $id);
            if ($row->butuh_unit === 'Ya') {
                $this->_notifyUsers($this->warehouse_ids, "Pengajuan Demo ({$row->kode_pengajuan}) telah disetujui {$approverNama}. Mohon siapkan unit demo.", $id);
            }
        } else {
            $this->_notifyUsers([$row->id_pengguna], "Pengajuan Demo ({$row->kode_pengajuan}) DITOLAK oleh {$approverNama}." . ($catatan ? " Catatan: {$catatan}" : ''), $id);
        }

        $this->session->set_flashdata('success', 'Status approval berhasil diperbarui.');
        redirect('pengajuan_demo/detail/' . $id);
    }

    public function warehouse_prep($id = 0)
    {
        grantAccessFor('all');
        if (!$this->_canWarehouseAction()) {
            $this->session->set_flashdata('error', 'Akses ditolak. Hanya pihak Warehouse (Fitri Andriani, Febrimon, Sulistyo Harmoko, Sinta Kartika) atau Admin yang dapat memproses.');
            redirect(($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id));
            return;
        }
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $serials  = $this->input->post('serial_number');
        $kondisis = $this->input->post('kondisi_keluar');
        if (is_array($serials)) {
            foreach ($serials as $id_detail => $sn) {
                $this->md_pengajuan_demo->updateUnit((int) $id_detail, [
                    'serial_number'  => trim((string) $sn),
                    'kondisi_keluar' => trim((string) ($kondisis[$id_detail] ?? 'Baik')),
                ]);
            }
        }

        $this->md_pengajuan_demo->updatePengajuan($id, [
            'status'                 => 'siap_serah_terima',
            'warehouse_by'           => (int) sessPenggunaId(),
            'warehouse_prep_at'      => date('Y-m-d H:i:s'),
            'catatan_warehouse_prep' => trim((string) $this->input->post('catatan_warehouse_prep', true)),
        ]);

        $whNama = sessNama() ?: 'Warehouse';
        $this->_notifyUsers([$row->id_pengguna], "Unit demo ({$row->kode_pengajuan}) telah disiapkan oleh {$whNama}. Silakan TTD Pernyataan Tanggung Jawab.", $id);

        $this->session->set_flashdata('success', 'Persiapan unit oleh Warehouse selesai. Siap Serah Terima.');
        $target = ($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id);
        redirect($target);
    }

    /**
     * Step 4A: Marketing TTD Digital Pernyataan Tanggung Jawab -> kirim notif ke Warehouse
     */
    public function ttd_marketing_serah($id = 0)
    {
        grantAccessFor('all');
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $foto = $this->_uploadFoto('foto_serah_terima', 'serah_' . $id);
        $update = [
            'checklist_packing'     => $this->input->post('checklist_packing') ? 1 : 0,
            'checklist_kelengkapan' => $this->input->post('checklist_kelengkapan') ? 1 : 0,
            'setuju_risiko'         => 1,
            'ttd_marketing_serah'   => $this->_getTtdUrl($row->id_pengguna ?: sessPenggunaId()),
        ];
        if ($foto) {
            $update['foto_serah_terima'] = $foto;
        }

        $this->md_pengajuan_demo->updatePengajuan($id, $update);
        $mktNama = sessNama() ?: ($row->nama_marketing ?: 'Marketing');
        $this->_notifyUsers($this->warehouse_ids, "{$mktNama} sudah TTD Pernyataan Tanggung Jawab unit demo ({$row->kode_pengajuan}). Mohon TTD Mengetahui.", $id);

        $this->session->set_flashdata('success', 'TTD Digital Pernyataan Tanggung Jawab berhasil disimpan. Notifikasi dikirim ke Warehouse.');
        redirect('pengajuan_demo/detail/' . $id);
    }

    /**
     * Step 4B: Warehouse TTD Digital sebagai Mengetahui -> mulai demo & kirim notif ke Marketing
     */
    public function ttd_warehouse_serah($id = 0)
    {
        grantAccessFor('all');
        if (!$this->_canWarehouseAction()) {
            $this->session->set_flashdata('error', 'Akses ditolak. Hanya pihak Warehouse (Fitri Andriani, Febrimon, Sulistyo Harmoko, Sinta Kartika) atau ID 58/Admin.');
            redirect('pengajuan_demo/detail/' . $id);
            return;
        }
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $whId = (int) sessPenggunaId();
        $whNama = sessNama() ?: 'Warehouse';
        $this->md_pengajuan_demo->updatePengajuan($id, [
            'status'              => 'sedang_demo',
            'warehouse_by'        => $whId,
            'serah_terima_at'     => date('Y-m-d H:i:s'),
            'ttd_warehouse_serah' => $this->_getTtdUrl($whId),
        ]);

        $this->_notifyUsers([$row->id_pengguna], "Warehouse ({$whNama}) sudah TTD Mengetahui serah terima unit demo ({$row->kode_pengajuan}). Demo dimulai!", $id);

        $this->session->set_flashdata('success', 'TTD Mengetahui (Warehouse) berhasil. Demo dimulai!');
        redirect('pengajuan_demo/detail/' . $id);
    }

    public function serah_terima($id = 0)
    {
        grantAccessFor('all');
        if (!$this->_canWarehouseAction()) {
            $this->session->set_flashdata('error', 'Akses ditolak. Hanya pihak Warehouse (Fitri Andriani, Febrimon, Sulistyo Harmoko, Sinta Kartika) atau Admin yang dapat memproses serah terima.');
            redirect(($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id));
            return;
        }
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $foto = $this->_uploadFoto('foto_serah_terima', 'serah_' . $id);

        $update = [
            'status'                => 'sedang_demo',
            'warehouse_by'          => (int) sessPenggunaId(),
            'serah_terima_at'       => date('Y-m-d H:i:s'),
            'checklist_packing'     => $this->input->post('checklist_packing') ? 1 : 0,
            'checklist_kelengkapan' => $this->input->post('checklist_kelengkapan') ? 1 : 0,
            'setuju_risiko'         => $this->input->post('setuju_risiko') ? 1 : 0,
            'ttd_marketing_serah'   => $this->_getTtdUrl($row->id_pengguna),
            'ttd_warehouse_serah'   => $this->_getTtdUrl(sessPenggunaId()),
        ];
        if ($foto) {
            $update['foto_serah_terima'] = $foto;
        }

        $this->md_pengajuan_demo->updatePengajuan($id, $update);
        $this->_notifyUsers([$row->id_pengguna], "Serah terima unit demo ({$row->kode_pengajuan}) selesai & TTD digital tercatat. Demo dimulai!", $id);
        $this->session->set_flashdata('success', 'Serah terima & persetujuan risiko berhasil disimpan. Demo dimulai.');
        $target = ($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id);
        redirect($target);
    }

    public function selesai_demo($id = 0)
    {
        grantAccessFor('all');
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $next = ($row->butuh_unit === 'Ya') ? 'proses_pengembalian' : 'selesai';
        $this->md_pengajuan_demo->updatePengajuan($id, ['status' => $next]);

        if ($next === 'proses_pengembalian') {
            $this->_notifyUsers($this->warehouse_ids, "Demo ({$row->kode_pengajuan}) telah selesai. Menunggu pemeriksaan pengembalian unit dari Marketing.", $id);
        } else {
            $this->_notifyUsers([$row->id_pengguna], "Pengajuan Presentasi/Demo ({$row->kode_pengajuan}) telah selesai & ditutup.", $id);
        }

        $this->session->set_flashdata('success', 'Status demo diperbarui.');
        redirect('pengajuan_demo/detail/' . $id);
    }

    public function pengembalian($id = 0)
    {
        grantAccessFor('all');
        if (!$this->_canWarehouseAction()) {
            $this->session->set_flashdata('error', 'Akses ditolak. Hanya pihak Warehouse (Fitri Andriani, Febrimon, Sulistyo Harmoko, Sinta Kartika) atau Admin yang dapat memproses pengembalian.');
            redirect(($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id));
            return;
        }
        $row = $this->md_pengajuan_demo->getById((int) $id);
        if (!$row) {
            show_404();
        }

        $foto = $this->_uploadFoto('foto_pengembalian', 'kembali_' . $id);
        $update = [
            'status'                => 'selesai',
            'warehouse_by'          => (int) sessPenggunaId(),
            'pengembalian_at'       => date('Y-m-d H:i:s'),
            'kondisi_kembali'       => $this->input->post('kondisi_kembali') ?: 'baik',
            'catatan_pengembalian'  => trim((string) $this->input->post('catatan_pengembalian', true)),
            'status_unit_akhir'     => $this->input->post('status_unit_akhir') ?: 'tersedia',
            'ttd_marketing_kembali' => $this->_getTtdUrl($row->id_pengguna),
            'ttd_warehouse_kembali' => $this->_getTtdUrl(sessPenggunaId()),
        ];
        if ($foto) {
            $update['foto_pengembalian'] = $foto;
        }

        $this->md_pengajuan_demo->updatePengajuan($id, $update);
        $whNama = sessNama() ?: 'Warehouse';
        $this->_notifyUsers([$row->id_pengguna], "Pengembalian unit demo ({$row->kode_pengajuan}) diterima & diverifikasi oleh {$whNama}. Pengajuan selesai (Closed).", $id);
        $this->session->set_flashdata('success', 'Pengembalian unit selesai & pengajuan ditutup.');
        $target = ($this->input->post('redirect_to') === 'warehouse') ? 'pengajuan_demo/warehouse' : ('pengajuan_demo/detail/' . $id);
        redirect($target);
    }

    private function _uploadFoto($field, $prefix)
    {
        if (empty($_FILES[$field]['name'])) {
            return null;
        }
        $dir = FCPATH . 'uploads/pengajuan_demo/';
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
        $config = [
            'upload_path'   => $dir,
            'allowed_types' => 'jpg|jpeg|png|webp',
            'max_size'      => 5120,
            'file_name'     => $prefix . '_' . time(),
        ];
        $this->load->library('upload', $config);
        $this->upload->initialize($config);
        if ($this->upload->do_upload($field)) {
            $up = $this->upload->data();
            return 'uploads/pengajuan_demo/' . $up['file_name'];
        }
        return null;
    }
}
