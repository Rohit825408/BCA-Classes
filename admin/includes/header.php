  <header class="admin-header">
    <?php if (!$isAuthenticated): ?>
      <a class="admin-brand" href="index.php">
        <span class="admin-brand-mark" aria-hidden="true">B</span>
        <span><strong>BCA Classes</strong><small>Admin dashboard</small></span>
      </a>
    <?php else: ?>
      <div class="admin-header-leading">
        <button class="admin-sidebar-toggle" type="button" aria-label="Hide sidebar" aria-expanded="true" aria-controls="admin-sidebar">
          <span></span><span></span><span></span>
        </button>
        <span class="topbar-context"><span class="eyebrow">Admin workspace</span><strong><?= adminEscape(ucfirst($section)) ?></strong></span>
      </div>
    <?php endif; ?>
    <div class="admin-header-actions">
      <a class="text-link" href="../index.html">View website</a>
      <?php if ($isAuthenticated): ?>
        <span class="signed-in-user"><?= adminEscape($_SESSION['bca_admin_name'] ?? 'Admin') ?></span>
        <form method="post" class="logout-form">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <input type="hidden" name="action" value="logout">
          <button class="button button-quiet" type="submit">Sign out</button>
        </form>
      <?php endif; ?>
    </div>
  </header>
