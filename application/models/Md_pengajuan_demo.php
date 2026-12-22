<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Md_pengajuan_demo extends CI_Model
{
    private $table = 'tb_pengajuan_demo';
    private $table_unit = 'tb_pengajuan_demo_unit';

    public function getAll($filter = [])
    {
        $this->db->select('d.*, u.nama AS nama_marketing, a.nama AS nama_approver, w.nama AS nama_warehouse');
        $this->db->from($this->table . ' d');
        $this->db->join('pengguna u', 'u.pengguna_id = d.id_pengguna', 'left');
        $this->db->join('pengguna a', 'a.pengguna_id = d.approved_by', 'left');
        $this->db->join('pengguna w', 'w.pengguna_id = d.warehouse_by', 'left');

        if (!empty($filter['status'])) {
            $this->db->where('d.status', $filter['status']);
        }
        if (!empty($filter['butuh_unit'])) {
            $this->db->where('d.butuh_unit', $filter['butuh_unit']);
        }
        if (!empty($filter['id_pengguna'])) {
            $this->db->where('d.id_pengguna', (int) $filter['id_pengguna']);
        }

        $this->db->order_by('d.id_pengajuan_demo', 'DESC');
        return $this->db->get()->result();
    }

    public function getById($id)
    {
        $this->db->select('d.*, u.nama AS nama_marketing, a.nama AS nama_approver, w.nama AS nama_warehouse');
        $this->db->from($this->table . ' d');
        $this->db->join('pengguna u', 'u.pengguna_id = d.id_pengguna', 'left');
        $this->db->join('pengguna a', 'a.pengguna_id = d.approved_by', 'left');
        $this->db->join('pengguna w', 'w.pengguna_id = d.warehouse_by', 'left');
        $this->db->where('d.id_pengajuan_demo', (int) $id);
        return $this->db->get()->row();
    }

    public function getUnits($id_pengajuan_demo)
    {
        return $this->db->get_where($this->table_unit, [
            'id_pengajuan_demo' => (int) $id_pengajuan_demo
        ])->result();
    }

    public function generateKode()
    {
        $prefix = 'DEMO/' . date('Ym') . '/';
        $this->db->like('kode_pengajuan', $prefix, 'after');
        $this->db->order_by('id_pengajuan_demo', 'DESC');
        $last = $this->db->get($this->table, 1)->row();

        $next = 1;
        if ($last && !empty($last->kode_pengajuan)) {
            $parts = explode('/', $last->kode_pengajuan);
            $next = ((int) end($parts)) + 1;
        }
        return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
    }

    public function insertPengajuan($data, $units = [])
    {
        $this->db->trans_start();
        $this->db->insert($this->table, $data);
        $id = $this->db->insert_id();

        if (!empty($units) && $id) {
            foreach ($units as $unit) {
                $unit['id_pengajuan_demo'] = $id;
                $this->db->insert($this->table_unit, $unit);
            }
        }
        $this->db->trans_complete();
        return $this->db->trans_status() ? $id : false;
    }

    public function updatePengajuan($id, $data)
    {
        $this->db->where('id_pengajuan_demo', (int) $id);
        return $this->db->update($this->table, $data);
    }

    public function updateUnit($id_detail, $data)
    {
        $this->db->where('id_detail', (int) $id_detail);
        return $this->db->update($this->table_unit, $data);
    }

    /**
     * Daftar gabungan Pelanggan & Calon Pelanggan untuk dropdown/pencarian
     */
    public function getCustomersList()
    {
        $results = [];

        if ($this->db->table_exists('pelanggan')) {
            $pel = $this->db->select('identitas_pelanggan AS nama')
                ->from('pelanggan')
                ->where('identitas_pelanggan IS NOT NULL', null, false)
                ->where("TRIM(identitas_pelanggan) !=", '')
                ->order_by('identitas_pelanggan', 'ASC')
                ->get()->result();
            foreach ($pel as $p) {
                $results[] = ['nama' => trim($p->nama), 'tipe' => 'Pelanggan'];
            }
        }

        if ($this->db->table_exists('calonpelanggan')) {
            $this->db->select('namacaloncustomer AS nama')->from('calonpelanggan');
            if ($this->db->field_exists('deleted', 'calonpelanggan')) {
                $this->db->where('deleted', 0);
            }
            $this->db->where('namacaloncustomer IS NOT NULL', null, false);
            $this->db->where("TRIM(namacaloncustomer) !=", '');
            $this->db->order_by('namacaloncustomer', 'ASC');
            $capel = $this->db->get()->result();
            foreach ($capel as $c) {
                $results[] = ['nama' => trim($c->nama), 'tipe' => 'Calon Pelanggan'];
            }
        }

        return $results;
    }

    /**
     * Daftar nama unit / produk aktif dari data stok gudang (tabel barang)
     */
    public function getWarehouseUnitsList()
    {
        if (!$this->db->table_exists('barang')) {
            return [];
        }
        $this->db->select('nama_barang, kode_barang')
            ->from('barang')
            ->where('status', 1)
            ->where('nama_barang IS NOT NULL', null, false)
            ->where("TRIM(nama_barang) !=", '')
            ->group_by('nama_barang')
            ->order_by('nama_barang', 'ASC');
        return $this->db->get()->result();
    }
}
