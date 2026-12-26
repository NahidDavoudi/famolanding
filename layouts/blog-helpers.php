<?php
declare(strict_types=1);

/**
 * Shared helpers for public blog SSR pages (blog.php, post.php).
 */

function famo_blog_safe_url(string $url): string
{
    $trimmed = trim($url);
    if ($trimmed === '') {
        return '';
    }
    if (
        str_starts_with($trimmed, 'https://') ||
        str_starts_with($trimmed, 'http://') ||
        (str_starts_with($trimmed, '/') && !str_starts_with($trimmed, '//'))
    ) {
        return $trimmed;
    }
    return '';
}

function famo_blog_fa_digits(string|int $value): string
{
    return strtr((string) $value, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
    ]);
}

function famo_blog_fa_number(int|float|string|null $value): string
{
    $num = (int) ($value ?? 0);
    return famo_blog_fa_digits(number_format($num));
}

function famo_blog_gregorian_to_jalali(int $gy, int $gm, int $gd): array
{
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = $gm > 2 ? $gy + 1 : $gy;
    $days = 355666 + (365 * $gy)
        + intdiv($gy2 + 3, 4)
        - intdiv($gy2 + 99, 100)
        + intdiv($gy2 + 399, 400)
        + $gd + $gdm[$gm - 1];
    $jy = -1595 + (33 * intdiv($days, 12053));
    $days %= 12053;
    $jy += 4 * intdiv($days, 1461);
    $days %= 1461;
    if ($days > 365) {
        $jy += intdiv($days - 1, 365);
        $days = ($days - 1) % 365;
    }
    if ($days < 186) {
        $jm = 1 + intdiv($days, 31);
        $jd = 1 + ($days % 31);
    } else {
        $jm = 7 + intdiv($days - 186, 30);
        $jd = 1 + (($days - 186) % 30);
    }
    return [$jy, $jm, $jd];
}

function famo_blog_format_date(?string $dateStr): string
{
    if ($dateStr === null || trim($dateStr) === '') {
        return '-';
    }
    $dateOnly = explode(' ', trim($dateStr))[0];
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $dateOnly, $m) !== 1) {
        return $dateOnly;
    }
    $months = [
        1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
        4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
        7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
        10 => 'دی', 11 => 'بهمن', 12 => 'اسفند',
    ];
    [$jy, $jm, $jd] = famo_blog_gregorian_to_jalali((int) $m[1], (int) $m[2], (int) $m[3]);
    $monthName = $months[$jm] ?? '';
    return famo_blog_fa_digits($jd) . ' ' . $monthName . ' ' . famo_blog_fa_digits($jy);
}
