<?php

/**
 * WordPress looks for wp-config.php one level above its installation.
 * Edit config.php in the project root to configure the site.
 */
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/config.php';
require_once ABSPATH . 'wp-settings.php';
