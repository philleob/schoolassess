<?php
$message = $message ?? '';
?>
<div class="auth-head">
    <h2>Forgot password</h2>
    <p>Enter your email address. If it is registered, you will receive a reset link.</p>
</div>

<?php if ($message !== ''): ?>
    <div class="alert alert-success"><?= $message ?></div>
<?php endif; ?>

<form method="POST" action="index.php?page=forgot_password" class="auth-form">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars(Security::csrf(), ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" required autofocus placeholder="you@school.ug">
    <button type="submit" class="btn-primary">Send reset link</button>
</form>

<p class="auth-help"><a href="index.php?page=login">Back to sign in</a></p>