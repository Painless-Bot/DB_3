<?php
/** .env 읽기. 앱 폴더의 .env 파일에서 KEY=값 줄을 읽는다 (없으면 서버 환경변수). */
defined('APP_ROOT') || exit;

function env($key, $default = null)
{
    static $vars = null;
    if ($vars === null) {
        $vars = [];
        $file = APP_ROOT . '/.env';
        if (is_file($file)) {
            foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
                $line = trim($line);
                if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                    continue;
                }
                [$k, $v] = explode('=', $line, 2);
                $v = trim($v);
                if (strlen($v) >= 2 && ($v[0] === '"' || $v[0] === "'") && substr($v, -1) === $v[0]) {
                    $v = substr($v, 1, -1);
                }
                $vars[trim($k)] = $v;
            }
        }
    }
    if (isset($vars[$key]) && $vars[$key] !== '') {
        return $vars[$key];
    }
    $e = getenv($key);
    return ($e !== false && $e !== '') ? $e : $default;
}
