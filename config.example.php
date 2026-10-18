<?php

// Copy this file to config.php, then replace every placeholder locally.
// Never commit config.php or production credentials.

define('TDHOST_API_URL', 'https://your-vps-provider.example/api/v1/cloudvps/');
define('TDHOST_API_TOKEN', '');

define('AGENCY_API_URL', 'https://your-agency-provider.example/api/agency');
define('AGENCY_API_TOKEN', '');

define('username', 'vynx_user');
define('database', 'vynx');
define('password', 'CHANGE_ME');

// AES-256-CBC requires a 32-byte key and a 16-byte IV.
// Generate private random values for each environment.
define('AES_KEY', 'CHANGE_TO_A_PRIVATE_32_BYTE_KEY_');
define('AES_IV', 'CHANGE_TO_16BYTE');
