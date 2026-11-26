<?php
/**
 * app/Views/list.php
 * Generic list view for all table-based modules.
 * Expects: $title, $description, $page, $columns, $fields, $rows, $createUrl, $actions
 */
$title       = $title ?? 'List';
$description = $description ?? '';
$page        = $page ?? '';
$columns     = $columns ?? [];
$fields      = $fields ?? [];
$rows        = $rows ?? [];
$createUrl   = $createUrl ?? null;
$actions     = $actions ?? true;
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></h2>
        <?php if ($description !== ''): ?>
            <p><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </div>
    <?php if (!empty($createUrl)): ?>
        <a class="btn btn-primary" href="<?= htmlspecialchars($createUrl, ENT_QUOTES, 'UTF-8') ?>">+ New</a>
    <?php endif; ?>
</div>

<div class="list-toolbar">
    <form method="GET" action="index.php" style="display:flex;gap:10px;flex:1;min-width:200px">
        <input type="hidden" name="page" value="<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>">
        <input type="search" name="q" placeholder="Search..." value="<?= htmlspecialchars($_GET['q'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <button type="submit" class="btn btn-outline btn-sm">Search</button>
        <?php if (!empty($_GET['q'])): ?>
            <a class="btn btn-outline btn-sm" href="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>">Clear</a>
        <?php endif; ?>
    </form>
    <a class="btn btn-outline btn-sm" href="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>&export=csv">Export CSV</a>
</div>

<div class="card">
    <?php if (empty($rows)): ?>
        <p class="empty-state">No records found. <?= !empty($createUrl) ? 'Click <strong>+ New</strong> to add one.' : '' ?></p>
    <?php else: ?>
        <div style="overflow-x:auto">
            <table class="table">
                <thead>
                    <tr>
                        <?php foreach ($columns as $col): ?>
                            <th><?= htmlspecialchars($col, ENT_QUOTES, 'UTF-8') ?></th>
                        <?php endforeach; ?>
                        <?php if ($actions): ?>
                            <th>Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($fields as $field): ?>
                                <td>
                                    <?php
                                    $value = $row[$field] ?? '';
                                    if ($field === 'status') {
                                        $cls = 'status-' . strtolower((string)$value);
                                        echo '<span class="status-badge ' . htmlspecialchars($cls, ENT_QUOTES, 'UTF-8') . '">' .
                                             htmlspecialchars(ucfirst((string)$value), ENT_QUOTES, 'UTF-8') . '</span>';
                                    } else {
                                        echo htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                            <?php if ($actions): ?>
                                <td class="list-actions">
                                    <a href="index.php?page=<?= htmlspecialchars($page, ENT_QUOTES, 'UTF-8') ?>&action=edit&id=<?= (int)($row['id'] ?? 0) ?>">Edit</a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>