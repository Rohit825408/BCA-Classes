      <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin navigation">
        <a class="sidebar-brand" href="?section=dashboard">
          <span class="admin-brand-mark" aria-hidden="true">B</span>
          <span><strong>BCA Classes</strong><small>Management</small></span>
        </a>
        <span class="sidebar-label">Workspace</span>
        <nav class="sidebar-nav">
          <a class="<?= $section === 'dashboard' ? 'is-active' : '' ?>" href="?section=dashboard" <?= $section === 'dashboard' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">⌂</span> Dashboard</a>
          <a class="<?= $section === 'banners' ? 'is-active' : '' ?>" href="?section=banners" <?= $section === 'banners' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▧</span> Homepage banner</a>
          <a class="<?= $section === 'enquiries' ? 'is-active' : '' ?>" href="?section=enquiries" <?= $section === 'enquiries' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">✉</span> Enquiries <span class="nav-count"><?= number_format((int) $stats['total']) ?></span></a>
          <a class="<?= $section === 'blog' ? 'is-active' : '' ?>" href="?section=blog" <?= $section === 'blog' ? 'aria-current="page"' : '' ?>><span aria-hidden="true">▤</span> Blog management</a>
        </nav>
        <div class="sidebar-help"><strong>Need a quick look?</strong><span>Open the public site to review your changes.</span><a href="../index.html" target="_blank" rel="noopener">View website ↗</a></div>
      </aside>
