<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Po_indent extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->model('md_purchase_order');
        $this->load->model('md_po_system');
        $this->load->model('md_forecast');
        $this->load->helper('encrypt_helper');
        $this->_ensureTableExist();
    }

    private function _canAddManualIndent()
    {
        $uid = (int) sessPenggunaId();
        $jabatan = (string) $this->session->userdata('jabatan');
        if ($jabatan === '' && $uid > 0) {
            $uRow = $this->db->select('jabatan')->from('pengguna')->where('pengguna_id', $uid)->limit(1)->get()->row();
            $jabatan = $uRow ? (string) $uRow->jabatan : '';
        }
        return Md_forecast::isUserPicForecast(
            $uid,
            $jabatan,
            function_exists('isAdmin') && isAdmin(),
            function_exists('isEksekutif') && isEksekutif()
        );
    }

    private function _ensureTableExist()
    {
        $this->md_po_system->ensurePoPendingSchema();
    }

    public function index()
    {
        grantAccessFor('all');

        // Auto-sync barang inden dari PO Masuk (update CRO) agar selalu up-to-date
        $this->md_po_system->syncIndentItemsToPoPending();

        $filterStatus   = $this->input->get('status', TRUE);
        $filterKategori = trim((string) $this->input->get('kategori', TRUE));
        $filterFcStatus = trim((string) $this->input->get('forecast_status', TRUE));

        $this->db->select('pi.*, p.nama AS nama_pembuat, pc.nama AS nama_konfirmator, f.id_kategori AS forecast_id_kategori, f.status AS forecast_doc_status')
            ->from('po_indent pi')
            ->join('pengguna p', 'p.pengguna_id = pi.created_by', 'left')
            ->join('pengguna pc', 'pc.pengguna_id = pi.forecast_confirmed_by', 'left')
            ->join('forecast f', 'f.id = pi.id_forecast', 'left')
            ->where('pi.is_deleted', 0);

        if ($filterStatus !== null && $filterStatus !== '' && $filterStatus !== 'all') {
            $this->db->where('pi.status', (int) $filterStatus);
        }
        if ($filterKategori !== '') {
            $this->db->where('pi.kategori_indent', $filterKategori);
        }
        if ($filterFcStatus !== '' && $filterFcStatus !== 'all') {
            $this->db->where('pi.forecast_status', $filterFcStatus);
        }

        $rows = $this->db->order_by('pi.status', 'ASC')
            ->order_by('pi.id', 'DESC')
            ->get()
            ->result();

        // Rekap konsolidasi barang yang sudah dikonfirmasi Tidak Ada Forecast (siap diajukan langsung ke PO Supplier)
        $openRows = $this->db->from('po_indent')
            ->where('is_deleted', 0)
            ->where('status', 0)
            ->where('forecast_status', 'tanpa_forecast')
            ->order_by('nama_barang', 'ASC')
            ->get()
            ->result();

        $rekapBarang = [];
        foreach ($openRows as $r) {
            $key = strtolower(trim((string) $r->kode_barang)) . '||' . strtolower(trim((string) $r->nama_barang));
            if (!isset($rekapBarang[$key])) {
                $rekapBarang[$key] = [
                    'kode_barang'     => $r->kode_barang ?: '-',
                    'nama_barang'     => $r->nama_barang,
                    'kategori_indent' => $r->kategori_indent ?: '-',
                    'supplier'        => $r->supplier_rencana ?: '-',
                    'total_qty'       => 0,
                    'jumlah_po'       => 0,
                    'customers'       => [],
                    'indent_ids'      => [],
                ];
            }
            $rekapBarang[$key]['total_qty'] += (int) $r->qty;
            $rekapBarang[$key]['jumlah_po']++;
            $rekapBarang[$key]['customers'][] = $r->nama_customer . ' (' . (int) $r->qty . ')';
            $rekapBarang[$key]['indent_ids'][] = (int) $r->id;
        }

        $kategoriList = $this->db->select('DISTINCT(kategori_indent) AS kat', FALSE)
            ->from('po_indent')
            ->where('is_deleted', 0)
            ->where('kategori_indent IS NOT NULL', null, false)
            ->where("kategori_indent != ''", null, false)
            ->order_by('kategori_indent', 'ASC')
            ->get()
            ->result();

        // Hitung ringkasan status
        $statCounts = ['open' => 0, 'in_po' => 0, 'done' => 0, 'total_qty_open' => 0, 'waiting_fc' => 0, 'in_fc' => 0, 'ready_po' => 0];
        $allStats = $this->db->select('status, forecast_status, COUNT(id) AS cnt, SUM(qty) AS sqty')
            ->from('po_indent')
            ->where('is_deleted', 0)
            ->group_by('status, forecast_status')
            ->get()
            ->result();
        foreach ($allStats as $st) {
            $stInt = (int) $st->status;
            if ($stInt === 0) {
                $statCounts['open'] += (int) $st->cnt;
                $statCounts['total_qty_open'] += (int) $st->sqty;
                $fcSt = (string) ($st->forecast_status ?? 'menunggu_konfirmasi');
                if ($fcSt === 'menunggu_konfirmasi') {
                    $statCounts['waiting_fc'] += (int) $st->cnt;
                } elseif ($fcSt === 'proses_forecast') {
                    $statCounts['in_fc'] += (int) $st->cnt;
                } elseif (in_array($fcSt, ['disetujui_forecast', 'tanpa_forecast'], true)) {
                    $statCounts['ready_po'] += (int) $st->cnt;
                }
            } elseif ($stInt === 1) {
                $statCounts['in_po'] += (int) $st->cnt;
            } elseif ($stInt === 2) {
                $statCounts['done'] += (int) $st->cnt;
            }
        }

        $page_data['switch']          = 'inventory';
        $page_data['page_name']       = 'inventory/v_po_indent';
        $page_data['page_title']      = 'PO Pending (Barang Inden)';
        $page_data['page_desc']       = 'Daftar Otomatis Barang Inden dari PO Masuk CRO — Terintegrasi dengan PO Forecast & PO Supplier';
        $page_data['rows']            = $rows;
        $page_data['rekapBarang']     = array_values($rekapBarang);
        $page_data['kategoriList']    = $kategoriList;
        $page_data['statCounts']      = $statCounts;
        $page_data['filterStatus']          = ($filterStatus === null || $filterStatus === '') ? 'all' : $filterStatus;
        $page_data['filterKategori']        = $filterKategori;
        $page_data['filterFcStatus']        = $filterFcStatus === '' ? 'all' : $filterFcStatus;
        $page_data['can_add_manual_indent'] = $this->_canAddManualIndent();
        $page_data['list_supplier']         = $this->md_purchase_order->getSupplier();
        $page_data['list_marketing']  = $this->db->select('pengguna_id, nama')
            ->from('pengguna')
            ->where('status', 1)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get()
            ->result();

        $this->load->view('index', $page_data);
    }

    public function save()
    {
        grantAccessFor('all');

        $id              = (int) $this->input->post('id', TRUE);
        $nama_customer   = trim((string) $this->input->post('nama_customer', TRUE));
        $no_po_customer  = trim((string) $this->input->post('no_po_customer', TRUE));
        $tgl_po_customer = trim((string) $this->input->post('tgl_po_customer', TRUE));
        $nama_marketing  = trim((string) $this->input->post('nama_marketing', TRUE));
        $kategori_indent = trim((string) $this->input->post('kategori_indent', TRUE));
        $nama_barang     = trim((string) $this->input->post('nama_barang', TRUE));
        $kode_barang     = trim((string) $this->input->post('kode_barang', TRUE));
        $qty             = (int) $this->input->post('qty', TRUE);
        $estimasi_impor   = trim((string) $this->input->post('estimasi_impor', TRUE));
        $supplier_rencana = trim((string) $this->input->post('supplier_rencana', TRUE));
        $keterangan       = trim((string) $this->input->post('keterangan', TRUE));
        $id_po_pending    = (int) $this->input->post('id_po_pending', TRUE);
        $po_pending_slot  = (int) $this->input->post('po_pending_slot', TRUE);

        if ($nama_customer === '' || $nama_barang === '') {
            ajaxReturnDie('error', 'Nama Customer dan Nama Barang wajib diisi.', FALSE);
            return;
        }
        if ($qty < 1) {
            ajaxReturnDie('error', 'Qty harus minimal 1.', FALSE);
            return;
        }
        if ($tgl_po_customer !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tgl_po_customer)) {
            $tgl_po_customer = null;
        } elseif ($tgl_po_customer === '') {
            $tgl_po_customer = null;
        }

        $payload = [
            'nama_customer'    => $nama_customer,
            'no_po_customer'   => $no_po_customer !== '' ? $no_po_customer : null,
            'tgl_po_customer'  => $tgl_po_customer,
            'nama_marketing'   => $nama_marketing !== '' ? $nama_marketing : null,
            'kategori_indent'  => $kategori_indent !== '' ? $kategori_indent : null,
            'nama_barang'      => $nama_barang,
            'kode_barang'      => $kode_barang !== '' ? $kode_barang : null,
            'qty'              => $qty,
            'estimasi_impor'   => $estimasi_impor !== '' ? $estimasi_impor : null,
            'supplier_rencana' => $supplier_rencana !== '' ? $supplier_rencana : null,
            'keterangan'       => $keterangan !== '' ? $keterangan : null,
        ];

        if ($id === 0 && $id_po_pending === 0 && !$this->_canAddManualIndent()) {
            ajaxReturnDie('error', 'Tambah Manual PO Indent khusus Admin / PIC PO Forecast. Barang indent dari PO Masuk CRO masuk otomatis, dan kebutuhan stok marketing diinput melalui Form Forecast.', FALSE);
            return;
        }

        // Cek duplikat PO Indent (No. PO Customer + Barang/Kode, atau Customer + Barang saat open)
        $this->db->select('id, kode_indent, nama_customer, no_po_customer, nama_barang, kode_barang, qty, status, is_deleted, id_po_masuk')
            ->from('po_indent')
            ->where('is_deleted', 0)
            ->where('status !=', 9);
        if ($no_po_customer !== '') {
            $this->db->group_start()
                ->where('LOWER(TRIM(no_po_customer))', strtolower($no_po_customer))
                ->or_where('status', 0)
            ->group_end();
        } else {
            $this->db->where('status', 0);
        }
        $dupCandidates = $this->db->get()->result();
        $dupRow = Md_po_system::findDuplicateIndentRow($dupCandidates, $payload, $id);
        if ($dupRow) {
            $srcLabel = !empty($dupRow->id_po_masuk) ? 'otomatis dari PO Masuk CRO' : 'sudah tercatat';
            ajaxReturnDie('error', 'Data duplikat: PO Indent untuk barang ini sudah ada di ' . $dupRow->kode_indent . ' (Qty: ' . (int) $dupRow->qty . ', ' . $srcLabel . '). Silakan edit baris tersebut, jangan input ulang.', FALSE);
            return;
        }

        if ($id > 0) {
            $existing = $this->db->get_where('po_indent', ['id' => $id, 'is_deleted' => 0])->row();
            if (!$existing) {
                ajaxReturnDie('error', 'Data PO Indent tidak ditemukan.', FALSE);
                return;
            }
            if (!Md_po_system::canIndentBeEdited($existing)) {
                ajaxReturnDie('error', 'PO Indent yang sudah masuk proses PO Forecast / dikonfirmasi / diajukan ke PO Supplier tidak dapat diubah.', FALSE);
                return;
            }
            $this->db->where('id', $id)->update('po_indent', $payload);
            addLog('Edit PO Indent', 'Mengubah PO Indent ' . $existing->kode_indent . ' - ' . $nama_barang);
            ajaxReturnDie('success', 'Data PO Indent berhasil diperbarui.', TRUE);
            return;
        }

        // Cegah duplikasi tarik item yang sama dari PO Pending
        if ($id_po_pending > 0 && $po_pending_slot >= 1 && $po_pending_slot <= 7) {
            $dup = $this->db->select('kode_indent')
                ->from('po_indent')
                ->where('id_po_pending', $id_po_pending)
                ->where('po_pending_slot', $po_pending_slot)
                ->where('is_deleted', 0)
                ->where('status !=', 9)
                ->limit(1)
                ->get()
                ->row();
            if ($dup) {
                ajaxReturnDie('error', 'Item PO Pending ini sudah pernah dimasukkan ke PO Indent (' . $dup->kode_indent . ').', FALSE);
                return;
            }
            $payload['id_po_pending']   = $id_po_pending;
            $payload['po_pending_slot'] = $po_pending_slot;
        }

        // Generate kode_indent unik: IND/YYYY/MM/NNN
        $ymPrefix = 'IND/' . date('Y/m') . '/';
        $lastRow = $this->db->select('kode_indent')
            ->from('po_indent')
            ->like('kode_indent', $ymPrefix, 'after')
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get()
            ->row();
        $nextSeq = 1;
        if ($lastRow && preg_match('/(\d+)$/', $lastRow->kode_indent, $m)) {
            $nextSeq = ((int) $m[1]) + 1;
        }
        $kodeIndent = $ymPrefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

        $payload['kode_indent']     = $kodeIndent;
        $payload['status']          = 0;
        $payload['forecast_status'] = 'menunggu_konfirmasi';
        $payload['created_by']      = (int) sessPenggunaId();

        $this->db->insert('po_indent', $payload);
        $this->md_po_system->notifyPicForecastNewIndents([$payload]);
        addLog('Tambah PO Indent', 'Menambahkan PO Indent ' . $kodeIndent . ' (' . $nama_customer . ' - ' . $nama_barang . ' x' . $qty . ')');
        ajaxReturnDie('success', 'PO Indent (' . $kodeIndent . ') berhasil disimpan dan masuk daftar konfirmasi PO Forecast.', TRUE);
    }

    public function update_status()
    {
        grantAccessFor('all');

        $id        = (int) $this->input->post('id', TRUE);
        $newStatus = (int) $this->input->post('status', TRUE);
        if (!in_array($newStatus, [0, 2, 9], true)) {
            ajaxReturnDie('error', 'Status tidak valid.', FALSE);
            return;
        }

        $row = $this->db->get_where('po_indent', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            ajaxReturnDie('error', 'Data PO Indent tidak ditemukan.', FALSE);
            return;
        }
        if ((int) $row->status === 1 && $newStatus === 9) {
            ajaxReturnDie('error', 'PO Indent sudah terhubung ke PO Supplier (' . $row->kode_po_supplier . '). Tolak/batalkan PO Supplier terlebih dahulu jika ingin membatalkan.', FALSE);
            return;
        }

        $upd = ['status' => $newStatus];
        if ($newStatus === 0) {
            $upd['id_po_supplier']   = null;
            $upd['kode_po_supplier'] = null;
        }
        $this->db->where('id', $id)->update('po_indent', $upd);
        addLog('Update Status PO Indent', 'Mengubah status PO Indent ' . $row->kode_indent . ' menjadi ' . $newStatus);
        ajaxReturnDie('success', 'Status PO Indent berhasil diperbarui.', TRUE);
    }

    public function delete()
    {
        grantAccessFor('all');

        $id = (int) $this->input->post('id', TRUE);
        $row = $this->db->get_where('po_indent', ['id' => $id, 'is_deleted' => 0])->row();
        if (!$row) {
            ajaxReturnDie('error', 'Data PO Indent tidak ditemukan.', FALSE);
            return;
        }
        if ((int) $row->status === 1 || ($row->forecast_status ?? '') === 'proses_forecast') {
            ajaxReturnDie('error', 'PO Indent yang sedang dalam proses PO Forecast atau sudah diajukan ke PO Supplier tidak dapat dihapus.', FALSE);
            return;
        }
        $this->db->where('id', $id)->update('po_indent', ['is_deleted' => 1]);
        addLog('Hapus PO Indent', 'Menghapus PO Indent ' . $row->kode_indent);
        ajaxReturnDie('success', 'PO Indent berhasil dihapus.', TRUE);
    }

    /**
     * Ambil daftar item aktif dari tabel po_pending untuk ditarik ke PO Indent.
     */
    public function get_po_pending_items()
    {
        grantAccessFor('all');

        $q = trim((string) $this->input->get('q', TRUE));
        $this->db->select('id, nama_customer, nama_marketing, tanggal_po, item1, item2, item3, item4, item5, item6, item7, created_at')
            ->from('po_pending')
            ->where('status', 1);

        if ($q !== '') {
            $this->db->group_start()
                ->like('nama_customer', $q)
                ->or_like('nama_marketing', $q)
                ->or_like('item1', $q)
                ->or_like('item2', $q)
                ->or_like('item3', $q)
                ->or_like('item4', $q)
                ->or_like('item5', $q)
                ->or_like('item6', $q)
                ->or_like('item7', $q)
            ->group_end();
        }

        $pendingRows = $this->db->order_by('id', 'DESC')->limit(80)->get()->result();

        // Cek item mana yang sudah pernah ditarik ke po_indent
        $importedMap = [];
        $impRows = $this->db->select('id_po_pending, po_pending_slot, kode_indent')
            ->from('po_indent')
            ->where('id_po_pending IS NOT NULL', null, false)
            ->where('is_deleted', 0)
            ->where('status !=', 9)
            ->get()
            ->result();
        foreach ($impRows as $ir) {
            $importedMap[((int) $ir->id_po_pending) . '_' . ((int) $ir->po_pending_slot)] = $ir->kode_indent;
        }

        $items = [];
        foreach ($pendingRows as $pr) {
            $tgl = !empty($pr->tanggal_po) ? date('Y-m-d', strtotime($pr->tanggal_po)) : '';
            for ($s = 1; $s <= 7; $s++) {
                $col = 'item' . $s;
                $txt = trim((string) ($pr->$col ?? ''));
                if ($txt === '' || $txt === '-') {
                    continue;
                }
                $key = ((int) $pr->id) . '_' . $s;
                $items[] = [
                    'id_po_pending'   => (int) $pr->id,
                    'slot'            => $s,
                    'nama_customer'   => (string) $pr->nama_customer,
                    'nama_marketing'  => (string) $pr->nama_marketing,
                    'tanggal_po'      => $tgl,
                    'tanggal_po_fmt'  => $tgl ? date('d-m-Y', strtotime($tgl)) : '-',
                    'nama_barang'     => $txt,
                    'imported_kode'   => isset($importedMap[$key]) ? $importedMap[$key] : '',
                ];
            }
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'items' => $items]);
        exit;
    }

    /**
     * Ambil daftar PO Pending (Barang Inden) yang masih open (status = 0)
     * untuk ditarik langsung ke form Pengajuan PO Supplier.
     */
    public function get_open_indents()
    {
        grantAccessFor('all');

        $this->md_po_system->syncIndentItemsToPoPending();

        $q = trim((string) $this->input->get('q', TRUE));
        // Hanya tarik PO Indent yang sudah dikonfirmasi "Tidak Ada Forecast" agar item yang ikut PO Forecast tidak ditarik ganda
        $this->db->select('id, kode_indent, nama_customer, no_po_customer, tgl_po_customer, nama_marketing, kategori_indent, nama_barang, kode_barang, qty, estimasi_impor, supplier_rencana, keterangan, id_po_masuk, forecast_status, kode_forecast')
            ->from('po_indent')
            ->where('is_deleted', 0)
            ->where('status', 0)
            ->where('forecast_status', 'tanpa_forecast');

        if ($q !== '') {
            $this->db->group_start()
                ->like('kode_indent', $q)
                ->or_like('nama_customer', $q)
                ->or_like('no_po_customer', $q)
                ->or_like('nama_barang', $q)
                ->or_like('kode_barang', $q)
                ->or_like('supplier_rencana', $q)
                ->or_like('kategori_indent', $q)
            ->group_end();
        }

        $rows = $this->db->order_by('supplier_rencana', 'ASC')
            ->order_by('nama_barang', 'ASC')
            ->order_by('id', 'DESC')
            ->limit(200)
            ->get()
            ->result();

        $items = [];
        foreach ($rows as $r) {
            $items[] = [
                'id'               => (int) $r->id,
                'kode_indent'      => (string) $r->kode_indent,
                'nama_customer'    => (string) $r->nama_customer,
                'no_po_customer'   => (string) ($r->no_po_customer ?: ''),
                'tgl_po_fmt'       => !empty($r->tgl_po_customer) ? date('d-m-Y', strtotime($r->tgl_po_customer)) : '-',
                'nama_marketing'   => (string) ($r->nama_marketing ?: ''),
                'kategori_indent'  => (string) ($r->kategori_indent ?: ''),
                'nama_barang'      => (string) $r->nama_barang,
                'kode_barang'      => (string) ($r->kode_barang ?: ''),
                'qty'              => (int) $r->qty,
                'supplier_rencana' => (string) ($r->supplier_rencana ?: ''),
                'keterangan'       => (string) ($r->keterangan ?: ''),
                'is_auto_cro'      => !empty($r->id_po_masuk) ? 1 : 0,
            ];
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['status' => 'success', 'items' => $items]);
        exit;
    }
}
