<?php
if (empty($GLOBALS['_visi_acc_css_loaded'])) {
    $GLOBALS['_visi_acc_css_loaded'] = true;
    $accCssPath = FCPATH . 'assets/css/acc_accurate.css';
    $accCssVer  = file_exists($accCssPath) ? filemtime($accCssPath) : time();
    echo '<link rel="stylesheet" href="' . base_url('assets/css/acc_accurate.css?v=' . $accCssVer) . '">' . "\n";
}
