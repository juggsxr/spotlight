<?php

require_once __DIR__ . '/auth.php';

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " | Spotlight Awards" : "Spotlight Awards & Reviews | GTA World"; ?></title>
    <meta name="description" content="Spotlight is an independent reviews and awards company operating across Los Santos, GTA World. We anonymously review businesses and honor outstanding community achievements.">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>

<header>
    <div class="container">
        <div class="nav-wrapper">
            <div class="logo">
                <a href="./">
                    <span class="logo-main">SPOTLIGHT</span>
                    <span class="logo-sub">Reviews & Awards</span>
                </a>
            </div>
            
            <nav>
                <ul>
                    <li class="<?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">
                        <a href="./">Home</a>
                    </li>
                    <li class="<?php echo ($current_page === 'business-reviews.php') ? 'active' : ''; ?>">
                        <a href="business-reviews.php">Business Reviews</a>
                    </li>
                    <li class="<?php echo ($current_page === 'business-awards.php') ? 'active' : ''; ?>">
                        <a href="business-awards.php">Business Awards</a>
                    </li>
                    <li class="<?php echo ($current_page === 'community-awards.php') ? 'active' : ''; ?>">
                        <a href="community-awards.php">Community Awards</a>
                    </li>
                </ul>
            </nav>
            
            <div class="header-actions">
                <?php if (Auth::isLoggedIn()): ?>
                    <?php 
                    $user = Auth::getUser(); 
                    $activeChar = Auth::getActiveCharacter();
                    $displayName = !empty($activeChar) ? $activeChar : $user['ucp_username'];
                    $currentRole = Auth::getRole();

                    $roleBadgeText = null;
                    if ($currentRole === 'admin') {
                        $roleBadgeText = 'ADMIN';
                    } elseif ($currentRole === 'staff') {
                        $roleBadgeText = 'STAFF';
                    } elseif ($currentRole === 'owner') {
                        $roleBadgeText = 'CEO';
                    }
                    ?>
                    <?php 
                    $unreadNotifsCount = 0;
                    if (class_exists('Notification')) {
                        try {
                            $unreadNotifsCount = Notification::getUnreadCount($user['id']); 
                        } catch (Exception $ex) {}
                    }
                    ?>
                    <div class="desktop-user-actions" style="display: flex; align-items: center; gap: 16px; font-size: 13px;">
                        <!-- Notifications Bell Icon -->
                        <a href="dashboard.php" style="position: relative; color: #c5a880; font-size: 16px; text-decoration: none;" title="Notifications">
                            <i class="fa-solid fa-bell"></i>
                            <?php if ($unreadNotifsCount > 0): ?>
                                <span style="position: absolute; top: -6px; right: -8px; background-color: #ef4444; color: #ffffff; font-size: 9px; font-weight: 800; border-radius: 10px; width: 15px; height: 15px; display: flex; align-items: center; justify-content: center; line-height: 1;">
                                    <?php echo $unreadNotifsCount > 9 ? '9+' : $unreadNotifsCount; ?>
                                </span>
                            <?php endif; ?>
                        </a>

                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button type="button" onclick="openCharModal()" title="Switch Character" style="background: none; border: none; padding: 0; color: #ffffff; font-size: 14px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 6px; font-family: inherit;">
                                <span><?php echo htmlspecialchars($displayName); ?></span>
                                <i class="fa-solid fa-chevron-down" style="font-size: 10px; color: #c5a880;"></i>
                            </button>

                            <?php if ($roleBadgeText): ?>
                                <span class="role-badge role-<?php echo $currentRole; ?>" style="font-size: 9px; padding: 2px 6px; font-weight: 700; border-radius: 4px; text-transform: uppercase; letter-spacing: 0.5px;">
                                    <?php echo $roleBadgeText; ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 3px; justify-content: center;">
                            <a href="dashboard.php" class="text-gold" style="font-weight: 600; text-decoration: none; font-size: 12px; display: flex; align-items: center; gap: 5px;" title="My Dashboard">
                                <i class="fa-solid fa-user-gear"></i> Dashboard
                            </a>
                            <?php if (Auth::isStaff()): ?>
                                <a href="admin.php" style="color: #60a5fa; font-weight: 600; text-decoration: none; font-size: 12px; display: flex; align-items: center; gap: 5px;" title="Admin Panel">
                                    <i class="fa-solid fa-palette"></i> Panel
                                </a>
                            <?php endif; ?>
                        </div>

                        <a href="oauth.php?action=logout" style="color: #fca5a5; font-size: 14px; margin-left: 4px;" title="Logout"><i class="fa-solid fa-right-from-bracket"></i></a>
                    </div>
                <?php else: ?>
                    <a href="oauth.php" class="desktop-user-actions" style="font-size: 13px; font-weight: 500; display: flex; align-items: center; gap: 6px; color: var(--color-dark-text-muted);">
                        <i class="fa-solid fa-user-shield"></i> Login via GTA World
                    </a>
                <?php endif; ?>
                
                <a href="https://discord.gg/4qgdEnrBR" target="_blank" class="btn-gold desktop-user-actions">Contact</a>

                <!-- Mobile Hamburger Toggle Button -->
                <button type="button" class="mobile-menu-toggle" onclick="toggleMobileMenu()" aria-label="Toggle Menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>
    </div>
</header>

<!-- MOBILE SIDEBAR DRAWER OVERLAY -->
<div id="mobileMenuOverlay" class="mobile-drawer-overlay" onclick="closeMobileMenu()"></div>
<aside id="mobileMenuDrawer" class="mobile-drawer-panel">
    <div class="mobile-drawer-header">
        <div class="logo">
            <a href="./">
                <span class="logo-main" style="font-size: 18px;">SPOTLIGHT</span>
            </a>
        </div>
        <button type="button" class="mobile-drawer-close" onclick="closeMobileMenu()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>

    <div class="mobile-drawer-body">
        <!-- TOP SECTION: ACCOUNT & CHARACTER LOGIN -->
        <div class="mobile-account-section">
            <?php if (Auth::isLoggedIn()): ?>
                <?php 
                $user = Auth::getUser();
                $activeChar = Auth::getActiveCharacter();
                $displayName = !empty($activeChar) ? $activeChar : $user['ucp_username'];
                $currentRole = Auth::getRole();
                $roleBadgeText = null;
                if ($currentRole === 'admin') {
                    $roleBadgeText = 'ADMIN';
                } elseif ($currentRole === 'staff') {
                    $roleBadgeText = 'STAFF';
                } elseif ($currentRole === 'owner') {
                    $roleBadgeText = 'CEO';
                }
                ?>
                <div class="mobile-user-box">
                    <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 4px;">
                        <button type="button" onclick="closeMobileMenu(); openCharModal();" style="background: none; border: none; padding: 0; color: #ffffff; font-size: 15px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px; font-family: inherit;">
                            <span><?php echo htmlspecialchars($displayName); ?></span>
                            <i class="fa-solid fa-chevron-down" style="font-size: 11px; color: #c5a880;"></i>
                        </button>

                        <?php if ($roleBadgeText): ?>
                            <span class="role-badge role-<?php echo $currentRole; ?>" style="font-size: 9px; padding: 2px 6px; font-weight: 700; border-radius: 4px; text-transform: uppercase;">
                                <?php echo $roleBadgeText; ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <a href="dashboard.php" class="mobile-action-btn" style="background: rgba(197, 168, 128, 0.15); color: #c5a880; font-weight: 600; text-decoration: none;">
                        <i class="fa-solid fa-user-gear"></i> My Dashboard
                    </a>

                    <?php if (Auth::isStaff()): ?>
                        <a href="admin.php" class="mobile-action-btn admin-btn">
                            <i class="fa-solid fa-palette"></i> Admin Panel
                        </a>
                    <?php endif; ?>

                    <a href="oauth.php?action=logout" class="mobile-action-btn logout-btn">
                        <i class="fa-solid fa-right-from-bracket"></i> Disconnect
                    </a>
                </div>
            <?php else: ?>
                <a href="oauth.php" class="mobile-ucp-login-btn">
                    <i class="fa-solid fa-user-shield"></i> Citizen Sign In
                </a>
            <?php endif; ?>
        </div>

        <div class="mobile-divider"><span>NAVIGATION</span></div>

        <!-- MIDDLE SECTION: CATEGORIES & PAGES -->
        <nav class="mobile-nav-menu">
            <ul>
                <li class="<?php echo ($current_page === 'index.php') ? 'active' : ''; ?>">
                    <a href="./"><i class="fa-solid fa-house"></i> Home</a>
                </li>
                <li class="<?php echo ($current_page === 'business-reviews.php') ? 'active' : ''; ?>">
                    <a href="business-reviews.php"><i class="fa-solid fa-star"></i> Business Reviews</a>
                </li>
                <li class="<?php echo ($current_page === 'business-awards.php') ? 'active' : ''; ?>">
                    <a href="business-awards.php"><i class="fa-solid fa-trophy"></i> Business Awards</a>
                </li>
                <li class="<?php echo ($current_page === 'community-awards.php') ? 'active' : ''; ?>">
                    <a href="community-awards.php"><i class="fa-solid fa-award"></i> Community Awards</a>
                </li>
            </ul>
        </nav>

        <div class="mobile-divider"><span>COMMUNITY</span></div>

        <!-- BOTTOM SECTION: CONTACT & DISCORD -->
        <a href="https://discord.gg/4qgdEnrBR" target="_blank" class="mobile-contact-btn">
            <i class="fa-brands fa-discord"></i> Join Discord & Contact
        </a>
    </div>
</aside>

<?php if (Auth::isLoggedIn()): ?>
<?php 
$activeChar = Auth::getActiveCharacter();
$availChars = Auth::getAvailableCharacters();
$shouldAutoOpen = !empty($_SESSION['show_character_modal']);
if ($shouldAutoOpen) {
    unset($_SESSION['show_character_modal']);
}
?>
<!-- GTA WORLD CHARACTER SELECTION MODAL -->
<div id="characterSelectModal" class="char-modal-overlay" style="display: <?php echo $shouldAutoOpen ? 'flex' : 'none'; ?>;">
    <div class="char-modal-card">
        <div class="char-modal-header">
            <div class="char-modal-icon"><i class="fa-solid fa-users-viewfinder"></i></div>
            <h3>Select UCP Character</h3>
            <p>Choose which of your GTA World characters you want to represent on Spotlight.</p>
        </div>

        <form method="POST" action="oauth.php">
            <input type="hidden" name="action" value="select_character">
            
            <div class="char-list-grid">
                <?php if (!empty($availChars)): ?>
                    <?php foreach ($availChars as $charName): ?>
                        <label class="char-option-card <?php echo ($activeChar === $charName) ? 'selected' : ''; ?>">
                            <input type="radio" name="character_name" value="<?php echo htmlspecialchars($charName); ?>" <?php echo ($activeChar === $charName) ? 'checked' : ''; ?> required>
                            <div class="char-avatar"><i class="fa-solid fa-user"></i></div>
                            <div class="char-info">
                                <span class="char-name"><?php echo htmlspecialchars($charName); ?></span>
                                <span class="char-ucp">UCP Account: <?php echo htmlspecialchars($user['ucp_username']); ?></span>
                            </div>
                            <div class="char-radio-check"><i class="fa-solid fa-circle-check"></i></div>
                        </label>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #9ca3af; padding: 15px;">No active characters found for this UCP account.</p>
                <?php endif; ?>
            </div>

            <div class="char-modal-actions">
                <button type="submit" class="btn-gold" style="width: 100%; justify-content: center; padding: 12px; font-weight: 600;">
                    <i class="fa-solid fa-check"></i> Confirm Character
                </button>
                <button type="button" onclick="closeCharModal()" class="btn-char-cancel">Cancel</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<style>
.char-modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: rgba(9, 13, 22, 0.85);
    backdrop-filter: blur(8px);
    z-index: 99999;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 20px;
    animation: fadeInModal 0.25s ease-out;
}
@keyframes fadeInModal {
    from { opacity: 0; transform: scale(0.98); }
    to { opacity: 1; transform: scale(1); }
}
.char-modal-card {
    background-color: #0d1527;
    border: 1px solid rgba(197, 168, 128, 0.3);
    border-radius: 16px;
    max-width: 440px;
    width: 100%;
    padding: 30px;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7);
    color: #f3f4f6;
}
.char-modal-header {
    text-align: center;
    margin-bottom: 25px;
}
.char-modal-icon {
    width: 54px;
    height: 54px;
    background: rgba(197, 168, 128, 0.1);
    border: 1px solid rgba(197, 168, 128, 0.3);
    color: #c5a880;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    margin: 0 auto 15px auto;
}
.char-modal-header h3 {
    font-size: 20px;
    font-weight: 700;
    color: #ffffff;
    margin-bottom: 6px;
}
.char-modal-header p {
    font-size: 13px;
    color: #9ca3af;
}
.char-list-grid {
    display: flex;
    flex-direction: column;
    gap: 12px;
    max-height: 260px;
    overflow-y: auto;
    margin-bottom: 25px;
    padding-right: 4px;
}
.char-option-card {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 16px;
    background-color: #131f37;
    border: 1px solid #1f2d4d;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
    position: relative;
}
.char-option-card:hover {
    border-color: #c5a880;
    background-color: rgba(197, 168, 128, 0.05);
}
.char-option-card input[type="radio"] {
    position: absolute;
    opacity: 0;
    cursor: pointer;
}
.char-option-card.selected, .char-option-card:has(input:checked) {
    border-color: #c5a880;
    background-color: rgba(197, 168, 128, 0.12);
    box-shadow: 0 0 0 1px #c5a880;
}
.char-avatar {
    width: 38px;
    height: 38px;
    background-color: rgba(255, 255, 255, 0.05);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #9ca3af;
    font-size: 16px;
}
.char-option-card:has(input:checked) .char-avatar {
    background-color: #c5a880;
    color: #0d1527;
}
.char-info {
    flex: 1;
    display: flex;
    flex-direction: column;
}
.char-name {
    font-size: 15px;
    font-weight: 600;
    color: #ffffff;
}
.char-ucp {
    font-size: 11px;
    color: #9ca3af;
}
.char-radio-check {
    color: #1f2d4d;
    font-size: 18px;
    transition: color 0.2s;
}
.char-option-card:has(input:checked) .char-radio-check {
    color: #c5a880;
}
.char-modal-actions {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.btn-char-cancel {
    background: transparent;
    border: none;
    color: #9ca3af;
    padding: 8px;
    font-size: 13px;
    cursor: pointer;
    transition: color 0.2s;
}
.btn-char-cancel:hover {
    color: #ffffff;
}

/* MOBILE SIDEBAR DRAWER STYLES */
.mobile-menu-toggle {
    display: none;
    background: transparent;
    border: 1px solid rgba(197, 168, 128, 0.3);
    color: #c5a880;
    width: 38px;
    height: 38px;
    border-radius: 8px;
    font-size: 18px;
    cursor: pointer;
    align-items: center;
    justify-content: center;
    transition: all 0.2s ease;
}
.mobile-menu-toggle:hover {
    background: rgba(197, 168, 128, 0.15);
    color: #ffffff;
}

.mobile-drawer-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    background-color: rgba(9, 13, 22, 0.7);
    backdrop-filter: blur(5px);
    z-index: 99990;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s ease;
}
.mobile-drawer-overlay.active {
    opacity: 1;
    pointer-events: auto;
}

.mobile-drawer-panel {
    position: fixed;
    top: 0;
    right: 0;
    width: 310px;
    max-width: 85vw;
    height: 100vh;
    background-color: #0b1320;
    border-left: 1px solid rgba(197, 168, 128, 0.25);
    box-shadow: -10px 0 30px rgba(0, 0, 0, 0.6);
    z-index: 99991;
    transform: translateX(100%);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex;
    flex-direction: column;
}
.mobile-drawer-panel.active {
    transform: translateX(0);
}

.mobile-drawer-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px 22px;
    border-bottom: 1px solid rgba(255, 255, 255, 0.08);
}
.mobile-drawer-close {
    background: transparent;
    border: none;
    color: #9ca3af;
    font-size: 22px;
    cursor: pointer;
    padding: 4px;
}
.mobile-drawer-close:hover {
    color: #ffffff;
}

.mobile-drawer-body {
    padding: 20px 22px;
    overflow-y: auto;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 15px;
}

.mobile-user-box {
    background: rgba(197, 168, 128, 0.06);
    border: 1px solid rgba(197, 168, 128, 0.2);
    border-radius: 12px;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}
.mobile-user-top {
    display: flex;
    align-items: center;
    gap: 12px;
}
.mobile-user-avatar {
    width: 40px;
    height: 40px;
    background: #c5a880;
    color: #0b1320;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    font-weight: 700;
}
.mobile-user-details {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.mobile-username {
    font-size: 15px;
    font-weight: 700;
    color: #ffffff;
}
.mobile-char-select-btn {
    width: 100%;
    background: rgba(197, 168, 128, 0.12);
    border: 1px solid rgba(197, 168, 128, 0.3);
    color: #c5a880;
    border-radius: 8px;
    padding: 10px 14px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    display: flex;
    align-items: center;
    gap: 8px;
}
.mobile-action-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.2s;
}
.mobile-action-btn.admin-btn {
    background: rgba(197, 168, 128, 0.2);
    color: #c5a880;
    border: 1px solid rgba(197, 168, 128, 0.4);
}
.mobile-action-btn.logout-btn {
    background: rgba(239, 68, 68, 0.1);
    color: #fca5a5;
    border: 1px solid rgba(239, 68, 68, 0.2);
}

.mobile-ucp-login-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: #dc2626;
    color: white;
    padding: 14px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 14px;
    text-decoration: none;
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
}

.mobile-divider {
    display: flex;
    align-items: center;
    margin: 5px 0;
}
.mobile-divider span {
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    color: rgba(197, 168, 128, 0.6);
    text-transform: uppercase;
}

.mobile-nav-menu ul {
    list-style: none;
    padding: 0;
    margin: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.mobile-nav-menu li a {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 14px;
    color: #d1d5db;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    border-radius: 8px;
    transition: all 0.2s ease;
}
.mobile-nav-menu li.active a, .mobile-nav-menu li a:hover {
    background: rgba(197, 168, 128, 0.12);
    color: #c5a880;
}

.mobile-contact-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: #c5a880;
    color: #0b1320;
    padding: 14px;
    border-radius: 10px;
    font-weight: 700;
    font-size: 13px;
    text-decoration: none;
    margin-top: auto;
}

@media (max-width: 900px) {
    html, body {
        overflow-x: hidden !important;
        width: 100% !important;
    }
    header nav, .desktop-user-actions {
        display: none !important;
    }
    .mobile-menu-toggle {
        display: flex !important;
    }
    .nav-wrapper {
        display: flex !important;
        justify-content: space-between !important;
        align-items: center !important;
        width: 100% !important;
    }
    .hero-title, h1, h2 {
        word-wrap: break-word;
        max-width: 100%;
    }
}
</style>

<script>
function openCharModal() {
    var modal = document.getElementById('characterSelectModal');
    if (modal) modal.style.display = 'flex';
}
function closeCharModal() {
    var modal = document.getElementById('characterSelectModal');
    if (modal) modal.style.display = 'none';
}
function toggleMobileMenu() {
    var overlay = document.getElementById('mobileMenuOverlay');
    var drawer = document.getElementById('mobileMenuDrawer');
    if (drawer && drawer.classList.contains('active')) {
        closeMobileMenu();
    } else {
        openMobileMenu();
    }
}
function openMobileMenu() {
    var overlay = document.getElementById('mobileMenuOverlay');
    var drawer = document.getElementById('mobileMenuDrawer');
    if (overlay) overlay.classList.add('active');
    if (drawer) drawer.classList.add('active');
    document.body.style.overflow = 'hidden';
}
function closeMobileMenu() {
    var overlay = document.getElementById('mobileMenuOverlay');
    var drawer = document.getElementById('mobileMenuDrawer');
    if (overlay) overlay.classList.remove('active');
    if (drawer) drawer.classList.remove('active');
    document.body.style.overflow = '';
}
</script>
