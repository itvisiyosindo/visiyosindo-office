<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Dashboard_marketing extends CI_Controller
{	
    function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_funnel');
        $this->load->helper('encrypt_helper');
    }
	
	function id_navbar(){
		$id_navbar = "marketing";
		return $id_navbar;
	}


  

   public function chart_data()
    {
        $tahun = $this->input->get('tahun') ?: date('Y'); // Gunakan tahun dari request atau default ke tahun sekarang

        $jumlah_id = $this->md_funnel->get_jumlah_id_per_bulan($tahun);

        $result = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $result[$bulan] = [
                'month' => $bulan,
                '105' => 0,
                '742' => 0,
                '745' => 0,
            ];
        }

        foreach ($jumlah_id as $row) {
            $result[$row->bulan][$row->idmarketing] = $row->jumlah_id;
        }

        echo json_encode(array_values($result));
    }



    public function chart_data_funnel()
    {
       
        $tahun = $this->input->get('tahun') ?: date('Y'); // Gunakan tahun dari request atau default ke tahun sekarang

        $jumlah_id = $this->md_funnel->get_funnel_id_per_bulan($tahun);

        // Persiapkan array untuk menyimpan data yang terstruktur
        $result = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $result[$bulan] = [
                'month' => $bulan,
                '105' => 0, // Default untuk ID 105
                '742' => 0, // Default untuk ID 742
                '745' => 0, // Default untuk ID 745
            ];
        }

        // Isi data sesuai hasil query
        foreach ($jumlah_id as $row) {
            $result[$row->bulan][$row->idmarketing] = $row->jumlah_id;
        }

        // Kembalikan data dalam format JSON
        echo json_encode(array_values($result));
    }

    public function chart_data_fpp()
    {
        
        $tahun = $this->input->get('tahun') ?: date('Y'); // Gunakan tahun dari request atau default ke tahun sekarang
        $jumlah_id = $this->md_funnel->get_fpp_id_per_bulan($tahun);

        // Persiapkan array untuk menyimpan data yang terstruktur
        $result = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $result[$bulan] = [
                'month' => $bulan,
                '105' => 0, // Default untuk ID 105
                '742' => 0, // Default untuk ID 742
                '745' => 0, // Default untuk ID 745
            ];
        }

        // Isi data sesuai hasil query
        foreach ($jumlah_id as $row) {
            $result[$row->bulan][$row->id_pengaju] = $row->jumlah_id;
        }

        // Kembalikan data dalam format JSON
        echo json_encode(array_values($result));
    }




	
    public function index()
    {
        grantAccessFor('all');
		
		$page_data['switch']      	= $this->id_navbar();
        $page_data['page_name']   	= 'dashboard_marketing';
        $page_data['page_title']  	= 'Marketing';
        $page_data['countcalonpelanggan'] 	= $this->md_funnel->countCalonPelanggan();
        $page_data['countpelanggan'] 		= $this->md_funnel->countPelanggan();
        $page_data['countfunnel'] 			= $this->md_funnel->countFunnel();
        $page_data['countfpp'] 				= $this->md_funnel->countFpp();
        $page_data['tahun_sekarang'] 		= date('Y');
        $page_data['list_marketing']        = $this->db->select('pengguna_id, nama')
            ->from('pengguna')
            ->where('status', 1)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get()
            ->result();

        $this->load->view('index', $page_data);
    }

    /**
     * Endpoint JSON real-time aktivitas harian marketing:
     * - Penambahan Calon Pelanggan baru (calonpelanggan)
     * - Penambahan Penawaran baru (FPP & SPH)
     */
    public function live_activity()
    {
        grantAccessFor('all');

        $tanggal     = trim((string) $this->input->get('tanggal', TRUE));
        $marketingId = (int) $this->input->get('marketing_id', TRUE);
        $jenisFilter = trim((string) $this->input->get('jenis', TRUE));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = date('Y-m-d');
        }
        if (!in_array($jenisFilter, ['all', 'calon', 'fpp', 'sph'], true)) {
            $jenisFilter = 'all';
        }

        $startDt = $tanggal . ' 00:00:00';
        $endDt   = $tanggal . ' 23:59:59';

        $allItems = [];
        $rekapMap = [];
        $summary  = [
            'total_calon'     => 0,
            'total_fpp'       => 0,
            'total_sph'       => 0,
            'total_penawaran' => 0,
            'total_all'       => 0,
        ];

        $addRekap = function ($mktId, $mktName, $type) use (&$rekapMap) {
            $key = $mktId > 0 ? ('id_' . $mktId) : ('nm_' . strtolower($mktName));
            if (!isset($rekapMap[$key])) {
                $rekapMap[$key] = [
                    'nama'  => $mktName !== '' ? $mktName : '-',
                    'calon' => 0,
                    'fpp'   => 0,
                    'sph'   => 0,
                    'total' => 0,
                ];
            }
            $rekapMap[$key][$type]++;
            $rekapMap[$key]['total']++;
        };

        // 1. Calon Pelanggan Baru
        $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, c.tipecustomer, c.data_created, COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id) AS mkt_id, p.nama AS nama_marketing', FALSE)
            ->from('calonpelanggan c')
            ->join('pengguna p', 'p.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left', FALSE)
            ->where('c.deleted', 0)
            ->where('c.data_created >=', $startDt)
            ->where('c.data_created <=', $endDt);
        if ($marketingId > 0) {
            $this->db->where('COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id) =', $marketingId, FALSE);
        }
        $calonRows = $this->db->order_by('c.data_created', 'DESC')->limit(100)->get()->result();

        foreach ($calonRows as $r) {
            $mktName = trim((string) ($r->nama_marketing ?? ''));
            $summary['total_calon']++;
            $addRekap((int) $r->mkt_id, $mktName, 'calon');

            if ($jenisFilter === 'all' || $jenisFilter === 'calon') {
                $ts = !empty($r->data_created) ? strtotime($r->data_created) : 0;
                $allItems[] = [
                    'jenis'      => 'calon',
                    'label'      => 'Calon Pelanggan',
                    'jam'        => $ts ? date('H:i', $ts) : '-',
                    'waktu'      => $ts ? date('d M Y H:i', $ts) : '-',
                    'waktu_sort' => $ts,
                    'marketing'  => $mktName !== '' ? $mktName : '-',
                    'kode'       => (string) ($r->kodecaloncustomer ?: '-'),
                    'judul'      => (string) ($r->namacaloncustomer ?: '-'),
                    'keterangan' => (string) ($r->tipecustomer ?: ''),
                    'url'        => base_url('calonpelanggan/showdetail/' . encrypt($r->id)),
                ];
            }
        }

        // 2. Form Permintaan Penawaran (FPP) Baru
        $this->db->select('f.id, f.kode_fpp, f.csname, f.notes, f.created_at, f.id_pengaju, p.nama AS nama_marketing')
            ->from('fpp f')
            ->join('pengguna p', 'p.pengguna_id = f.id_pengaju', 'left')
            ->where('f.status !=', 3)
            ->where('f.created_at >=', $startDt)
            ->where('f.created_at <=', $endDt);
        if ($marketingId > 0) {
            $this->db->where('f.id_pengaju', $marketingId);
        }
        $fppRows = $this->db->order_by('f.created_at', 'DESC')->limit(100)->get()->result();

        foreach ($fppRows as $r) {
            $mktName = trim((string) ($r->nama_marketing ?? ''));
            $summary['total_fpp']++;
            $addRekap((int) $r->id_pengaju, $mktName, 'fpp');

            if ($jenisFilter === 'all' || $jenisFilter === 'fpp') {
                $ts = !empty($r->created_at) ? strtotime($r->created_at) : 0;
                $allItems[] = [
                    'jenis'      => 'fpp',
                    'label'      => 'FPP',
                    'jam'        => $ts ? date('H:i', $ts) : '-',
                    'waktu'      => $ts ? date('d M Y H:i', $ts) : '-',
                    'waktu_sort' => $ts,
                    'marketing'  => $mktName !== '' ? $mktName : '-',
                    'kode'       => (string) ($r->kode_fpp ?: '-'),
                    'judul'      => (string) ($r->csname ?: '-'),
                    'keterangan' => (string) ($r->notes ?: ''),
                    'url'        => base_url('fpp/show/detail_fpp/penawaran/' . (int) $r->id),
                ];
            }
        }

        // 3. Surat Penawaran Harga (SPH) Baru
        if ($this->db->table_exists('sph_penawaran')) {
            $hasSphCreatedAt = $this->db->field_exists('created_at', 'sph_penawaran');
            $sphTimeCol = $hasSphCreatedAt ? 'sp.created_at' : 'sp.tanggal_surat';

            $this->db->select("sp.id, sp.nomor_surat, sp.nama_penerima, sp.hal, sp.status, sp.created_by, {$sphTimeCol} AS waktu_sph, p.nama AS nama_marketing", FALSE)
                ->from('sph_penawaran sp')
                ->join('pengguna p', 'p.pengguna_id = sp.created_by', 'left')
                ->where('sp.status !=', 'cancelled');
            if ($hasSphCreatedAt) {
                $this->db->where('sp.created_at >=', $startDt)
                    ->where('sp.created_at <=', $endDt);
            } else {
                $this->db->where('sp.tanggal_surat', $tanggal);
            }
            if ($marketingId > 0) {
                $this->db->where('sp.created_by', $marketingId);
            }
            $sphRows = $this->db->order_by($sphTimeCol, 'DESC')->limit(100)->get()->result();

            foreach ($sphRows as $r) {
                $mktName = trim((string) ($r->nama_marketing ?? ''));
                $summary['total_sph']++;
                $addRekap((int) $r->created_by, $mktName, 'sph');

                if ($jenisFilter === 'all' || $jenisFilter === 'sph') {
                    $ts = !empty($r->waktu_sph) ? strtotime($r->waktu_sph) : 0;
                    $allItems[] = [
                        'jenis'      => 'sph',
                        'label'      => 'SPH',
                        'jam'        => $hasSphCreatedAt && $ts ? date('H:i', $ts) : 'Hari ini',
                        'waktu'      => $ts ? ($hasSphCreatedAt ? date('d M Y H:i', $ts) : date('d M Y', $ts)) : '-',
                        'waktu_sort' => $ts,
                        'marketing'  => $mktName !== '' ? $mktName : '-',
                        'kode'       => (string) ($r->nomor_surat ?: '-'),
                        'judul'      => (string) ($r->nama_penerima ?: '-'),
                        'keterangan' => (string) ($r->hal ?: ''),
                        'url'        => base_url('sph/detail/' . encrypt($r->id)),
                    ];
                }
            }
        }

        $summary['total_penawaran'] = $summary['total_fpp'] + $summary['total_sph'];
        $summary['total_all']       = $summary['total_calon'] + $summary['total_penawaran'];

        usort($allItems, function ($a, $b) {
            return $b['waktu_sort'] <=> $a['waktu_sort'];
        });

        $perMarketing = array_values($rekapMap);
        usort($perMarketing, function ($a, $b) {
            if ($b['total'] !== $a['total']) {
                return $b['total'] <=> $a['total'];
            }
            return strcasecmp($a['nama'], $b['nama']);
        });

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'status'        => 'success',
            'tanggal'       => $tanggal,
            'server_time'   => date('H:i:s'),
            'summary'       => $summary,
            'per_marketing' => $perMarketing,
            'items'         => $allItems,
        ]);
        exit;
    }

    public function pagination_log()
    {
        grantAccessFor('all');

        $dt = $this->md_log->getAllLog();
        $start = $this->input->post('start');
        $data = array();
        foreach ($dt['data'] as $row) {
            $th = array();
            $th[] = ++$start . '.';
            $th[] = $row->nama_pengguna ? $row->nama_pengguna : '-';
            $th[] = $row->jenis_aksi;
            $th[] = $row->keterangan;
            $th[] = '<i class="fa fa-clock-o"></i> ' . date('d-M-Y | H:i', strtotime($row->tgl));
            $data[] = $th;
        }
        $dt['data'] = $data;
        echo json_encode($dt);
        die;
    }
}
