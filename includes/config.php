<?php
/**
 * config.php — the ONLY file you need to edit when moving between
 * XAMPP (local) and your web host (live).
 */

// ---- Database connection ----------------------------------------
// XAMPP defaults: host "localhost", user "root", empty password.
// On your web host, copy these 4 values from the host's MySQL page.
define('DB_HOST', 'localhost');
define('DB_NAME', 'uniquevoip');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Site settings ------------------------------------------------
define('SITE_NAME', 'Unique VoIP');
define('SITE_TAGLINE', 'Simplifying Technical Support');

// Shows the demo login accounts on the login page.
// Set to false before going live (see deployment guide).
define('DEMO_MODE', true);

// Time zone used to display dates.
date_default_timezone_set('America/Los_Angeles');
