<?php
declare(strict_types=1);

require_once __DIR__ . '/config/error-logging.php';

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');

function blogEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function blogFormatBody(string $body): string
{
    if (preg_match('/<(?:p|h1|h2|h3|blockquote|ul|ol|li|strong|b|em|i|u|s|span|div|img|figure|iframe|table|details|hr)\b/i', $body) === 1) {
        return $body;
    }
    $lines = preg_split('/\R/', $body) ?: [];
    $html = [];
    $inList = false;
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if (preg_match('/^-\s+(.+)$/', $trimmed, $match) === 1) {
            if (!$inList) { $html[] = '<ul>'; $inList = true; }
            $html[] = '<li>' . blogInlineFormat($match[1]) . '</li>';
            continue;
        }
        if ($inList) { $html[] = '</ul>'; $inList = false; }
        if ($trimmed === '') continue;
        if (preg_match('/^##\s+(.+)$/', $trimmed, $match) === 1) {
            $html[] = '<h3>' . blogInlineFormat($match[1]) . '</h3>';
        } else {
            $html[] = '<p>' . blogInlineFormat($trimmed) . '</p>';
        }
    }
    if ($inList) $html[] = '</ul>';
    return implode("\n", $html);
}

function blogInlineFormat(string $text): string
{
    $safe = blogEscape($text);
    $safe = preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', $safe) ?? $safe;
    $safe = preg_replace('/\*(.+?)\*/', '<em>$1</em>', $safe) ?? $safe;
    return preg_replace('/`(.+?)`/', '<code>$1</code>', $safe) ?? $safe;
}

$posts = [];
$selectedPost = null;
$blogFile = __DIR__ . '/storage/blog-posts.json';
if (is_file($blogFile)) {
    $savedPosts = json_decode((string) file_get_contents($blogFile), true);
    if (is_array($savedPosts)) {
        $posts = array_values(array_filter($savedPosts, static fn($post): bool =>
            is_array($post)
            && ($post['status'] ?? '') === 'published'
            && preg_match('/^[a-f0-9]{24}$/', (string) ($post['id'] ?? '')) === 1
            && trim((string) ($post['title'] ?? '')) !== ''
        ));
        usort($posts, static fn($left, $right): int => strcmp((string) ($right['updated_at'] ?? ''), (string) ($left['updated_at'] ?? '')));
    }
}
$requestedSlug = isset($_GET['post']) && is_string($_GET['post']) ? $_GET['post'] : '';
if ($requestedSlug !== '') {
    foreach ($posts as $post) {
        if (($post['slug'] ?? '') === $requestedSlug) { $selectedPost = $post; break; }
    }
    $posts = $selectedPost === null ? [] : [$selectedPost];
}
$pageTitle = $selectedPost !== null ? (string) ($selectedPost['seo_title'] ?? $selectedPost['title']) : 'Study Resources & Updates';
$pageDescription = $selectedPost !== null ? (string) ($selectedPost['seo_description'] ?? $selectedPost['excerpt'] ?? '') : 'Study tips, BCA course guidance and updates from BCA Classes in Ranchi.';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="<?= blogEscape($pageDescription) ?>">
  <?php if ($selectedPost !== null): ?><meta property="og:title" content="<?= blogEscape($pageTitle) ?>"><meta property="og:description" content="<?= blogEscape($pageDescription) ?>"><?php endif; ?>
  <title><?= blogEscape($pageTitle) ?> | BCA Classes in Ranchi</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body class="public-blog-page">
  <header class="public-blog-header">
    <a href="index.html" class="public-blog-brand"><span aria-hidden="true">B</span><strong>BCA Classes in Ranchi</strong></a>
    <a href="index.html" class="public-blog-home">Back to home <span aria-hidden="true">→</span></a>
  </header>
  <section class="page-intro" aria-labelledby="page-intro-title">
    <div class="container page-intro-inner">
      <div>
        <span class="page-intro-kicker"><?= $selectedPost !== null ? blogEscape($selectedPost['category'] ?? 'Study resource') : 'Study resources' ?></span>
        <h1 id="page-intro-title"><?= $selectedPost !== null ? blogEscape($selectedPost['title']) : 'Insights for your BCA journey' ?></h1>
      </div>
      <?php if ($selectedPost === null || !empty($selectedPost['excerpt'])): ?><p class="page-intro-copy"><?= $selectedPost !== null ? blogEscape($selectedPost['excerpt']) : 'Practical guidance, study tips, and updates for BCA students.' ?></p><?php endif; ?>
    </div>
  </section>
  <main class="public-blog-main">
    <?php if ($posts === []): ?>
      <div class="public-blog-empty"><h2>New resources are on the way</h2><p>Check back soon for study tips and updates from our team.</p></div>
    <?php else: ?>
      <div class="public-blog-grid">
        <?php foreach ($posts as $post): ?>
          <article class="public-blog-card" id="<?= blogEscape($post['slug'] ?? '') ?>">
            <?php if (!empty($post['thumbnail']) && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', (string) $post['thumbnail']) === 1): ?><img class="public-blog-thumbnail" src="assets/images/blog/<?= blogEscape($post['thumbnail']) ?>" alt="<?= blogEscape($post['thumbnail_alt'] ?? '') ?>" loading="lazy"><?php endif; ?>
            <div class="public-blog-meta"><span><?= blogEscape($post['category'] ?? 'Study resource') ?><?php if (!empty($post['author'])): ?> · <?= !empty($post['author_link']) ? '<a href="' . blogEscape($post['author_link']) . '" rel="noopener noreferrer">' . blogEscape($post['author']) . '</a>' : blogEscape($post['author']) ?><?php endif; ?></span><time datetime="<?= blogEscape($post['updated_at'] ?? '') ?>"><?= blogEscape(date('d M Y', strtotime((string) ($post['updated_at'] ?? 'now')))) ?></time></div>
            <?php if ($selectedPost === null): ?><h2><a href="blog.php?post=<?= rawurlencode((string) ($post['slug'] ?? '')) ?>"><?= blogEscape($post['title']) ?></a></h2><?php endif; ?>
            <?php if (!empty($post['excerpt']) && $selectedPost === null): ?><p class="public-blog-excerpt"><?= blogEscape($post['excerpt']) ?></p><?php endif; ?>
            <?php if ($selectedPost !== null): ?><div class="public-blog-body"><?= blogFormatBody((string) ($post['body'] ?? '')) ?></div><?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </main>
  <footer class="public-blog-footer"><a href="index.html">BCA Classes in Ranchi</a><span>Focused coaching and guidance for BCA students.</span></footer>
</body>
</html>
