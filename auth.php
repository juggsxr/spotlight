<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

class Auth {
    
    public static function getUser() {
        if (!isset($_SESSION['user_id'])) {
            return null;
        }
        
        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT * FROM users WHERE id = :id");
        $stmt->execute(['id' => $_SESSION['user_id']]);
        $user = $stmt->fetch();
        
        if (!$user) {
            
            self::logout();
            return null;
        }
        
        return $user;
    }

    public static function getReviewerAlias($userRow = null, $charName = null) {
        if ($userRow === null) {
            $userRow = self::getUser();
        }
        if (!$userRow || !is_array($userRow)) {
            return "Anonymous Inspector";
        }
        if (empty($charName)) {
            $charName = !empty($userRow['character_name']) ? $userRow['character_name'] : (!empty($userRow['active_character']) ? $userRow['active_character'] : self::getActiveCharacter());
        }

        if (!empty($userRow['character_aliases']) && !empty($charName)) {
            $map = json_decode($userRow['character_aliases'], true);
            if (is_array($map)) {
                foreach ($map as $c => $alias) {
                    if (strcasecmp(trim($c), trim($charName)) === 0 && !empty(trim($alias))) {
                        return trim($alias);
                    }
                }
            }
        }

        if (!empty($userRow['reviewer_alias']) && trim($userRow['reviewer_alias']) !== '') {
            $legacy = trim($userRow['reviewer_alias']);
            if (substr($legacy, 0, 1) === '{') {
                $map = json_decode($legacy, true);
                if (is_array($map) && !empty($charName)) {
                    foreach ($map as $c => $alias) {
                        if (strcasecmp(trim($c), trim($charName)) === 0 && !empty(trim($alias))) {
                            return trim($alias);
                        }
                    }
                }
            } else {
                return $legacy;
            }
        }

        return "Anonymous Inspector";
    }

    public static function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }

    public static function requireLogin() {
        if (!self::isLoggedIn()) {
            header("Location: oauth.php");
            exit;
        }
    }

    public static function isMuted() {
        $user = self::getUser();
        if (!$user) return false;

        if (!empty($user['is_muted'])) {
            if (!empty($user['mute_until']) && strtotime($user['mute_until']) < time()) {
                return false; 
            }
            return true;
        }
        return false;
    }

    public static function isSuspended() {
        $user = self::getUser();
        if (!$user) return false;
        return !empty($user['is_suspended']);
    }

    public static function getRole() {
        $user = self::getUser();
        if (!$user) return 'guest';

        $activeChar = self::getActiveCharacter();

        if (!empty($user['character_roles']) && !empty($activeChar)) {
            $rolesMap = json_decode($user['character_roles'], true);
            if (is_array($rolesMap) && !empty($rolesMap)) {
                foreach ($rolesMap as $cName => $cRole) {
                    if (strcasecmp(trim($cName), trim($activeChar)) === 0 && !empty($cRole)) {
                        return $cRole;
                    }
                }
            }
        }

        global $config_admin_characters;
        if (!empty($activeChar) && !empty($config_admin_characters)) {
            foreach ($config_admin_characters as $adminChar) {
                if (strcasecmp(trim($adminChar), trim($activeChar)) === 0) {
                    return 'admin';
                }
            }
        }

        global $config_admins;
        if (!empty($config_admins)) {
            foreach ($config_admins as $admin_ucp) {
                if (strcasecmp($admin_ucp, $user['ucp_username']) === 0) {
                    if (empty($activeChar)) {
                        return 'admin';
                    }
                }
            }
        }

        if ($user['role'] === 'owner') {
            return 'owner';
        }

        return 'user';
    }

    public static function isAdmin() {
        return (self::getRole() === 'admin');
    }

    public static function isStaff() {
        $role = self::getRole();
        return ($role === 'staff' || $role === 'admin');
    }

    public static function isOwner($business_id) {
        $user = self::getUser();
        if (!$user) return false;

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT ucp_owner FROM businesses WHERE id = :id");
        $stmt->execute(['id' => $business_id]);
        $owner_username = $stmt->fetchColumn();

        if (!empty($owner_username) && strcasecmp(trim($owner_username), trim($user['ucp_username'])) === 0) {
            return true;
        }

        $activeChar = self::getActiveCharacter();
        if (!empty($owner_username) && !empty($activeChar) && strcasecmp(trim($owner_username), trim($activeChar)) === 0) {
            return true;
        }

        if (!empty($user['character_businesses']) && !empty($activeChar)) {
            $bizMap = json_decode($user['character_businesses'], true);
            if (is_array($bizMap)) {
                foreach ($bizMap as $cName => $bId) {
                    if (strcasecmp(trim($cName), trim($activeChar)) === 0 && intval($bId) === intval($business_id)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public static function isBusinessOwner() {
        $user = self::getUser();
        if (!$user) return false;
        if ($user['role'] === 'owner' || $user['role'] === 'admin') return true;

        $db = Database::getConnection();
        $stmt = $db->prepare("SELECT COUNT(*) FROM businesses WHERE LOWER(ucp_owner) = LOWER(:username)");
        $stmt->execute(['username' => $user['ucp_username']]);
        return ($stmt->fetchColumn() > 0);
    }

    public static function loginUser($ucp_username, $characters = []) {
        $db = Database::getConnection();

        $stmt = $db->prepare("SELECT * FROM users WHERE LOWER(ucp_username) = LOWER(:username)");
        $stmt->execute(['username' => $ucp_username]);
        $user = $stmt->fetch();

        global $config_admins;

        $stmtCheckOwner = $db->prepare("SELECT COUNT(*) FROM businesses WHERE LOWER(ucp_owner) = LOWER(:username)");
        $stmtCheckOwner->execute(['username' => $ucp_username]);
        $is_assigned_owner = ($stmtCheckOwner->fetchColumn() > 0);

        $json_chars = !empty($characters) ? json_encode(array_values($characters)) : null;
        $default_active_char = !empty($characters) ? $characters[0] : null;

        if (!$user) {
            
            $role = 'user';
            foreach ($config_admins as $admin_ucp) {
                if (strcasecmp($admin_ucp, $ucp_username) === 0) {
                    $role = 'admin';
                    break;
                }
            }
            if ($role === 'user' && $is_assigned_owner) {
                $role = 'owner';
            }

            $stmtInsert = $db->prepare("INSERT INTO users (ucp_username, role, active_character, available_characters) VALUES (:username, :role, :active_char, :avail_chars)");
            $stmtInsert->execute([
                'username' => $ucp_username,
                'role' => $role,
                'active_char' => $default_active_char,
                'avail_chars' => $json_chars
            ]);
            
            $userId = $db->lastInsertId();
            $_SESSION['user_id'] = $userId;
            $_SESSION['ucp_username'] = $ucp_username;
            $_SESSION['role'] = $role;
            $_SESSION['active_character'] = $default_active_char;
            $_SESSION['available_characters'] = $characters;
        } else {
            
            $is_config_admin = false;
            foreach ($config_admins as $admin_ucp) {
                if (strcasecmp($admin_ucp, $ucp_username) === 0) {
                    $is_config_admin = true;
                    break;
                }
            }

            if ($is_config_admin && $user['role'] !== 'admin') {
                $stmtUpdateRole = $db->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $stmtUpdateRole->execute([$user['id']]);
                $user['role'] = 'admin';
            } elseif ($is_assigned_owner && $user['role'] === 'user') {
                $stmtUpdateRole = $db->prepare("UPDATE users SET role = 'owner' WHERE id = ?");
                $stmtUpdateRole->execute([$user['id']]);
                $user['role'] = 'owner';
            }

            if ($json_chars !== null) {
                $stmtUpdateChars = $db->prepare("UPDATE users SET available_characters = ?, active_character = COALESCE(active_character, ?) WHERE id = ?");
                $stmtUpdateChars->execute([$json_chars, $default_active_char, $user['id']]);
                $user['available_characters'] = $json_chars;
                if (empty($user['active_character'])) {
                    $user['active_character'] = $default_active_char;
                }
            }

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['ucp_username'] = $user['ucp_username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['active_character'] = $user['active_character'];
            $_SESSION['available_characters'] = !empty($user['available_characters']) ? json_decode($user['available_characters'], true) : $characters;
        }

        if (!empty($_SESSION['available_characters'])) {
            $_SESSION['show_character_modal'] = true;
        }
    }

    public static function getActiveCharacter() {
        if (isset($_SESSION['active_character']) && !empty($_SESSION['active_character'])) {
            return $_SESSION['active_character'];
        }
        $user = self::getUser();
        return $user['active_character'] ?? null;
    }

    public static function setActiveCharacter($character_name) {
        if (!self::isLoggedIn()) return false;
        $user = self::getUser();
        $db = Database::getConnection();
        $stmt = $db->prepare("UPDATE users SET active_character = ? WHERE id = ?");
        $stmt->execute([$character_name, $user['id']]);
        $_SESSION['active_character'] = $character_name;
        unset($_SESSION['show_character_modal']);
        return true;
    }

    public static function getAvailableCharacters() {
        if (isset($_SESSION['available_characters']) && is_array($_SESSION['available_characters'])) {
            return $_SESSION['available_characters'];
        }
        $user = self::getUser();
        if ($user && !empty($user['available_characters'])) {
            $chars = json_decode($user['available_characters'], true);
            if (is_array($chars)) {
                return $chars;
            }
        }
        return [];
    }

    public static function logout() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        session_destroy();
    }
}
