<?php
// Copy this file to config.local.php on the server and fill in the database your host gave you.
// config.local.php is never committed (see .gitignore) and is blocked from the web (see .htaccess).
return [
    'host' => 'localhost',        // often "localhost" on shared hosting
    'port' => '3306',
    'name' => 'cpaneluser_steady', // the database you created in the control panel
    'user' => 'cpaneluser_steady', // a database user with all privileges on that database
    'pass' => 'change-me',
];
