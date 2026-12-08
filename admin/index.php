<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/error-logging.php';

ini_set('display_errors', '0');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self'; img-src 'self' blob: data:; frame-src https://www.youtube-nocookie.com; form-action 'self'; base-uri 'self'; frame-ancestors 'none'");

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['SERVER_PORT'] ?? '') === '443');

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $isHttps,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

if (empty($_SESSION['bca_admin_csrf']) || !is_string($_SESSION['bca_admin_csrf'])) {
    $_SESSION['bca_admin_csrf'] = bin2hex(random_bytes(32));
}

function adminEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function adminRequestString(array $source, string $key): string
{
    $value = $source[$key] ?? '';
    return is_string($value) ? $value : '';
}

function adminTextLength(string $value): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($value, 'UTF-8');
    }

    $withoutContinuationBytes = preg_replace('/[\x80-\xBF]/', '', $value);
    return strlen(is_string($withoutContinuationBytes) ? $withoutContinuationBytes : $value);
}

function adminTextPrefix(string $value, int $length): string
{
    if (function_exists('mb_substr')) {
        return mb_substr($value, 0, $length, 'UTF-8');
    }
    if ($length <= 0) {
        return '';
    }
    if (preg_match('/\A.{0,' . $length . '}/us', $value, $matches) === 1) {
        return $matches[0];
    }
    return substr($value, 0, $length);
}

function adminCleanArticleHtml(string $html): string
{
    $allowed = ['p','br','h1','h2','h3','blockquote','ul','ol','li','strong','b','em','i','u','s','sub','sup','span','div','hr','img','figure','figcaption','a','iframe','table','thead','tbody','tr','th','td','details','summary'];
    $html = strip_tags($html, '<' . implode('><', $allowed) . '>');
    $html = preg_replace_callback('/<img\b([^>]*)>/i', static function (array $match): string {
        $attrs = $match[1];
        $src = '';
        $alt = '';
        if (preg_match('/\bsrc\s*=\s*(["\'])(.*?)\1/i', $attrs, $found) === 1) $src = $found[2];
        if (preg_match('/\balt\s*=\s*(["\'])(.*?)\1/i', $attrs, $found) === 1) $alt = $found[2];
        if (preg_match('/^data:image\/(jpeg|png|webp);base64,([a-zA-Z0-9+\/=]+)$/', $src, $data) === 1) {
            $bytes = base64_decode($data[2], true);
            $imageInfo = is_string($bytes) ? @getimagesizefromstring($bytes) : false;
            $mime = is_array($imageInfo) ? (string) ($imageInfo['mime'] ?? '') : '';
            $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if (is_string($bytes) && strlen($bytes) <= 5 * 1024 * 1024 && isset($extensions[$mime])) {
                $directory = __DIR__ . '/../assets/images/blog';
                if (is_dir($directory) || (mkdir($directory, 0755, true) && is_dir($directory))) {
                    $file = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
                    if (file_put_contents($directory . '/' . $file, $bytes, LOCK_EX) !== false) $src = '/assets/images/blog/' . $file;
                }
            }
        }
        if (preg_match('/^\/assets\/images\/blog\/[a-f0-9]{32}\.(?:jpg|png|webp)$/', $src) !== 1) return '';
        return '<img src="' . adminEscape($src) . '" alt="' . adminEscape($alt) . '">';
    }, $html) ?? '';
    return preg_replace_callback('/<(\/?)(p|br|h1|h2|h3|blockquote|ul|ol|li|strong|b|em|i|u|s|sub|sup|span|div|hr|figure|figcaption|a|iframe|table|thead|tbody|tr|th|td|details|summary)\b([^>]*)>/i', static function (array $match): string {
        $tag = strtolower($match[2]);
        $closing = $match[1] === '/';
        if ($closing || in_array($tag, ['br','hr'], true)) return '<' . ($closing ? '/' : '') . $tag . '>';
        if ($tag === 'a') {
            if (preg_match('/\bhref\s*=\s*(["\'])(https:\/\/[^"\']+|mailto:[^"\']+)\1/i', $match[3], $link) !== 1) return '<a>';
            return '<a href="' . adminEscape($link[2]) . '" target="_blank" rel="noopener noreferrer">';
        }
        if ($tag === 'iframe') {
            if (preg_match('~\bsrc\s*=\s*(["\'])(https://www\.youtube-nocookie\.com/embed/[A-Za-z0-9_-]{11})\1~i', $match[3], $video) !== 1) return '';
            return '<iframe src="' . adminEscape($video[2]) . '" title="Embedded video" loading="lazy" allowfullscreen></iframe>';
        }
        $style = '';
        if (preg_match('/\bstyle\s*=\s*(["\'])(.*?)\1/i', $match[3], $styleMatch) === 1) {
            $safe = [];
            foreach (explode(';', $styleMatch[2]) as $declaration) {
                $parts = explode(':', $declaration, 2);
                if (count($parts) !== 2) continue;
                $property = strtolower(trim($parts[0]));
                $value = trim($parts[1]);
                if ($property === 'text-align' && in_array($value, ['left','center','right','justify'], true)) $safe[] = $property . ':' . $value;
                if ($property === 'font-family' && preg_match('/^[a-zA-Z ,"\'-]{1,80}$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'font-size' && preg_match('/^(?:[1-9]|[1-5][0-9])(?:px|pt)$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'line-height' && preg_match('/^(?:[1-3](?:\.\d{1,2})?|[1-3]00%)$/', $value) === 1) $safe[] = $property . ':' . $value;
                if (in_array($property, ['margin-top','margin-bottom'], true) && preg_match('/^(?:0|[0-9]{1,2}(?:\.\d{1,2})?(?:px|rem))$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'letter-spacing' && preg_match('/^(?:0|[0-9](?:\.\d{1,2})?px)$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'padding' && preg_match('/^[0-9]{1,2}(?:px|rem)$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'border' && preg_match('/^1px solid #[0-9a-fA-F]{6}$/', $value) === 1) $safe[] = $property . ':' . $value;
                if ($property === 'border-collapse' && $value === 'collapse') $safe[] = $property . ':' . $value;
                if ($property === 'width' && preg_match('/^(?:100%|[1-9][0-9]?%)$/', $value) === 1) $safe[] = $property . ':' . $value;
                if (in_array($property, ['color','background-color'], true) && preg_match('/^#[0-9a-fA-F]{3,8}$/', $value) === 1) $safe[] = $property . ':' . $value;
            }
            if ($safe !== []) $style = ' style="' . adminEscape(implode(';', $safe)) . '"';
        }
        return '<' . $tag . $style . '>';
    }, $html) ?? '';
}

function adminRedirect(string $section = 'dashboard'): void
{
    header('Location: index.php?section=' . rawurlencode($section), true, 303);
    exit;
}

function csvSafeValue($value): string
{
    $value = (string) $value;
    if (preg_match('/^[\x00-\x20]*[=+\-@]/', $value) === 1) {
        return "'" . $value;
    }
    return $value;
}

$isAuthenticated = ($_SESSION['bca_admin_authenticated'] ?? false) === true;
$errorMessage = '';
$section = adminRequestString($_GET, 'section');
if (!in_array($section, ['dashboard', 'banners', 'enquiries', 'blog'], true)) $section = 'dashboard';

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $submittedToken = adminRequestString($_POST, 'csrf_token');
    $sessionToken = (string) ($_SESSION['bca_admin_csrf'] ?? '');

    if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(400);
        $errorMessage = 'This request expired. Refresh the page and try again.';
    } else {
        $action = adminRequestString($_POST, 'action');

        if ($action === 'login') {
            $now = time();
            $attempts = $_SESSION['bca_admin_login_attempts'] ?? [];
            $attempts = is_array($attempts) ? $attempts : [];
            $attempts = array_values(array_filter(
                $attempts,
                static fn($attempt): bool => is_int($attempt) && $attempt > ($now - 900)
            ));

            if (count($attempts) >= 5) {
                $errorMessage = 'Too many sign-in attempts. Please wait 15 minutes before trying again.';
            } else {
                $submittedUsername = adminRequestString($_POST, 'username');
                $submittedPassword = adminRequestString($_POST, 'password');
                if (strlen($submittedUsername) > 254 || strlen($submittedPassword) > 1024) {
                    $submittedUsername = '';
                    $submittedPassword = '';
                }
                require_once __DIR__ . '/../config/database.php';
                $loginPdo = getPdoConnection();

                if (!$loginPdo instanceof PDO) {
                    $errorMessage = 'Could not connect to the database. Check the database settings and try again.';
                } else {
                    try {
                        $adminStatement = $loginPdo->prepare(
                            'SELECT id, name, email, password, role, status
                             FROM `adminUser`
                             WHERE name = :login_name OR email = :login_email
                             LIMIT 1'
                        );
                        $adminStatement->execute([
                            ':login_name' => $submittedUsername,
                            ':login_email' => $submittedUsername,
                        ]);
                        $admin = $adminStatement->fetch();
                        $isActive = is_array($admin)
                            && strtolower((string) $admin['status']) === 'active'
                            && strtolower((string) $admin['role']) === 'admin';
                        $passwordMatches = is_array($admin)
                            && is_string($admin['password'])
                            && password_verify($submittedPassword, $admin['password']);

                        if ($isActive && $passwordMatches) {
                            session_regenerate_id(true);
                            $_SESSION['bca_admin_authenticated'] = true;
                            $_SESSION['bca_admin_user_id'] = (int) $admin['id'];
                            $_SESSION['bca_admin_name'] = (string) $admin['name'];
                            $_SESSION['bca_admin_login_attempts'] = [];
                            $_SESSION['bca_admin_csrf'] = bin2hex(random_bytes(32));
                            adminRedirect();
                        }

                        $attempts[] = $now;
                        $_SESSION['bca_admin_login_attempts'] = $attempts;
                        $errorMessage = 'Username or password is incorrect, or this account is inactive.';
                    } catch (Throwable $exception) {
                        error_log('Admin authentication query failed: ' . $exception->getMessage());
                        $errorMessage = 'Could not verify the admin account. Check that PDO MySQL is enabled and that adminUser has name, email, password, role and status columns.';
                    }
                }
            }
        } elseif ($action === 'logout' && $isAuthenticated) {
            unset(
                $_SESSION['bca_admin_authenticated'],
                $_SESSION['bca_admin_user_id'],
                $_SESSION['bca_admin_name'],
                $_SESSION['bca_admin_login_attempts']
            );
            session_regenerate_id(true);
            $_SESSION['bca_admin_csrf'] = bin2hex(random_bytes(32));
            adminRedirect();
        } elseif ($isAuthenticated && in_array($action, ['banner_upload', 'banner_delete'], true)) {
            $bannerDir = __DIR__ . '/../assets/images/banners';
            $manifest = $bannerDir . '/slides.json';
            if (!is_dir($bannerDir)) {
                mkdir($bannerDir, 0755, true);
            }
            $slides = [];
            if (is_file($manifest)) {
                $saved = json_decode((string) file_get_contents($manifest), true);
                if (is_array($saved)) $slides = $saved;
            }
            if ($action === 'banner_upload') {
                $file = $_FILES['banner_image'] ?? null;
                $alt = trim(adminRequestString($_POST, 'banner_alt'));
                if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) > 8 * 1024 * 1024) {
                    $errorMessage = 'Choose an image smaller than 8 MB.';
                } elseif (!is_string($alt) || strlen($alt) > 180) {
                    $errorMessage = 'Image description must be 180 characters or fewer.';
                } else {
                    $imageInfo = @getimagesize((string) $file['tmp_name']);
                    $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
                    $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
                    if ($extension === '') {
                        $errorMessage = 'Use a JPG, PNG or WebP image.';
                    } else {
                        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
                        if (move_uploaded_file((string) $file['tmp_name'], $bannerDir . '/' . $filename)) {
                            $slides[] = ['file' => $filename, 'alt' => $alt !== '' ? $alt : 'BCA Classes in Ranchi'];
                            file_put_contents($manifest, json_encode($slides, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
                            adminRedirect('banners');
                        }
                        $errorMessage = 'Could not save the uploaded image. Check folder permissions.';
                    }
                }
            } else {
                $deleteFile = adminRequestString($_POST, 'banner_file');
                if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $deleteFile)) {
                    $slides = array_values(array_filter($slides, static fn($slide): bool => ($slide['file'] ?? '') !== $deleteFile));
                    file_put_contents($manifest, json_encode($slides, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
                    $path = $bannerDir . '/' . $deleteFile;
                    if (is_file($path)) unlink($path);
                    adminRedirect('banners');
                }
            }
        } elseif ($isAuthenticated && in_array($action, ['blog_save', 'blog_delete'], true)) {
            $blogDir = __DIR__ . '/../storage';
            $blogFile = $blogDir . '/blog-posts.json';
            if (!is_dir($blogDir) && !mkdir($blogDir, 0755, true) && !is_dir($blogDir)) {
                $errorMessage = 'Could not create the blog content folder. Check server folder permissions.';
            } else {
                $posts = [];
                if (is_file($blogFile)) {
                    $savedPosts = json_decode((string) file_get_contents($blogFile), true);
                    if (is_array($savedPosts)) {
                        $posts = array_values(array_filter($savedPosts, static fn($post): bool =>
                            is_array($post) && preg_match('/^[a-f0-9]{24}$/', (string) ($post['id'] ?? '')) === 1
                        ));
                    }
                }

                if ($action === 'blog_delete') {
                    $postId = adminRequestString($_POST, 'post_id');
                    if (preg_match('/^[a-f0-9]{24}$/', $postId) !== 1) {
                        $errorMessage = 'Select a valid blog post to delete.';
                    } else {
                        $deletedThumbnail = '';
                        foreach ($posts as $post) {
                            if (($post['id'] ?? '') === $postId) $deletedThumbnail = (string) ($post['thumbnail'] ?? '');
                        }
                        $posts = array_values(array_filter($posts, static fn($post): bool => ($post['id'] ?? '') !== $postId));
                        $saved = file_put_contents($blogFile, json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
                        if ($saved !== false) {
                            if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $deletedThumbnail) === 1) {
                                $thumbnailPath = __DIR__ . '/../assets/images/blog/' . $deletedThumbnail;
                                if (is_file($thumbnailPath)) unlink($thumbnailPath);
                            }
                            adminRedirect('blog');
                        }
                        $errorMessage = 'Could not save the blog list. Check server folder permissions.';
                    }
                } else {
                    $postId = adminRequestString($_POST, 'post_id');
                    $title = trim(adminRequestString($_POST, 'post_title'));
                    $slug = trim(adminRequestString($_POST, 'post_slug'));
                    $excerpt = trim(adminRequestString($_POST, 'post_excerpt'));
                    $body = trim(adminCleanArticleHtml(adminRequestString($_POST, 'post_body')));
                    $status = adminRequestString($_POST, 'post_status');
                    $category = trim(adminRequestString($_POST, 'post_category'));
                    $author = trim(adminRequestString($_POST, 'post_author'));
                    $authorLink = trim(adminRequestString($_POST, 'post_author_link'));
                    $seoTitle = trim(adminRequestString($_POST, 'post_seo_title'));
                    $seoDescription = trim(adminRequestString($_POST, 'post_seo_description'));
                    $focusKeyword = trim(adminRequestString($_POST, 'post_focus_keyword'));
                    $thumbnailAlt = trim(adminRequestString($_POST, 'post_thumbnail_alt'));
                    $thumbnail = '';
                    foreach ($posts as $existingPost) {
                        if (($existingPost['id'] ?? '') === $postId) $thumbnail = (string) ($existingPost['thumbnail'] ?? '');
                    }
                    $oldThumbnail = $thumbnail;
                    if (adminRequestString($_POST, 'post_remove_thumbnail') === '1') $thumbnail = '';
                    if (strlen($title) < 3 || adminTextLength($title) > 160) {
                        $errorMessage = 'The post title must be between 3 and 160 characters.';
                    } elseif ($slug !== '' && (adminTextLength($slug) > 180 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1)) {
                        $errorMessage = 'Use a valid URL slug with lowercase letters, numbers and hyphens.';
                    } elseif ($excerpt !== '' && (adminTextLength($excerpt) < 20 || adminTextLength($excerpt) > 160)) {
                        $errorMessage = 'If provided, the article summary must be between 20 and 160 characters.';
                    } elseif (trim(strip_tags($body)) === '' || adminTextLength($body) > 120000 || adminTextLength(strip_tags($body)) > 30000) {
                        $errorMessage = 'Post content is required and must be 30,000 characters or fewer.';
                    } elseif ($category === '' || adminTextLength($category) > 50 || $author === '' || adminTextLength($author) > 100) {
                        $errorMessage = 'Enter a category and an author name within the allowed length.';
                    } elseif ($authorLink !== '' && (filter_var($authorLink, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($authorLink, PHP_URL_SCHEME)) !== 'https')) {
                        $errorMessage = 'The author profile must be a valid HTTPS URL.';
                    } elseif (adminTextLength($seoTitle) > 70 || adminTextLength($seoDescription) > 160 || adminTextLength($focusKeyword) > 80 || adminTextLength($thumbnailAlt) > 180) {
                        $errorMessage = 'SEO title, description, keyword or thumbnail description is too long.';
                    } elseif (!in_array($status, ['draft', 'published'], true)) {
                        $errorMessage = 'Choose draft or published for the post status.';
                    } elseif ($postId !== '' && preg_match('/^[a-f0-9]{24}$/', $postId) !== 1) {
                        $errorMessage = 'Select a valid blog post to edit.';
                    } else {
                        if ($slug === '') {
                            $slug = strtolower(trim(preg_replace('/[^a-z0-9]+/i', '-', $title) ?? '', '-'));
                            if ($slug === '') $slug = 'article-' . substr(bin2hex(random_bytes(5)), 0, 10);
                        }
                        $postId = $postId !== '' ? $postId : bin2hex(random_bytes(12));
                        $baseSlug = $slug;
                        $suffix = 2;
                        while (count(array_filter($posts, static fn($post): bool => ($post['id'] ?? '') !== $postId && ($post['slug'] ?? '') === $slug)) > 0) {
                            $slug = $baseSlug . '-' . $suffix++;
                        }

                        $imageFile = $_FILES['post_thumbnail'] ?? null;
                        if (is_array($imageFile) && ($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                            if (($imageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || ($imageFile['size'] ?? 0) > 8 * 1024 * 1024) {
                                $errorMessage = 'Choose a thumbnail smaller than 8 MB.';
                            } else {
                                $imageInfo = @getimagesize((string) $imageFile['tmp_name']);
                                $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
                                $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$mime] ?? '';
                                if ($extension === '') {
                                    $errorMessage = 'Use a JPG, PNG or WebP thumbnail.';
                                } else {
                                    $thumbnailDir = __DIR__ . '/../assets/images/blog';
                                    if (!is_dir($thumbnailDir) && !mkdir($thumbnailDir, 0755, true) && !is_dir($thumbnailDir)) {
                                        $errorMessage = 'Could not create the blog image folder. Check server permissions.';
                                    } else {
                                        $newThumbnail = bin2hex(random_bytes(16)) . '.' . $extension;
                                        if (move_uploaded_file((string) $imageFile['tmp_name'], $thumbnailDir . '/' . $newThumbnail)) {
                                            $thumbnail = $newThumbnail;
                                        } else {
                                            $errorMessage = 'Could not save the thumbnail. Check server folder permissions.';
                                        }
                                    }
                                }
                            }
                        }

                        if ($errorMessage !== '') {
                            // Keep the editor open so the validation message is visible.
                        } else {
                        $updated = false;
                        foreach ($posts as &$post) {
                            if (($post['id'] ?? '') === $postId) {
                                $post = [
                                    'id' => $postId,
                                    'title' => $title,
                                    'slug' => $slug,
                                    'excerpt' => $excerpt,
                                    'body' => $body,
                                    'category' => $category,
                                    'author' => $author,
                                    'author_link' => $authorLink,
                                    'seo_title' => $seoTitle !== '' ? $seoTitle : $title,
                                    'seo_description' => $seoDescription !== '' ? $seoDescription : $excerpt,
                                    'focus_keyword' => $focusKeyword,
                                    'thumbnail' => $thumbnail,
                                    'thumbnail_alt' => $thumbnailAlt,
                                    'status' => $status,
                                    'updated_at' => date(DATE_ATOM),
                                ];
                                $updated = true;
                                break;
                            }
                        }
                        unset($post);
                        if (!$updated) {
                            array_unshift($posts, [
                                'id' => $postId,
                                'title' => $title,
                                'slug' => $slug,
                                'excerpt' => $excerpt,
                                'body' => $body,
                                'category' => $category,
                                'author' => $author,
                                'author_link' => $authorLink,
                                'seo_title' => $seoTitle !== '' ? $seoTitle : $title,
                                'seo_description' => $seoDescription !== '' ? $seoDescription : $excerpt,
                                'focus_keyword' => $focusKeyword,
                                'thumbnail' => $thumbnail,
                                'thumbnail_alt' => $thumbnailAlt,
                                'status' => $status,
                                'updated_at' => date(DATE_ATOM),
                            ]);
                        }
                        $saved = file_put_contents($blogFile, json_encode($posts, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), LOCK_EX);
                        if ($saved !== false) {
                            if ($oldThumbnail !== '' && $oldThumbnail !== $thumbnail && preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $oldThumbnail) === 1) {
                                $oldPath = __DIR__ . '/../assets/images/blog/' . $oldThumbnail;
                                if (is_file($oldPath)) unlink($oldPath);
                            }
                            adminRedirect('blog');
                        }
                        $errorMessage = 'Could not save the blog post. Check server folder permissions.';
                        }
                    }
                }
            }
        }
    }
}

$postedSection = adminRequestString($_POST, 'section');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && in_array($postedSection, ['dashboard', 'banners', 'enquiries', 'blog'], true)) {
    $section = $postedSection;
}
$isAuthenticated = ($_SESSION['bca_admin_authenticated'] ?? false) === true;
$semesterOptions = [
    'Semester 1',
    'Semester 2',
    'Semester 3',
    'Semester 4',
    'Semester 5',
    'Semester 6 (Final)',
    'Not sure / Other',
];
$courseOptions = [
    'Full Semester BCA Tuition',
    'C Programming for BCA',
    'C++ / OOP for BCA',
    'Java Programming for BCA',
    'Python Programming for BCA',
    'Data Structures for BCA',
    'DBMS / SQL / Web Technologies',
    'BCA Practical & Lab Preparation',
    'Semester Exam / Backlog Preparation',
    'BCA Project Mentoring',
    'Single Subject / Other',
];

$databaseError = '';
$rows = [];
$stats = ['total' => 0, 'month_count' => 0, 'semesters' => 0];
$totalRows = 0;
$page = 1;
$totalPages = 1;
$search = '';
$semester = '';
$course = '';
$blogPosts = [];
$blogDraft = [
    'id' => '', 'title' => '', 'slug' => '', 'excerpt' => '', 'body' => '', 'status' => 'draft',
    'category' => 'General', 'author' => (string) ($_SESSION['bca_admin_name'] ?? 'Admin'),
    'author_link' => '', 'seo_title' => '', 'seo_description' => '', 'focus_keyword' => '',
    'thumbnail' => '', 'thumbnail_alt' => '',
];

if ($isAuthenticated) {
    $search = trim(adminRequestString($_GET, 'search'));
    $search = adminTextPrefix($search, 100);
    $semester = adminRequestString($_GET, 'semester');
    $course = adminRequestString($_GET, 'course');
    if (!in_array($semester, $semesterOptions, true)) {
        $semester = '';
    }
    if (!in_array($course, $courseOptions, true)) {
        $course = '';
    }

    require_once __DIR__ . '/../config/database.php';
    $pdo = getPdoConnection();

    if (!$pdo instanceof PDO) {
        $databaseError = 'The database is not configured or is unavailable. Check the database settings on the server.';
    } else {
        $conditions = [];
        $parameters = [];
        if ($search !== '') {
            $conditions[] = '(student_name LIKE :search_name OR email LIKE :search_email OR whatsapp_number LIKE :search_phone OR college_name LIKE :search_college)';
            $likeSearch = '%' . $search . '%';
            $parameters[':search_name'] = $likeSearch;
            $parameters[':search_email'] = $likeSearch;
            $parameters[':search_phone'] = $likeSearch;
            $parameters[':search_college'] = $likeSearch;
        }
        if ($semester !== '') {
            $conditions[] = 'current_semester = :semester';
            $parameters[':semester'] = $semester;
        }
        if ($course !== '') {
            $conditions[] = 'interested_course = :course';
            $parameters[':course'] = $course;
        }
        $whereSql = $conditions === [] ? '' : ' WHERE ' . implode(' AND ', $conditions);

        try {
            $statsStatement = $pdo->query(
                "SELECT COUNT(*) AS total,
                    COALESCE(SUM(CASE WHEN created_at >= DATE_FORMAT(CURRENT_DATE, '%Y-%m-01') THEN 1 ELSE 0 END), 0) AS month_count,
                    COUNT(DISTINCT current_semester) AS semesters
                 FROM bca_enquiries"
            );
            $stats = $statsStatement->fetch() ?: $stats;

            $countStatement = $pdo->prepare('SELECT COUNT(*) FROM bca_enquiries' . $whereSql);
            $countStatement->execute($parameters);
            $totalRows = (int) $countStatement->fetchColumn();

            $pageSize = 25;
            $requestedPage = filter_var(adminRequestString($_GET, 'page') ?: '1', FILTER_VALIDATE_INT);
            $requestedPage = $requestedPage === false ? 1 : max(1, $requestedPage);
            $totalPages = max(1, (int) ceil($totalRows / $pageSize));
            $page = min($requestedPage, $totalPages);

            $export = adminRequestString($_GET, 'export') === 'csv';
            $statement = $pdo->prepare(
                'SELECT id, student_name, whatsapp_number, email, college_name, current_semester,
                        interested_course, message, created_at
                 FROM bca_enquiries' . $whereSql . ' ORDER BY created_at DESC, id DESC'
                 . ($export ? '' : ' LIMIT :row_limit OFFSET :row_offset')
            );
            foreach ($parameters as $key => $value) {
                $statement->bindValue($key, $value, PDO::PARAM_STR);
            }
            if (!$export) {
                $statement->bindValue(':row_limit', $pageSize, PDO::PARAM_INT);
                $statement->bindValue(':row_offset', ($page - 1) * $pageSize, PDO::PARAM_INT);
            }
            $statement->execute();

            if ($export) {
                $filename = 'bca-enquiries-' . date('Y-m-d') . '.csv';
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                $output = fopen('php://output', 'wb');
                fputcsv($output, [
                    'Received',
                    'Student name',
                    'Phone',
                    'Email',
                    'College',
                    'Semester',
                    'Interested course',
                    'Message',
                ]);
                while ($row = $statement->fetch()) {
                    fputcsv($output, array_map('csvSafeValue', [
                        $row['created_at'],
                        $row['student_name'],
                        $row['whatsapp_number'],
                        $row['email'],
                        $row['college_name'],
                        $row['current_semester'],
                        $row['interested_course'],
                        $row['message'],
                    ]));
                }
                fclose($output);
                exit;
            }

            $rows = $statement->fetchAll();
        } catch (PDOException $exception) {
            error_log('Admin dashboard query failed: ' . $exception->getMessage());
            $databaseError = 'Could not load enquiries. Check that the bca_enquiries table exists and try again.';
        }
    }
}

if ($isAuthenticated) {
    $blogFile = __DIR__ . '/../storage/blog-posts.json';
    if (is_file($blogFile)) {
        $savedPosts = json_decode((string) file_get_contents($blogFile), true);
        if (is_array($savedPosts)) {
            $blogPosts = array_values(array_filter($savedPosts, static fn($post): bool => is_array($post) && preg_match('/^[a-f0-9]{24}$/', (string) ($post['id'] ?? '')) === 1));
            usort($blogPosts, static fn($left, $right): int => strcmp((string) ($right['updated_at'] ?? ''), (string) ($left['updated_at'] ?? '')));
        }
    }
    $editId = adminRequestString($_GET, 'edit_post');
    foreach ($blogPosts as $post) {
        if ($editId !== '' && $post['id'] === $editId) {
            $blogDraft = $post + $blogDraft;
            break;
        }
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && adminRequestString($_POST, 'action') === 'blog_save' && $errorMessage !== '') {
        $blogDraft = [
            'id' => adminRequestString($_POST, 'post_id'),
            'title' => adminRequestString($_POST, 'post_title'),
            'slug' => adminRequestString($_POST, 'post_slug'),
            'excerpt' => adminRequestString($_POST, 'post_excerpt'),
            'body' => adminRequestString($_POST, 'post_body'),
            'status' => adminRequestString($_POST, 'post_status'),
            'category' => adminRequestString($_POST, 'post_category'),
            'author' => adminRequestString($_POST, 'post_author'),
            'author_link' => adminRequestString($_POST, 'post_author_link'),
            'seo_title' => adminRequestString($_POST, 'post_seo_title'),
            'seo_description' => adminRequestString($_POST, 'post_seo_description'),
            'focus_keyword' => adminRequestString($_POST, 'post_focus_keyword'),
            'thumbnail' => '',
            'thumbnail_alt' => adminRequestString($_POST, 'post_thumbnail_alt'),
        ];
        foreach ($blogPosts as $post) {
            if ($post['id'] === $blogDraft['id']) $blogDraft['thumbnail'] = (string) ($post['thumbnail'] ?? '');
        }
        $section = 'blog';
    }
}

$csrfToken = adminEscape($_SESSION['bca_admin_csrf']);
$filterQuery = http_build_query([
    'search' => $search,
    'semester' => $semester,
    'course' => $course,
]);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Admin Dashboard | BCA Classes in Ranchi</title>
  <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
  <?php require __DIR__ . '/includes/header.php'; ?>
  <?php if ($isAuthenticated): ?>
    <div class="admin-layout">
      <?php require __DIR__ . '/includes/sidebar.php'; ?>
      <div class="admin-workspace">
  <?php endif; ?>
  <main class="admin-main <?= $isAuthenticated ? 'admin-content' : '' ?>">
    <?php if (!$isAuthenticated): ?>
      <?php require __DIR__ . '/includes/login.php'; ?>
    <?php else: ?>
      <?php
      $sectionFiles = [
          'dashboard' => __DIR__ . '/dashboard.php',
          'banners' => __DIR__ . '/banners.php',
          'enquiries' => __DIR__ . '/enquiries.php',
          'blog' => __DIR__ . '/blog.php',
      ];
      require $sectionFiles[$section];
      ?>
    <?php endif; ?>
  </main>
  <?php if ($isAuthenticated): ?>
      </div>
    </div>
  <?php endif; ?>
  <script src="../js/admin.js" defer></script>
</body>
</html>

