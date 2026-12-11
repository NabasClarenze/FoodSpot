<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Create admin — FoodSpot</title>
  <link rel="stylesheet" href="{{ asset('assets/styles.css') }}">
</head>
<body class="admin-page">
  <header class="site-header">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">F</span> FoodSpot</a>
    <nav><a class="nav-link" href="{{ route('admin') }}">Admin login</a></nav>
  </header>
  <main class="admin-main">
    <section class="login-panel">
      @if (session('created'))
        <p class="eyebrow">ACCOUNT CREATED</p>
        <h1>You’re all set.</h1>
        <p class="muted">Your admin account is ready. Remove public access to this setup page before deploying outside local development.</p>
        <a class="button button-dark" href="{{ route('admin') }}">Go to admin login <span aria-hidden="true">→</span></a>
      @elseif (session('already-created') || $hasAdmin)
        <p class="eyebrow">SETUP COMPLETE</p>
        <h1>Admin already exists.</h1>
        <p class="muted">The first admin account has already been created. Use the admin login page to manage listings.</p>
        <a class="button button-dark" href="{{ route('admin') }}">Go to admin login <span aria-hidden="true">→</span></a>
      @elseif (! $databaseReady)
        <p class="eyebrow">DATABASE SETUP NEEDED</p>
        <h1>Cannot connect yet.</h1>
        <p class="form-message" role="alert">{{ $error }}</p>
        <p class="muted">Start MySQL in XAMPP and run <code>php artisan migrate</code>.</p>
      @else
        <p class="eyebrow">ONE-TIME SETUP</p>
        <h1>Create admin account.</h1>
        <p class="muted">This form is available only until the first admin account is created.</p>
        <form class="stack-form" method="post" action="{{ route('setup-admin.store') }}">
          @csrf
          <label>Email address<input name="email" type="email" required maxlength="190" autocomplete="username" value="{{ old('email') }}"></label>
          @error('email')<p class="form-message" role="alert">{{ $message }}</p>@enderror
          <label>Password (at least 10 characters)<input name="password" type="password" required minlength="10" autocomplete="new-password"></label>
          @error('password')<p class="form-message" role="alert">{{ $message }}</p>@enderror
          <label>Confirm password<input name="password_confirmation" type="password" required minlength="10" autocomplete="new-password"></label>
          @if ($error)
            <p class="form-message" role="alert">{{ $error }}</p>
          @endif
          <button class="button button-dark" type="submit">Create admin <span aria-hidden="true">→</span></button>
        </form>
      @endif
    </section>
  </main>
</body>
</html>
