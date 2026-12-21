<?php

/*
Авторизация на уровне сессии. Здесь нет SQL и нет проверки пароля —
только «кто вошёл» и защита роутов. Проверка пароля и блокировка
перебора — в app/services/login.php.

Защита роута вызывается первой строкой контроллера или под-роутера:

    requireAdmin();
    requireCustomer();
*/

function loginUser(array $user): void
{
    // Новый ID сессии при входе — защита от фиксации сессии.
    session_regenerate_id(true);

    $_SESSION['auth'] = [
        'user_id' => (int)$user['id'],
        'email'   => (string)$user['email'],
        'role'    => (string)$user['role'],
        'name'    => (string)($user['name'] ?? ''),
    ];
}

function logoutUser(): void
{
    unset($_SESSION['auth'], $_SESSION['trip_draft']);
    session_regenerate_id(true);
}

function isLoggedIn(): bool
{
    return isset($_SESSION['auth']['user_id']);
}

function isAdmin(): bool
{
    return isLoggedIn() && ($_SESSION['auth']['role'] ?? '') === 'admin';
}

function isCustomer(): bool
{
    return isLoggedIn() && ($_SESSION['auth']['role'] ?? '') === 'user';
}

function currentUserId(): int
{
    return (int)($_SESSION['auth']['user_id'] ?? 0);
}

function currentUserEmail(): string
{
    return (string)($_SESSION['auth']['email'] ?? '');
}

function currentUserName(): string
{
    return (string)($_SESSION['auth']['name'] ?? '');
}

/*
После смены email адрес в сессии обновляется — иначе шапка
и currentUserEmail() показывали бы прежний до следующего входа.
*/
function setCurrentUserEmail(string $email): void
{
    if (isLoggedIn()) {
        $_SESSION['auth']['email'] = $email;
    }
}

function setCurrentUserName(string $name): void
{
    if (isLoggedIn()) {
        $_SESSION['auth']['name'] = $name;
    }
}

/*
Гость уходит на /login. Адрес, куда он шёл, запоминается,
и после входа его возвращают туда же.
*/
function requireAuth(): void
{
    if (isLoggedIn()) {
        return;
    }

    $requestPath = (string)parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
    $_SESSION['auth_return_to'] = ltrim($requestPath, '/');

    redirectTo('login');
}

function requireAdmin(): void
{
    requireAuth();

    if (!isAdmin()) {
        abort404();
    }
}

function requireCustomer(): void
{
    requireAuth();

    if (isAdmin()) {
        redirectTo('admin');
    }

    if (!isCustomer()) {
        abort404();
    }
}

/*
Запоминает внутренний адрес возврата с query-строкой (например, planner?trip=5
или planner?draft=1). requireAuth() остаётся прежней и сохраняет только путь.
*/
function rememberAuthReturnUrl(?string $pathWithQuery = null): void
{
    if ($pathWithQuery === null) {
        $uri   = (string)($_SERVER['REQUEST_URI'] ?? '');
        $path  = ltrim((string)parse_url($uri, PHP_URL_PATH), '/');
        $query = (string)parse_url($uri, PHP_URL_QUERY);
        $pathWithQuery = $query !== '' ? ($path . '?' . $query) : $path;
    } else {
        $pathWithQuery = ltrim($pathWithQuery, '/');
    }

    $_SESSION['auth_return_to'] = $pathWithQuery;
}

/*
Куда вести после входа или регистрации. Берётся только внутренний путь (и опциональный
query, пересобранный через parse_str/http_build_query): внешние адреса, //, \ и переносы
строк отбрасываются; redirectTo() всё равно подставляет HOST спереди. Роли не путаются.
*/
function pullAuthReturnPath(string $default): string
{
    $raw = (string)($_SESSION['auth_return_to'] ?? '');
    unset($_SESSION['auth_return_to']);

    if (
        $raw === ''
        || str_contains($raw, "\r")
        || str_contains($raw, "\n")
        || str_contains($raw, '\\')
        || str_contains($raw, '//')
    ) {
        return $default;
    }

    $parts    = explode('?', $raw, 2);
    $path     = ltrim($parts[0], '/');
    $rawQuery = $parts[1] ?? '';

    if ($path === '' || str_contains($path, '..') || !preg_match('#^[a-z0-9/_-]+$#i', $path)) {
        return $default;
    }

    if (($path === 'admin' || str_starts_with($path, 'admin/')) && !isAdmin()) {
        return $default;
    }

    if (($path === 'account' || str_starts_with($path, 'account/')) && isAdmin()) {
        return $default;
    }

    if ($rawQuery === '') {
        return $path;
    }

    parse_str($rawQuery, $queryParams);
    $cleanQuery = http_build_query($queryParams, '', '&', PHP_QUERY_RFC3986);

    return $cleanQuery !== '' ? ($path . '?' . $cleanQuery) : $path;
}
