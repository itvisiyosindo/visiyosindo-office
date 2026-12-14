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
}
