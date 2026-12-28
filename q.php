<?php
declare(strict_types=1);

// No login, no PHP session, no JWT cookies. Matches public/r.php security posture.
header('Content-Type: text/html; charset=UTF-8');
header('Referrer-Policy: no-referrer');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('X-Content-Type-Options: nosniff');

require_once __DIR__ . '/config.php';

function q_e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function q_fa(string|int|float $text): string
{
    return strtr((string) $text, [
        '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
        '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        '-' => '−',
    ]);
}

function q_jalali_date(string $datetime): string
{
    $ymd = substr(trim($datetime), 0, 10);
    if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m) !== 1) {
        return $ymd !== '' ? $ymd : '—';
    }
    $gy = (int) $m[1];
    $gm = (int) $m[2];
    $gd = (int) $m[3];
    $gdm = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
    $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
    $days = 355666 + (365 * $gy) + intdiv($gy2 + 3, 4) - intdiv($gy2 + 99, 100) + intdiv($gy2 + 399, 400) + $gd + $gdm[$gm - 1];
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
    $months = ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'];
    return q_fa($jd) . ' ' . $months[$jm - 1] . ' ' . q_fa($jy);
}

function q_duration(int $seconds): string
{
    $seconds = max(0, $seconds);
    $m = intdiv($seconds, 60);
    $s = $seconds % 60;
    return q_fa(sprintf('%02d:%02d', $m, $s));
}

$token = trim((string) ($_GET['token'] ?? ''));
$statusCode = 200;
$errorState = null;
$result = null;

if ($token === '' || preg_match('/^[A-Za-z0-9_-]{32,64}$/', $token) !== 1) {
    $statusCode = 404;
    $errorState = 'not_found';
} elseif (!function_exists('curl_init')) {
    $statusCode = 503;
    $errorState = 'unavailable';
} else {
    $apiUrl = famo_internal_api_url() . '/public/practice-quizzes/' . rawurlencode($token);
    $headers = ['Accept: application/json'];
    $clientIp = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
    if ($clientIp !== '' && filter_var($clientIp, FILTER_VALIDATE_IP) !== false) {
        $headers[] = 'X-Forwarded-For: ' . $clientIp;
    }

    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_CONNECTTIMEOUT => 2,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS      => 0,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    $rawBody = curl_exec($ch);
    $curlErrno = curl_errno($ch);
    $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($rawBody === false || $curlErrno !== 0 || $httpStatus >= 500) {
        $statusCode = 503;
        $errorState = 'unavailable';
    } elseif ($httpStatus === 404) {
        $statusCode = 404;
        $errorState = 'not_found';
    } elseif ($httpStatus === 429) {
        $statusCode = 429;
        $errorState = 'rate_limited';
    } elseif ($httpStatus === 200) {
        $decoded = json_decode((string) $rawBody, true);
        if (is_array($decoded) && !empty($decoded['success']) && is_array($decoded['data'] ?? null)) {
            $result = $decoded['data'];
        } else {
            $statusCode = 503;
            $errorState = 'unavailable';
        }
    } else {
        $statusCode = 503;
        $errorState = 'unavailable';
    }
}

http_response_code($statusCode);
$pageTitle = $result
    ? 'کارنامه آزمون تمرینی ' . ($result['student']['name'] ?? '') . ' | آموزشگاه فامو'
    : 'کارنامه آزمون تمرینی | آموزشگاه فامو';
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title><?= q_e($pageTitle) ?></title>
  <style>
    @import url('https://cdn.jsdelivr.net/gh/rastikerdar/vazirmatn@v33.003/Vazirmatn-font-face.css');
    :root { --navy: #1f2e45; --gold: #b08d57; --bg: #f4f6fa; --card: #ffffff; --border: #e2e8f0; --muted: #64748b; --ok: #047857; --bad: #b91c1c; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Vazirmatn, Tahoma, sans-serif; background: var(--bg); color: #0f172a; padding: 24px 16px; }
    .wrap { max-width: 680px; margin: 0 auto; }
    .card { background: var(--card); border: 1px solid var(--border); border-radius: 20px; overflow: hidden; box-shadow: 0 12px 32px rgba(15, 23, 42, .06); }
    .hero { background: linear-gradient(135deg, #1f2e45 0%, #2f4363 100%); color: #fff; padding: 22px 24px; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap; }
    .brand { font-size: 12px; opacity: .82; margin-bottom: 4px; }
    .hero h1 { margin: 0; font-size: 20px; font-weight: 800; }
    .sub { font-size: 12px; opacity: .88; margin-top: 6px; }
    .score-pill { background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); border-radius: 14px; padding: 10px 18px; text-align: center; min-width: 110px; }
    .score-pill .num { font-size: 26px; font-weight: 900; direction: ltr; line-height: 1.1; }
    .score-pill .lbl { font-size: 11px; opacity: .85; margin-top: 2px; }
    .body { padding: 20px 24px 24px; }
    .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 18px; }
    .stat { border: 1px solid var(--border); border-radius: 12px; padding: 10px; text-align: center; background: #f8fafc; }
    .stat .val { font-size: 18px; font-weight: 800; }
    .stat .lbl { font-size: 11px; color: var(--muted); margin-top: 2px; }
    .stat.ok .val { color: var(--ok); }
    .stat.bad .val { color: var(--bad); }
    .recovery { background: #ecfdf5; border: 1px solid #a7f3d0; color: #065f46; border-radius: 12px; padding: 10px 14px; font-size: 13px; font-weight: 700; margin-bottom: 18px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th, td { padding: 10px 8px; border-bottom: 1px solid #f1f5f9; text-align: center; }
    th:first-child, td:first-child { text-align: right; font-weight: 700; }
    th { font-size: 11px; color: var(--muted); background: #f8fafc; }
    .foot { margin-top: 16px; font-size: 11px; color: var(--muted); text-align: center; }
    .msg { text-align: center; padding: 48px 24px; }
    .msg h1 { font-size: 20px; margin: 0 0 8px; color: var(--navy); }
    .msg p { margin: 0; font-size: 14px; color: var(--muted); }
    @media (max-width: 520px) { .stats { grid-template-columns: repeat(2, 1fr); } .hero { padding: 18px; } .body { padding: 16px; } }
  </style>
</head>
<body>
  <div class="wrap">
    <div class="card">
      <?php if ($result === null): ?>
        <div class="msg">
          <?php if ($errorState === 'rate_limited'): ?>
            <h1>تعداد درخواست‌ها زیاد است</h1>
            <p>لطفاً چند لحظه صبر کنید و دوباره لینک را باز کنید.</p>
          <?php elseif ($errorState === 'unavailable'): ?>
            <h1>سرویس موقتاً در دسترس نیست</h1>
            <p>لطفاً دقایقی دیگر مجدداً تلاش کنید.</p>
          <?php else: ?>
            <h1>لینک کارنامه نامعتبر یا منقضی است</h1>
            <p>این لینک ممکن است لغو شده باشد یا مدت اعتبار ۱۴ روزه‌ی آن پایان یافته باشد.</p>
          <?php endif; ?>
        </div>
      <?php else:
        $pct = (float) ($result['percentage'] ?? 0);
        $student = $result['student'] ?? [];
        $meta = [];
        if (!empty($student['grade'])) $meta[] = 'پایه ' . q_fa((int) $student['grade']);
        if (!empty($student['field'])) $meta[] = (string) $student['field'];
        $recovered = (int) ($result['recovered_count'] ?? 0);
        $prevIssues = (int) ($result['previous_issue_count'] ?? 0);
        $duration = isset($result['duration_seconds']) && $result['duration_seconds'] !== null
            ? q_duration((int) $result['duration_seconds'])
            : '—';
      ?>
        <div class="hero">
          <div>
            <div class="brand">آموزشگاه فامو · کارنامه آزمون تمرینی دفترچه</div>
            <h1><?= q_e($student['name'] ?? 'دانش‌آموز') ?></h1>
            <div class="sub">
              <?= q_e($result['title'] ?? 'آزمون تمرینی') ?>
              <?php if ($meta !== []): ?> · <?= q_e(implode(' ', $meta)) ?><?php endif; ?>
              <br>
              <?= q_e(q_jalali_date((string) ($result['completed_at'] ?? ''))) ?> · مدت: <?= q_e($duration) ?>
            </div>
          </div>
          <div class="score-pill">
            <div class="num"><?= q_e(q_fa(number_format($pct, 1))) ?>%</div>
            <div class="lbl">درصد با نمره منفی</div>
          </div>
        </div>

        <div class="body">
          <div class="stats">
            <div class="stat"><div class="val"><?= q_e(q_fa((int) ($result['total_questions'] ?? 0))) ?></div><div class="lbl">کل سؤال‌ها</div></div>
            <div class="stat ok"><div class="val"><?= q_e(q_fa((int) ($result['correct_count'] ?? 0))) ?></div><div class="lbl">درست</div></div>
            <div class="stat bad"><div class="val"><?= q_e(q_fa((int) ($result['wrong_count'] ?? 0))) ?></div><div class="lbl">غلط</div></div>
            <div class="stat"><div class="val"><?= q_e(q_fa((int) ($result['blank_count'] ?? 0))) ?></div><div class="lbl">نزده</div></div>
          </div>

          <?php if ($prevIssues > 0): ?>
            <div class="recovery">
              بهبود از روی دفترچه: <?= q_e(q_fa($recovered)) ?> از <?= q_e(q_fa($prevIssues)) ?> سؤال غلط/نزده‌ی قبلی این بار درست پاسخ داده شد.
            </div>
          <?php endif; ?>

          <?php if (!empty($result['subject_stats']) && is_array($result['subject_stats'])): ?>
            <table>
              <thead>
                <tr>
                  <th>درس</th>
                  <th>کل</th>
                  <th>درست</th>
                  <th>غلط</th>
                  <th>نزده</th>
                  <th>درصد</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($result['subject_stats'] as $sub): ?>
                  <tr>
                    <td><?= q_e($sub['lesson'] ?? '—') ?></td>
                    <td><?= q_e(q_fa((int) ($sub['total'] ?? 0))) ?></td>
                    <td style="color:var(--ok);font-weight:700;"><?= q_e(q_fa((int) ($sub['correct'] ?? 0))) ?></td>
                    <td style="color:var(--bad);font-weight:700;"><?= q_e(q_fa((int) ($sub['wrong'] ?? 0))) ?></td>
                    <td><?= q_e(q_fa((int) ($sub['blank'] ?? 0))) ?></td>
                    <td dir="ltr" style="font-weight:800;"><?= q_e(q_fa(number_format((float) ($sub['percentage'] ?? 0), 1))) ?>%</td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php endif; ?>

          <div class="foot">این لینک صرفاً برای مشاهده خلاصه کارنامه آزمون تمرینی توسط پشتیبان/والدین ایجاد شده و بدون ورود به حساب کاربری قابل نمایش است.</div>
        </div>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
