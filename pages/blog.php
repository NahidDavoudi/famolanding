<?php
declare(strict_types=1);
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../layouts/blog-helpers.php';
$base = '/';
$baseEsc = htmlspecialchars($base, ENT_QUOTES, 'UTF-8');
$pageTitle = 'وبلاگ و مقالات آموزشی | آموزشگاه فامو بابل';
$metaDescription = 'مقالات آموزشی، روش مطالعه، برنامه‌ریزی تحصیلی، مدیریت استرس آزمون و راهنمای آمادگی کنکور و تیزهوشان در آموزشگاه فامو بابل.';
// Category query strings are filter views of the same hub, so canonical stays on /blog/.
$canonicalPath = 'blog/';
$webPageType = 'Blog';
$breadcrumbs = [
    ['name' => 'خانه', 'url' => famo_canonical_url('')],
    ['name' => 'وبلاگ و مقالات', 'url' => famo_canonical_url('blog/')],
];
$page_libs = [
    'gsap'           => false,
    'scroll_trigger' => false,
    'scroll_to'      => false,
    'swiper'         => false,
    'animation'      => false,
];

$reqCategory = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : '';
$reqPage = isset($_GET['page']) ? max(1, (int) $_GET['page']) : 1;

$ssrCategories = [];
$ssrPosts = [];
$ssrPagination = ['page' => $reqPage, 'total_pages' => 1];

if (famo_env('HOME_SSR', '') !== '0') {
    $catRes = famo_internal_api_get('/public/blog/categories', 2);
    if (is_array($catRes['json']['data'] ?? null)) {
        $ssrCategories = array_values(array_filter($catRes['json']['data'], 'is_array'));
    }

    $postsEndpoint = $reqCategory !== ''
        ? '/public/blog/categories/' . rawurlencode($reqCategory) . '/posts?page=' . $reqPage
        : '/public/blog/posts?page=' . $reqPage;
    $res = famo_internal_api_get($postsEndpoint, 2);
    if (is_array($res['json']['data']['posts'] ?? null)) {
        $ssrPosts = array_values(array_filter($res['json']['data']['posts'], 'is_array'));
        if (is_array($res['json']['pagination'] ?? null)) {
            $ssrPagination = [
                'page'        => max(1, (int) ($res['json']['pagination']['page'] ?? $reqPage)),
                'total_pages' => max(1, (int) ($res['json']['pagination']['total_pages'] ?? 1)),
            ];
        }
    }
}
$hasPostsSsr = count($ssrPosts) > 0;
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php include __DIR__ . '/../layouts/head-common.php'; ?>
</head>
<body class="font-family text-gray-800 blog-page-shell" data-page="blog-index">

<!-- Header -->
<?php include __DIR__ . '/../layouts/header.php'; ?>

<main id="main-content" class="flex-1">
<!-- Blog Index -->
<section class="blog-hero">
    <div class="blog-hero__inner">
        <nav aria-label="مسیر صفحه" class="blog-hero__crumb">
            <a href="/">خانه</a>
            <span aria-hidden="true">/</span>
            <span class="text-white font-semibold">وبلاگ و مقالات</span>
        </nav>
        <h1 class="blog-hero__title">مقالات و راهنمای کنکور آموزشگاه فامو</h1>
        <p class="blog-hero__subtitle">
            مقالات تخصصی روش مطالعه، برنامه‌ریزی کنکور، مدیریت استرس آزمون و راهنمای موفقیت در تیزهوشان
        </p>
    </div>
</section>

<!-- Category Badges -->
<section class="blog-filters-section" aria-label="دسته‌بندی مقالات">
    <div class="blog-filters-wrap">
        <div id="categoryFilters" class="blog-filters">
            <a href="/blog/" class="blog-filter-chip<?= $reqCategory === '' ? ' blog-filter-chip--active' : '' ?>">همه</a>
<?php if (count($ssrCategories) > 0): ?>
<?php foreach ($ssrCategories as $cat):
    $cName = trim((string) ($cat['name'] ?? ''));
    $cSlug = trim((string) ($cat['slug'] ?? $cName));
    if ($cName === '') continue;
    $isActive = $reqCategory !== '' && ($reqCategory === $cSlug || $reqCategory === $cName);
?>
            <a href="/blog/?category=<?= rawurlencode($cSlug) ?>" class="blog-filter-chip<?= $isActive ? ' blog-filter-chip--active' : '' ?>"><?= htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') ?></a>
<?php endforeach; ?>
<?php else: ?>
            <a href="/blog/?category=study-methods" class="blog-filter-chip<?= $reqCategory === 'study-methods' ? ' blog-filter-chip--active' : '' ?>">روش مطالعه</a>
            <a href="/blog/?category=planning" class="blog-filter-chip<?= $reqCategory === 'planning' ? ' blog-filter-chip--active' : '' ?>">برنامه‌ریزی و مدیریت زمان</a>
            <a href="/blog/?category=calm-and-focus" class="blog-filter-chip<?= $reqCategory === 'calm-and-focus' ? ' blog-filter-chip--active' : '' ?>">آرامش و تمرکز</a>
            <a href="/blog/?category=math" class="blog-filter-chip<?= $reqCategory === 'math' ? ' blog-filter-chip--active' : '' ?>">ریاضی</a>
<?php endif; ?>
        </div>
    </div>
</section>

<!-- Detailed Posts List -->
<section class="blog-list-section" aria-labelledby="blog-posts-heading">
    <h2 id="blog-posts-heading" class="sr-only">فهرست مقالات آموزشی</h2>
    <div class="blog-list-wrap">
        <div class="blog-grid" id="postsContainer"<?= $hasPostsSsr ? ' data-ssr="1"' : ' data-has-fallback="1"' ?>>
<?php if ($hasPostsSsr): ?>
<?php foreach ($ssrPosts as $post):
    $postSlug = trim((string) ($post['slug'] ?? ''));
    $postTitle = trim((string) ($post['title'] ?? ''));
    $postExcerpt = trim((string) ($post['excerpt'] ?? ''));
    $postCategory = trim((string) ($post['category_name'] ?? $post['category'] ?? ''));
    $postAuthor = trim((string) ($post['author_name'] ?? ''));
    $postCover = famo_blog_safe_url((string) ($post['cover_image'] ?? ''));
    $postDate = famo_blog_format_date(isset($post['published_at']) ? (string) $post['published_at'] : null);
    $postViews = famo_blog_fa_number($post['views'] ?? 0);
    $postHref = $postSlug !== '' ? '/blog/' . rawurlencode($postSlug) . '/' : '/blog/';
?>
            <article class="blog-card">
                <a href="<?= htmlspecialchars($postHref, ENT_QUOTES, 'UTF-8') ?>" class="blog-card__link">
                    <div class="blog-card__media">
                        <?php if ($postCover !== ''): ?>
                        <img src="<?= htmlspecialchars($postCover, ENT_QUOTES, 'UTF-8') ?>" alt="تصویر شاخص: <?= htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8') ?>" loading="lazy" decoding="async" class="blog-card__img">
                        <?php else: ?>
                        <div class="blog-card__placeholder" aria-hidden="true">
                            <i class="icon" data-lucide="file-text" aria-hidden="true"></i>
                        </div>
                        <?php endif; ?>
                        <?php if ($postCategory !== ''): ?>
                        <span class="blog-card__badge"><?= htmlspecialchars($postCategory, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="blog-card__body">
                        <div class="blog-card__meta">
                            <span class="blog-card__meta-item">
                                <i class="icon icon--sm" data-lucide="calendar" aria-hidden="true"></i>
                                <?= htmlspecialchars($postDate, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                            <span class="blog-card__meta-item">
                                <i class="icon icon--sm" data-lucide="eye" aria-hidden="true"></i>
                                <?= htmlspecialchars($postViews, ENT_QUOTES, 'UTF-8') ?> بازدید
                            </span>
                        </div>
                        <h3 class="blog-card__title"><?= htmlspecialchars($postTitle, ENT_QUOTES, 'UTF-8') ?></h3>
                        <?php if ($postExcerpt !== ''): ?>
                        <p class="blog-card__excerpt"><?= htmlspecialchars($postExcerpt, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <div class="blog-card__footer">
                            <span class="blog-card__author">
                                <?php if ($postAuthor !== ''): ?>
                                <i class="icon icon--sm" data-lucide="user" aria-hidden="true"></i>
                                <?= htmlspecialchars($postAuthor, ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </span>
                            <span class="blog-card__cta">
                                ادامه مطلب
                                <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
                            </span>
                        </div>
                    </div>
                </a>
            </article>
<?php endforeach; ?>
<?php else: ?>
            <div class="blog-fallback-grid">
                <article class="blog-fallback-card">
                    <h3 class="blog-card__title">راهنمای برنامه‌ریزی کنکور و امتحان نهایی</h3>
                    <p class="blog-card__excerpt">چطور بین امتحانات نهایی متوسطه دوم و تست‌زنی کنکور تعادل بسازیم و با کارنامه هفتگی روند پیشرفت را کنترل کنیم.</p>
                    <a href="/courses/konkur-babol/" class="blog-card__cta">
                        مشاهده راهنمای کنکور بابل
                        <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
                    </a>
                </article>
                <article class="blog-fallback-card">
                    <h3 class="blog-card__title">مسیر آمادگی آزمون تیزهوشان ششم و نهم</h3>
                    <p class="blog-card__excerpt">معرفی بخش‌های استعداد تحلیلی، سرعت و دقت و نحوه برنامه‌ریزی اصولی برای مدارس شهید بهشتی و فرزانگان بابل.</p>
                    <a href="/courses/tizhooshan-babol/" class="blog-card__cta">
                        مشاهده راهنمای تیزهوشان بابل
                        <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
                    </a>
                </article>
                <article class="blog-fallback-card">
                    <h3 class="blog-card__title">روش مطالعه مفهومی ریاضی و دروس تخصصی</h3>
                    <p class="blog-card__excerpt">تکنیک‌های تثبیت پیش‌نیازها، رفع اشکال هدفمند و مرور منظم مباحث کلیدی در ریاضی، فیزیک، شیمی و زیست‌شناسی.</p>
                    <a href="/courses/math-babol/" class="blog-card__cta">
                        مشاهده برنامه ریاضی بابل
                        <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
                    </a>
                </article>
                <article class="blog-fallback-card">
                    <h3 class="blog-card__title">اصول مشاوره تحصیلی و تحلیل آزمون</h3>
                    <p class="blog-card__excerpt">چگونه برنامه مطالعه شخصی‌سازی‌شده بنویسیم و از داده‌های آزمون‌های هفتگی برای رشد واقعی درصدها استفاده کنیم.</p>
                    <a href="/counseling-babol/" class="blog-card__cta">
                        آشنایی با مشاوره تحصیلی بابل
                        <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
                    </a>
                </article>
            </div>
<?php endif; ?>
        </div>
        <nav id="pagination" aria-label="صفحه‌بندی مقالات" class="blog-pagination">
<?php if ($hasPostsSsr && $ssrPagination['total_pages'] > 1):
    $basePg = $reqCategory !== '' ? '/blog/?category=' . rawurlencode($reqCategory) : '/blog/';
    $sep = str_contains($basePg, '?') ? '&amp;' : '?';
    $curPage = $ssrPagination['page'];
    $totPages = $ssrPagination['total_pages'];
?>
            <?php if ($curPage > 1): ?>
            <a href="<?= $basePg . $sep ?>page=<?= $curPage - 1 ?>" class="blog-page-btn">
                <i class="icon icon--sm" data-lucide="chevron-right" aria-hidden="true"></i>
                قبلی
            </a>
            <?php else: ?>
            <span class="blog-page-btn blog-page-btn--disabled" aria-disabled="true">
                <i class="icon icon--sm" data-lucide="chevron-right" aria-hidden="true"></i>
                قبلی
            </span>
            <?php endif; ?>
            <span class="blog-page-info">صفحه <?= famo_blog_fa_digits($curPage) ?> از <?= famo_blog_fa_digits($totPages) ?></span>
            <?php if ($curPage < $totPages): ?>
            <a href="<?= $basePg . $sep ?>page=<?= $curPage + 1 ?>" class="blog-page-btn">
                بعدی
                <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
            </a>
            <?php else: ?>
            <span class="blog-page-btn blog-page-btn--disabled" aria-disabled="true">
                بعدی
                <i class="icon icon--sm" data-lucide="chevron-left" aria-hidden="true"></i>
            </span>
            <?php endif; ?>
<?php endif; ?>
        </nav>
    </div>
</section>
</main>

<!-- Footer -->
<?php include __DIR__ . '/../layouts/footer.php'; ?>

<script type="module" src="<?= htmlspecialchars(famo_local_asset('assets/js/blog.js', $base), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>
</html>
