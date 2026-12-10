<?php
declare(strict_types=1);

require_once __DIR__.'/Database.php';
require_once __DIR__.'/Matrix.php';
require_once __DIR__.'/Orders.php';

function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function decimal(int $value, int $places = 2): string
{
    $scale = 10 ** $places;
    return intdiv($value,$scale).'.'.str_pad((string) ($value % $scale),$places,'0',STR_PAD_LEFT);
}

function amount(string $value, int $places = 2): int
{
    if (!preg_match('/\A(\d{1,6})(?:\.(\d{1,'.$places.'}))?\z/', $value, $parts)) {
        throw new DomainException('Enter a valid decimal amount with up to '.$places.' places.');
    }
    return (int) $parts[1] * 10 ** $places + (int) str_pad($parts[2] ?? '',$places,'0');
}

function field(string $name, int $length = 140, bool $optional = false): string
{
    $value = $_POST[$name] ?? '';
    if (!is_string($value) || !mb_check_encoding($value,'UTF-8')) {
        throw new DomainException('Invalid input.');
    }
    $value = trim($value);
    if ((!$optional && $value === '') || mb_strlen($value) > $length || preg_match('/[\x00-\x1F\x7F]/u',$value)) {
        throw new DomainException('Check the required fields and their lengths.');
    }
    return $value;
}

function whole(mixed $value, int $min = 1, int $max = 2147483647): int
{
    $number = filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    if ($number === false) {
        throw new DomainException('Enter a whole number in the allowed range.');
    }
    return $number;
}

function url(string $page, array $args = []): string
{
    return '/?'.http_build_query(['page'=>$page] + $args);
}

function redirect(string $page, array $args = []): never
{
    header('Location: '.url($page,$args),true,303);
    exit;
}

function csrf(): string
{
    return '<input type="hidden" name="csrf" value="'.e($_SESSION['csrf']).'">';
}

function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'] = [$type,$message];
}

function admin(array $user): void
{
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        throw new DomainException('Administrator access is required.');
    }
}

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    $trustedProxy = in_array(strtolower(trim((string) getenv('RENDER'))), ['1', 'true'], true)
        || getenv('ORDERFORGE_TRUST_PROXY') === '1';
    if (!$trustedProxy) {
        return false;
    }
    $proto = strtolower(trim(explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
    return $proto === 'https';
}

function demo_readonly(): bool
{
    return in_array(strtolower(trim((string) getenv('ORDERFORGE_DEMO_READONLY'))), ['1', 'true', 'yes', 'on'], true);
}
