<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Po_system extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->library('session');

        // Proteksi login
        if (!sessPenggunaId()) {
            redirect('login');
        }

        $this->load->model('md_po_system');
        $this->load->model('md_pengguna');
        $this->load->model('Md_member_visiacademy');
    }

    public function id_navbar()
    {
        $from = $this->input->get('from');
        if (in_array($from, ['marketing', 'helpdesk', 'accounting', 'inventory'], true)) {
            $this->session->set_userdata('po_from_nav', $from);
            return $from;
        }

        $session_nav = $this->session->userdata('po_from_nav');
        if (!empty($session_nav)) {
            return $session_nav;
        }

        $referer = $this->input->server('HTTP_REFERER');
        if (!empty($referer)) {
            if (strpos($referer, 'marketing') !== false) {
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
     * Ambil daftar karyawan aktif untuk dropdown pengaju PO (termasuk Teknisi, Marketing Visilab, & After Sales; kecuali Office Boy, Security, & Helper)
     */
    private function getPengajuList()
    {
        $pegawai = $this->md_pengguna->getAllPegawai();

        // Tambahkan juga data teknisi aktif (id_divisi = 7) atau akun khusus Visilab (754) & After Sales (747) bila belum masuk
        $existingIds = [];
        foreach ($pegawai as $p) {
            $existingIds[(int)$p->pengguna_id] = true;
        }

        $extraRows = $this->db->select('*')
            ->from('pengguna')
            ->where('is_active', 1)
            ->group_start()
                ->where('id_divisi', 7)
                ->or_where_in('pengguna_id', [747, 754])
                ->or_like('jabatan', 'teknisi', 'both')
                ->or_like('jabatan', 'visilab', 'both')
                ->or_like('jabatan', 'after sales', 'both')
            ->group_end()
            ->order_by('nama', 'ASC')
            ->get()
            ->result();

        foreach ($extraRows as $er) {
            $eid = (int)$er->pengguna_id;
            if (!isset($existingIds[$eid]) && !in_array($eid, [1, 92, 94, 724], true)) {
                $pegawai[] = $er;
                $existingIds[$eid] = true;
            }
        }

        $filtered = array_values(array_filter($pegawai, function ($p) {
            $jabatan = strtolower(trim($p->jabatan ?? ''));
            if (
                strpos($jabatan, 'office boy') !== false ||
                strpos($jabatan, 'security') !== false ||
                strpos($jabatan, 'satpam') !== false ||
                strpos($jabatan, 'helper') !== false ||
                $jabatan === 'ob'
            ) {
                return false;
            }
            return true;
        }));

        // Cari pengguna_id untuk Bob Ariyos
        $bobUser = $this->db->select('pengguna_id, nama, jabatan')
            ->from('pengguna')
            ->group_start()
                ->like('nama', 'Bob Ariyos', 'both')
                ->or_where_in('pengguna_id', [54, 69])
            ->group_end()
            ->order_by('is_active', 'DESC')
            ->get()
            ->row();

        $bobId = $bobUser ? (int)$bobUser->pengguna_id : 54;

        // Pastikan opsi eksplisit Bob Ariyos (Directur), Teknisi, Marketing Visilab, dan After Sales tersedia di daftar
        $specialUnits = [
            (object)[
                'pengguna_id' => $bobId,
                'nama'        => 'Bob Ariyos (Directur)',
                'jabatan'     => ''
            ],
            (object)[
                'pengguna_id' => 737,
                'nama'        => 'Teknisi',
                'jabatan'     => 'Divisi Teknisi'
            ],
            (object)[
                'pengguna_id' => 754,
                'nama'        => 'Marketing Visilab',
                'jabatan'     => 'Divisi Visilab'
            ],
            (object)[
                'pengguna_id' => 747,
                'nama'        => 'After Sales',
                'jabatan'     => 'After Sales Service'
            ]
        ];

        $existingNames = [];
        foreach ($filtered as $key => $item) {
            if ((int)$item->pengguna_id === $bobId || stripos($item->nama, 'bob ariyos') !== false) {
                unset($filtered[$key]);
                continue;
            }
            if ((int)$item->pengguna_id === 747 && stripos($item->nama, 'after') === false) {
                $item->nama    = 'After Sales (' . $item->nama . ')';
                $item->jabatan = $item->jabatan ?: 'After Sales Service';
            }
            if ((int)$item->pengguna_id === 754 && stripos($item->nama, 'visilab') === false) {
                $item->nama    = 'Marketing Visilab (' . $item->nama . ')';
                $item->jabatan = $item->jabatan ?: 'Divisi Visilab';
            }
            $existingNames[strtolower(trim($item->nama))] = true;
        }
        $filtered = array_values($filtered);

        $prependUnits = [];
        foreach ($specialUnits as $unit) {
            if (!isset($existingNames[strtolower($unit->nama)])) {
                $prependUnits[] = $unit;
            }
        }

        return array_merge($prependUnits, $filtered);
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
        if (!in_array($status_proses_filter, ['BELUM DI PROSES', 'PROSES SEBAGIAN', 'SUDAH DI PROSES', 'HOLD / INDENT', 'DITOLAK'])) {
            $status_proses_filter = null;
        }

        $release_wh_filter = $this->input->get('release_wh');
        if (!in_array($release_wh_filter, ['belum_release', 'all_released', 'released', 'diproses_gudang', 'dalam_pengiriman', 'terkirim'], true)) {
            $release_wh_filter = null;
        }

        $sales_filter = $this->input->get('sales') ? intval($this->input->get('sales')) : null;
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

        $page_data['po_list']           = $this->md_po_system->getAllPo($status_filter, $status_proses_filter, $sales_filter, $tgl_awal, $tgl_akhir, $bulan_filter, $tahun_filter, $release_wh_filter);
        $page_data['stats']             = $this->md_po_system->getStatistik($bulan_filter, $tahun_filter, $sales_filter);
        $page_data['cur_status']        = $status_filter;
        $page_data['cur_status_proses'] = $status_proses_filter;
        $page_data['cur_release_wh']    = $release_wh_filter;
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
        $page_data['can_gudang']  = ((function_exists('isGudangUser') && isGudangUser()) || (function_exists('isAdminInventory') && isAdminInventory()) || stripos($my_jabatan, 'Gudang') !== false || stripos($my_jabatan, 'Warehouse') !== false || stripos($my_jabatan, 'Logistik') !== false || stripos($my_jabatan, 'PJT') !== false);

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
            $s = preg_replace('/\s+/', ' ', $s);
            return $s;
        };

        $merged = [];
        $byNormName = [];

        foreach ($customer_rows as $c) {
            $nama = trim($c->nama_customer ?? '');
            if ($nama === '') continue;
            $key = $normalizeName($nama);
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
            if (!isset($byNormName[$key])) {
                $byNormName[$key] = $item;
            }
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
            $this->session->set_flashdata('error', 'Data PO No. ' . $po->no_po . ' sudah disetujui oleh General Manager (GM) dan tidak dapat diedit lagi!');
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
            $this->session->set_flashdata('error', 'Data PO No. ' . $po_existing->no_po . ' sudah disetujui oleh General Manager (GM) dan tidak dapat diedit lagi!');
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
        
        $id_sales        = $this->input->post('id_sales');
        $nama_sales      = trim($this->input->post('nama_sales'));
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

        // Deteksi apakah PO produk/layanan Visilab (checkbox eksplisit atau kata kunci item/keterangan)
        $is_visilab = $this->input->post('is_visilab') ? 1 : 0;
        if (!$is_visilab) {
            $visilabPattern = '/\b(visilab|kalibrasi|ukes|uji\s*kesesuaian|upar|uji\s*paparan|tld|dosimetri|paparan\s*radiasi|kalibrator|film\s*badge)\b/i';
            if (preg_match($visilabPattern, $keterangan . ' ' . $no_po . ' ' . $nama_customer)) {
                $is_visilab = 1;
            } else {
                foreach ($items_data as $itChk) {
                    if (preg_match($visilabPattern, ($itChk['nama_barang'] ?? '') . ' ' . ($itChk['tipe_barang'] ?? ''))) {
                        $is_visilab = 1;
                        break;
                    }
                }
            }
        }
        $nowDt = date('Y-m-d H:i:s');

        if ($po_existing) {
            $was_hold_pending = (($po_existing->cro_status ?? '') === 'hold_pending' || !empty($po_existing->cro_timer_paused_at) || strtoupper(trim((string)($po_existing->status_proses ?? ''))) === 'HOLD PENDING');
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

            // Jika sebelumnya HOLD PENDING (dokumen belum lengkap), jalankan kembali timer CRO dari akumulasi sebelumnya
            if ($was_hold_pending) {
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

        $page_data['po']         = $po;
        $page_data['items']      = $this->md_po_system->getItemsByPoId($id_po);
        $page_data['logs']       = $this->md_po_system->getLogsByPoId($id_po);
        $page_data['id_encrypt'] = $id_encrypted;

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $my_level   = is_array($user) ? $user[0]->level : ($user->level ?? '');
        $page_data['my_jabatan'] = $my_jabatan;

        // Otorisasi Tahapan Approval
        $myId       = (int)sessPenggunaId();
        $can_gudang = ((function_exists('isGudangUser') && isGudangUser()) || (function_exists('isAdminInventory') && isAdminInventory()) || stripos($my_jabatan, 'Gudang') !== false || stripos($my_jabatan, 'Warehouse') !== false || stripos($my_jabatan, 'Logistik') !== false || stripos($my_jabatan, 'PJT') !== false);
        $page_data['can_gudang'] = $can_gudang;
        $page_data['can_cro']   = (isAdmin() || (function_exists('isCRO') && isCRO()) || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false || stripos($my_jabatan, 'Customer Relationship') !== false || stripos($my_jabatan, 'Customer Care') !== false);
        $page_data['can_acc']   = (isAdmin() || (function_exists('isAccountingUser') && isAccountingUser()) || stripos($my_jabatan, 'Accounting') !== false || stripos($my_jabatan, 'Finance') !== false);
        $page_data['can_pajak'] = (isAdmin() || (function_exists('isAccountingUser') && isAccountingUser()) || stripos($my_jabatan, 'Tax') !== false || stripos($my_jabatan, 'Pajak') !== false);
        $page_data['can_gm']    = (isAdmin() || (function_exists('isEksekutif') && isEksekutif()) || stripos($my_jabatan, 'General Manager') !== false || stripos($my_jabatan, 'Direktur') !== false || stripos($my_jabatan, 'Director') !== false || $my_level == 'Hrd');
        $page_data['can_upload_doc'] = ($page_data['can_cro'] || $page_data['can_acc'] || $page_data['can_pajak'] || $page_data['can_gm'] || $can_gudang);
        $page_data['can_update_inden'] = ($page_data['can_cro'] || $page_data['can_gm'] || $can_gudang || $page_data['can_acc']);

        $isRejected   = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
        $curRelStatus = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $isGmApproved = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $isWaitingPay = Md_po_system::isWaitingPayment($po);

        $page_data['is_waiting_payment']    = $isWaitingPay;
        $page_data['requires_payment']      = Md_po_system::isRequiresPaymentBeforeProcess($po);
        $page_data['cro_active_wait_hours'] = Md_po_system::getCroActiveWaitHours($po);
        $page_data['is_cro_paused']         = (($po->cro_status ?? '') === 'hold_pending' || !empty($po->cro_timer_paused_at));

        // Opsi A: CRO/Admin dapat me-release PO ke Warehouse setelah cro_status === 'sesuai', tidak ditolak, & tidak sedang menunggu pembayaran Cash/DP
        $page_data['can_release_wh']        = ($page_data['can_cro'] && ($po->cro_status ?? '') === 'sesuai' && !$isRejected && !$isWaitingPay);
        $page_data['can_update_pengiriman'] = (($can_gudang || isAdmin() || $page_data['can_cro']) && !$isRejected && !$isWaitingPay && ($curRelStatus !== 'belum_release' || $isGmApproved));
        $page_data['count_indent']     = $this->md_po_system->countIndentItems($id_po);
        $page_data['indent_items']     = $this->md_po_system->getIndentItemsByPoId($id_po);

        $page_data['page_name']  = 'po/v_po_detail';
        $page_data['page_title'] = 'Detail & Kroscek PO';
        $page_data['page_desc']  = 'PO No: ' . $po->no_po . ' (' . $po->kode_masuk . ')';
        $page_data['switch']     = $this->id_navbar();

        $this->load->view('index', $page_data);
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
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh General Manager (GM) dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'CRO');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $myId       = (int)sessPenggunaId();
        $can_cro    = (isAdmin() || (function_exists('isCRO') && isCRO()) || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false || stripos($my_jabatan, 'Customer Relationship') !== false || stripos($my_jabatan, 'Customer Care') !== false);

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
        // Gunakan durasi aktif CRO (pause saat HOLD PENDING tidak dihitung, lanjut kembali saat dokumen dilengkapi)
        $is_after_revisi = ($po->status === 'revisi' && ($po->cro_status ?? '') === 'revisi');
        $cro_wait_hours  = Md_po_system::getCroActiveWaitHours($po);
        if (!$is_after_revisi && $cro_wait_hours > 2.0 && empty($cro_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon approval CRO telah melebihi batas 2 jam kerja (' . $cro_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($cro_status === 'hold_pending' && empty($cro_catatan)) {
            $this->session->set_flashdata('error', 'Untuk status HOLD PENDING (Dokumen Belum Lengkap), CRO wajib mengisi Catatan CRO mengenai dokumen apa yang perlu dilengkapi Marketing!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt = date('Y-m-d H:i:s');
        $status_po_baru = $po->status;
        $status_proses_baru = $po->status_proses;
        $ready_count = 0;
        $partial_count = 0;
        $indent_count = 0;

        // Hitung pembaruan timer CRO (pause saat hold_pending, finalisasi segmen aktif saat status lain agar tidak double-count)
        $timer_elapsed_new  = max(0, (int)($po->cro_timer_elapsed_sec ?? 0));
        $timer_started_new  = !empty($po->cro_timer_started_at) ? $po->cro_timer_started_at : ($po->created_at ?? $nowDt);
        $timer_paused_new   = $po->cro_timer_paused_at ?? null;
        $was_already_paused = (($po->cro_status ?? '') === 'hold_pending' || !empty($po->cro_timer_paused_at));

        if ($cro_status !== 'hold_pending') {
            if (!$was_already_paused && !empty($timer_started_new)) {
                $segH = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($timer_started_new, $nowDt) : 0.0;
                $timer_elapsed_new += (int)round($segH * 3600);
            }
            $timer_started_new = $nowDt;
            $timer_paused_new  = null;
        }

        if ($cro_status === 'hold_pending') {
            $status_po_baru     = 'revisi';
            $status_proses_baru = 'HOLD PENDING';
            $cro_cek_data       = 'TIDAK LENGKAP';
            if (!$was_already_paused) {
                $segH = function_exists('getApprovalWaitWorkingHours') ? (float)getApprovalWaitWorkingHours($timer_started_new, $nowDt) : 0.0;
                $timer_elapsed_new += (int)round($segH * 3600);
            }
            $timer_started_new = null;
            $timer_paused_new  = $nowDt;
        } elseif ($cro_cek_stok === 'STOK TIDAK READY' || $cro_status === 'hold_indent') {
            $status_po_baru = 'revisi';
            $status_proses_baru = 'HOLD / INDENT';
            $cro_status = 'hold_indent';
            $timer_paused_new = null;

            // Seluruh item ditandai inden penuh (qty_ready = 0)
            $this->db->where('id_po', $id_po)->update('po_masuk_item', [
                'status_item'   => 'indent',
                'qty_ready'     => 0,
                'tanggal_ready' => null
            ]);
        } elseif ($cro_status === 'sesuai') {
            $timer_paused_new = null;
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
            if ($cro_cek_stok === 'PROSES SEBAGIAN') {
                $partsLog = [$ready_count . ' Barang Ready'];
                if ($partial_count > 0) $partsLog[] = $partial_count . ' Barang Parsial';
                $partsLog[] = $indent_count . ' Barang Inden';
                $logMsg .= " (" . implode(', ', $partsLog) . ")";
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
     * Verifikasi Tahap 2: Approval Accounting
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

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh General Manager (GM) dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Accounting');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $can_acc    = (isAdmin() || (function_exists('isAccountingUser') && isAccountingUser()) || stripos($my_jabatan, 'Accounting') !== false || stripos($my_jabatan, 'Finance') !== false);

        if (!$can_acc) {
            $this->session->set_flashdata('error', 'Hanya Tim Accounting/Finance atau Administrator yang berhak melakukan verifikasi ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->cro_status !== 'sesuai') {
            $statusLabel = ($po->cro_status === 'hold_indent') ? 'HOLD / INDENT (Stok Belum Ready)' : strtoupper($po->cro_status ?: 'Menunggu Kroscek');
            $this->session->set_flashdata('error', 'Tahap CRO belum disetujui (Status CRO: ' . $statusLabel . '). Verifikasi Accounting belum dapat dilakukan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $acc_cek_harga         = $this->input->post('acc_cek_harga');
        $acc_sistem_harga      = $this->input->post('acc_sistem_harga');
        $acc_sistem_pembayaran = $this->input->post('acc_sistem_pembayaran');
        $acc_catatan           = trim($this->input->post('acc_catatan'));
        $acc_status            = $this->input->post('acc_status');
        $acc_alasan_terlambat  = trim($this->input->post('acc_alasan_terlambat') ?? '');

        // Validasi Keterlambatan Approval (>2 Jam Kerja)
        // Waktu tunggu revisi pihak pengaju/marketing dikecualikan dari penilaian keterlambatan verifikator
        $is_after_revisi = ($po->status === 'revisi' || (!empty($po->acc_status) && $po->acc_status === 'revisi'));
        $acc_prev_time = $po->cro_date ?: ($po->created_at ?? $po->tanggal_po);
        $acc_wait_hours = function_exists('getApprovalWaitWorkingHours') ? getApprovalWaitWorkingHours($acc_prev_time) : 0.0;
        if (!$is_after_revisi && $acc_wait_hours > 2.0 && empty($acc_alasan_terlambat)) {
            $this->session->set_flashdata('error', 'Waktu respon approval Accounting telah melebihi batas 2 jam kerja (' . $acc_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $data_update = [
            'acc_cek_harga'         => $acc_cek_harga,
            'acc_sistem_harga'      => $acc_sistem_harga,
            'acc_sistem_pembayaran' => $acc_sistem_pembayaran,
            'acc_catatan'           => $acc_catatan,
            'acc_alasan_terlambat'  => !empty($acc_alasan_terlambat) ? $acc_alasan_terlambat : null,
            'acc_status'            => $acc_status,
            'acc_user_id'           => sessPenggunaId(),
            'acc_date'              => date('Y-m-d H:i:s'),
            'updated_at'            => date('Y-m-d H:i:s')
        ];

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

        $logMsg = "Approval Accounting oleh " . $nama_user . " (" . strtoupper($acc_status) . ")";
        if (!empty($acc_catatan)) $logMsg .= " | Catatan: " . $acc_catatan;
        if (!empty($acc_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $acc_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $data_update['status'] ?? $po->status, $logMsg, sessPenggunaId(), $nama_user);

        // Notifikasi WA Progres Approval ke Grup Marketing
        $po_updated = $this->md_po_system->getPoById($id_po);
        waPoProgressGroup([
            'po'            => $po_updated,
            'stage'         => 'acc',
            'action_by'     => $nama_user,
            'action_status' => $acc_status,
            'link'          => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Verifikasi tahap Accounting berhasil disimpan!');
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

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh General Manager (GM) dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Pajak');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $can_pajak  = (isAdmin() || (function_exists('isAccountingUser') && isAccountingUser()) || stripos($my_jabatan, 'Tax') !== false || stripos($my_jabatan, 'Pajak') !== false);

        if (!$can_pajak) {
            $this->session->set_flashdata('error', 'Hanya Tim Pajak atau Administrator yang berhak melakukan verifikasi ini!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->acc_status !== 'sesuai') {
            $this->session->set_flashdata('error', 'Tahap Accounting belum disetujui (Status ACC: ' . strtoupper($po->acc_status ?: 'Menunggu') . '). Verifikasi Pajak belum dapat dilakukan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $pajak_cek_pajak           = $this->input->post('pajak_cek_pajak');
        $pajak_sistem_perpajakan   = $this->input->post('pajak_sistem_perpajakan');
        $pajak_link_approval_faktur= trim($this->input->post('pajak_link_approval_faktur'));
        $pajak_catatan             = trim($this->input->post('pajak_catatan'));
        $pajak_status              = $this->input->post('pajak_status');
        $pajak_alasan_terlambat    = trim($this->input->post('pajak_alasan_terlambat') ?? '');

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

        $data_update = [
            'pajak_cek_pajak'           => $pajak_cek_pajak,
            'pajak_sistem_perpajakan'   => $pajak_sistem_perpajakan,
            'pajak_link_approval_faktur'=> $pajak_link_approval_faktur,
            'pajak_catatan'             => $pajak_catatan,
            'pajak_alasan_terlambat'    => !empty($pajak_alasan_terlambat) ? $pajak_alasan_terlambat : null,
            'pajak_status'              => $pajak_status,
            'pajak_user_id'             => sessPenggunaId(),
            'pajak_date'                => date('Y-m-d H:i:s'),
            'updated_at'                => date('Y-m-d H:i:s')
        ];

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

        $logMsg = "Approval Pajak oleh " . $nama_user . " (" . strtoupper($pajak_status) . ")";
        if (!empty($pajak_catatan)) $logMsg .= " | Catatan: " . $pajak_catatan;
        if (!empty($pajak_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $pajak_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $data_update['status'] ?? $po->status, $logMsg, sessPenggunaId(), $nama_user);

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
     * Verifikasi Tahap 4: Approval General Manager (GM)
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

        if (in_array(strtolower(trim($po->gm_status ?? '')), ['disetujui', 'sesuai'], true)) {
            $this->session->set_flashdata('error', 'PO ini telah disetujui oleh General Manager (GM) dan status verifikasinya sudah terkunci!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'GM');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $my_level   = is_array($user) ? $user[0]->level : ($user->level ?? '');
        $can_gm     = (isAdmin() || (function_exists('isEksekutif') && isEksekutif()) || stripos($my_jabatan, 'General Manager') !== false || stripos($my_jabatan, 'Direktur') !== false || stripos($my_jabatan, 'Director') !== false || $my_level == 'Hrd');

        if (!$can_gm) {
            $this->session->set_flashdata('error', 'Hanya General Manager atau Administrator yang berhak memberikan approval persetujuan final!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if ($po->pajak_status !== 'sesuai') {
            $this->session->set_flashdata('error', 'Tahap Pajak belum disetujui (Status Pajak: ' . strtoupper($po->pajak_status ?: 'Menunggu') . '). Persetujuan Final GM belum dapat dilakukan!');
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
            $this->session->set_flashdata('error', 'Waktu respon persetujuan GM telah melebihi batas 2 jam kerja (' . $gm_wait_hours . ' jam). Anda wajib mengisi alasan keterlambatan!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $sisa_inden = $this->md_po_system->countIndentItems($id_po);
        $requires_payment_gate = ($gm_status !== 'ditolak' && Md_po_system::isRequiresPaymentBeforeProcess($po) && empty($po->doc_cro_bukti_bayar));

        if ($gm_status === 'ditolak') {
            $status_po_baru     = 'ditolak';
            $status_proses_baru = 'DITOLAK';
        } elseif ($requires_payment_gate) {
            // Pembayaran DP / Cash: setelah GM ACC, PO menunggu input Bukti Pembayaran oleh CRO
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

        $logMsg = $requires_payment_gate
            ? "Approval GM oleh " . $nama_user . " (DISETUJUI) — Pembayaran " . ($po->sistem_pembayaran ?: 'DP/Cash') . ": PO dapat di Proses setelah pembayaran (Menunggu CRO input Bukti Pembayaran)"
            : "Approval GM oleh " . $nama_user . " (" . strtoupper($gm_status) . ") - Status Proses: " . $status_proses_baru;
        if (!empty($gm_catatan)) $logMsg .= " | Catatan: " . $gm_catatan;
        if (!empty($gm_alasan_terlambat)) $logMsg .= " | Alasan Terlambat: " . $gm_alasan_terlambat;
        $this->md_po_system->addLog($id_po, $po->status, $status_po_baru, $logMsg, sessPenggunaId(), $nama_user);

        if ($requires_payment_gate) {
            $notifIds = array_filter([(int)($po->cro_user_id ?? 0), (int)($po->id_sales ?? 0), (int)($po->created_by ?? 0), 725]);
            $this->md_po_system->sendInAppNotif(
                $notifIds,
                $id_po,
                $id_encrypted,
                "[MENUNGGU PEMBAYARAN] PO " . ($po->no_po ?: $po->kode_masuk) . " disetujui GM. PO dapat di Proses setelah pembayaran (CRO harap input Bukti Pembayaran).",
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
                ? 'Approval GM berhasil! Karena pembayaran Cash/DP, status menjadi "PO dapat di Proses setelah pembayaran" hingga CRO menginput Bukti Pembayaran.'
                : 'Approval General Manager berhasil disimpan!'
        );
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Fitur Khusus GM: Menolak PO yang sebelumnya sudah disetujui (ACC)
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

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'GM');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $my_level   = is_array($user) ? $user[0]->level : ($user->level ?? '');
        $can_gm     = (isAdmin() || (function_exists('isEksekutif') && isEksekutif()) || stripos($my_jabatan, 'General Manager') !== false || stripos($my_jabatan, 'Direktur') !== false || stripos($my_jabatan, 'Director') !== false || $my_level == 'Hrd');

        if (!$can_gm) {
            $this->session->set_flashdata('error', 'Hanya General Manager atau Administrator yang berhak menolak PO!');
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

        $logMsg = "Penolakan PO oleh GM (Revisi Keputusan ACC) oleh " . $nama_user . " | Alasan Penolakan: " . $gm_catatan;
        $this->md_po_system->addLog($id_po, $po->status, 'ditolak', $logMsg, sessPenggunaId(), $nama_user);

        // Notifikasi WA Progres Penolakan ke Grup Marketing & Gudang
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

        $this->session->set_flashdata('success', 'Status PO No: ' . ($po->no_po ?: $po->kode_masuk) . ' berhasil diubah menjadi DITOLAK oleh General Manager.');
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

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Staf');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $my_level   = is_array($user) ? $user[0]->level : ($user->level ?? '');
        $can_upload = (
            isAdmin() ||
            (function_exists('isCRO') && isCRO()) ||
            (function_exists('isAccountingUser') && isAccountingUser()) ||
            (function_exists('isGudangUser') && isGudangUser()) ||
            (function_exists('isAdminInventory') && isAdminInventory()) ||
            (function_exists('isEksekutif') && isEksekutif()) ||
            stripos($my_jabatan, 'CRO') !== false ||
            stripos($my_jabatan, 'Customer Relationship') !== false ||
            stripos($my_jabatan, 'Accounting') !== false ||
            stripos($my_jabatan, 'Finance') !== false ||
            stripos($my_jabatan, 'Tax') !== false ||
            stripos($my_jabatan, 'Pajak') !== false ||
            stripos($my_jabatan, 'Gudang') !== false ||
            stripos($my_jabatan, 'Warehouse') !== false ||
            stripos($my_jabatan, 'Logistik') !== false ||
            stripos($my_jabatan, 'General Manager') !== false ||
            stripos($my_jabatan, 'Direktur') !== false ||
            $my_level == 'Hrd'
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
            $data_update['doc_gudang_updated_at']   = date('Y-m-d H:i:s');
            $detailDocText = 'Surat Jalan (SJ) / Resi / Packing List / SSTB';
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

        if ($divisi === 'gudang') {
            $this->load->model('md_tracking');
            $this->md_tracking->syncFromPoMasukGudang($id_po);
        }

        $this->md_po_system->addLog($id_po, $po->status, $po->status, "Pembaruan Dokumen " . strtoupper($divisi) . " (" . $detailDocText . ") oleh " . $nama_user, sessPenggunaId(), $nama_user);

        // Notifikasi WA update dokumen ke grup
        waPoUpdateDokumenGroup([
            'po'         => $po,
            'no_po'      => $po->no_po,
            'divisi'     => $divisi,
            'user_nama'  => $nama_user,
            'detail_doc' => $detailDocText,
            'link'       => base_url('po_system/detail/' . $id_encrypted)
        ]);

        $this->session->set_flashdata('success', 'Dokumen kelengkapan ' . strtoupper($divisi) . ' berhasil diperbarui!');
        redirect('po_system/detail/' . $id_encrypted);
    }

    /**
     * Input Bukti Pembayaran DP / Cash oleh CRO
     * Setelah GM ACC, input bukti pembayaran otomatis mengubah status menjadi "PO dapat di proses seluruhnya"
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

        $user       = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'CRO');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $myId       = (int)sessPenggunaId();
        $can_cro    = (isAdmin() || (function_exists('isCRO') && isCRO()) || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false || stripos($my_jabatan, 'Customer Relationship') !== false || stripos($my_jabatan, 'Customer Care') !== false);

        if (!$can_cro) {
            $this->session->set_flashdata('error', 'Hanya CRO atau Administrator yang berhak menginput Bukti Pembayaran PO!');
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

        if (!empty($_FILES['file_bukti_bayar']['name'])) {
            $upload_dir = FCPATH . 'uploads/po_bukti_bayar/';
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
            if ($this->upload->do_upload('file_bukti_bayar')) {
                $upload_data = $this->upload->data();
                $bukti_url   = base_url('uploads/po_bukti_bayar/' . $upload_data['file_name']);
            } else {
                $this->session->set_flashdata('error', 'Upload Bukti Pembayaran Gagal: ' . $this->upload->display_errors('', ''));
                redirect('po_system/detail/' . $id_encrypted);
                return;
            }
        }

        if ($bukti_url === '') {
            $this->session->set_flashdata('error', 'Mohon masukkan link Google Drive atau upload file Bukti Pembayaran terlebih dahulu!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $nowDt     = date('Y-m-d H:i:s');
        $is_gm_acc = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);
        $sisa_inden = $this->md_po_system->countIndentItems($id_po);

        $data_update = [
            'doc_cro_bukti_bayar'     => $bukti_url,
            'cro_bukti_bayar_date'    => $nowDt,
            'cro_bukti_bayar_user_id' => $myId,
            'cro_bukti_bayar_catatan' => $catatan !== '' ? $catatan : null,
            'updated_at'              => $nowDt,
        ];

        $status_proses_baru = $po->status_proses;
        if ($is_gm_acc) {
            $status_proses_baru           = ($po->cro_cek_stok === 'PROSES SEBAGIAN' && $sisa_inden > 0) ? 'PROSES SEBAGIAN' : 'SUDAH DI PROSES';
            $data_update['status_proses'] = $status_proses_baru;
        }

        $this->md_po_system->updatePo($id_po, $data_update);

        $logMsg = $is_gm_acc
            ? "Input Bukti Pembayaran oleh CRO (" . $nama_user . ") — Status PO berubah menjadi: PO dapat di proses seluruhnya (" . $status_proses_baru . ")"
            : "Input Bukti Pembayaran oleh CRO (" . $nama_user . ")";
        if ($catatan !== '') {
            $logMsg .= " | Catatan: " . $catatan;
        }
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        $po_updated   = $this->md_po_system->getPoById($id_po);
        $indent_items = $this->md_po_system->getIndentItemsByPoId($id_po);
        $noPoLabel    = $po_updated->no_po ?: $po_updated->kode_masuk;
        $namaCust     = !empty($po_updated->nama_customer) ? $po_updated->nama_customer : ($po_updated->master_nama_customer ?? '-');

        // Notifikasi in-app ke Sales/Marketing dan Warehouse
        $notifIds = array_filter([(int)($po_updated->id_sales ?? 0), (int)($po_updated->created_by ?? 0)]);
        if ($is_gm_acc) {
            foreach ($this->md_po_system->getWarehouseUsers() as $wu) {
                $notifIds[] = (int)$wu->pengguna_id;
            }
        }
        if (!empty($notifIds)) {
            $notifMsg = $is_gm_acc
                ? "[BUKTI PEMBAYARAN DITERIMA] PO {$noPoLabel} ({$namaCust}) — PO dapat di proses seluruhnya."
                : "[BUKTI PEMBAYARAN DIINPUT] CRO ({$nama_user}) menginput bukti pembayaran untuk PO {$noPoLabel} ({$namaCust}).";
            $this->md_po_system->sendInAppNotif($notifIds, $id_po, $id_encrypted, $notifMsg, $myId);
        }

        // Notifikasi WA ke grup terkait (& personal Sales)
        waPoProgressGroup([
            'po'                  => $po_updated,
            'stage'               => 'bukti_bayar',
            'action_by'           => $nama_user,
            'action_status'       => $is_gm_acc ? 'lunas_dp' : 'bukti_bayar_uploaded',
            'bukti_bayar_link'    => $bukti_url,
            'bukti_bayar_catatan' => $catatan,
            'sisa_inden'          => $sisa_inden,
            'indent_items'        => $indent_items,
            'link'                => base_url('po_system/detail/' . $id_encrypted),
        ]);

        $this->session->set_flashdata(
            'success',
            $is_gm_acc
                ? 'Bukti Pembayaran berhasil disimpan! Status PO sekarang: "PO dapat di proses seluruhnya".'
                : 'Bukti Pembayaran berhasil disimpan!'
        );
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

        $user = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Staf');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $my_level   = is_array($user) ? $user[0]->level : ($user->level ?? '');
        $myId       = (int)sessPenggunaId();
        $can_update = (
            isAdmin() ||
            (function_exists('isCRO') && isCRO()) ||
            in_array($myId, [1, 72, 725, 755, 778], true) ||
            (function_exists('isAccountingUser') && isAccountingUser()) ||
            (function_exists('isGudangUser') && isGudangUser()) ||
            (function_exists('isAdminInventory') && isAdminInventory()) ||
            (function_exists('isEksekutif') && isEksekutif()) ||
            stripos($my_jabatan, 'CRO') !== false ||
            stripos($my_jabatan, 'Customer Relationship') !== false ||
            stripos($my_jabatan, 'Customer Care') !== false ||
            stripos($my_jabatan, 'Gudang') !== false ||
            stripos($my_jabatan, 'Warehouse') !== false ||
            stripos($my_jabatan, 'Logistik') !== false ||
            stripos($my_jabatan, 'PJT') !== false ||
            stripos($my_jabatan, 'Accounting') !== false ||
            stripos($my_jabatan, 'General Manager') !== false ||
            $my_level == 'Hrd'
        );

        if (!$can_update) {
            $this->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk memperbarui status pemenuhan barang!');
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
                $this->md_po_system->updatePo($id_po, [
                    'cro_cek_stok'  => 'STOK READY WAREHOUSE',
                    'cro_status'    => 'sesuai',
                    'status'        => 'sesuai',
                    'status_proses' => 'BELUM DI PROSES',
                    'updated_at'    => date('Y-m-d H:i:s')
                ]);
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
     * Aksi CRO (Opsi A): Release PO ke Warehouse untuk diproses pengirimannya
     * sekaligus mengirim notice in-app Office ke Warehouse serta Marketing pemilik PO (tanpa WA).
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

        $user       = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'CRO');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $myId       = (int)sessPenggunaId();
        $can_cro    = (isAdmin() || (function_exists('isCRO') && isCRO()) || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false || stripos($my_jabatan, 'Customer Relationship') !== false || stripos($my_jabatan, 'Customer Care') !== false);

        if (!$can_cro) {
            $this->session->set_flashdata('error', 'Hanya CRO atau Administrator yang dapat me-release PO ke Warehouse!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $isRejected = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
        if ($isRejected) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK tidak dapat di-release ke Warehouse.');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (($po->cro_status ?? '') !== 'sesuai') {
            $this->session->set_flashdata('error', 'PO harus lolos verifikasi CRO (Status: Sesuai) terlebih dahulu sebelum di-release ke Warehouse!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        if (Md_po_system::isWaitingPayment($po)) {
            $this->session->set_flashdata('error', 'PO dengan pembayaran Cash/DP masih menunggu input Bukti Pembayaran oleh CRO sebelum dapat di-release ke Warehouse!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $catatan         = trim((string)$this->input->post('release_wh_catatan'));
        $now             = date('Y-m-d H:i:s');
        $curStatus       = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $alreadyReleased = ($curStatus !== 'belum_release');

        $data_update = [
            'release_wh_catatan' => $catatan !== '' ? $catatan : null,
            'updated_at'         => $now,
        ];

        if (!$alreadyReleased) {
            $data_update['release_wh_status']  = 'released';
            $data_update['release_wh_user_id'] = $myId;
            $data_update['release_wh_date']    = $now;
        } else {
            // Jangan kemundurkan status pengiriman bila Warehouse sudah memproses lebih lanjut
            if (empty($po->release_wh_user_id)) {
                $data_update['release_wh_user_id'] = $myId;
            }
            if (empty($po->release_wh_date)) {
                $data_update['release_wh_date'] = $now;
            }
        }

        $this->md_po_system->updatePo($id_po, $data_update);

        $logMsg = $alreadyReleased
            ? "Pembaruan Notice Release PO ke Warehouse oleh CRO (" . $nama_user . ")"
            : "Notice Release PO: CRO (" . $nama_user . ") ➔ WAREHOUSE (Siap diproses pengiriman)";
        if ($catatan !== '') {
            $logMsg .= " | Catatan CRO: " . $catatan;
        }
        $this->md_po_system->addLog($id_po, $po->status, $po->status, $logMsg, $myId, $nama_user);

        // Kirim Notifikasi In-App Office (Lonceng Header) ke Tim Warehouse & Marketing pemilik PO (tanpa WA)
        $po_updated = $this->md_po_system->getPoById($id_po);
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

        $this->session->set_flashdata(
            'success',
            $alreadyReleased
                ? 'Catatan & Notice Release PO ke Warehouse berhasil diperbarui di Office!'
                : 'Notice Release PO dari CRO ke Warehouse berhasil dikirim via Notifikasi Office!'
        );
        redirect('po_system/detail/' . $id_encrypted);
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

        $user       = $this->md_pengguna->getById(sessPenggunaId());
        $nama_user  = is_array($user) ? $user[0]->nama : ($user->nama ?? 'Warehouse');
        $my_jabatan = is_array($user) ? $user[0]->jabatan : ($user->jabatan ?? '');
        $myId       = (int)sessPenggunaId();

        $can_gudang = ((function_exists('isGudangUser') && isGudangUser()) || (function_exists('isAdminInventory') && isAdminInventory()) || stripos($my_jabatan, 'Gudang') !== false || stripos($my_jabatan, 'Warehouse') !== false || stripos($my_jabatan, 'Logistik') !== false || stripos($my_jabatan, 'PJT') !== false);
        $can_cro    = (isAdmin() || (function_exists('isCRO') && isCRO()) || in_array($myId, [1, 72, 725, 755, 778], true) || stripos($my_jabatan, 'CRO') !== false || stripos($my_jabatan, 'Customer Relationship') !== false || stripos($my_jabatan, 'Customer Care') !== false);

        if (!$can_gudang && !$can_cro && !isAdmin()) {
            $this->session->set_flashdata('error', 'Hanya Tim Warehouse/Gudang, CRO, atau Administrator yang dapat memperbarui status pengiriman PO!');
            redirect('po_system/detail/' . $id_encrypted);
            return;
        }

        $isRejected   = ($po->status === 'ditolak' || strtolower(trim((string)($po->gm_status ?? ''))) === 'ditolak');
        $curRelStatus = !empty($po->release_wh_status) ? $po->release_wh_status : 'belum_release';
        $isGmApproved = in_array(strtolower(trim((string)($po->gm_status ?? ''))), ['disetujui', 'sesuai'], true);

        if ($isRejected) {
            $this->session->set_flashdata('error', 'PO yang berstatus DITOLAK tidak dapat diproses pengirimannya.');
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
            $data_update['doc_gudang_updated_at']   = $now;
            $docUpdated = true;
        }

        $this->md_po_system->updatePo($id_po, $data_update);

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
        $sales_filter         = $this->input->get('sales') ? intval($this->input->get('sales')) : null;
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
            $userSales = $this->md_pengguna->getById($sales_filter);
            $data['nama_sales'] = is_array($userSales) ? $userSales[0]->nama : ($userSales->nama ?? '-');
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
