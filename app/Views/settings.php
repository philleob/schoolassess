<?php
/**
 * app/Views/settings.php
 * Expects: $title, $school, $isPlatform
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Settings', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Manage your school profile.</p>
    </div>
</div>

<div class="form-card">
    <form method="POST" action="index.php?page=settings" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label>School name</label>
            <input type="text" name="name" value="<?= htmlspecialchars($school['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" value="<?= htmlspecialchars($school['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone" value="<?= htmlspecialchars($school['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>
        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address" value="<?= htmlspecialchars($school['address'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Save Settings</button>
        </div>
    </form>
</div>