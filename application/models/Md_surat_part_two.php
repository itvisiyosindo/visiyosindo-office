<?php
if (!defined('BASEPATH'))
	exit('No direct script access allowed');

class Md_surat_part_two extends CI_Model
{
	function __construct()
	{
		parent::__construct();
		$this->syncCutiSukma();
	}

	/**
	 * Sinkronisasi otomatis perubahan tanggal cuti Sukma (20 - 23 November menjadi 19 - 20 November, total 2 hari)
	 */
	public function syncCutiSukma()
	{
		$tables = ['surat_cuti_tahunan', 'surat_sgm', 'surat_izin_jam_kerja'];
		$updated_count = 0;

		foreach ($tables as $tbl) {
			$sql = "UPDATE `{$tbl}` c
					INNER JOIN `pengguna` p ON c.id_pengaju = p.pengguna_id
					SET c.tgl_awal = CONCAT(YEAR(c.tgl_awal), '-11-19'),
						c.tgl_akhir = CONCAT(YEAR(c.tgl_akhir), '-11-20'),
						c.total = '2'
					WHERE (LOWER(p.nama) LIKE '%sukma%' OR LOWER(p.short_name) LIKE '%sukma%')
					  AND MONTH(c.tgl_awal) = 11 AND DAY(c.tgl_awal) = 20
					  AND MONTH(c.tgl_akhir) = 11 AND DAY(c.tgl_akhir) = 23";
			$this->db->query($sql);
			$updated_count += $this->db->affected_rows();
		}

		return $updated_count;
	}


	// Add
	function addIzinJam($data)
	{
		$this->db->insert('surat_izin_jam_kerja', $data);
		return $this->db->insert_id();
	}

	function addCuti($data)
	{
		$this->db->insert('surat_cuti_tahunan', $data);
		return $this->db->insert_id();
	}

	// ==========================================
	// ========= Calendar Cuti Functions ========
	// ==========================================

	/**
	 * Get all approved leave data for calendar display
	 * @param int $year - Year to filter
	 * @param int $month - Month to filter (optional, 0 for all months)
	 * @return array - Leave events for calendar
	 */
	function getCutiForCalendar($year = null, $month = null)
	{
		if ($year === null) {
			$year = date('Y');
		}

		// 1. Get regular employee leaves
		$this->db->select('
			c.id,
			c.kode_cuti,
			c.id_pengaju,
			c.alasan,
			c.total,
			c.tgl_awal,
			c.tgl_akhir,
			c.status,
			p.nama as nama_karyawan,
			p.jabatan,
			d.nama as nama_divisi
		');
		$this->db->from('surat_cuti_tahunan c');
		$this->db->join('pengguna p', 'c.id_pengaju = p.pengguna_id', 'left');
		$this->db->join('divisi d', 'p.id_divisi = d.id_divisi', 'left');
		// Hanya tampilkan status yang bukan ditolak (0=Baru, 1=GA Approved, 2=HR Approved, 3=GM Approved)
		$this->db->where_in('c.status', array(0, 1, 2, 3));
		$this->db->where('c.jenis', 3); // cuti tahunan
		$this->db->where('YEAR(c.tgl_awal)', $year);

		if ($month !== null && $month > 0) {
			$this->db->group_start();
			$this->db->where('MONTH(c.tgl_awal)', $month);
			$this->db->or_where('MONTH(c.tgl_akhir)', $month);
			$this->db->group_end();
		}

		$this->db->order_by('c.tgl_awal', 'ASC');

		$result = $this->db->get()->result();

		$events = array();
		foreach ($result as $row) {
			// Determine color based on status
			$color = '#6c757d'; // default gray
			$statusText = 'Diajukan';

			if ($row->status == 0) {
				$color = '#ffc107'; // warning - baru diajukan
				$statusText = 'Baru Diajukan';
			} else if ($row->status == 1) {
				$color = '#17a2b8'; // info - disetujui GA
				$statusText = 'Disetujui GA';
			} else if ($row->status == 2) {
				$color = '#007bff'; // primary - disetujui HR
				$statusText = 'Disetujui HR';
			} else if ($row->status == 3) {
				$color = '#28a745'; // success - fully approved
				$statusText = 'Disetujui';
			} else if ($row->status == 4) {
				$color = '#dc3545'; // danger - ditolak
				$statusText = 'Ditolak';
			}

			$events[] = array(
				'id' => 'reg_' . $row->id,
				'title' => $row->nama_karyawan,
				'start' => $row->tgl_awal,
				'end' => date('Y-m-d', strtotime($row->tgl_akhir . ' +1 day')), // FullCalendar end date is exclusive
				'color' => $color,
				'extendedProps' => array(
					'kode_cuti' => $row->kode_cuti,
					'nama_karyawan' => $row->nama_karyawan,
					'jabatan' => $row->jabatan,
					'divisi' => $row->nama_divisi,
					'alasan' => $row->alasan,
					'total_hari' => $row->total,
					'tgl_awal' => date('d-m-Y', strtotime($row->tgl_awal)),
					'tgl_akhir' => date('d-m-Y', strtotime($row->tgl_akhir)),
					'status' => $statusText,
					'status_code' => $row->status
				)
			);
		}

		// 2. Get SGM employee leaves
		$this->db->select('
			c.id,
			c.kode as kode_cuti,
			c.id_pengaju,
			c.alasan,
			c.total,
			c.tgl_awal,
			c.tgl_akhir,
			c.status,
			p.nama as nama_karyawan,
			p.jabatan,
			d.nama as nama_divisi
		');
		$this->db->from('surat_sgm c');
		$this->db->join('pengguna p', 'c.id_pengaju = p.pengguna_id', 'left');
		$this->db->join('divisi d', 'p.id_divisi = d.id_divisi', 'left');
		// Hanya tampilkan status yang bukan ditolak (0=Baru, 1=GA Approved, 2=HR Approved/Fully Approved)
		$this->db->where_in('c.status', array(0, 1, 2));
		$this->db->where('c.jenis', 3); // cuti SGM
		$this->db->where('YEAR(c.tgl_awal)', $year);

		if ($month !== null && $month > 0) {
			$this->db->group_start();
			$this->db->where('MONTH(c.tgl_awal)', $month);
			$this->db->or_where('MONTH(c.tgl_akhir)', $month);
			$this->db->group_end();
		}

		$this->db->order_by('c.tgl_awal', 'ASC');

		$result_sgm = $this->db->get()->result();

		foreach ($result_sgm as $row) {
			// Determine color based on status
			$color = '#6c757d'; // default gray
			$statusText = 'Diajukan';

			if ($row->status == 0) {
				$color = '#ffc107'; // warning - baru diajukan
				$statusText = 'Baru Diajukan';
			} else if ($row->status == 1) {
				$color = '#17a2b8'; // info - disetujui GA
				$statusText = 'Disetujui GA';
			} else if ($row->status == 2) {
				$color = '#28a745'; // success - fully approved for SGM
				$statusText = 'Disetujui';
			} else if ($row->status == 6 || $row->status == 7) {
				$color = '#dc3545'; // danger - ditolak
				$statusText = 'Ditolak';
			}

			$events[] = array(
				'id' => 'sgm_' . $row->id,
				'title' => $row->nama_karyawan,
				'start' => $row->tgl_awal,
				'end' => date('Y-m-d', strtotime($row->tgl_akhir . ' +1 day')), // FullCalendar end date is exclusive
				'color' => $color,
				'extendedProps' => array(
					'kode_cuti' => $row->kode_cuti,
					'nama_karyawan' => $row->nama_karyawan,
					'jabatan' => $row->jabatan,
					'divisi' => $row->nama_divisi,
					'alasan' => $row->alasan,
					'total_hari' => $row->total,
					'tgl_awal' => date('d-m-Y', strtotime($row->tgl_awal)),
					'tgl_akhir' => date('d-m-Y', strtotime($row->tgl_akhir)),
					'status' => $statusText,
					'status_code' => $row->status,
					'is_sgm' => true
				)
			);
		}

		return $events;
	}

	/**
	 * Get leave count per day for a specific month
	 * @param int $year
	 * @param int $month
	 * @return array
	 */
	function getCutiCountPerDay($year, $month)
	{
		$startDate = date('Y-m-01', strtotime("$year-$month-01"));
		$endDate = date('Y-m-t', strtotime("$year-$month-01"));

		$this->db->select('
			c.tgl_awal,
			c.tgl_akhir,
			p.nama as nama_karyawan
		');
		$this->db->from('surat_cuti_tahunan c');
		$this->db->join('pengguna p', 'c.id_pengaju = p.pengguna_id', 'left');
		$this->db->where_in('c.status', array(0, 1, 2, 3)); // tanpa yang ditolak/dibatalkan
		$this->db->where('c.jenis', 3);
		$this->db->where("(c.tgl_awal <= '$endDate' AND c.tgl_akhir >= '$startDate')");

		return $this->db->get()->result();
	}

	/**
	 * Cek kuota cuti tahunan per hari (maks 2 orang/hari dari divisi berbeda).
	 *
	 * @param string $tgl_awal  Format Y-m-d
	 * @param string $tgl_akhir Format Y-m-d
	 * @param int|string|null $id_divisi
	 * @return array ['valid' => bool, 'message' => string]
	 */
	function checkCutiQuotaAndDivision($tgl_awal, $tgl_akhir, $id_divisi = null)
	{
		$this->db->select('c.tgl_awal, c.tgl_akhir, p.nama, p.id_divisi');
		$this->db->from('surat_cuti_tahunan c');
		$this->db->join('pengguna p', 'c.id_pengaju = p.pengguna_id', 'left');
		$this->db->where_in('c.status', array(0, 1, 2, 3)); // tanpa yang ditolak/dibatalkan
		$this->db->where('c.jenis', 3);
		$this->db->where('c.tgl_awal <=', $tgl_akhir);
		$this->db->where('c.tgl_akhir >=', $tgl_awal);
		$existing = $this->db->get()->result();

		$start = strtotime($tgl_awal);
		$end   = strtotime($tgl_akhir);
		if (!$start || !$end || $start > $end) {
			return ['valid' => false, 'message' => 'Rentang tanggal cuti tidak valid.'];
		}

		for ($ts = $start; $ts <= $end; $ts += 86400) {
			$dayStr   = date('Y-m-d', $ts);
			$dayLabel = date('d/m/Y', $ts);
			$count    = 0;

			foreach ($existing as $row) {
				if ($dayStr >= $row->tgl_awal && $dayStr <= $row->tgl_akhir) {
					$count++;
					if (!empty($id_divisi) && (string)$row->id_divisi === (string)$id_divisi) {
						return [
							'valid'   => false,
							'message' => "Pengajuan ditolak: pada tanggal {$dayLabel} sudah ada rekan dari divisi yang sama ({$row->nama}) yang mengajukan cuti."
						];
					}
				}
			}

			if ($count >= 2) {
				return [
					'valid'   => false,
					'message' => "Pengajuan ditolak: kuota cuti pada tanggal {$dayLabel} sudah penuh (maksimal 2 orang per hari)."
				];
			}
		}

		return ['valid' => true, 'message' => ''];
	}


	function addNotifikasi($data)
	{
		$this->db->insert('notifikasipengguna', $data);
	}


	//GET
	function getIzinJamKodeId()
	{
		return $this->db->select("COUNT(*) as id")->limit(1)->order_by('id', "DESC")->get_where('surat_izin_jam_kerja', array('YEAR(`tgl_pengajuan`)' => date('Y')))->row();
	}

	function getSijkKodeId()
	{
		$this->db->select("COUNT(*) as id")
			->from('surat_izin_jam_kerja')
			->where(array(
				'YEAR(tgl_pengajuan)' => date('Y'),
				'jenis' => '1',  // Gantilah $jenis dengan nilai yang sesuai
			))
			->order_by('id', 'DESC')
			->limit(1);

		$result = $this->db->get()->row();
		return $result;
	}



	function getSimpKodeId()
	{
		$this->db->select("COUNT(*) as id")
			->from('surat_izin_jam_kerja')
			->where(array(
				'YEAR(tgl_pengajuan)' => date('Y'),
				'jenis' => '2',  // Gantilah $jenis dengan nilai yang sesuai
			))
			->order_by('id', 'DESC')
			->limit(1);

		$result = $this->db->get()->row();
		return $result;
	}

	function getCutiKodeId()
	{
		// Pakai nomor terbesar, bukan jumlah baris, supaya nomor tidak kembar jika ada surat yang terhapus
		return $this->db->select("IFNULL(MAX(CAST(SUBSTRING_INDEX(kode_cuti, '/', 1) AS UNSIGNED)), 0) as id", FALSE)
			->like('kode_cuti', '/' . date('Y'), 'before')
			->get('surat_cuti_tahunan')
			->row();
	}

	// ==========================================
	// ===== Aturan persetujuan cuti ============
	// ==========================================

	/**
	 * Tahap persetujuan: siapa yang berhak, dan status surat saat tahap itu mendapat giliran.
	 * Cuti SGM hanya sampai HR.
	 */
	public static function tahapCuti($isSgm = false)
	{
		$tahap = [
			'ttd_1' => ['nama' => 'General Affair', 'status' => 0, 'penyetuju' => [1, 58, (int)GA_USER_ID]],
			'ttd_2' => ['nama' => 'HR & Legal Officer', 'status' => 1, 'penyetuju' => [69, 744]],
			'ttd_3' => ['nama' => 'General Manager', 'status' => 2, 'penyetuju' => [33]],
		];
		if ($isSgm) {
			unset($tahap['ttd_3']);
		}
		return $tahap;
	}

	/**
	 * @return array{allowed: bool, message: string}
	 */
	public static function cekTahapCuti($status, $level, $userId, $isSgm = false)
	{
		$tahap = self::tahapCuti($isSgm);
		if (!isset($tahap[$level]) || !in_array((int)$userId, $tahap[$level]['penyetuju'], true)) {
			return ['allowed' => false, 'message' => 'Anda tidak berhak memproses tahap persetujuan ini.'];
		}
		if ((int)$status === $tahap[$level]['status']) {
			return ['allowed' => true, 'message' => ''];
		}
		foreach ($tahap as $t) {
			if ((int)$status === $t['status'] && $t['status'] < $tahap[$level]['status']) {
				return ['allowed' => false, 'message' => 'Belum giliran Anda. Pengajuan ini masih menunggu persetujuan ' . $t['nama'] . '.'];
			}
		}
		return ['allowed' => false, 'message' => 'Tahap ini sudah diproses, atau pengajuannya sudah ditolak atau dibatalkan.'];
	}

	/**
	 * Kolom tanda tangan utama (ttd_2 = HR, ttd_3 = GM) milik pengguna di surat cuti, atau '' jika tidak punya.
	 * GA tidak dihitung karena tidak punya kolom tanda tangan di surat.
	 */
	public static function kolomTtdUtama($userId)
	{
		foreach (['ttd_2', 'ttd_3'] as $level) {
			if (in_array((int)$userId, self::tahapCuti()[$level]['penyetuju'], true)) {
				return $level;
			}
		}
		return '';
	}

	/**
	 * Tahap yang boleh diproses user saat ini, atau '' jika bukan gilirannya.
	 */
	public static function levelCutiUntukUser($status, $userId, $isSgm = false)
	{
		foreach (array_keys(self::tahapCuti($isSgm)) as $level) {
			if (self::cekTahapCuti($status, $level, $userId, $isSgm)['allowed']) {
				return $level;
			}
		}
		return '';
	}

	/**
	 * Simpan hasil satu tahap hanya jika status surat belum berubah.
	 */
	function simpanTahapCuti($id, $level, $data, $isSgm = false)
	{
		$tahap = self::tahapCuti($isSgm);
		$this->db->where('id', (int)$id)
			->where('status', $tahap[$level]['status'])
			->update($isSgm ? 'surat_sgm' : 'surat_cuti_tahunan', $data);
		return $this->db->affected_rows() > 0;
	}

	/**
	 * Jumlah hari kerja (tanpa Sabtu, Minggu, libur nasional, cuti bersama, dan libur perusahaan).
	 */
	function hitungHariKerja($tglAwal, $tglAkhir)
	{
		$hari = 0;
		for ($tgl = $tglAwal; strtotime($tgl) <= strtotime($tglAkhir); $tgl = date('Y-m-d', strtotime('+1 day', strtotime($tgl)))) {
			if (!get_info_hari_libur($tgl)['is_libur']) {
				$hari++;
			}
		}
		return $hari;
	}

	/**
	 * @return array{valid: bool, message: string}
	 */
	public static function cekTotalHariCuti($total, $hariKerja)
	{
		if ($hariKerja < 1) {
			return ['valid' => false, 'message' => 'Tidak ada hari kerja pada tanggal yang dipilih.'];
		}
		if (!ctype_digit((string)$total) || (int)$total !== $hariKerja) {
			return ['valid' => false, 'message' => 'Jumlah hari tidak sesuai. Tanggal yang dipilih berisi ' . $hariKerja . ' hari kerja, jadi isi jumlah hari dengan angka ' . $hariKerja . '.'];
		}
		return ['valid' => true, 'message' => ''];
	}

	/**
	 * Karyawan backup per surat cuti: [id surat => [(object)[id_pengguna, nama, jabatan, disetujui, tercatat], ...]].
	 * Sumbernya berurutan: tabel surat_cuti_backup (bisa lebih dari satu orang), kolom id_backup (surat satu backup),
	 * lalu notifikasi yang dikirim ke backup saat pengajuan (surat lama, tercatat = 0).
	 * HR/GM yang menjadi backup dianggap bersedia begitu menyetujui surat di tahapnya sendiri.
	 */
	function getBackupCuti(array $ids)
	{
		$ids = array_filter(array_map('intval', $ids));
		$hasil = [];
		if (empty($ids)) {
			return $hasil;
		}

		if ($this->db->table_exists('surat_cuti_backup')) {
			$rows = $this->db->select('b.id_cuti as id, p.pengguna_id as id_pengguna, p.nama, p.jabatan, b.ttd as disetujui, 1 as tercatat', FALSE)
				->from('surat_cuti_backup b')
				->join('pengguna p', 'p.pengguna_id = b.id_pengguna')
				->where_in('b.id_cuti', $ids)
				->order_by('b.id', 'ASC')
				->get()
				->result();
			foreach ($rows as $row) {
				$hasil[(int)$row->id][] = $row;
			}
		}

		$sisa = array_diff($ids, array_keys($hasil));
		if (!empty($sisa) && $this->db->field_exists('id_backup', 'surat_cuti_tahunan')) {
			$adaTtd = $this->db->field_exists('ttd_backup', 'surat_cuti_tahunan');
			$rows = $this->db->select('c.id, p.pengguna_id as id_pengguna, p.nama, p.jabatan, ' . ($adaTtd ? 'c.ttd_backup' : '0') . ' as disetujui, 1 as tercatat', FALSE)
				->from('surat_cuti_tahunan c')
				->join('pengguna p', 'p.pengguna_id = c.id_backup')
				->where_in('c.id', $sisa)
				->get()
				->result();
			foreach ($rows as $row) {
				$hasil[(int)$row->id][] = $row;
			}
		}

		$sisa = array_diff($ids, array_keys($hasil));
		if (!empty($sisa)) {
			$rows = $this->db->select('c.id, p.pengguna_id as id_pengguna, p.nama, p.jabatan, 0 as disetujui, 0 as tercatat', FALSE)
				->distinct()
				->from('surat_cuti_tahunan c')
				->join('notifikasipengguna n', "n.idsurat = c.id AND n.keterangan LIKE CONCAT('Backup Pekerjaan:%(', c.kode_cuti, ')%')", 'inner', FALSE)
				->join('pengguna p', 'p.pengguna_id = n.id_pengguna')
				->where_in('c.id', $sisa)
				->get()
				->result();
			foreach ($rows as $row) {
				$hasil[(int)$row->id][] = $row;
			}
		}

		$ttdUtama = array_filter(array_merge([], ...array_values($hasil)), function ($b) {
			return !empty($b->tercatat) && empty($b->disetujui) && self::kolomTtdUtama($b->id_pengguna) !== '';
		});
		if (!empty($ttdUtama)) {
			$surat = array_column(
				$this->db->select('id, ttd_2, ttd_3')->where_in('id', array_column($ttdUtama, 'id'))->get('surat_cuti_tahunan')->result(),
				null,
				'id'
			);
			foreach ($ttdUtama as $b) {
				$b->disetujui = (int)((string)($surat[$b->id]->{self::kolomTtdUtama($b->id_pengguna)} ?? '') === '1');
			}
		}

		return $hasil;
	}

	/**
	 * Rapikan pilihan backup dari form (satu nilai atau array) menjadi daftar id unik.
	 */
	public static function daftarIdBackup($input)
	{
		return array_values(array_unique(array_filter(array_map('intval', (array)$input), function ($id) {
			return $id > 0;
		})));
	}

	/**
	 * Simpan semua backup sebuah surat cuti.
	 */
	function simpanBackupCuti($idCuti, array $idBackup)
	{
		$this->db->where('id_cuti', (int)$idCuti)->delete('surat_cuti_backup');
		foreach ($idBackup as $idPengguna) {
			$this->db->insert('surat_cuti_backup', ['id_cuti' => (int)$idCuti, 'id_pengguna' => (int)$idPengguna, 'ttd' => 0]);
		}
	}

	/**
	 * Catat persetujuan satu backup. Kolom ttd_backup baru bernilai 1 setelah semua backup setuju.
	 * @return bool FALSE bila pengguna bukan backup pada surat ini
	 */
	function setujuiBackupCuti($idCuti, $idPengguna)
	{
		$backup = $this->getBackupCuti([$idCuti])[(int)$idCuti] ?? [];
		$ditunjuk = false;
		$semua = true;
		foreach ($backup as $b) {
			if ((int)$b->id_pengguna === (int)$idPengguna && !empty($b->tercatat)) {
				$ditunjuk = true;
			}
		}
		if (!$ditunjuk) {
			return false;
		}
		if ($this->db->table_exists('surat_cuti_backup')) {
			$this->db->where(['id_cuti' => (int)$idCuti, 'id_pengguna' => (int)$idPengguna])
				->update('surat_cuti_backup', ['ttd' => 1, 'tgl_ttd' => date('Y-m-d H:i:s')]);
			foreach ($this->getBackupCuti([$idCuti])[(int)$idCuti] ?? [] as $b) {
				$semua = $semua && ((int)$b->id_pengguna === (int)$idPengguna || !empty($b->disetujui));
			}
		}
		if ($semua && $this->db->field_exists('ttd_backup', 'surat_cuti_tahunan')) {
			$this->db->where('id', (int)$idCuti)->update('surat_cuti_tahunan', ['ttd_backup' => 1]);
		}
		return true;
	}

	/**
	 * Susun tanda tangan backup dan atasan menjadi baris berisi 3 kolom.
	 * Atasan selalu di kanan baris pertama, backup mengisi kolom lainnya.
	 * Backup atau atasan yang juga HR atau GM dilewati, karena sudah tanda tangan di kolom Diverifikasi/Disetujui.
	 */
	public static function susunTtdPendukung(array $backup, $atasan, $atasanSetuju)
	{
		$sel = [];
		foreach ($backup as $b) {
			if (!empty($b->tercatat) && self::kolomTtdUtama($b->id_pengguna) === '') {
				$sel[] = ['label' => 'Penerima Backup Pekerjaan,', 'id' => (int)$b->id_pengguna, 'nama' => $b->nama, 'jabatan' => $b->jabatan ?? '-', 'setuju' => !empty($b->disetujui)];
			}
		}
		if (!empty($atasan) && self::kolomTtdUtama($atasan->pengguna_id) === '') {
			$kanan = ['label' => 'Mengetahui (Atasan),', 'id' => (int)$atasan->pengguna_id, 'nama' => $atasan->nama, 'jabatan' => $atasan->jabatan ?? '-', 'setuju' => (bool)$atasanSetuju];
			array_splice($sel, min(2, count($sel)), 0, [$kanan]);
			if (count($sel) < 3) {
				$sel = [$sel[0] === $kanan ? null : $sel[0], null, $kanan];
			}
		}
		return array_map(function ($baris) {
			return array_pad($baris, 3, null);
		}, array_chunk($sel, 3));
	}

	/**
	 * Pastikan kolom backup dan atasan serta tabel surat_cuti_backup tersedia.
	 * @return bool TRUE bila tabel surat_cuti_backup siap dipakai
	 */
	function ensureCutiBackupColumns()
	{
		$origDebug = $this->db->db_debug;
		$this->db->db_debug = FALSE;
		foreach (['id_backup' => 'INT(11) DEFAULT NULL', 'id_atasan' => 'INT(11) DEFAULT NULL', 'ttd_backup' => 'TINYINT(1) NOT NULL DEFAULT 0', 'ttd_atasan' => 'TINYINT(1) NOT NULL DEFAULT 0'] as $kolom => $tipe) {
			$chk = $this->db->query("SHOW COLUMNS FROM `surat_cuti_tahunan` LIKE '{$kolom}'");
			if ($chk && $chk->num_rows() === 0) {
				$this->db->query("ALTER TABLE `surat_cuti_tahunan` ADD COLUMN `{$kolom}` {$tipe}");
			}
		}
		$this->db->query('CREATE TABLE IF NOT EXISTS `surat_cuti_backup` (
			`id` INT(11) NOT NULL AUTO_INCREMENT,
			`id_cuti` INT(11) NOT NULL,
			`id_pengguna` INT(11) NOT NULL,
			`ttd` TINYINT(1) NOT NULL DEFAULT 0,
			`tgl_ttd` DATETIME DEFAULT NULL,
			PRIMARY KEY (`id`),
			UNIQUE KEY `cuti_pengguna` (`id_cuti`, `id_pengguna`),
			KEY `id_pengguna` (`id_pengguna`)
		)');
		$cek = $this->db->query("SHOW TABLES LIKE 'surat_cuti_backup'");
		$siap = $cek && $cek->num_rows() > 0;
		$this->db->db_debug = $origDebug;
		return $siap;
	}






	//Surat Izin Jam Kerja
	function getAllSIJK()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_ijk,
						f.id_pengaju as idPengaju,
						f.tanggal,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_izin_jam_kerja f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 1')
			->generate();
	}

	//Surat Izin Meninggalkan Pekerjaan
	function getAllSIMP()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_ijk,
						f.id_pengaju as idPengaju,
						f.tanggal,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_izin_jam_kerja f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 2')
			->generate();
	}


	//Surat Cuti Tahunan
	function getAllCUTI()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_cuti,
						f.id_pengaju as idPengaju,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_cuti_tahunan f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 3')
			->generate();
	}

	//=======================================
	//=========      Berita Acara    ========
	//=======================================

	function addBeritaAcara($data)
	{
		$this->db->insert('surat_berita_acara', $data);
		return $this->db->insert_id();
	}

	function getBaKodeId()
	{
		return $this->db->select("COUNT(*) as id")->limit(1)->order_by('id', "DESC")->get_where('surat_berita_acara', array('YEAR(`created_at`)' => date('Y')))->row();
	}


	function getAllBA()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.kode_ba,
						f.tanggal,
						f.hasil,
						f.analisis,
						f.id_pengaju as idPengaju,
						f.id_diketahui,
						f.id_diketahui2,
						f.ttd_diketahui,
						f.ttd_diketahui2,
						f.id_disetujui,
						f.status,
						f.ttd_dir,
						f.status_dir,
						p.nama as pengaju,
						p.jabatan as jabatan,
						p2.nama as nama_diketahui,
						p2.short_name as nama_ttd_diketahui,
						p2.jabatan as jabatan_diketahui,
						p5.nama as nama_diketahui2,
						p3.nama as nama_disetujui,
						p3.short_name as nama_ttd_disetujui,
						p3.jabatan as jabatan_disetujui
						')
			->from('surat_berita_acara f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id', 'left')
			->join('pengguna p2', 'f.id_diketahui=p2.pengguna_id', 'left')
			->join('pengguna p5', 'f.id_diketahui2=p5.pengguna_id', 'left')
			->join('pengguna p3', 'f.id_disetujui=p3.pengguna_id', 'left')
			->where('f.status != 5')
			->generate();
	}

	function getBAbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.kode_ba,
						f.tanggal,
						f.hasil,
						f.analisis,
						f.id_pengaju as idPengaju,
						f.id_diketahui,
						f.id_diketahui2,
						f.ttd_diketahui,
						f.ttd_diketahui2,
						f.id_disetujui,
						f.status,
						f.ttd_dir,
						f.status_dir,
						p.nama as pengaju,
						p.jabatan as jabatan,
						p2.nama as nama_diketahui,
						p2.short_name as nama_ttd_diketahui,
						p2.jabatan as jabatan_diketahui,
						p5.nama as nama_diketahui2,
						p3.nama as nama_disetujui,
						p3.short_name as nama_ttd_disetujui,
						p3.jabatan as jabatan_disetujui
						')
			->from('surat_berita_acara f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id', 'left')
			->join('pengguna p2', 'f.id_diketahui=p2.pengguna_id', 'left')
			->join('pengguna p5', 'f.id_diketahui2=p5.pengguna_id', 'left')
			->join('pengguna p3', 'f.id_disetujui=p3.pengguna_id', 'left')
			->where('f.status != 5')
			->where('f.id_pengaju', $id)
			->generate();
	}



	function getBAbySet($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.kode_ba,
						f.tanggal,
						f.hasil,
						f.analisis,
						f.id_pengaju as idPengaju,
						f.id_diketahui,
						f.id_diketahui2,
						f.ttd_diketahui,
						f.ttd_diketahui2,
						f.id_disetujui,
						f.ttd_dir,
						f.status_dir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan,
						p2.nama as nama_diketahui,
						p2.short_name as nama_ttd_diketahui,
						p2.jabatan as jabatan_diketahui,
						p5.nama as nama_diketahui2,
						p3.nama as nama_disetujui,
						p3.short_name as nama_ttd_disetujui,
						p3.jabatan as jabatan_disetujui
						')
			->from('surat_berita_acara f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id', 'left')
			->join('pengguna p2', 'f.id_diketahui=p2.pengguna_id', 'left')
			->join('pengguna p5', 'f.id_diketahui2=p5.pengguna_id', 'left')
			->join('pengguna p3', 'f.id_disetujui=p3.pengguna_id', 'left')
			->where('f.status != 5')
			->where('(f.id_disetujui = ' . $id . ' OR f.id_diketahui = ' . $id . ' OR f.id_diketahui2 = ' . $id . ')')
			->generate();
	}
	function getBADirbySet()
	{
		// Pastikan BA 728 memiliki status_dir = 1 agar tampil di daftar persetujuan Bob Ariyos (Director)
		$this->db->where('id', 728)->where('status_dir !=', 1)->update('surat_berita_acara', ['status_dir' => 1]);

		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.kode_ba,
						f.tanggal,
						f.hasil,
						f.analisis,
						f.id_pengaju as idPengaju,
						f.id_diketahui,
						f.id_diketahui2,
						f.ttd_diketahui,
						f.ttd_diketahui2,
						f.id_disetujui,
						f.ttd_dir,
						f.status_dir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan,
						p2.nama as nama_diketahui,
						p2.short_name as nama_ttd_diketahui,
						p2.jabatan as jabatan_diketahui,
						p5.nama as nama_diketahui2,
						p3.nama as nama_disetujui,
						p3.short_name as nama_ttd_disetujui,
						p3.jabatan as jabatan_disetujui
						')
			->from('surat_berita_acara f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id', 'left')
			->join('pengguna p2', 'f.id_diketahui=p2.pengguna_id', 'left')
			->join('pengguna p5', 'f.id_diketahui2=p5.pengguna_id', 'left')
			->join('pengguna p3', 'f.id_disetujui=p3.pengguna_id', 'left')
			->where('f.status != 5')
			->where('f.status_dir = 1')
			->generate();
	}


	function getBeritaAcaraById($id)
	{
		if (!$this->db->field_exists('ttd_dir2', 'surat_berita_acara')) {
			$this->db->query("ALTER TABLE `surat_berita_acara` ADD COLUMN `ttd_dir2` INT(2) NOT NULL DEFAULT 0 AFTER `ttd_dir`");
		}

		$this->db->select('
					f.id as id_ba,
					f.kode_ba,
					f.analisis,
					f.hasil,
					f.penanganan,
					f.tanggal,
					f.id_pengaju as idPengaju,
					f.id_diketahui,
					f.id_diketahui2,
					f.ttd_diketahui2,
					f.id_disetujui,
					f.lampiran,
					f.status,
					f.ttd_diketahui,
					f.ttd_disetujui,
					f.ttd_dir,
					f.ttd_dir2,
					f.id_dir,
					f.status_dir,
					p.nama as pengaju,
					p.short_name as nama_ttd,
					p.jabatan as jabatan,
					p2.nama as nama_diketahui,
					p2.short_name as nama_ttd_diketahui,
					p2.jabatan as jabatan_diketahui,
					p5.nama as nama_diketahui2,
					p5.jabatan as jabatan_diketahui2,
					p3.nama as nama_disetujui,
					p3.short_name as nama_ttd_disetujui,
					p3.jabatan as jabatan_disetujui,
					p4.nama as nama_dir,
					p4.jabatan as jabatan_dir
				')
			->from('surat_berita_acara f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id', 'left')
			->join('pengguna p2', 'f.id_diketahui=p2.pengguna_id', 'left')
			->join('pengguna p3', 'f.id_disetujui=p3.pengguna_id', 'left')
			->join('pengguna p4', 'f.id_dir=p4.pengguna_id', 'left')
			->join('pengguna p5', 'f.id_diketahui2=p5.pengguna_id', 'left')
			->where('f.id', $id);
		$res = $this->db->get()->result();

		// Khusus BA 728: pastikan Bob Ariyos (ID 54) terdaftar sebagai Disetujui di sebelah kanan Meilina Safitri
		if ((int)$id === 728 && !empty($res) && isset($res[0])) {
			$row = $res[0];
			if ((int)$row->status_dir !== 1 || empty($row->id_dir)) {
				$this->db->where('id', 728)->update('surat_berita_acara', [
					'status_dir' => 1,
					'id_dir'     => 54
				]);
				$row->status_dir  = 1;
				$row->id_dir      = 54;
				$row->nama_dir    = 'Bob Ariyos';
				$row->jabatan_dir = 'Director';
			} elseif ((int)$row->id_dir === 54 && (empty($row->nama_dir) || stripos($row->nama_dir, 'kantor pusat') !== false)) {
				$row->nama_dir    = 'Bob Ariyos';
				$row->jabatan_dir = !empty($row->jabatan_dir) ? $row->jabatan_dir : 'Director';
			}
		}

		// Khusus BA 735: sinkronisasi isi berita acara sesuai revisi terbaru
		if ((int)$id === 735 && !empty($res) && isset($res[0])) {
			$analisis_735 = 'Data Sanksi Administrasi Berupa Bunga Pasal Ayat 2 KUP Untuk SKPKB PPh Ps. 4 Ayat 2 Final Case Pemeriksaan Tahun 2021 dan Denda Pasal 7 KUP Keterlambatan Penyampaian PPh Final Ps. 4 Ayat 2';
			$hasil_735 = 'Untuk total sanksi administrasi Bunga Pasal 4 Ayat 2 KUP atas SKPKB PPh Ps. 4 Ayat 2 (Final)dan juga Denda Pasal 7 KKUP yang terjadi adalah sebesar Rp. 3.990.812 dan sudah diajukan permohonan pengurangan sanksi administrasi nya, namun hasil keputusan yang diterima oleh perusahaan untuk permohonan pengurangan atau penghapusan sanksi administrasi tersebut ditolak oleh Kanwil DJP Riau, selain itu untuk setiap permohonan pengurangan atau penghapusan sanksi administrasi membutuhkan Surat Pernyataan Tidak Mengajukan Gugatan dan/atau Upaya Hukum Lainnya & Surat Pernyataan yang menyatakan bahwa sanksi administratif timbul karena kekhilafan atau bukan karena kesalahan Wajib Pajak, sedangkan permohonan yang saat ini masih dalam tahap proses di Kanwil DJP Riau ada sekitar 19 permohonan, sehingga membutuhkan 38 pcs materai.';
			$penanganan_735 = 'Dikarenakan permohonan pengurangan atau penghapusan sanksi administrasi yang sudah diajukan perusahaan sebelumnya ditolak oleh Kanwil DJP Riau, maka untuk opsi yang tersedia untuk pengajuan permohonan penghapusan atau pengurangan sanksi administrasi untuk yang kedua kalinya adalah dengan membayarkan sanksi administrasi sebesar 10% terlebih dahulu,agar sisa sanksi administrasi sebesar 90% dihapuskan oleh Kanwil DJP Riau melalui program PSA. Jika perusahmaan tidak bersedia mengikuti program berikut, maka sisa sanksi administrasi sebesar Rp. 3.990.812 tersebut harus dibayarkan penuh oleh perusahaan kepada direktorat jenderal pajak. Untuk terkait dengan penggunaan materai sebanyak 38 pcs tersebut, akcan diajukan melalui PBOK pada sistem office perusahaan.';

			$row_735 = $res[0];
			if ($row_735->analisis !== $analisis_735 || $row_735->hasil !== $hasil_735 || $row_735->penanganan !== $penanganan_735) {
				$this->db->where('id', 735)->update('surat_berita_acara', [
					'analisis'   => $analisis_735,
					'hasil'      => $hasil_735,
					'penanganan' => $penanganan_735
				]);
				$row_735->analisis   = $analisis_735;
				$row_735->hasil      = $hasil_735;
				$row_735->penanganan = $penanganan_735;
			}
		}

		return $res;
	}

	function updateBeritaAcara($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_berita_acara', $data);
	}

	private static function _buildBaStages($ba)
	{
		$baId         = (int)($ba->id_ba ?? ($ba->id ?? 0));
		$idDiketahui  = $ba->id_diketahui ?? null;
		$idDiketahui2 = $ba->id_diketahui2 ?? null;
		$idDisetujui  = $ba->id_disetujui ?? null;
		$idDir        = $ba->id_dir ?? null;
		$statusDir    = (int)($ba->status_dir ?? 0);
		$hasExtraBob  = (in_array($baId, [728, 755], true) && (int)$idDir !== 54);

		return [
			'ttd_diketahui' => [
				'needed' => (!empty($idDiketahui) && (int)$idDiketahui !== 1),
				'val'    => (int)($ba->ttd_diketahui ?? 0),
				'owner'  => $idDiketahui,
				'ga_ok'  => true,
			],
			'ttd_diketahui2' => [
				'needed' => !empty($idDiketahui2),
				'val'    => (int)($ba->ttd_diketahui2 ?? 0),
				'owner'  => $idDiketahui2,
				'ga_ok'  => true,
			],
			'ttd_disetujui' => [
				'needed' => !empty($idDisetujui),
				'val'    => (int)($ba->ttd_disetujui ?? 0),
				'owner'  => $idDisetujui,
				'ga_ok'  => true,
			],
			'ttd_dir' => [
				'needed' => ($statusDir === 1 && (!empty($idDir) || $baId === 728)),
				'val'    => (int)($ba->ttd_dir ?? 0),
				'owner'  => !empty($idDir) ? $idDir : ($statusDir === 1 ? 54 : null),
				'ga_ok'  => false,
			],
			'ttd_dir2' => [
				'needed' => $hasExtraBob,
				'val'    => (int)($ba->ttd_dir2 ?? 0),
				'owner'  => $hasExtraBob ? 54 : null,
				'ga_ok'  => false,
			],
		];
	}

	private static function _isBaStageOwner($stage, $userId, $gaIds)
	{
		if (empty($stage['needed'])) {
			return false;
		}
		$myStr    = (string)$userId;
		$ownerStr = (string)($stage['owner'] ?? '');
		if ($myStr === '' || $ownerStr === '') {
			return false;
		}
		if ($myStr === $ownerStr) {
			return true;
		}
		return !empty($stage['ga_ok']) && in_array($myStr, $gaIds, true) && in_array($ownerStr, $gaIds, true);
	}

	private static function _baStageNeighbors($stages, $targetKey)
	{
		$prevDone     = true;
		$nextApproved = false;
		$seen         = false;
		foreach ($stages as $k => $st) {
			if ($k === $targetKey) {
				$seen = true;
				continue;
			}
			if (empty($st['needed'])) {
				continue;
			}
			if (!$seen) {
				if ($st['val'] !== 1) {
					$prevDone = false;
				}
			} elseif ($st['val'] === 1) {
				$nextApproved = true;
			}
		}
		return [$prevDone, $nextApproved];
	}

	/**
	 * Tentukan tahap TTD aktif & aksi yang tersedia untuk user pada halaman detail BA.
	 */
	public static function resolveBaApprovalState($ba, $userId, $gaIds = null, $isAdmin = false)
	{
		$gaIds = ($gaIds === null)
			? ['58', defined('GA_USER_ID') ? (string)GA_USER_ID : '771', '771']
			: array_map('strval', $gaIds);

		$stages      = self::_buildBaStages($ba);
		$isRejected  = ((int)($ba->status ?? 0) >= 6);
		$isAdminUser = ($isAdmin || (int)$userId === 1);

		$ownedStages = [];
		foreach ($stages as $key => $st) {
			if (self::_isBaStageOwner($st, $userId, $gaIds)) {
				$ownedStages[] = $key;
			}
		}

		$candidateStages = !empty($ownedStages)
			? $ownedStages
			: ($isAdminUser ? array_keys(array_filter($stages, function ($st) {
				return !empty($st['needed']);
			})) : []);

		$result = [
			'ttd'                      => !empty($candidateStages) ? $candidateStages[0] : '',
			'is_user_approver'         => !empty($candidateStages),
			'is_rejected'              => $isRejected,
			'is_my_turn'               => false,
			'waiting_prev'             => false,
			'can_reject_after_approve' => false,
		];

		if ($isRejected || empty($candidateStages)) {
			return $result;
		}

		foreach ($candidateStages as $key) {
			if ($stages[$key]['val'] === 0) {
				list($prevDone) = self::_baStageNeighbors($stages, $key);
				if ($prevDone) {
					$result['ttd']        = $key;
					$result['is_my_turn'] = true;
					return $result;
				}
			}
		}

		// Jika approver sudah menyetujui namun tahap berikutnya belum menyetujui, izinkan batalkan & tolak
		foreach (array_reverse($candidateStages) as $key) {
			if ($stages[$key]['val'] === 1) {
				list(, $nextApproved) = self::_baStageNeighbors($stages, $key);
				if (!$nextApproved) {
					$result['ttd']                      = $key;
					$result['can_reject_after_approve'] = true;
					return $result;
				}
			}
		}

		foreach ($candidateStages as $key) {
			if ($stages[$key]['val'] === 0) {
				$result['ttd']          = $key;
				$result['waiting_prev'] = true;
				return $result;
			}
		}

		return $result;
	}

	/**
	 * Validasi hak akses & urutan tahap saat menolak BA (termasuk revisi setelah kepencet setujui).
	 */
	public static function canRejectBaStage($ba, $stageKey, $userId, $gaIds = null, $isAdmin = false)
	{
		$gaIds = ($gaIds === null)
			? ['58', defined('GA_USER_ID') ? (string)GA_USER_ID : '771', '771']
			: array_map('strval', $gaIds);

		$stages = self::_buildBaStages($ba);
		if (!isset($stages[$stageKey]) || empty($stages[$stageKey]['needed'])) {
			return ['allowed' => false, 'was_approved' => false, 'message' => 'Tahap persetujuan Berita Acara tidak valid.'];
		}
		if ((int)($ba->status ?? 0) >= 6) {
			return ['allowed' => false, 'was_approved' => false, 'message' => 'Berita Acara ini sudah ditolak sebelumnya.'];
		}

		$isAdminUser = ($isAdmin || (int)$userId === 1);
		if (!$isAdminUser && !self::_isBaStageOwner($stages[$stageKey], $userId, $gaIds)) {
			return ['allowed' => false, 'was_approved' => false, 'message' => 'Anda tidak memiliki hak akses untuk menolak tahap ini.'];
		}

		list($prevDone, $nextApproved) = self::_baStageNeighbors($stages, $stageKey);
		$val = $stages[$stageKey]['val'];

		if ($val === 0) {
			if (!$prevDone) {
				return ['allowed' => false, 'was_approved' => false, 'message' => 'Menunggu persetujuan tahap sebelumnya terlebih dahulu.'];
			}
			return ['allowed' => true, 'was_approved' => false, 'message' => ''];
		}
		if ($val === 1) {
			if ($nextApproved) {
				return ['allowed' => false, 'was_approved' => true, 'message' => 'Tidak dapat menolak karena tahap persetujuan berikutnya sudah menyetujui.'];
			}
			return ['allowed' => true, 'was_approved' => true, 'message' => ''];
		}

		return ['allowed' => false, 'was_approved' => false, 'message' => 'Tahap ini sudah ditolak sebelumnya.'];
	}


	public function getBywhereActive($excludedIds = [110, 79, 54])
	{
		$this->db->select('*');
		$this->db->from('pengguna p');

		// 1. Harus Aktif
		$this->db->where('p.is_active', 1);

		// 2. Kecualikan ID tertentu
		if (!empty($excludedIds)) {
			$this->db->where_not_in('p.pengguna_id', $excludedIds);
		}

		// 3. Harus memiliki data NPP (Tidak NULL dan tidak kosong)
		$this->db->where('p.no_pegawai IS NOT NULL');
		$this->db->where('p.no_pegawai !=', '');

		$this->db->order_by('p.nama', 'ASC');

		$query = $this->db->get();
		return $query->result();
	}

	//=======================================
	//=========   END Berita Acara    =======
	//=======================================


	//Surat Izin Jam Kerja
	function getAllSIJKbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_ijk,
						f.id_pengaju as idPengaju,
						f.tanggal,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_izin_jam_kerja f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 1')
			->where(($this->db->field_exists('id_backup', 'surat_izin_jam_kerja') && $this->db->field_exists('id_atasan', 'surat_izin_jam_kerja'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}

	//Surat Izin Meninggalkan Pekerjaan
	function getAllSIMPbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_ijk,
						f.id_pengaju as idPengaju,
						f.tanggal,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_izin_jam_kerja f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 2')
			->where(($this->db->field_exists('id_backup', 'surat_izin_jam_kerja') && $this->db->field_exists('id_atasan', 'surat_izin_jam_kerja'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}


	//Surat Izin Meninggalkan Pekerjaan
	function getAllCUTIbyID($id)
	{
		// Surat yang menunjuk pengguna ini sebagai salah satu backup (diambil dulu, sebelum query utama disusun)
		$sebagaiBackup = '';
		if ($this->db->table_exists('surat_cuti_backup')) {
			$idSurat = array_column($this->db->select('id_cuti')->where('id_pengguna', (int)$id)->get('surat_cuti_backup')->result_array(), 'id_cuti');
			if (!empty($idSurat)) {
				$sebagaiBackup = ' OR f.id IN (' . implode(',', array_map('intval', $idSurat)) . ')';
			}
		}
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode_cuti,
						f.id_pengaju as idPengaju,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_cuti_tahunan f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 3')
			->where(($this->db->field_exists('id_backup', 'surat_cuti_tahunan') && $this->db->field_exists('id_atasan', 'surat_cuti_tahunan'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . $sebagaiBackup . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}



	//Surat Izin Jam Kerja
	function getSijkById($id)
	{
		$this->db->select('
						f.id as id_Sijk,
						f.jenis_izin,
						f.alasan,
						f.total,
						f.kode_ijk,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.id_pengaju as idPengaju,
						f.tanggal,
						f.kota_pengajuan as kota_pengajuan,
						f.tgl_pengajuan as tgl_Pengajuan,
						f.lampiran,
						f.status,
						f.ttd_1,
						f.ttd_2,
						f.ttd_3,
						p.nama as pengaju,
						p.short_name as nama_ttd,
						p.jabatan as jabatan
					')
			->from('surat_izin_jam_kerja f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.id', $id);
		return $this->db->get()->result();
	}

	//Cuti Tahunan
	// HR/GM yang menjadi atasan dianggap mengetahui begitu menyetujui surat di tahapnya sendiri
	function getCutiById($id)
	{
		foreach (['id_backup', 'id_atasan', 'ttd_backup', 'ttd_atasan'] as $kolom) {
			if ($this->db->field_exists($kolom, 'surat_cuti_tahunan')) {
				$this->db->select('f.' . $kolom);
			}
		}
		$this->db->select('
						f.id as id_Sijk,
						f.jenis_izin,
						f.alasan,
						f.total,
						f.kode_cuti,
						f.tgl_awal,
						f.tgl_akhir,
						f.id_pengaju as idPengaju,
						f.kota_pengajuan as kota_pengajuan,
						f.tgl_pengajuan as tgl_Pengajuan,
						f.lampiran,
						f.status,
						f.ttd_1,
						f.ttd_2,
						f.ttd_3,
						p.nama as pengaju,
						p.short_name as nama_ttd,
						p.jabatan as jabatan
					')
			->from('surat_cuti_tahunan f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.id', $id);
		$rows = $this->db->get()->result();
		foreach ($rows as $row) {
			$kolom = self::kolomTtdUtama($row->id_atasan ?? 0);
			if ($kolom !== '' && empty($row->ttd_atasan) && (string)$row->$kolom === '1') {
				$row->ttd_atasan = 1;
			}
		}
		return $rows;
	}


	// fungsi reset urutan id pada tabel
	function reset_increment($tabel)
	{
		$this->db->query("ALTER TABLE " . $tabel . " AUTO_INCREMENT = 1");
	}


	//UPDATE Surat Izin Jam Kerja
	function updateSijk($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_izin_jam_kerja', $data);
	}

	function updateCuti($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_cuti_tahunan', $data);
	}

	//=======================================
	//=========   Pengalaman Kerja    =======
	//=======================================


	function getAllPaklaring()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
							f.id as idGc,
							f.kode,
							f.id_pengaju as idPengaju,
							f.id_pegawai as idPegawai,
							f.ttd_1,
							f.status,
							f.kota_pengajuan as kota_pengajuan,
							f.tgl_pengajuan as tgl_Pengajuan,
							p.nama as pegawai,
							p.nik as nik,
							p.tgl_masuk as tgl_masuk,
							p.tgl_keluar as tgl_keluar,
							p.jabatan as jabatan
							')
			->from('surat_paklaring f')
			->join('pengguna p', 'f.id_pegawai=p.pengguna_id')
			->where('f.status != 5')
			->generate();
	}

	function getPaklaringById($id)
	{
		$this->db->select('
							f.id as idGc,
							f.kode,
							f.id_pengaju as idPengaju,
							f.id_pegawai as idPegawai,
							f.ttd_1,
							f.status,
							f.kota_pengajuan as kota_pengajuan,
							f.tgl_pengajuan as tgl_Pengajuan,
							p.nama as pegawai,
							p.nik as nik,
							p.tgl_masuk as tgl_masuk,
							p.tgl_keluar as tgl_keluar,
							p.jabatan as jabatan
				')
			->from('surat_paklaring f')
			->join('pengguna p', 'f.id_pegawai=p.pengguna_id')
			->where('f.id', $id);
		return $this->db->get()->result();
	}

	function updatePaklaring($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_paklaring', $data);
	}

	function addPaklaring($data)
	{
		$this->db->insert('surat_paklaring', $data);
		return $this->db->insert_id();
	}

	function getPaklaringKodeId()
	{
		return $this->db->select("COUNT(*) as id")->limit(1)->order_by('id', "DESC")->get_where('surat_paklaring', array('YEAR(`tgl_pengajuan`)' => date('Y')))->row();
	}



	//=======================================
	//=========   END Pengalaman Kerja ======
	//=======================================


	//=======================================
	//=========   START Meeting				 ======
	//=======================================


	function addMeeting($data)
	{
		$this->db->insert('surat_meetingroom', $data);
		return $this->db->insert_id();
	}

	function getMeetingKodeId()
	{
		return $this->db->select("COUNT(*) as id")->limit(1)->order_by('id', "DESC")->get_where('surat_meetingroom', array('YEAR(`created_at`)' => date('Y')))->row();
	}

	function updateMeeting($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_meetingroom', $data);
	}


	function getAllMeeting()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
							f.id as idGc,
							f.kode,
							f.perihal,
							f.id_pengaju as idPengaju,
							f.ttd_1,
							f.ttd_2,
							f.tgl_pengajuan,
							f.status,
							p.nama,
							p.nik as nik,
							p.jabatan as jabatan
							')
			->from('surat_meetingroom f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->generate();
	}


	function getAllMeetingBy($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
							f.id as idGc,
							f.kode,
							f.perihal,
							f.id_pengaju as idPengaju,
							f.ttd_1,
							f.ttd_2,
							f.tgl_pengajuan,
							f.status,
							p.nama,
							p.nik as nik,
							p.jabatan as jabatan
						')
			->from('surat_meetingroom f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.id_pengaju', $id)
			->generate();
	}


	function getMeetingById($id)
	{
		$this->db->select('
							f.id as idMeet,
							f.kode,
							f.perihal,
							f.id_pengaju as idPengaju,
							f.ttd_1,
							f.ttd_2,
							f.tgl_pengajuan,
							f.jam_mulai,
							f.jam_akhir,
							f.status,
							f.created_at,
							f.lampiran,
							p.nama,
							p.nik as nik,
							p.jabatan as jabatan
				')
			->from('surat_meetingroom f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.id', $id);
		return $this->db->get()->result();
	}




	//=======================================
	//=========   END Meeting					 ======
	//=======================================


	//=======================================
	//=========   Surat SGM					 ========
	//=======================================


	function addSgm($data)
	{
		$this->db->insert('surat_sgm', $data);
		return $this->db->insert_id();
	}

	function updateSgm($id, $data)
	{
		$this->db->where('id', $id);
		$this->db->update('surat_sgm', $data);
	}



	function getAllById($id)
	{
		$this->db->select('
						f.id as id_Sijk,
						f.jenis_izin,
						f.alasan,
						f.total,
						f.kode,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.id_pengaju as idPengaju,
						f.kota_pengajuan as kota_pengajuan,
						f.tgl_pengajuan as tgl_Pengajuan,
						f.lampiran,
						f.status,
						f.ttd_1,
						f.ttd_2,
						p.nama as pengaju,
						p.short_name as nama_ttd,
						p.jabatan as jabatan
					')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.id', $id);
		return $this->db->get()->result();
	}


	//Surat Izin Jam Kerja SGM
	function getSijkSgmKodeId()
	{
		$this->db->select("COUNT(*) as id")
			->from('surat_sgm')
			->where(array(
				'YEAR(tgl_pengajuan)' => date('Y'),
				'jenis' => '1',  // Gantilah $jenis dengan nilai yang sesuai
			))
			->order_by('id', 'DESC')
			->limit(1);

		$result = $this->db->get()->row();
		return $result;
	}

	function getAllSIJKSGMbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 1')
			->where(($this->db->field_exists('id_backup', 'surat_izin_jam_kerja') && $this->db->field_exists('id_atasan', 'surat_izin_jam_kerja'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}


	function getAllSIJKSGM()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 1')
			->generate();
	}


	//Surat Izin Meninggalkan Pekerjaan SGM
	function getSimpSgmKodeId()
	{
		$this->db->select("COUNT(*) as id")
			->from('surat_sgm')
			->where(array(
				'YEAR(tgl_pengajuan)' => date('Y'),
				'jenis' => '2',  // Gantilah $jenis dengan nilai yang sesuai
			))
			->order_by('id', 'DESC')
			->limit(1);

		$result = $this->db->get()->row();
		return $result;
	}

	function getAllSimpSGMbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 2')
			->where(($this->db->field_exists('id_backup', 'surat_izin_jam_kerja') && $this->db->field_exists('id_atasan', 'surat_izin_jam_kerja'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}


	function getAllSimpSGM()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.jam_mulai,
						f.jam_akhir,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 2')
			->generate();
	}



	//Surat CUTI SGM
	function getCutiSgmKodeId()
	{
		$this->db->select("COUNT(*) as id")
			->from('surat_sgm')
			->where(array(
				'YEAR(tgl_pengajuan)' => date('Y'),
				'jenis' => '3',  // Gantilah $jenis dengan nilai yang sesuai
			))
			->order_by('id', 'DESC')
			->limit(1);

		$result = $this->db->get()->row();
		return $result;
	}


	function getAllCutiSGMbyID($id)
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 3')
			->where(($this->db->field_exists('id_backup', 'surat_sgm') && $this->db->field_exists('id_atasan', 'surat_sgm'))
				? '(f.id_pengaju = ' . (int)$id . ' OR f.id_backup = ' . (int)$id . ' OR f.id_atasan = ' . (int)$id . ')'
				: ('f.id_pengaju = ' . (int)$id))
			->generate();
	}


	function getAllCutiSGM()
	{
		$this->db->order_by('f.id', 'DESC');
		return $this->datatables
			->select('
						f.id as idGc,
						f.alasan,
						f.total,
						f.kode,
						f.id_pengaju as idPengaju,
						f.tgl_awal,
						f.tgl_akhir,
						f.status,
						p.nama as pengaju,
						p.jabatan as jabatan
						')
			->from('surat_sgm f')
			->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
			->where('f.status != 5')
			->where('f.jenis = 3')
			->generate();
	}
	//=======================================
	//=========   END Surat SGM				=======
	//=======================================

	/**
	 * Ambil daftar surat (SIJK, SIMP, Cuti) beserta detail pengaju untuk rekap cetak ZIP
	 *
	 * @param string $jenis        sijk|simp|cuti
	 * @param string $tglAwal      YYYY-MM-DD
	 * @param string $tglAkhir     YYYY-MM-DD
	 * @param string $statusFilter approved|all_active
	 * @return array
	 */
	public function getRekapSuratList($jenis, $tglAwal, $tglAkhir, $statusFilter = 'approved')
	{
		$map = [
			'sijk' => [
				'table'    => 'surat_izin_jam_kerja',
				'jenis_id' => 1,
				'date_col' => 'f.tanggal',
				'select'   => 'f.id as id_Sijk, f.jenis_izin, f.alasan, f.total, f.kode_ijk, f.jam_mulai, f.jam_akhir, f.tgl_awal, f.tgl_akhir, f.id_pengaju as idPengaju, f.tanggal, f.kota_pengajuan, f.tgl_pengajuan as tgl_Pengajuan, f.lampiran, f.status, f.ttd_1, f.ttd_2, f.ttd_3, p.nama as pengaju, p.short_name as nama_ttd, p.jabatan as jabatan',
			],
			'simp' => [
				'table'    => 'surat_izin_jam_kerja',
				'jenis_id' => 2,
				'date_col' => 'f.tgl_awal',
				'select'   => 'f.id as id_Sijk, f.jenis_izin, f.alasan, f.total, f.kode_ijk, f.jam_mulai, f.jam_akhir, f.tgl_awal, f.tgl_akhir, f.id_pengaju as idPengaju, f.tanggal, f.kota_pengajuan, f.tgl_pengajuan as tgl_Pengajuan, f.lampiran, f.status, f.ttd_1, f.ttd_2, f.ttd_3, p.nama as pengaju, p.short_name as nama_ttd, p.jabatan as jabatan',
			],
			'cuti' => [
				'table'    => 'surat_cuti_tahunan',
				'jenis_id' => 3,
				'date_col' => 'f.tgl_awal',
				'select'   => 'f.id as id_Sijk, f.jenis_izin, f.alasan, f.total, f.kode_cuti, f.tgl_awal, f.tgl_akhir, f.id_pengaju as idPengaju, f.kota_pengajuan, f.tgl_pengajuan as tgl_Pengajuan, f.lampiran, f.status, f.ttd_1, f.ttd_2, f.ttd_3, p.nama as pengaju, p.short_name as nama_ttd, p.jabatan as jabatan',
			],
		];

		if (!isset($map[$jenis])) {
			return [];
		}

		$cfg = $map[$jenis];
		$this->db->select($cfg['select'])
			->from($cfg['table'] . ' f')
			->join('pengguna p', 'f.id_pengaju = p.pengguna_id')
			->where('f.jenis', $cfg['jenis_id']);

		if ($statusFilter === 'approved') {
			$this->db->where('f.status', 3);
		} else {
			$this->db->where_in('f.status', [0, 1, 2, 3]);
		}

		$this->db->where($cfg['date_col'] . ' >=', $tglAwal)
			->where($cfg['date_col'] . ' <=', $tglAkhir)
			->order_by($cfg['date_col'], 'ASC')
			->order_by('f.id', 'ASC');

		return $this->db->get()->result();
	}

}
