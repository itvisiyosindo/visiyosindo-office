<?php
if (!defined('BASEPATH'))
    exit('No direct script access allowed');

class Md_stock extends CI_Model
{


    public function getBarangStock($id_barang)
    {
        if (empty($id_barang)) {
            return [];
        }

        // Pastikan kolom tgl_manufaktur, kondisi_produk, foto_produk tersedia meski dipanggil di luar Stock controller
        $CI = get_instance();
        if (!isset($CI->md_detail_barang)) {
            $CI->load->model('md_detail_barang');
        }
        $CI->md_detail_barang->ensureStockInfoColumns();
    
        return $this->db
            ->select('
                db.id_detail_barang,
                db.no_batch,
                db.current_stock,
                db.exp_date,
                db.fisik,
                db.tgl_manufaktur,
                db.tanpa_manufaktur,
                db.kondisi_produk,
                db.foto_produk,
                b.nama_barang,
                g.nama_gudang,
                g.id_gudang,
                pb.id_penerimaan_barang,
                pb.no_terima,
                pb.tgl_masuk
            ')
            ->from('detail_barang db')
            ->join('barang b', 'db.id_barang = b.id_barang', 'left')
            ->join('penerimaan_barang pb', 'db.id_penerimaan_barang = pb.id_penerimaan_barang', 'left')
            ->join('gudang g', 'pb.id_gudang = g.id_gudang', 'left')
            ->where('db.id_barang', $id_barang)
            ->where('db.status', 1) // hanya ambil yang aktif
            ->where('db.current_stock IS NOT NULL')
            ->where("TRIM(db.current_stock) <> ''")
            ->where("CAST(db.current_stock AS DECIMAL(10,2)) >", 0)
            ->order_by('pb.no_terima', 'ASC')
            ->get()
            ->result();
    }

    public function getSummaryAllStock()
    {
        $row = $this->db->query("
            SELECT COUNT(DISTINCT db.id_barang) AS total_sku,
                   COUNT(db.id_detail_barang) AS total_batch,
                   COALESCE(SUM(CAST(db.current_stock AS DECIMAL(12,2))), 0) AS total_stok,
                   COALESCE(SUM(CASE WHEN g.id_gudang IN (1, 2, 3) THEN CAST(db.current_stock AS DECIMAL(12,2)) ELSE 0 END), 0) AS total_stok_jual
            FROM detail_barang db
            JOIN barang b ON b.id_barang = db.id_barang AND b.status = 1
            JOIN penerimaan_barang pb ON pb.id_penerimaan_barang = db.id_penerimaan_barang AND pb.status = 1
            JOIN gudang g ON g.id_gudang = pb.id_gudang AND g.status = 1
            WHERE db.status = 1
              AND db.current_stock IS NOT NULL
              AND TRIM(db.current_stock) <> ''
              AND CAST(db.current_stock AS DECIMAL(10,2)) > 0
        ")->row();

        return [
            'total_sku'       => $row ? (int)$row->total_sku : 0,
            'total_batch'     => $row ? (int)$row->total_batch : 0,
            'total_stok'      => $row ? (float)$row->total_stok : 0,
            'total_stok_jual' => $row ? (float)$row->total_stok_jual : 0,
        ];
    }

    public function getAllStockDatatable()
    {
        $CI = get_instance();
        if (!isset($CI->md_detail_barang)) {
            $CI->load->model('md_detail_barang');
        }
        $CI->md_detail_barang->ensureStockInfoColumns();

        if ($this->input->post('filter_gudang')) {
            $gid = (int)decrypt($this->input->post('filter_gudang', TRUE));
            if ($gid > 0) {
                $this->datatables->where('g.id_gudang', $gid);
            }
        }
        if ($this->input->post('filter_kategori')) {
            $kid = (int)decrypt($this->input->post('filter_kategori', TRUE));
            if ($kid > 0) {
                $this->datatables->where('b.id_kategori', $kid);
            }
        }

        // Urutan select mengikuti kolom DataTable agar sorting & search akurat
        return $this->datatables
            ->select('
                db.id_detail_barang,
                b.nama_barang,
                db.no_batch,
                g.nama_gudang,
                pb.no_terima,
                db.tgl_manufaktur,
                db.kondisi_produk,
                db.foto_produk,
                db.current_stock,
                db.id_barang,
                g.id_gudang,
                pb.id_penerimaan_barang,
                db.tanpa_manufaktur,
                db.fisik,
                kb.nama_kategori,
                sb.nama_satuan
            ')
            ->from('detail_barang db')
            ->join('barang b', 'b.id_barang = db.id_barang AND b.status = 1', 'inner')
            ->join('penerimaan_barang pb', 'pb.id_penerimaan_barang = db.id_penerimaan_barang AND pb.status = 1', 'inner')
            ->join('gudang g', 'g.id_gudang = pb.id_gudang AND g.status = 1', 'inner')
            ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('db.status', 1)
            ->where('db.current_stock IS NOT NULL', null, false)
            ->where("TRIM(db.current_stock) <> ''", null, false)
            ->where('CAST(db.current_stock AS DECIMAL(10,2)) >', 0)
            ->generate();
    }
}
