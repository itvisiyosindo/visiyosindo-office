<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_pengujian extends CI_Model {

    function getUkesKodeId()
		{
			$this->db->select("COUNT(*) as id")
					->from('pengujian_visilab')
					->where(array(
							'YEAR(created_at)' => date('Y'),
							'id_pengujian' => '1',  // Kalau 1 = Ukes
					))
					->order_by('id', 'DESC')
					->limit(1);

			$result = $this->db->get()->row();
			return $result;
		}

    function getUparKodeId()
		{
			$this->db->select("COUNT(*) as id")
					->from('pengujian_visilab')
					->where(array(
							'YEAR(created_at)' => date('Y'),
							'id_pengujian' => '2',  // Kalau 1 = Upar
					))
					->order_by('id', 'DESC')
					->limit(1);

			$result = $this->db->get()->row();
			return $result;
		}

    function reset_increment($tabel){
			$this->db->query("ALTER TABLE ".$tabel." AUTO_INCREMENT = 1");
		}

    function add($data)
    {
        $this->db->insert('pengujian_visilab', $data);
    }

    public function hasPetugasFields()
    {
        return $this->db->field_exists('teknisi_id', 'pengujian_visilab')
            && $this->db->field_exists('penguji_id', 'pengujian_visilab');
    }

    public function hasVerifikasiAwalFields()
    {
        return $this->db->field_exists('ttd_penguji', 'pengujian_visilab')
            && $this->db->field_exists('ttd_ppr', 'pengujian_visilab');
    }

    public function hasVerifikasiAwalTimestampFields()
    {
        return $this->db->field_exists('verif_penguji_at', 'pengujian_visilab')
            && $this->db->field_exists('verif_ppr_at', 'pengujian_visilab');
    }

    /**
     * Pastikan kolom verifikasi awal tersedia di tabel pengujian_visilab (auto-migrasi aman).
     * Baris lama tetap NULL sehingga hanya pengajuan baru yang memakai tahap verifikasi awal.
     */
    public function ensureVerifikasiAwalFields()
    {
        if ($this->hasVerifikasiAwalFields() && $this->hasVerifikasiAwalTimestampFields()) {
            return true;
        }

        if (!$this->db->field_exists('ttd_penguji', 'pengujian_visilab')) {
            @$this->db->query("ALTER TABLE `pengujian_visilab` ADD COLUMN `ttd_penguji` TINYINT(1) NULL DEFAULT NULL COMMENT 'NULL=Surat lama, 0=Menunggu, 1=Terverifikasi, 2=Ditolak (Penguji Berkualifikasi)' AFTER `ttd_4`");
        }
        if (!$this->db->field_exists('ttd_ppr', 'pengujian_visilab')) {
            @$this->db->query("ALTER TABLE `pengujian_visilab` ADD COLUMN `ttd_ppr` TINYINT(1) NULL DEFAULT NULL COMMENT 'NULL=Surat lama, 0=Menunggu, 1=Terverifikasi, 2=Ditolak (PPR)' AFTER `ttd_penguji`");
        }
        if (!$this->db->field_exists('verif_penguji_at', 'pengujian_visilab')) {
            @$this->db->query("ALTER TABLE `pengujian_visilab` ADD COLUMN `verif_penguji_at` DATETIME NULL DEFAULT NULL AFTER `ttd_ppr`");
        }
        if (!$this->db->field_exists('verif_ppr_at', 'pengujian_visilab')) {
            @$this->db->query("ALTER TABLE `pengujian_visilab` ADD COLUMN `verif_ppr_at` DATETIME NULL DEFAULT NULL AFTER `verif_penguji_at`");
        }

        // Bersihkan cache field_exists CI3 agar request yang sama langsung mendeteksi kolom baru
        if (isset($this->db->data_cache['field_names'])) {
            unset($this->db->data_cache['field_names']);
        }

        return $this->hasVerifikasiAwalFields();
    }

    private function applyPetugasSelectAndJoin($builder)
    {
        if (!$this->hasPetugasFields()) {
            return;
        }
        $builder->select('f.teknisi_id, f.penguji_id, tek.nama as teknisi_nama, pgj.nama as penguji_nama')
            ->join('pengguna tek', 'f.teknisi_id = tek.pengguna_id', 'left')
            ->join('pengguna pgj', 'f.penguji_id = pgj.pengguna_id', 'left');
    }

    private function applyVerifikasiAwalSelect($builder)
    {
        if (!$this->hasVerifikasiAwalFields()) {
            return;
        }
        $cols = 'f.ttd_penguji, f.ttd_ppr';
        if ($this->hasVerifikasiAwalTimestampFields()) {
            $cols .= ', f.verif_penguji_at, f.verif_ppr_at';
        }
        $builder->select($cols);
    }

    function getAllUkes()
		{
			$this->db->order_by('f.id', 'DESC');
				$dt = $this->datatables
				->select('
					f.id as idGc,
					f.jenis_uji,
					f.jenis_alat,
					f.nama_instansi,
					f.kode,
					f.id_pengaju as idPengaju,
					f.nama_alat,
					f.serial_number,
					f.id_pengujian,
					f.id_pelanggan,
					f.created_at,
					f.status,
					p.nama as pengaju,
					p.jabatan as jabatan,
					p.jabatan_visilab as jabatan_visilab,
					pl.identitas_pelanggan
					')
				->from('pengujian_visilab f')
				->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
				->join('pelanggan pl', 'f.id_pelanggan=pl.id_pelanggan')
				->where('f.status != 0')
				->where('f.id_pengujian = 1');
				$this->applyPetugasSelectAndJoin($dt);
				$this->applyVerifikasiAwalSelect($dt);
				return $dt->generate();
		}

    function getAllUpar()
		{
			$this->db->order_by('f.id', 'DESC');
				$dt = $this->datatables
				->select('
					f.id as idGc,
					f.jenis_uji,
					f.jenis_alat,
					f.nama_instansi,
					f.kode,
					f.id_pengaju as idPengaju,
					f.nama_alat,
					f.serial_number,
					f.id_pengujian,
					f.id_pelanggan,
					f.created_at,
					f.status,
					p.nama as pengaju,
					p.jabatan as jabatan,
					p.jabatan_visilab as jabatan_visilab,
					pl.identitas_pelanggan
					')
				->from('pengujian_visilab f')
				->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
				->join('pelanggan pl', 'f.id_pelanggan=pl.id_pelanggan')
				->where('f.status != 0')
				->where('f.id_pengujian = 2');
				$this->applyPetugasSelectAndJoin($dt);
				$this->applyVerifikasiAwalSelect($dt);
				return $dt->generate();
		}

    function getById($id)
    {
        return $this->db->get_where('pengujian_visilab e', array('e.id' => $id))->result();
    }

    function update($where, $data)
    {
        $this->db->where($where);
        $this->db->update('pengujian_visilab', $data);
    }

    function getBywhereID($where)
    {
				$this->db->select('
						f.id as idGc,
						f.jenis_uji,
						f.jenis_alat,
						f.kode,
						f.id_pengaju as idPengaju,
						f.nama_alat,
						f.nama_instansi,
						f.serial_number,
						f.id_pengujian,
						f.id_pelanggan,
						f.created_at,
						f.status,
						f.biaya,
						f.jadwal,
						f.jadwal_end,
						f.form_ceklis,
						f.link_instalasi,
						f.link_sph,
						f.link_po,
						f.link_inv,
						f.link_lhu,
						f.link_sertifikat,
						f.ttd_1,
						f.ttd_2,
						f.ttd_3,
						f.ttd_4,
						p.nama as pengaju,
						p.jabatan as jabatan,
						p.jabatan_visilab as jabatan_visilab,
						pl.identitas_pelanggan
								')
					->from('pengujian_visilab f')
					->join('pengguna p', 'f.id_pengaju=p.pengguna_id')
					->join('pelanggan pl', 'f.id_pelanggan=pl.id_pelanggan')
					->where($where)
					->order_by('f.created_at', 'DESC');
        $this->applyPetugasSelectAndJoin($this->db);
        $this->applyVerifikasiAwalSelect($this->db);
        return $this->db->get()->result();
    }










    


}