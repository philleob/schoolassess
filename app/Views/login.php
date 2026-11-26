<?php
$error = $error ?? '';
$csrfToken = $csrfToken ?? '';
$emailValue = htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8');
?>
<div class="auth-head">
    <h2>Welcome back</h2>
    <p>Sign in to continue to your school workspace.</p>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
<?php endif; ?>

<form method="POST" action="index.php?page=login" class="auth-form" autocomplete="on">
    <input type="hidden" name="_csrf" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <label for="email">Email address</label>
    <input type="email" id="email" name="email" required autofocus placeholder="you@school.ac.ug" value="<?= $emailValue ?>">
    <label for="password">Password</label>
    <input type="password" id="password" name="password" required placeholder="Enter your password">
    <button type="submit" class="btn-primary">Sign in →</button>
</form>

<p class="auth-help" style="margin-top:14px">
    <a href="index.php?page=forgot_password">Forgot password?</a>
</p>
<p class="auth-help" style="margin-top:6px">Need access? Contact your school administrator.</p>