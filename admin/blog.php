      <section class="admin-section" <?= $section !== 'blog' ? 'hidden' : '' ?>>
        <div class="blog-page-header">
          <div><div class="blog-breadcrumb"><span aria-hidden="true">▤</span> Blogs &amp; AI <span aria-hidden="true">›</span> <?= $blogDraft['id'] !== '' ? 'Edit Blog Post' : 'New Blog Post' ?></div><h1><?= $blogDraft['id'] !== '' ? 'Edit Blog Article' : 'Create Blog Article' ?></h1></div>
          <div class="blog-header-actions"><a class="button button-quiet" href="#post-list">← Back to List</a><button class="button button-danger-filled" type="submit" form="blog-post-form">▣ Save Post</button></div>
        </div>
        <?php if ($errorMessage !== ''): ?><div class="alert alert-error" role="alert"><?= adminEscape($errorMessage) ?></div><?php endif; ?>
        <div class="blog-score-grid">
          <article class="blog-score-card score-health"><span>SEO HEALTH SCORE</span><strong><b id="seo-score">0</b><small>/100</small></strong><em id="seo-summary">Needs Optimization</em></article>
          <article class="blog-score-card score-status"><span>PUBLICATION STATUS</span><strong id="status-summary">Draft</strong><em id="category-summary">📁 <?= adminEscape($blogDraft['category'] ?? 'General') ?></em></article>
          <article class="blog-score-card score-volume"><span>CONTENT VOLUME</span><strong><b id="word-count">0</b><small> words</small></strong><em><span id="char-count">0</span> chars • <span id="reading-time">1</span> min read</em></article>
          <article class="blog-score-card score-thumbnail"><span>FEATURED THUMBNAIL</span><strong id="thumbnail-summary"><?= !empty($blogDraft['thumbnail']) ? 'Cover added' : 'No Cover' ?></strong><em>1200 × 630px recommended</em></article>
        </div>
        <nav class="blog-block-nav" aria-label="Article editor sections"><strong>All Page Blocks:</strong><a href="#blog-essentials">✎ Essentials</a><a href="#blog-document">▤ Document Editor</a><a href="#blog-publishing">➤ Publishing</a><a href="#blog-thumbnail">▧ Thumbnail</a><a href="#blog-seo">◉ SEO Audit</a><a href="#blog-serp">G Google SERP</a></nav>

        <form method="post" enctype="multipart/form-data" id="blog-post-form" class="blog-authoring-layout">
          <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="section" value="blog"><input type="hidden" name="action" value="blog_save"><input type="hidden" name="post_id" value="<?= adminEscape($blogDraft['id'] ?? '') ?>">
          <div class="blog-authoring-main">
            <section class="blog-editor-card" id="blog-essentials" aria-labelledby="blog-essentials-title">
              <div class="blog-card-heading"><h2 id="blog-essentials-title"><span aria-hidden="true">✎</span> Article Essentials</h2><span class="character-badge"><b id="essential-char-count">0</b> characters</span></div>
              <div class="blog-card-body">
                <label class="blog-field"><span><b>Blog Title <i>*</i></b><small>Catchy headlines increase readership</small></span><input id="blog-title-input" name="post_title" type="text" maxlength="160" value="<?= adminEscape($blogDraft['title'] ?? '') ?>" placeholder="Enter an engaging, descriptive blog title" required></label>
                <label class="blog-field"><span><b>Slug (URL)</b><small class="slug-actions"><span class="field-hint">Edit independently; leave blank to generate from title</span><button class="copy-slug" type="button" id="copy-slug">▣ Copy Slug</button></small></span><input id="blog-slug-input" name="post_slug" type="text" maxlength="180" value="<?= adminEscape($blogDraft['slug'] ?? '') ?>" placeholder="custom-url-slug"></label>
                <label class="blog-field"><span><b>Excerpt (Short summary) <small class="field-hint">Optional</small></b><small><span id="excerpt-count">0</span> / 300 characters</small></span><textarea id="blog-excerpt-input" name="post_excerpt" rows="3" maxlength="160" placeholder="A concise overview for cards and search listings (optional)"><?= adminEscape($blogDraft['excerpt'] ?? '') ?></textarea></label>
              </div>
            </section>

            <section class="blog-editor-card" id="blog-document" aria-labelledby="blog-document-title">
              <div class="blog-card-heading"><h2 id="blog-document-title"><span aria-hidden="true">▤</span> Document Editor</h2><span class="character-badge"><b id="body-char-count">0</b> characters</span></div>
              <div class="blog-card-body">
                <div class="word-editor-chrome">
                  <div class="word-global-actions"><div class="word-topbar"><div class="word-topbar-brand"><strong>▣ <span id="word-title-display"><?= !empty($blogDraft['title']) ? adminEscape($blogDraft['title']) : 'Untitled Document' ?></span></strong><span>MS Word Clean Mode</span></div><div class="word-topbar-actions"><button type="button" class="word-top-action" data-word-command="clean">✦ Fix / Clean</button><button type="button" class="word-top-action" data-word-command="paste">▣ Paste Plain</button><button type="button" class="word-top-action" data-word-command="wide">↔ Wide View</button><button type="button" class="word-top-action" data-word-command="focus" id="word-focus-toggle" aria-pressed="false">✣ Focus Mode</button><button class="word-save" form="blog-post-form" type="submit">▣ Save</button></div></div></div>
                <div class="word-ribbon" aria-label="Document editor">
                  <div class="word-tabs" role="tablist" aria-label="Editor tabs"><button type="button" class="is-active" role="tab" aria-selected="true" data-word-tab="home">⌂ Home</button><button type="button" role="tab" aria-selected="false" data-word-tab="insert">✚ Insert</button><button type="button" role="tab" aria-selected="false" data-word-tab="layout">◫ Layout &amp; Spacing</button><button type="button" role="tab" aria-selected="false" data-word-tab="tools">⚒ Tools &amp; View</button><button type="button" role="tab" aria-selected="false" data-word-tab="styles">Text &amp; Styles</button><button type="button" role="tab" aria-selected="false" data-word-tab="structure">Structure</button></div>
                  <div class="word-home-toolbar" role="toolbar" aria-label="Home formatting">
                    <div class="word-tool-group word-font"><select data-word-select="font" aria-label="Font family"><option value="Arial">Arial</option><option value="Georgia">Georgia</option><option value="Verdana">Verdana</option><option value="Tahoma">Tahoma</option><option value="Times New Roman">Times New Roman</option></select><select data-word-select="size" aria-label="Font size"><option value="3">12 px</option><option value="4" selected>16 px</option><option value="5">18 px</option><option value="6">24 px</option><option value="7">32 px</option></select><button type="button" data-word-command="bold" aria-label="Bold"><b>B</b></button><button type="button" data-word-command="italic" aria-label="Italic"><i>I</i></button><button type="button" data-word-command="underline" aria-label="Underline"><u>U</u></button><button type="button" data-word-command="strikeThrough" aria-label="Strikethrough"><s>S</s></button><label>FONT</label></div>
                    <div class="word-tool-group word-paragraph"><button type="button" data-word-command="insertUnorderedList" aria-label="Bulleted list">☷</button><button type="button" data-word-command="insertOrderedList" aria-label="Numbered list">1·</button><button type="button" data-word-command="justifyLeft" aria-label="Align left">≡</button><button type="button" data-word-command="justifyCenter" aria-label="Align center">☰</button><button type="button" data-word-command="justifyRight" aria-label="Align right">≡</button><button type="button" data-word-command="justifyFull" aria-label="Justify">☷</button><select data-word-select="spacing" aria-label="Line spacing"><option value="1.2">1.2 spacing</option><option value="1.5">1.5 spacing</option><option value="1.85" selected>1.85 spacing</option></select><label>PARAGRAPH</label></div>
                  </div>
                  <div class="word-insert-toolbar" role="toolbar" aria-label="Insert elements" hidden>
                    <div class="word-insert-group"><button type="button" data-insert="table"><strong>▦</strong>Table</button><label>TABLES</label></div>
                    <div class="word-insert-group"><button type="button" data-insert="image"><strong>▧</strong>Picture / Upload</button><button type="button" data-insert="video"><strong class="video-icon">▶</strong>Video Embed</button><label>MEDIA</label></div>
                    <div class="word-insert-group"><button type="button" data-insert="link"><strong>↗</strong>Hyperlink</button><label>LINKS</label></div>
                    <div class="word-insert-group word-insert-elements"><button type="button" data-insert="divider"><strong>―</strong>Divider Line</button><button type="button" data-insert="callout"><strong>ⓘ</strong>Callout Box</button><button type="button" data-insert="quote"><strong>❝</strong>Blockquote</button><button type="button" data-insert="faq"><strong>?</strong>FAQ Accordion</button><label>CONTENT ELEMENTS</label></div>
                    <input id="inline-image-upload" type="file" accept="image/jpeg,image/png,image/webp" hidden>
                  </div>
                  <div class="word-layout-toolbar" role="toolbar" aria-label="Layout and spacing" hidden>
                    <div class="layout-tool-group layout-theme"><select data-layout-select="theme" aria-label="Document theme"><option value="office">Office — Calibri Light / Calibri</option><option value="classic">Classic — Georgia / Times New Roman</option><option value="modern">Modern — Arial</option><option value="accessible">Accessible — Arial 18px</option></select><label>THEME (DOCUMENT)</label></div>
                    <div class="layout-tool-group layout-spacing"><div><select data-layout-select="line" aria-label="Line height"><option value="1.2">1.2 Compact</option><option value="1.5">1.5 Comfortable</option><option value="1.85" selected>1.85 Standard</option><option value="2">2.0 Double</option></select><select data-layout-select="gap" aria-label="Paragraph gap"><option value="0">No gap</option><option value=".75rem">0.75rem gap</option><option value="1rem" selected>1rem gap</option><option value="1.5rem">1.5rem gap</option></select><select data-layout-select="letter" aria-label="Letter spacing"><option value="0">Normal</option><option value=".2px">0.2 px</option><option value=".5px">0.5 px</option><option value="1px">1 px</option></select></div><label>SPACING &amp; MARGINS</label></div>
                  </div>
                  <div class="word-more-toolbar" role="toolbar" aria-label="Tools and view" hidden>
                    <div class="word-tool-group word-clipboard"><button type="button" data-word-command="clean">✦<small>Fix / Clean</small></button><button type="button" data-word-command="paste">▣<small>Paste Plain</small></button><button type="button" data-word-command="paint">🖌<small>Format Painter</small></button><button type="button" data-word-command="clear">◈<small>Clear Styles</small></button><label>CLIPBOARD</label></div>
                    <div class="word-tool-group word-editing"><button type="button" data-word-command="undo">↶ Undo</button><button type="button" data-word-command="redo">↷ Redo</button><button type="button" data-word-command="selectAll">▣ Select All</button><label>EDITING</label></div>
                  </div>
                  <div class="word-formatting-toolbar" role="toolbar" aria-label="Text effects and styles" hidden>
                    <div class="word-tool-group word-extra-format"><button type="button" data-word-command="subscript" aria-label="Subscript">X₂</button><button type="button" data-word-command="superscript" aria-label="Superscript">X²</button><label class="word-color-control" title="Text color">A <input type="color" data-word-color="foreColor" value="#26364d" aria-label="Text color"></label><label class="word-color-control word-highlight-control" title="Text highlight">▰ <input type="color" data-word-color="hiliteColor" value="#fff266" aria-label="Text highlight"></label><label>TEXT EFFECTS</label></div>
                    <div class="word-tool-group word-styles"><select data-word-select="style" aria-label="Paragraph style"><option value="p">Normal (Body Text)</option><option value="h1">Title (H1)</option><option value="h2">Heading 1 (H2)</option><option value="h3">Heading 2 (H3)</option><option value="blockquote">Quote</option></select><div><button type="button" data-word-style="p">Normal</button><button type="button" data-word-style="h1">Title</button><button type="button" data-word-style="h2">H1</button><button type="button" data-word-style="h3">H2</button><button type="button" data-word-style="blockquote">Quote</button></div><label>STYLES</label></div>
                  </div>
                  <div class="word-structure-toolbar" role="toolbar" aria-label="Spacing actions and structure tools" hidden>
                    <div class="layout-tool-group layout-spacing-actions"><button type="button" data-layout-action="line-all">All LH</button><button type="button" data-layout-action="gap-all">All Gap</button><label>APPLY TO ALL</label></div>
                    <div class="layout-tool-group layout-fixers"><button type="button" data-layout-action="standardize"><strong>☷</strong>Standardize</button><button type="button" data-layout-action="tables"><strong>▦</strong>Fix Tables</button><button type="button" data-layout-action="gaps"><strong>⤓</strong>Remove Gaps</button><label>STRUCTURE FIXERS</label></div>
                  </div>
                </div>
                </div>
                <label class="sr-only" for="blog-body-editor">Article body</label><div class="word-ruler" aria-hidden="true"></div><div id="blog-body-editor" class="word-document" contenteditable="true" role="textbox" aria-label="Article body" aria-multiline="true" spellcheck="true" autocapitalize="sentences" data-placeholder="Type your blog article here or paste content from MS Word or external sites…"></div><textarea id="blog-body-input" name="post_body" class="word-body-value" maxlength="120000" aria-hidden="true" tabindex="-1"><?= adminEscape($blogDraft['body'] ?? '') ?></textarea>
              </div>
            </section>

            <section class="blog-editor-card" id="blog-seo" aria-labelledby="blog-seo-title">
              <div class="blog-card-heading"><h2 id="blog-seo-title"><span aria-hidden="true">◉</span> SEO Audit</h2><span class="character-badge" id="seo-audit-label">Add article details to improve score</span></div>
              <div class="blog-card-body seo-audit-body">
                <div class="seo-field-grid">
                  <label class="blog-field"><span><b>SEO title</b><small id="seo-title-count">0 / 70</small></span><input id="seo-title-input" name="post_seo_title" type="text" maxlength="70" value="<?= adminEscape($blogDraft['seo_title'] ?? '') ?>" placeholder="Defaults to the blog title"></label>
                  <label class="blog-field"><span><b>Focus keyword</b><small>Use your main search phrase</small></span><input id="focus-keyword-input" name="post_focus_keyword" type="text" maxlength="80" value="<?= adminEscape($blogDraft['focus_keyword'] ?? '') ?>" placeholder="e.g. BCA semester exam tips"></label>
                </div>
                <label class="blog-field"><span><b>SEO description</b><small id="seo-description-count">0 / 160</small></span><textarea id="seo-description-input" name="post_seo_description" rows="3" maxlength="160" placeholder="Defaults to your excerpt"><?= adminEscape($blogDraft['seo_description'] ?? '') ?></textarea></label>
                <ul class="seo-checklist" id="seo-checklist"><li data-check="title">Add a descriptive title</li><li data-check="keyword">Use a focus keyword</li><li data-check="body">Write at least 300 words</li><li data-check="thumbnail">Add an image and alt text</li></ul>
              </div>
            </section>

            <section class="blog-editor-card" id="blog-serp" aria-labelledby="blog-serp-title">
              <div class="blog-card-heading"><h2 id="blog-serp-title"><span aria-hidden="true">G</span> Google search preview</h2><span class="character-badge">Approximate preview</span></div>
              <div class="blog-card-body"><div class="serp-preview"><span class="serp-site">BCA Classes in Ranchi</span><span class="serp-url" id="serp-url">example.com/blog/your-article</span><strong id="serp-title">Your article title will appear here</strong><p id="serp-description">Add an excerpt to preview your article description in search results.</p></div></div>
            </section>
          </div>

          <aside class="blog-authoring-side">
            <section class="blog-editor-card side-editor-card" id="blog-publishing" aria-labelledby="blog-publishing-title">
              <div class="blog-card-heading"><h2 id="blog-publishing-title"><span aria-hidden="true">➤</span> Publishing &amp; Visibility</h2><span class="live-indicator"></span></div>
              <div class="blog-card-body">
                <label class="side-field"><span>◉ Article Status</span><select id="blog-status-input" name="post_status"><option value="draft" <?= ($blogDraft['status'] ?? 'draft') === 'draft' ? 'selected' : '' ?>>Draft (Private / Unlisted)</option><option value="published" <?= ($blogDraft['status'] ?? '') === 'published' ? 'selected' : '' ?>>Published</option></select></label>
                <label class="side-field"><span>⚑ Category</span><input id="category-input" name="post_category" type="text" list="blog-categories" maxlength="50" value="<?= adminEscape($blogDraft['category'] ?? 'General') ?>" required><datalist id="blog-categories"><option>Tips</option><option>Engineering</option><option>Academics</option><option>Campus</option><option>General</option></datalist></label>
                <div class="category-chips" aria-label="Suggested categories"><button type="button" data-category="Tips">Tips</button><button type="button" data-category="Engineering">Engineering</button><button type="button" data-category="Academics">Academics</button><button type="button" data-category="Campus">Campus</button></div>
                <label class="side-field"><span>♙ Author Name</span><input name="post_author" type="text" maxlength="100" value="<?= adminEscape($blogDraft['author'] ?? 'Admin') ?>" required></label>
                <label class="side-field"><span>in Author LinkedIn Profile</span><input name="post_author_link" type="url" value="<?= adminEscape($blogDraft['author_link'] ?? '') ?>" placeholder="https://www.linkedin.com/in/…"></label>
              </div>
            </section>

            <section class="blog-editor-card side-editor-card" id="blog-thumbnail" aria-labelledby="blog-thumbnail-title">
              <div class="blog-card-heading"><h2 id="blog-thumbnail-title"><span aria-hidden="true">▧</span> Featured Thumbnail</h2></div>
              <div class="blog-card-body">
                <label class="thumbnail-drop" for="blog-thumbnail-input"><img id="thumbnail-preview" src="<?= !empty($blogDraft['thumbnail']) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $blogDraft['thumbnail']) === 1 ? '../assets/images/blog/' . adminEscape($blogDraft['thumbnail']) : '' ?>" alt="" <?= empty($blogDraft['thumbnail']) ? 'hidden' : '' ?>><span id="thumbnail-placeholder" <?= !empty($blogDraft['thumbnail']) ? 'hidden' : '' ?>>▧<strong>Click to upload image</strong><small>JPG, PNG or WebP · max 8 MB</small></span><input id="blog-thumbnail-input" name="post_thumbnail" type="file" accept="image/jpeg,image/png,image/webp"></label>
                <label class="side-field"><span>Image alt text</span><input name="post_thumbnail_alt" type="text" maxlength="180" value="<?= adminEscape($blogDraft['thumbnail_alt'] ?? '') ?>" placeholder="Describe the image"></label>
                <?php if (!empty($blogDraft['thumbnail'])): ?><label class="remove-thumbnail"><input type="checkbox" name="post_remove_thumbnail" value="1"> Remove current thumbnail</label><?php endif; ?>
                <p class="thumbnail-hint">1200 × 630 px works best for social sharing and search previews.</p>
              </div>
            </section>
          </aside>
        </form>

        <section class="enquiries-panel blog-posts blog-posts-full" id="post-list" aria-labelledby="blog-posts-title">
          <div class="panel-heading"><div><span class="eyebrow">Your content</span><h2 id="blog-posts-title">Blog posts <span class="post-count"><?= count($blogPosts) ?></span></h2></div><a class="button button-quiet" href="../blog.php" target="_blank" rel="noopener">View published blog ↗</a></div>
          <?php if ($blogPosts === []): ?><div class="empty-state"><h2>No blog posts yet</h2><p>Create your first post using the editor above.</p></div><?php else: ?>
            <div class="blog-post-list blog-post-grid">
              <?php foreach ($blogPosts as $post): ?>
                <article class="blog-post-item">
                  <?php if (!empty($post['thumbnail']) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $post['thumbnail']) === 1): ?><img class="blog-post-thumbnail" src="../assets/images/blog/<?= adminEscape($post['thumbnail']) ?>" alt=""><?php endif; ?>
                  <div class="blog-post-meta"><span class="status-pill status-<?= adminEscape($post['status'] ?? 'draft') ?>"><?= adminEscape(ucfirst((string) ($post['status'] ?? 'draft'))) ?></span><time><?= adminEscape(date('d M Y', strtotime((string) ($post['updated_at'] ?? 'now')))) ?></time></div>
                  <h3><?= adminEscape($post['title'] ?? 'Untitled post') ?></h3><p><?= adminEscape($post['category'] ?? 'General') ?> · <?= adminEscape($post['author'] ?? 'Admin') ?></p>
                  <?php if (!empty($post['excerpt'])): ?><p><?= adminEscape($post['excerpt']) ?></p><?php endif; ?>
                    <div class="blog-post-actions"><a class="button button-quiet" href="?section=blog&amp;edit_post=<?= adminEscape($post['id']) ?>">Edit</a><?php if (($post['status'] ?? '') === 'published' && !empty($post['slug'])): ?><a class="button button-quiet" href="../blog.php?post=<?= rawurlencode((string) $post['slug']) ?>" target="_blank" rel="noopener">View</a><?php endif; ?><form method="post"><input type="hidden" name="csrf_token" value="<?= $csrfToken ?>"><input type="hidden" name="section" value="blog"><input type="hidden" name="action" value="blog_delete"><input type="hidden" name="post_id" value="<?= adminEscape($post['id']) ?>"><button class="button button-quiet button-danger" type="submit">Delete</button></form></div>
                </article>
              <?php endforeach; ?>
            </div>
          <?php endif; ?>
        </section>
      </section>
