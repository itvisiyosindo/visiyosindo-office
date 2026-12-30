<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Po_system extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->library('session');

        // Proteksi login (kecuali akses_dokumen yang memiliki gerbang password sendiri untuk link dari WA)
        $currentMethod = strtolower((string)$this->router->fetch_method());
        if (!sessPenggunaId() && $currentMethod !== 'akses_dokumen') {
            redirect('auth');
        }

        $this->load->model('md_po_system');
        $this->load->model('md_pengguna');
        $this->load->model('Md_member_visiacademy');
    }

    public function id_navbar()
    {
        $from = $this->input->get('from');
        if (in_array($from, ['marketing', 'helpdesk', 'accounting', 'inventory', 'visilab'], true)) {
            $this->session->set_userdata('po_from_nav', $from);
            return $from;
        }

        $session_nav = $this->session->userdata('po_from_nav');
        if (!empty($session_nav)) {
            return $session_nav;
        }

        $referer = $this->input->server('HTTP_REFERER');
        if (!empty($referer)) {
            if (strpos($referer, 'visilab') !== false) {
                $this->session->set_userdata('po_from_nav', 'visilab');
                return 'visilab';
            } elseif (strpos($referer, 'marketing') !== false) {
                $this->session->set_userdata('po_from_nav', 'marketing');
                return 'marketing';
            } elseif (strpos($referer, 'accounting') !== false) {
                $this->session->set_userdata('po_from_nav', 'accounting');
                return 'accounting';
            } elseif (strpos($referer, 'inventory') !== false) {
                $this->session->set_userdata('po_from_nav', 'inventory');
                return 'inventory';
            } elseif (strpos($referer, 'helpdesk') !== false) {
                $this->session->set_userdata('po_from_nav', 'helpdesk');
                return 'helpdesk';
            }
        }

        $ctx = $this->_getCurrentUserContext();
        if (($ctx['can_admin_visilab'] || $ctx['can_mgr_visilab']) && !isAdmin() && !isCRO()) {
            return 'visilab';
        }
        // Jika pengguna divisi marketing, default ke marketing
        if (isTeamMarketing() && !isAdmin() && !isCRO()) {
            return 'marketing';
        }
        if (function_exists('isAccountingUser') && isAccountingUser() && !isAdmin() && !isCRO()) {
            return 'accounting';
        }
        if (function_exists('isAdminInventory') && isAdminInventory() && !isAdmin() && !isCRO()) {
            return 'inventory';
        }

        return 'helpdesk';
    }

    /**
     * Ambil profil & hak akses role pengguna aktif sekali per request (termasuk Admin Visilab & Manager Visilab Bu Mega)
     */
    private function _getCurrentUserContext()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }

        $myId = (int)sessPenggunaId();
        $row  = $this->db->select('p.pengguna_id, p.nama, p.jabatan, p.level, p.id_divisi, d.nama as nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.pengguna_id', $myId)
            ->limit(1)
            ->get()
            ->row();

        $my_nama    = $row->nama ?? 'Staf';
        $my_jabatan = $row->jabatan ?? '';
        $my_level   = $row->level ?? '';
        $my_divisi  = $row->nama_divisi ?? '';

        $can_cro = (
            isAdmin() ||
            (function_exists('isCRO') && isCRO()) ||
            in_array($myId, [1, 72, 725, 755, 778], true) ||
            stripos($my_jabatan, 'CRO') !== false ||
            stripos($my_jabatan, 'Customer Relationship') !== false ||
            stripos($my_jabatan, 'Customer Care') !== false
        );
        $can_acc = (
            isAdmin() ||
            (function_exists('isAccountingUser') && isAccountingUser()) ||
            stripos($my_jabatan, 'Accounting') !== false ||
            stripos($my_jabatan, 'Finance') !== false
        );
        $can_pajak = (
            isAdmin() ||
            (function_exists('isAccountingUser') && isAccountingUser()) ||
            $myId === 64 ||
            stripos($my_jabatan, 'Tax') !== false ||
            stripos($my_jabatan, 'Pajak') !== false
        );
        $can_gm = (
            isAdmin() ||
            (function_exists('isEksekutif') && isEksekutif()) ||
            stripos($my_jabatan, 'General Manager') !== false ||
            stripos($my_jabatan, 'Direktur') !== false ||
            stripos($my_jabatan, 'Director') !== false ||
            $my_level == 'Hrd'
        );
        // shortcut: akses warehouse untuk Febrimon memakai pola nama karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila ada duplikat nama
        $can_gudang = (
            (function_exists('isGudangUser') && isGudangUser()) ||
            (function_exists('isAdminInventory') && isAdminInventory()) ||
            stripos($my_jabatan, 'Gudang') !== false ||
            stripos($my_jabatan, 'Warehouse') !== false ||
            stripos($my_jabatan, 'Logistik') !== false ||
            stripos($my_jabatan, 'Inventory') !== false ||
            stripos($my_jabatan, 'PJT') !== false ||
            stripos($my_divisi, 'Gudang') !== false ||
            stripos($my_divisi, 'Warehouse') !== false ||
            stripos($my_divisi, 'Logistik') !== false ||
            stripos($my_divisi, 'Inventory') !== false ||
            stripos($my_nama, 'Febrimon') !== false
        );
        // shortcut: deteksi Admin Visilab memakai ID 754/75/83 + jabatan/divisi Visilab karena DB produksi tidak dapat dicek lokal; kunci ke ID tetap jika diperlukan
        $can_mgr_visilab = (
            isAdmin() ||
            $myId === 75 ||
            stripos($my_jabatan, 'Head of Visilab') !== false ||
            stripos($my_jabatan, 'Manager Visilab') !== false ||
            stripos($my_jabatan, 'Manajer Visilab') !== false ||
            stripos($my_jabatan, 'Manager Puncak') !== false
        );
        $can_admin_visilab = (
            isAdmin() ||
            in_array($myId, [754, 75, 83], true) ||
            (function_exists('isSukma') && isSukma()) ||
            stripos($my_jabatan, 'Visilab') !== false ||
            stripos($my_divisi, 'Visilab') !== false
        );
        // Team Accounting / Senior Finance (Pak Dirangga ID 106/107 & Accounting) untuk approval pembayaran Lunas / DP
        $can_senior_finance = (
            isAdmin() ||
            in_array($myId, [106, 107], true) ||
            stripos($my_jabatan, 'Head of Accounting') !== false ||
            stripos($my_jabatan, 'Senior Finance') !== false ||
            stripos($my_jabatan, 'Senior Accounting') !== false ||
            stripos($my_jabatan, 'Accounting') !== false ||
            stripos($my_jabatan, 'Finance') !== false ||
            (function_exists('isAccountingUser') && isAccountingUser())
        );

        // shortcut: izin update progres pengiriman Card 3B untuk Sinta Kartika & Budi Pradikno memakai pola nama karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila ada duplikat nama
        $can_update_pengiriman = (
            $can_gudang ||
            $can_cro ||
            isAdmin() ||
            stripos($my_nama, 'Sinta Kartika') !== false ||
            stripos($my_nama, 'Budi Pradikno') !== false
        );

        // shortcut: deteksi PIC Teknisi / Head of Technician memakai ID 755 (Arifa) & 770 (Yuliannisa) + pola jabatan karena DB produksi tidak dicek lokal; kunci ke pengguna_id tetap bila berubah
        $can_teknisi_approver = (
            isAdmin() ||
            in_array($myId, [755, 770], true) ||
            $can_admin_visilab ||
            $can_mgr_visilab ||
            (function_exists('isKepalaDivisi') && isKepalaDivisi()) ||
            stripos($my_jabatan, 'Head of Tech') !== false ||
            stripos($my_jabatan, 'Head Tech') !== false ||
            stripos($my_jabatan, 'Teknisi') !== false ||
            stripos($my_jabatan, 'Technician') !== false ||
            stripos($my_jabatan, 'After Sales') !== false ||
            stripos($my_divisi, 'Teknisi') !== false ||
            stripos($my_divisi, 'After Sales') !== false ||
            stripos($my_nama, 'Arifa') !== false ||
            stripos($my_nama, 'Yuliannisa') !== false
        );

        $cached = [
            'id'                    => $myId,
            'nama'                  => $my_nama,
            'jabatan'               => $my_jabatan,
            'level'                 => $my_level,
            'nama_divisi'           => $my_divisi,
            'is_admin'              => isAdmin(),
            'can_cro'               => $can_cro,
            'can_acc'               => $can_acc,
            'can_pajak'             => $can_pajak,
            'can_gm'                => $can_gm,
            'can_gudang'            => $can_gudang,
            'can_update_pengiriman' => $can_update_pengiriman,
            'can_admin_visilab'     => $can_admin_visilab,
            'can_mgr_visilab'       => $can_mgr_visilab,
            'can_senior_finance'    => $can_senior_finance,
            'can_teknisi_approver'  => $can_teknisi_approver,
        ];
        return $cached;
    }

    /**
     * Daftar pilihan pengaju PO (termasuk Muhammad Tamrin Visilab & Nurdiansyah Visilab).
     */
    private function getPengajuList()
    {
        $this->load->model('Md_omset_marketing');
        $out = [];
        foreach (Md_omset_marketing::getPoPengajuOptions() as $grp) {
            $out[] = (object)[
                'pengguna_id' => (string)$grp['pengguna_id'],
                'nama'        => $grp['nama'],
                'jabatan'     => $grp['jabatan'],
            ];
        }
        return $out;
    }

    private function parseSalesFilter($raw)
    {
        $s = trim((string)$raw);
        if ($s === '') {
            return null;
        }
        if (in_array($s, ['105_visilab', '745_visilab'], true)) {
            return $s;
        }
        $n = (int)$s;
        return $n > 0 ? $n : null;
    }

        /**
     * Halaman Utama: Daftar PO Masuk
     */
    public function index()
    {
        $status_filter = $this->input->get('status');
        if (!in_array($status_filter, ['menunggu_kroscek', 'sesuai', 'revisi', 'ditolak'])) {
            $status_filter = null;
        }

        $status_proses_filter = $this->input->get('status_proses');
        if (!in_array($status_proses_filter, ['BELUM DI PROSES', 'PROSES SEBAGIAN', 'SUDAH DI PROSES', 'HOLD / INDENT', 'HOLD PENDING', 'MENUNGGU PEMBAYARAN', 'DITOLAK', 'DIBATALKAN'], true)) {
            $status_proses_filter = null;
        }

        $release_wh_filter = $this->input->get('release_wh');
        if (!in_array($release_wh_filter, ['belum_release', 'all_released', 'released', 'diproses_gudang', 'dalam_pengiriman', 'terkirim', 'ticketing', 'instalasi'], true)) {
            $release_wh_filter = null;
        }

        $jalur_filter = $this->input->get('jalur');
        if (!in_array($jalur_filter, ['visilab', 'reguler'], true)) {
            $jalur_filter = null;
        }

        $sales_filter = $this->parseSalesFilter($this->input->get('sales'));
        $tgl_awal     = $this->input->get('tgl_awal');
        $tgl_akhir    = $this->input->get('tgl_akhir');

        $bulan_filter = $this->input->get('bulan');
        if (!empty($bulan_filter)) {
            $bulan_filter = str_pad((string)intval($bulan_filter), 2, '0', STR_PAD_LEFT);
            if ((int)$bulan_filter < 1 || (int)$bulan_filter > 12) {
                $bulan_filter = null;
            }
        } else {
            $bulan_filter = null;
        }

        $tahun_filter = $this->input->get('tahun');
        if (!empty($tahun_filter)) {
            $tahun_filter = intval($tahun_filter);
            if ($tahun_filter < 2000 || $tahun_filter > 2100) {
                $tahun_filter = null;
            }
        } else {
            $tahun_filter = null;
        }

        $page_data['po_list']           = $this->md_po_system->getAllPo($status_filter, $status_proses_filter, $sales_filter, $tgl_awal, $tgl_akhir, $bulan_filter, $tahun_filter, $release_wh_filter, $jalur_filter);
        $page_data['stats']             = $this->md_po_system->getStatistik($bulan_filter, $tahun_filter, $sales_filter);
        $page_data['cur_status']        = $status_filter;
        $page_data['cur_status_proses'] = $status_proses_filter;
        $page_data['cur_release_wh']    = $release_wh_filter;
        $page_data['cur_jalur']         = $jalur_filter;
        $page_data['cur_sales']         = $sales_filter;
        $page_data['cur_tgl_awal']      = $tgl_awal;
        $page_data['cur_tgl_akhir']     = $tgl_akhir;
        $page_data['cur_bulan']         = $bulan_filter;
        $page_data['cur_tahun']         = $tahun_filter;
        $page_data['from_nav']          = $this->input->get('from') ?: $this->session->userdata('po_from_nav');
        $page_data['tahun_list']        = $this->md_po_system->getTahunPoList();

        // Ambil list sales untuk filter/cetak
        $page_data['sales_list'] = $this->getPengajuList();

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $myId       = (int)sessPenggunaId();
        $page_data['my_jabatan']  = $my_jabatan;
        $page_data['can_kroscek'] = (isAdmin() || isCRO() || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false);
        $page_data['can_cro']     = $page_data['can_kroscek'];
        $ctx = $this->_getCurrentUserContext();
        $page_data['can_gudang']                   = $ctx['can_gudang'];
        $canManageDocPw                            = $this->_canManageDocPasswords($ctx);
        $canViewKhususDocPw                        = $this->_canViewKhususDocPassword($ctx);
        $includePlainTiers                         = $canViewKhususDocPw ? ['khusus', 'umum'] : ['umum'];
        $docPwSettings                             = $this->md_po_system->getDocPasswordSettings($includePlainTiers);
        if (!$canViewKhususDocPw) {
            $docPwSettings['khusus'] = null;
        }
        $page_data['can_manage_doc_password']      = $canManageDocPw;
        $page_data['can_view_khusus_doc_password'] = $canViewKhususDocPw;
        $page_data['doc_password_settings']        = $docPwSettings;

        $page_data['page_name']  = 'po/v_po_list';
        $page_data['page_title'] = 'Daftar PO Masuk';
        $page_data['page_desc']  = 'Penerimaan & Kroscek PO Customer';
        $page_data['switch']     = $this->id_navbar();

        $this->load->view('index', $page_data);
    }

    /**
     * Ambil gabungan data customer dari tabel `customer` (Inventory) dan `pelanggan` (Data Pelanggan Helpdesk/Marketing)
     */
    private function getMergedCustomerData()
    {
        $this->db->select('id_customer, nama_customer, alamat_customer, contact');
        $this->db->from('customer');
        $this->db->where('status', 1);
        $this->db->order_by('nama_customer', 'ASC');
        $customer_rows = $this->db->get()->result();

        $this->db->select('id_pelanggan, identitas_pelanggan, alamat, kota, provinsi, npwp, pengiriman_dokumen, alamat_pengiriman_dokumen, kontak, cpname');
        $this->db->from('pelanggan');
        $this->db->group_start();
            $this->db->where('status', 1);
            $this->db->or_where('status', '1');
            $this->db->or_where('status IS NULL', null, false);
        $this->db->group_end();
        $this->db->order_by('identitas_pelanggan', 'ASC');
        $pelanggan_rows = $this->db->get()->result();

        $normalizeName = function ($str) {
            $s = strtolower(trim((string)$str));
            $alnum = preg_replace('/[^a-z0-9]/', '', $s);
            return $alnum !== '' ? $alnum : preg_replace('/\s+/', ' ', $s);
        };

        $merged = [];
        $byNormName = [];

        foreach ($customer_rows as $c) {
            $nama = trim($c->nama_customer ?? '');
            if ($nama === '') continue;
            $key = $normalizeName($nama);
            if (isset($byNormName[$key])) {
                $existing = $byNormName[$key];
                if ($existing->alamat_customer === '' && trim($c->alamat_customer ?? '') !== '') {
                    $existing->alamat_customer = trim($c->alamat_customer);
                }
                if ($existing->contact === '' && trim($c->contact ?? '') !== '') {
                    $existing->contact = trim($c->contact);
                }
                continue;
            }
            $item = (object)[
                'option_value'              => (string)$c->id_customer,
                'id_customer'               => $c->id_customer,
                'id_pelanggan'              => '',
                'nama_customer'             => $nama,
                'alamat_customer'           => trim($c->alamat_customer ?? ''),
                'contact'                   => trim($c->contact ?? ''),
                'npwp'                      => '',
                'cpname'                    => '',
                'alamat_pengiriman_dokumen' => '',
                'source'                    => 'customer'
            ];
            $merged[] = $item;
            $byNormName[$key] = $item;
        }

        foreach ($pelanggan_rows as $pl) {
            $namaPl = trim($pl->identitas_pelanggan ?? '');
            if ($namaPl === '') continue;
            $key = $normalizeName($namaPl);

            $alamatPl = trim($pl->alamat ?? '');
            if ($alamatPl === '' && (!empty($pl->kota) || !empty($pl->provinsi))) {
                $alamatPl = trim(($pl->kota ?? '') . (!empty($pl->provinsi) ? ', ' . $pl->provinsi : ''), ', ');
            }

            $kontakPl = trim($pl->kontak ?? '');
            $cpPl     = trim($pl->cpname ?? '');
            $contactCombined = '';
            if ($cpPl !== '' && $kontakPl !== '' && $kontakPl !== '0') {
                $contactCombined = $cpPl . ' (' . $kontakPl . ')';
            } elseif ($kontakPl !== '' && $kontakPl !== '0') {
                $contactCombined = $kontakPl;
            } elseif ($cpPl !== '') {
                $contactCombined = $cpPl;
            }

            if (isset($byNormName[$key])) {
                $existing = $byNormName[$key];
                $existing->id_pelanggan = $pl->id_pelanggan;
                if ($existing->alamat_customer === '' && $alamatPl !== '') {
                    $existing->alamat_customer = $alamatPl;
                }
                if ($existing->contact === '' && $contactCombined !== '') {
                    $existing->contact = $contactCombined;
                }
                if (!empty($pl->npwp)) {
                    $existing->npwp = trim($pl->npwp);
                }
                if ($cpPl !== '') {
                    $existing->cpname = $cpPl;
                }
                if (!empty($pl->alamat_pengiriman_dokumen)) {
                    $existing->alamat_pengiriman_dokumen = trim($pl->alamat_pengiriman_dokumen);
                }
            } else {
                $newItem = (object)[
                    'option_value'              => 'PLG-' . $pl->id_pelanggan,
                    'id_customer'               => '',
                    'id_pelanggan'              => $pl->id_pelanggan,
                    'nama_customer'             => $namaPl,
                    'alamat_customer'           => $alamatPl,
                    'contact'                   => $contactCombined,
                    'npwp'                      => trim($pl->npwp ?? ''),
                    'cpname'                    => $cpPl,
                    'alamat_pengiriman_dokumen' => trim($pl->alamat_pengiriman_dokumen ?? ''),
                    'source'                    => 'pelanggan'
                ];
                $merged[] = $newItem;
                $byNormName[$key] = $newItem;
            }
        }

        usort($merged, function ($a, $b) {
            return strcasecmp($a->nama_customer, $b->nama_customer);
        });

        return [
            'customer_list'  => $merged,
            'pelanggan_list' => $pelanggan_rows
        ];
    }

    /**
     * Form Input PO Baru
     */
    public function tambah()
    {
        // 1. Ambil gabungan data master customer & data pelanggan
        $custData = $this->getMergedCustomerData();
        $page_data['customer_list']  = $custData['customer_list'];
        $page_data['customers']      = $custData['customer_list'];
        $page_data['pelanggan_list'] = $custData['pelanggan_list'];

        // 2. Ambil master barang (barang) dari inventory
        $this->db->select('id_barang, nama_barang, tipe, kode_barang');
        $this->db->from('barang');
        $this->db->where('status', 1);
        $this->db->order_by('nama_barang', 'ASC');
        $page_data['barang_list'] = $this->db->get()->result();

        // 3. Ambil data sales/marketing
        $page_data['sales_list'] = $this->getPengajuList();

        // 4. Ambil data member & prospek pending Visiyosindo Afiliasi
        $page_data['afiliator_list']         = $this->Md_member_visiacademy->getActiveMembers();
        $page_data['pending_afiliasi_deals'] = $this->Md_member_visiacademy->getPendingDealsForPo();

        $page_data['kode_masuk_auto'] = $this->md_po_system->generateKodeMasuk();

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['current_user'] = is_array($user) ? $user[0] : $user;

        $page_data['page_name']  = 'po/v_po_form';
        $page_data['page_title'] = 'Input PO Masuk';
        $page_data['page_desc']  = 'Penerimaan Dokumen Purchase Order Customer';
        $page_data['switch']     = $this->id_navbar();

        $this->load->view('index', $page_data);
    }

    /**
     * Form Edit / Revisi PO
     */
    public function edit($id_encrypted)
    {
        $id_po = decrypt($id_encrypted);
        $po    = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $approverFinal = !empty($po->is_proses_visilab) ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
            $this->session->set_flashdata('error', 'Data PO No. ' . $po->no_po . ' sudah disetujui oleh ' . $approverFinal . ' dan tidak dapat diedit lagi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Ambil gabungan data master customer & data pelanggan
        $custData = $this->getMergedCustomerData();
        $page_data['customer_list']  = $custData['customer_list'];
        $page_data['customers']      = $custData['customer_list'];
        $page_data['pelanggan_list'] = $custData['pelanggan_list'];

        // Ambil master barang dari inventory
        $this->db->select('id_barang, nama_barang, tipe, kode_barang');
        $this->db->from('barang');
        $this->db->where('status', 1);
        $this->db->order_by('nama_barang', 'ASC');
        $page_data['barang_list'] = $this->db->get()->result();

        // Ambil data pengaju aktif
        $page_data['sales_list'] = $this->getPengajuList();

        // Ambil data member & prospek pending Visiyosindo Afiliasi
        $page_data['afiliator_list']         = $this->Md_member_visiacademy->getActiveMembers($po->id_member_afiliasi ?? null);
        $page_data['pending_afiliasi_deals'] = $this->Md_member_visiacademy->getPendingDealsForPo($po->id_po, $po->id_deal_afiliasi ?? null);

        $page_data['kode_masuk_auto'] = $po->kode_masuk ?: $this->md_po_system->generateKodeMasuk();
        $page_data['po_edit']         = $po;
        $page_data['items_edit']      = $this->md_po_system->getItemsByPoId($id_po);
        $page_data['id_encrypt']      = $id_encrypted;

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $page_data['current_user'] = is_array($user) ? $user[0] : $user;

        $page_data['page_name']  = 'po/v_po_form';
        $page_data['page_title'] = 'Edit / Revisi PO Masuk';
        $page_data['page_desc']  = 'Perbaikan Data PO No: ' . $po->no_po;
        $page_data['switch']     = $this->id_navbar();

        $this->load->view('index', $page_data);
    }

    /**
     * Simpan Data PO Baru atau Simpan Perubahan Revisi PO
     */
    public function simpan()
    {
        $id_po_edit_enc  = trim($this->input->post('id_po_edit') ?? '');
        $id_po_edit      = !empty($id_po_edit_enc) ? decrypt($id_po_edit_enc) : null;
        $po_existing     = !empty($id_po_edit) ? $this->md_po_system->getPoById($id_po_edit) : null;

        if ($po_existing && in_array(strtolower(trim($po_existing->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $approverFinal = !empty($po_existing->is_proses_visilab) ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
            $this->session->set_flashdata('error', 'Data PO No. ' . $po_existing->no_po . ' sudah disetujui oleh ' . $approverFinal . ' dan tidak dapat diedit lagi!');
            redirect('po_system/detail/' . $id_po_edit_enc);
            return;
        }

        $no_po           = trim($this->input->post('no_po'));
        $tanggal_po      = $this->input->post('tanggal_po');
        $tanggal_terima  = $this->input->post('tanggal_terima') ?: date('Y-m-d');
        
        $raw_id_cust     = trim($this->input->post('id_customer') ?? '');
        $id_pelanggan    = $this->input->post('id_pelanggan') ? intval($this->input->post('id_pelanggan')) : null;
        $id_customer     = null;
        if (strpos($raw_id_cust, 'PLG-') === 0) {
            $id_pelanggan = intval(substr($raw_id_cust, 4)) ?: $id_pelanggan;
        } elseif (is_numeric($raw_id_cust) && intval($raw_id_cust) > 0) {
            $id_customer = intval($raw_id_cust);
        }
        $nama_customer   = trim($this->input->post('nama_customer'));
        $alamat_customer = trim($this->input->post('alamat_customer'));
        $npwp_customer   = trim($this->input->post('npwp_customer'));
        
        $alamat_pengiriman  = trim($this->input->post('alamat_pengiriman'));
        $pic_penerima_nama  = trim($this->input->post('pic_penerima_nama'));
        $pic_penerima_nohp  = trim($this->input->post('pic_penerima_nohp'));
        $pic_penagihan_nama = trim($this->input->post('pic_penagihan_nama'));
        $pic_penagihan_nohp = trim($this->input->post('pic_penagihan_nohp'));
        
        $sistem_pembayaran  = $this->input->post('sistem_pembayaran') ?: 'Cash';
        $cicilan_dp_tipe    = in_array($this->input->post('cicilan_dp_tipe'), ['persen', 'nominal'], true) ? $this->input->post('cicilan_dp_tipe') : 'persen';
        $cicilan_dp_persen  = floatval(str_replace(['.', ','], ['', '.'], $this->input->post('cicilan_dp_persen') ?? 0));
        $cicilan_dp_nominal = floatval(str_replace(['.', ','], ['', '.'], $this->input->post('cicilan_dp_nominal') ?? 0));
        $cicilan_kali       = intval($this->input->post('cicilan_kali') ?? 0);
        
        $sistem_perpajakan  = $this->input->post('sistem_perpajakan') ?: 'PPN';
        $no_npwp_ktp        = trim($this->input->post('no_npwp_ktp'));
        $info_pengiriman_faktur = $this->input->post('info_pengiriman_faktur') ?: 'DIMUKA';
        
        $dokumen_pembayaran_tipe   = $this->input->post('dokumen_pembayaran_tipe') ?: 'Hardfile';
        $dokumen_dilampirkan_raw   = $this->input->post('dokumen_dilampirkan');
        $dokumen_dilampirkan       = is_array($dokumen_dilampirkan_raw) ? implode(', ', $dokumen_dilampirkan_raw) : trim($dokumen_dilampirkan_raw ?? '');
        $alamat_pengiriman_dokumen = trim($this->input->post('alamat_pengiriman_dokumen'));
        
        $ongkir_ditanggung  = $this->input->post('ongkir_ditanggung') ?: 'PERUSAHAAN';
        $nominal_ongkir     = ($ongkir_ditanggung === 'CUSTOMER')
            ? floatval(str_replace(['.', ','], ['', '.'], $this->input->post('nominal_ongkir') ?? 0))
            : 0;
        
        $link_po_customer   = trim($this->input->post('link_po_customer'));
        $link_penawaran     = trim($this->input->post('link_penawaran'));
        $link_approval_harga= trim($this->input->post('link_approval_harga'));
        
        $raw_id_sales     = trim((string)$this->input->post('id_sales'));
        $is_sales_visilab = (stripos($raw_id_sales, '_visilab') !== false);
        $id_sales         = $raw_id_sales !== '' ? (int)$raw_id_sales : 0;
        $nama_sales       = trim($this->input->post('nama_sales'));
        $keterangan      = trim($this->input->post('keterangan'));

        $id_member_afiliasi    = (int)$this->input->post('id_member_afiliasi');
        $raw_persen_af         = $this->input->post('persen_komisi_afiliasi');
        $persen_komisi_afiliasi = ($raw_persen_af === null || trim((string)$raw_persen_af) === '')
            ? 2.0
            : (float)str_replace(',', '.', trim((string)$raw_persen_af));
        $selected_deal_afiliasi = (int)$this->input->post('id_deal_afiliasi');

        if (empty($no_po) || empty($tanggal_po)) {
            $this->session->set_flashdata('error', 'Nomor PO dan Tanggal PO wajib diisi!');
            redirect($po_existing ? ('po_system/edit/' . $id_po_edit_enc) : 'po_system/tambah');
            return;
        }

        // Handle upload berkas atau link file PO
        $file_po = $po_existing ? ($po_existing->file_po ?? '') : '';
        $link_external = !empty($link_po_customer) ? $link_po_customer : trim($this->input->post('link_file_po'));
        if (!empty($_FILES['file_po']['name'])) {
            $upload_dir = FCPATH . 'uploads/po/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0775, true);
            }
            @chmod($upload_dir, 0775);

            $config = [
                'upload_path'   => $upload_dir,
                'allowed_types' => 'pdf|jpg|jpeg|png',
                'max_size'      => 10240, // 10MB
                'encrypt_name'  => TRUE,
            ];

            $this->load->library('upload', $config);
            $this->upload->initialize($config);
            if ($this->upload->do_upload('file_po')) {
                $upload_data = $this->upload->data();
                $file_po = base_url('uploads/po/' . $upload_data['file_name']);
            } else {
                $this->session->set_flashdata('error', 'Upload Berkas Gagal: ' . $this->upload->display_errors('', ''));
                redirect($po_existing ? ('po_system/edit/' . $id_po_edit_enc) : 'po_system/tambah');
                return;
            }
        } elseif (!empty($link_external)) {
            $file_po = $link_external;
        }

        // Hitung total nominal dari item-item
        $items_raw          = $this->input->post('items');
        $nominal_subtotal   = 0;
        $items_data         = [];

        if (!empty($items_raw) && is_array($items_raw)) {
            foreach ($items_raw as $item) {
                $nama_barang = trim($item['nama_barang'] ?? '');
                if (empty($nama_barang)) continue;

                $id_barang   = !empty($item['id_barang']) ? intval($item['id_barang']) : null;
                $tipe_barang = trim($item['tipe_barang'] ?? '');
                $qty         = max(1, floatval($item['qty'] ?? 1));
                $satuan      = trim($item['satuan'] ?? 'Unit');
                $harga       = floatval(str_replace(['.', ','], ['', '.'], $item['harga'] ?? 0));
                $total       = $qty * $harga;
                $nominal_subtotal += $total;

                $items_data[] = [
                    'id_barang'    => $id_barang,
                    'nama_barang'  => $nama_barang,
                    'tipe_barang'  => $tipe_barang,
                    'qty'          => $qty,
                    'satuan'       => $satuan,
                    'harga_satuan' => $harga,
                    'total_harga'  => $total,
                    'catatan'      => trim($item['catatan'] ?? '')
                ];
            }
        }

        // Jika subtotal kosong tapi nominal_po manual diisi
        $nominal_manual = floatval(str_replace(['.', ','], ['', '.'], $this->input->post('nominal_po') ?? 0));
        if ($nominal_subtotal <= 0 && $nominal_manual > 0) {
            $nominal_subtotal = $nominal_manual;
        }

        // Hitung PPN / Pajak jika sistem perpajakan PPN atau ENDORSEMENT (PPh 11%)
        $nominal_ppn = 0;
        if (in_array($sistem_perpajakan, ['PPN', 'ENDORSEMENT'])) {
            $nominal_ppn = round($nominal_subtotal * 0.11, 2);
        }

        // Hitung Total Akhir = Subtotal + Pajak + Ongkir
        $nominal_total_akhir = $nominal_subtotal + $nominal_ppn + $nominal_ongkir;

        // Sinkronisasi Uang Muka (DP) Persen <-> Nominal jika sistem pembayaran Cicilan
        if ($sistem_pembayaran === 'Cicilan') {
            if ($cicilan_dp_tipe === 'nominal') {
                if ($nominal_total_akhir > 0 && $cicilan_dp_nominal > 0) {
                    $cicilan_dp_persen = round(($cicilan_dp_nominal / $nominal_total_akhir) * 100, 2);
                }
            } else {
                if ($nominal_total_akhir > 0 && $cicilan_dp_persen > 0) {
                    $cicilan_dp_nominal = round(($cicilan_dp_persen / 100) * $nominal_total_akhir, 2);
                }
            }
        } else {
            $cicilan_dp_tipe    = 'persen';
            $cicilan_dp_persen  = 0;
            $cicilan_dp_nominal = 0;
            $cicilan_kali       = 0;
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_pembuat = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Marketing');
        $jabatan_pembuat = is_array($user) ? ($user[0]->jabatan ?? '') : ($user->jabatan ?? '');

        // PO Visilab wajib dicentang manual di form; tidak ditebak dari kata kunci item/pengaju (kasus PO-202612-023).
        $is_visilab = $this->input->post('is_visilab') ? 1 : 0;
        if ($po_existing && !empty($po_existing->is_proses_visilab)) {
            $is_visilab = 1;
        }
        $nowDt = date('Y-m-d H:i:s');

        if ($po_existing) {
            $was_hold_pending = (($po_existing->cro_status ?? '') === 'hold_pending' || strtoupper(trim((string)($po_existing->status_proses ?? ''))) === 'HOLD PENDING');
            $was_cro_paused   = ($was_hold_pending || Md_po_system::isCroTimerPaused($po_existing));
            $data_update = [
                'no_po'                    => $no_po,
                'tanggal_po'               => $tanggal_po,
                'tanggal_terima'           => $tanggal_terima,
                'id_pelanggan'             => $id_pelanggan,
                'id_customer'              => $id_customer,
                'nama_customer'            => $nama_customer,
                'alamat_customer'          => $alamat_customer,
                'npwp_customer'            => $npwp_customer,
                'alamat_pengiriman'        => $alamat_pengiriman,
                'pic_penerima_nama'        => $pic_penerima_nama,
                'pic_penerima_nohp'        => $pic_penerima_nohp,
                'pic_penagihan_nama'       => $pic_penagihan_nama,
                'pic_penagihan_nohp'       => $pic_penagihan_nohp,
                'sistem_pembayaran'        => $sistem_pembayaran,
                'cicilan_dp_tipe'          => $cicilan_dp_tipe,
                'cicilan_dp_persen'        => $cicilan_dp_persen,
                'cicilan_dp_nominal'       => $cicilan_dp_nominal,
                'cicilan_kali'             => $cicilan_kali,
                'sistem_perpajakan'        => $sistem_perpajakan,
                'no_npwp_ktp'              => $no_npwp_ktp,
                'info_pengiriman_faktur'   => $info_pengiriman_faktur,
                'dokumen_pembayaran_tipe'  => $dokumen_pembayaran_tipe,
                'dokumen_dilampirkan'      => $dokumen_dilampirkan,
                'alamat_pengiriman_dokumen'=> $alamat_pengiriman_dokumen,
                'ongkir_ditanggung'        => $ongkir_ditanggung,
                'nominal_subtotal'         => $nominal_subtotal,
                'nominal_ppn'              => $nominal_ppn,
                'nominal_ongkir'           => $nominal_ongkir,
                'nominal_total_akhir'      => $nominal_total_akhir,
                'nominal_po'               => $nominal_total_akhir ?: $nominal_subtotal,
                'link_po_customer'         => $link_po_customer,
                'link_penawaran'           => $link_penawaran,
                'link_approval_harga'      => $link_approval_harga,
                'file_po'                  => $file_po,
                'id_sales'                 => !empty($id_sales) ? $id_sales : $po_existing->id_sales,
                'nama_sales'               => !empty($nama_sales) ? $nama_sales : $po_existing->nama_sales,
                'keterangan'               => $keterangan,
                'is_visilab'               => $is_visilab,
                'updated_at'               => $nowDt
            ];

            // Setiap kali PO diedit/direvisi, wajib approval ulang dari awal (CRO -> ACC -> Pajak -> GM)
            $status_baru = 'menunggu_kroscek';
            $data_update['status']        = $status_baru;
            $data_update['status_proses'] = 'BELUM DI PROSES';
            $data_update['cro_status']    = null;
            $data_update['cro_date']      = null;
            $data_update['acc_status']    = null;
            $data_update['acc_date']      = null;
            $data_update['pajak_status']  = null;
            $data_update['pajak_date']    = null;
            $data_update['gm_status']     = null;
            $data_update['gm_date']       = null;

            // Jika sebelumnya dijeda (HOLD PENDING / HOLD INDENT / REVISI), jalankan kembali timer CRO dari akumulasi sebelumnya
            if ($was_cro_paused) {
                $data_update['cro_timer_started_at'] = $nowDt;
                $data_update['cro_timer_paused_at']  = null;
            } elseif (empty($po_existing->cro_timer_started_at)) {
                $data_update['cro_timer_started_at'] = $po_existing->created_at ?: $nowDt;
            }

            $afSync = $this->_syncPoToAfiliasi(
                (int)$po_existing->id_po,
                $po_existing->kode_masuk ?: ('PO#' . $po_existing->id_po),
                $no_po,
                $nama_customer,
                $items_data,
                $nominal_subtotal,
                $keterangan,
                $id_member_afiliasi,
                $persen_komisi_afiliasi,
                $selected_deal_afiliasi,
                (int)($po_existing->id_deal_afiliasi ?? 0),
                (int)($po_existing->id_member_afiliasi ?? 0)
            );
            $data_update = array_merge($data_update, $afSync);

            $this->md_po_system->updatePo($po_existing->id_po, $data_update);

            if (!empty($items_data)) {
                $this->md_po_system->deleteItems($po_existing->id_po);
                foreach ($items_data as &$it) {
                    $it['id_po'] = $po_existing->id_po;
                }
                $this->md_po_system->insertItems($items_data);
            }

            $prevElapsedH = round(((int)($po_existing->cro_timer_elapsed_sec ?? 0)) / 3600, 2);
            $logEditMsg = $was_hold_pending
                ? 'Dokumen PO dilengkapi oleh ' . $nama_pembuat . ' — Status kembali menunggu kroscek CRO & Timer CRO berjalan kembali (akumulasi sebelumnya: ' . $prevElapsedH . ' jam kerja)'
                : 'Data PO diedit/direvisi oleh ' . $nama_pembuat . ' (Approval di-reset untuk verifikasi ulang mulai dari tahap CRO)';

            $this->md_po_system->addLog(
                $po_existing->id_po,
                $po_existing->status,
                $status_baru,
                $logEditMsg,
                sessPenggunaId(),
                $nama_pembuat
            );

            // Kirim notifikasi WA pengajuan ulang / kelengkapan dokumen PO
            $po_revised = $this->md_po_system->getPoById($po_existing->id_po);
            waPoProgressGroup([
                'po'            => $po_revised,
                'stage'         => $was_hold_pending ? 'dokumen_lengkap' : 'baru',
                'action_by'     => $nama_pembuat,
                'action_status' => $was_hold_pending ? 'dokumen_lengkap' : 'baru',
                'link'          => base_url('po_system/detail/' . $id_po_edit_enc)
            ]);

            $this->session->set_flashdata(
                'success',
                $was_hold_pending
                    ? 'Dokumen PO No. ' . $no_po . ' telah dilengkapi! Timer CRO berjalan kembali dan PO siap dikroscek CRO.'
                    : 'Perubahan Data PO No. ' . $no_po . ' berhasil disimpan dan diajukan ulang untuk approval mulai dari tahap CRO!'
            );
            redirect('po_system/detail/' . $id_po_edit_enc);
            return;
        }

        $kode_masuk = $this->md_po_system->generateKodeMasuk();

        $data_insert = [
            'kode_masuk'               => $kode_masuk,
            'no_po'                    => $no_po,
            'tanggal_po'               => $tanggal_po,
            'tanggal_terima'           => $tanggal_terima,
            'id_pelanggan'             => $id_pelanggan,
            'id_customer'              => $id_customer,
            'nama_customer'            => $nama_customer,
            'alamat_customer'          => $alamat_customer,
            'npwp_customer'            => $npwp_customer,
            'alamat_pengiriman'        => $alamat_pengiriman,
            'pic_penerima_nama'        => $pic_penerima_nama,
            'pic_penerima_nohp'        => $pic_penerima_nohp,
            'pic_penagihan_nama'       => $pic_penagihan_nama,
            'pic_penagihan_nohp'       => $pic_penagihan_nohp,
            'sistem_pembayaran'        => $sistem_pembayaran,
            'cicilan_dp_tipe'          => $cicilan_dp_tipe,
            'cicilan_dp_persen'        => $cicilan_dp_persen,
            'cicilan_dp_nominal'       => $cicilan_dp_nominal,
            'cicilan_kali'             => $cicilan_kali,
            'sistem_perpajakan'        => $sistem_perpajakan,
            'no_npwp_ktp'              => $no_npwp_ktp,
            'info_pengiriman_faktur'   => $info_pengiriman_faktur,
            'dokumen_pembayaran_tipe'  => $dokumen_pembayaran_tipe,
            'dokumen_dilampirkan'      => $dokumen_dilampirkan,
            'alamat_pengiriman_dokumen'=> $alamat_pengiriman_dokumen,
            'ongkir_ditanggung'        => $ongkir_ditanggung,
            'nominal_subtotal'         => $nominal_subtotal,
            'nominal_ppn'              => $nominal_ppn,
            'nominal_ongkir'           => $nominal_ongkir,
            'nominal_total_akhir'      => $nominal_total_akhir,
            'nominal_po'               => $nominal_total_akhir ?: $nominal_subtotal,
            'link_po_customer'         => $link_po_customer,
            'link_penawaran'           => $link_penawaran,
            'link_approval_harga'      => $link_approval_harga,
            'file_po'                  => $file_po,
            'id_sales'                 => !empty($id_sales) ? $id_sales : sessPenggunaId(),
            'nama_sales'               => !empty($nama_sales) ? $nama_sales : $nama_pembuat,
            'keterangan'               => $keterangan,
            'is_visilab'               => $is_visilab,
            'cro_timer_elapsed_sec'    => 0,
            'cro_timer_started_at'     => $nowDt,
            'cro_timer_paused_at'      => null,
            'id_member_afiliasi'       => null,
            'persen_komisi_afiliasi'   => 2.00,
            'id_deal_afiliasi'         => null,
            'status'                   => 'menunggu_kroscek',
            'status_proses'            => 'BELUM DI PROSES',
            'created_by'               => sessPenggunaId(),
            'created_at'               => $nowDt
        ];

        $id_po = $this->md_po_system->insertPo($data_insert);

        // Insert items jika ada
        if (!empty($items_data)) {
            foreach ($items_data as &$it) {
                $it['id_po'] = $id_po;
            }
            $this->md_po_system->insertItems($items_data);
        }

        // Sinkronisasi otomatis ke Visiyosindo Afiliasi (status awal Pending) jika afiliator dipilih
        if ($id_member_afiliasi > 0) {
            $afSync = $this->_syncPoToAfiliasi(
                (int)$id_po,
                $kode_masuk,
                $no_po,
                $nama_customer,
                $items_data,
                $nominal_subtotal,
                $keterangan,
                $id_member_afiliasi,
                $persen_komisi_afiliasi,
                $selected_deal_afiliasi,
                0,
                0
            );
            $this->md_po_system->updatePo($id_po, $afSync);
        }

        // Catat log
        $this->md_po_system->addLog($id_po, null, 'menunggu_kroscek', 'PO baru diinput oleh ' . $nama_pembuat, sessPenggunaId(), $nama_pembuat);

        // Notifikasi WA Progres Approval ke Grup Marketing
        $po_new = $this->md_po_system->getPoById($id_po);
        waPoProgressGroup([
            'po'            => $po_new,
            'stage'         => 'baru',
            'action_by'     => !empty($nama_sales) ? $nama_sales : $nama_pembuat,
            'action_status' => 'baru',
            'link'          => base_url('po_system/detail/' . encrypt($id_po))
        ]);

        $this->session->set_flashdata('success', 'Data PO No. ' . $no_po . ' (' . $kode_masuk . ') berhasil diinput dan sedang menunggu kroscek CRO!');
        redirect('po_system/detail/' . encrypt($id_po));
    }

        /**
     * Halaman Detail & Kroscek PO
     */
    public function detail($id_encrypted)
    {
        $id_po = decrypt($id_encrypted);
        $po    = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        if (Md_po_system::shouldHidePoNominalForUser($po, sessPenggunaId(), isTeamMarketing(), (isAdmin() || isCRO() || isEksekutif()))) {
            $this->session->set_flashdata('error', 'Detail PO Penjualan Kantor tidak dapat diakses oleh Marketing.');
            redirect('po_system');
            return;
        }

        $page_data['po']         = $po;
        $page_data['items']      = $this->md_po_system->getItemsByPoId($id_po);
        $page_data['logs']       = $this->md_po_system->getLogsByPoId($id_po);
        $page_data['id_encrypt'] = $id_encrypted;

        $ctx = $this->_getCurrentUserContext();
        $page_data['my_jabatan'] = $ctx['jabatan'];

        // Otorisasi Tahapan Approval (Reguler vs Alur Proses PO Visilab)
        $is_proses_visilab  = !empty($po->is_proses_visilab);
        $has_visilab_hint   = Md_po_system::hasPoVisilabHint($po, $page_data['items']);

        $can_gudang = $ctx['can_gudang'];
        $visilab_ops = [];
        if (!empty($po->visilab_ops_json)) {
            $decodedOps = json_decode($po->visilab_ops_json, true);
            if (is_array($decodedOps)) {
                $visilab_ops = $decodedOps;
            }
        }
        $suggested_visilab_jenis = !empty($po->visilab_jenis)
            ? $po->visilab_jenis
            : Md_po_system::detectVisilabJenis($page_data['items'], $po->keterangan ?? '');

        $is_owner_mkt = (isTeamMarketing() || $ctx['id'] === (int)($po->id_sales ?? 0) || $ctx['id'] === (int)($po->created_by ?? 0));

        $page_data['is_proses_visilab']          = $is_proses_visilab;
        $page_data['has_visilab_item_hint']      = $has_visilab_hint;
        $page_data['visilab_jenis_effective']    = $suggested_visilab_jenis;
        $page_data['visilab_ops']                = $visilab_ops;
        $page_data['can_gudang']                 = $can_gudang;
        $page_data['can_cro']                    = $ctx['can_cro'];
        $page_data['can_acc']                    = $ctx['can_acc'];
        $page_data['can_pajak']                  = $ctx['can_pajak'];
        $page_data['can_gm']                     = $ctx['can_gm'];
        $page_data['can_admin_visilab']          = $ctx['can_admin_visilab'];
        $page_data['can_mgr_visilab']            = $ctx['can_mgr_visilab'];
        $page_data['can_senior_finance']         = $ctx['can_senior_finance'];
        $page_data['can_switch_visilab']         = $ctx['can_cro'] || (($po->cro_status ?? '') === 'sesuai' && ($po->acc_status ?? '') !== 'sesuai' && ($ctx['can_acc'] || $ctx['can_admin_visilab']));
        $page_data['can_stage2']                 = $is_proses_visilab ? $ctx['can_admin_visilab'] : $ctx['can_acc'];
        $page_data['can_stage4']                 = $is_proses_visilab ? $ctx['can_mgr_visilab'] : $ctx['can_gm'];
        $page_data['can_terbit_pi']              = $is_proses_visilab ? ($ctx['can_admin_visilab'] || $ctx['can_cro']) : ($ctx['can_acc'] || $ctx['can_cro']);
        $page_data['can_upload_bukti_bayar']     = ($ctx['can_cro'] || $ctx['can_admin_visilab'] || $ctx['can_senior_finance'] || $is_owner_mkt);
        $page_data['can_update_visilab_ops']     = ($ctx['can_admin_visilab'] || $ctx['can_mgr_visilab'] || $ctx['can_cro'] || $can_gudang || $ctx['can_senior_finance'] || $is_owner_mkt);
        $page_data['can_upload_doc']             = ($ctx['can_cro'] || $ctx['can_acc'] || $ctx['can_pajak'] || $ctx['can_gm'] || $ctx['can_admin_visilab'] || $ctx['can_mgr_visilab'] || $can_gudang);
        $page_data['can_update_inden']           = ($ctx['can_cro'] || $ctx['can_gm'] || $can_gudang || $ctx['can_acc'] || $ctx['can_admin_visilab'] || $ctx['can_mgr_visilab']);
        $page_data['is_payment_pending_finance'] = Md_po_system::isPaymentProofPendingFinance($po);
        $page_data['is_payment_approved']        = Md_po_system::isPaymentProofApproved($po);
        $page_data['payment_approval_jenis']     = Md_po_system::getPaymentApprovalJenis($po);
        $page_data['payment_approval_label']     = Md_po_system::getPaymentApprovalLabel($po);

        $isCancelledPo      = Md_po_system::isPoCancelled($po);
        $isRejected         = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || $isCancelledPo);
        $curRelStatus       = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $releaseMeta        = Md_po_system::getReleaseMeta($po);
        $relTarget          = $releaseMeta['target'];
        $isGmApproved       = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $isWaitingPay       = Md_po_system::isWaitingPayment($po);
        $isPaymentBlockedWh = Md_po_system::isPaymentBlockingWarehouse($po);
        $isVisilabJasa      = ($is_proses_visilab && $suggested_visilab_jenis === 'jasa');
        $isTldPo            = ($is_proses_visilab && in_array($suggested_visilab_jenis, ['tld', 'tld_soca'], true));
        $isTldKtpComplete   = Md_po_system::isTldKtpComplete($po);
        $cancelUnpaidCheck  = Md_po_system::canCancelUnpaidPo($po, $ctx);
        $revisiPostGmCheck  = Md_po_system::canRevisiPostGmPo($po, $ctx);

        $page_data['is_cancelled_po']        = $isCancelledPo;
        $page_data['can_cancel_unpaid_po']   = !empty($cancelUnpaidCheck['allowed']);
        $page_data['can_revisi_post_gm']     = !empty($revisiPostGmCheck['allowed']);
        $page_data['release_meta']           = $releaseMeta;
        $page_data['can_teknisi_approver']   = !empty($ctx['can_teknisi_approver']);
        $page_data['linked_tiket']           = !empty($po->release_tiket_id) ? $this->md_po_system->getLinkedTiketById($po->release_tiket_id) : null;
        $page_data['linked_jadwal']          = !empty($po->release_jadwal_id) ? $this->md_po_system->getLinkedJadwalById($po->release_jadwal_id) : null;
        $page_data['is_waiting_payment']     = $isWaitingPay;
        $page_data['is_payment_blocking_wh'] = $isPaymentBlockedWh;
        $page_data['is_visilab_jasa']        = $isVisilabJasa;
        $page_data['is_tld_po']              = $isTldPo;
        $page_data['is_tld_ktp_complete']    = $isTldKtpComplete;
        $page_data['requires_payment']       = Md_po_system::isRequiresPaymentBeforeProcess($po);
        $page_data['cro_active_wait_hours']  = Md_po_system::getCroActiveWaitHours($po, null, $page_data['logs']);
        $page_data['is_cro_paused']          = Md_po_system::isCroTimerPaused($po);

        // Release CRO mendukung Warehouse (PO Barang) dan Ticketing / Instalasi (PO Jasa + mode perapian arsip)
        $page_data['can_release_wh']         = ($page_data['can_cro'] && ($po->cro_status ?? '') === 'sesuai' && !$isRejected && (!$isTldPo || $isTldKtpComplete));
        $page_data['can_update_pengiriman']  = ($ctx['can_update_pengiriman'] && $relTarget === 'warehouse' && !$isRejected && !$isPaymentBlockedWh && !$isVisilabJasa && ($curRelStatus !== 'belum_release' || $isGmApproved));
        $page_data['can_update_release_jasa'] = (in_array($relTarget, ['ticketing', 'instalasi'], true) && $curRelStatus !== 'belum_release' && !$isRejected && ($ctx['can_teknisi_approver'] || $ctx['can_cro'] || isAdmin()));
        $page_data['count_indent']     = $this->md_po_system->countIndentItems($id_po);
        $page_data['indent_items']     = $this->md_po_system->getIndentItemsByPoId($id_po);
        $docTier = Md_po_system::getInvoicePasswordTier($po);
        $page_data['doc_password_tier']       = $docTier;
        $page_data['is_doc_marketing_blocked'] = $this->_isMarketingBlockedForTier($docTier);

        $page_data['page_name']  = 'po/v_po_detail';
        $page_data['page_title'] = 'Detail & Kroscek PO';
        $page_data['page_desc']  = 'PO No: ' . $po->no_po . ' (' . $po->kode_masuk . ')';
        $page_data['switch']     = $this->id_navbar();

        $this->load->view('index', $page_data);
    }

    /**
     * Aksi CRO: Menandai barang PO sebagai Unit Visilab & mengirim pemberitahuan proses ke Grup Visilab
     * (atau mengembalikan ke jalur reguler sebelum diproses Admin Visilab)
     */
    public function alihkan_ke_visilab()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx = $this->_getCurrentUserContext();
        $can_reroute_stage2 = (($po->cro_status ?? '') === 'sesuai' && ($po->acc_status ?? '') !== 'sesuai' && ($ctx['can_acc'] || $ctx['can_admin_visilab']));
        if (!$ctx['can_cro'] && !$can_reroute_stage2) {
            $this->session->set_flashdata('error', 'Hanya CRO, Admin Visilab/Accounting (saat menunggu tahap 2), atau Administrator yang berhak mengalihkan jalur proses PO Visilab!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $isRejected = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
        $isLocked   = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        if ($isRejected || $isLocked) {
            $this->session->set_flashdata('error', 'PO ini sudah terkunci / ditolak sehingga jalur proses tidak dapat diubah lagi.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $aksi      = trim((string)$this->input->post('aksi')) ?: 'aktifkan';
        $nowDt     = date('Y-m-d H:i:s');
        $nama_user = $ctx['nama'];
        $myId      = $ctx['id'];

        if ($aksi === 'batalkan') {
            if (($po->acc_status ?? '') === 'sesuai') {
                $this->session->set_flashdata('error', 'PO sudah diverifikasi Admin Visilab sehingga tidak dapat dikembalikan ke jalur reguler.');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
            $this->md_po_system->updatePo($id_po, [
                'is_proses_visilab'   => 0,
                'visilab_notified_at' => null,
                'visilab_notified_by' => null,
                'updated_at'          => $nowDt,
            ]);
            $this->md_po_system->addLog(
                $id_po,
                $po->status,
                $po->status,
                "CRO ({$nama_user}) mengembalikan jalur proses PO ke alur reguler (Accounting ➔ Pajak ➔ GM)",
                $myId,
                $nama_user
            );
            $this->session->set_flashdata('success', 'Jalur PO berhasil dikembalikan ke alur reguler (Accounting ➔ Pajak ➔ GM).');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $catatan_cro         = trim((string)$this->input->post('cro_catatan'));
        $cek_stok_post       = trim((string)$this->input->post('cro_cek_stok'));
        $alasan_terlambat    = trim((string)$this->input->post('cro_alasan_terlambat'));
        $was_cro_sesuai      = (($po->cro_status ?? '') === 'sesuai');

        $visilab_jenis_post = trim((string)$this->input->post('visilab_jenis'));
        if (!in_array($visilab_jenis_post, ['jasa', 'barang', 'tld', 'tld_soca'], true)) {
            $itemsCur = $this->md_po_system->getItemsByPoId($id_po);
            $visilab_jenis_post = !empty($po->visilab_jenis)
                ? $po->visilab_jenis
                : Md_po_system::detectVisilabJenis($itemsCur, $po->keterangan ?? '');
        }

        $existingOps = [];
        if (!empty($po->visilab_ops_json)) {
            $dec = json_decode($po->visilab_ops_json, true);
            if (is_array($dec)) $existingOps = $dec;
        }
        $cust_tipe_post = trim((string)$this->input->post('customer_tipe'));
        if (in_array($cust_tipe_post, ['swasta', 'rsud'], true)) {
            $existingOps['customer_tipe'] = $cust_tipe_post;
        }
        $sp_status_post = trim((string)$this->input->post('sp_status'));
        if (in_array($sp_status_post, ['belum', 'ecatalog', 'manual_ttd'], true)) {
            $existingOps['sp_status'] = $sp_status_post;
        }

        // Validasi ketat SOP Visilab (Swasta wajib Cash, TLD Swasta wajib Cash, RSUD Tempo wajib SP, RSUD TLD wajib KTP User)
        $visRuleErr = Md_po_system::validateVisilabCroRules(
            $po,
            $visilab_jenis_post,
            $existingOps['customer_tipe'] ?? '',
            $existingOps['sp_status'] ?? 'belum',
            Md_po_system::isTldKtpComplete($po)
        );
        if ($visRuleErr !== null) {
            $this->session->set_flashdata('error', $visRuleErr);
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $data_update = [
            'is_visilab'          => 1,
            'is_proses_visilab'   => 1,
            'visilab_jenis'       => $visilab_jenis_post,
            'visilab_notified_at' => $nowDt,
            'visilab_notified_by' => $myId,
            'visilab_ops_json'    => !empty($existingOps) ? json_encode($existingOps) : $po->visilab_ops_json,
            'updated_at'          => $nowDt,
        ];

        // Jika CRO langsung klik pemberitahuan dari bagian barang sebelum mengisi modal CRO, otomatis selesaikan tahap CRO agar Admin Visilab bisa langsung memproses
        if (!$was_cro_sesuai) {
            $is_after_revisi = ($po->status === 'revisi' && ($po->cro_status ?? '') === 'revisi');
            $po_logs_vis     = $this->md_po_system->getLogsByPoId($id_po);
            $cro_wait_hours  = Md_po_system::getCroActiveWaitHours($po, $nowDt, $po_logs_vis);
            if (!$is_after_revisi && $cro_wait_hours > 2.0 && $alasan_terlambat === '') {
                $this->session->set_flashdata('error', 'Waktu respon CRO telah melebihi 2 jam kerja (' . $cro_wait_hours . ' jam). Mohon isi alasan keterlambatan sebelum mengirim pemberitahuan ke Grup Visilab!');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }

            $timer_elapsed_new  = max(0, (int)($po->cro_timer_elapsed_sec ?? 0));
            $timer_started_new  = !empty($po->cro_timer_started_at) ? $po->cro_timer_started_at : ($po->created_at ?? $nowDt);
            $was_already_paused = Md_po_system::isCroTimerPaused($po);
            if (!$was_already_paused && !empty($timer_started_new)) {
                $segH = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($timer_started_new, $nowDt) : 0.0;
                $timer_elapsed_new += (int)round($segH * 3600);
            }

            $stokVal = in_array($cek_stok_post, ['STOK READY WAREHOUSE', 'PROSES SEBAGIAN'], true)
                ? $cek_stok_post
                : ($po->cro_cek_stok ?: 'STOK READY WAREHOUSE');

            $data_update['cro_cek_data']          = $po->cro_cek_data ?: 'SUDAH LENGKAP';
            $data_update['cro_cek_piutang']       = $po->cro_cek_piutang ?: 'TIDAK';
            $data_update['cro_cek_stok']          = $stokVal;
            $data_update['cro_status']            = 'sesuai';
            $data_update['cro_user_id']           = $myId;
            $data_update['cro_date']              = $nowDt;
            $data_update['cro_timer_elapsed_sec'] = $timer_elapsed_new;
            $data_update['cro_timer_started_at']  = $nowDt;
            $data_update['cro_timer_paused_at']   = null;
            $data_update['status']                = 'sesuai';
            $data_update['status_proses']         = ($stokVal === 'PROSES SEBAGIAN') ? 'PROSES SEBAGIAN' : 'BELUM DI PROSES';

            if ($alasan_terlambat !== '') {
                $data_update['cro_alasan_terlambat'] = $alasan_terlambat;
            }

            if ($stokVal === 'STOK READY WAREHOUSE') {
                $this->db->set('status_item', 'ready');
                $this->db->set('qty_ready', 'qty', FALSE);
                $this->db->set('tanggal_ready', date('Y-m-d'));
                $this->db->where('id_po', $id_po)->update('po_masuk_item');
            }
        }

        if ($catatan_cro !== '') {
            $data_update['cro_catatan'] = $catatan_cro;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = "CRO ({$nama_user}) menandai barang unit Visilab & mengirim pemberitahuan proses ke Grup Visilab (Alur: Admin Visilab ➔ Faktur Pajak Pak Azhari ➔ Approval Manager Visilab Bu Mega)";
        if ($catatan_cro !== '') {
            $logMsg .= " | Catatan: " . $catatan_cro;
        }
        $this->md_po_system->addLog($id_po, $po->status, 'sesuai', $logMsg, $myId, $nama_user);

        // Kirim notifikasi in-app Office ke Admin Visilab
        $po_updated = $this->md_po_system->getPoById($id_po);
        $visUsers   = $this->md_po_system->getAdminVisilabUsers();
        $visIds     = [];
        foreach ($visUsers as $vu) {
            $visIds[] = (int)$vu->pengguna_id;
        }
        if (!empty($visIds)) {
            $noPoLabel = $po_updated->no_po ?: $po_updated->kode_masuk;
            $namaCust  = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');
            $this->md_po_system->sendInAppNotif(
                $visIds,
                $id_po,
                $id_encrypted,
                "[PROSES PO VISILAB] CRO ({$nama_user}) meneruskan PO {$noPoLabel} ({$namaCust}) ke Visilab. Mohon Admin Visilab cek administrasi & proses Invoice.",
                $myId
            );
        }

        // Kirim notifikasi WA ke Grup Visilab & Grup Marketing (+ WA personal ke Admin Visilab)
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        waPoProgressGroup([
            'po'                => $po_updated,
            'stage'             => 'visilab_dispatch',
            'action_by'         => $nama_user,
            'action_status'     => 'sesuai',
            'is_proses_visilab' => 1,
            'cro_catatan'       => $po_updated->cro_catatan ?? '',
            'indent_items'      => $indent_items,
            'link'              => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Pemberitahuan berhasil dikirim ke Grup Visilab & Marketing! PO kini mengikuti alur Visilab (Admin Visilab ➔ Pak Azhari ➔ Manager Visilab Bu Mega).');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Verifikasi Tahap 1: Approval CRO
     */
    public function verifikasi_cro()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $approverFinal = !empty($po->is_proses_visilab) ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh ' . $approverFinal . ' dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: 'CRO';
        $myId       = $ctx['id'];
        $can_cro    = $ctx['can_cro'];

        if (!$can_cro) {
            $this->session->set_flashdata('error', 'Hanya CRO atau Administrator yang memiliki hak akses untuk approval tahap CRO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $cro_cek_data        = $this->input->post('cro_cek_data');
        $cro_cek_piutang     = $this->input->post('cro_cek_piutang');
        $cro_link_approval_po= trim($this->input->post('cro_link_approval_po'));
        $cro_cek_stok        = $this->input->post('cro_cek_stok');
        $cro_link_pjb        = trim($this->input->post('cro_link_pjb'));
        $cro_link_approval_po_doc = trim($this->input->post('cro_link_approval_po_doc'));
        $cro_catatan         = trim($this->input->post('cro_catatan'));
        $cro_status          = $this->input->post('cro_status');
        $cro_alasan_terlambat = trim($this->input->post('cro_alasan_terlambat') ?? '');

        // Validasi Keterlambatan Approval (>2 Jam Kerja)
        // Gunakan durasi aktif CRO (jeda saat HOLD PENDING / HOLD INDENT / REVISI tidak dihitung)
        $is_after_revisi = ($po->status === 'revisi' && ($po->cro_status ?? '') === 'revisi');
        $po_logs_cro     = $this->md_po_system->getLogsByPoId($id_po);
        $cro_wait_hours  = Md_po_system::getCroActiveWaitHours($po, null, $po_logs_cro);
        if (!$is_after_revisi && $cro_wait_hours > 2.0 && empty($cro_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon approval CRO telah melebihi batas 2 jam kerja (' . $cro_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($cro_status === 'hold_pending' && empty($cro_catatan)) {
            $this->session->set_flashdata('error', 'Untuk status HOLD PENDING (DP belum dibayar / perjanjian belum diterima / dokumen belum lengkap), CRO wajib mengisi Catatan CRO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Validasi ketat SOP Visilab sebelum mutasi DB bila PO dialihkan/disetujui di jalur Visilab
        $reqVisPost   = $this->input->post('is_proses_visilab');
        $willVisFlow  = !empty($po->is_proses_visilab) ? 1 : 0;
        if ($reqVisPost !== null) {
            $reqVisTmp = ((int)$reqVisPost === 1) ? 1 : 0;
            if ($reqVisTmp === 1 || ($po->acc_status ?? '') !== 'sesuai') {
                $willVisFlow = $reqVisTmp;
            }
        }
        if ($willVisFlow === 1 && $cro_status === 'sesuai' && $cro_cek_stok !== 'STOK TIDAK READY') {
            $opsCheck   = !empty($po->visilab_ops_json) ? (json_decode($po->visilab_ops_json, true) ?: []) : [];
            $vJenisChk  = trim((string)$this->input->post('visilab_jenis'));
            if (!in_array($vJenisChk, ['jasa', 'barang', 'tld', 'tld_soca'], true)) {
                $vJenisChk = !empty($po->visilab_jenis) ? $po->visilab_jenis : Md_po_system::detectVisilabJenis($this->md_po_system->getItemsByPoId($id_po), $po->keterangan ?? '');
            }
            $cTipeChk = trim((string)$this->input->post('customer_tipe')) ?: ($opsCheck['customer_tipe'] ?? '');
            $spStChk  = trim((string)$this->input->post('sp_status')) ?: ($opsCheck['sp_status'] ?? 'belum');
            $visErr   = Md_po_system::validateVisilabCroRules($po, $vJenisChk, $cTipeChk, $spStChk, Md_po_system::isTldKtpComplete($po));
            if ($visErr !== null) {
                $this->session->set_flashdata('error', $visErr);
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
        }

        $nowDt = date('Y-m-d H:i:s');
        $status_po_baru = $po->status;
        $status_proses_baru = $po->status_proses;
        $ready_count = 0;
        $partial_count = 0;
        $indent_count = 0;

        // Hitung pembaruan timer CRO (jeda saat hold_pending / hold_indent / revisi; finalisasi segmen aktif agar tidak double-count)
        $effective_cro_status = ($cro_status !== 'hold_pending' && ($cro_cek_stok === 'STOK TIDAK READY' || $cro_status === 'hold_indent'))
            ? 'hold_indent'
            : $cro_status;
        $is_pausing_status  = in_array($effective_cro_status, ['hold_pending', 'hold_indent', 'revisi'], true);
        $timer_elapsed_new  = max(0, (int)($po->cro_timer_elapsed_sec ?? 0));
        $timer_started_new  = !empty($po->cro_timer_started_at) ? $po->cro_timer_started_at : ($po->created_at ?? $nowDt);
        $timer_paused_new   = $po->cro_timer_paused_at ?? null;
        $was_already_paused = Md_po_system::isCroTimerPaused($po);

        if (!$was_already_paused && !empty($timer_started_new)) {
            $segH = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($timer_started_new, $nowDt) : 0.0;
            $timer_elapsed_new += (int)round($segH * 3600);
        }

        if ($is_pausing_status) {
            $timer_started_new = null;
            $timer_paused_new  = $nowDt;
        } else {
            $timer_started_new = $nowDt;
            $timer_paused_new  = null;
        }

        if ($cro_status === 'hold_pending') {
            $status_po_baru     = 'revisi';
            $status_proses_baru = 'HOLD PENDING';
            $cro_cek_data       = 'TIDAK LENGKAP';
        } elseif ($cro_cek_stok === 'STOK TIDAK READY' || $cro_status === 'hold_indent') {
            $status_po_baru = 'revisi';
            $status_proses_baru = 'HOLD / INDENT';
            $cro_status = 'hold_indent';

            // Seluruh item ditandai inden penuh (qty_ready = 0)
            $this->db->where('id_po', $id_po)->update('po_masuk_item', [
                'status_item'   => 'indent',
                'qty_ready'     => 0,
                'tanggal_ready' => null
            ]);
        } elseif ($cro_status === 'sesuai') {
            if ($cro_cek_stok === 'PROSES SEBAGIAN') {
                $status_proses_baru = 'PROSES SEBAGIAN';

                $item_statuses   = $this->input->post('item_status');
                $item_qty_readys = $this->input->post('item_qty_ready');
                $item_tanggals   = $this->input->post('item_tanggal');
                $item_catatans   = $this->input->post('item_catatan');

                if (is_array($item_statuses)) {
                    foreach ($item_statuses as $id_item => $st) {
                        $id_item_int = intval($id_item);
                        $itemRow = $this->db->get_where('po_masuk_item', ['id_item' => $id_item_int, 'id_po' => $id_po])->row();
                        if (!$itemRow) {
                            continue;
                        }
                        $qtyTotal = max(0.0, (float)$itemRow->qty);
                        if ($st === 'indent') {
                            $qtyReady = 0.0;
                            $st_clean = 'indent';
                        } elseif ($st === 'partial') {
                            $rawReady = isset($item_qty_readys[$id_item]) ? (float)$item_qty_readys[$id_item] : 0.0;
                            $qtyReady = max(0.0, min($qtyTotal, $rawReady));
                            $st_clean = ($qtyReady >= $qtyTotal) ? 'ready' : 'indent';
                        } else {
                            $qtyReady = $qtyTotal;
                            $st_clean = 'ready';
                        }

                        $tgl = !empty($item_tanggals[$id_item]) ? $item_tanggals[$id_item] : ($qtyReady > 0 ? date('Y-m-d') : null);
                        $cat = isset($item_catatans[$id_item]) && trim((string)$item_catatans[$id_item]) !== '' ? trim((string)$item_catatans[$id_item]) : null;

                        $this->md_po_system->updateItem($id_item_int, [
                            'status_item'   => $st_clean,
                            'qty_ready'     => $qtyReady,
                            'tanggal_ready' => $tgl,
                            'catatan_item'  => $cat
                        ]);

                        if ($st_clean === 'ready') $ready_count++;
                        elseif ($qtyReady > 0) $partial_count++;
                        else $indent_count++;
                    }
                }
            } else {
                // STOK READY WAREHOUSE (Seluruh item & seluruh qty siap kirim)
                $this->db->set('status_item', 'ready');
                $this->db->set('qty_ready', 'qty', FALSE);
                $this->db->set('tanggal_ready', date('Y-m-d'));
                $this->db->where('id_po', $id_po)->update('po_masuk_item');
                $status_proses_baru = 'BELUM DI PROSES';
            }
            // Tetap status sesuai untuk tahap CRO
            $status_po_baru = 'sesuai';
        } elseif ($cro_status === 'ditolak') {
            $status_po_baru = 'ditolak';
            $status_proses_baru = 'DITOLAK';
        } elseif ($cro_status === 'revisi') {
            $status_po_baru = 'revisi';
            $status_proses_baru = 'BELUM DI PROSES';
        }

        $data_update = [
            'cro_cek_data'             => $cro_cek_data,
            'cro_cek_piutang'          => $cro_cek_piutang,
            'cro_link_approval_po'     => $cro_link_approval_po,
            'cro_cek_stok'             => $cro_cek_stok,
            'cro_link_pjb'             => $cro_link_pjb,
            'cro_link_approval_po_doc' => $cro_link_approval_po_doc,
            'cro_catatan'              => $cro_catatan,
            'cro_alasan_terlambat'     => !empty($cro_alasan_terlambat) ? $cro_alasan_terlambat : null,
            'cro_status'               => $cro_status,
            'cro_user_id'              => sessPenggunaId(),
            'cro_date'                 => $nowDt,
            'cro_timer_elapsed_sec'    => $timer_elapsed_new,
            'cro_timer_started_at'     => $timer_started_new,
            'cro_timer_paused_at'      => $timer_paused_new,
            'status'                   => $status_po_baru,
            'status_proses'            => $status_proses_baru,
            'updated_at'               => $nowDt
        ];

        // Keputusan jalur proses PO Visilab dari CRO (jika dicentang di modal CRO)
        $is_proses_visilab_post = $this->input->post('is_proses_visilab');
        $is_proses_visilab_val  = !empty($po->is_proses_visilab) ? 1 : 0;
        if ($is_proses_visilab_post !== null) {
            $reqVis = ((int)$is_proses_visilab_post === 1) ? 1 : 0;
            if ($reqVis === 1 || ($po->acc_status ?? '') !== 'sesuai') {
                $is_proses_visilab_val = $reqVis;
            }
        }
        $data_update['is_proses_visilab'] = $is_proses_visilab_val;
        $visilab_jenis_cro = trim((string)$this->input->post('visilab_jenis'));
        if ($is_proses_visilab_val === 1) {
            $data_update['is_visilab'] = 1;
            if (in_array($visilab_jenis_cro, ['jasa', 'barang', 'tld', 'tld_soca'], true)) {
                $data_update['visilab_jenis'] = $visilab_jenis_cro;
            } elseif (empty($po->visilab_jenis)) {
                $data_update['visilab_jenis'] = Md_po_system::detectVisilabJenis($this->md_po_system->getItemsByPoId($id_po), $po->keterangan ?? '');
            }
            if ($cro_status === 'sesuai') {
                $data_update['visilab_notified_at'] = $nowDt;
                $data_update['visilab_notified_by'] = $myId;
            }
        }
        $cro_cust_tipe = trim((string)$this->input->post('customer_tipe'));
        $cro_sp_status = trim((string)$this->input->post('sp_status'));
        if (in_array($cro_cust_tipe, ['swasta', 'rsud'], true) || in_array($cro_sp_status, ['belum', 'ecatalog', 'manual_ttd'], true)) {
            $opsCro = !empty($po->visilab_ops_json) ? (json_decode($po->visilab_ops_json, true) ?: []) : [];
            if (in_array($cro_cust_tipe, ['swasta', 'rsud'], true)) $opsCro['customer_tipe'] = $cro_cust_tipe;
            if (in_array($cro_sp_status, ['belum', 'ecatalog', 'manual_ttd'], true)) $opsCro['sp_status'] = $cro_sp_status;
            $data_update['visilab_ops_json'] = json_encode($opsCro);
        }

        // Jika CRO tidak sesuai (revisi/ditolak/hold_indent/hold_pending), reset status tahapan di bawahnya agar konsisten
        if ($cro_status !== 'sesuai') {
            $data_update['acc_status']   = null;
            $data_update['acc_date']     = null;
            $data_update['pajak_status'] = null;
            $data_update['pajak_date']   = null;
            $data_update['gm_status']    = null;
            $data_update['gm_date']      = null;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        if ($cro_status === 'hold_pending') {
            $elapsedJam = round($timer_elapsed_new / 3600, 2);
            $logMsg = "HOLD PENDING oleh CRO (" . $nama_user . ") — Dokumen Marketing belum lengkap (Timer SLA CRO dijeda pada " . $elapsedJam . " jam kerja)";
            $mktTargets = array_filter([(int)($po->id_sales ?? 0), (int)($po->created_by ?? 0)]);
            if (!empty($mktTargets)) {
                $this->md_po_system->sendInAppNotif(
                    $mktTargets,
                    $id_po,
                    $id_encrypted,
                    "[HOLD PENDING DOKUMEN] PO " . ($po->no_po ?: $po->kode_masuk) . " dijeda oleh CRO (" . $nama_user . "). Mohon lengkapi dokumen: " . $cro_catatan,
                    $myId
                );
            }
        } else {
            $logMsg = "Approval CRO oleh " . $nama_user . " (" . strtoupper($cro_status) . ") - Stok: " . $cro_cek_stok;
            if ($is_proses_visilab_val === 1) {
                $logMsg .= " [ALUR PROSES VISILAB]";
            }
            if ($cro_cek_stok === 'PROSES SEBAGIAN') {
                $partsLog = [$ready_count . ' Barang Ready'];
                if ($partial_count > 0) $partsLog[] = $partial_count . ' Barang Parsial';
                $partsLog[] = $indent_count . ' Barang Inden';
                $logMsg .= " (" . implode(', ', $partsLog) . ")";
            }
            if ($cro_status === 'sesuai' && $is_proses_visilab_val === 1) {
                $visUsers = $this->md_po_system->getAdminVisilabUsers();
                $visIds   = [];
                foreach ($visUsers as $vu) {
                    $visIds[] = (int)$vu->pengguna_id;
                }
                if (!empty($visIds)) {
                    $noPoLabel = $po->no_po ?: $po->kode_masuk;
                    $namaCust  = !empty($po->nama_customer) ? $po->nama_customer : ($po->master_nama_customer ?? '-');
                    $this->md_po_system->sendInAppNotif(
                        $visIds,
                        $id_po,
                        $id_encrypted,
                        "[PROSES PO VISILAB] CRO ({$nama_user}) meloloskan & meneruskan PO {$noPoLabel} ({$namaCust}) ke Visilab untuk cek administrasi & Invoice.",
                        $myId
                    );
                }
            }
        }
        if (!empty($cro_catatan)) $logMsg .= " | Catatan: " . $cro_catatan;
        if (!empty($cro_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $cro_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $status_po_baru, $logMsg, sessPenggunaId(), $nama_user);

        // Notifikasi WA Progres Approval ke Grup Marketing (& Grup Visilab / Gudang bila relevan)
        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'cro',
            'action_by'     => $nama_user,
            'action_status' => $cro_status,
            'cro_catatan'   => $cro_catatan,
            'indent_items'  => $indent_items,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata(
            'success',
            $cro_status === 'hold_pending'
                ? 'PO berhasil ditandai HOLD PENDING (Dokumen Belum Lengkap). Timer CRO dijeda sampai Marketing melengkapi dokumen!'
                : 'Verifikasi tahap CRO berhasil disimpan!'
        );
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Verifikasi Tahap 2: Approval Accounting (Reguler) atau Admin Visilab — Pengecekan Administrasi & Invoice (PO Visilab)
     */
    public function verifikasi_acc()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $is_visilab_flow = !empty($po->is_proses_visilab);
        $approverFinal   = $is_visilab_flow ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
        $stage2Label     = $is_visilab_flow ? 'Admin Visilab' : 'Accounting';

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh ' . $approverFinal . ' dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: $stage2Label;
        $can_stage2 = $is_visilab_flow ? $ctx['can_admin_visilab'] : $ctx['can_acc'];

        if (!$can_stage2) {
            $this->session->set_flashdata(
                'error',
                $is_visilab_flow
                    ? 'Hanya Admin Visilab atau Administrator yang berhak melakukan pengecekan administrasi & invoice PO Visilab!'
                    : 'Hanya Tim Accounting/Finance atau Administrator yang berhak melakukan verifikasi ini!'
            );
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->cro_status !== 'sesuai') {
            $statusLabel = ($po->cro_status === 'hold_indent') ? 'HOLD / INDENT (Stok Belum Ready)' : strtoupper($po->cro_status ?: 'Menunggu Kroscek');
            $this->session->set_flashdata('error', 'Tahap CRO belum disetujui (Status CRO: ' . $statusLabel . '). Verifikasi ' . $stage2Label . ' belum dapat dilakukan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $acc_cek_harga         = $this->input->post('acc_cek_harga');
        $acc_sistem_harga      = $this->input->post('acc_sistem_harga');
        $acc_sistem_pembayaran = $this->input->post('acc_sistem_pembayaran');
        $acc_catatan           = trim($this->input->post('acc_catatan'));
        $acc_status            = $this->input->post('acc_status');
        $acc_alasan_terlambat  = trim($this->input->post('acc_alasan_terlambat') ?? '');

        // Khusus PO TLD Visilab: KTP User TLD baru wajib dilengkapi saat customer sudah bayar (terkunci di Release ke Warehouse)
        if ($is_visilab_flow && $acc_status === 'sesuai' && in_array($po->visilab_jenis ?? '', ['tld', 'tld_soca'], true) && !Md_po_system::isPaymentBlockingWarehouse($po) && !Md_po_system::isTldKtpComplete($po)) {
            $this->session->set_flashdata('error', 'KTP User TLD belum dilengkapi! Pembayaran sudah disetujui, mohon lengkapi & tandai KTP User TLD sudah diterima di Card 3A sebelum menyelesaikan tahap Admin Visilab.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Validasi Keterlambatan Approval (>2 Jam Kerja)
        // Waktu tunggu revisi pihak pengaju/marketing dikecualikan dari penilaian keterlambatan verifikator
        $is_after_revisi = ($po->status === 'revisi' || (!empty($po->acc_status) && $po->acc_status === 'revisi'));
        $acc_prev_time = $po->cro_date ?: ($po->created_at ?? $po->tanggal_po);
        $acc_wait_hours = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($acc_prev_time) : 0.0;
        if (!$is_after_revisi && $acc_wait_hours > 2.0 && empty($acc_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon approval ' . $stage2Label . ' telah melebihi batas 2 jam kerja (' . $acc_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt = date('Y-m-d H:i:s');
        $data_update = [
            'acc_cek_harga'         => $acc_cek_harga,
            'acc_sistem_harga'      => $acc_sistem_harga,
            'acc_sistem_pembayaran' => $acc_sistem_pembayaran,
            'acc_catatan'           => $acc_catatan,
            'acc_alasan_terlambat'  => !empty($acc_alasan_terlambat) ? $acc_alasan_terlambat : null,
            'acc_status'            => $acc_status,
            'acc_user_id'           => sessPenggunaId(),
            'acc_date'              => $nowDt,
            'updated_at'            => $nowDt
        ];

        // Khusus alur PO Visilab: Admin Visilab dapat langsung mengisi/mengunggah dokumen Invoice & Kwitansi di Tahap 2
        if ($is_visilab_flow) {
            $doc_inv  = trim((string)$this->input->post('doc_acc_invoice'));
            $doc_kwit = trim((string)$this->input->post('doc_acc_kwitansi'));
            $doc_lain = trim((string)$this->input->post('doc_acc_lainnya'));

            if (!empty($_FILES['file_invoice_visilab']['name'])) {
                $upload_dir = FCPATH . 'uploads/po_invoice/';
                if (!is_dir($upload_dir)) {
                    @mkdir($upload_dir, 0775, true);
                }
                @chmod($upload_dir, 0775);
                $this->_ensureProtectedUploadHtaccess($upload_dir);

                $config = [
                    'upload_path'   => $upload_dir,
                    'allowed_types' => 'pdf|jpg|jpeg|png|webp|xls|xlsx|doc|docx',
                    'max_size'      => 10240,
                    'encrypt_name'  => true,
                ];
                $this->load->library('upload', $config);
                $this->upload->initialize($config);
                if ($this->upload->do_upload('file_invoice_visilab')) {
                    $upload_data = $this->upload->data();
                    $doc_inv     = base_url('uploads/po_invoice/' . $upload_data['file_name']);
                } else {
                    $this->session->set_flashdata('error', 'Upload File Invoice Gagal: ' . $this->upload->display_errors('', ''));
                    redirect('po_system/detail/' . $id_encrypted);
                    return;
                }
            }

            if ($doc_inv !== '') {
                $data_update['doc_acc_invoice']    = $doc_inv;
                $data_update['doc_acc_updated_at'] = $nowDt;
            }
            if ($doc_kwit !== '') {
                $data_update['doc_acc_kwitansi']   = $doc_kwit;
                $data_update['doc_acc_updated_at'] = $nowDt;
            }
            if ($doc_lain !== '') {
                $data_update['doc_acc_lainnya']    = $doc_lain;
                $data_update['doc_acc_updated_at'] = $nowDt;
            }
        }

        if ($acc_status === 'ditolak') {
            $data_update['status'] = 'ditolak';
            $data_update['status_proses'] = 'DITOLAK';
            $data_update['pajak_status'] = null;
            $data_update['pajak_date']   = null;
            $data_update['gm_status']    = null;
            $data_update['gm_date']      = null;
        } elseif ($acc_status === 'revisi') {
            $data_update['status'] = 'revisi';
            $data_update['pajak_status'] = null;
            $data_update['pajak_date']   = null;
            $data_update['gm_status']    = null;
            $data_update['gm_date']      = null;
        } elseif ($acc_status === 'sesuai') {
            $data_update['status'] = 'sesuai';
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = $is_visilab_flow
            ? "Verifikasi Administrasi & Invoice (Admin Visilab) oleh " . $nama_user . " (" . strtoupper($acc_status) . ")"
            : "Approval Accounting oleh " . $nama_user . " (" . strtoupper($acc_status) . ")";
        if ($is_visilab_flow && !empty($data_update['doc_acc_invoice'])) {
            $logMsg .= " | Invoice terlampir";
        }
        if (!empty($acc_catatan)) $logMsg .= " | Catatan: " . $acc_catatan;
        if (!empty($acc_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $acc_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $data_update['status'] ?? $po->status, $logMsg, sessPenggunaId(), $nama_user);

        if ($is_visilab_flow && $acc_status === 'sesuai') {
            $noPoLabel = $po->no_po ?: $po->kode_masuk;
            $namaCust  = !empty($po->nama_customer) ? $po->nama_customer : ($po->master_nama_customer ?? '-');
            $this->md_po_system->sendInAppNotif(
                [64],
                $id_po,
                $id_encrypted,
                "[PO VISILAB ➔ PAJAK] Admin Visilab ({$nama_user}) selesai cek administrasi & Invoice untuk PO {$noPoLabel} ({$namaCust}). Menunggu Faktur Pajak Pak Azhari.",
                $ctx['id']
            );
        }

        // Notifikasi WA Progres Approval ke Grup Marketing (& Grup Visilab)
        $po_updated = $this->md_po_system->getPoById($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'acc',
            'action_by'     => $nama_user,
            'action_status' => $acc_status,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Verifikasi tahap ' . $stage2Label . ' berhasil disimpan!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Verifikasi Tahap 3: Approval Pajak
     */
    public function verifikasi_pajak()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $is_visilab_flow = !empty($po->is_proses_visilab);
        $approverFinal   = $is_visilab_flow ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
        $stage2Label     = $is_visilab_flow ? 'Admin Visilab' : 'Accounting';

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh ' . $approverFinal . ' dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Pajak';
        $can_pajak = $ctx['can_pajak'];

        if (!$can_pajak) {
            $this->session->set_flashdata('error', 'Hanya Tim Pajak atau Administrator yang berhak melakukan verifikasi ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->acc_status !== 'sesuai') {
            $this->session->set_flashdata('error', 'Tahap ' . $stage2Label . ' belum disetujui (Status: ' . strtoupper($po->acc_status ?: 'Menunggu') . '). Verifikasi Pajak belum dapat dilakukan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $pajak_cek_pajak            = $this->input->post('pajak_cek_pajak');
        $pajak_sistem_perpajakan    = $this->input->post('pajak_sistem_perpajakan');
        $pajak_link_approval_faktur = trim((string)$this->input->post('pajak_link_approval_faktur'));
        $pajak_catatan              = trim($this->input->post('pajak_catatan'));
        $pajak_status               = $this->input->post('pajak_status');
        $pajak_alasan_terlambat     = trim($this->input->post('pajak_alasan_terlambat') ?? '');

        if (!empty($_FILES['file_faktur_pajak']['name'])) {
            $upload_dir = FCPATH . 'uploads/po_faktur_pajak/';
            if (!is_dir($upload_dir)) {
                @mkdir($upload_dir, 0775, true);
            }
            @chmod($upload_dir, 0775);

            $config = [
                'upload_path'   => $upload_dir,
                'allowed_types' => 'pdf|jpg|jpeg|png|webp',
                'max_size'      => 10240,
                'encrypt_name'  => true,
            ];
            $this->load->library('upload', $config);
            $this->upload->initialize($config);
            if ($this->upload->do_upload('file_faktur_pajak')) {
                $upload_data = $this->upload->data();
                $pajak_link_approval_faktur = base_url('uploads/po_faktur_pajak/' . $upload_data['file_name']);
            } else {
                $this->session->set_flashdata('error', 'Upload File Faktur Pajak Gagal: ' . $this->upload->display_errors('', ''));
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
        }

        // Validasi Keterlambatan Approval (>2 Jam Kerja)
        // Waktu tunggu revisi pihak pengaju/marketing dikecualikan dari penilaian keterlambatan verifikator
        $is_after_revisi = ($po->status === 'revisi' || (!empty($po->pajak_status) && $po->pajak_status === 'revisi'));
        $pajak_prev_time = $po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po));
        $pajak_wait_hours = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($pajak_prev_time) : 0.0;
        if (!$is_after_revisi && $pajak_wait_hours > 2.0 && empty($pajak_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon approval Pajak telah melebihi batas 2 jam kerja (' . $pajak_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt = date('Y-m-d H:i:s');
        $data_update = [
            'pajak_cek_pajak'           => $pajak_cek_pajak,
            'pajak_sistem_perpajakan'   => $pajak_sistem_perpajakan,
            'pajak_link_approval_faktur'=> $pajak_link_approval_faktur,
            'pajak_catatan'             => $pajak_catatan,
            'pajak_alasan_terlambat'    => !empty($pajak_alasan_terlambat) ? $pajak_alasan_terlambat : null,
            'pajak_status'              => $pajak_status,
            'pajak_user_id'             => sessPenggunaId(),
            'pajak_date'                => $nowDt,
            'updated_at'                => $nowDt
        ];

        // Sinkronkan link/file Faktur Pajak ke Card 4 bila belum terisi
        if ($pajak_link_approval_faktur !== '' && empty($po->doc_pajak_faktur)) {
            $data_update['doc_pajak_faktur']     = $pajak_link_approval_faktur;
            $data_update['doc_pajak_updated_at'] = $nowDt;
        }

        if ($pajak_status === 'ditolak') {
            $data_update['status'] = 'ditolak';
            $data_update['status_proses'] = 'DITOLAK';
            $data_update['gm_status'] = null;
            $data_update['gm_date']   = null;
        } elseif ($pajak_status === 'revisi') {
            $data_update['status'] = 'revisi';
            $data_update['gm_status'] = null;
            $data_update['gm_date']   = null;
        } elseif ($pajak_status === 'sesuai') {
            $data_update['status'] = 'sesuai';
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = "Approval Pajak oleh " . $nama_user . " (" . strtoupper($pajak_status) . ")";
        if (!empty($pajak_catatan)) $logMsg .= " | Catatan: " . $pajak_catatan;
        if (!empty($pajak_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $pajak_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $data_update['status'] ?? $po->status, $logMsg, sessPenggunaId(), $nama_user);

        if ($is_visilab_flow && $pajak_status === 'sesuai') {
            $noPoLabel = $po->no_po ?: $po->kode_masuk;
            $namaCust  = !empty($po->nama_customer) ? $po->nama_customer : ($po->master_nama_customer ?? '-');
            $this->md_po_system->sendInAppNotif(
                [75],
                $id_po,
                $id_encrypted,
                "[APPROVAL AKHIR PO VISILAB] Faktur Pajak PO {$noPoLabel} ({$namaCust}) telah selesai oleh {$nama_user}. Menunggu approval akhir Manager Visilab (Bu Mega).",
                $ctx['id']
            );
        }

        // Notifikasi WA Progres Approval ke Grup Marketing
        $po_updated = $this->md_po_system->getPoById($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'pajak',
            'action_by'     => $nama_user,
            'action_status' => $pajak_status,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Verifikasi tahap Pajak berhasil disimpan!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Verifikasi Tahap 4: Approval Final — General Manager (Reguler) atau Manager Visilab Bu Mega (PO Visilab)
     */
    public function verifikasi_gm()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $is_visilab_flow = !empty($po->is_proses_visilab);
        $approverFinal   = $is_visilab_flow ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
        $approverShort   = $is_visilab_flow ? 'Manager Visilab' : 'GM';

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh ' . $approverFinal . ' dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: $approverShort;
        $can_stage4 = $is_visilab_flow ? $ctx['can_mgr_visilab'] : $ctx['can_gm'];

        if (!$can_stage4) {
            $this->session->set_flashdata('error', 'Hanya ' . $approverFinal . ' atau Administrator yang berhak memberikan approval persetujuan final!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->pajak_status !== 'sesuai') {
            $this->session->set_flashdata('error', 'Tahap Pajak belum disetujui (Status Pajak: ' . strtoupper($po->pajak_status ?: 'Menunggu') . '). Persetujuan Final ' . $approverShort . ' belum dapat dilakukan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $gm_catatan          = trim($this->input->post('gm_catatan'));
        $gm_status           = $this->input->post('gm_status');
        $gm_alasan_terlambat = trim($this->input->post('gm_alasan_terlambat') ?? '');

        // Validasi Keterlambatan Approval (>2 Jam Kerja)
        // Waktu tunggu revisi pihak pengaju/marketing dikecualikan dari penilaian keterlambatan verifikator
        $is_after_revisi = ($po->status === 'revisi' || (!empty($po->gm_status) && in_array($po->gm_status, ['revisi', 'ditolak'], true)));
        $gm_prev_time = $po->pajak_date ?: ($po->acc_date ?: ($po->cro_date ?: ($po->created_at ?? $po->tanggal_po)));
        $gm_wait_hours = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($gm_prev_time) : 0.0;
        if (!$is_after_revisi && $gm_wait_hours > 2.0 && empty($gm_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon persetujuan ' . $approverShort . ' telah melebihi batas 2 jam kerja (' . $gm_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $sisa_inden = $this->md_po_system->countIndentItems($id_po);
        $requires_payment_gate = ($gm_status !== 'ditolak' && Md_po_system::isRequiresPaymentBeforeProcess($po) && !Md_po_system::isPaymentProofApproved($po));

        if ($gm_status === 'ditolak') {
            $status_po_baru     = 'ditolak';
            $status_proses_baru = 'DITOLAK';
        } elseif ($requires_payment_gate) {
            // Pembayaran DP / Cash: setelah ACC final, PO menunggu input Bukti Pembayaran oleh CRO
            $status_po_baru     = 'sesuai';
            $status_proses_baru = 'MENUNGGU PEMBAYARAN';
        } else {
            $status_po_baru     = 'sesuai';
            $status_proses_baru = ($po->cro_cek_stok === 'PROSES SEBAGIAN' && $sisa_inden > 0) ? 'PROSES SEBAGIAN' : 'SUDAH DI PROSES';
        }

        $data_update = [
            'gm_catatan'          => $gm_catatan,
            'gm_alasan_terlambat' => !empty($gm_alasan_terlambat) ? $gm_alasan_terlambat : null,
            'gm_status'           => $gm_status,
            'gm_user_id'          => sessPenggunaId(),
            'gm_date'             => date('Y-m-d H:i:s'),
            'status'              => $status_po_baru,
            'status_proses'       => $status_proses_baru,
            'updated_at'          => date('Y-m-d H:i:s')
        ];

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = $requires_payment_gate
            ? "Approval {$approverShort} oleh " . $nama_user . " (DISETUJUI) — Pembayaran " . ($po->sistem_pembayaran ?: 'DP/Cash') . ": PO dapat di Proses setelah pembayaran (Menunggu CRO input Bukti Pembayaran)"
            : "Approval {$approverShort} oleh " . $nama_user . " (" . strtoupper($gm_status) . ") - Status Proses: " . $status_proses_baru;
        if (!empty($gm_catatan)) $logMsg .= " | Catatan: " . $gm_catatan;
        if (!empty($gm_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $gm_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $status_po_baru, $logMsg, sessPenggunaId(), $nama_user);

        if ($requires_payment_gate) {
            $notifIds = array_filter([(int)($po->cro_user_id ?? 0), (int)($po->id_sales ?? 0), (int)($po->created_by ?? 0), 725]);
            $this->md_po_system->sendInAppNotif(
                $notifIds,
                $id_po,
                $id_encrypted,
                "[MENUNGGU PEMBAYARAN] PO " . ($po->no_po ?: $po->kode_masuk) . " disetujui {$approverShort}. PO dapat di Proses setelah pembayaran (CRO harap input Bukti Pembayaran).",
                sessPenggunaId()
            );
        }

        // Notifikasi WA Progres Approval ke Grup Marketing (& Grup Gudang / Visilab sesuai kondisi)
        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        waPoProgressGroup([
            'po'              => $po_updated,
            'stage'           => 'gm',
            'action_by'       => $nama_user,
            'action_status'   => $gm_status,
            'waiting_payment' => $requires_payment_gate,
            'indent_items'    => $indent_items,
            'link'            => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata(
            'success',
            $requires_payment_gate
                ? 'Approval ' . $approverShort . ' berhasil! Karena pembayaran Cash/DP, status menjadi "PO dapat di Proses setelah pembayaran" hingga CRO menginput Bukti Pembayaran.'
                : 'Approval ' . $approverFinal . ' berhasil disimpan!'
        );
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Fitur Khusus Approver Final (GM / Manager Visilab Bu Mega): Menolak PO yang sebelumnya sudah disetujui (ACC)
     */
    public function tolak_po_gm()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $is_visilab_flow = !empty($po->is_proses_visilab);
        $approverFinal   = $is_visilab_flow ? 'Manager Visilab (Bu Mega)' : 'General Manager (GM)';
        $approverShort   = $is_visilab_flow ? 'Manager Visilab' : 'GM';

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: $approverShort;
        $can_stage4 = $is_visilab_flow ? $ctx['can_mgr_visilab'] : $ctx['can_gm'];

        if (!$can_stage4) {
            $this->session->set_flashdata('error', 'Hanya ' . $approverFinal . ' atau Administrator yang berhak menolak PO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $gm_catatan = trim($this->input->post('gm_catatan') ?? '');
        if (empty($gm_catatan)) {
            $this->session->set_flashdata('error', 'Alasan penolakan PO wajib diisi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $data_update = [
            'gm_status'     => 'ditolak',
            'gm_catatan'    => $gm_catatan,
            'gm_user_id'    => sessPenggunaId(),
            'gm_date'       => date('Y-m-d H:i:s'),
            'status'        => 'ditolak',
            'status_proses' => 'DITOLAK',
            'updated_at'    => date('Y-m-d H:i:s')
        ];

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = "Penolakan PO oleh {$approverShort} (Revisi Keputusan ACC) oleh " . $nama_user . " | Alasan Penolakan: " . $gm_catatan;
        $this->md_po_system->addLog($id_po, $po->status, 'ditolak', $logMsg, sessPenggunaId(), $nama_user);

        // Notifikasi WA Progres Penolakan ke Grup Marketing & Visilab
        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'gm',
            'action_by'     => $nama_user,
            'action_status' => 'ditolak',
            'indent_items'  => $indent_items,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Status PO No: ' . ($po->no_po ?: $po->kode_masuk) . ' berhasil diubah menjadi DITOLAK oleh ' . $approverFinal . '.');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Pembatalan PO yang sudah terverifikasi GM / Manager Visilab tetapi DP / Pembayaran belum diterima.
     * Dapat dilakukan oleh CRO, GM / Manager Visilab, atau Administrator dengan alasan wajib.
     */
    public function batalkan_po_belum_dp()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx   = $this->_getCurrentUserContext();
        $check = Md_po_system::canCancelUnpaidPo($po, $ctx);
        if (empty($check['allowed'])) {
            $this->session->set_flashdata('error', $check['reason'] ?: 'PO ini tidak memenuhi syarat pembatalan DP belum diterima.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $alasan = trim((string)$this->input->post('alasan_batal'));
        if ($alasan === '') {
            $this->session->set_flashdata('error', 'Alasan pembatalan PO wajib diisi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt     = date('Y-m-d H:i:s');
        $nama_user = $ctx['nama'] ?: 'CRO';
        $myId      = $ctx['id'];

        $data_update = [
            'status'        => 'ditolak',
            'status_proses' => 'DIBATALKAN',
            'updated_at'    => $nowDt,
        ];
        if ($this->md_po_system->hasBatalColumns()) {
            $data_update['batal_user_id'] = $myId;
            $data_update['batal_date']    = $nowDt;
            $data_update['batal_alasan']  = $alasan;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        if (!empty($po->id_deal_afiliasi)) {
            $this->_cleanupOldPoDealLink((int)$po->id_deal_afiliasi, $po->kode_masuk ?: ('PO#' . $po->id_po), true);
        }

        $logMsg = "PO DIBATALKAN oleh {$nama_user} (DP / Pembayaran belum diterima pasca-verifikasi final) | Alasan: {$alasan}";
        $this->md_po_system->addLog($id_po, $po->status, 'ditolak', $logMsg, $myId, $nama_user);

        $po_updated = $this->md_po_system->getPoById($id_po);
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');
        $isVisFlow  = !empty($po_updated->is_proses_visilab);

        $notifIds = array_filter([
            (int)($po_updated->gm_user_id ?? 0),
            $isVisFlow ? 75 : 33,
            (int)($po_updated->id_sales ?? 0),
            (int)($po_updated->created_by ?? 0),
            (int)($po_updated->cro_user_id ?? 0),
            106,
            107,
            777,
        ]);
        if (!empty($notifIds)) {
            $this->md_po_system->sendInAppNotif(
                $notifIds,
                $id_po,
                $id_encrypted,
                "[PO DIBATALKAN - DP BELUM DITERIMA] PO {$noPoLabel} ({$namaCust}) dibatalkan oleh {$nama_user}. Alasan: {$alasan}",
                $myId
            );
        }

        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'batal_dp',
            'action_by'     => $nama_user,
            'action_status' => 'dibatalkan',
            'batal_alasan'  => $alasan,
            'link'          => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata('success', 'PO No. ' . $noPoLabel . ' berhasil DIBATALKAN (DP / Pembayaran belum diterima). Notifikasi telah dikirim ke GM, Marketing, & Accounting.');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Membuka revisi pada PO yang sudah disetujui sampai GM / Manager Visilab.
     * Wajib mengisi alasan revisi; status PO berubah menjadi REVISI dan approval di-reset dari tahap CRO.
     */
    public function revisi_po_gm()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx   = $this->_getCurrentUserContext();
        $check = Md_po_system::canRevisiPostGmPo($po, $ctx);
        if (empty($check['allowed'])) {
            $this->session->set_flashdata('error', $check['reason'] ?: 'PO ini tidak dapat dibuka revisi pasca-approval GM.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $alasan = trim((string)$this->input->post('alasan_revisi'));
        if ($alasan === '') {
            $this->session->set_flashdata('error', 'Alasan revisi PO wajib diisi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt           = date('Y-m-d H:i:s');
        $nama_user       = $ctx['nama'] ?: 'CRO';
        $myId            = $ctx['id'];
        $is_visilab_flow = !empty($po->is_proses_visilab);
        $approverShort   = $is_visilab_flow ? 'Manager Visilab' : 'GM';

        $data_update = [
            'status'        => 'revisi',
            'status_proses' => 'BELUM DI PROSES',
            'cro_status'    => null,
            'cro_date'      => null,
            'acc_status'    => null,
            'acc_date'      => null,
            'pajak_status'  => null,
            'pajak_date'    => null,
            'gm_status'     => null,
            'gm_date'       => null,
            'updated_at'    => $nowDt,
        ];
        if ($this->md_po_system->hasRevisiGmColumns()) {
            $data_update['revisi_gm_user_id'] = $myId;
            $data_update['revisi_gm_date']    = $nowDt;
            $data_update['revisi_gm_alasan']  = $alasan;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = "Revisi PO (Pasca-Approval {$approverShort}) oleh {$nama_user} | Alasan Revisi: {$alasan} (Status diubah ke REVISI & approval di-reset mulai dari tahap CRO)";
        $this->md_po_system->addLog($id_po, $po->status, 'revisi', $logMsg, $myId, $nama_user);

        $po_updated = $this->md_po_system->getPoById($id_po);
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        $notifIds = array_filter([
            (int)($po->gm_user_id ?? 0),
            $is_visilab_flow ? 75 : 33,
            (int)($po->id_sales ?? 0),
            (int)($po->created_by ?? 0),
            (int)($po->cro_user_id ?? 0),
            (int)($po->acc_user_id ?? 0),
            (int)($po->pajak_user_id ?? 0),
        ]);
        if (!empty($notifIds)) {
            $this->md_po_system->sendInAppNotif(
                $notifIds,
                $id_po,
                $id_encrypted,
                "[REVISI PO PASCA-{$approverShort}] PO {$noPoLabel} ({$namaCust}) dibuka untuk revisi oleh {$nama_user}. Alasan: {$alasan}",
                $myId
            );
        }

        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'revisi_gm',
            'action_by'     => $nama_user,
            'action_status' => 'revisi',
            'revisi_alasan' => $alasan,
            'link'          => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata('success', 'PO No. ' . $noPoLabel . ' berhasil dibuka untuk REVISI (approval di-reset). Silakan klik "Edit / Revisi PO" untuk memperbarui data PO.');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Simpan Dokumen Pemenuhan / Kelengkapan (Fulfillment Post-Approval GM)
     */
    public function simpan_dokumen()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: 'Staf';
        $can_upload = (
            $ctx['can_cro'] ||
            $ctx['can_acc'] ||
            $ctx['can_pajak'] ||
            $ctx['can_gm'] ||
            $ctx['can_gudang'] ||
            $ctx['can_admin_visilab'] ||
            $ctx['can_mgr_visilab']
        );

        if (!$can_upload) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memperbarui dokumen kelengkapan PO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $divisi    = $this->input->post('divisi');

        $data_update = ['updated_at' => date('Y-m-d H:i:s')];
        $detailDocText = '';

        if ($divisi === 'acc') {
            $data_update['doc_acc_invoice']    = trim($this->input->post('doc_acc_invoice'));
            $data_update['doc_acc_kwitansi']   = trim($this->input->post('doc_acc_kwitansi'));
            $data_update['doc_acc_lainnya']    = trim($this->input->post('doc_acc_lainnya'));
            $data_update['doc_acc_updated_at'] = date('Y-m-d H:i:s');
            $detailDocText = 'Invoice / Kwitansi / Berkas Pembayaran';
        } elseif ($divisi === 'gudang') {
            $data_update['doc_gudang_sj']           = trim($this->input->post('doc_gudang_sj'));
            $data_update['doc_gudang_resi']         = trim($this->input->post('doc_gudang_resi'));
            $data_update['doc_gudang_packing_list'] = trim($this->input->post('doc_gudang_packing_list'));
            $data_update['doc_gudang_sstb']         = trim($this->input->post('doc_gudang_sstb'));
            $data_update['doc_gudang_dokumentasi']  = trim((string)$this->input->post('doc_gudang_dokumentasi'));
            $data_update['doc_gudang_updated_at']   = date('Y-m-d H:i:s');
            $detailDocText = 'Surat Jalan (SJ) / Resi / Packing List / SSTB / Dokumentasi Pengiriman';
        } elseif ($divisi === 'pajak') {
            $fakturUrls = $this->input->post('doc_pajak_faktur_url');
            $fakturKets = $this->input->post('doc_pajak_faktur_ket');
            if (is_array($fakturUrls)) {
                $cleanFaktur = [];
                foreach ($fakturUrls as $i => $u) {
                    $u = trim((string)$u);
                    $k = isset($fakturKets[$i]) ? trim((string)$fakturKets[$i]) : '';
                    if ($u !== '' || $k !== '') {
                        $cleanFaktur[] = [
                            'url' => $u,
                            'ket' => $k
                        ];
                    }
                }
                if (count($cleanFaktur) === 0) {
                    $data_update['doc_pajak_faktur'] = '';
                } elseif (count($cleanFaktur) === 1 && empty($cleanFaktur[0]['ket'])) {
                    $data_update['doc_pajak_faktur'] = $cleanFaktur[0]['url'];
                } else {
                    $data_update['doc_pajak_faktur'] = json_encode($cleanFaktur);
                }
            } else {
                $fakturPost = $this->input->post('doc_pajak_faktur');
                if (is_array($fakturPost)) {
                    $cleanFaktur = array_values(array_filter(array_map('trim', $fakturPost)));
                    $data_update['doc_pajak_faktur'] = (count($cleanFaktur) <= 1) ? ($cleanFaktur[0] ?? '') : json_encode($cleanFaktur);
                } else {
                    $data_update['doc_pajak_faktur'] = trim((string)$fakturPost);
                }
            }
            $data_update['doc_pajak_bukti_potong']       = trim($this->input->post('doc_pajak_bukti_potong'));
            $data_update['doc_pajak_ppbj_endorsement']   = trim($this->input->post('doc_pajak_ppbj_endorsement'));
            $data_update['doc_pajak_updated_at']        = date('Y-m-d H:i:s');
            $detailDocText = 'Faktur Pajak / Bukti Potong / PPBJ';
        } elseif ($divisi === 'cro') {
            $data_update['doc_cro_digital_delivery'] = trim($this->input->post('doc_cro_digital_delivery'));
            $data_update['doc_cro_updated_at']       = date('Y-m-d H:i:s');
            $detailDocText = 'Bukti Pengiriman Dokumen Digital Customer';
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        if ($divisi === 'gudang') {
            $this->load->model('md_tracking');
            $this->md_tracking->syncFromPoMasukGudang($id_po);
        }

        $divisiLabel = ($divisi === 'acc' && !empty($po->is_proses_visilab)) ? 'ADMIN VISILAB' : strtoupper($divisi);
        $this->md_po_system->addLog($id_po, $po->status, $po->status, "Pembaruan Dokumen " . $divisiLabel . " (" . $detailDocText . ") oleh " . $nama_user, sessPenggunaId(), $nama_user);

        // Notifikasi WA update dokumen ke grup
        waPoUpdateDokumenGroup([
            'po'         => $po,
            'no_po'      => $po->no_po,
            'divisi'     => $divisiLabel,
            'user_nama'  => $nama_user,
            'detail_doc' => $detailDocText,
            'link'       => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Dokumen kelengkapan ' . $divisiLabel . ' berhasil diperbarui!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    private function _uploadPoAttachment($fieldName, $subDir, $allowedTypes = 'pdf|jpg|jpeg|png|webp')
    {
        if (empty($_FILES[$fieldName]['name'])) {
            return ['ok' => true, 'url' => ''];
        }
        $upload_dir = FCPATH . 'uploads/' . trim($subDir, '/') . '/';
        if (!is_dir($upload_dir)) {
            @mkdir($upload_dir, 0775, true);
        }
        @chmod($upload_dir, 0775);
        if (in_array(trim($subDir, '/'), ['po_pi', 'po_invoice'], true)) {
            $this->_ensureProtectedUploadHtaccess($upload_dir);
        }

        $config = [
            'upload_path'   => $upload_dir,
            'allowed_types' => $allowedTypes,
            'max_size'      => 10240,
            'encrypt_name'  => true,
        ];
        $this->load->library('upload', $config);
        $this->upload->initialize($config);
        if ($this->upload->do_upload($fieldName)) {
            $upload_data = $this->upload->data();
            return ['ok' => true, 'url' => base_url('uploads/' . trim($subDir, '/') . '/' . $upload_data['file_name'])];
        }
        return ['ok' => false, 'error' => $this->upload->display_errors('', '')];
    }

    /**
     * Terbitkan / Update Proforma Invoice (PI) oleh Admin Visilab (PO Visilab) atau Staff Accounting (PO Reguler Cash/DP)
     */
    public function simpan_pi()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx            = $this->_getCurrentUserContext();
        $is_visilab_po  = !empty($po->is_proses_visilab);
        $can_pi         = $is_visilab_po
            ? ($ctx['can_admin_visilab'] || $ctx['can_cro'])
            : ($ctx['can_acc'] || $ctx['can_cro']);

        if (!$can_pi) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk menerbitkan Proforma Invoice (PI) pada PO ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak') {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK tidak dapat diterbitkan Proforma Invoice (PI).');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $pi_url     = trim((string)$this->input->post('doc_visilab_pi'));
        $pi_catatan = trim((string)$this->input->post('pi_catatan'));
        $up = $this->_uploadPoAttachment('file_pi', 'po_pi', 'pdf|jpg|jpeg|png|webp|xls|xlsx|doc|docx');
        if (!$up['ok']) {
            $this->session->set_flashdata('error', 'Upload File PI Gagal: ' . $up['error']);
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }
        if ($up['url'] !== '') {
            $pi_url = $up['url'];
        }
        if ($pi_url === '') {
            $this->session->set_flashdata('error', 'Mohon upload file atau masukkan link Proforma Invoice (PI) terlebih dahulu!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt     = date('Y-m-d H:i:s');
        $nama_user = $ctx['nama'];
        $myId      = $ctx['id'];

        $this->md_po_system->updatePo($id_po, [
            'doc_visilab_pi'     => $pi_url,
            'visilab_pi_date'    => $nowDt,
            'visilab_pi_user_id' => $myId,
            'updated_at'         => $nowDt,
        ]);

        $roleLbl = $is_visilab_po ? 'Admin Visilab' : 'Accounting';
        $logMsg  = "Proforma Invoice (PI) diterbitkan oleh {$roleLbl} ({$nama_user})";
        if ($pi_catatan !== '') $logMsg .= " | Catatan: " . $pi_catatan;
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated = $this->md_po_system->getPoById($id_po);
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        $notifIds = array_filter([(int)($po_updated->id_sales ?? 0), (int)($po_updated->created_by ?? 0), (int)($po_updated->cro_user_id ?? 0), 725]);
        if (!empty($notifIds)) {
            $this->md_po_system->sendInAppNotif(
                $notifIds,
                $id_po,
                $id_encrypted,
                "[PI TERBIT] {$roleLbl} ({$nama_user}) menerbitkan Proforma Invoice (PI) untuk PO {$noPoLabel} ({$namaCust}). Menunggu pembayaran customer.",
                $myId
            );
        }

        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'visilab_pi',
            'action_by'     => $nama_user,
            'action_status' => 'pi_terbit',
            'pi_link'       => $pi_url,
            'pi_catatan'    => $pi_catatan,
            'link'          => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata('success', 'Proforma Invoice (PI) berhasil diterbitkan dan notifikasi telah dikirim ke grup terkait!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    private function _canManageDocPasswords($ctx)
    {
        $uid     = (int)($ctx['id'] ?? 0);
        $nama    = strtolower(trim((string)($ctx['nama'] ?? '')));
        $jabatan = strtolower(trim((string)($ctx['jabatan'] ?? '')));

        if (isAdmin()) {
            return true;
        }
        // Bob Ariyos (54, 69), Meilina Safitri (58), Yolanda Pratiwi (33, 744), CRO / Syarifah (72, 725)
        if (in_array($uid, [33, 54, 58, 69, 72, 725, 744], true)) {
            return true;
        }
        if (function_exists('isCRO') && isCRO()) {
            return true;
        }
        return (
            strpos($nama, 'bob ariyos') !== false ||
            strpos($nama, 'meilina') !== false ||
            strpos($nama, 'yolanda') !== false ||
            strpos($nama, 'syarifah') !== false ||
            strpos($jabatan, 'cro') !== false ||
            strpos($jabatan, 'customer relationship') !== false
        );
    }

    /**
     * Tim terkait yang boleh melihat Password Khusus (Bob Ariyos / Yolanda / CRO):
     * Manajemen (Bob, Meilina, Yolanda, GM/Direktur), CRO, Accounting/Finance, dan Admin.
     */
    private function _canViewKhususDocPassword($ctx)
    {
        if ($this->_canManageDocPasswords($ctx)) {
            return true;
        }
        return (
            !empty($ctx['can_acc']) ||
            !empty($ctx['can_senior_finance']) ||
            !empty($ctx['can_cro']) ||
            !empty($ctx['can_gm'])
        );
    }

    private function _isMarketingBlockedForTier($tier)
    {
        if (!sessPenggunaId() || $tier !== 'khusus') {
            return false;
        }
        $ctx = $this->_getCurrentUserContext();
        $isPrivileged = (
            isAdmin() ||
            !empty($ctx['can_acc']) ||
            !empty($ctx['can_senior_finance']) ||
            !empty($ctx['can_gm']) ||
            !empty($ctx['can_cro']) ||
            !empty($ctx['can_admin_visilab']) ||
            !empty($ctx['can_mgr_visilab']) ||
            in_array((int)($ctx['id'] ?? 0), [33, 54, 58, 69, 72, 77, 725, 744], true)
        );
        if ($isPrivileged) {
            return false;
        }
        return (function_exists('isTeamMarketing') && isTeamMarketing()) || in_array((int)($ctx['id'] ?? 0), [105, 745], true);
    }

    private function _ensureProtectedUploadHtaccess($dirPath)
    {
        $htFile = rtrim($dirPath, '/\\') . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($htFile)) {
            $rules = "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n";
            @file_put_contents($htFile, $rules);
        }
    }

    /**
     * Simpan pengaturan 2 tier password dokumen Invoice & PI:
     * - khusus: tanda marketing Bob Ariyos / Yolanda / CRO
     * - umum  : selain tanda marketing di atas
     */
    public function simpan_password_dokumen()
    {
        $ctx = $this->_getCurrentUserContext();
        if (!$this->_canManageDocPasswords($ctx)) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk mengatur password dokumen Invoice/PI.');
            redirect('po_system');
            return;
        }

        $passKhusus = trim((string)$this->input->post('password_khusus'));
        $passUmum   = trim((string)$this->input->post('password_umum'));

        if ($passKhusus === '' && $passUmum === '') {
            $this->session->set_flashdata('error', 'Isi minimal satu password baru yang ingin disimpan.');
            redirect('po_system');
            return;
        }
        if (($passKhusus !== '' && strlen($passKhusus) < 4) || ($passUmum !== '' && strlen($passUmum) < 4)) {
            $this->session->set_flashdata('error', 'Password dokumen minimal 4 karakter.');
            redirect('po_system');
            return;
        }

        $updated = [];
        $failed  = [];
        if ($passKhusus !== '') {
            if ($this->md_po_system->saveDocPassword('khusus', $passKhusus, $ctx['id'], $ctx['nama'])) {
                $updated[] = 'Password Khusus (Bob Ariyos / Yolanda / CRO)';
            } else {
                $failed[] = 'Password Khusus';
            }
        }
        if ($passUmum !== '') {
            if ($this->md_po_system->saveDocPassword('umum', $passUmum, $ctx['id'], $ctx['nama'])) {
                $updated[] = 'Password Umum (Selain Marketing Khusus)';
            } else {
                $failed[] = 'Password Umum';
            }
        }

        if (!empty($failed)) {
            $this->session->set_flashdata('error', 'Gagal menyimpan ' . implode(' & ', $failed) . '. Pastikan tabel po_doc_password_settings dapat dibuat/diubah di database.');
        } elseif (!empty($updated)) {
            $this->session->set_flashdata('success', 'Pengaturan ' . implode(' & ', $updated) . ' berhasil disimpan.');
        }
        redirect('po_system');
    }

    /**
     * Gerbang password untuk membuka / mengunduh dokumen Proforma Invoice (PI) & Invoice PO.
     * - Mendukung akses dari link notifikasi WA (tanpa wajib login) maupun dari dalam sistem.
     * - Akun Marketing non-privileged diblokir untuk dokumen tier 'khusus' (Bob Ariyos / Yolanda / CRO).
     */
    public function akses_dokumen($jenis = '', $id_encrypted = '')
    {
        $jenis = strtolower(trim((string)$jenis));
        if (!in_array($jenis, ['pi', 'invoice'], true) || $id_encrypted === '') {
            show_404();
            return;
        }

        $id_po = decrypt($id_encrypted);
        $po    = $id_po ? $this->md_po_system->getPoById($id_po) : null;
        if (!$po) {
            show_404();
            return;
        }

        $rawUrl = ($jenis === 'pi')
            ? trim((string)($po->doc_visilab_pi ?? ''))
            : trim((string)($po->doc_acc_invoice ?? ''));
        if ($rawUrl === '') {
            show_404();
            return;
        }

        $tier         = Md_po_system::getInvoicePasswordTier($po);
        $docLabel     = ($jenis === 'pi') ? 'Proforma Invoice (PI)' : 'Invoice';
        $tierLabel    = ($tier === 'khusus') ? 'Khusus (Bob Ariyos / Yolanda / CRO)' : 'Umum (Selain Bob Ariyos / Yolanda / CRO)';
        $settings     = $this->md_po_system->getDocPasswordSettings();
        $isConfigured = !empty($settings[$tier]) && !empty($settings[$tier]->password_hash);
        $isBlocked    = $this->_isMarketingBlockedForTier($tier);
        $errorMsg     = '';

        if ($isBlocked) {
            $this->output->set_status_header(403);
            $this->load->view('pages/po/v_po_doc_gate', [
                'po'           => $po,
                'jenis'        => $jenis,
                'id_encrypted' => $id_encrypted,
                'doc_label'    => $docLabel,
                'tier'         => $tier,
                'tier_label'   => $tierLabel,
                'is_configured'=> $isConfigured,
                'is_blocked'   => true,
                'error_msg'    => 'Akses ditolak: Dokumen Invoice/PI dengan tanda marketing Bob Ariyos / Yolanda / CRO tidak dapat dibuka oleh akun Marketing.',
            ]);
            return;
        }

        if ($this->input->method(true) === 'POST') {
            $attemptKey = 'po_doc_gate_attempts';
            $attempt    = $this->session->userdata($attemptKey);
            $now        = time();
            if (!is_array($attempt) || ($now - (int)($attempt['first_at'] ?? 0)) > 300) {
                $attempt = ['count' => 0, 'first_at' => $now];
            }

            if ((int)$attempt['count'] >= 5) {
                $waitSec  = max(1, 300 - ($now - (int)$attempt['first_at']));
                $errorMsg = 'Terlalu banyak percobaan password salah. Silakan tunggu ' . ceil($waitSec / 60) . ' menit lagi.';
            } elseif (!$isConfigured) {
                $errorMsg = 'Password untuk kategori dokumen ini belum diatur oleh Admin/Finance.';
            } else {
                $inputPassword = (string)$this->input->post('doc_password');
                if ($this->md_po_system->verifyDocPassword($tier, $inputPassword)) {
                    $this->session->unset_userdata($attemptKey);
                    $this->_serveProtectedPoDocument($po, $jenis, $rawUrl, ((int)$this->input->post('download') === 1));
                    return;
                }
                $attempt['count'] = (int)$attempt['count'] + 1;
                $this->session->set_userdata($attemptKey, $attempt);
                $sisa = max(0, 5 - $attempt['count']);
                $errorMsg = 'Password salah.' . ($sisa > 0 ? " Sisa percobaan: {$sisa}x." : ' Silakan tunggu 5 menit.');
            }
        }

        $this->load->view('pages/po/v_po_doc_gate', [
            'po'            => $po,
            'jenis'         => $jenis,
            'id_encrypted'  => $id_encrypted,
            'doc_label'     => $docLabel,
            'tier'          => $tier,
            'tier_label'    => $tierLabel,
            'is_configured' => $isConfigured,
            'is_blocked'    => false,
            'error_msg'     => $errorMsg,
        ]);
    }

    private function _serveProtectedPoDocument($po, $jenis, $rawUrl, $forceDownload = false)
    {
        // Catat akses dokumen jika user login
        if (sessPenggunaId()) {
            $ctx   = $this->_getCurrentUserContext();
            $label = ($jenis === 'pi') ? 'Proforma Invoice (PI)' : 'Invoice';
            @$this->md_po_system->addLog(
                (int)$po->id_po,
                $po->status,
                $po->status,
                "Dokumen {$label} dibuka via gerbang password oleh {$ctx['nama']}",
                $ctx['id'],
                $ctx['nama']
            );
        }

        // Cek apakah file berada di direktori lokal uploads/po_pi atau uploads/po_invoice
        $pathPart = (string)(parse_url($rawUrl, PHP_URL_PATH) ?: $rawUrl);
        if (preg_match('#(?:^|/)(uploads/(?:po_pi|po_invoice)/[^?#]+)$#i', str_replace('\\', '/', $pathPart), $m)) {
            $relPath  = ltrim($m[1], '/');
            $baseDir  = realpath(FCPATH . 'uploads');
            $fullPath = realpath(FCPATH . $relPath);
            if ($baseDir && $fullPath && strpos($fullPath, $baseDir) === 0 && is_file($fullPath)) {
                $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION) ?: 'pdf');
                $mimeMap = [
                    'pdf'  => 'application/pdf',
                    'jpg'  => 'image/jpeg',
                    'jpeg' => 'image/jpeg',
                    'png'  => 'image/png',
                    'webp' => 'image/webp',
                    'xls'  => 'application/vnd.ms-excel',
                    'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'doc'  => 'application/msword',
                    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                ];
                $mime     = $mimeMap[$ext] ?? 'application/octet-stream';
                $poTag    = preg_replace('/[^A-Za-z0-9_\-]/', '_', (string)($po->no_po ?: $po->kode_masuk ?: $po->id_po));
                $prefix   = ($jenis === 'pi') ? 'PI_' : 'Invoice_';
                $fileName = $prefix . $poTag . '.' . $ext;
                $disp     = ($forceDownload || !in_array($ext, ['pdf', 'jpg', 'jpeg', 'png', 'webp'], true)) ? 'attachment' : 'inline';

                while (ob_get_level() > 0) {
                    @ob_end_clean();
                }
                header('X-Content-Type-Options: nosniff');
                header('Content-Type: ' . $mime);
                header('Content-Disposition: ' . $disp . '; filename="' . $fileName . '"');
                header('Content-Length: ' . filesize($fullPath));
                header('Cache-Control: no-store, no-cache, must-revalidate, private');
                header('Pragma: no-cache');
                readfile($fullPath);
                exit;
            }
            show_404();
            return;
        }

        // Link eksternal (misal Google Drive lama): hanya izinkan http/https
        if (preg_match('#^https?://#i', $rawUrl)) {
            redirect($rawUrl);
            return;
        }
        show_404();
    }

    /**
     * Input / Upload Bukti Pembayaran DP / Cash oleh CRO, Admin Visilab, Marketing, atau Finance
     * Setiap upload mengirim notifikasi ke Pak Dirangga / Senior Finance (ID 106) untuk approval dana masuk ke perusahaan.
     */
    public function input_bukti_bayar()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Staf';
        $myId      = $ctx['id'];
        $isOwner   = (isTeamMarketing() || $myId === (int)($po->id_sales ?? 0) || $myId === (int)($po->created_by ?? 0));
        $canUpload = ($ctx['can_cro'] || $ctx['can_admin_visilab'] || $ctx['can_senior_finance'] || $isOwner);

        if (!$canUpload) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk menginput Bukti Pembayaran PO ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak') {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK tidak dapat diinput Bukti Pembayaran.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $bukti_url = trim((string)$this->input->post('doc_cro_bukti_bayar'));
        $catatan   = trim((string)$this->input->post('cro_bukti_bayar_catatan'));

        $up = $this->_uploadPoAttachment('file_bukti_bayar', 'po_bukti_bayar', 'pdf|jpg|jpeg|png|webp');
        if (!$up['ok']) {
            $this->session->set_flashdata('error', 'Upload Bukti Pembayaran Gagal: ' . $up['error']);
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }
        if ($up['url'] !== '') {
            $bukti_url = $up['url'];
        }

        if ($bukti_url === '') {
            $this->session->set_flashdata('error', 'Mohon masukkan link Google Drive atau upload file Bukti Pembayaran terlebih dahulu!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt     = date('Y-m-d H:i:s');
        $is_gm_acc = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $sisa_inden = $this->md_po_system->countIndentItems($id_po);

        // Setiap bukti bayar yang baru diupload wajib melalui approval Senior Finance (Pak Dirangga)
        $data_update = [
            'doc_cro_bukti_bayar'     => $bukti_url,
            'cro_bukti_bayar_date'    => $nowDt,
            'cro_bukti_bayar_user_id' => $myId,
            'cro_bukti_bayar_catatan' => $catatan !== '' ? $catatan : null,
            'finance_bayar_status'    => 'menunggu_approval',
            'finance_bayar_user_id'   => null,
            'finance_bayar_date'      => null,
            'finance_bayar_catatan'   => null,
            'doc_finance_bukti_mutasi' => null,
            'updated_at'              => $nowDt,
        ];
        if ($is_gm_acc && Md_po_system::isRequiresPaymentBeforeProcess($po)) {
            $data_update['status_proses'] = 'MENUNGGU PEMBAYARAN';
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = "Upload Bukti Pembayaran oleh {$nama_user} — Menunggu verifikasi/approval Finance (Pak Dirangga) bahwa dana sudah masuk ke perusahaan";
        if ($catatan !== '') {
            $logMsg .= " | Catatan: " . $catatan;
        }
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        $noPoLabel    = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust     = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        // Notifikasi in-app Office ke Team Accounting / Senior Finance (Pak Dirangga 106/107 & Staff Accounting 777)
        $this->md_po_system->sendInAppNotif(
            [106, 107, 777],
            $id_po,
            $id_encrypted,
            "[APPROVAL BAYAR LUNAS/DP] {$nama_user} mengupload bukti pembayaran PO {$noPoLabel} ({$namaCust}). Mohon Team Accounting / Finance verifikasi status Lunas atau DP.",
            $myId
        );

        // Notifikasi WA ke grup terkait + WA personal langsung ke Pak Dirangga / Senior Finance
        waPoProgressGroup([
            'po'                  => $po_updated,
            'stage'               => 'bukti_bayar',
            'action_by'           => $nama_user,
            'action_status'       => 'menunggu_finance',
            'bukti_bayar_link'    => $bukti_url,
            'bukti_bayar_catatan' => $catatan,
            'sisa_inden'          => $sisa_inden,
            'indent_items'        => $indent_items,
            'link'                => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata('success', 'Bukti Pembayaran berhasil diupload! Notifikasi telah dikirim ke Pak Dirangga (Senior Finance) untuk approval dana masuk ke perusahaan.');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Approval Pembayaran (LUNAS / DP / DITOLAK) oleh Team Accounting / Senior Finance (Pak Dirangga & Tim Accounting)
     * Dapat dilakukan setelah bukti bayar diupload maupun langsung setelah cek mutasi rekening perusahaan.
     */
    public function verifikasi_bukti_bayar_finance()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Team Accounting';
        $myId      = $ctx['id'];

        if (!$ctx['can_senior_finance']) {
            $this->session->set_flashdata('error', 'Hanya Team Accounting / Senior Finance (Pak Dirangga) atau Administrator yang berhak melakukan approval pembayaran Lunas/DP!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak') {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK tidak dapat dilakukan approval pembayaran.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $rawKeputusan = strtolower(trim((string)$this->input->post('finance_bayar_status')));
        $rawJenis     = strtolower(trim((string)$this->input->post('finance_bayar_jenis')));
        if (!in_array($rawKeputusan, ['lunas', 'dp', 'disetujui', 'ditolak'], true)) {
            $this->session->set_flashdata('error', 'Keputusan approval pembayaran (Lunas / DP / Ditolak) tidak valid.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($rawKeputusan === 'lunas' || $rawKeputusan === 'dp') {
            $keputusan  = 'disetujui';
            $jenisBayar = $rawKeputusan;
        } elseif ($rawKeputusan === 'disetujui') {
            $keputusan  = 'disetujui';
            $jenisBayar = in_array($rawJenis, ['lunas', 'dp'], true) ? $rawJenis : 'lunas';
        } else {
            $keputusan  = 'ditolak';
            $jenisBayar = null;
        }

        $catatan = trim((string)$this->input->post('finance_bayar_catatan'));
        if ($keputusan === 'ditolak' && $catatan === '') {
            $this->session->set_flashdata('error', 'Alasan penolakan / catatan ketidaksesuaian pembayaran wajib diisi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Upload / validasi bukti screenshot mutasi bank (rekening koran) saat approval dana masuk
        $mutasi_url = trim((string)$this->input->post('doc_finance_bukti_mutasi'));
        if ($keputusan === 'disetujui') {
            $upMutasi = $this->_uploadPoAttachment('file_bukti_mutasi', 'po_bukti_mutasi', 'pdf|jpg|jpeg|png|webp');
            if (!$upMutasi['ok']) {
                $this->session->set_flashdata('error', 'Upload Bukti Mutasi Bank Gagal: ' . $upMutasi['error']);
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
            if ($upMutasi['url'] !== '') {
                $mutasi_url = $upMutasi['url'];
            } elseif ($mutasi_url === '' && !empty($po->doc_finance_bukti_mutasi)) {
                $mutasi_url = trim((string)$po->doc_finance_bukti_mutasi);
            }
            if ($mutasi_url === '') {
                $this->session->set_flashdata('error', 'Bukti Screenshot Mutasi Bank / Rekening Koran wajib diupload saat melakukan approval dana masuk (Lunas / DP)!');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
        } else {
            $mutasi_url = !empty($po->doc_finance_bukti_mutasi) ? trim((string)$po->doc_finance_bukti_mutasi) : null;
        }

        // Parse nominal masuk (opsional; jika LUNAS dan kosong otomatis diisi total PO)
        $rawNominal = trim((string)$this->input->post('finance_bayar_nominal'));
        $nominalNum = null;
        if ($keputusan === 'disetujui') {
            if ($rawNominal !== '') {
                $cleanNom = preg_replace('/[^0-9,\.]/', '', $rawNominal);
                // Format Indonesia: titik sebagai pemisah ribuan, koma sebagai desimal
                $cleanNom = str_replace('.', '', $cleanNom);
                $cleanNom = str_replace(',', '.', $cleanNom);
                if (is_numeric($cleanNom) && (float)$cleanNom > 0) {
                    $nominalNum = round((float)$cleanNom, 2);
                }
            }
            if ($nominalNum === null && $jenisBayar === 'lunas') {
                $totPo = (float)($po->nominal_total_akhir ?: ($po->nominal_po ?: 0));
                if ($totPo > 0) {
                    $nominalNum = round($totPo, 2);
                }
            }
        }

        $nowDt           = date('Y-m-d H:i:s');
        $is_gm_acc       = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $is_visilab_flow = !empty($po->is_proses_visilab);
        $is_visilab_jasa = ($is_visilab_flow && ($po->visilab_jenis ?? '') === 'jasa');
        $sisa_inden      = $this->md_po_system->countIndentItems($id_po);
        $jenisLabel      = $jenisBayar === 'dp' ? 'DP' : ($jenisBayar === 'lunas' ? 'LUNAS' : 'DANA MASUK');
        $nominalTxt      = ($nominalNum !== null && $nominalNum > 0) ? ('Rp ' . number_format($nominalNum, 0, ',', '.')) : '';

        $data_update = [
            'finance_bayar_status'     => $keputusan,
            'finance_bayar_jenis'      => $jenisBayar,
            'finance_bayar_nominal'    => $nominalNum,
            'finance_bayar_user_id'    => $myId,
            'finance_bayar_date'       => $nowDt,
            'finance_bayar_catatan'    => $catatan !== '' ? $catatan : null,
            'doc_finance_bukti_mutasi' => $mutasi_url !== '' ? $mutasi_url : null,
            'updated_at'               => $nowDt,
        ];

        $status_proses_baru = $po->status_proses;
        if ($keputusan === 'disetujui' && $is_gm_acc) {
            $status_proses_baru           = ($po->cro_cek_stok === 'PROSES SEBAGIAN' && $sisa_inden > 0) ? 'PROSES SEBAGIAN' : 'SUDAH DI PROSES';
            $data_update['status_proses'] = $status_proses_baru;
        } elseif ($keputusan === 'ditolak' && $is_gm_acc && Md_po_system::isRequiresPaymentBeforeProcess($po)) {
            $status_proses_baru           = 'MENUNGGU PEMBAYARAN';
            $data_update['status_proses'] = $status_proses_baru;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        if ($keputusan === 'disetujui') {
            $nomPart = $nominalTxt !== '' ? " ({$nominalTxt})" : '';
            $logMsg = $is_gm_acc
                ? "Approval Pembayaran Accounting oleh {$nama_user} ({$jenisLabel}{$nomPart}) dengan lampiran Bukti Mutasi Bank — Status PO berubah menjadi: PO dapat di proses seluruhnya ({$status_proses_baru})"
                : "Approval Pembayaran Accounting oleh {$nama_user} ({$jenisLabel}{$nomPart}) dengan lampiran Bukti Mutasi Bank — Pembayaran telah diterima perusahaan";
        } else {
            $logMsg = "Verifikasi Pembayaran Accounting oleh {$nama_user} (DITOLAK / BELUM MASUK)";
        }
        if ($catatan !== '') $logMsg .= " | Catatan Accounting: " . $catatan;
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        $noPoLabel    = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust     = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        $notifIds = array_filter([
            (int)($po_updated->id_sales ?? 0),
            (int)($po_updated->created_by ?? 0),
            (int)($po_updated->cro_user_id ?? 0),
            (int)($po_updated->cro_bukti_bayar_user_id ?? 0),
            725,
        ]);
        if ($is_visilab_flow) {
            foreach ($this->md_po_system->getAdminVisilabUsers() as $vu) {
                $notifIds[] = (int)$vu->pengguna_id;
            }
        } else {
            $notifIds[] = 777; // Staff Accounting (Mulia)
        }
        if ($keputusan === 'disetujui' && $is_gm_acc && !$is_visilab_jasa) {
            foreach ($this->md_po_system->getWarehouseUsers() as $wu) {
                $notifIds[] = (int)$wu->pengguna_id;
            }
        }

        if (!empty($notifIds)) {
            if ($keputusan === 'disetujui') {
                $nomPart  = $nominalTxt !== '' ? " sebesar {$nominalTxt}" : '';
                $notifMsg = $is_gm_acc
                    ? "[PEMBAYARAN {$jenisLabel} - APPROVED ACCOUNTING] Pembayaran PO {$noPoLabel} ({$namaCust}) disetujui {$jenisLabel}{$nomPart} oleh {$nama_user}. PO dapat diproses seluruhnya."
                    : "[PEMBAYARAN {$jenisLabel} - APPROVED ACCOUNTING] Pembayaran PO {$noPoLabel} ({$namaCust}) dikonfirmasi {$jenisLabel}{$nomPart} oleh {$nama_user}. Silakan lanjut proses PO.";
            } else {
                $notifMsg = "[PEMBAYARAN DITOLAK ACCOUNTING] Pembayaran PO {$noPoLabel} ({$namaCust}) ditolak {$nama_user}: {$catatan}";
            }
            $this->md_po_system->sendInAppNotif($notifIds, $id_po, $id_encrypted, $notifMsg, $myId);
        }

        waPoProgressGroup([
            'po'                    => $po_updated,
            'stage'                 => 'finance_bayar',
            'action_by'             => $nama_user,
            'action_status'         => $keputusan,
            'finance_bayar_jenis'   => $jenisBayar,
            'finance_bayar_nominal' => $nominalNum,
            'finance_bayar_catatan' => $catatan,
            'bukti_bayar_link'      => $po_updated->doc_cro_bukti_bayar,
            'bukti_mutasi_link'     => $po_updated->doc_finance_bukti_mutasi ?? '',
            'sisa_inden'            => $sisa_inden,
            'indent_items'          => $indent_items,
            'link'                  => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata(
            'success',
            $keputusan === 'disetujui'
                ? "Approval Pembayaran ({$jenisLabel}) berhasil disimpan! Status pembayaran tampil di sistem Office dan notifikasi telah dikirim."
                : 'Penolakan Pembayaran berhasil dicatat dan notifikasi telah dikirim ke tim terkait.'
        );
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Update Progres Operasional Khusus PO Visilab (Jasa: Form & Jadwal Teknis; Barang/TLD/Soca Mata: KTP, Stok Customer, Zero Check, PO Soca Mata -> Nuklindo)
     */
    public function update_operasional_visilab()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Staf';
        $myId      = $ctx['id'];
        $isOwner   = (isTeamMarketing() || $myId === (int)($po->id_sales ?? 0) || $myId === (int)($po->created_by ?? 0));
        $canOps    = ($ctx['can_admin_visilab'] || $ctx['can_mgr_visilab'] || $ctx['can_cro'] || $ctx['can_gudang'] || $ctx['can_senior_finance'] || $isOwner);

        if (!$canOps) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memperbarui progres operasional PO Visilab ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $ops = [];
        if (!empty($po->visilab_ops_json)) {
            $dec = json_decode($po->visilab_ops_json, true);
            if (is_array($dec)) $ops = $dec;
        }

        $nowDt = date('Y-m-d H:i:s');
        $changes = [];
        $notifEvent = trim((string)$this->input->post('notif_event'));

        // Field umum (Kategori Customer & SP)
        $custTipe = trim((string)$this->input->post('customer_tipe'));
        if (in_array($custTipe, ['swasta', 'rsud'], true)) {
            $ops['customer_tipe'] = $custTipe;
        }
        $spSt = trim((string)$this->input->post('sp_status'));
        if (in_array($spSt, ['belum', 'ecatalog', 'manual_ttd'], true)) {
            $ops['sp_status'] = $spSt;
        }

        $section = trim((string)$this->input->post('ops_section'));

        if ($section === 'tld_ktp_early') {
            $ktpUrl = trim((string)$this->input->post('ktp_link'));
            $upKtp  = $this->_uploadPoAttachment('file_ktp_tld', 'po_tld_ktp', 'pdf|jpg|jpeg|png|webp');
            if (!$upKtp['ok']) {
                $this->session->set_flashdata('error', 'Upload KTP User TLD Gagal: ' . $upKtp['error']);
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
            if ($upKtp['url'] !== '') $ktpUrl = $upKtp['url'];

            $ops['ktp_status']     = trim((string)$this->input->post('ktp_status')) ?: ($ktpUrl !== '' ? 'diterima' : 'belum');
            if ($ktpUrl !== '' && $ops['ktp_status'] === 'belum') $ops['ktp_status'] = 'diterima';
            $ops['ktp_link']       = $ktpUrl;
            $ops['tld_updated_at'] = $nowDt;
            $ops['tld_updated_by'] = $nama_user;
            $changes[] = 'KTP User TLD: ' . strtoupper($ops['ktp_status']);
        } elseif ($section === 'jasa') {
            $ops['form_status']    = trim((string)$this->input->post('form_status')) ?: 'belum';
            $ops['form_link']      = trim((string)$this->input->post('form_link'));
            $ops['jadwal_tanggal'] = trim((string)$this->input->post('jadwal_tanggal'));
            $ops['jadwal_teknisi'] = trim((string)$this->input->post('jadwal_teknisi'));
            $ops['jadwal_catatan'] = trim((string)$this->input->post('jadwal_catatan'));
            $ops['jasa_updated_at'] = $nowDt;
            $ops['jasa_updated_by'] = $nama_user;
            $changes[] = 'Form: ' . strtoupper($ops['form_status']);
            if ($ops['jadwal_tanggal'] !== '') $changes[] = 'Jadwal: ' . date('d/m/Y', strtotime($ops['jadwal_tanggal']));
            if ($ops['jadwal_teknisi'] !== '') $changes[] = 'Staff Teknis: ' . $ops['jadwal_teknisi'];
        } elseif ($section === 'tld') {
            // Upload KTP User TLD (opsional)
            $ktpUrl = trim((string)$this->input->post('ktp_link'));
            $upKtp  = $this->_uploadPoAttachment('file_ktp_tld', 'po_tld_ktp', 'pdf|jpg|jpeg|png|webp');
            if (!$upKtp['ok']) {
                $this->session->set_flashdata('error', 'Upload KTP User TLD Gagal: ' . $upKtp['error']);
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
            if ($upKtp['url'] !== '') $ktpUrl = $upKtp['url'];

            // Upload Surat Permohonan Zero Check (opsional)
            $zeroUrl = trim((string)$this->input->post('zero_check_link'));
            $upZero  = $this->_uploadPoAttachment('file_zero_check', 'po_zero_check', 'pdf|jpg|jpeg|png|webp|doc|docx');
            if (!$upZero['ok']) {
                $this->session->set_flashdata('error', 'Upload Surat Zero Check Gagal: ' . $upZero['error']);
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
            if ($upZero['url'] !== '') $zeroUrl = $upZero['url'];

            $ops['ktp_status']      = trim((string)$this->input->post('ktp_status')) ?: ($ktpUrl !== '' ? 'diterima' : 'belum');
            if ($ktpUrl !== '' && $ops['ktp_status'] === 'belum') $ops['ktp_status'] = 'diterima';
            $ops['ktp_link']        = $ktpUrl;

            $prevWhStok = !empty($ops['wh_pindah_stok']);
            $ops['wh_pindah_stok']  = $this->input->post('wh_pindah_stok') ? 1 : 0;
            if ($ops['wh_pindah_stok'] && !$prevWhStok) {
                $ops['wh_pindah_stok_by'] = $nama_user;
                $ops['wh_pindah_stok_at'] = $nowDt;
            }

            $ops['zero_check_link'] = $zeroUrl;
            if ($notifEvent === 'zero_check') {
                $ops['zero_check_sent_at'] = $nowDt;
                $ops['zero_check_sent_by'] = $nama_user;
            }

            // Khusus TLD Soca Mata
            if (($po->visilab_jenis ?? '') === 'tld_soca') {
                $ops['soca_po_tld_status']    = trim((string)$this->input->post('soca_po_tld_status')) ?: 'belum';
                $ops['soca_po_tld_no']        = trim((string)$this->input->post('soca_po_tld_no'));
                $prevSocaFin                  = $ops['soca_finance_status'] ?? 'belum';
                $ops['soca_finance_status']   = trim((string)$this->input->post('soca_finance_status')) ?: 'belum';
                if ($ops['soca_finance_status'] === 'info_admin' && $prevSocaFin !== 'info_admin' && $notifEvent === '') {
                    $notifEvent = 'soca_finance_info_admin';
                }
                $ops['soca_nuklindo_status']  = trim((string)$this->input->post('soca_nuklindo_status')) ?: 'belum';
                $ops['soca_nuklindo_catatan'] = trim((string)$this->input->post('soca_nuklindo_catatan'));
            }

            $ops['tld_kirim_kwitansi_diminta'] = $this->input->post('tld_kirim_kwitansi_diminta') ? 1 : 0;
            $ops['tld_updated_at'] = $nowDt;
            $ops['tld_updated_by'] = $nama_user;

            $changes[] = 'KTP User: ' . strtoupper($ops['ktp_status']);
            if ($ops['wh_pindah_stok']) $changes[] = 'Stok TLD Customer: Dipindahkan WH';
            if ($zeroUrl !== '') $changes[] = 'Surat Zero Check: Terlampir';
            if (($po->visilab_jenis ?? '') === 'tld_soca') {
                $changes[] = 'Soca Mata PO: ' . strtoupper($ops['soca_po_tld_status']) . ' / Finance: ' . strtoupper($ops['soca_finance_status']) . ' / Nuklindo: ' . strtoupper($ops['soca_nuklindo_status']);
            }
        }

        $this->md_po_system->updatePo($id_po, [
            'visilab_ops_json' => json_encode($ops),
            'updated_at'       => $nowDt,
        ]);

        $logMsg = "Update Operasional PO Visilab (" . strtoupper($section ?: 'umum') . ") oleh {$nama_user}" . (!empty($changes) ? ': ' . implode(' | ', $changes) : '');
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        // Kirim notifikasi grup / personal bila diminta atau saat event khusus (Zero Check, Instruksi Stok WH, Soca Mata Finance -> Admin, Jadwal Jasa)
        $kirimNotif = ($this->input->post('kirim_notif_grup') === '1' || $notifEvent !== '');
        if ($kirimNotif) {
            $po_updated = $this->md_po_system->getPoById($id_po);
            waPoVisilabOpsGroup([
                'po'         => $po_updated,
                'section'    => $section,
                'event'      => $notifEvent,
                'ops'        => $ops,
                'action_by'  => $nama_user,
                'link'       => base_url('po_system/detail/' . $id_encrypted),
            ]);

            if ($notifEvent === 'soca_finance_info_admin') {
                $visIds = [];
                foreach ($this->md_po_system->getAdminVisilabUsers() as $vu) {
                    $visIds[] = (int)$vu->pengguna_id;
                }
                if (!empty($visIds)) {
                    $noPoLabel = $po_updated->no_po ?: $po_updated->kode_masuk;
                    $this->md_po_system->sendInAppNotif(
                        $visIds,
                        $id_po,
                        $id_encrypted,
                        "[TLD SOCA MATA] Finance ({$nama_user}) menginformasikan PO TLD Soca Mata untuk PO {$noPoLabel} sudah diproses. Admin Visilab dapat lanjut pemesanan ke Nuklindo.",
                        $myId
                    );
                }
            }
        }

        $this->session->set_flashdata('success', 'Progres operasional PO Visilab berhasil diperbarui' . ($kirimNotif ? ' & notifikasi terkirim!' : '!'));
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Update Status Pemenuhan Barang Inden menjadi Ready (Bertanggal)
     */
    public function update_barang_inden()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx        = $this->_getCurrentUserContext();
        $nama_user  = $ctx['nama'] ?: 'Staf';
        $can_update = (
            $ctx['can_cro'] ||
            $ctx['can_acc'] ||
            $ctx['can_gudang'] ||
            $ctx['can_gm'] ||
            $ctx['can_admin_visilab'] ||
            $ctx['can_mgr_visilab']
        );

        if (!$can_update) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memperbarui status pemenuhan barang!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || Md_po_system::isPoCancelled($po)) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK / DIBATALKAN tidak dapat diperbarui status pemenuhan barangnya.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $items_selected  = $this->input->post('items_ready'); // Array of id_item (kompatibel penuh + parsial)
        $item_qty_readys = $this->input->post('item_qty_ready');
        $item_catatans   = $this->input->post('item_catatan');
        $tanggal_ready   = $this->input->post('tanggal_ready') ?: date('Y-m-d');
        $catatan_inden   = trim((string)$this->input->post('catatan_inden'));

        if (empty($items_selected) || !is_array($items_selected)) {
            $this->session->set_flashdata('error', 'Silakan centang setidaknya satu barang yang ingin diperbarui status / jumlah Ready-nya!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $updated_names = [];
        foreach ($items_selected as $id_item) {
            $id_item = intval($id_item);
            $item = $this->db->get_where('po_masuk_item', ['id_item' => $id_item, 'id_po' => $id_po])->row();
            if (!$item) {
                continue;
            }

            $prev = Md_po_system::resolveItemQty($item);
            $qtyTotal = $prev['qty_total'];

            if (is_array($item_qty_readys) && isset($item_qty_readys[$id_item]) && trim((string)$item_qty_readys[$id_item]) !== '') {
                $newQtyReady = max(0.0, min($qtyTotal, (float)$item_qty_readys[$id_item]));
            } else {
                $newQtyReady = $qtyTotal;
            }

            $newQtyIndent  = max(0.0, round($qtyTotal - $newQtyReady, 2));
            $newStatusItem = ($newQtyIndent <= 0.0) ? 'ready' : 'indent';

            $catPerItem = (is_array($item_catatans) && array_key_exists($id_item, $item_catatans))
                ? trim((string)$item_catatans[$id_item])
                : null;
            if ($catPerItem !== null) {
                $finalCat = ($catPerItem !== '') ? $catPerItem : ($catatan_inden !== '' ? $catatan_inden : null);
            } else {
                $finalCat = ($catatan_inden !== '') ? $catatan_inden : $item->catatan_item;
            }

            $this->md_po_system->updateItem($id_item, [
                'status_item'   => $newStatusItem,
                'qty_ready'     => $newQtyReady,
                'tanggal_ready' => $tanggal_ready,
                'catatan_item'  => $finalCat
            ]);

            $satuan = $item->satuan ?: 'Unit';
            if ($newQtyIndent <= 0.0) {
                $updated_names[] = $item->nama_barang . ' (Ready ' . (float)$newQtyReady . '/' . (float)$qtyTotal . ' ' . $satuan . ' - Lengkap)';
            } elseif ($newQtyReady > 0.0) {
                $updated_names[] = $item->nama_barang . ' (Ready ' . (float)$newQtyReady . '/' . (float)$qtyTotal . ' ' . $satuan . ', Sisa Inden ' . (float)$newQtyIndent . ' ' . $satuan . ')';
            } else {
                $updated_names[] = $item->nama_barang . ' (Inden ' . (float)$qtyTotal . ' ' . $satuan . ')';
            }
        }

        if (empty($updated_names)) {
            $this->session->set_flashdata('error', 'Item barang yang dipilih tidak ditemukan pada PO ini.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Cek sisa barang inden (penuh maupun parsial) yang belum ready
        $this->md_po_system->syncIndentItemsToPoPending($id_po);
        $sisa_inden = $this->md_po_system->countIndentItems($id_po);
        $status_proses_baru = $po->status_proses;

        // Sinkronisasi status_proses PO:
        // - Jika semua barang & qty sudah ready ($sisa_inden === 0):
        //   * Bila GM sudah approve atau status sebelumnya PROSES SEBAGIAN -> SUDAH DI PROSES.
        //   * Bila sebelumnya tertahan di HOLD / INDENT -> buka kunci CRO menjadi sesuai -> BELUM DI PROSES.
        // - Jika masih ada sisa qty inden ($sisa_inden > 0) namun PO terlanjur SUDAH DI PROSES (misal penyesuaian manual):
        //   * Kembalikan status_proses menjadi PROSES SEBAGIAN agar status PO akurat.
        if ($sisa_inden === 0) {
            if (!Md_po_system::isWaitingPayment($po) && (in_array($po->gm_status, ['disetujui', 'sesuai']) || $po->status_proses === 'PROSES SEBAGIAN')) {
                $status_proses_baru = 'SUDAH DI PROSES';
                $this->md_po_system->updatePo($id_po, [
                    'status_proses' => 'SUDAH DI PROSES',
                    'updated_at'    => date('Y-m-d H:i:s')
                ]);
            } elseif ($po->cro_status === 'hold_indent' || $po->status_proses === 'HOLD / INDENT') {
                $status_proses_baru = 'BELUM DI PROSES';
                $nowUnlock = date('Y-m-d H:i:s');
                $elapsedUnlock = max(0, (int)($po->cro_timer_elapsed_sec ?? 0));
                if ($elapsedUnlock === 0 && empty($po->cro_timer_paused_at) && !empty($po->cro_date) && strpos((string)$po->cro_date, '0000-00-00') === false) {
                    $segLegacy = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($po->created_at ?? $po->tanggal_po, $po->cro_date) : 0.0;
                    $elapsedUnlock = (int)round($segLegacy * 3600);
                }
                $unlockData = [
                    'cro_cek_stok'          => 'STOK READY WAREHOUSE',
                    'cro_status'            => 'sesuai',
                    'cro_date'              => $nowUnlock,
                    'cro_timer_elapsed_sec' => $elapsedUnlock,
                    'cro_timer_started_at'  => $nowUnlock,
                    'cro_timer_paused_at'   => null,
                    'status'                => 'sesuai',
                    'status_proses'         => 'BELUM DI PROSES',
                    'updated_at'            => $nowUnlock
                ];
                $poItemsUnlock = $this->md_po_system->getItemsByPoId($id_po);
                if (empty($po->is_proses_visilab) && !empty($po->is_visilab)) {
                    $unlockData['is_visilab']          = 1;
                    $unlockData['is_proses_visilab']   = 1;
                    $unlockData['visilab_notified_at'] = $nowUnlock;
                    $unlockData['visilab_notified_by'] = sessPenggunaId();
                    if (empty($po->visilab_jenis)) {
                        $unlockData['visilab_jenis'] = Md_po_system::detectVisilabJenis($poItemsUnlock, $po->keterangan ?? '');
                    }
                }
                $this->md_po_system->updatePo($id_po, $unlockData);
                if (!empty($unlockData['is_proses_visilab'])) {
                    $visIds = array_map(function ($vu) { return (int)$vu->pengguna_id; }, $this->md_po_system->getAdminVisilabUsers());
                    if (!empty($visIds)) {
                        $noPoLbl = $po->no_po ?: $po->kode_masuk;
                        $custLbl = !empty($po->nama_customer) ? $po->nama_customer : ($po->master_nama_customer ?? '-');
                        $this->md_po_system->sendInAppNotif(
                            $visIds,
                            $id_po,
                            $id_encrypted,
                            "[PROSES PO VISILAB] Barang inden PO {$noPoLbl} ({$custLbl}) sudah READY dan otomatis diteruskan ke Admin Visilab.",
                            sessPenggunaId()
                        );
                    }
                }
            }
        } elseif ($po->status_proses === 'SUDAH DI PROSES') {
            $status_proses_baru = 'PROSES SEBAGIAN';
            $this->md_po_system->updatePo($id_po, [
                'cro_cek_stok'  => 'PROSES SEBAGIAN',
                'status_proses' => 'PROSES SEBAGIAN',
                'updated_at'    => date('Y-m-d H:i:s')
            ]);
        }

        $tgl_formatted = date('d/m/Y', strtotime($tanggal_ready));
        $logMsg = "Update Pemenuhan Barang / Inden (Tgl: " . $tgl_formatted . ") oleh " . $nama_user . ". Barang: " . implode(', ', $updated_names);
        if (!empty($catatan_inden)) $logMsg .= " | Catatan: " . $catatan_inden;
        if ($sisa_inden === 0) {
            $logMsg .= " [SEMUA BARANG SUDAH READY ➔ Status Proses: " . $status_proses_baru . "]";
        } else {
            $logMsg .= " [Sisa " . $sisa_inden . " item masih memiliki qty inden ➔ Status Proses: " . $status_proses_baru . "]";
        }

        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, sessPenggunaId(), $nama_user);

        // Kirim notifikasi WA update barang inden ke Grup Marketing & Grup Gudang
        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'inden_ready',
            'action_by'     => $nama_user,
            'action_status' => ($sisa_inden === 0) ? 'ready_all' : 'ready_partial',
            'updated_items' => $updated_names,
            'sisa_inden'    => $sisa_inden,
            'indent_items'  => $indent_items,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Berhasil memperbarui status pemenuhan ' . count($updated_names) . ' barang (Tgl: ' . $tgl_formatted . ')!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Aksi CRO: Release PO ke Warehouse (PO Barang), Sistem Ticketing (PO Jasa -> Approval Teknisi),
     * atau Sistem Instalasi (PO Jasa -> Grup Teknisi / Visilab), termasuk Mode Perapian Arsip (tautkan tiket/jadwal existing tanpa mengganggu data lama).
     */
    public function release_to_warehouse()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'CRO';
        $myId      = $ctx['id'];

        if (!$ctx['can_cro']) {
            $this->session->set_flashdata('error', 'Hanya CRO atau Administrator yang dapat me-release PO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $isRejected = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || Md_po_system::isPoCancelled($po));
        if ($isRejected) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK / DIBATALKAN tidak dapat di-release.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (($po->cro_status ?? '') !== 'sesuai') {
            $this->session->set_flashdata('error', 'PO harus lolos verifikasi CRO (Status: Sesuai) terlebih dahulu sebelum di-release!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $target = strtolower(trim((string)$this->input->post('release_target')));
        if (!in_array($target, ['warehouse', 'ticketing', 'instalasi'], true)) {
            $target = 'warehouse';
        }
        $mode = strtolower(trim((string)$this->input->post('release_mode')));
        if (!in_array($mode, ['baru', 'arsip'], true)) {
            $mode = 'baru';
        }
        $isVisilabFlow = !empty($po->is_proses_visilab);
        $isVisilabJasa = ($isVisilabFlow && ($po->visilab_jenis ?? '') === 'jasa');
        $catatan       = trim((string)$this->input->post('release_wh_catatan'));
        $now           = date('Y-m-d H:i:s');
        $curStatus     = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $curTarget     = Md_po_system::getReleaseTarget($po);
        $alreadyReleasedSameTarget = ($curStatus !== 'belum_release' && $curTarget === $target);

        if ($target === 'warehouse') {
            if ($isVisilabJasa) {
                $this->session->set_flashdata('error', 'PO Visilab jenis Jasa tidak perlu di-release ke Warehouse. Silakan pilih tujuan Sistem Ticketing atau Sistem Instalasi.');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }

            if (Md_po_system::isPaymentBlockingWarehouse($po)) {
                $this->session->set_flashdata('error', 'Release ke Warehouse terkunci! Untuk PO pembayaran Cash/DP, Bukti Pembayaran wajib diupload dan disetujui (Approved) oleh Pak Dirangga (Senior Finance) terlebih dahulu.');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }

            if ($isVisilabFlow && in_array($po->visilab_jenis ?? '', ['tld', 'tld_soca'], true) && !Md_po_system::isTldKtpComplete($po)) {
                $this->session->set_flashdata('error', 'PO TLD belum dapat di-release ke Warehouse karena KTP User TLD belum dilengkapi (lengkapi pada Card 3A).');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }

            $data_update = [
                'release_wh_catatan' => $catatan !== '' ? $catatan : null,
                'updated_at'         => $now,
            ];
            if ($this->md_po_system->hasReleaseJasaColumns()) {
                $data_update['release_target']     = 'warehouse';
                $data_update['release_sub_target'] = null;
                $data_update['release_mode']       = 'baru';
            }

            if (!$alreadyReleasedSameTarget) {
                $data_update['release_wh_status']  = 'released';
                $data_update['release_wh_user_id'] = $myId;
                $data_update['release_wh_date']    = $now;
            } else {
                if (empty($po->release_wh_user_id)) {
                    $data_update['release_wh_user_id'] = $myId;
                }
                if (empty($po->release_wh_date)) {
                    $data_update['release_wh_date'] = $now;
                }
            }

            $this->md_po_system->updatePo($id_po, $data_update);
            $this->md_po_system->syncIndentItemsToPoPending($id_po);

            $logMsg = $alreadyReleasedSameTarget
                ? "Pembaruan Notice Release PO ke Warehouse oleh CRO (" . $nama_user . ")"
                : "Notice Release PO: CRO (" . $nama_user . ") ➔ WAREHOUSE (Siap diproses pengiriman)";
            if ($catatan !== '') {
                $logMsg .= " | Catatan CRO: " . $catatan;
            }
            $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

            $po_updated = $this->md_po_system->getPoById($id_po);
            $items      = $this->md_po_system->getItemsByPoId($id_po);
            $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');
            $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;

            $whUsers = $this->md_po_system->getWarehouseUsers();
            $whIds   = [];
            foreach ($whUsers as $wu) {
                $whIds[] = (int)$wu->pengguna_id;
            }
            if (!empty($whIds)) {
                $notifWhMsg = "[RELEASE CRO ➔ WH] PO {$noPoLabel} ({$namaCust}) di-release oleh {$nama_user} untuk diproses pengiriman.";
                $this->md_po_system->sendInAppNotif($whIds, $id_po, $id_encrypted, $notifWhMsg, $myId);
            }

            $mktIds = array_filter([
                !empty($po_updated->id_sales) ? (int)$po_updated->id_sales : 0,
                !empty($po_updated->created_by) ? (int)$po_updated->created_by : 0,
            ]);
            if (!empty($mktIds)) {
                $notifMktMsg = "[INFO PO RELEASED] PO {$noPoLabel} ({$namaCust}) sudah di-release CRO ({$nama_user}) ke Warehouse.";
                $this->md_po_system->sendInAppNotif($mktIds, $id_po, $id_encrypted, $notifMktMsg, $myId);
            }

            waPoReleaseWarehouse([
                'po'        => $po_updated,
                'items'     => $items,
                'action_by' => $nama_user,
                'catatan'   => $catatan,
                'is_update' => $alreadyReleasedSameTarget,
                'link'      => base_url('po_system/detail/' . $id_encrypted),
            ]);

            $this->session->set_flashdata(
                'success',
                $alreadyReleasedSameTarget
                    ? 'Catatan & Notice Release PO ke Warehouse berhasil diperbarui dan dikirim ulang (Office & WA)!'
                    : 'Notice Release PO dari CRO ke Warehouse berhasil dikirim via Notifikasi Office & WA!'
            );
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // ==================== JALUR PO JASA: SISTEM TICKETING ATAU SISTEM INSTALASI ====================
        $subTarget = strtolower(trim((string)$this->input->post('release_sub_target')));
        if ($target === 'ticketing') {
            if (!in_array($subTarget, ['teknisi', 'visilab'], true)) {
                $subTarget = $isVisilabFlow ? 'visilab' : 'teknisi';
            }
        } else {
            if (!in_array($subTarget, ['teknisi', 'visilab', 'teknisi_visilab'], true)) {
                $subTarget = $isVisilabFlow ? 'visilab' : 'teknisi';
            }
        }

        $tiketId    = (int)$this->input->post('release_tiket_id');
        $tiketKode  = trim((string)$this->input->post('release_tiket_kode'));
        $jadwalId   = (int)$this->input->post('release_jadwal_id');
        $jadwalKode = trim((string)$this->input->post('release_jadwal_kode'));

        if ($tiketId > 0) {
            $tkRow = $this->md_po_system->getLinkedTiketById($tiketId);
            if ($tkRow) {
                $tiketKode = (string)($tkRow->kode_tiket ?: $tiketKode);
            } else {
                $tiketId = 0;
            }
        }
        if ($jadwalId > 0) {
            $jdRow = $this->md_po_system->getLinkedJadwalById($jadwalId);
            if ($jdRow) {
                $jadwalKode = (string)($jdRow->kode_jadwal ?: $jadwalKode);
                if ($tiketId <= 0 && !empty($jdRow->id_tiket)) {
                    $tiketId = (int)$jdRow->id_tiket;
                }
                if ($tiketKode === '' && !empty($jdRow->kode_tiket)) {
                    $tiketKode = (string)$jdRow->kode_tiket;
                }
            } else {
                $jadwalId = 0;
            }
        }

        $targetLabel = ($target === 'ticketing') ? 'Sistem Ticketing' : 'Sistem Instalasi';
        $subLabelMap = ['teknisi' => 'Teknisi', 'visilab' => 'Visilab', 'teknisi_visilab' => 'Teknisi & Visilab'];
        $subLabel    = $subLabelMap[$subTarget] ?? 'Teknisi';

        if ($mode === 'arsip') {
            // Mode perapian administrasi: wajib punya nomor/tautan tiket atau jadwal existing; tidak mengubah tabel tiket/jadwal dan tidak mengirim notif ulang
            $hasRef = ($target === 'ticketing')
                ? ($tiketId > 0 || $tiketKode !== '')
                : ($jadwalId > 0 || $jadwalKode !== '' || $tiketId > 0 || $tiketKode !== '');
            if (!$hasRef) {
                $this->session->set_flashdata('error', 'Untuk Mode Perapian Administrasi (Sudah Selesai), mohon pilih atau isi Nomor Tiket / Kode Jadwal Instalasi yang sudah ada terlebih dahulu!');
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }

            $data_update = [
                'release_wh_status'       => 'terkirim',
                'release_wh_user_id'      => !empty($po->release_wh_user_id) ? $po->release_wh_user_id : $myId,
                'release_wh_date'         => !empty($po->release_wh_date) ? $po->release_wh_date : $now,
                'release_wh_catatan'      => $catatan !== '' ? $catatan : null,
                'wh_terkirim_date'        => !empty($po->wh_terkirim_date) ? $po->wh_terkirim_date : $now,
                'wh_updated_by'           => $myId,
                'wh_updated_at'           => $now,
                'updated_at'              => $now,
            ];
            if ($this->md_po_system->hasReleaseJasaColumns()) {
                $data_update['release_target']          = $target;
                $data_update['release_sub_target']      = $subTarget;
                $data_update['release_mode']            = 'arsip';
                $data_update['release_tiket_id']        = $tiketId > 0 ? $tiketId : null;
                $data_update['release_tiket_kode']      = $tiketKode !== '' ? $tiketKode : null;
                $data_update['release_jadwal_id']       = $jadwalId > 0 ? $jadwalId : null;
                $data_update['release_jadwal_kode']     = $jadwalKode !== '' ? $jadwalKode : null;
                $data_update['release_teknisi_status']  = 'selesai';
                $data_update['release_teknisi_user_id'] = $myId;
                $data_update['release_teknisi_date']    = $now;
                $data_update['release_teknisi_catatan'] = 'Perapian administrasi — tertaut ke data existing (selesai)';
            }

            $this->md_po_system->updatePo($id_po, $data_update);
            $this->md_po_system->syncIndentItemsToPoPending($id_po);

            $refParts = [];
            if ($tiketKode !== '') $refParts[] = 'Tiket: ' . $tiketKode;
            if ($jadwalKode !== '') $refParts[] = 'Jadwal: ' . $jadwalKode;
            $refStr = implode(' | ', $refParts);
            $logMsg = "Perapian Administrasi PO Jasa: CRO ({$nama_user}) menautkan PO ke {$targetLabel} ({$subLabel}) [SUDAH SELESAI - {$refStr}] tanpa mengubah tiket/jadwal lama & tanpa notif ulang.";
            if ($catatan !== '') $logMsg .= " | Catatan: " . $catatan;
            $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

            $this->session->set_flashdata('success', "Perapian administrasi berhasil! PO ditautkan ke {$targetLabel} ({$refStr}) dengan status Selesai — tiket/jadwal lama tidak berubah dan tidak ada notifikasi ulang yang dikirim.");
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        // Mode Release Baru (berjalan normal untuk PO Jasa baru)
        if (Md_po_system::isPaymentBlockingWarehouse($po)) {
            $this->session->set_flashdata('error', 'Release baru terkunci! Untuk PO pembayaran Cash/DP, pembayaran wajib di-approve Accounting/Finance terlebih dahulu. (Untuk perapian PO lama yang sudah selesai, gunakan Mode Perapian Administrasi.)');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $data_update = [
            'release_wh_catatan' => $catatan !== '' ? $catatan : null,
            'updated_at'         => $now,
        ];
        if (!$alreadyReleasedSameTarget) {
            $data_update['release_wh_status']  = 'released';
            $data_update['release_wh_user_id'] = $myId;
            $data_update['release_wh_date']    = $now;
        } else {
            if (empty($po->release_wh_user_id)) $data_update['release_wh_user_id'] = $myId;
            if (empty($po->release_wh_date)) $data_update['release_wh_date'] = $now;
        }
        if ($this->md_po_system->hasReleaseJasaColumns()) {
            $data_update['release_target']      = $target;
            $data_update['release_sub_target']  = $subTarget;
            $data_update['release_mode']        = 'baru';
            if ($tiketId > 0) $data_update['release_tiket_id'] = $tiketId;
            if ($tiketKode !== '') $data_update['release_tiket_kode'] = $tiketKode;
            if ($jadwalId > 0) $data_update['release_jadwal_id'] = $jadwalId;
            if ($jadwalKode !== '') $data_update['release_jadwal_kode'] = $jadwalKode;
            if (!$alreadyReleasedSameTarget || empty($po->release_teknisi_status) || $po->release_teknisi_status === 'ditolak') {
                $data_update['release_teknisi_status']  = ($target === 'ticketing') ? 'menunggu_approval' : 'menunggu_open';
                $data_update['release_teknisi_user_id'] = null;
                $data_update['release_teknisi_date']    = null;
                $data_update['release_teknisi_catatan'] = null;
            }
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        $logMsg = ($target === 'ticketing')
            ? "Release PO Jasa: CRO ({$nama_user}) ➔ SISTEM TICKETING ({$subLabel} — Menunggu Approval Teknisi untuk support ticketing)"
            : "Release PO Jasa: CRO ({$nama_user}) ➔ SISTEM INSTALASI (Grup {$subLabel} — Open Sistem Instalasi)";
        if ($catatan !== '') $logMsg .= " | Catatan CRO: " . $catatan;
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated = $this->md_po_system->getPoById($id_po);
        $items      = $this->md_po_system->getItemsByPoId($id_po);
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;

        $picUsers = $this->md_po_system->getTeknisiApproverUsers($subTarget);
        $picIds   = [];
        foreach ($picUsers as $pu) {
            $picIds[] = (int)$pu->pengguna_id;
        }
        if (!empty($picIds)) {
            $notifPicMsg = ($target === 'ticketing')
                ? "[APPROVAL TICKETING PO JASA] CRO ({$nama_user}) me-release PO {$noPoLabel} ({$namaCust}) ke Sistem Ticketing. Mohon approval Teknisi untuk support kebutuhan ticketing."
                : "[OPEN SISTEM INSTALASI PO JASA] CRO ({$nama_user}) me-release PO {$noPoLabel} ({$namaCust}) ke Grup {$subLabel} untuk open di Sistem Instalasi.";
            $this->md_po_system->sendInAppNotif($picIds, $id_po, $id_encrypted, $notifPicMsg, $myId);
        }

        $mktIds = array_filter([
            !empty($po_updated->id_sales) ? (int)$po_updated->id_sales : 0,
            !empty($po_updated->created_by) ? (int)$po_updated->created_by : 0,
        ]);
        if (!empty($mktIds)) {
            $notifMktMsg = "[INFO PO JASA RELEASED] PO {$noPoLabel} ({$namaCust}) di-release CRO ({$nama_user}) ke {$targetLabel} ({$subLabel}).";
            $this->md_po_system->sendInAppNotif($mktIds, $id_po, $id_encrypted, $notifMktMsg, $myId);
        }

        waPoReleaseJasa([
            'po'         => $po_updated,
            'items'      => $items,
            'target'     => $target,
            'sub_target' => $subTarget,
            'action_by'  => $nama_user,
            'catatan'    => $catatan,
            'is_update'  => $alreadyReleasedSameTarget,
            'pic_users'  => $picUsers,
            'link'       => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata(
            'success',
            ($target === 'ticketing')
                ? "Release PO Jasa ke Sistem Ticketing berhasil! Permintaan approval telah dikirim ke {$subLabel} (Office & WA)."
                : "Release PO Jasa ke Sistem Instalasi berhasil! Pemberitahuan telah dikirim ke Grup {$subLabel} untuk open di Sistem Instalasi."
        );
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Approval Teknisi (untuk Release Ticketing) & Update Progres / Tautan Tiket / Jadwal Instalasi PO Jasa
     */
    public function update_release_jasa()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Teknisi';
        $myId      = $ctx['id'];

        $target = Md_po_system::getReleaseTarget($po);
        if (!in_array($target, ['ticketing', 'instalasi'], true)) {
            $this->session->set_flashdata('error', 'PO ini tidak berada di jalur release Sistem Ticketing / Sistem Instalasi.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || Md_po_system::isPoCancelled($po)) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK / DIBATALKAN tidak dapat diperbarui.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $keputusan = strtolower(trim((string)$this->input->post('keputusan_jasa')));
        if (!in_array($keputusan, ['disetujui', 'selesai', 'ditolak'], true)) {
            $this->session->set_flashdata('error', 'Pilihan status tindak lanjut PO Jasa tidak valid.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $canAct = ($ctx['can_teknisi_approver'] || $ctx['can_cro'] || isAdmin());
        if ($target === 'ticketing' && in_array($keputusan, ['disetujui', 'ditolak'], true) && !$ctx['can_teknisi_approver'] && !isAdmin()) {
            $this->session->set_flashdata('error', 'Approval kebutuhan Ticketing hanya dapat dilakukan oleh PIC Teknisi / Head of Technician / Visilab / Administrator.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }
        if (!$canAct) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memperbarui tindak lanjut PO Jasa ini.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $catatan = trim((string)$this->input->post('release_teknisi_catatan'));
        if ($keputusan === 'ditolak' && $catatan === '') {
            $this->session->set_flashdata('error', 'Catatan / alasan penolakan wajib diisi!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $tiketId    = (int)$this->input->post('release_tiket_id');
        $tiketKode  = trim((string)$this->input->post('release_tiket_kode'));
        $jadwalId   = (int)$this->input->post('release_jadwal_id');
        $jadwalKode = trim((string)$this->input->post('release_jadwal_kode'));

        if ($tiketId > 0) {
            $tkRow = $this->md_po_system->getLinkedTiketById($tiketId);
            if ($tkRow) {
                $tiketKode = (string)($tkRow->kode_tiket ?: $tiketKode);
            } else {
                $tiketId = 0;
            }
        }
        if ($jadwalId > 0) {
            $jdRow = $this->md_po_system->getLinkedJadwalById($jadwalId);
            if ($jdRow) {
                $jadwalKode = (string)($jdRow->kode_jadwal ?: $jadwalKode);
            } else {
                $jadwalId = 0;
            }
        }

        $now = date('Y-m-d H:i:s');
        $newRelWhStatus = ($keputusan === 'selesai') ? 'terkirim' : (($keputusan === 'disetujui') ? 'diproses_gudang' : 'released');

        $data_update = [
            'release_wh_status'       => $newRelWhStatus,
            'release_teknisi_status'  => $keputusan,
            'release_teknisi_user_id' => $myId,
            'release_teknisi_date'    => $now,
            'release_teknisi_catatan' => $catatan !== '' ? $catatan : null,
            'wh_updated_by'           => $myId,
            'wh_updated_at'           => $now,
            'updated_at'              => $now,
        ];
        if ($keputusan === 'disetujui' && empty($po->wh_proses_date)) {
            $data_update['wh_proses_date']    = $now;
            $data_update['wh_proses_user_id'] = $myId;
        }
        if ($keputusan === 'selesai') {
            $data_update['wh_terkirim_date'] = $now;
        }
        if ($tiketId > 0) {
            $data_update['release_tiket_id'] = $tiketId;
        }
        if ($tiketKode !== '') {
            $data_update['release_tiket_kode'] = $tiketKode;
        }
        if ($jadwalId > 0) {
            $data_update['release_jadwal_id'] = $jadwalId;
        }
        if ($jadwalKode !== '') {
            $data_update['release_jadwal_kode'] = $jadwalKode;
        }

        $this->md_po_system->updatePo($id_po, $data_update);

        $targetLabel = ($target === 'ticketing') ? 'Sistem Ticketing' : 'Sistem Instalasi';
        $statusTxt = ($keputusan === 'selesai')
            ? 'SELESAI'
            : (($keputusan === 'disetujui')
                ? ($target === 'ticketing' ? 'DISETUJUI TEKNISI (Support Ticketing)' : 'OPEN SISTEM INSTALASI')
                : 'DITOLAK / PERLU KOORDINASI');

        $logMsg = "Update {$targetLabel} oleh {$nama_user}: {$statusTxt}";
        if ($tiketKode !== '') $logMsg .= " | Tiket: {$tiketKode}";
        if ($jadwalKode !== '') $logMsg .= " | Jadwal: {$jadwalKode}";
        if ($catatan !== '') $logMsg .= " | Catatan: {$catatan}";
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated = $this->md_po_system->getPoById($id_po);
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        $notifyIds = array_filter([
            (int)($po_updated->release_wh_user_id ?? 0),
            (int)($po_updated->cro_user_id ?? 0),
            (int)($po_updated->id_sales ?? 0),
            (int)($po_updated->created_by ?? 0),
            725,
        ]);
        if (!empty($notifyIds)) {
            $this->md_po_system->sendInAppNotif(
                $notifyIds,
                $id_po,
                $id_encrypted,
                "[{$targetLabel}] PO {$noPoLabel} ({$namaCust}): {$statusTxt} oleh {$nama_user}" . ($tiketKode !== '' ? " (Tiket: {$tiketKode})" : '') . ($jadwalKode !== '' ? " (Jadwal: {$jadwalKode})" : '') . '.',
                $myId
            );
        }

        waPoReleaseJasaUpdate([
            'po'          => $po_updated,
            'target'      => $target,
            'keputusan'   => $keputusan,
            'status_text' => $statusTxt,
            'action_by'   => $nama_user,
            'catatan'     => $catatan,
            'tiket_kode'  => $tiketKode ?: ($po_updated->release_tiket_kode ?? ''),
            'jadwal_kode' => $jadwalKode ?: ($po_updated->release_jadwal_kode ?? ''),
            'link'        => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata('success', "Status {$targetLabel} berhasil diperbarui menjadi: {$statusTxt}!");
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Endpoint AJAX read-only: cari tiket existing di sistem Ticketing untuk tautan perapian arsip PO Jasa
     */
    public function cari_tiket_existing()
    {
        $q    = trim((string)$this->input->get('q'));
        $rows = $this->md_po_system->searchExistingTickets($q, 20);
        $statusMap = [1 => 'New', 2 => 'On Progress', 3 => 'Review/Revisi', 4 => 'Closed', 5 => 'Closed'];
        $items = [];
        foreach ($rows as $r) {
            $stNum = (int)($r->status_tiket ?? 0);
            $items[] = [
                'id_tiket'   => (int)$r->id_tiket,
                'kode_tiket' => (string)($r->kode_tiket ?? ''),
                'subject'    => (string)($r->subject ?? ''),
                'pelanggan'  => (string)($r->nama_pelanggan ?? ''),
                'status'     => $statusMap[$stNum] ?? ('Status ' . $stNum),
                'tanggal'    => !empty($r->created_at) ? date('d/m/Y', strtotime($r->created_at)) : '',
                'detail_url' => base_url('tiket/show/detail_tiket/' . encrypt($r->id_tiket)),
            ];
        }
        $this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode(['status' => true, 'items' => $items]));
    }

    /**
     * Endpoint AJAX read-only: cari jadwal instalasi existing untuk tautan perapian arsip PO Jasa
     */
    public function cari_jadwal_instalasi_existing()
    {
        $q    = trim((string)$this->input->get('q'));
        $rows = $this->md_po_system->searchExistingJadwalInstalasi($q, 20);
        $items = [];
        foreach ($rows as $r) {
            $items[] = [
                'id'             => (int)$r->id,
                'kode_jadwal'    => (string)($r->kode_jadwal ?? ''),
                'no_po'          => (string)($r->no_po ?? ''),
                'nama_customer'  => (string)($r->nama_customer ?? ''),
                'unit_instalasi' => (string)($r->unit_instalasi ?? ''),
                'jenis_po'       => (string)($r->jenis_po ?? ''),
                'kode_tiket'     => (string)($r->kode_tiket ?? ''),
                'tanggal'        => !empty($r->tanggal_mulai) ? date('d/m/Y', strtotime($r->tanggal_mulai)) : '',
                'status'         => strtoupper((string)($r->status ?? '')),
            ];
        }
        $this->output->set_content_type('application/json', 'utf-8')->set_output(json_encode(['status' => true, 'items' => $items]));
    }

    /**
     * Update Progres Pengiriman oleh Warehouse / Gudang (terpantau oleh Team Marketing & CRO)
     */
    public function update_pengiriman_warehouse()
    {
        $id_encrypted = $this->input->post('id_po');
        $id_po        = decrypt($id_encrypted);
        $po           = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }

        $ctx       = $this->_getCurrentUserContext();
        $nama_user = $ctx['nama'] ?: 'Warehouse';
        $myId      = $ctx['id'];

        if (!$ctx['can_update_pengiriman']) {
            $this->session->set_flashdata('error', 'Hanya Tim Warehouse/Gudang, CRO, Administrator, atau PIC yang ditunjuk yang dapat memperbarui status pengiriman PO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $isRejected   = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak' || Md_po_system::isPoCancelled($po));
        $curRelStatus = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $isGmApproved = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);

        if ($isRejected) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK / DIBATALKAN tidak dapat diproses pengirimannya.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (Md_po_system::getReleaseTarget($po) !== 'warehouse') {
            $this->session->set_flashdata('error', 'PO ini di-release ke Sistem Ticketing / Instalasi, bukan melalui pengiriman Warehouse.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (!empty($po->is_proses_visilab) && ($po->visilab_jenis ?? '') === 'jasa') {
            $this->session->set_flashdata('error', 'PO Visilab jenis Jasa tidak diproses melalui pengiriman Warehouse.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (Md_po_system::isPaymentBlockingWarehouse($po)) {
            $this->session->set_flashdata('error', 'Progres pengiriman Warehouse terkunci sampai bukti pembayaran PO Cash/DP disetujui oleh Pak Dirangga (Senior Finance)!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($curRelStatus === 'belum_release' && !$isGmApproved) {
            $this->session->set_flashdata('error', 'PO belum di-release oleh CRO ke Warehouse.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $newStatus = trim((string)$this->input->post('release_wh_status'));
        $validStatuses = ['released', 'diproses_gudang', 'dalam_pengiriman', 'terkirim'];
        if (!in_array($newStatus, $validStatuses, true)) {
            $this->session->set_flashdata('error', 'Status pengiriman tidak valid.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $now             = date('Y-m-d H:i:s');
        $whEkspedisi     = trim((string)$this->input->post('wh_ekspedisi'));
        $whNoResi        = trim((string)$this->input->post('wh_no_resi'));
        $whKirimRaw      = trim((string)$this->input->post('wh_kirim_date'));
        $whPenerima      = trim((string)$this->input->post('wh_penerima_nama'));
        $whTerkirimRaw   = trim((string)$this->input->post('wh_terkirim_date'));
        $whCatatan       = trim((string)$this->input->post('wh_catatan'));

        $normalizeDt = function ($raw) {
            $raw = trim((string)$raw);
            if ($raw === '') {
                return null;
            }
            $ts = strtotime(str_replace('T', ' ', $raw));
            return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
        };

        $whKirimDate    = $normalizeDt($whKirimRaw);
        $whTerkirimDate = $normalizeDt($whTerkirimRaw);

        $data_update = [
            'release_wh_status' => $newStatus,
            'wh_ekspedisi'      => $whEkspedisi !== '' ? $whEkspedisi : null,
            'wh_no_resi'        => $whNoResi !== '' ? $whNoResi : null,
            'wh_penerima_nama'  => $whPenerima !== '' ? $whPenerima : null,
            'wh_catatan'        => $whCatatan !== '' ? $whCatatan : null,
            'wh_updated_by'     => $myId,
            'wh_updated_at'     => $now,
            'updated_at'        => $now,
        ];

        if (empty($po->release_wh_date)) {
            $data_update['release_wh_date']    = $now;
            $data_update['release_wh_user_id'] = !empty($po->cro_user_id) ? (int)$po->cro_user_id : $myId;
        }

        if (in_array($newStatus, ['diproses_gudang', 'dalam_pengiriman', 'terkirim'], true)) {
            if (empty($po->wh_proses_date)) {
                $data_update['wh_proses_date']    = $now;
                $data_update['wh_proses_user_id'] = $myId;
            }
        }

        if ($whKirimDate !== null) {
            $data_update['wh_kirim_date'] = $whKirimDate;
        } elseif (in_array($newStatus, ['dalam_pengiriman', 'terkirim'], true) && empty($po->wh_kirim_date)) {
            $data_update['wh_kirim_date'] = $now;
        }

        if ($whTerkirimDate !== null) {
            $data_update['wh_terkirim_date'] = $whTerkirimDate;
        } elseif ($newStatus === 'terkirim' && empty($po->wh_terkirim_date)) {
            $data_update['wh_terkirim_date'] = $now;
        }

        $docUpdated = false;
        if ($this->input->post('include_doc_links') === '1') {
            $data_update['doc_gudang_sj']           = trim((string)$this->input->post('doc_gudang_sj'));
            $data_update['doc_gudang_resi']         = trim((string)$this->input->post('doc_gudang_resi'));
            $data_update['doc_gudang_packing_list'] = trim((string)$this->input->post('doc_gudang_packing_list'));
            $data_update['doc_gudang_sstb']         = trim((string)$this->input->post('doc_gudang_sstb'));
            $data_update['doc_gudang_dokumentasi']  = trim((string)$this->input->post('doc_gudang_dokumentasi'));
            $data_update['doc_gudang_updated_at']   = $now;
            $docUpdated = true;
        }

        $this->md_po_system->updatePo($id_po, $data_update);
        $this->md_po_system->syncIndentItemsToPoPending($id_po);

        if ($docUpdated) {
            $this->load->model('md_tracking');
            $this->md_tracking->syncFromPoMasukGudang($id_po);
        }

        $statusLabels = [
            'released'         => 'Released ke Warehouse',
            'diproses_gudang'  => 'Diproses / Packing Gudang',
            'dalam_pengiriman' => 'Dalam Pengiriman ke Customer',
            'terkirim'         => 'Terkirim / Diterima Customer',
        ];
        $statusText = $statusLabels[$newStatus] ?? strtoupper($newStatus);

        $logMsg = "Update Progres Pengiriman Warehouse ➔ " . $statusText . " oleh " . $nama_user;
        if ($whEkspedisi !== '') $logMsg .= " | Ekspedisi: " . $whEkspedisi;
        if ($whNoResi !== '')    $logMsg .= " | Resi/SJ: " . $whNoResi;
        if ($whPenerima !== '')  $logMsg .= " | Penerima: " . $whPenerima;
        if ($whCatatan !== '')   $logMsg .= " | Catatan: " . $whCatatan;
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        // Kirim Notifikasi In-App Office ke Marketing pemilik PO & CRO
        $po_updated = $this->md_po_system->getPoById($id_po);
        $namaCust   = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');
        $noPoLabel  = $po_updated->no_po ?: $po_updated->kode_masuk;

        $notifyIds = array_filter([
            !empty($po_updated->id_sales) ? (int)$po_updated->id_sales : 0,
            !empty($po_updated->created_by) ? (int)$po_updated->created_by : 0,
            !empty($po_updated->release_wh_user_id) ? (int)$po_updated->release_wh_user_id : 0,
            !empty($po_updated->cro_user_id) ? (int)$po_updated->cro_user_id : 0,
        ]);
        if (!empty($notifyIds)) {
            $notifMsg = "[PENGIRIMAN PO] {$noPoLabel} ({$namaCust}): {$statusText}" . ($whNoResi !== '' ? " (Resi: {$whNoResi})" : '') . ".";
            $this->md_po_system->sendInAppNotif($notifyIds, $id_po, $id_encrypted, $notifMsg, $myId);
        }

        // Kirim notifikasi WA personal ke Pak Moko & Pak Budi saat status masuk tahap Packing Gudang
        if ($newStatus === 'diproses_gudang') {
            waPoPackingPersonal([
                'po'        => $po_updated,
                'items'     => $this->md_po_system->getItemsByPoId($id_po),
                'action_by' => $nama_user,
                'link'      => base_url('po_system/detail/' . $id_encrypted),
            ]);
        }

        $this->session->set_flashdata('success', 'Progres pengiriman PO berhasil diperbarui menjadi: ' . $statusText . '!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Legacy / Quick Verifikasi fallback
     */
    public function verifikasi()
    {
        $id_encrypted = $this->input->post('id_po');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Hapus PO (Soft Delete)
     */
    public function hapus($id_encrypted)
    {
        if (!isAdmin()) {
            $this->session->set_flashdata('error', 'Hanya Administrator yang memiliki hak akses untuk menghapus data PO!');
            redirect('po_system');
            return;
        }

        $id_po = decrypt($id_encrypted);
        $po    = $this->md_po_system->getPoById($id_po);

        if (!$po) {
            show_404();
            return;
        }



        $this->md_po_system->deletePo($id_po);

        if (!empty($po->id_deal_afiliasi)) {
            $this->_cleanupOldPoDealLink((int)$po->id_deal_afiliasi, $po->kode_masuk ?: ('PO#' . $po->id_po), true);
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Admin');
        $this->md_po_system->addLog($id_po, $po->status, 'deleted', 'PO dihapus oleh ' . $nama_user, sessPenggunaId(), $nama_user);

        $this->session->set_flashdata('success', 'Data PO No. ' . $po->no_po . ' berhasil dihapus.');
        redirect('po_system');
    }

    /**
     * Cetak Laporan Rekap PO
     */
    public function cetak()
    {
        $status_filter        = $this->input->get('status');
        $status_proses_filter = $this->input->get('status_proses');
        $sales_filter         = $this->parseSalesFilter($this->input->get('sales'));
        $tgl_awal             = $this->input->get('tgl_awal');
        $tgl_akhir            = $this->input->get('tgl_akhir');
        $bulan_filter         = $this->input->get('bulan');
        $tahun_filter         = $this->input->get('tahun');
        if (!empty($bulan_filter)) $bulan_filter = str_pad((string)intval($bulan_filter), 2, '0', STR_PAD_LEFT);
        if (!empty($tahun_filter)) $tahun_filter = intval($tahun_filter);

        $data['po_list']       = $this->md_po_system->getAllPo($status_filter, $status_proses_filter, $sales_filter, $tgl_awal, $tgl_akhir, $bulan_filter, $tahun_filter);
        $data['tgl_awal']      = $tgl_awal;
        $data['tgl_akhir']     = $tgl_akhir;
        $data['cur_bulan']     = $bulan_filter;
        $data['cur_tahun']     = $tahun_filter;
        $data['status_proses'] = $status_proses_filter;
        $data['status_kroscek']= $status_filter;

        if ($sales_filter) {
            if ($sales_filter === '105_visilab') {
                $data['nama_sales'] = 'Muhammad Tamrin Visilab';
            } elseif ($sales_filter === '745_visilab') {
                $data['nama_sales'] = 'Nurdiansyah Visilab';
            } else {
                $userSales = $this->md_pengguna->getById((int)$sales_filter);
                $data['nama_sales'] = is_array($userSales) ? $userSales[0]->nama : ($userSales->nama ?? '-');
            }
        } else {
            $data['nama_sales'] = 'Semua Marketing';
        }

        $this->load->view('pages/po/v_po_print', $data);
    }

    private function _buildAfiliasiProdukSummary($items_data, $no_po)
    {
        $parts = [];
        if (!empty($items_data) && is_array($items_data)) {
            foreach ($items_data as $item) {
                $nama = trim((string)($item['nama_barang'] ?? ''));
                if ($nama === '') {
                    continue;
                }
                $qty = (float)($item['qty'] ?? 1);
                $satuan = trim((string)($item['satuan'] ?? 'Unit'));
                if ($qty > 1) {
                    $qtyStr = (fmod($qty, 1) == 0)
                        ? number_format($qty, 0, '.', '')
                        : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
                    $parts[] = $nama . ' (' . $qtyStr . ($satuan !== '' ? ' ' . $satuan : '') . ')';
                } else {
                    $parts[] = $nama;
                }
            }
        }

        if (empty($parts)) {
            return 'PO ' . trim((string)$no_po);
        }

        return mb_strimwidth(implode(', ', $parts), 0, 250, '...');
    }

    private function _sanitizeSyncPoToken($val)
    {
        return trim(str_replace(['[', ']'], ['(', ')'], (string)$val));
    }

    private function _mergeSyncPoNote($existingNote, $kodeMasuk, $noPo, $namaCustomer, $poKeterangan = '')
    {
        $kodeSafe = $this->_sanitizeSyncPoToken($kodeMasuk);
        $noPoSafe = $this->_sanitizeSyncPoToken($noPo);
        $custSafe = $this->_sanitizeSyncPoToken($namaCustomer);
        $tag      = "[Sync PO: {$kodeSafe} | No. PO: {$noPoSafe} | Customer: {$custSafe}]";

        $cleanExisting = trim((string)preg_replace('/\s*\[Sync PO:[^\]]*\]/', '', (string)$existingNote));
        if ($cleanExisting !== '') {
            return $cleanExisting . ' ' . $tag;
        }

        $ket = trim((string)$poKeterangan);
        return $tag . ($ket !== '' ? ' - ' . $ket : '');
    }

    private function _isAutoCreatedFromPo($deal, $kodeMasuk)
    {
        if (empty($deal) || ($deal['status_deal'] ?? '') !== 'Pending') {
            return false;
        }
        $kodeSafe = $this->_sanitizeSyncPoToken($kodeMasuk);
        return strpos(trim((string)($deal['catatan'] ?? '')), '[Sync PO: ' . $kodeSafe) === 0;
    }

    private function _cleanupOldPoDealLink($oldDealId, $kodeMasuk, $markDeleted = false)
    {
        $oldDealId = (int)$oldDealId;
        if ($oldDealId <= 0) {
            return;
        }

        $oldDeal = $this->Md_member_visiacademy->getDealById($oldDealId);
        if (!$oldDeal || ($oldDeal['status_deal'] ?? '') !== 'Pending') {
            return;
        }

        $kodeSafe = $this->_sanitizeSyncPoToken($kodeMasuk);
        if ($this->_isAutoCreatedFromPo($oldDeal, $kodeMasuk)) {
            if ($markDeleted) {
                $note = trim((string)($oldDeal['catatan'] ?? ''));
                $this->Md_member_visiacademy->updateDeal($oldDealId, [
                    'status_deal' => 'Batal',
                    'catatan'     => trim($note . " [PO {$kodeSafe} dihapus]"),
                ]);
            } else {
                $this->Md_member_visiacademy->deleteDeal($oldDealId);
            }
            return;
        }

        // Prospek berasal dari portal: lepas tag Sync PO saja dan biarkan prospek Pending tetap utuh
        $cleaned = trim((string)preg_replace('/\s*\[Sync PO:[^\]]*\]/', '', (string)($oldDeal['catatan'] ?? '')));
        $this->Md_member_visiacademy->updateDeal($oldDealId, ['catatan' => $cleaned]);
    }

    private function _syncPoToAfiliasi($poId, $kodeMasuk, $noPo, $namaCustomer, $itemsData, $nominalSubtotal, $keterangan, $idMemberAfiliasi, $persenKomisi, $selectedDealId, $oldDealId = 0, $oldMemberId = 0)
    {
        $persenKomisi = max(0.0, min(100.0, (float)$persenKomisi));
        $nilaiDasar   = max(0.0, (float)$nominalSubtotal);
        $nominalKomisi = round(($nilaiDasar * $persenKomisi) / 100, 2);

        $idMemberAfiliasi = (int)$idMemberAfiliasi;
        $selectedDealId   = (int)$selectedDealId;
        $oldDealId        = (int)$oldDealId;
        $oldMemberId      = (int)$oldMemberId;

        if ($idMemberAfiliasi <= 0) {
            if ($oldDealId > 0) {
                $this->_cleanupOldPoDealLink($oldDealId, $kodeMasuk, false);
            }
            return [
                'id_member_afiliasi'     => null,
                'persen_komisi_afiliasi' => 2.00,
                'id_deal_afiliasi'       => null,
            ];
        }

        $member = $this->Md_member_visiacademy->getMemberById($idMemberAfiliasi);
        if (!$member) {
            if ($oldDealId > 0) {
                $this->_cleanupOldPoDealLink($oldDealId, $kodeMasuk, false);
            }
            return [
                'id_member_afiliasi'     => null,
                'persen_komisi_afiliasi' => 2.00,
                'id_deal_afiliasi'       => null,
            ];
        }

        $produkSummary = $this->_buildAfiliasiProdukSummary($itemsData, $noPo);

        $targetDeal = null;
        if ($selectedDealId > 0) {
            $candidate = $this->Md_member_visiacademy->getDealById($selectedDealId);
            $validCandidate = $candidate
                && (int)($candidate['id_member'] ?? 0) === $idMemberAfiliasi
                && !$this->Md_member_visiacademy->isDealLinkedToOtherPo($selectedDealId, $poId);

            if ($validCandidate && $selectedDealId !== $oldDealId && ($candidate['status_deal'] ?? '') !== 'Pending') {
                $validCandidate = false;
            }

            if ($validCandidate) {
                $targetDeal = $candidate;
            } else {
                $selectedDealId = 0;
            }
        }

        if ($oldDealId > 0 && ($oldDealId !== $selectedDealId || $oldMemberId !== $idMemberAfiliasi)) {
            $this->_cleanupOldPoDealLink($oldDealId, $kodeMasuk, false);
        }

        $finalDealId = null;
        if ($selectedDealId > 0 && $targetDeal) {
            if (($targetDeal['status_deal'] ?? '') === 'Pending') {
                $isAutoNote = $this->_isAutoCreatedFromPo($targetDeal, $kodeMasuk);
                $kodeSafe   = $this->_sanitizeSyncPoToken($kodeMasuk);
                $noPoSafe   = $this->_sanitizeSyncPoToken($noPo);
                $custSafe   = $this->_sanitizeSyncPoToken($namaCustomer);
                $ketSafe    = trim((string)$keterangan);

                $updatedNote = $isAutoNote
                    ? "[Sync PO: {$kodeSafe} | No. PO: {$noPoSafe} | Customer: {$custSafe}]" . ($ketSafe !== '' ? " - {$ketSafe}" : '')
                    : $this->_mergeSyncPoNote($targetDeal['catatan'] ?? '', $kodeMasuk, $noPo, $namaCustomer, '');

                $this->Md_member_visiacademy->updateDeal($selectedDealId, [
                    'nama_produk'    => $produkSummary,
                    'estimasi_nilai' => $nilaiDasar,
                    'persen_komisi'  => $persenKomisi,
                    'nominal_komisi' => $nominalKomisi,
                    'catatan'        => $updatedNote,
                ]);
            }
            $finalDealId = $selectedDealId;
        } else {
            $kodeSafe = $this->_sanitizeSyncPoToken($kodeMasuk);
            $noPoSafe = $this->_sanitizeSyncPoToken($noPo);
            $custSafe = $this->_sanitizeSyncPoToken($namaCustomer);
            $ketSafe  = trim((string)$keterangan);
            $catatan  = "[Sync PO: {$kodeSafe} | No. PO: {$noPoSafe} | Customer: {$custSafe}]" . ($ketSafe !== '' ? " - {$ketSafe}" : '');

            $inserted = $this->Md_member_visiacademy->addDeal([
                'id_member'      => $idMemberAfiliasi,
                'nama_produk'    => $produkSummary,
                'estimasi_nilai' => $nilaiDasar,
                'persen_komisi'  => $persenKomisi,
                'nominal_komisi' => $nominalKomisi,
                'status_deal'    => 'Pending',
                'catatan'        => $catatan,
            ]);
            if ($inserted) {
                $finalDealId = (int)$this->db->insert_id() ?: null;
            }
        }

        return [
            'id_member_afiliasi'     => $idMemberAfiliasi,
            'persen_komisi_afiliasi' => $persenKomisi,
            'id_deal_afiliasi'       => $finalDealId,
        ];
    }
}
