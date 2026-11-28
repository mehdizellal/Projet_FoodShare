<?php
declare(strict_types=1);

/** Routeur du serveur de développement PHP ; Apache utilise les .htaccess. */
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$segments=[];
foreach(explode('/',str_replace('\\','/',$path)) as $segment){
    if($segment===''||$segment==='.')continue;
    if($segment==='..')array_pop($segments);else $segments[]=$segment;
}
$path='/'.implode('/',$segments);
if (preg_match('~^/(?:config|data|database|tests|includes|storage|vendor|docs|Microsoft|\.git|\.codex|\.agents|\.aws)(?:/|$)|(?:^|/)(?:\.env(?:\.[^/]*)?|README\.md|AGENTS\.md|router\.php|composer\.(?:json|lock))$~i', $path)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Accès interdit.';
    return true;
}
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('X-Frame-Options: SAMEORIGIN');
return false;
