<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sertifikat_training extends CI_Controller
{
    // Default PIC: Athala Aqsa Yeni (Content Creator)
    const DEFAULT_PIC_ID = 92;

    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_sertifikat_training');
        $this->load->model('md_pengguna');
        $this->load->helper('whatsapp_helper');
    }

    function id_navbar()
    {
        return 'helpdesk';
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch']         = $this->id_navbar();
        $page_data['page_name']      = 'sertifikat_training/v_sertifikat_training';
        $page_data['page_title']     = 'Pengajuan Sertifikat Training';
        $page_data['page_desc']      = 'Pengajuan & Link Sertifikat Training User (Customer)';
        $page_data['default_pic_id'] = self::DEFAULT_PIC_ID;
        $page_data['pengguna']       = $this->db
            ->select('pengguna_id, nama, jabatan')
            ->from('pengguna')
            ->where('status', 1)
            ->where('is_active', 1)
            ->where('level !=', 'all')
            ->order_by('nama', 'ASC')
            ->get()
            ->result();
        $page_data['pelanggan']      = $this->db
            ->select('identitas_pelanggan')
            ->from('pelanggan')
            ->where('status', 1)
            ->where('identitas_pelanggan !=', '')
            ->order_by('identitas_pelanggan', 'ASC')
            ->get()
            ->result();

        $this->load->view('index', $page_data);
    }

    public function list_data()
    {
        grantAccessFor('all');

        $statusFilter = $this->input->post('filter_status', TRUE);
        $scopeFilter  = $this->input->post('filter_scope', TRUE);
        $me           = (int)sessPenggunaId();

        $filters = [];
        if ($statusFilter === '0' || $statusFilter === '1') {
            $filters['status'] = (int)$statusFilter;
        }
        if ($scopeFilter === 'pic') {
            $filters['id_pic'] = $me;
        } elseif ($scopeFilter === 'mine') {
            $filters['id_pengaju'] = $me;
        }

        $rows = $this->md_sertifikat_training->getAll($filters);

        // Kumpulkan semua CC ID agar cukup 1 query
        $allCcIds = [];
        foreach ($rows as $r) {
            foreach ($this->_parseIds($r->cc_ids) as $cid) {
                $allCcIds[] = $cid;
            }
        }
        $ccMap = [];
        foreach ($this->md_sertifikat_training->getUsersByIds($allCcIds) as $u) {
            $ccMap[(int)$u->pengguna_id] = $u->nama;
        }

        $data = [];
        $no   = 1;
        foreach ($rows as $r) {
            $pesertaList = $this->_parsePeserta($r->daftar_peserta);
            $jumlah      = count($pesertaList);
            $preview     = implode(', ', array_slice($pesertaList, 0, 2));
            if ($jumlah > 2) {
                $preview .= ' +' . ($jumlah - 2) . ' lainnya';
            }

            $ccNames = [];
            foreach ($this->_parseIds($r->cc_ids) as $cid) {
                if (isset($ccMap[$cid])) {
                    $ccNames[] = $ccMap[$cid];
                }
            }

            $produkPelanggan = '<strong>' . html_escape($r->nama_produk) . '</strong><br>'
                . '<small class="text-muted"><i class="fas fa-hospital-alt mr-1"></i>' . html_escape($r->nama_pelanggan) . '</small>';
            if (!empty($r->tanggal_training)) {
                $produkPelanggan .= '<br><small class="text-muted"><i class="far fa-calendar-alt mr-1"></i>' . date('d-m-Y', strtotime($r->tanggal_training)) . '</small>';
            }

            $pesertaCol = '<span class="badge badge-info">' . $jumlah . ' peserta</span><br>'
                . '<small class="text-muted">' . html_escape($preview) . '</small>';

            $picCol = html_escape($r->nama_pic ?: '-');
            if (!empty($ccNames)) {
                $picCol .= '<br><small class="text-muted">CC: ' . html_escape(implode(', ', $ccNames)) . '</small>';
            }

            if ((int)$r->status === 1) {
                $statusBadge = '<span class="badge badge-success">Selesai</span>';
                if (!empty($r->completed_at)) {
                    $statusBadge .= '<br><small class="text-muted">' . date('d-m-Y H:i', strtotime($r->completed_at)) . '</small>';
                }
            } else {
                $statusBadge = '<span class="badge badge-warning">Menunggu</span>';
            }

            $linkCol = '-';
            if (!empty($r->link_drive)) {
                $safeUrl = html_escape($r->link_drive);
                $linkCol = '<a href="' . $safeUrl . '" target="_blank" rel="noopener noreferrer" class="btn btn-xs btn-outline-success">'
                    . '<i class="fab fa-google-drive mr-1"></i>Buka Drive</a>';
            }

            $canSubmitLink = ((int)$r->id_pic === $me || isAdmin() || isGa() || isCRO());
            $canDelete     = (((int)$r->id_pengaju === $me && (int)$r->status === 0) || isAdmin() || isGa());

            $aksi = '<button type="button" class="btn btn-xs btn-primary btn-detail mr-1 mb-1" data-id="' . (int)$r->id . '" title="Detail">'
                . '<i class="fas fa-eye"></i></button>';

            if ($canSubmitLink) {
                $btnLabel = ((int)$r->status === 1) ? 'Ubah Link' : 'Input Link';
                $btnClass = ((int)$r->status === 1) ? 'btn-info' : 'btn-success';
                $aksi .= '<button type="button" class="btn btn-xs ' . $btnClass . ' btn-submit-link mr-1 mb-1" data-id="' . (int)$r->id . '" title="' . $btnLabel . '">'
                    . '<i class="fas fa-link mr-1"></i>' . $btnLabel . '</button>';
            }

            $aksi .= '<button type="button" class="btn btn-xs btn-warning btn-resend-notif mr-1 mb-1" data-id="' . (int)$r->id . '" title="Kirim Ulang Notif WA">'
                . '<i class="fab fa-whatsapp"></i></button>';

            if ($canDelete) {
                $aksi .= '<button type="button" class="btn btn-xs btn-danger btn-delete-item mb-1" data-id="' . (int)$r->id . '" title="Hapus">'
                    . '<i class="fas fa-trash"></i></button>';
            }

            $data[] = [
                $no++,
                '<strong>' . html_escape($r->kode_pengajuan) . '</strong><br><small class="text-muted">' . date('d-m-Y H:i', strtotime($r->created_at)) . '</small>',
                $produkPelanggan,
                $pesertaCol,
                html_escape($r->nama_pengaju ?: '-'),
                $picCol,
                $statusBadge,
                $linkCol,
                $aksi
            ];
        }

        header('Content-Type: application/json');
        echo json_encode(['data' => $data]);
        exit;
    }

    public function add()
    {
        grantAccessFor('all');

        $namaProduk      = trim((string)$this->input->post('nama_produk', TRUE));
        $namaPelanggan   = trim((string)$this->input->post('nama_pelanggan', TRUE));
        $tanggalTraining = trim((string)$this->input->post('tanggal_training', TRUE));
        $daftarPeserta   = trim((string)$this->input->post('daftar_peserta', TRUE));
        $catatan         = trim((string)$this->input->post('catatan', TRUE));
        $idPic           = (int)$this->input->post('id_pic', TRUE);
        $ccIdsRaw        = $this->input->post('cc_ids', TRUE);

        if ($namaProduk === '' || $namaPelanggan === '') {
            ajaxReturnDie('error', 'Nama produk/alat dan nama pelanggan/klinik wajib diisi.');
        }

        $pesertaList = $this->_parsePeserta($daftarPeserta);
        if (empty($pesertaList)) {
            ajaxReturnDie('error', 'Daftar nama peserta minimal 1 orang.');
        }

        if ($idPic <= 0) {
            $idPic = self::DEFAULT_PIC_ID;
        }
        $picUser = $this->md_sertifikat_training->getUsersByIds([$idPic]);
        if (empty($picUser)) {
            ajaxReturnDie('error', 'PIC pembuat sertifikat tidak valid.');
        }

        $ccIds = [];
        if (is_array($ccIdsRaw)) {
            $ccIds = array_values(array_unique(array_filter(array_map('intval', $ccIdsRaw))));
        }

        $tglDb = null;
        if ($tanggalTraining !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggalTraining)) {
            $tglDb = $tanggalTraining;
        }

        $kode = $this->md_sertifikat_training->generateKode();
        $insertData = [
            'kode_pengajuan'   => $kode,
            'nama_produk'      => $namaProduk,
            'nama_pelanggan'   => $namaPelanggan,
            'tanggal_training' => $tglDb,
            'daftar_peserta'   => implode("\n", $pesertaList),
            'catatan'          => $catatan !== '' ? $catatan : null,
            'id_pengaju'       => (int)sessPenggunaId(),
            'id_pic'           => $idPic,
            'cc_ids'           => !empty($ccIds) ? implode(',', $ccIds) : null,
            'status'           => 0,
            'status_data'      => 1,
            'created_at'       => date('Y-m-d H:i:s'),
        ];

        $newId = $this->md_sertifikat_training->insert($insertData);
        if (!$newId) {
            ajaxReturnDie('error', 'Gagal menyimpan pengajuan sertifikat.');
        }

        $this->_sendNotifPengajuanBaru($newId);
        addLog('Pengajuan Sertifikat Training', 'Mengajukan sertifikat ' . $kode . ' (' . $namaProduk . ' - ' . $namaPelanggan . ')');

        ajaxReturnDie('success', 'Pengajuan sertifikat ' . $kode . ' berhasil dibuat dan notifikasi WA telah dikirim.');
    }

    public function detail($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_sertifikat_training->getById((int)$id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pengajuan tidak ditemukan.');
        }

        $ccUsers = $this->md_sertifikat_training->getUsersByIds($this->_parseIds($row->cc_ids));
        $ccNames = array_map(function ($u) {
            return $u->nama;
        }, $ccUsers);

        header('Content-Type: application/json');
        echo json_encode([
            'status' => 'success',
            'data'   => [
                'id'                => (int)$row->id,
                'kode_pengajuan'    => $row->kode_pengajuan,
                'nama_produk'       => $row->nama_produk,
                'nama_pelanggan'    => $row->nama_pelanggan,
                'tanggal_training'  => !empty($row->tanggal_training) ? date('d-m-Y', strtotime($row->tanggal_training)) : '-',
                'peserta'           => $this->_parsePeserta($row->daftar_peserta),
                'daftar_peserta'    => $row->daftar_peserta,
                'catatan'           => $row->catatan ?: '-',
                'nama_pengaju'      => $row->nama_pengaju ?: '-',
                'nama_pic'          => $row->nama_pic ?: '-',
                'cc_names'          => $ccNames,
                'link_drive'        => $row->link_drive ?: '',
                'catatan_pic'       => $row->catatan_pic ?: '',
                'status_code'       => (int)$row->status,
                'nama_completed_by' => $row->nama_completed_by ?: '-',
                'completed_at'      => !empty($row->completed_at) ? date('d-m-Y H:i', strtotime($row->completed_at)) : '-',
                'created_at'        => date('d-m-Y H:i', strtotime($row->created_at)),
            ]
        ]);
        exit;
    }

    public function submit_link($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_sertifikat_training->getById((int)$id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pengajuan tidak ditemukan.');
        }

        $me = (int)sessPenggunaId();
        if ((int)$row->id_pic !== $me && !isAdmin() && !isGa() && !isCRO()) {
            ajaxReturnDie('error', 'Anda tidak memiliki akses untuk menginput link sertifikat ini.');
        }

        $linkDrive  = trim((string)$this->input->post('link_drive', TRUE));
        $catatanPic = trim((string)$this->input->post('catatan_pic', TRUE));

        if ($linkDrive === '' || !filter_var($linkDrive, FILTER_VALIDATE_URL) || !preg_match('#^https?://#i', $linkDrive)) {
            ajaxReturnDie('error', 'Link Google Drive tidak valid. Pastikan diawali https:// atau http://');
        }

        $this->md_sertifikat_training->update($row->id, [
            'link_drive'   => $linkDrive,
            'catatan_pic'  => $catatanPic !== '' ? $catatanPic : null,
            'status'       => 1,
            'completed_by' => $me,
            'completed_at' => date('Y-m-d H:i:s'),
        ]);

        $this->_sendNotifSelesai($row->id);
        addLog('Sertifikat Training Selesai', 'Input link sertifikat ' . $row->kode_pengajuan);

        ajaxReturnDie('success', 'Link sertifikat berhasil disimpan dan notifikasi WA telah dikirim ke pengaju.');
    }

    public function resend_wa($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_sertifikat_training->getById((int)$id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pengajuan tidak ditemukan.');
        }

        if ((int)$row->status === 1) {
            $this->_sendNotifSelesai($row->id);
            ajaxReturnDie('success', 'Notifikasi WA sertifikat selesai telah dikirim ulang ke pengaju & CC.');
        } else {
            $this->_sendNotifPengajuanBaru($row->id);
            ajaxReturnDie('success', 'Notifikasi WA pengajuan sertifikat telah dikirim ulang ke PIC & CC.');
        }
    }

    public function delete($id = 0)
    {
        grantAccessFor('all');

        $row = $this->md_sertifikat_training->getById((int)$id);
        if (!$row) {
            ajaxReturnDie('error', 'Data pengajuan tidak ditemukan.');
        }

        $me = (int)sessPenggunaId();
        $canDelete = (((int)$row->id_pengaju === $me && (int)$row->status === 0) || isAdmin() || isGa());
        if (!$canDelete) {
            ajaxReturnDie('error', 'Hanya pengaju (selama status Menunggu) atau Admin/GA yang dapat menghapus.');
        }

        $this->md_sertifikat_training->softDelete($row->id);
        addLog('Hapus Pengajuan Sertifikat Training', 'Menghapus pengajuan ' . $row->kode_pengajuan);

        ajaxReturnDie('success', 'Pengajuan sertifikat ' . $row->kode_pengajuan . ' berhasil dihapus.');
    }

    // --- Helpers ---

    private function _parsePeserta($text)
    {
        $lines = preg_split('/\r\n|\r|\n/', (string)$text);
        $result = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed !== '') {
                $result[] = $trimmed;
            }
        }
        return $result;
    }

    private function _parseIds($csv)
    {
        if (empty($csv)) return [];
        return array_values(array_unique(array_filter(array_map('intval', explode(',', (string)$csv)))));
    }

    private function _pickPhone($hp1, $hp2 = '')
    {
        $raw = trim((string)$hp1) !== '' ? $hp1 : $hp2;
        return preg_replace('/[^0-9]/', '', (string)$raw);
    }

    private function _formatDaftarPesertaWa($daftarPeserta)
    {
        $lines = $this->_parsePeserta($daftarPeserta);
        $out = [];
        foreach ($lines as $i => $nama) {
            $out[] = ($i + 1) . '. ' . $nama;
        }
        return implode("\n", $out);
    }

    private function _sendNotifPengajuanBaru($id)
    {
        $row = $this->md_sertifikat_training->getById($id);
        if (!$row) return;

        $pesertaText = $this->_formatDaftarPesertaWa($row->daftar_peserta);
        $tglText     = !empty($row->tanggal_training) ? date('d-m-Y', strtotime($row->tanggal_training)) : '-';
        $linkOffice  = 'https://office.visiyosindo.id/sertifikat_training';

        $ccUsers = $this->md_sertifikat_training->getUsersByIds($this->_parseIds($row->cc_ids));
        $ccNames = array_map(function ($u) { return $u->nama; }, $ccUsers);
        $ccLine  = !empty($ccNames) ? "\nCC : " . implode(', ', $ccNames) : '';
        $catLine = !empty($row->catatan) ? "\nCatatan : " . $row->catatan : '';

        // 1. Kirim ke PIC pembuat sertifikat
        $hpPic = $this->_pickPhone($row->hp_pic, $row->hp_pic_alt);
        if ($hpPic !== '') {
            $pesanPic = "*Pengajuan Sertifikat Training Baru*\n\n"
                . "Dear *" . $row->nama_pic . "*,\n\n"
                . "Mohon bantuannya untuk pembuatan sertifikat training user:\n"
                . "Kode : *" . $row->kode_pengajuan . "*\n"
                . "Produk/Alat : *" . $row->nama_produk . "*\n"
                . "Pelanggan/Klinik : *" . $row->nama_pelanggan . "*\n"
                . "Tgl Training : " . $tglText . "\n"
                . "Pengaju : " . $row->nama_pengaju . $ccLine . $catLine . "\n\n"
                . "*Daftar Nama Peserta:*\n" . $pesertaText . "\n\n"
                . "Setelah selesai, mohon input link Google Drive sertifikat melalui Office:\n" . $linkOffice;

            sendWa([
                'devId'       => hostWa('2'),
                'penerima'    => $hpPic,
                'idPenerima1' => $row->id_pic,
                'pesan'       => $pesanPic,
            ]);
        }

        // 2. Kirim CC (hindari duplikat ke PIC)
        foreach ($ccUsers as $cc) {
            if ((int)$cc->pengguna_id === (int)$row->id_pic) continue;
            $hpCc = $this->_pickPhone($cc->no_hp, $cc->nohp);
            if ($hpCc === '') continue;

            $pesanCc = "*[CC] Pengajuan Sertifikat Training*\n\n"
                . "Dear *" . $cc->nama . "*,\n\n"
                . "Anda di-CC pada pengajuan sertifikat training:\n"
                . "Kode : *" . $row->kode_pengajuan . "*\n"
                . "Produk/Alat : *" . $row->nama_produk . "*\n"
                . "Pelanggan/Klinik : *" . $row->nama_pelanggan . "*\n"
                . "Pengaju : " . $row->nama_pengaju . "\n"
                . "PIC Pembuat : " . $row->nama_pic . "\n\n"
                . "*Daftar Nama Peserta:*\n" . $pesertaText . "\n\n"
                . "Pantau status di Office:\n" . $linkOffice;

            sendWa([
                'devId'       => hostWa('2'),
                'penerima'    => $hpCc,
                'idPenerima1' => $cc->pengguna_id,
                'pesan'       => $pesanCc,
            ]);
        }
    }

    private function _sendNotifSelesai($id)
    {
        $row = $this->md_sertifikat_training->getById($id);
        if (!$row) return;

        $catPicLine = !empty($row->catatan_pic) ? "\nCatatan PIC : " . $row->catatan_pic : '';
        $linkOffice = 'https://office.visiyosindo.id/sertifikat_training';

        // 1. Kirim ke Pengaju
        $hpPengaju = $this->_pickPhone($row->hp_pengaju, $row->hp_pengaju_alt);
        if ($hpPengaju !== '') {
            $pesan = "*Sertifikat Training Selesai*\n\n"
                . "Dear *" . $row->nama_pengaju . "*,\n\n"
                . "Sertifikat training yang Anda ajukan sudah selesai dibuat:\n"
                . "Kode : *" . $row->kode_pengajuan . "*\n"
                . "Produk/Alat : *" . $row->nama_produk . "*\n"
                . "Pelanggan/Klinik : *" . $row->nama_pelanggan . "*\n"
                . "PIC : " . ($row->nama_completed_by ?: $row->nama_pic) . $catPicLine . "\n\n"
                . "*Link Google Drive Sertifikat:*\n" . $row->link_drive . "\n\n"
                . "Detail di Office:\n" . $linkOffice;

            sendWa([
                'devId'       => hostWa('2'),
                'penerima'    => $hpPengaju,
                'idPenerima1' => $row->id_pengaju,
                'pesan'       => $pesan,
            ]);
        }

        // 2. Kirim ke CC (hindari duplikat ke Pengaju)
        $ccUsers = $this->md_sertifikat_training->getUsersByIds($this->_parseIds($row->cc_ids));
        foreach ($ccUsers as $cc) {
            if ((int)$cc->pengguna_id === (int)$row->id_pengaju) continue;
            $hpCc = $this->_pickPhone($cc->no_hp, $cc->nohp);
            if ($hpCc === '') continue;

            $pesanCc = "*[CC] Sertifikat Training Selesai*\n\n"
                . "Dear *" . $cc->nama . "*,\n\n"
                . "Sertifikat training berikut sudah selesai dibuat:\n"
                . "Kode : *" . $row->kode_pengajuan . "*\n"
                . "Produk/Alat : *" . $row->nama_produk . "*\n"
                . "Pelanggan/Klinik : *" . $row->nama_pelanggan . "*\n"
                . "Pengaju : " . $row->nama_pengaju . $catPicLine . "\n\n"
                . "*Link Google Drive Sertifikat:*\n" . $row->link_drive . "\n\n"
                . "Detail di Office:\n" . $linkOffice;

            sendWa([
                'devId'       => hostWa('2'),
                'penerima'    => $hpCc,
                'idPenerima1' => $cc->pengguna_id,
                'pesan'       => $pesanCc,
            ]);
        }
    }
}
