<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_notifikasi extends CI_Model {
    function countMasuk($pengguna_id) {
        $this->db->select('COUNT(*) as total');
        $this->db->from('notifikasipengguna');
        $this->db->where('id_pengguna',$pengguna_id);
        $this->db->where('status',0);
        $this->db->where('data_created >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', NULL, FALSE);
        return $this->db->get()->result()[0]->total;
    }
     function countMasukAdmin() {
        $this->db->select('COUNT(*) as total');
        $this->db->from('notifikasipengguna');
        $this->db->where('status',0);
        $this->db->where('data_created >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', NULL, FALSE);
        return $this->db->get()->result()[0]->total;
    }   
    function notifikasimasuk($pengguna_id, $limit = 25) {
        $this->db->order_by('notifikasipengguna.id', 'desc');
        $this->db->select('notifikasipengguna.*,d.nama as dari,k.nama as kepada');
        $this->db->from('notifikasipengguna');
        $this->db->where('notifikasipengguna.id_pengguna',$pengguna_id);
        $this->db->where('notifikasipengguna.status',0);
        $this->db->where('notifikasipengguna.data_created >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', NULL, FALSE);
        $this->db->join('pengguna d','d.pengguna_id=notifikasipengguna.idpenggunaakses','left');
        $this->db->join('pengguna k','k.pengguna_id=notifikasipengguna.id_pengguna');
        if ((int)$limit > 0) {
            $this->db->limit((int)$limit);
        }
        return $this->db->get()->result();
    }   
    function notifikasimasukadmin($limit = 25) {
        $this->db->order_by('notifikasipengguna.id', 'desc');
        $this->db->select('notifikasipengguna.*,d.nama as dari,k.nama as kepada');
        $this->db->from('notifikasipengguna');
        $this->db->where('notifikasipengguna.status',0);
        $this->db->where('notifikasipengguna.data_created >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)', NULL, FALSE);
        $this->db->join('pengguna d','d.pengguna_id=notifikasipengguna.idpenggunaakses','left');
        $this->db->join('pengguna k','k.pengguna_id=notifikasipengguna.id_pengguna');
        if ((int)$limit > 0) {
            $this->db->limit((int)$limit);
        }
        return $this->db->get()->result();
    }

    function ensureInboxSchema() {
        static $checked = false;
        if ($checked || !$this->db->table_exists('notifikasipengguna')) {
            return;
        }
        $checked = true;
        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;
        foreach ($this->db->field_data('notifikasipengguna') as $f) {
            if ($f->name === 'keterangan' && (int)$f->max_length < 255) {
                @$this->db->query("ALTER TABLE notifikasipengguna MODIFY COLUMN keterangan VARCHAR(255) NOT NULL");
                break;
            }
        }
        $this->db->db_debug = $origDebug;
    }

    /**
     * Tambah notifikasi inbox Office (notifikasipengguna) dengan dedup 60 detik & sanitasi latin1.
     */
    function pushInboxNotif($recipientId, $keterangan, $link = 'dashboard', $senderId = null, $idsurat = 0, $jenis = 0) {
        $recipientId = (int)$recipientId;
        if ($recipientId <= 0 || !$this->db->table_exists('notifikasipengguna')) {
            return false;
        }
        if (!function_exists('encryptvym')) {
            $this->load->helper('encrypt_helper');
        }
        $this->ensureInboxSchema();

        // Sanitasi agar aman disimpan di kolom latin1 (hapus emoji 4-byte)
        $ket = preg_replace('/[^\x20-\x7E\xA0-\xFF]/u', '', (string)$keterangan);
        $ket = trim(preg_replace('/\s+/', ' ', (string)$ket));
        if ($ket === '') {
            return false;
        }
        if (strlen($ket) > 245) {
            $ket = rtrim(substr($ket, 0, 242)) . '...';
        }

        // Normalisasi link internal menjadi path relatif
        $normLink = trim((string)$link);
        $normLink = preg_replace('#^https?://(?:office\.visiyosindo\.id|localhost(?::\d+)?|127\.0\.0\.1(?::\d+)?)/#i', '', $normLink);
        if (function_exists('base_url')) {
            $base = rtrim((string)base_url(), '/') . '/';
            if ($base !== '/' && stripos($normLink, $base) === 0) {
                $normLink = substr($normLink, strlen($base));
            }
        }
        $normLink = ltrim($normLink, '/');
        if ($normLink === '') {
            $normLink = 'dashboard';
        }

        $origDebug = $this->db->db_debug;
        $this->db->db_debug = FALSE;

        // Deduplikasi 60 detik agar modul lama yang sudah insert tidak kirim 2x saat sendWa() dipanggil
        $recent = $this->db->select('id, keterangan, link')
            ->from('notifikasipengguna')
            ->where('id_pengguna', $recipientId)
            ->where('status', 0)
            ->where('data_created >= DATE_SUB(NOW(), INTERVAL 60 SECOND)', null, false)
            ->order_by('id', 'DESC')
            ->limit(10)
            ->get()
            ->result();

        $kodeMatch = null;
        if (preg_match('#\b\d+/[A-Z0-9-]+/[A-Z0-9/-]+/\d{4}\b#i', $ket, $km)) {
            $kodeMatch = strtoupper($km[0]);
        }
        $normLinkCmp = trim(strtolower($normLink), '/');
        $ketPrefix = strtolower(substr($ket, 0, 45));

        foreach ($recent as $r) {
            $exLink = !empty($r->link) ? trim(strtolower(ltrim((string)decryptvym($r->link), '/')), '/') : '';
            if ($normLinkCmp !== 'dashboard' && $exLink !== '' && $exLink === $normLinkCmp) {
                $this->db->db_debug = $origDebug;
                return false;
            }
            $exKet = (string)($r->keterangan ?? '');
            if ($ketPrefix !== '' && strtolower(substr($exKet, 0, 45)) === $ketPrefix) {
                $this->db->db_debug = $origDebug;
                return false;
            }
            if ($kodeMatch !== null && stripos($exKet, $kodeMatch) !== false) {
                $this->db->db_debug = $origDebug;
                return false;
            }
        }

        $user = $this->db->select('pengguna_id, no_hp, email')
            ->where('pengguna_id', $recipientId)
            ->limit(1)
            ->get('pengguna')
            ->row();
        if (!$user) {
            $this->db->db_debug = $origDebug;
            return false;
        }

        if ($senderId === null && function_exists('sessPenggunaId')) {
            $senderId = (int)sessPenggunaId();
        }
        $senderId = (int)$senderId > 0 ? (int)$senderId : 1;

        $row = [
            'jenis'           => (int)$jenis,
            'idsurat'         => (int)$idsurat,
            'idpenggunaakses' => $senderId,
            'id_pengguna'     => $recipientId,
            'keterangan'      => $ket,
            'link'            => encryptvym($normLink),
            'status'          => 0,
            'nohp'            => (string)($user->no_hp ?? ''),
            'email'           => (string)($user->email ?? ''),
            'data_created'    => date('Y-m-d H:i:s'),
            'perusahaan'      => 0
        ];

        $ok = @$this->db->insert('notifikasipengguna', $row);
        $insId = $ok ? (int)$this->db->insert_id() : false;
        $this->db->db_debug = $origDebug;
        return $insId;
    }

    function markPenggunaNotifRead($notifId, $penggunaId, $isSuperAdmin = false) {
        $notifId = (int)$notifId;
        $penggunaId = (int)$penggunaId;
        if ($notifId <= 0 || $penggunaId <= 0) {
            return false;
        }
        $this->db->where('id', $notifId);
        if (!$isSuperAdmin) {
            $this->db->where('id_pengguna', $penggunaId);
        }
        return $this->db->update('notifikasipengguna', ['status' => 1]);
    }

    function markAllPenggunaNotifRead($penggunaId, $isSuperAdmin = false) {
        $penggunaId = (int)$penggunaId;
        if ($penggunaId <= 0) {
            return false;
        }
        $this->db->where('status', 0);
        if (!$isSuperAdmin) {
            $this->db->where('id_pengguna', $penggunaId);
        }
        return $this->db->update('notifikasipengguna', ['status' => 1]);
    }   

    function getInboxDatatable($penggunaId, $isSuperAdmin = false) {
        $penggunaId = (int)$penggunaId;
        $draw   = (int)$this->input->post('draw');
        $start  = max(0, (int)$this->input->post('start'));
        $length = (int)$this->input->post('length');
        if ($length <= 0 || $length > 100) {
            $length = 25;
        }
        $searchArr = $this->input->post('search');
        $search = is_array($searchArr) && isset($searchArr['value']) ? trim((string)$searchArr['value']) : '';

        $orderable = [
            0 => 'n.id',
            1 => 'n.keterangan',
            2 => 'd.nama',
            3 => 'k.nama',
            4 => 'n.data_created',
            5 => 'n.data_created',
            6 => 'n.status',
        ];
        $orderArr = $this->input->post('order');
        $orderCol = 'n.id';
        $orderDir = 'DESC';
        if (is_array($orderArr) && !empty($orderArr[0])) {
            $colIdx = isset($orderArr[0]['column']) ? (int)$orderArr[0]['column'] : 0;
            if (isset($orderable[$colIdx])) {
                $orderCol = $orderable[$colIdx];
            }
            $dir = strtolower((string)($orderArr[0]['dir'] ?? 'desc'));
            $orderDir = ($dir === 'asc') ? 'ASC' : 'DESC';
        }

        $this->db->from('notifikasipengguna n');
        if (!$isSuperAdmin) {
            $this->db->where('n.id_pengguna', $penggunaId);
        }
        $recordsTotal = (int)$this->db->count_all_results();

        $applyBase = function () use ($penggunaId, $isSuperAdmin, $search) {
            $this->db->from('notifikasipengguna n');
            $this->db->join('pengguna d', 'd.pengguna_id = n.idpenggunaakses', 'left');
            $this->db->join('pengguna k', 'k.pengguna_id = n.id_pengguna', 'left');
            if (!$isSuperAdmin) {
                $this->db->where('n.id_pengguna', $penggunaId);
            }
            if ($search !== '') {
                $this->db->group_start();
                $this->db->like('n.keterangan', $search);
                $this->db->or_like('d.nama', $search);
                $this->db->or_like('k.nama', $search);
                $this->db->or_like('n.data_created', $search);
                $this->db->group_end();
            }
        };

        if ($search === '') {
            $recordsFiltered = $recordsTotal;
        } else {
            $applyBase();
            $recordsFiltered = (int)$this->db->count_all_results();
        }

        $this->db->select('n.id, n.keterangan, n.link, n.status, n.data_created, d.nama as dari, k.nama as kepada');
        $applyBase();
        $this->db->order_by($orderCol, $orderDir);
        $this->db->limit($length, $start);
        $rows = $this->db->get()->result();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data'            => $rows,
        ];
    }
    



   function getNotifikasiPenggunaById($pengguna_id) {
        $this->db->order_by('notifikasipengguna.id', 'asc');
        $where = array('notifikasipengguna.id_pengguna' => $pengguna_id);    
        return $this->db
             ->select('
				notifikasipengguna.id,
                notifikasipengguna.jenis as idjenis,
                masterjenisnotifikasi.keterangan as jenis,
                notifikasipengguna.idpenggunaakses,
				notifikasipengguna.id_pengguna,
				notifikasipengguna.keterangan,
				notifikasipengguna.link,
				notifikasipengguna.status,
				notifikasipengguna.nohp,
				notifikasipengguna.email,
                notifikasipengguna.data_created
            ')
            ->join('masterjenisnotifikasi','masterjenisnotifikasi.id = notifikasipengguna.jenis','left')
            ->get_where('notifikasipengguna', $where);    
    }

    function getNotifikasiById($id) {
        return $this->db->get_where('notifikasi', array('notifikasi_id' => $id))->result();
    }
    function getNotifikasiByData($dt){
        return $this->db->get_where('notifikasi',$dt)->result();
    }

    function updateNotifikasi($id, $data) {
        $this->db->where('notifikasi_id', $id);
        $this->db->update('notifikasi', $data);
    }   

    function updateNotifikasiByPenggunaId($id, $data) {
        $this->db->where('pengguna_id', $id);
        $this->db->update('notifikasi', $data);
    }  
    function updateNotifikasiByAnggotaId($id, $data) {
        $this->db->where('anggota_id', $id);
        $this->db->update('notifikasi', $data);
    }  
    function getTop10NotifikasiBelumBaca() {
        $this->db->select('*');
        $this->db->from('notifikasi');
        if($this->session->userdata('login_type')=='Anggota')
            $this->db->where('anggota_id',sessAnggotaId());
        else 
            $this->db->where('pengguna_id',sessPenggunaId());
        $this->db->limit(10);
        $this->db->where('baca',NULL);
        $this->db->order_by('notifikasi_id','desc');
        return $this->db->get()->result();
    }

    function countNotifikasiBelumBaca() {
        $this->db->select('COUNT(*) as total');
        $this->db->from('notifikasi');
        if($this->session->userdata('login_type')=='Anggota')
            $this->db->where('anggota_id',sessAnggotaId());
        else 
            $this->db->where('pengguna_id',sessPenggunaId());

        $this->db->where('baca',NULL);
        return $this->db->get()->result();
    }   

    function addNotifikasi($data){
        $this->db->insert('notifikasi', $data);
    }

    function getAllNotifikasi(){
        $q = '';
        if(isAnggota())
            $this->datatables->where('ntf.anggota_id',sessAnggotaId());
        else
            $this->datatables->where('ntf.pengguna_id',sessPenggunaId());

        return $this->datatables
        ->select('  
            ntf.notifikasi_id,
            (
                CASE 
                    WHEN ntf.pengguna_id is not null THEN pg.nama 
                    WHEN ntf.anggota_id is not null THEN a.nama
                    ELSE NULL
                END
            ) as nama,
            ntf.judul,
            ntf.keterangan,
            ntf.tgl,
            ntf.baca,
            ntf.link,   
            ntf.status

        ')
        ->from('notifikasi ntf')
        ->join('pengguna pg','pg.pengguna_id = ntf.pengguna_id','left')
        ->join('anggota a','a.anggota_id = ntf.anggota_id','left')
        ->generate();        
    }
}