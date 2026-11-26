<?php
/**
 * app/Views/school_reports.php
 * Printable school report for decision-making.
 *
 * Expects: $enrolment, $sectionTotals, $grandTotal, $fees, $feesGrand, $feesByClass, $schoolData, $print
 */
$enrolment     = $enrolment ?? [];
$sectionTotals = $sectionTotals ?? [];
$grandTotal    = $grandTotal ?? 0;
$fees          = $fees ?? [];
$feesGrand     = $feesGrand ?? 0;
$feesByClass   = $feesByClass ?? [];
$schoolData    = $schoolData ?? [];
$print         = $print ?? false;

$sectionLabel = fn(string $s): string => match($s) {
    'nursery'       => 'Nursery',
    'lower_primary' => 'Lower Primary',
    'upper_primary' => 'Upper Primary',
    'a_level'       => 'A-Level',
    'o_level'       => 'O-Level',
    default         => ucfirst($s ?: '—'),
};

$schoolName    = $schoolData['name'] ?? 'School';
$schoolAddress = $schoolData['address'] ?? '';
$schoolPhone   = $schoolData['phone'] ?? '';
$schoolEmail   = $schoolData['email'] ?? '';
$schoolLogo    = $schoolData['logo'] ?? '';
?>
<style>
    .report-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        margin-bottom: 24px;
        flex-wrap: wrap;
    }
    .report-sheet {
        background: #fff;
        max-width: 1000px;
        margin: 0 auto;
        padding: 40px;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
        color: #1e293b;
        font-size: 13px;
    }
    .report-header {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        border-bottom: 3px double #2563eb;
        padding-bottom: 16px;
        margin-bottom: 20px;
    }
    .report-logo-img,
    .report-logo {
        width: 72px; height: 72px; border-radius: 10px; flex-shrink: 0;
    }
    .report-logo {
        background: #2563eb; color: #fff; font-weight: 800;
        display: flex; align-items: center; justify-content: center; font-size: 20px;
    }
    .report-logo-img { object-fit: contain; background: #f8fafc; border: 1px solid #e2e8f0; }
    .report-header h1 { margin: 0 0 4px; font-size: 22px; font-weight: 800; color: #0f172a; }
    .report-header p { margin: 0; font-size: 11.5px; color: #64748b; }
    .report-meta { text-align: right; margin-left: auto; font-size: 11px; color: #64748b; }
    .report-title {
        text-align: center; font-size: 16px; font-weight: 800; text-transform: uppercase;
        letter-spacing: 0.1em; color: #2563eb; margin: 0 0 24px;
    }
    .report-section { margin-bottom: 28px; }
    .report-section h3 {
        font-size: 12px; text-transform: uppercase; letter-spacing: 0.06em;
        color: #fff; background: #2563eb; padding: 8px 12px;
        margin: 0 0 12px; border-radius: 4px;
    }
    .report-table { width: 100%; border-collapse: collapse; font-size: 12px; }
    .report-table th {
        background: #f1f5f9; color: #1e293b; padding: 8px 10px;
        text-align: left; font-size: 11px; text-transform: uppercase;
        letter-spacing: 0.05em; border-bottom: 2px solid #2563eb;
    }
    .report-table td { padding: 7px 10px; border-bottom: 1px solid #e2e8f0; }
    .report-table tbody tr:nth-child(even) { background: #f8fafc; }
    .report-table tfoot td { font-weight: 700; padding: 10px; border-top: 2px solid #2563eb; background: #f8fafc; }
    .report-table .right { text-align: right; }
    .report-table .center { text-align: center; }
    .report-summary-grid {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px; margin-bottom: 24px;
    }
    .report-summary-item {
        padding: 16px; background: #f8fafc; border-radius: 8px;
        text-align: center; border-left: 3px solid #2563eb;
    }
    .report-summary-item .label {
        font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.06em;
        color: #64748b; margin-bottom: 4px;
    }
    .report-summary-item .value { font-size: 22px; font-weight: 700; color: #0f172a; }
    .report-footer {
        margin-top: 32px; padding-top: 16px; border-top: 1px solid #e2e8f0;
        text-align: center; font-size: 10.5px; color: #64748b;
    }
    .report-signatures {
        display: flex; gap: 40px; margin-top: 40px; flex-wrap: wrap;
    }
    .signature-line { flex: 1; min-width: 180px; }
    .signature-line .line { height: 1px; background: #94a3b8; margin-bottom: 6px; }
    .signature-line .label {
        font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em;
    }

    @media print {
        html, body { margin: 0 !important; padding: 0 !important; background: #fff !important; color: #0f172a !important; }
        .sidebar, .topbar, .footer, .report-toolbar, .alert, .no-print { display: none !important; }
        .app-shell, .main-area { display: block !important; min-height: auto !important; background: #fff !important; }
        .content { padding: 0 !important; max-width: 100% !important; margin: 0 !important; }
        .report-sheet { border: none !important; box-shadow: none !important; padding: 0 !important; margin: 0 !important; max-width: 100% !important; border-radius: 0 !important; }
        .report-table th, .report-section h3, .report-summary-item, .report-logo-img, .report-logo {
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        .report-section { break-inside: avoid; }
        .report-table tr { break-inside: avoid; }
        @page { size: A4; margin: 15mm; }
    }
</style>

<div class="report-toolbar no-print">
    <a href="index.php?page=dashboard" class="btn btn-outline">← Back</a>
    <button onclick="window.print()" class="btn btn-primary">🖨 Print / Save PDF</button>
</div>

<div class="report-sheet">

    <!-- Header -->
    <div class="report-header">
        <?php if ($schoolLogo): ?>
            <img src="uploads/photos/<?= htmlspecialchars($schoolLogo, ENT_QUOTES, 'UTF-8') ?>" alt="" class="report-logo-img">
        <?php else: ?>
            <div class="report-logo"><?= strtoupper(substr($schoolName, 0, 2)) ?></div>
        <?php endif; ?>
        <div>
            <h1><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p>
                <?php if ($schoolAddress): ?><?= htmlspecialchars($schoolAddress, ENT_QUOTES, 'UTF-8') ?> · <?php endif; ?>
                <?php if ($schoolPhone): ?>Tel: <?= htmlspecialchars($schoolPhone, ENT_QUOTES, 'UTF-8') ?> · <?php endif; ?>
                <?php if ($schoolEmail): ?><?= htmlspecialchars($schoolEmail, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
        </div>
        <div class="report-meta">
            Generated: <?= date('d M Y, H:i') ?>
        </div>
    </div>

    <h2 class="report-title">School Summary Report</h2>

    <!-- High-level summary -->
    <div class="report-summary-grid">
        <div class="report-summary-item">
            <div class="label">Total enrolled learners</div>
            <div class="value"><?= (int)$grandTotal ?></div>
        </div>
        <div class="report-summary-item">
            <div class="label">Number of classes</div>
            <div class="value"><?= count($enrolment) ?></div>
        </div>
        <div class="report-summary-item">
            <div class="label">Total fees collected</div>
            <div class="value"><?= number_format($feesGrand) ?> UGX</div>
        </div>
        <div class="report-summary-item">
            <div class="label">Terms with payments</div>
            <div class="value"><?= count(array_filter($fees, fn($f) => $f['total'] > 0)) ?></div>
        </div>
    </div>

    <!-- Enrolment by section -->
    <div class="report-section">
        <h3>Enrolment by Section</h3>
        <?php if (empty($sectionTotals)): ?>
            <p class="empty-state">No enrolment data available.</p>
        <?php else: ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Section</th>
                        <th class="right">Learners</th>
                        <th class="right">% of school</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sectionTotals as $sec => $count): ?>
                        <tr>
                            <td><?= htmlspecialchars($sectionLabel($sec), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="right"><?= (int)$count ?></td>
                            <td class="right"><?= $grandTotal > 0 ? round(($count / $grandTotal) * 100, 1) : 0 ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td>Total</td>
                        <td class="right"><?= (int)$grandTotal ?></td>
                        <td class="right">100%</td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>

    <!-- Enrolment by class -->
    <div class="report-section">
        <h3>Enrolment by Class</h3>
        <?php if (empty($enrolment)): ?>
            <p class="empty-state">No classes defined yet.</p>
        <?php else: ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Class</th>
                        <th>Section</th>
                        <th class="right">Streams</th>
                        <th class="right">Learners</th>
                        <th class="right">Fees collected (UGX)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $feesByClassIndex = [];
                    foreach ($feesByClass as $fc) {
                        $feesByClassIndex[$fc['class_name']] = $fc['total'];
                    }
                    foreach ($enrolment as $e):
                        $classFees = $feesByClassIndex[$e['class_name']] ?? 0;
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($e['class_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($sectionLabel($e['section'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="right"><?= (int)$e['streams'] ?></td>
                            <td class="right"><?= (int)$e['learners'] ?></td>
                            <td class="right"><?= number_format((float)$classFees) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">Total</td>
                        <td class="right"><?= (int)$grandTotal ?></td>
                        <td class="right"><?= number_format($feesGrand) ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>

    <!-- Fees collected by term -->
    <div class="report-section">
        <h3>Fees Collected by Term</h3>
        <?php if (empty($fees)): ?>
            <p class="empty-state">No fee payments recorded.</p>
        <?php else: ?>
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Term</th>
                        <th>Academic year</th>
                        <th class="right">Payments</th>
                        <th class="right">Amount (UGX)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($fees as $f): ?>
                        <tr>
                            <td><?= htmlspecialchars($f['term_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($f['year_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="right"><?= (int)$f['payments_count'] ?></td>
                            <td class="right"><?= number_format((float)$f['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3">Grand total</td>
                        <td class="right"><?= number_format($feesGrand) ?></td>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>
    </div>

    <!-- Signatures for decision-making -->
    <div class="report-signatures">
        <div class="signature-line"><div class="line"></div><div class="label">Prepared by (DoS / Admin)</div></div>
        <div class="signature-line"><div class="line"></div><div class="label">Head Teacher</div></div>
        <div class="signature-line"><div class="line"></div><div class="label">Date</div></div>
    </div>

    <div class="report-footer">
        <?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?> · Generated <?= date('d M Y, H:i') ?> · SchoolAssess UG
    </div>
</div>