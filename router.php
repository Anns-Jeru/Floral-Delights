<?php
/**
 * Router for PHP's built-in development server:
 *     php -S localhost:8000 router.php
 * Blocks direct web access to private folders/files (Apache uses the .htaccess files instead).
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '/';
if (preg_match('~^/(storage|includes)/|^/(config\.php|router\.php|README\.md)$~i', $path)
    || preg_match('~^/images/uploads/.*\.(php|phtml|phar)$~i', $path)) {
    http_response_code(403);
    echo '403 Forbidden';
    return true;
}
return false;   // serve everything else normally
