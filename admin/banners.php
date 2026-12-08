      <section class="admin-section" <?= $section !== 'banners' ? 'hidden' : '' ?>>
      <div class="dashboard-title"><div><span class="eyebrow">Website content</span><h1>Homepage banners</h1><p>Manage the slides visitors see on your homepage.</p></div></div>
      <section class="enquiries-panel banner-admin" aria-labelledby="banner-admin-title">
        <h2 id="banner-admin-title">Homepage banners</h2>
        <p>Upload JPG, PNG or WebP images up to 8 MB. Wide images work best.</p>
        <?php if ($errorMessage !== ''): ?><div class="alert alert-error" role="alert"><?= adminEscape($errorMessage) ?></div><?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="banner-upload-form">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
          <input type="hidden" name="section" value="banners">
          <input type="hidden" name="action" value="banner_upload">
          <label>Banner image <input type="file" name="banner_image" accept="image/jpeg,image/png,image/webp" required></label>
          <label>Image description (optional) <input type="text" name="banner_alt" maxlength="180" placeholder="Students in the computer lab"></label>
          <button class="button button-primary" type="submit">Upload banner</button>
        </form>
        <div class="banner-admin-list">
          <?php
          $bannerManifest = dirname(__DIR__) . '/assets/images/banners/slides.json';
          $bannerSlides = is_file($bannerManifest) ? json_decode((string) file_get_contents($bannerManifest), true) : [];
          foreach (is_array($bannerSlides) ? $bannerSlides : [] as $banner):
            if (!is_array($banner) || !preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) ($banner['file'] ?? ''))) continue;
          ?>
            <div class="banner-admin-item">
              <img src="../assets/images/banners/<?= adminEscape($banner['file']) ?>" alt="">
              <span><?= adminEscape($banner['alt'] ?? 'Homepage banner') ?></span>
              <form method="post">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                <input type="hidden" name="section" value="banners">
                <input type="hidden" name="action" value="banner_delete">
                <input type="hidden" name="banner_file" value="<?= adminEscape($banner['file']) ?>">
                <button class="button button-quiet" type="submit">Delete</button>
              </form>
            </div>
          <?php endforeach; ?>
        </div>
      </section>
      </section>

