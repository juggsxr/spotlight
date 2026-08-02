<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/auth.php';

    if (!Auth::isLoggedIn()) {
        header("Location: oauth.php");
        exit;
    }

    $user = Auth::getUser();
    if (!$user) {
        header("Location: oauth.php");
        exit;
    }
    $db = Database::getConnection();

try {
    $db->exec("CREATE TABLE IF NOT EXISTS notifications (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        title TEXT NOT NULL,
        message TEXT NOT NULL,
        link TEXT DEFAULT NULL,
        is_read INTEGER DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $ex) {}

$activeChar = Auth::getActiveCharacter() ?: $user['ucp_username'];
$isOwner = Auth::isBusinessOwner();
$isStaff = Auth::isStaff();
$isAdmin = Auth::isAdmin();

$success_msg = '';
$error_msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_notifications_read') {
        Notification::markAllAsRead($user['id']);
        $success_msg = "Notifications marked as read.";
    } elseif ($action === 'edit_public_review') {
        $review_id = intval($_POST['review_id'] ?? 0);
        $score = floatval($_POST['score'] ?? 0);
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($review_id > 0 && $score >= 1 && $score <= 10 && !empty($summary) && !empty($content)) {
            try {
                
                $stmtCheck = $db->prepare("SELECT author_id FROM reviews WHERE id = ? AND review_type = 'public'");
                $stmtCheck->execute([$review_id]);
                $author_id = $stmtCheck->fetchColumn();

                if ($author_id == $user['id'] || Auth::isStaff()) {
                    $stmtUpdate = $db->prepare("UPDATE reviews SET score = ?, summary = ?, content = ?, is_edited = 1, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND review_type = 'public'");
                    if ($stmtUpdate->execute([$score, $summary, $content, $review_id])) {
                        $success_msg = "Your community review has been updated successfully.";
                    } else {
                        $error_msg = "Failed to update review.";
                    }
                } else {
                    $error_msg = "You can only edit your own reviews.";
                }
            } catch (Exception $ex) {
                $error_msg = "Error updating review.";
            }
        } else {
            $error_msg = "Please fill out all required fields.";
        }
    } elseif ($action === 'update_reviewer_alias' && ($isStaff || $isAdmin)) {
        $alias = trim($_POST['reviewer_alias'] ?? '');
        $activeChar = Auth::getActiveCharacter() ?: $user['ucp_username'];

        $map = [];
        if (!empty($user['character_aliases'])) {
            $decoded = json_decode($user['character_aliases'], true);
            if (is_array($decoded)) $map = $decoded;
        }

        if (!empty($alias)) {
            $map[$activeChar] = $alias;
        } else {
            unset($map[$activeChar]);
        }

        $jsonMap = !empty($map) ? json_encode($map) : null;
        $stmtAlias = $db->prepare("UPDATE users SET character_aliases = ?, reviewer_alias = ? WHERE id = ?");
        $stmtAlias->execute([$jsonMap, !empty($alias) ? $alias : null, $user['id']]);

        $user['character_aliases'] = $jsonMap;
        $user['reviewer_alias'] = !empty($alias) ? $alias : null;
        if (isset($_SESSION['user'])) {
            $_SESSION['user']['character_aliases'] = $jsonMap;
            $_SESSION['user']['reviewer_alias'] = $user['reviewer_alias'];
        }
        $success_msg = "Reviewer Alias for character '" . htmlspecialchars($activeChar) . "' updated successfully!";
    }
}

$my_reviews = [];
try {
    $stmtMyReviews = $db->prepare("SELECT r.*, b.name as business_name, b.slug as business_slug, b.category as business_category 
                                   FROM reviews r 
                                   JOIN businesses b ON r.business_id = b.id 
                                   WHERE r.author_id = :uid AND r.review_type = 'public' 
                                   AND (LOWER(r.character_name) = LOWER(:char_name) OR (r.character_name IS NULL AND LOWER(:ucp_name) = LOWER(:char_name)))
                                   ORDER BY r.created_at DESC");
    $stmtMyReviews->execute([
        'uid' => $user['id'],
        'char_name' => $activeChar,
        'ucp_name' => $user['ucp_username']
    ]);
    $my_reviews = $stmtMyReviews->fetchAll();
} catch (Exception $e) {}

$my_businesses = [];
try {
    $stmtMyBiz = $db->prepare("SELECT b.* FROM businesses b 
                               WHERE LOWER(b.ucp_owner) = LOWER(:char_name)
                               ORDER BY b.name ASC");
    $stmtMyBiz->execute([
        'char_name' => $activeChar
    ]);
    $my_businesses = $stmtMyBiz->fetchAll();
} catch (Exception $e) {}

$my_rereviews = [];
try {
    $stmtReReviews = $db->prepare("SELECT rr.*, b.name as business_name, b.slug as business_slug 
                                   FROM rereview_requests rr 
                                   JOIN businesses b ON rr.business_id = b.id 
                                   WHERE rr.requested_by = :uid AND LOWER(b.ucp_owner) = LOWER(:char_name)
                                   ORDER BY rr.created_at DESC");
    $stmtReReviews->execute([
        'uid' => $user['id'],
        'char_name' => $activeChar
    ]);
    $my_rereviews = $stmtReReviews->fetchAll();
} catch (Exception $e) {}

$notifications = [];
$unread_count = 0;
if (class_exists('Notification')) {
    try {
        $notifications = Notification::getUserNotifications($user['id'], 3);
        $unread_count = Notification::getUnreadCount($user['id']);
    } catch (Exception $e) {}
}

$page_title = "User Dashboard - Spotlight Awards & Reviews";
require_once __DIR__ . '/header.php';
?>

<div class="user-dashboard-wrapper" style="background-color: #070c14; min-height: 85vh; padding: 40px 20px; color: #f3f4f6;">
    <div style="max-width: 1200px; margin: 0 auto;">

        <!-- Messages -->
        <?php if (!empty($success_msg)): ?>
            <div style="background-color: rgba(5, 150, 105, 0.15); border: 1.5px solid #059669; color: #34d399; padding: 14px 20px; border-radius: 10px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-weight: 500;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_msg)): ?>
            <div style="background-color: rgba(220, 38, 38, 0.15); border: 1.5px solid #dc2626; color: #fca5a5; padding: 14px 20px; border-radius: 10px; margin-bottom: 25px; display: flex; align-items: center; gap: 10px; font-weight: 500;">
                <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($error_msg); ?>
            </div>
        <?php endif; ?>

        <!-- Account Summary Banner Header -->
        <div style="background: linear-gradient(135deg, #0b1320 0%, #111a2e 100%); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 20px; padding: 35px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(0,0,0,0.5); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 25px;">
            <div style="display: flex; align-items: center; gap: 24px;">
                <div style="width: 72px; height: 72px; border-radius: 50%; background: rgba(197, 168, 128, 0.15); border: 2px solid #c5a880; color: #c5a880; display: flex; align-items: center; justify-content: center; font-size: 32px; font-weight: 800;">
                    <?php echo strtoupper(substr($activeChar, 0, 1)); ?>
                </div>
                <div>
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 6px; flex-wrap: wrap;">
                        <h1 class="font-serif" style="color: #ffffff; font-size: 28px; margin: 0; font-weight: 700;"><?php echo htmlspecialchars($activeChar); ?></h1>
                        <?php if ($isAdmin): ?>
                            <span class="badge" style="background: rgba(220, 38, 38, 0.2); color: #ef4444; border: 1px solid rgba(239, 68, 68, 0.4); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">Administrator</span>
                        <?php elseif ($isStaff): ?>
                            <span class="badge" style="background: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid rgba(96, 165, 250, 0.4); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">Official Inspector / Staff</span>
                        <?php elseif (!empty($my_businesses)): ?>
                            <span class="badge" style="background: rgba(197, 168, 128, 0.2); color: #c5a880; border: 1px solid rgba(197, 168, 128, 0.4); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 700;">Verified Business Owner</span>
                        <?php else: ?>
                            <span class="badge" style="background: rgba(156, 163, 175, 0.15); color: #d1d5db; border: 1px solid rgba(156, 163, 175, 0.3); padding: 4px 12px; border-radius: 20px; font-size: 11px; font-weight: 600;">San Andreas Resident</span>
                        <?php endif; ?>
                    </div>
                    <div style="font-size: 13px; color: #9ca3af; display: flex; align-items: center; gap: 15px; flex-wrap: wrap;">
                        <span><i class="fa-solid fa-passport" style="color: #c5a880;"></i> Passport ID: <strong style="color: #ffffff;"><?php echo htmlspecialchars($user['ucp_username']); ?></strong></span>
                        <span>•</span>
                        <span><i class="fa-solid fa-comments" style="color: #c5a880;"></i> Reviews: <strong style="color: #ffffff;"><?php echo count($my_reviews); ?></strong></span>
                        <span>•</span>
                        <span><i class="fa-solid fa-building" style="color: #c5a880;"></i> Businesses: <strong style="color: #ffffff;"><?php echo count($my_businesses); ?></strong></span>
                    </div>
                </div>
            </div>

            <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" onclick="openCharModal()" class="btn-outline" style="padding: 10px 18px; font-size: 13px; border-color: rgba(197, 168, 128, 0.4); color: #c5a880;">
                    <i class="fa-solid fa-users-gear" style="margin-right: 6px;"></i> Switch Character
                </button>
                <?php if ($isStaff): ?>
                    <a href="admin.php" class="btn-gold" style="padding: 10px 20px; font-size: 13px;">
                        <i class="fa-solid fa-gauge-high" style="margin-right: 6px;"></i> Staff Panel
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($isStaff || $isAdmin): ?>
            <?php 
                $currentCharAlias = Auth::getReviewerAlias($user, $activeChar);
                $displayAliasValue = ($currentCharAlias !== 'Anonymous Inspector') ? $currentCharAlias : '';
            ?>
            <!-- Reviewer Inspector Alias Box (Character-Specific) -->
            <div style="background-color: #0b1320; border: 1.5px solid var(--color-gold); border-radius: 16px; padding: 25px; margin-bottom: 35px; box-shadow: 0 10px 25px rgba(0,0,0,0.4);">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px; margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-user-secret" style="color: var(--color-gold); font-size: 22px;"></i>
                        <h3 class="font-serif" style="color: #ffffff; font-size: 20px; margin: 0;">Choose Reviewer Alias for <?php echo htmlspecialchars($activeChar); ?></h3>
                    </div>
                    <span style="font-size: 11px; background: rgba(197, 168, 128, 0.15); color: var(--color-gold); padding: 3px 10px; border-radius: 20px; font-weight: 600;">Character Specific</span>
                </div>
                <p style="color: #9ca3af; font-size: 13px; margin-bottom: 18px;">
                    Configure the custom alias that appears on official business assessments for character <strong><?php echo htmlspecialchars($activeChar); ?></strong> instead of your real player name. If left blank, your assessments will display as <strong>Anonymous Inspector</strong>.
                </p>
                <form method="POST" action="dashboard.php" style="display: flex; gap: 12px; max-width: 600px; flex-wrap: wrap;">
                    <input type="hidden" name="action" value="update_reviewer_alias">
                    <input type="text" name="reviewer_alias" class="form-input-field" placeholder="Choose alias for <?php echo htmlspecialchars($activeChar); ?> (e.g. Inspector #4)" value="<?php echo htmlspecialchars($displayAliasValue); ?>" style="flex: 1; min-width: 240px; margin-bottom: 0; background: rgba(0,0,0,0.4); border-color: rgba(197, 168, 128, 0.4); color: #ffffff;">
                    <button type="submit" class="btn-gold" style="padding: 10px 22px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fa-solid fa-floppy-disk"></i> Save Alias
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <!-- Mute/Suspension Banner Warning if active -->
        <?php if (Auth::isSuspended()): ?>
            <div style="background-color: rgba(220, 38, 38, 0.2); border: 1.5px solid #dc2626; color: #f87171; padding: 18px 24px; border-radius: 12px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
                <i class="fa-solid fa-ban" style="font-size: 24px;"></i>
                <div>
                    <strong style="font-size: 16px; display: block; margin-bottom: 2px;">Account Suspended</strong>
                    <span style="font-size: 13px;">Your account is currently suspended. Protected features and business submission are temporarily disabled.</span>
                </div>
            </div>
        <?php elseif (Auth::isMuted()): ?>
            <div style="background-color: rgba(217, 119, 6, 0.2); border: 1.5px solid #d97706; color: #fbbf24; padding: 18px 24px; border-radius: 12px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
                <i class="fa-solid fa-volume-xmark" style="font-size: 24px;"></i>
                <div>
                    <strong style="font-size: 16px; display: block; margin-bottom: 2px;">Account Muted</strong>
                    <span style="font-size: 13px;">Your account is currently muted. You can view content but cannot post or edit reviews.</span>
                </div>
            </div>
        <?php endif; ?>

        <!-- Dashboard Grid Layout -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 30px; margin-bottom: 40px;">
            
            <!-- LEFT COLUMN: MY REVIEWS & MY BUSINESSES -->
            <div style="grid-column: span 2; display: flex; flex-direction: column; gap: 30px;">
                
                <!-- SECTION 1: MY COMMUNITY REVIEWS -->
                <div style="background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.25); border-radius: 16px; padding: 28px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 14px;">
                        <h2 class="font-serif" style="color: #ffffff; font-size: 20px; margin: 0; display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-comments" style="color: #c5a880;"></i> My Community Reviews
                        </h2>
                        <span style="font-size: 12px; color: #9ca3af; font-weight: 500;"><?php echo count($my_reviews); ?> Total Published</span>
                    </div>

                    <?php if (!empty($my_reviews)): ?>
                        <div style="display: flex; flex-direction: column; gap: 16px;">
                            <?php foreach ($my_reviews as $rev): ?>
                                <div style="background-color: #070c14; border: 1px solid rgba(197, 168, 128, 0.15); border-radius: 12px; padding: 20px; display: flex; justify-content: space-between; align-items: flex-start; gap: 15px;">
                                    <div style="flex: 1;">
                                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                                            <a href="business.php?slug=<?php echo urlencode($rev['business_slug']); ?>" style="color: #ffffff; font-weight: 700; font-size: 16px; text-decoration: none;" class="hover:text-gold">
                                                <?php echo htmlspecialchars($rev['business_name']); ?>
                                            </a>
                                            <span style="font-size: 11px; background: rgba(197, 168, 128, 0.1); color: #c5a880; padding: 2px 8px; border-radius: 4px; font-weight: 600;">
                                                <?php echo htmlspecialchars($rev['business_category']); ?>
                                            </span>
                                        </div>
                                        
                                        <h4 style="color: #e5e7eb; font-size: 14px; margin: 0 0 6px 0; font-weight: 600;"><?php echo htmlspecialchars($rev['summary']); ?></h4>
                                        <p style="color: #9ca3af; font-size: 13px; margin: 0 0 10px 0; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                            <?php echo htmlspecialchars($rev['content']); ?>
                                        </p>

                                        <div style="font-size: 11px; color: #6b7280; display: flex; align-items: center; gap: 10px;">
                                            <span><i class="fa-regular fa-calendar"></i> <?php echo date("M d, Y", strtotime($rev['created_at'])); ?></span>
                                            <?php if (!empty($rev['is_edited'])): ?>
                                                <span style="color: #9ca3af; font-style: italic;">(Edited)</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>

                                    <div style="display: flex; flex-direction: column; align-items: flex-end; gap: 12px;">
                                        <div style="background-color: rgba(197, 168, 128, 0.15); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; font-weight: 800; font-size: 16px; padding: 6px 14px; border-radius: 8px; white-space: nowrap;">
                                            <i class="fa-solid fa-star" style="font-size: 12px; margin-right: 4px;"></i> <?php echo number_format($rev['score'], 1); ?>
                                        </div>
                                        
                                        <div style="display: flex; gap: 8px;">
                                            <a href="business.php?slug=<?php echo urlencode($rev['business_slug']); ?>" class="btn-outline" style="padding: 5px 10px; font-size: 11px; border-color: rgba(255,255,255,0.2); color: #ffffff;" title="View on Page">
                                                <i class="fa-solid fa-eye"></i>
                                            </a>
                                            <button type="button" onclick="openEditPublicReviewModal(<?php echo $rev['id']; ?>, <?php echo $rev['score']; ?>, '<?php echo htmlspecialchars(addslashes($rev['summary'])); ?>', '<?php echo htmlspecialchars(addslashes($rev['content'])); ?>')" class="btn-outline" style="padding: 5px 10px; font-size: 11px; border-color: rgba(59, 130, 246, 0.4); color: #60a5fa;" title="Edit Review">
                                                <i class="fa-solid fa-pencil"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 35px 20px; color: #6b7280;">
                            <i class="fa-regular fa-comment-dots" style="font-size: 36px; margin-bottom: 12px; color: #374151;"></i>
                            <p style="font-size: 14px; margin: 0;">You haven't posted any community reviews yet.</p>
                            <a href="oureviews.php" style="color: #c5a880; font-size: 13px; font-weight: 600; display: inline-block; margin-top: 10px; text-decoration: none;">Browse Directory & Review Businesses &rarr;</a>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- SECTION 2: MY VERIFIED BUSINESSES -->
                <div style="background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.25); border-radius: 16px; padding: 28px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 22px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 14px;">
                        <h2 class="font-serif" style="color: #ffffff; font-size: 20px; margin: 0; display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-building" style="color: #c5a880;"></i> My Verified Businesses
                        </h2>
                        <span style="font-size: 12px; color: #9ca3af; font-weight: 500;"><?php echo count($my_businesses); ?> Businesses Owned</span>
                    </div>

                    <?php if (!empty($my_businesses)): ?>
                        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 18px;">
                            <?php foreach ($my_businesses as $biz): ?>
                                <div style="background-color: #070c14; border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 12px; padding: 20px; display: flex; flex-direction: column; justify-content: space-between;">
                                    <div>
                                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">
                                            <span style="font-size: 11px; background: rgba(197, 168, 128, 0.15); color: #c5a880; padding: 3px 10px; border-radius: 4px; font-weight: 700;">
                                                <?php echo htmlspecialchars($biz['category']); ?>
                                            </span>
                                            <span style="font-size: 11px; color: #10b981; font-weight: 600; display: flex; align-items: center; gap: 4px;">
                                                <i class="fa-solid fa-circle" style="font-size: 7px;"></i> Verified CEO
                                            </span>
                                        </div>

                                        <h3 style="color: #ffffff; font-size: 18px; margin: 0 0 8px 0; font-weight: 700;"><?php echo htmlspecialchars($biz['name']); ?></h3>
                                        <p style="color: #9ca3af; font-size: 12px; margin: 0 0 16px 0;">Location: <?php echo htmlspecialchars($biz['location'] ?? 'Los Santos'); ?></p>
                                    </div>

                                    <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid rgba(255,255,255,0.06); padding-top: 14px;">
                                        <a href="business.php?slug=<?php echo urlencode($biz['slug']); ?>" class="btn-gold" style="padding: 7px 14px; font-size: 12px;">
                                            <i class="fa-solid fa-house" style="margin-right: 4px;"></i> Manage / Page
                                        </a>
                                        <a href="business.php?slug=<?php echo urlencode($biz['slug']); ?>#rereview" class="btn-outline" style="padding: 7px 14px; font-size: 12px; border-color: rgba(197, 168, 128, 0.4); color: #c5a880;">
                                            <i class="fa-solid fa-arrows-rotate" style="margin-right: 4px;"></i> Re-Review
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 35px 20px; color: #6b7280;">
                            <i class="fa-solid fa-store" style="font-size: 36px; margin-bottom: 12px; color: #374151;"></i>
                            <p style="font-size: 14px; margin: 0;">No businesses currently assigned to active character <strong><?php echo htmlspecialchars($activeChar); ?></strong>.</p>
                            <span style="font-size: 12px; color: #9ca3af; display: block; margin-top: 6px;">Contact Spotlight Staff if you own a business and need CEO verification.</span>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

            <!-- RIGHT COLUMN: NOTIFICATIONS & RE-REVIEW TRACKER -->
            <div style="display: flex; flex-direction: column; gap: 30px;">
                
                <!-- SECTION 3: IN-SITE NOTIFICATIONS -->
                <div style="background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.25); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 12px;">
                        <h2 class="font-serif" style="color: #ffffff; font-size: 18px; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-bell" style="color: #c5a880;"></i> Notifications
                            <?php if ($unread_count > 0): ?>
                                <span style="background-color: #ef4444; color: #ffffff; font-size: 11px; padding: 2px 8px; border-radius: 10px; font-weight: 700;"><?php echo $unread_count; ?> new</span>
                            <?php endif; ?>
                        </h2>

                        <?php if ($unread_count > 0): ?>
                            <form method="POST" action="" style="margin: 0;">
                                <input type="hidden" name="action" value="mark_notifications_read">
                                <button type="submit" style="background: none; border: none; color: #60a5fa; font-size: 11px; cursor: pointer; font-weight: 600;">Mark all read</button>
                            </form>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($notifications)): ?>
                        <div style="display: flex; flex-direction: column; gap: 10px; max-height: 380px; overflow-y: auto; padding-right: 4px;">
                            <?php foreach ($notifications as $notif): ?>
                                <div style="background-color: <?php echo empty($notif['is_read']) ? 'rgba(197, 168, 128, 0.08)' : '#070c14'; ?>; border-left: 3px solid <?php echo empty($notif['is_read']) ? '#c5a880' : 'rgba(255,255,255,0.1)'; ?>; padding: 12px 14px; border-radius: 6px;">
                                    <strong style="color: #ffffff; font-size: 13px; display: block; margin-bottom: 3px;"><?php echo htmlspecialchars($notif['title']); ?></strong>
                                    <p style="color: #9ca3af; font-size: 12px; margin: 0 0 6px 0; line-height: 1.4;"><?php echo htmlspecialchars($notif['message']); ?></p>
                                    <div style="display: flex; justify-content: space-between; align-items: center; font-size: 10px; color: #6b7280;">
                                        <span><?php echo date("M d, H:i", strtotime($notif['created_at'])); ?></span>
                                        <?php if (!empty($notif['link'])): ?>
                                            <a href="<?php echo htmlspecialchars($notif['link']); ?>" style="color: #c5a880; font-weight: 600; text-decoration: none;">View Details &rarr;</a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 25px 10px; color: #6b7280;">
                            <i class="fa-regular fa-bell-slash" style="font-size: 28px; margin-bottom: 8px; color: #374151;"></i>
                            <p style="font-size: 13px; margin: 0;">No notifications yet.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- SECTION 4: RE-REVIEW REQUESTS TRACKER -->
                <div style="background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.25); border-radius: 16px; padding: 24px; box-shadow: 0 10px 25px rgba(0,0,0,0.3);">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 12px;">
                        <h2 class="font-serif" style="color: #ffffff; font-size: 18px; margin: 0; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-arrows-rotate" style="color: #c5a880;"></i> Re-Review Progress
                        </h2>
                        <span style="font-size: 11px; color: #9ca3af;"><?php echo count($my_rereviews); ?> Requests</span>
                    </div>

                    <?php if (!empty($my_rereviews)): ?>
                        <div style="display: flex; flex-direction: column; gap: 14px;">
                            <?php foreach ($my_rereviews as $rr): ?>
                                <div style="background-color: #070c14; border: 1px solid rgba(197, 168, 128, 0.15); border-radius: 8px; padding: 14px;">
                                    <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 8px;">
                                        <strong style="color: #ffffff; font-size: 14px;"><?php echo htmlspecialchars($rr['business_name']); ?></strong>
                                        <span style="font-size: 11px; font-weight: 700; color: #c5a880; background: rgba(197, 168, 128, 0.15); padding: 2px 8px; border-radius: 4px;">
                                            <?php echo htmlspecialchars($rr['status_label'] ?? $rr['status']); ?>
                                        </span>
                                    </div>

                                    <div style="font-size: 11px; color: #9ca3af; margin-bottom: 8px;">
                                        Fee Paid: <strong style="color: #10b981;">$<?php echo number_format($rr['payment_amount'] ?? 10000, 2); ?></strong>
                                        • Requested on <?php echo date("M d, Y", strtotime($rr['created_at'])); ?>
                                    </div>

                                    <a href="business.php?slug=<?php echo urlencode($rr['business_slug']); ?>" style="font-size: 11px; color: #60a5fa; text-decoration: none; font-weight: 600;">
                                        Track Progress on Business Page &rarr;
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 25px 10px; color: #6b7280;">
                            <i class="fa-solid fa-list-check" style="font-size: 28px; margin-bottom: 8px; color: #374151;"></i>
                            <p style="font-size: 13px; margin: 0;">No active Re-Review requests.</p>
                        </div>
                    <?php endif; ?>
                </div>

            </div>

        </div>

    </div>
</div>

<!-- Edit Public Review Modal Popup -->
<div id="editPublicReviewModal" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
    <div class="modal-content" style="background-color: #0b1320; border: 1.5px solid #c5a880; border-radius: 16px; padding: 30px; width: 100%; max-width: 550px; position: relative; box-shadow: 0 20px 50px rgba(0,0,0,0.6);">
        <button type="button" onclick="closeEditPublicReviewModal()" style="position: absolute; top: 15px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 24px; cursor: pointer;">&times;</button>
        <h3 class="font-serif" style="color: #ffffff; font-size: 22px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-pen-to-square" style="color: #c5a880;"></i> Edit Your Community Review
        </h3>
        <form method="POST" action="dashboard.php">
            <input type="hidden" name="action" value="edit_public_review">
            <input type="hidden" name="review_id" id="edit_rev_id">
            
            <div style="margin-bottom: 18px;">
                <label style="color: #c5a880; font-size: 11px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Rating (1-10)</label>
                <select name="score" id="edit_rev_score" class="form-input-field" style="background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff; width: 100%; height: 42px;" required>
                    <?php for($i=10; $i>=1; $i--): ?>
                        <option value="<?php echo $i; ?>"><?php echo $i; ?> / 10</option>
                    <?php endfor; ?>
                </select>
            </div>

            <div style="margin-bottom: 18px;">
                <label style="color: #c5a880; font-size: 11px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Headline / Summary</label>
                <input type="text" name="summary" id="edit_rev_summary" class="form-input-field" style="background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff; width: 100%; height: 42px;" required>
            </div>

            <div style="margin-bottom: 25px;">
                <label style="color: #c5a880; font-size: 11px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Review Content</label>
                <textarea name="content" id="edit_rev_content" rows="4" class="form-input-field" style="background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff; width: 100%;" required></textarea>
            </div>

            <div style="display: flex; gap: 12px; justify-content: flex-end;">
                <button type="button" onclick="closeEditPublicReviewModal()" class="btn-outline" style="padding: 10px 20px; font-size: 13px; border-color: rgba(255,255,255,0.2); color: #ffffff;">Cancel</button>
                <button type="submit" class="btn-gold" style="padding: 10px 24px; font-size: 13px;">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditPublicReviewModal(id, score, summary, content) {
    document.getElementById('edit_rev_id').value = id;
    document.getElementById('edit_rev_score').value = score;
    document.getElementById('edit_rev_summary').value = summary;
    document.getElementById('edit_rev_content').value = content;
    document.getElementById('editPublicReviewModal').style.display = 'flex';
}
function closeEditPublicReviewModal() {
    document.getElementById('editPublicReviewModal').style.display = 'none';
}
</script>

<?php
require_once __DIR__ . '/footer.php';
} catch (Throwable $t) {
    echo "<div style='background:#070c14; color:#fca5a5; padding:30px; border:1px solid #dc2626; margin:20px; border-radius:10px; font-family:sans-serif;'>";
    echo "<h2 style='color:#ffffff; font-size:20px;'>Dashboard Diagnostic Details</h2>";
    echo "<p><strong>Error Message:</strong> " . htmlspecialchars($t->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($t->getFile()) . " (Line " . $t->getLine() . ")</p>";
    echo "</div>";
}
?>
