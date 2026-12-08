      <section class="admin-section" <?= $section !== 'dashboard' ? 'hidden' : '' ?>>
      <div class="dashboard-title">
        <div>
          <span class="eyebrow">Admissions overview</span>
          <h1>Dashboard</h1>
          <p>Here’s how your BCA Classes workspace is doing.</p>
        </div>
        <a class="button button-primary" href="?section=enquiries&amp;<?= adminEscape($filterQuery) ?>&amp;export=csv">Export enquiries</a>
      </div>

      <?php if ($databaseError !== ''): ?>
        <div class="alert alert-warning" role="alert"><?= adminEscape($databaseError) ?></div>
      <?php endif; ?>
      <section class="stats-grid" aria-label="Enquiry summary">
        <article class="stat-card"><span>Total enquiries</span><strong><?= number_format((int) $stats['total']) ?></strong><small>All time</small></article>
        <article class="stat-card"><span>Received this month</span><strong><?= number_format((int) $stats['month_count']) ?></strong><small>New admission requests</small></article>
        <article class="stat-card"><span>Semesters represented</span><strong><?= number_format((int) $stats['semesters']) ?></strong><small>Across student enquiries</small></article>
      </section>
      <section class="quick-links" aria-label="Quick management links">
        <a class="quick-link-card" href="?section=banners"><span class="quick-link-icon">▧</span><span><strong>Homepage banners</strong><small>Upload or remove homepage slides</small></span><b aria-hidden="true">→</b></a>
        <a class="quick-link-card" href="?section=enquiries"><span class="quick-link-icon">✉</span><span><strong>Student enquiries</strong><small>Search, filter and contact students</small></span><b aria-hidden="true">→</b></a>
        <a class="quick-link-card" href="?section=blog"><span class="quick-link-icon">▤</span><span><strong>Blog management</strong><small>Create and manage blog drafts</small></span><b aria-hidden="true">→</b></a>
      </section>
      </section>

