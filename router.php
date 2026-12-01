<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('~(?:^|/)(?:database|\.[^/]+)(?:/|$)|\.(?:sql|md|zip)$|/backend/(?:config|setup-admin)\.php$~i', $path)) {
    http_response_code(403);
    exit('Forbidden');
}
return false;
