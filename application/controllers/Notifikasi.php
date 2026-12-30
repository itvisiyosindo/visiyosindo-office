<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Notifikasi extends CI_Controller {
	function __construct() {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->helper('encrypt_helper');
    }

    public function index(){
        grantAccessFor('all');
        $page_data['switch']     = 'home';
        $page_data['page_name']  = 'notifikasi';
        $page_data['page_title'] = 'Notifikasi';
        $page_data['page_desc']  = 'Daftar semua notifikasi masuk';
        $this->load->view('index', $page_data);
    }

    public function pagination()
    {
        header('Content-Type: application/json; charset=utf-8');
        $uid = (int)sessPenggunaId();
        $draw = (int)$this->input->post('draw');
        if ($uid <= 0) {
            echo json_encode([
                'draw'            => $draw,
                'recordsTotal'    => 0,
                'recordsFiltered' => 0,
                'data'            => []
            ]);
            return;
        }

        $isSuperAdmin = ($uid === 1);
        $dt = $this->md_notifikasi->getInboxDatatable($uid, $isSuperAdmin);
        $start = max(0, (int)$this->input->post('start'));
        $rows = [];

        foreach ($dt['data'] as $r) {
            $rawLink = !empty($r->link) ? (string)decryptvym($r->link) : '';
            if ($rawLink === '') {
                $url = base_url('dashboard');
            } elseif (preg_match('#^https?://#i', $rawLink)) {
                $url = $rawLink;
            } else {
                $url = base_url(ltrim($rawLink, '/'));
            }

            $ketText = htmlspecialchars((string)($r->keterangan ?? '-'), ENT_QUOTES, 'UTF-8');
            $ketHtml = '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" class="notif-text-link text-dark font-weight-semibold" data-notif-id="' . (int)$r->id . '">' . $ketText . '</a>';

            $ts = !empty($r->data_created) ? strtotime($r->data_created) : false;
            $statusHtml = ((int)$r->status === 0)
                ? '<span class="badge badge-warning">Belum Dibaca</span>'
                : '<span class="badge badge-success">Sudah Dibaca</span>';

            $rows[] = [
                ++$start,
                $ketHtml,
                htmlspecialchars((string)($r->dari ?: 'Sistem Office'), ENT_QUOTES, 'UTF-8'),
                htmlspecialchars((string)($r->kepada ?: '-'), ENT_QUOTES, 'UTF-8'),
                $ts ? date('d-m-Y', $ts) : '-',
                $ts ? date('H:i', $ts) : '-',
                $statusHtml
            ];
        }

        $dt['data'] = $rows;
        $jsonFlags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $jsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        echo json_encode($dt, $jsonFlags);
    }

    public function search()
    {
        $id = decryptvym($this->input->get('id'));
         redirect($id);
    }

    /**
     * Endpoint polling ringan (JSON) untuk live inbox & popup toast kanan bawah layar
     */
    public function poll_masuk()
    {
        header('Content-Type: application/json; charset=utf-8');
        $uid = (int)sessPenggunaId();
        // Lepas lock session PHP lebih awal agar polling tidak memblokir request halaman lain
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }

        if ($uid <= 0) {
            echo json_encode(['ok' => false, 'total' => 0, 'items' => []]);
            return;
        }

        $isSuperAdmin = ($uid === 1);
        $total = $isSuperAdmin
            ? (int)$this->md_notifikasi->countMasukAdmin()
            : (int)$this->md_notifikasi->countMasuk($uid);
        $rows = $total > 0
            ? ($isSuperAdmin
                ? $this->md_notifikasi->notifikasimasukadmin(25)
                : $this->md_notifikasi->notifikasimasuk($uid, 25))
            : [];

        $items = [];
        foreach (array_slice((array)$rows, 0, 25) as $r) {
            $rawLink = !empty($r->link) ? (string)decryptvym($r->link) : '';
            if ($rawLink === '') {
                $url = base_url('dashboard');
            } elseif (preg_match('#^https?://#i', $rawLink)) {
                $url = $rawLink;
            } else {
                $url = base_url(ltrim($rawLink, '/'));
            }
            $ts = !empty($r->data_created) ? strtotime($r->data_created) : false;
            $items[] = [
                'id'           => (int)$r->id,
                'dari'         => (string)($r->dari ?? 'Sistem Office'),
                'kepada'       => (string)($r->kepada ?? ''),
                'keterangan'   => (string)($r->keterangan ?? ''),
                'url'          => $url,
                'data_created' => (string)($r->data_created ?? ''),
                'time_short'   => $ts ? date('H:i', $ts) : ''
            ];
        }

        $jsonFlags = JSON_UNESCAPED_UNICODE;
        if (defined('JSON_INVALID_UTF8_SUBSTITUTE')) {
            $jsonFlags |= JSON_INVALID_UTF8_SUBSTITUTE;
        }
        echo json_encode([
            'ok'             => true,
            'uid'            => $uid,
            'is_super_admin' => $isSuperAdmin,
            'total'          => $total,
            'items'          => $items
        ], $jsonFlags);
    }

    /**
     * Tandai 1 notifikasi inbox sebagai sudah dibaca (status = 1)
     */
    public function mark_read($id = null)
    {
        header('Content-Type: application/json; charset=utf-8');
        $uid = (int)sessPenggunaId();
        $notifId = (int)($id ?: $this->input->post('id'));
        if ($uid <= 0 || $notifId <= 0) {
            echo json_encode(['ok' => false]);
            return;
        }
        $ok = (bool)$this->md_notifikasi->markPenggunaNotifRead($notifId, $uid, ($uid === 1));
        echo json_encode(['ok' => $ok, 'id' => $notifId]);
    }

    /**
     * Tandai semua notifikasi inbox sebagai sudah dibaca (dipanggil oleh tombol "Baca Semua")
     */
    public function update($mode = 'all')
    {
        $uid = (int)sessPenggunaId();
        if ($uid > 0 && $mode === 'all') {
            $this->md_notifikasi->markAllPenggunaNotifRead($uid, ($uid === 1));
        }
        if ($this->input->is_ajax_request()) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => true]);
            return;
        }
        $base = base_url();
        $ref = isset($_SERVER['HTTP_REFERER']) ? (string)$_SERVER['HTTP_REFERER'] : '';
        if ($ref === '' || strpos($ref, $base) !== 0) {
            $ref = base_url('dashboard');
        }
        redirect($ref);
    }
    
    function load(){
        $totalnotif = totalnotifikasimasuk();
        if($totalnotif>0){
            $notif = '
                <div id="notif" class="notifications" data-closable>
                <span class="num">'. $totalnotif .'</span>
                <i class="icon fa fa-envelope"></i>
                <ul>
                    <li><button id="btn-notif" type="button" class="closenotifikasi btn btn-light btn-sm" style="position: absolute; right: 15px; top:0;" data-dismiss="modal"><b>Tutup</b></button></li>
            ';
                        $this->load->helper('encrypt_helper');
                        foreach (notifikasimasuk() as $row) {
                            $notif .= '
                                <li>
                                    <span class="icon"><i class="fa fa-envelope"></i></span>
                                    <span class="text">Dari &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: '.$row->dari.'</br>Kepada : '.$row->kepada.'</br>Tanggal : '.$row->data_created.'</br><a href="'. base_url(decryptvym($row->link)).'">'.$row->keterangan.'</a></br></span>
                                </li>
                            ';
                        }
            $notif .= '    
                </ul>
            </div>
            ';
        }else{
            $notif = '
                <div class="unnotifications">
                    <i class="fa fa-envelope"></i>
                </div>
            ';
        }
       
        echo $notif;
    }
    
}

