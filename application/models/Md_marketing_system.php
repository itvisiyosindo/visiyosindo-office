<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Core infrastructure model for Sistem Marketing Terintegrasi VYM (TSK/2026/12/291).
 * Handles idempotent auto-migration, Master Konfigurasi (Spec C & I), Audit Trail (Spec G),
 * Forecast Snapshots (Spec L4/L7), Read-only Stock Readiness (Spec L7/L8), & Prospect 360.
 */
class Md_marketing_system extends CI_Model
{
    private static $schemaChecked       = false;
    private static $configCache         = null;
    private static $marketingUsersCache = null;
    private const  SCHEMA_VERSION = '20261231_crm_v4-kpimanual';

    public const ACTIVITY_TYPES = [
        'FU BY PHONE',
        'VISIT',
    ];

    public const OUTPUT_OPTIONS = [
        'BROADCAST',
        'PENAWARAN',
        'PRESENTASI',
        'DEMO',
        'NEGOSIASI HARGA',
        'FINALISASI CLOSSING DEAL',
    ];

    public const LOST_REASON_OPTIONS = [
        'BUDGET TIDAK TERSEDIA',
        'HARGA TIDAK KOMPETITIF',
        'SPESIFIKASI TIDAK SESUAI',
        'CUSTOMER MEMILIH KOMPETITOR LAIN',
        'PENDING',
        'TIDAK ADA RESPON CUSTOMER',
        'TIDAK MENDAPATKAN PERSETUJUAN MANAJEMEN',
        'LAINNYA (KLIK MANUAL)',
    ];

    public const DEFAULT_CLOSING_DOC_TYPES = [
        'Purchase Order (PO) Customer',
        'Kontrak / SPK',
        'Surat Pesanan / E-Purchasing',
        'Konfirmasi Order Resmi',
    ];

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Jakarta');
        $this->load->library('Marketing_kpi_engine');
        $this->ensureSchema();
    }

    /**
     * Auto-migrasi idempoten seluruh tabel mkt_* dan kolom ringan pada tabel legacy.
     * Menggunakan $db = $this->db (hindari isset($this->db) pada CI_Model) + sql_mode fallback.
     */
    public function ensureSchema(): bool
    {
        if (self::$schemaChecked) {
            return true;
        }

        $db = $this->db;
        if (!$db && $this->load) {
            $this->load->database();
            $db = $this->db;
        }
        if (!$db) {
            return false;
        }
        if (empty($db->conn_id) && method_exists($db, 'initialize')) {
            $db->initialize();
        }
        if (empty($db->conn_id)) {
            return false;
        }

        self::$schemaChecked = true;
        $origDebug = $db->db_debug;
        $db->db_debug = false;

        // Fast-path: 1 query check di mkt_config agar tidak menjalankan 97 query DDL/SHOW setiap request!
        $verQ = @$db->select('config_value')->where('config_key', '_schema_version')->get('mkt_config');
        if ($verQ && $verQ->num_rows() > 0 && (string)$verQ->row()->config_value === self::SCHEMA_VERSION) {
            $db->db_debug = $origDebug;
            return true;
        }

        $ddlStatements = [
            "CREATE TABLE IF NOT EXISTS `mkt_config` (
                `config_key` VARCHAR(80) NOT NULL,
                `config_value` TEXT NULL,
                `config_group` VARCHAR(40) NOT NULL DEFAULT 'general',
                `description` VARCHAR(255) NULL,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`config_key`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_kpi_targets` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `marketing_id` INT(11) NOT NULL DEFAULT 0,
                `target_visit` INT(11) NULL DEFAULT NULL,
                `target_presentation_demo` INT(11) NULL DEFAULT NULL,
                `target_consultation_followup` INT(11) NULL DEFAULT NULL,
                `target_new_prospect` INT(11) NULL DEFAULT NULL,
                `target_active_pipeline_count` INT(11) NULL DEFAULT NULL,
                `target_active_pipeline_value` DECIMAL(18,2) NULL DEFAULT NULL,
                `active_pipeline_mode` VARCHAR(16) NOT NULL DEFAULT 'count',
                `target_closing_count` INT(11) NULL DEFAULT NULL,
                `target_new_customer` INT(11) NULL DEFAULT NULL,
                `target_omzet` DECIMAL(18,2) NULL DEFAULT NULL,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_mkt_kpi_period` (`tahun`, `bulan`, `marketing_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_kpi_manual` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `tahun` SMALLINT(4) NOT NULL,
                `bulan` TINYINT(2) NOT NULL,
                `marketing_id` INT(11) NOT NULL,
                `laporan_funnel` INT(11) NULL DEFAULT NULL,
                `omset` DECIMAL(18,2) NULL DEFAULT NULL,
                `new_customer` INT(11) NULL DEFAULT NULL,
                `closing_deal` INT(11) NULL DEFAULT NULL,
                `penawaran` INT(11) NULL DEFAULT NULL,
                `demo_presentasi` INT(11) NULL DEFAULT NULL,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_mkt_kpi_manual_period` (`tahun`, `bulan`, `marketing_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_opportunities` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `opportunity_code` VARCHAR(32) NOT NULL,
                `prospect_id` INT(11) NOT NULL,
                `customer_id` INT(11) NULL DEFAULT NULL,
                `pic_id` INT(11) NULL DEFAULT NULL,
                `marketing_owner_id` INT(11) NOT NULL,
                `title` VARCHAR(200) NOT NULL,
                `funnel_status` VARCHAR(20) NOT NULL DEFAULT 'COOL',
                `closing_probability` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `opportunity_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `expected_closing_date` DATE NULL DEFAULT NULL,
                `expected_closing_month` CHAR(7) NULL DEFAULT NULL,
                `next_action` TEXT NULL,
                `next_followup_date` DATE NULL DEFAULT NULL,
                `last_actual_contact_date` DATE NULL DEFAULT NULL,
                `closing_validation_status` VARCHAR(20) NOT NULL DEFAULT 'NONE',
                `closing_submitted_by` INT(11) NULL DEFAULT NULL,
                `closing_submitted_at` DATETIME NULL DEFAULT NULL,
                `closing_doc_type` VARCHAR(80) NULL DEFAULT NULL,
                `closing_evidence_path` VARCHAR(255) NULL DEFAULT NULL,
                `closing_validated_by` INT(11) NULL DEFAULT NULL,
                `closing_validated_at` DATETIME NULL DEFAULT NULL,
                `closing_validated_value` DECIMAL(18,2) NULL DEFAULT NULL,
                `closing_date` DATE NULL DEFAULT NULL,
                `closing_notes` TEXT NULL,
                `loss_reason` TEXT NULL,
                `notes` TEXT NULL,
                `legacy_target_id` INT(11) NULL DEFAULT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_opportunity_code` (`opportunity_code`),
                KEY `idx_opp_prospect` (`prospect_id`),
                KEY `idx_opp_owner_status` (`marketing_owner_id`, `funnel_status`),
                KEY `idx_opp_closing_month` (`expected_closing_month`),
                KEY `idx_opp_contact_date` (`last_actual_contact_date`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_opportunity_lines` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `opportunity_id` INT(11) NOT NULL,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `nama_produk` VARCHAR(200) NOT NULL,
                `kategori` VARCHAR(100) NULL DEFAULT NULL,
                `brand` VARCHAR(100) NULL DEFAULT NULL,
                `uom` VARCHAR(40) NOT NULL DEFAULT 'unit',
                `rencana_qty` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
                `confirmed_qty` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `est_unit_price` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `est_total_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `alasan_order` VARCHAR(80) NULL DEFAULT NULL,
                `status_kebutuhan` VARCHAR(40) NOT NULL DEFAULT 'Belum Terkonfirmasi',
                `target_order_date` DATE NULL DEFAULT NULL,
                `target_order_month` CHAR(7) NULL DEFAULT NULL,
                `expected_delivery_date` DATE NULL DEFAULT NULL,
                `expected_delivery_month` CHAR(7) NULL DEFAULT NULL,
                `budget_status` VARCHAR(40) NOT NULL DEFAULT 'Belum Diketahui',
                `sumber_anggaran` VARCHAR(150) NULL DEFAULT NULL,
                `proses_pengadaan` VARCHAR(80) NULL DEFAULT NULL,
                `lead_time_days` INT(11) NULL DEFAULT NULL,
                `catatan_kesiapan` TEXT NULL,
                `last_confirmation_date` DATE NULL DEFAULT NULL,
                `last_activity_id` INT(11) NULL DEFAULT NULL,
                `evidence_path` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                KEY `idx_line_opp` (`opportunity_id`),
                KEY `idx_line_barang` (`id_barang`),
                KEY `idx_line_order_month` (`target_order_month`),
                KEY `idx_line_delivery_month` (`expected_delivery_month`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_delivery_schedules` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `opportunity_line_id` INT(11) NOT NULL,
                `opportunity_id` INT(11) NOT NULL,
                `delivery_date` DATE NOT NULL,
                `delivery_month` CHAR(7) NOT NULL,
                `qty` DECIMAL(12,2) NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'Planned',
                `notes` VARCHAR(255) NULL DEFAULT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_deliv_line` (`opportunity_line_id`),
                KEY `idx_deliv_month` (`delivery_month`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_weekly_plans` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `plan_code` VARCHAR(32) NOT NULL,
                `tahun` SMALLINT(4) NOT NULL,
                `minggu_ke` TINYINT(2) NOT NULL,
                `week_start_date` DATE NOT NULL,
                `week_end_date` DATE NOT NULL,
                `marketing_id` INT(11) NOT NULL,
                `prospect_id` INT(11) NOT NULL,
                `pic_id` INT(11) NOT NULL,
                `opportunity_id` INT(11) NULL DEFAULT NULL,
                `activity_type` VARCHAR(40) NOT NULL,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `produk_topik` VARCHAR(200) NOT NULL,
                `objective` TEXT NOT NULL,
                `expected_output` TEXT NULL,
                `planned_date` DATE NOT NULL,
                `planned_time` TIME NULL DEFAULT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                `submitted_at` DATETIME NULL DEFAULT NULL,
                `approved_by` INT(11) NULL DEFAULT NULL,
                `approved_at` DATETIME NULL DEFAULT NULL,
                `approval_notes` TEXT NULL,
                `realized_activity_id` INT(11) NULL DEFAULT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_plan_code` (`plan_code`),
                KEY `idx_plan_mkt_date` (`marketing_id`, `planned_date`),
                KEY `idx_plan_status` (`status`),
                KEY `idx_plan_opp` (`opportunity_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_weekly_plan_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `plan_id` INT(11) NOT NULL,
                `opportunity_id` INT(11) NULL DEFAULT NULL,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `nama_produk` VARCHAR(200) NOT NULL,
                `current_funnel_status` VARCHAR(20) NOT NULL DEFAULT '-',
                `opportunity_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_wpi_plan` (`plan_id`),
                KEY `idx_wpi_opp` (`opportunity_id`),
                KEY `idx_wpi_barang` (`id_barang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_transfer_requests` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `opportunity_id` INT(11) NOT NULL,
                `weekly_plan_id` INT(11) NULL DEFAULT NULL,
                `previous_owner_id` INT(11) NOT NULL,
                `requested_owner_id` INT(11) NOT NULL,
                `reason` TEXT NOT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'Pending',
                `approver_id` INT(11) NULL DEFAULT NULL,
                `approved_at` DATETIME NULL DEFAULT NULL,
                `effective_date` DATE NULL DEFAULT NULL,
                `decision_notes` TEXT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_trf_opp` (`opportunity_id`),
                KEY `idx_trf_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_daily_activities` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `activity_code` VARCHAR(32) NOT NULL,
                `plan_id` INT(11) NULL DEFAULT NULL,
                `prospect_id` INT(11) NOT NULL,
                `opportunity_id` INT(11) NULL DEFAULT NULL,
                `marketing_assignment_id` INT(11) NOT NULL,
                `activity_owner_id` INT(11) NOT NULL,
                `followup_owner_id` INT(11) NOT NULL,
                `actual_date` DATE NOT NULL,
                `actual_time` TIME NULL DEFAULT NULL,
                `actual_pic_id` INT(11) NULL DEFAULT NULL,
                `actual_pic_name` VARCHAR(150) NULL DEFAULT NULL,
                `activity_type` VARCHAR(40) NOT NULL,
                `execution_category` VARCHAR(20) NOT NULL DEFAULT 'Planned',
                `is_on_schedule` TINYINT(1) NOT NULL DEFAULT 0,
                `is_actual_contact` TINYINT(1) NOT NULL DEFAULT 1,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `produk_topik` VARCHAR(200) NULL DEFAULT NULL,
                `lead_status` VARCHAR(20) NULL DEFAULT NULL,
                `result_summary` TEXT NOT NULL,
                `customer_response` TEXT NULL,
                `next_action` TEXT NULL,
                `next_followup_date` DATE NULL DEFAULT NULL,
                `evidence_path` VARCHAR(255) NULL DEFAULT NULL,
                `evidence_notes` TEXT NULL,
                `verification_status` VARCHAR(25) NOT NULL DEFAULT 'Submitted',
                `verified_by` INT(11) NULL DEFAULT NULL,
                `verified_at` DATETIME NULL DEFAULT NULL,
                `verification_notes` TEXT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_activity_code` (`activity_code`),
                KEY `idx_act_plan` (`plan_id`),
                KEY `idx_act_owner_date` (`activity_owner_id`, `actual_date`),
                KEY `idx_act_verif` (`verification_status`),
                KEY `idx_act_opp` (`opportunity_id`),
                KEY `idx_act_lead_status` (`lead_status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_daily_activity_items` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `activity_id` INT(11) NOT NULL,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `nama_produk` VARCHAR(200) NOT NULL,
                `uom` VARCHAR(40) NOT NULL DEFAULT 'unit',
                `qty` DECIMAL(12,2) NOT NULL DEFAULT 1.00,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_act_item_act` (`activity_id`),
                KEY `idx_act_item_barang` (`id_barang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_quotations` (
                `id` INT(11) NOT NULL AUTO_INCREMENT,
                `quotation_code` VARCHAR(32) NOT NULL,
                `opportunity_id` INT(11) NOT NULL,
                `sph_id` INT(11) NULL DEFAULT NULL,
                `quotation_no` VARCHAR(100) NOT NULL,
                `revision_no` INT(11) NOT NULL DEFAULT 1,
                `parent_quotation_id` INT(11) NULL DEFAULT NULL,
                `quotation_date` DATE NOT NULL,
                `valid_until` DATE NULL DEFAULT NULL,
                `subtotal` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `discount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `total_amount` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `items_json` LONGTEXT NULL,
                `status` VARCHAR(20) NOT NULL DEFAULT 'Draft',
                `evidence_path` VARCHAR(255) NULL DEFAULT NULL,
                `notes` TEXT NULL,
                `created_by` INT(11) NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                `updated_by` INT(11) NULL,
                `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                `deleted` TINYINT(1) NOT NULL DEFAULT 0,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uniq_quotation_code` (`quotation_code`),
                KEY `idx_qt_opp` (`opportunity_id`),
                KEY `idx_qt_sph` (`sph_id`),
                KEY `idx_qt_status` (`status`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_audit_history` (
                `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
                `entity_type` VARCHAR(40) NOT NULL,
                `entity_id` INT(11) NOT NULL,
                `opportunity_id` INT(11) NULL DEFAULT NULL,
                `prospect_id` INT(11) NULL DEFAULT NULL,
                `event_type` VARCHAR(60) NOT NULL,
                `field_name` VARCHAR(80) NULL DEFAULT NULL,
                `old_value` TEXT NULL,
                `new_value` TEXT NULL,
                `snapshot_json` LONGTEXT NULL,
                `reason` TEXT NULL,
                `changed_by` INT(11) NULL DEFAULT NULL,
                `changed_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_audit_entity` (`entity_type`, `entity_id`),
                KEY `idx_audit_opp` (`opportunity_id`),
                KEY `idx_audit_prospect` (`prospect_id`),
                KEY `idx_audit_time` (`changed_at`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",

            "CREATE TABLE IF NOT EXISTS `mkt_forecast_snapshots` (
                `id` BIGINT(20) NOT NULL AUTO_INCREMENT,
                `snapshot_date` DATE NOT NULL,
                `snapshot_month` CHAR(7) NOT NULL,
                `snapshot_reason` VARCHAR(100) NULL DEFAULT NULL,
                `opportunity_id` INT(11) NOT NULL,
                `opportunity_line_id` INT(11) NULL DEFAULT NULL,
                `marketing_owner_id` INT(11) NOT NULL,
                `prospect_id` INT(11) NOT NULL,
                `id_barang` INT(11) NULL DEFAULT NULL,
                `nama_produk` VARCHAR(200) NULL DEFAULT NULL,
                `funnel_status` VARCHAR(20) NOT NULL,
                `closing_probability` DECIMAL(5,2) NOT NULL DEFAULT 0.00,
                `rencana_qty` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
                `est_total_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `weighted_qty` DECIMAL(12,4) NOT NULL DEFAULT 0.0000,
                `weighted_value` DECIMAL(18,2) NOT NULL DEFAULT 0.00,
                `expected_closing_month` CHAR(7) NULL DEFAULT NULL,
                `target_order_month` CHAR(7) NULL DEFAULT NULL,
                `expected_delivery_month` CHAR(7) NULL DEFAULT NULL,
                `created_by` INT(11) NULL DEFAULT NULL,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                KEY `idx_snap_month` (`snapshot_month`, `opportunity_id`),
                KEY `idx_snap_opp` (`opportunity_id`),
                KEY `idx_snap_barang` (`id_barang`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
        ];

        foreach ($ddlStatements as $sql) {
            @$db->query($sql);
        }

        // Safe column additions on legacy & marketing CRM tables with strict sql_mode fallback
        $this->_ensureLegacyColumn($db, 'calonpelangganpic', 'is_active', 'TINYINT(1) NOT NULL DEFAULT 1');
        $this->_ensureLegacyColumn($db, 'sph_penawaran', 'opportunity_id', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'calonpelanggan', 'sumber_prospek', 'VARCHAR(60) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'calonpelanggan', 'lifecycle_status', "VARCHAR(30) NOT NULL DEFAULT 'Prospect'");

        // Per-product Opportunity, Lost Management, Reopen & Competitor columns
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'id_barang', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'nama_produk', 'VARCHAR(200) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'qty', 'DECIMAL(12,2) NOT NULL DEFAULT 1.00');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'uom', "VARCHAR(40) NOT NULL DEFAULT 'unit'");
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'lost_date', 'DATE NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'lost_reason_code', 'VARCHAR(100) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'lost_description', 'TEXT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'lost_value', 'DECIMAL(18,2) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopened_date', 'DATE NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopen_reason', 'TEXT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopen_approved_by', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopen_approved_at', 'DATETIME NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopen_status', "VARCHAR(20) NOT NULL DEFAULT 'NONE'");
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'reopen_target_status', 'VARCHAR(20) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'competitor_name', 'VARCHAR(200) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'competitor_value', 'DECIMAL(18,2) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'last_output', 'VARCHAR(255) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_opportunities', 'last_gdrive_link', 'VARCHAR(500) NULL DEFAULT NULL');

        // Weekly Plan carry-over / reschedule / reopen HOLD linkage
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'source_plan_id', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'source_activity_id', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'is_searching_need', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'is_reopen_hold', 'TINYINT(1) NOT NULL DEFAULT 0');
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'reopen_reason', 'TEXT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_weekly_plans', 'reopen_target_status', 'VARCHAR(20) NULL DEFAULT NULL');

        // Daily Activity reschedule, output, competitor, modality & GDrive link
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'lead_status', 'VARCHAR(20) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'reschedule_date', 'DATE NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'output_tags', 'VARCHAR(255) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'competitor_name', 'VARCHAR(200) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'competitor_value', 'DECIMAL(18,2) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'gdrive_link', 'VARCHAR(500) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'added_modality_id', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'added_modality_label', 'VARCHAR(255) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activities', 'expected_closing_month', 'CHAR(7) NULL DEFAULT NULL');

        // Per-product Daily Activity items (status, nilai, prob, exp closing, lost reason)
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'opportunity_id', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'prev_funnel_status', 'VARCHAR(20) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'funnel_status', 'VARCHAR(20) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'opportunity_value', 'DECIMAL(18,2) NOT NULL DEFAULT 0.00');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'closing_probability', 'DECIMAL(5,2) NOT NULL DEFAULT 0.00');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'expected_closing_month', 'CHAR(7) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'lost_reason_code', 'VARCHAR(100) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_daily_activity_items', 'lost_description', 'TEXT NULL');

        // Kolom tambahan KPI 6 indikator (Laporan Funnel & Penawaran)
        $this->_ensureLegacyColumn($db, 'mkt_kpi_targets', 'target_laporan_funnel', 'INT(11) NULL DEFAULT NULL');
        $this->_ensureLegacyColumn($db, 'mkt_kpi_targets', 'target_penawaran', 'INT(11) NULL DEFAULT NULL');

        // Simpan penanda versi skema agar request berikutnya cukup 1 query cek
        $hasVer = @$db->where('config_key', '_schema_version')->count_all_results('mkt_config');
        if ($hasVer) {
            @$db->where('config_key', '_schema_version')->update('mkt_config', [
                'config_value' => self::SCHEMA_VERSION,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        } else {
            @$db->insert('mkt_config', [
                'config_key'   => '_schema_version',
                'config_value' => self::SCHEMA_VERSION,
                'config_group' => 'system',
                'description'  => 'Versi auto-migrasi skema Marketing CRM',
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        }

        $db->db_debug = $origDebug;
        return true;
    }

    private function _ensureLegacyColumn($db, string $table, string $column, string $definition): void
    {
        $tblChk = @$db->query("SHOW TABLES LIKE " . $db->escape($table));
        if (!$tblChk || $tblChk->num_rows() === 0) {
            return;
        }
        $colChk = @$db->query("SHOW COLUMNS FROM `{$table}` LIKE " . $db->escape($column));
        if ($colChk && $colChk->num_rows() > 0) {
            return;
        }
        $ok = @$db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
        if (!$ok) {
            $modeQ   = @$db->query("SELECT @@SESSION.sql_mode AS m");
            $modeRow = $modeQ ? $modeQ->row() : null;
            $origMode = $modeRow ? (string)$modeRow->m : null;
            @$db->query("SET SESSION sql_mode = ''");
            @$db->query("ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}");
            if ($origMode !== null) {
                @$db->query("SET SESSION sql_mode = " . $db->escape($origMode));
            }
        }
    }

    // =========================================================================
    // MASTER KONFIGURASI (Spec C & I — tidak ada angka asumsi yang dikunci mati)
    // =========================================================================

    public function getAllConfig(): array
    {
        if (self::$configCache !== null) {
            return self::$configCache;
        }
        $defaults = [
            'prob_cool'                  => '',   // Wajib disahkan manajemen di Master Konfigurasi (Spec I.2)
            'prob_warm'                  => '',
            'prob_hot'                   => '',
            'prob_confirmed'             => '0',
            'funnel_criteria_cool'       => 'Prospek awal; kebutuhan/minat/budget belum terkonfirmasi.',
            'funnel_criteria_warm'       => 'Kebutuhan atau ketertarikan teridentifikasi; proses komunikasi berkembang.',
            'funnel_criteria_hot'        => 'Peluang konkret: permintaan quotation, demo lanjutan, pembahasan anggaran/negosiasi.',
            'daily_target_method'        => 'working_days', // working_days | calendar_days | custom_days
            'daily_target_custom_days'   => '22',
            'kpi_cap_max'                => '120',
            'kpi_empty_target_rule'      => 'reweight_active',
            'overdue_days_threshold'     => '30',
            'verifier_user_ids'          => '[]',
            'closing_validator_user_ids' => '[]',
            'closing_doc_types'          => json_encode(self::DEFAULT_CLOSING_DOC_TYPES),
            'revenue_recognition_note'   => 'Omzet realisasi hanya bersumber dari Faktur Penjualan/Invoice Accounting berstatus POSTED (non-PROFORMA, dikurangi retur).',
            'cutoff_day'                 => '31',
            'enable_wa_notif'            => '1',
            'cron_overdue_token'         => 'vym_mkt_overdue_2026',
        ];

        $rows = $this->db->get('mkt_config')->result();
        foreach ($rows as $r) {
            $defaults[$r->config_key] = $r->config_value;
        }
        self::$configCache = $defaults;
        return $defaults;
    }

    public function getConfigValue(string $key, $fallback = null)
    {
        $cfg = $this->getAllConfig();
        return array_key_exists($key, $cfg) ? $cfg[$key] : $fallback;
    }

    public function saveConfigBatch(array $pairs, int $userId, string $group = 'general'): bool
    {
        $oldCfg = $this->getAllConfig();
        foreach ($pairs as $key => $val) {
            $valStr = is_array($val) ? json_encode(array_values($val)) : (string)$val;
            $exists = $this->db->where('config_key', $key)->count_all_results('mkt_config') > 0;
            $row = [
                'config_value' => $valStr,
                'config_group' => $group,
                'updated_by'   => $userId,
                'updated_at'   => date('Y-m-d H:i:s'),
            ];
            if ($exists) {
                $this->db->where('config_key', $key)->update('mkt_config', $row);
            } else {
                $row['config_key'] = $key;
                $this->db->insert('mkt_config', $row);
            }
            $oldVal = $oldCfg[$key] ?? null;
            if ((string)$oldVal !== $valStr) {
                $this->logHistory('config', 0, 'config_updated', $key, $oldVal, $valStr, null, 'Update Master Konfigurasi Marketing', $userId);
            }
        }
        self::$configCache = null;
        return true;
    }

    /**
     * Kembalikan peta probabilitas COOL/WARM/HOT dari Master Konfigurasi.
     * Jika belum dikonfigurasi manajemen, mengembalikan 0.0 (tidak menanam angka simulasi permanen)
     * dan flag `configured => false` agar UI menampilkan peringatan Go-Live Spec I.
     */
    public function getProbabilityMaster(): array
    {
        $cfg = $this->getAllConfig();
        $cool = ($cfg['prob_cool'] !== '' && is_numeric($cfg['prob_cool'])) ? (float)$cfg['prob_cool'] : null;
        $warm = ($cfg['prob_warm'] !== '' && is_numeric($cfg['prob_warm'])) ? (float)$cfg['prob_warm'] : null;
        $hot  = ($cfg['prob_hot']  !== '' && is_numeric($cfg['prob_hot']))  ? (float)$cfg['prob_hot']  : null;
        $configured = ($cool !== null && $warm !== null && $hot !== null && $cfg['prob_confirmed'] === '1');

        return [
            'configured' => $configured,
            'COOL'       => $cool ?? 0.0,
            'WARM'       => $warm ?? 0.0,
            'HOT'        => $hot  ?? 0.0,
            'HOLD'       => 0.0,
            'CLOSED-WON' => 100.0,
            'CLOSED-LOST'=> 0.0,
        ];
    }

    public function getClosingDocTypes(): array
    {
        $raw = json_decode((string)$this->getConfigValue('closing_doc_types', '[]'), true);
        if (!is_array($raw) || empty($raw)) {
            return self::DEFAULT_CLOSING_DOC_TYPES;
        }
        return array_values(array_filter(array_map('trim', $raw)));
    }

    // =========================================================================
    // ROLE & KEWENANGAN KONFIGURABEL (Spec D1, D2, D6, I)
    // =========================================================================

    public function canManageConfig(): bool
    {
        return isAdmin() || isEksekutif() || isHrd() || (int)sessPenggunaId() === 754;
    }

    public function canApproveWeeklyPlan(?int $userId = null): bool
    {
        $uid = $userId ?? (int)sessPenggunaId();
        if (isAdmin() || isEksekutif() || isHrd() || $uid === 33 || $uid === 54 || $uid === 754) {
            return true;
        }
        $jab = strtolower((string)$this->session->userdata('jabatan'));
        return (strpos($jab, 'general manager') !== false || strpos($jab, 'direktur') !== false || strpos($jab, 'director') !== false);
    }

    public function canVerifyDailyActivity(?int $userId = null): bool
    {
        $uid = $userId ?? (int)sessPenggunaId();
        if (isAdmin() || $uid === 754) {
            return true;
        }
        $ids = json_decode((string)$this->getConfigValue('verifier_user_ids', '[]'), true);
        if (is_array($ids) && !empty($ids)) {
            return in_array($uid, array_map('intval', $ids), true);
        }
        // Fallback default sebelum manajemen mengisi daftar spesifik di Master Konfigurasi
        return $this->canApproveWeeklyPlan($uid);
    }

    public function canValidateClosing(?int $userId = null): bool
    {
        $uid = $userId ?? (int)sessPenggunaId();
        if (isAdmin() || $uid === 754) {
            return true;
        }
        $ids = json_decode((string)$this->getConfigValue('closing_validator_user_ids', '[]'), true);
        if (is_array($ids) && !empty($ids)) {
            return in_array($uid, array_map('intval', $ids), true);
        }
        return $this->canApproveWeeklyPlan($uid);
    }

    public function isMarketingManagerOrAdmin(): bool
    {
        return $this->canManageConfig() || $this->canApproveWeeklyPlan() || $this->canVerifyDailyActivity() || $this->canValidateClosing();
    }

    // =========================================================================
    // TARGET KPI MASTER (Spec A, C, E, I)
    // =========================================================================

    public function getKpiTargetsYear(int $tahun, int $marketingId = 0): array
    {
        $rows = $this->db->where('tahun', $tahun)
            ->where('marketing_id', max(0, $marketingId))
            ->order_by('bulan', 'ASC')
            ->get('mkt_kpi_targets')
            ->result_array();
        $map = [];
        foreach ($rows as $r) {
            $map[(int)$r['bulan']] = $r;
        }
        return $map;
    }

    /**
     * Daftar marketing_id (> 0) yang sudah memiliki target KPI khusus pada tahun tertentu.
     */
    public function getConfiguredKpiMarketingIds(int $tahun): array
    {
        $rows = $this->db->distinct()
            ->select('marketing_id')
            ->where('tahun', $tahun)
            ->where('marketing_id >', 0)
            ->get('mkt_kpi_targets')
            ->result_array();
        return array_values(array_map(function ($r) {
            return (int)$r['marketing_id'];
        }, $rows));
    }

    private function _parseKpiNumericMoney($v): ?float
    {
        if ($v === '' || $v === null) {
            return null;
        }
        if (is_int($v) || is_float($v)) {
            return max(0.0, (float)$v);
        }
        $s = trim((string)$v);
        $s = preg_replace('/[^0-9.,\-]/', '', $s);
        if ($s === '' || $s === '-') {
            return null;
        }
        if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $s) || substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } elseif (preg_match('/^\d+,\d{1,2}$/', $s)) {
            $s = str_replace(',', '.', $s);
        } else {
            $s = str_replace(',', '', $s);
        }
        return max(0.0, (float)$s);
    }

    private function _formatKpiTargetRow(?array $row): array
    {
        return [
            'target_laporan_funnel'        => isset($row['target_laporan_funnel']) && $row['target_laporan_funnel'] !== null ? (float)$row['target_laporan_funnel'] : null,
            'target_visit'                 => isset($row['target_visit']) && $row['target_visit'] !== null ? (float)$row['target_visit'] : null,
            'target_presentation_demo'     => isset($row['target_presentation_demo']) && $row['target_presentation_demo'] !== null ? (float)$row['target_presentation_demo'] : null,
            'target_consultation_followup' => isset($row['target_consultation_followup']) && $row['target_consultation_followup'] !== null ? (float)$row['target_consultation_followup'] : null,
            'target_new_prospect'          => isset($row['target_new_prospect']) && $row['target_new_prospect'] !== null ? (float)$row['target_new_prospect'] : null,
            'target_penawaran'             => isset($row['target_penawaran']) && $row['target_penawaran'] !== null ? (float)$row['target_penawaran'] : null,
            'target_active_pipeline_count' => isset($row['target_active_pipeline_count']) && $row['target_active_pipeline_count'] !== null ? (float)$row['target_active_pipeline_count'] : null,
            'target_active_pipeline_value' => isset($row['target_active_pipeline_value']) && $row['target_active_pipeline_value'] !== null ? (float)$row['target_active_pipeline_value'] : null,
            'active_pipeline_mode'         => $row['active_pipeline_mode'] ?? 'count',
            'target_closing_count'         => isset($row['target_closing_count']) && $row['target_closing_count'] !== null ? (float)$row['target_closing_count'] : null,
            'target_new_customer'          => isset($row['target_new_customer']) && $row['target_new_customer'] !== null ? (float)$row['target_new_customer'] : null,
            'target_omzet'                 => isset($row['target_omzet']) && $row['target_omzet'] !== null ? (float)$row['target_omzet'] : null,
        ];
    }

    public function getKpiTargetForMonth(int $tahun, int $bulan, ?int $marketingId = null): array
    {
        $customRow = null;
        if ($marketingId !== null && $marketingId > 0) {
            $ids = in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId];
            $cRows = $this->db->where(['tahun' => $tahun, 'bulan' => $bulan])
                ->where_in('marketing_id', $ids)
                ->get('mkt_kpi_targets')
                ->result_array();
            foreach ($cRows as $cr) {
                if ((int)$cr['marketing_id'] === $marketingId) {
                    $customRow = $cr;
                    break;
                }
            }
            if ($customRow === null && !empty($cRows)) {
                $customRow = $cRows[0];
            }
        }

        $defaultRow = $this->db->where(['tahun' => $tahun, 'bulan' => $bulan, 'marketing_id' => 0])
            ->get('mkt_kpi_targets')
            ->row_array();

        $res = $this->_formatKpiTargetRow($customRow !== null ? $customRow : $defaultRow);
        $hasCustomOmzet = ($customRow !== null && isset($customRow['target_omzet']) && (float)$customRow['target_omzet'] > 0);

        // Prioritas target omzet: (1) Target khusus per marketing di Master Konfigurasi,
        // (2) marketing_target_bulanan jika belum diisi khusus, (3) fallback standar default mkt_kpi_targets.
        if (!$hasCustomOmzet && $marketingId !== null && $marketingId > 0 && $this->db->table_exists('marketing_target_bulanan')) {
            $ids = in_array($marketingId, [54, 72, 77], true) ? [54, 72, 77] : [$marketingId];
            $tRow = $this->db->select_sum('target_nominal')
                ->where_in('marketing_id', $ids)
                ->where(['tahun' => $tahun, 'bulan' => $bulan])
                ->get('marketing_target_bulanan')
                ->row();
            if ($tRow && (float)$tRow->target_nominal > 0) {
                $res['target_omzet'] = (float)$tRow->target_nominal;
            }
        }

        return $res;
    }

    public function saveKpiTargetMonth(int $tahun, int $bulan, array $payload, int $userId, int $marketingId = 0): bool
    {
        $marketingId = max(0, $marketingId);
        $cleanNullableInt = function ($v) {
            return ($v === '' || $v === null) ? null : max(0, (int)$v);
        };

        $mode = (string)($payload['active_pipeline_mode'] ?? 'count');
        $data = [
            'tahun'                        => $tahun,
            'bulan'                        => $bulan,
            'marketing_id'                 => $marketingId,
            'target_laporan_funnel'        => $cleanNullableInt($payload['target_laporan_funnel'] ?? null),
            'target_visit'                 => $cleanNullableInt($payload['target_visit'] ?? null),
            'target_presentation_demo'     => $cleanNullableInt($payload['target_presentation_demo'] ?? null),
            'target_consultation_followup' => $cleanNullableInt($payload['target_consultation_followup'] ?? null),
            'target_new_prospect'          => $cleanNullableInt($payload['target_new_prospect'] ?? null),
            'target_penawaran'             => $cleanNullableInt($payload['target_penawaran'] ?? null),
            'target_active_pipeline_count' => $cleanNullableInt($payload['target_active_pipeline_count'] ?? null),
            'target_active_pipeline_value' => $this->_parseKpiNumericMoney($payload['target_active_pipeline_value'] ?? null),
            'active_pipeline_mode'         => in_array($mode, ['count', 'value'], true) ? $mode : 'count',
            'target_closing_count'         => $cleanNullableInt($payload['target_closing_count'] ?? null),
            'target_new_customer'          => $cleanNullableInt($payload['target_new_customer'] ?? null),
            'target_omzet'                 => $this->_parseKpiNumericMoney($payload['target_omzet'] ?? null),
            'updated_by'                   => $userId,
            'updated_at'                   => date('Y-m-d H:i:s'),
        ];

        $hasAnyValue = (
            $data['target_laporan_funnel'] !== null ||
            $data['target_visit'] !== null ||
            $data['target_presentation_demo'] !== null ||
            $data['target_consultation_followup'] !== null ||
            $data['target_new_prospect'] !== null ||
            $data['target_penawaran'] !== null ||
            $data['target_active_pipeline_count'] !== null ||
            $data['target_active_pipeline_value'] !== null ||
            $data['target_closing_count'] !== null ||
            $data['target_new_customer'] !== null ||
            $data['target_omzet'] !== null
        );

        $existing = $this->db->get_where('mkt_kpi_targets', ['tahun' => $tahun, 'bulan' => $bulan, 'marketing_id' => $marketingId])->row();
        if ($marketingId > 0 && !$hasAnyValue) {
            // Jika seluruh kolom dikosongkan untuk marketing tertentu, hapus override agar kembali memakai Standar Default
            if ($existing) {
                $this->db->where('id', $existing->id)->delete('mkt_kpi_targets');
            }
        } elseif ($existing) {
            $this->db->where('id', $existing->id)->update('mkt_kpi_targets', $data);
        } else {
            $this->db->insert('mkt_kpi_targets', $data);
        }
        $scopeTag = $marketingId > 0 ? " [MKT#{$marketingId}]" : ' [DEFAULT]';
        $this->logHistory('config', $bulan, 'kpi_target_updated', "{$tahun}-" . sprintf('%02d', $bulan) . $scopeTag, null, json_encode($data), null, 'Update Target KPI Bulanan' . $scopeTag, $userId);
        return true;
    }

    // =========================================================================
    // INPUT MANUAL AKTUAL KPI (6 indikator, per marketing per bulan)
    // =========================================================================

    /** Aktual manual satu tahun untuk satu marketing, dengan kunci nomor bulan. */
    public function getKpiManualYear(int $tahun, int $marketingId): array
    {
        $map = [];
        foreach ($this->_kpiManualRows(['tahun' => $tahun, 'marketing_id' => $marketingId]) as $r) {
            $map[(int)$r['bulan']] = $r;
        }
        return $map;
    }

    /** Aktual manual satu bulan untuk semua marketing, dengan kunci marketing_id. */
    public function getKpiManualMonth(int $tahun, int $bulan): array
    {
        $map = [];
        foreach ($this->_kpiManualRows(['tahun' => $tahun, 'bulan' => $bulan]) as $r) {
            $map[(int)$r['marketing_id']] = $r;
        }
        return $map;
    }

    private function _kpiManualRows(array $where): array
    {
        if (!$this->db->table_exists('mkt_kpi_manual')) {
            return [];
        }
        return $this->db->where($where)->get('mkt_kpi_manual')->result_array();
    }

    /**
     * Simpan aktual manual satu bulan. Kolom kosong = indikator itu dihitung otomatis;
     * bila semua kolom kosong, baris bulan tersebut dihapus.
     * Mengembalikan true hanya bila ada perubahan yang tersimpan.
     */
    public function saveKpiManualMonth(int $tahun, int $bulan, int $marketingId, array $payload, int $userId): bool
    {
        $data = [];
        foreach (Marketing_kpi_engine::KPI6_KEYS as $key) {
            $raw = trim((string)($payload[$key] ?? ''));
            if ($key === 'omset') {
                $data[$key] = $this->_parseKpiNumericMoney($raw);
            } else {
                $data[$key] = $raw === '' ? null : max(0, (int)$raw);
            }
        }

        $where = ['tahun' => $tahun, 'bulan' => $bulan, 'marketing_id' => $marketingId];
        $old   = $this->db->get_where('mkt_kpi_manual', $where)->row_array();
        $changed = false;
        foreach ($data as $key => $val) {
            $oldVal = $old[$key] ?? null;
            if (($oldVal === null) !== ($val === null) || ($val !== null && abs((float)$oldVal - (float)$val) > 0.001)) {
                $changed = true;
                break;
            }
        }
        if (!$changed) {
            return false;
        }

        $isEmpty = count(array_filter($data, function ($v) { return $v !== null; })) === 0;
        if ($isEmpty) {
            $ok = $this->db->where($where)->delete('mkt_kpi_manual');
        } else {
            $row = $data + ['updated_by' => $userId, 'updated_at' => date('Y-m-d H:i:s')];
            $ok = $old
                ? $this->db->where($where)->update('mkt_kpi_manual', $row)
                : $this->db->insert('mkt_kpi_manual', $where + $row);
        }
        if (!$ok) {
            throw new RuntimeException('Gagal menyimpan KPI manual bulan ' . $bulan);
        }
        $this->logHistory(
            'config', $bulan, 'kpi_manual_updated',
            sprintf('%04d-%02d [MKT#%d]', $tahun, $bulan, $marketingId),
            $old ? json_encode(array_intersect_key($old, $data)) : null,
            json_encode($data), null, 'Input manual aktual KPI Marketing', $userId
        );
        return true;
    }

    // =========================================================================
    // AUDIT TRAIL & FORECAST SNAPSHOT (Spec G, L4, L7)
    // =========================================================================

    public function logHistory(
        string $entityType,
        int $entityId,
        string $eventType,
        ?string $fieldName = null,
        $oldValue = null,
        $newValue = null,
        ?array $snapshot = null,
        ?string $reason = null,
        ?int $userId = null,
        ?int $opportunityId = null,
        ?int $prospectId = null
    ): void {
        $this->db->insert('mkt_audit_history', [
            'entity_type'    => $entityType,
            'entity_id'      => $entityId,
            'opportunity_id' => $opportunityId,
            'prospect_id'    => $prospectId,
            'event_type'     => $eventType,
            'field_name'     => $fieldName,
            'old_value'      => is_array($oldValue) ? json_encode($oldValue) : ($oldValue !== null ? (string)$oldValue : null),
            'new_value'      => is_array($newValue) ? json_encode($newValue) : ($newValue !== null ? (string)$newValue : null),
            'snapshot_json'  => $snapshot !== null ? json_encode($snapshot) : null,
            'reason'         => $reason,
            'changed_by'     => $userId ?? (int)sessPenggunaId(),
            'changed_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    public function getAuditHistory(?string $entityType = null, ?int $entityId = null, ?int $opportunityId = null, ?int $prospectId = null, int $limit = 100): array
    {
        $this->db->select('h.*, p.nama AS changed_by_name')
            ->from('mkt_audit_history h')
            ->join('pengguna p', 'p.pengguna_id = h.changed_by', 'left');
        if ($entityType !== null) {
            $this->db->where('h.entity_type', $entityType);
        }
        if ($entityId !== null) {
            $this->db->where('h.entity_id', $entityId);
        }
        if ($opportunityId !== null) {
            $this->db->where('h.opportunity_id', $opportunityId);
        }
        if ($prospectId !== null) {
            $this->db->where('h.prospect_id', $prospectId);
        }
        return $this->db->order_by('h.id', 'DESC')->limit($limit)->get()->result_array();
    }

    /**
     * Simpan snapshot forecast ketika Opportunity / Product Line dibuat atau berubah (Spec L4/L7).
     */
    public function recordForecastSnapshot(int $opportunityId, string $reason = 'update', ?int $userId = null): void
    {
        $opp = $this->db->get_where('mkt_opportunities', ['id' => $opportunityId, 'deleted' => 0])->row();
        if (!$opp) {
            return;
        }
        $lines = $this->db->get_where('mkt_opportunity_lines', ['opportunity_id' => $opportunityId, 'deleted' => 0])->result();
        $today = date('Y-m-d');
        $month = date('Y-m');
        $prob  = (float)$opp->closing_probability;
        $uid   = $userId ?? (int)sessPenggunaId();

        if (empty($lines)) {
            $val = (float)$opp->opportunity_value;
            $this->db->insert('mkt_forecast_snapshots', [
                'snapshot_date'          => $today,
                'snapshot_month'         => $month,
                'snapshot_reason'        => $reason,
                'opportunity_id'         => $opp->id,
                'opportunity_line_id'    => null,
                'marketing_owner_id'     => $opp->marketing_owner_id,
                'prospect_id'            => $opp->prospect_id,
                'id_barang'              => null,
                'nama_produk'            => $opp->title,
                'funnel_status'          => $opp->funnel_status,
                'closing_probability'    => $prob,
                'rencana_qty'            => 0,
                'est_total_value'        => $val,
                'weighted_qty'           => 0,
                'weighted_value'         => round($val * ($prob / 100.0), 2),
                'expected_closing_month' => $opp->expected_closing_month,
                'target_order_month'     => $opp->expected_closing_month,
                'expected_delivery_month'=> null,
                'created_by'             => $uid,
                'created_at'             => date('Y-m-d H:i:s'),
            ]);
            return;
        }

        $batch = [];
        foreach ($lines as $ln) {
            $qty = (float)$ln->rencana_qty;
            $val = (float)$ln->est_total_value;
            $batch[] = [
                'snapshot_date'          => $today,
                'snapshot_month'         => $month,
                'snapshot_reason'        => $reason,
                'opportunity_id'         => $opp->id,
                'opportunity_line_id'    => $ln->id,
                'marketing_owner_id'     => $opp->marketing_owner_id,
                'prospect_id'            => $opp->prospect_id,
                'id_barang'              => $ln->id_barang,
                'nama_produk'            => $ln->nama_produk,
                'funnel_status'          => $opp->funnel_status,
                'closing_probability'    => $prob,
                'rencana_qty'            => $qty,
                'est_total_value'        => $val,
                'weighted_qty'           => round($qty * ($prob / 100.0), 4),
                'weighted_value'         => round($val * ($prob / 100.0), 2),
                'expected_closing_month' => $opp->expected_closing_month,
                'target_order_month'     => $ln->target_order_month,
                'expected_delivery_month'=> $ln->expected_delivery_month,
                'created_by'             => $uid,
                'created_at'             => date('Y-m-d H:i:s'),
            ];
        }
        if (!empty($batch)) {
            $this->db->insert_batch('mkt_forecast_snapshots', $batch);
        }
    }

    // =========================================================================
    // STOCK READINESS READ-ONLY (Spec G & L7/L8 — tidak mereservasi stok)
    // =========================================================================

    public function getStockReadinessMap(array $barangIds = [], bool $includeCommitted = true): array
    {
        $this->db->select("
            db.id_barang,
            COALESCE(SUM(CAST(db.current_stock AS DECIMAL(12,2))), 0) AS available_stock
        ", false)
            ->from('detail_barang db')
            ->where('db.status', 1)
            ->where('db.current_stock IS NOT NULL', null, false)
            ->where("db.current_stock <> ''", null, false)
            ->where("db.current_stock <> '0'", null, false);

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $barangIds))));
        if (!empty($cleanIds)) {
            $this->db->where_in('db.id_barang', $cleanIds);
        }
        $this->db->group_by('db.id_barang');
        $rows = $this->db->get()->result();

        $items = [];
        foreach ($rows as $r) {
            $avail = max(0.0, round((float)$r->available_stock, 2));
            $items[(int)$r->id_barang] = [
                'id_barang'       => (int)$r->id_barang,
                'available_stock' => $avail,
                'committed_stock' => 0.0,
                'free_stock'      => $avail,
                'last_stock_in'   => null,
            ];
        }

        // Hitung stok terikat (committed stock) hanya saat diminta (misal Demand Forecast KPI)
        if ($includeCommitted) {
            $this->db->select("
                l.id_barang,
                COALESCE(SUM(GREATEST(0, COALESCE(l.confirmed_qty, 0) - COALESCE((
                    SELECT SUM(ds.qty) FROM mkt_delivery_schedules ds
                    WHERE ds.opportunity_line_id = l.id AND ds.status = 'Delivered'
                ), 0))), 0) AS committed_qty
            ", false)
                ->from('mkt_opportunity_lines l')
                ->join('mkt_opportunities o', 'o.id = l.opportunity_id', 'inner')
                ->where('l.deleted', 0)
                ->where('o.deleted', 0)
                ->where('o.funnel_status', 'CLOSED-WON')
                ->where('o.closing_validation_status', 'VALIDATED')
                ->where('l.id_barang IS NOT NULL', null, false);
            if (!empty($cleanIds)) {
                $this->db->where_in('l.id_barang', $cleanIds);
            }
            $this->db->group_by('l.id_barang');
            $commRows = $this->db->get()->result();
            foreach ($commRows as $cr) {
                $bid = (int)$cr->id_barang;
                $commQty = round((float)$cr->committed_qty, 2);
                if (!isset($items[$bid])) {
                    $items[$bid] = [
                        'id_barang'       => $bid,
                        'available_stock' => 0.0,
                        'committed_stock' => $commQty,
                        'free_stock'      => 0.0,
                        'last_stock_in'   => null,
                    ];
                } else {
                    $items[$bid]['committed_stock'] = $commQty;
                    $items[$bid]['free_stock']      = max(0.0, round($items[$bid]['available_stock'] - $commQty, 2));
                }
            }
        }

        return [
            'synced_at'             => date('Y-m-d H:i:s'),
            'latest_stock_movement' => null,
            'status'                => 'live_readonly',
            'items'                 => $items,
        ];
    }

    // =========================================================================
    // PROSPECT 360 & PIC SOFT-DEACTIVATE (Spec C, K1, K10)
    // =========================================================================

    public function setPicActiveStatus(int $picId, int $isActive, int $userId, string $reason = ''): bool
    {
        if (!$this->db->field_exists('is_active', 'calonpelangganpic')) {
            return false;
        }
        $pic = $this->db->get_where('calonpelangganpic', ['id' => $picId, 'deleted' => 0])->row();
        if (!$pic) {
            return false;
        }
        $old = isset($pic->is_active) ? (int)$pic->is_active : 1;
        $new = $isActive ? 1 : 0;
        $this->db->where('id', $picId)->update('calonpelangganpic', ['is_active' => $new]);
        $this->logHistory(
            'pic',
            $picId,
            $new ? 'pic_reactivated' : 'pic_deactivated',
            'is_active',
            $old,
            $new,
            ['namapic' => $pic->namapic, 'jabatanpic' => $pic->jabatanpic],
            $reason ?: ($new ? 'Aktifkan kembali PIC' : 'Nonaktifkan PIC lama (Spec C)'),
            $userId,
            null,
            (int)$pic->idpic
        );
        return true;
    }

    public function getProspect360(int $prospectId): ?array
    {
        $prospect = $this->db->select('c.*, prov.nama AS nama_provinsi, k.nama AS nama_kota, p.nama AS owner_nama')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->join('pengguna p', 'p.pengguna_id = COALESCE(NULLIF(c.idmarketing, 0), c.pengguna_id)', 'left', false)
            ->where('c.id', $prospectId)
            ->where('c.deleted', 0)
            ->get()
            ->row_array();
        if (!$prospect) {
            return null;
        }

        $customer = $this->db->where('idcalonpelanggan', $prospectId)
            ->where('deleted', 0)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('pelangganan')
            ->row_array();

        $picQ = $this->db->where('idpic', $prospectId)->where('deleted', 0);
        if ($this->db->field_exists('is_active', 'calonpelangganpic')) {
            $picQ->order_by('is_active', 'DESC');
        }
        $pics = $picQ->order_by('id', 'ASC')->get('calonpelangganpic')->result_array();

        $opportunities = $this->db->select('o.*, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.prospect_id', $prospectId)
            ->where('o.deleted', 0)
            ->order_by('o.id', 'DESC')
            ->get()
            ->result_array();

        $plans = $this->db->select('wp.*, p.nama AS marketing_nama, pic.namapic')
            ->from('mkt_weekly_plans wp')
            ->join('pengguna p', 'p.pengguna_id = wp.marketing_id', 'left')
            ->join('calonpelangganpic pic', 'pic.id = wp.pic_id', 'left')
            ->where('wp.prospect_id', $prospectId)
            ->where('wp.deleted', 0)
            ->order_by('wp.planned_date', 'DESC')
            ->limit(50)
            ->get()
            ->result_array();

        $activities = $this->db->select('a.*, po.nama AS activity_owner_nama, pm.nama AS assignment_nama, pf.nama AS followup_owner_nama, o.opportunity_code')
            ->from('mkt_daily_activities a')
            ->join('pengguna po', 'po.pengguna_id = a.activity_owner_id', 'left')
            ->join('pengguna pm', 'pm.pengguna_id = a.marketing_assignment_id', 'left')
            ->join('pengguna pf', 'pf.pengguna_id = a.followup_owner_id', 'left')
            ->join('mkt_opportunities o', 'o.id = a.opportunity_id', 'left')
            ->where('a.prospect_id', $prospectId)
            ->where('a.deleted', 0)
            ->order_by('a.actual_date', 'DESC')
            ->limit(100)
            ->get()
            ->result_array();

        if (!empty($activities) && $this->db->table_exists('mkt_daily_activity_items')) {
            $actIds = array_column($activities, 'id');
            $itemRows = $this->db->where_in('activity_id', $actIds)->order_by('id', 'ASC')->get('mkt_daily_activity_items')->result_array();
            $itemMap = [];
            foreach ($itemRows as $ir) {
                $itemMap[(int)$ir['activity_id']][] = $ir;
            }
            foreach ($activities as &$ac) {
                $ac['items'] = $itemMap[(int)$ac['id']] ?? [];
            }
            unset($ac);
        }

        $oppIds = array_column($opportunities, 'id');
        $quotations = [];
        if (!empty($oppIds)) {
            $quotations = $this->db->select('q.*, o.opportunity_code, o.title AS opp_title')
                ->from('mkt_quotations q')
                ->join('mkt_opportunities o', 'o.id = q.opportunity_id', 'left')
                ->where_in('q.opportunity_id', $oppIds)
                ->where('q.deleted', 0)
                ->order_by('q.id', 'DESC')
                ->get()
                ->result_array();
        }

        return [
            'prospect'      => $prospect,
            'customer'      => $customer,
            'pics'          => $pics,
            'opportunities' => $opportunities,
            'plans'         => $plans,
            'activities'    => $activities,
            'quotations'    => $quotations,
            'audit_history' => $this->getAuditHistory(null, null, null, $prospectId, 50),
        ];
    }

    // =========================================================================
    // HELPER MASTER DROPDOWN
    // =========================================================================

    public function getActiveUsers(): array
    {
        return $this->db->select('pengguna_id, nama, jabatan, id_divisi')
            ->from('pengguna')
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get()
            ->result_array();
    }

    public function getMarketingUsers(): array
    {
        if (self::$marketingUsersCache !== null) {
            return self::$marketingUsersCache;
        }
        $this->load->model('md_pengguna');
        $rows = $this->md_pengguna->getPenggunaMarketing();
        $out = [];
        foreach ($rows as $r) {
            $out[] = [
                'pengguna_id' => (int)$r->pengguna_id,
                'nama'        => (string)$r->nama,
                'jabatan'     => (string)($r->jabatan ?? ''),
            ];
        }
        self::$marketingUsersCache = $out;
        return $out;
    }

    public function getProductCatalog(): array
    {
        return $this->db->select('b.id_barang, b.kode_barang, b.nama_barang, COALESCE(kb.nama_kategori, "Lainnya") AS nama_kategori, COALESCE(sb.nama_satuan, "unit") AS nama_satuan', false)
            ->from('barang b')
            ->join('kategori_barang kb', 'kb.id_kategori = b.id_kategori', 'left')
            ->join('satuan_barang sb', 'sb.id_satuan = b.id_satuan_barang', 'left')
            ->where('b.status', 1)
            ->order_by('b.nama_barang', 'ASC')
            ->get()
            ->result_array();
    }

    public function getProspectList(): array
    {
        return $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, c.tipecustomer, c.provinsi AS kode_provinsi, prov.nama AS nama_provinsi, k.nama AS nama_kota')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->join('kota k', 'k.id = c.kota', 'left')
            ->where('c.deleted', 0)
            ->order_by('c.namacaloncustomer', 'ASC')
            ->get()
            ->result_array();
    }

    /**
     * Pencarian ringan Prospect untuk Select2 AJAX (hindari memuat 5.800+ <option> di DOM).
     */
    public function searchProspects(string $keyword = '', int $limit = 30, int $page = 1): array
    {
        $limit  = max(5, min(50, $limit));
        $offset = max(0, ($page - 1) * $limit);
        $kw     = trim($keyword);

        $q = $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, prov.nama AS nama_provinsi')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->where('c.deleted', 0);
        if ($kw !== '') {
            $q->group_start()
                ->like('c.namacaloncustomer', $kw)
                ->or_like('c.kodecaloncustomer', $kw)
                ->or_like('prov.nama', $kw)
                ->group_end();
        }
        $rows = $q->order_by('c.namacaloncustomer', 'ASC')
            ->limit($limit + 1, $offset)
            ->get()->result_array();

        $hasMore = count($rows) > $limit;
        if ($hasMore) {
            array_pop($rows);
        }
        $results = [];
        foreach ($rows as $r) {
            $prov = (string)($r['nama_provinsi'] ?: '-');
            $results[] = [
                'id'   => (int)$r['id'],
                'text' => (string)$r['namacaloncustomer'] . ' (' . $prov . ')',
                'code' => (string)($r['kodecaloncustomer'] ?: '-'),
                'prov' => $prov,
            ];
        }
        return ['results' => $results, 'pagination' => ['more' => $hasMore]];
    }

    public function getProspectOptionById(?int $prospectId): ?array
    {
        if (!$prospectId || $prospectId <= 0) {
            return null;
        }
        return $this->db->select('c.id, c.kodecaloncustomer, c.namacaloncustomer, prov.nama AS nama_provinsi')
            ->from('calonpelanggan c')
            ->join('provinsi prov', 'prov.kode = c.provinsi', 'left')
            ->where(['c.id' => $prospectId, 'c.deleted' => 0])
            ->get()->row_array() ?: null;
    }

    public function getMasterKategoriModality(): array
    {
        return $this->db->select('id, nama')->from('masterkategorimodality')->order_by('id', 'ASC')->get()->result_array();
    }

    public function getKompetitorNames(): array
    {
        $rows = $this->db->select('DISTINCT nama_perusahaan', false)
            ->from('database_kompetitor')
            ->where('deleted', 0)
            ->where("TRIM(COALESCE(nama_perusahaan, '')) <> ''", null, false)
            ->order_by('nama_perusahaan', 'ASC')
            ->limit(200)
            ->get()
            ->result_array();
        return array_column($rows, 'nama_perusahaan');
    }

    /**
     * Integrasi langsung Tambah Modality dari Daily Activity ke tabel master pelanggananmodality.
     */
    public function addCustomerModality(int $prospectId, int $kategoriId, string $merk, string $nama, int $userId): ?array
    {
        $merk = trim($merk);
        $nama = trim($nama);
        if ($prospectId <= 0 || $kategoriId <= 0 || ($merk === '' && $nama === '') || !$this->db->table_exists('pelanggananmodality')) {
            return null;
        }
        $prospect = $this->db->select('id, kodecaloncustomer, perusahaan')->get_where('calonpelanggan', ['id' => $prospectId])->row();
        if (!$prospect) {
            return null;
        }
        if ($nama === '') {
            $nama = $merk;
        }
        if ($merk === '') {
            $merk = $nama;
        }
        $this->db->insert('pelanggananmodality', [
            'id_pelanggan'  => $prospectId,
            'kodepelanggan' => (string)($prospect->kodecaloncustomer ?? ''),
            'kategori'      => $kategoriId,
            'merk'          => $merk,
            'nama'          => $nama,
            'pengguna_id'   => $userId,
            'deleted'       => 0,
            'perusahaan'    => (int)($prospect->perusahaan ?? 0),
        ]);
        $modId = (int)$this->db->insert_id();
        $katRow = $this->db->select('nama')->get_where('masterkategorimodality', ['id' => $kategoriId])->row();
        $katName = $katRow ? (string)$katRow->nama : '';
        $label = trim(($katName !== '' ? "[{$katName}] " : '') . "{$merk} - {$nama}");
        return ['id' => $modId, 'label' => $label];
    }

    public function getPendingNotificationSummary(?int $userId = null): array
    {
        $uid = $userId ?? (int)sessPenggunaId();
        $isMgr = $this->isMarketingManagerOrAdmin();

        $pendingPlans = 0;
        $pendingVerif = 0;
        $pendingTransfer = 0;
        $pendingReopen = 0;
        $myGmNotes = [];

        if ($isMgr) {
            // 1 query gabungan menggantikan 4 COUNT(*) + 1 field_exists()
            $cntRow = $this->db->query("
                SELECT
                    (SELECT COUNT(*) FROM mkt_weekly_plans WHERE deleted = 0 AND status = 'Submitted') AS pending_plans,
                    (SELECT COUNT(*) FROM mkt_daily_activities WHERE deleted = 0 AND verification_status = 'Submitted') AS pending_verif,
                    (SELECT COUNT(*) FROM mkt_transfer_requests WHERE status = 'Pending') AS pending_transfer,
                    (SELECT COUNT(*) FROM mkt_weekly_plans WHERE deleted = 0 AND status = 'Submitted' AND is_reopen_hold = 1) AS pending_reopen
            ")->row();
            if ($cntRow) {
                $pendingPlans    = (int)$cntRow->pending_plans;
                $pendingVerif    = (int)$cntRow->pending_verif;
                $pendingTransfer = (int)$cntRow->pending_transfer;
                $pendingReopen   = (int)$cntRow->pending_reopen;
            }
        } else {
            // Notifikasi untuk marketing: catatan GM terbaru di plan/activity yang baru diputuskan
            $planNotes = $this->db->select("wp.plan_code AS code, wp.status, wp.approval_notes AS notes, wp.approved_at AS ts, c.namacaloncustomer AS prospect_nama, 'plan' AS kind")
                ->from('mkt_weekly_plans wp')
                ->join('calonpelanggan c', 'c.id = wp.prospect_id', 'left')
                ->where(['wp.deleted' => 0, 'wp.marketing_id' => $uid])
                ->where("TRIM(COALESCE(wp.approval_notes, '')) <> ''", null, false)
                ->order_by('wp.approved_at', 'DESC')
                ->limit(5)
                ->get()->result_array();
            $actNotes = $this->db->select("a.activity_code AS code, a.verification_status AS status, a.verification_notes AS notes, a.verified_at AS ts, c.namacaloncustomer AS prospect_nama, 'activity' AS kind")
                ->from('mkt_daily_activities a')
                ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
                ->where(['a.deleted' => 0, 'a.activity_owner_id' => $uid])
                ->where("TRIM(COALESCE(a.verification_notes, '')) <> ''", null, false)
                ->order_by('a.verified_at', 'DESC')
                ->limit(5)
                ->get()->result_array();
            $myGmNotes = array_merge($planNotes, $actNotes);
            usort($myGmNotes, function ($a, $b) {
                return strcmp((string)($b['ts'] ?? ''), (string)($a['ts'] ?? ''));
            });
            $myGmNotes = array_slice($myGmNotes, 0, 6);
        }

        $totalBadge = $isMgr
            ? ($pendingPlans + $pendingVerif + $pendingTransfer)
            : count($myGmNotes);

        return [
            'is_manager'       => $isMgr,
            'total_badge'      => $totalBadge,
            'pending_plans'    => $pendingPlans,
            'pending_verif'    => $pendingVerif,
            'pending_transfer' => $pendingTransfer,
            'pending_reopen'   => $pendingReopen,
            'gm_notes'         => $myGmNotes,
        ];
    }

    // =========================================================================
    // NOTIFIKASI WHATSAPP NON-BLOCKING (5 EVENT KRUSIAL ANTI-SPAM)
    // =========================================================================

    public function isWaNotifEnabled(): bool
    {
        return (string)$this->getConfigValue('enable_wa_notif', '1') === '1';
    }

    public static function normalizeWaPhone(?string $raw): string
    {
        $phone = preg_replace('/[^0-9]/', '', (string)$raw);
        if (strpos($phone, '0') === 0) {
            $phone = '62' . substr($phone, 1);
        } elseif (strpos($phone, '8') === 0) {
            $phone = '62' . $phone;
        }
        return strlen($phone) >= 10 ? $phone : '';
    }

    private function _resolveUsersWithPhone(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (empty($ids)) {
            return [];
        }
        $rows = $this->db->select('pengguna_id, nama, no_hp, nohp')
            ->from('pengguna')
            ->where_in('pengguna_id', $ids)
            ->where('is_active', 1)
            ->get()
            ->result();

        $targets = [];
        $seenPhones = [];
        foreach ($rows as $r) {
            $raw   = !empty($r->no_hp) ? $r->no_hp : (!empty($r->nohp) ? $r->nohp : '');
            $phone = self::normalizeWaPhone($raw);
            if ($phone === '' || isset($seenPhones[$phone])) {
                continue;
            }
            $seenPhones[$phone] = true;
            $targets[] = [
                'id'    => (int)$r->pengguna_id,
                'nama'  => (string)$r->nama,
                'phone' => $phone,
            ];
        }
        return $targets;
    }

    private function _resolveGmUserIds(): array
    {
        $rows = $this->db->select('pengguna_id')
            ->from('pengguna')
            ->where('is_active', 1)
            ->group_start()
                ->like('jabatan', 'General Manager', 'both')
                ->or_where('pengguna_id', 33)
            ->group_end()
            ->get()
            ->result();
        $ids = array_map(function ($r) { return (int)$r->pengguna_id; }, $rows);
        return !empty($ids) ? array_values(array_unique($ids)) : [33];
    }

    private function _resolveClosingValidatorIds(): array
    {
        $ids = json_decode((string)$this->getConfigValue('closing_validator_user_ids', '[]'), true);
        $ids = is_array($ids) ? array_values(array_unique(array_filter(array_map('intval', $ids)))) : [];
        return !empty($ids) ? $ids : $this->_resolveGmUserIds();
    }

    private function _sendWaSafe(array $userIds, string $message, string $link, bool $dryRun = false): array
    {
        if (!$this->isWaNotifEnabled() && !$dryRun) {
            return ['sent' => 0, 'targets' => []];
        }
        $targets = $this->_resolveUsersWithPhone($userIds);
        if (empty($targets)) {
            return ['sent' => 0, 'targets' => []];
        }
        if ($dryRun) {
            return ['sent' => 0, 'targets' => $targets, 'preview' => $message];
        }
        if (!function_exists('sendWa')) {
            return ['sent' => 0, 'targets' => $targets];
        }

        $sentCount = 0;
        foreach ($targets as $t) {
            $body = "Halo *{$t['nama']}*,\n\n{$message}\n\n🔗 *Buka di Office:*\n{$link}\n\n_Sistem Marketing Terintegrasi PT Visi Yosindo Medikal_";
            try {
                if (@sendWa([
                    'penerima'     => $t['phone'],
                    'pesan'        => $body,
                    'idPenerima'   => $t['id'],
                    'namaPenerima' => $t['nama'],
                    'inbox_link'   => $link,
                ])) {
                    $sentCount++;
                }
            } catch (\Throwable $e) {
                if (function_exists('log_message')) {
                    log_message('error', 'Md_marketing_system WA gagal ke ' . $t['phone'] . ': ' . $e->getMessage());
                }
            }
        }
        return ['sent' => $sentCount, 'targets' => $targets];
    }

    /** 1A. Weekly Plan Submitted -> WA ke GM */
    public function notifyWeeklyPlanSubmitted(int $planId): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $pl = $this->db->select('wp.*, p.nama AS mkt_nama, c.namacaloncustomer AS prospect_nama, pic.namapic')
            ->from('mkt_weekly_plans wp')
            ->join('pengguna p', 'p.pengguna_id = wp.marketing_id', 'left')
            ->join('calonpelanggan c', 'c.id = wp.prospect_id', 'left')
            ->join('calonpelangganpic pic', 'pic.id = wp.pic_id', 'left')
            ->where('wp.id', $planId)->get()->row();
        if (!$pl) return;

        $msg = "*📅 APPROVAL WEEKLY PLAN MARKETING*\n"
            . "• *Plan ID*: {$pl->plan_code}\n"
            . "• *Marketing*: " . ($pl->mkt_nama ?: '-') . "\n"
            . "• *Tanggal Rencana*: {$pl->planned_date}\n"
            . "• *Prospect / PIC*: " . ($pl->prospect_nama ?: '-') . " (" . ($pl->namapic ?: '-') . ")\n"
            . "• *Aktivitas*: {$pl->activity_type} — {$pl->produk_topik}\n"
            . "• *Objective*: {$pl->objective}\n\n"
            . "Mohon review & persetujuan di menu Weekly Plan.";
        $this->_sendWaSafe($this->_resolveGmUserIds(), $msg, base_url('marketing_plan?status=Submitted'));
    }

    /** 1B. Keputusan GM atas Weekly Plan -> WA balik ke Marketing */
    public function notifyWeeklyPlanDecision(int $planId, string $decision, string $notes, string $gmName): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $pl = $this->db->select('wp.*, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_weekly_plans wp')
            ->join('calonpelanggan c', 'c.id = wp.prospect_id', 'left')
            ->where('wp.id', $planId)->get()->row();
        if (!$pl) return;

        $icon = $decision === 'Approved' ? '✅' : ($decision === 'Revision' ? '📝' : '❌');
        $msg = "*{$icon} STATUS WEEKLY PLAN: " . strtoupper($decision) . "*\n"
            . "• *Plan ID*: {$pl->plan_code}\n"
            . "• *Tanggal*: {$pl->planned_date}\n"
            . "• *Prospect*: " . ($pl->prospect_nama ?: '-') . "\n"
            . "• *Diputuskan oleh*: {$gmName}\n"
            . ($notes !== '' ? "• *Catatan*: {$notes}\n" : '');
        $this->_sendWaSafe([(int)$pl->marketing_id], $msg, base_url('marketing_plan'));
    }

    /** 2A. Transfer Request Opportunity -> WA ke GM */
    public function notifyTransferRequested(int $transferId): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $tr = $this->db->select('t.*, o.opportunity_code, o.title, c.namacaloncustomer AS prospect_nama, po.nama AS old_nama, pr.nama AS req_nama')
            ->from('mkt_transfer_requests t')
            ->join('mkt_opportunities o', 'o.id = t.opportunity_id', 'left')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('pengguna po', 'po.pengguna_id = t.previous_owner_id', 'left')
            ->join('pengguna pr', 'pr.pengguna_id = t.requested_owner_id', 'left')
            ->where('t.id', $transferId)->get()->row();
        if (!$tr) return;

        $msg = "*🔄 TRANSFER REQUEST OPPORTUNITY*\n"
            . "• *Opportunity*: {$tr->opportunity_code} — {$tr->title}\n"
            . "• *Prospect*: " . ($tr->prospect_nama ?: '-') . "\n"
            . "• *Owner Saat Ini*: " . ($tr->old_nama ?: '-') . "\n"
            . "• *Diminta Oleh*: " . ($tr->req_nama ?: '-') . "\n"
            . "• *Alasan*: {$tr->reason}\n\n"
            . "Owner lama tetap menjadi pemilik resmi sampai GM menyetujui transfer ini.";
        $this->_sendWaSafe($this->_resolveGmUserIds(), $msg, base_url('marketing_plan#tabTransfers'));
    }

    /** 2B. Keputusan GM atas Transfer Request -> WA ke Pemohon & Owner Lama */
    public function notifyTransferDecision(int $transferId, string $decision, ?string $effectiveDate, string $notes, string $gmName): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $tr = $this->db->select('t.*, o.opportunity_code, o.title, po.nama AS old_nama, pr.nama AS req_nama')
            ->from('mkt_transfer_requests t')
            ->join('mkt_opportunities o', 'o.id = t.opportunity_id', 'left')
            ->join('pengguna po', 'po.pengguna_id = t.previous_owner_id', 'left')
            ->join('pengguna pr', 'pr.pengguna_id = t.requested_owner_id', 'left')
            ->where('t.id', $transferId)->get()->row();
        if (!$tr) return;

        $icon = $decision === 'Approved' ? '✅' : '❌';
        $msg = "*{$icon} TRANSFER OPPORTUNITY " . strtoupper($decision) . "*\n"
            . "• *Opportunity*: {$tr->opportunity_code} — {$tr->title}\n"
            . "• *Owner Lama → Baru*: " . ($tr->old_nama ?: '-') . " → " . ($tr->req_nama ?: '-') . "\n"
            . ($decision === 'Approved' && $effectiveDate ? "• *Tanggal Efektif*: {$effectiveDate}\n" : '')
            . "• *Diputuskan oleh*: {$gmName}\n"
            . ($notes !== '' ? "• *Catatan*: {$notes}\n" : '');
        $this->_sendWaSafe([(int)$tr->previous_owner_id, (int)$tr->requested_owner_id], $msg, base_url('marketing_pipeline/detail/' . (int)$tr->opportunity_id));
    }

    /** 3A. Pengajuan Closing PENDING -> WA ke Validator Closing */
    public function notifyClosingSubmitted(int $oppId): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $o = $this->db->select('o.*, c.namacaloncustomer AS prospect_nama, p.nama AS owner_nama')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->join('pengguna p', 'p.pengguna_id = o.marketing_owner_id', 'left')
            ->where('o.id', $oppId)->get()->row();
        if (!$o) return;

        $valFmt = number_format((float)$o->closing_validated_value, 0, ',', '.');
        $msg = "*🏆 PENGAJUAN VALIDASI CLOSING (PENDING)*\n"
            . "• *Opportunity*: {$o->opportunity_code} — {$o->title}\n"
            . "• *Prospect*: " . ($o->prospect_nama ?: '-') . "\n"
            . "• *Marketing Owner*: " . ($o->owner_nama ?: '-') . "\n"
            . "• *Dokumen Bukti*: " . ($o->closing_doc_type ?: '-') . "\n"
            . "• *Nilai Closing*: Rp {$valFmt}\n"
            . "• *Tanggal Closing*: " . ($o->closing_date ?: '-') . "\n\n"
            . "Mohon validasi pengajuan CLOSED-WON ini di halaman detail Opportunity.";
        $this->_sendWaSafe($this->_resolveClosingValidatorIds(), $msg, base_url('marketing_pipeline/detail/' . $oppId));
    }

    /** 3B. Keputusan Validator Closing -> WA balik ke Marketing Owner */
    public function notifyClosingDecision(int $oppId, string $decision, string $notes, string $validatorName): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $o = $this->db->select('o.*, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->where('o.id', $oppId)->get()->row();
        if (!$o) return;

        $isWon = ($decision === 'VALIDATED');
        $valFmt = number_format((float)$o->closing_validated_value, 0, ',', '.');
        $msg = ($isWon ? "*✅ CLOSING TERVALIDASI (CLOSED-WON)*\n" : "*❌ PENGAJUAN CLOSING DITOLAK*\n")
            . "• *Opportunity*: {$o->opportunity_code} — {$o->title}\n"
            . "• *Prospect*: " . ($o->prospect_nama ?: '-') . "\n"
            . "• *Nilai*: Rp {$valFmt}\n"
            . "• *Validator*: {$validatorName}\n"
            . ($notes !== '' ? "• *Catatan*: {$notes}\n" : '')
            . ($isWon ? "\n_Catatan: Peluang telah keluar dari pipeline aktif & masuk Confirmed Orders. Omzet realisasi otomatis masuk setelah Invoice POSTED diterbitkan Accounting._" : '');
        $this->_sendWaSafe([(int)$o->marketing_owner_id], $msg, base_url('marketing_pipeline/detail/' . $oppId));
    }

    /** 4. Daily Activity Verifikasi / Catatan GM -> WA ke Pelaksana */
    public function notifyDailyActivityNeedsAttention(int $activityId, string $decision, string $notes, string $verifierName): void
    {
        if (!$this->isWaNotifEnabled()) {
            return;
        }
        // Kirim WA bila Revision/Rejected, atau bila GM memberi catatan pada Verified
        if (!in_array($decision, ['Revision Required', 'Rejected'], true) && trim($notes) === '') {
            return;
        }
        $a = $this->db->select('a.*, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_daily_activities a')
            ->join('calonpelanggan c', 'c.id = a.prospect_id', 'left')
            ->where('a.id', $activityId)->get()->row();
        if (!$a) return;

        $icon = $decision === 'Verified' ? '✅' : ($decision === 'Revision Required' ? '📝' : '❌');
        $msg = "*{$icon} DAILY ACTIVITY: " . strtoupper($decision) . "*\n"
            . "• *Activity ID*: {$a->activity_code}\n"
            . "• *Tanggal Aktual*: {$a->actual_date}\n"
            . "• *Prospect*: " . ($a->prospect_nama ?: '-') . "\n"
            . "• *Jenis*: {$a->activity_type} ({$a->execution_category})\n"
            . "• *Verifikator*: {$verifierName}\n"
            . ($notes !== '' ? "• *Catatan GM*: {$notes}\n" : '');
        $this->_sendWaSafe([(int)$a->activity_owner_id], $msg, base_url('marketing_plan/daily?verification_status=' . urlencode($decision)));
    }

    /** 4B. Reopen Funnel HOLD Notification (via Weekly Plan) */
    public function notifyReopenRequested(int $oppId, string $reason, string $requesterName): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $o = $this->db->select('o.*, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->where('o.id', $oppId)->get()->row();
        if (!$o) return;

        $msg = "*🔓 PENGAJUAN REOPEN FUNNEL HOLD*\n"
            . "• *Opportunity*: {$o->opportunity_code} — " . ($o->nama_produk ?: $o->title) . "\n"
            . "• *Customer*: " . ($o->prospect_nama ?: '-') . "\n"
            . "• *Pemohon*: {$requesterName}\n"
            . "• *Alasan Reopen HOLD*: {$reason}\n\n"
            . "Mohon review & persetujuan GM di menu Weekly Plan.";
        $this->_sendWaSafe($this->_resolveGmUserIds(), $msg, base_url('marketing_plan?status=Submitted'));
    }

    public function notifyReopenDecision(int $oppId, string $decision, string $notes, string $gmName): void
    {
        if (!$this->isWaNotifEnabled()) return;
        $o = $this->db->select('o.*, c.namacaloncustomer AS prospect_nama')
            ->from('mkt_opportunities o')
            ->join('calonpelanggan c', 'c.id = o.prospect_id', 'left')
            ->where('o.id', $oppId)->get()->row();
        if (!$o) return;

        $icon = $decision === 'APPROVED' ? '✅' : '❌';
        $msg = "*{$icon} REOPEN OPPORTUNITY " . strtoupper($decision) . "*\n"
            . "• *Opportunity*: {$o->opportunity_code} — " . ($o->nama_produk ?: $o->title) . "\n"
            . "• *Customer*: " . ($o->prospect_nama ?: '-') . "\n"
            . "• *Diputuskan oleh*: {$gmName}\n"
            . ($notes !== '' ? "• *Catatan*: {$notes}\n" : '');
        $this->_sendWaSafe([(int)$o->marketing_owner_id], $msg, base_url('marketing_pipeline/detail/' . $oppId));
    }

    /**
     * 5. Rekap Follow-up Overdue Alert (>30 hari tanpa kontak aktual) — 1 pesan ringkas per Marketing Owner + 1 rekap ke GM.
     */
    public function sendOverdueWaDigest(array $overdueOpportunities, bool $dryRun = false): array
    {
        if (empty($overdueOpportunities)) {
            return ['status' => 'ok', 'overdue_count' => 0, 'messages_sent' => 0, 'details' => []];
        }

        $threshold = (int)$this->getConfigValue('overdue_days_threshold', 30);
        $byOwner = [];
        foreach ($overdueOpportunities as $o) {
            $oid = (int)$o['marketing_owner_id'];
            if (!isset($byOwner[$oid])) {
                $byOwner[$oid] = [
                    'owner_name' => $o['owner_nama'] ?: ('Marketing #' . $oid),
                    'items'      => [],
                ];
            }
            $byOwner[$oid]['items'][] = $o;
        }

        $totalSent = 0;
        $details   = [];
        $gmLines   = [];

        foreach ($byOwner as $oid => $grp) {
            $lines = [];
            foreach (array_slice($grp['items'], 0, 15) as $i => $item) {
                $no = $i + 1;
                $lines[] = "{$no}. *{$item['opportunity_code']}* — {$item['prospect_nama']} ({$item['funnel_status']}, {$item['days_since_contact']} hari tanpa kontak)";
            }
            $extra = count($grp['items']) > 15 ? ("\n...dan " . (count($grp['items']) - 15) . " lainnya.") : '';
            $msg = "*⏰ PENGINGAT FOLLOW-UP OVERDUE (>{$threshold} HARI)*\n"
                . "Terdapat *" . count($grp['items']) . " Opportunity aktif* milik Anda yang belum memiliki kontak aktual >{$threshold} hari:\n\n"
                . implode("\n", $lines) . $extra
                . "\n\nSilakan catat kontak aktual melalui Daily Activity (Verified) agar status overdue diperbarui.";

            $res = $this->_sendWaSafe([$oid], $msg, base_url('marketing_pipeline?funnel_status=ACTIVE'), $dryRun);
            $totalSent += (int)$res['sent'];
            $details[] = ['owner_id' => $oid, 'owner_name' => $grp['owner_name'], 'overdue_count' => count($grp['items']), 'sent' => $res['sent']];
            $gmLines[] = "• *{$grp['owner_name']}*: " . count($grp['items']) . " Opportunity overdue";
        }

        // Kirim 1 ringkasan konsolidasi ke GM
        $gmMsg = "*📊 REKAP FOLLOW-UP OVERDUE MARKETING (>{$threshold} HARI)*\n"
            . "Total *" . count($overdueOpportunities) . " Opportunity aktif* belum memiliki kontak aktual >{$threshold} hari:\n\n"
            . implode("\n", $gmLines);
        $gmRes = $this->_sendWaSafe($this->_resolveGmUserIds(), $gmMsg, base_url('marketing_dashboard#tabOpsMon'), $dryRun);
        $totalSent += (int)$gmRes['sent'];

        return [
            'status'        => 'ok',
            'dry_run'       => $dryRun,
            'overdue_count' => count($overdueOpportunities),
            'messages_sent' => $totalSent,
            'gm_sent'       => $gmRes['sent'],
            'details'       => $details,
        ];
    }
}
