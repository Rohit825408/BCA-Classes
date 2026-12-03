<?php
declare(strict_types=1);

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
                    } catch (PDOException $exception) {
                        error_log('Admin authentication query failed: ' . $exception->getMessage());
                        $errorMessage = 'Could not verify the admin account. Check that adminUser has name, email, password, role and status columns.';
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
                    if (strlen($title) < 3 || mb_strlen($title) > 160) {
                        $errorMessage = 'The post title must be between 3 and 160 characters.';
                    } elseif ($slug !== '' && (mb_strlen($slug) > 180 || preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug) !== 1)) {
                        $errorMessage = 'Use a valid URL slug with lowercase letters, numbers and hyphens.';
                    } elseif (mb_strlen($excerpt) < 20 || mb_strlen($excerpt) > 160) {
                        $errorMessage = 'The article summary must be between 20 and 160 characters.';
                    } elseif (trim(strip_tags($body)) === '' || mb_strlen($body) > 120000 || mb_strlen(strip_tags($body)) > 30000) {
                        $errorMessage = 'Post content is required and must be 30,000 characters or fewer.';
                    } elseif ($category === '' || mb_strlen($category) > 50 || $author === '' || mb_strlen($author) > 100) {
                        $errorMessage = 'Enter a category and an author name within the allowed length.';
                    } elseif ($authorLink !== '' && (filter_var($authorLink, FILTER_VALIDATE_URL) === false || strtolower((string) parse_url($authorLink, PHP_URL_SCHEME)) !== 'https')) {
                        $errorMessage = 'The author profile must be a valid HTTPS URL.';
                    } elseif (mb_strlen($seoTitle) > 70 || mb_strlen($seoDescription) > 160 || mb_strlen($focusKeyword) > 80 || mb_strlen($thumbnailAlt) > 180) {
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
    $search = mb_substr($search, 0, 100);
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
  <header class="admin-header">
    <?php if (!$isAuthenticated): ?>
      <a class="admin-brand" href="index.php">
        <span class="admin-brand-mark" aria-hidden="true">B</span>
        <span><strong>BCA Classes</strong><small>Admin dashboard</small></span>
      </a>
    <?php else: ?>
      <span class="topbar-context"><span class="eyebrow">Admin workspace</span><strong><?= adminEscape(ucfirst($section)) ?></strong></span>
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

  <?php if ($isAuthenticated): ?>
    <div class="admin-layout">
      <aside class="admin-sidebar" aria-label="Admin navigation">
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
      <div class="admin-workspace">
  <?php endif; ?>

  <main class="admin-main <?= $isAuthenticated ? 'admin-content' : '' ?>">
    <?php if (!$isAuthenticated): ?>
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
          <input id="admin-password" name="password" type="password" autocomplete="current-password" required>
          <button class="button button-primary" type="submit">Sign in</button>
        </form>
      </section>
    <?php else: ?>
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
          $bannerManifest = __DIR__ . '/../assets/images/banners/slides.json';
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
                <label class="blog-field"><span><b>Slug (URL)</b><small class="slug-actions"><span class="field-hint">Auto-generates if empty</span><button class="copy-slug" type="button" id="copy-slug">▣ Copy Slug</button></small></span><input id="blog-slug-input" name="post_slug" type="text" maxlength="180" value="<?= adminEscape($blogDraft['slug'] ?? '') ?>" placeholder="auto-generated-from-title"></label>
                <label class="blog-field"><span><b>Excerpt (Short summary) <i>*</i></b><small><span id="excerpt-count">0</span> / 160 characters</small></span><textarea id="blog-excerpt-input" name="post_excerpt" rows="3" maxlength="160" placeholder="A concise 1–2 sentence overview for cards and search listings" required><?= adminEscape($blogDraft['excerpt'] ?? '') ?></textarea></label>
              </div>
            </section>

            <section class="blog-editor-card" id="blog-document" aria-labelledby="blog-document-title">
              <div class="blog-card-heading"><h2 id="blog-document-title"><span aria-hidden="true">▤</span> Document Editor</h2><span class="character-badge"><b id="body-char-count">0</b> characters</span></div>
              <div class="blog-card-body">
                <div class="word-editor-chrome">
                  <div class="word-global-actions"><div class="word-topbar"><div class="word-topbar-brand"><strong>▣ <span id="word-title-display"><?= !empty($blogDraft['title']) ? adminEscape($blogDraft['title']) : 'Untitled Document' ?></span></strong><span>MS Word Clean Mode</span></div><div class="word-topbar-actions"><button type="button" class="word-top-action" data-word-command="clean">✦ Fix / Clean</button><button type="button" class="word-top-action" data-word-command="paste">▣ Paste Plain</button><button type="button" class="word-top-action" data-word-command="wide">↔ Wide View</button><button type="button" class="word-top-action" data-word-command="focus" id="word-focus-toggle" aria-pressed="false">✣ Focus Mode</button><button class="word-save" form="blog-post-form" type="submit">▣ Save</button></div></div></div>
                <div class="word-ribbon" aria-label="Document editor">
                  <div class="word-tabs" role="tablist" aria-label="Editor tabs"><button type="button" class="is-active" role="tab" aria-selected="true" data-word-tab="home">⌂ Home</button><button type="button" role="tab" aria-selected="false" data-word-tab="insert">✚ Insert</button><button type="button" role="tab" aria-selected="false" data-word-tab="layout">◫ Layout &amp; Spacing</button><button type="button" role="tab" aria-disabled="true" title="Coming later">⚒ Tools &amp; View</button></div>
                  <div class="word-home-toolbar" role="toolbar" aria-label="Home formatting">
                    <div class="word-tool-group word-clipboard"><button type="button" data-word-command="clean">✦<small>Fix / Clean</small></button><button type="button" data-word-command="paste">▣<small>Paste Plain</small></button><button type="button" data-word-command="paint">🖌<small>Format Painter</small></button><button type="button" data-word-command="clear">◈<small>Clear Styles</small></button><label>CLIPBOARD</label></div>
                    <div class="word-tool-group word-font"><select data-word-select="font" aria-label="Font family"><option value="Arial">Arial</option><option value="Georgia">Georgia</option><option value="Verdana">Verdana</option><option value="Tahoma">Tahoma</option><option value="Times New Roman">Times New Roman</option></select><select data-word-select="size" aria-label="Font size"><option value="3">12 px</option><option value="4" selected>16 px</option><option value="5">18 px</option><option value="6">24 px</option><option value="7">32 px</option></select><button type="button" data-word-command="bold"><b>B</b></button><button type="button" data-word-command="italic"><i>I</i></button><button type="button" data-word-command="underline"><u>U</u></button><button type="button" data-word-command="strikeThrough"><s>S</s></button><button type="button" data-word-command="subscript">X₂</button><button type="button" data-word-command="superscript">X²</button><label class="word-color-control" title="Text color">A <input type="color" data-word-color="foreColor" value="#26364d" aria-label="Text color"></label><label class="word-color-control word-highlight-control" title="Text highlight">▰ <input type="color" data-word-color="hiliteColor" value="#fff266" aria-label="Text highlight"></label><label>FONT</label></div>
                    <div class="word-tool-group word-paragraph"><button type="button" data-word-command="insertUnorderedList">☷</button><button type="button" data-word-command="insertOrderedList">1·</button><button type="button" data-word-command="justifyLeft">≡</button><button type="button" data-word-command="justifyCenter">☰</button><button type="button" data-word-command="justifyRight">≡</button><button type="button" data-word-command="justifyFull">☷</button><select data-word-select="spacing" aria-label="Line spacing"><option value="1.2">1.2 spacing</option><option value="1.5">1.5 spacing</option><option value="1.85" selected>1.85 spacing</option></select><label>PARAGRAPH</label></div>
                    <div class="word-tool-group word-styles"><select data-word-select="style" aria-label="Paragraph style"><option value="p">Normal (Body Text)</option><option value="h1">Title (H1)</option><option value="h2">Heading 1 (H2)</option><option value="h3">Heading 2 (H3)</option><option value="blockquote">Quote</option></select><div><button type="button" data-word-style="p">Normal</button><button type="button" data-word-style="h1">Title</button><button type="button" data-word-style="h2">H1</button><button type="button" data-word-style="h3">H2</button><button type="button" data-word-style="blockquote">Quote</button></div><label>STYLES</label></div>
                    <div class="word-tool-group word-editing"><button type="button" data-word-command="undo">↶ Undo</button><button type="button" data-word-command="redo">↷ Redo</button><button type="button" data-word-command="selectAll">▣ Select All</button><label>EDITING</label></div>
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
                    <div class="layout-tool-group layout-spacing"><div><select data-layout-select="line" aria-label="Line height"><option value="1.2">1.2 (Compact)</option><option value="1.5">1.5 (Comfortable)</option><option value="1.85" selected>1.85 (Standard)</option><option value="2">2.0 (Double)</option></select><select data-layout-select="gap" aria-label="Paragraph gap"><option value="0">Gap: None</option><option value=".75rem">Gap: 0.75rem</option><option value="1rem" selected>Gap: 1rem</option><option value="1.5rem">Gap: 1.5rem</option></select></div><div><select data-layout-select="letter" aria-label="Letter spacing"><option value="0">Letter Spacing: Normal</option><option value=".2px">Letter Spacing: 0.2px</option><option value=".5px">Letter Spacing: 0.5px</option><option value="1px">Letter Spacing: 1px</option></select><button type="button" data-layout-action="line-all">All LH</button><button type="button" data-layout-action="gap-all">All Gap</button></div><label>SPACING &amp; MARGINS</label></div>
                    <div class="layout-tool-group layout-fixers"><button type="button" data-layout-action="standardize"><strong>☷</strong>Standardize</button><button type="button" data-layout-action="tables"><strong>▦</strong>Fix Tables</button><button type="button" data-layout-action="gaps"><strong>⤓</strong>Remove Gaps</button><label>STRUCTURE FIXERS</label></div>
                  </div>
                </div>
                </div>
                <label class="sr-only" for="blog-body-editor">Article body</label><div id="blog-body-editor" class="word-document" contenteditable="true" role="textbox" aria-multiline="true" data-placeholder="Type your blog article here or paste content from MS Word or external sites…"></div><textarea id="blog-body-input" name="post_body" class="word-body-value" maxlength="120000" aria-hidden="true" tabindex="-1"><?= adminEscape($blogDraft['body'] ?? '') ?></textarea>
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
                <ul class="seo-checklist" id="seo-checklist"><li data-check="title">Add a descriptive title</li><li data-check="excerpt">Add a concise summary</li><li data-check="keyword">Use a focus keyword</li><li data-check="body">Write at least 300 words</li><li data-check="thumbnail">Add an image and alt text</li></ul>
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
    <?php endif; ?>
  </main>
  <?php if ($isAuthenticated): ?>
      </div>
    </div>
    <script src="../js/admin.js" defer></script>
  <?php endif; ?>
</body>
</html>

