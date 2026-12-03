<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_visilab_personil extends CI_Model
{
    protected $table = 'visilab_personil_uji';

    public function tableReady()
    {
        return $this->db->table_exists($this->table);
    }

    public function getAll()
    {
        if (!$this->tableReady()) {
            return [];
        }

        return $this->db
            ->select('vp.*, p.nama, p.no_pegawai, p.jabatan')
            ->from($this->table . ' vp')
            ->join('pengguna p', 'p.pengguna_id = vp.pengguna_id', 'inner')
            ->order_by('vp.is_active', 'DESC')
            ->order_by('p.nama', 'ASC')
            ->get()
            ->result();
    }

    public function getById($id)
    {
        if (!$this->tableReady()) {
            return null;
        }
        return $this->db->get_where($this->table, ['id' => (int) $id])->row();
    }

    /**
     * Ambil daftar personil aktif untuk dropdown Teknisi/Penguji.
     * Jika tabel master belum dibuat di DB, sementara filter Anggi & Rizki agar tidak tampil seluruh karyawan.
     */
    public function getActiveByRole($role = null)
    {
        if ($this->tableReady()) {
            $this->db->select('p.pengguna_id, p.nama, p.no_pegawai, vp.is_teknisi, vp.is_penguji');
            $this->db->from($this->table . ' vp');
            $this->db->join('pengguna p', 'p.pengguna_id = vp.pengguna_id', 'inner');
            $this->db->where('vp.is_active', 1);
            $this->db->where('p.is_active', 1);
            if ($role === 'teknisi') {
                $this->db->where('vp.is_teknisi', 1);
            } elseif ($role === 'penguji') {
                $this->db->where('vp.is_penguji', 1);
            }
            $this->db->order_by('p.nama', 'ASC');
            return $this->db->get()->result();
        }

        $this->db->select('pengguna_id, nama, no_pegawai');
        $this->db->where('is_active', 1);
        $this->db->group_start()
            ->like('nama', 'Anggi')
            ->or_like('nama', 'Rizki')
            ->group_end();
        $this->db->order_by('nama', 'ASC');
        return $this->db->get('pengguna')->result();
    }

    public function save($id, $data)
    {
        $now = date('Y-m-d H:i:s');
        if ($id) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $id);
            return $this->db->update($this->table, $data);
        }

        // Jika pengguna_id sudah pernah ada, perbarui barisnya daripada duplikat
        $existing = $this->db->get_where($this->table, ['pengguna_id' => (int) $data['pengguna_id']])->row();
        if ($existing) {
            $data['updated_at'] = $now;
            $this->db->where('id', (int) $existing->id);
            return $this->db->update($this->table, $data);
        }

        $data['created_at'] = $now;
        return $this->db->insert($this->table, $data);
    }

    public function delete($id)
    {
        return $this->db->delete($this->table, ['id' => (int) $id]);
    }

    /**
     * Kirim notifikasi WhatsApp & Inbox Office ke Teknisi / Penguji yang baru ditugaskan atau diganti.
     * Jika Teknisi dan Penguji adalah orang yang sama, digabung menjadi 1 pesan agar tidak spam.
     */
    public function notifyAssignedPetugas($teknisiId, $pengujiId, $info = [], $oldTeknisiId = null, $oldPengujiId = null)
    {
        $newTek = (int) $teknisiId;
        $newPgj = (int) $pengujiId;
        $oldTek = (int) $oldTeknisiId;
        $oldPgj = (int) $oldPengujiId;

        $targets = [];
        if ($newTek > 0 && $newTek !== $oldTek) {
            $targets[$newTek][] = 'Teknisi';
        }
        if ($newPgj > 0 && $newPgj !== $oldPgj) {
            $targets[$newPgj][] = 'Penguji';
        }
        if (empty($targets)) {
            return 0;
        }

        $this->load->helper('whatsapp_helper');
        if (!function_exists('sendWa') || !function_exists('hostWa')) {
            return 0;
        }

        $jenis     = trim((string)($info['jenis'] ?? 'UKES / UPAR'));
        $kode      = trim((string)($info['kode'] ?? ''));
        $pelanggan = trim((string)($info['pelanggan'] ?? ''));
        $alat      = trim((string)($info['alat'] ?? ''));
        $lokasi    = trim((string)($info['lokasi'] ?? ''));
        $jadwal    = trim((string)($info['jadwal'] ?? ''));
        $jam       = trim((string)($info['jam'] ?? ''));
        $link      = trim((string)($info['link'] ?? base_url('visilab_jadwal')));
        $pengatur  = trim((string)($info['pengatur'] ?? (function_exists('sessNama') ? sessNama() : '')));

        $sent = 0;
        foreach ($targets as $uid => $roles) {
            $user = $this->db->select('pengguna_id, nama, no_hp')
                ->where('pengguna_id', (int) $uid)
                ->get('pengguna')
                ->row();
            if (!$user || empty(trim((string) $user->no_hp))) {
                continue;
            }

            $peran = implode(' & ', $roles);
            $lines = [
                '*Notifikasi Penugasan ' . $peran . ' ' . $jenis . '*',
                '',
                'Dear _' . $user->nama . '_,',
                '',
                'Anda ditugaskan sebagai *' . $peran . '* untuk kegiatan *' . $jenis . '*:',
            ];
            if ($kode !== '')      $lines[] = 'Kode : ' . $kode;
            if ($pelanggan !== '') $lines[] = 'Pelanggan : ' . $pelanggan;
            if ($alat !== '')      $lines[] = 'Alat : ' . $alat;
            if ($lokasi !== '')    $lines[] = 'Lokasi : ' . $lokasi;
            if ($jadwal !== '')    $lines[] = 'Jadwal : ' . $jadwal . ($jam !== '' ? ' (' . $jam . ')' : '');
            if ($pengatur !== '')  $lines[] = 'Diatur oleh : ' . $pengatur;
            $lines[] = '';
            $lines[] = 'Detail: ' . $link;
            $lines[] = '';
            $lines[] = 'Terima Kasih.';

            $dataWa = [
                'devId'       => hostWa('2'),
                'penerima'    => $user->no_hp,
                'idPenerima'  => (int) $user->pengguna_id,
                'inbox_title' => 'Penugasan ' . $peran . ' ' . $jenis,
                'inbox_link'  => $link,
                'pesan'       => rawurlencode(implode("\n", $lines)),
            ];

            try {
                sendWa($dataWa);
                $sent++;
            } catch (\Throwable $e) {
                log_message('error', 'Gagal kirim notif WA penugasan Visilab ke user ' . $uid . ': ' . $e->getMessage());
            }
        }

        return $sent;
    }
}
