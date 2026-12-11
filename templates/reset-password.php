
<?php
$pageTitle = 'Reset Password';
require __DIR__ . '/head.php';
?>

<body class="auth-body">
<main class="auth-layout">

    <section class="auth-brand">
        <div class="brand">
            <span class="brand-mark">I</span> Internova
        </div>
        <div class="auth-copy">
            <h1>Secure your account.</h1>
            <p>Create a new password for your Internova account.</p>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-form">

            <?php if ($resetValid): ?>

                <h2>Reset Password</h2>
                <p class="muted">Enter your new password below.</p>

                <form data-api="reset-password">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= e($resetToken) ?>"
                    >

                    <label for="password">New Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="form-control"
                        minlength="10"
                        maxlength="72"
                        required
                    >

                    <label for="confirm-password">Confirm Password</label>
                    <input
                        type="password"
                        id="confirm-password"
                        class="form-control"
                        minlength="10"
                        maxlength="72"
                        required
                    >

                    <button type="submit" class="btn btn-primary w-100">
                        Update Password
                    </button>

                </form>

                <script>
                document.querySelector('form').addEventListener('submit', function(e) {
                    const password = document.getElementById('password');
                    const confirm = document.getElementById('confirm-password');

                    if (password.value !== confirm.value) {
                        e.preventDefault();
                        confirm.setCustomValidity('Passwords do not match.');
                        confirm.reportValidity();
                    } else {
                        confirm.setCustomValidity('');
                    }
                });

                document.getElementById('confirm-password')
                    .addEventListener('input', function() {
                        this.setCustomValidity('');
                    });
                </script>

            <?php else: ?>

                <h2>Invalid or Expired Link</h2>
                <p class="muted">
                    Your password reset link is invalid or has expired.
                </p>

                <a href="/forgot-password" class="btn btn-primary w-100">
                    Request New Link
                </a>

            <?php endif; ?>

            <div class="auth-switch">
                <a href="/login">Back to Login</a>
            </div>

        </div>
    </section>

</main>

<div id="toast" class="toast" role="status" hidden>
    <div class="toast-body" id="toast-message"></div>
</div>

</body>
</html>
