<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="#702632">
  <title>Company Workspace Unavailable | Saliheen &amp; Associates</title>
  <link rel="icon" type="image/svg+xml" href="<?= e(url('/images/saliheen-favicon.svg')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('/portal/portal.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('/portal/auth.css')) ?>">
  <script src="<?= e(asset_url('/portal/account.js')) ?>" defer></script>
</head>
<body class="portal auth-page">
  <main class="auth">
    <aside class="auth-aside">
      <a class="auth-brand" href="<?= e(url('/')) ?>" aria-label="Saliheen &amp; Associates home"><img src="<?= e(url('/images/saliheen-brand-light.svg')) ?>" alt="Saliheen &amp; Associates"></a>
      <h1>Your legal governance workspace.</h1>
      <p>Each client account must be linked to a company before its workspace can be opened.</p>
      <p class="auth-legal">Company documents, messages and billing remain protected while access is being restored.</p>
    </aside>
    <section class="auth-main">
      <div class="auth-top"><a href="<?= e(url('/')) ?>">&larr; Public website</a></div>
      <div class="auth-card">
        <p class="eyebrow">Client access</p>
        <h2>Your company workspace needs attention</h2>
        <p class="lead">You are signed in as <strong><?= e((string) $user['email']) ?></strong>, but your account is not linked to a company workspace.</p>
        <p>Please contact <a href="mailto:info@nsaliheen.com">info@nsaliheen.com</a> and ask the firm to restore your company link; you do not need to reset your password or register again.</p>
        <div class="auth-row"><a href="<?= e(url('/client/dashboard')) ?>">Try again after the company link is restored &rarr;</a></div>
        <form class="auth-form" method="post" action="<?= e(url('/api/auth/logout.php')) ?>" data-api="<?= e(url('/api/auth/logout.php')) ?>" data-csrf="<?= e(csrf_token()) ?>">
          <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">
          <button class="btn solid auth-submit" type="submit">Sign out</button>
          <p class="form-status" tabindex="-1" role="status"></p>
        </form>
      </div>
    </section>
  </main>
</body>
</html>
