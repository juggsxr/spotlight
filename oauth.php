<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    Auth::logout();
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'select_character' && Auth::isLoggedIn()) {
    $selected_char = trim($_POST['character_name'] ?? '');
    if (!empty($selected_char)) {
        Auth::setActiveCharacter($selected_char);
    }
    $redirect = $_SESSION['redirect_after_login'] ?? $_SERVER['HTTP_REFERER'] ?? 'index.php';
    unset($_SESSION['redirect_after_login']);
    header("Location: " . $redirect);
    exit;
}

$redirect_to = isset($_SESSION['redirect_after_login']) ? $_SESSION['redirect_after_login'] : 'index.php';

if (USE_MOCK_OAUTH) {
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ucp_username'])) {
        $ucp_username = trim($_POST['ucp_username'] ?? '');
        if (!empty($ucp_username)) {
            
            $mock_role = $_POST['mock_role'] ?? 'user';

            $mock_chars = ['Damien Banks', 'Cornelius King', 'Leonard Tuccillo'];
            if (strcasecmp($ucp_username, 'ROZE') === 0) {
                $mock_chars = ['Elena Rostov', 'Marco Rossi'];
            }

            Auth::loginUser($ucp_username, $mock_chars);

            $db = Database::getConnection();
            $stmt = $db->prepare("UPDATE users SET role = :role WHERE ucp_username = :username");
            $stmt->execute(['role' => $mock_role, 'username' => $ucp_username]);

            $_SESSION['role'] = $mock_role;
            
            unset($_SESSION['redirect_after_login']);
            header("Location: " . $redirect_to);
            exit;
        } else {
            $error = "Please enter a valid UCP account name.";
        }
    }

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>GTA World - UCP Authentication Simulator</title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <style>
            :root {
                --gta-bg: #090d16;
                --gta-card: #111827;
                --gta-border: #1f2937;
                --gta-primary: #dc2626; /* GTA World Red */
                --gta-primary-hover: #b91c1c;
                --text-main: #f3f4f6;
                --text-muted: #9ca3af;
                --gold: #c5a880;
            }
            
            * {
                box-sizing: border-box;
                margin: 0;
                padding: 0;
            }

            body {
                font-family: 'Inter', sans-serif;
                background-color: var(--gta-bg);
                color: var(--text-main);
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                background-image: radial-gradient(circle at top, rgba(220, 38, 38, 0.1) 0%, transparent 60%);
            }

            .login-container {
                width: 100%;
                max-width: 450px;
                padding: 20px;
            }

            .card {
                background-color: var(--gta-card);
                border: 1px solid var(--gta-border);
                border-radius: 12px;
                padding: 40px 30px;
                box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.3), 0 8px 10px -6px rgba(0, 0, 0, 0.3);
            }

            .logo-header {
                text-align: center;
                margin-bottom: 30px;
            }

            .logo-header h1 {
                font-size: 24px;
                font-weight: 700;
                letter-spacing: 1px;
                color: var(--text-main);
                margin-bottom: 5px;
            }

            .logo-header h1 span {
                color: var(--gta-primary);
            }

            .logo-header p {
                font-size: 14px;
                color: var(--text-muted);
            }

            .badge {
                display: inline-block;
                padding: 4px 8px;
                border-radius: 4px;
                font-size: 11px;
                font-weight: 600;
                text-transform: uppercase;
                background-color: rgba(197, 168, 128, 0.1);
                color: var(--gold);
                margin-top: 10px;
                border: 1px solid rgba(197, 168, 128, 0.2);
            }

            .form-group {
                margin-bottom: 20px;
            }

            .form-group label {
                display: block;
                font-size: 13px;
                font-weight: 500;
                color: var(--text-muted);
                margin-bottom: 8px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
            }

            .form-control {
                width: 100%;
                background-color: #0b0f19;
                border: 1px solid var(--gta-border);
                border-radius: 6px;
                padding: 12px 16px;
                font-size: 15px;
                color: var(--text-main);
                transition: border-color 0.2s, box-shadow 0.2s;
            }

            .form-control:focus {
                outline: none;
                border-color: var(--gta-primary);
                box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.15);
            }

            .btn {
                display: block;
                width: 100%;
                background-color: var(--gta-primary);
                color: white;
                border: none;
                border-radius: 6px;
                padding: 14px;
                font-size: 15px;
                font-weight: 600;
                cursor: pointer;
                transition: background-color 0.2s;
                text-align: center;
                text-decoration: none;
            }

            .btn:hover {
                background-color: var(--gta-primary-hover);
            }

            .error-box {
                background-color: rgba(220, 38, 38, 0.1);
                border: 1px solid rgba(220, 38, 38, 0.2);
                border-radius: 6px;
                color: #fca5a5;
                padding: 12px;
                font-size: 14px;
                margin-bottom: 20px;
                text-align: center;
            }

            .presets-title {
                text-align: center;
                font-size: 12px;
                color: var(--text-muted);
                margin-top: 25px;
                margin-bottom: 12px;
                position: relative;
            }

            .presets-title::before, .presets-title::after {
                content: '';
                position: absolute;
                top: 50%;
                width: 25%;
                height: 1px;
                background-color: var(--gta-border);
            }
            .presets-title::before { left: 0; }
            .presets-title::after { right: 0; }

            .presets-grid {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
            }

            .preset-btn {
                background-color: #0b0f19;
                border: 1px solid var(--gta-border);
                border-radius: 6px;
                padding: 10px;
                color: var(--text-main);
                font-size: 12px;
                cursor: pointer;
                text-align: left;
                transition: all 0.2s;
            }

            .preset-btn:hover {
                border-color: var(--gold);
                background-color: rgba(197, 168, 128, 0.05);
            }

            .preset-name {
                font-weight: 600;
                display: block;
            }

            .preset-role {
                font-size: 10px;
                color: var(--text-muted);
            }
        </style>
    </head>
    <body>
        <div class="login-container">
            <div class="card">
                <div class="logo-header">
                    <h1>GTA<span>WORLD</span></h1>
                    <p>Unified Control Panel Login</p>
                    <span class="badge">Spotlight Awards Integration</span>
                </div>

                <?php if (isset($error)): ?>
                    <div class="error-box"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <form method="POST" action="oauth.php">
                    <div class="form-group">
                        <label for="ucp_username">UCP Username</label>
                        <input type="text" id="ucp_username" name="ucp_username" class="form-control" placeholder="e.g. ohmaronn" required>
                    </div>

                    <div class="form-group">
                        <label for="mock_role">Mock Account Role</label>
                        <select id="mock_role" name="mock_role" class="form-control">
                            <option value="user">User (Review businesses, comment)</option>
                            <option value="staff">Staff (Post official reviews)</option>
                            <option value="admin">Administrator (Assign owners & manage roles)</option>
                        </select>
                    </div>

                    <button type="submit" class="btn">Authorize & Log In</button>
                </form>
            </div>
        </div>
    </body>
    </html>
    <?php
} else {
    
    if (!isset($_GET['code'])) {
        
        $params = [
            'response_type' => 'code',
            'client_id' => GTA_WORLD_CLIENT_ID,
            'redirect_uri' => GTA_WORLD_REDIRECT_URI,
            'scope' => ''
        ];
        
        $auth_url = GTA_WORLD_OAUTH_AUTHORIZE . '?' . http_build_query($params);
        header('Location: ' . $auth_url);
        exit;
    } else {
        
        $code = $_GET['code'];

        $token_params = [
            'grant_type' => 'authorization_code',
            'client_id' => GTA_WORLD_CLIENT_ID,
            'client_secret' => GTA_WORLD_CLIENT_SECRET,
            'redirect_uri' => GTA_WORLD_REDIRECT_URI,
            'code' => $code
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, GTA_WORLD_OAUTH_TOKEN);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($token_params));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        
        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curl_err = curl_error($ch);
        curl_close($ch);
        
        if ($http_code !== 200 || !$response) {
            die("OAuth Error: Failed to retrieve access token. Status code: $http_code. Error: " . htmlspecialchars($curl_err ?: 'No response body'));
        }
        
        $token_data = json_decode($response, true);
        $access_token = $token_data['access_token'] ?? null;
        
        if (!$access_token) {
            die("OAuth Error: Access token was missing from response.");
        }

        $ch_user = curl_init();
        curl_setopt($ch_user, CURLOPT_URL, GTA_WORLD_OAUTH_USERINFO);
        curl_setopt($ch_user, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_user, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer $access_token",
            "Accept: application/json"
        ]);
        curl_setopt($ch_user, CURLOPT_SSL_VERIFYPEER, true);
        
        $user_response = curl_exec($ch_user);
        $user_http_code = curl_getinfo($ch_user, CURLINFO_HTTP_CODE);
        $user_curl_err = curl_error($ch_user);
        curl_close($ch_user);
        
        if ($user_http_code !== 200 || !$user_response) {
            die("OAuth Error: Failed to retrieve UCP user profile details. Status code: $user_http_code. Error: " . htmlspecialchars($user_curl_err ?: 'No response body'));
        }
        
        $user_data = json_decode($user_response, true);
        
        $ucp_user = $user_data['user'] ?? $user_data;
        $ucp_username = $ucp_user['username'] ?? null;
        
        if (empty($ucp_username)) {
            die("OAuth Error: UCP account name could not be resolved from API response.");
        }
        
        $characters = [];
        if (isset($ucp_user['character']) && is_array($ucp_user['character'])) {
            foreach ($ucp_user['character'] as $char) {
                $first = trim($char['firstname'] ?? '');
                $last = trim($char['lastname'] ?? '');
                $fullName = trim("$first $last");
                if (!empty($fullName)) {
                    $characters[] = $fullName;
                }
            }
        }

        Auth::loginUser($ucp_username, $characters);
        
        unset($_SESSION['redirect_after_login']);
        header("Location: " . $redirect_to);
        exit;
    }
}
