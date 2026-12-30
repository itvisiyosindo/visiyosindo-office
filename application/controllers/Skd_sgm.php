<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Surat Keputusan Direksi SGM: Helpdesk > Surat Menyurat > Surat Lainnya */
class Skd_sgm extends CI_Controller
{
    const NAMA_SURAT = 'Surat Keputusan Direksi SGM';

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        grantAccessFor('all');
        $this->load->model('md_skd_sgm');
    }

    private function _render($page, array $data)
    {
        $this->load->view('index', $data + [
            'switch'     => 'helpdesk',
            'page_name'  => 'skd_sgm/' . $page,
            'page_title' => self::NAMA_SURAT,
        ]);
    }

    private function _requirePost()
    {
        if ($this->input->method() !== 'post') {
            $this->output->set_status_header(405);
            ajaxReturnDie('error', 'Metode request tidak valid.');
        }
    }

    private function _findOrDie($id)
    {
        $surat = $this->md_skd_sgm->getById($id);
        if (!$surat) {
            ajaxReturnDie('error', 'Data ' . self::NAMA_SURAT . ' tidak ditemukan.');
        }
        return $surat;
    }

    private function _canDecide($surat)
    {
        return Md_skd_sgm::canDecide($surat, sessPenggunaId(), isAdmin(), isBobAriyos());
    }

    /** Daftar persetujuan */
    public function index()
    {
        $this->_list('Daftar Persetujuan', 0);
    }

    /** Daftar pengajuan milik pengguna yang login */
    public function pengajuan()
    {
        $this->_list('Daftar Pengajuan Anda', (int) sessPenggunaId());
    }

    private function _list($desc, $createdBy)
    {
        $tahun = (int) $this->input->get('tahun');
        $this->_render('v_list_skd_sgm', [
            'page_desc' => $desc,
            'milik_sendiri' => $createdBy > 0,
            'tahun'     => $tahun,
            'rows'      => $this->md_skd_sgm->getList($tahun, $createdBy),
        ]);
    }

    public function create()
    {
        $this->_render('v_form_skd_sgm', [
            'page_desc' => 'Pengajuan ' . self::NAMA_SURAT,
            'list_penandatangan' => $this->db->select('pengguna_id, nama, jabatan')
                ->where('is_active', 1)
                ->order_by('nama', 'ASC')
                ->get('pengguna')->result(),
        ]);
    }

    public function store()
    {
        $this->_requirePost();
        $post = function ($key) {
            $val = $this->input->post($key, TRUE);
            return is_string($val) ? trim($val) : '';
        };

        $links = Md_skd_sgm::parseLinks($this->input->post('link_lampiran', TRUE));
        $data = [
            'kategori'         => $post('kategori') ?: 'Umum',
            'perihal'          => mb_substr($post('perihal'), 0, 255),
            'isi1'             => $post('isi1'),
            'isi2'             => $post('isi2'),
            'link_lampiran'    => $links ? json_encode($links) : NULL,
            'kota'             => $post('kota') ?: 'Yogyakarta',
            'tembusan'         => $post('tembusan') ?: NULL,
            'tgl_surat'        => date_db_format($post('tgl_surat')),
            'id_penandatangan' => (int) $post('id_penandatangan') ?: Md_skd_sgm::DIREKTUR_USER_ID,
            'created_by'       => (int) sessPenggunaId(),
        ];
        if ($data['perihal'] === '' || trim(strip_tags($data['isi2'])) === '' || empty($data['tgl_surat'])) {
            ajaxReturnDie('error', 'Perihal, isi keputusan, dan tanggal wajib diisi.');
        }

        $id = $this->md_skd_sgm->insert($data);
        if (!$id) {
            ajaxReturnDie('error', 'Gagal menyimpan surat. Silakan coba lagi.');
        }
        $surat = $this->md_skd_sgm->getById($id);
        $this->_notifPenandatangan($surat, 'Pengajuan');
        addLog('Pengajuan ' . self::NAMA_SURAT, self::NAMA_SURAT . ' ' . $surat->kode);
        ajaxReturnDie('success', 'Surat berhasil diajukan.', base_url('skd_sgm/detail/' . $id));
    }

    public function detail($id = 0)
    {
        $surat = $this->md_skd_sgm->getById($id);
        if (!$surat) {
            redirect(base_url('skd_sgm'));
        }
        $this->_render('v_detail_skd_sgm', [
            'page_desc'  => 'Detail ' . self::NAMA_SURAT,
            'surat'      => $surat,
            'can_decide' => $this->_canDecide($surat),
        ]);
    }

    public function cetak($id = 0)
    {
        $surat = $this->md_skd_sgm->getById($id);
        if (!$surat) {
            redirect(base_url('skd_sgm'));
        }
        $this->load->view('pages/skd_sgm/v_print_skd_sgm', ['surat' => $surat]);
    }

    public function setujui($id = 0)
    {
        $this->_putuskan($id, Md_skd_sgm::STATUS_DISETUJUI, 'DISETUJUI');
    }

    public function tolak($id = 0)
    {
        $this->_putuskan($id, Md_skd_sgm::STATUS_DITOLAK, 'DITOLAK');
    }

    private function _putuskan($id, $status, $label)
    {
        $this->_requirePost();
        $surat = $this->_findOrDie($id);
        if (!$this->_canDecide($surat)) {
            ajaxReturnDie('error', 'Surat sudah diproses atau Anda bukan penandatangan surat ini.');
        }
        if (!$this->md_skd_sgm->setStatus($surat->id, $status, sessPenggunaId())) {
            ajaxReturnDie('error', 'Surat sudah diproses sebelumnya.');
        }
        $this->md_notifikasi->pushInboxNotif(
            (int) $surat->created_by,
            self::NAMA_SURAT . ' ' . $surat->kode . ' telah ' . $label,
            'skd_sgm/detail/' . $surat->id,
            sessPenggunaId(),
            $surat->id,
            15
        );
        addLog('Update ' . self::NAMA_SURAT, self::NAMA_SURAT . ' ' . $surat->kode . ' ' . $label);
        ajaxReturnDie('success', 'Surat berhasil ' . strtolower($label) . '.', TRUE);
    }

    public function kirim_notif($id = 0)
    {
        $this->_requirePost();
        $surat = $this->_findOrDie($id);
        if ((int) $surat->status !== Md_skd_sgm::STATUS_BARU) {
            ajaxReturnDie('error', 'Surat sudah diproses.');
        }
        $this->_notifPenandatangan($surat, 'Reminder: Pengajuan');
        addLog('Resend Notif ' . self::NAMA_SURAT, 'Kirim ulang notifikasi ' . self::NAMA_SURAT . ' ' . $surat->kode);
        ajaxReturnDie('success', 'Notifikasi dikirim ulang ke penandatangan.');
    }

    public function hapus($id = 0)
    {
        $this->_requirePost();
        $surat = $this->_findOrDie($id);
        if (!Md_skd_sgm::canDelete($surat, sessPenggunaId(), isAdmin())) {
            ajaxReturnDie('error', 'Hanya pengaju (sebelum surat diproses) atau admin yang dapat menghapus.');
        }
        $this->md_skd_sgm->softDelete($surat->id);
        addLog('Menghapus Surat', 'Menghapus ' . self::NAMA_SURAT . ' ' . $surat->kode);
        ajaxReturnDie('success', 'Surat berhasil dihapus.', TRUE);
    }

    private function _notifPenandatangan($surat, $awalan)
    {
        $link = 'skd_sgm/detail/' . $surat->id;
        $this->md_notifikasi->pushInboxNotif(
            (int) $surat->id_penandatangan,
            $awalan . ' ' . self::NAMA_SURAT . ' ' . $surat->kode . ' - ' . $surat->perihal,
            $link,
            sessPenggunaId(),
            $surat->id,
            15
        );
        $penerima = $this->md_pengguna->getById((int) $surat->id_penandatangan);
        if (empty($penerima[0]->no_hp)) {
            return;
        }
        waSuratAprovOnProg([
            'link'         => $link,
            'namaSurat'    => self::NAMA_SURAT,
            'noPenerima'   => $penerima[0]->no_hp,
            'kodeSurat'    => $surat->kode,
            'namaPengaju'  => $surat->nama_pengaju,
            'perihal'      => $surat->perihal,
            'namaPenerima' => $penerima[0]->nama,
            'ttd_sebelum1' => '',
            'ttd_sebelum2' => '',
            'ttd_sebelum3' => '',
            'ttd_sebelum4' => '',
        ]);
    }
}
