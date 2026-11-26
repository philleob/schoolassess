<?php
/**
 * app/Views/platform_school_form.php
 * Expects: $title
 */
?>
<div class="page-header">
    <div>
        <h2><?= htmlspecialchars($title ?? 'Onboard a school', ENT_QUOTES, 'UTF-8') ?></h2>
        <p>Register a new school and its administrator.</p>
    </div>
    <a href="index.php?page=platform_schools" class="btn btn-outline">← Back</a>
</div>

<div class="form-card">
    <form method="POST" action="index.php?page=platform_schools&action=save" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group">
            <label>School name</label>
            <input type="text" name="name" required>
        </div>
        <div class="form-group">
            <label>School code</label>
            <input type="text" name="school_code" required pattern="[A-Za-z0-9_-]{3,40}" title="3-40 uppercase letters, digits, underscores or hyphens">
        </div>
        <div class="form-group">
            <label>Type</label>
            <select name="school_type" required>
                <option value="primary">Primary</option>
                <option value="secondary">Secondary</option>
                <option value="combined">Combined</option>
            </select>
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email">
        </div>
        <div class="form-group">
            <label>Phone</label>
            <input type="text" name="phone">
        </div>
        <div class="form-group">
            <label>Address</label>
            <input type="text" name="address">
        </div>
        <div class="form-group">
            <label>Admin name</label>
            <input type="text" name="admin_name" required>
        </div>
        <div class="form-group">
            <label>Admin email</label>
            <input type="email" name="admin_email" required>
        </div>
        <div class="form-group">
            <label>Admin password</label>
            <input type="password" name="admin_password" required minlength="12">
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Create School</button>
            <a href="index.php?page=platform_schools" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>