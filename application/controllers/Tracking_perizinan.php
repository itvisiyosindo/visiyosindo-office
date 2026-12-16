<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Tracking_perizinan extends CI_Controller
{
    const WA_GROUP_IZIN = 'IZIN K3 ISO CDAKB VYM';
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

    private function _canManage()
    {
        $myId = (int) sessPenggunaId();
        if ($myId <= 0) {
            return false;
        }
        if (
            isAdmin() ||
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
        redirect('tracking_perizinan/instansi/kemenkes');
    }

    public function instansi($kode = 'kemenkes')
    {
        grantAccessFor('all');
        if (!$this->_checkSchemaOrShowError()) {
            return;
        }

        $instansiList = $this->md_tp->getInstansiList(true);
        $activeInstansi = $this->md_tp->getInstansiByKode($kode);
        if (!$activeInstansi && !empty($instansiList)) {
            $activeInstansi = $instansiList[0];
        }
        if (!$activeInstansi) {
            show_error('Data master instansi belum tersedia.', 500);
            return;
        }

        $filterJenis  = (int) $this->input->get('jenis', true);
        $filterStatus = trim((string) $this->input->get('status', true));

        $jenisList    = $this->md_tp->getJenisByInstansi((int) $activeInstansi->id, true);
        $trackingList = $this->md_tp->getTrackingList((int) $activeInstansi->id, $filterJenis, $filterStatus);

        $page_data['switch']          = $this->id_navbar();
        $page_data['page_name']       = 'dokumen/v_tracking_perizinan';
        $page_data['page_title']      = 'Tracking Dokumen Perizinan — ' . $activeInstansi->nama;
        $page_data['page_desc']       = 'Monitoring Kelengkapan Dokumen Perizinan (' . ($activeInstansi->nama_lengkap ?: $activeInstansi->nama) . ')';
        $page_data['instansi_aktif']  = $activeInstansi->kode;
        $page_data['instansi_row']    = $activeInstansi;
        $page_data['instansi_list']   = $instansiList;
        $page_data['jenis_list']      = $jenisList;
        $page_data['tracking_list']   = $trackingList;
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
        $notifLogs        = $this->md_tp->getRecentNotifLogs('TRACKING_MANUAL', $id, 20);
        $masterSuggest    = $this->md_tp->getAllDistinctMasterDokumenNames();
        $summary          = Md_tracking_perizinan::summarizeDocuments($dokumenList);

        $page_data['switch']             = $this->id_navbar();
        $page_data['page_name']          = 'dokumen/v_detail_tracking_perizinan';
        $page_data['page_title']         = 'Detail Tracking — ' . $tracking->nama_jenis . ' (' . $tracking->nama_instansi . ')';
        $page_data['page_desc']          = $tracking->kode_tracking . ' — ' . $tracking->nama_produk;
        $page_data['instansi_aktif']     = $tracking->kode_instansi;
        $page_data['tracking']           = $tracking;
        $page_data['dokumen_list']       = $dokumenList;
        $page_data['histori_list']       = $historiList;
        $page_data['surat_kontrol_list'] = $suratKontrolList;
        $page_data['notif_logs']         = $notifLogs;
        $page_data['master_suggest']     = $masterSuggest;
        $page_data['summary']            = $summary;
        $page_data['can_manage']         = $this->_canManage();
        $page_data['current_user']       = $this->_currentUserName();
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
    // SURAT KONTROL KEMENKES
    // =========================================================================

    public function save_surat_kontrol()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking     = (int) decrypt($this->input->post('id_tracking', true));
        $idKontrol      = (int) $this->input->post('id_kontrol', true);
        $tglKunjungan   = trim((string) $this->input->post('tgl_kunjungan', true));
        $hasilKunjungan = trim((string) $this->input->post('hasil_kunjungan', true));

        if ($idTracking <= 0 || $tglKunjungan === '' || $hasilKunjungan === '') {
            ajaxReturnDie('error', 'Tanggal kunjungan dan hasil kunjungan ke Kemenkes wajib diisi.');
        }

        $tracking = $this->md_tp->getTrackingById($idTracking);
        if (!$tracking) {
            ajaxReturnDie('error', 'Tracking perizinan tidak ditemukan.');
        }

        $linkUrls   = $this->input->post('link_urls', true);
        $linkLabels = $this->input->post('link_labels', true);
        if (is_array($linkUrls)) {
            $linkDokumenVal = Md_tracking_perizinan::encodeLinks($linkUrls, is_array($linkLabels) ? $linkLabels : []);
        } else {
            $linkDokumenVal = trim((string) $this->input->post('link_dokumen', true)) ?: null;
        }

        $this->md_tp->saveSuratKontrol($idTracking, [
            'no_surat_kontrol'   => $this->input->post('no_surat_kontrol', true),
            'tgl_kunjungan'      => $tglKunjungan,
            'nama_produk'        => $this->input->post('nama_produk', true) ?: $tracking->nama_produk,
            'lokasi_tujuan'      => $this->input->post('lokasi_tujuan', true) ?: 'Kemenkes RI',
            'petugas_regulatory' => $this->input->post('petugas_regulatory', true) ?: $this->_currentUserName(),
            'pic_instansi'       => $this->input->post('pic_instansi', true),
            'detail_data'        => $this->input->post('detail_data', true),
            'hasil_kunjungan'    => $hasilKunjungan,
            'tindak_lanjut'      => $this->input->post('tindak_lanjut', true),
            'status_kontrol'     => $this->input->post('status_kontrol', true),
            'link_dokumen'       => $linkDokumenVal,
        ], sessPenggunaId(), $idKontrol);

        if (function_exists('addlog')) {
            addlog('Surat Kontrol Kemenkes', ($idKontrol > 0 ? 'Update' : 'Tambah') . ' surat kontrol untuk ' . $tracking->kode_tracking);
        }
        ajaxReturnDie('success', 'Data Surat Kontrol Kemenkes berhasil disimpan.', 'reload');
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

    public function send_surat_kontrol_wa()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idTracking = (int) decrypt($this->input->post('id_tracking', true));
        $idKontrol  = (int) $this->input->post('id_kontrol', true);
        $tracking   = $idTracking > 0 ? $this->md_tp->getTrackingById($idTracking) : null;
        $sk         = ($idTracking > 0 && $idKontrol > 0) ? $this->md_tp->getSuratKontrolById($idKontrol, $idTracking) : null;

        if (!$tracking || !$sk) {
            ajaxReturnDie('error', 'Data Surat Kontrol Kemenkes tidak ditemukan.');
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
            'pesan_ringkas' => '[Surat Kontrol] ' . ($sk->no_surat_kontrol ?: $sk->tgl_kunjungan) . ' — ' . ($sk->nama_produk ?: $tracking->nama_produk),
            'created_by'    => (int) sessPenggunaId(),
        ]);

        if (function_exists('addlog')) {
            addlog('Surat Kontrol WA', 'Kirim notif WA Surat Kontrol #' . $idKontrol . ' (' . $tracking->kode_tracking . ') ke grup ' . self::WA_GROUP_IZIN);
        }

        ajaxReturnDie('success', 'Notifikasi WhatsApp Surat Kontrol Kemenkes berhasil dikirim ke grup ' . self::WA_GROUP_IZIN . '.', 'reload');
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
            (int) $this->input->post('id', true)
        );
        ajaxReturnDie('success', 'Dokumen standar berhasil disimpan.', 'reload');
    }

    public function bulk_master_dokumen()
    {
        grantAccessFor('all');
        $this->_requireManage();

        $idJenis = (int) $this->input->post('id_jenis', true);
        $rawList = (string) $this->input->post('daftar_dokumen', true);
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
            $this->md_tp->saveMasterDokumen($idJenis, $clean, '', 1, 0, 0);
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
        $page_data['is_admin']        = isAdmin();

        $this->load->view('index', $page_data);
    }

    public function save_akl_config()
    {
        grantAccessFor('all');
        if (!isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Pengaturan pengingat AKL & AKD khusus Administrator.');
        }

        $extra = trim((string) $this->input->post('akl_extra_wa_numbers', true));
        $this->md_tp->setConfig('akl_extra_wa_numbers', $extra, sessPenggunaId());
        ajaxReturnDie('success', 'Konfigurasi penerima WA Regulatory berhasil disimpan.', 'reload');
    }

    /**
     * Trigger manual pengecekan & kirim pengingat AKL/AKD dari UI Monitoring (Khusus Admin).
     */
    public function trigger_reminder_akl()
    {
        grantAccessFor('all');
        if (!isAdmin()) {
            ajaxReturnDie('error', 'Akses ditolak: Trigger manual pengingat khusus Administrator.');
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
