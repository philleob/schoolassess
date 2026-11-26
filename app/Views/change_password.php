<div class="page-header">
    <div>
        <h2>Change password</h2>
        <p>Update your account password.</p>
    </div>
</div>

<div class="form-card">
    <form method="POST" action="index.php?page=change_password" class="form-grid">
        <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="form-group" style="grid-column:1/-1">
            <label>Current password</label>
            <input type="password" name="current_password" required>
        </div>
        <div class="form-group">
            <label>New password</label>
            <input type="password" name="new_password" required minlength="8">
        </div>
        <div class="form-group">
            <label>Confirm new password</label>
            <input type="password" name="confirm_password" required minlength="8">
        </div>

        <div class="form-actions" style="grid-column:1/-1">
            <button type="submit" class="btn btn-primary">Change password</button>
            <a href="index.php?page=dashboard" class="btn btn-outline">Cancel</a>
        </div>
    </form>
</div>