<?php
/* Session-based authentication */

function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    $user = null;
    if (!empty($_SESSION['user_id'])) {
        $s = db()->prepare('SELECT id,name,email,phone,role FROM users WHERE id = ?');
        $s->execute([(int)$_SESSION['user_id']]);
        $user = $s->fetch() ?: null;
        if (!$user) unset($_SESSION['user_id']);
    }
    return $user;
}

function login_user(int $id): void
{
    session_regenerate_id(true);          // prevents session fixation
    $_SESSION['user_id'] = $id;
    unset($_SESSION['csrf'], $_SESSION['fails'], $_SESSION['lock_until']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    session_start();                      // fresh session so we can show a flash message
    session_regenerate_id(true);
}

/** Send guests to the login page and come back to $returnTo afterwards. */
function require_login(string $returnTo = 'index.php'): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['next'] = $returnTo;
        flash('info', 'Please log in to continue.');
        redirect('login.php');
    }
    return $u;
}

function require_admin(): array
{
    $u = require_login('admin/index.php');
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        exit('403 – Admins only.');
    }
    return $u;
}

/** Only allow redirects to our own simple pages (no open redirect). */
function safe_next(?string $next): string
{
    if ($next && preg_match('~^(admin/)?[a-z_]+\.php(\?[A-Za-z0-9_=&-]*)?$~', $next)) return $next;
    return 'index.php';
}
