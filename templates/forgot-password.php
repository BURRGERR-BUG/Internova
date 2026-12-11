
<?php
$pageTitle = 'Forgot Password';
require __DIR__ . '/head.php';
?>

<body class="auth-body">
<main class="auth-layout">

    <section class="auth-brand">
        <div class="brand">
            <span class="brand-mark">I</span> Internova
        </div>

        <div class="auth-copy">
            <h1>Recover your account.</h1>
            <p>Enter your registered email to reset your password.</p>
        </div>
    </section>

    <section class="auth-panel">
        <div class="auth-form">

            <h2>Forgot Password?</h2>
            <p class="muted">
                Enter your registered email address.
                We will send you a password reset link.
            </p>

            <form data-api="forgot-password">

                <label for="email">Email Address</label>

                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    placeholder="you@example.com"
                    maxlength="190"
                    required
                >

                <button type="submit" class="btn btn-primary w-100">
                    Send Reset Link
                </button>

            </form>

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
