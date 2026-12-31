<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Pure calculation & business-rule engine for Sistem Marketing Terintegrasi VYM.
 * Covers Spec D3 (Overdue >30d), D4 (Gross & Weighted Pipeline COOL+WARM+HOT),
 * L4 (Demand Forecast & Delivery Schedule Guard), and E1-E5 (4-Component KPI & Grade).
 * Zero database coupling so every formula is unit-testable via PHP CLI.
 */
class Marketing_kpi_engine
{
    public const LEAD_STATUSES          = ['COOL', 'WARM', 'HOT'];
    public const ACTIVE_FUNNEL_STATUSES = ['WARM', 'HOT'];
    public const OPEN_FUNNEL_STATUSES   = ['COOL', 'WARM', 'HOT'];
    public const PIPELINE_STATUSES      = ['WARM', 'HOT', 'HOLD', 'CLOSED-WON', 'CLOSED-LOST'];
    public const ALL_FUNNEL_STATUSES    = ['COOL', 'WARM', 'HOT', 'HOLD', 'CLOSED-WON', 'CLOSED-LOST'];
    public const CLOSED_FUNNEL_STATUSES = ['CLOSED-WON', 'CLOSED-LOST'];

    public const KPI6_KEYS = ['laporan_funnel', 'omset', 'new_customer', 'closing_deal', 'penawaran', 'demo_presentasi'];

    public const WEEKLY_ACTIVITY_TYPES = [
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

    /**
     * Normalisasi label status funnel dari input UI/Sheet (termasuk CLOSSING DEAL / LOSE / BATAL).
     */
    public static function normalizeFunnelStatus(?string $raw): ?string
    {
        $s = strtoupper(trim((string)$raw));
        if ($s === '' || $s === '-') {
            return null;
        }
        $map = [
            'COOL'          => 'COOL',
            'WARM'          => 'WARM',
            'HOT'           => 'HOT',
            'HOLD'          => 'HOLD',
            'PENDING'       => 'HOLD',
            'WON'           => 'CLOSED-WON',
            'CLOSED-WON'    => 'CLOSED-WON',
            'CLOSSING DEAL' => 'CLOSED-WON',
            'CLOSING DEAL'  => 'CLOSED-WON',
            'LOST'          => 'CLOSED-LOST',
            'LOSE'          => 'CLOSED-LOST',
            'BATAL'         => 'CLOSED-LOST',
            'CLOSED-LOST'   => 'CLOSED-LOST',
        ];
        return $map[$s] ?? null;
    }

    /**
     * Tentukan status pipeline tampilan (PIPELINE ACTIVE / PIPELINE LOST / WON SALES REPORT / HOLD / FUNNEL COOL).
     */
    public static function resolvePipelineStatus(string $funnelStatus): string
    {
        $st = self::normalizeFunnelStatus($funnelStatus) ?? strtoupper(trim($funnelStatus));
        if (in_array($st, self::ACTIVE_FUNNEL_STATUSES, true)) {
            return 'PIPELINE ACTIVE';
        }
        if ($st === 'CLOSED-WON') {
            return 'WON SALES REPORT';
        }
        if ($st === 'CLOSED-LOST') {
            return 'PIPELINE LOST';
        }
        if ($st === 'HOLD') {
            return 'HOLD';
        }
        return 'FUNNEL COOL';
    }

    /**
     * Bandingkan Qty kebutuhan vs stok seluruh gudang aktif.
     * Qty <= Stok -> STOK READY, Qty > Stok -> STOK TIDAK READY.
     */
    public static function evaluateStockReadiness(float $needQty, ?float $availableStock): array
    {
        $qty = max(0.0, round($needQty, 2));
        if ($availableStock === null) {
            return [
                'is_ready'        => false,
                'status_label'    => 'STOK TIDAK READY',
                'available_stock' => 0.0,
                'shortage_qty'    => $qty,
            ];
        }
        $avail = max(0.0, round($availableStock, 2));
        $ready = ($qty <= $avail);
        return [
            'is_ready'        => $ready,
            'status_label'    => $ready ? 'STOK READY' : 'STOK TIDAK READY',
            'available_stock' => $avail,
            'shortage_qty'    => $ready ? 0.0 : round($qty - $avail, 2),
        ];
    }

    /**
     * Klasifikasikan aktivitas ke 4 kategori grafik Tren Aktivitas Mingguan (Mockup Dashboard):
     * Kunjungan | Presentasi/Demo | Quotation | Follow-up.
     */
    public static function classifyActivityTrendBucket(?string $activityType, ?string $outputTags = ''): string
    {
        $out  = strtoupper((string)$outputTags);
        $type = strtoupper(trim((string)$activityType));

        if (strpos($out, 'PRESENTASI') !== false || strpos($out, 'DEMO') !== false || in_array($type, ['PRESENTATION', 'DEMO'], true)) {
            return 'Presentasi/Demo';
        }
        if (strpos($out, 'PENAWARAN') !== false || strpos($out, 'NEGOSIASI') !== false || strpos($out, 'CLOSSING') !== false || strpos($out, 'CLOSING') !== false || $type === 'NEGOTIATION') {
            return 'Quotation';
        }
        if (in_array($type, ['VISIT', 'MEETING'], true)) {
            return 'Kunjungan';
        }
        return 'Follow-up';
    }

    /**
     * Cek apakah perubahan status merupakan kenaikan tahap funnel (COOL -> WARM -> HOT -> CLOSED-WON).
     */
    public static function isStatusProgression(?string $oldStatus, ?string $newStatus): bool
    {
        $ranks = ['COOL' => 1, 'WARM' => 2, 'HOT' => 3, 'CLOSED-WON' => 4];
        $old = strtoupper(trim((string)$oldStatus));
        $new = strtoupper(trim((string)$newStatus));
        return isset($ranks[$old], $ranks[$new]) && $ranks[$new] > $ranks[$old];
    }

    /**
     * Ringkas daftar multi-produk & qty kebutuhan menjadi teks singkat untuk kompatibilitas kolom produk_topik.
     */
    public static function summarizeActivityItems(array $items, int $maxLen = 200): string
    {
        $parts = [];
        foreach ($items as $it) {
            $name = trim((string)($it['nama_produk'] ?? ''));
            if ($name === '') {
                continue;
            }
            $qty = (float)($it['qty'] ?? 0);
            $qtyStr = (abs($qty - round($qty)) < 0.001) ? (string)(int)round($qty) : rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.');
            $uom = trim((string)($it['uom'] ?? 'unit')) ?: 'unit';
            $parts[] = "{$name} ({$qtyStr} {$uom})";
        }
        $text = implode(', ', $parts);
        return function_exists('mb_strimwidth') ? mb_strimwidth($text, 0, $maxLen, '...') : substr($text, 0, $maxLen);
    }

    /**
     * Gross & Weighted Pipeline aktif (WARM + HOT).
     * HOLD dikecualikan dari Active Pipeline maupun Lost Value.
     * CLOSED-WON dan CLOSED-LOST otomatis dikecualikan dari pipeline aktif.
     */
    public static function computePipelineMetrics(array $opportunities, ?string $targetMonth = null): array
    {
        $grossTotal = 0.0;
        $weightedTotal = 0.0;
        $grossPotentialMonth = 0.0;
        $weightedPotentialMonth = 0.0;
        $lostTotal = 0.0;
        $wonTotal = 0.0;
        $byStatus = [
            'COOL'        => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
            'WARM'        => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
            'HOT'         => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
            'HOLD'        => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
            'CLOSED-WON'  => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
            'CLOSED-LOST' => ['count' => 0, 'gross' => 0.0, 'weighted' => 0.0],
        ];
        $byMonth = [];

        foreach ($opportunities as $opp) {
            $status = self::normalizeFunnelStatus((string)($opp['funnel_status'] ?? '')) ?? strtoupper(trim((string)($opp['funnel_status'] ?? '')));
            $val    = max(0.0, (float)($opp['opportunity_value'] ?? 0));
            $prob   = max(0.0, min(100.0, (float)($opp['closing_probability'] ?? 0)));
            $wVal   = $val * ($prob / 100.0);
            $month  = trim((string)($opp['expected_closing_month'] ?? ''));
            if ($month === '' && !empty($opp['expected_closing_date'])) {
                $month = substr((string)$opp['expected_closing_date'], 0, 7);
            }

            if ($status === 'CLOSED-LOST') {
                $lostVal = isset($opp['lost_value']) && (float)$opp['lost_value'] > 0 ? (float)$opp['lost_value'] : $val;
                $lostTotal += $lostVal;
                $byStatus['CLOSED-LOST']['count']++;
                $byStatus['CLOSED-LOST']['gross'] = round($byStatus['CLOSED-LOST']['gross'] + $lostVal, 2);
                continue;
            }

            if ($status === 'CLOSED-WON') {
                $wonVal = isset($opp['closing_validated_value']) && (float)$opp['closing_validated_value'] > 0 ? (float)$opp['closing_validated_value'] : $val;
                $wonTotal += $wonVal;
                $byStatus['CLOSED-WON']['count']++;
                $byStatus['CLOSED-WON']['gross']    = round($byStatus['CLOSED-WON']['gross'] + $wonVal, 2);
                $byStatus['CLOSED-WON']['weighted'] = round($byStatus['CLOSED-WON']['weighted'] + $wonVal, 2);
                continue;
            }

            if (isset($byStatus[$status])) {
                $byStatus[$status]['count']++;
                $byStatus[$status]['gross']    = round($byStatus[$status]['gross'] + $val, 2);
                $byStatus[$status]['weighted'] = round($byStatus[$status]['weighted'] + $wVal, 2);
            }

            if (!in_array($status, self::ACTIVE_FUNNEL_STATUSES, true)) {
                continue;
            }

            $grossTotal    += $val;
            $weightedTotal += $wVal;

            if ($month !== '') {
                if (!isset($byMonth[$month])) {
                    $byMonth[$month] = [
                        'month'      => $month,
                        'count'      => 0,
                        'cool'       => 0.0,
                        'warm'       => 0.0,
                        'hot'        => 0.0,
                        'cool_count' => 0,
                        'warm_count' => 0,
                        'hot_count'  => 0,
                        'gross'      => 0.0,
                        'weighted'   => 0.0,
                    ];
                }
                $byMonth[$month]['count']++;
                $stLower = strtolower($status);
                if (isset($byMonth[$month][$stLower])) {
                    $byMonth[$month][$stLower] = round($byMonth[$month][$stLower] + $val, 2);
                    $byMonth[$month][$stLower . '_count']++;
                }
                $byMonth[$month]['gross']    = round($byMonth[$month]['gross'] + $val, 2);
                $byMonth[$month]['weighted'] = round($byMonth[$month]['weighted'] + $wVal, 2);

                if ($targetMonth !== null && $targetMonth !== '' && $month === $targetMonth) {
                    $grossPotentialMonth    += $val;
                    $weightedPotentialMonth += $wVal;
                }
            }
        }

        ksort($byMonth);

        return [
            'active_count'               => $byStatus['WARM']['count'] + $byStatus['HOT']['count'],
            'gross_pipeline'             => round($grossTotal, 2),
            'weighted_pipeline'          => round($weightedTotal, 2),
            'gross_potential_closing'    => round($grossPotentialMonth, 2),
            'weighted_potential_closing' => round($weightedPotentialMonth, 2),
            'lost_value'                 => round($lostTotal, 2),
            'won_value'                  => round($wonTotal, 2),
            'by_status'                  => $byStatus,
            'by_month'                   => array_values($byMonth),
        ];
    }

    /**
     * Spec L4: Demand Forecast by Product, Order Forecast by Target Order Month,
     * Delivery Demand by Expected Delivery Month (dipisah tegas agar tidak dijumlahkan ganda),
     * dan Confirmed Orders (CLOSED-WON tervalidasi, terpisah dari open pipeline).
     */
    public static function computeDemandForecast(array $lines, ?string $orderMonth = null, ?string $deliveryMonth = null): array
    {
        $byProduct = [];
        $byOrderMonth = [];
        $byDeliveryMonth = [];
        $confirmedByProduct = [];
        $totals = [
            'open_gross_qty'       => 0.0,
            'open_weighted_qty'    => 0.0,
            'open_gross_value'     => 0.0,
            'open_weighted_value'  => 0.0,
            'confirmed_qty'        => 0.0,
            'confirmed_value'      => 0.0,
        ];

        foreach ($lines as $line) {
            $status = strtoupper(trim((string)($line['funnel_status'] ?? '')));
            $prob   = max(0.0, min(100.0, (float)($line['closing_probability'] ?? 0)));
            $qty    = max(0.0, (float)($line['rencana_qty'] ?? 0));
            $confQty = max(0.0, (float)($line['confirmed_qty'] ?? 0));
            $unitPrice = max(0.0, (float)($line['est_unit_price'] ?? 0));
            $lineVal   = isset($line['est_total_value']) && (float)$line['est_total_value'] > 0
                ? (float)$line['est_total_value']
                : ($qty * $unitPrice);

            $oMonth = trim((string)($line['target_order_month'] ?? ''));
            if ($oMonth === '' && !empty($line['target_order_date'])) {
                $oMonth = substr((string)$line['target_order_date'], 0, 7);
            }
            $dMonth = trim((string)($line['expected_delivery_month'] ?? ''));
            if ($dMonth === '' && !empty($line['expected_delivery_date'])) {
                $dMonth = substr((string)$line['expected_delivery_date'], 0, 7);
            }

            $prodKey = !empty($line['id_barang'])
                ? 'b_' . (int)$line['id_barang']
                : 'n_' . strtolower(trim((string)($line['nama_produk'] ?? 'lainnya')));
            $prodName = trim((string)($line['nama_produk'] ?? 'Produk'));
            $uom      = trim((string)($line['uom'] ?? 'unit'));

            // Confirmed orders (CLOSED-WON tervalidasi) dipisahkan dari open demand forecast (Spec L4/L9.6)
            if ($status === 'CLOSED-WON' && strtoupper((string)($line['closing_validation_status'] ?? 'VALIDATED')) === 'VALIDATED') {
                $useQty = $confQty > 0 ? $confQty : $qty;
                $useVal = $useQty * $unitPrice;
                if ($useVal <= 0) {
                    $useVal = $lineVal;
                }
                $totals['confirmed_qty']   = round($totals['confirmed_qty'] + $useQty, 2);
                $totals['confirmed_value'] = round($totals['confirmed_value'] + $useVal, 2);

                if (!isset($confirmedByProduct[$prodKey])) {
                    $confirmedByProduct[$prodKey] = [
                        'id_barang'   => !empty($line['id_barang']) ? (int)$line['id_barang'] : null,
                        'nama_produk' => $prodName,
                        'uom'         => $uom,
                        'qty'         => 0.0,
                        'value'       => 0.0,
                    ];
                }
                $confirmedByProduct[$prodKey]['qty']   = round($confirmedByProduct[$prodKey]['qty'] + $useQty, 2);
                $confirmedByProduct[$prodKey]['value'] = round($confirmedByProduct[$prodKey]['value'] + $useVal, 2);
                continue;
            }

            if (!in_array($status, self::ACTIVE_FUNNEL_STATUSES, true)) {
                continue;
            }

            if ($orderMonth !== null && $orderMonth !== '' && $oMonth !== $orderMonth) {
                continue;
            }
            if ($deliveryMonth !== null && $deliveryMonth !== '' && $dMonth !== $deliveryMonth) {
                continue;
            }

            $wQty = $qty * ($prob / 100.0);
            $wVal = $lineVal * ($prob / 100.0);

            $totals['open_gross_qty']      = round($totals['open_gross_qty'] + $qty, 2);
            $totals['open_weighted_qty']   = round($totals['open_weighted_qty'] + $wQty, 2);
            $totals['open_gross_value']    = round($totals['open_gross_value'] + $lineVal, 2);
            $totals['open_weighted_value'] = round($totals['open_weighted_value'] + $wVal, 2);

            if (!isset($byProduct[$prodKey])) {
                $byProduct[$prodKey] = [
                    'id_barang'      => !empty($line['id_barang']) ? (int)$line['id_barang'] : null,
                    'nama_produk'    => $prodName,
                    'kategori'       => (string)($line['kategori'] ?? '-'),
                    'uom'            => $uom,
                    'gross_qty'      => 0.0,
                    'weighted_qty'   => 0.0,
                    'gross_value'    => 0.0,
                    'weighted_value' => 0.0,
                    'line_count'     => 0,
                ];
            }
            $byProduct[$prodKey]['gross_qty']      = round($byProduct[$prodKey]['gross_qty'] + $qty, 2);
            $byProduct[$prodKey]['weighted_qty']   = round($byProduct[$prodKey]['weighted_qty'] + $wQty, 2);
            $byProduct[$prodKey]['gross_value']    = round($byProduct[$prodKey]['gross_value'] + $lineVal, 2);
            $byProduct[$prodKey]['weighted_value'] = round($byProduct[$prodKey]['weighted_value'] + $wVal, 2);
            $byProduct[$prodKey]['line_count']++;

            if ($oMonth !== '') {
                if (!isset($byOrderMonth[$oMonth])) {
                    $byOrderMonth[$oMonth] = ['month' => $oMonth, 'gross_qty' => 0.0, 'weighted_qty' => 0.0, 'gross_value' => 0.0, 'weighted_value' => 0.0];
                }
                $byOrderMonth[$oMonth]['gross_qty']      = round($byOrderMonth[$oMonth]['gross_qty'] + $qty, 2);
                $byOrderMonth[$oMonth]['weighted_qty']   = round($byOrderMonth[$oMonth]['weighted_qty'] + $wQty, 2);
                $byOrderMonth[$oMonth]['gross_value']    = round($byOrderMonth[$oMonth]['gross_value'] + $lineVal, 2);
                $byOrderMonth[$oMonth]['weighted_value'] = round($byOrderMonth[$oMonth]['weighted_value'] + $wVal, 2);
            }

            // Jika line memiliki delivery schedules bertahap, distribusikan ke bulan delivery masing-masing
            if (!empty($line['delivery_schedules']) && is_array($line['delivery_schedules'])) {
                foreach ($line['delivery_schedules'] as $sch) {
                    $sMonth = trim((string)($sch['delivery_month'] ?? substr((string)($sch['delivery_date'] ?? ''), 0, 7)));
                    $sQty   = max(0.0, (float)($sch['qty'] ?? 0));
                    if ($sMonth === '' || $sQty <= 0) {
                        continue;
                    }
                    $sVal = $sQty * $unitPrice;
                    if (!isset($byDeliveryMonth[$sMonth])) {
                        $byDeliveryMonth[$sMonth] = ['month' => $sMonth, 'gross_qty' => 0.0, 'weighted_qty' => 0.0, 'gross_value' => 0.0, 'weighted_value' => 0.0];
                    }
                    $byDeliveryMonth[$sMonth]['gross_qty']      = round($byDeliveryMonth[$sMonth]['gross_qty'] + $sQty, 2);
                    $byDeliveryMonth[$sMonth]['weighted_qty']   = round($byDeliveryMonth[$sMonth]['weighted_qty'] + ($sQty * ($prob / 100.0)), 2);
                    $byDeliveryMonth[$sMonth]['gross_value']    = round($byDeliveryMonth[$sMonth]['gross_value'] + $sVal, 2);
                    $byDeliveryMonth[$sMonth]['weighted_value'] = round($byDeliveryMonth[$sMonth]['weighted_value'] + ($sVal * ($prob / 100.0)), 2);
                }
            } elseif ($dMonth !== '') {
                if (!isset($byDeliveryMonth[$dMonth])) {
                    $byDeliveryMonth[$dMonth] = ['month' => $dMonth, 'gross_qty' => 0.0, 'weighted_qty' => 0.0, 'gross_value' => 0.0, 'weighted_value' => 0.0];
                }
                $byDeliveryMonth[$dMonth]['gross_qty']      = round($byDeliveryMonth[$dMonth]['gross_qty'] + $qty, 2);
                $byDeliveryMonth[$dMonth]['weighted_qty']   = round($byDeliveryMonth[$dMonth]['weighted_qty'] + $wQty, 2);
                $byDeliveryMonth[$dMonth]['gross_value']    = round($byDeliveryMonth[$dMonth]['gross_value'] + $lineVal, 2);
                $byDeliveryMonth[$dMonth]['weighted_value'] = round($byDeliveryMonth[$dMonth]['weighted_value'] + $wVal, 2);
            }
        }

        ksort($byOrderMonth);
        ksort($byDeliveryMonth);

        return [
            'totals'               => $totals,
            'by_product'           => array_values($byProduct),
            'by_order_month'       => array_values($byOrderMonth),
            'by_delivery_month'    => array_values($byDeliveryMonth),
            'confirmed_by_product' => array_values($confirmedByProduct),
        ];
    }

    /**
     * Spec L4 & L9.5: Total kuantitas pengiriman bertahap tidak boleh melebihi rencana/confirmed qty.
     */
    public static function validateDeliverySchedule(float $maxQty, array $scheduleQtys): array
    {
        $sum = 0.0;
        foreach ($scheduleQtys as $q) {
            $val = (float)$q;
            if ($val <= 0) {
                return ['valid' => false, 'total' => $sum, 'message' => 'Qty tiap jadwal pengiriman harus lebih dari 0.'];
            }
            $sum += $val;
        }
        $sum = round($sum, 4);
        $max = round($maxQty, 4);
        if ($sum > $max + 0.0001) {
            return [
                'valid'   => false,
                'total'   => $sum,
                'message' => "Total jadwal pengiriman ({$sum}) melebihi kuantitas rencana/order ({$max}).",
            ];
        }
        return ['valid' => true, 'total' => $sum, 'message' => 'OK'];
    }

    /**
     * Follow-up overdue / Stagnan jika Opportunity terbuka (COOL/WARM/HOT — default WARM/HOT untuk pipeline)
     * tidak memiliki kontak aktual melebihi thresholdDays dari Master Konfigurasi (default 30 hari).
     */
    public static function evaluateFollowupOverdue(
        ?string $lastActualContactDate,
        ?string $createdAt,
        string $funnelStatus,
        ?string $today = null,
        int $thresholdDays = 30,
        ?array $eligibleStatuses = null
    ): array {
        $status = self::normalizeFunnelStatus($funnelStatus) ?? strtoupper(trim($funnelStatus));
        $allowed = $eligibleStatuses ?? self::OPEN_FUNNEL_STATUSES;
        if (!in_array($status, $allowed, true)) {
            return ['is_overdue' => false, 'days_since_contact' => 0];
        }
        $refStr = $lastActualContactDate ?: ($createdAt ? substr($createdAt, 0, 10) : null);
        if (!$refStr || !preg_match('/^\d{4}-\d{2}-\d{2}$/', substr($refStr, 0, 10))) {
            return ['is_overdue' => true, 'days_since_contact' => $thresholdDays + 1];
        }
        $todayStr = ($today && preg_match('/^\d{4}-\d{2}-\d{2}$/', substr($today, 0, 10))) ? substr($today, 0, 10) : date('Y-m-d');
        $d1 = DateTime::createFromFormat('!Y-m-d', substr($refStr, 0, 10));
        $d2 = DateTime::createFromFormat('!Y-m-d', $todayStr);
        if (!$d1 || !$d2) {
            return ['is_overdue' => true, 'days_since_contact' => $thresholdDays + 1];
        }
        $diff = (int)$d1->diff($d2)->format('%r%a');
        return [
            'is_overdue'         => $diff > $thresholdDays,
            'days_since_contact' => max(0, $diff),
        ];
    }

    /**
     * Spec E1-E5: Perhitungan KPI Marketing 4 Komponen + Cap 120% + Grade.
     * Jika target/denominator kosong/0, indikator tidak otomatis 0 atau 100; bobot disesuaikan
     * proporsional pada indikator/komponen yang aktif (reweight_active) sesuai Spec E5.
     */
    public static function computeMarketingKpi(array $actuals, array $targets, array $options = []): array
    {
        $capMax = isset($options['kpi_cap_max']) ? (float)$options['kpi_cap_max'] : 120.0;

        $calcIndicator = function (string $label, float $actual, ?float $target, float $weight = 1.0) use ($capMax): array {
            if ($target === null || $target <= 0.0) {
                return [
                    'label'     => $label,
                    'actual'    => round($actual, 2),
                    'target'    => $target,
                    'raw_pct'   => null,
                    'score_pct' => null,
                    'weight'    => $weight,
                    'status'    => 'not_configured',
                ];
            }
            $raw   = ($actual / $target) * 100.0;
            $score = min($capMax, max(0.0, $raw));
            return [
                'label'     => $label,
                'actual'    => round($actual, 2),
                'target'    => round($target, 2),
                'raw_pct'   => round($raw, 2),
                'score_pct' => round($score, 2),
                'weight'    => $weight,
                'status'    => 'active',
            ];
        };

        $aggregateComponent = function (array $indicators, float $componentWeight): array {
            $activeWeightSum = 0.0;
            $weightedScoreSum = 0.0;
            $activeCount = 0;
            foreach ($indicators as $ind) {
                if ($ind['status'] === 'active' && $ind['score_pct'] !== null) {
                    $activeWeightSum  += $ind['weight'];
                    $weightedScoreSum += $ind['score_pct'] * $ind['weight'];
                    $activeCount++;
                }
            }
            $score = ($activeWeightSum > 0.0) ? round($weightedScoreSum / $activeWeightSum, 2) : null;
            return [
                'weight'        => $componentWeight,
                'active_count'  => $activeCount,
                'total_count'   => count($indicators),
                'score'         => $score,
                'indicators'    => $indicators,
            ];
        };

        // E1. Activity Performance (25%) — 3 indikator bobot internal sama
        $approvedPlans     = (float)($actuals['approved_planned_activities'] ?? 0);
        $mandatoryReports  = (float)($actuals['mandatory_report_activities'] ?? $approvedPlans);
        $e1 = $aggregateComponent([
            'plan_realization' => $calcIndicator(
                'Plan Realization Rate',
                (float)($actuals['verified_planned_activities'] ?? 0),
                $approvedPlans > 0 ? $approvedPlans : null,
                1.0
            ),
            'schedule_adherence' => $calcIndicator(
                'Schedule Adherence',
                (float)($actuals['verified_on_schedule_activities'] ?? 0),
                $approvedPlans > 0 ? $approvedPlans : null,
                1.0
            ),
            'daily_reporting' => $calcIndicator(
                'Daily Reporting Compliance',
                (float)($actuals['verified_daily_activities'] ?? 0),
                $mandatoryReports > 0 ? $mandatoryReports : null,
                1.0
            ),
        ], 0.25);

        // E2. Customer Engagement (20%) — 3 indikator bobot internal sama (Unplanned Verified boleh masuk)
        $e2 = $aggregateComponent([
            'customer_visit' => $calcIndicator(
                'Customer Visit',
                (float)($actuals['verified_visit'] ?? 0),
                isset($targets['target_visit']) ? (float)$targets['target_visit'] : null,
                1.0
            ),
            'presentation_demo' => $calcIndicator(
                'Presentation / Demo',
                (float)($actuals['verified_presentation_demo'] ?? 0),
                isset($targets['target_presentation_demo']) ? (float)$targets['target_presentation_demo'] : null,
                1.0
            ),
            'consultation_followup' => $calcIndicator(
                'Consultation / Follow-up',
                (float)($actuals['verified_consultation_followup'] ?? 0),
                isset($targets['target_consultation_followup']) ? (float)$targets['target_consultation_followup'] : null,
                1.0
            ),
        ], 0.20);

        // E3. Sales Funnel Performance (25%) — 4 indikator bobot internal sama
        $eligibleProg  = (float)($actuals['funnel_eligible_count'] ?? 0);
        $decidedOpps   = (float)($actuals['closed_won_count'] ?? 0) + (float)($actuals['closed_lost_count'] ?? 0);
        $pipeMode      = (string)($targets['active_pipeline_mode'] ?? 'count');
        $pipeActual    = $pipeMode === 'value'
            ? (float)($actuals['active_pipeline_value'] ?? 0)
            : (float)($actuals['active_pipeline_count'] ?? 0);
        $pipeTarget    = $pipeMode === 'value'
            ? (isset($targets['target_active_pipeline_value']) ? (float)$targets['target_active_pipeline_value'] : null)
            : (isset($targets['target_active_pipeline_count']) ? (float)$targets['target_active_pipeline_count'] : null);

        $e3 = $aggregateComponent([
            'new_prospect' => $calcIndicator(
                'New Prospect Acquisition',
                (float)($actuals['new_prospect_valid'] ?? 0),
                isset($targets['target_new_prospect']) ? (float)$targets['target_new_prospect'] : null,
                1.0
            ),
            'active_pipeline' => $calcIndicator(
                'Active Pipeline',
                $pipeActual,
                $pipeTarget,
                1.0
            ),
            'funnel_progression' => $calcIndicator(
                'Funnel Progression',
                (float)($actuals['funnel_progressed_count'] ?? 0),
                $eligibleProg > 0 ? $eligibleProg : null,
                1.0
            ),
            'opportunity_conversion' => $calcIndicator(
                'Opportunity Conversion',
                (float)($actuals['closed_won_count'] ?? 0),
                $decidedOpps > 0 ? $decidedOpps : null,
                1.0
            ),
        ], 0.25);

        // E4. Sales Achievement (30%) — Bobot internal 40% / 30% / 20% / 10%
        // Spec M7: Revenue Achievement WAJIB bersumber dari Invoice Accounting valid!
        $decidedQuotations = (float)($actuals['quotation_decided_count'] ?? 0);
        $e4 = $aggregateComponent([
            'revenue_achievement' => $calcIndicator(
                'Revenue Achievement (Invoice Accounting)',
                (float)($actuals['actual_invoice_revenue'] ?? 0),
                isset($targets['target_omzet']) ? (float)$targets['target_omzet'] : null,
                0.40
            ),
            'closing_achievement' => $calcIndicator(
                'Closing Achievement (CLOSED-WON Validated)',
                (float)($actuals['closed_won_validated'] ?? 0),
                isset($targets['target_closing_count']) ? (float)$targets['target_closing_count'] : null,
                0.30
            ),
            'new_customer' => $calcIndicator(
                'New Customer Acquisition',
                (float)($actuals['new_customer_count'] ?? 0),
                isset($targets['target_new_customer']) ? (float)$targets['target_new_customer'] : null,
                0.20
            ),
            'quotation_conversion' => $calcIndicator(
                'Quotation Conversion',
                (float)($actuals['quotation_won_count'] ?? 0),
                $decidedQuotations > 0 ? $decidedQuotations : null,
                0.10
            ),
        ], 0.30);

        $components = [
            'activity_performance'     => $e1,
            'customer_engagement'      => $e2,
            'sales_funnel_performance' => $e3,
            'sales_achievement'        => $e4,
        ];

        // Spec E5: Penyesuaian bobot proporsional bila ada komponen tanpa target/denominator
        $activeCompWeight = 0.0;
        $weightedFinal    = 0.0;
        foreach ($components as $key => $comp) {
            if ($comp['score'] !== null) {
                $activeCompWeight += $comp['weight'];
                $weightedFinal    += $comp['score'] * $comp['weight'];
            }
        }

        $finalScore = ($activeCompWeight > 0.0) ? round($weightedFinal / $activeCompWeight, 2) : null;
        $reweighted = ($activeCompWeight > 0.0 && abs($activeCompWeight - 1.0) > 0.0001);

        return [
            'final_score'          => $finalScore,
            'grade'                => self::resolveGrade($finalScore),
            'active_weight_total'  => round($activeCompWeight * 100, 2),
            'is_reweighted'        => $reweighted,
            'cap_max'              => $capMax,
            'components'           => $components,
        ];
    }

    /**
     * Spec E5: Grade KPI Akhir
     * 110–120: Excellent | 100–109.99: Very Good | 85–99.99: Good | 70–84.99: Need Improvement | <70: Poor
     */
    public static function resolveGrade(?float $score): string
    {
        if ($score === null) {
            return 'Belum Dinilai';
        }
        if ($score >= 110.0) {
            return 'Excellent';
        }
        if ($score >= 100.0) {
            return 'Very Good';
        }
        if ($score >= 85.0) {
            return 'Good';
        }
        if ($score >= 70.0) {
            return 'Need Improvement';
        }
        return 'Poor';
    }

    /**
     * Penilaian KPI Marketing 6 Indikator Utama (Format Evaluasi Bulanan Manajemen):
     * 1. Laporan Funnel | 2. Omzet | 3. New Customer (Min 4) | 4. Closing Deal (Min 4)
     * 5. Penawaran (Min 40) | 6. Demo / Presentasi (Min 4)
     * Total Penilaian = rata-rata persentase capaian dari seluruh indikator aktif (tanpa cap).
     */
    public static function computePenilaianKpi6(array $actuals, array $targets, array $manual = []): array
    {
        // Aktual manual (bila diisi) menggantikan hitungan otomatis per indikator; null = tetap otomatis
        $manualKeys = [];
        foreach (self::KPI6_KEYS as $k) {
            if (isset($manual[$k])) {
                $actuals[$k]  = (float)$manual[$k];
                $manualKeys[] = $k;
            }
        }

        $defs = [
            'laporan_funnel'  => ['label' => 'Laporan Funnel',    'short' => 'LAPORAN FUNEL',      'target_key' => 'target_laporan_funnel',    'is_money' => false],
            'omset'           => ['label' => 'Omzet',             'short' => 'OMZET',              'target_key' => 'target_omzet',             'is_money' => true],
            'new_customer'    => ['label' => 'New Customer',      'short' => 'NEW CUSTOMER',       'target_key' => 'target_new_customer',      'is_money' => false],
            'closing_deal'    => ['label' => 'Closing Deal',      'short' => 'CLOSING DEAL',       'target_key' => 'target_closing_count',     'is_money' => false],
            'penawaran'       => ['label' => 'Penawaran',         'short' => 'PENAWARAN',          'target_key' => 'target_penawaran',         'is_money' => false],
            'demo_presentasi' => ['label' => 'Demo / Presentasi', 'short' => 'DEMO / PRESENTASI',  'target_key' => 'target_presentation_demo', 'is_money' => false],
        ];

        $indicators = [];
        $pctSum     = 0.0;
        $activeCnt  = 0;

        foreach ($defs as $key => $meta) {
            $act = max(0.0, (float)($actuals[$key] ?? 0));
            $tgt = isset($targets[$meta['target_key']]) && $targets[$meta['target_key']] !== null
                ? (float)$targets[$meta['target_key']]
                : null;
            if ($tgt !== null && $tgt > 0.0) {
                $pct = round(($act / $tgt) * 100.0, 2);
                $pctSum += $pct;
                $activeCnt++;
            } else {
                $pct = null;
            }
            $indicators[$key] = [
                'label'    => $meta['label'],
                'short'    => $meta['short'],
                'actual'   => $meta['is_money'] ? round($act, 2) : (int)round($act),
                'target'   => ($tgt !== null && $tgt > 0.0) ? ($meta['is_money'] ? round($tgt, 2) : (int)round($tgt)) : null,
                'pct'      => $pct,
                'is_money' => $meta['is_money'],
                'is_manual' => in_array($key, $manualKeys, true),
            ];
        }

        $totalPenilaian = $activeCnt > 0 ? round($pctSum / $activeCnt, 2) : null;
        $kategori       = self::resolveKategoriPenilaian($totalPenilaian);

        return [
            'indicators'      => $indicators,
            'active_count'    => $activeCnt,
            'has_manual'      => !empty($manualKeys),
            'total_penilaian' => $totalPenilaian,
            'kategori'        => $kategori,
        ];
    }

    /**
     * Bulan dianggap punya data bila ada input manual atau minimal satu aktual lebih dari 0.
     */
    public static function hasKpi6Data(array $penilaian): bool
    {
        if (!empty($penilaian['has_manual'])) {
            return true;
        }
        foreach ($penilaian['indicators'] ?? [] as $ind) {
            if ((float)($ind['actual'] ?? 0) > 0) {
                return true;
            }
        }
        return false;
    }

    /**
     * Rata-rata Penilaian KPI 6 indikator untuk beberapa bulan.
     * $monthly: [nomor bulan => hasil computePenilaianKpi6, atau null bila tidak ada barisnya].
     * - Bulan tanpa data sama sekali tidak ikut dihitung (bukan dianggap 0%).
     * - Per indikator: rata-rata persentase bulanan, hanya bulan yang punya target.
     * - Total: rata-rata Total Penilaian bulanan.
     */
    public static function averagePenilaianKpi6(array $monthly): array
    {
        $sum = array_fill_keys(self::KPI6_KEYS, 0.0);
        $cnt = array_fill_keys(self::KPI6_KEYS, 0);
        $totSum  = 0.0;
        $counted = [];
        $skipped = [];
        foreach ($monthly as $bulan => $p) {
            if ($p === null || $p['total_penilaian'] === null || !self::hasKpi6Data($p)) {
                $skipped[] = (int)$bulan;
                continue;
            }
            $counted[] = (int)$bulan;
            $totSum += (float)$p['total_penilaian'];
            foreach (self::KPI6_KEYS as $k) {
                if ($p['indicators'][$k]['pct'] !== null) {
                    $sum[$k] += (float)$p['indicators'][$k]['pct'];
                    $cnt[$k]++;
                }
            }
        }
        $pct = [];
        foreach (self::KPI6_KEYS as $k) {
            $pct[$k] = $cnt[$k] > 0 ? round($sum[$k] / $cnt[$k], 2) : null;
        }
        $total = $counted ? round($totSum / count($counted), 2) : null;

        return [
            'pct'             => $pct,
            'month_counts'    => $cnt,
            'months_counted'  => $counted,
            'months_skipped'  => $skipped,
            'total_penilaian' => $total,
            'kategori'        => self::resolveKategoriPenilaian($total),
        ];
    }

    /**
     * Kategori Persentase Penilaian KPI:
     * 90-100+ : Sangat Baik (Hijau)
     * 80-89   : Baik (Biru)
     * 70-79   : Biasa saja (Abu-abu)
     * 60-69   : Buruk (Oranye)
     * <60     : Sangat Buruk (Merah)
     */
    public static function resolveKategoriPenilaian(?float $score): array
    {
        if ($score === null) {
            return ['label' => 'Belum Dinilai', 'range' => '-', 'bg' => '#e2e8f0', 'color' => '#475569'];
        }
        if ($score >= 90.0) {
            return ['label' => 'Sangat Baik', 'range' => '90-100', 'bg' => '#16a34a', 'color' => '#ffffff'];
        }
        if ($score >= 80.0) {
            return ['label' => 'Baik', 'range' => '80-89', 'bg' => '#2563eb', 'color' => '#ffffff'];
        }
        if ($score >= 70.0) {
            return ['label' => 'Biasa saja', 'range' => '70-79', 'bg' => '#94a3b8', 'color' => '#ffffff'];
        }
        if ($score >= 60.0) {
            return ['label' => 'Buruk', 'range' => '60-69', 'bg' => '#f97316', 'color' => '#ffffff'];
        }
        return ['label' => 'Sangat Buruk', 'range' => '<60', 'bg' => '#ef4444', 'color' => '#ffffff'];
    }

    /**
     * Spec M5, M6, M8.3, M8.4, M8.5:
     * Alokasi net omzet invoice POSTED (setelah retur/credit note/diskon/pajak sesuai pembukuan)
     * secara proporsional ke kategori produk berdasarkan line item, dengan anti-duplikasi Invoice ID
     * sehingga total pivot selalu sama persis dengan total omzet invoice valid.
     */
    public static function allocateInvoicePivot(array $invoices, array $lineItems): array
    {
        $uniqueInvoices = [];
        foreach ($invoices as $inv) {
            $invId = (int)($inv['id_invoice'] ?? 0);
            if ($invId <= 0 || isset($uniqueInvoices[$invId])) {
                continue; // Anti-duplikasi berdasarkan Invoice ID (Spec M6 / M8.4)
            }
            $uniqueInvoices[$invId] = [
                'id_invoice'     => $invId,
                'group_id'       => (int)($inv['group_id'] ?? 0),
                'nama_marketing' => (string)($inv['nama_marketing'] ?? 'Tanpa Kategori Marketing'),
                'net_omzet'      => max(0.0, round((float)($inv['net_omzet'] ?? 0), 2)),
            ];
        }

        $linesByInv = [];
        foreach ($lineItems as $ln) {
            $invId = (int)($ln['id_invoice'] ?? 0);
            if ($invId <= 0 || !isset($uniqueInvoices[$invId])) {
                continue;
            }
            $cat = trim((string)($ln['nama_kategori'] ?? '')) ?: 'Lainnya';
            $raw = max(0.0, (float)($ln['line_omzet'] ?? 0));
            $qty = max(0.0, (float)($ln['qty'] ?? 0));
            if (!isset($linesByInv[$invId][$cat])) {
                $linesByInv[$invId][$cat] = ['raw' => 0.0, 'qty' => 0.0];
            }
            $linesByInv[$invId][$cat]['raw'] += $raw;
            $linesByInv[$invId][$cat]['qty'] += $qty;
        }

        $categoriesSet = [];
        $byCategory    = [];
        $pivotMatrix   = [];
        $grandTotal    = 0.0;

        foreach ($uniqueInvoices as $invId => $inv) {
            $net = $inv['net_omzet'];
            $gid = $inv['group_id'];
            $mkt = $inv['nama_marketing'];
            $grandTotal = round($grandTotal + $net, 2);

            $invCats = $linesByInv[$invId] ?? [];
            $sumRaw  = 0.0;
            foreach ($invCats as $cInfo) {
                $sumRaw += $cInfo['raw'];
            }

            $allocs = [];
            if (empty($invCats) || $sumRaw <= 0.0) {
                $allocs['Lainnya'] = ['val' => $net, 'qty' => 0.0];
            } else {
                $allocatedSum = 0.0;
                $largestCat   = null;
                $largestRaw   = -1.0;
                foreach ($invCats as $cat => $cInfo) {
                    $portion = round($net * ($cInfo['raw'] / $sumRaw), 2);
                    $allocs[$cat] = ['val' => $portion, 'qty' => $cInfo['qty']];
                    $allocatedSum = round($allocatedSum + $portion, 2);
                    if ($cInfo['raw'] > $largestRaw) {
                        $largestRaw = $cInfo['raw'];
                        $largestCat = $cat;
                    }
                }
                // Serap selisih pembulatan 0.01 agar total baris kategori === net_omzet invoice persis (Spec M5)
                $residual = round($net - $allocatedSum, 2);
                if ($largestCat !== null && abs($residual) >= 0.005) {
                    $allocs[$largestCat]['val'] = round($allocs[$largestCat]['val'] + $residual, 2);
                }
            }

            if (!isset($pivotMatrix[$gid])) {
                $pivotMatrix[$gid] = [
                    'marketing_id'   => $gid,
                    'nama_marketing' => $mkt,
                    'categories'     => [],
                    'total'          => 0.0,
                ];
            }

            foreach ($allocs as $cat => $aInfo) {
                $categoriesSet[$cat] = true;
                if (!isset($byCategory[$cat])) {
                    $byCategory[$cat] = ['kategori' => $cat, 'omzet' => 0.0, 'qty' => 0.0];
                }
                $byCategory[$cat]['omzet'] = round($byCategory[$cat]['omzet'] + $aInfo['val'], 2);
                $byCategory[$cat]['qty']   = round($byCategory[$cat]['qty'] + $aInfo['qty'], 2);

                if (!isset($pivotMatrix[$gid]['categories'][$cat])) {
                    $pivotMatrix[$gid]['categories'][$cat] = 0.0;
                }
                $pivotMatrix[$gid]['categories'][$cat] = round($pivotMatrix[$gid]['categories'][$cat] + $aInfo['val'], 2);
                $pivotMatrix[$gid]['total']            = round($pivotMatrix[$gid]['total'] + $aInfo['val'], 2);
            }
        }

        $categoryNames = array_keys($categoriesSet);
        sort($categoryNames);
        usort($pivotMatrix, function ($a, $b) {
            return $b['total'] <=> $a['total'];
        });

        return [
            'grand_total'      => $grandTotal,
            'invoice_count'    => count($uniqueInvoices),
            'by_category'      => array_values($byCategory),
            'pivot_categories' => $categoryNames,
            'pivot_matrix'     => array_values($pivotMatrix),
        ];
    }

    /**
     * Spec L7 & UAT L9.7: Perbandingan Forecast (snapshot awal/terakhir) vs Order Aktual (Confirmed CLOSED-WON),
     * Delivery Aktual, dan Omzet Invoice Aktual beserta selisih kuantitas, nilai, dan ketepatan waktu.
     */
    public static function computeForecastVsActual(
        array $snapshots,
        array $confirmedOrders,
        array $actualDeliveries,
        array $actualInvoicesByMonth
    ): array {
        $months = [];
        $ensureMonth = function (string $ym) use (&$months): void {
            if ($ym === '' || !preg_match('/^\d{4}-\d{2}$/', $ym)) {
                return;
            }
            if (!isset($months[$ym])) {
                $months[$ym] = [
                    'month'                   => $ym,
                    'opp_count'               => 0,
                    'snap_gross_qty'          => 0.0,
                    'snap_weighted_qty'       => 0.0,
                    'snap_gross_value'        => 0.0,
                    'snap_weighted_value'     => 0.0,
                    'actual_confirmed_qty'    => 0.0,
                    'actual_confirmed_value'  => 0.0,
                    'actual_delivered_qty'    => 0.0,
                    'actual_invoice_revenue'  => 0.0,
                    'timely_closed_count'     => 0,
                    'total_closed_count'      => 0,
                ];
            }
        };

        foreach ($snapshots as $sn) {
            $ym = trim((string)($sn['month'] ?? $sn['snapshot_month'] ?? ''));
            $ensureMonth($ym);
            if (!isset($months[$ym])) {
                continue;
            }
            $months[$ym]['opp_count']           += (int)($sn['opp_count'] ?? 0);
            $months[$ym]['snap_gross_qty']       = round($months[$ym]['snap_gross_qty'] + (float)($sn['snap_gross_qty'] ?? 0), 2);
            $months[$ym]['snap_weighted_qty']    = round($months[$ym]['snap_weighted_qty'] + (float)($sn['snap_weighted_qty'] ?? 0), 2);
            $months[$ym]['snap_gross_value']     = round($months[$ym]['snap_gross_value'] + (float)($sn['snap_gross_value'] ?? 0), 2);
            $months[$ym]['snap_weighted_value']  = round($months[$ym]['snap_weighted_value'] + (float)($sn['snap_weighted_value'] ?? 0), 2);
        }

        foreach ($confirmedOrders as $co) {
            $ym = trim((string)($co['closing_month'] ?? ''));
            $ensureMonth($ym);
            if (!isset($months[$ym])) {
                continue;
            }
            $months[$ym]['actual_confirmed_qty']   = round($months[$ym]['actual_confirmed_qty'] + (float)($co['confirmed_qty'] ?? 0), 2);
            $months[$ym]['actual_confirmed_value'] = round($months[$ym]['actual_confirmed_value'] + (float)($co['confirmed_value'] ?? 0), 2);
            $months[$ym]['total_closed_count']++;
            $initialMonth = trim((string)($co['initial_forecast_month'] ?? ''));
            if ($initialMonth === '' || $ym <= $initialMonth) {
                $months[$ym]['timely_closed_count']++;
            }
        }

        foreach ($actualDeliveries as $dl) {
            $ym = trim((string)($dl['delivery_month'] ?? ''));
            $ensureMonth($ym);
            if (!isset($months[$ym])) {
                continue;
            }
            $months[$ym]['actual_delivered_qty'] = round($months[$ym]['actual_delivered_qty'] + (float)($dl['delivered_qty'] ?? 0), 2);
        }

        foreach ($actualInvoicesByMonth as $ym => $rev) {
            $ymStr = is_array($rev) ? trim((string)($rev['month'] ?? '')) : trim((string)$ym);
            $val   = is_array($rev) ? (float)($rev['omzet'] ?? 0) : (float)$rev;
            $ensureMonth($ymStr);
            if (!isset($months[$ymStr])) {
                continue;
            }
            $months[$ymStr]['actual_invoice_revenue'] = round($months[$ymStr]['actual_invoice_revenue'] + $val, 2);
        }

        ksort($months);
        $out = [];
        foreach ($months as $ym => $row) {
            $row['variance_qty']          = round($row['actual_confirmed_qty'] - $row['snap_gross_qty'], 2);
            $row['variance_value']        = round($row['actual_confirmed_value'] - $row['snap_weighted_value'], 2);
            $row['revenue_vs_forecast']   = round($row['actual_invoice_revenue'] - $row['snap_weighted_value'], 2);
            $row['qty_accuracy_pct']      = $row['snap_gross_qty'] > 0
                ? round(($row['actual_confirmed_qty'] / $row['snap_gross_qty']) * 100.0, 2)
                : null;
            $row['ontime_rate_pct']       = $row['total_closed_count'] > 0
                ? round(($row['timely_closed_count'] / $row['total_closed_count']) * 100.0, 2)
                : null;
            $out[] = $row;
        }
        return $out;
    }
}
