<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layouts/blog-helpers.php';
$base = '/';
$baseEsc = htmlspecialchars($base, ENT_QUOTES, 'UTF-8');
$siteUrl = famo_public_site_url();

$slug = isset($_GET['slug']) && is_string($_GET['slug']) ? trim($_GET['slug']) : '';
$pageTitle = 'مقالات وبلاگ | آموزشگاه فامو بابل';
$metaDescription = 'مطالب آموزشی، مشاوره‌ای و روش مطالعه کنکور و تیزهوشان در وبلاگ آموزشگاه فامو بابل.';
$canonicalPath = $slug !== '' ? 'blog/' . rawurlencode($slug) . '/' : 'blog/';
$ogType = 'article';
$webPageType = 'WebPage';
$breadcrumbs = [
    ['name' => 'خانه', 'url' => famo_canonical_url('')],
    ['name' => 'وبلاگ و مقالات', 'url' => famo_canonical_url('blog/')],
];
$extraSchemas = [];
$ssrPost = null;
$isNotFound = false;

if ($slug === '') {
    http_response_code(404);
    $robots = 'noindex, follow';
    $isNotFound = true;
} else {
    $postApiRes = famo_internal_api_get('/public/blog/posts/' . rawurlencode($slug), 2);
    if ($postApiRes['status'] === 404) {
        http_response_code(404);
        $robots = 'noindex, follow';
        $pageTitle = 'مقاله یافت نشد | وبلاگ آموزشگاه فامو';
        $isNotFound = true;
    } elseif (is_array($postApiRes['json']['data']['post'] ?? null)) {
        $ssrPost = $postApiRes['json']['data']['post'];
        $postTitle = trim((string) ($ssrPost['title'] ?? ''));
        if ($postTitle !== '') {
            $pageTitle = $postTitle . ' | وبلاگ آموزشگاه فامو';
            $breadcrumbs[] = ['name' => $postTitle, 'url' => famo_canonical_url($canonicalPath)];
        }
        $postDesc = trim((string) ($ssrPost['meta_description'] ?? $ssrPost['excerpt'] ?? ''));
        if ($postDesc !== '') {
            $metaDescription = $postDesc;
        }
        $postCover = famo_blog_safe_url((string) ($ssrPost['cover_image'] ?? ''));
        if ($postCover !== '') {
            $ogImage = $postCover;
            $ogImageAlt = $postTitle !== '' ? $postTitle : $pageTitle;
        }
        $postAuthor = trim((string) ($ssrPost['author_name'] ?? ''));
        $postCanonical = famo_canonical_url($canonicalPath);
        $blogPosting = [
            '@type'            => 'BlogPosting',
            '@id'              => $postCanonical . '#article',
            'headline'         => $postTitle !== '' ? $postTitle : $pageTitle,
            'description'      => $metaDescription,
            'image'            => $postCover !== '' ? $postCover : ($siteUrl . '/assets/images/poster_hero.webp'),
            'inLanguage'       => 'fa-IR',
            'author'           => $postAuthor !== ''
                ? ['@type' => 'Person', 'name' => $postAuthor]
                : ['@id' => $siteUrl . '/#organization'],
            'publisher'        => ['@id' => $siteUrl . '/#organization'],
            'mainEntityOfPage' => ['@id' => $postCanonical . '#webpage'],
        ];
        if (!empty($ssrPost['published_at'])) {
            $blogPosting['datePublished'] = (string) $ssrPost['published_at'];
        }
        if (!empty($ssrPost['updated_at'])) {
            $blogPosting['dateModified'] = (string) $ssrPost['updated_at'];
        } elseif (!empty($ssrPost['published_at'])) {
            $blogPosting['dateModified'] = (string) $ssrPost['published_at'];
        }
        $extraSchemas[] = $blogPosting;
    }
}

$page_libs = [
    'gsap'           => false,
    'scroll_trigger' => false,
    'scroll_to'      => false,
    'swiper'         => false,
    'animation'      => false,
];
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/../layouts/head-common.php'; ?>
</head>

<body class="font-family text-gray-800 blog-page-shell" data-page="blog-post">

    <!-- Header -->
<?php include __DIR__ . '/../layouts/header.php'; ?>

    <main id="main-content" class="flex-1">
    <!-- Article Container -->
    <section class="blog-post-section">
        <div class="blog-post-wrap">
            <div id="postContainer"<?= is_array($ssrPost) ? ' data-ssr="1"' : ($isNotFound ? ' data-not-found="1"' : ' data-has-fallback="1"') ?>>
<?php if (is_array($ssrPost)):
    $pTitle = trim((string) ($ssrPost['title'] ?? ''));
    $pCategory = trim((string) ($ssrPost['category_name'] ?? $ssrPost['category'] ?? 'مقالات'));
    $pCategorySlug = trim((string) ($ssrPost['category_slug'] ?? $pCategory));
    $pAuthor = trim((string) ($ssrPost['author_name'] ?? ''));
    $pCover = famo_blog_safe_url((string) ($ssrPost['cover_image'] ?? ''));
    $pDate = famo_blog_format_date(isset($ssrPost['published_at']) ? (string) $ssrPost['published_at'] : null);
    $pViews = famo_blog_fa_number($ssrPost['views'] ?? 0);
    $pContent = (string) ($ssrPost['content'] ?? '');
    $pCanonical = famo_canonical_url($canonicalPath);
?>
                <nav aria-label="مسیر صفحه" class="blog-breadcrumb">
                    <a href="/"><i class="icon icon--sm" data-lucide="house" aria-hidden="true"></i> خانه</a>
                    <span class="text-[#E2D9C6]">/</span>
                    <a href="/blog/">وبلاگ</a>
                    <span class="text-[#E2D9C6]">/</span>
                    <a href="/blog/?category=<?= rawurlencode($pCategorySlug) ?>"><?= htmlspecialchars($pCategory, ENT_QUOTES, 'UTF-8') ?></a>
                    <span class="text-[#E2D9C6]">/</span>
                    <span class="text-[#63534B]"><?= htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8') ?></span>
                </nav>
                <article class="blog-article">
                    <?php if ($pCover !== ''): ?>
                    <div class="blog-article__cover">
                        <img src="<?= htmlspecialchars($pCover, ENT_QUOTES, 'UTF-8') ?>" alt="تصویر شاخص: <?= htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8') ?>" decoding="async" fetchpriority="high" class="blog-article__cover-img">
                    </div>
                    <?php endif; ?>
                    <div class="blog-article__body">
                        <div class="blog-article__meta">
                            <?php if ($pCategory !== ''): ?>
                            <a href="/blog/?category=<?= rawurlencode($pCategorySlug) ?>" class="blog-article__meta-category">
                                <?= htmlspecialchars($pCategory, ENT_QUOTES, 'UTF-8') ?>
                            </a>
                            <?php endif; ?>
                            <?php if ($pAuthor !== ''): ?>
                            <span class="blog-article__author">
                                <i class="icon icon--sm" data-lucide="user" aria-hidden="true"></i>
                                نویسنده: <?= htmlspecialchars($pAuthor, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <?php endif; ?>
                            <span class="blog-article__meta-item">
                                <i class="icon icon--sm" data-lucide="calendar" aria-hidden="true"></i>
                                <?= htmlspecialchars($pDate, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="blog-article__meta-item">
                                <i class="icon icon--sm" data-lucide="eye" aria-hidden="true"></i>
                                <?= htmlspecialchars($pViews, ENT_QUOTES, 'UTF-8') ?> بازدید
                            </span>
                        </div>
                        <h1 class="blog-article__title"><?= htmlspecialchars($pTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                        <div class="blog-content" id="postContent"><?= $pContent !== '' ? $pContent : '<p>محتوا به‌زودی تکمیل می‌شود.</p>' ?></div>
                        <div class="blog-article__footer">
                            <a href="/blog/" class="blog-back-btn">
                                <i class="icon icon--sm" data-lucide="arrow-right" aria-hidden="true"></i> همه مطالب
                            </a>
                            <a href="https://t.me/share/url?url=<?= rawurlencode($pCanonical) ?>&amp;text=<?= rawurlencode($pTitle) ?>" target="_blank" rel="noopener noreferrer" class="blog-share-btn" aria-label="اشتراک‌گذاری در تلگرام">
                                <i class="icon icon--sm" data-lucide="send" aria-hidden="true"></i>
                            </a>
                        </div>
                    </div>
                </article>
<?php elseif ($isNotFound): ?>
                <div class="blog-article p-8 sm:p-12 text-center">
                    <p class="text-5xl mb-4 font-bold text-[#E2D9C6]">۴۰۴</p>
                    <h1 class="text-2xl font-bold text-[#445D84] mb-3">مقاله مورد نظر یافت نشد</h1>
                    <p class="text-gray-600 mb-6">ممکن است این مقاله منتشر نشده یا نشانی آن تغییر کرده باشد.</p>
                    <a href="/blog/" class="blog-back-btn">
                        <i class="icon icon--sm" data-lucide="arrow-right" aria-hidden="true"></i> بازگشت به وبلاگ
                    </a>
                </div>
<?php else: ?>
                <div class="blog-article p-8 sm:p-10 text-center">
                    <h1 class="text-2xl font-bold text-[#445D84] mb-3">مقاله آموزشی آموزشگاه فامو</h1>
                    <p class="text-gray-600 mb-6 leading-relaxed">در حال دریافت متن کامل مقاله هستیم. همچنین می‌توانید سایر مطالب و راهنماهای آموزشی فامو را در صفحه وبلاگ مطالعه کنید.</p>
                    <a href="/blog/" class="blog-back-btn">
                        مشاهده همه مقالات وبلاگ
                    </a>
                </div>
<?php endif; ?>
            </div>
        </div>
    </section>
    </main>

<!-- Footer -->
<?php include __DIR__ . '/../layouts/footer.php'; ?>

    <script type="module" src="<?= htmlspecialchars(famo_local_asset('assets/js/blog.js', $base), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
