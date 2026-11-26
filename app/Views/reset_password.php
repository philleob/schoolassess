<?php
$error = $error ?? '';
$valid = $valid ?? false;
$token = $_GET['token'] ?? '';
?>
<div class="auth-head">
    <h2>Reset password</h2>
    <p>Choose a new password for your account.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<?php if ($valid): ?>
<form method="POST" action="index.php?page=reset_password&token=<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
    <label for="password">New password</label>
    <input type="password" id="password" name="password" required minlength="8" placeholder="At least 8 characters">
    <label for="confirm">Confirm password</label>
    <input type="password" id="confirm" name="confirm" required minlength="8" placeholder="Re-type your password">
    <button type="submit" class="btn-primary">Reset password</button>
</form>
<?php else: ?>
    <p class="auth-help"><a href="index.php?page=forgot_password">Request a new reset link</a></p>
<?php endif; ?>