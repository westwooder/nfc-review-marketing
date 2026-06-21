<?php
// ==================================================================
// Configuration — edit the values in this section after uploading.
// On Freehostia: create a MySQL database in the control panel, then
// paste the database name / user / password / host below.
// ==================================================================

return [
    // ---- MySQL database (from Freehostia control panel) ----
    'db' => [
        'host'    => 'mysql.freehostia.com', // Freehostia usually gives a host like this; check your panel
        'name'    => 'your_db_name',         // e.g. abc12345_dianping
        'user'    => 'your_db_user',          // e.g. abc12345_dp
        'pass'    => 'your_db_password',
        'charset' => 'utf8mb4',
    ],

    // ---- Admin login (auto-created on first run) ----
    'admin' => [
        'username' => 'admin',
        'password' => 'change-this-password', // change before going live
    ],

    // ---- Base URL used to build NFC short links & QR codes ----
    // Leave empty to auto-detect from the request (recommended).
    // Override only if behind a proxy or the auto-detected value is wrong.
    // Example: 'https://yourdomain.com'  (NO trailing slash)
    'base_url' => '',

    // Secret used to sign the session. Change to any random string.
    'secret_key' => 'CHANGE-THIS-TO-A-RANDOM-STRING',
];
