<?php

$page_title = "Business Directory";
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

$db = Database::getConnection();
$slug = isset($_GET['slug']) ? trim($_GET['slug']) : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_public_review' && Auth::isLoggedIn()) {
    $business_id = intval($_POST['business_id']);
    $user = Auth::getUser();
    $score_val = isset($_POST['score']) && $_POST['score'] !== '' ? floatval($_POST['score']) : null;
    $summary = trim($_POST['summary'] ?? '');
    $content = trim($_POST['content'] ?? '');

    $is_owner = Auth::isOwner($business_id);
    if ($is_owner) {
        $score = 0; 
        if (empty($summary)) {
            $summary = "Official Owner Response";
        }
    } else {
        $score = ($score_val !== null && $score_val >= 1 && $score_val <= 10) ? $score_val : null;
    }

    if (Auth::isSuspended()) {
        $error_msg = "Your account is currently suspended. Protected website features are disabled.";
    } elseif (Auth::isMuted()) {
        $error_msg = "Your account is currently muted. You can view content but cannot submit reviews or comments.";
    } elseif (!$is_owner && ($score === null)) {
        $error_msg = "Please fill out all fields and select a valid rating (1-10).";
    } elseif (empty($summary) || empty($content)) {
        $error_msg = "Please fill out all required fields.";
    } else {
        $active_char = Auth::getActiveCharacter() ?: $user['ucp_username'];

        $check_stmt = $db->prepare("SELECT COUNT(*) FROM reviews WHERE business_id = ? AND author_id = ? AND review_type = 'public'");
        $check_stmt->execute([$business_id, $user['id']]);
        $has_reviewed_account = $check_stmt->fetchColumn() > 0;

        if ($has_reviewed_account) {
            $error_msg = $is_owner 
                ? "Your UCP account has already posted an official owner response for this business." 
                : "Your UCP account has already submitted a public review for this business. Only 1 review per account is permitted.";
        } else {
            $stmt = $db->prepare("INSERT INTO reviews (business_id, author_id, review_type, score, summary, content, character_name) VALUES (?, ?, 'public', ?, ?, ?, ?)");
            $stmt->execute([$business_id, $user['id'], $score, $summary, $content, $active_char]);
            $success_msg = $is_owner ? "Your official owner comment has been published!" : "Your review for character '" . htmlspecialchars($active_char) . "' has been successfully posted!";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_public_review') {
    if (!Auth::isLoggedIn()) {
        $error_msg = "You must be logged in to edit your review.";
    } elseif (Auth::isMuted() || Auth::isSuspended()) {
        $error_msg = "Your account is currently muted or suspended.";
    } else {
        $review_id = intval($_POST['review_id'] ?? 0);
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');

        if ($review_id > 0 && !empty($summary) && !empty($content)) {
            try {
                
                try {
                    $revCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
                    if ($revCols) {
                        if (!in_array('is_edited', $revCols)) {
                            $db->exec("ALTER TABLE reviews ADD COLUMN is_edited INTEGER DEFAULT 0");
                        }
                        if (!in_array('updated_at', $revCols)) {
                            $db->exec("ALTER TABLE reviews ADD COLUMN updated_at DATETIME DEFAULT NULL");
                        }
                    }
                } catch (Exception $exCols) {}

                $stmtCheck = $db->prepare("SELECT author_id, score, business_id FROM reviews WHERE id = ? AND review_type = 'public'");
                $stmtCheck->execute([$review_id]);
                $existingRev = $stmtCheck->fetch();

                if ($existingRev) {
                    $author_id = $existingRev['author_id'];
                    $currUser = Auth::getUser();

                    if ($author_id && ($author_id == $currUser['id'] || Auth::isStaff())) {
                        
                        $is_owner_comment = (floatval($existingRev['score'] ?? 0) == 0 || Auth::isOwner($existingRev['business_id']));
                        if ($is_owner_comment) {
                            $score = 0; 
                        } else {
                            $score_val = isset($_POST['score']) && $_POST['score'] !== '' ? floatval($_POST['score']) : null;
                            $score = ($score_val !== null && $score_val >= 1 && $score_val <= 10) ? $score_val : floatval($existingRev['score']);
                        }

                        $stmtUpdate = $db->prepare("UPDATE reviews SET score = ?, summary = ?, content = ?, is_edited = 1, updated_at = CURRENT_TIMESTAMP WHERE id = ? AND review_type = 'public'");
                        $stmtUpdate->execute([$score, $summary, $content, $review_id]);
                        $success_msg = $is_owner_comment ? "Your official owner comment has been updated successfully." : "Your review has been updated successfully.";
                    } else {
                        $error_msg = "You can only edit your own reviews.";
                    }
                } else {
                    $error_msg = "Review not found.";
                }
            } catch (Exception $ex) {
                $error_msg = "Failed to update review: " . $ex->getMessage();
            }
        } else {
            $error_msg = "Please fill out all required fields.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_public_review') {
    if (!Auth::isLoggedIn()) {
        $error_msg = "You must be logged in to delete a comment.";
    } else {
        $review_id = intval($_POST['review_id'] ?? 0);
        $user = Auth::getUser();

        $stmtCheck = $db->prepare("SELECT author_id FROM reviews WHERE id = ? AND review_type = 'public'");
        $stmtCheck->execute([$review_id]);
        $author_id = $stmtCheck->fetchColumn();

        if ($author_id && ($author_id == $user['id'] || Auth::isStaff())) {
            $stmtDelete = $db->prepare("DELETE FROM reviews WHERE id = ? AND review_type = 'public'");
            if ($stmtDelete->execute([$review_id])) {
                $success_msg = "Comment deleted successfully.";
            } else {
                $error_msg = "Failed to delete comment.";
            }
        } else {
            $error_msg = "Unauthorised action. You can only delete your own comments.";
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'request_rereview' && Auth::isLoggedIn()) {
    $business_id = intval($_POST['business_id'] ?? 0);
    $user = Auth::getUser();
    $notes = trim($_POST['rereview_notes'] ?? '');

    if (!Auth::isOwner($business_id)) {
        $error_msg = "Unauthorised action. Only the official business owner can request a re-review.";
    } elseif (empty($notes)) {
        $error_msg = "Please provide details/information regarding the business updates for the re-review.";
    } else {
        
        $stmtBizCat = $db->prepare("SELECT category FROM businesses WHERE id = ?");
        $stmtBizCat->execute([$business_id]);
        $biz_category = $stmtBizCat->fetchColumn();

        $rereview_default_price = defined('REREVIEW_FEE_AMOUNT') ? REREVIEW_FEE_AMOUNT : 10000.00;
        try {
            $stmtSet = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'rereview_default_price' LIMIT 1");
            $stmtSet->execute();
            $setVal = $stmtSet->fetchColumn();
            if ($setVal !== false && $setVal !== null && floatval($setVal) > 0) {
                $rereview_default_price = floatval($setVal);
            }
        } catch (Exception $e) {}

        $cat_custom_price = null;
        if (!empty($biz_category)) {
            try {
                $cat_price_query = $db->prepare("SELECT rereview_price FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1");
                $cat_price_query->execute([$biz_category]);
                $cat_custom_price = $cat_price_query->fetchColumn();
            } catch (Exception $e) {}
        }

        $fee = (!empty($cat_custom_price) && floatval($cat_custom_price) > 0) ? floatval($cat_custom_price) : $rereview_default_price;

        $stmtRequest = $db->prepare("INSERT INTO rereview_requests (business_id, owner_id, owner_username, notes, amount, payment_status) VALUES (?, ?, ?, ?, ?, 'pending')");
        $stmtRequest->execute([$business_id, $user['id'], $user['ucp_username'], $notes, $fee]);
        $request_id = $db->lastInsertId();

        $pay_target = "fleeca_pay.php?request_id=" . $request_id;
        header("Location: " . $pay_target);
        echo '<script>window.location.href = ' . json_encode($pay_target) . ';</script>';
        echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($pay_target) . '">';
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'submit_business_claim' && Auth::isLoggedIn()) {
    $business_id = intval($_POST['business_id'] ?? 0);
    $user = Auth::getUser();
    $activeChar = Auth::getActiveCharacter() ?: $user['ucp_username'];

    if ($business_id > 0) {
        if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
            $fileTmp = $_FILES['proof_image']['tmp_name'];
            $fileName = $_FILES['proof_image']['name'];
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

            if (in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $uploadDir = __DIR__ . '/uploads/claims/';
                if (!file_exists($uploadDir)) {
                    @mkdir($uploadDir, 0777, true);
                }

                $newFileName = 'claim_' . $business_id . '_' . time() . '_' . rand(100, 999) . '.' . $ext;
                $targetPath = $uploadDir . $newFileName;
                $dbPath = 'uploads/claims/' . $newFileName;

                if (move_uploaded_file($fileTmp, $targetPath)) {
                    $stmtClaim = $db->prepare("INSERT INTO business_claims (business_id, user_id, ucp_username, character_name, proof_image_url, status) VALUES (?, ?, ?, ?, ?, 'pending')");
                    $stmtClaim->execute([$business_id, $user['id'], $user['ucp_username'], $activeChar, $dbPath]);

                    Notification::sendToAdmins("New Business Ownership Claim", "User " . $user['ucp_username'] . " ({$activeChar}) submitted an ownership claim.", "admin.php?tab=business-claims");

                    $success_msg = "Your ownership claim for this business has been submitted successfully! An administrator will review your proof.";
                } else {
                    $error_msg = "Failed to upload proof image file. Please try again.";
                }
            } else {
                $error_msg = "Only JPG and PNG image files are allowed for proof submission.";
            }
        } else {
            $error_msg = "Please upload a valid proof image (JPG or PNG) showing your business ownership.";
        }
    }
}

if (isset($_GET['payment']) && $_GET['payment'] === 'success') {
    $success_msg = "Payment confirmed! Your re-review request has been submitted to the Spotlight Review team.";
} elseif (isset($_GET['payment']) && $_GET['payment'] === 'cancelled') {
    $error_msg = "Fleeca Bank payment was cancelled. Your re-review request has not been processed.";
}

require_once __DIR__ . '/header.php';

if ($slug) {

    $stmt = $db->prepare("SELECT * FROM businesses WHERE slug = :slug");
    $stmt->execute(['slug' => $slug]);
    $business = $stmt->fetch();

    if (!$business) {
        
        header("Location: business.php");
        exit;
    }

    if (!empty($business['ucp_owner'])) {
        $stmtPurgeOwner = $db->prepare("DELETE FROM reviews 
                                        WHERE business_id = ? 
                                        AND review_type = 'public' 
                                        AND score IS NOT NULL AND score > 0
                                        AND (
                                            author_id IN (SELECT id FROM users WHERE LOWER(ucp_username) = LOWER(?))
                                            OR LOWER(character_name) = LOWER(?)
                                        )");
        $stmtPurgeOwner->execute([$business['id'], $business['ucp_owner'], $business['ucp_owner']]);
    }

    $specific_review_id = isset($_GET['review_id']) ? intval($_GET['review_id']) : 0;

    if ($specific_review_id > 0 && Auth::isStaff()) {
        $stmtReview = $db->prepare("SELECT r.*, u.ucp_username, u.reviewer_alias, u.character_aliases FROM reviews r 
                                    LEFT JOIN users u ON r.author_id = u.id 
                                    WHERE r.id = :rev_id AND r.business_id = :biz_id AND r.review_type = 'official' LIMIT 1");
        $stmtReview->execute(['rev_id' => $specific_review_id, 'biz_id' => $business['id']]);
        $official_review = $stmtReview->fetch();
    } else {
        $preview_mode = isset($_GET['preview']) && $_GET['preview'] == '1' && Auth::isStaff();
        $status_clause = $preview_mode ? "(r.status = 'published' OR r.status = 'unpublished' OR r.status = 'ready_to_publish' OR r.status IS NULL)" : "(r.status = 'published' OR r.status IS NULL)";

        $stmtReview = $db->prepare("SELECT r.*, u.ucp_username, u.reviewer_alias, u.character_aliases FROM reviews r 
                                    LEFT JOIN users u ON r.author_id = u.id 
                                    WHERE r.business_id = :biz_id AND r.review_type = 'official' AND {$status_clause}
                                    ORDER BY r.version_number DESC, r.created_at DESC LIMIT 1");
        $stmtReview->execute(['biz_id' => $business['id']]);
        $official_review = $stmtReview->fetch();
    }

    $stmtHistory = $db->prepare("SELECT r.*, u.ucp_username, u.reviewer_alias, u.character_aliases FROM reviews r 
                                 LEFT JOIN users u ON r.author_id = u.id 
                                 WHERE r.business_id = :biz_id AND r.review_type = 'official' AND r.status = 'archived' 
                                 ORDER BY r.version_number DESC, r.created_at DESC");
    $stmtHistory->execute(['biz_id' => $business['id']]);
    $historical_reviews = $stmtHistory->fetchAll();

    $public_reviews = [];
    $avg_public_score = null;
    $public_reviews_count = 0;

    if (Auth::isLoggedIn()) {
        try {
            
            $revCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($revCols) {
                if (!in_array('character_name', $revCols)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN character_name TEXT DEFAULT NULL");
                }
                if (!in_array('is_edited', $revCols)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN is_edited INTEGER DEFAULT 0");
                }
                if (!in_array('updated_at', $revCols)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN updated_at DATETIME DEFAULT NULL");
                }
            }

            $usrCols = $db->query("PRAGMA table_info(users)")->fetchAll(PDO::FETCH_COLUMN, 1);
            if ($usrCols && !in_array('active_character', $usrCols)) {
                $db->exec("ALTER TABLE users ADD COLUMN active_character TEXT DEFAULT NULL");
            }

            try {
                $db->exec("UPDATE reviews SET character_name = (
                    SELECT COALESCE(u.active_character, u.ucp_username) FROM users u WHERE u.id = reviews.author_id
                ) WHERE character_name IS NULL OR TRIM(character_name) = ''");
            } catch (Exception $ex) {}

            $stmtPublic = $db->prepare("SELECT r.*, u.ucp_username, u.active_character, u.available_characters, u.character_roles FROM reviews r 
                                        LEFT JOIN users u ON r.author_id = u.id 
                                        WHERE r.business_id = :biz_id AND r.review_type = 'public' AND (r.status IS NULL OR r.status != 'hidden')
                                        ORDER BY CASE 
                                            WHEN (:owner IS NOT NULL AND :owner != '' AND (LOWER(u.ucp_username) = LOWER(:owner) OR LOWER(r.character_name) = LOWER(:owner))) THEN 0 
                                            ELSE 1 
                                        END ASC, r.created_at DESC");
            $stmtPublic->execute([
                'biz_id' => $business['id'],
                'owner' => $business['ucp_owner'] ?? ''
            ]);
            $public_reviews = $stmtPublic->fetchAll();
        } catch (Exception $ex) {
            
            try {
                $stmtPublicFallback = $db->prepare("SELECT r.*, u.ucp_username FROM reviews r LEFT JOIN users u ON r.author_id = u.id WHERE r.business_id = ? AND r.review_type = 'public' AND (r.status IS NULL OR r.status != 'hidden') ORDER BY r.created_at DESC");
                $stmtPublicFallback->execute([$business['id']]);
                $public_reviews = $stmtPublicFallback->fetchAll();
            } catch (Exception $e2) {}
        }

        $stmtAvg = $db->prepare("SELECT AVG(score) as avg_score, COUNT(*) as count_reviews FROM reviews WHERE business_id = :biz_id AND review_type = 'public' AND score > 0 AND (status IS NULL OR status != 'hidden')");
        $stmtAvg->execute(['biz_id' => $business['id']]);
        $public_stats = $stmtAvg->fetch();
        $avg_public_score = $public_stats['avg_score'] ? round($public_stats['avg_score'], 1) : null;
        $public_reviews_count = $public_stats['count_reviews'];
    }

    $rereview_default_price = 10000.00;
    try {
        $stmtSet = $db->prepare("SELECT setting_value FROM settings WHERE setting_key = 'rereview_default_price' LIMIT 1");
        $stmtSet->execute();
        $setVal = $stmtSet->fetchColumn();
        if ($setVal !== false && $setVal !== null) {
            $rereview_default_price = floatval($setVal);
        }
    } catch (Exception $e) {}

    $cat_custom_price = null;
    try {
        $cat_price_query = $db->prepare("SELECT rereview_price FROM categories WHERE LOWER(name) = LOWER(?) LIMIT 1");
        $cat_price_query->execute([$business['category'] ?? '']);
        $cat_custom_price = $cat_price_query->fetchColumn();
    } catch (Exception $e) {}

    $rereview_price = (!empty($cat_custom_price) && floatval($cat_custom_price) > 0) ? floatval($cat_custom_price) : $rereview_default_price;

    $active_rereview_req = null;
    $rereview_status_display = null; 
    $rereview_timer_seconds = 0;

    if (Auth::isLoggedIn() && Auth::isOwner($business['id'])) {
        try {
            
            $stmtActiveReq = $db->prepare("SELECT * FROM rereview_requests WHERE business_id = ? AND payment_status NOT IN ('Published', 'completed') ORDER BY created_at DESC LIMIT 1");
            $stmtActiveReq->execute([$business['id']]);
            $raw_req = $stmtActiveReq->fetch();

            if ($raw_req) {
                $created_time = strtotime($raw_req['created_at']);
                $now_time = time();
                $elapsed_seconds = $now_time - $created_time;

                if (strtolower($raw_req['payment_status']) === 'pending') {
                    if ($elapsed_seconds < 300) { 
                        $active_rereview_req = $raw_req;
                        $rereview_status_display = 'pending';
                        $rereview_timer_seconds = 300 - $elapsed_seconds;
                    } elseif ($elapsed_seconds < 330) { 
                        $db->prepare("UPDATE rereview_requests SET payment_status = 'cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$raw_req['id']]);
                        $raw_req['payment_status'] = 'cancelled';
                        $active_rereview_req = $raw_req;
                        $rereview_status_display = 'cancelled';
                        $rereview_timer_seconds = 330 - $elapsed_seconds;
                    } else { 
                        $db->prepare("UPDATE rereview_requests SET payment_status = 'cancelled', updated_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$raw_req['id']]);
                        $active_rereview_req = null;
                        $rereview_status_display = null;
                    }
                } elseif (strtolower($raw_req['payment_status']) === 'cancelled') {
                    
                    $updated_time = !empty($raw_req['updated_at']) ? strtotime($raw_req['updated_at']) : ($created_time + 300);
                    $elapsed_canc = time() - $updated_time;
                    if ($elapsed_canc >= 0 && $elapsed_canc < 30) {
                        $active_rereview_req = $raw_req;
                        $rereview_status_display = 'cancelled';
                        $rereview_timer_seconds = 30 - $elapsed_canc;
                    } else {
                        $active_rereview_req = null;
                        $rereview_status_display = null;
                    }
                } else {
                    
                    $active_rereview_req = $raw_req;
                    $rereview_status_display = strtolower($raw_req['payment_status']);
                }
            }
        } catch (Exception $e) {}
    }

    $page_title = $business['name'] . " - Official Review";
    ?>

    <!-- Inline Styles for exact Mockup Layout matching -->
    <style>
        .details-bg {
            background-color: #f7f4eb; /* Cream background matching Foto 2 & Scorecard mockup */
            color: #0b1320;
            padding: 40px 0 80px 0;
        }
        
        /* Top Card - Dark rounded layout */
        .top-card-container {
            background: linear-gradient(180deg, #0e1726 0%, #060b13 100%);
            border-radius: 24px;
            padding: 45px 50px;
            color: #ffffff;
            display: grid;
            grid-template-columns: 8fr 4fr;
            gap: 40px;
            align-items: center;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.15);
            margin-bottom: 30px;
        }

        .top-card-logo-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .top-card-logo {
            width: 48px;
            height: 48px;
            border-radius: 50%;
            border: 1.5px solid var(--color-gold);
            object-fit: cover;
        }

        .top-card-brand-title {
            font-family: 'Outfit', sans-serif;
            font-weight: 700;
            font-size: 13px;
            letter-spacing: 1px;
            color: #ffffff;
            text-transform: uppercase;
        }

        .top-card-brand-sub {
            font-family: 'Outfit', sans-serif;
            font-size: 11px;
            color: #8fa0be;
        }

        .top-card-label {
            font-family: 'Outfit', sans-serif;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: var(--color-gold);
            margin-bottom: 5px;
        }

        .top-card-title {
            font-family: 'Cinzel', serif;
            font-size: 50px;
            font-weight: 700;
            line-height: 1.1;
            margin-bottom: 20px;
        }

        .top-card-description {
            font-family: 'Outfit', sans-serif;
            font-size: 15px;
            color: #a4b3cd;
            line-height: 1.7;
        }

        .top-card-scorepanel {
            background-color: rgba(22, 36, 61, 0.3);
            border: 1px solid rgba(26, 42, 71, 0.8);
            border-radius: 18px;
            padding: 30px;
            text-align: center;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            height: 100%;
        }

        .top-card-scoretitle {
            font-family: 'Outfit', sans-serif;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #8fa0be;
            text-transform: uppercase;
            margin-bottom: 15px;
        }

        /* 8 Metadata Boxes Grid */
        .meta-boxes-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 40px;
        }

        .meta-box-card {
            background-color: #ffffff;
            border: 1.5px solid #eae5db;
            border-radius: 14px;
            padding: 16px 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .meta-box-label {
            font-family: 'Outfit', sans-serif;
            font-size: 9px;
            font-weight: 700;
            color: #7c8ba1;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 6px;
        }

        .meta-box-value {
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 700;
            color: #0b1320;
        }

        /* Two-Column Split Layout */
        .scorecard-split-layout {
            display: grid;
            grid-template-columns: 6.8fr 5.2fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        .scorecard-left-box {
            background-color: #ffffff;
            border: 1.5px solid #eae5db;
            border-radius: 20px;
            padding: 40px;
        }

        .scorecard-right-box {
            background-color: #faf8f5;
            border: 1.5px solid #eae5db;
            border-left: 4px solid var(--color-gold);
            border-radius: 20px;
            padding: 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .scorecard-section-title {
            font-family: 'Cinzel', serif;
            font-size: 32px;
            font-weight: 700;
            color: #0b1320;
            margin-bottom: 30px;
        }

        /* Category Scores elements */
        .score-item-row {
            margin-bottom: 22px;
        }

        .score-item-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            margin-bottom: 8px;
        }

        .score-item-label {
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 600;
            color: #0b1320;
        }

        .score-item-val {
            font-family: 'Outfit', sans-serif;
            font-size: 14px;
            font-weight: 700;
            color: #0b1320;
        }

        .score-item-val span {
            font-size: 10px;
            font-weight: 500;
            color: #7c8ba1;
        }

        .progress-bar-bg {
            width: 100%;
            height: 8px;
            background-color: #eae5db;
            border-radius: 4px;
            overflow: hidden;
        }

        .progress-bar-fill {
            height: 100%;
            border-radius: 4px;
        }

        /* Subscore Progress Bar Colors */
        .bar-color-strong { background-color: #1b8755; }  /* Green */
        .bar-color-solid  { background-color: #d4af37; }  /* Gold */
        .bar-color-poor   { background-color: #dc3545; }  /* Red */

        /* Quick Verdict styled pills */
        .verdict-info-pill {
            background-color: #f5f0e6;
            border-radius: 8px;
            padding: 12px 16px;
            font-size: 12.5px;
            font-weight: 500;
            margin-bottom: 12px;
            color: #0b1320;
        }

        .legend-container {
            display: flex;
            gap: 8px;
            margin-top: 25px;
            justify-content: space-between;
        }

        .legend-pill {
            flex-grow: 1;
            text-align: center;
            font-size: 10px;
            font-weight: 700;
            padding: 6px 4px;
            border-radius: 12px;
            color: #0b1320;
            text-transform: uppercase;
        }

        /* Community / OAuth restriction layout */
        .community-section-lock {
            background-color: #ffffff;
            border: 1.5px solid #eae5db;
            border-radius: 20px;
            padding: 50px 30px;
            text-align: center;
            margin-top: 50px;
        }

        .community-section-lock i {
            font-size: 48px;
            color: var(--color-gold);
            margin-bottom: 20px;
        }

        /* Bright green highlighted owner card for public reviews (Pinned to top) */
        .owner-highlighted-review {
            border: 2px solid #10b981 !important;
            background: linear-gradient(135deg, rgba(16, 185, 129, 0.08) 0%, #ffffff 100%) !important;
            box-shadow: 0 4px 20px rgba(16, 185, 129, 0.15) !important;
            position: relative;
        }

        .owner-review-badge {
            background-color: #10b981;
            color: #ffffff;
            font-size: 10px;
            font-weight: 800;
            padding: 2px 8px;
            border-radius: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 2px 6px rgba(16, 185, 129, 0.3);
            display: inline-flex;
            align-items: center;
            gap: 4px;
            vertical-align: middle;
            margin-left: 8px;
        }
    </style>

    <div class="details-bg">
        <div class="container" style="max-width: 1000px;">
            
            <!-- Back navigation & Business Owner Action Button -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; flex-wrap: wrap; gap: 15px;">
                <a href="business.php" style="color: #53627a; font-size: 14px; display: inline-flex; align-items: center; gap: 8px; font-weight: 500;">
                    <i class="fa-solid fa-arrow-left-long"></i> Back to Official Reviews
                </a>

                <?php if (Auth::isLoggedIn() && Auth::isOwner($business['id'])): ?>
                    <?php if ($active_rereview_req && $rereview_status_display === 'cancelled'): ?>
                        <button type="button" class="btn-gold" disabled style="opacity: 0.85; cursor: not-allowed; padding: 8px 18px; font-size: 13px; border-radius: 6px; display: inline-flex; align-items: center; gap: 8px; background-color: #dc2626; border-color: #b91c1c; color: white !important;" title="Re-review request cancelled due to 5 minute payment timeout">
                            <i class="fa-solid fa-circle-xmark"></i> Re-Review Cancelled
                        </button>
                    <?php elseif ($active_rereview_req): ?>
                        <button type="button" class="btn-gold" disabled style="opacity: 0.75; cursor: not-allowed; padding: 8px 18px; font-size: 13px; border-radius: 6px; display: inline-flex; align-items: center; gap: 8px; background-color: #2563eb; border-color: #1d4ed8; color: white !important;" title="An active re-review request is currently in progress">
                            <i class="fa-solid fa-clock-rotate-left"></i> Re-Review Active: <?php echo htmlspecialchars($active_rereview_req['payment_status']); ?>
                        </button>
                    <?php else: ?>
                        <button onclick="openReReviewModal()" class="btn-gold" style="padding: 8px 18px; font-size: 13px; cursor: pointer; border-radius: 6px; display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-rotate-right"></i> Request & Pay for Re-Review (GTA$ <?php echo number_format($rereview_price); ?>)
                        </button>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <!-- CLAIM BUSINESS PROMPT (If business has no owner assigned) -->
            <?php if (empty($business['ucp_owner'])): ?>
                <div style="background: linear-gradient(135deg, #0b1320 0%, #16243d 100%); border: 1.5px solid var(--color-gold); border-radius: 16px; padding: 20px 25px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; color: #ffffff; box-shadow: 0 10px 25px rgba(0,0,0,0.1);">
                    <div>
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                            <i class="fa-solid fa-building-circle-check" style="color: var(--color-gold); font-size: 20px;"></i>
                            <h3 class="font-serif" style="margin: 0; font-size: 18px; color: #ffffff;">Do You Own This Business?</h3>
                        </div>
                        <p style="margin: 0; font-size: 13px; color: #cbd5e1;">
                            If you are the official owner or manager of <strong><?php echo htmlspecialchars($business['name']); ?></strong>, submit proof of ownership to claim management rights.
                        </p>
                    </div>
                    <div>
                        <a href="https://discord.gg/4qgdEnrBR" target="_blank" rel="noopener noreferrer" class="btn-gold" style="padding: 10px 20px; font-size: 13px; font-weight: 700; white-space: nowrap; border-radius: 8px; text-decoration: none; display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fa-brands fa-discord" style="font-size: 15px;"></i> Claim Business
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if ($active_rereview_req): ?>
                <?php if ($rereview_status_display === 'cancelled'): ?>
                    <div style="background-color: #fef2f2; border: 1.5px solid #fecaca; padding: 18px 24px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; gap: 15px; color: #991b1b;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <i class="fa-solid fa-circle-xmark" style="font-size: 26px; color: #dc2626;"></i>
                            <div>
                                <strong style="font-size: 15px; display: block; color: #7f1d1d;">RE-REVIEW REQUEST CANCELLED (#<?php echo $active_rereview_req['id']; ?>)</strong>
                                <span style="font-size: 13px;">Current Status: <strong style="color: #dc2626; text-transform: uppercase;">CANCELLED</strong> • Payment timeout (5 minutes expired)</span>
                            </div>
                        </div>
                        <span style="background: #dc2626; color: #ffffff; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                            CANCELLED
                        </span>
                    </div>
                <?php else: ?>
                    <div style="background-color: #eff6ff; border: 1.5px solid #93c5fd; padding: 18px 24px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; gap: 15px; color: #1e40af;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <i class="fa-solid fa-clock-rotate-left" style="font-size: 26px; color: #3b82f6;"></i>
                            <div>
                                <strong style="font-size: 15px; display: block; color: #1e3a8a;">RE-REVIEW REQUEST IN PROGRESS (#<?php echo $active_rereview_req['id']; ?>)</strong>
                                <span style="font-size: 13px;">Current Status: <strong style="color: #2563eb; text-transform: uppercase;"><?php echo htmlspecialchars($active_rereview_req['payment_status']); ?></strong> • Submitted: <strong><?php echo date("d M Y H:i", strtotime($active_rereview_req['created_at'])); ?></strong></span>
                            </div>
                        </div>
                        <span style="background: #2563eb; color: #ffffff; padding: 6px 14px; border-radius: 20px; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                            <?php echo htmlspecialchars($active_rereview_req['payment_status']); ?>
                        </span>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($active_rereview_req && $rereview_timer_seconds > 0): ?>
                <script>
                    setTimeout(function() {
                        window.location.reload();
                    }, <?php echo ($rereview_timer_seconds + 1) * 1000; ?>);
                </script>
            <?php endif; ?>

            <?php if (isset($success_msg)): ?>
                <div style="background-color: var(--color-success-bg); border: 1px solid var(--color-success-border); color: var(--color-success-text); padding: 15px; border-radius: 4px; margin-bottom: 30px; font-size: 14px;">
                    <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success_msg); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($error_msg)): ?>
                <div style="background-color: var(--color-danger-bg); border: 1px solid var(--color-danger-border); color: var(--color-danger-text); padding: 15px; border-radius: 4px; margin-bottom: 30px; font-size: 14px;">
                    <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <?php if (isset($official_review) && $official_review && (in_array($official_review['status'], ['unpublished', 'ready_to_publish', 'pending_approval']) || isset($_GET['preview']))): ?>
                <div style="background-color: #fffbeb; border: 1.5px solid #fde68a; padding: 18px 24px; border-radius: 12px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; gap: 12px; color: #92400e;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-eye-slash" style="font-size: 24px; color: #d97706;"></i>
                        <div>
                            <strong style="font-size: 15px; display: block; color: #78350f;">STAFF PREVIEW MODE: Review Status is <?php echo strtoupper(htmlspecialchars($official_review['status'] ?? 'UNPUBLISHED')); ?></strong>
                            <span style="font-size: 12.5px;">This review page is currently hidden from the public. Only logged-in Staff and Admins can view this live preview.</span>
                        </div>
                    </div>
                    <?php if (Auth::isAdmin() && $official_review['status'] === 'unpublished'): ?>
                        <form method="POST" action="admin.php?tab=manage-businesses">
                            <input type="hidden" name="action" value="restore_review">
                            <input type="hidden" name="review_id" value="<?php echo $official_review['id']; ?>">
                            <button type="submit" class="btn-gold" style="padding: 6px 14px; font-size: 12px; white-space: nowrap;">
                                <i class="fa-solid fa-eye"></i> Restore & Publish
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($official_review): ?>
                <!-- 1. TOP CARD (DARK SCORECARD BLOCK) -->
                <div class="top-card-container">
                    <div class="top-card-info">
                        <div class="top-card-logo-header">
                            <img class="top-card-logo" src="<?php echo !empty($business['logo_url']) ? htmlspecialchars($business['logo_url']) : 'assets/euf_logo.png'; ?>" alt="Spotlight Logo" referrerpolicy="no-referrer">
                            <div>
                                <div class="top-card-brand-title">SPOTLIGHT REVIEWS</div>
                                <div class="top-card-brand-sub">Independent business reviews, ratings and recognition across Los Santos.</div>
                            </div>
                        </div>
                        <div class="top-card-label">REVIEWED BUSINESS</div>
                        <h1 class="top-card-title" style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <span><?php echo htmlspecialchars($business['name']); ?></span>
                            <?php if (!empty($business['status']) && $business['status'] !== 'Active'): ?>
                                <span style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 4px 12px; border-radius: 20px; font-size: 13px; font-family: var(--font-sans); font-weight: 700; text-transform: uppercase;">
                                    <i class="fa-solid fa-triangle-exclamation"></i> <?php echo htmlspecialchars($business['status']); ?>
                                </span>
                            <?php endif; ?>
                        </h1>
                        <p class="top-card-description">
                            <?php echo nl2br(htmlspecialchars($official_review['summary'])); ?>
                        </p>
                        <?php $rating_band_info = getSpotlightRatingBand($official_review['score']); ?>
                        <div style="background: rgba(255, 255, 255, 0.05); border: 1px solid rgba(197, 168, 128, 0.35); border-radius: 12px; padding: 14px 18px; margin-top: 15px; font-size: 13.5px; line-height: 1.5; color: #cbd5e1;">
                            <strong><?php echo htmlspecialchars($business['name']); ?></strong> received a Spotlight Score of <strong><?php echo number_format($official_review['score'], 1); ?>/10</strong> and has been rated <strong><?php echo htmlspecialchars($rating_band_info['title']); ?></strong>. This review reflects an anonymous spotlight visit with <strong><?php echo intval($official_review['num_reviewers'] ?? 1); ?></strong> reviewer<?php echo intval($official_review['num_reviewers'] ?? 1) > 1 ? 's' : ''; ?> assessing the experience across core standards and business-specific criteria.
                        </div>
                    </div>

                    <!-- Right side visual radial score box -->
                    <div class="top-card-scorepanel">
                        <span class="top-card-scoretitle">SPOTLIGHT SCORE</span>
                        
                        <?php 
                            $score = min(10.0, floatval($official_review['score']));
                            $max_score = 10.0;
                            $radius = 42;
                            $circumference = 2 * M_PI * $radius;
                            $dashoffset = $circumference * (1 - ($score / $max_score));
                        ?>
                        <div class="radial-gauge-container" style="width: 130px; height: 130px;">
                            <svg class="radial-gauge-svg" width="130" height="130" viewBox="0 0 100 100">
                                <circle class="radial-gauge-bg" cx="50" cy="50" r="<?php echo $radius; ?>" style="stroke: #16243d; stroke-width: 9;" />
                                <circle class="radial-gauge-fill" cx="50" cy="50" r="<?php echo $radius; ?>" 
                                        stroke-dasharray="<?php echo $circumference; ?>" 
                                        stroke-dashoffset="<?php echo $dashoffset; ?>" 
                                        style="stroke-width: 9; stroke: var(--color-gold);" />
                            </svg>
                            <div class="radial-gauge-text">
                                <span class="gauge-value" style="font-size: 26px; color: #ffffff;"><?php echo number_format($score, 1); ?></span>
                                <span class="gauge-total" style="color: #8fa0be;">/<?php echo intval($max_score); ?></span>
                            </div>
                        </div>
                        
                        <?php 
                            
                            $display_rating_badge = 'Recommended';
                            $badge_class = 'badge-recommended';
                            
                            if ($score >= 9.5) {
                                $display_rating_badge = 'Spotlight Elite';
                                $badge_class = 'badge-spotlight-elite';
                            } elseif ($score >= 9.0) {
                                $display_rating_badge = 'Outstanding';
                                $badge_class = 'badge-outstanding';
                            } elseif ($score >= 8.0) {
                                $display_rating_badge = 'Highly Recommended';
                                $badge_class = 'badge-highly-recommended';
                            } elseif ($score >= 7.0) {
                                $display_rating_badge = 'Recommended';
                                $badge_class = 'badge-recommended';
                            } elseif ($score >= 6.0) {
                                $display_rating_badge = 'Fair';
                                $badge_class = 'badge-fair';
                            } elseif ($score >= 5.0) {
                                $display_rating_badge = 'Mixed Experience';
                                $badge_class = 'badge-mixed-experience';
                            } else {
                                $display_rating_badge = 'Needs Improvement';
                                $badge_class = 'badge-needs-improvement';
                            }

                            if (!empty($official_review['status_badge']) && in_array($official_review['status_badge'], ['Spotlight Elite', 'Outstanding', 'Highly Recommended', 'Recommended', 'Fair', 'Mixed Experience', 'Needs Improvement'])) {
                                $display_rating_badge = $official_review['status_badge'];
                            }
                        ?>
                        <div class="badge-status <?php echo $badge_class; ?>" style="width: 100%; border-radius: 20px; font-size: 11px;">
                            <?php echo htmlspecialchars($display_rating_badge); ?>
                        </div>
                    </div>
                </div>

                <!-- 2. MIDDLE ROW OF 8 METADATA BOXES -->
                <?php 
                    $scores_list = [];
                    if (!empty($official_review['question_scores'])) {
                        $decoded_snapshot = json_decode($official_review['question_scores'], true);
                        if (is_array($decoded_snapshot)) {
                            foreach ($decoded_snapshot as $qLabel => $qVal) {
                                $scores_list[] = [
                                    'label' => $qLabel,
                                    'val' => ($qVal === 'N/A' || $qVal === 'NA') ? 'N/A' : floatval($qVal)
                                ];
                            }
                        }
                    }

                    if (empty($scores_list)) {
                        $fixed_categories = [
                            ['label' => 'First Impression', 'field' => 'score_first_impression'],
                            ['label' => 'Interior Design / Environment', 'field' => 'score_interior'],
                            ['label' => 'Customer Service', 'field' => 'score_service'],
                            ['label' => 'Staff Efficiency', 'field' => 'score_staff'],
                            ['label' => 'Price & Value', 'field' => 'score_price'],
                            ['label' => 'Professionalism', 'field' => 'score_professionalism']
                        ];
                        foreach($fixed_categories as $cat) {
                            $val = isset($official_review[$cat['field']]) ? $official_review[$cat['field']] : null;
                            if ($val !== null) {
                                $scores_list[] = [
                                    'label' => $cat['label'],
                                    'val' => floatval($val)
                                ];
                            }
                        }
                        for($i = 1; $i <= 3; $i++) {
                            $name_val = isset($official_review["custom_cat{$i}_name"]) ? trim($official_review["custom_cat{$i}_name"]) : '';
                            $score_val = isset($official_review["custom_cat{$i}_score"]) ? $official_review["custom_cat{$i}_score"] : null;
                            if (!empty($name_val) && $score_val !== null) {
                                $scores_list[] = [
                                    'label' => $name_val,
                                    'val' => floatval($score_val)
                                ];
                            }
                        }
                    }

                    if (empty($scores_list)) {
                        try {
                            $stmtCQ = $db->prepare("SELECT cq.question_text FROM category_questions cq JOIN categories c ON cq.category_id = c.id WHERE LOWER(c.name) = LOWER(?) ORDER BY cq.order_index ASC, cq.id ASC");
                            $stmtCQ->execute([$business['category'] ?? '']);
                            $cq_rows = $stmtCQ->fetchAll(PDO::FETCH_COLUMN);
                            if (!empty($cq_rows)) {
                                foreach ($cq_rows as $qText) {
                                    $scores_list[] = [
                                        'label' => $qText,
                                        'val' => floatval($official_review['score'] ?? 5.0)
                                    ];
                                }
                            }
                        } catch (Exception $e) {}
                    }

                    $subscores_sum = 0;
                    $categories_scored = 0;
                    foreach ($scores_list as $si) {
                        if ($si['val'] !== 'N/A') {
                            $subscores_sum += floatval($si['val']);
                            $categories_scored++;
                        }
                    }

                    $overall_sub_score_text = $categories_scored > 0 ? number_format($subscores_sum, 1) . '/' . ($categories_scored * 10) : number_format(floatval($official_review['score'] ?? 0), 1) . '/10';
                ?>
                <div class="meta-boxes-grid">
                    <!-- Box 1 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">BUSINESS TYPE</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['business_type'] ?? $business['category']); ?></span>
                    </div>
                    <!-- Box 2 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">REVIEW TYPE</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['review_type_label'] ?? 'Anonymous Spotlight Visit'); ?></span>
                    </div>
                    <!-- Box 3 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">REVIEW DATE(S)</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['review_date'] ?? 'N/A'); ?></span>
                    </div>
                    <!-- Box 4 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">NUMBER OF REVIEWERS</span>
                        <span class="meta-box-value"><?php echo intval($official_review['num_reviewers'] ?? 1); ?></span>
                    </div>
                    <!-- Box 5 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">OVERALL SCORE</span>
                        <span class="meta-box-value"><?php echo $overall_sub_score_text; ?></span>
                    </div>
                    <!-- Box 6 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">RE-REVIEW STATUS</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['rereview_status'] ?? 'Current'); ?></span>
                    </div>
                    <!-- Box 7 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">REVIEW ID</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['review_id_code'] ?? 'SPOT-'.str_pad($business['id'], 4, '0', STR_PAD_LEFT)); ?></span>
                    </div>
                    <!-- Box 8 -->
                    <div class="meta-box-card">
                        <span class="meta-box-label">REVIEW VALIDITY</span>
                        <span class="meta-box-value"><?php echo htmlspecialchars($official_review['review_validity'] ?? 'Current for 6 months'); ?></span>
                    </div>
                </div>

                <!-- PHOTO GALLERY (Placed ABOVE Category Scorecard & Quick Verdict) -->
                <?php
                    $gallery_list = [];
                    if (!empty($official_review['gallery_images'])) {
                        $decoded_g = json_decode($official_review['gallery_images'], true);
                        if (is_array($decoded_g)) {
                            $gallery_list = array_values(array_filter($decoded_g));
                        }
                    }
                ?>
                <!-- PHOTO GALLERY WITH 2 IMAGES PER PAGE PAGINATION (< 1 2 3 >) -->
                <?php if (!empty($gallery_list)): ?>
                    <?php
                        $total_gallery_imgs = count($gallery_list);
                        $per_page = 2;
                        $total_g_pages = max(1, ceil($total_gallery_imgs / $per_page));
                        $gallery_chunks = array_chunk($gallery_list, $per_page);
                    ?>
                    <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 20px; padding: 30px; margin-top: 30px; margin-bottom: 30px; box-shadow: 0 10px 30px rgba(0,0,0,0.02);">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 10px;">
                            <h2 class="scorecard-section-title" style="margin: 0; font-size: 22px; display: flex; align-items: center; gap: 10px;">
                                <i class="fa-solid fa-images" style="color: var(--color-gold);"></i> Business Photo Gallery
                            </h2>
                            <span style="font-size: 13px; color: #78716c; font-weight: 600;">
                                <?php echo $total_gallery_imgs; ?> Photo<?php echo $total_gallery_imgs > 1 ? 's' : ''; ?> Available
                            </span>
                        </div>

                        <!-- GALLERY PAGES CONTAINER -->
                        <div id="galleryPagesContainer">
                            <?php foreach ($gallery_chunks as $pageIndex => $chunk): ?>
                                <div class="gallery-page-slide" id="galleryPage_<?php echo ($pageIndex + 1); ?>" style="display: <?php echo $pageIndex === 0 ? 'grid' : 'none'; ?>; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 20px;">
                                    <?php foreach ($chunk as $gImg): ?>
                                        <div style="position: relative; border-radius: 14px; overflow: hidden; height: 260px; border: 1.5px solid #eae5db; background: #0b1320; box-shadow: 0 4px 15px rgba(0,0,0,0.05);">
                                            <a href="<?php echo htmlspecialchars($gImg); ?>" target="_blank" title="Click to view full size image">
                                                <img src="<?php echo htmlspecialchars($gImg); ?>" alt="Business Photo" referrerpolicy="no-referrer" style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.35s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                                            </a>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- PAGINATION CONTROLS (LOWER CENTER BELOW GALLERY) -->
                        <?php if ($total_g_pages >= 1): ?>
                            <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 25px; border-top: 1px dashed #eae5db; padding-top: 20px;">
                                <button type="button" id="btnPrevGallery" onclick="prevGalleryPage()" style="background: #f5f0eb; border: 1px solid #dcd6cd; color: #1c1917; width: 34px; height: 34px; border-radius: 8px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" title="Previous Page">
                                    <i class="fa-solid fa-chevron-left" style="font-size: 11px;"></i>
                                </button>

                                <?php for ($p = 1; $p <= $total_g_pages; $p++): ?>
                                    <button type="button" id="btnGPage_<?php echo $p; ?>" onclick="showGalleryPage(<?php echo $p; ?>)" style="background: <?php echo $p === 1 ? 'var(--color-gold)' : '#ffffff'; ?>; color: <?php echo $p === 1 ? '#ffffff' : '#44403c'; ?>; border: 1px solid <?php echo $p === 1 ? 'var(--color-gold)' : '#dcd6cd'; ?>; min-width: 34px; height: 34px; padding: 0 10px; border-radius: 8px; font-size: 13px; font-weight: 700; cursor: pointer; transition: all 0.2s;">
                                        <?php echo $p; ?>
                                    </button>
                                <?php endfor; ?>

                                <button type="button" id="btnNextGallery" onclick="nextGalleryPage()" style="background: #f5f0eb; border: 1px solid #dcd6cd; color: #1c1917; width: 34px; height: 34px; border-radius: 8px; font-weight: 700; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;" title="Next Page">
                                    <i class="fa-solid fa-chevron-right" style="font-size: 11px;"></i>
                                </button>
                            </div>

                            <script>
                            var currentGPage = 1;
                            var maxGPages = <?php echo $total_g_pages; ?>;

                            function showGalleryPage(page) {
                                if (page < 1 || page > maxGPages) return;
                                currentGPage = page;
                                for (var i = 1; i <= maxGPages; i++) {
                                    var slide = document.getElementById('galleryPage_' + i);
                                    var btn = document.getElementById('btnGPage_' + i);
                                    if (slide) slide.style.display = (i === page) ? 'grid' : 'none';
                                    if (btn) {
                                        btn.style.background = (i === page) ? 'var(--color-gold)' : '#ffffff';
                                        btn.style.color = (i === page) ? '#ffffff' : '#44403c';
                                        btn.style.borderColor = (i === page) ? 'var(--color-gold)' : '#dcd6cd';
                                    }
                                }
                            }

                            function prevGalleryPage() {
                                if (currentGPage > 1) {
                                    showGalleryPage(currentGPage - 1);
                                }
                            }

                            function nextGalleryPage() {
                                if (currentGPage < maxGPages) {
                                    showGalleryPage(currentGPage + 1);
                                }
                            }
                            </script>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- 3. TWO-COLUMN SPLIT: CATEGORY SCORECARD & QUICK VERDICT -->
                <div class="scorecard-split-layout">
                    
                    <!-- Left: Category Scorecard (Dynamic Progress Bars) -->
                    <div class="scorecard-left-box">
                        <h2 class="scorecard-section-title">Category Scorecard</h2>
                        
                        <?php 
                        if (empty($scores_list)) {
                            try {
                                $stmtCQ = $db->prepare("SELECT cq.question_text FROM category_questions cq JOIN categories c ON cq.category_id = c.id WHERE LOWER(c.name) = LOWER(?) ORDER BY cq.order_index ASC, cq.id ASC");
                                $stmtCQ->execute([$business['category'] ?? '']);
                                $cq_rows = $stmtCQ->fetchAll(PDO::FETCH_COLUMN);
                                if (!empty($cq_rows)) {
                                    foreach ($cq_rows as $qText) {
                                        $scores_list[] = [
                                            'label' => $qText,
                                            'val' => floatval($official_review['score'] ?? 5.0)
                                        ];
                                    }
                                }
                            } catch (Exception $e) {}
                        }
                        $categories_scored = count(array_filter($scores_list, function($item) { return $item['val'] !== 'N/A'; }));

                        foreach($scores_list as $score_item):
                            $val = $score_item['val'];
                            $is_na = ($val === 'N/A');
                            
                            $bar_color_class = 'bar-color-solid';
                            if (!$is_na) {
                                if ($val >= 8.0) {
                                    $bar_color_class = 'bar-color-strong';
                                } elseif ($val < 6.0) {
                                    $bar_color_class = 'bar-color-poor';
                                }
                            }
                        ?>
                            <div class="score-item-row">
                                <div class="score-item-header">
                                    <span class="score-item-label"><?php echo htmlspecialchars($score_item['label']); ?></span>
                                    <span class="score-item-val">
                                        <?php if ($is_na): ?>
                                            <span style="background: rgba(156, 163, 175, 0.2); color: #6b7280; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 700;">N/A</span>
                                        <?php else: ?>
                                            <?php echo number_format($val, 1); ?> <span>/ 10</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                                <div class="progress-bar-bg">
                                    <div class="progress-bar-fill <?php echo $bar_color_class; ?>" style="width: <?php echo $is_na ? '0%' : ($val * 10) . '%'; ?>;"></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Right: Quick Verdict Card -->
                    <div class="scorecard-right-box">
                        <div>
                            <h2 class="scorecard-section-title">Quick Verdict</h2>
                            <p style="font-size: 14.5px; line-height: 1.7; color: #53627a; margin-bottom: 30px;">
                                <?php 
                                    $offCharName = !empty($official_review['character_name']) ? $official_review['character_name'] : '';
                                    $offAlias = Auth::getReviewerAlias($official_review, $offCharName);
                                    $offSummary = $official_review['summary'] ?? '';
                                    if (preg_match('/Assessment by (.+?)\s*(\(|$)/i', $offSummary)) {
                                        $offSummary = preg_replace('/Assessment by (.+?)\s*(\(|$)/i', 'Assessment by ' . $offAlias . ' $2', $offSummary);
                                    }
                                    echo htmlspecialchars($offSummary); 
                                ?>
                            </p>
                            
                            <!-- Detailed Verdict pills -->
                            <div class="verdict-info-pill">
                                <span style="color: #7c8ba1;">Rating:</span> <strong><?php echo htmlspecialchars($display_rating_badge); ?></strong>
                            </div>
                            <div class="verdict-info-pill">
                                <span style="color: #7c8ba1;">Score:</span> <strong><?php echo number_format($score, 1); ?>/10</strong>
                            </div>
                            <div class="verdict-info-pill">
                                <span style="color: #7c8ba1;">Scoring basis:</span> <strong>Average of <?php echo $categories_scored; ?> categories by <?php echo intval($official_review['num_reviewers'] ?? 1); ?> reviewers</strong>
                            </div>
                            <div class="verdict-info-pill">
                                <span style="color: #7c8ba1;">Reviewed through:</span> <strong><?php echo htmlspecialchars($official_review['review_type_label'] ?? 'Anonymous Spotlight Visit'); ?></strong>
                            </div>
                        </div>

                        <!-- Verdict Score Legend (3 Top, 3 Middle, 1 Giant Bottom) -->
                        <div>
                            <div class="legend-container" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 6px; margin-top: 25px;">
                                <!-- Row 1: Top 3 Tiers (Highest) -->
                                <div class="legend-pill" style="background-color: #e2c499; color: #0b1320; font-size: 9.5px; padding: 8px 4px; font-weight: 800;" title="9.5 to 10.0">9.5–10.0<br>SPOTLIGHT ELITE</div>
                                <div class="legend-pill" style="background-color: #a5f3fc; color: #164e63; font-size: 9.5px; padding: 8px 4px; font-weight: 700;" title="9.0 to 9.4">9.0–9.4<br>OUTSTANDING</div>
                                <div class="legend-pill" style="background-color: #bbf7d0; color: #14532d; font-size: 9.5px; padding: 8px 4px; font-weight: 700;" title="8.0 to 8.9">8.0–8.9<br>HIGHLY RECOMMENDED</div>
                                
                                <!-- Row 2: Middle 3 Tiers -->
                                <div class="legend-pill" style="background-color: #d9f99d; color: #365314; font-size: 9.5px; padding: 8px 4px; font-weight: 700;" title="7.0 to 7.9">7.0–7.9<br>RECOMMENDED</div>
                                <div class="legend-pill" style="background-color: #fef9c3; color: #854d0e; font-size: 9.5px; padding: 8px 4px; font-weight: 700;" title="6.0 to 6.9">6.0–6.9<br>FAIR</div>
                                <div class="legend-pill" style="background-color: #ffedd5; color: #9a3412; font-size: 9.5px; padding: 8px 4px; font-weight: 700;" title="5.0 to 5.9">5.0–5.9<br>MIXED EXPERIENCE</div>

                                <!-- Row 3: Bottom 1 Giant Tier (Spans all 3 columns) -->
                                <div class="legend-pill" style="grid-column: span 3; background-color: #f8d7da; color: #842029; font-size: 10px; padding: 9px 4px; font-weight: 700;" title="Under 5.0">&lt; 5.0<br>NEEDS IMPROVEMENT</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. OUR FINDINGS SECTION (Image 2) -->
                <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 20px; padding: 35px; margin-top: 30px; margin-bottom: 40px; box-shadow: 0 10px 30px rgba(0,0,0,0.02);">
                    <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; border-bottom: 1.5px solid #eae5db; padding-bottom: 15px;">
                        <h2 class="scorecard-section-title" style="margin: 0; font-size: 26px;">Our Findings</h2>
                        
                        <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                            <span style="background-color: #f5f0e6; border-radius: 20px; padding: 6px 14px; font-size: 11.5px; font-weight: 600; color: #0b1320;">
                                <i class="fa-solid fa-users text-gold"></i> Scoring basis: Average of <?php echo intval($official_review['num_reviewers'] ?? 1); ?> anonymous reviewer<?php echo intval($official_review['num_reviewers'] ?? 1) > 1 ? 's' : ''; ?>
                            </span>
                            <span style="background-color: #f5f0e6; border-radius: 20px; padding: 6px 14px; font-size: 11.5px; font-weight: 600; color: #0b1320;">
                                <i class="fa-solid fa-user-ninja text-gold"></i> Reviewed through: Anonymous Spotlight Visit
                            </span>
                        </div>
                    </div>
                    
                    <div style="font-family: 'Outfit', sans-serif; font-size: 15px; line-height: 1.8; color: #2c3e50; white-space: pre-line;">
                        <?php echo htmlspecialchars($official_review['content']); ?>
                    </div>
                </div>

                <!-- 6. HOW SPOTLIGHT REVIEWS WORK (Image 3) -->
                <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 20px; padding: 35px; margin-bottom: 30px;">
                    <h2 class="font-serif" style="font-size: 24px; color: #0b1320; margin-bottom: 8px;">How Spotlight Reviews Work</h2>
                    <p style="color: #53627a; font-size: 13.5px; margin-bottom: 25px;">
                        Spotlight Reviews uses anonymous visits, multiple reviewers and category-based scoring to assess businesses in a consistent, fair and transparent way.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px;">
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">Anonymous Visits</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">Businesses are not told when reviewers are attending.</span>
                        </div>
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">Minimum Two Reviewers</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">Spotlight only publishes after two or more reviewers have assessed the location.</span>
                        </div>
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">Unbiased Reviewers</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">We avoid sending reviewers with known personal, financial or business conflicts.</span>
                        </div>
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">No Paid Scores</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">Reviews cannot be bought, influenced or upgraded through payment.</span>
                        </div>
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">Cross-Checked Results</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">Major scoring differences are reviewed before a final score is published.</span>
                        </div>
                        <div style="background: #fcfaf5; border: 1px solid #eae5db; border-radius: 12px; padding: 18px;">
                            <strong style="color: #0b1320; font-size: 14px; display: block; margin-bottom: 6px;">Average-Based Scoring</strong>
                            <span style="font-size: 12.5px; color: #53627a; line-height: 1.4; display: block;">Final results are based on combined reviewer observations and category scoring.</span>
                        </div>
                    </div>
                </div>

                <!-- 7. INTEGRITY STATEMENT & RE-REVIEW POLICY (Image 3) -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px; margin-bottom: 30px;">
                    <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-left: 5px solid #059669; border-radius: 16px; padding: 25px;">
                        <h3 class="font-serif" style="color: #0b1320; font-size: 18px; margin-bottom: 10px;">Review Integrity Statement</h3>
                        <p style="color: #53627a; font-size: 13px; line-height: 1.6; margin: 0;">
                            Spotlight does not alter published scores in exchange for payment, advertising, sponsorship, business relationships or owner pressure. Scores are based on the review experience, reviewer notes and category score averages.
                        </p>
                    </div>

                    <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-left: 5px solid #f59e0b; border-radius: 16px; padding: 25px;">
                        <h3 class="font-serif" style="color: #0b1320; font-size: 18px; margin-bottom: 10px;">Re-Review Policy</h3>
                        <p style="color: #53627a; font-size: 13px; line-height: 1.6; margin: 0;">
                            Spotlight understands that businesses change over time. Businesses may be periodically re-reviewed to ensure scores remain current. Owners or managers may request a re-review by contacting Spotlight with upcoming opening days. Spotlight will choose one to attend anonymously. A requested re-review does not guarantee a higher score.
                        </p>
                    </div>
                </div>

                <!-- 8. BUSINESS OWNER ADVERTISING PACK (Image 3) -->
                <div style="background: linear-gradient(135deg, #0e1726 0%, #060b13 100%); border-radius: 20px; padding: 35px; color: #ffffff; margin-bottom: 40px; box-shadow: 0 15px 35px rgba(0,0,0,0.15);">
                    <h2 class="font-serif" style="font-size: 22px; color: #ffffff; margin-bottom: 6px;">Business Owner Advertising Pack</h2>
                    <p style="color: #8fa0be; font-size: 13px; margin-bottom: 25px;">
                        Reviewed businesses may use the following Spotlight-approved wording and badge concepts across their websites, social media, promotional materials and advertising. Businesses may also use their own custom wording, provided the published score, rating and review status are shown accurately and not misleadingly.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 30px;">
                        <div>
                            <h4 style="font-size: 12px; color: var(--color-gold); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 14px;">Approved Advertising Lines</h4>
                            <div style="display: flex; flex-direction: column; gap: 8px;">
                                <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; font-size: 12.5px; color: #cbd5e1;">Spotlight Rated <?php echo number_format($score, 1); ?>/10</div>
                                <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; font-size: 12.5px; color: #cbd5e1;"><?php echo htmlspecialchars($rating_band_info['title']); ?> by Spotlight Reviews</div>
                                <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; font-size: 12.5px; color: #cbd5e1;">Rated <?php echo htmlspecialchars($rating_band_info['title']); ?> by Spotlight</div>
                                <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; font-size: 12.5px; color: #cbd5e1;">Reviewed by Spotlight - <?php echo number_format($score, 1); ?>/10</div>
                                <div style="background: rgba(255,255,255,0.06); border: 1px solid rgba(255,255,255,0.1); padding: 8px 14px; border-radius: 8px; font-size: 12.5px; color: #cbd5e1;">Spotlight <?php echo htmlspecialchars($rating_band_info['title']); ?> Business</div>
                            </div>
                        </div>

                        <div>
                            <h4 style="font-size: 12px; color: var(--color-gold); font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 14px;">Spotlight Badge Assets</h4>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                                <div style="background: rgba(0,0,0,0.4); border: 1px solid var(--color-gold); border-radius: 12px; padding: 15px; text-align: center;">
                                    <span style="font-size: 9px; color: #8fa0be; letter-spacing: 1px; display: block; text-transform: uppercase;">SPOTLIGHT RATED</span>
                                    <strong style="font-size: 18px; color: #ffffff;"><?php echo number_format($score, 1); ?>/10</strong>
                                </div>
                                <div style="background: rgba(0,0,0,0.4); border: 1px solid var(--color-gold); border-radius: 12px; padding: 15px; text-align: center;">
                                    <span style="font-size: 9px; color: #8fa0be; letter-spacing: 1px; display: block; text-transform: uppercase;">SPOTLIGHT STATUS</span>
                                    <strong style="font-size: 15px; color: var(--color-gold);"><?php echo htmlspecialchars($rating_band_info['title']); ?></strong>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 9. SCORING GUIDE & FOOTNOTE (Image 4) -->
                <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 20px; padding: 35px; margin-bottom: 40px;">
                    <h2 class="font-serif" style="font-size: 24px; color: #0b1320; margin-bottom: 6px;">Scoring Guide</h2>
                    <p style="color: #53627a; font-size: 13.5px; margin-bottom: 25px;">
                        Spotlight uses a 1–10 scoring scale for individual categories. The final Spotlight Rating is based on the overall Spotlight Score and reflects the standard reached at the time of review.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px; margin-bottom: 25px;">
                        <!-- Category Score Meanings -->
                        <div>
                            <h4 style="font-size: 13px; font-weight: 700; color: #0b1320; margin-bottom: 10px;">Category Score Meanings</h4>
                            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                                <thead>
                                    <tr style="background: #0e1726; color: #ffffff;">
                                        <th style="padding: 8px 12px; border-radius: 6px 0 0 0;">SCORE</th>
                                        <th style="padding: 8px 12px;">MEANING</th>
                                        <th style="padding: 8px 12px; border-radius: 0 6px 0 0;">INTERPRETATION</th>
                                    </tr>
                                </thead>
                                <tbody style="color: #2c3e50;">
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">10</td><td style="padding: 6px 12px;">Exceptional</td><td style="padding: 6px 12px;">Award-worthy; a standout experience.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">9</td><td style="padding: 6px 12px;">Excellent</td><td style="padding: 6px 12px;">Very polished and highly impressive.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">8</td><td style="padding: 6px 12px;">Very Good</td><td style="padding: 6px 12px;">Strong experience with only minor improvements.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">7</td><td style="padding: 6px 12px;">Good</td><td style="padding: 6px 12px;">Solid and recommendable.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">6</td><td style="padding: 6px 12px;">Fair</td><td style="padding: 6px 12px;">Acceptable, with noticeable room for improvement.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">5</td><td style="padding: 6px 12px;">Average</td><td style="padding: 6px 12px;">Mixed or unremarkable experience.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">4</td><td style="padding: 6px 12px;">Below Standard</td><td style="padding: 6px 12px;">Several issues affected the experience.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">3</td><td style="padding: 6px 12px;">Poor</td><td style="padding: 6px 12px;">Significant issues; improvement needed.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">2</td><td style="padding: 6px 12px;">Very Poor</td><td style="padding: 6px 12px;">Major problems throughout.</td></tr>
                                    <tr><td style="padding: 6px 12px; font-weight: 700;">1</td><td style="padding: 6px 12px;">Unacceptable</td><td style="padding: 6px 12px;">Did not meet a basic customer standard.</td></tr>
                                </tbody>
                            </table>
                        </div>

                        <!-- Final Rating Bands -->
                        <div>
                            <h4 style="font-size: 13px; font-weight: 700; color: #0b1320; margin-bottom: 10px;">Final Rating Bands</h4>
                            <table style="width: 100%; border-collapse: collapse; font-size: 12px; text-align: left;">
                                <thead>
                                    <tr style="background: #0e1726; color: #ffffff;">
                                        <th style="padding: 8px 12px; border-radius: 6px 0 0 0;">SCORE BAND</th>
                                        <th style="padding: 8px 12px;">SPOTLIGHT RATING</th>
                                        <th style="padding: 8px 12px; border-radius: 0 6px 0 0;">USE</th>
                                    </tr>
                                </thead>
                                <tbody style="color: #2c3e50;">
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">9.5–10</td><td style="padding: 6px 12px; font-weight: 700; color: var(--color-gold);">Spotlight Elite</td><td style="padding: 6px 12px;">Highest recognition tier.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">9.0–9.4</td><td style="padding: 6px 12px; font-weight: 700; color: #059669;">Outstanding</td><td style="padding: 6px 12px;">Excellent and award-contending.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">8.0–8.9</td><td style="padding: 6px 12px; font-weight: 700; color: #2563eb;">Highly Recommended</td><td style="padding: 6px 12px;">Strong public recommendation.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">7.0–7.9</td><td style="padding: 6px 12px; font-weight: 700;">Recommended</td><td style="padding: 6px 12px;">Good overall standard.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">6.0–6.9</td><td style="padding: 6px 12px; font-weight: 700;">Fair</td><td style="padding: 6px 12px;">Acceptable, but not yet premium.</td></tr>
                                    <tr style="border-bottom: 1px solid #eae5db;"><td style="padding: 6px 12px; font-weight: 700;">5.0–5.9</td><td style="padding: 6px 12px; font-weight: 700;">Mixed Experience</td><td style="padding: 6px 12px;">Some strengths, some concerns.</td></tr>
                                    <tr><td style="padding: 6px 12px; font-weight: 700;">Under 5.0</td><td style="padding: 6px 12px; font-weight: 700; color: #dc2626;">Needs Improvement</td><td style="padding: 6px 12px;">Clear rework required.</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Small Print Footnote Text -->
                    <div style="background-color: #f5f0e6; border-radius: 10px; padding: 12px 18px; text-align: center; font-size: 11.5px; color: #7c8ba1; line-height: 1.5;">
                        Reviews are based on anonymous customer experiences and reflect the service received during the review period. Spotlight scores are not paid placements, endorsements for sale or guaranteed future outcomes. Businesses may request a follow-up review after improvements or updated service standards.
                    </div>
                </div>

            <?php else: ?>
                <div style="background-color: #ffffff; border: 1.5px solid #eae5db; padding: 50px 30px; text-align: center; border-radius: 24px; margin-bottom: 40px;">
                    <h3 class="font-serif" style="color: #0b1320; margin-bottom: 8px;">No Official Spotlight Review yet</h3>
                    <p style="color: #53627a; font-size: 14px;">Our review team has not conducted an official anonymous visit of this business yet.</p>
                </div>
            <?php endif; ?>

            <!-- HISTORICAL REVIEW RECORD TIMELINE (Visible to Staff & Admins only) -->
            <?php if (!empty($historical_reviews) && Auth::isStaff()): ?>
                <div style="margin-top: 40px; margin-bottom: 50px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1.5px solid #eae5db; padding-bottom: 12px; margin-bottom: 25px;">
                        <h3 class="font-serif" style="color: #0b1320; font-size: 22px; margin: 0; display: flex; align-items: center; gap: 10px;">
                            <i class="fa-solid fa-clock-rotate-left" style="color: #c5a880;"></i> Official Inspection History
                        </h3>
                        <span style="font-size: 12px; color: #7c8ba1; background-color: #f1ebd9; padding: 4px 10px; border-radius: 20px; font-weight: 600;">
                            <?php echo count($historical_reviews); ?> Past Edition<?php echo count($historical_reviews) > 1 ? 's' : ''; ?> Preserved
                        </span>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 16px;">
                        <?php foreach ($historical_reviews as $hRev): ?>
                            <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 16px; padding: 22px 28px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
                                <div style="display: flex; align-items: center; gap: 18px;">
                                    <div style="width: 48px; height: 48px; border-radius: 50%; background-color: #0b1320; border: 1.5px solid #c5a880; color: #c5a880; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 16px;">
                                        v<?php echo intval($hRev['version_number'] ?? 1); ?>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                                        <?php 
                                            $hCharName = !empty($hRev['character_name']) ? $hRev['character_name'] : '';
                                            $hAlias = Auth::getReviewerAlias($hRev, $hCharName);
                                            $hSummary = $hRev['summary'] ?? '';
                                            if (preg_match('/Assessment by (.+?)\s*(\(|$)/i', $hSummary)) {
                                                $hSummary = preg_replace('/Assessment by (.+?)\s*(\(|$)/i', 'Assessment by ' . $hAlias . ' $2', $hSummary);
                                            }
                                        ?>
                                        <strong style="color: #0b1320; font-size: 16px;"><?php echo htmlspecialchars($hSummary); ?></strong>
                                        <span class="badge badge-subtle" style="font-size: 11px;"><?php echo htmlspecialchars($hRev['status_badge'] ?? 'Archived'); ?></span>
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 20px;">
                                    <div style="text-align: right;">
                                        <div style="font-size: 20px; font-weight: 800; color: #0b1320;">
                                            <?php echo number_format($hRev['score'], 1); ?> <span style="font-size: 12px; color: #7c8ba1; font-weight: 500;">/ 10</span>
                                        </div>
                                        <div style="font-size: 11px; color: #059669; font-weight: 600;">Preserved Historical Entry</div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- 4. PUBLIC COMMUNITY REVIEWS (LOCKED UNDER OAuth CHECK) -->
            <?php if (Auth::isLoggedIn()): ?>
                
                <!-- PUBLIC REVIEWS SECTION -->
                <div class="reviews-section-title font-serif" style="color: #0b1320; border-bottom-color: #eae5db; margin-top: 50px;">Public Community Reviews</div>

                <!-- Display average public stats if available -->
                <?php if ($avg_public_score): ?>
                    <div style="background-color: #ffffff; border: 1.5px solid #eae5db; border-radius: 12px; padding: 20px 30px; display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;">
                        <div>
                            <h4 class="font-serif" style="color: #0b1320; font-size: 18px; margin-bottom: 4px;">Public Feedback Average</h4>
                            <p style="color: #53627a; font-size: 13px;">Based on <?php echo $public_reviews_count; ?> community reviews submitted by Los Santos residents.</p>
                        </div>
                        <div style="background-color: rgba(197, 168, 128, 0.1); border: 1px solid rgba(197, 168, 128, 0.3); color: var(--color-gold); font-size: 26px; font-weight: 800; padding: 8px 20px; border-radius: 6px;">
                            <?php echo $avg_public_score; ?> <span style="font-size: 13px; font-weight: 500; color: #53627a;">/ 10</span>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- List of community reviews (PAGINATED WITH < 1 2 >) -->
                <?php if (!empty($public_reviews)): ?>
                    <?php 
                        $cmt_per_page = 5;
                        $total_cmt_pages = ceil(count($public_reviews) / $cmt_per_page);
                        $cmt_chunks = array_chunk($public_reviews, $cmt_per_page);
                    ?>

                    <?php if ($total_cmt_pages > 1): ?>
                        <div style="display: flex; justify-content: flex-end; margin-bottom: 15px;">
                            <div style="display: inline-flex; align-items: center; gap: 4px; background: #ffffff; padding: 4px 10px; border-radius: 8px; border: 1.5px solid #eae5db;">
                                <button type="button" onclick="changeCmtPage(-1)" id="btn-cmt-prev" style="background: none; border: none; color: #0b1320; cursor: pointer; padding: 2px 6px; font-weight: 800; font-size: 13px;">&lt;</button>
                                <?php for ($cp = 1; $cp <= $total_cmt_pages; $cp++): ?>
                                    <button type="button" onclick="goToCmtPage(<?php echo $cp; ?>)" class="cmt-page-num-btn" id="btn-cmt-page-<?php echo $cp; ?>" style="background: <?php echo $cp === 1 ? '#0b1320' : 'transparent'; ?>; color: <?php echo $cp === 1 ? '#ffffff' : '#0b1320'; ?>; border: none; padding: 3px 9px; border-radius: 4px; font-weight: 800; font-size: 12px; cursor: pointer;">
                                        <?php echo $cp; ?>
                                    </button>
                                <?php endfor; ?>
                                <button type="button" onclick="changeCmtPage(1)" id="btn-cmt-next" style="background: none; border: none; color: #0b1320; cursor: pointer; padding: 2px 6px; font-weight: 800; font-size: 13px;">&gt;</button>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php foreach ($cmt_chunks as $cPageIdx => $cChunk): ?>
                        <div class="cmt-page-group" id="cmt-page-<?php echo ($cPageIdx + 1); ?>" style="display: <?php echo $cPageIdx === 0 ? 'block' : 'none'; ?>;">
                            <?php foreach ($cChunk as $pub_rev): ?>
                                <?php 
                                    
                                    $reviewer_char_name = null;
                                    if (!empty($pub_rev['character_name'])) {
                                        $reviewer_char_name = $pub_rev['character_name'];
                                    } elseif (!empty($pub_rev['available_characters'])) {
                                        $avail = json_decode($pub_rev['available_characters'], true);
                                        if (is_array($avail) && !empty($avail[0])) {
                                            $reviewer_char_name = $avail[0];
                                        }
                                    } elseif (!empty($pub_rev['character_roles'])) {
                                        $cRoles = json_decode($pub_rev['character_roles'], true);
                                        if (is_array($cRoles) && !empty($cRoles)) {
                                            $keys = array_keys($cRoles);
                                            if (!empty($keys[0])) {
                                                $reviewer_char_name = $keys[0];
                                            }
                                        }
                                    } elseif (!empty($pub_rev['active_character'])) {
                                        $reviewer_char_name = $pub_rev['active_character'];
                                    }

                                    if (empty($reviewer_char_name)) {
                                        $reviewer_char_name = $pub_rev['ucp_username'] ?? 'User';
                                    }

                                    $reviewer_ucp = $pub_rev['ucp_username'] ?? '';
                                    $is_owner_review = ($business['ucp_owner'] !== null && (strcasecmp($business['ucp_owner'], $reviewer_ucp) === 0 || strcasecmp($business['ucp_owner'], $reviewer_char_name) === 0));
                                    $can_edit_review = (Auth::isLoggedIn() && (Auth::getUser()['id'] == $pub_rev['author_id'] || Auth::isStaff()));
                                ?>
                                <div class="public-review-card <?php echo $is_owner_review ? 'owner-highlighted-review' : ''; ?>" style="<?php echo $is_owner_review ? '' : 'background-color: #ffffff; border-color: #eae5db;'; ?>">
                                    <div class="public-review-header">
                                        <div class="public-review-user">
                                            <div class="public-review-avatar" style="background-color: #f5f0e6; color: #0b1320;">
                                                <?php echo strtoupper(substr($reviewer_char_name, 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="public-review-username" style="color: #0b1320; display: flex; align-items: center;">
                                                    <span><?php echo htmlspecialchars($reviewer_char_name); ?></span>
                                                    <?php if ($is_owner_review): ?>
                                                        <span class="owner-review-badge"><i class="fa-solid fa-circle-check"></i> Official Owner</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="font-size: 11px; color: #7c8ba1;">
                                                    <?php echo date("M d, Y", strtotime($pub_rev['created_at'])); ?>
                                                    <?php if (!empty($pub_rev['is_edited']) || (!empty($pub_rev['updated_at']) && strtotime($pub_rev['updated_at']) > strtotime($pub_rev['created_at']) + 5)): ?>
                                                        <span style="font-size: 10px; color: #9ca3af; font-style: italic; margin-left: 6px;">(Edited)</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div style="display: flex; align-items: center; gap: 15px;">
                                            <?php if (!$is_owner_review && !empty($pub_rev['score']) && floatval($pub_rev['score']) > 0): ?>
                                                <div class="public-review-score">
                                                    <i class="fa-solid fa-star" style="color: var(--color-gold); margin-right: 4px;"></i> 
                                                    <?php echo number_format($pub_rev['score'], 1); ?> / 10
                                                </div>
                                            <?php endif; ?>
                                            <?php if ($can_edit_review): ?>
                                                <button type="button" onclick="openEditPublicReviewModal(<?php echo $pub_rev['id']; ?>, <?php echo $pub_rev['score']; ?>, '<?php echo htmlspecialchars(addslashes($pub_rev['summary'])); ?>', '<?php echo htmlspecialchars(addslashes($pub_rev['content'])); ?>')" style="background: none; border: none; color: #2563eb; cursor: pointer; font-size: 14px; padding: 0; display: flex; align-items: center; justify-content: center;" title="Edit Review">
                                                    <i class="fa-solid fa-pencil"></i>
                                                </button>
                                                <form method="POST" action="" onsubmit="return confirm('Are you sure you want to delete this comment?');" style="display: inline; margin: 0; padding: 0;">
                                                    <input type="hidden" name="action" value="delete_public_review">
                                                    <input type="hidden" name="review_id" value="<?php echo $pub_rev['id']; ?>">
                                                    <button type="submit" style="background: none; border: none; color: #dc3545; cursor: pointer; font-size: 14px; padding: 0; display: flex; align-items: center; justify-content: center;" title="Delete Comment">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <h4 class="public-review-title" style="color: #0b1320;"><?php echo htmlspecialchars($pub_rev['summary']); ?></h4>
                                    <p class="public-review-content" style="color: #53627a;">
                                        <?php echo nl2br(htmlspecialchars($pub_rev['content'])); ?>
                                    </p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>

                    <?php if ($total_cmt_pages > 1): ?>
                        <script>
                        let currentCmtPage = 1;
                        const totalCmtPages = <?php echo $total_cmt_pages; ?>;

                        function goToCmtPage(page) {
                            if (page < 1 || page > totalCmtPages) return;
                            currentCmtPage = page;
                            document.querySelectorAll('.cmt-page-group').forEach(el => el.style.display = 'none');
                            const target = document.getElementById('cmt-page-' + page);
                            if (target) target.style.display = 'block';

                            document.querySelectorAll('.cmt-page-num-btn').forEach(btn => {
                                btn.style.background = 'transparent';
                                btn.style.color = '#0b1320';
                            });
                            const activeBtn = document.getElementById('btn-cmt-page-' + page);
                            if (activeBtn) {
                                activeBtn.style.background = '#0b1320';
                                activeBtn.style.color = '#ffffff';
                            }
                        }

                        function changeCmtPage(dir) {
                            goToCmtPage(currentCmtPage + dir);
                        }
                        </script>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color: #53627a; font-size: 14px; font-style: italic; margin-bottom: 30px;">No public community reviews have been posted yet. Be the first to review!</p>
                <?php endif; ?>

                <!-- Public review submission form or Owner policy notice or Comments Disabled Notice -->
                <?php
                    $has_already_submitted = false;
                    $has_already_submitted_is_owner = false;
                    if (Auth::isLoggedIn()) {
                        $cUser = Auth::getUser();
                        $stmtAccountChk = $db->prepare("SELECT score FROM reviews WHERE business_id = ? AND author_id = ? AND review_type = 'public' LIMIT 1");
                        $stmtAccountChk->execute([$business['id'], $cUser['id']]);
                        $existingReviewRow = $stmtAccountChk->fetch();
                        if ($existingReviewRow !== false) {
                            $has_already_submitted = true;
                            $has_already_submitted_is_owner = (floatval($existingReviewRow['score'] ?? 0) == 0);
                        }
                    }
                ?>
                <?php if (!empty($business['comments_disabled'])): ?>
                    <div style="background-color: #fef2f2; border: 1.5px solid #fecaca; padding: 25px 30px; border-radius: 16px; margin-top: 30px; margin-bottom: 50px; display: flex; align-items: center; gap: 15px; color: #991b1b;">
                        <i class="fa-solid fa-lock" style="font-size: 24px; color: #dc2626;"></i>
                        <div>
                            <strong style="color: #7f1d1d; font-size: 15px; display: block; margin-bottom: 2px;">Comments & Reviews Disabled</strong>
                            <span style="font-size: 13px;">Comments have been disabled for this business review by Spotlight Administration.</span>
                        </div>
                    </div>
                <?php elseif (Auth::isSuspended()): ?>
                    <div style="background-color: #fef2f2; border: 1.5px solid #fecaca; padding: 25px 30px; border-radius: 16px; margin-top: 30px; margin-bottom: 50px; display: flex; align-items: center; gap: 15px; color: #991b1b;">
                        <i class="fa-solid fa-ban" style="font-size: 24px; color: #dc2626;"></i>
                        <div>
                            <strong style="color: #7f1d1d; font-size: 15px; display: block; margin-bottom: 2px;">Account Suspended</strong>
                            <span style="font-size: 13px;">Your account is currently suspended by an administrator. Protected website features are disabled.</span>
                        </div>
                    </div>
                <?php elseif (Auth::isMuted()): ?>
                    <div style="background-color: #fffbeb; border: 1.5px solid #fde68a; padding: 25px 30px; border-radius: 16px; margin-top: 30px; margin-bottom: 50px; display: flex; align-items: center; gap: 15px; color: #92400e;">
                        <i class="fa-solid fa-volume-xmark" style="font-size: 24px; color: #d97706;"></i>
                        <div>
                            <strong style="color: #78350f; font-size: 15px; display: block; margin-bottom: 2px;">Account Muted</strong>
                            <span style="font-size: 13px;">Your account is currently muted. You may browse public reviews but cannot submit ratings or comments.</span>
                        </div>
                    </div>
                <?php elseif ($has_already_submitted): ?>
                    <div style="background-color: #f0fdf4; border: 1.5px solid #bbf7d0; padding: 25px 30px; border-radius: 16px; margin-top: 30px; margin-bottom: 50px; display: flex; align-items: center; gap: 15px; color: #166534;">
                        <i class="fa-solid fa-circle-check" style="font-size: 24px; color: #16a34a;"></i>
                        <div>
                            <strong style="color: #14532d; font-size: 15px; display: block; margin-bottom: 2px;"><?php echo ($has_already_submitted_is_owner || Auth::isOwner($business['id'])) ? 'Official Owner Response Published' : 'Review Submitted'; ?></strong>
                            <span style="font-size: 13px;"><?php echo ($has_already_submitted_is_owner || Auth::isOwner($business['id'])) ? 'Your UCP account has already published an official owner response for this business.' : 'Your UCP account has already submitted a public review for this business. Each account is limited to 1 review per business.'; ?></span>
                        </div>
                    </div>
                <?php elseif (Auth::isOwner($business['id'])): ?>
                    <div style="background-color: #ffffff; border: 2px solid #10b981; padding: 40px; border-radius: 20px; margin-top: 30px; margin-bottom: 50px; box-shadow: 0 10px 25px rgba(16, 185, 129, 0.1);">
                        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 12px;">
                            <i class="fa-solid fa-building-user" style="color: #10b981; font-size: 24px;"></i>
                            <h3 class="font-serif" style="color: #0b1320; margin: 0; font-size: 24px;">Post Official Owner Comment</h3>
                        </div>
                        <p style="color: #53627a; font-size: 13.5px; margin-bottom: 25px;">
                            As the official verified owner of <strong><?php echo htmlspecialchars($business['name']); ?></strong>, you can publish official responses or updates to your business listing. (Note: Owners cannot leave numerical score ratings).
                        </p>
                        <form method="POST" action="business.php?slug=<?php echo urlencode($business['slug']); ?>">
                            <input type="hidden" name="action" value="submit_public_review">
                            <input type="hidden" name="business_id" value="<?php echo $business['id']; ?>">
                            
                            <div class="form-input-group" style="margin-bottom: 20px;">
                                <label for="summary" style="color: #53627a; font-weight: 600;">Response Title / Headline</label>
                                <input type="text" name="summary" id="summary" class="form-input-field" style="background-color: #fcfcfc; border-color: #10b981; color: #0b1320;" placeholder="e.g. Official Statement from Management" value="Official Owner Response" required>
                            </div>
                            
                            <div class="form-input-group" style="margin-bottom: 20px;">
                                <label for="content" style="color: #53627a; font-weight: 600;">Comment Details</label>
                                <textarea name="content" id="content" class="form-input-field" style="background-color: #fcfcfc; border-color: #10b981; color: #0b1320; min-height: 120px;" placeholder="Write your official response, business update, or comment here..." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn-gold" style="background-color: #10b981; color: white !important; border-color: #10b981; font-weight: 700; font-size: 14px; padding: 12px 24px; display: inline-flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-paper-plane"></i> Post Official Owner Comment
                            </button>
                        </form>
                    </div>
                <?php else: ?>
                    <div style="background-color: #ffffff; border: 1.5px solid #eae5db; padding: 40px; border-radius: 20px; margin-top: 30px; margin-bottom: 50px;">
                        <h3 class="font-serif" style="color: #0b1320; margin-bottom: 20px; font-size: 24px;">Write a Public Review</h3>
                        <form method="POST" action="business.php?slug=<?php echo urlencode($business['slug']); ?>">
                            <input type="hidden" name="action" value="submit_public_review">
                            <input type="hidden" name="business_id" value="<?php echo $business['id']; ?>">
                            
                            <div style="display: grid; grid-template-columns: 3fr 9fr; gap: 20px;">
                                <div class="form-input-group">
                                    <label for="score" style="color: #53627a;">Rating (1-10)</label>
                                    <select name="score" id="score" class="form-input-field" style="background-color: #fcfcfc; border-color: #eae5db; color: #0b1320;" required>
                                        <option value="">Select...</option>
                                        <?php for($i = 100; $i >= 10; $i -= 5): ?>
                                            <?php $stepVal = number_format($i / 10, 1); ?>
                                            <option value="<?php echo $stepVal; ?>"><?php echo $stepVal; ?> / 10</option>
                                        <?php endfor; ?>
                                    </select>
                                </div>
                                
                                <div class="form-input-group">
                                    <label for="summary" style="color: #53627a;">Review Summary / Headline</label>
                                    <input type="text" name="summary" id="summary" class="form-input-field" style="background-color: #fcfcfc; border-color: #eae5db; color: #0b1320;" placeholder="e.g. Excellent service, highly recommended!" required>
                                </div>
                            </div>
                            
                            <div class="form-input-group">
                                <label for="content" style="color: #53627a;">Review Details</label>
                                <textarea name="content" id="content" class="form-input-field" style="background-color: #fcfcfc; border-color: #eae5db; color: #0b1320;" placeholder="Describe your experience at this business." required></textarea>
                            </div>
                            
                            <button type="submit" class="btn-gold" style="background-color: #0b1320; color: white !important; border-color: #0b1320;">Publish Public Review</button>
                        </form>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Locked / Non-OAuth Section Card -->
                <div class="community-section-lock">
                    <i class="fa-solid fa-lock"></i>
                    <h3 class="font-serif" style="color: #0b1320; font-size: 24px; margin-bottom: 12px;">Community Review Section Locked</h3>
                    <p style="color: #53627a; font-size: 14px; max-width: 600px; margin: 0 auto 24px auto; line-height: 1.7;">
                        To protect the integrity of business discussions, public ratings and community reviews are restricted to verified San Andreas citizens.
                    </p>
                    <a href="oauth.php" class="btn-gold" style="background-color: #0b1320; color: white !important; border-color: #0b1320;">
                        <i class="fa-solid fa-user-shield"></i> Login via GTA World to View & Submit Reviews
                    </a>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <?php
} else {

    $search = isset($_GET['q']) ? trim($_GET['q']) : '';
    $category = isset($_GET['cat']) ? trim($_GET['cat']) : '';
    $rating = isset($_GET['rating']) ? trim($_GET['rating']) : '';
    $sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';
    $page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $per_page = 9;
    $offset = ($page - 1) * $per_page;

    $categories_list = [];
    try {
        $categories_list = $db->query("SELECT name FROM categories WHERE status = 'Active' ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {}
    if (empty($categories_list)) {
        try {
            $categories_list = $db->query("SELECT DISTINCT category FROM businesses WHERE category IS NOT NULL AND category != '' ORDER BY category ASC")->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {}
    }

    $where_clauses = ["(b.status = 'Active' OR b.status IS NULL)"];
    $params = [];

    if (!empty($search)) {
        $where_clauses[] = "(b.name LIKE :search OR b.description LIKE :search)";
        $params['search'] = '%' . $search . '%';
    }

    if (!empty($category)) {
        $where_clauses[] = "LOWER(b.category) = LOWER(:cat)";
        $params['cat'] = trim($category);
    }

    if (!empty($rating)) {
        if ($rating === 'exceptional') {
            $where_clauses[] = "official_score >= 9.0";
        } elseif ($rating === 'recommended') {
            $where_clauses[] = "official_score >= 8.0 AND official_score < 9.0";
        } elseif ($rating === 'passable') {
            $where_clauses[] = "official_score >= 6.0 AND official_score < 8.0";
        } elseif ($rating === 'not_recommended') {
            $where_clauses[] = "official_score < 6.0";
        }
    }

    $where_sql = implode(' AND ', $where_clauses);

    $order_sql = "b.id DESC";
    if ($sort === 'newest') {
        $order_sql = "latest_rev_date DESC, b.id DESC";
    } elseif ($sort === 'highest_score') {
        $order_sql = "official_score DESC, b.id DESC";
    } elseif ($sort === 'lowest_score') {
        $order_sql = "official_score ASC, b.id DESC";
    } elseif ($sort === 'name_asc') {
        $order_sql = "b.name ASC";
    }

    $base_derived_sql = "FROM (
        SELECT b.*,
               (SELECT score FROM reviews WHERE business_id = b.id AND review_type = 'official' AND (status = 'published' OR status IS NULL) ORDER BY version_number DESC, created_at DESC LIMIT 1) as official_score,
               (SELECT status_badge FROM reviews WHERE business_id = b.id AND review_type = 'official' AND (status = 'published' OR status IS NULL) ORDER BY version_number DESC, created_at DESC LIMIT 1) as status_badge,
               (SELECT created_at FROM reviews WHERE business_id = b.id AND review_type = 'official' AND (status = 'published' OR status IS NULL) ORDER BY version_number DESC, created_at DESC LIMIT 1) as latest_rev_date,
               (SELECT AVG(score) FROM reviews WHERE business_id = b.id AND review_type = 'public') as public_avg_score
        FROM businesses b
    ) b WHERE {$where_sql}";

    $stmtCount = $db->prepare("SELECT COUNT(*) {$base_derived_sql}");
    $stmtCount->execute($params);
    $total_items = intval($stmtCount->fetchColumn() ?: 0);
    $total_pages = max(1, ceil($total_items / $per_page));

    $stmtDir = $db->prepare("SELECT * {$base_derived_sql} ORDER BY {$order_sql} LIMIT {$per_page} OFFSET {$offset}");
    $stmtDir->execute($params);
    $businesses = $stmtDir->fetchAll();
    ?>

    <section class="section-creamy" style="min-height: 80vh; padding-top: 50px; padding-bottom: 70px;">
        <div class="container" style="max-width: 1050px;">
            <p class="section-subtitle-center" style="margin-top: 10px;">Review Register</p>
            <h1 class="section-title-center font-serif" style="margin-bottom: 35px;">Our Official Reviews & Directory</h1>

            <!-- PROMINENT SEARCH & FILTER CONTROL BAR CARD -->
            <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; padding: 25px 30px; margin-bottom: 30px; box-shadow: 0 12px 35px rgba(0,0,0,0.3);">
                <form method="GET" action="business.php" style="margin: 0;">
                    
                    <!-- ROW 1: SEARCH INPUT BAR -->
                    <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                        <div style="position: relative; flex: 1;">
                            <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #c5a880; font-size: 16px;"></i>
                            <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search business by name..." class="form-input-field" style="padding-left: 46px; height: 48px; font-size: 15px; margin-bottom: 0; background: rgba(255,255,255,0.05); color: #ffffff; border-color: rgba(197, 168, 128, 0.4);">
                        </div>
                        <button type="submit" class="btn-gold" style="height: 48px; padding: 0 28px; font-size: 14px; font-weight: 700;">
                            <i class="fa-solid fa-search"></i> Search
                        </button>
                        <?php if (!empty($search) || !empty($category) || !empty($rating) || $sort !== 'newest'): ?>
                            <a href="business.php" class="btn-outline" style="height: 48px; padding: 0 20px; font-size: 13px; border-color: rgba(255,255,255,0.2); color: #9ca3af; display: inline-flex; align-items: center; justify-content: center;" title="Reset All Filters">
                                <i class="fa-solid fa-arrow-rotate-left"></i> Reset
                            </a>
                        <?php endif; ?>
                    </div>

                    <!-- ROW 2: 3 FILTER DROPDOWNS (Photos 3, 4, 5) -->
                    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                        
                        <!-- FILTER 1: BUSINESS CATEGORY (Photo 4) -->
                        <div>
                            <label style="font-size: 10px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">BUSINESS CATEGORY</label>
                            <select name="cat" onchange="this.form.submit()" class="form-input-field" style="height: 42px; font-size: 13px; margin-bottom: 0; background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff;">
                                <option value="">All Categories</option>
                                <?php foreach ($categories_list as $catName): ?>
                                    <option value="<?php echo htmlspecialchars($catName); ?>" <?php echo (strtolower($category) === strtolower($catName)) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($catName); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- FILTER 2: RATING / SCORE (Photo 3) -->
                        <div>
                            <label style="font-size: 10px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">RATING / SCORE</label>
                            <select name="rating" onchange="this.form.submit()" class="form-input-field" style="height: 42px; font-size: 13px; margin-bottom: 0; background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff;">
                                <option value="">All Ratings</option>
                                <option value="exceptional" <?php echo ($rating === 'exceptional') ? 'selected' : ''; ?>>9.0 - 10.0 (Exceptional)</option>
                                <option value="recommended" <?php echo ($rating === 'recommended') ? 'selected' : ''; ?>>8.0 - 8.9 (Recommended)</option>
                                <option value="passable" <?php echo ($rating === 'passable') ? 'selected' : ''; ?>>6.0 - 7.9 (Passable)</option>
                                <option value="not_recommended" <?php echo ($rating === 'not_recommended') ? 'selected' : ''; ?>>&lt; 6.0 (Not Recommended)</option>
                            </select>
                        </div>

                        <!-- FILTER 3: SORT RESULTS BY (Photo 5) -->
                        <div>
                            <label style="font-size: 10px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 0.5px; display: block; margin-bottom: 6px;">SORT RESULTS BY</label>
                            <select name="sort" onchange="this.form.submit()" class="form-input-field" style="height: 42px; font-size: 13px; margin-bottom: 0; background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff;">
                                <option value="newest" <?php echo ($sort === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                                <option value="highest_score" <?php echo ($sort === 'highest_score') ? 'selected' : ''; ?>>Highest Score First</option>
                                <option value="lowest_score" <?php echo ($sort === 'lowest_score') ? 'selected' : ''; ?>>Lowest Score First</option>
                                <option value="name_asc" <?php echo ($sort === 'name_asc') ? 'selected' : ''; ?>>Business Name (A-Z)</option>
                            </select>
                        </div>

                    </div>
                </form>
            </div>

            <!-- RESULTS HEADER & PAGINATION INFO -->
            <?php if (!empty($businesses)): ?>
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px; font-size: 13px; color: var(--color-cream-text-muted);">
                    <div>
                        Showing <strong><?php echo min($total_items, $offset + 1); ?>-<?php echo min($total_items, $offset + count($businesses)); ?></strong> of <strong><?php echo $total_items; ?></strong> Official Business Reviews
                    </div>
                    <div>
                        Page <strong><?php echo $page; ?></strong> of <strong><?php echo $total_pages; ?></strong>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Directory Grid -->
            <?php if (empty($businesses)): ?>
                <div style="text-align: center; padding: 60px 0; background: var(--color-dark-surface-card); border: 1px solid var(--color-dark-border); border-radius: 8px;">
                    <i class="fa-solid fa-circle-question" style="font-size: 48px; color: var(--color-gold); margin-bottom: 20px;"></i>
                    <h3 class="font-serif" style="color: white;">No businesses found</h3>
                    <p style="color: var(--color-dark-text-muted); font-size: 14px; margin-top: 10px;">Try adjusting your search terms or category filters.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
                    <?php foreach ($businesses as $biz): ?>
                        <div class="focus-card" onclick="window.location.href='business.php?slug=<?php echo htmlspecialchars($biz['slug']); ?>'" style="background-color: var(--color-dark-surface-card); border: 1px solid var(--color-dark-border); cursor: pointer; transition: transform 0.2s, border-color 0.2s;" onmouseover="this.style.transform='translateY(-4px)'; this.style.borderColor='var(--color-gold)';" onmouseout="this.style.transform='translateY(0)'; this.style.borderColor='var(--color-dark-border)';">
                            <div class="focus-card-img" style="background-image: url('<?php echo !empty($biz['logo_url']) ? htmlspecialchars($biz['logo_url']) : 'assets/hero_reviews.png'; ?>'); height: 140px; background-size: cover; background-position: center;"></div>
                            
                            <div class="focus-card-body" style="padding: 24px;">
                                <div style="font-size: 11px; text-transform: uppercase; color: var(--color-gold); font-weight: 700; margin-bottom: 6px;">
                                    <?php echo htmlspecialchars($biz['category']); ?>
                                </div>
                                <h3 class="font-serif" style="font-size: 22px; color: white; margin-bottom: 12px;"><?php echo htmlspecialchars($biz['name']); ?></h3>
                                <p style="color: var(--color-dark-text-muted); font-size: 13px; line-height: 1.6; margin-bottom: 20px; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; height: 60px;">
                                    <?php echo htmlspecialchars($biz['description']); ?>
                                </p>
                                
                                <div style="border-top: 1px solid var(--color-dark-border); padding-top: 16px; margin-bottom: 20px; display: flex; justify-content: space-between; font-size: 12px;">
                                    <div>
                                        <span style="color: var(--color-dark-text-muted);">Official Rating:</span><br>
                                        <strong style="color: white; font-size: 14px;">
                                            <?php echo ($biz['official_score'] !== null) ? number_format($biz['official_score'], 1) . ' / 10' : 'N/A'; ?>
                                        </strong>
                                    </div>
                                    <div style="text-align: right;">
                                        <span style="color: var(--color-dark-text-muted);">Public Avg:</span><br>
                                        <strong style="color: white; font-size: 14px;">
                                            <?php echo ($biz['public_avg_score'] !== null) ? number_format($biz['public_avg_score'], 1) . ' / 10' : 'N/A'; ?>
                                        </strong>
                                    </div>
                                </div>

                                <a href="business.php?slug=<?php echo htmlspecialchars($biz['slug']); ?>" class="btn-gold" style="width: 100%; justify-content: center; font-size: 12px; padding: 10px 16px;">
                                    View Reviews <i class="fa-solid fa-arrow-right-long" style="margin-left: 6px;"></i>
                                </a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- PAGINATION CONTROLS -->
                <?php if ($total_pages > 1): ?>
                    <div style="display: flex; justify-content: center; gap: 8px; margin-top: 40px;">
                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                            <a href="business.php?q=<?php echo urlencode($search); ?>&cat=<?php echo urlencode($category); ?>&rating=<?php echo urlencode($rating); ?>&sort=<?php echo urlencode($sort); ?>&page=<?php echo $p; ?>" 
                               style="padding: 8px 16px; font-size: 13px; font-weight: 700; border-radius: 6px; text-decoration: none; border: 1px solid <?php echo ($p == $page) ? 'var(--color-gold)' : 'var(--color-dark-border)'; ?>; background-color: <?php echo ($p == $page) ? 'var(--color-gold)' : '#070c14'; ?>; color: <?php echo ($p == $page) ? '#0b1320' : '#ffffff'; ?>;">
                                <?php echo $p; ?>
                            </a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </section>

    <?php
}

if (isset($business) && Auth::isLoggedIn() && Auth::isOwner($business['id'])): ?>
<!-- Business Owner Re-Review Request Modal -->
<div id="rereviewModalOverlay" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(8px); z-index: 9999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background-color: var(--color-dark-surface-card, #111827); border: 1px solid var(--color-gold, #c5a880); border-radius: 16px; max-width: 550px; width: 100%; padding: 35px; box-shadow: 0 25px 50px rgba(0, 0, 0, 0.5); color: white; position: relative;">
        <!-- Close Button -->
        <button onclick="closeReReviewModal()" style="position: absolute; top: 18px; right: 20px; background: none; border: none; color: var(--color-dark-text-muted, #9ca3af); font-size: 20px; cursor: pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div style="text-align: center; margin-bottom: 25px;">
            <div style="width: 54px; height: 54px; background: rgba(197, 168, 128, 0.1); border: 1px solid var(--color-gold); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 15px auto; color: var(--color-gold); font-size: 24px;">
                <i class="fa-solid fa-rotate-right"></i>
            </div>
            <h3 class="font-serif" style="font-size: 24px; color: white; margin-bottom: 6px;">Request Official Re-Review</h3>
            <p style="color: var(--color-dark-text-muted, #9ca3af); font-size: 13px; margin: 0;">
                Official Business Owner Portal • Fleeca Bank Gateway
            </p>
        </div>

        <form method="POST" action="business.php?slug=<?php echo urlencode($business['slug']); ?>">
            <input type="hidden" name="action" value="request_rereview">
            <input type="hidden" name="business_id" value="<?php echo $business['id']; ?>">

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                <div class="form-input-group" style="margin-bottom: 0;">
                    <label style="font-size: 11px; text-transform: uppercase; color: var(--color-gold); font-weight: 700; display: block; margin-bottom: 6px;">Owner Account Name</label>
                    <input type="text" class="form-input-field" value="<?php echo htmlspecialchars(Auth::getUser()['ucp_username']); ?>" readonly style="background-color: rgba(255,255,255,0.05); color: #e5e7eb; border-color: var(--color-dark-border);">
                </div>
                <div class="form-input-group" style="margin-bottom: 0;">
                    <label style="font-size: 11px; text-transform: uppercase; color: var(--color-gold); font-weight: 700; display: block; margin-bottom: 6px;">Business Name</label>
                    <input type="text" class="form-input-field" value="<?php echo htmlspecialchars($business['name']); ?>" readonly style="background-color: rgba(255,255,255,0.05); color: #e5e7eb; border-color: var(--color-dark-border);">
                </div>
            </div>

            <div class="form-input-group" style="margin-bottom: 15px;">
                <label style="font-size: 11px; text-transform: uppercase; color: var(--color-gold); font-weight: 700; display: block; margin-bottom: 6px;">Re-Review Fee (Fleeca Bank)</label>
                <div style="background-color: rgba(5, 150, 105, 0.15); border: 1px solid #059669; color: #34d399; padding: 12px 16px; border-radius: 6px; font-weight: 700; font-size: 16px; display: flex; align-items: center; justify-content: space-between;">
                    <span><i class="fa-solid fa-building-columns" style="margin-right: 8px;"></i> Total Fee:</span>
                    <span>GTA$ <?php echo number_format($rereview_price, 2); ?></span>
                </div>
            </div>

            <div class="form-input-group" style="margin-bottom: 25px;">
                <label for="rereview_notes" style="font-size: 11px; text-transform: uppercase; color: var(--color-gold); font-weight: 700; display: block; margin-bottom: 6px;">Business Updates & Information</label>
                <textarea name="rereview_notes" id="rereview_notes" class="form-input-field" placeholder="Describe recent business changes, renovations, new menu/services, or reasons for requesting a re-review..." required style="min-height: 110px;"></textarea>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="button" onclick="closeReReviewModal()" class="btn-outline" style="flex: 1; justify-content: center; height: 46px; font-size: 13px;">
                    Cancel
                </button>
                <button type="submit" class="btn-gold" style="flex: 2; justify-content: center; height: 46px; font-size: 13px; background-color: var(--color-gold);">
                    Proceed to Fleeca Payment <i class="fa-solid fa-arrow-right" style="margin-left: 8px;"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function openReReviewModal() {
        document.getElementById('rereviewModalOverlay').style.display = 'flex';
    }
    function closeReReviewModal() {
        document.getElementById('rereviewModalOverlay').style.display = 'none';
    }
    // Close modal on background click
    document.getElementById('rereviewModalOverlay').addEventListener('click', function(e) {
        if (e.target === this) {
            closeReReviewModal();
        }
    });
</script>
<?php endif; ?>

<!-- Edit Public Review Modal Popup -->
<div id="editPublicReviewModal" class="modal-backdrop" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 99999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
    <div class="modal-content" style="background-color: #0b1320; border: 1.5px solid #c5a880; border-radius: 16px; padding: 30px; width: 100%; max-width: 550px; position: relative; box-shadow: 0 20px 50px rgba(0,0,0,0.6);">
        <button type="button" onclick="closeEditPublicReviewModal()" style="position: absolute; top: 15px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 24px; cursor: pointer;">&times;</button>
        <h3 id="edit_modal_title_text" class="font-serif" style="color: #ffffff; font-size: 22px; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
            <i class="fa-solid fa-pen-to-square" style="color: #c5a880;"></i> Edit Your Community Review
        </h3>
        <form method="POST" action="business.php?slug=<?php echo urlencode($business['slug']); ?>">
            <input type="hidden" name="action" value="edit_public_review">
            <input type="hidden" name="review_id" id="edit_rev_id">
            
            <div id="edit_rev_score_group" style="margin-bottom: 18px;">
                <label style="color: #c5a880; font-size: 11px; text-transform: uppercase; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Rating (1-10)</label>
                <select name="score" id="edit_rev_score" class="form-input-field" style="background-color: #070c14; border-color: rgba(197, 168, 128, 0.3); color: #ffffff; width: 100%; height: 42px;">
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
    document.getElementById('edit_rev_summary').value = summary;
    document.getElementById('edit_rev_content').value = content;

    const scoreGroup = document.getElementById('edit_rev_score_group');
    const scoreSelect = document.getElementById('edit_rev_score');
    const modalTitle = document.getElementById('edit_modal_title_text');

    if (parseFloat(score) === 0 || score === 0 || score === '0') {
        scoreGroup.style.display = 'none';
        if (scoreSelect) scoreSelect.removeAttribute('required');
        if (modalTitle) modalTitle.innerHTML = '<i class="fa-solid fa-pen-to-square" style="color: #10b981;"></i> Edit Your Official Owner Response';
    } else {
        scoreGroup.style.display = 'block';
        if (scoreSelect) {
            scoreSelect.setAttribute('required', 'required');
            scoreSelect.value = score;
        }
        if (modalTitle) modalTitle.innerHTML = '<i class="fa-solid fa-pen-to-square" style="color: #c5a880;"></i> Edit Your Community Review';
    }

    document.getElementById('editPublicReviewModal').style.display = 'flex';
}
function closeEditPublicReviewModal() {
    document.getElementById('editPublicReviewModal').style.display = 'none';
}
</script>

<?php
require_once __DIR__ . '/footer.php';
?>
