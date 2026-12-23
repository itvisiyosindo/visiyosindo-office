<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_pelanggan extends CI_Model
{
    // Mendapatkan tahun berjalan untuk filter New/Existing Customer
    private function getCurrentYear()
    {
        return date('Y');
    }

    // Mendapatkan statistik pelanggan
    function getStatistik()
    {
        $currentYear = $this->getCurrentYear();
        
        // Total Pelanggan
        $total = $this->db->count_all('pelanggan');
        
        // New Customer (registrasi tahun berjalan)
        $this->db->where('YEAR(tanggal_registrasi)', $currentYear);
        $newCustomer = $this->db->count_all_results('pelanggan');
        
        // Existing Customer (registrasi sebelum tahun berjalan atau NULL)
        $this->db->where("(YEAR(tanggal_registrasi) < {$currentYear} OR tanggal_registrasi IS NULL)");
        $existingCustomer = $this->db->count_all_results('pelanggan');
        
        return [
            'total' => $total,
            'new_customer' => $newCustomer,
            'existing_customer' => $existingCustomer
        ];
    }

    // Mendapatkan status customer berdasarkan tanggal registrasi
    function getStatusCustomer($tanggal_registrasi)
    {
        if (empty($tanggal_registrasi)) {
            return 'Existing Customer';
        }
        $tahunRegistrasi = date('Y', strtotime($tanggal_registrasi));
        $currentYear = $this->getCurrentYear();
        return ($tahunRegistrasi == $currentYear) ? 'New Customer' : 'Existing Customer';
    }

    function getBywhere($where)
    {
        $this->db->where($where);
        $this->db->order_by('p.identitas_pelanggan', 'ASC');
        return $this->db->get('pelanggan p')->result();
    }

    function updateByWhere($where, $data)
    {
        $this->db->where($where);
        $this->db->update('pelanggan', $data);
    }

    function getById($id)
    {
        return $this->db->get_where('pelanggan p', array('p.id_pelanggan' => $id))->result();
    }

    function getByIdTopik($id)
    {
        return $this->db->get_where('pelanggan p', array('t.id_topik' => $id))->result();
    }

    function updateTiket($id, $data)
    {
        $this->db->where('id_tiket', $id);
        $this->db->update('tiket', $data);
    }

    function addTiket($data)
    {
        $this->db->insert('tiket', $data);
    }
   function hapus($where, $tabel){
		$this->db->where($where);
		$this->db->delete($tabel);
	}
    function getAllTiket()
    {
        $this->db->order_by('t.created_at', 'DESC');
        return $this->datatables
            ->select('
                t.id_tiket,
                tt.nama as nama_topik,
                t.subject,
                t.prioritas,
                p.nama,
                p1.nama as nama_penerima, 
                t.status_tiket,
                p.level
            ')
            ->from('tiket t')
            ->join('topik_tiket tt', 't.id_topik=tt.id_topik')
            ->join('pengguna p', 't.id_pembuat=p.pengguna_id')
            ->join('pengguna p1', 't.id_penerima=p1.pengguna_id')
            ->where('t.status_data = 1')
            ->generate();
    }
    
    function addPelanggan($data)
    {
        $this->db->insert('pelanggan', $data);
    }

    function addPelangganCommisioning($data)
    {
        $this->db->insert('pelanggan_commisioning', $data);
    }
	
	function update($id, $data)
    {
        $this->db->where('id_pelanggan', $id);
        $this->db->update('pelanggan', $data);
    }

    function getAllPelanggan($filter = [])
    {
        $currentYear = $this->getCurrentYear();
        
        $this->db->order_by('id_pelanggan', 'DESC');
        $query = $this->datatables
            ->select("
				id_pelanggan,
                identitas_pelanggan as nama,
				kontak,
                email,
                nik,
                status_pajak,
				provinsi as prov,
				kota,
				alamat,
                tipe_bisnis,
                cpname,
                npwp,
                nama_npwp,
                link_npwp,
                pengiriman_dokumen,
                alamat_pengiriman_dokumen,
                alamat_penagihan,
                tanggal_registrasi,
				status,
				date_created,
                updated_at,
                CASE 
                    WHEN YEAR(tanggal_registrasi) = {$currentYear} THEN 'New Customer'
                    ELSE 'Existing Customer'
                END as status_customer
            ")
            ->from('pelanggan');
        
        // Filter by status customer
        if (!empty($filter['status_customer'])) {
            if ($filter['status_customer'] == 'New Customer') {
                $query->where('YEAR(tanggal_registrasi)', $currentYear);
            } else if ($filter['status_customer'] == 'Existing Customer') {
                // Use raw WHERE condition for OR clause (Datatables library doesn't support group_start)
                $query->where("(YEAR(tanggal_registrasi) < {$currentYear} OR tanggal_registrasi IS NULL)");
            }
        }
        
        // Filter by tipe bisnis
        if (!empty($filter['tipe_bisnis'])) {
            $query->where('tipe_bisnis', $filter['tipe_bisnis']);
        }
        
        // Filter by status pajak
        if (!empty($filter['status_pajak'])) {
            $query->where('status_pajak', $filter['status_pajak']);
        }
        
        return $query->generate();
    }

    function getAllCommisioning()
    {
        $this->db->order_by('id', 'DESC');
        return $this->datatables
            ->select('
				id,
                nama_hospital,
				kode_tiket,
				provinsi,
				kota,
				created_at
            ')
            ->from('pelanggan_commisioning')
            ->generate();
    }

    function getCommisioningById($where)
    {
        $this->db->order_by('id', 'DESC');
        return $this->datatables
            ->select('
				id,
                id_pelanggan,
                marketing,
                nama_hospital,
				kode_tiket,
				provinsi,
				kota,
				created_at
            ')
            ->from('pelanggan_commisioning')
            ->where($where)
            ->generate();
    }

    function getComByID($where)
    {
        $this->db->select('
				id,
                id_pelanggan,
                marketing,
                warranty_start,
                warranty_end,
                nama_hospital,
                model,
				kode_tiket,
				provinsi,
				kota,
				created_at
                        ')
            ->from('pelanggan_commisioning')
            ->where($where)
            ->order_by('created_at', 'DESC');
        return $this->db->get()->result();
    }

    function getDetailPelangganById($where)
    {
        $currentYear = $this->getCurrentYear();
        $this->db->select("
							id_pelanggan,
                            identitas_pelanggan as nama,
                            kontak,
                            email,
                            nik,
                            status_pajak,
                            provinsi as prov,
                            kota,
                            alamat,
                            status,
                            tanggal,
                            cpname,
                            tipe_bisnis,
                            marketing,
                            kelas,
                            npwp,
                            nama_npwp,
                            link_npwp,
                            pengiriman_dokumen,
                            alamat_pengiriman_dokumen,
                            alamat_penagihan,
                            link_folder_berkas,
                            tanggal_registrasi,
                            ktp,
                            jenis_transaksi,
                            date_created,
                            updated_at,
                            CASE 
                                WHEN YEAR(tanggal_registrasi) = {$currentYear} THEN 'New Customer'
                                ELSE 'Existing Customer'
                            END as status_customer
                        ")
            ->from('pelanggan')
            ->where($where)
            ->order_by('id_pelanggan', 'DESC');
        return $this->db->get()->result();
    }

    function getDetailPelanggan($kodeTiket)
    {
        $this->db->order_by('t.created_at', 'DESC');
        return $this->datatables
            ->select('
                t.kode_tiket,
                p.provinsi,
				p.kota
            ')
            ->from('tiket t')
            ->join('pelanggan p', 't.id_pelanggan=p.id_pelanggan')
            ->where('t.kode_tiket', $kodeTiket)
            ->generate();
    }

    // Untuk export data ke Excel PELANGGAN
    function getAllPelangganByTGL($pengguna_id = NULL,$tglawal,$tglakhir)
    { 
        $currentYear = $this->getCurrentYear();
        $this->db->order_by('date_created', 'DESC');
            //return $this->db
            $query = $this->db
			->select("
                            id_pelanggan,
                            identitas_pelanggan as nama,
                            kontak,
                            email,
                            nik,
                            status_pajak,
                            provinsi as prov,
                            kota,
                            alamat,
                            status,
                            tanggal,
                            cpname,
                            tipe_bisnis,
                            marketing,
                            kelas,
                            npwp,
                            nama_npwp,
                            link_npwp,
                            pengiriman_dokumen,
                            alamat_pengiriman_dokumen,
                            alamat_penagihan,
                            tanggal_registrasi,
                            ktp,
                            jenis_transaksi,
                            date_created,
                            CASE 
                                WHEN YEAR(tanggal_registrasi) = {$currentYear} THEN 'New Customer'
                                ELSE 'Existing Customer'
                            END as status_customer
            ")
            ->from('pelanggan')
            ->where('date_created >=', date('Y-m-d', strtotime($tglawal)))
            ->where('date_created <=', date('Y-m-d', strtotime($tglakhir)));
			//->get()
			//->result();

        // Kondisi jika ada marketing yang dipilih
        if ($pengguna_id != NULL) {
            $query->where('marketing', $pengguna_id);
        }

        return $query->get()->result();
    }

    // Export seluruh data pelanggan dengan filter
    function getAllPelangganForExport($filter = [])
    {
        $currentYear = $this->getCurrentYear();
        $this->db->order_by('date_created', 'DESC');
        $query = $this->db
            ->select("
                id_pelanggan,
                identitas_pelanggan as nama,
                kontak,
                email,
                nik,
                status_pajak,
                provinsi as prov,
                kota,
                alamat,
                cpname,
                tipe_bisnis,
                marketing,
                kelas,
                npwp,
                nama_npwp,
                link_npwp,
                pengiriman_dokumen,
                alamat_pengiriman_dokumen,
                alamat_penagihan,
                link_folder_berkas,
                tanggal_registrasi,
                ktp,
                jenis_transaksi,
                date_created,
                CASE 
                    WHEN YEAR(tanggal_registrasi) = {$currentYear} THEN 'New Customer'
                    ELSE 'Existing Customer'
                END as status_customer
            ")
            ->from('pelanggan');
        
        // Filter by status customer
        if (!empty($filter['status_customer'])) {
            if ($filter['status_customer'] == 'New Customer') {
                $query->where('YEAR(tanggal_registrasi)', $currentYear);
            } else if ($filter['status_customer'] == 'Existing Customer') {
                $query->where("(YEAR(tanggal_registrasi) < {$currentYear} OR tanggal_registrasi IS NULL)");
            }
        }
        
        // Filter by tipe bisnis
        if (!empty($filter['tipe_bisnis'])) {
            $query->where('tipe_bisnis', $filter['tipe_bisnis']);
        }
        
        return $query->get()->result();
    }

    // Check pelanggan by ID or Nama untuk Import
    // Prioritas: 1. ID, 2. Nama (exact), 3. Nama (case-insensitive)
    function checkPelangganByIdOrNama($id = null, $nama = null)
    {
        // Check by ID first (paling akurat)
        if ($id && is_numeric($id) && $id > 0) {
            $result = $this->db->get_where('pelanggan', ['id_pelanggan' => $id])->row();
            if ($result) {
                return $result;
            }
        }
        
        // Check by nama (exact match)
        if ($nama) {
            $nama = trim($nama);
            $result = $this->db->get_where('pelanggan', ['identitas_pelanggan' => $nama])->row();
            if ($result) {
                return $result;
            }
            
            // Check by nama (case-insensitive, untuk menghindari duplikat karena kapitalisasi)
            $result = $this->db
                ->where('LOWER(TRIM(identitas_pelanggan))', strtolower($nama))
                ->get('pelanggan')
                ->row();
            if ($result) {
                return $result;
            }
        }
        
        return null;
    }

    // Get tipe bisnis untuk filter
    function getTipeBisnis()
    {
        $this->db->select('DISTINCT(tipe_bisnis) as tipe_bisnis');
        $this->db->from('pelanggan');
        $this->db->where('tipe_bisnis IS NOT NULL');
        $this->db->where('tipe_bisnis !=', '');
        $this->db->order_by('tipe_bisnis', 'ASC');
        return $this->db->get()->result();
    }


    // Untuk export data ke Excel COMMISIONING
    function getAllCommisioningByTGL($pengguna_id = NULL,$tglawal,$tglakhir)
    { 
			$this->db->order_by('pc.created_at', 'DESC');
            //return $this->db
            $query = $this->db
			->select('
                            p.id_pelanggan,
                            p.identitas_pelanggan as nama,
                            p.kontak,
                            pc.address,
                            pc.created_at,
                            pc.id_pelanggan,
                            pc.provinsi as prov,
                            pc.kota,
                            pc.kode_tiket,
                            pc.nama_hospital,
                            pc.warranty_start,
                            pc.warranty_end,
                            pc.serial_number,
                            pc.manufacturer,
                            pc.model,
                            pc.equipment,
                            pc.merk,
                            pc.qty,
                            pc.engineer,
                            pc.link_invoice,
                            pc.link_service_report,
                            pc.link_commisioning,
                            pc.link_kepuasan_pelanggan,
                            pc.link_dokumentasi,
                            pc.link_garansi_vym


            ')
            ->from('pelanggan_commisioning pc')
            ->join('pelanggan p', 'pc.id_pelanggan=p.id_pelanggan')
            ->where('created_at >=', date('Y-m-d', strtotime($tglawal)))
            ->where('created_at <=', date('Y-m-d', strtotime($tglakhir)));
			//->get()
			//->result();

        // Kondisi jika ada marketing yang dipilih
        if ($pengguna_id != NULL) {
            $query->where('pc.marketing', $pengguna_id);
        }

        return $query->get()->result();
    }

    function normalizeNama($nama)
    {
        $raw = trim((string)$nama);
        if ($raw === '') {
            return '';
        }
        $norm = strtolower($raw);
        $norm = preg_replace('/\b(pt|cv|ud|rs|rsu|rsud|rsia|rsup|klinik|dr|bapak|ibu|bp|bpk)\.?\b/i', ' ', $norm);
        $norm = preg_replace('/[^a-z0-9]+/', ' ', $norm);
        return trim(preg_replace('/\s+/', ' ', $norm));
    }

    function findDuplicateByNama($nama, $excludeId = null)
    {
        $target = $this->normalizeNama($nama);
        if ($target === '') {
            return null;
        }
        $this->db->select('id_pelanggan, identitas_pelanggan, kota, provinsi');
        if (!empty($excludeId)) {
            $this->db->where('id_pelanggan !=', (int)$excludeId);
        }
        $rows = $this->db->get('pelanggan')->result();
        foreach ($rows as $row) {
            if ($this->normalizeNama($row->identitas_pelanggan) === $target) {
                return $row;
            }
        }
        return null;
    }

    function findByCalonPelangganId($idCalon)
    {
        return $this->db->get_where('pelanggan', ['id_calonpelanggan' => (int)$idCalon])->row();
    }

    function searchCalonPelanggan($q = '', $limit = 20)
    {
        $this->db->select('
            c.id,
            c.kodecaloncustomer,
            c.namacaloncustomer,
            c.tipecustomer,
            c.kelascustomer,
            c.alamatcaloncustomer,
            c.email,
            pr.nama AS provinsi_nama,
            kt.nama AS kota_nama,
            pg.nama AS marketing_nama
        ');
        $this->db->from('calonpelanggan c');
        $this->db->join('provinsi pr', 'pr.kode = c.provinsi', 'left');
        $this->db->join('kota kt', 'kt.id = c.kota', 'left');
        $this->db->join('pengguna pg', 'pg.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left');
        $this->db->where('c.deleted', 0);
        $this->db->where('c.statuscaloncustomer', 1);

        $q = trim((string)$q);
        if ($q !== '') {
            $this->db->group_start();
            $this->db->like('c.namacaloncustomer', $q);
            $this->db->or_like('c.kodecaloncustomer', $q);
            $this->db->or_like('kt.nama', $q);
            $this->db->or_like('pr.nama', $q);
            $this->db->or_like('c.alamatcaloncustomer', $q);
            $this->db->group_end();
        }

        $this->db->order_by('c.id', 'DESC');
        $this->db->limit((int)$limit);
        $rows = $this->db->get()->result();

        if (!empty($rows)) {
            $ids = array_map(function ($r) { return (int)$r->id; }, $rows);
            $pics = $this->db->select('idpic, namapic, teleponpic')
                ->from('calonpelangganpic')
                ->where_in('idpic', $ids)
                ->where('deleted', 0)
                ->order_by('id', 'DESC')
                ->get()->result();
            $picMap = [];
            foreach ($pics as $p) {
                if (!isset($picMap[$p->idpic])) {
                    $picMap[$p->idpic] = $p;
                }
            }
            foreach ($rows as $r) {
                $r->namapic = isset($picMap[$r->id]) ? $picMap[$r->id]->namapic : '';
                $r->teleponpic = isset($picMap[$r->id]) ? $picMap[$r->id]->teleponpic : '';
            }
        }
        return $rows;
    }

    function getCalonPelangganDetail($idCalon)
    {
        $row = $this->db->select('
            c.id,
            c.kodecaloncustomer,
            c.namacaloncustomer,
            c.statuscaloncustomer,
            c.tipecustomer,
            c.kelascustomer,
            c.alamatcaloncustomer,
            c.email,
            pr.nama AS provinsi_nama,
            kt.nama AS kota_nama,
            pg.nama AS marketing_nama
        ')
            ->from('calonpelanggan c')
            ->join('provinsi pr', 'pr.kode = c.provinsi', 'left')
            ->join('kota kt', 'kt.id = c.kota', 'left')
            ->join('pengguna pg', 'pg.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left')
            ->where('c.id', (int)$idCalon)
            ->where('c.deleted', 0)
            ->get()->row();

        if ($row) {
            $pic = $this->db->select('namapic, teleponpic')
                ->from('calonpelangganpic')
                ->where('idpic', (int)$idCalon)
                ->where('deleted', 0)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get()->row();
            $row->namapic = $pic ? $pic->namapic : '';
            $row->teleponpic = $pic ? $pic->teleponpic : '';
        }
        return $row;
    }

    function markCalonAsPelanggan($idCalon)
    {
        $this->db->where('id', (int)$idCalon);
        $this->db->update('calonpelanggan', ['statuscaloncustomer' => 0]);
    }

    function getDuplikatGroups()
    {
        $rows = $this->db->select('id_pelanggan, identitas_pelanggan, tipe_bisnis, kontak, email, kota, provinsi, alamat, cpname, npwp, tanggal_registrasi')
            ->from('pelanggan')
            ->order_by('id_pelanggan', 'ASC')
            ->get()->result();

        $groups = [];
        foreach ($rows as $r) {
            $key = $this->normalizeNama($r->identitas_pelanggan);
            if ($key === '') {
                continue;
            }
            $groups[$key][] = $r;
        }

        $result = [];
        foreach ($groups as $key => $items) {
            if (count($items) > 1) {
                $result[] = [
                    'key'   => $key,
                    'nama'  => $items[0]->identitas_pelanggan,
                    'count' => count($items),
                    'ids'   => array_map(function ($x) { return (int)$x->id_pelanggan; }, $items),
                    'items' => $items,
                ];
            }
        }

        usort($result, function ($a, $b) {
            if ($b['count'] !== $a['count']) {
                return $b['count'] - $a['count'];
            }
            return strcasecmp($a['nama'], $b['nama']);
        });

        return $result;
    }

    function mergeDuplikatByIds($ids)
    {
        if (!is_array($ids)) {
            $ids = explode(',', (string)$ids);
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (count($ids) < 2) {
            return ['error' => 'Minimal 2 data diperlukan untuk digabung.'];
        }

        $rows = $this->db->where_in('id_pelanggan', $ids)->order_by('id_pelanggan', 'ASC')->get('pelanggan')->result();
        if (count($rows) < 2) {
            return ['error' => 'Data duplikat tidak ditemukan atau sudah digabung.'];
        }

        // Pilih master dengan kelengkapan field terbanyak (tie-breaker: id_pelanggan terkecil)
        $scoreFields = ['identitas_pelanggan', 'kontak', 'email', 'nik', 'kota', 'provinsi', 'alamat', 'cpname', 'tipe_bisnis', 'marketing', 'kelas', 'npwp', 'nama_npwp', 'link_npwp', 'alamat_pengiriman_dokumen', 'alamat_penagihan', 'link_folder_berkas', 'tanggal_registrasi', 'ktp', 'jenis_transaksi', 'id_calonpelanggan'];
        usort($rows, function ($a, $b) use ($scoreFields) {
            $sa = 0; $sb = 0;
            foreach ($scoreFields as $f) {
                if (isset($a->$f) && trim((string)$a->$f) !== '' && $a->$f !== '0') $sa++;
                if (isset($b->$f) && trim((string)$b->$f) !== '' && $b->$f !== '0') $sb++;
            }
            if ($sb !== $sa) return $sb - $sa;
            return (int)$a->id_pelanggan - (int)$b->id_pelanggan;
        });

        $master = array_shift($rows);
        $masterId = (int)$master->id_pelanggan;
        $dupIds = array_map(function ($r) { return (int)$r->id_pelanggan; }, $rows);

        // Lengkapi field kosong pada master dari baris duplikat
        $updateMaster = [];
        foreach ($scoreFields as $f) {
            $cur = isset($master->$f) ? trim((string)$master->$f) : '';
            if ($cur === '' || $cur === '0') {
                foreach ($rows as $d) {
                    $val = isset($d->$f) ? trim((string)$d->$f) : '';
                    if ($val !== '' && $val !== '0') {
                        $updateMaster[$f] = $d->$f;
                        break;
                    }
                }
            }
        }

        $fkTables = [
            ['tiket', 'id_pelanggan'],
            ['pelanggan_commisioning', 'id_pelanggan'],
            ['after_sales_service', 'id_pelanggan'],
            ['survey_kepuasan', 'id_pelanggan'],
            ['surat_po', 'id_pelanggan'],
            ['po_masuk', 'id_pelanggan'],
            ['surat_po_visilab', 'id_pelanggan'],
            ['visilab_jadwal', 'lokasi_pelanggan_id'],
            ['visilab_asset_passport', 'id_pelanggan'],
            ['pengujian_visilab', 'id_pelanggan'],
            ['funnel', 'idpelanggan'],
            ['jadwal_instalasi_unit', 'id_pelanggan'],
            ['pelanggananmodality', 'id_pelanggan'],
        ];

        $this->db->trans_start();

        if (!empty($updateMaster)) {
            $this->db->where('id_pelanggan', $masterId)->update('pelanggan', $updateMaster);
        }

        $movedRefs = 0;
        foreach ($fkTables as $ref) {
            list($tbl, $col) = $ref;
            if ($this->db->table_exists($tbl) && $this->db->field_exists($col, $tbl)) {
                $this->db->where_in($col, $dupIds)->update($tbl, [$col => $masterId]);
                $movedRefs += $this->db->affected_rows();
            }
        }

        $this->db->where_in('id_pelanggan', $dupIds)->delete('pelanggan');
        $mergedRows = $this->db->affected_rows();

        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['error' => 'Gagal menggabungkan data (transaksi database gagal).'];
        }

        return [
            'master_id'   => $masterId,
            'master_nama' => $master->identitas_pelanggan,
            'merged_rows' => $mergedRows,
            'moved_refs'  => $movedRefs,
        ];
    }

    function mergeSemuaDuplikat()
    {
        $groups = $this->getDuplikatGroups();
        $totalGroups = 0;
        $totalMerged = 0;
        $totalRefs = 0;

        foreach ($groups as $g) {
            $res = $this->mergeDuplikatByIds($g['ids']);
            if (empty($res['error']) && !empty($res['merged_rows'])) {
                $totalGroups++;
                $totalMerged += (int)$res['merged_rows'];
                $totalRefs += (int)$res['moved_refs'];
            }
        }

        return [
            'total_groups'      => $totalGroups,
            'total_merged_rows' => $totalMerged,
            'total_moved_refs'  => $totalRefs,
        ];
    }

    function getOverlapCalonPelanggan()
    {
        $pelRows = $this->db->select('id_pelanggan, id_calonpelanggan, identitas_pelanggan, kota, provinsi, tipe_bisnis')
            ->from('pelanggan')
            ->order_by('id_pelanggan', 'ASC')
            ->get()->result();

        $pelMap = [];
        foreach ($pelRows as $p) {
            $k = $this->normalizeNama($p->identitas_pelanggan);
            if ($k !== '' && !isset($pelMap[$k])) {
                $pelMap[$k] = $p;
            }
        }

        $calonRows = $this->db->select('
            c.id,
            c.kodecaloncustomer,
            c.namacaloncustomer,
            c.tipecustomer,
            kt.nama AS kota_nama,
            pr.nama AS provinsi_nama,
            pg.nama AS marketing_nama
        ')
            ->from('calonpelanggan c')
            ->join('kota kt', 'kt.id = c.kota', 'left')
            ->join('provinsi pr', 'pr.kode = c.provinsi', 'left')
            ->join('pengguna pg', 'pg.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left')
            ->where('c.deleted', 0)
            ->where('c.statuscaloncustomer', 1)
            ->order_by('c.id', 'ASC')
            ->get()->result();

        $overlaps = [];
        foreach ($calonRows as $c) {
            $k = $this->normalizeNama($c->namacaloncustomer);
            if ($k !== '' && isset($pelMap[$k])) {
                $p = $pelMap[$k];
                $kotaCalon = trim((string)($c->kota_nama ?? ''));
                $kotaPel = trim((string)($p->kota ?? ''));
                $sameKota = ($kotaCalon === '' || $kotaPel === '' || strcasecmp($kotaCalon, $kotaPel) === 0 || stripos($kotaCalon, $kotaPel) !== false || stripos($kotaPel, $kotaCalon) !== false);

                $overlaps[] = [
                    'calon_id'             => (int)$c->id,
                    'kodecaloncustomer'    => (string)$c->kodecaloncustomer,
                    'namacaloncustomer'    => (string)$c->namacaloncustomer,
                    'calon_kota'           => $kotaCalon,
                    'calon_provinsi'       => (string)($c->provinsi_nama ?? ''),
                    'marketing_nama'       => (string)($c->marketing_nama ?? ''),
                    'pelanggan_id'         => (int)$p->id_pelanggan,
                    'identitas_pelanggan'  => (string)$p->identitas_pelanggan,
                    'pelanggan_kota'       => $kotaPel,
                    'pelanggan_provinsi'   => (string)($p->provinsi ?? ''),
                    'same_kota'            => $sameKota,
                ];
            }
        }

        return $overlaps;
    }

    function syncOverlapCalonPair($calonId, $pelangganId)
    {
        $calonId = (int)$calonId;
        $pelangganId = (int)$pelangganId;
        if ($calonId <= 0 || $pelangganId <= 0) {
            return ['error' => 'ID tidak valid.'];
        }

        $calon = $this->db->get_where('calonpelanggan', ['id' => $calonId, 'deleted' => 0, 'statuscaloncustomer' => 1])->row();
        if (!$calon) {
            return ['error' => 'Calon pelanggan tidak ditemukan atau sudah disinkronkan.'];
        }

        $pel = $this->db->get_where('pelanggan', ['id_pelanggan' => $pelangganId])->row();
        if (!$pel) {
            return ['error' => 'Data pelanggan tidak ditemukan.'];
        }

        $this->db->trans_start();
        $this->db->where('id', $calonId)->update('calonpelanggan', ['statuscaloncustomer' => 0]);
        if (empty($pel->id_calonpelanggan)) {
            $this->db->where('id_pelanggan', $pelangganId)->update('pelanggan', ['id_calonpelanggan' => $calonId]);
        }
        $this->db->trans_complete();

        if ($this->db->trans_status() === FALSE) {
            return ['error' => 'Gagal menyinkronkan data (transaksi gagal).'];
        }

        return [
            'calon_id'            => $calonId,
            'pelanggan_id'        => $pelangganId,
            'identitas_pelanggan' => $pel->identitas_pelanggan,
        ];
    }

    function syncOverlapCalonBatch($pairs = null)
    {
        if ($pairs === null) {
            $pairs = $this->getOverlapCalonPelanggan();
        }
        $synced = 0;
        foreach ($pairs as $pair) {
            $cid = isset($pair['calon_id']) ? (int)$pair['calon_id'] : 0;
            $pid = isset($pair['pelanggan_id']) ? (int)$pair['pelanggan_id'] : 0;
            $res = $this->syncOverlapCalonPair($cid, $pid);
            if (empty($res['error'])) {
                $synced++;
            }
        }
        return ['synced' => $synced];
    }

}
