<?php

/**
 * Fallback entry point when mod_rewrite is unavailable or root index.php is accessed.
 * Redirects requests to the public/ directory in both local and production environments.
 */
$scriptDir = dirname(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/'));
$basePath = rtrim(str_replace(["\r", "\n"], '', $scriptDir), '/');
$target = $basePath.'/public/';

$query = str_replace(["\r", "\n"], '', $_SERVER['QUERY_STRING'] ?? '');
if ($query !== '') {
    $target .= '?'.$query;
}

header('Location: '.$target, true, 302);
exit;
