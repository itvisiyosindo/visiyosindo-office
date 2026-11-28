<?php
$accCssPath = FCPATH . 'assets/css/acc_accurate.css';
$accCssVer  = file_exists($accCssPath) ? filemtime($accCssPath) : time();
?>
<link rel="stylesheet" href="<?= base_url('assets/css/acc_accurate.css?v=' . $accCssVer) ?>">
