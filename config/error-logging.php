<?php
declare(strict_types=1);

/**
 * Keep PHP diagnostics out of public responses and write them to private storage.
 * The storage directory has an .htaccess rule denying direct HTTP access.
 */
ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/../storage/php-error.log');
error_reporting(E_ALL);
