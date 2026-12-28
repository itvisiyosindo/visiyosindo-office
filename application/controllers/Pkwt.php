<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pkwt extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->_ensureTable();
    }

    private function _ensureTable()
    {
        $this->db->query("CREATE TABLE IF NOT EXISTS `pkwt_surat` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `nomor_surat` VARCHAR(100) NOT NULL,
            `hari_surat` VARCHAR(30) DEFAULT 'Jumat',
            `tanggal_surat` DATE NOT NULL,
            `pihak1_nama` VARCHAR(150) DEFAULT 'Bob Ariyos',
            `pihak1_jabatan` VARCHAR(150) DEFAULT 'Direktur',
            `pihak1_perusahaan` VARCHAR(150) DEFAULT 'PT. Visi Yosindo Medikal',
            `pihak1_alamat` TEXT,
            `pengguna_id` INT(11) DEFAULT NULL,
            `pihak2_nama` VARCHAR(150) NOT NULL,
            `pihak2_nik` VARCHAR(50) DEFAULT NULL,
            `pihak2_ttl` VARCHAR(50) DEFAULT NULL,
            `pihak2_jk` VARCHAR(30) DEFAULT 'Perempuan',
            `pihak2_pendidikan` VARCHAR(100) DEFAULT NULL,
            `pihak2_alamat` TEXT,
            `posisi` VARCHAR(150) DEFAULT NULL,
            `durasi_teks` VARCHAR(100) DEFAULT '1 (Satu) tahun',
            `tgl_mulai` DATE DEFAULT NULL,
            `tgl_selesai` DATE DEFAULT NULL,
            `upah_pokok` BIGINT(20) DEFAULT 3998179,
            `upah_terbilang` VARCHAR(255) DEFAULT 'tiga juta sembilan ratus sembilan puluh delapan ribu seratus tujuh puluh sembilan rupiah',
            `tgl_gajian` VARCHAR(30) DEFAULT '25 (dua puluh lima)',
            `bank_pembayaran` VARCHAR(100) DEFAULT 'Bank BNI (Bank Negara Indonesia)',
            `isi_ketentuan` LONGTEXT,
            `created_by` INT(11) DEFAULT NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $cols = $this->db->list_fields('pkwt_surat');
        if (!in_array('pihak1_id', $cols)) {
            @$this->db->query("ALTER TABLE `pkwt_surat` ADD COLUMN `pihak1_id` INT(11) DEFAULT 54 AFTER `pihak1_alamat`");
        }
        if (!in_array('ttd_pihak2', $cols)) {
            @$this->db->query("ALTER TABLE `pkwt_surat` ADD COLUMN `ttd_pihak2` TINYINT(1) DEFAULT 0, ADD COLUMN `ttd_pihak2_at` DATETIME DEFAULT NULL, ADD COLUMN `ttd_pihak1` TINYINT(1) DEFAULT 0, ADD COLUMN `ttd_pihak1_at` DATETIME DEFAULT NULL");
        }
    }

    private function _defaultKetentuanHtml()
    {
        return <<<HTML
<p style="text-align:center;"><strong>PASAL 1<br><u>PENGERTIAN</u></strong></p>
<ol>
  <li>Yang dimaksud Perusahaan dalam perjanjian ini adalah PT. Visi Yosindo Medikal;</li>
  <li>Yang dimaksud dengan Peraturan Perusahaan yang selanjutnya disebut PP dalam perjanjian ini adalah peraturan yang wajib hal nya ditaati seluruh pegawai tetap maupun tidak tetap;</li>
  <li>Perjanjian Kerja Waktu Tertentu yang selanjutnya disebut PKWT dalam perjanjian ini adalah Perjanjian Kerja antara Perusahaan dengan Pegawai yang dibuat secara tertulis untuk jangka waktu tertentu.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 2<br><u>STATUS PEGAWAI</u></strong></p>
<ol>
  <li>PIHAK PERTAMA menerima atau mengangkat PIHAK KEDUA sebagai Pegawai Tidak Tetap dan menandatangani PKWT untuk jangka waktu <strong>[DURASI_TEKS]</strong> sejak tanggal <strong>([TGL_MULAI])</strong> sampai dengan <strong>([TGL_SELESAI])</strong> dan dapat diperpanjang secara bertahap dengan jangka waktu maksimal 5 (lima) tahun pada posisi <strong>[POSISI]</strong>;</li>
  <li>PIHAK KEDUA mematuhi Deskripsi Pekerjaan atau <em>jobdesk</em> yang diberikan dari dan oleh PIHAK PERTAMA secara baik, serius atau sungguh-sungguh dan jujur;</li>
  <li>PIHAK KEDUA melaksanakan pekerjaannya sesuai dengan <em>jobdesk</em> atau penugasan dan penempatan dari PIHAK PERTAMA yang ditetapkan melalui ketetapan Direksi, ditetapkan dan dilaksanakan sesuai dengan Ketetapan Perusahaan dan/atau Surat Tugas.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 3<br><u>HAK DAN KEWAJIBAN</u></strong></p>
<p>PIHAK PERTAMA memberikan kepada PIHAK KEDUA segala hak-haknya sebagai karyawan dan PIHAK KEDUA harus memenuhi kewajibannya sebagai pegawai, sebagaimana ketentuan dalam PP serta aturan-aturan lain yang berlaku di Perusahaan yang tidak bertentangan dengan PP dan/atau peraturan perundang-undangan yang berlaku;</p>

<p style="text-align:center;"><strong>PASAL 4<br><u>BESARAN DAN CARA PEMBAYARAN UPAH</u></strong></p>
<ol>
  <li>PIHAK PERTAMA memberikan upah pokok sesuai dengan Upah Minimum Kota (UMK) Pekanbaru sebesar <strong>[UPAH_POKOK]</strong> (<em>[UPAH_TERBILANG]</em>);</li>
  <li>Besaran Upah Pokok dapat berubah sesuai dengan Penetapan Grade yang ditentukan dari PIHAK PERTAMA sesuai dengan bobot pekerjaan yang telah disepakati Para Pihak;</li>
  <li>PIHAK PERTAMA akan memberikan Tunjangan kepada PIHAK KEDUA sesuai dengan ketetapan atau surat keputusan (SK) terpisah yang dikeluarkan oleh PIHAK PERTAMA dengan catatan PIHAK KEDUA telah melakukan absensi digital sesuai dengan ketentuan perusahaan secara baik dan tertib;</li>
  <li>Pembayaran Upah Pokok oleh PIHAK PERTAMA kepada PIHAK KEDUA akan dilaksanakan setiap 1 (satu) bulan sekali setiap pada tanggal <strong>[TGL_GAJIAN]</strong>;</li>
  <li>Tunjangan yang sifatnya berbentuk uang akan diakumulasikan dan akan dibayarkan sesuai dengan ketetapan atau surat keputusan (SK) terpisah yang dikeluarkan oleh PIHAK PERTAMA;</li>
  <li>Pembayaran akan dilaksanakan melalui transfer rekening perusahaan dari <strong>[BANK_PEMBAYARAN]</strong>.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 5<br><u>JAM KERJA</u></strong></p>
<p>Jam aktif bekerja yang dimaksud dalam perjanjian ini disepakati oleh Para Pihak mengikuti jadwal kerja yang diatur dalam peraturan perusahaan dengan tidak menyalahi aturan perundang-undangan yang berlaku;</p>

<p style="text-align:center;"><strong>PASAL 6<br><u>PENILAIAN PELAKSANAAN TUGAS</u></strong></p>
<p>Untuk kepentingan perusahaan, selama masa kerja PIHAK PERTAMA akan melaksanakan penilaian kerja kepada PIHAK KEDUA sesuai dengan yang ditetapkan perusahaan dalam hal:</p>
<ol>
  <li>Konduite Karyawan (Peri Kelakuan, kemampuan atau kepatuhan terhadap tata tertib tentang pegawai);</li>
  <li>Kinerja dan Prestasi Karyawan;</li>
  <li>Kontribusi terhadap Perusahaan;</li>
  <li>Kerjasama antar karyawan;</li>
  <li>Etika mengenai keterbukaan dan kerahasiaan informasi.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 7<br><u>DISIPLIN KERJA DAN SANKSI</u></strong></p>
<p>PIHAK PERTAMA akan memberikan sanksi atas pelanggaran disiplin kerja yang dilakukan oleh PIHAK KEDUA sesuai dengan ketentuan yang ditetapkan oleh PIHAK PERTAMA atau Peraturan Perusahaan;</p>

<p style="text-align:center;"><strong>PASAL 8<br><u>MENJAGA KERAHASIAAN PERUSAHAAN</u></strong></p>
<ol>
  <li>PIHAK KEDUA wajib menjaga kerahasiaan informasi maupun data yang diketahui dan/atau dimiliki berkaitan dengan perusahaan PT. Visi Yosindo Medikal dengan tidak memberikan dan/atau menyebarluaskan kepada pihak-pihak yang tidak berkepentingan baik perorangan atau kelompok yang dapat berpotensi merugikan Perusahaan;</li>
  <li>PIHAK KEDUA wajib menjaga kerahasiaan informasi maupun data yang diketahui dan/atau dimiliki oleh PIHAK KEDUA berkaitan dengan Perusahaan PT. Visi Yosindo Medikal saat masih berstatus menjadi karyawan perusahaan atau saat tidak lagi tercatat sebagai karyawan pada perusahaan;</li>
  <li>Terhadap apa yang telah dikerjakan dan diberikan oleh PIHAK KEDUA untuk perusahaan tidak terbatas terhadap pelatihan/seminar/kegiatan apapun yang mana memberikan benefit ilmu terhadap PIHAK KEDUA dan dibiayai oleh perusahaan menjadi hak milik perusahaan PT. Visi Yosindo Medikal dan PIHAK KEDUA membuat resume atau rangkuman pelatihan agar dapat digunakan sebagaimana mestinya, apabila PIHAK KEDUA mengambil sedikit, sebagian atau seluruhnya untuk kepentingan pihak/atau organisasi lain, maka PIHAK KEDUA bersedia ditindak sesuai dengan peraturan perusahaan dan/atau perundang-undangan yang berlaku;</li>
  <li>PIHAK KEDUA bersedia membayar biaya pelatihan/seminar/kegiatan apapun yang mana memberikan benefit ilmu terhadap PIHAK KEDUA dengan ketentuan sebagai berikut:
    <ol type="a">
      <li>Jika PIHAK KEDUA dalam status masa kontrak, dan resign kurang dari 1 (satu) tahun dihitung dari masa pelatihan yang pertama.</li>
      <li>Jika PIHAK KEDUA dalam status sebagai karyawan tetap, dan resign kurang dari 6 (enam) bulan dari masa pelatihan yang pertama setelah diangkat menjadi karyawan tetap.</li>
    </ol>
  </li>
  <li>PIHAK KEDUA bersedia dikenakan sanksi dari PIHAK PERTAMA sesuai dengan ketentuan peraturan perusahaan dan/atau peraturan perundang-undangan yang berlaku apabila PIHAK KEDUA lalai atau dengan sengaja berbuat sesuatu yang mengakibatkan tersebarnya data dan/atau informasi milik perusahaan yang diketahui atau dimiliki baik saat masih berstatus karyawan perusahaan atau saat tidak lagi tercatat sebagai karyawan perusahaan;</li>
</ol>

<p style="text-align:center;"><strong>PASAL 9<br><u>PENYELESAIAN KELUH KESAH</u></strong></p>
<p>Apabila dalam melaksanakan tugas PIHAK KEDUA merasa tidak puas atas perlakuan dari pihak Perusahaan maka dapat melakukan penyampaian keluh kesah secara lisan kepada atasannya dan setelah menyampaikan keluh kesah tersebut secara lisan kepada atasannya, menurut PIHAK KEDUA tidak mendapat tanggapan yang semestinya, maka PIHAK KEDUA dapat mengajukan keluh kesah secara tertulis kepada atasan yang lebih tinggi dari atasannya tersebut.</p>

<p style="text-align:center;"><strong>PASAL 10<br><u>BERAKHIRNYA PERJANJIAN</u></strong></p>
<ol>
  <li>PKWT ini berakhir demi hukum, dan hubungan kerja antara PIHAK KEDUA dan PIHAK PERTAMA putus dengan sendirinya, apabila jangka waktu tersebut Pasal 2 terpenuhi dan Para Pihak bersepakat untuk tidak memperpanjang kontrak, maka PIHAK KEDUA tidak berhak menuntut apapun pada PIHAK PERTAMA atau sesuai dengan PP.</li>
  <li>PIHAK KEDUA tidak dibenarkan bekerja pada perusahaan lain/terdaftar sebagai karyawan pada perusahaan lain;</li>
  <li>Pengakhiran hubungan kerja oleh salah satu pihak sebelum jangka waktu perjanjian ini berakhir bukan karena ketentuan pada Pasal 61 UU 6/2023 jo UU 13/2003, maka sesuai dengan ketentuan pada Pasal 62 UU 13/2003 salah satu pihak yang mengakhiri hubungan kerja diwajibkan membayar ganti rugi kepada pihak lainnya sebesar upah pekerja/buruh sampai batas waktu berakhirnya jangka waktu perjanjian kerja;</li>
  <li>PIHAK PERTAMA memiliki hak untuk mengakhiri perjanjian kerja ini secara sepihak tanpa memberikan uang ganti rugi dengan alasan tertentu seperti:
    <ol type="a">
      <li>PIHAK PERTAMA mengalami Pailit;</li>
      <li>PIHAK KEDUA Tidak masuk kerja atau mangkir dari pekerjaan selama 5 hari kerja berturut-turut tanpa keterangan tertulis ataupun alasan sah yang bisa dibenarkan oleh ketentuan perundang-undangan yang berlaku dan ketentuan perusahaan;</li>
      <li>PIHAK KEDUA Melakukan izin pada jam kerja sebanyak 5 kali dalam 1 bulan dengan alasan apapun sehingga tidak dapat aktif bekerja;</li>
      <li>PIHAK KEDUA Melakukan tindak kejahatan pidana maupun perdata;</li>
      <li>PIHAK KEDUA Menyalahgunakan wewenang dan jabatan untuk kepentingan pribadi;</li>
      <li>PIHAK KEDUA Melakukan pelanggaran berencana yang merugikan PIHAK PERTAMA;</li>
      <li>PIHAK KEDUA Melakukan perjudian di tempat kerja dan atau waktu jam kerja;</li>
      <li>PIHAK KEDUA Melakukan mabuk-mabukan, konsumsi narkotika dan atau obat-obatan yang terlarang di lingkungan kerja dan atau waktu jam kerja;</li>
      <li>PIHAK KEDUA Melakukan keributan atau keonaran yang mengganggu situasi bekerja di lingkungan perusahaan;</li>
      <li>PIHAK KEDUA Melakukan penghasutan dan atau membuat hambatan pekerjaan perusahaan;</li>
      <li>PIHAK KEDUA Melakukan membongkar atau membocorkan rahasia Perusahaan atau mencemarkan nama baik Perusahaan yang seharusnya dirahasiakan kecuali untuk kepentingan negara Republik Indonesia;</li>
      <li>PIHAK KEDUA Melakukan hal-hal yang bertentangan dengan moral, etika, agama, hukum/peraturan yang berlaku, dan/atau bertentangan dengan kewajibannya sebagai Warga Negara Indonesia (WNI);</li>
      <li>PIHAK KEDUA yang mengundurkan diri mengambil sedikit, sebagian atau seluruh hasil kerja yang telah dikerjakan selama bekerja di perusahaan untuk kepentingan pribadi atau suatu kelompok yang mana akan berakibat kepada mobilitas pekerjaan PIHAK PERTAMA serta pada kerahasiaan Perusahaan;</li>
      <li>PIHAK KEDUA yang mengundurkan diri melakukan tindakan merusak, menghilangkan, mengambil sedikit, sebagian ataupun seluruhnya atas hasil dan pekerjaan yang telah dikerjakannya selama bekerja di Perusahaan dan/atau dengan PIHAK PERTAMA;</li>
      <li>PIHAK KEDUA melakukan pelanggaran tata tertib dan telah diberikan SP 3.</li>
    </ol>
  </li>
</ol>

<p style="text-align:center;"><strong>PASAL 11<br><u>PENGUNDURAN DIRI</u></strong></p>
<ol>
  <li>PIHAK KEDUA wajib menyampaikan pemberitahuan secara tertulis kepada PIHAK PERTAMA paling lambat 30 hari sebelum pengunduran diri;</li>
  <li>Sebelum tiba jatuh tanggal pengunduran diri PIHAK KEDUA wajib melakukan serah terima seluruh pekerjaan beserta peralatan yang digunakan pada saat bekerja di perusahaan kepada PIHAK PERTAMA melalui karyawan baru/karyawan pengganti atau ke pihak yang diberikan wewenang dengan dibuktikan menggunakan formulir serah terima jabatan dan pekerjaan;</li>
  <li>Jika resign dilakukan PIHAK KEDUA maka PIHAK PERTAMA hanya memberikan gaji terakhir sesuai dengan perhitungan 1 (satu) bulan hari kerja karyawan;</li>
  <li>Sesuai pada ketentuan Pasal 1338 KUH Perdata yang mana &ldquo;Semua persetujuan yang dibuat sesuai dengan undang-undang berlaku sebagai undang-undang bagi mereka yang membuatnya. Persetujuan itu tidak dapat ditarik kembali selain dengan kesepakatan kedua belah pihak, atau karena alasan-alasan yang ditentukan oleh undang-undang. Persetujuan harus dilaksanakan dengan itikad baik&rdquo; maka dengan demikian, jika PIHAK KEDUA tidak mematuhi atau melanggar ketentuan perjanjian pada Pasal 11 ayat (1) dan PP, maka PIHAK KEDUA tidak mendapatkan gaji terakhir sebagaimana yang dimaksud pada Pasal 11 ayat (3) di atas dan PIHAK KEDUA membayar ganti rugi kepada PIHAK PERTAMA sebesar upah pekerja/buruh sampai batas waktu berakhirnya jangka waktu perjanjian kerja sesuai dengan Pasal 10 ayat (2) dan Pasal 8 ayat (4) yang dibayarkan pada tanggal pengajuan resign atau selambat-lambatnya ketika selesai melakukan serah terima jabatan atau pekerjaan sesuai pada Pasal 11 ayat (2) di atas;</li>
</ol>

<p style="text-align:center;"><strong>PASAL 12<br><u>KEADAAN KAHAR / FORCE MAJEURE</u></strong></p>
<ol>
  <li>Yang dimaksud dengan keadaan kahar adalah suatu kejadian atau keadaan yang terjadi karena hal-hal diluar kemampuan Para Pihak untuk dapat mencegahnya seperti: yang disebabkan oleh pelaksanaan undang-undang, peraturan-peraturan atau instruksi-instruksi yang dikeluarkan oleh Pemerintah Republik Indonesia, kebakaran, ledakan, banjir, gempa bumi, topan/badai, hujan yang luar biasa, peperangan, huru-hara, keributan, blokade, perselisihan perburuhan, pemogokan massal dan wabah penyakit, dan hal lain yang tidak disebutkan disini yang secara langsung berpengaruh bagi perusahaan serta Perjanjian Kerjasama ini;</li>
  <li>Salah satu pihak dalam Perjanjian Kerjasama ini tidak dapat menuntut Pihak lainnya untuk melaksanakan atau memenuhi ketentuan-ketentuan Perjanjian Kerjasama ini atau menganggap pihak lainnya telah melanggar Perjanjian ini apabila pihak lain tersebut tidak dapat melaksanakan atau memenuhi ketentuan-ketentuan Perjanjian ini karena adanya keadaan kahar.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 13<br><u>SOSIALISASI PERATURAN PERUSAHAAN</u></strong></p>
<p>Dalam pelaksanaan Perjanjian Kerja Waktu Tertentu ini PIHAK PERTAMA wajib memberikan penjelasan isi PP dan PIHAK KEDUA wajib mematuhi PP.</p>

<p style="text-align:center;"><strong>PASAL 14<br><u>PEMAHAMAN ISI DAN JANJI LAIN DILUAR PKWT</u></strong></p>
<ol>
  <li>Bahwa setelah membaca, mengerti dan memahami seluruh isi dan maksud yang terkandung dalam pasal-pasal PKWT ini, termasuk pasal-pasal yang ada dalam PP, maka PIHAK KEDUA setuju dan sepakat untuk mengikatkan diri dengan menandatangani PKWT ini;</li>
  <li>PIHAK PERTAMA dan PIHAK KEDUA menyatakan bahwa tidak ada janji-janji lainnya selain kesepakatan yang tertulis dalam pasal-pasal PKWT ini.</li>
</ol>

<p style="text-align:center;"><strong>PASAL 15<br><u>PENYELESAIAN PERSELISIHAN</u></strong></p>
<p>Apabila terjadi perselisihan pendapat mengenai pelaksanaan PKWT ini, akan diselesaikan secara musyawarah antara PIHAK PERTAMA dan PIHAK KEDUA, dan apabila perselisihan tersebut tidak terselesaikan antara kedua belah pihak, akan diselesaikan secara bipartite antara Perusahaan dengan Perwakilan pekerja PT. Visi Yosindo Medikal dan apabila perselisihan tersebut tidak selesai secara bipartite akan diselesaikan secara tripartite dengan pejabat perantara dari Instansi yang membidangi Ketenagakerjaan dan/atau sesuai dengan ketentuan peraturan perundangan ketenagakerjaan yang berlaku.</p>

<p style="text-align:center;"><strong>PASAL 16<br><u>PENUTUP</u></strong></p>
<p>PKWT ini dibuat pada hari <strong>[HARI_SURAT]</strong> tanggal <strong>([TGL_SURAT_PENUTUP])</strong> dalam rangkap 2 (dua), masing-masing mempunyai kekuatan hukum yang sama, berkas pertama dan kedua bermaterai cukup dan ditandatangani oleh kedua belah pihak dalam keadaan sadar, sehat dan tanpa tekanan dari siapapun juga.</p>
HTML;
    }

    public function index()
    {
        grantAccessFor('all');

        $page_data['switch']     = 'kepegawaian';
        $page_data['page_name']  = 'pkwt/v_list';
        $page_data['page_title'] = 'Perjanjian Kerja Waktu Tertentu (PKWT)';
        $page_data['page_desc']  = 'Kelola, edit ketentuan, dan cetak dokumen PKWT pegawai tidak tetap';
        $page_data['list_pkwt']  = $this->db->order_by('id', 'DESC')->get('pkwt_surat')->result();

        $this->load->view('index', $page_data);
    }

    public function create()
    {
        grantAccessFor('all');

        $count = $this->db->count_all('pkwt_surat') + 1;
        $romawi = array(1=>'I',2=>'II',3=>'III',4=>'IV',5=>'V',6=>'VI',7=>'VII',8=>'VIII',9=>'IX',10=>'X',11=>'XI',12=>'XII');
        $bln = $romawi[(int)date('n')];

        $page_data['switch']            = 'home';
        $page_data['page_name']         = 'pkwt/v_form';
        $page_data['page_title']        = 'Buat PKWT Baru';
        $page_data['page_desc']         = 'Lengkapi data pegawai dan sesuaikan isi ketentuan PKWT';
        $page_data['default_nomor']     = str_pad($count, 3, '0', STR_PAD_LEFT) . '/PKWT/VYM/' . $bln . '/' . date('Y');
        $page_data['default_ketentuan'] = $this->_defaultKetentuanHtml();
        $page_data['karyawan_list']     = $this->db->select('pengguna_id, nama, nik, jabatan, alamat, tgl_lahir, pendidikan')->where('is_active', 1)->order_by('nama', 'ASC')->get('pengguna')->result();
        $page_data['pkwt']              = null;

        $this->load->view('index', $page_data);
    }

    public function edit($id = 0)
    {
        grantAccessFor('all');
        $id = (int) $id;
        $row = $this->db->where('id', $id)->get('pkwt_surat')->row();
        if (!$row) {
            redirect('pkwt');
        }

        $page_data['switch']            = 'home';
        $page_data['page_name']         = 'pkwt/v_form';
        $page_data['page_title']        = 'Edit PKWT';
        $page_data['page_desc']         = 'Ubah data atau isi ketentuan PKWT';
        $page_data['default_nomor']     = $row->nomor_surat;
        $page_data['default_ketentuan'] = $row->isi_ketentuan ?: $this->_defaultKetentuanHtml();
        $page_data['karyawan_list']     = $this->db->select('pengguna_id, nama, nik, jabatan, alamat, tgl_lahir, pendidikan')->where('is_active', 1)->order_by('nama', 'ASC')->get('pengguna')->result();
        $page_data['pkwt']              = $row;

        $this->load->view('index', $page_data);
    }

    public function save()
    {
        grantAccessFor('all');
        header('Content-Type: application/json');

        $id = (int) $this->input->post('id');
        $data = array(
            'nomor_surat'       => trim((string) $this->input->post('nomor_surat', TRUE)),
            'hari_surat'        => trim((string) $this->input->post('hari_surat', TRUE)),
            'tanggal_surat'     => $this->input->post('tanggal_surat', TRUE),
            'pihak1_nama'       => trim((string) $this->input->post('pihak1_nama', TRUE)),
            'pihak1_jabatan'    => trim((string) $this->input->post('pihak1_jabatan', TRUE)),
            'pihak1_perusahaan' => trim((string) $this->input->post('pihak1_perusahaan', TRUE)),
            'pihak1_alamat'     => trim((string) $this->input->post('pihak1_alamat', TRUE)),
            'pihak1_id'         => $this->input->post('pihak1_id') ? (int) $this->input->post('pihak1_id') : 54,
            'pengguna_id'       => $this->input->post('pengguna_id') ? (int) $this->input->post('pengguna_id') : NULL,
            'pihak2_nama'       => trim((string) $this->input->post('pihak2_nama', TRUE)),
            'pihak2_nik'        => trim((string) $this->input->post('pihak2_nik', TRUE)),
            'pihak2_ttl'        => trim((string) $this->input->post('pihak2_ttl', TRUE)),
            'pihak2_jk'         => trim((string) $this->input->post('pihak2_jk', TRUE)),
            'pihak2_pendidikan' => trim((string) $this->input->post('pihak2_pendidikan', TRUE)),
            'pihak2_alamat'     => trim((string) $this->input->post('pihak2_alamat', TRUE)),
            'posisi'            => trim((string) $this->input->post('posisi', TRUE)),
            'durasi_teks'       => trim((string) $this->input->post('durasi_teks', TRUE)),
            'tgl_mulai'         => $this->input->post('tgl_mulai', TRUE) ?: NULL,
            'tgl_selesai'       => $this->input->post('tgl_selesai', TRUE) ?: NULL,
            'upah_pokok'        => (int) preg_replace('/[^0-9]/', '', (string) $this->input->post('upah_pokok')),
            'upah_terbilang'    => trim((string) $this->input->post('upah_terbilang', TRUE)),
            'tgl_gajian'        => trim((string) $this->input->post('tgl_gajian', TRUE)),
            'bank_pembayaran'   => trim((string) $this->input->post('bank_pembayaran', TRUE)),
            'isi_ketentuan'     => $this->input->post('isi_ketentuan'),
        );

        if (empty($data['nomor_surat']) || empty($data['pihak2_nama'])) {
            echo json_encode(array('status' => 'error', 'message' => 'Nomor surat dan Nama Pihak Kedua wajib diisi.'));
            die;
        }

        $isNew = ($id <= 0);
        if ($id > 0) {
            $this->db->where('id', $id)->update('pkwt_surat', $data);
        } else {
            $data['created_by'] = (int) sessPenggunaId();
            $this->db->insert('pkwt_surat', $data);
            $id = $this->db->insert_id();
        }

        // Saat PKWT baru diterbitkan, kirim notifikasi ke Pihak Kedua terlebih dahulu
        if ($isNew && !empty($data['pengguna_id'])) {
            $this->_sendPkwtNotif(
                (int) $data['pengguna_id'],
                $id,
                'PKWT Baru Menunggu Tanda Tangan Anda (' . $data['nomor_surat'] . ')',
                'Anda menerima dokumen *PKWT (' . $data['nomor_surat'] . ')* untuk posisi *' . ($data['posisi'] ?: '-') . '*. Silakan periksa dan lakukan penandatanganan terlebih dahulu melalui tautan berikut:'
            );
        }

        echo json_encode(array('status' => 'success', 'message' => 'Dokumen PKWT berhasil disimpan.', 'id' => $id));
        die;
    }

    public function detail($id = 0)
    {
        grantAccessFor('all');
        $id = (int) $id;
        $row = $this->db->where('id', $id)->get('pkwt_surat')->row();
        if (!$row) {
            redirect('pkwt');
        }

        $page_data['switch']     = 'kepegawaian';
        $page_data['page_name']  = 'pkwt/v_detail';
        $page_data['page_title'] = 'Detail & Tanda Tangan PKWT';
        $page_data['page_desc']  = 'Review dokumen dan status penandatanganan PKWT';
        $page_data['pkwt']       = $row;
        $page_data['ketentuan']  = $this->_renderKetentuan($row);

        $this->load->view('index', $page_data);
    }

    private function _renderKetentuan($row)
    {
        $ketentuan = $row->isi_ketentuan ?: $this->_defaultKetentuanHtml();
        $replacements = array(
            '[DURASI_TEKS]'       => htmlspecialchars((string) $row->durasi_teks),
            '[TGL_MULAI]'         => $row->tgl_mulai ? date('d-m-Y', strtotime($row->tgl_mulai)) : '-',
            '[TGL_SELESAI]'       => $row->tgl_selesai ? date('d-m-Y', strtotime($row->tgl_selesai)) : '-',
            '[POSISI]'            => htmlspecialchars((string) $row->posisi),
            '[UPAH_POKOK]'        => 'Rp ' . number_format((int) $row->upah_pokok, 0, ',', ','),
            '[UPAH_TERBILANG]'    => htmlspecialchars((string) $row->upah_terbilang),
            '[TGL_GAJIAN]'        => htmlspecialchars((string) $row->tgl_gajian),
            '[BANK_PEMBAYARAN]'   => htmlspecialchars((string) $row->bank_pembayaran),
            '[HARI_SURAT]'        => htmlspecialchars((string) $row->hari_surat),
            '[TGL_SURAT_PENUTUP]' => $row->tanggal_surat ? date('d-m-Y', strtotime($row->tanggal_surat)) : '-',
        );
        return strtr($ketentuan, $replacements);
    }

    public function sign($id = 0)
    {
        grantAccessFor('all');
        header('Content-Type: application/json');
        $id = (int) $id;
        $pihak = $this->input->post('pihak', TRUE);
        $row = $this->db->where('id', $id)->get('pkwt_surat')->row();

        if (!$row) {
            echo json_encode(array('status' => 'error', 'message' => 'Data PKWT tidak ditemukan.'));
            die;
        }

        $now = date('Y-m-d H:i:s');
        if ($pihak === 'pihak2') {
            if ((int) $row->ttd_pihak2 === 1) {
                echo json_encode(array('status' => 'error', 'message' => 'Pihak Kedua sudah menandatangani PKWT ini.'));
                die;
            }
            $this->db->where('id', $id)->update('pkwt_surat', array(
                'ttd_pihak2'    => 1,
                'ttd_pihak2_at' => $now,
            ));

            // Setelah Pihak Kedua tanda tangan, kirim notifikasi ke Pihak Pertama
            $pihak1Id = !empty($row->pihak1_id) ? (int) $row->pihak1_id : 54;
            $this->_sendPkwtNotif(
                $pihak1Id,
                $id,
                'PKWT ' . $row->nomor_surat . ' Telah Ditandatangani Pihak Kedua',
                'Dokumen *PKWT (' . $row->nomor_surat . ')* atas nama *' . $row->pihak2_nama . '* telah ditandatangani oleh Pihak Kedua dan menunggu tanda tangan Anda (Pihak Pertama).'
            );

            echo json_encode(array('status' => 'success', 'message' => 'PKWT berhasil ditandatangani oleh Pihak Kedua. Notifikasi telah dikirim ke Pihak Pertama.'));
            die;
        } elseif ($pihak === 'pihak1') {
            if ((int) $row->ttd_pihak2 !== 1) {
                echo json_encode(array('status' => 'error', 'message' => 'Menunggu Pihak Kedua menandatangani terlebih dahulu.'));
                die;
            }
            if ((int) $row->ttd_pihak1 === 1) {
                echo json_encode(array('status' => 'error', 'message' => 'Pihak Pertama sudah menandatangani PKWT ini.'));
                die;
            }
            $this->db->where('id', $id)->update('pkwt_surat', array(
                'ttd_pihak1'    => 1,
                'ttd_pihak1_at' => $now,
            ));

            if (!empty($row->pengguna_id)) {
                $this->_sendPkwtNotif(
                    (int) $row->pengguna_id,
                    $id,
                    'PKWT ' . $row->nomor_surat . ' Selesai Ditandatangani',
                    'Dokumen *PKWT (' . $row->nomor_surat . ')* telah selesai ditandatangani oleh Pihak Pertama (' . $row->pihak1_nama . ').'
                );
            }

            echo json_encode(array('status' => 'success', 'message' => 'PKWT berhasil ditandatangani oleh Pihak Pertama.'));
            die;
        }

        echo json_encode(array('status' => 'error', 'message' => 'Parameter pihak tidak valid.'));
        die;
    }

    private function _sendPkwtNotif($targetUserId, $pkwtId, $inboxTitle, $waBody)
    {
        if ($targetUserId <= 0) return;

        $detailRel = 'pkwt/detail/' . $pkwtId;
        $detailUrl = 'https://office.visiyosindo.id/' . $detailRel;

        $this->load->model('md_notifikasi');
        $this->md_notifikasi->pushInboxNotif(
            $targetUserId,
            $inboxTitle,
            $detailRel,
            sessPenggunaId(),
            $pkwtId,
            16
        );

        $userRows = $this->md_pengguna->getById($targetUserId);
        if (!empty($userRows[0]) && !empty($userRows[0]->no_hp)) {
            $user = $userRows[0];
            $dataWa = array(
                'devId'    => hostWa('2'),
                'penerima' => $user->no_hp,
                'pesan'    => '*Pemberitahuan PKWT*'
                    . '%0A%0ADear ' . $user->nama . ','
                    . '%0A' . $waBody
                    . '%0A%0ALihat & Tanda Tangani:'
                    . '%0A' . $detailUrl
                    . '%0A%0ATerima kasih.'
            );
            sendWa($dataWa);
        }
    }

    public function print_pkwt($id = 0)
    {
        grantAccessFor('all');
        $id = (int) $id;
        $row = $this->db->where('id', $id)->get('pkwt_surat')->row();
        if (!$row) {
            show_404();
        }

        $ketentuan = $row->isi_ketentuan ?: $this->_defaultKetentuanHtml();
        $replacements = array(
            '[DURASI_TEKS]'       => htmlspecialchars((string) $row->durasi_teks),
            '[TGL_MULAI]'         => $row->tgl_mulai ? date('d-m-Y', strtotime($row->tgl_mulai)) : '-',
            '[TGL_SELESAI]'       => $row->tgl_selesai ? date('d-m-Y', strtotime($row->tgl_selesai)) : '-',
            '[POSISI]'            => htmlspecialchars((string) $row->posisi),
            '[UPAH_POKOK]'        => 'Rp ' . number_format((int) $row->upah_pokok, 0, ',', ','),
            '[UPAH_TERBILANG]'    => htmlspecialchars((string) $row->upah_terbilang),
            '[TGL_GAJIAN]'        => htmlspecialchars((string) $row->tgl_gajian),
            '[BANK_PEMBAYARAN]'   => htmlspecialchars((string) $row->bank_pembayaran),
            '[HARI_SURAT]'        => htmlspecialchars((string) $row->hari_surat),
            '[TGL_SURAT_PENUTUP]' => $row->tanggal_surat ? date('d-m-Y', strtotime($row->tanggal_surat)) : '-',
        );
        $ketentuan = strtr($ketentuan, $replacements);

        $data['pkwt']      = $row;
        $data['ketentuan'] = $ketentuan;
        $this->load->view('pages/pkwt/v_print', $data);
    }

    public function delete($id = 0)
    {
        grantAccessFor('all');
        header('Content-Type: application/json');
        if (!in_array((int) sessPenggunaId(), array(58, 771, 69, 744), true)) {
            echo json_encode(array('status' => 'error', 'message' => 'Anda tidak memiliki akses untuk menghapus PKWT.'));
            die;
        }
        $id = (int) $id;
        if ($id <= 0) {
            echo json_encode(array('status' => 'error', 'message' => 'ID tidak valid.'));
            die;
        }
        $this->db->where('id', $id)->delete('pkwt_surat');
        echo json_encode(array('status' => 'success', 'message' => 'PKWT berhasil dihapus.'));
        die;
    }
}
