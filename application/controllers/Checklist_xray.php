<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Checklist_xray extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_checklist_xray');
    }

    public function index()
    {
        grantAccessFor('all');

        $today = date('Y-m-d');
        $knownRooms = $this->md_checklist_xray->getKnownRooms();

        $selectedRoom = trim((string) $this->input->get('ruangan', true));
        if ($selectedRoom === '') {
            $selectedRoom = $knownRooms[0];
        }

        $activeTab = $this->input->get('tab', true) === 'histori' ? 'histori' : 'harian';

        $filterBulan = trim((string) $this->input->get('bulan', true));
        if ($filterBulan === '') {
            $filterBulan = date('Y-m');
        } elseif ($filterBulan !== 'all' && !preg_match('/^\d{4}-\d{2}$/', $filterBulan)) {
            $filterBulan = date('Y-m');
        }
        $filterRuangan = trim((string) $this->input->get('filter_ruangan', true));

        $todayRecord = $this->md_checklist_xray->getByDateAndRoom($today, $selectedRoom);
        $todayList   = $this->md_checklist_xray->getByDate($today);
        $history     = $this->md_checklist_xray->getHistory($filterBulan === 'all' ? '' : $filterBulan, $filterRuangan);

        $page_data = [
            'switch'          => 'inventory',
            'page_name'       => 'inventory/v_checklist_xray',
            'page_title'      => 'Checklist Kebersihan Ruangan X-Ray',
            'today'           => $today,
            'today_label'     => self::formatTanggalIndo($today),
            'bulan_tahun'     => self::formatBulanTahunIndo($today),
            'default_items'   => Md_checklist_xray::defaultItems(),
            'known_rooms'     => $knownRooms,
            'selected_room'   => $selectedRoom,
            'today_record'    => $todayRecord,
            'today_list'      => $todayList,
            'history'         => $history,
            'active_tab'      => $activeTab,
            'filter_bulan'    => $filterBulan,
            'filter_ruangan'  => $filterRuangan,
            'is_admin'        => function_exists('isAdmin') && isAdmin(),
        ];

        $this->load->view('index', $page_data);
    }

    public function save()
    {
        grantAccessFor('all');

        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('checklist_xray'));
        }

        $today = date('Y-m-d');
        $namaRuangan = trim((string) $this->input->post('nama_ruangan', true));
        if ($namaRuangan === '') {
            $this->session->set_flashdata('error', 'Nama Ruangan wajib diisi.');
            redirect(base_url('checklist_xray'));
        }
        $namaRuangan = substr($namaRuangan, 0, 120);

        $statusInput = $this->input->post('status', true);
        $ketInput    = $this->input->post('keterangan', true);
        $normalized  = Md_checklist_xray::normalizeItems(
            is_array($statusInput) ? $statusInput : [],
            is_array($ketInput) ? $ketInput : []
        );

        if ($normalized['error'] !== null) {
            $this->session->set_flashdata('error', $normalized['error']);
            redirect(base_url('checklist_xray?ruangan=' . rawurlencode($namaRuangan)));
        }

        $kesimpulan = trim((string) $this->input->post('kesimpulan', true));
        if (!in_array($kesimpulan, ['bersih', 'perlu_ulang'], true)) {
            $this->session->set_flashdata('error', 'Kesimpulan Pemeriksaan wajib dipilih.');
            redirect(base_url('checklist_xray?ruangan=' . rawurlencode($namaRuangan)));
        }

        $catatan = trim((string) $this->input->post('catatan', true));

        $payload = [
            'tanggal'      => $today,
            'nama_ruangan' => $namaRuangan,
            'items_json'   => json_encode($normalized['items'], JSON_UNESCAPED_UNICODE),
            'total_ya'     => $normalized['total_ya'],
            'total_tidak'  => $normalized['total_tidak'],
            'kesimpulan'   => $kesimpulan,
            'catatan'      => $catatan !== '' ? $catatan : null,
            'petugas_id'   => function_exists('sessPenggunaId') ? (int) sessPenggunaId() : null,
            'petugas_nama' => function_exists('sessNama') ? substr((string) sessNama(), 0, 120) : '',
        ];

        $this->md_checklist_xray->upsertDaily($payload);
        $this->session->set_flashdata('success', 'Checklist kebersihan "' . $namaRuangan . '" untuk hari ini berhasil disimpan.');
        redirect(base_url('checklist_xray?ruangan=' . rawurlencode($namaRuangan)));
    }

    public function print_form($id = 0)
    {
        grantAccessFor('all');

        $record = $this->md_checklist_xray->getById((int) $id);
        if (!$record) {
            show_404();
        }

        $data = [
            'record'        => $record,
            'tanggal_label' => self::formatTanggalIndo($record->tanggal),
            'bulan_tahun'   => self::formatBulanTahunIndo($record->tanggal),
        ];

        $this->load->view('pages/inventory/v_checklist_xray_print', $data);
    }

    public function delete($id = 0)
    {
        grantAccessFor('all');

        if (!function_exists('isAdmin') || !isAdmin()) {
            $this->session->set_flashdata('error', 'Hanya Administrator yang dapat menghapus histori checklist.');
            redirect(base_url('checklist_xray?tab=histori'));
        }

        if (strtoupper($this->input->method()) !== 'POST') {
            redirect(base_url('checklist_xray?tab=histori'));
        }

        $this->md_checklist_xray->deleteById((int) $id);
        $this->session->set_flashdata('success', 'Data histori checklist berhasil dihapus.');
        redirect(base_url('checklist_xray?tab=histori'));
    }

    public static function formatTanggalIndo($ymd)
    {
        $ts = strtotime((string) $ymd);
        if (!$ts) {
            return (string) $ymd;
        }
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $hari[(int) date('w', $ts)] . ', ' . date('d', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }

    public static function formatBulanTahunIndo($ymd)
    {
        $ts = strtotime((string) $ymd);
        if (!$ts) {
            return (string) $ymd;
        }
        $bulan = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        return $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    }
}
