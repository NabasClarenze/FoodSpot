<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Reset password - FoodSpot</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css?v=20261204') }}">
</head>
<body class="admin-page">
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
  </header>
  <main class="admin-main">
    <section class="login-panel">
      <p class="eyebrow">ACCOUNT RECOVERY</p>
      <h1>Reset your password.</h1>
      <p class="muted">Choose a secure password with at least 10 characters.</p>
      <form class="stack-form" id="reset-password-form">
        <input type="hidden" name="token" value="{{ $token }}">
        <input type="hidden" name="csrf_token" value="{{ $csrfToken }}">
        <label>New password
          <span class="password-input-wrap">
            <input name="password" type="password" minlength="10" autocomplete="new-password" required>
          </span>
        </label>
        <label>Confirm password
          <span class="password-input-wrap">
            <input name="password_confirmation" type="password" minlength="10" autocomplete="new-password" required>
          </span>
        </label>
        <p class="form-message" id="reset-password-message" role="alert"></p>
        <button class="button button-dark" type="submit">Reset password</button>
      </form>
    </section>
  </main>
  <script>
    const form = document.querySelector('#reset-password-form');
    const message = document.querySelector('#reset-password-message');
    form.addEventListener('submit', async event => {
      event.preventDefault();
      message.textContent = '';
      const data = Object.fromEntries(new FormData(form).entries());
      if (data.password !== data.password_confirmation) {
        message.textContent = 'Passwords do not match.';
        return;
      }
      try {
        const response = await fetch(@json(url('/api?action=reset-password')), {
          method: 'POST',
          headers: { 'Accept': 'application/json', 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });
        const result = await response.json();
        if (!response.ok) throw new Error(result.error || 'Password reset failed.');
        message.textContent = result.message;
        form.querySelector('button').disabled = true;
      } catch (error) {
        message.textContent = error.message;
      }
    });
  </script>
</body>
</html>
