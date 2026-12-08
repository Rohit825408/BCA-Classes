      <section class="admin-section" <?= $section !== 'enquiries' ? 'hidden' : '' ?>>
      <div class="dashboard-title"><div><span class="eyebrow">Admissions</span><h1>Student enquiries</h1><p>Review and follow up with students.</p></div><a class="button button-primary" href="?section=enquiries&amp;<?= adminEscape($filterQuery) ?>&amp;export=csv">Export CSV</a></div>
      <?php if ($databaseError !== ''): ?>
        <div class="alert alert-error" role="alert"><?= adminEscape($databaseError) ?></div>
      <?php else: ?>
        <section class="stats-grid" aria-label="Enquiry summary">
          <article class="stat-card"><span>Total enquiries</span><strong><?= number_format((int) $stats['total']) ?></strong></article>
          <article class="stat-card"><span>Received this month</span><strong><?= number_format((int) $stats['month_count']) ?></strong></article>
          <article class="stat-card"><span>Semesters represented</span><strong><?= number_format((int) $stats['semesters']) ?></strong></article>
        </section>

        <section class="enquiries-panel">
          <form method="get" class="filter-form">
            <input type="hidden" name="section" value="enquiries">
            <label class="search-field" for="enquiry-search">
              <span class="sr-only">Search name, phone, email or college</span>
              <input id="enquiry-search" name="search" type="search" value="<?= adminEscape($search) ?>"
                placeholder="Search name, phone, email or college">
            </label>
            <label class="filter-field">
              <span class="sr-only">Filter by semester</span>
              <select name="semester">
                <option value="">All semesters</option>
                <?php foreach ($semesterOptions as $option): ?>
                  <option value="<?= adminEscape($option) ?>" <?= $semester === $option ? 'selected' : '' ?>><?= adminEscape($option) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label class="filter-field">
              <span class="sr-only">Filter by course</span>
              <select name="course">
                <option value="">All courses</option>
                <?php foreach ($courseOptions as $option): ?>
                  <option value="<?= adminEscape($option) ?>" <?= $course === $option ? 'selected' : '' ?>><?= adminEscape($option) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <button class="button button-primary" type="submit">Filter</button>
            <a class="button button-quiet" href="?section=enquiries">Clear</a>
          </form>

          <div class="results-line">
            <strong><?= number_format($totalRows) ?> <?= $totalRows === 1 ? 'enquiry' : 'enquiries' ?></strong>
            <span>Newest first</span>
          </div>

          <?php if ($rows === []): ?>
            <div class="empty-state">
              <h2>No enquiries found</h2>
              <p>Try changing your filters, or check back when a student submits the form.</p>
            </div>
          <?php else: ?>
            <div class="table-wrap">
              <table>
                <thead>
                  <tr>
                    <th scope="col">Student</th>
                    <th scope="col">Course &amp; semester</th>
                    <th scope="col">College</th>
                    <th scope="col">Message</th>
                    <th scope="col">Received</th>
                    <th scope="col">Contact</th>
                  </tr>
                </thead>
                <tbody>
                  <?php foreach ($rows as $row): ?>
                    <?php
                    $phoneDigits = preg_replace('/\D+/', '', (string) $row['whatsapp_number']);
                    $whatsappText = rawurlencode('Hello ' . (string) $row['student_name'] . ', thank you for enquiring about BCA classes in Ranchi.');
                    ?>
                    <tr>
                      <td>
                        <strong><?= adminEscape($row['student_name']) ?></strong>
                        <?php if (!empty($row['email'])): ?><a class="student-email" href="mailto:<?= adminEscape($row['email']) ?>"><?= adminEscape($row['email']) ?></a><?php endif; ?>
                        <a class="student-phone" href="tel:<?= adminEscape($phoneDigits) ?>"><?= adminEscape($row['whatsapp_number']) ?></a>
                      </td>
                      <td>
                        <strong><?= adminEscape($row['interested_course']) ?></strong>
                        <span class="table-subtext"><?= adminEscape($row['current_semester']) ?></span>
                      </td>
                      <td><?= adminEscape($row['college_name']) ?></td>
                      <td>
                        <?php if (!empty($row['message'])): ?>
                          <details class="message-details">
                            <summary>Read message</summary>
                            <p><?= nl2br(adminEscape($row['message'])) ?></p>
                          </details>
                        <?php else: ?>
                          <span class="table-subtext">No message</span>
                        <?php endif; ?>
                      </td>
                      <td><?= adminEscape(date('d M Y, h:i A', strtotime((string) $row['created_at']))) ?></td>
                      <td><a class="contact-link" href="https://wa.me/<?= adminEscape($phoneDigits) ?>?text=<?= adminEscape($whatsappText) ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>

            <nav class="pagination" aria-label="Enquiry pages">
              <span>Page <?= number_format($page) ?> of <?= number_format($totalPages) ?></span>
              <div>
                <?php if ($page > 1): ?>
              <a class="button button-quiet" href="?section=enquiries&amp;<?= adminEscape($filterQuery) ?>&amp;page=<?= $page - 1 ?>">Previous</a>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                  <a class="button button-quiet" href="?section=enquiries&amp;<?= adminEscape($filterQuery) ?>&amp;page=<?= $page + 1 ?>">Next</a>
                <?php endif; ?>
              </div>
            </nav>
          <?php endif; ?>
        </section>
      <?php endif; ?>
      </section>

