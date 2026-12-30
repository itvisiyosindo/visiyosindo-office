<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_perizinan extends CI_Controller
{
    const WA_GROUP_IZIN = 'IZIN K3 ISO CDAKB VYM';
    const WA_GROUP_VYM  = 'Visi Yosindo Medical';
    const CRON_KEY      = 'vysi_medikal_2026';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_dokumen'); // Diperlukan oleh includes_aside_dokumen.php (dokumenproduct/dokumenvisilab)
        $this->load->model('Md_tracking_perizinan', 'md_tp');
        $this->load->model('md_pengguna');
        $this->load->helper('whatsapp_helper');
    }

    private function id_navbar()
    {
        return 'dokumen';
    }

    private function _isAfyl()
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $myId = (int) sessPenggunaId();
        if ($myId <= 0) {
            return $cached = false;
        }
        $row = $this->db->select('nama, email')
            ->from('pengguna')
            ->where('pengguna_id', $myId)
            ->limit(1)
            ->get()
            ->row();
        if (!$row) {
            return $cached = false;
        }
        $haystack = strtolower(trim((string) ($row->nama ?? '') . ' ' . (string) ($row->email ?? '')));
        return $cached = (strpos($haystack, 'afyl') !== false);
    }

    private function _canManage()
    {
        $myId = (int) sessPenggunaId();
        if ($myId <= 0) {
            return false;
        }
        if (
            isAdmin() ||
            $this->_isAfyl() ||
            isHrd() ||
            isGa() ||
            isLegalOfficer() ||
            isEksekutif() ||
            isKepalaDivisi() ||
            $myId === 1
        ) {
            return true;
        }

        $user = $this->db->select('p.jabatan, d.nama AS nama_divisi')
            ->from('pengguna p')
            ->join('divisi d', 'd.id_divisi = p.id_divisi', 'left')
            ->where('p.pengguna_id', $myId)
            ->get()
            ->row();

        if ($user) {
            $combined = trim((string) ($user->jabatan ?? '') . ' ' . (string) ($user->nama_divisi ?? ''));
            if (preg_match('/\b(regulatory|regulasi|perizinan|legal|qa|ra|compliance|mutu|pjt)\b/i', $combined)) {
                return true;
            }
        }
        return false;
    }

    private function _requireManage()
    {
        if (!$this->_canManage()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya Tim Regulatory, Legal, atau Administrator yang dapat mengelola Tracking Dokumen Perizinan.');
        }
    }

    private function _checkSchemaOrShowError()
    {
        if (!empty($this->md_tp->lastSchemaError)) {
            show_error('Gagal menginisialisasi tabel Tracking Dokumen Perizinan: ' . htmlspecialchars($this->md_tp->lastSchemaError, ENT_QUOTES, 'UTF-8'), 500);
            return false;
        }
        return true;
    }

    private function _currentUserName()
    {
        $u = $this->md_pengguna->getById(sessPenggunaId());
        if (!empty($u[0]->nama)) {
            return $u[0]->nama;
        }
        return (string) ($this->session->userdata('nama') ?: 'Regulatory');
    }

    // =========================================================================
    // HALAMAN UTAMA PER INSTANSI
    // =========================================================================

    public function index()
    {
        redirect('tracking_perizinan/instansi/semua');
    }

    public function instansi($kode = 'semua')
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $instansiList = $this->md_tp->getInstansiList(true);
        $kodeClean    = strtolower(trim((string) $kode));
        $isGeneralAll = in_array($kodeClean, ['semua', 'all', 'general'], true);

        $filterJenis    = (int) $this->input->get('jenis', true);
        $filterStatus   = trim((string) $this->input->get('status', true));
        $filterInstansi = 0;

        if ($isGeneralAll) {
            $filterInstansi = (int) $this->input->get('instansi', true);
            $activeInstansi = null;
            $jenisList      = $this->md_tp->getJenisByInstansi($filterInstansi, true);
            $allJenisList   = $this->md_tp->getJenisByInstansi(0, true);
            $trackingList   = $this->md_tp->getTrackingList($filterInstansi, $filterJenis, $filterStatus);

            $page_data['page_title']     = 'Tracking Dokumen Perizinan — Semua Dokumen (General)';
            $page_data['page_desc']      = 'Monitoring Kelengkapan Seluruh Dokumen Perizinan Lintas Instansi';
            $page_data['instansi_aktif'] = 'semua';
        } else {
            $activeInstansi = $this->md_tp->getInstansiByKode($kode);
            if (!$activeInstansi && !empty($instansiList)) {
                $activeInstansi = $instansiList[0];
            }
            if (!$activeInstansi) {
                show_error('Data master instansi belum tersedia.', 500);
                return;
            }
            $jenisList    = $this->md_tp->getJenisByInstansi((int) $activeInstansi->id, true);
            $allJenisList = $jenisList;
            $trackingList = $this->md_tp->getTrackingList((int) $activeInstansi->id, $filterJenis, $filterStatus);

            $page_data['page_title']     = 'Tracking Dokumen Perizinan — ' . $activeInstansi->nama;
            $page_data['page_desc']      = 'Monitoring Kelengkapan Dokumen Perizinan (' . ($activeInstansi->nama_lengkap ?: $activeInstansi->nama) . ')';
            $page_data['instansi_aktif'] = $activeInstansi->kode;
        }

        $page_data['switch']          = $this->id_navbar();
        $page_data['page_name']       = 'dokumen/v_tracking_perizinan';
        $page_data['is_general_all']  = $isGeneralAll;
        $page_data['instansi_row']    = $activeInstansi;
        $page_data['instansi_list']   = $instansiList;
        $page_data['jenis_list']      = $jenisList;
        $page_data['all_jenis_list']  = $allJenisList;
        $page_data['tracking_list']   = $trackingList;
        $page_data['filter_instansi'] = $filterInstansi;
        $page_data['filter_jenis']    = $filterJenis;
        $page_data['filter_status']   = $filterStatus;
        $page_data['can_manage']      = $this->_canManage();
        $page_data['current_user']    = $this->_currentUserName();

        $this->load->view('index', $page_data);
    }

    public function detail($idEnc = null)
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $id = $idEnc ? (int) decrypt($idEnc) : 0;
        $tracking = $id > 0 ? $this->md_tp->getTrackingById($id) : null;
        if (!$tracking) {
            $this->session->set_flashdata('error_message', 'Data Tracking Dokumen Perizinan tidak ditemukan.');
            redirect('tracking_perizinan');
            return;
        }

        $dokumenList      = $this->md_tp->getTrackingDokumen($id);
        $historiList      = $this->md_tp->getHistoriByTracking($id);
        $suratKontrolList = $this->md_tp->getSuratKontrolByTracking($id);
        $permintaanList   = $this->md_tp->getPermintaanInternalByTracking($id);
        $notifLogs        = $this->md_tp->getRecentNotifLogs('TRACKING_MANUAL', $id, 20);
        $masterSuggest    = $this->md_tp->getAllDistinctMasterDokumenNames();
        $summary          = Md_tracking_perizinan::summarizeDocuments($dokumenList);
        $canManage        = $this->_canManage();

        $page_data['switch']             = $this->id_navbar();
        $page_data['page_name']          = 'dokumen/v_detail_tracking_perizinan';
        $page_data['page_title']         = 'Detail Tracking — ' . $tracking->nama_jenis . ' (' . $tracking->nama_instansi . ')';
        $page_data['page_desc']          = $tracking->kode_tracking . ' — ' . $tracking->nama_produk;
        $page_data['instansi_aktif']     = $tracking->kode_instansi;
        $page_data['tracking']           = $tracking;
        $page_data['dokumen_list']       = $dokumenList;
        $page_data['histori_list']       = $historiList;
        $page_data['surat_kontrol_list'] = $suratKontrolList;
        $page_data['permintaan_list']    = $permintaanList;
        $page_data['permintaan_summary'] = Md_tracking_perizinan::summarizePermintaanInternal($permintaanList);
        $page_data['internal_users']     = $canManage ? $this->md_tp->getActiveInternalUsers() : [];
        $page_data['notif_logs']         = $notifLogs;
        $page_data['master_suggest']     = $masterSuggest;
        $page_data['summary']            = $summary;
        $page_data['can_manage']         = $canManage;
        $page_data['current_user']       = $this->_currentUserName();
        $page_data['current_user_id']    = (int) sessPenggunaId();
        $page_data['wa_group_target']    = self::WA_GROUP_IZIN;

        $this->load->view('index', $page_data);
    }

    // =========================================================================
    // CRUD TRACKING & CHECKLIST DOKUMEN
    // =========================================================================

    public function add_tracking()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idInstansi = (int) $this->input->post('id_instansi', true);
        $idJenis    = (int) $this->input->post('id_jenis', true);
        $namaProduk = trim((string) $this->input->post('nama_produk', true));

        if ($idInstansi <= 0 || $idJenis <= 0 || $namaProduk === '') {
            ajaxReturnDie('error', 'Instansi, Jenis Perizinan, dan Nama Produk / Perizinan wajib diisi.');
        }

        $jenis = $this->md_tp->getJenisById($idJenis);
        if (!$jenis || (int) $jenis->id_instansi !== $idInstansi) {
            ajaxReturnDie('error', 'Jenis perizinan tidak valid untuk instansi yang dipilih.');
        }

        $idNew = $this->md_tp->createTracking([
            'id_instansi'    => $idInstansi,
            'id_jenis'       => $idJenis,
            'nama_produk'    => $namaProduk,
            'no_pengajuan'   => $this->input->post('no_pengajuan', true),
            'pic_regulatory' => $this->input->post('pic_regulatory', true) ?: $this->_currentUserName(),
            'catatan_umum'   => $this->input->post('catatan_umum', true),
        ], sessPenggunaId());

        if (function_exists('addlog')) {
            addlog('Tracking Perizinan', 'Tambah tracking perizinan: ' . $namaProduk . ' (' . $jenis->nama . ')');
        }

        ajaxReturnDie('success', 'Tracking dokumen perizinan berhasil dibuat beserta daftar dokumen standarnya.', [
            'redirect' => base_url('tracking_perizinan/detail/' . encrypt($idNew)),
        ]);
    }

    public function update_tracking()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $id = (int) decrypt($this->input->post('id_tracking', true));
        $namaProduk = trim((string) $this->input->post('nama_produk', true));
        if ($id <= 0 || $namaProduk === '') {
            ajaxReturnDie('error', 'Data tidak lengkap. Nama produk/perizinan wajib diisi.');
        }

        $this->md_tp->updateTrackingHeader($id, [
            'nama_produk'    => $namaProduk,
            'no_pengajuan'   => $this->input->post('no_pengajuan', true),
            'pic_regulatory' => $this->input->post('pic_regulatory', true),
            'status'         => $this->input->post('status', true),
            'catatan_umum'   => $this->input->post('catatan_umum', true),
        ], sessPenggunaId());

        if (function_exists('addlog')) {
            addlog('Tracking Perizinan', 'Update header tracking ID #' . $id . ' (' . $namaProduk . ')');
        }
        ajaxReturnDie('success', 'Informasi tracking berhasil diperbarui.', 'reload');
    }

    public function delete_tracking($idEnc = null)
    {
        grantAccessFor('all');
        $this->_requireManage();

        $id = $idEnc ? (int) decrypt($idEnc) : 0;
        if ($id <= 0) {
            ajaxReturnDie('error', 'ID tracking tidak valid.');
        }
        $this->md_tp->deleteTracking($id, sessPenggunaId());
        if (function_exists('addlog')) {
            addlog('Tracking Perizinan', 'Hapus tracking ID #' . $id);
        }
        ajaxReturnDie('success', 'Tracking perizinan berhasil dihapus.', 'reload');
    }

    public function save_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idDok      = (int) $this->input->post('id_dokumen', true);
        if ($idTracking <= 0 || $idDok <= 0) {
            ajaxReturnDie('error', 'Parameter dokumen tidak valid.');
        }

        $this->md_tp->updateTrackingDokumen($idDok, $idTracking, [
            'instansi_penerbit'     => $this->input->post('instansi_penerbit', true),
            'tgl_dokumen'           => $this->input->post('tgl_dokumen', true),
            'link_dokumen'          => $this->input->post('link_dokumen', true),
            'status_dokumen'        => $this->input->post('status_dokumen', true),
            'catatan'               => $this->input->post('catatan', true),
            'verifikasi_status'     => $this->input->post('verifikasi_status', true),
            'link_bukti_verifikasi' => $this->input->post('link_bukti_verifikasi', true),
        ], sessPenggunaId());

        ajaxReturnDie('success', 'Data dokumen berhasil disimpan.');
    }

    public function add_dokumen_tambahan()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $namaDok    = trim((string) $this->input->post('nama_dokumen', true));
        if ($idTracking <= 0 || $namaDok === '') {
            ajaxReturnDie('error', 'Nama dokumen tambahan wajib diisi.');
        }

        $this->md_tp->addTrackingDokumenTambahan($idTracking, [
            'kelompok_form'     => $this->input->post('kelompok_form', true),
            'nama_dokumen'      => $namaDok,
            'instansi_penerbit' => $this->input->post('instansi_penerbit', true),
            'tgl_dokumen'       => $this->input->post('tgl_dokumen', true),
            'link_dokumen'      => $this->input->post('link_dokumen', true),
            'catatan'           => $this->input->post('catatan', true),
        ], sessPenggunaId());

        ajaxReturnDie('success', 'Dokumen tambahan berhasil ditambahkan.', 'reload');
    }

    public function delete_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idDok      = (int) $this->input->post('id_dokumen', true);
        if ($idTracking <= 0 || $idDok <= 0) {
            ajaxReturnDie('error', 'Parameter dokumen tidak valid.');
        }
        $this->md_tp->deleteTrackingDokumen($idDok, $idTracking);
        ajaxReturnDie('success', 'Dokumen berhasil dihapus.', 'reload');
    }

    // =========================================================================
    // SURAT KONTROL PERIZINAN
    // =========================================================================

    public function save_surat_kontrol()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking     = (int) decrypt($this->input->post('id_tracking', true));
        $idKontrol      = (int) $this->input->post('id_kontrol', true);
        $tglKunjungan   = trim((string) $this->input->post('tgl_kunjungan', true));
        $tindakLanjut   = trim((string) $this->input->post('tindak_lanjut', true));
        $hasilKunjungan = trim((string) $this->input->post('hasil_kunjungan', true));

        $dokNama  = $this->input->post('dok_nama', true);
        $dokLink  = $this->input->post('dok_link', true);
        $dokHasil = $this->input->post('dok_hasil', true);
        $daftarDokJson = is_array($dokNama)
            ? Md_tracking_perizinan::encodeKontrolDokumen($dokNama, is_array($dokLink) ? $dokLink : [], is_array($dokHasil) ? $dokHasil : [])
            : null;

        if ($hasilKunjungan === '') {
            $hasilKunjungan = $tindakLanjut !== '' ? $tindakLanjut : ($daftarDokJson ? 'Lihat daftar dokumen yang dikonsultasikan.' : '');
        }

        if ($idTracking <= 0 || $tglKunjungan === '' || $hasilKunjungan === '') {
            ajaxReturnDie('error', 'Tanggal konsultasi dan catatan tindak lanjut / daftar dokumen wajib diisi.');
        }

        $tracking = $this->md_tp->getTrackingById($idTracking);
        if (!$tracking) {
            ajaxReturnDie('error', 'Tracking perizinan tidak ditemukan.');
        }

        $linkUrls   = $this->input->post('link_urls', true);
        $linkLabels = $this->input->post('link_labels', true);
        if (is_array($linkUrls)) {
            $linkDokumenVal = Md_tracking_perizinan::encodeLinks($linkUrls, is_array($linkLabels) ? $linkLabels : []);
        } elseif ($this->input->post('link_dokumen', true) !== null) {
            $linkDokumenVal = trim((string) $this->input->post('link_dokumen', true)) ?: null;
        } elseif ($idKontrol > 0) {
            $existingSk = $this->md_tp->getSuratKontrolById($idKontrol, $idTracking);
            $linkDokumenVal = $existingSk ? $existingSk->link_dokumen : null;
        } else {
            $linkDokumenVal = null;
        }

        $defaultLokasi = !empty($tracking->nama_instansi_lengkap) ? $tracking->nama_instansi_lengkap : $tracking->nama_instansi;

        $savedId = $this->md_tp->saveSuratKontrol($idTracking, [
            'no_surat_kontrol'   => $this->input->post('no_surat_kontrol', true),
            'judul_surat'        => $this->input->post('judul_surat', true),
            'subjudul_surat'     => $this->input->post('subjudul_surat', true),
            'revisi'             => $this->input->post('revisi', true) ?: 'Rev. 00',
            'tgl_kunjungan'      => $tglKunjungan,
            'waktu_konsultasi'   => $this->input->post('waktu_konsultasi', true),
            'nama_produk'        => $this->input->post('nama_produk', true) ?: $tracking->nama_produk,
            'lokasi_tujuan'      => $this->input->post('lokasi_tujuan', true) ?: $defaultLokasi,
            'unit_konsultasi'    => $this->input->post('unit_konsultasi', true),
            'petugas_regulatory' => $this->input->post('petugas_regulatory', true) ?: $this->_currentUserName(),
            'pic_instansi'       => $this->input->post('pic_instansi', true),
            'detail_data'        => $this->input->post('detail_data', true),
            'daftar_dokumen'     => $daftarDokJson,
            'hasil_kunjungan'    => $hasilKunjungan,
            'tindak_lanjut'      => $tindakLanjut,
            'status_kontrol'     => $this->input->post('status_kontrol', true),
            'status_lainnya'     => $this->input->post('status_lainnya', true),
            'ttd_pengguna_id'    => (int) $this->input->post('ttd_pengguna_id', true),
            'link_dokumen'       => $linkDokumenVal,
        ], sessPenggunaId(), $idKontrol);

        if (function_exists('addlog')) {
            addlog('Surat Kontrol', ($idKontrol > 0 ? 'Update' : 'Tambah') . ' surat kontrol (' . $tracking->nama_instansi . ') untuk ' . $tracking->kode_tracking);
        }
        $idTrackingEnc = encrypt($idTracking);
        ajaxReturnDie('success', 'Data Surat Kontrol berhasil disimpan.', [
            'id_kontrol' => (int) $savedId,
            'detail_url' => base_url('tracking_perizinan/detail_surat_kontrol/' . $idTrackingEnc . '/' . (int) $savedId),
            'print_url'  => base_url('tracking_perizinan/print_surat_kontrol/' . $idTrackingEnc . '/' . (int) $savedId),
        ]);
    }

    public function form_surat_kontrol($idTrackingEnc = null, $idKontrol = 0)
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }
        if (!$this->_canManage()) {
            $this->session->set_flashdata('error_message', 'Akses ditolak: Hanya Tim Regulatory, Legal, atau Administrator yang dapat membuat/mengedit Surat Kontrol.');
            redirect('tracking_perizinan/detail/' . $idTrackingEnc . '#pane-kontrol');
            return;
        }
        $this->_renderSuratKontrolPage($idTrackingEnc, (int) $idKontrol, 'edit');
    }

    public function detail_surat_kontrol($idTrackingEnc = null, $idKontrol = 0)
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }
        if ((int) $idKontrol <= 0) {
            redirect('tracking_perizinan/detail/' . $idTrackingEnc . '#pane-kontrol');
            return;
        }
        $this->_renderSuratKontrolPage($idTrackingEnc, (int) $idKontrol, 'view');
    }

    private function _renderSuratKontrolPage($idTrackingEnc, $idKontrol, $mode)
    {
        $idTracking = $idTrackingEnc ? (int) decrypt($idTrackingEnc) : 0;
        $tracking   = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        if (!$tracking) {
            $this->session->set_flashdata('error_message', 'Data Tracking Perizinan tidak ditemukan.');
            redirect('tracking_perizinan');
            return;
        }

        $sk = null;
        if ($idKontrol > 0) {
            $sk = $this->md_tp->getSuratKontrolById($idKontrol, $idTracking);
            if (!$sk) {
                $this->session->set_flashdata('error_message', 'Data Surat Kontrol tidak ditemukan.');
                redirect('tracking_perizinan/detail/' . encrypt($idTracking) . '#pane-kontrol');
                return;
            }
        }

        $dokumenList  = $this->md_tp->getTrackingDokumen($idTracking);
        $prevTemplate = !$sk ? $this->md_tp->getLatestSuratKontrolTemplate($idTracking, (int) $tracking->id_jenis) : null;
        $currentUser  = $this->_currentUserName();
        $petugasHint  = $sk ? (string) ($sk->petugas_regulatory ?? '') : $currentUser;
        $fallbackUid  = $sk ? (int) ($sk->created_by ?? 0) : (int) sessPenggunaId();

        $signerAfyl    = $this->md_tp->getPakAfylSigner();
        $signerOptions = $this->md_tp->getSuratKontrolSignerOptions();
        $selectedTtdId = ($sk && !empty($sk->ttd_pengguna_id))
            ? (int) $sk->ttd_pengguna_id
            : ((!$sk && $prevTemplate && !empty($prevTemplate->ttd_pengguna_id))
                ? (int) $prevTemplate->ttd_pengguna_id
                : (int) ($signerAfyl['pengguna_id'] ?? 0));
        $signerActive = $selectedTtdId > 0
            ? $this->md_tp->resolveSignerProfile('', $selectedTtdId, 'Regulatory')
            : $signerAfyl;

        $page_data['switch']          = $this->id_navbar();
        $page_data['page_name']       = 'dokumen/v_surat_kontrol_form';
        $page_data['page_title']      = ($mode === 'view' ? 'Detail' : ($sk ? 'Edit' : 'Buat')) . ' Surat Kontrol — ' . $tracking->nama_instansi;
        $page_data['page_desc']       = $tracking->kode_tracking . ' — ' . $tracking->nama_produk . ' (' . $tracking->nama_jenis . ')';
        $page_data['instansi_aktif']  = $tracking->kode_instansi;
        $page_data['mode']            = $mode;
        $page_data['tracking']        = $tracking;
        $page_data['sk']              = $sk;
        $page_data['prev_template']   = $prevTemplate;
        $page_data['sk_dokumen']      = $sk ? Md_tracking_perizinan::parseKontrolDokumen($sk->daftar_dokumen ?? '') : [];
        $page_data['sk_links']        = $sk ? Md_tracking_perizinan::parseLinks($sk->link_dokumen ?? '') : [];
        $page_data['dokumen_list']    = $dokumenList;
        $page_data['signer_reg']      = $this->md_tp->resolveSignerProfile($petugasHint, $fallbackUid, 'Regulatory Affairs');
        $page_data['signer_afyl']     = $signerAfyl;
        $page_data['signer_active']   = $signerActive;
        $page_data['signer_options']  = $signerOptions;
        $page_data['can_manage']      = $this->_canManage();
        $page_data['current_user']    = $currentUser;
        $page_data['wa_group_target'] = self::WA_GROUP_IZIN;

        $this->load->view('index', $page_data);
    }

    public function delete_surat_kontrol()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idKontrol  = (int) $this->input->post('id_kontrol', true);
        if ($idTracking <= 0 || $idKontrol <= 0) {
            ajaxReturnDie('error', 'Parameter tidak valid.');
        }
        $this->md_tp->deleteSuratKontrol($idKontrol, $idTracking);
        ajaxReturnDie('success', 'Data Surat Kontrol berhasil dihapus.', 'reload');
    }

    public function print_surat_kontrol($idTrackingEnc = null, $idKontrol = 0)
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $idTracking = $idTrackingEnc ? (int) decrypt($idTrackingEnc) : 0;
        $idKontrol  = (int) $idKontrol;
        $tracking   = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        $sk         = ($tracking && $idKontrol > 0) ? $this->md_tp->getSuratKontrolById($idKontrol, $idTracking) : null;

        if (!$tracking || !$sk) {
            show_404();
            return;
        }

        $signerAfyl   = $this->md_tp->getPakAfylSigner();
        $signerActive = !empty($sk->ttd_pengguna_id)
            ? $this->md_tp->resolveSignerProfile('', (int) $sk->ttd_pengguna_id, 'Regulatory')
            : $signerAfyl;

        $data['tracking']      = $tracking;
        $data['sk']            = $sk;
        $data['sk_dokumen']    = Md_tracking_perizinan::parseKontrolDokumen($sk->daftar_dokumen ?? '');
        $data['dokumen_list']  = $this->md_tp->getTrackingDokumen($idTracking);
        $data['sk_links']      = Md_tracking_perizinan::parseLinks($sk->link_dokumen ?? '');
        $data['signer_reg']    = $this->md_tp->resolveSignerProfile((string) ($sk->petugas_regulatory ?? ''), (int) ($sk->created_by ?? 0), 'Regulatory Affairs');
        $data['signer_afyl']   = $signerAfyl;
        $data['signer_active'] = $signerActive;

        $this->load->view('pages/v_print/print_surat_kontrol', $data);
    }

    public function send_surat_kontrol_wa()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idKontrol  = (int) $this->input->post('id_kontrol', true);
        $tracking   = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        $sk         = ($idTracking > 0 && $idKontrol > 0) ? $this->md_tp->getSuratKontrolById($idKontrol, $idTracking) : null;

        if (!$tracking || !$sk) {
            ajaxReturnDie('error', 'Data Surat Kontrol tidak ditemukan.');
        }

        $senderName = $this->_currentUserName();
        $detailUrl  = 'https://office.visiyosindo.id/tracking_perizinan/detail/' . encrypt($idTracking);
        $pesanRaw   = Md_tracking_perizinan::buildSuratKontrolWaMessage($tracking, $sk, $senderName, $detailUrl);

        $sent = false;
        if (function_exists('sendWaGroup')) {
            $sent = (bool) @sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => self::WA_GROUP_IZIN,
                'pesan'    => rawurlencode($pesanRaw),
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $idTracking,
            'milestone'     => 'SURAT_KONTROL:' . $idKontrol,
            'target'        => self::WA_GROUP_IZIN,
            'status_kirim'  => $sent ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[Surat Kontrol ' . $tracking->nama_instansi . '] ' . ($sk->no_surat_kontrol ?: $sk->tgl_kunjungan) . ' — ' . ($sk->nama_produk ?: $tracking->nama_produk),
            'created_by'    => (int) sessPenggunaId(),
        ]);

        if (function_exists('addlog')) {
            addlog('Surat Kontrol WA', 'Kirim notif WA Surat Kontrol #' . $idKontrol . ' (' . $tracking->kode_tracking . ') ke grup ' . self::WA_GROUP_IZIN);
        }

        ajaxReturnDie('success', 'Notifikasi WhatsApp Surat Kontrol berhasil dikirim ke grup ' . self::WA_GROUP_IZIN . '.', 'reload');
    }

    // =========================================================================
    // HISTORI PROSES PERIZINAN (TIMELINE SUBMIT, EVALUASI, REVISI, TERBIT)
    // =========================================================================

    public function save_histori()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idHistori  = (int) $this->input->post('id_histori', true);
        $tglProses  = trim((string) $this->input->post('tgl_proses', true));
        $tahap      = trim((string) $this->input->post('tahap', true));
        $keterangan = trim((string) $this->input->post('keterangan', true));

        if ($idTracking <= 0 || $tglProses === '' || $tahap === '' || $keterangan === '') {
            ajaxReturnDie('error', 'Tanggal proses, tahap proses, dan keterangan wajib diisi.');
        }

        $tracking = $this->md_tp->getTrackingById($idTracking);
        if (!$tracking) {
            ajaxReturnDie('error', 'Tracking perizinan tidak ditemukan.');
        }

        $this->md_tp->saveHistori($idTracking, [
            'tgl_proses' => $tglProses,
            'tahap'      => $tahap,
            'keterangan' => $keterangan,
            'link_bukti' => $this->input->post('link_bukti', true),
            'oleh_nama'  => $this->input->post('oleh_nama', true) ?: $this->_currentUserName(),
        ], sessPenggunaId(), $idHistori);

        if (function_exists('addlog')) {
            addlog('Histori Perizinan', ($idHistori > 0 ? 'Update' : 'Tambah') . ' histori (' . $tahap . ') untuk ' . $tracking->kode_tracking);
        }
        ajaxReturnDie('success', 'Histori proses perizinan berhasil disimpan.', 'reload');
    }

    public function delete_histori()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idHistori  = (int) $this->input->post('id_histori', true);
        if ($idTracking <= 0 || $idHistori <= 0) {
            ajaxReturnDie('error', 'Parameter histori tidak valid.');
        }
        $this->md_tp->deleteHistori($idHistori, $idTracking);
        ajaxReturnDie('success', 'Histori proses berhasil dihapus.', 'reload');
    }

    public function send_histori_wa()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idHistori  = (int) $this->input->post('id_histori', true);
        $tracking   = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        $hs         = ($idTracking > 0 && $idHistori > 0) ? $this->md_tp->getHistoriById($idHistori, $idTracking) : null;

        if (!$tracking || !$hs) {
            ajaxReturnDie('error', 'Data histori proses tidak ditemukan.');
        }

        $senderName = $this->_currentUserName();
        $detailUrl  = 'https://office.visiyosindo.id/tracking_perizinan/detail/' . encrypt($idTracking);
        $pesanRaw   = Md_tracking_perizinan::buildHistoriProsesWaMessage($tracking, $hs, $senderName, $detailUrl);

        $sent = false;
        if (function_exists('sendWaGroup')) {
            $sent = (bool) @sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => self::WA_GROUP_IZIN,
                'pesan'    => rawurlencode($pesanRaw),
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $idTracking,
            'milestone'     => 'HISTORI_PROSES:' . $idHistori,
            'target'        => self::WA_GROUP_IZIN,
            'status_kirim'  => $sent ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[Histori Proses ' . $tracking->nama_instansi . '] ' . ($hs->tahap ?: '-') . ' (' . $hs->tgl_proses . ') — ' . ($tracking->nama_produk ?: '-'),
            'created_by'    => (int) sessPenggunaId(),
        ]);

        if (function_exists('addlog')) {
            addlog('Histori Perizinan WA', 'Kirim notif WA Histori Proses #' . $idHistori . ' (' . $tracking->kode_tracking . ') ke grup ' . self::WA_GROUP_IZIN);
        }

        ajaxReturnDie('success', 'Notifikasi WhatsApp Histori Proses berhasil dikirim ke grup ' . self::WA_GROUP_IZIN . '.', 'reload');
    }

    // =========================================================================
    // PERMINTAAN DOKUMEN KE PIHAK INTERNAL PERUSAHAAN
    // =========================================================================

    public function permintaan_internal()
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $myId      = (int) sessPenggunaId();
        $canManage = $this->_canManage();

        $defaultScope = $canManage ? 'all' : 'mine';
        $scope        = trim((string) $this->input->get('scope', true));
        if (!in_array($scope, ['mine', 'all'], true)) {
            $scope = $defaultScope;
        }
        $filterStatus = trim((string) $this->input->get('status', true));
        $filterTim    = strtolower(trim((string) $this->input->get('tim', true)));
        if (!in_array($filterTim, ['teknisi', 'visilab', 'lainnya'], true)) {
            $filterTim = '';
        }

        $filters = [];
        if ($scope === 'mine') {
            $filters['my_user_id'] = $myId;
        }
        if ($filterStatus !== '') {
            $filters['status'] = $filterStatus;
        }
        if ($filterTim !== '') {
            $filters['tim_tujuan'] = $filterTim;
        }

        $requests = $this->md_tp->getPermintaanInternalList($filters);
        $summary  = Md_tracking_perizinan::summarizePermintaanInternal($requests);

        $page_data['switch']            = $this->id_navbar();
        $page_data['page_name']         = 'dokumen/v_permintaan_internal_perizinan';
        $page_data['page_title']        = 'Permintaan Dokumen Perizinan ke Tim Terkait';
        $page_data['page_desc']         = 'Tiket Permintaan Dokumen Perizinan, Pengecekan Berlapis (Tim Terkait/Ahli & Regulatory), & Histori Koordinasi';
        $page_data['instansi_aktif']    = 'permintaan_internal';
        $page_data['requests']          = $requests;
        $page_data['summary']           = $summary;
        $page_data['scope']             = $scope;
        $page_data['filter_status']     = $filterStatus;
        $page_data['filter_tim']        = $filterTim;
        $page_data['can_manage']        = $canManage;
        $page_data['current_user']      = $this->_currentUserName();
        $page_data['current_user_id']   = $myId;
        $page_data['internal_users']    = $canManage ? $this->md_tp->getActiveInternalUsers() : [];
        $page_data['tracking_options']  = $canManage ? $this->md_tp->getTrackingList(0, 0, '') : [];
        $page_data['jenis_dok_options'] = Md_tracking_perizinan::getJenisDokumenPermintaanOptions();
        $page_data['wa_group_vym']      = self::WA_GROUP_VYM;
        $page_data['wa_group_izin']     = self::WA_GROUP_IZIN;

        $this->load->view('index', $page_data);
    }

    public function save_permintaan_internal()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $rawIdTracking = trim((string) $this->input->post('id_tracking', true));
        $idTracking    = 0;
        if ($rawIdTracking !== '' && $rawIdTracking !== '0') {
            $idTracking = ctype_digit($rawIdTracking) ? (int) $rawIdTracking : (int) decrypt($rawIdTracking);
        }
        $idReq         = (int) $this->input->post('id_request', true);
        $idTrackingDok = (int) $this->input->post('id_tracking_dokumen', true);
        $timTujuan     = strtolower(trim((string) $this->input->post('tim_tujuan', true))) ?: 'teknisi';
        $kategoriDok   = trim((string) $this->input->post('kategori_dokumen', true));
        $subJenisDok   = trim((string) $this->input->post('sub_jenis_dokumen', true));
        $namaDok       = trim((string) $this->input->post('nama_dokumen', true));
        $targetUserId  = (int) $this->input->post('target_pengguna_id', true);
        $checkerUserId = (int) $this->input->post('checker_pengguna_id', true);
        $catatanReg    = trim((string) $this->input->post('catatan_regulatory', true));
        $kirimWa       = (int) $this->input->post('kirim_wa', true);
        $kirimWaGrup   = $this->input->post('kirim_wa_grup_vym', true);
        $shouldSendVym = ($kirimWaGrup === null || $kirimWaGrup === '') ? ($idReq <= 0) : ((int) $kirimWaGrup === 1);

        if ($targetUserId <= 0) {
            ajaxReturnDie('error', 'PIC pembuat dokumen wajib dipilih.');
        }
        if ($idTrackingDok <= 0 && $namaDok === '' && $kategoriDok === '' && $subJenisDok === '') {
            ajaxReturnDie('error', 'Pilih jenis/kategori dokumen atau isi nama dokumen yang diminta.');
        }

        $tracking = null;
        if ($idTracking > 0) {
            $tracking = $this->md_tp->getTrackingById($idTracking);
            if (!$tracking) {
                ajaxReturnDie('error', 'Data Tracking Perizinan tidak ditemukan.');
            }
        }

        $savedId = $this->md_tp->savePermintaanInternal($idTracking, [
            'id_tracking_dokumen' => $idTrackingDok,
            'tim_tujuan'          => $timTujuan,
            'kategori_dokumen'    => $kategoriDok,
            'sub_jenis_dokumen'   => $subJenisDok,
            'nama_dokumen'        => $namaDok,
            'target_pengguna_id'  => $targetUserId,
            'checker_pengguna_id' => $checkerUserId > 0 ? $checkerUserId : null,
            'tgl_target'          => $this->input->post('tgl_target', true),
            'catatan_regulatory'  => $catatanReg,
            'catatan_diskusi'     => $this->input->post('catatan_diskusi', true),
            'requested_by_nama'   => $this->_currentUserName(),
        ], sessPenggunaId(), $idReq);

        $reqRow = $this->md_tp->getPermintaanInternalById($savedId);

        if (($idReq <= 0 || $kirimWa === 1) && $reqRow) {
            $this->_notifyInternalTargetWa($tracking, $reqRow);
        }
        if ($idReq <= 0 && $shouldSendVym && $reqRow) {
            $this->_notifyGroupVymPermintaanWa($tracking, $reqRow);
        }

        if (function_exists('addlog')) {
            addlog(
                'Permintaan Dokumen Internal',
                ($idReq > 0 ? 'Update' : 'Buat') . ' tiket ' . ($reqRow->kode_tiket ?? ('#' . $savedId)) . ' "' . ($reqRow->nama_dokumen ?? $namaDok) . '" ke ' . ($reqRow->target_nama ?? ('User #' . $targetUserId))
            );
        }

        ajaxReturnDie('success', ($idReq > 0 ? 'Permintaan dokumen internal berhasil diperbarui.' : 'Tiket permintaan dokumen berhasil dibuat & notifikasi dikirim.'), 'reload');
    }

    public function respon_permintaan_internal()
    {
        grantAccessFor('all');

        $idReq = (int) $this->input->post('id_request', true);
        $req   = $idReq > 0 ? $this->md_tp->getPermintaanInternalById($idReq) : null;
        if (!$req) {
            ajaxReturnDie('error', 'Data permintaan dokumen internal tidak ditemukan.');
        }

        $myId = (int) sessPenggunaId();
        if ((int) $req->target_pengguna_id !== $myId && !$this->_canManage()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya PIC pembuat dokumen yang ditunjuk atau Tim Regulatory yang dapat mengisi respon permintaan ini.');
        }

        $linkDok     = trim((string) $this->input->post('link_dokumen', true));
        $catInternal = trim((string) $this->input->post('catatan_internal', true));
        $catDiskusi  = trim((string) $this->input->post('catatan_diskusi', true));
        $statusReq   = trim((string) $this->input->post('status_permintaan', true));

        if ($linkDok === '' && $catInternal === '') {
            ajaxReturnDie('error', 'Minimal isi Link Google Drive Dokumen atau Catatan dari PIC.');
        }
        if ($linkDok !== '' && !filter_var($linkDok, FILTER_VALIDATE_URL)) {
            ajaxReturnDie('error', 'Format Link Dokumen tidak valid. Pastikan diawali https:// (contoh link Google Drive).');
        }

        $this->md_tp->submitResponInternal($idReq, [
            'link_dokumen'      => $linkDok,
            'catatan_internal'  => $catInternal,
            'catatan_diskusi'   => $catDiskusi,
            'status_permintaan' => $statusReq,
        ], $myId, $this->_currentUserName());

        $updatedReq = $this->md_tp->getPermintaanInternalById($idReq);
        $tracking   = !empty($req->id_tracking) ? $this->md_tp->getTrackingById((int) $req->id_tracking) : null;

        if ($updatedReq) {
            if ($updatedReq->status_permintaan === 'menunggu_checker' && !empty($updatedReq->checker_pengguna_id)) {
                $this->_notifyCheckerWa($tracking, $updatedReq);
            } elseif (!empty($updatedReq->requested_by) && (int) $updatedReq->requested_by !== $myId) {
                $this->_notifyRegulatoryResponWa($tracking, $updatedReq);
            }
        }

        if (function_exists('addlog')) {
            addlog('Respon Dokumen Internal', 'Input link/catatan dokumen "' . $req->nama_dokumen . '" oleh ' . $this->_currentUserName());
        }

        $msg = ($updatedReq && $updatedReq->status_permintaan === 'menunggu_checker')
            ? 'Link dokumen berhasil disimpan dan diteruskan ke Checker Tahap 1 (' . ($updatedReq->checker_nama ?: 'Tim Terkait') . ').'
            : 'Link dokumen dan catatan berhasil disimpan.';
        ajaxReturnDie('success', $msg, 'reload');
    }

    /**
     * Pengecekan Tahap 1 oleh Head of Technician / Tim Visilab / Checker Ahli.
     */
    public function checker_review_permintaan_internal()
    {
        grantAccessFor('all');

        $idReq          = (int) $this->input->post('id_request', true);
        $keputusan      = strtolower(trim((string) $this->input->post('keputusan', true)));
        $catatanChecker = trim((string) $this->input->post('checker_catatan', true));

        $req = $idReq > 0 ? $this->md_tp->getPermintaanInternalById($idReq) : null;
        if (!$req) {
            ajaxReturnDie('error', 'Data tiket permintaan dokumen tidak ditemukan.');
        }

        $myId = (int) sessPenggunaId();
        $isAssignedChecker = ((int) ($req->checker_pengguna_id ?? 0) === $myId);
        if (!$isAssignedChecker && !$this->_canManage() && !isKepalaDivisi()) {
            ajaxReturnDie('error', 'Akses ditolak: Hanya Checker Tahap 1 yang ditunjuk, Head/Kepala Divisi, atau Administrator yang dapat melakukan pengecekan tahap 1.');
        }

        if (!in_array($keputusan, ['approved', 'revisi'], true)) {
            ajaxReturnDie('error', 'Pilih keputusan pengecekan: Approved atau Revisi.');
        }
        if ($keputusan === 'revisi' && $catatanChecker === '') {
            ajaxReturnDie('error', 'Catatan revisi wajib diisi saat mengembalikan dokumen ke PIC.');
        }

        $ok = $this->md_tp->checkerReviewPermintaanInternal(
            $idReq,
            $keputusan,
            $catatanChecker,
            $myId,
            $this->_currentUserName()
        );
        if (!$ok) {
            ajaxReturnDie('error', 'Gagal menyimpan hasil pengecekan tahap 1.');
        }

        $updatedReq = $this->md_tp->getPermintaanInternalById($idReq);
        $tracking   = !empty($req->id_tracking) ? $this->md_tp->getTrackingById((int) $req->id_tracking) : null;

        if ($updatedReq) {
            if ($keputusan === 'revisi') {
                $this->_notifyInternalTargetWa($tracking, $updatedReq);
            } else {
                $this->_notifyRegulatoryResponWa($tracking, $updatedReq);
            }
        }

        if (function_exists('addlog')) {
            addlog('Cek Tahap 1 Dokumen Perizinan', 'Tiket ' . ($req->kode_tiket ?? ('#' . $idReq)) . ' -> ' . strtoupper($keputusan) . ' oleh ' . $this->_currentUserName());
        }

        $msg = ($keputusan === 'approved')
            ? 'Dokumen APPROVED Tahap 1 & notifikasi telah dikirim ke Tim Regulatory untuk pemeriksaan akhir.'
            : 'Dokumen dikembalikan ke PIC (' . ($req->target_nama ?: 'PIC') . ') beserta catatan revisi.';
        ajaxReturnDie('success', $msg, 'reload');
    }

    public function review_permintaan_internal()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idReq          = (int) $this->input->post('id_request', true);
        $status         = trim((string) $this->input->post('status_permintaan', true));
        $catRegulatory  = trim((string) $this->input->post('catatan_regulatory', true));
        $catDiskusi     = trim((string) $this->input->post('catatan_diskusi', true));
        $syncChecklist  = (int) $this->input->post('sync_checklist', true) === 1;
        $kirimGrupIzin  = $this->input->post('kirim_wa_grup_izin', true);
        $shouldSendIzin = ($kirimGrupIzin === null || $kirimGrupIzin === '') ? true : ((int) $kirimGrupIzin === 1);

        $req = $idReq > 0 ? $this->md_tp->getPermintaanInternalById($idReq) : null;
        if (!$req) {
            ajaxReturnDie('error', 'Data permintaan dokumen internal tidak ditemukan.');
        }
        if ($status === 'revisi' && $catRegulatory === '') {
            ajaxReturnDie('error', 'Catatan revisi dari Regulatory wajib diisi saat mengembalikan dokumen.');
        }

        $ok = $this->md_tp->reviewPermintaanInternal(
            $idReq,
            $status,
            $catRegulatory,
            $catDiskusi,
            $syncChecklist,
            sessPenggunaId(),
            $this->_currentUserName()
        );
        if (!$ok) {
            ajaxReturnDie('error', 'Status review tidak valid.');
        }

        $updatedReq = $this->md_tp->getPermintaanInternalById($idReq);
        $tracking   = !empty($req->id_tracking) ? $this->md_tp->getTrackingById((int) $req->id_tracking) : null;

        if ($updatedReq) {
            if ($status === 'revisi') {
                $this->_notifyInternalTargetWa($tracking, $updatedReq);
            } elseif ($status === 'diterima' && $shouldSendIzin) {
                $this->_notifyGroupPerizinanApprovedWa($tracking, $updatedReq);
            }
        }

        if (function_exists('addlog')) {
            addlog('Review Dokumen Internal', 'Review tiket ' . ($req->kode_tiket ?? ('#' . $idReq)) . ' (' . $req->nama_dokumen . ') -> ' . $status);
        }

        $msg = ($status === 'diterima')
            ? 'Dokumen dikonfirmasi DITERIMA & notifikasi telah dikirim ke grup ' . self::WA_GROUP_IZIN . '.'
            : 'Status review permintaan dokumen berhasil diperbarui.';
        ajaxReturnDie('success', $msg, 'reload');
    }

    public function histori_permintaan_internal($idReq = 0)
    {
        grantAccessFor('all');
        $id = (int) $idReq;
        if ($id <= 0) {
            $id = (int) $this->input->get('id_request', true);
        }
        $req = $id > 0 ? $this->md_tp->getPermintaanInternalById($id) : null;
        if (!$req) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Tiket tidak ditemukan.', 'data' => []]);
            return;
        }
        $histori = $this->md_tp->getPermintaanHistori($id);
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'tiket' => $req, 'data' => $histori]);
    }

    public function delete_permintaan_internal()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idReq      = (int) $this->input->post('id_request', true);
        $idTracking = $this->input->post('id_tracking', true) ? (int) decrypt($this->input->post('id_tracking', true)) : 0;
        if ($idReq <= 0) {
            ajaxReturnDie('error', 'ID permintaan dokumen tidak valid.');
        }
        $this->md_tp->deletePermintaanInternal($idReq, $idTracking);
        ajaxReturnDie('success', 'Permintaan dokumen internal berhasil dihapus.', 'reload');
    }

    private function _permintaanPortalUrl($tracking)
    {
        if ($tracking && !empty($tracking->id)) {
            return 'https://office.visiyosindo.id/tracking_perizinan/detail/' . encrypt($tracking->id) . '#pane-permintaan';
        }
        return 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal';
    }

    private function _notifyInternalTargetWa($tracking, $req)
    {
        $targetUser = $this->md_tp->getUserByIdWithDivisi((int) $req->target_pengguna_id);
        if (!$targetUser) {
            return false;
        }
        $phone = preg_replace('/[^0-9]/', '', (string) ($targetUser->no_hp ?? ''));
        if ($phone === '') {
            return false;
        }

        $detailUrl = $this->_permintaanPortalUrl($tracking);
        $pesan     = Md_tracking_perizinan::buildPermintaanInternalWaMessage($tracking, $req, $detailUrl, (string) ($req->petunjuk ?? ''));

        $ok = false;
        if (function_exists('sendWa')) {
            $ok = (bool) @sendWa([
                'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                'penerima'     => $phone,
                'idPenerima'   => (int) $targetUser->pengguna_id,
                'namaPenerima' => $targetUser->nama,
                'pesan'        => $pesan,
                'inbox_title'  => 'Permintaan Dokumen Perizinan: ' . $req->nama_dokumen,
                'inbox_link'   => 'tracking_perizinan/permintaan_internal?scope=mine',
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $tracking ? (int) $tracking->id : (int) $req->id,
            'milestone'     => 'PERMINTAAN_INTERNAL:' . (int) $req->id,
            'target'        => 'PIC: ' . $targetUser->nama . ' (' . $phone . ')',
            'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[' . strtoupper((string) $req->status_permintaan) . '] ' . $req->nama_dokumen . ' -> ' . $targetUser->nama,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        return $ok;
    }

    private function _notifyGroupVymPermintaanWa($tracking, $req)
    {
        $portalUrl = $this->_permintaanPortalUrl($tracking);
        $pesanRaw  = Md_tracking_perizinan::buildPermintaanGroupWaMessage($req, $tracking, $portalUrl);

        $ok = false;
        if (function_exists('sendWaGroup')) {
            $ok = (bool) @sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => self::WA_GROUP_VYM,
                'pesan'    => rawurlencode($pesanRaw),
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $tracking ? (int) $tracking->id : (int) $req->id,
            'milestone'     => 'PERMINTAAN_INTERNAL:' . (int) $req->id,
            'target'        => 'Grup: ' . self::WA_GROUP_VYM,
            'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[TIKET BARU] ' . ($req->kode_tiket ?: ('#' . $req->id)) . ' ' . $req->nama_dokumen,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        return $ok;
    }

    private function _notifyCheckerWa($tracking, $req)
    {
        $checkerUser = $this->md_tp->getUserByIdWithDivisi((int) ($req->checker_pengguna_id ?? 0));
        if (!$checkerUser) {
            return false;
        }
        $phone = preg_replace('/[^0-9]/', '', (string) ($checkerUser->no_hp ?? ''));
        if ($phone === '') {
            return false;
        }

        $portalUrl = 'https://office.visiyosindo.id/tracking_perizinan/permintaan_internal?scope=mine';
        $pesan     = Md_tracking_perizinan::buildCheckerNotifWaMessage($req, $tracking, $portalUrl);

        $ok = false;
        if (function_exists('sendWa')) {
            $ok = (bool) @sendWa([
                'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                'penerima'     => $phone,
                'idPenerima'   => (int) $checkerUser->pengguna_id,
                'namaPenerima' => $checkerUser->nama,
                'pesan'        => $pesan,
                'inbox_title'  => 'Cek Tahap 1 Dokumen Perizinan: ' . $req->nama_dokumen,
                'inbox_link'   => 'tracking_perizinan/permintaan_internal?scope=mine',
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $tracking ? (int) $tracking->id : (int) $req->id,
            'milestone'     => 'PERMINTAAN_INTERNAL:' . (int) $req->id,
            'target'        => 'Checker: ' . $checkerUser->nama . ' (' . $phone . ')',
            'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[CEK TAHAP 1] ' . $req->nama_dokumen . ' -> ' . $checkerUser->nama,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        return $ok;
    }

    private function _notifyRegulatoryResponWa($tracking, $req)
    {
        $regUser = $this->md_tp->getUserByIdWithDivisi((int) $req->requested_by);
        if (!$regUser) {
            return false;
        }
        $phone = preg_replace('/[^0-9]/', '', (string) ($regUser->no_hp ?? ''));
        if ($phone === '') {
            return false;
        }

        $detailUrl = $this->_permintaanPortalUrl($tracking);
        $pesan     = Md_tracking_perizinan::buildResponInternalWaMessage($tracking, $req, $detailUrl);

        $ok = false;
        if (function_exists('sendWa')) {
            $ok = (bool) @sendWa([
                'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                'penerima'     => $phone,
                'idPenerima'   => (int) $regUser->pengguna_id,
                'namaPenerima' => $regUser->nama,
                'pesan'        => $pesan,
                'inbox_title'  => 'Dokumen Perizinan Siap Cek Regulatory: ' . $req->nama_dokumen,
                'inbox_link'   => $tracking ? ('tracking_perizinan/detail/' . encrypt($tracking->id)) : 'tracking_perizinan/permintaan_internal',
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $tracking ? (int) $tracking->id : (int) $req->id,
            'milestone'     => 'PERMINTAAN_INTERNAL:' . (int) $req->id,
            'target'        => 'Regulatory: ' . $regUser->nama . ' (' . $phone . ')',
            'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[SIAP CEK REGULATORY] ' . $req->nama_dokumen,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        return $ok;
    }

    private function _notifyGroupPerizinanApprovedWa($tracking, $req)
    {
        $portalUrl = $this->_permintaanPortalUrl($tracking);
        $pesanRaw  = Md_tracking_perizinan::buildApprovedGroupPerizinanWaMessage($req, $tracking, $portalUrl);

        $ok = false;
        if (function_exists('sendWaGroup')) {
            $ok = (bool) @sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => self::WA_GROUP_IZIN,
                'pesan'    => rawurlencode($pesanRaw),
            ]);
        }

        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $tracking ? (int) $tracking->id : (int) $req->id,
            'milestone'     => 'PERMINTAAN_INTERNAL:' . (int) $req->id,
            'target'        => 'Grup: ' . self::WA_GROUP_IZIN,
            'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => '[DITERIMA REGULATORY] ' . ($req->kode_tiket ?: ('#' . $req->id)) . ' ' . $req->nama_dokumen,
            'created_by'    => (int) sessPenggunaId(),
        ]);

        return $ok;
    }

    // =========================================================================
    // NOTIFIKASI WA MANUAL (KESELURUHAN STATUS DOKUMEN)
    // =========================================================================

    public function send_tracking_wa()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $tracking = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        if (!$tracking) {
            ajaxReturnDie('error', 'Data Tracking Perizinan tidak ditemukan.');
        }

        $docs       = $this->md_tp->getTrackingDokumen($idTracking);
        $senderName = $this->_currentUserName();
        $detailUrl  = 'https://office.visiyosindo.id/tracking_perizinan/detail/' . encrypt($idTracking);
        $pesanRaw   = Md_tracking_perizinan::buildTrackingWaMessage($tracking, $docs, $senderName, $detailUrl);

        $sent = false;
        if (function_exists('sendWaGroup')) {
            $sent = (bool) @sendWaGroup([
                'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                'penerima' => self::WA_GROUP_IZIN,
                'pesan'    => rawurlencode($pesanRaw),
            ]);
        }

        $summary = Md_tracking_perizinan::summarizeDocuments($docs);
        $this->md_tp->logNotif([
            'tipe'          => 'TRACKING_MANUAL',
            'ref_id'        => $idTracking,
            'milestone'     => null,
            'target'        => self::WA_GROUP_IZIN,
            'status_kirim'  => $sent ? 'SENT' : 'QUEUED_OR_FAILED',
            'pesan_ringkas' => $tracking->kode_tracking . ' (' . $summary['lengkap'] . '/' . $summary['total'] . ' lengkap)',
            'created_by'    => (int) sessPenggunaId(),
        ]);

        if (function_exists('addlog')) {
            addlog('Tracking Perizinan WA', 'Kirim notif WA manual ' . $tracking->kode_tracking . ' ke grup ' . self::WA_GROUP_IZIN);
        }

        ajaxReturnDie('success', 'Notifikasi WhatsApp keseluruhan status dokumen berhasil dikirim ke grup ' . self::WA_GROUP_IZIN . '.', 'reload');
    }

    // =========================================================================
    // MASTER INSTANSI, JENIS PERIZINAN & DAFTAR DOKUMEN STANDAR
    // =========================================================================

    public function master()
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $instansiList = $this->md_tp->getInstansiList(true);
        $jenisList    = $this->md_tp->getJenisByInstansi(0, true);
        $selectedJenis = (int) $this->input->get('jenis', true);
        if ($selectedJenis <= 0 && !empty($jenisList)) {
            $selectedJenis = (int) $jenisList[0]->id;
        }
        $masterDocs = $selectedJenis > 0 ? $this->md_tp->getMasterDokumenByJenis($selectedJenis, true) : [];

        $page_data['switch']         = $this->id_navbar();
        $page_data['page_name']      = 'dokumen/v_master_tracking_perizinan';
        $page_data['page_title']     = 'Master Dokumen Perizinan';
        $page_data['page_desc']      = 'Kelola Master Instansi, Jenis Perizinan, dan Daftar Dokumen Standar Wajib';
        $page_data['instansi_aktif'] = 'master';
        $page_data['instansi_list']  = $instansiList;
        $page_data['jenis_list']     = $jenisList;
        $page_data['selected_jenis']    = $selectedJenis;
        $page_data['master_docs']       = $masterDocs;
        $page_data['nama_dokumen_list'] = $this->md_tp->getAllDistinctMasterDokumenNames();
        $page_data['can_manage']        = $this->_canManage();

        $this->load->view('index', $page_data);
    }

    public function save_instansi()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $nama = trim((string) $this->input->post('nama', true));
        if ($nama === '') {
            ajaxReturnDie('error', 'Nama instansi wajib diisi.');
        }
        $this->md_tp->saveInstansi(
            $nama,
            $this->input->post('nama_lengkap', true),
            (int) $this->input->post('id', true)
        );
        ajaxReturnDie('success', 'Master instansi berhasil disimpan.', 'reload');
    }

    public function delete_instansi()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $id = (int) $this->input->post('id', true);
        if ($id <= 0) {
            ajaxReturnDie('error', 'ID instansi tidak valid.');
        }
        $this->md_tp->deleteInstansi($id);
        if (function_exists('addlog')) {
            addlog('Master Instansi Perizinan', 'Nonaktifkan instansi ID #' . $id);
        }
        ajaxReturnDie('success', 'Instansi berhasil dihapus.', 'reload');
    }

    public function save_jenis()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idInstansi = (int) $this->input->post('id_instansi', true);
        $nama       = trim((string) $this->input->post('nama', true));
        if ($idInstansi <= 0 || $nama === '') {
            ajaxReturnDie('error', 'Instansi dan nama jenis perizinan wajib diisi.');
        }
        $this->md_tp->saveJenis(
            $idInstansi,
            $nama,
            $this->input->post('deskripsi', true),
            (int) $this->input->post('id', true)
        );
        ajaxReturnDie('success', 'Jenis perizinan berhasil disimpan.', 'reload');
    }

    public function delete_jenis()
    {
        grantAccessFor('all');
        $this->_requireManage();
        $id = (int) $this->input->post('id', true);
        if ($id <= 0) {
            ajaxReturnDie('error', 'ID jenis perizinan tidak valid.');
        }
        $this->md_tp->deleteJenis($id);
        ajaxReturnDie('success', 'Jenis perizinan dinonaktifkan.', 'reload');
    }

    public function save_master_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idJenis = (int) $this->input->post('id_jenis', true);
        $nama    = trim((string) $this->input->post('nama_dokumen', true));
        if ($idJenis <= 0 || $nama === '') {
            ajaxReturnDie('error', 'Jenis perizinan dan nama dokumen wajib diisi.');
        }
        $this->md_tp->saveMasterDokumen(
            $idJenis,
            $nama,
            $this->input->post('keterangan_default', true),
            (int) $this->input->post('wajib', true),
            (int) $this->input->post('urutan', true),
            (int) $this->input->post('id', true),
            $this->input->post('petunjuk', true),
            $this->input->post('kelompok_form', true)
        );
        ajaxReturnDie('success', 'Dokumen standar berhasil disimpan.', 'reload');
    }

    public function save_master_petunjuk()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idMaster = (int) $this->input->post('id', true);
        if ($idMaster <= 0) {
            ajaxReturnDie('error', 'ID master dokumen tidak valid.');
        }
        $md = $this->md_tp->getMasterDokumenById($idMaster);
        if (!$md) {
            ajaxReturnDie('error', 'Data master dokumen tidak ditemukan.');
        }

        $petunjuk = (string) $this->input->post('petunjuk', true);
        $this->md_tp->updateMasterDokumenPetunjuk($idMaster, $petunjuk);
        if (function_exists('addlog')) {
            addlog('Master Dokumen Perizinan', 'Update petunjuk/pedoman dokumen: ' . $md->nama_dokumen);
        }
        ajaxReturnDie('success', 'Petunjuk / pedoman dokumen berhasil diperbarui.', 'reload');
    }

    public function bulk_master_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idJenis      = (int) $this->input->post('id_jenis', true);
        $kelompokForm = trim((string) $this->input->post('kelompok_form', true));
        $rawList      = (string) $this->input->post('daftar_dokumen', true);
        if ($idJenis <= 0 || trim($rawList) === '') {
            ajaxReturnDie('error', 'Pilih jenis perizinan dan isi minimal 1 baris nama dokumen.');
        }

        $lines = preg_split('/\r\n|\r|\n/', $rawList);
        $inserted = 0;
        foreach ($lines as $line) {
            $clean = trim(preg_replace('/^\s*\d+[\.\)]\s*/', '', trim($line)));
            if ($clean === '') {
                continue;
            }
            $this->md_tp->saveMasterDokumen($idJenis, $clean, '', 1, 0, 0, '', $kelompokForm);
            $inserted++;
        }

        if ($inserted === 0) {
            ajaxReturnDie('error', 'Tidak ada baris nama dokumen yang valid.');
        }
        ajaxReturnDie('success', $inserted . ' dokumen standar berhasil ditambahkan sekaligus.', 'reload');
    }

    public function delete_master_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();
        $id = (int) $this->input->post('id', true);
        if ($id <= 0) {
            ajaxReturnDie('error', 'ID master dokumen tidak valid.');
        }
        $this->md_tp->deleteMasterDokumen($id);
        ajaxReturnDie('success', 'Dokumen standar berhasil dihapus.', 'reload');
    }

    // =========================================================================
    // MONITORING & CRON PENGINGAT MASA BERLAKU AKL (1 THN, 6 BLN, 3 BLN)
    // =========================================================================

    public function reminder_akl()
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $aklList      = $this->md_tp->getAklDocumentsWithStatus();
        $recipients   = $this->md_tp->getRegulatoryWaRecipients();
        $extraNumbers = $this->md_tp->getConfig('akl_extra_wa_numbers', '');
        $recentLogs   = $this->md_tp->getRecentNotifLogs('AKL_REMINDER', 0, 40);

        $page_data['switch']          = $this->id_navbar();
        $page_data['page_name']       = 'dokumen/v_reminder_akl';
        $page_data['page_title']      = 'Monitoring Masa Berlaku AKL & AKD';
        $page_data['page_desc']       = 'Pengingat Otomatis 1 Tahun, 6 Bulan, dan 3 Bulan Sebelum Masa Berlaku AKL & AKD Habis';
        $page_data['instansi_aktif']  = 'reminder_akl';
        $page_data['akl_list']        = $aklList;
        $page_data['recipients']      = $recipients;
        $page_data['extra_numbers']   = $extraNumbers;
        $page_data['recent_logs']     = $recentLogs;
        $page_data['wa_group_target'] = self::WA_GROUP_IZIN;
        $page_data['cron_url']        = 'https://office.visiyosindo.id/tracking_perizinan/cron_reminder_akl/' . self::CRON_KEY;
        $page_data['can_manage']      = $this->_canManage();
        $page_data['is_admin']        = isAdmin() || $this->_isAfyl();

        $this->load->view('index', $page_data);
    }

    public function save_akl_config()
    {
        grantAccessFor('all');
        if (!isAdmin() && !$this->_isAfyl()) {
            ajaxReturnDie('error', 'Akses ditolak: Pengaturan pengingat AKL & AKD khusus Administrator / Afyl.');
        }

        $extra = trim((string) $this->input->post('akl_extra_wa_numbers', true));
        $this->md_tp->setConfig('akl_extra_wa_numbers', $extra, sessPenggunaId());
        ajaxReturnDie('success', 'Konfigurasi penerima WA Regulatory berhasil disimpan.', 'reload');
    }

    /**
     * Trigger manual pengecekan & kirim pengingat AKL/AKD dari UI Monitoring (Khusus Admin / Afyl).
     */
    public function trigger_reminder_akl()
    {
        grantAccessFor('all');
        if (!isAdmin() && !$this->_isAfyl()) {
            ajaxReturnDie('error', 'Akses ditolak: Trigger manual pengingat khusus Administrator / Afyl.');
        }

        $res = $this->_dispatchAklReminders('MANUAL', (int) sessPenggunaId());
        if (function_exists('addlog')) {
            addlog('Reminder AKL', $res['message']);
        }
        ajaxReturnDie($res['ok'] ? 'success' : 'error', $res['message'], 'reload');
    }

    /**
     * Endpoint Cron Job Harian Pengingat Masa Berlaku AKL (1 Tahun / 6 Bulan / 3 Bulan)
     * CLI: php index.php tracking_perizinan cron_reminder_akl
     * HTTP: https://office.visiyosindo.id/tracking_perizinan/cron_reminder_akl/vysi_medikal_2026
     */
    public function cron_reminder_akl($secret_key = '')
    {
        if (!is_cli() && $secret_key !== self::CRON_KEY) {
            show_404();
            return;
        }

        $res = $this->_dispatchAklReminders('CRON', 0);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($res, JSON_PRETTY_PRINT);
    }

    private function _dispatchAklReminders($mode = 'CRON', $userId = 0)
    {
        $aklDocs = $this->md_tp->getAklDocumentsWithStatus();
        $regRecipients = $this->md_tp->getRegulatoryWaRecipients();

        $aklUrl = 'https://office.visiyosindo.id/tracking_perizinan/reminder_akl';

        $groupTarget = self::WA_GROUP_IZIN;
        $groupItems  = [];
        $regMap      = []; // phone => ['info' => ..., 'items' => [...]]

        foreach ($aklDocs as $doc) {
            if (empty($doc['milestone'])) {
                continue;
            }
            $ms = $doc['milestone'];
            $itemPayload = [
                'id'              => $doc['id'],
                'kategori'        => $doc['kategori'] ?? 'AKL',
                'nama_dokumen'    => $doc['nama_dokumen'],
                'tgl_akhir'       => $ms['tgl_akhir'],
                'days_left'       => $ms['days_left'],
                'file'            => $doc['file'],
                'milestone_code'  => $ms['code'],
                'milestone_label' => $ms['label'],
                'dedup_key'       => $ms['dedup_key'],
            ];

            if (!$this->md_tp->wasAklNotified($doc['id'], $ms['dedup_key'], $groupTarget)) {
                $groupItems[] = $itemPayload;
            }

            foreach ($regRecipients as $r) {
                $targetKey = 'WA:' . $r['phone'];
                if (!$this->md_tp->wasAklNotified($doc['id'], $ms['dedup_key'], $targetKey)) {
                    if (!isset($regMap[$r['phone']])) {
                        $regMap[$r['phone']] = ['info' => $r, 'items' => []];
                    }
                    $regMap[$r['phone']]['items'][] = $itemPayload;
                }
            }
        }

        $sentGroupCount = 0;
        $sentPersonalCount = 0;

        // 1. Kirim ke Grup IZIN K3 ISO CDAKB VYM
        if (!empty($groupItems)) {
            $pesan = Md_tracking_perizinan::buildAklReminderMessage($groupItems, 'Tim Perizinan & Regulatory', $aklUrl);
            $ok = false;
            if (function_exists('sendWaGroup')) {
                $ok = (bool) @sendWaGroup([
                    'devId'    => function_exists('hostWa') ? hostWa('2') : '',
                    'penerima' => $groupTarget,
                    'pesan'    => rawurlencode($pesan),
                ]);
            }
            foreach ($groupItems as $it) {
                $this->md_tp->logNotif([
                    'tipe'          => 'AKL_REMINDER',
                    'ref_id'        => $it['id'],
                    'milestone'     => $it['dedup_key'],
                    'target'        => $groupTarget,
                    'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
                    'pesan_ringkas' => '[' . $mode . '][' . ($it['kategori'] ?? 'AKL') . '] ' . $it['nama_dokumen'] . ' (' . $it['milestone_label'] . ')',
                    'created_by'    => $userId ?: null,
                ]);
            }
            $sentGroupCount = count($groupItems);
        }

        // 2. Kirim ke WA Pribadi Tim Regulatory
        foreach ($regMap as $phone => $bundle) {
            if (empty($bundle['items'])) {
                continue;
            }
            $info  = $bundle['info'];
            $pesan = Md_tracking_perizinan::buildAklReminderMessage($bundle['items'], $info['nama'], $aklUrl);
            $ok = false;
            if (function_exists('sendWa')) {
                $ok = (bool) @sendWa([
                    'devId'        => function_exists('hostWa') ? hostWa('2') : '',
                    'penerima'     => $phone,
                    'idPenerima'   => $info['pengguna_id'],
                    'namaPenerima' => $info['nama'],
                    'pesan'        => $pesan,
                    'inbox_title'  => 'Pengingat Masa Berlaku AKL & AKD (' . count($bundle['items']) . ' dokumen)',
                    'inbox_link'   => 'tracking_perizinan/reminder_akl',
                ]);
            }
            foreach ($bundle['items'] as $it) {
                $this->md_tp->logNotif([
                    'tipe'          => 'AKL_REMINDER',
                    'ref_id'        => $it['id'],
                    'milestone'     => $it['dedup_key'],
                    'target'        => 'WA:' . $phone,
                    'status_kirim'  => $ok ? 'SENT' : 'QUEUED_OR_FAILED',
                    'pesan_ringkas' => '[' . $mode . '][' . ($it['kategori'] ?? 'AKL') . '] ' . $it['nama_dokumen'] . ' -> ' . $info['nama'],
                    'created_by'    => $userId ?: null,
                ]);
            }
            $sentPersonalCount++;
        }

        if ($sentGroupCount === 0 && $sentPersonalCount === 0) {
            return [
                'ok'                 => true,
                'timestamp'          => date('Y-m-d H:i:s'),
                'mode'               => $mode,
                'akl_checked'        => count($aklDocs),
                'sent_group_items'   => 0,
                'sent_personal_rcpt' => 0,
                'message'            => 'Tidak ada pengingat AKL/AKD baru yang perlu dikirim hari ini (semua milestone aktif sudah terkirim atau belum masuk batas 1 tahun).',
            ];
        }

        return [
            'ok'                 => true,
            'timestamp'          => date('Y-m-d H:i:s'),
            'mode'               => $mode,
            'akl_checked'        => count($aklDocs),
            'sent_group_items'   => $sentGroupCount,
            'sent_personal_rcpt' => $sentPersonalCount,
            'message'            => "Pengingat AKL & AKD terkirim: {$sentGroupCount} item ke grup " . self::WA_GROUP_IZIN . " & {$sentPersonalCount} penerima pribadi Regulatory.",
        ];
    }
}
