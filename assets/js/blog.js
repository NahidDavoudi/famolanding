// blog.js - Blog module (pages/blog.php, pages/post.php)
import { formatJalaliLong } from './jalali.js';
import API, { onReady } from './api.js';

const SITE_URL = ((window.APP_CONFIG && window.APP_CONFIG.publicUrl) || window.location.origin).replace(/\/+$/, '');

// Categories loaded from API
let BLOG_CATEGORIES = [];

// ---------- Helpers ----------
function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function safeUrl(value) {
    const trimmed = String(value ?? '').trim();
    if (!trimmed) return '';
    if (
        trimmed.startsWith('https://') ||
        trimmed.startsWith('http://') ||
        (trimmed.startsWith('/') && !trimmed.startsWith('//'))
    ) {
        return trimmed;
    }
    return '';
}

function svgIcon(name, cls = '') {
    const c = cls ? ` ${cls}` : '';
    const icon = window.famoLucideName ? window.famoLucideName(name) : name.replace(/^icon-/, '');
    return `<i class="icon${c}" data-lucide="${escapeHtml(icon)}" aria-hidden="true"></i>`;
}

function categoryIcon(name) {
    const cat = BLOG_CATEGORIES.find(c => c.name === name || c.slug === name);
    return cat ? cat.icon : 'icon-file';
}

function faNum(value) {
    return Number(value || 0).toLocaleString('fa-IR');
}

function formatPostDate(dateStr) {
    if (!dateStr) return '-';
    const dateOnly = String(dateStr).split(' ')[0];
    return formatJalaliLong(dateOnly);
}

function getParam(name) {
    return new URLSearchParams(window.location.search).get(name);
}

function catPath(category) {
    return `/blog/?category=${encodeURIComponent(category)}`;
}

function postPath(slug) {
    return `/blog/${encodeURIComponent(slug)}/`;
}

function getPostSlug() {
    const match = (window.location.pathname || '').match(/^\/blog\/([^/]+)\/?$/i);
    if (match && match[1]) {
        try {
            return decodeURIComponent(match[1]);
        } catch {
            return match[1];
        }
    }
    return getParam('slug');
}

function renderSkeletons() {
    const container = document.getElementById('postsContainer');
    if (!container) return;
    const card = `
        <div class="blog-skeleton-card" aria-hidden="true">
            <div class="blog-skeleton-media"></div>
            <div class="blog-skeleton-body">
                <div class="blog-skeleton-line" style="width: 45%"></div>
                <div class="blog-skeleton-line" style="width: 90%; height: 1.15rem"></div>
                <div class="blog-skeleton-line" style="width: 72%"></div>
                <div class="blog-skeleton-line" style="width: 55%"></div>
            </div>
        </div>
    `;
    container.innerHTML = card.repeat(6);
}

// ---------- Load Categories ----------
async function loadCategories() {
    try {
        const result = await API.get('/public/blog/categories');
        const list = Array.isArray(result.data)
            ? result.data
            : Array.isArray(result.data?.categories)
                ? result.data.categories
                : null;
        if (list) {
            BLOG_CATEGORIES = list.map(c => ({
                id: c.id,
                name: c.name,
                slug: c.slug,
                icon: c.icon || 'icon-file',
                color: c.color || '#445D84',
                description: c.description,
                postCount: c.post_count,
            }));
            return true;
        }
    } catch (error) {
        console.error('[blog.js] Error loading categories:', error);
    }
    BLOG_CATEGORIES = [
        { name: 'روش مطالعه', slug: 'study-methods', icon: 'icon-book', color: '#445D84' },
        { name: 'برنامه‌ریزی و مدیریت زمان', slug: 'planning', icon: 'icon-calendar', color: '#445D84' },
        { name: 'آرامش و تمرکز', slug: 'calm-and-focus', icon: 'icon-star', color: '#8B786D' },
        { name: 'ریاضی', slug: 'math', icon: 'icon-school', color: '#445D84' },
    ];
    return false;
}

// ---------- Rendering ----------
function renderPostCard(post) {
    const title = escapeHtml(post.title || '');
    const excerpt = escapeHtml(post.excerpt || '');
    const categoryName = String(post.category_name || post.category || '').trim();
    const authorName = String(post.author_name || '').trim();
    const coverSrc = safeUrl(post.cover_image);

    const media = coverSrc
        ? `<img src="${escapeHtml(coverSrc)}" alt="تصویر شاخص: ${title}" loading="lazy" decoding="async" class="blog-card__img">`
        : `<div class="blog-card__placeholder" aria-hidden="true">
               ${svgIcon(categoryIcon(categoryName))}
           </div>`;

    const badge = categoryName
        ? `<span class="blog-card__badge">${escapeHtml(categoryName)}</span>`
        : '';

    const authorHtml = authorName
        ? `${svgIcon('icon-user', 'icon--sm')} ${escapeHtml(authorName)}`
        : '';

    return `
        <article class="blog-card">
            <a href="${postPath(post.slug)}" class="blog-card__link">
                <div class="blog-card__media">
                    ${media}
                    ${badge}
                </div>
                <div class="blog-card__body">
                    <div class="blog-card__meta">
                        <span class="blog-card__meta-item">
                            ${svgIcon('icon-calendar', 'icon--sm')}
                            ${escapeHtml(formatPostDate(post.published_at))}
                        </span>
                        <span class="blog-card__meta-item">
                            ${svgIcon('icon-eye', 'icon--sm')}
                            ${escapeHtml(faNum(post.views))} بازدید
                        </span>
                    </div>
                    <h3 class="blog-card__title">${title}</h3>
                    ${excerpt ? `<p class="blog-card__excerpt">${excerpt}</p>` : ''}
                    <div class="blog-card__footer">
                        <span class="blog-card__author">${authorHtml}</span>
                        <span class="blog-card__cta">
                            ادامه مطلب
                            ${svgIcon('icon-chevron-left', 'icon--sm')}
                        </span>
                    </div>
                </div>
            </a>
        </article>
    `;
}

function renderPagination(pagination, category = '') {
    const el = document.getElementById('pagination');
    if (!el) return;

    const page = Number(pagination?.page || 1);
    const totalPages = Number(pagination?.total_pages || 1);
    if (totalPages <= 1) {
        el.innerHTML = '';
        return;
    }

    const baseUrl = category ? catPath(category) : '/blog/';
    const toUrl = (p) => baseUrl + (baseUrl.includes('?') ? '&' : '?') + `page=${p}`;

    const prev = page > 1
        ? `<a href="${toUrl(page - 1)}" data-page="${page - 1}" class="blog-page-btn">
               ${svgIcon('icon-chevron-right', 'icon--sm')} قبلی
           </a>`
        : `<span class="blog-page-btn blog-page-btn--disabled" aria-disabled="true">
               ${svgIcon('icon-chevron-right', 'icon--sm')} قبلی
           </span>`;

    const next = page < totalPages
        ? `<a href="${toUrl(page + 1)}" data-page="${page + 1}" class="blog-page-btn">
               بعدی ${svgIcon('icon-chevron-left', 'icon--sm')}
           </a>`
        : `<span class="blog-page-btn blog-page-btn--disabled" aria-disabled="true">
               بعدی ${svgIcon('icon-chevron-left', 'icon--sm')}
           </span>`;

    el.innerHTML = `
        ${prev}
        <span class="blog-page-info">صفحه ${escapeHtml(faNum(page))} از ${escapeHtml(faNum(totalPages))}</span>
        ${next}
    `;
    if (window.refreshLucideIcons) window.refreshLucideIcons(el);

    if (document.body.dataset.page === 'blog-index') {
        el.querySelectorAll('a[data-page]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const targetPage = Math.max(1, parseInt(link.dataset.page || '1', 10));
                const url = toUrl(targetPage);
                history.pushState({ category, page: targetPage }, '', url);
                loadPostList(
                    category ? 'get_posts_by_category' : 'get_posts',
                    category ? { category, page: targetPage } : { page: targetPage },
                    category,
                    false
                );
                window.scrollTo({ top: 0, behavior: 'smooth' });
            });
        });
    }
}

function renderCategoryBadges(activeCategory = '') {
    const holder = document.getElementById('categoryFilters');
    if (!holder) return;

    const isIndexPage = document.body.dataset.page === 'blog-index';
    const base = 'blog-filter-chip';
    const on = 'blog-filter-chip--active';

    const all = isIndexPage
        ? `<button type="button" data-category="" class="${base}${activeCategory ? '' : ` ${on}`}">همه</button>`
        : `<a href="/blog/" class="${base}${activeCategory ? '' : ` ${on}`}">همه</a>`;

    holder.innerHTML = all + BLOG_CATEGORIES.map(cat => {
        const active = activeCategory && (cat.slug === activeCategory || cat.name === activeCategory);
        const v = cat.slug || cat.name;
        const cls = `${base}${active ? ` ${on}` : ''}`;
        return isIndexPage
            ? `<button type="button" data-category="${escapeHtml(v)}" class="${cls}">${escapeHtml(cat.name)}</button>`
            : `<a href="${catPath(v)}" class="${cls}">${escapeHtml(cat.name)}</a>`;
    }).join('');

    if (!isIndexPage) return;
    holder.querySelectorAll('button[data-category]').forEach(btn => {
        btn.addEventListener('click', () => filterPostsByCategory(btn.dataset.category || ''));
    });
}

// ---------- Loaders ----------
async function loadPostList(action, params, category = '', isInitial = false) {
    const container = document.getElementById('postsContainer');
    if (!container) return;

    const preserveFallback = isInitial && container.dataset.hasFallback === '1';
    if (!preserveFallback) {
        renderSkeletons();
    }

    try {
        let result;
        if (action === 'get_posts') {
            result = await API.get(`/public/blog/posts?page=${params.page || 1}`);
        } else {
            result = await API.get(`/public/blog/categories/${encodeURIComponent(params.category)}/posts?page=${params.page || 1}`);
        }

        const posts = result.data?.posts || [];
        const paginationData = result.pagination || { page: params.page || 1, total_pages: 1 };

        if (posts.length === 0) {
            if (!preserveFallback) {
                container.innerHTML = '<div class="blog-empty"><p>در حال حاضر مقاله‌ای در این دسته‌بندی منتشر نشده است.</p></div>';
                renderPagination({ page: 1, total_pages: 1 }, category);
            }
            return;
        }

        container.innerHTML = posts.map(renderPostCard).join('');
        if (window.refreshLucideIcons) window.refreshLucideIcons(container);
        renderPagination(paginationData, category);
        container.classList.add('posts-loaded');
    } catch (error) {
        console.error('Error loading posts:', error);
        if (!preserveFallback) {
            container.innerHTML = '<div class="blog-empty"><p>خطا در بارگذاری مقالات. لطفاً دوباره تلاش کنید.</p></div>';
        }
    }
}

async function initBlogIndex() {
    await loadCategories();
    const page = Math.max(1, parseInt(getParam('page') || '1', 10));
    const category = getParam('category') || '';
    renderCategoryBadges(category);

    const container = document.getElementById('postsContainer');
    if (container && container.dataset.ssr === '1') {
        return;
    }

    loadPostList(
        category ? 'get_posts_by_category' : 'get_posts',
        category ? { category, page } : { page },
        category,
        true
    );
}

function filterPostsByCategory(category) {
    const container = document.getElementById('postsContainer');
    if (!container) return;

    const url = category ? catPath(category) : '/blog/';
    history.pushState({ category, page: 1 }, '', url);
    renderCategoryBadges(category);
    loadPostList(
        category ? 'get_posts_by_category' : 'get_posts',
        category ? { category, page: 1 } : { page: 1 },
        category,
        false
    );
}

function initBlogPost() {
    const slug = getPostSlug();
    const container = document.getElementById('postContainer');
    if (!container) return;

    if (container.dataset.ssr === '1' || container.dataset.notFound === '1') {
        return;
    }

    const preserveFallback = container.dataset.hasFallback === '1';

    if (!slug) {
        container.innerHTML = '<div class="blog-article p-8 text-center"><p class="text-gray-600">نشانی مقاله نامعتبر است.</p></div>';
        return;
    }

    API.get(`/public/blog/posts/${encodeURIComponent(slug)}`)
        .then(result => {
            const post = result.data?.post;

            if (!post) {
                container.innerHTML = `
                    <div class="blog-article p-8 sm:p-12 text-center">
                        <p class="text-5xl mb-4 font-bold text-[#E2D9C6]">۴۰۴</p>
                        <h1 class="text-2xl font-bold text-[#445D84] mb-3">مقاله مورد نظر یافت نشد</h1>
                        <p class="text-gray-600 mb-6">ممکن است این مقاله منتشر نشده یا آدرس آن تغییر کرده باشد.</p>
                        <a href="/blog/" class="blog-back-btn">
                            ${svgIcon('icon-arrow-right', 'icon--sm')} بازگشت به وبلاگ
                        </a>
                    </div>`;
                if (window.refreshLucideIcons) window.refreshLucideIcons(container);
                return;
            }

            renderPost(post);
        })
        .catch(err => {
            console.error('Error loading post:', err);
            if (!preserveFallback) {
                container.innerHTML = '<div class="blog-article p-8 text-center"><p class="text-gray-600">خطا در بارگذاری مقاله.</p></div>';
            }
        });
}

function renderPost(post) {
    const container = document.getElementById('postContainer');
    const title = escapeHtml(post.title || '');
    const categoryName = String(post.category_name || post.category || 'مقالات').trim();
    const categorySlug = String(post.category_slug || categoryName).trim();
    const authorName = String(post.author_name || '').trim();
    const coverSrc = safeUrl(post.cover_image);

    const cover = coverSrc
        ? `<div class="blog-article__cover">
               <img src="${escapeHtml(coverSrc)}" alt="تصویر شاخص: ${title}" decoding="async" fetchpriority="high" class="blog-article__cover-img">
           </div>`
        : '';

    const authorHtml = authorName
        ? `<span class="blog-article__author">${svgIcon('icon-user', 'icon--sm')} نویسنده: ${escapeHtml(authorName)}</span>`
        : '';

    container.innerHTML = `
        <nav aria-label="مسیر صفحه" class="blog-breadcrumb">
            <a href="/">${svgIcon('icon-home', 'icon--sm')} خانه</a>
            <span class="text-[#E2D9C6]">/</span>
            <a href="/blog/">وبلاگ</a>
            <span class="text-[#E2D9C6]">/</span>
            <a href="${catPath(categorySlug)}">${escapeHtml(categoryName)}</a>
            <span class="text-[#E2D9C6]">/</span>
            <span class="text-[#63534B]">${title}</span>
        </nav>

        <article class="blog-article">
            ${cover}
            <div class="blog-article__body">
                <div class="blog-article__meta">
                    <a href="${catPath(categorySlug)}" class="blog-article__meta-category">
                        ${escapeHtml(categoryName)}
                    </a>
                    ${authorHtml}
                    <span class="blog-article__meta-item">${svgIcon('icon-calendar', 'icon--sm')} ${escapeHtml(formatPostDate(post.published_at))}</span>
                    <span class="blog-article__meta-item">${svgIcon('icon-eye', 'icon--sm')} ${escapeHtml(faNum(post.views))} بازدید</span>
                </div>

                <h1 class="blog-article__title">${title}</h1>

                <div class="blog-content" id="postContent"></div>

                <div class="blog-article__footer">
                    <a href="/blog/" class="blog-back-btn">
                        ${svgIcon('icon-arrow-right', 'icon--sm')} همه مطالب
                    </a>
                    <a href="https://t.me/share/url?url=${encodeURIComponent(`${SITE_URL}${postPath(post.slug)}`)}&text=${encodeURIComponent(post.title || '')}"
                        target="_blank" rel="noopener noreferrer"
                        class="blog-share-btn" aria-label="اشتراک‌گذاری در تلگرام">
                        ${svgIcon('icon-telegram', 'icon--sm')}
                    </a>
                </div>
            </div>
        </article>
    `;
    if (window.refreshLucideIcons) window.refreshLucideIcons(container);

    const contentEl = document.getElementById('postContent');
    contentEl.innerHTML = post.content || '<p>محتوا به‌زودی تکمیل می‌شود.</p>';

    updatePostSEO(post);
}

function updatePostSEO(post) {
    const title = `${post.title} | وبلاگ آموزشگاه فامو`;
    const desc = post.meta_description || post.excerpt || '';
    const ogImage = safeUrl(post.cover_image) || `${SITE_URL}/assets/images/poster_hero.webp`;
    const canonical = `${SITE_URL}${postPath(post.slug)}`;
    const authorName = String(post.author_name || '').trim();

    document.title = title;

    const setMeta = (selector, attr, value) => {
        const el = document.querySelector(selector);
        if (el) el.setAttribute(attr, value);
    };
    setMeta('meta[name="description"]', 'content', desc);
    setMeta('link[rel="canonical"]', 'href', canonical);
    setMeta('meta[property="og:type"]', 'content', 'article');
    setMeta('meta[property="og:title"]', 'content', title);
    setMeta('meta[property="og:description"]', 'content', desc);
    setMeta('meta[property="og:image"]', 'content', ogImage);
    setMeta('meta[property="og:image:alt"]', 'content', post.title || title);
    setMeta('meta[property="og:url"]', 'content', canonical);
    setMeta('meta[name="twitter:title"]', 'content', title);
    setMeta('meta[name="twitter:description"]', 'content', desc);
    setMeta('meta[name="twitter:image"]', 'content', ogImage);
    setMeta('meta[name="twitter:image:alt"]', 'content', post.title || title);

    const schema = {
        '@context': 'https://schema.org',
        '@type': 'BlogPosting',
        '@id': `${canonical}#article`,
        headline: post.title,
        description: desc,
        image: ogImage,
        inLanguage: 'fa-IR',
        datePublished: post.published_at,
        dateModified: post.updated_at || post.published_at,
        author: authorName
            ? { '@type': 'Person', name: authorName }
            : { '@id': `${SITE_URL}/#organization` },
        publisher: {
            '@type': 'EducationalOrganization',
            '@id': `${SITE_URL}/#organization`,
            name: 'آموزشگاه فامو',
            logo: { '@type': 'ImageObject', url: `${SITE_URL}/assets/images/logo.png` },
        },
        mainEntityOfPage: { '@type': 'WebPage', '@id': `${canonical}#webpage` },
    };
    let tag = document.getElementById('blogPostingSchema');
    if (!tag) {
        tag = document.createElement('script');
        tag.type = 'application/ld+json';
        tag.id = 'blogPostingSchema';
        document.head.appendChild(tag);
    }
    tag.textContent = JSON.stringify(schema);
}

// ---------- Init ----------
const pageType = document.body.dataset.page;
if (pageType === 'blog-index') {
    initBlogIndex();
} else if (pageType === 'blog-post') {
    initBlogPost();
}

// Handle browser back/forward for category filter & pagination on blog index
window.addEventListener('popstate', (event) => {
    if (document.body.dataset.page === 'blog-index') {
        const category = event.state?.category ?? (getParam('category') || '');
        const page = event.state?.page ?? Math.max(1, parseInt(getParam('page') || '1', 10));
        renderCategoryBadges(category);
        loadPostList(
            category ? 'get_posts_by_category' : 'get_posts',
            category ? { category, page } : { page },
            category,
            false
        );
    }
});

// Mobile Menu Toggle
function initMobileMenu() {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const mobileMenu = document.getElementById('mobileMenu');

    if (mobileMenuBtn && mobileMenu) {
        mobileMenuBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            const isHidden = mobileMenu.classList.contains('hidden');
            mobileMenu.classList.toggle('hidden');
            mobileMenuBtn.innerHTML = isHidden
                ? svgIcon('icon-x', 'icon--lg')
                : svgIcon('icon-menu', 'icon--lg');
            mobileMenuBtn.setAttribute('aria-expanded', isHidden ? 'true' : 'false');
        });

        document.addEventListener('click', (e) => {
            if (!mobileMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                if (!mobileMenu.classList.contains('hidden')) {
                    mobileMenu.classList.add('hidden');
                    mobileMenuBtn.innerHTML = svgIcon('icon-menu', 'icon--lg');
                    mobileMenuBtn.setAttribute('aria-expanded', 'false');
                }
            }
        });
    }
}

onReady(initMobileMenu);

const copyrightYear = document.getElementById('copyright-year');
if (copyrightYear) {
    try {
        copyrightYear.textContent = new Date().toLocaleDateString('fa-IR', { year: 'numeric' });
    } catch (e) { }
}
