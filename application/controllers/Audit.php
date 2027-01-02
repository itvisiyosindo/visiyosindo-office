<?php
if (!defined('BASEPATH')) exit('No direct script access allowed');

class Audit extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_audit_system');
        $this->load->model('md_pengguna');
        $this->load->model('md_dashboard');
    }

    public function index()
    {
        redirect(base_url('audit/kinerja'));
    }

    /**
     * Audit Kinerja
     * Seluruh karyawan terbagi sesuai divisi
     * Ada jobdesk masing2 karyawan, list detail proyek, implementasi nyata kinerja, dan link dokumen pekerjaan
     */
    public function kinerja()
    {
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        if (empty($user_id)) {
            redirect(base_url('auth'));
            return;
        }

        // Cek apakah user memiliki hak akses sebagai Auditor / Atasan / Manajemen (Bisa Edit & Verifikasi)
        $isAuditorOrHead = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        // Karyawan lain yang login diberikan akses READ-ONLY (hanya melihat hasil audit)
        $can_edit = $isAuditorOrHead;

        $year       = $this->input->get('tahun', TRUE);
        $divisi     = $this->input->get('divisi', TRUE);
        $posisi     = $this->input->get('posisi', TRUE);
        $status     = $this->input->get('status', TRUE);
        $search     = $this->input->get('q', TRUE);
        $pegawai_id = $this->input->get('pegawai_id', TRUE);

        if (empty($year)) {
            $year = 2026;
        } else {
            $year = (int)$year;
        }

        $divTree        = $this->md_audit_system->getDivisiAndPositions($year);
        $pegawaiList    = $this->md_audit_system->getAuditKinerjaPegawaiList($year);
        $selectedPegawai = null;

        // Jika pegawai_id dipilih, cari detail pegawai dan kunci posisi serta divisinya
        if (!empty($pegawai_id)) {
            foreach ($pegawaiList as $peg) {
                if ($peg['pengguna_id'] === (string)$pegawai_id) {
                    $selectedPegawai = $peg;
                    $posisi = $peg['posisi'];
                    $divisi = $peg['divisi'];
                    break;
                }
            }
        }

        if (empty($divisi)) {
            $divisi = 'all';
        }
        if (empty($posisi)) {
            $posisi = 'all';
        }
        if (empty($status)) {
            $status = 'all';
        }

        // Jika belum ada pegawai yang dipilih dan tidak ada parameter posisi/divisi/q khusus
        $hasEmployeeSelected = (!empty($selectedPegawai) || ($posisi !== 'all') || ($divisi !== 'all') || ($status !== 'all') || !empty($search));

        if ($hasEmployeeSelected) {
            $auditData = $this->md_audit_system->getAuditKinerjaData($year, $divisi, $posisi, $search, $status);
        } else {
            // Ketika baru membuka menu, jangan langsung render tabel raksasa seluruh data
            $auditData = [
                'year'                => $year,
                'total_items'         => 0,
                'verified_count'      => 0,
                'need_evidence_count' => 0,
                'pending_count'       => 0,
                'data'                => []
            ];
        }

        $user_jabatan = '';
        $user_id = sessPenggunaId();
        if ($user_id && $this->db->conn_id) {
            $orig_db_debug = $this->db->db_debug;
            $this->db->db_debug = FALSE;
            $u = @$this->db->select('jabatan')->where('pengguna_id', $user_id)->get('pengguna')->row();
            if ($u && !empty($u->jabatan)) {
                $user_jabatan = $u->jabatan;
            }
            $this->db->db_debug = $orig_db_debug;
        }

        // --- Data Tanda Tangan Digital (TTD Tempel) 3 Pihak ---
        // 1. Yang Diaudit (Auditee)
        $auditee_ttd = null;
        $has_auditee_ttd = false;
        $auditee_signed_at = null;
        $is_auditee_signed = false; // TTD hanya berlaku jika karyawan sudah menyetujui dan hasil auditnya belum berubah
        if (!empty($selectedPegawai)) {
            $auditee_ttd = 'uploads/file_karyawan/ttd/ttd_' . $selectedPegawai['pengguna_id'] . '.png';
            $has_auditee_ttd = file_exists(FCPATH . $auditee_ttd);
            $ttdAuditee = $this->md_audit_system->getTtdAuditee($year, $selectedPegawai['pengguna_id']);
            if ($ttdAuditee) {
                $auditee_signed_at = $ttdAuditee['signed_at'];
                $is_auditee_signed = ($ttdAuditee['hasil_hash'] === $selectedPegawai['hasil_hash']);
            }
        }

        // Ingatkan karyawan yang login jika hasil auditnya sudah selesai tetapi belum ia setujui
        $lha_saya_belum_ttd = false;
        if (!$hasEmployeeSelected) {
            foreach ($pegawaiList as $peg) {
                if ($peg['pengguna_id'] === (string)$user_id && $peg['status_audit_code'] === 'terverifikasi') {
                    $ttdSaya = $this->md_audit_system->getTtdAuditee($year, $user_id);
                    $lha_saya_belum_ttd = (!$ttdSaya || $ttdSaya['hasil_hash'] !== $peg['hasil_hash']);
                    break;
                }
            }
        }

        // 2. Lead Auditor Internal (Novemby Ardiansyah Putra Lingga - ID 58/771)
        $lead_auditor_name = 'Novemby Ardiansyah Putra Lingga';
        $lead_auditor_pos  = 'Lead Auditor & General Affair';
        $auditor_ttd = null;
        $has_auditor_ttd = false;
        $auditor_candidates = [58, 771];
        foreach ($auditor_candidates as $aid) {
            $check_path = 'uploads/file_karyawan/ttd/ttd_' . $aid . '.png';
            if (file_exists(FCPATH . $check_path)) {
                $auditor_ttd = $check_path;
                $has_auditor_ttd = true;
                break;
            }
        }
        if (!$auditor_ttd) {
            // Default path untuk live server
            $auditor_ttd = 'uploads/file_karyawan/ttd/ttd_58.png';
            $has_auditor_ttd = file_exists(FCPATH . $auditor_ttd);
        }

        // 3. Disetujui / Mengetahui (Head Divisi)
        $head_info = null;
        $approval_head = null;
        $is_head_signed = false;
        $head_ttd = null;
        $has_head_ttd = false;
        $head_name = '( ..................................................... )';
        $head_jabatan = 'Kepala Divisi ' . ($selectedPegawai['divisi'] ?? ($divisi !== 'all' ? $divisi : ''));
        $head_date = '.... / .... / ........';

        if (!empty($selectedPegawai)) {
            $head_info = $this->md_audit_system->getHeadDivisiInfo($selectedPegawai['divisi'], $selectedPegawai['pengguna_id']);
            $approval_head = $this->md_audit_system->getAuditKinerjaApproval($year, $selectedPegawai['pengguna_id']);

            if ($approval_head && $approval_head['status_head'] === 'Disetujui') {
                $is_head_signed = true;
                $head_name = $approval_head['head_user_name'];
                $head_date = !empty($approval_head['head_signed_at']) ? date('d / m / Y', strtotime($approval_head['head_signed_at'])) : date('d / m / Y');
                $head_ttd = 'uploads/file_karyawan/ttd/ttd_' . $approval_head['head_user_id'] . '.png';
                $has_head_ttd = file_exists(FCPATH . $head_ttd);
                if (!empty($approval_head['head_user_id'])) {
                    $headRow = @$this->db->select('jabatan')->where('pengguna_id', (int)$approval_head['head_user_id'])->get('pengguna')->row();
                    if ($headRow && !empty($headRow->jabatan)) {
                        $head_jabatan = $headRow->jabatan;
                    }
                }
            } else if (!empty($head_info['nama'])) {
                $head_name = $head_info['nama'];
                $head_jabatan = $head_info['jabatan'];
            }
        }

        // Cek jika Karyawan yang diaudit adalah HRGA / General Affair / Novemby sendiri
        // Sesuai standar ISO 9001:2015 Klausul 9.2.2: Auditor Silang HRGA adalah Dirangga Madali (Head of Accounting & Tax)
        $is_auditee_hrga = false;
        if (!empty($selectedPegawai)) {
            $peg_uid = (int)$selectedPegawai['pengguna_id'];
            $peg_div = strtolower($selectedPegawai['divisi'] ?? '');
            $peg_pos = strtolower($selectedPegawai['posisi'] ?? '');
            
            if (in_array($peg_uid, [58, 771, 29, 69, 744]) || 
                strpos($peg_div, 'hrga') !== false || 
                strpos($peg_div, 'general affair') !== false || 
                strpos($peg_pos, 'general affair') !== false ||
                (strpos($peg_div, 'hr') !== false && strpos($peg_div, 'legal') !== false)) {
                $is_auditee_hrga = true;
            }
        }

        $is_auditee_novem = (!empty($selectedPegawai) && in_array((int)$selectedPegawai['pengguna_id'], [58, 771]));
        if ($is_auditee_hrga) {
            $lead_auditor_name = 'Dirangga Madali';
            $lead_auditor_pos  = 'Auditor Silang HRGA (Head of Accounting & Tax)';
            $auditor_ttd       = 'uploads/file_karyawan/ttd/ttd_106.png';
            $has_auditor_ttd   = file_exists(FCPATH . $auditor_ttd);
        }

        // Cek apakah Auditor dan Atasan adalah orang yang sama (misal Novemby mengaudit staf GA)
        // Jika sama, kolom TTD auditor dan atasan digabung menjadi 1 kolom terpadu (total 2 kolom)
        $is_same_auditor_and_head = false;
        if (!$is_auditee_hrga && !empty($selectedPegawai)) {
            $target_head_id = !empty($head_info['pengguna_id']) ? (int)$head_info['pengguna_id'] : 0;
            if ($approval_head && !empty($approval_head['head_user_id'])) {
                $target_head_id = (int)$approval_head['head_user_id'];
            }
            if (in_array($target_head_id, [58, 771]) || (!empty($head_name) && stripos($head_name, 'Novemby') !== false)) {
                $is_same_auditor_and_head = true;
                if (!$is_head_signed) $head_date = date('d / m / Y');
            }
        }

        // Daftar kandidat pejabat penandatangan untuk dropdown di modal TTD Head (dinamis dari DB)
        $kandidat_pimpinan = [];
        $base_pimpinan_ids = [1, 23, 29, 33, 54, 55, 56, 58, 69, 75, 77, 94, 105, 106, 107, 743, 744, 747, 755, 769, 771];
        $orig_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $q_atasan_ids = $this->db->distinct()->select('id_atasan')->where('id_atasan >', 0)->get('pengguna');
        if ($q_atasan_ids && $q_atasan_ids->num_rows() > 0) {
            foreach ($q_atasan_ids->result_array() as $qa) {
                if (!empty($qa['id_atasan'])) $base_pimpinan_ids[] = (int)$qa['id_atasan'];
            }
        }
        $allowed_head_ids = array_values(array_unique($base_pimpinan_ids));

        $q_pimpinan = $this->db
            ->select('pengguna_id, nama, jabatan')
            ->where_in('pengguna_id', $allowed_head_ids)
            ->where('status', 1)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get('pengguna');
        $this->db->db_debug = $orig_debug;
        if ($q_pimpinan && $q_pimpinan->num_rows() > 0) {
            foreach ($q_pimpinan->result_array() as $p) {
                $p['has_ttd'] = file_exists(FCPATH . 'uploads/file_karyawan/ttd/ttd_' . $p['pengguna_id'] . '.png');
                $kandidat_pimpinan[] = $p;
            }
        }

        // Hak akses untuk menandatangani sebagai Head Divisi
        $can_sign_head = (isAdmin() || isEksekutif() || isKepalaDivisi() || in_array((int)$user_id, $allowed_head_ids));

        $no_surat_audit = $this->generateNoSuratAudit($selectedPegawai, $pegawaiList, $year);

        $page_data['no_surat_audit']        = $no_surat_audit;
        $page_data['switch']                = 'kepegawaian';
        $page_data['page_name']             = 'audit/v_audit_kinerja';
        $page_data['page_title']            = 'Audit Kinerja Karyawan';
        $page_data['page_desc']             = 'Audit Kinerja Seluruh Divisi: Jobdesk, Detail Proyek, Implementasi Kinerja & Link Dokumen Bukti';
        $page_data['selected_year']         = $year;
        $page_data['selected_div']          = $divisi;
        $page_data['selected_pos']          = $posisi;
        $page_data['selected_status']       = $status;
        $page_data['search_query']          = $search;
        $page_data['selected_pegawai_id']   = $pegawai_id;
        $page_data['selected_pegawai']      = $selectedPegawai;
        $page_data['has_employee_selected'] = $hasEmployeeSelected;
        $page_data['pegawai_list']          = $pegawaiList;
        $page_data['summary']               = $auditData;
        $page_data['items']                 = $auditData['data'];
        $page_data['riwayat_temuan']        = $this->md_audit_system->getRiwayatTemuanMap($year);
        // Lampiran CAPA untuk cetak gabungan LHA (hanya jika diminta lewat ?lampiran=1)
        $page_data['lampiran_capa'] = null;
        $boleh_lihat_capa = ($isAuditorOrHead
            || (!empty($selectedPegawai) && (int)$selectedPegawai['pengguna_id'] === (int)$user_id));
        if ($this->input->get('lampiran') && !empty($selectedPegawai) && $boleh_lihat_capa) {
            // Dicocokkan per item yang tampil di LHA, bukan per PIC CAPA
            $item_ids = array_column($auditData['data'], 'id');
            $page_data['lampiran_capa'] = array_values(array_filter(
                $this->md_audit_system->getAllCapaList($year, 'all', null),
                function($c) use ($item_ids) { return in_array($c['item_id'], $item_ids); }
            ));
        }
        $page_data['temuan_belum_validasi'] = $can_edit ? $this->md_audit_system->getJumlahTemuanBelumValidasi($year) : [];
        $page_data['div_tree']              = $divTree;
        $page_data['current_user_name']     = sessNama();
        $page_data['current_user_id']       = sessPenggunaId();
        $page_data['user_jabatan']          = $user_jabatan;

        // Data TTD Tempel Digital
        $page_data['auditee_ttd']           = $auditee_ttd;
        $page_data['has_auditee_ttd']       = $has_auditee_ttd;
        $page_data['is_auditee_signed']     = $is_auditee_signed;
        $page_data['auditee_signed_at']     = $auditee_signed_at;
        $page_data['lha_saya_belum_ttd']    = $lha_saya_belum_ttd;
        $page_data['lead_auditor_name']     = $lead_auditor_name;
        $page_data['lead_auditor_pos']      = $lead_auditor_pos;
        $page_data['auditor_ttd']           = $auditor_ttd;
        $page_data['has_auditor_ttd']       = $has_auditor_ttd;
        $page_data['head_info']             = $head_info;
        $page_data['approval_head']         = $approval_head;
        $page_data['is_head_signed']        = $is_head_signed;
        $page_data['head_name']             = $head_name;
        $page_data['head_jabatan']          = $head_jabatan;
        $page_data['head_ttd']              = $head_ttd;
        $page_data['has_head_ttd']          = $has_head_ttd;
        $page_data['head_date']             = $head_date;
        $page_data['can_sign_head']         = $can_sign_head;
        $page_data['can_edit']              = $can_edit;
        $page_data['posisi_terkunci']       = $this->_akunNovemby() ? $this->md_audit_system->getPosisiNovemby($year) : '';
        $page_data['is_auditor_or_head']    = $isAuditorOrHead;
        $page_data['kandidat_pimpinan']     = $kandidat_pimpinan;
        $page_data['allowed_head_ids']      = $allowed_head_ids;
        $page_data['default_head_id']       = !empty($head_info['pengguna_id']) ? $head_info['pengguna_id'] : '';
        $page_data['is_same_auditor_and_head'] = $is_same_auditor_and_head;

        $this->load->view('index', $page_data);
    }

    /**
     * Audit Keuangan
     * Mengarah ke PBOK yang diajukan dan invoice/lampirannya
     */
    public function keuangan()
    {
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || isAccountingUser() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) {
            $this->session->set_flashdata('error', 'Halaman Audit Keuangan hanya dapat diakses oleh Manajemen, Keuangan, dan Auditor.');
            redirect(base_url('dashboard'));
            return;
        }

        $year   = $this->input->get('tahun', TRUE);
        $bulan  = $this->input->get('bulan', TRUE);
        $status = $this->input->get('status', TRUE);
        $search = $this->input->get('q', TRUE);
        $jenis  = $this->input->get('jenis', TRUE) ?: 'all';

        $keuanganData = $this->md_audit_system->getAuditKeuanganData($year, $bulan, $status, $search, $jenis);

        $page_data['switch']        = 'kepegawaian';
        $page_data['page_name']     = 'audit/v_audit_keuangan';
        $page_data['page_title']    = 'Audit Keuangan: PBOK & PPA';
        $page_data['page_desc']     = 'Audit Belanja Operasional Kantor (PBOK) & Pengajuan Pembayaran Anggaran (PPA) beserta Lampiran Invoice';
        $page_data['selected_year'] = $year;
        $page_data['selected_bulan'] = $bulan;
        $page_data['selected_status'] = $status;
        $page_data['selected_jenis'] = $jenis;
        $page_data['search_query']  = $search;
        $page_data['summary']       = $keuanganData;
        $page_data['pbok_list']     = $keuanganData['data'];
        $page_data['current_user_name'] = sessNama();
        $page_data['current_user_id']   = sessPenggunaId();

        $this->load->view('index', $page_data);
    }

    private $pesanKunciNovemby = 'Audit dan CAPA Novemby hanya bisa diverifikasi oleh Auditor Silang (Dirangga Madali), bukan dari akun Novemby atau General Affair.';

    /**
     * Akun Novemby (771) dan General Affair (58) tidak boleh memverifikasi audit milik Novemby sendiri.
     */
    private function _akunNovemby()
    {
        return in_array((int)sessPenggunaId(), [58, 771]);
    }

    /**
     * AJAX Simpan Audit Kinerja (link dokumen pekerjaan & status verifikasi)
     */
    public function save_kinerja()
    {
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk mengedit atau memverifikasi data audit.']);
            return;
        }

        $year    = (int)($this->input->post('year') ?: 2026);
        $itemId  = $this->input->post('item_id', TRUE);

        if (empty($itemId)) {
            echo json_encode(['status' => 'error', 'message' => 'ID item tidak valid']);
            return;
        }
        if ($this->_akunNovemby() && $this->md_audit_system->isItemNovemby($year, $itemId)) {
            echo json_encode(['status' => 'error', 'message' => $this->pesanKunciNovemby]);
            return;
        }

        $payload = [
            'link_dokumen'  => $this->input->post('link_dokumen', TRUE),
            'status_audit'  => $this->input->post('status_audit', TRUE),
            'catatan_audit' => $this->input->post('catatan_audit', TRUE),
            'implementasi'  => $this->input->post('implementasi', TRUE)
        ];

        $ok = $this->md_audit_system->saveAuditKinerjaItem($year, $itemId, $payload);
        if ($ok) {
            echo json_encode(['status' => 'success', 'message' => 'Data audit kinerja dan link dokumen berhasil disimpan']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan data audit kinerja']);
        }
    }

    /**
     * AJAX Simpan Audit Keuangan (verifikasi PBOK / PPA & Invoice)
     */
    public function save_keuangan()
    {
        grantAccessFor('all');

        $idSurat = (int)($this->input->post('id_surat') ?: $this->input->post('id_pbok'));
        $jenisSurat = $this->input->post('jenis_surat', TRUE) ?: 'pbok';

        if (empty($idSurat)) {
            echo json_encode(['status' => 'error', 'message' => 'ID dokumen pengajuan tidak valid']);
            return;
        }

        $payload = [
            'status_audit'        => $this->input->post('status_audit', TRUE),
            'kelengkapan_invoice' => $this->input->post('kelengkapan_invoice', TRUE),
            'catatan_audit'       => $this->input->post('catatan_audit', TRUE),
            'link_drive'          => $this->input->post('link_drive', TRUE)
        ];

        $ok = $this->md_audit_system->saveAuditKeuanganItem($idSurat, $payload, $jenisSurat);
        if ($ok) {
            echo json_encode(['status' => 'success', 'message' => 'Verifikasi audit pengajuan belanja & invoice berhasil disimpan']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan verifikasi']);
        }
    }

    /**
     * AJAX Sinkronisasi Massal Semua Task Proyek & Laporan Mingguan ke Audit Kinerja
     */
    public function sync_all_activities()
    {
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk melakukan sinkronisasi massal audit.']);
            return;
        }

        $year   = (int)($this->input->post('tahun') ?: 2026);
        $divisi = $this->input->post('divisi', TRUE) ?: 'all';
        $posisi = $this->input->post('posisi', TRUE) ?: 'all';

        $auditData = $this->md_audit_system->getAuditKinerjaData($year, $divisi, $posisi);
        $items = $auditData['data'];

        $posisi_terkunci = $this->_akunNovemby() ? $this->md_audit_system->getPosisiNovemby($year) : '';
        $syncedCount = 0;
        foreach ($items as $item) {
            if (!empty($item['is_section_header'])) {
                continue;
            }
            if ($posisi_terkunci !== '' && strcasecmp(trim($item['posisi']), trim($posisi_terkunci)) === 0) {
                continue;
            }
            $sync = $this->md_audit_system->getSyncDataForItem($year, $item['id'], null, $item['jobdesk'], $item['posisi']);
            if ($sync && ($sync['laporan_count'] > 0 || $sync['task_count'] > 0)) {
                $payload = [
                    'implementasi' => $sync['compiled_impl'],
                    'link_dokumen' => !empty($item['link_dokumen']) ? $item['link_dokumen'] : $sync['compiled_link']
                ];
                $this->md_audit_system->saveAuditKinerjaItem($year, $item['id'], $payload);
                $syncedCount++;
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => "Berhasil mensinkronkan {$syncedCount} item audit kinerja secara otomatis dari rekam jejak task & laporan kerja."
        ]);
    }

    /**
     * AJAX Get Breakdown Kepatuhan Laporan Mingguan Pegawai (Modal View)
     */
    public function get_laporan_breakdown()
    {
        grantAccessFor('all');

        $year       = (int)($this->input->get('tahun') ?: 2026);
        $pegawai_id = (int)$this->input->get('pegawai_id');

        if ($pegawai_id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'Pegawai tidak valid.']);
            return;
        }

        $detail = $this->md_audit_system->getLaporanMingguanCompliance($year, $pegawai_id);
        $peg = @$this->db->select('nama, jabatan')->where('pengguna_id', $pegawai_id)->get('pengguna')->row();

        echo json_encode([
            'status' => 'success',
            'pegawai' => [
                'nama'    => $peg ? $peg->nama : 'Pegawai',
                'jabatan' => $peg ? $peg->jabatan : '-'
            ],
            'data' => $detail
        ]);
    }

    /**
     * Export Hasil Audit Kinerja ke Format Excel (.xlsx) Resmi
     */
    public function export_excel()
    {
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk mengunduh rekap audit kinerja.');
            redirect(base_url('sasaran_mutu'));
            return;
        }

        $year       = (int)($this->input->get('tahun') ?: 2026);
        $divisi     = $this->input->get('divisi') ?: 'all';
        $posisi     = $this->input->get('posisi') ?: 'all';
        $status     = $this->input->get('status') ?: 'all';
        $search     = $this->input->get('q') ?: null;
        $pegawai_id = $this->input->get('pegawai_id', TRUE);

        $selectedPegawai = null;
        if (!empty($pegawai_id)) {
            $pegawaiList = $this->md_audit_system->getAuditKinerjaPegawaiList($year);
            foreach ($pegawaiList as $peg) {
                if ($peg['pengguna_id'] === (string)$pegawai_id) {
                    $selectedPegawai = $peg;
                    $posisi = $peg['posisi'];
                    $divisi = $peg['divisi'];
                    break;
                }
            }
        }

        $auditData = $this->md_audit_system->getAuditKinerjaData($year, $divisi, $posisi, $search, $status);
        $items = $auditData['data'];

        $spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Audit Kinerja ' . $year);

        // Header Dokumen
        $sheetTitle = !empty($selectedPegawai) ? ('AUDIT KINERJA - ' . strtoupper($selectedPegawai['nama'])) : 'AUDIT KINERJA KARYAWAN - PT VISI YOSINDO MEDIKAL';
        $sheet->setCellValue('A1', $sheetTitle);
        $no_surat_audit = $this->generateNoSuratAudit($selectedPegawai, !empty($pegawaiList) ? $pegawaiList : [], $year);
        $subTitle = 'Tahun Periode: ' . $year . (!empty($selectedPegawai) ? (' | Posisi: ' . $selectedPegawai['posisi'] . ' (' . $selectedPegawai['divisi'] . ')') : '') . ' | No. Surat: ' . $no_surat_audit . ' | Tanggal Unduh: ' . date('d/m/Y H:i:s');
        $sheet->setCellValue('A2', $subTitle);
        $sheet->mergeCells('A1:J1');
        $sheet->mergeCells('A2:J2');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        // Judul Kolom Tabel
        $headers = [
            'A4' => 'No',
            'B4' => 'Divisi',
            'C4' => 'Posisi / Jabatan',
            'D4' => 'Jobdesk',
            'E4' => 'List Detail Proyek',
            'F4' => 'Implementasi Nyata Kinerja (Sinkronisasi)',
            'G4' => 'Sasaran Mutu',
            'H4' => 'Link Dokumen Bukti Pekerjaan',
            'I4' => 'Status Audit HR',
            'J4' => 'Catatan Auditor'
        ];

        foreach ($headers as $cell => $val) {
            $sheet->setCellValue($cell, $val);
        }

        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => [
                'fillType' => \PhpOffice\PhpSpreadsheet\Style\Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B']
            ],
            'alignment' => [
                'horizontal' => \PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER,
                'vertical' => \PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_CENTER,
                'wrapText' => true
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => \PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN]
            ]
        ];
        $sheet->getStyle('A4:J4')->applyFromArray($headerStyle);
        $sheet->getRowDimension(4)->setRowHeight(32);

        $rowNum = 5;
        $no = 1;
        foreach ($items as $it) {
            $sheet->setCellValue('A' . $rowNum, !empty($it['is_section_header']) ? '' : $no++);
            $sheet->setCellValue('B' . $rowNum, $it['divisi']);
            $sheet->setCellValue('C' . $rowNum, $it['posisi']);
            $sheet->setCellValue('D' . $rowNum, $it['jobdesk']);
            $sheet->setCellValue('E' . $rowNum, $it['detail_proyek']);
            $sheet->setCellValue('F' . $rowNum, $it['implementasi']);
            $sheet->setCellValue('G' . $rowNum, $it['sasaran_mutu']);
            $sheet->setCellValue('H' . $rowNum, $it['link_dokumen']);
            $sheet->setCellValue('I' . $rowNum, $it['status_audit']);
            $sheet->setCellValue('J' . $rowNum, $it['catatan_audit']);

            // Set link jika ada URL
            if (!empty($it['link_dokumen']) && filter_var($it['link_dokumen'], FILTER_VALIDATE_URL)) {
                $sheet->getCell('H' . $rowNum)->getHyperlink()->setUrl($it['link_dokumen']);
                $sheet->getStyle('H' . $rowNum)->getFont()->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FF1D4ED8'))->setUnderline(true);
            }

            // Styling baris & wrap text
            $sheet->getStyle('A' . $rowNum . ':J' . $rowNum)->getAlignment()->setVertical(\PhpOffice\PhpSpreadsheet\Style\Alignment::VERTICAL_TOP)->setWrapText(true);
            $sheet->getStyle('A' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('I' . $rowNum)->getAlignment()->setHorizontal(\PhpOffice\PhpSpreadsheet\Style\Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('A' . $rowNum . ':J' . $rowNum)->getBorders()->getAllBorders()->setBorderStyle(\PhpOffice\PhpSpreadsheet\Style\Border::BORDER_THIN)->setColor(new \PhpOffice\PhpSpreadsheet\Style\Color('FFE2E8F0'));

            $rowNum++;
        }

        // Lebar kolom optimal
        $sheet->getColumnDimension('A')->setWidth(6);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(24);
        $sheet->getColumnDimension('D')->setWidth(35);
        $sheet->getColumnDimension('E')->setWidth(35);
        $sheet->getColumnDimension('F')->setWidth(40);
        $sheet->getColumnDimension('G')->setWidth(30);
        $sheet->getColumnDimension('H')->setWidth(30);
        $sheet->getColumnDimension('I')->setWidth(22);
        $sheet->getColumnDimension('J')->setWidth(25);

        $filename = "Audit_Kinerja_Karyawan_{$year}_" . date('Ymd_His') . ".xlsx";
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    // ============================================================
    // VALIDASI TEMUAN — Halaman untuk auditee merespons temuan
    // ============================================================

    /**
     * Halaman validasi temuan untuk auditee.
     * Semua karyawan bisa akses — hanya melihat temuan milik diri sendiri.
     */
    public function validasi_temuan()
    {
        $user_id = sessPenggunaId();
        if (!$user_id) { redirect(base_url('auth')); return; }

        // Sama dengan halaman Audit Kinerja; jangan date('Y'), karena tahun baru belum punya data audit
        $year = (int)($this->input->get('tahun') ?: 2026);

        $result = $this->md_audit_system->getTemuanForAuditee($user_id, $year);

        $page_data = [
            'switch'       => 'kepegawaian',
            'page_title'   => 'Validasi Temuan Audit Kinerja',
            'page_name'    => 'audit/v_validasi_temuan',
            'current_year' => $year,
            'pegawai'      => $result['pegawai'],
            'items'        => $result['data'],
            'total'        => $result['total'],
        ];

        $this->load->view('index', $page_data);
    }

    /**
     * AJAX: Auditee submit link validasi untuk satu item temuan.
     */
    public function save_validasi_auditee()
    {
        header('Content-Type: application/json');
        $user_id = sessPenggunaId();
        if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Tidak terautentikasi.']); return; }

        $item_id  = $this->input->post('item_id');
        $year     = (int)$this->input->post('year');
        $payload  = [
            'link_validasi'        => $this->input->post('link_validasi'),
            'catatan_auditee'      => $this->input->post('catatan_auditee'),
            'akar_masalah'         => $this->input->post('akar_masalah'),
            'tindakan_koreksi'     => $this->input->post('tindakan_koreksi'),
            'tindakan_preventif'   => $this->input->post('tindakan_preventif'),
            'target_selesai'       => $this->input->post('target_selesai'),
            'pic_penanggung_jawab' => $this->input->post('pic_penanggung_jawab'),
        ];

        if (empty($item_id) || !$year) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']); return;
        }

        $result = $this->md_audit_system->saveValidasiAuditee($user_id, $item_id, $year, $payload);
        echo json_encode($result);
    }

    /**
     * AJAX: Auditor re-verifikasi (terima / tolak) validasi auditee.
     * Hanya auditor yang boleh akses.
     */
    public function save_reverifikasi()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1','106','743','744','29','69','58','33','23','54','107','771']));
        if (!$isAllowed) { echo json_encode(['success' => false, 'message' => 'Akses ditolak.']); return; }

        $item_id  = $this->input->post('item_id');
        $year     = (int)$this->input->post('year');
        $payload  = [
            'status_reverifikasi'  => $this->input->post('status_reverifikasi'),
            'catatan_reverifikasi' => $this->input->post('catatan_reverifikasi'),
        ];

        if (empty($item_id) || !$year) {
            echo json_encode(['success' => false, 'message' => 'Data tidak lengkap.']); return;
        }
        if ($this->_akunNovemby() && $this->md_audit_system->isItemNovemby($year, $item_id)) {
            echo json_encode(['success' => false, 'message' => $this->pesanKunciNovemby]); return;
        }

        // Ambil nama auditor
        $auditor_name = '';
        $qu = @$this->db->select('nama')->where('pengguna_id', $user_id)->get('pengguna');
        if ($qu && $qu->num_rows() > 0) $auditor_name = $qu->row()->nama;

        $result = $this->md_audit_system->saveReverifikasiAuditor($item_id, $year, $user_id, $auditor_name, $payload);
        echo json_encode($result);
    }

    /**
     * AJAX: Auditor kirim notifikasi ke inbox Office karyawan yang temuannya belum divalidasi.
     */
    public function kirim_notif_temuan()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1','106','743','744','29','69','58','33','23','54','107','771']));
        if (!$isAllowed) { echo json_encode(['success' => false, 'message' => 'Akses ditolak.']); return; }

        $pegawai_id = (string)$this->input->post('pegawai_id');
        $year       = (int)$this->input->post('year');

        $pegawai = null;
        foreach ($year ? $this->md_audit_system->getAuditKinerjaPegawaiList($year) : [] as $peg) {
            if ($peg['pengguna_id'] === $pegawai_id) { $pegawai = $peg; break; }
        }
        if (!$pegawai) { echo json_encode(['success' => false, 'message' => 'Data karyawan tidak ditemukan.']); return; }

        $jumlah = $this->md_audit_system->getJumlahTemuanBelumValidasi($year)[strtolower(trim($pegawai['posisi']))] ?? 0;
        if ($jumlah === 0) {
            echo json_encode(['success' => false, 'message' => 'Tidak ada temuan yang belum divalidasi oleh ' . $pegawai['nama'] . '.']); return;
        }

        $terkirim = $this->md_notifikasi->pushInboxNotif(
            (int)$pegawai_id,
            'Audit Kinerja ' . $year . ': ada ' . $jumlah . ' temuan yang validasinya belum diisi atau belum lengkap. Klik untuk mengisi kolom perbaikan dan mengirimnya.',
            'audit/validasi_temuan?tahun=' . $year,
            (int)$user_id
        );
        if (!$terkirim) {
            echo json_encode(['success' => false, 'message' => 'Notifikasi tidak terkirim. Jika baru saja dikirim, tunggu 1 menit lalu coba lagi.']); return;
        }
        echo json_encode(['success' => true, 'message' => 'Notifikasi ' . $jumlah . ' temuan terkirim ke akun Office ' . $pegawai['nama'] . '.']);
    }

    /**
     * AJAX: Auditor ambil data validasi auditee untuk satu item (ditampilkan di modal audit kinerja).
     */
    public function get_validasi_item()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1','106','743','744','29','69','58','33','23','54','107','771']));
        if (!$isAllowed) { echo json_encode(['success' => false]); return; }

        $item_id = $this->input->get('item_id');
        $year    = (int)$this->input->get('year');
        $data    = $this->md_audit_system->getValidasiByItemId($item_id, $year);
        if ($data) $data['links'] = Md_audit_system::pecahLinkValidasi($data['link_validasi']);
        echo json_encode(['success' => true, 'validasi' => $data]);
    }

    /**
     * AJAX: Simpan Persetujuan / TTD Digital Head Divisi pada Lembar Audit Kinerja Karyawan
     */
    /**
     * Halaman Utama Rekap & Monitoring CAPA (Corrective Action & Preventive Action) ISO 9001:2015
     */
    public function capa()
    {
        grantAccessFor('all');
        $user_id = (string)sessPenggunaId();
        if (!$user_id) { redirect(base_url('auth')); return; }

        $year = (int)($this->input->get('tahun') ?: 2026);
        $status_filter = $this->input->get('status') ?: 'all';
        $search = $this->input->get('q') ?: null;

        $is_auditor_or_head = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));

        $capa_list = $this->md_audit_system->getAllCapaList($year, $status_filter, $search);

        // Jika bukan auditor/manajemen, hanya tampilkan CAPA milik dirinya sendiri
        if (!$is_auditor_or_head) {
            $capa_list = array_values(array_filter($capa_list, function($c) use ($user_id) {
                return (int)$c['pengguna_id'] === (int)$user_id;
            }));
        }

        $page_data = [
            'switch'             => 'kepegawaian',
            'page_title'         => 'Lembar CAPA & NCR (ISO 9001:2015)',
            'page_name'          => 'audit/v_capa_list',
            'current_year'       => $year,
            'selected_status'    => $status_filter,
            'search_query'       => $search,
            'capa_list'          => $capa_list,
            'is_auditor_or_head' => $is_auditor_or_head,
            'posisi_terkunci'    => $this->_akunNovemby() ? $this->md_audit_system->getPosisiNovemby($year) : '',
            'total_items'        => count($capa_list),
            'open_count'         => count(array_filter($capa_list, function($x){ return $x['status_capa'] === 'OPEN' || empty($x['status_capa']); })),
            'closed_count'       => count(array_filter($capa_list, function($x){ return $x['status_capa'] === 'CLOSED'; })),
        ];

        $this->load->view('index', $page_data);
    }

    /**
     * Status persetujuan karyawan dan atasan untuk cetakan CAPA A4.
     * Aturannya sama dengan lampiran LHA di kinerja().
     */
    private function _ttdCapaDisetujui($year, $pengguna_id, $nama_divisi)
    {
        $pegawai = null;
        foreach ($this->md_audit_system->getAuditKinerjaPegawaiList($year) as $peg) {
            if ($peg['pengguna_id'] === (string)$pengguna_id) { $pegawai = $peg; break; }
        }

        // Karyawan: sudah menyetujui, dan hasil auditnya belum berubah sejak itu
        $ttd_auditee    = $this->md_audit_system->getTtdAuditee($year, $pengguna_id);
        $auditee_setuju = ($pegawai && $ttd_auditee && $ttd_auditee['hasil_hash'] === $pegawai['hasil_hash']);

        // Unit HRGA diaudit Auditor Silang, jadi atasannya tetap harus menyetujui sendiri
        $divisi  = strtolower($pegawai['divisi'] ?? $nama_divisi);
        $posisi  = strtolower($pegawai['posisi'] ?? '');
        $is_hrga = in_array((int)$pengguna_id, [58, 771, 29, 69, 744])
            || strpos($divisi, 'hrga') !== false
            || strpos($divisi, 'general affair') !== false
            || strpos($posisi, 'general affair') !== false
            || (strpos($divisi, 'hr') !== false && strpos($divisi, 'legal') !== false);

        $head_info    = $this->md_audit_system->getHeadDivisiInfo($nama_divisi, $pengguna_id);
        $head_id      = (int)($head_info['pengguna_id'] ?? 0);
        $head_name    = !empty($head_info['nama']) ? $head_info['nama'] : 'Yolanda Pratiwi';
        $head_jabatan = !empty($head_info['nama']) ? $head_info['jabatan'] : 'General Manager';

        $approval    = $this->md_audit_system->getAuditKinerjaApproval($year, $pengguna_id);
        $head_setuju = ($approval && $approval['status_head'] === 'Disetujui');
        if ($head_setuju) {
            $head_id   = (int)$approval['head_user_id'];
            $head_name = $approval['head_user_name'];
            $headRow   = $this->db->select('jabatan')->where('pengguna_id', $head_id)->get('pengguna')->row();
            if ($headRow && !empty($headRow->jabatan)) $head_jabatan = $headRow->jabatan;
        }

        $gm_ttd = 'uploads/file_karyawan/ttd/ttd_' . $head_id . '.png';
        // Lead Auditor yang sekaligus atasan tidak perlu menyetujui dua kali
        if (!$is_hrga && in_array($head_id, [58, 771])) {
            $head_setuju = true;
            foreach ([58, 771] as $aid) {
                $gm_ttd = 'uploads/file_karyawan/ttd/ttd_' . $aid . '.png';
                if (file_exists(FCPATH . $gm_ttd)) break;
            }
        }

        return [
            'auditee_setuju' => $auditee_setuju,
            'head_name'      => $head_name,
            'head_jabatan'   => $head_jabatan,
            'gm_ttd'         => $gm_ttd,
            'has_gm_ttd'     => $head_setuju && file_exists(FCPATH . $gm_ttd),
        ];
    }

    /**
     * Tampilan Cetak Lembar CAPA Resmi ISO 9001:2015 (A4 Standar Dokumen Mutu)
     */
    public function cetak_capa($id = null)
    {
        $user_id = sessPenggunaId();
        if (!$user_id) { redirect(base_url('auth')); return; }

        if (empty($id)) {
            show_404();
            return;
        }

        $year = (int)($this->input->get('tahun') ?: 2026);
        $capa = $this->md_audit_system->getCapaDetail($id, $year);

        if (!$capa) {
            show_error('Data Lembar CAPA tidak ditemukan.', 404);
            return;
        }

        // Cek TTD Digital
        $auditee_ttd = 'uploads/file_karyawan/ttd/ttd_' . $capa['pengguna_id'] . '.png';
        $has_auditee_ttd = file_exists(FCPATH . $auditee_ttd);

        // Jika auditee dari unit HRGA / GA / Novemby, default auditor silangnya adalah Dirangga Madali (ID 106)
        $is_capa_hrga = false;
        $capa_div = strtolower($capa['divisi'] ?? '');
        $capa_uid = (int)($capa['pengguna_id'] ?? 0);
        if (in_array($capa_uid, [58, 771, 29, 69, 744]) || strpos($capa_div, 'hrga') !== false || strpos($capa_div, 'general affair') !== false || (strpos($capa_div, 'hr') !== false && strpos($capa_div, 'legal') !== false)) {
            $is_capa_hrga = true;
        }

        if (!empty($capa['reverified_by'])) {
            $auditor_id = $capa['reverified_by'];
        } else {
            $auditor_id = $is_capa_hrga ? 106 : 58;
        }

        if ($is_capa_hrga && empty($capa['audited_by_name'])) {
            $capa['audited_by_name'] = 'Dirangga Madali (Auditor Silang HRGA)';
        }

        $auditor_ttd = 'uploads/file_karyawan/ttd/ttd_' . $auditor_id . '.png';
        $has_auditor_ttd = file_exists(FCPATH . $auditor_ttd);

        // TTD karyawan dan atasan hanya tercetak setelah disetujui, sama dengan lampiran LHA
        $ttd = $this->_ttdCapaDisetujui($year, $capa['pengguna_id'], $capa['nama_divisi'] ?? '');
        $has_auditee_ttd = $has_auditee_ttd && $ttd['auditee_setuju'];
        $head_name       = $ttd['head_name'];
        $head_jabatan    = $ttd['head_jabatan'];
        $gm_ttd          = $ttd['gm_ttd'];
        $has_gm_ttd      = $ttd['has_gm_ttd'];

        $data = [
            'capa'            => $capa,
            'year'            => $year,
            'auditee_ttd'     => $auditee_ttd,
            'has_auditee_ttd' => $has_auditee_ttd,
            'auditor_ttd'     => $auditor_ttd,
            'has_auditor_ttd' => $has_auditor_ttd,
            'gm_ttd'          => $gm_ttd,
            'has_gm_ttd'      => $has_gm_ttd,
            'head_name'       => $head_name,
            'head_jabatan'    => $head_jabatan,
        ];

        $this->load->view('pages/audit/v_print_capa', $data);
    }

    /**
     * Cetak Rekap Gabungan Seluruh Lembar CAPA per Karyawan (1 TTD Pengesahan)
     */
    public function cetak_capa_karyawan($pengguna_id = null)
    {
        grantAccessFor('all');
        $user_id = (string)sessPenggunaId();
        if (!$user_id) { redirect(base_url('auth')); return; }

        if (empty($pengguna_id)) {
            show_404();
            return;
        }

        $year = (int)($this->input->get('tahun') ?: 2026);
        $all_capa = $this->md_audit_system->getAllCapaList($year, 'all', null);
        $capa_items = array_values(array_filter($all_capa, function($c) use ($pengguna_id) {
            return (int)$c['pengguna_id'] === (int)$pengguna_id;
        }));

        if (empty($capa_items)) {
            show_error('Data Lembar CAPA untuk karyawan ini tidak ditemukan.', 404);
            return;
        }

        $first = $capa_items[0];
        $auditee_ttd = 'uploads/file_karyawan/ttd/ttd_' . (int)$pengguna_id . '.png';
        $has_auditee_ttd = file_exists(FCPATH . $auditee_ttd);

        $capa_div = strtolower($first['nama_divisi'] ?? ($first['divisi'] ?? ''));
        $is_hrga = (in_array((int)$pengguna_id, [58, 771, 29, 69, 744]) || strpos($capa_div, 'hrga') !== false || strpos($capa_div, 'general affair') !== false || (strpos($capa_div, 'hr') !== false && strpos($capa_div, 'legal') !== false));
        $auditor_id   = $is_hrga ? 106 : 58;
        $auditor_name = $is_hrga ? 'Dirangga Madali' : 'Novemby Ardiansyah P.L.';
        $auditor_pos  = $is_hrga ? 'Auditor Silang HRGA (Head of Accounting & Tax)' : 'Lead Auditor Mutu Internal';
        $auditor_ttd  = 'uploads/file_karyawan/ttd/ttd_' . $auditor_id . '.png';
        $has_auditor_ttd = file_exists(FCPATH . $auditor_ttd);

        // TTD karyawan dan atasan hanya tercetak setelah disetujui, sama dengan lampiran LHA
        $ttd = $this->_ttdCapaDisetujui($year, $pengguna_id, $first['nama_divisi'] ?? '');
        $has_auditee_ttd = $has_auditee_ttd && $ttd['auditee_setuju'];
        $head_name       = $ttd['head_name'];
        $head_jabatan    = $ttd['head_jabatan'];
        $gm_ttd          = $ttd['gm_ttd'];
        $has_gm_ttd      = $ttd['has_gm_ttd'];

        $data = [
            'capa_items'      => $capa_items,
            'first'           => $first,
            'year'            => $year,
            'auditee_ttd'     => $auditee_ttd,
            'has_auditee_ttd' => $has_auditee_ttd,
            'auditor_ttd'     => $auditor_ttd,
            'has_auditor_ttd' => $has_auditor_ttd,
            'auditor_name'    => $auditor_name,
            'auditor_pos'     => $auditor_pos,
            'gm_ttd'          => $gm_ttd,
            'has_gm_ttd'      => $has_gm_ttd,
            'head_name'       => $head_name,
            'head_jabatan'    => $head_jabatan,
        ];

        $this->load->view('pages/audit/v_print_capa_karyawan', $data);
    }

    /**
     * AJAX: Simpan Update Lembar CAPA Lengkap oleh Auditor
     */
    public function save_capa_item()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) { echo json_encode(['success' => false, 'message' => 'Akses ditolak.']); return; }

        $item_id  = $this->input->post('item_id');
        $year     = (int)$this->input->post('year');

        if (empty($item_id) || !$year) {
            echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap.']); return;
        }
        if ($this->_akunNovemby() && $this->md_audit_system->isItemNovemby($year, $item_id)) {
            echo json_encode(['success' => false, 'message' => $this->pesanKunciNovemby]); return;
        }

        $auditor_name = sessNama();
        $payload = [
            'nomor_capa'           => $this->input->post('nomor_capa'),
            'kategori_temuan'      => $this->input->post('kategori_temuan'),
            'standar_klausul'      => $this->input->post('standar_klausul'),
            'due_date'             => $this->input->post('due_date'),
            'status_reverifikasi'  => $this->input->post('status_reverifikasi'),
            'catatan_reverifikasi' => $this->input->post('catatan_reverifikasi'),
        ];

        $result = $this->md_audit_system->saveReverifikasiAuditor($item_id, $year, $user_id, $auditor_name, $payload);
        echo json_encode($result);
    }

    /**
     * AJAX: Ingatkan karyawan lewat notifikasi Office untuk mengisi CAPA,
     * atau menandatangani hasil audit jika semuanya sudah selesai.
     */
    public function kirim_notif_capa()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isHrd() || isEksekutif() || isKepalaDivisi() || in_array($user_id, ['1', '106', '743', '744', '29', '69', '58', '33', '23', '54', '107', '771']));
        if (!$isAllowed) { echo json_encode(['success' => false, 'message' => 'Akses ditolak.']); return; }

        $pegawai_id = (string)$this->input->post('pegawai_id');
        $year       = (int)$this->input->post('year');

        $pegawai = null;
        foreach ($year ? $this->md_audit_system->getAuditKinerjaPegawaiList($year) : [] as $peg) {
            if ($peg['pengguna_id'] === $pegawai_id) { $pegawai = $peg; break; }
        }
        if (!$pegawai) { echo json_encode(['success' => false, 'message' => 'Data karyawan tidak ditemukan.']); return; }

        $capa = $this->md_audit_system->getJumlahCapaKaryawan($year, $pegawai_id);
        if ($capa['perlu_diisi'] > 0) {
            $teks = 'Lembar CAPA ' . $year . ': ada ' . $capa['perlu_diisi'] . ' temuan yang perlu Anda isi atau lengkapi. Klik untuk mengisi perbaikannya.';
            $link = 'audit/validasi_temuan?tahun=' . $year;
            $isi  = $capa['perlu_diisi'] . ' lembar CAPA yang perlu diisi';
        } elseif ($capa['menunggu_auditor'] > 0) {
            echo json_encode(['success' => false, 'message' => $capa['menunggu_auditor'] . ' lembar CAPA ' . $pegawai['nama'] . ' sudah diisi dan menunggu verifikasi auditor.']); return;
        } elseif ($pegawai['status_audit_code'] === 'terverifikasi') {
            $ttd = $this->md_audit_system->getTtdAuditee($year, $pegawai_id);
            if ($ttd && $ttd['hasil_hash'] === $pegawai['hasil_hash']) {
                echo json_encode(['success' => false, 'message' => $pegawai['nama'] . ' sudah menandatangani hasil audit dan lembar CAPA.']); return;
            }
            $teks = 'Audit Kinerja ' . $year . ' Anda sudah selesai. Klik untuk memeriksa hasilnya, lalu setujui dan tandatangani.';
            $link = 'audit/kinerja?tahun=' . $year . '&pegawai_id=' . $pegawai_id;
            $isi  = 'permintaan tanda tangan';
        } else {
            echo json_encode(['success' => false, 'message' => 'Tidak ada CAPA yang perlu diisi, dan audit ' . $pegawai['nama'] . ' belum selesai diverifikasi.']); return;
        }

        if (!$this->md_notifikasi->pushInboxNotif((int)$pegawai_id, $teks, $link, (int)$user_id)) {
            echo json_encode(['success' => false, 'message' => 'Notifikasi tidak terkirim. Jika baru saja dikirim, tunggu 1 menit lalu coba lagi.']); return;
        }
        echo json_encode(['success' => true, 'message' => 'Notifikasi ' . $isi . ' terkirim ke akun Office ' . $pegawai['nama'] . '.']);
    }

    /**
     * AJAX: Karyawan yang diaudit menyetujui & menandatangani LHA miliknya sendiri.
     */
    public function save_ttd_auditee()
    {
        header('Content-Type: application/json');
        $user_id = (string)sessPenggunaId();
        if (!$user_id) { echo json_encode(['success' => false, 'message' => 'Tidak terautentikasi.']); return; }

        $year = (int)$this->input->post('year');
        $pegawai = null;
        foreach ($year ? $this->md_audit_system->getAuditKinerjaPegawaiList($year) : [] as $peg) {
            if ($peg['pengguna_id'] === $user_id) { $pegawai = $peg; break; }
        }
        if (!$pegawai) { echo json_encode(['success' => false, 'message' => 'Data audit Anda tidak ditemukan.']); return; }
        if ($pegawai['status_audit_code'] !== 'terverifikasi') {
            echo json_encode(['success' => false, 'message' => 'Audit Anda belum selesai, jadi LHA belum bisa ditandatangani.']); return;
        }
        // Yang disetujui harus sama dengan hasil yang sedang dibaca karyawan
        if ($this->input->post('hasil_hash') !== $pegawai['hasil_hash']) {
            echo json_encode(['success' => false, 'message' => 'Hasil audit baru saja berubah. Muat ulang halaman dan periksa kembali.']); return;
        }
        if (!file_exists(FCPATH . 'uploads/file_karyawan/ttd/ttd_' . $user_id . '.png')) {
            echo json_encode(['success' => false, 'message' => 'Tanda tangan Anda belum ada di Office. Upload dulu di profil Anda, tab Tanda Tangan.']); return;
        }
        if (!$this->md_audit_system->saveTtdAuditee($year, $user_id, $pegawai['hasil_hash'])) {
            echo json_encode(['success' => false, 'message' => 'Gagal menyimpan tanda tangan. Silakan coba lagi.']); return;
        }
        addLog('TTD LHA', 'Menyetujui dan menandatangani hasil audit kinerja ' . $year);
        echo json_encode(['success' => true, 'message' => 'Hasil audit sudah Anda setujui dan tandatangani.']);
    }

    public function save_approval_head()
    {
        header('Content-Type: application/json');
        grantAccessFor('all');

        $base_pimpinan_ids = [1, 23, 29, 33, 54, 55, 56, 58, 69, 75, 77, 94, 105, 106, 107, 743, 744, 747, 755, 769, 771];
        $orig_debug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        $q_atasan_ids = $this->db->distinct()->select('id_atasan')->where('id_atasan >', 0)->get('pengguna');
        if ($q_atasan_ids && $q_atasan_ids->num_rows() > 0) {
            foreach ($q_atasan_ids->result_array() as $qa) {
                if (!empty($qa['id_atasan'])) $base_pimpinan_ids[] = (int)$qa['id_atasan'];
            }
        }
        $allowed_head_ids = array_values(array_unique($base_pimpinan_ids));
        $this->db->db_debug = $orig_debug;

        $user_id = (string)sessPenggunaId();
        $isAllowed = (isAdmin() || isEksekutif() || isKepalaDivisi() || in_array((int)$user_id, $allowed_head_ids));
        if (!$isAllowed) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk menandatangani lembar audit ini.']);
            return;
        }

        $year       = (int)($this->input->post('year') ?: 2026);
        $pegawai_id = (int)$this->input->post('pegawai_id');
        $catatan    = $this->input->post('catatan_head', TRUE);

        // Pejabat yang dipilih oleh pengguna dari dropdown
        $selected_head_id   = (int)$this->input->post('selected_head_id');
        $selected_head_name = $this->input->post('selected_head_name', TRUE);

        if (empty($pegawai_id) || empty($year)) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter pegawai atau tahun tidak valid.']);
            return;
        }

        // Validasi: selected_head_id harus dalam whitelist yang diizinkan
        if ($selected_head_id > 0 && !in_array($selected_head_id, $allowed_head_ids)) {
            echo json_encode(['status' => 'error', 'message' => 'Pejabat penandatangan yang dipilih tidak valid atau tidak memiliki hak tanda tangan.']);
            return;
        }

        // Gunakan selected_head_id/name jika dipilih, fallback ke akun yang sedang login
        $final_head_id   = $selected_head_id > 0 ? $selected_head_id : (int)$user_id;
        $final_head_name = !empty(trim($selected_head_name)) ? trim($selected_head_name) : sessNama();

        // Cari jabatan pejabat yang menandatangani
        $final_head_jabatan = 'Atasan / Head Divisi';
        $headUserRow = @$this->db->select('jabatan')->where('pengguna_id', $final_head_id)->get('pengguna')->row();
        if ($headUserRow && !empty($headUserRow->jabatan)) {
            $final_head_jabatan = $headUserRow->jabatan;
        }

        $now = date('Y-m-d H:i:s');

        $ok = $this->md_audit_system->saveAuditKinerjaApproval($year, $pegawai_id, [
            'status_head'    => 'Disetujui',
            'head_user_id'   => $final_head_id,
            'head_user_name' => $final_head_name,
            'head_signed_at' => $now,
            'head_catatan'   => $catatan
        ]);

        if ($ok) {
            echo json_encode([
                'status'            => 'success',
                'message'           => 'Lembar audit berhasil ditandatangani dan disetujui secara digital.',
                'head_user_name'    => $final_head_name,
                'head_user_id'      => $final_head_id,
                'head_user_jabatan' => $final_head_jabatan,
                'head_signed_at'    => date('d / m / Y', strtotime($now)),
                'ttd_url'           => base_url('uploads/file_karyawan/ttd/ttd_' . $final_head_id . '.png')
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal menyimpan tanda tangan digital Head Divisi.']);
        }
    }

    /**
     * AJAX: Batalkan Persetujuan / TTD Digital Head Divisi
     */
    public function batal_approval_head()
    {
        header('Content-Type: application/json');
        grantAccessFor('all');

        $user_id = (string)sessPenggunaId();
        $base_pimpinan_ids = [1, 23, 29, 33, 54, 55, 56, 58, 69, 75, 77, 94, 105, 106, 107, 743, 744, 747, 755, 769, 771];
        $isAllowed = (isAdmin() || isEksekutif() || isKepalaDivisi() || in_array((int)$user_id, $base_pimpinan_ids));
        if (!$isAllowed) {
            echo json_encode(['status' => 'error', 'message' => 'Anda tidak memiliki hak akses untuk membatalkan persetujuan ini.']);
            return;
        }

        $year = (int)($this->input->post('year') ?: 2026);
        $pegawai_id = (int)$this->input->post('pegawai_id');

        if (empty($pegawai_id) || empty($year)) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter tidak valid.']);
            return;
        }

        $ok = $this->md_audit_system->deleteAuditKinerjaApproval($year, $pegawai_id);
        if ($ok) {
            echo json_encode(['status' => 'success', 'message' => 'Persetujuan TTD Head Divisi berhasil dibatalkan.']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Gagal membatalkan persetujuan.']);
        }
    }

    /**
     * Audit Stock & Gudang Warehouse (Uji Petik Fisik vs Sistem Office/Accurate)
     */
    public function warehouse()
    {
        grantAccessFor('all');
        $user_id = (string)sessPenggunaId();
        if (empty($user_id)) {
            redirect(base_url('auth'));
            return;
        }

        $this->_ensureAuditWarehouseTable();
        $this->_ensureAuditWarehouseFolderTable();
        $this->load->model(['md_barang', 'md_gudang']);

        $year = (int)($this->input->get('tahun') ?: 2026);
        $selected_gudang = $this->input->get('gudang') ?: 'all';

        $gudang_list = $this->md_gudang->getByWhere(['g.status' => 1]);

        // Ambil record audit warehouse yang sudah tersimpan
        $saved_rows = $this->db->get_where('audit_warehouse_records', ['year' => $year])->result_array();
        $saved_map = [];
        foreach ($saved_rows as $sr) {
            $saved_map[$sr['id_barang'] . '_' . $sr['id_gudang']] = $sr;
        }

        $sql = "
            SELECT b.id_barang, b.nama_barang, b.kode_barang, g.id_gudang, g.nama_gudang,
                   COALESCE(SUM(db.current_stock), 0) AS total_stock
            FROM barang b
            JOIN detail_barang db ON db.id_barang = b.id_barang AND db.status = 1
            JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang
            JOIN gudang g ON g.id_gudang = pb.id_gudang AND g.status = 1
            WHERE db.current_stock > 0
        ";
        $params = [];
        if ($selected_gudang !== 'all') {
            $sql .= " AND g.id_gudang = ? ";
            $params[] = (int)$selected_gudang;
        }
        $sql .= " GROUP BY b.id_barang, b.nama_barang, b.kode_barang, g.id_gudang, g.nama_gudang ORDER BY b.nama_barang ASC ";
        $stok_rows = $this->db->query($sql, $params)->result();

        $items = [];
        foreach ($stok_rows as $sr) {
            $qty_sistem = (int)$sr->total_stock;
            $key = $sr->id_barang . '_' . $sr->id_gudang;
            $saved = $saved_map[$key] ?? null;

            $items[] = [
                'id_barang'       => (int)$sr->id_barang,
                'nama_barang'     => $sr->nama_barang ?: '-',
                'kode_barang'     => $sr->kode_barang ?: '',
                'id_gudang'       => (int)$sr->id_gudang,
                'nama_gudang'     => $sr->nama_gudang ?: '-',
                'qty_sistem'      => $qty_sistem,
                'qty_kartu_stok'  => $saved ? $saved['qty_kartu_stok'] : '',
                'qty_fisik'       => $saved ? $saved['qty_fisik'] : '',
                'selisih'         => $saved ? (int)$saved['selisih'] : 0,
                'link_foto_fisik' => $saved ? ($saved['link_foto_fisik'] ?? '') : '',
                'status_audit'    => $saved ? $saved['status_audit'] : 'Belum Diaudit',
                'catatan_audit'   => $saved ? $saved['catatan_audit'] : '',
                'audited_by_name' => $saved ? $saved['audited_by_name'] : '',
                'updated_at'      => $saved ? $saved['updated_at'] : '',
            ];
        }

        $page_data['switch']          = 'kepegawaian';
        $page_data['page_name']       = 'audit/v_audit_warehouse';
        $page_data['page_title']      = 'Audit Stock & Gudang Warehouse ' . $year;
        $page_data['page_desc']       = 'Uji Petik Fisik vs Sistem Office / Kartu Stok (Target Akurasi >= 98%)';
        $page_data['selected_year']   = $year;
        $page_data['selected_gudang']     = $selected_gudang;
        $page_data['gudang_list']         = $gudang_list;
        $gudang_id_folder = ($selected_gudang === 'all') ? 0 : (int)$selected_gudang;
        $folder_row = $this->db->get_where('audit_warehouse_folders', [
            'year'      => $year,
            'id_gudang' => $gudang_id_folder,
        ])->row();

        $page_data['items']               = $items;
        $page_data['folder_link']         = $folder_row ? $folder_row->link_folder : '';
        $hak = $this->_hakAuditWarehouse();
        $page_data['bisa_audit']          = $hak === 'auditor';
        $page_data['bisa_foto']           = $hak !== 'lihat';
        $this->_ensureAuditWarehouseTanggapanTable();
        $page_data['tanggapan']           = $this->_ambilTanggapanWarehouse(['year' => $year]);

        $this->load->view('index', $page_data);
    }

    /**
     * Hak pengguna di Audit Warehouse:
     * 'auditor' = General Affair & Novemby Ardiansyah, ubah semua
     * 'foto'    = tim gudang (Fitri Andriani ID 769, Sinta Kartika, Febrimon), hanya bukti foto dan tanggapan atas catatan auditor
     * 'lihat'   = selain itu, hanya melihat
     */
    private function _hakAuditWarehouse()
    {
        if (isGa()) {
            return 'auditor';
        }
        $nama = (string)sessNama();
        if ((int)sessPenggunaId() === 769 || stripos($nama, 'sinta kartika') !== false || stripos($nama, 'febrimon') !== false) {
            return 'foto';
        }
        return 'lihat';
    }

    public function save_warehouse_item()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() === 'lihat') {
            echo json_encode(['status' => 'error', 'message' => 'Anda hanya bisa melihat Audit Warehouse, tidak bisa mengubahnya.']);
            return;
        }

        $this->_ensureAuditWarehouseTable();

        $year           = (int)($this->input->post('year') ?: 2026);
        $id_barang      = (int)$this->input->post('id_barang');
        $id_gudang      = (int)$this->input->post('id_gudang');
        $nama_barang    = (string)$this->input->post('nama_barang', TRUE);
        $nama_gudang    = (string)$this->input->post('nama_gudang', TRUE);
        $qty_sistem     = (int)$this->input->post('qty_sistem');
        $qty_kartu_stok  = $this->input->post('qty_kartu_stok') !== '' ? (int)$this->input->post('qty_kartu_stok') : null;
        $qty_fisik       = $this->input->post('qty_fisik') !== '' ? (int)$this->input->post('qty_fisik') : null;
        $selisih         = ($qty_fisik !== null) ? ($qty_fisik - $qty_sistem) : 0;
        $link_foto_fisik = trim((string)$this->input->post('link_foto_fisik', TRUE));
        $status_audit    = (string)$this->input->post('status_audit', TRUE);
        $catatan_audit   = (string)$this->input->post('catatan_audit', TRUE);
        $auditor_name    = (string)(sessNama() ?: 'Auditor');

        if (!$id_barang || !$id_gudang) {
            echo json_encode(['status' => 'error', 'message' => 'Parameter barang/gudang tidak valid.']);
            return;
        }

        $exists = $this->db->get_where('audit_warehouse_records', [
            'year'      => $year,
            'id_barang' => $id_barang,
            'id_gudang' => $id_gudang,
        ])->row();

        // Link foto tidak dikirim = tidak diubah di halaman, pertahankan yang tersimpan
        if ($this->input->post('link_foto_fisik') === null && $exists) {
            $link_foto_fisik = (string)$exists->link_foto_fisik;
        }

        if ($this->_hakAuditWarehouse() === 'foto') {
            // Fitri Andriani (ID 769), Sinta Kartika, & Febrimon hanya boleh menambahkan/update link bukti foto fisik barang
            $payload = [
                'nama_barang'     => $nama_barang,
                'nama_gudang'     => $nama_gudang,
                'qty_sistem'      => $qty_sistem,
                'link_foto_fisik' => $link_foto_fisik,
                'updated_at'      => date('Y-m-d H:i:s'),
            ];
            if ($exists) {
                $this->db->where('id', $exists->id)->update('audit_warehouse_records', $payload);
            } else {
                $payload['year']         = $year;
                $payload['id_barang']    = $id_barang;
                $payload['id_gudang']    = $id_gudang;
                $payload['status_audit'] = 'Belum Diaudit';
                $this->db->insert('audit_warehouse_records', $payload);
            }
            echo json_encode(['status' => 'success', 'selisih' => $exists ? (int)$exists->selisih : 0]);
            return;
        }

        $payload = [
            'nama_barang'     => $nama_barang,
            'nama_gudang'     => $nama_gudang,
            'qty_sistem'      => $qty_sistem,
            'qty_kartu_stok'  => $qty_kartu_stok,
            'qty_fisik'       => $qty_fisik,
            'selisih'         => $selisih,
            'link_foto_fisik' => $link_foto_fisik,
            'status_audit'    => $status_audit ?: 'Belum Diaudit',
            'catatan_audit'   => $catatan_audit,
            'audited_by'      => $user_id,
            'audited_by_name' => $auditor_name,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            $this->db->where('id', $exists->id)->update('audit_warehouse_records', $payload);
        } else {
            $payload['year']      = $year;
            $payload['id_barang'] = $id_barang;
            $payload['id_gudang'] = $id_gudang;
            $this->db->insert('audit_warehouse_records', $payload);
        }

        echo json_encode(['status' => 'success', 'selisih' => $selisih, 'audited_by_name' => $auditor_name]);
    }

    public function cetak_warehouse()
    {
        grantAccessFor('all');
        $user_id = (string)sessPenggunaId();
        if (empty($user_id)) {
            redirect(base_url('auth'));
            return;
        }

        $this->_ensureAuditWarehouseTable();
        $this->_ensureAuditWarehouseFolderTable();
        $this->_ensureAuditWarehouseTanggapanTable();
        $year = (int)($this->input->get('tahun') ?: 2026);
        $selected_gudang = $this->input->get('gudang') ?: 'all';

        $this->db->where('year', $year);
        if ($selected_gudang !== 'all') {
            $this->db->where('id_gudang', (int)$selected_gudang);
        }
        $this->db->order_by('nama_barang', 'ASC');
        $records = $this->db->get('audit_warehouse_records')->result_array();

        $gudang_id_folder = ($selected_gudang === 'all') ? 0 : (int)$selected_gudang;
        $folder_row = $this->db->get_where('audit_warehouse_folders', [
            'year'      => $year,
            'id_gudang' => $gudang_id_folder,
        ])->row();

        $data = [
            'year'            => $year,
            'selected_gudang' => $selected_gudang,
            'records'         => $records,
            'tanggapan'       => $this->_ambilTanggapanWarehouse(['year' => $year]),
            'folder_link'     => $folder_row ? $folder_row->link_folder : '',
            'auditor_name'    => sessNama() ?: 'Novemby Ardiansyah Putra Lingga',
        ];
        $this->load->view('pages/audit/v_cetak_audit_warehouse', $data);
    }

    private function _ensureAuditWarehouseTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `audit_warehouse_records` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `year` INT NOT NULL DEFAULT 2026,
                `id_barang` INT NOT NULL,
                `nama_barang` VARCHAR(255) NULL,
                `id_gudang` INT NOT NULL,
                `nama_gudang` VARCHAR(150) NULL,
                `qty_sistem` INT NOT NULL DEFAULT 0,
                `qty_kartu_stok` INT NULL,
                `qty_fisik` INT NULL,
                `selisih` INT NOT NULL DEFAULT 0,
                `link_foto_fisik` TEXT NULL,
                `status_audit` VARCHAR(60) NOT NULL DEFAULT 'Belum Diaudit',
                `catatan_audit` TEXT NULL,
                `audited_by` INT NULL,
                `audited_by_name` VARCHAR(150) NULL,
                `updated_at` DATETIME NULL,
                UNIQUE KEY `uniq_wh_audit` (`year`, `id_barang`, `id_gudang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
        if (!$this->db->field_exists('link_foto_fisik', 'audit_warehouse_records')) {
            $this->db->query("ALTER TABLE `audit_warehouse_records` ADD COLUMN `link_foto_fisik` TEXT NULL AFTER `selisih`");
        }
    }

    private function _ensureAuditWarehouseFolderTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `audit_warehouse_folders` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `year` INT NOT NULL DEFAULT 2026,
                `id_gudang` INT NOT NULL DEFAULT 0,
                `link_folder` TEXT NULL,
                `updated_by_name` VARCHAR(150) NULL,
                `updated_at` DATETIME NULL,
                UNIQUE KEY `uniq_wh_folder` (`year`, `id_gudang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    public function save_warehouse_folder()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() === 'lihat') {
            echo json_encode(['status' => 'error', 'message' => 'Anda hanya bisa melihat Audit Warehouse, tidak bisa mengubahnya.']);
            return;
        }

        $this->_ensureAuditWarehouseFolderTable();
        $year        = (int)($this->input->post('year') ?: 2026);
        $id_gudang   = ($this->input->post('gudang') === 'all' || !$this->input->post('gudang')) ? 0 : (int)$this->input->post('gudang');
        $link_folder = trim((string)$this->input->post('link_folder', TRUE));

        $exists = $this->db->get_where('audit_warehouse_folders', [
            'year'      => $year,
            'id_gudang' => $id_gudang,
        ])->row();

        $payload = [
            'link_folder'     => $link_folder,
            'updated_by_name' => (string)(sessNama() ?: 'User'),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            $this->db->where('id', $exists->id)->update('audit_warehouse_folders', $payload);
        } else {
            $payload['year']      = $year;
            $payload['id_gudang'] = $id_gudang;
            $this->db->insert('audit_warehouse_folders', $payload);
        }

        echo json_encode(['status' => 'success']);
    }

    public function upload_warehouse_photo()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() === 'lihat') {
            echo json_encode(['status' => 'error', 'message' => 'Anda hanya bisa melihat Audit Warehouse, tidak bisa mengubahnya.']);
            return;
        }
        // Release PHP session lock so concurrent photo uploads don't queue behind each other
        session_write_close();

        $year        = (int)($this->input->post('year') ?: 2026);
        $id_barang   = (int)$this->input->post('id_barang');
        $id_gudang   = (int)$this->input->post('id_gudang');
        $nama_barang = (string)$this->input->post('nama_barang', TRUE);
        $nama_gudang = (string)$this->input->post('nama_gudang', TRUE);
        $qty_sistem  = (int)$this->input->post('qty_sistem');

        if (!$id_barang || !$id_gudang || empty($_FILES['foto']['name'])) {
            echo json_encode(['status' => 'error', 'message' => 'File foto atau parameter tidak valid.']);
            return;
        }

        $foto = $this->_simpanFotoWarehouse($_FILES['foto'], 'wh_' . $year . '_' . $id_barang . '_' . $id_gudang . '_' . time());
        if (isset($foto['error'])) {
            echo json_encode(['status' => 'error', 'message' => $foto['error']]);
            return;
        }
        $fileUrl = $foto['url'];

        $exists = $this->db->get_where('audit_warehouse_records', [
            'year'      => $year,
            'id_barang' => $id_barang,
            'id_gudang' => $id_gudang,
        ])->row();

        $payload = [
            'nama_barang'     => $nama_barang,
            'nama_gudang'     => $nama_gudang,
            'qty_sistem'      => $qty_sistem,
            'link_foto_fisik' => $fileUrl,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];

        if ($exists) {
            $this->db->where('id', $exists->id)->update('audit_warehouse_records', $payload);
        } else {
            $payload['year']         = $year;
            $payload['id_barang']    = $id_barang;
            $payload['id_gudang']    = $id_gudang;
            $payload['status_audit'] = 'Belum Diaudit';
            $this->db->insert('audit_warehouse_records', $payload);
        }

        echo json_encode(['status' => 'success', 'url' => $fileUrl]);
    }

    private function _ensureAuditWarehouseTanggapanTable()
    {
        $this->db->query("
            CREATE TABLE IF NOT EXISTS `audit_warehouse_tanggapan` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `year` INT NOT NULL DEFAULT 2026,
                `id_barang` INT NOT NULL,
                `id_gudang` INT NOT NULL,
                `catatan_asal` TEXT NULL,
                `keterangan` TEXT NULL,
                `link_bukti` TEXT NULL,
                `dibuat_oleh` INT NULL,
                `dibuat_nama` VARCHAR(150) NULL,
                `dibuat_pada` DATETIME NULL,
                `hasil` VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
                `balasan_auditor` TEXT NULL,
                `diperiksa_oleh` INT NULL,
                `diperiksa_nama` VARCHAR(150) NULL,
                `diperiksa_pada` DATETIME NULL,
                KEY `idx_wh_tanggapan` (`year`, `id_barang`, `id_gudang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    /**
     * Riwayat tanggapan gudang, dikelompokkan per "id_barang_id_gudang", urut dari yang terlama.
     */
    private function _ambilTanggapanWarehouse($where)
    {
        $rows = $this->db
            ->select('id, id_barang, id_gudang, catatan_asal, keterangan, link_bukti, dibuat_nama, dibuat_pada, hasil, balasan_auditor, diperiksa_nama, diperiksa_pada')
            ->order_by('id', 'ASC')
            ->get_where('audit_warehouse_tanggapan', $where)
            ->result_array();
        $map = [];
        foreach ($rows as $r) {
            $map[$r['id_barang'] . '_' . $r['id_gudang']][] = $r;
        }
        return $map;
    }

    /**
     * Tim gudang menanggapi catatan auditor: foto/link perbaikan dan/atau keterangan stok.
     * Selama belum diperiksa auditor, kiriman berikutnya memperbarui tanggapan yang sama.
     */
    public function kirim_tanggapan_warehouse()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() !== 'foto') {
            echo json_encode(['status' => 'error', 'message' => 'Tanggapan hanya bisa dikirim oleh tim gudang.']);
            return;
        }
        $nama = (string)(sessNama() ?: 'Tim Gudang');
        session_write_close();

        $this->_ensureAuditWarehouseTable();
        $this->_ensureAuditWarehouseTanggapanTable();

        $kunci = [
            'year'      => (int)($this->input->post('year') ?: 2026),
            'id_barang' => (int)$this->input->post('id_barang'),
            'id_gudang' => (int)$this->input->post('id_gudang'),
        ];
        $keterangan = trim((string)$this->input->post('keterangan'));
        $link       = trim((string)$this->input->post('link_bukti'));

        $record = $this->db->get_where('audit_warehouse_records', $kunci)->row();
        $catatan = $record ? trim((string)$record->catatan_audit) : '';
        if (!$record || $record->status_audit === 'Terverifikasi / Sesuai' || ($catatan === '' && $record->status_audit !== 'Temuan / Selisih')) {
            echo json_encode(['status' => 'error', 'message' => 'Barang ini tidak memiliki catatan auditor yang perlu ditanggapi. Muat ulang halaman.']);
            return;
        }
        if (mb_strlen($keterangan) > 2000) {
            echo json_encode(['status' => 'error', 'message' => 'Keterangan maksimal 2000 karakter.']);
            return;
        }
        if ($link !== '' && !preg_match('#^https?://[^\s]+$#i', $link)) {
            echo json_encode(['status' => 'error', 'message' => 'Link harus diawali http:// atau https://']);
            return;
        }
        if (!empty($_FILES['foto']['name'])) {
            $foto = $this->_simpanFotoWarehouse($_FILES['foto'], 'tgp_' . implode('_', $kunci) . '_' . time());
            if (isset($foto['error'])) {
                echo json_encode(['status' => 'error', 'message' => $foto['error']]);
                return;
            }
            $link = $foto['url'];
        }
        if ($keterangan === '' && $link === '') {
            echo json_encode(['status' => 'error', 'message' => 'Isi keterangan, atau lampirkan foto/link perbaikan.']);
            return;
        }

        $payload = [
            'catatan_asal' => $catatan,
            'keterangan'   => $keterangan,
            'link_bukti'   => $link,
            'dibuat_oleh'  => $user_id,
            'dibuat_nama'  => $nama,
            'dibuat_pada'  => date('Y-m-d H:i:s'),
        ];
        $menunggu = $this->db->order_by('id', 'DESC')->get_where('audit_warehouse_tanggapan', $kunci + ['hasil' => 'Menunggu'], 1)->row();
        if ($menunggu) {
            $ok = $this->db->where(['id' => $menunggu->id, 'hasil' => 'Menunggu'])->update('audit_warehouse_tanggapan', $payload);
        } else {
            $ok = $this->db->insert('audit_warehouse_tanggapan', $kunci + $payload);
        }
        if (!$ok) {
            echo json_encode(['status' => 'error', 'message' => 'Tanggapan gagal disimpan.']);
            return;
        }

        $map = $this->_ambilTanggapanWarehouse($kunci);
        echo json_encode(['status' => 'success', 'tanggapan' => reset($map) ?: []]);
    }

    /**
     * Auditor memeriksa tanggapan gudang: diterima (status temuan ikut diperbarui) atau dikembalikan dengan alasan.
     */
    public function periksa_tanggapan_warehouse()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() !== 'auditor') {
            echo json_encode(['status' => 'error', 'message' => 'Tanggapan hanya bisa diperiksa oleh auditor (General Affair).']);
            return;
        }

        $this->_ensureAuditWarehouseTable();
        $this->_ensureAuditWarehouseTanggapanTable();

        $hasil   = (string)$this->input->post('hasil');
        $balasan = trim((string)$this->input->post('balasan'));
        $status  = (string)$this->input->post('status_audit');
        if (!in_array($hasil, ['Diterima', 'Dikembalikan'], true)
            || ($hasil === 'Diterima' && !in_array($status, ['Terverifikasi / Sesuai', 'Observasi', 'Temuan / Selisih'], true))) {
            echo json_encode(['status' => 'error', 'message' => 'Hasil pemeriksaan tidak valid.']);
            return;
        }
        if ($hasil === 'Dikembalikan' && $balasan === '') {
            echo json_encode(['status' => 'error', 'message' => 'Tulis alasannya supaya tim gudang tahu apa yang harus diperbaiki.']);
            return;
        }

        $t = $this->db->get_where('audit_warehouse_tanggapan', ['id' => (int)$this->input->post('id')])->row();
        // dibuat_pada ikut dicocokkan supaya auditor tidak memutuskan isi yang sudah diperbarui gudang
        if (!$t || $t->hasil !== 'Menunggu' || $t->dibuat_pada !== (string)$this->input->post('dibuat_pada')) {
            echo json_encode(['status' => 'error', 'message' => 'Tanggapan ini sudah berubah atau sudah diperiksa. Muat ulang halaman.']);
            return;
        }

        $nama  = (string)(sessNama() ?: 'Auditor');
        $waktu = date('Y-m-d H:i:s');
        $kunci = ['year' => (int)$t->year, 'id_barang' => (int)$t->id_barang, 'id_gudang' => (int)$t->id_gudang];

        $this->db->trans_start();
        $this->db->where(['id' => $t->id, 'hasil' => 'Menunggu'])->update('audit_warehouse_tanggapan', [
            'hasil'           => $hasil,
            'balasan_auditor' => $balasan,
            'diperiksa_oleh'  => $user_id,
            'diperiksa_nama'  => $nama,
            'diperiksa_pada'  => $waktu,
        ]);
        if ($hasil === 'Diterima') {
            $this->db->where($kunci)->update('audit_warehouse_records', [
                'status_audit'    => $status,
                'audited_by'      => $user_id,
                'audited_by_name' => $nama,
                'updated_at'      => $waktu,
            ]);
        }
        $this->db->trans_complete();
        if (!$this->db->trans_status()) {
            echo json_encode(['status' => 'error', 'message' => 'Hasil pemeriksaan gagal disimpan.']);
            return;
        }

        $map = $this->_ambilTanggapanWarehouse($kunci);
        echo json_encode([
            'status'       => 'success',
            'tanggapan'    => reset($map) ?: [],
            'status_audit' => $hasil === 'Diterima' ? $status : null,
        ]);
    }

    /**
     * Barang yang catatannya belum ditanggapi gudang, atau tanggapannya dikembalikan auditor.
     * Aturannya sama dengan tgpKeadaan() di v_audit_warehouse.php, hanya barang yang masih ada stoknya.
     */
    private function _perluDitanggapiWarehouse($year)
    {
        $rows = $this->db->query("
            SELECT r.id_barang, r.id_gudang, r.nama_barang, r.nama_gudang, r.status_audit, r.catatan_audit
            FROM audit_warehouse_records r
            JOIN gudang g ON g.id_gudang = r.id_gudang AND g.status = 1
            WHERE r.year = ? AND r.status_audit <> 'Terverifikasi / Sesuai'
              AND EXISTS (
                  SELECT 1 FROM detail_barang db
                  JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang
                  WHERE db.id_barang = r.id_barang AND pb.id_gudang = r.id_gudang
                    AND db.status = 1 AND db.current_stock > 0
              )
            ORDER BY r.nama_gudang, r.nama_barang
        ", [(int)$year])->result_array();
        $tanggapan = $this->_ambilTanggapanWarehouse(['year' => (int)$year]);

        return array_values(array_filter($rows, function ($r) use ($tanggapan) {
            $catatan = trim((string)$r['catatan_audit']);
            if ($catatan === '' && $r['status_audit'] !== 'Temuan / Selisih') {
                return false;
            }
            $riwayat = $tanggapan[$r['id_barang'] . '_' . $r['id_gudang']] ?? [];
            $t = end($riwayat);
            if (!$t || $t['hasil'] === 'Dikembalikan') {
                return true;
            }
            return $t['hasil'] === 'Diterima' && trim((string)$t['catatan_asal']) !== $catatan;
        }));
    }

    /**
     * Auditor mengingatkan tim gudang lewat notifikasi akun Office: satu ringkasan per orang.
     */
    public function kirim_notif_gudang()
    {
        grantAccessFor('all');
        $user_id = (int)sessPenggunaId();
        if (!$user_id) {
            echo json_encode(['status' => 'error', 'message' => 'Sesi habis, silakan login ulang.']);
            return;
        }
        if ($this->_hakAuditWarehouse() !== 'auditor') {
            echo json_encode(['status' => 'error', 'message' => 'Notifikasi hanya bisa dikirim oleh auditor (General Affair).']);
            return;
        }

        $this->_ensureAuditWarehouseTable();
        $this->_ensureAuditWarehouseTanggapanTable();

        $year   = (int)($this->input->post('year') ?: 2026);
        $barang = $this->_perluDitanggapiWarehouse($year);
        $jumlah = count($barang);
        if ($jumlah === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Tidak ada catatan yang perlu ditanggapi, jadi notifikasi tidak dikirim.']);
            return;
        }

        // Fitri Andriani, Sinta Kartika, Febrimon (lihat Pengajuan_demo::$warehouse_ids)
        $penerima = array_filter(array_map('_getPenggunaContactById', [769, 743, 7]));
        if (!$penerima) {
            echo json_encode(['status' => 'error', 'message' => 'Akun tim gudang tidak ditemukan atau tidak aktif.']);
            return;
        }

        $hasil = [];
        foreach ($penerima as $p) {
            $terkirim = (bool)$this->md_notifikasi->pushInboxNotif(
                (int)$p['id'],
                'Audit Warehouse ' . $year . ': ada ' . $jumlah . ' catatan auditor yang perlu segera ditanggapi. Klik untuk mengirim keterangan atau foto perbaikan.',
                'audit/warehouse?tahun=' . $year . '&tanggapan=perlu',
                $user_id
            );
            $hasil[] = ['nama' => $p['nama'], 'terkirim' => $terkirim];
        }

        echo json_encode(['status' => 'success', 'jumlah' => $jumlah, 'hasil' => $hasil]);
    }

    /**
     * Simpan foto ke uploads/audit_warehouse (maks. 200 KB). Mengembalikan ['url' => ...] atau ['error' => ...].
     */
    private function _simpanFotoWarehouse($file, $baseName)
    {
        $uploadDir = FCPATH . 'uploads/audit_warehouse/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0775, true);
        }

        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION)) ?: 'jpg';
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp', 'jfif', 'heic', 'heif', 'tiff', 'tif', 'avif'];
        if (!in_array($ext, $allowedExt)) {
            if (strpos($file['type'] ?? '', 'image/') !== 0) {
                return ['error' => 'File yang diupload harus berupa gambar/foto.'];
            }
            // Tipe file dikirim browser dan bisa dipalsukan, jadi ekstensi asing (mis. .php) tidak pernah dipakai
            $ext = 'jpg';
        }

        $tmpPath  = $file['tmp_name'];
        $filename = $baseName . '.jpg';
        $destPath = $uploadDir . $filename;

        $maxBytes = 200 * 1024;
        $imgInfo  = @getimagesize($tmpPath);
        if (in_array($ext, ['jpg', 'jpeg']) && $imgInfo && $imgInfo[2] === IMAGETYPE_JPEG && filesize($tmpPath) <= $maxBytes) {
            $compressed = move_uploaded_file($tmpPath, $destPath);
        } else {
            $compressed = $this->_compressImageToMaxKb($tmpPath, $destPath, $ext, 200);
        }
        if (!$compressed) {
            // Fallback jika GD tidak aktif di server
            $filename = $baseName . '.' . $ext;
            if (!move_uploaded_file($tmpPath, $uploadDir . $filename)) {
                return ['error' => 'Gagal menyimpan file foto ke server.'];
            }
        }

        return ['url' => base_url('uploads/audit_warehouse/' . $filename)];
    }

    private function _compressImageToMaxKb($srcPath, $destPath, $ext, $maxKb = 200)
    {
        if (!function_exists('imagecreatetruecolor')) {
            return false;
        }

        $img = null;
        if ($ext === 'jpg' || $ext === 'jpeg' || $ext === 'jfif') {
            $img = @imagecreatefromjpeg($srcPath);
        } elseif ($ext === 'png') {
            $img = @imagecreatefrompng($srcPath);
        } elseif ($ext === 'webp' && function_exists('imagecreatefromwebp')) {
            $img = @imagecreatefromwebp($srcPath);
        } elseif ($ext === 'gif' && function_exists('imagecreatefromgif')) {
            $img = @imagecreatefromgif($srcPath);
        } elseif ($ext === 'bmp' && function_exists('imagecreatefrombmp')) {
            $img = @imagecreatefrombmp($srcPath);
        } elseif ($ext === 'avif' && function_exists('imagecreatefromavif')) {
            $img = @imagecreatefromavif($srcPath);
        }
        if (!$img && function_exists('imagecreatefromstring')) {
            $raw = @file_get_contents($srcPath);
            if ($raw !== false) {
                $img = @imagecreatefromstring($raw);
            }
        }

        if (!$img) {
            return false;
        }

        $w = imagesx($img);
        $h = imagesy($img);
        $maxDim = 1280;
        if ($w > $maxDim || $h > $maxDim) {
            $ratio = min($maxDim / $w, $maxDim / $h);
            $nw = max(1, (int)round($w * $ratio));
            $nh = max(1, (int)round($h * $ratio));
            $resized = imagecreatetruecolor($nw, $nh);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }

        $maxBytes = $maxKb * 1024;
        $quality = 80;
        while ($quality >= 25) {
            @imagejpeg($img, $destPath, $quality);
            clearstatcache(true, $destPath);
            if (file_exists($destPath) && filesize($destPath) <= $maxBytes) {
                break;
            }
            $quality -= 10;
        }

        imagedestroy($img);
        return file_exists($destPath);
    }

    /**
     * Generate Nomor Surat Lembar Hasil Audit (LHA) Unik & Standar ISO per Karyawan
     */
    private function generateNoSuratAudit($selectedPegawai, $pegawaiList = [], $year = 2026)
    {
        if (empty($selectedPegawai)) {
            return "FM-VYM-AUD-01";
        }

        // 1. Tentukan nomor urut unik berdasarkan posisi karyawan di daftar audit
        $seq_num = 1;
        if (!empty($pegawaiList)) {
            foreach ($pegawaiList as $idx => $peg) {
                if ($peg['pengguna_id'] === $selectedPegawai['pengguna_id']) {
                    $seq_num = $idx + 1;
                    break;
                }
            }
        } else if (!empty($selectedPegawai['pengguna_id'])) {
            $seq_num = (int)$selectedPegawai['pengguna_id'];
        }
        $no_urut_str = sprintf('%03d', $seq_num);

        // 2. Kode Perusahaan (VYM vs SGM)
        $is_sgm_entity = (
            strcasecmp($selectedPegawai['divisi'] ?? '', 'SGM') === 0 || 
            in_array((int)$selectedPegawai['pengguna_id'], [743, 68]) ||
            stripos($selectedPegawai['jabatan'] ?? '', 'SGM') !== false ||
            stripos($selectedPegawai['jabatan'] ?? '', 'Gajah Mada') !== false
        );
        $entity_code = $is_sgm_entity ? 'SGM' : 'VYM';

        // 3. Kode Divisi Standar Dokumen ISO
        $div_raw = strtolower(trim($selectedPegawai['divisi'] ?? ''));
        $div_code = 'GEN';
        if (strpos($div_raw, 'hr') !== false || strpos($div_raw, 'ga') !== false) {
            $div_code = 'HRGA';
        } else if (strpos($div_raw, 'akunting') !== false || strpos($div_raw, 'accounting') !== false || strpos($div_raw, 'tax') !== false || strpos($div_raw, 'finance') !== false) {
            $div_code = 'AFT';
        } else if (strpos($div_raw, 'teknisi') !== false) {
            $div_code = 'TEK';
        } else if (strpos($div_raw, 'visilab') !== false) {
            $div_code = 'VISI';
        } else if (strpos($div_raw, 'warehouse') !== false || strpos($div_raw, 'gudang') !== false) {
            $div_code = 'WHS';
        } else if (strpos($div_raw, 'support') !== false) {
            $div_code = 'SUP';
        } else if (strpos($div_raw, 'marketing') !== false) {
            $div_code = 'MKT';
        } else if (strpos($div_raw, 'sgm') !== false) {
            $div_code = 'SGM';
        }

        // 4. Bulan Romawi
        $romawi = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV', 5 => 'V', 6 => 'VI', 7 => 'VII', 8 => 'VIII', 9 => 'IX', 10 => 'X', 11 => 'XI', 12 => 'XII'];
        $current_month = (int)date('n');
        $bulan_romawi = isset($romawi[$current_month]) ? $romawi[$current_month] : 'XI';

        if ($is_sgm_entity && $div_code === 'SGM') {
            return "{$no_urut_str}/LHA-{$entity_code}/{$bulan_romawi}/{$year}";
        }
        return "{$no_urut_str}/LHA-{$entity_code}/{$div_code}/{$bulan_romawi}/{$year}";
    }
}
