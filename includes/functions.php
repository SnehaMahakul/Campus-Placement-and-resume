<?php

if (session_status() === PHP_SESSION_NONE) {
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/**
 * Escape HTML special characters safely.
 */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['user']);
}

function current_user(): array
{
    return $_SESSION['user'] ?? [];
}

function is_staff(): bool
{
    return in_array(current_user()['role'] ?? '', ['admin', 'recruiter'], true);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_staff(): void
{
    require_login();
    if (!is_staff()) {
        http_response_code(403);
        exit('Access denied. Recruiter/admin access required.');
    }
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

/**
 * Return or generate the per-session CSRF token.
 */
function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Render a hidden CSRF input field for HTML forms.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Validate the submitted CSRF token on POST requests.
 */
function verify_csrf(): bool
{
    $submitted = (string) ($_POST['csrf_token'] ?? '');
    $expected = (string) ($_SESSION['csrf_token'] ?? '');
    return $submitted !== '' && $expected !== '' && hash_equals($expected, $submitted);
}

/**
 * Require a valid CSRF token or redirect back with an error flash.
 */
function require_csrf(string $fallbackUrl = 'dashboard.php'): void
{
    if (!verify_csrf()) {
        flash('Invalid or expired form session. Please try again.', 'error');
        redirect($fallbackUrl);
    }
}

/**
 * Known ATS skills dictionary used across resume parsing and drive matching.
 */
function ats_skill_dictionary(): array
{
    return [
        'php', 'mysql', 'postgresql', 'sql', 'nosql', 'mongodb', 'sqlite',
        'html', 'css', 'javascript', 'typescript', 'react', 'angular', 'vue',
        'node.js', 'express', 'django', 'flask', 'laravel', 'spring boot',
        'python', 'java', 'c', 'c++', 'c#', '.net', 'go', 'rust',
        'git', 'github', 'docker', 'kubernetes', 'aws', 'azure', 'gcp', 'linux',
        'rest api', 'graphql', 'oop', 'data structures', 'algorithms', 'dbms',
        'operating systems', 'computer networks', 'software engineering',
        'machine learning', 'deep learning', 'data analysis', 'power bi', 'tableau',
        'excel', 'cloud', 'cybersecurity', 'testing', 'agile',
        'communication', 'problem solving', 'leadership', 'teamwork',
    ];
}

/**
 * Extract recognized ATS skills/keywords from free-form text.
 */
function parse_resume_keywords(string $text): array
{
    $lower = strtolower($text);
    $found = [];
    foreach (ats_skill_dictionary() as $skill) {
        if (preg_match('/(?<![a-z0-9])' . preg_quote($skill, '/') . '(?![a-z0-9])/i', $lower)) {
            $found[] = $skill;
        }
    }
    return array_values(array_unique($found));
}

/**
 * Pure-PHP PDF text extraction fallback when Composer vendor/autoload is unavailable.
 */
function extract_pdf_text_fallback(string $filePath): string
{
    $raw = @file_get_contents($filePath);
    if ($raw === false || $raw === '') {
        return '';
    }

    $chunks = [];
    if (preg_match_all('/stream[\r\n]+(.*?)[\r\n]*endstream/s', $raw, $matches)) {
        foreach ($matches[1] as $stream) {
            $decoded = @gzuncompress($stream);
            if ($decoded === false) {
                $decoded = @gzinflate($stream);
            }
            $source = $decoded !== false ? $decoded : $stream;
            $chunks[] = extract_pdf_text_operators($source);
        }
    }

    // Also inspect uncompressed top-level text blocks if streams yielded little text.
    $text = trim(preg_replace('/\s+/', ' ', implode(' ', $chunks)));
    if ($text === '') {
        $text = trim(preg_replace('/\s+/', ' ', extract_pdf_text_operators($raw)));
    }
    return $text;
}

/**
 * Extract literal strings from PDF BT...ET blocks and Tj/TJ operators.
 */
function extract_pdf_text_operators(string $content): string
{
    $out = [];
    if (preg_match_all('/BT(.*?)ET/s', $content, $blocks)) {
        $targets = $blocks[1];
    } else {
        $targets = [$content];
    }

    foreach ($targets as $block) {
        if (preg_match_all('/\(((?:\\\\.|[^\\\\()])*)\)/s', $block, $strings)) {
            foreach ($strings[1] as $s) {
                $unescaped = strtr($s, [
                    '\\(' => '(',
                    '\\)' => ')',
                    '\\\\' => '\\',
                    '\\n' => ' ',
                    '\\r' => ' ',
                    '\\t' => ' ',
                ]);
                $clean = preg_replace('/[^\x20-\x7E]/', ' ', $unescaped);
                if (trim($clean) !== '') {
                    $out[] = trim($clean);
                }
            }
        }
    }
    return implode(' ', $out);
}

/**
 * Compute ATS keyword match score between a drive description/role and a student's resume.
 *
 * @return array{score:int|null, matched:string[], missing:string[], target:string[]}
 */
function compute_ats_match(string $driveText, array $resumeKeywords, string $resumeText = ''): array
{
    $targetSkills = parse_resume_keywords($driveText);
    $normalizedResume = array_map('strtolower', array_filter(array_map('trim', $resumeKeywords)));
    if ($resumeText !== '') {
        $normalizedResume = array_values(array_unique(array_merge($normalizedResume, parse_resume_keywords($resumeText))));
    }

    if (!$targetSkills) {
        return [
            'score' => count($normalizedResume) > 0 ? 100 : null,
            'matched' => $normalizedResume,
            'missing' => [],
            'target' => [],
        ];
    }

    $matched = array_values(array_intersect($targetSkills, $normalizedResume));
    $missing = array_values(array_diff($targetSkills, $normalizedResume));
    $score = (int) round((count($matched) / count($targetSkills)) * 100);

    return [
        'score' => $score,
        'matched' => $matched,
        'missing' => $missing,
        'target' => $targetSkills,
    ];
}

/**
 * Check whether a student meets a placement drive's eligibility criteria.
 */
function student_is_eligible(array $student, array $drive): bool
{
    return count(student_eligibility_issues($student, $drive)) === 0;
}

/**
 * Return human-readable reasons why a student is ineligible for a drive (empty if eligible).
 */
function student_eligibility_issues(array $student, array $drive): array
{
    $issues = [];
    $studentCgpa = (float) ($student['cgpa'] ?? 0);
    $minCgpa = (float) ($drive['min_cgpa'] ?? 0);
    if ($studentCgpa < $minCgpa) {
        $issues[] = 'Requires CGPA ' . number_format($minCgpa, 2) . '+';
    }
    if (!empty($drive['graduation_year']) && (int) ($student['graduation_year'] ?? 0) !== (int) $drive['graduation_year']) {
        $issues[] = 'Batch ' . (int) $drive['graduation_year'] . ' only';
    }
    if (!empty($drive['eligible_branch'])) {
        $branches = array_map('trim', explode(',', strtolower($drive['eligible_branch'])));
        if (!in_array(strtolower((string) ($student['branch'] ?? '')), $branches, true)) {
            $issues[] = 'Branch: ' . $drive['eligible_branch'];
        }
    }
    return $issues;
}

/**
 * Map application, round, and offer statuses to semantic CSS pill classes.
 */
function status_badge_class(string $status): string
{
    return match ($status) {
        'Selected', 'Offer Released', 'Cleared', 'Accepted' => 'pill-success',
        'Shortlisted', 'Applied' => 'pill-info',
        'Pending' => 'pill-warning',
        'Rejected', 'Declined', 'Withdrawn' => 'pill-danger',
        default => 'pill-neutral',
    };
}
