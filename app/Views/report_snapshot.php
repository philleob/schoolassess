<?php
/**
 * app/Views/report_snapshot.php
 * A4 report card with school branding, grades, auto comments, signatures.
 *
 * Expects: $title, $snapshot, $schoolName, $schoolAddress, $schoolPhone, $schoolEmail, $schoolLogo
 */
$snapshot  = $snapshot ?? [];
$learner   = $snapshot['learner'] ?? [];
$term      = $snapshot['term'] ?? [];
$results   = $snapshot['results'] ?? [];
$generated = $snapshot['generated_at'] ?? '';

$schoolName    = $schoolName ?? 'SchoolAssess UG';
$schoolAddress = $schoolAddress ?? '';
$schoolPhone   = $schoolPhone ?? '';
$schoolEmail   = $schoolEmail ?? '';
$schoolLogo    = $schoolLogo ?? '';

$bySubject = [];
foreach ($results as $row) {
    $bySubject[$row['subject_name']][] = $row;
}

$totalScore = 0.0;
$totalMax   = 0.0;
foreach ($results as $r) {
    if (isset($r['score']) && $r['score'] !== '' && $r['score'] !== null) {
        $totalScore += (float)$r['score'];
        $totalMax   += (float)($r['max_score'] ?? 0);
    }
}
$overallPct   = $snapshot['overall_pct'] ?? ($totalMax > 0 ? round(($totalScore / $totalMax) * 100, 1) : null);
$overallGrade = $snapshot['overall_grade'] ?? ['grade' => '—', 'descriptor' => ''];

$autoTeacher = $snapshot['auto_teacher_comment'] ?? '';
$autoHead    = $snapshot['auto_head_comment'] ?? '';
$displayTeacher = trim((string)($snapshot['teacher_comment'] ?? '')) ?: $autoTeacher;
$displayHead    = trim((string)($snapshot['headteacher_comment'] ?? '')) ?: $autoHead;

$classPosition = $snapshot['class_position'] ?? null;
$totalLearners = $snapshot['total_learners'] ?? null;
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
    .report-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 40px 36px;
        max-width: 900px;
        margin: 0 auto;
        color: #1e293b;
        font-family: 'Inter', 'Segoe UI', system-ui, -apple-system, sans-serif;
        font-size: 13px;
        line-height: 1.5;
    }
    .report-card * { box-sizing: border-box; }
    .report-header-row {
        display: flex;
        align-items: flex-start;
        gap: 18px;
        border-bottom: 3px solid #2563eb;
        padding-bottom: 18px;
        margin-bottom: 24px;
    }
    .report-logo,
    .report-logo-img,
    .report-learner-photo,
    .report-no-photo {
        width: 82px; height: 82px; border-radius: 10px; flex-shrink: 0;
    }
    .report-logo {
        background: #2563eb; color: #fff;
        display: flex; align-items: center; justify-content: center;
        font-weight: 800; font-size: 22px;
    }
    .report-logo-img { object-fit: contain; background: #f8fafc; border: 1px solid #e2e8f0; }
    .report-learner-photo { object-fit: cover; border: 2px solid #2563eb; }
    .report-no-photo {
        background: #e2e8f0; color: #64748b;
        font-size: 10.5px; font-weight: 600;
        display: flex; align-items: center; justify-content: center;
        border: 2px solid #2563eb;
    }
    .report-school-name { font-size: 24px; font-weight: 800; margin: 0 0 4px; color: #0f172a; }
    .report-school-meta { font-size: 12px; color: #64748b; margin: 0; }
    .report-title {
        text-align: center; font-size: 18px; font-weight: 700;
        text-transform: uppercase; letter-spacing: 0.1em;
        margin: 0 0 24px; color: #2563eb;
    }
    .report-learner-info {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
        gap: 12px; padding: 16px; background: #f8fafc;
        border-radius: 8px; margin-bottom: 24px; font-size: 13px;
    }
    .report-learner-info .info-block strong {
        display: block; font-size: 10.5px; text-transform: uppercase;
        letter-spacing: 0.06em; color: #64748b; margin-bottom: 2px;
    }
    .report-table {
        width: 100%; border-collapse: collapse; font-size: 12.5px; margin-bottom: 24px;
    }
    .report-table th {
        background: #2563eb; color: #ffffff; padding: 10px 8px;
        text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: 0.05em;
    }
    .report-table td { padding: 9px 8px; border-bottom: 1px solid #e2e8f0; }
    .report-table tbody tr:nth-child(even) { background: #f8fafc; }
    .report-table tfoot td { padding: 12px 8px; font-weight: 700; border-top: 2px solid #2563eb; }
    .report-summary {
        display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
        gap: 12px; margin-bottom: 24px;
    }
    .report-summary-item {
        padding: 14px; background: #f8fafc; border-radius: 8px;
        text-align: center; border-left: 3px solid #2563eb;
    }
    .report-summary-item .label {
        font-size: 10.5px; text-transform: uppercase; letter-spacing: 0.06em;
        color: #64748b; margin-bottom: 4px;
    }
    .report-summary-item .value { font-size: 20px; font-weight: 700; color: #0f172a; }
    .report-comment {
        padding: 16px; background: #f8fafc; border-left: 3px solid #2563eb;
        border-radius: 6px; margin-bottom: 16px; font-size: 12.5px; line-height: 1.6;
    }
    .report-comment strong {
        display: block; font-size: 11px; text-transform: uppercase;
        letter-spacing: 0.06em; color: #64748b; margin-bottom: 4px;
    }
    .report-signatures {
        display: flex; justify-content: space-between; gap: 24px;
        margin-top: 40px; padding-top: 24px; border-top: 1px solid #e2e8f0;
        flex-wrap: wrap;
    }
    .signature-line { flex: 1; min-width: 180px; }
    .signature-line .line { height: 1px; background: #94a3b8; margin-bottom: 6px; }
    .signature-line .label {
        font-size: 11px; color: #64748b; text-transform: uppercase; letter-spacing: 0.06em;
    }
    .report-footer {
        text-align: center; font-size: 10.5px; color: #64748b;
        margin-top: 24px; padding-top: 12px; border-top: 1px solid #e2e8f0;
    }
    @media print {
        html, body { margin: 0 !important; padding: 0 !important; background: #ffffff !important; color: #0f172a !important; }
        .sidebar, .topbar, .footer, .report-toolbar, .alert, .no-print { display: none !important; }
        .app-shell, .main-area { display: block !important; min-height: auto !important; background: #ffffff !important; }
        .content { padding: 0 !important; max-width: 100% !important; margin: 0 !important; }
        .report-card { border: none !important; box-shadow: none !important; padding: 0 !important; max-width: 100% !important; border-radius: 0 !important; margin: 0 !important; }
        .report-logo, .report-logo-img, .report-learner-photo, .report-no-photo,
        .report-table th, .report-table tbody tr:nth-child(even) {
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        .report-table th { background: #1e293b !important; color: #ffffff !important; }
        .report-table td { border-bottom: 1px solid #cbd5e1 !important; }
        a { color: #0f172a !important; text-decoration: none !important; }
        @page { size: A4; margin: 15mm; }
    }
</style>

<div class="report-toolbar no-print">
    <a href="index.php?page=reports" class="btn btn-outline">← Back to Reports</a>
    <button onclick="window.print()" class="btn btn-primary">🖨 Print / Save PDF</button>
</div>

<div class="report-card">
    <div class="report-header-row">
        <?php if (!empty($schoolLogo)): ?>
            <img src="uploads/photos/<?= htmlspecialchars($schoolLogo, ENT_QUOTES, 'UTF-8') ?>" alt="School logo" class="report-logo-img">
        <?php else: ?>
            <div class="report-logo"><?= strtoupper(substr($schoolName, 0, 2)) ?></div>
        <?php endif; ?>
        <?php if (!empty($learner['photo'])): ?>
            <img src="uploads/photos/<?= htmlspecialchars($learner['photo'], ENT_QUOTES, 'UTF-8') ?>" alt="Learner photo" class="report-learner-photo">
        <?php else: ?>
            <div class="report-no-photo">NO PHOTO</div>
        <?php endif; ?>
        <div style="flex:1;min-width:0">
            <h1 class="report-school-name"><?= htmlspecialchars($schoolName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p class="report-school-meta">
                <?php if ($schoolAddress): ?><?= htmlspecialchars($schoolAddress, ENT_QUOTES, 'UTF-8') ?> · <?php endif; ?>
                <?php if ($schoolPhone): ?>Tel: <?= htmlspecialchars($schoolPhone, ENT_QUOTES, 'UTF-8') ?> · <?php endif; ?>
                <?php if ($schoolEmail): ?><?= htmlspecialchars($schoolEmail, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
            </p>
        </div>
    </div>

    <h2 class="report-title">Learner Report Card</h2>

    <div class="report-learner-info">
        <div class="info-block">
            <strong>Learner name</strong>
            <?= htmlspecialchars(($learner['first_name'] ?? '') . ' ' . ($learner['last_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="info-block">
            <strong>Admission No.</strong>
            <?= htmlspecialchars($learner['admission_no'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="info-block">
            <strong>Term</strong>
            <?= htmlspecialchars($term['term_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="info-block">
            <strong>Academic Year</strong>
            <?= htmlspecialchars($term['year_name'] ?? $term['academic_year'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="info-block">
            <strong>Class</strong>
            <?= htmlspecialchars($learner['class_display'] ?? $learner['class_name'] ?? '—', ENT_QUOTES, 'UTF-8') ?>
        </div>
        <div class="info-block">
            <strong>Date generated</strong>
            <?= htmlspecialchars($generated ? date('d M Y', strtotime($generated)) : date('d M Y'), ENT_QUOTES, 'UTF-8') ?>
        </div>
    </div>

    <?php if (empty($results)): ?>
        <div class="report-comment">
            <strong>Note</strong>
            No published assessments available for this learner in the selected term.
        </div>
    <?php else: ?>
        <table class="report-table">
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Assessment</th>
                    <th style="text-align:right">Max</th>
                    <th style="text-align:right">Score</th>
                    <th style="text-align:right">%</th>
                    <th style="text-align:center">Grade</th>
                    <th>Comment</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($bySubject as $subject => $items): ?>
                    <?php foreach ($items as $i => $row):
                        $score = $row['score'] ?? null;
                        $max   = (float)($row['max_score'] ?? 0);
                        $pct   = $row['percentage'] ?? ($max > 0 && $score !== null && $score !== '' ? round(((float)$score / $max) * 100, 1) : 0);
                        $grade = $row['grade_info']['grade'] ?? '—';
                    ?>
                        <tr>
                            <?php if ($i === 0): ?>
                                <td rowspan="<?= count($items) ?>" style="font-weight:600;vertical-align:top">
                                    <?= htmlspecialchars($subject, ENT_QUOTES, 'UTF-8') ?>
                                </td>
                            <?php endif; ?>
                            <td><?= htmlspecialchars($row['title'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                            <td style="text-align:right"><?= $max ?></td>
                            <td style="text-align:right"><?= $score !== null && $score !== '' ? (float)$score : '—' ?></td>
                            <td style="text-align:right"><?= $pct ?>%</td>
                            <td style="text-align:center"><?= htmlspecialchars($grade, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($row['comment'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="2">Overall</td>
                    <td style="text-align:right"><?= $totalMax ?></td>
                    <td style="text-align:right"><?= $totalScore ?></td>
                    <td style="text-align:right"><?= $overallPct !== null ? $overallPct . '%' : '—' ?></td>
                    <td style="text-align:center"><?= htmlspecialchars($overallGrade['grade'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td></td>
                </tr>
            </tfoot>
        </table>

        <div class="report-summary">
            <div class="report-summary-item">
                <div class="label">Assessments</div>
                <div class="value"><?= count($results) ?></div>
            </div>
            <div class="report-summary-item">
                <div class="label">Total score</div>
                <div class="value"><?= $totalScore ?> / <?= $totalMax ?></div>
            </div>
            <div class="report-summary-item">
                <div class="label">Overall average</div>
                <div class="value"><?= $overallPct !== null ? $overallPct . '%' : '—' ?></div>
            </div>
            <div class="report-summary-item">
                <div class="label">Overall grade</div>
                <div class="value"><?= htmlspecialchars($overallGrade['grade'], ENT_QUOTES, 'UTF-8') ?></div>
            </div>
        </div>

        <?php if ($classPosition !== null): ?>
            <div class="report-comment">
                <strong>Class position</strong>
                <?= (int)$classPosition ?><?php if ($totalLearners): ?> out of <?= (int)$totalLearners ?> learners<?php endif; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="report-comment">
        <strong>Class Teacher's Comment</strong>
        <?= nl2br(htmlspecialchars($displayTeacher ?: 'No comment recorded.', ENT_QUOTES, 'UTF-8')) ?>
    </div>
    <div class="report-comment">
        <strong>Head Teacher's Comment</strong>
        <?= nl2br(htmlspecialchars($displayHead ?: 'No comment recorded.', ENT_QUOTES, 'UTF-8')) ?>
    </div>

    <div class="report-signatures">
        <div class="signature-line"><div class="line"></div><div class="label">Class Teacher</div></div>
        <div class="signature-line"><div class="line"></div><div class="label">Head Teacher</div></div>
        <div class="signature-line"><div class="line"></div><div class="label">Parent / Guardian</div></div>
    </div>

    <div class="report-footer">
        Generated by SchoolAssess UG (SBAS) · <?= date('d M Y, H:i') ?>
    </div>
</div>