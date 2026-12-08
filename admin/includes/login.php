      <section class="login-panel">
        <span class="eyebrow">Secure area</span>
        <h1>Admin sign in</h1>
        <p>Sign in to review and manage student enquiries.</p>
        <?php if ($errorMessage !== ''): ?>
          <div class="alert alert-error" role="alert"><?= adminEscape($errorMessage) ?></div>
        <?php endif; ?>
        <form method="post" class="login-form">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <input type="hidden" name="action" value="login">
          <label for="admin-username">Username or email</label>
          <input id="admin-username" name="username" type="text" autocomplete="username" required autofocus>
          <label for="admin-password">Password</label>
          <div class="password-field">
            <input id="admin-password" name="password" type="password" autocomplete="current-password" required>
            <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false" aria-controls="admin-password">
              <svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">
                <path d="M2.5 12s3.5-6 9.5-6 9.5 6 9.5 6-3.5 6-9.5 6-9.5-6-9.5-6Z"></path>
                <circle cx="12" cy="12" r="2.5"></circle>
                <path class="eye-slash" d="m3 3 18 18"></path>
              </svg>
            </button>
          </div>
          <button class="button button-primary" type="submit">Sign in</button>
        </form>
      </section>
