<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_jobdesc extends CI_Model
{
	private static $linkSopChecked = false;

	/**
	 * Pastikan kolom link_sop tersedia di tabel jobdesc_detail (idempotent).
	 */
	public function ensureLinkSopColumn()
	{
		if (self::$linkSopChecked) {
			return true;
		}
		$prevDebug = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		$col = @$this->db->query("SHOW COLUMNS FROM `jobdesc_detail` LIKE 'link_sop'");
		if ($col && $col->num_rows() === 0) {
			@$this->db->query("ALTER TABLE `jobdesc_detail` ADD COLUMN `link_sop` TEXT NULL DEFAULT NULL AFTER `deskripsi`");
		}
		$this->db->db_debug = $prevDebug;
		self::$linkSopChecked = true;
		return true;
	}

	/**
	 * Normalisasi & validasi URL SOP agar hanya mengizinkan http/https.
	 */
	public function sanitizeSopUrl($url)
	{
		$url = trim((string)$url);
		if ($url === '') {
			return '';
		}
		// Tolak skema berbahaya secara eksplisit
		if (preg_match('/^\s*(javascript|data|vbscript):/i', $url)) {
			return '';
		}
		if (!preg_match('/^https?:\/\//i', $url)) {
			// Jika user menempel link tanpa protokol (mis. drive.google.com/...), tambahkan https://
			if (strpos($url, '.') !== false && strpos($url, ' ') === false) {
				$url = 'https://' . ltrim($url, '/');
			} else {
				return '';
			}
		}
		return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
	}

	/**
	 * Parse kolom link_sop (JSON array atau fallback URL teks/baris baru) menjadi list [['judul'=>..., 'url'=>...]].
	 */
	public function parseSopLinks($raw)
	{
		if (empty($raw)) {
			return [];
		}
		$items = [];
		if (is_array($raw)) {
			$items = $raw;
		} elseif (is_string($raw)) {
			$trimmed = trim($raw);
			if ($trimmed === '') {
				return [];
			}
			$decoded = json_decode($trimmed, true);
			if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
				$items = $decoded;
			} else {
				// Fallback jika ada data lama berupa plain URL atau dipisah baris baru
				$lines = preg_split('/\r\n|\r|\n/', $trimmed);
				foreach ($lines as $line) {
					$line = trim($line);
					if ($line !== '') {
						$items[] = ['judul' => '', 'url' => $line];
					}
				}
			}
		}

		$result = [];
		$seenUrls = [];
		foreach ($items as $item) {
			if (is_string($item)) {
				$url = $this->sanitizeSopUrl($item);
				$judul = '';
			} elseif (is_array($item)) {
				$url = $this->sanitizeSopUrl(isset($item['url']) ? $item['url'] : '');
				$judul = isset($item['judul']) ? trim((string)$item['judul']) : '';
			} else {
				continue;
			}
			if ($url === '' || isset($seenUrls[$url])) {
				continue;
			}
			$seenUrls[$url] = true;
			$result[] = [
				'judul' => $judul,
				'url'   => $url,
			];
		}
		return $result;
	}

	/**
	 * Encode input link SOP (array atau JSON string) menjadi JSON untuk disimpan di DB, atau NULL jika kosong.
	 */
	public function encodeSopLinks($input)
	{
		$parsed = $this->parseSopLinks($input);
		if (empty($parsed)) {
			return null;
		}
		return json_encode($parsed, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
	}

	/**
	 * Ambil daftar Link SOP live dari master jobdesc_detail untuk suatu Task.
	 * Prioritas 1: ID langsung dari id_sasaran_mutu (JOB_<id>).
	 * Prioritas 2: Fallback cocokkan deskripsi + idPengguna jika row jobdesc_detail sempat di-recreate oleh updateAll().
	 */
	public function resolveSopLinksForTask($idPengguna, $idSasaranMutu = '', $namaJobdesk = '')
	{
		$this->ensureLinkSopColumn();
		$prevDebug = $this->db->db_debug;
		$this->db->db_debug = FALSE;

		$rawSop = null;
		$idPengguna = (int)$idPengguna;
		$idSasaranMutu = trim((string)$idSasaranMutu);
		$namaJobdesk = trim((string)$namaJobdesk);

		if ($idSasaranMutu !== '' && preg_match('/^JOB_(\d+)$/', $idSasaranMutu, $m)) {
			$row = $this->db->select('link_sop')
				->from('jobdesc_detail')
				->where('id', (int)$m[1])
				->where('status', 1)
				->get()->row();
			if ($row && !empty($row->link_sop)) {
				$rawSop = $row->link_sop;
			}
		}

		if (empty($rawSop) && $idPengguna > 0 && $namaJobdesk !== '') {
			$today = date('Y-m-d');
			$row = $this->db->select('jd.link_sop')
				->from('jobdesc_detail jd')
				->join('jobdesc j', 'j.id = jd.id_jobdesc', 'left')
				->group_start()
					->where('jd.idPengguna', $idPengguna)
					->or_where('j.id_pengguna', $idPengguna)
				->group_end()
				->where('jd.status', 1)
				->where('LOWER(TRIM(jd.deskripsi)) =', strtolower($namaJobdesk))
				->where('jd.link_sop IS NOT NULL', null, false)
				->where("TRIM(jd.link_sop) !=", '')
				->order_by("CASE WHEN (jd.tgl_selesai IS NULL OR jd.tgl_selesai = '0000-00-00' OR jd.tgl_selesai = '2099-12-31' OR jd.tgl_selesai >= " . $this->db->escape($today) . ") THEN 0 ELSE 1 END", 'ASC', false)
				->order_by('jd.id', 'DESC')
				->limit(1)
				->get()->row();
			if ($row && !empty($row->link_sop)) {
				$rawSop = $row->link_sop;
			}
		}

		$this->db->db_debug = $prevDebug;
		return $this->parseSopLinks($rawSop);
	}

	/**
	 * Ambil preset Link SOP yang sudah melekat pada karyawan dari jobdesk aktif/terakhirnya.
	 * Dipakai untuk auto-prefill saat menambah jobdesk baru atau menambah poin jobdesk (tetap bisa diedit).
	 */
	public function getEmployeeSopPreset($idPengguna)
	{
		$this->ensureLinkSopColumn();
		$idPengguna = (int)$idPengguna;
		if ($idPengguna <= 0) {
			return ['default_sops' => [], 'unique_sops' => [], 'by_deskripsi' => []];
		}

		$prevDebug = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		$today = date('Y-m-d');

		$rows = $this->db->select('jd.deskripsi, jd.link_sop')
			->from('jobdesc_detail jd')
			->join('jobdesc j', 'j.id = jd.id_jobdesc', 'left')
			->group_start()
				->where('jd.idPengguna', $idPengguna)
				->or_where('j.id_pengguna', $idPengguna)
			->group_end()
			->where('jd.status', 1)
			->where('jd.link_sop IS NOT NULL', null, false)
			->where("TRIM(jd.link_sop) !=", '')
			->order_by("CASE WHEN (jd.tgl_selesai IS NULL OR jd.tgl_selesai = '0000-00-00' OR jd.tgl_selesai = '2099-12-31' OR jd.tgl_selesai >= " . $this->db->escape($today) . ") THEN 0 ELSE 1 END", 'ASC', false)
			->order_by('jd.id', 'DESC')
			->get()->result();

		$this->db->db_debug = $prevDebug;

		$byDeskripsi = [];
		$uniqueMap = [];
		$setSignatures = [];
		$firstSet = [];

		foreach ($rows as $r) {
			$links = $this->parseSopLinks($r->link_sop);
			if (empty($links)) {
				continue;
			}
			$descKey = strtolower(preg_replace('/\s+/', ' ', trim((string)$r->deskripsi)));
			if ($descKey !== '' && !isset($byDeskripsi[$descKey])) {
				$byDeskripsi[$descKey] = $links;
			}
			$urls = [];
			foreach ($links as $l) {
				$urls[] = $l['url'];
				if (!isset($uniqueMap[$l['url']])) {
					$uniqueMap[$l['url']] = $l;
				}
			}
			sort($urls);
			$sig = implode('|', $urls);
			$setSignatures[$sig] = true;
			if (empty($firstSet)) {
				$firstSet = $links;
			}
		}

		// Jika seluruh poin jobdesk karyawan memakai 1 set SOP yang sama, jadikan default otomatis
		$defaultSops = (count($setSignatures) === 1) ? $firstSet : [];

		return [
			'default_sops' => $defaultSops,
			'unique_sops'  => array_values($uniqueMap),
			'by_deskripsi' => $byDeskripsi,
		];
	}


	// Add
	function addJob($data)
	{
			$this->db->insert('jobdesc', $data);
	}

	function addJobdetail($data)
    {
        $result = $this->db->insert('jobdesc_detail', $data);
    
        if (!$result) {
            log_message('error', 'Gagal insert jobdesc_detail: ' . $this->db->last_query());
            log_message('error', 'Database error: ' . print_r($this->db->error(), true));
        }
    
        return $result;
    }

	/**
	 * Simpan ulang seluruh poin satu jobdesk TANPA mengganti id poin yang masih ada,
	 * karena laporan mingguan, evaluasi dan task menempel ke jobdesc_detail.id.
	 * Tiap baris $rows boleh membawa 'id' (poin lama); jika kosong dicocokkan lewat deskripsi.
	 * Poin yang tidak ada lagi di $rows dinonaktifkan (status 2), sama seperti tombol Hapus.
	 */
	public function syncJobdetail($id_jobdesc, $id_pengguna, array $rows)
	{
		$norm = function ($s) {
			return strtolower(preg_replace('/\s+/', ' ', trim((string)$s)));
		};

		$lama = [];
		foreach ($this->db->get_where('jobdesc_detail', ['id_jobdesc' => $id_jobdesc, 'status' => 1])->result() as $r) {
			$lama[(int)$r->id] = $r;
		}
		// Poin lama tanpa header ikut tampil di form edit, jadi ikut dikenali di sini
		$tanpaHeader = $this->db->from('jobdesc_detail')
			->where('idPengguna', $id_pengguna)
			->where('status', 1)
			->where('(id_jobdesc IS NULL OR id_jobdesc = 0)', null, false)
			->get()->result();
		foreach ($tanpaHeader as $r) {
			$lama[(int)$r->id] = $r;
		}

		// Poin milik karyawan lain tidak dipakai ulang supaya laporannya tidak pindah orang
		$bebas = [];
		foreach ($lama as $id => $r) {
			if ((int)$r->idPengguna === (int)$id_pengguna) {
				$bebas[$id] = $norm($r->deskripsi);
			}
		}

		// Tahap 1: cocokkan id dari form. Tahap 2: sisanya lewat deskripsi yang sama.
		$pasangan = [];
		foreach ($rows as $i => $row) {
			$id = isset($row['id']) ? (int)$row['id'] : 0;
			if ($id > 0 && isset($bebas[$id])) {
				$pasangan[$i] = $id;
				unset($bebas[$id]);
			}
		}
		foreach ($rows as $i => $row) {
			if (!isset($pasangan[$i])) {
				$id = array_search($norm($row['deskripsi']), $bebas, true);
				if ($id !== false) {
					$pasangan[$i] = $id;
					unset($bebas[$id]);
				}
			}
		}

		$this->db->trans_start();
		foreach ($rows as $i => $row) {
			unset($row['id']);
			if (isset($pasangan[$i])) {
				$this->updateDetail($pasangan[$i], $row);
			} else {
				$this->addJobdetail($row);
			}
		}
		foreach (array_diff(array_keys($lama), $pasangan) as $id) {
			if ((int)$lama[$id]->id_jobdesc === (int)$id_jobdesc) {
				$this->updateDetail($id, ['status' => 2]);
			}
		}
		$this->db->trans_complete();

		return $this->db->trans_status();
	}

	function updateDetail($id, $data)
    {
        $this->db->where('id', $id);
        $this->db->update('jobdesc_detail', $data);
    }
	


	function getLastId(){
		return $this->db->select("*")->limit(1)->order_by('id',"DESC")->get('jobdesc')->row();
	}

	

		
				function getAllPo()
        		{
        			$this->db->order_by('p.nama', 'ASC');
        			return $this->datatables
        					->select('
        							f.id as id_po,
        							f.id_pengguna,
        							f.tgl_mulai,
        							f.tgl_selesai,
        							p.nama as pegawai,
        							p.no_pegawai,
        							p.jabatan as jabatan
        							')
        					->from('jobdesc f')
        					->join('pengguna p', 'f.id_pengguna=p.pengguna_id')
        					->generate();
        		}

			

			/*function getAllPObyID($id)
			{
				$this->db->order_by('f.id', 'DESC');
				return $this->datatables
						->select('
								f.id as id_po,
								f.id_pengguna,
								p.nama as pegawai,
								p.no_pegawai,
								p.jabatan as jabatan
								')
						->from('jobdesc f')
						->join('pengguna p', 'f.id_pengguna=p.pengguna_id')
						->where('f.id_pengguna', $id)
						->generate();
			}

			function getDetailPOByIdEdit($id)
			{
					$where = array('jobdesc_detail.id' => $id);    
        	return $this->db
                ->select('
								jobdesc_detail.id as id,
								jobdesc_detail.id_jobdesc as id_jobdesc,
								jobdesc_detail.deskripsi as deskripsi
							')
						->get_where('jobdesc_detail', $where)
            ->result();
			}


			*/

			function getAllDetailbyID($id)
			{
				$this->ensureLinkSopColumn();
				$this->db->order_by('f.id', 'ASC');
				return $this->datatables
						->select('
								f.id as id_po,
								f.idPengguna,
								f.deskripsi,
								f.link_sop,
								f.nilai,
								f.status
								')
						->from('jobdesc_detail f')
						->where('f.idPengguna', $id)
						->where('f.status = 1')
						->generate();
			}

			

			    function getJobById($id)
                {
                    $this->db->select('
                            f.id as id_po,
                            f.id_pengguna,
                            f.tgl_mulai,
                            f.tgl_selesai,
                            p.nama as pegawai,
                            p.no_pegawai,
                            p.jabatan as jabatan
                    ')
                    ->from('jobdesc f')
                    ->join('pengguna p', 'f.id_pengguna=p.pengguna_id')
                    ->where('f.id', $id);
                    return $this->db->get()->row(); 
                }


				function getDetailPOById($id_jobdesc, $idPengguna = null)
            	{
            		$this->ensureLinkSopColumn();
            		$this->db->order_by('f.point', 'ASC');
            		$this->db->order_by('f.id_urut', 'ASC');
            		$this->db->select('
            			f.id as id_pod,
            			f.id_jobdesc,
            			f.id_urut,
            			f.nilai,
            			f.point,
            			f.idPengguna,
            			f.deskripsi,
            			f.link_sop,
            			f.status
            		')
            		->from('jobdesc_detail f')
            		->where('f.status', 1);
            
            		if (!empty($idPengguna)) {
            			$this->db->group_start();
            				$this->db->where('f.id_jobdesc', $id_jobdesc);
            				$this->db->or_group_start();
            					$this->db->where('f.idPengguna', $idPengguna);
            					$this->db->group_start();
            						$this->db->where('f.id_jobdesc IS NULL');
            						$this->db->or_where('f.id_jobdesc', 0);
            					$this->db->group_end();
            				$this->db->group_end();
            			$this->db->group_end();
            		} else {
            			$this->db->where('f.id_jobdesc', $id_jobdesc);
            		}
            
            		return $this->db->get()->result();
            	}

// 			function getById($id)
// 			{
// 					return $this->db->get_where('jobdesc_detail p', array('p.id' => $id))->result();
// 			}

			
// 			// fungsi reset urutan id pada tabel
// 			function reset_increment($tabel){
// 				$this->db->query("ALTER TABLE ".$tabel." AUTO_INCREMENT = 1");
// 			}

            function getById($id)
                {
                    return $this->db->get_where('jobdesc_detail p', array('p.id' => $id))->result();
                }
                
                
                function getNextUrutByJobdesc($id_jobdesc, $idPengguna = null)
                {
                    $row = $this->db
                        ->select_max('id_urut', 'max_urut')
                        ->where('id_jobdesc', $id_jobdesc)
                        ->where('status', 1)
                        ->get('jobdesc_detail')
                        ->row();
                
                    if ($row && !empty($row->max_urut) && $row->max_urut > 0) {
                        return ((int) $row->max_urut) + 1;
                    }

                    // Jika belum ada id_urut atau 0, hitung jumlah baris yang ada
                    $count = $this->db
                        ->where('id_jobdesc', $id_jobdesc)
                        ->where('status', 1)
                        ->count_all_results('jobdesc_detail');

                    return ((int) $count) + 1;
                }

                function getNextUrutByPengguna($idPengguna)
                {
                    $row = $this->db
                        ->select_max('id_urut', 'max_urut')
                        ->where('idPengguna', $idPengguna)
                        ->where('status', 1)
                        ->get('jobdesc_detail')
                        ->row();
                
                    return ((int) $row->max_urut) + 1;
                }
                
                
                // fungsi reset urutan id pada tabel
                function reset_increment($tabel){
                    $this->db->query("ALTER TABLE ".$tabel." AUTO_INCREMENT = 1");
                }
                
                    public function updateJobdescTanggal($id_po, $data)
                {
                    $this->db->where('id', $id_po);
                    $this->db->update('jobdesc', $data);
                }

    public function deleteJobdescById($id)
    {
        $this->db->where('id', $id);
        $this->db->delete('jobdesc');
    }

    public function deleteJobdescDetailByJobId($id_jobdesc)
    {
        $this->db->where('id_jobdesc', $id_jobdesc);
        $this->db->delete('jobdesc_detail');
    }


}