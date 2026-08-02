<?php

if (count(get_included_files()) === 1) {
    http_response_code(403);
    exit('Direct access not permitted.');
}

define('DB_PATH', __DIR__ . '/database/spotlight.db');

define('USE_MOCK_OAUTH', false);

define('GTA_WORLD_CLIENT_ID', '200');
define('GTA_WORLD_CLIENT_SECRET', 'fj3E9UsvGfJQSlYRKJ5yjAuwYwd0sE7ZwzxuNP0C');
define('GTA_WORLD_REDIRECT_URI', 'https://www.spotlight-awards.com/oauth');

define('GTA_WORLD_OAUTH_AUTHORIZE', 'https://ucp.gta.world/oauth/authorize');
define('GTA_WORLD_OAUTH_TOKEN', 'https://ucp.gta.world/oauth/token');
define('GTA_WORLD_OAUTH_USERINFO', 'https://ucp.gta.world/api/user');

define('FLEECA_API_ENABLED', true);
define('FLEECA_MODE', 1); 
define('FLEECA_ROUTING_NUMBER', '030156723'); 
define('FLEECA_API_KEY', 'ffc4c02dcd573a66734d1234ae922e4fa7a7e34205c8dfd2d51e615a568d9d86'); 
define('FLEECA_CREATE_PAYMENT_URL', 'https://banking.gta.world/api/v2/payment'); 
define('FLEECA_GET_PAYMENT_URL', 'https://banking.gta.world/api/v2/payments'); 
define('REREVIEW_FEE_AMOUNT', 10000.00); 

define('SPOTLIGHT_FORUM_LINK', 'https://forum.gta.world/en/topic/160222-%CB%97%CB%8F%CB%8B-%E2%98%85-%CB%8E%CB%8A%CB%97-spotlight-awards-%CB%97%CB%8F%CB%8B-%E2%98%85-%CB%8E%CB%8A%CB%97-putting-others-in-the-spotlight/');

$config_admins = [
    'fdimaso',      
    'ROZE',
    'afragola',
    'SpotlightBoss',
    'Admin_Test'
];

$config_admin_characters = [
    'Laura Roze',
    'Damien Banks',
    'afragola',
    'fdimaso',
    'ROZE'
];

if (session_status() === PHP_SESSION_NONE) {
    
    ini_set('session.cookie_lifetime', 604800);
    ini_set('session.gc_maxlifetime', 604800);
    session_start();
}
