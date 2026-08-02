<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    
    $page_title = "Staff Control Panel";
    require_once __DIR__ . '/database.php';
    require_once __DIR__ . '/auth.php';

    $db = Database::getConnection();
    try {
        $revCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if ($revCols && !in_array('updated_at', $revCols)) {
            $db->exec("ALTER TABLE reviews ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP");
        }
    } catch (Exception $ex) {}

    try {
        $rrCols = $db->query("PRAGMA table_info(rereview_requests)")->fetchAll(PDO::FETCH_COLUMN, 1);
        if ($rrCols) {
            if (!in_array('assigned_inspector_id', $rrCols)) {
                $db->exec("ALTER TABLE rereview_requests ADD COLUMN assigned_inspector_id INTEGER DEFAULT NULL");
            }
            if (!in_array('assigned_inspector_name', $rrCols)) {
                $db->exec("ALTER TABLE rereview_requests ADD COLUMN assigned_inspector_name TEXT DEFAULT NULL");
            }
        }
    } catch (Exception $ex) {}

    if (!Auth::isLoggedIn()) {
        $_SESSION['redirect_after_login'] = 'admin.php';
        header("Location: oauth.php");
        exit;
    }

    if (!Auth::isStaff()) {
        die("Access Denied: You do not have permission to view the control panel. Only Spotlight Staff members may access this area.");
    }

    $user = Auth::getUser();

    if (!function_exists('logAuditAction')) {
        function logAuditAction($db, $user_id, $user_name, $action, $details = '', $affected_record = null, $previous_value = null, $new_value = null, $reason = null) {
            try {
                $stmt = $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details, affected_record, previous_value, new_value, reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, $user_name, $action, $details, $affected_record, $previous_value, $new_value, $reason]);
            } catch (Exception $e) {}
        }
    }

$edit_business = null;
$edit_review = null;
if (isset($_GET['edit_business_id'])) {
    $edit_biz_id = intval($_GET['edit_business_id']);
    $stmtEditBiz = $db->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtEditBiz->execute([$edit_biz_id]);
    $fetchedBiz = $stmtEditBiz->fetch();
    if ($fetchedBiz && is_array($fetchedBiz)) {
        $edit_business = $fetchedBiz;

        $stmtEditDraft = $db->prepare("SELECT * FROM reviews WHERE business_id = ? AND review_type = 'official' AND status = 'draft' AND author_id = ? ORDER BY id DESC LIMIT 1");
        $stmtEditDraft->execute([$edit_biz_id, $user['id']]);
        $fetchedDraft = $stmtEditDraft->fetch();

        if ($fetchedDraft && is_array($fetchedDraft)) {
            $edit_review = $fetchedDraft;
        } else {
            
            $stmtEditRev = $db->prepare("SELECT * FROM reviews WHERE business_id = ? AND review_type = 'official' ORDER BY version_number DESC LIMIT 1");
            $stmtEditRev->execute([$edit_biz_id]);
            $fetchedRev = $stmtEditRev->fetch();
            if ($fetchedRev && is_array($fetchedRev)) {
                $edit_review = $fetchedRev;
            }
        }
    }
}

$form_biz_mode = (!empty($edit_business) && is_array($edit_business)) ? 'existing' : 'existing';
$form_biz_id = (!empty($edit_business) && is_array($edit_business)) ? ($edit_business['id'] ?? '') : '';
$form_biz_name_new = '';
$form_category = (!empty($edit_business) && is_array($edit_business)) ? ($edit_business['category'] ?? '') : '';
$form_ucp_owner = (!empty($edit_business) && is_array($edit_business)) ? ($edit_business['ucp_owner'] ?? '') : '';
$form_description = (!empty($edit_business) && is_array($edit_business)) ? ($edit_business['description'] ?? '') : '';
$form_logo_url = (!empty($edit_business) && is_array($edit_business)) ? ($edit_business['logo_url'] ?? 'assets/euf_logo.png') : 'assets/euf_logo.png';

$form_business_type = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['business_type'] ?? 'Restaurant') : 'Restaurant';
$form_review_type_label = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['review_type_label'] ?? 'Anonymous Spotlight Visit') : 'Anonymous Spotlight Visit';
$form_review_date = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['review_date'] ?? '') : '';
$form_num_reviewers = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['num_reviewers'] ?? 2) : 2;
$form_rereview_status = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['rereview_status'] ?? 'Current') : 'Current';
$form_review_id_code = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['review_id_code'] ?? '') : '';
$form_review_validity = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['review_validity'] ?? 'Current for 6 months') : 'Current for 6 months';

$form_score_first_impression = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_first_impression'] ?? '') : '';
$form_score_interior = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_interior'] ?? '') : '';
$form_score_service = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_service'] ?? '') : '';
$form_score_staff = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_staff'] ?? '') : '';
$form_score_price = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_price'] ?? '') : '';
$form_score_professionalism = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['score_professionalism'] ?? '') : '';

$form_custom_cat1_name = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat1_name'] ?? '') : '';
$form_custom_cat1_score = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat1_score'] ?? '') : '';
$form_custom_cat2_name = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat2_name'] ?? '') : '';
$form_custom_cat2_score = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat2_score'] ?? '') : '';
$form_custom_cat3_name = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat3_name'] ?? '') : '';
$form_custom_cat3_score = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['custom_cat3_score'] ?? '') : '';

$form_status_badge = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['status_badge'] ?? 'Recommended') : 'Recommended';
$form_summary = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['summary'] ?? '') : '';
$form_content = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['content'] ?? '') : '';
$form_question_scores_json = (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['question_scores'] ?? '') : '';

$visible_custom_cats = 0;
if (!empty($form_custom_cat1_name)) $visible_custom_cats = 1;
if (!empty($form_custom_cat2_name)) $visible_custom_cats = 2;
if (!empty($form_custom_cat3_name)) $visible_custom_cats = 3;

$defaultTab = Auth::isAdmin() ? 'reviewer-assessments' : 'staff-workspace';
$tab = $_GET['tab'] ?? $defaultTab;

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (isset($_POST['action']) && $_POST['action'] === 'save_review') {
        $business_mode = $_POST['business_mode'] ?? 'existing'; 
        $category = trim($_POST['category'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $ucp_owner = trim($_POST['ucp_owner'] ?? '');
        $logo_url = trim($_POST['logo_url'] ?? '');

        $review_type_label = trim($_POST['review_type_label'] ?? 'Anonymous Spotlight Visit');
        $review_date = trim($_POST['review_date'] ?? '');
        $num_reviewers = 1;
        $rereview_status = trim($_POST['rereview_status'] ?? 'Current');
        $review_validity = trim($_POST['review_validity'] ?? 'Current for 6 months');

        $score_first_impression = floatval($_POST['score_first_impression'] ?? 0);
        $score_interior = floatval($_POST['score_interior'] ?? 0);
        $score_service = floatval($_POST['score_service'] ?? 0);
        $score_staff = floatval($_POST['score_staff'] ?? 0);
        $score_price = floatval($_POST['score_price'] ?? 0);
        $score_professionalism = floatval($_POST['score_professionalism'] ?? 0);

        $custom_cat1_name = isset($_POST['custom_cat1_name']) ? trim($_POST['custom_cat1_name']) : '';
        $custom_cat1_score = (isset($_POST['custom_cat1_score']) && $_POST['custom_cat1_score'] !== '') ? floatval($_POST['custom_cat1_score']) : null;
        
        $custom_cat2_name = isset($_POST['custom_cat2_name']) ? trim($_POST['custom_cat2_name']) : '';
        $custom_cat2_score = (isset($_POST['custom_cat2_score']) && $_POST['custom_cat2_score'] !== '') ? floatval($_POST['custom_cat2_score']) : null;
        
        $custom_cat3_name = isset($_POST['custom_cat3_name']) ? trim($_POST['custom_cat3_name']) : '';
        $custom_cat3_score = (isset($_POST['custom_cat3_score']) && $_POST['custom_cat3_score'] !== '') ? floatval($_POST['custom_cat3_score']) : null;

        $all_scores = [];
        if (!empty($_POST['cat_q_score']) && is_array($_POST['cat_q_score'])) {
            foreach ($_POST['cat_q_score'] as $qName => $qVal) {
                $all_scores[trim($qName)] = trim($qVal);
            }
        }

        if (empty($all_scores)) {
            if (isset($_POST['score_first_impression'])) $all_scores['First Impression'] = $_POST['score_first_impression'];
            if (isset($_POST['score_interior'])) $all_scores['Interior Design / Environment'] = $_POST['score_interior'];
            if (isset($_POST['score_service'])) $all_scores['Customer Service'] = $_POST['score_service'];
            if (isset($_POST['score_staff'])) $all_scores['Staff Efficiency'] = $_POST['score_staff'];
            if (isset($_POST['score_price'])) $all_scores['Price & Value'] = $_POST['score_price'];
            if (isset($_POST['score_professionalism'])) $all_scores['Professionalism'] = $_POST['score_professionalism'];
        }

        if (!empty($custom_cat1_name) && $custom_cat1_score !== null) $all_scores[$custom_cat1_name] = $custom_cat1_score;
        if (!empty($custom_cat2_name) && $custom_cat2_score !== null) $all_scores[$custom_cat2_name] = $custom_cat2_score;
        if (!empty($custom_cat3_name) && $custom_cat3_score !== null) $all_scores[$custom_cat3_name] = $custom_cat3_score;

        $valid_sum = 0;
        $valid_count = 0;
        $scores_snapshot = [];

        foreach ($all_scores as $label => $sVal) {
            if ($sVal === 'NA' || $sVal === 'N/A' || $sVal === '' || $sVal === null) {
                $scores_snapshot[$label] = 'N/A';
            } else {
                $numVal = floatval($sVal);
                $scores_snapshot[$label] = $numVal;
                $valid_sum += $numVal;
                $valid_count++;
            }
        }

        $calculated_score = ($valid_count > 0) ? round($valid_sum / $valid_count, 1) : 5.0;
        $question_scores_json = json_encode($scores_snapshot);

        $score = $calculated_score;
        $score_override_reason = null;
        if (!empty($_POST['enable_score_override']) && isset($_POST['override_score']) && $_POST['override_score'] !== '') {
            $score = floatval($_POST['override_score']);
            $score_override_reason = trim($_POST['score_override_reason'] ?? 'Administrator manual score adjustment.');
        }

        if ($score >= 9.5) $derived_badge = 'Spotlight Elite';
        elseif ($score >= 9.0) $derived_badge = 'Outstanding';
        elseif ($score >= 8.0) $derived_badge = 'Highly Recommended';
        elseif ($score >= 7.0) $derived_badge = 'Recommended';
        elseif ($score >= 6.0) $derived_badge = 'Fair';
        elseif ($score >= 5.0) $derived_badge = 'Mixed Experience';
        else $derived_badge = 'Needs Improvement';

        $status_badge = $derived_badge;
        $rating_override_reason = null;
        if (!empty($_POST['enable_rating_override']) && !empty($_POST['override_status_badge'])) {
            $status_badge = trim($_POST['override_status_badge']);
            $rating_override_reason = trim($_POST['rating_override_reason'] ?? 'Administrator manual rating badge adjustment.');
        }

        $activeCharName = Auth::getActiveCharacter() ?: $user['ucp_username'];
        $summary = trim($_POST['summary'] ?? '');
        if (empty($summary)) {
            $summary = "Assessment by " . Auth::getReviewerAlias() . " (" . (!empty($review_date) ? $review_date : date('Y-m-d')) . ")";
        }
        $content = trim($_POST['content'] ?? '');

        $db->beginTransaction();
        try {
            $business_id = 0;
            
            if ($business_mode === 'new') {
                $name = trim($_POST['business_name_new'] ?? '');
                if (empty($name) || empty($category)) {
                    throw new Exception("Business Name and Category are required for new businesses.");
                }

                $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

                $stmtCheck = $db->prepare("SELECT id FROM businesses WHERE LOWER(name) = LOWER(?) OR slug = ?");
                $stmtCheck->execute([$name, $slug]);
                $existing_biz_id = $stmtCheck->fetchColumn();

                if ($existing_biz_id) {
                    
                    $business_id = $existing_biz_id;
                    $stmtUpdateExisting = $db->prepare("UPDATE businesses SET category = ?, description = ?, ucp_owner = COALESCE(?, ucp_owner), logo_url = COALESCE(?, logo_url) WHERE id = ?");
                    $stmtUpdateExisting->execute([
                        $category,
                        $description,
                        !empty($ucp_owner) ? $ucp_owner : null,
                        !empty($logo_url) ? $logo_url : null,
                        $business_id
                    ]);
                } else {
                    
                    $stmtNewBiz = $db->prepare("INSERT INTO businesses (name, slug, category, description, ucp_owner, logo_url) 
                                                VALUES (?, ?, ?, ?, ?, ?)");
                    $stmtNewBiz->execute([
                        $name,
                        $slug,
                        $category,
                        $description,
                        !empty($ucp_owner) ? $ucp_owner : null,
                        !empty($logo_url) ? $logo_url : 'assets/euf_logo.png'
                    ]);
                    $business_id = $db->lastInsertId();
                }
            } else {
                $business_id = intval($_POST['business_id_existing'] ?? 0);
                if ($business_id <= 0) {
                    throw new Exception("Please select a valid existing business.");
                }

                $stmtGetCat = $db->prepare("SELECT category FROM businesses WHERE id = ?");
                $stmtGetCat->execute([$business_id]);
                $existingCategory = $stmtGetCat->fetchColumn();

                if (!empty($existingCategory)) {
                    $category = $existingCategory;
                } elseif (empty($category)) {
                    $category = 'General';
                }

                if (!empty($logo_url) || !empty($ucp_owner)) {
                    $stmtUpdateBiz = $db->prepare("UPDATE businesses SET ucp_owner = COALESCE(?, ucp_owner), logo_url = COALESCE(?, logo_url) WHERE id = ?");
                    $stmtUpdateBiz->execute([
                        !empty($ucp_owner) ? $ucp_owner : null,
                        !empty($logo_url) ? $logo_url : null,
                        $business_id
                    ]);
                }
            }

            $business_type = !empty($category) ? $category : 'General';

            $stmtAllCodes = $db->query("SELECT review_id_code FROM reviews WHERE review_type = 'official'");
            $existingCodes = $stmtAllCodes->fetchAll(PDO::FETCH_COLUMN);
            $usedNums = [];
            foreach ($existingCodes as $codeStr) {
                if (!empty($codeStr) && preg_match('/SPOT-(\d+)/i', $codeStr, $matches)) {
                    $usedNums[] = intval($matches[1]);
                }
            }
            $nextNum = 1;
            while (in_array($nextNum, $usedNums)) {
                $nextNum++;
            }
            $review_id_code = 'SPOT-' . str_pad($nextNum, 4, '0', STR_PAD_LEFT);

            try {
                $checkCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($checkCols) {
                    if (!in_array('question_scores', $checkCols)) {
                        $db->exec("ALTER TABLE reviews ADD COLUMN question_scores TEXT DEFAULT NULL");
                    }
                    if (!in_array('calculated_score', $checkCols)) {
                        $db->exec("ALTER TABLE reviews ADD COLUMN calculated_score REAL DEFAULT NULL");
                    }
                    if (!in_array('score_override_reason', $checkCols)) {
                        $db->exec("ALTER TABLE reviews ADD COLUMN score_override_reason TEXT DEFAULT NULL");
                    }
                    if (!in_array('rating_override_reason', $checkCols)) {
                        $db->exec("ALTER TABLE reviews ADD COLUMN rating_override_reason TEXT DEFAULT NULL");
                    }
                }
            } catch (Exception $ex) {}

            $review_target_status = 'pending_approval';
            if (isset($_POST['save_as_draft'])) {
                if ($_POST['save_as_draft'] == '1') {
                    $review_target_status = 'draft';
                } elseif ($_POST['save_as_draft'] == '0' && (class_exists('Auth') && Auth::isAdmin())) {
                    $review_target_status = 'published';
                }
            }
            $activeCharName = Auth::getActiveCharacter() ?: $user['ucp_username'];
            $editing_review_id = intval($_POST['editing_review_id'] ?? 0);

            $gallery_imgs = [];
            for ($g = 1; $g <= 6; $g++) {
                if (!empty($_POST["gallery_img_{$g}"])) {
                    $gallery_imgs[] = trim($_POST["gallery_img_{$g}"]);
                }
            }
            $gallery_json = !empty($gallery_imgs) ? json_encode(array_values($gallery_imgs)) : null;

            $existing_draft_id = 0;
            if ($editing_review_id > 0) {
                $stmtChk = $db->prepare("SELECT id FROM reviews WHERE id = ? AND author_id = ? AND status = 'draft'");
                $stmtChk->execute([$editing_review_id, $user['id']]);
                $existing_draft_id = intval($stmtChk->fetchColumn() ?: 0);
            }

            if ($existing_draft_id > 0) {
                
                $stmtUpdateDraft = $db->prepare("UPDATE reviews SET
                    score = ?, summary = ?, content = ?, status_badge = ?,
                    business_type = ?, review_type_label = ?, review_date = ?, num_reviewers = ?, rereview_status = ?, review_validity = ?,
                    score_first_impression = ?, score_interior = ?, score_service = ?, score_staff = ?, score_price = ?, score_professionalism = ?,
                    custom_cat1_name = ?, custom_cat1_score = ?,
                    custom_cat2_name = ?, custom_cat2_score = ?,
                    custom_cat3_name = ?, custom_cat3_score = ?,
                    status = ?, question_scores = ?, calculated_score = ?, score_override_reason = ?, rating_override_reason = ?, character_name = ?, gallery_images = ?
                    WHERE id = ?");

                $stmtUpdateDraft->execute([
                    $score, $summary, $content, $status_badge,
                    $business_type, $review_type_label, $review_date, $num_reviewers, $rereview_status, $review_validity,
                    $score_first_impression, $score_interior, $score_service, $score_staff, $score_price, $score_professionalism,
                    $custom_cat1_name, $custom_cat1_score,
                    $custom_cat2_name, $custom_cat2_score,
                    $custom_cat3_name, $custom_cat3_score,
                    $review_target_status,
                    $question_scores_json,
                    $calculated_score,
                    $score_override_reason,
                    $rating_override_reason,
                    $activeCharName,
                    $gallery_json,
                    $existing_draft_id
                ]);
            } else {
                
                $stmtInsertDraft = $db->prepare("INSERT INTO reviews (
                    business_id, author_id, review_type, score, summary, content, status_badge,
                    business_type, review_type_label, review_date, num_reviewers, rereview_status, review_id_code, review_validity,
                    score_first_impression, score_interior, score_service, score_staff, score_price, score_professionalism,
                    custom_cat1_name, custom_cat1_score,
                    custom_cat2_name, custom_cat2_score,
                    custom_cat3_name, custom_cat3_score,
                    status, version_number, question_scores, calculated_score, score_override_reason, rating_override_reason, character_name, gallery_images
                ) VALUES (
                    ?, ?, 'official', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, ?, ?, ?, ?
                )");
                
                $stmtInsertDraft->execute([
                    $business_id, $user['id'], $score, $summary, $content, $status_badge,
                    $business_type, $review_type_label, $review_date, $num_reviewers, $rereview_status, $review_id_code, $review_validity,
                    $score_first_impression, $score_interior, $score_service, $score_staff, $score_price, $score_professionalism,
                    $custom_cat1_name, $custom_cat1_score,
                    $custom_cat2_name, $custom_cat2_score,
                    $custom_cat3_name, $custom_cat3_score,
                    $review_target_status,
                    $question_scores_json,
                    $calculated_score,
                    $score_override_reason,
                    $rating_override_reason,
                    $activeCharName,
                    $gallery_json
                ]);
            }
            
            $db->commit();
            if ($review_target_status === 'draft') {
                $success = "Your reviewer assessment draft has been updated and saved!";
            } elseif ($review_target_status === 'published') {
                $success = "Your official review has been published directly to the directory!";
            } else {
                $success = "Your independent reviewer assessment has been submitted to the Editorial Queue for Admin synthesis & publication!";
            }
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Error saving review: " . $e->getMessage();
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'assign_owner') {
        $business_id = intval($_POST['business_id'] ?? 0);
        $owner_username = trim($_POST['ucp_owner'] ?? '');
        $new_owner = !empty($owner_username) ? $owner_username : null;
        
        $stmt = $db->prepare("UPDATE businesses SET ucp_owner = ? WHERE id = ?");
        if ($stmt->execute([$new_owner, $business_id])) {
            if ($new_owner) {
                
                $stmtSync = $db->prepare("UPDATE users SET role = 'owner' WHERE LOWER(ucp_username) = LOWER(?) AND role = 'user'");
                $stmtSync->execute([$new_owner]);

                $stmtPurge = $db->prepare("DELETE FROM reviews 
                                            WHERE business_id = ? 
                                            AND review_type = 'public' 
                                            AND score IS NOT NULL AND score > 0
                                            AND (
                                                author_id IN (SELECT id FROM users WHERE LOWER(ucp_username) = LOWER(?))
                                                OR LOWER(character_name) = LOWER(?)
                                            )");
                $stmtPurge->execute([$business_id, $new_owner, $new_owner]);
            }
            $success = "Business owner updated and previous customer reviews by owner account deleted successfully.";
        } else {
            $error = "Failed to update business owner.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_business') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $business_id = intval($_POST['business_id'] ?? 0);
        
        $stmt = $db->prepare("DELETE FROM businesses WHERE id = ?");
        if ($stmt->execute([$business_id])) {
            $success = "Business and all its reviews deleted successfully.";
        } else {
            $error = "Failed to delete business.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_user') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_user_id = intval($_POST['user_id'] ?? 0);
        if ($target_user_id === $user['id']) {
            $error = "You cannot delete your own account.";
        } else {
            $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
            if ($stmt->execute([$target_user_id])) {
                $success = "User account deleted successfully.";
            } else {
                $error = "Failed to delete user account.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_user_role') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_user_id = intval($_POST['user_id'] ?? 0);
        $new_role = $_POST['role'] ?? 'user';
        $assigned_biz_id = intval($_POST['assigned_business_id'] ?? 0);

        if ($target_user_id === $user['id']) {
            $error = "You cannot modify your own role.";
        } else {
            $stmtU = $db->prepare("SELECT ucp_username FROM users WHERE id = ?");
            $stmtU->execute([$target_user_id]);
            $target_username = $stmtU->fetchColumn();

            if ($target_username) {
                
                if ($assigned_biz_id > 0 && $new_role === 'user') {
                    $new_role = 'owner';
                }

                $stmt = $db->prepare("UPDATE users SET role = ? WHERE id = ?");
                $stmt->execute([$new_role, $target_user_id]);

                $stmtClear = $db->prepare("UPDATE businesses SET ucp_owner = NULL WHERE LOWER(ucp_owner) = LOWER(?)");
                $stmtClear->execute([$target_username]);

                if ($assigned_biz_id > 0) {
                    $stmtAssign = $db->prepare("UPDATE businesses SET ucp_owner = ? WHERE id = ?");
                    $stmtAssign->execute([$target_username, $assigned_biz_id]);

                    $stmtPurgeReviews = $db->prepare("DELETE FROM reviews WHERE business_id = ? AND author_id = ? AND review_type = 'public'");
                    $stmtPurgeReviews->execute([$assigned_biz_id, $target_user_id]);
                }

                try {
                    $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)")
                       ->execute([$user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'User Management', "Updated role for user '{$target_username}' to " . strtoupper($new_role)]);
                } catch (Exception $e) {}

                $success = "User role and business assignment updated successfully!";
            } else {
                $error = "Failed to update user role.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_character_role') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_user_id = intval($_POST['user_id'] ?? 0);
        $char_name = trim($_POST['character_name'] ?? '');
        $char_role = trim($_POST['character_role'] ?? 'user');
        $assigned_biz_id = intval($_POST['assigned_business_id'] ?? 0);

        if ($target_user_id > 0 && !empty($char_name)) {
            $stmtU = $db->prepare("SELECT character_roles, character_businesses, role FROM users WHERE id = ?");
            $stmtU->execute([$target_user_id]);
            $uRow = $stmtU->fetch();

            $rolesMap = !empty($uRow['character_roles']) ? json_decode($uRow['character_roles'], true) : [];
            if (!is_array($rolesMap)) $rolesMap = [];

            $bizMap = !empty($uRow['character_businesses']) ? json_decode($uRow['character_businesses'], true) : [];
            if (!is_array($bizMap)) $bizMap = [];

            if ($assigned_biz_id > 0 && $char_role === 'user') {
                $char_role = 'owner';
            }

            $rolesMap[$char_name] = $char_role;

            if ($assigned_biz_id > 0) {
                $bizMap[$char_name] = $assigned_biz_id;

                $stmtClear = $db->prepare("UPDATE businesses SET ucp_owner = NULL WHERE LOWER(ucp_owner) = LOWER(?)");
                $stmtClear->execute([$char_name]);

                $stmtAssign = $db->prepare("UPDATE businesses SET ucp_owner = ? WHERE id = ?");
                $stmtAssign->execute([$char_name, $assigned_biz_id]);

                $stmtPurgeReviews = $db->prepare("DELETE FROM reviews WHERE business_id = ? AND author_id = ? AND review_type = 'public'");
                $stmtPurgeReviews->execute([$assigned_biz_id, $target_user_id]);
            } else {
                unset($bizMap[$char_name]);
                $stmtClear = $db->prepare("UPDATE businesses SET ucp_owner = NULL WHERE LOWER(ucp_owner) = LOWER(?)");
                $stmtClear->execute([$char_name]);
            }

            $newBaseRole = $uRow['role'];
            if ($char_role === 'owner' && $uRow['role'] === 'user') {
                $newBaseRole = 'owner';
            }

            $stmtUpdate = $db->prepare("UPDATE users SET character_roles = ?, character_businesses = ?, role = ? WHERE id = ?");
            $stmtUpdate->execute([json_encode($rolesMap), json_encode($bizMap), $newBaseRole, $target_user_id]);

            try {
                $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)")
                   ->execute([$user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Role Delegation', "Updated character role for '{$char_name}' to " . strtoupper($char_role) . ($assigned_biz_id > 0 ? " (CEO of Business #{$assigned_biz_id})" : "")]);
            } catch (Exception $e) {}

            $success = "Role for character '" . htmlspecialchars($char_name) . "' updated to " . strtoupper($char_role) . ($assigned_biz_id > 0 ? " (Assigned CEO to Business #{$assigned_biz_id})" : "") . "!";
        } else {
            $error = "Failed to update character role.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_rereview_status') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $req_id = intval($_POST['request_id'] ?? 0);
        $raw_status = trim($_POST['status'] ?? 'paid');

        $valid_db_status = 'paid';
        if ($raw_status === 'pending' || $raw_status === 'Awaiting Payment') {
            $valid_db_status = 'pending';
        } elseif ($raw_status === 'completed' || $raw_status === 'Published') {
            $valid_db_status = 'completed';
        } elseif ($raw_status === 'cancelled' || $raw_status === 'Cancelled') {
            $valid_db_status = 'cancelled';
        } else {
            $valid_db_status = 'paid';
        }
        
        $stmt = $db->prepare("UPDATE rereview_requests SET payment_status = ? WHERE id = ?");
        if ($stmt->execute([$valid_db_status, $req_id])) {
            $success = "Re-review request status updated to " . strtoupper($valid_db_status) . " successfully.";
        } else {
            $error = "Failed to update re-review request status.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_rereview_request') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $req_id = intval($_POST['request_id'] ?? 0);
        
        $stmt = $db->prepare("DELETE FROM rereview_requests WHERE id = ?");
        if ($stmt->execute([$req_id])) {
            $success = "Re-review payment record deleted successfully.";
        } else {
            $error = "Failed to delete re-review payment record.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'approve_reviewer_assessment') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $rev_id = intval($_POST['review_id'] ?? 0);
        $stmtR = $db->prepare("SELECT * FROM reviews WHERE id = ? AND review_type = 'official'");
        $stmtR->execute([$rev_id]);
        $targetRev = $stmtR->fetch();

        if ($targetRev) {
            $biz_id = $targetRev['business_id'];

            $stmtMaxVer = $db->prepare("SELECT MAX(version_number) FROM reviews WHERE business_id = ? AND review_type = 'official'");
            $stmtMaxVer->execute([$biz_id]);
            $max_v = intval($stmtMaxVer->fetchColumn() ?: 0);
            $new_v = $max_v + 1;

            $stmtArch = $db->prepare("UPDATE reviews SET status = 'archived' WHERE business_id = ? AND review_type = 'official' AND status = 'published'");
            $stmtArch->execute([$biz_id]);

            $stmtPub = $db->prepare("UPDATE reviews SET status = 'published', version_number = ? WHERE id = ?");
            $stmtPub->execute([$new_v, $rev_id]);

            $stmtCompleteRR = $db->prepare("UPDATE rereview_requests SET payment_status = 'completed' WHERE business_id = ? AND payment_status = 'paid'");
            $stmtCompleteRR->execute([$biz_id]);

            try {
                $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)")
                   ->execute([$user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Approve Review', "Approved official review assessment #{$rev_id} (Version #{$new_v})"]);
            } catch (Exception $e) {}

            $stmtBizOwner = $db->prepare("SELECT ucp_owner, slug FROM businesses WHERE id = ?");
            $stmtBizOwner->execute([$biz_id]);
            $bOwnerRow = $stmtBizOwner->fetch();
            if ($bOwnerRow && !empty($bOwnerRow['ucp_owner'])) {
                $stmtFindOwner = $db->prepare("SELECT id FROM users WHERE LOWER(ucp_username) = LOWER(?) OR LOWER(active_character) = LOWER(?)");
                $stmtFindOwner->execute([$bOwnerRow['ucp_owner'], $bOwnerRow['ucp_owner']]);
                $oUid = $stmtFindOwner->fetchColumn();
                if ($oUid) {
                    Notification::send($oUid, "Official Review Published!", "The fresh official review for your business has been published with score " . number_format($targetRev['score'], 1) . " / 10.", "business.php?slug=" . urlencode($bOwnerRow['slug']));
                }
            }

            $success = "Reviewer assessment approved & published as Official Review (Version #{$new_v})!";
        } else {
            $error = "Assessment draft not found.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'publish_editorial_review') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }

        $biz_id = intval($_POST['business_id'] ?? 0);
        $final_score = floatval($_POST['final_score'] ?? 0.0);
        $status_badge = trim($_POST['status_badge'] ?? 'Recommended');
        $summary = trim($_POST['summary'] ?? '');
        $content = trim($_POST['content'] ?? '');

        $stmtCountRev = $db->prepare("SELECT COUNT(*) FROM reviews WHERE business_id = ? AND review_type = 'official' AND status = 'pending_approval'");
        $stmtCountRev->execute([$biz_id]);
        $countFromDb = intval($stmtCountRev->fetchColumn() ?: 0);
        
        $num_reviewers = ($countFromDb > 0) ? $countFromDb : max(1, intval($_POST['num_reviewers'] ?? 1));

        $s_impression = isset($_POST['score_first_impression']) && $_POST['score_first_impression'] !== '' ? floatval($_POST['score_first_impression']) : null;
        $s_interior = isset($_POST['score_interior']) && $_POST['score_interior'] !== '' ? floatval($_POST['score_interior']) : null;
        $s_service = isset($_POST['score_service']) && $_POST['score_service'] !== '' ? floatval($_POST['score_service']) : null;
        $s_staff = isset($_POST['score_staff']) && $_POST['score_staff'] !== '' ? floatval($_POST['score_staff']) : null;
        $s_price = isset($_POST['score_price']) && $_POST['score_price'] !== '' ? floatval($_POST['score_price']) : null;
        $s_professionalism = isset($_POST['score_professionalism']) && $_POST['score_professionalism'] !== '' ? floatval($_POST['score_professionalism']) : null;

        $c1_name = trim($_POST['custom_cat1_name'] ?? '');
        $c1_score = isset($_POST['custom_cat1_score']) && $_POST['custom_cat1_score'] !== '' ? floatval($_POST['custom_cat1_score']) : null;
        $c2_name = trim($_POST['custom_cat2_name'] ?? '');
        $c2_score = isset($_POST['custom_cat2_score']) && $_POST['custom_cat2_score'] !== '' ? floatval($_POST['custom_cat2_score']) : null;
        $c3_name = trim($_POST['custom_cat3_name'] ?? '');
        $c3_score = isset($_POST['custom_cat3_score']) && $_POST['custom_cat3_score'] !== '' ? floatval($_POST['custom_cat3_score']) : null;

        $all_q_scores = [];
        if (!empty($_POST['cat_q_score']) && is_array($_POST['cat_q_score'])) {
            foreach ($_POST['cat_q_score'] as $qName => $qVal) {
                $all_q_scores[trim($qName)] = trim($qVal);
            }
        }
        $question_scores_json = !empty($all_q_scores) ? json_encode($all_q_scores) : null;

        $gallery_imgs = [];
        for ($g = 1; $g <= 6; $g++) {
            if (!empty($_POST["gallery_img_{$g}"])) {
                $gallery_imgs[] = trim($_POST["gallery_img_{$g}"]);
            }
        }
        $gallery_json = !empty($gallery_imgs) ? json_encode(array_values($gallery_imgs)) : null;

        if (empty($question_scores_json) || empty($gallery_json)) {
            $stmtLastDraftQS = $db->prepare("SELECT question_scores, gallery_images FROM reviews WHERE business_id = ? AND review_type = 'official' ORDER BY id DESC LIMIT 1");
            $stmtLastDraftQS->execute([$biz_id]);
            $lastDraftRow = $stmtLastDraftQS->fetch();
            if ($lastDraftRow) {
                if (empty($question_scores_json) && !empty($lastDraftRow['question_scores'])) {
                    $question_scores_json = $lastDraftRow['question_scores'];
                }
                if (empty($gallery_json) && !empty($lastDraftRow['gallery_images'])) {
                    $gallery_json = $lastDraftRow['gallery_images'];
                }
            }
        }

        if ($biz_id > 0 && !empty($summary)) {
            
            try {
                $revCols = $db->query("PRAGMA table_info(reviews)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($revCols && !in_array('updated_at', $revCols)) {
                    $db->exec("ALTER TABLE reviews ADD COLUMN updated_at DATETIME DEFAULT CURRENT_TIMESTAMP");
                }
            } catch (Exception $e) {}

            $stmtEx = $db->prepare("SELECT id, version_number FROM reviews WHERE business_id = ? AND review_type = 'official' AND status = 'published'");
            $stmtEx->execute([$biz_id]);
            $existingPub = $stmtEx->fetch();

            if ($existingPub) {
                
                $new_v = intval($existingPub['version_number'] ?? 1) + 1;
                $stmtUp = $db->prepare("UPDATE reviews SET 
                    score = ?, status_badge = ?, summary = ?, content = ?, num_reviewers = ?, 
                    score_first_impression = ?, score_interior = ?, score_service = ?, score_staff = ?, score_price = ?, score_professionalism = ?,
                    custom_cat1_name = ?, custom_cat1_score = ?, custom_cat2_name = ?, custom_cat2_score = ?, custom_cat3_name = ?, custom_cat3_score = ?,
                    question_scores = ?, gallery_images = ?, version_number = ?
                    WHERE id = ?");
                $stmtUp->execute([
                    $final_score, $status_badge, $summary, $content, $num_reviewers,
                    $s_impression, $s_interior, $s_service, $s_staff, $s_price, $s_professionalism,
                    !empty($c1_name) ? $c1_name : null, $c1_score,
                    !empty($c2_name) ? $c2_name : null, $c2_score,
                    !empty($c3_name) ? $c3_name : null, $c3_score,
                    $question_scores_json, $gallery_json,
                    $new_v, $existingPub['id']
                ]);
            } else {
                
                $stmtIns = $db->prepare("INSERT INTO reviews (
                    business_id, author_id, review_type, score, status_badge, summary, content, status, num_reviewers,
                    score_first_impression, score_interior, score_service, score_staff, score_price, score_professionalism,
                    custom_cat1_name, custom_cat1_score, custom_cat2_name, custom_cat2_score, custom_cat3_name, custom_cat3_score,
                    question_scores, gallery_images, version_number
                ) VALUES (?, ?, 'official', ?, ?, ?, ?, 'published', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
                $stmtIns->execute([
                    $biz_id, $user['id'], $final_score, $status_badge, $summary, $content, $num_reviewers,
                    $s_impression, $s_interior, $s_service, $s_staff, $s_price, $s_professionalism,
                    !empty($c1_name) ? $c1_name : null, $c1_score,
                    !empty($c2_name) ? $c2_name : null, $c2_score,
                    !empty($c3_name) ? $c3_name : null, $c3_score,
                    $question_scores_json, $gallery_json
                ]);
            }

            $stmtArch = $db->prepare("UPDATE reviews SET status = 'archived' WHERE business_id = ? AND review_type = 'official' AND status = 'pending_approval'");
            $stmtArch->execute([$biz_id]);

            $stmtCompleteRR = $db->prepare("UPDATE rereview_requests SET payment_status = 'completed' WHERE business_id = ? AND payment_status = 'paid'");
            $stmtCompleteRR->execute([$biz_id]);

            try {
                $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)")
                   ->execute([$user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Editorial Review Publication', "Synthesized and published official review for business #{$biz_id} (Score: {$final_score})"]);
            } catch (Exception $e) {}

            $success = "Synthesized Official Review published successfully! The business has been removed from the Editorial Queue and is live on the site.";
        } else {
            $error = "Please fill out all required fields to publish the review.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'deny_reviewer_assessment') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $rev_id = intval($_POST['review_id'] ?? 0);
        if ($rev_id > 0) {
            $stmtDeny = $db->prepare("DELETE FROM reviews WHERE id = ?");
            if ($stmtDeny->execute([$rev_id])) {
                $success = "Reviewer assessment draft #{$rev_id} denied and deleted permanently.";
            } else {
                $error = "Failed to deny reviewer assessment draft.";
            }
        } else {
            $error = "Invalid assessment ID provided for deletion.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'purge_editorial_queue_business') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_biz_id = intval($_POST['business_id'] ?? 0);
        if ($target_biz_id > 0) {
            $stmtPurge = $db->prepare("DELETE FROM reviews WHERE business_id = ? AND review_type = 'official' AND status = 'pending_approval'");
            if ($stmtPurge->execute([$target_biz_id])) {
                $success = "All pending editorial queue assessments for this business have been permanently purged.";
            } else {
                $error = "Failed to purge queue for this business.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'submit_draft') {
        $draft_id = intval($_POST['review_id'] ?? 0);
        $stmtD = $db->prepare("SELECT author_id FROM reviews WHERE id = ? AND review_type = 'official'");
        $stmtD->execute([$draft_id]);
        $author_id = $stmtD->fetchColumn();

        if ($author_id == $user['id'] || Auth::isAdmin()) {
            $stmtUpdate = $db->prepare("UPDATE reviews SET status = 'pending_approval' WHERE id = ?");
            if ($stmtUpdate->execute([$draft_id])) {
                
                $stmtBizId = $db->prepare("SELECT business_id FROM reviews WHERE id = ?");
                $stmtBizId->execute([$draft_id]);
                $submittedBizId = intval($stmtBizId->fetchColumn() ?: 0);

                Notification::sendToAdmins("Review Submitted for Editorial", "Staff reviewer " . (Auth::getActiveCharacter() ?: $user['ucp_username']) . " submitted a review assessment for editorial approval.", "admin.php?tab=reviewer-assessments");

                if ($submittedBizId > 0) {
                    $stmtCountPending = $db->prepare("SELECT COUNT(*) FROM reviews WHERE business_id = ? AND review_type = 'official' AND status = 'pending_approval'");
                    $stmtCountPending->execute([$submittedBizId]);
                    $currentPendingCount = intval($stmtCountPending->fetchColumn() ?: 0);

                    $targetVisits = intval($db->query("SELECT setting_value FROM settings WHERE setting_key = 'reviewer_visits_notification'")->fetchColumn() ?: 2);

                    if ($currentPendingCount >= $targetVisits) {
                        $stmtBName = $db->prepare("SELECT name FROM businesses WHERE id = ?");
                        $stmtBName->execute([$submittedBizId]);
                        $bName = $stmtBName->fetchColumn() ?: "Business #{$submittedBizId}";

                        Notification::sendToAdmins(
                            "Editorial Queue Target Reached ({$currentPendingCount}/{$targetVisits})",
                            "Business '{$bName}' has reached {$currentPendingCount} submitted reviewer assessments (target threshold: {$targetVisits}) and is ready for Editorial Synthesis & Publication!",
                            "admin.php?tab=reviewer-assessments&synthesize_biz_id={$submittedBizId}"
                        );
                    }
                }

                $success = "Draft assessment submitted for Editorial Approval!";
            } else {
                $error = "Failed to submit draft.";
            }
        } else {
            $error = "You can only submit your own draft assessments.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_draft') {
        $draft_id = intval($_POST['review_id'] ?? 0);
        $stmtD = $db->prepare("SELECT author_id FROM reviews WHERE id = ? AND review_type = 'official' AND status = 'draft'");
        $stmtD->execute([$draft_id]);
        $author_id = $stmtD->fetchColumn();

        if ($author_id == $user['id'] || Auth::isAdmin()) {
            $stmtDel = $db->prepare("DELETE FROM reviews WHERE id = ?");
            if ($stmtDel->execute([$draft_id])) {
                $success = "Draft assessment deleted successfully.";
            } else {
                $error = "Failed to delete draft.";
            }
        } else {
            $error = "You can only delete your own draft assessments.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'assign_inspector') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $req_id = intval($_POST['request_id'] ?? 0);
        $inspector_id = intval($_POST['inspector_id'] ?? 0);
        $inspector_name = trim($_POST['inspector_name'] ?? '');

        if ($req_id > 0) {
            if ($inspector_id > 0 && empty($inspector_name)) {
                $stmtInsp = $db->prepare("SELECT active_character, ucp_username FROM users WHERE id = ?");
                $stmtInsp->execute([$inspector_id]);
                $insp = $stmtInsp->fetch();
                $inspector_name = !empty($insp['active_character']) ? $insp['active_character'] : $insp['ucp_username'];
            }

            $stmtAssign = $db->prepare("UPDATE rereview_requests SET assigned_inspector_id = ?, assigned_inspector_name = ? WHERE id = ?");
            if ($stmtAssign->execute([$inspector_id > 0 ? $inspector_id : null, !empty($inspector_name) ? $inspector_name : null, $req_id])) {
                
                try {
                    $db->prepare("INSERT INTO audit_logs (user_id, user_name, action, details) VALUES (?, ?, ?, ?)")
                       ->execute([$user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Inspector Assignment', "Assigned inspector '" . (!empty($inspector_name) ? $inspector_name : 'Unassigned') . "' to Re-Review request #{$req_id}"]);
                } catch (Exception $e) {}

                if (!empty($inspector_name)) {
                    $stmtFindInsp = $db->prepare("SELECT id FROM users WHERE LOWER(ucp_username) = LOWER(?) OR LOWER(active_character) = LOWER(?)");
                    $stmtFindInsp->execute([$inspector_name, $inspector_name]);
                    $inspUid = $stmtFindInsp->fetchColumn();
                    if ($inspUid) {
                        Notification::send($inspUid, "Re-Review Inspection Assigned", "You have been assigned as inspector for a re-review inspection.", "admin.php?tab=staff-workspace");
                    }
                }
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'approve_business_claim' && Auth::isAdmin()) {
        $claim_id = intval($_POST['claim_id'] ?? 0);
        $stmtC = $db->prepare("SELECT c.*, b.name as business_name, b.slug as business_slug FROM business_claims c LEFT JOIN businesses b ON c.business_id = b.id WHERE c.id = ?");
        $stmtC->execute([$claim_id]);
        $claim = $stmtC->fetch();

        if ($claim) {
            
            $db->prepare("UPDATE business_claims SET status = 'approved' WHERE id = ?")->execute([$claim_id]);
            
            $db->prepare("UPDATE businesses SET ucp_owner = ? WHERE id = ?")->execute([$claim['ucp_username'], $claim['business_id']]);
            
            $db->prepare("UPDATE users SET role = 'owner' WHERE id = ? AND role = 'user'")->execute([$claim['user_id']]);

            Notification::send($claim['user_id'], "Business Ownership Claim Approved!", "Your ownership claim for {$claim['business_name']} has been approved by an administrator.", "business.php?slug={$claim['business_slug']}");
            $success = "Business ownership claim for '{$claim['business_name']}' approved successfully!";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'reject_business_claim' && Auth::isAdmin()) {
        $claim_id = intval($_POST['claim_id'] ?? 0);
        $stmtC = $db->prepare("SELECT c.*, b.name as business_name, b.slug as business_slug FROM business_claims c LEFT JOIN businesses b ON c.business_id = b.id WHERE c.id = ?");
        $stmtC->execute([$claim_id]);
        $claim = $stmtC->fetch();

        if ($claim) {
            $db->prepare("UPDATE business_claims SET status = 'rejected' WHERE id = ?")->execute([$claim_id]);
            Notification::send($claim['user_id'], "Business Ownership Claim Declined", "Your ownership claim for {$claim['business_name']} was not approved.", "business.php?slug={$claim['business_slug']}");
            $success = "Business ownership claim rejected.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'unpublish_review') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $rev_id = intval($_POST['review_id'] ?? 0);
        $stmtUnpub = $db->prepare("UPDATE reviews SET status = 'unpublished' WHERE id = ? AND review_type = 'official'");
        if ($stmtUnpub->execute([$rev_id])) {
            $success = "Review unpublished successfully. It is now hidden from the public.";
        } else {
            $error = "Failed to unpublish review.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'restore_review') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $rev_id = intval($_POST['review_id'] ?? 0);
        $stmtRest = $db->prepare("UPDATE reviews SET status = 'published' WHERE id = ? AND review_type = 'official'");
        if ($stmtRest->execute([$rev_id])) {
            $success = "Review restored and republished successfully. It is now live on the public site.";
        } else {
            $error = "Failed to restore review.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'set_active_review_version') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_review_id = intval($_POST['review_id'] ?? 0);
        $biz_id = intval($_POST['business_id'] ?? 0);

        if ($target_review_id > 0 && $biz_id > 0) {
            
            $stmtArch = $db->prepare("UPDATE reviews SET status = 'archived' WHERE business_id = ? AND review_type = 'official'");
            $stmtArch->execute([$biz_id]);

            $stmtSet = $db->prepare("UPDATE reviews SET status = 'published' WHERE id = ? AND business_id = ?");
            if ($stmtSet->execute([$target_review_id, $biz_id])) {
                $success = "Review version #{$target_review_id} has been set as the LIVE official review for this business!";
            } else {
                $error = "Failed to set active review version.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_review_version') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $target_review_id = intval($_POST['review_id'] ?? 0);

        $stmtDel = $db->prepare("DELETE FROM reviews WHERE id = ? AND review_type = 'official'");
        if ($stmtDel->execute([$target_review_id])) {
            $success = "Review version deleted permanently from history.";
        } else {
            $error = "Failed to delete review version.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_rereview_status') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $req_id = intval($_POST['request_id'] ?? 0);
        $new_status = trim($_POST['status'] ?? 'Paid / Queued');

        $stmtRR = $db->prepare("UPDATE rereview_requests SET payment_status = ? WHERE id = ?");
        if ($stmtRR->execute([$new_status, $req_id])) {
            $success = "Re-Review request #{$req_id} status updated to '{$new_status}'.";
        } else {
            $error = "Failed to update re-review request status.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'toggle_user_mute') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $user_id = intval($_POST['user_id'] ?? 0);
        $mute_state = intval($_POST['is_muted'] ?? 0);
        
        $stmtM = $db->prepare("UPDATE users SET is_muted = ? WHERE id = ?");
        if ($stmtM->execute([$mute_state, $user_id])) {
            $success = $mute_state ? "User account muted successfully." : "User account unmuted successfully.";
        } else {
            $error = "Failed to update mute status.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'toggle_user_suspend') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $user_id = intval($_POST['user_id'] ?? 0);
        $suspend_state = intval($_POST['is_suspended'] ?? 0);

        $stmtS = $db->prepare("UPDATE users SET is_suspended = ? WHERE id = ?");
        if ($stmtS->execute([$suspend_state, $user_id])) {
            $success = $suspend_state ? "User account suspended." : "User account restored from suspension.";
        } else {
            $error = "Failed to update suspension status.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'update_business_details') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $biz_id = intval($_POST['business_id'] ?? 0);

        if ($biz_id > 0) {
            try {
                $updates = [];
                $params = [];

                if (isset($_POST['status'])) {
                    $updates[] = "status = ?";
                    $params[] = trim($_POST['status']);
                }
                if (isset($_POST['location'])) {
                    $updates[] = "location = ?";
                    $params[] = trim($_POST['location']) !== '' ? trim($_POST['location']) : null;
                }
                if (isset($_POST['logo_url'])) {
                    $updates[] = "logo_url = ?";
                    $params[] = trim($_POST['logo_url']) !== '' ? trim($_POST['logo_url']) : 'assets/euf_logo.png';
                }
                if (isset($_POST['cover_url'])) {
                    $updates[] = "cover_url = ?";
                    $params[] = trim($_POST['cover_url']) !== '' ? trim($_POST['cover_url']) : null;
                }

                if (!empty($updates)) {
                    $params[] = $biz_id;
                    $stmtB = $db->prepare("UPDATE businesses SET " . implode(", ", $updates) . " WHERE id = ?");
                    $stmtB->execute($params);
                    $success = "Business details and images updated successfully.";
                }
            } catch (Exception $ex) {
                $error = "Failed to update business details: " . $ex->getMessage();
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'toggle_business_comments') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $biz_id = intval($_POST['business_id'] ?? 0);
        $lock_state = intval($_POST['comments_disabled'] ?? 0);

        if ($biz_id > 0) {
            try {
                
                $bizCols = $db->query("PRAGMA table_info(businesses)")->fetchAll(PDO::FETCH_COLUMN, 1);
                if ($bizCols && !in_array('comments_disabled', $bizCols)) {
                    $db->exec("ALTER TABLE businesses ADD COLUMN comments_disabled INTEGER DEFAULT 0");
                }

                $stmtC = $db->prepare("UPDATE businesses SET comments_disabled = ? WHERE id = ?");
                $stmtC->execute([$lock_state, $biz_id]);
                $success = $lock_state ? "Comments disabled for this business review." : "Comments enabled for this business review.";
            } catch (Exception $ex) {
                $error = "Failed to update comments status: " . $ex->getMessage();
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'register_new_business') {
        if (!Auth::isStaff()) {
            die("Unauthorised action.");
        }
        $name = trim($_POST['business_name_new'] ?? '');
        $category = trim($_POST['category'] ?? '');
        $ucp_owner = trim($_POST['ucp_owner'] ?? '');
        $logo_url = trim($_POST['logo_url'] ?? '');

        if (!empty($name) && !empty($category)) {
            $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name), '-'));

            $stmtCheck = $db->prepare("SELECT id FROM businesses WHERE LOWER(name) = LOWER(?) OR slug = ?");
            $stmtCheck->execute([$name, $slug]);
            $existing = $stmtCheck->fetchColumn();

            if ($existing) {
                $error = "A business with the name '{$name}' is already registered in the directory!";
            } else {
                $stmtNew = $db->prepare("INSERT INTO businesses (name, slug, category, ucp_owner, logo_url, status) VALUES (?, ?, ?, ?, ?, 'Active')");
                if ($stmtNew->execute([$name, $slug, $category, !empty($ucp_owner) ? $ucp_owner : null, !empty($logo_url) ? $logo_url : 'assets/euf_logo.png'])) {
                    $success = "Business '{$name}' registered successfully under category '{$category}'! It is now available for all reviewers to select.";
                } else {
                    $error = "Failed to register business.";
                }
            }
        } else {
            $error = "Business Name and Category dropdown selection are required.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'merge_businesses') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $primary_id = intval($_POST['primary_business_id'] ?? 0);
        $secondary_id = intval($_POST['secondary_business_id'] ?? 0);

        if ($primary_id > 0 && $secondary_id > 0 && $primary_id !== $secondary_id) {
            $db->beginTransaction();
            try {
                
                $stmtM1 = $db->prepare("UPDATE reviews SET business_id = ? WHERE business_id = ?");
                $stmtM1->execute([$primary_id, $secondary_id]);

                $stmtM2 = $db->prepare("UPDATE comments SET business_id = ? WHERE business_id = ?");
                $stmtM2->execute([$primary_id, $secondary_id]);

                $stmtM3 = $db->prepare("UPDATE rereview_requests SET business_id = ? WHERE business_id = ?");
                $stmtM3->execute([$primary_id, $secondary_id]);

                $stmtDel = $db->prepare("DELETE FROM businesses WHERE id = ?");
                $stmtDel->execute([$secondary_id]);

                $db->commit();
                $success = "Successfully merged secondary business #{$secondary_id} into primary business #{$primary_id}! All records preserved.";
            } catch (Exception $e) {
                $db->rollBack();
                $error = "Failed to merge businesses: " . $e->getMessage();
            }
        } else {
            $error = "Please select two different valid businesses to merge.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'save_rereview_settings') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $default_price = floatval($_POST['rereview_default_price'] ?? 10000);
        $cooldown_days = intval($_POST['rereview_cooldown_days'] ?? 7);

        $stmtS1 = $db->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES ('rereview_default_price', ?)");
        $stmtS1->execute([strval($default_price)]);

        $stmtS2 = $db->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES ('rereview_cooldown_days', ?)");
        $stmtS2->execute([strval($cooldown_days)]);

        $success = "Global Re-Review default price ($" . number_format($default_price, 2) . ") and cooldown period ({$cooldown_days} days) updated successfully.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'save_category') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $cat_id = intval($_POST['category_id'] ?? 0);
        $cat_name = trim($_POST['category_name'] ?? '');
        $cat_desc = trim($_POST['category_description'] ?? '');
        $cat_price = !empty($_POST['rereview_price']) ? floatval($_POST['rereview_price']) : null;

        if (!empty($cat_name)) {
            $stmtCatDup = $db->prepare("SELECT COUNT(*) FROM categories WHERE LOWER(TRIM(name)) = LOWER(TRIM(?)) AND id != ?");
            $stmtCatDup->execute([$cat_name, $cat_id]);
            if (intval($stmtCatDup->fetchColumn() ?: 0) > 0) {
                $error = "A category named '" . htmlspecialchars($cat_name) . "' already exists! Category names must be unique.";
            } else {
                if ($cat_id > 0) {
                    $stmtC = $db->prepare("UPDATE categories SET name = ?, description = ?, rereview_price = ? WHERE id = ?");
                    $stmtC->execute([$cat_name, $cat_desc, $cat_price, $cat_id]);
                } else {
                    $stmtC = $db->prepare("INSERT INTO categories (name, description, rereview_price) VALUES (?, ?, ?)");
                    $stmtC->execute([$cat_name, $cat_desc, $cat_price]);
                }
                $success = "Category '{$cat_name}' saved successfully.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_category') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $cat_id = intval($_POST['category_id'] ?? 0);
        if ($cat_id > 0) {
            try {
                $db->prepare("DELETE FROM category_questions WHERE category_id = ?")->execute([$cat_id]);
            } catch (Exception $ex) {}
            $stmtD = $db->prepare("DELETE FROM categories WHERE id = ?");
            if ($stmtD->execute([$cat_id])) {
                $success = "Category and its criteria questions deleted successfully.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'restore_default_categories') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        Database::seedDefaultCategories();
        $success = "Default template categories restored successfully.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'add_category_question') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $cat_id = intval($_POST['category_id'] ?? 0);
        $q_text = trim($_POST['question_text'] ?? '');
        $q_guidance = trim($_POST['guidance'] ?? '');
        $q_order = intval($_POST['order_index'] ?? 1);

        if ($cat_id > 0 && !empty($q_text)) {
            $stmtDup = $db->prepare("SELECT COUNT(*) FROM category_questions WHERE category_id = ? AND LOWER(TRIM(question_text)) = LOWER(TRIM(?))");
            $stmtDup->execute([$cat_id, $q_text]);
            $dupCount = intval($stmtDup->fetchColumn() ?: 0);

            $stmtCnt = $db->prepare("SELECT COUNT(*) FROM category_questions WHERE category_id = ?");
            $stmtCnt->execute([$cat_id]);
            $current_q_count = intval($stmtCnt->fetchColumn() ?: 0);

            if ($dupCount > 0) {
                $error = "A question named '" . htmlspecialchars($q_text) . "' already exists in this category! Question names must be unique per category.";
            } elseif ($current_q_count >= 12) {
                $error = "Maximum limit of 12 questions per category reached! You cannot add more than 12 questions to a single category.";
            } else {
                $stmtQ = $db->prepare("INSERT INTO category_questions (category_id, question_text, guidance, order_index) VALUES (?, ?, ?, ?)");
                if ($stmtQ->execute([$cat_id, $q_text, !empty($q_guidance) ? $q_guidance : null, $q_order])) {
                    $success = "Scoring question added to category successfully.";
                } else {
                    $error = "Failed to add scoring question.";
                }
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_category_question') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $q_id = intval($_POST['question_id'] ?? 0);
        $stmtDQ = $db->prepare("DELETE FROM category_questions WHERE id = ?");
        if ($stmtDQ->execute([$q_id])) {
            $success = "Scoring criterion question deleted.";
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'save_site_settings') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $settings_map = [
            'rereview_default_price' => floatval($_POST['rereview_default_price'] ?? 10000.00),
            'rereview_cooldown_days' => intval($_POST['rereview_cooldown_days'] ?? 7),
            'rating_band_exceptional' => floatval($_POST['rating_band_exceptional'] ?? 9.0),
            'rating_band_recommended' => floatval($_POST['rating_band_recommended'] ?? 8.0),
            'rating_band_passable' => floatval($_POST['rating_band_passable'] ?? 6.0),
            'reviewer_visits_notification' => max(1, intval($_POST['reviewer_visits_notification'] ?? 2))
        ];
        
        $stmtSt = $db->prepare("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($settings_map as $sk => $sv) {
            $stmtSt->execute([$sk, strval($sv)]);
        }

        logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Site Settings Update', 'Updated configurable rules and rating bands', 'System Settings', 'Previous Configuration', json_encode($settings_map), 'Administrative settings configuration update');
        $success = "Site settings and rating bands updated successfully.";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'toggle_comment_status') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $comment_id = intval($_POST['comment_id'] ?? 0);
        $source_type = trim($_POST['source_type'] ?? 'comment');
        $new_status = trim($_POST['status'] ?? 'hidden');

        if ($source_type === 'public_review') {
            $stmtRev = $db->prepare("SELECT r.*, b.name as business_name FROM reviews r LEFT JOIN businesses b ON r.business_id = b.id WHERE r.id = ? AND r.review_type = 'public'");
            $stmtRev->execute([$comment_id]);
            $revRow = $stmtRev->fetch();

            if ($revRow) {
                $old_status = $revRow['status'] ?? 'published';
                $db_status = ($new_status === 'hidden') ? 'hidden' : 'published';
                $stmtUp = $db->prepare("UPDATE reviews SET status = ? WHERE id = ? AND review_type = 'public'");
                $stmtUp->execute([$db_status, $comment_id]);

                logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Public Review Moderation', "Updated status of public community review #{$comment_id} to {$db_status}", "Community Review #{$comment_id} ({$revRow['business_name']})", $old_status, $db_status, "Moderation action by admin");
                $success = "Community review status updated to " . strtoupper($db_status) . ".";
            }
        } else {
            $stmtCmt = $db->prepare("SELECT c.*, b.name as business_name FROM comments c LEFT JOIN businesses b ON c.business_id = b.id WHERE c.id = ?");
            $stmtCmt->execute([$comment_id]);
            $cmtRow = $stmtCmt->fetch();

            if ($cmtRow) {
                $old_status = $cmtRow['status'] ?? 'active';
                $stmtUp = $db->prepare("UPDATE comments SET status = ? WHERE id = ?");
                $stmtUp->execute([$new_status, $comment_id]);

                logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Comment Moderation', "Updated status of comment #{$comment_id} to {$new_status}", "Comment #{$comment_id} ({$cmtRow['business_name']})", $old_status, $new_status, "Moderation action by admin");
                $success = "Comment status updated to " . strtoupper($new_status) . ".";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'delete_comment') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $comment_id = intval($_POST['comment_id'] ?? 0);
        $source_type = trim($_POST['source_type'] ?? 'comment');

        if ($source_type === 'public_review') {
            $stmtDel = $db->prepare("DELETE FROM reviews WHERE id = ? AND review_type = 'public'");
            if ($stmtDel->execute([$comment_id])) {
                logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Public Review Deletion', "Deleted public community review #{$comment_id}", "Community Review #{$comment_id}", 'Published', 'Deleted', "Deleted by admin");
                $success = "Community review deleted successfully.";
            }
        } else {
            $stmtDel = $db->prepare("DELETE FROM comments WHERE id = ?");
            if ($stmtDel->execute([$comment_id])) {
                logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Comment Deletion', "Deleted comment #{$comment_id}", "Comment #{$comment_id}", 'Active', 'Deleted', "Deleted by admin");
                $success = "Comment deleted successfully.";
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'resolve_comment_report') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $report_id = intval($_POST['report_id'] ?? 0);
        $resolution = trim($_POST['resolution'] ?? 'resolved');

        $stmtR = $db->prepare("UPDATE comment_reports SET status = ? WHERE id = ?");
        $stmtR->execute([$resolution, $report_id]);
        $success = "Comment report marked as " . strtoupper($resolution) . ".";
    }

    if (isset($_POST['action']) && $_POST['action'] === 'toggle_business_comments_lock') {
        if (!Auth::isAdmin()) {
            die("Unauthorised action.");
        }
        $biz_id = intval($_POST['business_id'] ?? 0);
        $disable_comments = intval($_POST['disable_comments'] ?? 0);

        $stmtB = $db->prepare("SELECT name, comments_disabled FROM businesses WHERE id = ?");
        $stmtB->execute([$biz_id]);
        $bRow = $stmtB->fetch();

        if ($bRow) {
            $prev_lock = !empty($bRow['comments_disabled']) ? 'Locked' : 'Unlocked';
            $new_lock = $disable_comments ? 'Locked' : 'Unlocked';

            $stmtLock = $db->prepare("UPDATE businesses SET comments_disabled = ? WHERE id = ?");
            $stmtLock->execute([$disable_comments, $biz_id]);

            logAuditAction($db, $user['id'], Auth::getActiveCharacter() ?: $user['ucp_username'], 'Comment Moderation', ($disable_comments ? "Locked" : "Unlocked") . " comments for business '{$bRow['name']}'", "Business #{$biz_id} ({$bRow['name']})", $prev_lock, $new_lock, "Business comment moderation lock toggle");
            $success = "Comments for '{$bRow['name']}' are now " . strtoupper($new_lock) . ".";
        }
    }
}

$rereview_default_price = floatval($db->query("SELECT setting_value FROM settings WHERE setting_key = 'rereview_default_price'")->fetchColumn() ?: 10000.00);
$rereview_cooldown_days = intval($db->query("SELECT setting_value FROM settings WHERE setting_key = 'rereview_cooldown_days'")->fetchColumn() ?: 7);

$businesses = $db->query("SELECT * FROM businesses ORDER BY name ASC")->fetchAll();

$user_search_q = isset($_GET['search_user']) ? trim($_GET['search_user']) : '';
$user_page = isset($_GET['user_page']) ? max(1, intval($_GET['user_page'])) : 1;
$users_per_page = 20;
$user_offset = ($user_page - 1) * $users_per_page;

$users_where_sql = "";
$users_params = [];

if (!empty($user_search_q)) {
    $users_where_sql = " WHERE LOWER(ucp_username) LIKE ? OR LOWER(active_character) LIKE ? OR LOWER(available_characters) LIKE ?";
    $likeQ = '%' . strtolower($user_search_q) . '%';
    $users_params = [$likeQ, $likeQ, $likeQ];
}

$stmtTotalUsers = $db->prepare("SELECT COUNT(*) FROM users" . $users_where_sql);
$stmtTotalUsers->execute($users_params);
$total_users_count = intval($stmtTotalUsers->fetchColumn() ?: 0);
$total_user_pages = max(1, ceil($total_users_count / $users_per_page));

$stmtPagUsers = $db->prepare("SELECT * FROM users" . $users_where_sql . " ORDER BY ucp_username ASC LIMIT ? OFFSET ?");
$paramsWithLimit = array_merge($users_params, [$users_per_page, $user_offset]);
$stmtPagUsers->execute($paramsWithLimit);
$users = $stmtPagUsers->fetchAll();

$categories_list = $db->query("SELECT * FROM categories ORDER BY id DESC")->fetchAll();
$category_questions_all = $db->query("SELECT * FROM category_questions WHERE is_active = 1 ORDER BY order_index ASC, id ASC")->fetchAll();

$cat_questions_map = [];
foreach ($categories_list as $cItem) {
    $cat_questions_map[$cItem['name']] = [];
}
foreach ($category_questions_all as $qItem) {
    foreach ($categories_list as $cItem) {
        if ($cItem['id'] == $qItem['category_id']) {
            $cat_questions_map[$cItem['name']][] = [
                'id' => $qItem['id'],
                'text' => $qItem['question_text'],
                'guidance' => $qItem['guidance'] ?? ''
            ];
            break;
        }
    }
}

$biz_cat_map = [];
foreach ($businesses as $bItem) {
    $biz_cat_map[$bItem['id']] = $bItem['category'];
}

$rr_date_filter = isset($_GET['rr_date']) ? trim($_GET['rr_date']) : '';
$rr_page = isset($_GET['rr_page']) ? max(1, intval($_GET['rr_page'])) : 1;
$rr_per_page = 20;
$rr_offset = ($rr_page - 1) * $rr_per_page;

$rr_where_sql = "";
$rr_params = [];

if (!empty($rr_date_filter)) {
    $rr_where_sql = " WHERE DATE(r.created_at) = ?";
    $rr_params = [$rr_date_filter];
}

$stmtTotalRR = $db->prepare("SELECT COUNT(*) FROM rereview_requests r" . $rr_where_sql);
$stmtTotalRR->execute($rr_params);
$total_rr_count = intval($stmtTotalRR->fetchColumn() ?: 0);
$total_rr_pages = max(1, ceil($total_rr_count / $rr_per_page));

$stmtPagRR = $db->prepare("SELECT r.*, b.name as business_name, b.slug as business_slug 
                           FROM rereview_requests r 
                           LEFT JOIN businesses b ON r.business_id = b.id 
                           " . $rr_where_sql . " 
                           ORDER BY r.created_at DESC 
                           LIMIT ? OFFSET ?");
$paramsRRLimit = array_merge($rr_params, [$rr_per_page, $rr_offset]);
$stmtPagRR->execute($paramsRRLimit);
$rereview_requests = $stmtPagRR->fetchAll();

$all_user_accounts = $db->query("SELECT id, ucp_username, role, active_character, available_characters, character_roles FROM users")->fetchAll();
$unique_inspectors = [];
$seen_insp_names = [];

foreach ($all_user_accounts as $u) {
    $cRoles = !empty($u['character_roles']) ? json_decode($u['character_roles'], true) : [];
    if (!is_array($cRoles)) $cRoles = [];

    $cList = [];
    if (!empty($u['available_characters'])) {
        $decoded = json_decode($u['available_characters'], true);
        if (is_array($decoded)) $cList = $decoded;
    }
    if (!empty($u['active_character']) && !in_array($u['active_character'], $cList)) {
        $cList[] = $u['active_character'];
    }
    foreach (array_keys($cRoles) as $cKey) {
        if (!in_array($cKey, $cList)) {
            $cList[] = $cKey;
        }
    }
    if (empty($cList)) {
        $cList = [$u['ucp_username']];
    }

    foreach ($cList as $cName) {
        $effectiveRole = !empty($cRoles[$cName]) ? $cRoles[$cName] : $u['role'];
        if (in_array($effectiveRole, ['staff', 'admin'])) {
            $nameKey = strtolower($cName);
            if (!in_array($nameKey, $seen_insp_names)) {
                $seen_insp_names[] = $nameKey;
                $unique_inspectors[] = [
                    'user_id' => $u['id'],
                    'name'    => $cName,
                    'role'    => strtoupper($effectiveRole)
                ];
            }
        }
    }
}

$pending_assessments = $db->query("SELECT r.*, b.name as business_name, u.ucp_username, u.active_character 
                                   FROM reviews r 
                                   LEFT JOIN businesses b ON r.business_id = b.id 
                                   LEFT JOIN users u ON r.author_id = u.id 
                                   WHERE r.review_type = 'official' AND r.status = 'pending_approval' 
                                   ORDER BY r.created_at DESC")->fetchAll();

$editorial_queue_businesses = [];
try {
    $editorial_queue_businesses = $db->query("
        SELECT 
            COALESCE(b.id, r.business_id) as business_id, 
            COALESCE(b.name, 'Unlinked Business #' || r.business_id) as business_name, 
            COALESCE(b.category, 'Directory') as business_category, 
            COALESCE(b.slug, '') as business_slug,
            COUNT(r.id) as num_submissions,
            AVG(r.score) as avg_score,
            AVG(r.score_first_impression) as avg_first_impression,
            AVG(r.score_interior) as avg_interior,
            AVG(r.score_service) as avg_service,
            AVG(r.score_staff) as avg_staff,
            AVG(r.score_price) as avg_price,
            AVG(r.score_professionalism) as avg_professionalism,
            MAX(r.created_at) as latest_submission_date
        FROM reviews r
        LEFT JOIN businesses b ON r.business_id = b.id
        WHERE r.review_type = 'official' AND r.status = 'pending_approval'
        GROUP BY r.business_id
        ORDER BY latest_submission_date DESC
    ")->fetchAll();
} catch (Exception $e) {}

$synthesize_biz_id = intval($_GET['synthesize_biz_id'] ?? 0);
$synthesize_business = null;
$reviewer_submissions_for_biz = [];

if ($synthesize_biz_id > 0) {
    $stmtBiz = $db->prepare("SELECT * FROM businesses WHERE id = ?");
    $stmtBiz->execute([$synthesize_biz_id]);
    $synthesize_business = $stmtBiz->fetch();

    if (!$synthesize_business) {
        $synthesize_business = [
            'id' => $synthesize_biz_id,
            'name' => 'Unlinked Business #' . $synthesize_biz_id,
            'category' => 'Directory',
            'slug' => 'unlinked-business-' . $synthesize_biz_id
        ];
    }

    $stmtSubs = $db->prepare("SELECT r.*, u.ucp_username, u.active_character, u.reviewer_alias, u.character_aliases 
                               FROM reviews r 
                               LEFT JOIN users u ON r.author_id = u.id 
                               WHERE r.business_id = ? AND r.review_type = 'official' AND r.status = 'pending_approval' 
                               ORDER BY r.created_at ASC");
    $stmtSubs->execute([$synthesize_biz_id]);
    $reviewer_submissions_for_biz = $stmtSubs->fetchAll();
}

$kpi_pending_editorial = count($editorial_queue_businesses);

$kpi_unassigned_rereviews = 0;
try {
    $kpi_unassigned_rereviews = intval($db->query("SELECT COUNT(*) FROM rereview_requests WHERE payment_status = 'paid' AND (assigned_inspector_id IS NULL OR assigned_inspector_id = 0)")->fetchColumn() ?: 0);
} catch (Exception $e) {}

$kpi_pending_claims = 0;
try {
    $kpi_pending_claims = intval($db->query("SELECT COUNT(*) FROM business_claims WHERE status = 'pending'")->fetchColumn() ?: 0);
} catch (Exception $e) {}

$kpi_reported_comments = 0;
try {
    $kpi_reported_comments = intval($db->query("SELECT COUNT(*) FROM comment_reports WHERE status = 'pending'")->fetchColumn() ?: 0);
} catch (Exception $e) {}

try {
    $db->exec("CREATE TABLE IF NOT EXISTS audit_logs (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER,
        user_name TEXT,
        action TEXT,
        details TEXT,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
} catch (Exception $ex) {}

$audit_logs = [];
$audit_logs_paged = [];
$audit_total_pages = 1;
$audit_page = 1;
$audit_per_page = 10;

if (Auth::isAdmin()) {
    try {
        $audit_logs = $db->query("SELECT * FROM audit_logs ORDER BY id DESC")->fetchAll();
        $total_audit_logs = count($audit_logs);
        $audit_total_pages = max(1, ceil($total_audit_logs / $audit_per_page));
        $audit_page = isset($_GET['audit_page']) ? max(1, min($audit_total_pages, intval($_GET['audit_page']))) : 1;
        $audit_offset = ($audit_page - 1) * $audit_per_page;
        $audit_logs_paged = array_slice($audit_logs, $audit_offset, $audit_per_page);
    } catch (Exception $e) {}
}

$all_comments = [];
$comment_reports_list = [];
if (Auth::isAdmin()) {
    try {
        $pubReviews = $db->query("SELECT r.id, r.business_id, r.author_id, COALESCE(r.character_name, u.ucp_username) as author_username, r.summary, r.content, r.score, r.status, r.created_at, b.name as business_name, b.slug as business_slug, 'public_review' as source_type FROM reviews r LEFT JOIN businesses b ON r.business_id = b.id LEFT JOIN users u ON r.author_id = u.id WHERE r.review_type = 'public' ORDER BY r.created_at DESC")->fetchAll();
        $standComments = $db->query("SELECT c.id, c.business_id, c.author_id, c.author_username, '' as summary, c.content, 0 as score, c.status, c.created_at, b.name as business_name, b.slug as business_slug, 'comment' as source_type FROM comments c LEFT JOIN businesses b ON c.business_id = b.id ORDER BY c.created_at DESC")->fetchAll();

        $all_comments = array_merge($pubReviews, $standComments);
        usort($all_comments, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });

        $cmt_date_filter = isset($_GET['cmt_date']) ? trim($_GET['cmt_date']) : '';
        $cmt_page = isset($_GET['cmt_page']) ? max(1, intval($_GET['cmt_page'])) : 1;
        $comments_per_page = 20;

        $available_comment_dates = [];
        foreach ($all_comments as $ac) {
            $dStr = date('Y-m-d', strtotime($ac['created_at']));
            if (!in_array($dStr, $available_comment_dates)) {
                $available_comment_dates[] = $dStr;
            }
        }

        $filtered_comments = $all_comments;
        if (!empty($cmt_date_filter)) {
            $filtered_comments = array_filter($all_comments, function($c) use ($cmt_date_filter) {
                return date('Y-m-d', strtotime($c['created_at'])) === $cmt_date_filter;
            });
            $filtered_comments = array_values($filtered_comments);
        }

        $total_comments_count = count($filtered_comments);
        $total_cmt_pages = max(1, ceil($total_comments_count / $comments_per_page));
        $cmt_page = min($cmt_page, $total_cmt_pages);

        $comments_paged = array_slice($filtered_comments, ($cmt_page - 1) * $comments_per_page, $comments_per_page);
    } catch (Exception $e) {}
    try {
        $comment_reports_list = $db->query("SELECT cr.*, c.content as comment_content, c.author_username as comment_author, b.name as business_name FROM comment_reports cr LEFT JOIN comments c ON cr.comment_id = c.id LEFT JOIN businesses b ON c.business_id = b.id ORDER BY cr.created_at DESC")->fetchAll();
    } catch (Exception $e) {}
}

$settings_map = [];
try {
    $rawSettings = $db->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
    foreach ($rawSettings as $sRow) {
        $settings_map[$sRow['setting_key']] = $sRow['setting_value'];
    }
} catch (Exception $e) {}

$rating_band_exceptional = floatval($settings_map['rating_band_exceptional'] ?? 9.0);
$rating_band_recommended = floatval($settings_map['rating_band_recommended'] ?? 8.0);
$rating_band_passable = floatval($settings_map['rating_band_passable'] ?? 6.0);
$reviewer_visits_notification = intval($settings_map['reviewer_visits_notification'] ?? 2);

$my_staff_drafts = [];
$my_submitted_assessments = [];
$my_assigned_rereviews = [];

if (Auth::isStaff()) {
    $activeCharName = Auth::getActiveCharacter() ?: $user['ucp_username'];

    $stmtMyDrafts = $db->prepare("SELECT r.*, b.name as business_name, b.slug as business_slug, b.category as business_category 
                                  FROM reviews r 
                                  LEFT JOIN businesses b ON r.business_id = b.id 
                                  WHERE r.review_type = 'official' 
                                    AND r.status = 'draft' 
                                    AND r.author_id = :uid 
                                    AND (LOWER(r.character_name) = LOWER(:char_name) OR r.character_name IS NULL)
                                  ORDER BY r.created_at DESC");
    $stmtMyDrafts->execute([
        'uid' => $user['id'],
        'char_name' => $activeCharName
    ]);
    $my_staff_drafts = $stmtMyDrafts->fetchAll();

    $stmtMySubmissions = $db->prepare("SELECT r.*, b.name as business_name, b.slug as business_slug, b.category as business_category 
                                       FROM reviews r 
                                       LEFT JOIN businesses b ON r.business_id = b.id 
                                       WHERE r.review_type = 'official' AND r.status IN ('pending_approval', 'published') AND r.author_id = ? 
                                       ORDER BY r.created_at DESC");
    $stmtMySubmissions->execute([$user['id']]);
    $my_submitted_assessments = $stmtMySubmissions->fetchAll();

    $stmtMyAssigned = $db->prepare("SELECT rr.*, b.name as business_name, b.slug as business_slug, b.category as business_category,
                                           (SELECT status FROM reviews WHERE business_id = rr.business_id AND review_type = 'official' ORDER BY id DESC LIMIT 1) as review_status
                                    FROM rereview_requests rr 
                                    LEFT JOIN businesses b ON rr.business_id = b.id 
                                    WHERE (rr.assigned_inspector_id = ? OR (rr.assigned_inspector_id IS NULL AND rr.payment_status = 'paid'))
                                      AND rr.payment_status != 'completed'
                                      AND (
                                        (SELECT status FROM reviews WHERE business_id = rr.business_id AND review_type = 'official' ORDER BY id DESC LIMIT 1) IS NULL 
                                        OR (SELECT status FROM reviews WHERE business_id = rr.business_id AND review_type = 'official' ORDER BY id DESC LIMIT 1) != 'published'
                                      )
                                    ORDER BY rr.created_at DESC");
    $stmtMyAssigned->execute([$user['id']]);
    $my_assigned_rereviews = $stmtMyAssigned->fetchAll();
}

require_once __DIR__ . '/header.php';
?>

<style>
.admin-table td, 
.admin-table th, 
.admin-table tr td {
    color: #cbd5e1 !important;
}
</style>

<section class="section-creamy" style="min-height: 80vh; padding-top: 40px;">
    <div class="container admin-container">
        
        <h1 class="font-serif" style="color: var(--color-cream-text-main); font-size: 36px; margin-bottom: 8px;">Staff & Admin Dashboard</h1>
        <p style="color: var(--color-cream-text-muted); font-size: 14px; margin-bottom: 30px;">
            Manage businesses, write official anonymous reviews, configure UCP owner accounts, and delegate roles.
        </p>

        <!-- Messages Feedback -->
        <?php if (!empty($success)): ?>
            <div style="background-color: var(--color-success-bg); border: 1px solid var(--color-success-border); color: var(--color-success-text); padding: 15px; border-radius: 4px; margin-bottom: 30px; font-size: 14px;">
                <i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        <?php if (!empty($error)): ?>
            <div style="background-color: var(--color-danger-bg); border: 1px solid var(--color-danger-border); color: var(--color-danger-text); padding: 15px; border-radius: 4px; margin-bottom: 30px; font-size: 14px;">
                <i class="fa-solid fa-circle-xmark"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if (Auth::isAdmin()): ?>
            <!-- ADMIN HEADLINE KPI CARDS BAR (Point 13.3) -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 35px;">
                <!-- KPI 1: Pending Editorial Work -->
                <a href="admin.php?tab=reviewer-assessments" style="text-decoration: none;">
                    <div style="background-color: rgba(11, 19, 32, 0.8); border: 1px solid <?php echo ($kpi_pending_editorial > 0) ? 'rgba(234, 179, 8, 0.7)' : 'var(--color-dark-border)'; ?>; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px; transition: all 0.2s;" onmouseover="this.style.borderColor='var(--color-gold)';" onmouseout="this.style.borderColor='<?php echo ($kpi_pending_editorial > 0) ? 'rgba(234, 179, 8, 0.7)' : 'var(--color-dark-border)'; ?>';">
                        <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(234, 179, 8, 0.15); display: flex; align-items: center; justify-content: center; color: #facc15; font-size: 20px;">
                            <i class="fa-solid fa-file-signature"></i>
                        </div>
                        <div>
                            <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo $kpi_pending_editorial; ?></div>
                            <div style="font-size: 12px; color: var(--color-dark-text-muted);">Pending Editorial Work</div>
                        </div>
                    </div>
                </a>

                <!-- KPI 2: Paid Re-Reviews Awaiting Assignment -->
                <a href="admin.php?tab=rereview-requests" style="text-decoration: none;">
                    <div style="background-color: rgba(11, 19, 32, 0.8); border: 1px solid <?php echo ($kpi_unassigned_rereviews > 0) ? 'rgba(96, 165, 250, 0.7)' : 'var(--color-dark-border)'; ?>; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px; transition: all 0.2s;" onmouseover="this.style.borderColor='#60a5fa';" onmouseout="this.style.borderColor='<?php echo ($kpi_unassigned_rereviews > 0) ? 'rgba(96, 165, 250, 0.7)' : 'var(--color-dark-border)'; ?>';">
                        <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(96, 165, 250, 0.15); display: flex; align-items: center; justify-content: center; color: #60a5fa; font-size: 20px;">
                            <i class="fa-solid fa-receipt"></i>
                        </div>
                        <div>
                            <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo $kpi_unassigned_rereviews; ?></div>
                            <div style="font-size: 12px; color: var(--color-dark-text-muted);">Paid Re-Reviews Unassigned</div>
                        </div>
                    </div>
                </a>

                <!-- KPI 4: Reported Comments -->
                <a href="admin.php?tab=manage-comments" style="text-decoration: none;">
                    <div style="background-color: rgba(11, 19, 32, 0.8); border: 1px solid <?php echo ($kpi_reported_comments > 0) ? 'rgba(239, 68, 68, 0.7)' : 'var(--color-dark-border)'; ?>; padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px; transition: all 0.2s;" onmouseover="this.style.borderColor='#ef4444';" onmouseout="this.style.borderColor='<?php echo ($kpi_reported_comments > 0) ? 'rgba(239, 68, 68, 0.7)' : 'var(--color-dark-border)'; ?>';">
                        <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(239, 68, 68, 0.15); display: flex; align-items: center; justify-content: center; color: #ef4444; font-size: 20px;">
                            <i class="fa-solid fa-flag"></i>
                        </div>
                        <div>
                            <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo $kpi_reported_comments; ?></div>
                            <div style="font-size: 12px; color: var(--color-dark-text-muted);">Reported Comments</div>
                        </div>
                    </div>
                </a>
            </div>
        <?php endif; ?>

        <div class="admin-grid">
            
            <!-- SIDEBAR NAVIGATION -->
            <div class="admin-sidebar">
                <div class="admin-menu-title"><?php echo Auth::isAdmin() ? 'Administrator Panel' : 'Reviewer Staff Panel'; ?></div>
                <ul class="admin-menu">
                    <?php if (!Auth::isAdmin()): ?>
                        <li class="admin-menu-item <?php echo ($tab === 'staff-workspace' || $tab === 'my-drafts') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=staff-workspace">
                                <i class="fa-solid fa-user-pen"></i> Staff Workspace 
                                <?php if (count($my_staff_drafts) > 0): ?>
                                    <span style="background: var(--color-gold); color: #000; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 10px; margin-left: auto;"><?php echo count($my_staff_drafts); ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                    <?php endif; ?>
                    <li class="admin-menu-item <?php echo ($tab === 'add-review') ? 'active' : ''; ?>">
                        <a href="admin.php?tab=add-review"><i class="fa-solid fa-pen-to-square"></i> Write New Review</a>
                    </li>
                    <?php if (Auth::isAdmin()): ?>
                        <li class="admin-menu-item <?php echo ($tab === 'reviewer-assessments') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=reviewer-assessments">
                                <i class="fa-solid fa-clipboard-check"></i> Editorial Queue
                                <?php if ($kpi_pending_editorial > 0): ?>
                                    <span style="background: #ef4444; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 10px; margin-left: auto;"><?php echo $kpi_pending_editorial; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'manage-businesses') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=manage-businesses"><i class="fa-solid fa-building"></i> Manage Businesses</a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'rereview-requests') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=rereview-requests"><i class="fa-solid fa-receipt"></i> Re-Review Payments</a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'manage-categories') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=manage-categories"><i class="fa-solid fa-list-check"></i> Categories & Questions</a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'manage-users') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=manage-users"><i class="fa-solid fa-users-gear"></i> Manage Users & Roles</a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'manage-comments') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=manage-comments">
                                <i class="fa-solid fa-comments"></i> Comment Moderation
                                <?php if ($kpi_reported_comments > 0): ?>
                                    <span style="background: #ef4444; color: #fff; font-size: 10px; font-weight: 800; padding: 2px 6px; border-radius: 10px; margin-left: auto;"><?php echo $kpi_reported_comments; ?></span>
                                <?php endif; ?>
                            </a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'site-settings') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=site-settings"><i class="fa-solid fa-sliders"></i> Site Settings</a>
                        </li>
                        <li class="admin-menu-item <?php echo ($tab === 'audit-log') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=audit-log"><i class="fa-solid fa-clock-rotate-left"></i> Audit Activity Logs</a>
                        </li>
                    <?php else: ?>
                        <li class="admin-menu-item <?php echo ($tab === 'manage-businesses') ? 'active' : ''; ?>">
                            <a href="admin.php?tab=manage-businesses"><i class="fa-solid fa-building"></i> Business Registry</a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <!-- DASHBOARD CONTENT AREA -->
            <div class="admin-content-box" style="background-color: var(--color-dark-surface-card); border-color: var(--color-dark-border);">
                
                <!-- TAB 0: STAFF REVIEWER WORKSPACE (Point 13.2) -->
                <?php if ($tab === 'staff-workspace' || $tab === 'my-drafts'): ?>
                    <h2 class="admin-section-title font-serif" style="color: white; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-solid fa-user-pen" style="color: var(--color-gold);"></i> Staff Reviewer Workspace</span>
                        <a href="admin.php?tab=add-review" class="btn-gold" style="font-size: 13px; padding: 8px 16px;"><i class="fa-solid fa-plus"></i> New Inspection</a>
                    </h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 25px;">
                        Welcome to your private reviewer workspace. Manage your saved drafts, track your assigned inspections, and review your submitted assessments.
                    </p>

                    <!-- Staff Stats Cards -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 35px;">
                        <div style="background-color: rgba(11, 19, 32, 0.7); border: 1px solid var(--color-gold); padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                            <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(197, 168, 128, 0.15); display: flex; align-items: center; justify-content: center; color: var(--color-gold); font-size: 20px;">
                                <i class="fa-solid fa-file-pen"></i>
                            </div>
                            <div>
                                <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo count($my_staff_drafts); ?></div>
                                <div style="font-size: 12px; color: var(--color-dark-text-muted);">Saved Private Drafts</div>
                            </div>
                        </div>

                        <div style="background-color: rgba(11, 19, 32, 0.7); border: 1px solid rgba(96, 165, 250, 0.3); padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                            <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(96, 165, 250, 0.15); display: flex; align-items: center; justify-content: center; color: #60a5fa; font-size: 20px;">
                                <i class="fa-solid fa-tasks"></i>
                            </div>
                            <div>
                                <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo count($my_assigned_rereviews); ?></div>
                                <div style="font-size: 12px; color: var(--color-dark-text-muted);">Assigned Inspections</div>
                            </div>
                        </div>

                        <div style="background-color: rgba(11, 19, 32, 0.7); border: 1px solid rgba(52, 211, 153, 0.3); padding: 20px; border-radius: 12px; display: flex; align-items: center; gap: 15px;">
                            <div style="width: 48px; height: 48px; border-radius: 10px; background: rgba(52, 211, 153, 0.15); display: flex; align-items: center; justify-content: center; color: #34d399; font-size: 20px;">
                                <i class="fa-solid fa-paper-plane"></i>
                            </div>
                            <div>
                                <div style="font-size: 22px; font-weight: 800; color: #ffffff;"><?php echo count($my_submitted_assessments); ?></div>
                                <div style="font-size: 12px; color: var(--color-dark-text-muted);">Submitted Assessments</div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 1: MY SAVED DRAFTS -->
                    <div style="margin-bottom: 40px;">
                        <h3 style="color: var(--color-gold); font-size: 16px; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-box-archive"></i> My Saved Private Drafts
                            <span style="font-size: 11px; color: var(--color-dark-text-muted); font-weight: 400;">(Private to character <strong><?php echo htmlspecialchars($activeCharName); ?></strong>)</span>
                        </h3>

                        <?php if (empty($my_staff_drafts)): ?>
                            <div style="background: rgba(11, 19, 32, 0.5); border: 1px dashed var(--color-dark-border); padding: 30px; text-align: center; border-radius: 10px; color: var(--color-dark-text-muted);">
                                <i class="fa-solid fa-file-circle-plus" style="font-size: 28px; margin-bottom: 10px; display: block; color: var(--color-gold);"></i>
                                No saved drafts. Click <strong>"Write New Review"</strong> to start an inspection and save your progress!
                            </div>
                        <?php else: ?>
                            <div style="display: grid; gap: 15px;">
                                <?php foreach ($my_staff_drafts as $draft): ?>
                                    <div style="background-color: rgba(11, 19, 32, 0.8); border: 1px solid var(--color-dark-border); padding: 20px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
                                                <h4 style="color: #ffffff; font-size: 16px; margin: 0; font-weight: 700;"><?php echo htmlspecialchars($draft['business_name'] ?? 'Directory Business'); ?></h4>
                                                <span style="background: rgba(197, 168, 128, 0.15); color: var(--color-gold); font-size: 10px; padding: 2px 8px; border-radius: 4px; font-weight: 700;">
                                                    <?php echo htmlspecialchars($draft['business_category'] ?? 'Directory Business'); ?>
                                                </span>
                                                <span style="background: rgba(234, 179, 8, 0.15); color: #facc15; font-size: 10px; padding: 2px 8px; border-radius: 4px; font-weight: 800; text-transform: uppercase;">
                                                    Draft
                                                </span>
                                            </div>
                                            <div style="font-size: 12px; color: var(--color-dark-text-muted);">
                                                <?php if (Auth::isAdmin() && !empty($draft['ucp_username'])): ?>
                                                    <span style="margin-right: 12px; color: #60a5fa;"><i class="fa-solid fa-user-nib"></i> Author: <strong><?php echo htmlspecialchars(!empty($draft['active_character']) ? $draft['active_character'] : $draft['ucp_username']); ?></strong></span>
                                                <?php endif; ?>
                                                <span><i class="fa-regular fa-clock"></i> Last updated: <?php echo date('F j, Y, g:i a', strtotime($draft['updated_at'] ?? $draft['created_at'])); ?></span>
                                                <span style="margin-left: 12px;"><i class="fa-solid fa-star text-gold"></i> Score Preview: <strong><?php echo number_format($draft['score'], 1); ?>/10</strong></span>
                                            </div>
                                        </div>

                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <a href="admin.php?tab=add-review&edit_business_id=<?php echo $draft['business_id']; ?>" class="btn-outline" style="font-size: 12px; padding: 8px 14px; border-color: var(--color-gold); color: var(--color-gold);">
                                                <i class="fa-solid fa-pen"></i> Resume & Edit
                                            </a>

                                            <form method="POST" action="admin.php?tab=staff-workspace" style="display: inline;">
                                                <input type="hidden" name="action" value="submit_draft">
                                                <input type="hidden" name="review_id" value="<?php echo $draft['id']; ?>">
                                                <button type="submit" class="btn-gold" style="font-size: 12px; padding: 8px 14px;">
                                                    <i class="fa-solid fa-paper-plane"></i> Submit for Editorial
                                                </button>
                                            </form>

                                            <form method="POST" action="admin.php?tab=staff-workspace" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this private draft?');">
                                                <input type="hidden" name="action" value="delete_draft">
                                                <input type="hidden" name="review_id" value="<?php echo $draft['id']; ?>">
                                                <button type="submit" style="background: none; border: none; color: #fca5a5; font-size: 14px; cursor: pointer; padding: 8px;" title="Delete Draft">
                                                    <i class="fa-solid fa-trash-can"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SECTION 2: ASSIGNED RE-REVIEWS -->
                    <div style="margin-bottom: 40px;">
                        <h3 style="color: #60a5fa; font-size: 16px; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-clipboard-list"></i> Assigned Re-Reviews & Inspections
                        </h3>

                        <?php if (empty($my_assigned_rereviews)): ?>
                            <div style="background: rgba(11, 19, 32, 0.5); border: 1px dashed var(--color-dark-border); padding: 25px; text-align: center; border-radius: 10px; color: var(--color-dark-text-muted); font-size: 13px;">
                                No pending re-reviews currently assigned to you.
                            </div>
                        <?php else: ?>
                            <div style="display: grid; gap: 12px;">
                                <?php foreach ($my_assigned_rereviews as $rr): ?>
                                    <div style="background-color: rgba(11, 19, 32, 0.6); border: 1px solid var(--color-dark-border); padding: 16px 20px; border-radius: 10px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                                        <div>
                                            <div style="font-weight: 700; color: #ffffff; font-size: 15px; margin-bottom: 4px;"><?php echo htmlspecialchars($rr['business_name'] ?? 'Directory Business'); ?></div>
                                            <div style="font-size: 12px; color: var(--color-dark-text-muted);">
                                                <span>Requested by: <strong><?php echo htmlspecialchars($rr['owner_username'] ?? 'Anonymous'); ?></strong></span>
                                                <span style="margin-left: 12px;">Requested on: <?php echo date('M j, Y', strtotime($rr['created_at'])); ?></span>
                                            </div>
                                        </div>

                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <?php 
                                                $review_status = $rr['review_status'] ?? null;
                                                $badge_text = 'Paid / Ready';
                                                $badge_bg = 'rgba(59, 130, 246, 0.15)';
                                                $badge_color = '#60a5fa';
                                                $badge_icon = 'fa-check';

                                                if ($review_status === 'pending_approval') {
                                                    $badge_text = 'Sent to Admins';
                                                    $badge_bg = 'rgba(234, 179, 8, 0.15)';
                                                    $badge_color = '#facc15';
                                                    $badge_icon = 'fa-paper-plane';
                                                } elseif ($review_status === 'draft') {
                                                    $badge_text = 'Draft in Progress';
                                                    $badge_bg = 'rgba(197, 168, 128, 0.15)';
                                                    $badge_color = 'var(--color-gold)';
                                                    $badge_icon = 'fa-pen-to-square';
                                                }
                                            ?>
                                            <span style="background: <?php echo $badge_bg; ?>; color: <?php echo $badge_color; ?>; font-size: 11px; padding: 4px 10px; border-radius: 6px; font-weight: 700; display: inline-flex; align-items: center; gap: 5px;">
                                                <i class="fa-solid <?php echo $badge_icon; ?>"></i> <?php echo htmlspecialchars($badge_text); ?>
                                            </span>
                                            <a href="admin.php?tab=add-review&edit_business_id=<?php echo $rr['business_id']; ?>" class="btn-gold" style="font-size: 12px; padding: 6px 14px;">
                                                <i class="fa-solid fa-clipboard-check"></i> Write Assessment
                                            </a>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- SECTION 3: MY SUBMITTED ASSESSMENTS HISTORY -->
                    <div>
                        <h3 style="color: #34d399; font-size: 16px; font-weight: 700; margin-bottom: 15px; display: flex; align-items: center; gap: 8px;">
                            <i class="fa-solid fa-clock-rotate-left"></i> My Submitted Assessments & History
                        </h3>

                        <?php if (empty($my_submitted_assessments)): ?>
                            <div style="background: rgba(11, 19, 32, 0.5); border: 1px dashed var(--color-dark-border); padding: 25px; text-align: center; border-radius: 10px; color: var(--color-dark-text-muted); font-size: 13px;">
                                You have not submitted any completed assessments yet.
                            </div>
                        <?php else: ?>
                            <div style="overflow-x: auto;">
                                <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; color: #e5e7eb;">
                                    <thead>
                                        <tr style="border-bottom: 1px solid var(--color-dark-border); color: var(--color-gold);">
                                            <th style="padding: 12px;">Business</th>
                                            <th style="padding: 12px;">Category</th>
                                            <th style="padding: 12px;">Score</th>
                                            <th style="padding: 12px;">Submitted Date</th>
                                            <th style="padding: 12px;">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($my_submitted_assessments as $sub): ?>
                                            <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                                <td style="padding: 12px; font-weight: 700; color: #ffffff;">
                                                    <?php echo htmlspecialchars($sub['business_name'] ?? 'Directory Business'); ?>
                                                </td>
                                                <td style="padding: 12px; color: var(--color-dark-text-muted);">
                                                    <?php echo htmlspecialchars($sub['business_category'] ?? 'General'); ?>
                                                </td>
                                                <td style="padding: 12px; font-weight: 800; color: var(--color-gold);">
                                                    <?php echo number_format($sub['score'], 1); ?>/10
                                                </td>
                                                <td style="padding: 12px; color: var(--color-dark-text-muted);">
                                                    <?php echo date('M j, Y, g:i a', strtotime($sub['created_at'])); ?>
                                                </td>
                                                <td style="padding: 12px;">
                                                    <?php if ($sub['status'] === 'published'): ?>
                                                        <span style="background: rgba(52, 211, 153, 0.15); color: #34d399; font-size: 11px; padding: 4px 10px; border-radius: 6px; font-weight: 800;">
                                                            🟢 Published
                                                        </span>
                                                    <?php else: ?>
                                                        <span style="background: rgba(96, 165, 250, 0.15); color: #60a5fa; font-size: 11px; padding: 4px 10px; border-radius: 6px; font-weight: 800;">
                                                            🔵 Pending Editorial
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <!-- TAB 1: ADD NEW / EDIT REVIEW -->
                <?php if ($tab === 'add-review'): ?>
                    
                    <!-- Business Selection Mode Toggle -->
                    <div style="background-color: rgba(6, 11, 19, 0.4); border: 1px solid var(--color-dark-border); padding: 20px; border-radius: 12px; margin-bottom: 25px;">
                        <label style="margin-bottom: 12px; display: block; color: var(--color-gold); font-weight: 700; font-size: 13px;">CHOOSE ACTION</label>
                        <div style="display: flex; gap: 30px;">
                            <label style="font-size: 14px; color: white; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="radio" name="business_mode_toggle" value="existing" <?php echo ($form_biz_mode === 'existing') ? 'checked' : ''; ?> onclick="toggleBusinessMode('existing')">
                                <strong>Review Registered Business</strong>
                            </label>
                            <label style="font-size: 14px; color: white; display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                <input type="radio" name="business_mode_toggle" value="new" <?php echo ($form_biz_mode === 'new') ? 'checked' : ''; ?> onclick="toggleBusinessMode('new')">
                                <strong>Register New Business</strong>
                            </label>
                        </div>
                    </div>

                    <!-- 1. STANDALONE REGISTER NEW BUSINESS FORM -->
                    <div id="wrapper-new-business" style="display: <?php echo ($form_biz_mode === 'new') ? 'block' : 'none'; ?>; background-color: rgba(255,255,255,0.02); border: 1.5px dashed rgba(197, 168, 128, 0.3); border-radius: 14px; padding: 30px; margin-bottom: 40px;">
                        <h3 class="font-serif" style="color: #c5a880; margin-bottom: 8px; font-size: 20px;">
                            <i class="fa-solid fa-building-circle-check"></i> Register New Business Entry
                        </h3>
                        <p style="color: #9ca3af; font-size: 13px; margin-bottom: 25px;">
                            Register a new business into the Spotlight directory under an official category. Once registered, all reviewers can immediately select it to submit independent assessments.
                        </p>

                        <form method="POST" action="admin.php?tab=add-review">
                            <input type="hidden" name="action" value="register_new_business">
                            
                            <div class="form-input-group" style="margin-bottom: 20px;">
                                <label for="business_name_new" style="color: #ffffff; font-weight: 600;">Business Name</label>
                                <input type="text" name="business_name_new" id="business_name_new" class="form-input-field" placeholder="e.g. The Ciao Cafe" required>
                            </div>
                            <div class="form-input-group" style="margin-bottom: 20px;">
                                <label for="category_new" style="color: #ffffff; font-weight: 600;">Category (Admin Configured)</label>
                                <select name="category" id="category_new" class="form-input-field" required style="background: rgba(0,0,0,0.4); color: #ffffff;">
                                    <option value="">Select Category...</option>
                                    <?php foreach ($categories_list as $catOption): ?>
                                        <option value="<?php echo htmlspecialchars($catOption['name']); ?>"><?php echo htmlspecialchars($catOption['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-input-group" style="margin-bottom: 25px;">
                                <label for="logo_url_new" style="color: #ffffff; font-weight: 600;">Logo / Emblem Image Path (Optional)</label>
                                <input type="text" name="logo_url" id="logo_url_new" class="form-input-field" placeholder="e.g. assets/euf_logo.png">
                                <small style="color: var(--color-dark-text-muted); display: block; margin-top: 4px;">Defaults to standard gold circular wreath badge if empty.</small>
                            </div>

                            <button type="submit" class="btn-gold" style="padding: 12px 28px; font-size: 14px; font-weight: 700; width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px;">
                                <i class="fa-solid fa-plus-circle"></i> Register Business to Directory
                            </button>
                        </form>
                    </div>

                    <!-- 2. REVIEW REGISTERED BUSINESS FORM -->
                    <div id="wrapper-existing-business" style="display: <?php echo ($form_biz_mode === 'existing') ? 'block' : 'none'; ?>;">
                        <form method="POST" action="admin.php?tab=add-review">
                            <input type="hidden" name="action" value="save_review">
                            <input type="hidden" name="business_mode" value="existing">
                            <input type="hidden" name="editing_review_id" value="<?php echo (!empty($edit_review) && is_array($edit_review)) ? ($edit_review['id'] ?? 0) : 0; ?>">

                            <!-- SEARCHABLE BUSINESS SELECTION BOX (Autocomplete + Recently Created Pills) -->
                            <div class="form-input-group" style="margin-bottom: 25px; position: relative;">
                                <label style="color: var(--color-gold); font-weight: 700; font-size: 14px; margin-bottom: 8px; display: block;">
                                    <i class="fa-solid fa-magnifying-glass"></i> Select Business to Review
                                </label>
                                
                                <input type="hidden" name="business_id_existing" id="business_id_existing" value="<?php echo htmlspecialchars($form_biz_id); ?>" required>
                                
                                <input type="text" id="bizSearchInput" class="form-input-field" placeholder="Type business name to search..." autocomplete="off" value="<?php echo !empty($form_biz_id) ? htmlspecialchars($businesses[array_search($form_biz_id, array_column($businesses, 'id'))]['name'] ?? '') : ''; ?>" style="padding: 14px 18px; font-size: 14px; background: rgba(0,0,0,0.5); border: 1.5px solid var(--color-gold);" oninput="filterBizSearch(this.value)" onfocus="showBizSearchDropdown()">
                                
                                <!-- Recently Created Quick Select Pills -->
                                <?php 
                                    $recent_businesses = array_slice($businesses, 0, 5);
                                ?>
                                <?php if (!empty($recent_businesses)): ?>
                                    <div style="margin-top: 10px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                                        <span style="font-size: 11px; color: #9ca3af; font-weight: 600;">Recently Added:</span>
                                        <?php foreach ($recent_businesses as $rb): ?>
                                            <button type="button" onclick="selectBizFromSearch(<?php echo $rb['id']; ?>, '<?php echo htmlspecialchars(addslashes($rb['name'])); ?>', '<?php echo htmlspecialchars(addslashes($rb['category'])); ?>')" style="background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 600; cursor: pointer; transition: all 0.2s;">
                                                + <?php echo htmlspecialchars($rb['name']); ?>
                                            </button>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Autocomplete Results Dropdown -->
                                <div id="bizSearchResults" style="display: none; position: absolute; top: 76px; left: 0; right: 0; background: #0b1320; border: 1.5px solid var(--color-gold); border-radius: 10px; max-height: 240px; overflow-y: auto; z-index: 9999; box-shadow: 0 10px 30px rgba(0,0,0,0.8);">
                                    <?php foreach ($businesses as $b): ?>
                                        <div class="biz-search-item" data-id="<?php echo $b['id']; ?>" data-name="<?php echo htmlspecialchars($b['name']); ?>" data-category="<?php echo htmlspecialchars($b['category']); ?>" onclick="selectBizFromSearch(<?php echo $b['id']; ?>, '<?php echo htmlspecialchars(addslashes($b['name'])); ?>', '<?php echo htmlspecialchars(addslashes($b['category'])); ?>')" style="padding: 12px 18px; border-bottom: 1px solid rgba(255,255,255,0.05); cursor: pointer; display: flex; justify-content: space-between; align-items: center; color: #ffffff;" onmouseover="this.style.background='rgba(197, 168, 128, 0.15)'" onmouseout="this.style.background='transparent'">
                                            <strong style="color: #ffffff; font-size: 13.5px;"><?php echo htmlspecialchars($b['name']); ?></strong>
                                            <span style="font-size: 11px; color: #9ca3af; background: rgba(255,255,255,0.08); padding: 2px 8px; border-radius: 4px;"><?php echo htmlspecialchars($b['category']); ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <script>
                            function showBizSearchDropdown() {
                                document.getElementById('bizSearchResults').style.display = 'block';
                            }

                            function filterBizSearch(q) {
                                const term = q.toLowerCase().trim();
                                const items = document.querySelectorAll('.biz-search-item');
                                let visibleCount = 0;
                                
                                items.forEach(item => {
                                    const name = item.getAttribute('data-name').toLowerCase();
                                    const cat = item.getAttribute('data-category').toLowerCase();
                                    if (name.includes(term) || cat.includes(term)) {
                                        item.style.display = 'flex';
                                        visibleCount++;
                                    } else {
                                        item.style.display = 'none';
                                    }
                                });
                                
                                document.getElementById('bizSearchResults').style.display = visibleCount > 0 ? 'block' : 'none';
                            }

                            function selectBizFromSearch(id, name, category) {
                                document.getElementById('business_id_existing').value = id;
                                document.getElementById('bizSearchInput').value = name + ' (' + category + ')';
                                document.getElementById('bizSearchResults').style.display = 'none';
                                
                                var categoryBox = document.getElementById('saved-category-info-box');
                                var categoryName = document.getElementById('saved-category-name');
                                if (categoryBox && categoryName) {
                                    categoryName.textContent = category;
                                    categoryBox.style.display = 'flex';
                                }
                            }

                            document.addEventListener('click', function(e) {
                                const input = document.getElementById('bizSearchInput');
                                const box = document.getElementById('bizSearchResults');
                                if (input && box && !input.contains(e.target) && !box.contains(e.target)) {
                                    box.style.display = 'none';
                                }
                            });
                            </script>

                            <!-- PERMANENT SAVED CATEGORY DISPLAY -->
                            <div id="saved-category-info-box" style="display: none; background-color: rgba(197, 168, 128, 0.1); border: 1px solid rgba(197, 168, 128, 0.3); padding: 14px 20px; border-radius: 8px; margin-bottom: 25px; align-items: center; justify-content: space-between;">
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fa-solid fa-lock" style="color: #c5a880; font-size: 16px;"></i>
                                    <div>
                                        <span style="font-size: 11px; text-transform: uppercase; color: #9ca3af; letter-spacing: 0.5px; display: block;">PERMANENT SAVED CATEGORY</span>
                                        <strong id="saved-category-name" style="color: #ffffff; font-size: 15px;"></strong>
                                    </div>
                                </div>
                                <span style="font-size: 11px; color: #c5a880; background: rgba(0,0,0,0.4); padding: 4px 10px; border-radius: 20px; font-weight: 600;">Category Locked</span>
                            </div>

                        <hr style="border: 0; border-top: 1px solid var(--color-dark-border); margin: 30px 0;">
                        
                        <!-- SCORECARD METADATA FORM ROW -->
                        <h3 class="font-serif" style="color: var(--color-gold); margin-bottom: 20px;">Review Scorecard Metadata</h3>
                        
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px; margin-bottom: 20px;">
                            <div class="form-input-group">
                                <label for="review_type_label">Review Type (E.g. Anonymous Spotlight Visit)</label>
                                <input type="text" name="review_type_label" id="review_type_label" class="form-input-field" placeholder="e.g. Anonymous Spotlight Visit" value="<?php echo htmlspecialchars($form_review_type_label); ?>">
                            </div>
                            <div class="form-input-group">
                                <label for="review_date">Review Date</label>
                                <input type="date" name="review_date" id="review_date" class="form-input-field" value="<?php echo htmlspecialchars(!empty($form_review_date) ? $form_review_date : date('Y-m-d')); ?>" required style="background: rgba(0,0,0,0.4); color: #ffffff;">
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                            <div class="form-input-group">
                                <label for="rereview_status">Re-Review Status</label>
                                <input type="text" name="rereview_status" id="rereview_status" class="form-input-field" placeholder="e.g. Current" value="<?php echo htmlspecialchars($form_rereview_status); ?>">
                            </div>
                            <div class="form-input-group">
                                <label for="review_validity">Review Validity</label>
                                <input type="text" name="review_validity" id="review_validity" class="form-input-field" placeholder="e.g. Current for 6 months" value="<?php echo htmlspecialchars($form_review_validity); ?>">
                            </div>
                        </div>

                        <hr style="border: 0; border-top: 1px solid var(--color-dark-border); margin: 30px 0;">
                        <h3 class="font-serif" style="color: var(--color-gold); margin-bottom: 20px;">Scorecard Ratings & Subscores</h3>

                        <div id="scorecard-questions-wrapper" style="background-color: rgba(6, 11, 19, 0.4); border: 1px solid var(--color-dark-border); padding: 25px; border-radius: 12px; margin-bottom: 25px;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 12px;">
                                <label style="color: var(--color-gold); font-weight: 700; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px; margin: 0;">
                                    <i class="fa-solid fa-list-check"></i> ENTER SCORING PER CATEGORY QUESTION (1.0 - 10.0)
                                </label>
                                <span id="scorecard-category-badge" style="font-size: 11px; background: rgba(197, 168, 128, 0.15); color: var(--color-gold); border: 1px solid rgba(197, 168, 128, 0.3); padding: 4px 12px; border-radius: 20px; font-weight: 600;">
                                    Category Questions
                                </span>
                            </div>

                            <!-- Dynamic Questions Grid -->
                            <div id="questions-grid-container" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                                <!-- Filled dynamically by updateScorecardQuestions JavaScript -->
                            </div>

                            <small style="color: var(--color-gold); display: block; margin-top: 18px;"><i class="fa-solid fa-circle-info"></i> The overall score (out of 10.0) will be automatically calculated from your scorecard ratings.</small>
                        </div>

                        <!-- PHOTO GALLERY INPUTS (Max 6 Images) -->
                        <div style="background-color: rgba(6, 11, 19, 0.4); border: 1px solid var(--color-dark-border); padding: 25px; border-radius: 12px; margin-bottom: 25px;">
                            <label style="display: block; margin-bottom: 6px; color: var(--color-gold); font-weight: 600; font-size: 13px;">
                                <i class="fa-solid fa-images"></i> REVIEW PHOTO GALLERY (OPTIONAL - MAX 6 IMAGES)
                            </label>
                            <small style="color: #9ca3af; font-size: 11px; display: block; margin-bottom: 15px;">
                                <i class="fa-solid fa-link"></i> Supports direct web URLs (e.g. ImgBB <code>https://i.ibb.co/...</code>, Imgur, PostImage) or local asset paths.
                            </small>
                            <?php
                                $form_gallery = [];
                                if (!empty($form_gallery_images)) {
                                    $decoded_g = json_decode($form_gallery_images, true);
                                    if (is_array($decoded_g)) $form_gallery = array_values($decoded_g);
                                }
                            ?>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                                <?php for ($g = 1; $g <= 6; $g++): ?>
                                    <div class="form-input-group" style="margin-bottom: 0;">
                                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px;">
                                            <label style="font-size: 11px; color: #9ca3af; margin: 0;">Photo <?php echo $g; ?> URL / Link</label>
                                            <button type="button" onclick="document.getElementById('gallery_img_<?php echo $g; ?>').value='';" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 11px;" title="Delete / Clear Image">
                                                <i class="fa-solid fa-trash-can"></i> Clear
                                            </button>
                                        </div>
                                        <input type="text" id="gallery_img_<?php echo $g; ?>" name="gallery_img_<?php echo $g; ?>" class="form-input-field" placeholder="https://i.ibb.co/xyz/photo.jpg or assets/photo<?php echo $g; ?>.jpg" value="<?php echo htmlspecialchars($form_gallery[$g - 1] ?? ''); ?>">
                                    </div>
                                <?php endfor; ?>
                            </div>
                        </div>

                        <div style="display: flex; gap: 15px; margin-top: 30px; flex-wrap: wrap;">
                            <button type="submit" name="save_as_draft" value="1" style="flex: 1; min-width: 240px; justify-content: center; height: 52px; font-size: 14px; font-weight: 700; background-color: rgba(245, 158, 11, 0.15); border: 2px solid #f59e0b; color: #fbbf24 !important; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s;">
                                <i class="fa-solid fa-clipboard-question" style="font-size: 16px;"></i> Save as Reviewer Assessment Draft
                            </button>

                            <button type="submit" name="save_as_draft" value="2" style="flex: 1; min-width: 240px; justify-content: center; height: 52px; font-size: 14px; font-weight: 700; background-color: rgba(96, 165, 250, 0.15); border: 2px solid #60a5fa; color: #93c5fd !important; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s;">
                                <i class="fa-solid fa-paper-plane" style="font-size: 16px;"></i> Submit to Editorial Queue
                            </button>

                            <?php if (Auth::isAdmin()): ?>
                                <button type="submit" name="save_as_draft" value="0" style="flex: 1; min-width: 240px; justify-content: center; height: 52px; font-size: 14px; font-weight: 700; background-color: #c5a880; border: 2px solid #e2c499; color: #0b1320 !important; border-radius: 8px; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.2s;">
                                    <i class="fa-solid fa-bolt" style="font-size: 16px;"></i> Publish Directly as Official Review
                                </button>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>

                    <script>
                        const CAT_QUESTIONS_MAP = <?php echo json_encode($cat_questions_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                        const BIZ_CAT_MAP = <?php echo json_encode($biz_cat_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                        const EXISTING_QUESTION_SCORES = <?php echo !empty($form_question_scores_json) ? $form_question_scores_json : '{}'; ?>;
                        const FORM_LEGACY_SCORES = {
                            'First Impression': '<?php echo htmlspecialchars($form_score_first_impression); ?>',
                            'Interior Design / Environment': '<?php echo htmlspecialchars($form_score_interior); ?>',
                            'Customer Service': '<?php echo htmlspecialchars($form_score_service); ?>',
                            'Staff Efficiency': '<?php echo htmlspecialchars($form_score_staff); ?>',
                            'Price & Value': '<?php echo htmlspecialchars($form_score_price); ?>',
                            'Professionalism': '<?php echo htmlspecialchars($form_score_professionalism); ?>'
                        };

                        function updateScorecardQuestions() {
                            var modeRadio = document.querySelector('input[name="business_mode_toggle"]:checked');
                            var bizMode = modeRadio ? modeRadio.value : 'existing';
                            var selectedCat = '';

                            if (bizMode === 'existing') {
                                var bizId = document.getElementById('business_id_existing') ? document.getElementById('business_id_existing').value : '';
                                if (bizId && BIZ_CAT_MAP[bizId]) {
                                    selectedCat = BIZ_CAT_MAP[bizId];
                                }
                            } else {
                                selectedCat = document.getElementById('category_new') ? document.getElementById('category_new').value : '';
                            }

                            var badge = document.getElementById('scorecard-category-badge');
                            if (badge) {
                                badge.innerText = selectedCat ? ('Category: ' + selectedCat) : 'Select a Business Category';
                            }

                            var container = document.getElementById('questions-grid-container');
                            if (!container) return;

                            var questions = (selectedCat && CAT_QUESTIONS_MAP[selectedCat]) ? CAT_QUESTIONS_MAP[selectedCat] : [];

                            // Fallback to default 6 criteria if no questions configured for this category
                            var isFallback = (!questions || questions.length === 0);
                            if (isFallback) {
                                questions = [
                                    { text: 'First Impression', field: 'score_first_impression', placeholder: '6.0' },
                                    { text: 'Interior Design / Environment', field: 'score_interior', placeholder: '6.5' },
                                    { text: 'Customer Service', field: 'score_service', placeholder: '8.0' },
                                    { text: 'Staff Efficiency', field: 'score_staff', placeholder: '3.5' },
                                    { text: 'Price & Value', field: 'score_price', placeholder: '5.5' },
                                    { text: 'Professionalism', field: 'score_professionalism', placeholder: '8.0' }
                                ];
                            }

                            var html = '';
                            questions.forEach(function(q, idx) {
                                var qText = q.text;
                                var fieldName = q.field ? q.field : ('cat_q_score[' + qText + ']');
                                var inputId = 'score_input_q_' + idx;

                                var savedVal = '';
                                if (EXISTING_QUESTION_SCORES && EXISTING_QUESTION_SCORES[qText] !== undefined) {
                                    savedVal = EXISTING_QUESTION_SCORES[qText];
                                } else if (q.field && FORM_LEGACY_SCORES[qText] !== undefined) {
                                    savedVal = FORM_LEGACY_SCORES[qText];
                                }

                                var isNA = (savedVal === 'N/A' || savedVal === 'NA');
                                var displayVal = isNA ? 'N/A' : (savedVal !== null && savedVal !== undefined ? savedVal : '');

                                html += '<div class="form-input-group" style="margin-bottom: 0;">';
                                html += '  <label for="' + inputId + '" style="font-size: 11.5px; color: #ffffff; font-weight: 600; display: block; margin-bottom: 4px;">' + (idx + 1) + '. ' + escapeHtml(qText) + '</label>';
                                if (q.guidance) {
                                    html += '  <div style="font-size: 10.5px; color: #9ca3af; font-style: italic; margin-bottom: 4px;"><i class="fa-solid fa-circle-question" style="color: var(--color-gold);"></i> Guidance: ' + escapeHtml(q.guidance) + '</div>';
                                }
                                html += '  <div style="display: flex; gap: 8px; align-items: center;">';
                                html += '    <input type="text" name="' + escapeHtml(fieldName) + '" id="' + inputId + '" class="form-input-field" placeholder="Score e.g. ' + (q.placeholder || '8.0') + '" value="' + escapeHtml(displayVal) + '" style="margin-bottom: 0;" oninput="validateScoreInput(this)">';
                                html += '    <button type="button" onclick="toggleNAScore(\'' + inputId + '\')" style="padding: 8px 12px; font-size: 11px; font-weight: 700; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; cursor: pointer; white-space: nowrap;">N/A</button>';
                                html += '  </div>';
                                html += '</div>';
                            });

                            container.innerHTML = html;
                        }

                        function escapeHtml(text) {
                            if (!text) return '';
                            return text.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
                        }

                        function toggleBusinessMode(mode) {
                            if (mode === 'new') {
                                document.getElementById('wrapper-existing-business').style.display = 'none';
                                document.getElementById('wrapper-new-business').style.display = 'block';
                            } else {
                                document.getElementById('wrapper-existing-business').style.display = 'block';
                                document.getElementById('wrapper-new-business').style.display = 'none';
                            }
                            updateScorecardQuestions();
                        }

                        function selectBizFromSearch(id, name, category) {
                            document.getElementById('business_id_existing').value = id;
                            document.getElementById('bizSearchInput').value = name + ' (' + category + ')';
                            document.getElementById('bizSearchResults').style.display = 'none';
                            
                            var categoryBox = document.getElementById('saved-category-info-box');
                            var categoryName = document.getElementById('saved-category-name');
                            if (categoryBox && categoryName) {
                                categoryName.textContent = category;
                                categoryBox.style.display = 'flex';
                            }
                            updateScorecardQuestions();
                        }

                        document.addEventListener('DOMContentLoaded', function() {
                            updateScorecardQuestions();

                            var catNew = document.getElementById('category_new');
                            if (catNew) {
                                catNew.addEventListener('change', updateScorecardQuestions);
                            }
                        });
                    </script>

                <!-- TAB 2: MANAGE BUSINESSES -->
                <?php elseif ($tab === 'manage-businesses'): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Registered Businesses Directory</h2>
                    
                    <!-- MERGE DUPLICATE BUSINESSES TOOL -->
                    <?php if (Auth::isAdmin() && count($businesses) > 1): ?>
                        <div style="background-color: rgba(197, 168, 128, 0.05); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 12px; padding: 20px; margin-bottom: 30px;">
                            <h3 class="font-serif" style="color: #c5a880; font-size: 16px; margin-bottom: 8px; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-code-merge"></i> Merge Duplicate Businesses Tool
                            </h3>
                            <p style="color: #9ca3af; font-size: 12px; margin-bottom: 15px;">
                                Merge accidental duplicate entries. All reviews, comments, and payment records from the Secondary Business will be safely preserved and transferred to the Primary Business.
                            </p>

                            <form method="POST" action="admin.php?tab=manage-businesses" style="display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap;">
                                <input type="hidden" name="action" value="merge_businesses">
                                
                                <div style="flex: 1; min-width: 200px;">
                                    <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Primary Business (Keep)</label>
                                    <select name="primary_business_id" class="form-input-field" required style="margin-bottom: 0;">
                                        <option value="">Select Primary Business...</option>
                                        <?php foreach ($businesses as $b): ?>
                                            <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?> (ID: #<?php echo $b['id']; ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div style="flex: 1; min-width: 200px;">
                                    <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Secondary Business (Merge & Remove)</label>
                                    <select name="secondary_business_id" class="form-input-field" required style="margin-bottom: 0;">
                                        <option value="">Select Duplicate Business...</option>
                                        <?php foreach ($businesses as $b): ?>
                                            <option value="<?php echo $b['id']; ?>"><?php echo htmlspecialchars($b['name']); ?> (ID: #<?php echo $b['id']; ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <button type="submit" class="btn-gold" onclick="return confirm('Are you sure you want to merge these two businesses? All reviews & comments will be transferred.');" style="padding: 10px 20px; font-size: 13px;">
                                    <i class="fa-solid fa-code-merge"></i> Merge Records
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>

                    <?php if (empty($businesses)): ?>
                        <p style="color: var(--color-dark-text-muted); font-size: 14px; text-align: center; padding: 40px 0;">No businesses have been registered in the database yet.</p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Name</th>
                                        <th>Category</th>
                                        <th>Status</th>
                                        <th>Official Owner</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($businesses as $biz): ?>
                                        <tr>
                                            <td><?php echo $biz['id']; ?></td>
                                            <td>
                                                 <div style="display: flex; align-items: center; gap: 10px;">
                                                     <img src="<?php echo !empty($biz['logo_url']) ? htmlspecialchars($biz['logo_url']) : 'assets/euf_logo.png'; ?>" style="width: 34px; height: 34px; border-radius: 50%; object-fit: cover; border: 1.5px solid #c5a880;" title="Business Logo">
                                                     <?php if (!empty($biz['cover_url'])): ?>
                                                         <img src="<?php echo htmlspecialchars($biz['cover_url']); ?>" style="width: 48px; height: 30px; border-radius: 4px; object-fit: cover; border: 1px solid rgba(255,255,255,0.2);" title="Cover Image">
                                                     <?php endif; ?>
                                                     <a href="business.php?slug=<?php echo htmlspecialchars($biz['slug']); ?>" class="text-gold" target="_blank">
                                                         <strong><?php echo htmlspecialchars($biz['name']); ?></strong>
                                                     </a>
                                                 </div>
                                             </td>
                                            <td style="color: #cbd5e1; font-weight: 500;"><?php echo htmlspecialchars($biz['category']); ?></td>
                                            <td>
                                                <form method="POST" action="admin.php?tab=manage-businesses" style="display: flex; gap: 4px;">
                                                    <input type="hidden" name="action" value="update_business_details">
                                                    <input type="hidden" name="business_id" value="<?php echo $biz['id']; ?>">
                                                    <select name="status" class="form-input-field" onchange="this.form.submit()" style="padding: 2px 6px; font-size: 11px; margin-bottom: 0; width: 120px;">
                                                        <option value="Active" <?php echo ($biz['status'] === 'Active' || empty($biz['status'])) ? 'selected' : ''; ?>>Active</option>
                                                        <option value="Draft" <?php echo ($biz['status'] === 'Draft') ? 'selected' : ''; ?>>Draft</option>
                                                        <option value="Temporarily Closed" <?php echo ($biz['status'] === 'Temporarily Closed') ? 'selected' : ''; ?>>Temp Closed</option>
                                                        <option value="Archived" <?php echo ($biz['status'] === 'Archived') ? 'selected' : ''; ?>>Archived</option>
                                                    </select>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if (!empty($biz['ucp_owner'])): ?>
                                                    <span style="color: #93c5fd; font-weight: 600;"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($biz['ucp_owner']); ?></span>
                                                <?php else: ?>
                                                    <span style="color: var(--color-dark-text-muted); font-style: italic;">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div style="display: flex; gap: 12px; align-items: center;">
                                                    <?php 
                                                        $stmtRevStatus = $db->prepare("SELECT id, status FROM reviews WHERE business_id = ? AND review_type = 'official' ORDER BY version_number DESC LIMIT 1");
                                                        $stmtRevStatus->execute([$biz['id']]);
                                                        $latestRev = $stmtRevStatus->fetch();

                                                        $stmtG = $db->prepare("SELECT gallery_images FROM reviews WHERE business_id = ? AND gallery_images IS NOT NULL AND TRIM(gallery_images) != '' AND TRIM(gallery_images) != '[]' ORDER BY id DESC LIMIT 1");
                                                        $stmtG->execute([$biz['id']]);
                                                        $bizGalleryJson = $stmtG->fetchColumn() ?: '';
                                                    ?>

                                                    <!-- Edit Business Images Modal Trigger -->
                                                     <button type="button" onclick="openEditImagesModal(<?php echo $biz['id']; ?>, '<?php echo htmlspecialchars(addslashes($biz['logo_url'] ?? '')); ?>', '<?php echo htmlspecialchars(addslashes($biz['cover_url'] ?? '')); ?>')" style="background: none; border: none; color: #a7f3d0; cursor: pointer; font-size: 14px; padding: 0;" title="Change Business Logo & Cover Image">
                                                         <i class="fa-solid fa-image"></i>
                                                     </button>

                                                    <!-- View Uploaded Photo Gallery Images Button -->
                                                    <button type="button" onclick="openViewGalleryModal(<?php echo $biz['id']; ?>, '<?php echo htmlspecialchars(addslashes($biz['name'])); ?>', '<?php echo htmlspecialchars(addslashes($bizGalleryJson)); ?>')" style="background: none; border: none; color: #38bdf8; cursor: pointer; font-size: 14px; padding: 0;" title="View Uploaded Photo Gallery Images">
                                                        <i class="fa-solid fa-images"></i>
                                                    </button>

                                                    <!-- Live Preview Page -->
                                                    <a href="business.php?slug=<?php echo htmlspecialchars($biz['slug']); ?>&preview=1" target="_blank" style="color: #60a5fa; font-size: 14px;" title="Live Preview Page">
                                                        <i class="fa-solid fa-desktop"></i>
                                                    </a>

                                                    <!-- Review History Modal Trigger -->
                                                    <button type="button" onclick="openReviewHistoryModal(<?php echo $biz['id']; ?>, '<?php echo htmlspecialchars(addslashes($biz['name'])); ?>')" style="background: none; border: none; color: #fbbf24; cursor: pointer; font-size: 14px; padding: 0;" title="Review History & Version Swap">
                                                        <i class="fa-solid fa-clock-rotate-left"></i>
                                                    </button>

                                                     <!-- Toggle Comments Lock (Disable / Enable) -->
                                                     <form method="POST" action="admin.php?tab=manage-businesses" style="display: inline; margin: 0;">
                                                         <input type="hidden" name="action" value="toggle_business_comments">
                                                         <input type="hidden" name="business_id" value="<?php echo $biz['id']; ?>">
                                                         <input type="hidden" name="comments_disabled" value="<?php echo !empty($biz['comments_disabled']) ? 0 : 1; ?>">
                                                         <button type="submit" style="background: none; border: none; color: <?php echo !empty($biz['comments_disabled']) ? '#ef4444' : '#10b981'; ?>; cursor: pointer; font-size: 14px; padding: 0;" title="<?php echo !empty($biz['comments_disabled']) ? 'Enable Comments on Review' : 'Disable Comments on Review'; ?>">
                                                             <i class="fa-solid <?php echo !empty($biz['comments_disabled']) ? 'fa-comment-slash' : 'fa-comment'; ?>"></i>
                                                         </button>
                                                     </form>

                                                     <!-- Edit Review -->
                                                    <a href="admin.php?tab=add-review&edit_business_id=<?php echo $biz['id']; ?>" style="color: var(--color-gold); font-size: 14px;" title="Edit Review">
                                                        <i class="fa-solid fa-pencil"></i>
                                                    </a>

                                                    <!-- Delete Business & Review -->
                                                    <form method="POST" action="admin.php?tab=manage-businesses" onsubmit="return confirm('Are you absolutely sure you want to delete this business, its official reviews, and all comments? This cannot be undone!');" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_business">
                                                        <input type="hidden" name="business_id" value="<?php echo $biz['id']; ?>">
                                                        <button type="submit" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 14px; padding: 0;" title="Delete Business">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                <!-- TAB 3: MANAGE USERS & ROLES (ADMIN ONLY) -->
                <?php elseif ($tab === 'manage-users' && Auth::isAdmin()): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">User Permissions & Roles</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 20px;">
                        Manage citizen accounts, staff roles, and linked in-game characters. (Total registered: <?php echo $total_users_count; ?>)
                    </p>

                    <!-- USER SEARCH BAR -->
                    <div style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 12px; padding: 18px 22px; margin-bottom: 25px;">
                        <form method="GET" action="admin.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
                            <input type="hidden" name="tab" value="manage-users">
                            
                            <div style="flex: 1; min-width: 260px; position: relative;">
                                <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #c5a880;"></i>
                                <input type="text" name="search_user" class="form-input-field" placeholder="Search by UCP username or character name..." value="<?php echo htmlspecialchars($user_search_q); ?>" style="padding-left: 40px; margin-bottom: 0; background: rgba(0,0,0,0.4);">
                            </div>

                            <button type="submit" class="btn-gold" style="padding: 10px 22px; font-size: 13px;">
                                <i class="fa-solid fa-filter"></i> Search Users
                            </button>

                            <?php if (!empty($user_search_q)): ?>
                                <a href="admin.php?tab=manage-users" class="btn-outline" style="padding: 10px 18px; font-size: 13px; text-decoration: none; color: #9ca3af; border-color: rgba(255,255,255,0.2);">
                                    <i class="fa-solid fa-xmark"></i> Clear Filter
                                </a>
                            <?php endif; ?>
                        </form>
                    </div>

                    <div style="overflow-x: auto;">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>UCP Account & Characters</th>
                                    <th>Account Role</th>
                                    <th>Joined Date</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $u): ?>
                                    <?php 
                                        $charList = [];
                                        if (!empty($u['available_characters'])) {
                                            $decoded = json_decode($u['available_characters'], true);
                                            if (is_array($decoded)) $charList = $decoded;
                                        }
                                        if (empty($charList) && !empty($u['active_character'])) {
                                            $charList = [$u['active_character']];
                                        }
                                        $charCount = count($charList);
                                    ?>
                                    <tr>
                                        <td style="color: #cbd5e1 !important; font-weight: 600;"><?php echo $u['id']; ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <strong style="font-size: 14px; color: #ffffff;"><?php echo htmlspecialchars($u['ucp_username']); ?></strong>
                                                <?php if (!empty($u['is_muted'])): ?>
                                                    <span style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700;">MUTED</span>
                                                <?php endif; ?>
                                                <?php if (!empty($u['is_suspended'])): ?>
                                                    <span style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700;">SUSPENDED</span>
                                                <?php endif; ?>
                                                <button type="button" onclick="toggleUserChars('user-chars-<?php echo $u['id']; ?>', this)" style="background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 12px; padding: 2px 10px; font-size: 11px; cursor: pointer; display: inline-flex; align-items: center; gap: 6px; font-weight: 600;">
                                                    <i class="fa-solid fa-users"></i>
                                                    <span><?php echo $charCount; ?> Character<?php echo $charCount !== 1 ? 's' : ''; ?></span>
                                                    <i class="fa-solid fa-chevron-down toggle-icon" style="font-size: 9px; transition: transform 0.2s;"></i>
                                                </button>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="role-badge role-<?php echo $u['role']; ?>">
                                                <?php echo ($u['role'] === 'owner') ? 'Business Owner' : ucfirst($u['role']); ?>
                                            </span>
                                        </td>
                                        <td style="color: #cbd5e1 !important; font-weight: 500;"><?php echo date("Y-m-d H:i", strtotime($u['created_at'])); ?></td>
                                        <td>
                                            <div style="display: flex; align-items: center; gap: 10px;">
                                                <!-- Mute / Unmute Button -->
                                                <form method="POST" action="admin.php?tab=manage-users" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_user_mute">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="is_muted" value="<?php echo !empty($u['is_muted']) ? 0 : 1; ?>">
                                                    <button type="submit" style="background: none; border: none; color: <?php echo !empty($u['is_muted']) ? '#f59e0b' : '#9ca3af'; ?>; cursor: pointer; font-size: 14px;" title="<?php echo !empty($u['is_muted']) ? 'Unmute User' : 'Mute User'; ?>">
                                                        <i class="fa-solid fa-volume-xmark"></i>
                                                    </button>
                                                </form>

                                                <!-- Suspend / Restore Button -->
                                                <form method="POST" action="admin.php?tab=manage-users" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_user_suspend">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <input type="hidden" name="is_suspended" value="<?php echo !empty($u['is_suspended']) ? 0 : 1; ?>">
                                                    <button type="submit" style="background: none; border: none; color: <?php echo !empty($u['is_suspended']) ? '#ef4444' : '#9ca3af'; ?>; cursor: pointer; font-size: 14px;" title="<?php echo !empty($u['is_suspended']) ? 'Unsuspend User' : 'Suspend User'; ?>">
                                                        <i class="fa-solid fa-ban"></i>
                                                    </button>
                                                </form>

                                                <!-- Delete User -->
                                                <form method="POST" action="admin.php?tab=manage-users" onsubmit="return confirm('Are you sure you want to delete this user account? This will remove all their reviews!');" style="display: inline;">
                                                    <input type="hidden" name="action" value="delete_user">
                                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                    <button type="submit" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 14px; padding: 0;" title="Delete User">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>

                                    <!-- EXPANDABLE IN-GAME CHARACTER DRAWER -->
                                    <tr id="user-chars-<?php echo $u['id']; ?>" class="ucp-chars-row" style="display: none; background-color: rgba(197, 168, 128, 0.03);">
                                        <td colspan="5" style="padding: 15px 20px; border-bottom: 2px solid rgba(197, 168, 128, 0.2);">
                                            <div style="font-size: 11px; font-weight: 700; color: #c5a880; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                                                <i class="fa-solid fa-users-rectangle" style="font-size: 14px;"></i> Linked In-Game Characters for UCP Account: <strong style="color: #ffffff; font-size: 13px;"><?php echo htmlspecialchars($u['ucp_username']); ?></strong>
                                            </div>
                                            
                                            <?php if (!empty($charList)): ?>
                                                <div style="display: flex; flex-direction: column; gap: 10px;">
                                                    <?php foreach ($charList as $cName): ?>
                                                        <?php 
                                                            $isActiveChar = ($u['active_character'] === $cName);
                                                            
                                                            $userCharRolesMap = !empty($u['character_roles']) ? json_decode($u['character_roles'], true) : [];
                                                            if (!is_array($userCharRolesMap)) $userCharRolesMap = [];
                                                            
                                                            $userCharBizMap = !empty($u['character_businesses']) ? json_decode($u['character_businesses'], true) : [];
                                                            if (!is_array($userCharBizMap)) $userCharBizMap = [];

                                                            $assignedBizId = intval($userCharBizMap[$cName] ?? 0);
                                                            
                                                            $charRoleVal = null;
                                                            if (isset($userCharRolesMap[$cName])) {
                                                                $charRoleVal = strtolower($userCharRolesMap[$cName]);
                                                            } else {
                                                                global $config_admin_characters;
                                                                if (!empty($config_admin_characters)) {
                                                                    foreach ($config_admin_characters as $ac) {
                                                                        if (strcasecmp(trim($ac), trim($cName)) === 0) {
                                                                            $charRoleVal = 'admin';
                                                                            break;
                                                                        }
                                                                    }
                                                                }
                                                                if (!$charRoleVal) {
                                                                    $charRoleVal = ($u['role'] === 'owner') ? 'owner' : 'user';
                                                                }
                                                            }
                                                            $charBadgeText = ($charRoleVal === 'owner') ? 'CEO' : strtoupper($charRoleVal);
                                                        ?>
                                                        <div style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 10px; padding: 12px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                                                            <!-- LEFT: Character Info & Role Badge -->
                                                            <div style="display: flex; align-items: center; gap: 12px; min-width: 220px;">
                                                                <div style="width: 36px; height: 36px; border-radius: 50%; background: rgba(197, 168, 128, 0.15); border: 1px solid rgba(197, 168, 128, 0.4); display: flex; align-items: center; justify-content: center; color: #c5a880; font-size: 16px;">
                                                                    <i class="fa-solid fa-user-ninja"></i>
                                                                </div>
                                                                <div>
                                                                    <div style="display: flex; align-items: center; gap: 6px;">
                                                                        <span style="color: #ffffff; font-weight: 700; font-size: 14px;"><?php echo htmlspecialchars($cName); ?></span>
                                                                        <?php if ($isActiveChar): ?>
                                                                            <span style="font-size: 8px; background: rgba(52, 211, 153, 0.2); color: #34d399; border: 1px solid rgba(52, 211, 153, 0.4); padding: 1px 5px; border-radius: 4px; font-weight: 700; text-transform: uppercase;">ACTIVE</span>
                                                                        <?php endif; ?>
                                                                    </div>
                                                                    <div style="margin-top: 3px;">
                                                                        <span class="role-badge role-<?php echo $charRoleVal; ?>" style="font-size: 9px; padding: 2px 6px; font-weight: 700;">
                                                                            <?php echo $charBadgeText; ?>
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>

                                                            <!-- RIGHT: Unified Assign Form for this Character -->
                                                            <form method="POST" action="admin.php?tab=manage-users" style="display: flex; align-items: flex-end; gap: 12px; flex-wrap: wrap; margin: 0;">
                                                                <input type="hidden" name="action" value="update_character_role">
                                                                <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                                                <input type="hidden" name="character_name" value="<?php echo htmlspecialchars($cName); ?>">

                                                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                                                    <label style="font-size: 9px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 0.5px;">Assign Role</label>
                                                                    <select name="character_role" class="form-input-field" style="padding: 4px 8px; font-size: 11px; width: 110px; margin-bottom: 0; height: 30px; background-color: #0b1320; border-color: rgba(197, 168, 128, 0.3); color: #ffffff;">
                                                                        <option value="user" <?php echo $charRoleVal === 'user' ? 'selected' : ''; ?>>User</option>
                                                                        <option value="owner" <?php echo $charRoleVal === 'owner' ? 'selected' : ''; ?>>CEO</option>
                                                                        <option value="staff" <?php echo $charRoleVal === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                                                        <option value="admin" <?php echo $charRoleVal === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                                    </select>
                                                                </div>

                                                                <div style="display: flex; flex-direction: column; gap: 3px;">
                                                                    <label style="font-size: 9px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 0.5px;">Assigned Business</label>
                                                                    <select name="assigned_business_id" class="form-input-field" style="padding: 4px 8px; font-size: 11px; width: 170px; margin-bottom: 0; height: 30px; background-color: #0b1320; border-color: rgba(197, 168, 128, 0.3); color: #ffffff;">
                                                                        <option value="0">-- Unassigned --</option>
                                                                        <?php foreach ($businesses as $b): ?>
                                                                            <?php 
                                                                                $is_assigned = ($assignedBizId === intval($b['id'])) || (!empty($b['ucp_owner']) && strcasecmp(trim($b['ucp_owner']), trim($cName)) === 0);
                                                                            ?>
                                                                            <option value="<?php echo $b['id']; ?>" <?php echo $is_assigned ? 'selected' : ''; ?>>
                                                                                <?php echo htmlspecialchars($b['name']); ?>
                                                                            </option>
                                                                        <?php endforeach; ?>
                                                                    </select>
                                                                </div>

                                                                <button type="submit" class="btn-gold" style="padding: 4px 12px; font-size: 11px; height: 30px; line-height: 1;">Save</button>
                                                            </form>
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                            <?php else: ?>
                                                <p style="color: #9ca3af; font-size: 12px; font-style: italic; margin: 0;">No in-game characters recorded for this UCP account yet.</p>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- 20-PER-PAGE USER PAGINATION -->
                    <?php if ($total_user_pages > 1): ?>
                        <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 25px; flex-wrap: wrap;">
                            <?php if ($user_page > 1): ?>
                                <a href="admin.php?tab=manage-users&search_user=<?php echo urlencode($user_search_q); ?>&user_page=<?php echo $user_page - 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">&lt; Previous</a>
                            <?php endif; ?>

                            <?php for ($p = 1; $p <= $total_user_pages; $p++): ?>
                                <a href="admin.php?tab=manage-users&search_user=<?php echo urlencode($user_search_q); ?>&user_page=<?php echo $p; ?>" style="padding: 8px 14px; background: <?php echo ($p === $user_page) ? 'var(--color-gold)' : 'rgba(197, 168, 128, 0.12)'; ?>; border: 1px solid rgba(197, 168, 128, 0.3); color: <?php echo ($p === $user_page) ? '#000' : '#c5a880'; ?>; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;"><?php echo $p; ?></a>
                            <?php endfor; ?>

                            <?php if ($user_page < $total_user_pages): ?>
                                <a href="admin.php?tab=manage-users&search_user=<?php echo urlencode($user_search_q); ?>&user_page=<?php echo $user_page + 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">Next &gt;</a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- TAB 4: RE-REVIEW PAYMENTS & REQUESTS -->
                <?php if ($tab === 'rereview-requests'): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Business Re-Review Requests & Fleeca Payments</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 20px;">
                        Track all re-review requests submitted by official business owners along with their Fleeca Bank transaction IDs and payment status.
                    </p>

                    <!-- RE-REVIEW PAYMENTS DATE FILTER BAR (Total vs Selected Date) -->
                    <div style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 12px; padding: 18px 22px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                        <form method="GET" action="admin.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; margin: 0;">
                            <input type="hidden" name="tab" value="rereview-requests">
                            
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-receipt" style="color: #c5a880; font-size: 16px;"></i>
                                <label style="font-size: 13px; color: #ffffff; font-weight: 600;">Filter Payments:</label>
                            </div>

                            <!-- Show Total / All Payments Button -->
                            <a href="admin.php?tab=rereview-requests" class="<?php echo empty($rr_date_filter) ? 'btn-gold' : 'btn-outline'; ?>" style="padding: 8px 16px; font-size: 12px; text-decoration: none;">
                                <i class="fa-solid fa-layer-group"></i> Total (All Payments)
                            </a>

                            <!-- Pick Specific Date Calendar Input -->
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <span style="font-size: 12px; color: #9ca3af;">OR Select Date:</span>
                                <input type="date" name="rr_date" value="<?php echo htmlspecialchars($rr_date_filter); ?>" onchange="this.form.submit()" style="padding: 8px 14px; font-size: 13px; background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.4); color: #ffffff; border-radius: 6px; cursor: pointer;">
                            </div>

                            <?php if (!empty($rr_date_filter)): ?>
                                <a href="admin.php?tab=rereview-requests" class="btn-outline" style="padding: 8px 16px; font-size: 12px; text-decoration: none; color: #9ca3af; border-color: rgba(255,255,255,0.2);">
                                    <i class="fa-solid fa-xmark"></i> Clear Date
                                </a>
                            <?php endif; ?>
                        </form>

                        <div style="font-size: 12px; color: #9ca3af;">
                            Showing <strong><?php echo count($rereview_requests); ?></strong> of <strong><?php echo $total_rr_count; ?></strong> payment<?php echo $total_rr_count !== 1 ? 's' : ''; ?>
                        </div>
                    </div>
                    
                    <?php if (empty($rereview_requests)): ?>
                        <p style="color: var(--color-dark-text-muted); font-size: 14px; text-align: center; padding: 40px 0;">No re-review payment requests have been submitted yet.</p>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Business</th>
                                        <th>Owner Account</th>
                                        <th>Amount Paid</th>
                                        <th>Fleeca TX ID</th>
                                        <th>Notes / Updates</th>
                                        <th>Assigned Inspector</th>
                                        <th>Status</th>
                                        <th>Date Submitted</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($rereview_requests as $req): ?>
                                        <tr>
                                            <td>#<?php echo $req['id']; ?></td>
                                            <td>
                                                <a href="business.php?slug=<?php echo htmlspecialchars($req['business_slug'] ?? ''); ?>" class="text-gold" target="_blank">
                                                    <strong><?php echo htmlspecialchars($req['business_name'] ?? 'Directory Business'); ?></strong>
                                                </a>
                                            </td>
                                            <td><strong><?php echo htmlspecialchars($req['owner_username'] ?? 'Anonymous'); ?></strong></td>
                                            <td style="color: #34d399; font-weight: 700;">GTA$ <?php echo number_format($req['amount'], 2); ?></td>
                                            <td>
                                                <code style="background-color: rgba(0,0,0,0.3); padding: 2px 6px; border-radius: 4px; color: var(--color-gold); font-size: 11px;"><?php echo htmlspecialchars($req['transaction_id'] ?? 'Pending'); ?></code>
                                            </td>
                                            <td style="max-width: 220px; font-size: 12px; line-height: 1.4; color: var(--color-dark-text-muted);">
                                                <?php echo nl2br(htmlspecialchars($req['notes'] ?? '')); ?>
                                            </td>
                                            <td>
                                                <form method="POST" action="admin.php?tab=rereview-requests" style="margin: 0;">
                                                    <input type="hidden" name="action" value="assign_inspector">
                                                    <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                    <select name="inspector_name" onchange="this.form.submit()" class="form-input-field" style="padding: 4px 8px; font-size: 11px; width: 150px; margin-bottom: 0; background-color: #0b1320; border-color: rgba(197, 168, 128, 0.4); color: #ffffff;">
                                                        <option value="">-- Unassigned --</option>
                                                        <?php foreach ($unique_inspectors as $insp): ?>
                                                            <?php 
                                                                $isSel = (
                                                                    (!empty($req['assigned_inspector_name']) && strtolower($req['assigned_inspector_name']) === strtolower($insp['name'])) ||
                                                                    (!empty($req['assigned_inspector_id']) && $req['assigned_inspector_id'] == $insp['user_id'])
                                                                );
                                                            ?>
                                                            <option value="<?php echo htmlspecialchars($insp['name']); ?>" <?php echo $isSel ? 'selected' : ''; ?>>
                                                                <?php echo htmlspecialchars($insp['name']); ?> (<?php echo $insp['role']; ?>)
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </td>
                                            <td>
                                                <?php if ($req['payment_status'] === 'paid'): ?>
                                                    <span style="background-color: rgba(5, 150, 105, 0.2); color: #34d399; border: 1px solid rgba(5, 150, 105, 0.4); padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                                                        <i class="fa-solid fa-circle-check"></i> Paid
                                                    </span>
                                                <?php elseif ($req['payment_status'] === 'completed'): ?>
                                                    <span style="background-color: rgba(59, 130, 246, 0.2); color: #60a5fa; border: 1px solid rgba(59, 130, 246, 0.4); padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                                                        <i class="fa-solid fa-check-double"></i> Completed
                                                    </span>
                                                <?php elseif ($req['payment_status'] === 'pending'): ?>
                                                    <span style="background-color: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                                                        Awaiting Payment
                                                    </span>
                                                <?php else: ?>
                                                    <span style="background-color: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 4px 10px; border-radius: 4px; font-size: 11px; font-weight: 700; text-transform: uppercase; display: inline-flex; align-items: center; gap: 6px; white-space: nowrap;">
                                                        <?php echo htmlspecialchars($req['payment_status']); ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="font-size: 12px; color: #cbd5e1; font-weight: 500; white-space: nowrap;"><?php echo date("Y-m-d H:i", strtotime($req['created_at'])); ?></td>
                                            <td>
                                                <div style="display: flex; align-items: center; gap: 12px;">
                                                    <form method="POST" action="admin.php?tab=rereview-requests" style="display: flex; gap: 6px;">
                                                        <input type="hidden" name="action" value="update_rereview_status">
                                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                        <select name="status" class="form-input-field" style="padding: 4px 8px; font-size: 11px; width: 130px; margin-bottom: 0;">
                                                            <option value="pending" <?php echo ($req['payment_status'] === 'pending') ? 'selected' : ''; ?>>Awaiting Payment</option>
                                                            <option value="paid" <?php echo ($req['payment_status'] === 'paid') ? 'selected' : ''; ?>>Paid / Queued</option>
                                                            <option value="completed" <?php echo ($req['payment_status'] === 'completed') ? 'selected' : ''; ?>>Published / Done</option>
                                                            <option value="cancelled" <?php echo ($req['payment_status'] === 'cancelled') ? 'selected' : ''; ?>>Cancelled</option>
                                                        </select>
                                                        <button type="submit" class="btn-gold" style="padding: 4px 8px; font-size: 11px;">Save</button>
                                                    </form>

                                                    <form method="POST" action="admin.php?tab=rereview-requests" onsubmit="return confirm('Are you sure you want to delete this re-review payment record?');" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_rereview_request">
                                                        <input type="hidden" name="request_id" value="<?php echo $req['id']; ?>">
                                                        <button type="submit" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 14px; padding: 0;" title="Delete Payment Log">
                                                            <i class="fa-solid fa-trash-can"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- 20-PER-PAGE PAGINATION (< 1 2 3 >) -->
                        <?php if ($total_rr_pages > 1): ?>
                            <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 25px; flex-wrap: wrap;">
                                <?php if ($rr_page > 1): ?>
                                    <a href="admin.php?tab=rereview-requests&rr_date=<?php echo urlencode($rr_date_filter); ?>&rr_page=<?php echo $rr_page - 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">&lt;</a>
                                <?php endif; ?>

                                <?php for ($p = 1; $p <= $total_rr_pages; $p++): ?>
                                    <a href="admin.php?tab=rereview-requests&rr_date=<?php echo urlencode($rr_date_filter); ?>&rr_page=<?php echo $p; ?>" style="padding: 8px 14px; background: <?php echo ($p === $rr_page) ? 'var(--color-gold)' : 'rgba(197, 168, 128, 0.12)'; ?>; border: 1px solid rgba(197, 168, 128, 0.3); color: <?php echo ($p === $rr_page) ? '#000' : '#c5a880'; ?>; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;"><?php echo $p; ?></a>
                                <?php endfor; ?>

                                <?php if ($rr_page < $total_rr_pages): ?>
                                    <a href="admin.php?tab=rereview-requests&rr_date=<?php echo urlencode($rr_date_filter); ?>&rr_page=<?php echo $rr_page + 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">&gt;</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- TAB 5: EDITORIAL QUEUE & SYNTHESIS STUDIO -->
                <?php if ($tab === 'reviewer-assessments'): ?>
                    <h2 class="admin-section-title font-serif" style="color: white; display: flex; align-items: center; justify-content: space-between;">
                        <span><i class="fa-solid fa-file-signature" style="color: var(--color-gold);"></i> Editorial Queue</span>
                        <?php if ($synthesize_biz_id > 0): ?>
                            <a href="admin.php?tab=reviewer-assessments" class="btn-outline" style="font-size: 12px; padding: 6px 14px; border-color: rgba(255,255,255,0.2); color: #ffffff;">
                                <i class="fa-solid fa-arrow-left"></i> Back to Editorial List
                            </a>
                        <?php endif; ?>
                    </h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 25px;">
                        <?php if ($synthesize_biz_id > 0 && $synthesize_business): ?>
                            Reviewing individual reviewer assessments for <strong><?php echo htmlspecialchars($synthesize_business['name']); ?></strong>. Synthesize notes and publish the final combined official review.
                        <?php else: ?>
                            Businesses awaiting final Editorial Review & Publication. Select a business to inspect all submitted reviewer assessments, calculate average scores, write final copy, and publish.
                        <?php endif; ?>
                    </p>

                    <!-- VIEW MODE 1: EDITORIAL SYNTHESIS STUDIO FOR A SELECTED BUSINESS -->
                    <?php if ($synthesize_biz_id > 0 && $synthesize_business && !empty($reviewer_submissions_for_biz)): ?>
                        <?php 
                            
                            $num_subs = count($reviewer_submissions_for_biz);
                            $sum_score = 0;
                            $sum_first_imp = 0; $count_first_imp = 0;
                            $sum_interior = 0; $count_interior = 0;
                            $sum_service = 0; $count_service = 0;
                            $sum_staff = 0; $count_staff = 0;
                            $sum_price = 0; $count_price = 0;
                            $sum_prof = 0; $count_prof = 0;

                            $all_reviewer_notes = [];

                            foreach ($reviewer_submissions_for_biz as $sub) {
                                $sum_score += floatval($sub['score']);
                                $rev_name = !empty($sub['reviewer_alias']) ? $sub['reviewer_alias'] : 'Anonymous Inspector';
                                $all_reviewer_notes[] = "--- Reviewer Assessment by {$rev_name} (Score: " . number_format($sub['score'], 1) . "/10) ---\n" . trim($sub['summary'] . "\n" . $sub['content']);

                                if (isset($sub['score_first_impression']) && $sub['score_first_impression'] !== null) { $sum_first_imp += floatval($sub['score_first_impression']); $count_first_imp++; }
                                if (isset($sub['score_interior']) && $sub['score_interior'] !== null) { $sum_interior += floatval($sub['score_interior']); $count_interior++; }
                                if (isset($sub['score_service']) && $sub['score_service'] !== null) { $sum_service += floatval($sub['score_service']); $count_service++; }
                                if (isset($sub['score_staff']) && $sub['score_staff'] !== null) { $sum_staff += floatval($sub['score_staff']); $count_staff++; }
                                if (isset($sub['score_price']) && $sub['score_price'] !== null) { $sum_price += floatval($sub['score_price']); $count_price++; }
                                if (isset($sub['score_professionalism']) && $sub['score_professionalism'] !== null) { $sum_prof += floatval($sub['score_professionalism']); $count_prof++; }
                            }

                            $avg_final_score = round($sum_score / max(1, $num_subs), 1);
                            $avg_first_imp = $count_first_imp > 0 ? round($sum_first_imp / $count_first_imp, 1) : null;
                            $avg_interior = $count_interior > 0 ? round($sum_interior / $count_interior, 1) : null;
                            $avg_service = $count_service > 0 ? round($sum_service / $count_service, 1) : null;
                            $avg_staff = $count_staff > 0 ? round($sum_staff / $count_staff, 1) : null;
                            $avg_price = $count_price > 0 ? round($sum_price / $count_price, 1) : null;
                            $avg_prof = $count_prof > 0 ? round($sum_prof / $count_prof, 1) : null;

                            $biz_category_name = $synthesize_business['category'] ?? '';
                            $biz_cat_questions = !empty($biz_category_name) && isset($cat_questions_map[$biz_category_name]) ? $cat_questions_map[$biz_category_name] : [];

                            $question_averages = [];
                            if (!empty($biz_cat_questions)) {
                                foreach ($biz_cat_questions as $qItem) {
                                    $qText = $qItem['text'];
                                    $qSum = 0;
                                    $qCount = 0;
                                    foreach ($reviewer_submissions_for_biz as $sub) {
                                        if (!empty($sub['question_scores'])) {
                                            $qDec = json_decode($sub['question_scores'], true);
                                            if (is_array($qDec) && isset($qDec[$qText])) {
                                                $val = $qDec[$qText];
                                                if ($val !== 'N/A' && $val !== 'NA' && $val !== '' && $val !== null) {
                                                    $qSum += floatval($val);
                                                    $qCount++;
                                                }
                                            }
                                        }
                                    }
                                    $question_averages[$qText] = $qCount > 0 ? round($qSum / $qCount, 1) : null;
                                }
                            }

                            $combined_notes_text = implode("\n\n", $all_reviewer_notes);

                            $per_page = 2;
                            $submission_chunks = array_chunk($reviewer_submissions_for_biz, $per_page);
                            $total_pages = count($submission_chunks);
                        ?>

                        <!-- TOP SECTION: INDIVIDUAL REVIEWER SUBMISSIONS GRID WITH PAGINATION -->
                        <div style="background-color: rgba(6, 11, 19, 0.6); border: 1px solid var(--color-dark-border); padding: 25px; border-radius: 14px; margin-bottom: 35px;">
                            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 18px; flex-wrap: wrap; gap: 12px;">
                                <h3 class="font-serif" style="color: var(--color-gold); font-size: 18px; margin: 0;">
                                    <i class="fa-solid fa-users"></i> Reviewer Submissions for this Round (<?php echo $num_subs; ?> Submitted)
                                </h3>

                                <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                                    <span style="font-size: 13px; color: #ffffff; background: rgba(197,168,128,0.2); padding: 4px 12px; border-radius: 20px; font-family: var(--font-sans);">
                                        Calculated Average: <strong>★ <?php echo number_format($avg_final_score, 1); ?> / 10</strong>
                                    </span>

                                    <!-- PAGINATION CONTROLS: < 1 2 > -->
                                    <div style="display: inline-flex; align-items: center; gap: 4px; background: rgba(0,0,0,0.5); padding: 3px 8px; border-radius: 8px; border: 1px solid rgba(197, 168, 128, 0.35);">
                                        <button type="button" onclick="changeSubPage(-1)" id="btn-sub-prev" style="background: none; border: none; color: #c5a880; cursor: pointer; padding: 3px 8px; font-weight: 800; font-size: 13px;" title="Previous Page">&lt;</button>
                                        
                                        <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                                            <button type="button" onclick="goToSubPage(<?php echo $p; ?>)" class="sub-page-num-btn" id="btn-sub-page-<?php echo $p; ?>" style="background: <?php echo $p === 1 ? 'var(--color-gold)' : 'transparent'; ?>; color: <?php echo $p === 1 ? '#0b1320' : '#ffffff'; ?>; border: none; padding: 3px 9px; border-radius: 4px; font-weight: 800; font-size: 12px; cursor: pointer; transition: all 0.2s;">
                                                <?php echo $p; ?>
                                            </button>
                                        <?php endfor; ?>
                                        
                                        <button type="button" onclick="changeSubPage(1)" id="btn-sub-next" style="background: none; border: none; color: #c5a880; cursor: pointer; padding: 3px 8px; font-weight: 800; font-size: 13px;" title="Next Page">&gt;</button>
                                    </div>
                                </div>
                            </div>

                             <!-- SUBMISSIONS DATA MAP FOR SAFE MODAL OPENING -->
                            <?php
                            $clean_submissions_map = [];
                            foreach ($reviewer_submissions_for_biz as $sRow) {
                                $aliasVal = Auth::getReviewerAlias($sRow, $sRow['character_name'] ?? '');
                                $clean_submissions_map[] = [
                                    'id' => intval($sRow['id']),
                                    'business_id' => intval($sRow['business_id'] ?? 0),
                                    'business_name' => strval($sRow['business_name'] ?? ($synthesize_business['name'] ?? '')),
                                    'author_id' => intval($sRow['author_id'] ?? 0),
                                    'reviewer_alias' => strval($aliasVal),
                                    'character_name' => strval($sRow['character_name'] ?? ''),
                                    'ucp_username' => strval($sRow['ucp_username'] ?? ''),
                                    'score' => floatval($sRow['score'] ?? 0),
                                    'summary' => strval($sRow['summary'] ?? ''),
                                    'content' => strval($sRow['content'] ?? ''),
                                    'question_scores' => strval($sRow['question_scores'] ?? ''),
                                    'score_first_impression' => $sRow['score_first_impression'] ?? null,
                                    'score_interior' => $sRow['score_interior'] ?? null,
                                    'score_service' => $sRow['score_service'] ?? null,
                                    'score_staff' => $sRow['score_staff'] ?? null,
                                    'score_price' => $sRow['score_price'] ?? null,
                                    'score_professionalism' => $sRow['score_professionalism'] ?? null,
                                    'custom_cat1_name' => strval($sRow['custom_cat1_name'] ?? ''),
                                    'custom_cat1_score' => $sRow['custom_cat1_score'] ?? null,
                                    'custom_cat2_name' => strval($sRow['custom_cat2_name'] ?? ''),
                                    'custom_cat2_score' => $sRow['custom_cat2_score'] ?? null,
                                    'custom_cat3_name' => strval($sRow['custom_cat3_name'] ?? ''),
                                    'custom_cat3_score' => $sRow['custom_cat3_score'] ?? null,
                                    'status' => strval($sRow['status'] ?? ''),
                                    'version_number' => intval($sRow['version_number'] ?? 1)
                                ];
                            }
                            ?>
                            <script>
                            const SUBMISSIONS_DATA_MAP = <?php echo json_encode($clean_submissions_map, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
                            function openSubModalById(subId) {
                                if (!SUBMISSIONS_DATA_MAP || !SUBMISSIONS_DATA_MAP.length) return;
                                for (var i = 0; i < SUBMISSIONS_DATA_MAP.length; i++) {
                                    if (SUBMISSIONS_DATA_MAP[i].id == subId) {
                                        openAssessmentModal(SUBMISSIONS_DATA_MAP[i]);
                                        return;
                                    }
                                }
                            }
                            </script>

                            <!-- PAGINATED SUBMISSION CARDS -->
                            <?php foreach ($submission_chunks as $pageIdx => $pChunk): ?>
                                <div class="reviewer-sub-page" id="sub-page-<?php echo ($pageIdx + 1); ?>" style="display: <?php echo $pageIdx === 0 ? 'grid' : 'none'; ?>; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 15px;">
                                    <?php foreach ($pChunk as $idx => $rSub): ?>
                                        <?php $rSubCharName = Auth::getReviewerAlias($rSub, $rSub['character_name'] ?? ''); ?>
                                        <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(197, 168, 128, 0.25); border-radius: 10px; padding: 18px; display: flex; flex-direction: column; justify-content: space-between; cursor: pointer; transition: all 0.2s;" onclick="openSubModalById(<?php echo $rSub['id']; ?>)">
                                            <div>
                                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px; border-bottom: 1px solid rgba(255,255,255,0.08); padding-bottom: 8px;">
                                                    <strong style="color: #60a5fa; font-size: 14px;"><i class="fa-solid fa-user-nib"></i> <?php echo htmlspecialchars($rSubCharName); ?></strong>
                                                    <span style="color: #f59e0b; font-weight: 800; font-size: 15px;">★ <?php echo number_format($rSub['score'], 1); ?>/10</span>
                                                </div>
                                                <div style="font-size: 13px; color: #ffffff; font-weight: 600; margin-bottom: 6px;"><?php echo htmlspecialchars($rSub['summary']); ?></div>
                                                <div style="font-size: 12px; color: #cbd5e1; line-height: 1.4; max-height: 90px; overflow-y: auto; background: rgba(0,0,0,0.3); padding: 10px; border-radius: 6px; white-space: pre-line; margin-bottom: 12px;">
                                                    <?php echo htmlspecialchars($rSub['content']); ?>
                                                </div>
                                            </div>

                                            <button type="button" onclick="event.stopPropagation(); openSubModalById(<?php echo $rSub['id']; ?>);" style="width: 100%; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.4); color: #c5a880; padding: 7px 10px; font-size: 11px; font-weight: 700; border-radius: 6px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px; transition: background 0.2s;">
                                                <i class="fa-solid fa-expand"></i> Inspect Full Review & Scorecard
                                            </button>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <script>
                        let currentSubPage = 1;
                        const totalSubPages = <?php echo $total_pages; ?>;

                        function goToSubPage(page) {
                            if (page < 1 || page > totalSubPages) return;
                            currentSubPage = page;
                            
                            for (let i = 1; i <= totalSubPages; i++) {
                                const pDiv = document.getElementById('sub-page-' + i);
                                const pBtn = document.getElementById('btn-sub-page-' + i);
                                if (pDiv) pDiv.style.display = (i === page) ? 'grid' : 'none';
                                if (pBtn) {
                                    pBtn.style.background = (i === page) ? 'var(--color-gold)' : 'transparent';
                                    pBtn.style.color = (i === page) ? '#0b1320' : '#ffffff';
                                }
                            }
                        }

                        function changeSubPage(delta) {
                            goToSubPage(currentSubPage + delta);
                        }
                        </script>

                        <!-- MAIN FORM: ADMIN EDITORIAL SYNTHESIS & FINAL PUBLICATION -->
                        <div style="background-color: rgba(11, 19, 32, 0.9); border: 1.5px solid var(--color-gold); padding: 30px; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.5);">
                            <h3 class="font-serif" style="color: #ffffff; font-size: 22px; margin-bottom: 8px;">
                                <i class="fa-solid fa-feather-pointed" style="color: var(--color-gold);"></i> Synthesize & Publish Official Public Review
                            </h3>
                            <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 30px;">
                                Combine reviewer notes, adjust scores if necessary, write the final public verdict, and publish live to the website.
                            </p>

                            <form method="POST" action="admin.php?tab=reviewer-assessments">
                                <input type="hidden" name="action" value="publish_editorial_review">
                                <input type="hidden" name="business_id" value="<?php echo $synthesize_business['id']; ?>">
                                <input type="hidden" name="num_reviewers" value="<?php echo $num_subs; ?>">

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 20px; margin-bottom: 25px;">
                                    <div class="form-input-group">
                                        <label style="color: var(--color-gold); font-weight: 700;">Final Overall Score (1.0 - 10.0)</label>
                                        <input type="number" step="0.1" name="final_score" class="form-input-field" value="<?php echo $avg_final_score; ?>" required style="font-size: 18px; font-weight: 800; color: #f59e0b; background-color: #0b1320;">
                                        <small style="color: #9ca3af;">Auto-averaged from <?php echo $num_subs; ?> reviewers. Edit if needed.</small>
                                    </div>

                                    <div class="form-input-group">
                                        <label style="color: var(--color-gold); font-weight: 700;">Status Rating Badge</label>
                                         <select name="status_badge" class="form-input-field" style="background-color: #0b1320; color: #ffffff;">
                                            <option value="Spotlight Elite" <?php echo ($avg_final_score >= 9.5) ? 'selected' : ''; ?>>Spotlight Elite (9.5 - 10.0)</option>
                                            <option value="Outstanding" <?php echo ($avg_final_score >= 9.0 && $avg_final_score < 9.5) ? 'selected' : ''; ?>>Outstanding (9.0 - 9.4)</option>
                                            <option value="Highly Recommended" <?php echo ($avg_final_score >= 8.0 && $avg_final_score < 9.0) ? 'selected' : ''; ?>>Highly Recommended (8.0 - 8.9)</option>
                                            <option value="Recommended" <?php echo ($avg_final_score >= 7.0 && $avg_final_score < 8.0) ? 'selected' : ''; ?>>Recommended (7.0 - 7.9)</option>
                                            <option value="Fair" <?php echo ($avg_final_score >= 6.0 && $avg_final_score < 7.0) ? 'selected' : ''; ?>>Fair (6.0 - 6.9)</option>
                                            <option value="Mixed Experience" <?php echo ($avg_final_score >= 5.0 && $avg_final_score < 6.0) ? 'selected' : ''; ?>>Mixed Experience (5.0 - 5.9)</option>
                                            <option value="Needs Improvement" <?php echo ($avg_final_score < 5.0) ? 'selected' : ''; ?>>Needs Improvement (&lt; 5.0)</option>
                                        </select>
                                    </div>
                                </div>

                                <!-- COMBINED REVIEWER NOTES COLLAPSIBLE REFERENCE BOX -->
                                <div style="background-color: rgba(0,0,0,0.4); border: 1px solid rgba(197, 168, 128, 0.3); border-radius: 10px; padding: 18px; margin-bottom: 25px;">
                                    <div style="font-size: 12px; font-weight: 700; color: #c5a880; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between;">
                                        <span><i class="fa-solid fa-copy"></i> Combined Reviewer Descriptions Reference</span>
                                        <button type="button" onclick="navigator.clipboard.writeText(document.getElementById('combined-ref-text').innerText); alert('Reviewer notes copied to clipboard!');" style="background: rgba(197,168,128,0.2); border: 1px solid #c5a880; color: #c5a880; font-size: 11px; padding: 2px 8px; border-radius: 4px; cursor: pointer;">
                                            Copy All Notes
                                        </button>
                                    </div>
                                    <div id="combined-ref-text" style="font-size: 12px; color: #cbd5e1; line-height: 1.5; white-space: pre-line; max-height: 140px; overflow-y: auto;">
                                        <?php echo htmlspecialchars($combined_notes_text); ?>
                                    </div>
                                </div>

                                <div class="form-input-group" style="margin-bottom: 20px;">
                                    <label style="color: #ffffff; font-weight: 700;">Final Public Review Headline / Summary</label>
                                    <input type="text" name="summary" class="form-input-field" value="<?php echo htmlspecialchars($synthesize_business['name'] . " received a Spotlight Score of " . number_format($avg_final_score, 1) . "/10."); ?>" required>
                                </div>

                                <div class="form-input-group" style="margin-bottom: 30px;">
                                    <label style="color: #ffffff; font-weight: 700;">Final Public Verdict / Custom Description</label>
                                    <textarea name="content" rows="6" class="form-input-field" placeholder="Write the final official public review verdict synthesized from reviewer assessments..." required style="background-color: #0b1320; color: #ffffff; line-height: 1.6;"></textarea>
                                </div>

                                <h4 class="font-serif" style="color: #c5a880; font-size: 16px; margin-bottom: 15px;">Final Scorecard Breakdown Subscores (Averaged)</h4>
                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 15px; margin-bottom: 30px; background: rgba(0,0,0,0.2); padding: 20px; border-radius: 10px;">
                                    <?php if (!empty($biz_cat_questions)): ?>
                                        <?php foreach ($biz_cat_questions as $qIdx => $qItem): ?>
                                            <?php 
                                                $qText = $qItem['text'];
                                                $avgQVal = $question_averages[$qText] ?? null;
                                            ?>
                                            <div class="form-input-group" style="margin-bottom: 0;">
                                                <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;"><?php echo ($qIdx + 1) . '. ' . htmlspecialchars($qText); ?></label>
                                                <input type="text" name="cat_q_score[<?php echo htmlspecialchars($qText); ?>]" class="form-input-field" value="<?php echo $avgQVal !== null ? $avgQVal : 'N/A'; ?>" style="margin-bottom: 0;" oninput="validateScoreInput(this)">
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">First Impression</label>
                                            <input type="number" step="0.1" name="score_first_impression" class="form-input-field" value="<?php echo $avg_first_imp; ?>" style="margin-bottom: 0;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">Interior / Decor</label>
                                            <input type="number" step="0.1" name="score_interior" class="form-input-field" value="<?php echo $avg_interior; ?>" style="margin-bottom: 0;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">Service Quality</label>
                                            <input type="number" step="0.1" name="score_service" class="form-input-field" value="<?php echo $avg_service; ?>" style="margin-bottom: 0;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">Staff Behavior</label>
                                            <input type="number" step="0.1" name="score_staff" class="form-input-field" value="<?php echo $avg_staff; ?>" style="margin-bottom: 0;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">Price & Value</label>
                                            <input type="number" step="0.1" name="score_price" class="form-input-field" value="<?php echo $avg_price; ?>" style="margin-bottom: 0;">
                                        </div>
                                        <div>
                                            <label style="font-size: 11px; color: #9ca3af; display: block; margin-bottom: 4px;">Professionalism</label>
                                            <input type="number" step="0.1" name="score_professionalism" class="form-input-field" value="<?php echo $avg_prof; ?>" style="margin-bottom: 0;">
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <button type="submit" class="btn-gold" style="padding: 14px 30px; font-size: 15px; font-weight: 700; width: 100%; display: flex; align-items: center; justify-content: center; gap: 10px; background-color: #059669; border-color: #10b981; color: #ffffff;">
                                    <i class="fa-solid fa-paper-plane"></i> Publish Final Official Review to Website
                                </button>
                            </form>
                        </div>

                    <!-- VIEW MODE 2: MAIN EDITORIAL QUEUE LIST OF BUSINESSES AWAITING PUBLICATION -->
                    <?php else: ?>
                        <?php if (empty($editorial_queue_businesses)): ?>
                            <div style="background-color: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.15); border-radius: 12px; padding: 50px; text-align: center; color: var(--color-dark-text-muted);">
                                <i class="fa-solid fa-circle-check" style="font-size: 38px; color: #34d399; margin-bottom: 14px; display: block;"></i>
                                <h3 class="font-serif" style="color: #ffffff; margin-bottom: 6px;">Editorial Queue Empty</h3>
                                <p style="margin: 0; font-size: 14px;">No businesses are currently awaiting editorial synthesis or publication.</p>
                            </div>
                        <?php else: ?>
                            <div style="display: grid; gap: 20px;">
                                <?php foreach ($editorial_queue_businesses as $eqBiz): ?>
                                    <div style="background-color: rgba(11, 19, 32, 0.8); border: 1.5px solid rgba(197, 168, 128, 0.35); border-radius: 14px; padding: 24px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 20px;">
                                        <div>
                                            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 8px;">
                                                <h3 class="font-serif" style="color: #ffffff; font-size: 20px; margin: 0; font-weight: 700;"><?php echo htmlspecialchars($eqBiz['business_name']); ?></h3>
                                                <span style="background: rgba(197, 168, 128, 0.15); color: var(--color-gold); font-size: 11px; padding: 3px 10px; border-radius: 4px; font-weight: 700;">
                                                    <?php echo htmlspecialchars($eqBiz['business_category'] ?? 'Business'); ?>
                                                </span>
                                                <span style="background: rgba(234, 179, 8, 0.2); color: #facc15; border: 1px solid rgba(234, 179, 8, 0.4); font-size: 11px; padding: 3px 10px; border-radius: 4px; font-weight: 800; text-transform: uppercase;">
                                                    <?php echo $eqBiz['num_submissions']; ?> Reviewer Assessment<?php echo $eqBiz['num_submissions'] > 1 ? 's' : ''; ?>
                                                </span>
                                            </div>
                                            <div style="font-size: 13px; color: var(--color-dark-text-muted); display: flex; gap: 20px; align-items: center;">
                                                <span><i class="fa-solid fa-star text-gold"></i> Average Score: <strong style="color: #f59e0b; font-size: 15px;"><?php echo number_format($eqBiz['avg_score'], 1); ?> / 10</strong></span>
                                                <span><i class="fa-regular fa-clock"></i> Latest Submission: <?php echo date('M j, Y, g:i a', strtotime($eqBiz['latest_submission_date'])); ?></span>
                                            </div>
                                        </div>

                                        <div style="display: flex; align-items: center; gap: 10px;">
                                             <a href="admin.php?tab=reviewer-assessments&synthesize_biz_id=<?php echo $eqBiz['business_id']; ?>" class="btn-gold" style="padding: 12px 22px; font-size: 13px; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                                                 <i class="fa-solid fa-sliders"></i> Review & Synthesize Final Copy <i class="fa-solid fa-arrow-right"></i>
                                             </a>
                                             
                                             <form method="POST" action="admin.php?tab=reviewer-assessments" onsubmit="return confirm('Are you sure you want to permanently delete/purge all pending queue assessments for this business?');" style="margin: 0; display: inline-block;">
                                                 <input type="hidden" name="action" value="purge_editorial_queue_business">
                                                 <input type="hidden" name="business_id" value="<?php echo $eqBiz['business_id']; ?>">
                                                 <button type="submit" class="btn-outline" style="padding: 12px 14px; font-size: 14px; color: #fca5a5; border-color: rgba(239, 68, 68, 0.4); background: rgba(239, 68, 68, 0.1);" title="Purge & Delete Queue for this Business">
                                                     <i class="fa-solid fa-trash-can"></i>
                                                 </button>
                                             </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- TAB 6: MANAGE CATEGORIES & SCORING QUESTIONS (ADMIN ONLY) -->
                <?php if ($tab === 'manage-categories' && Auth::isAdmin()): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Category & Criteria Question Management</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 20px;">
                        Configure business categories and define custom scoring questions with optional guidance text.
                    </p>

                    <!-- REVIEW INTEGRITY SAFEGUARD BADGE -->
                    <div style="background: rgba(16, 185, 129, 0.1); border: 1px solid rgba(16, 185, 129, 0.3); padding: 14px 20px; border-radius: 10px; margin-bottom: 25px; color: #34d399; font-size: 12.5px; display: flex; align-items: center; gap: 12px;">
                        <i class="fa-solid fa-shield-halved" style="font-size: 22px; color: #10b981;"></i>
                        <div>
                            <strong>Review Protection Safeguard Active:</strong> Editing or deleting categories and scoring questions will not alter or remove any previously posted reviews. All published reviews permanently retain their original frozen scorecard snapshot.
                        </div>
                    </div>

                    <!-- ADD NEW CATEGORY FORM -->
                    <div style="background-color: rgba(255,255,255,0.03); border: 1px dashed rgba(255,255,255,0.15); border-radius: 12px; padding: 20px; margin-bottom: 30px;">
                        <h3 class="font-serif" style="color: #c5a880; font-size: 16px; margin-bottom: 12px;">Create New Business Category</h3>
                        <form method="POST" action="admin.php?tab=manage-categories" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: flex-end;">
                            <input type="hidden" name="action" value="save_category">
                            
                            <div style="flex: 1; min-width: 200px;">
                                <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Category Name</label>
                                <input type="text" name="category_name" class="form-input-field" placeholder="e.g. Spa & Wellness" required style="margin-bottom: 0;">
                            </div>

                            <div style="flex: 2; min-width: 240px;">
                                <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Description</label>
                                <input type="text" name="category_description" class="form-input-field" placeholder="e.g. Spas, massage parlors, and wellness centers" style="margin-bottom: 0;">
                            </div>

                            <div style="flex: 1; min-width: 160px;">
                                <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Custom Price (Optional)</label>
                                <input type="number" step="100" name="rereview_price" class="form-input-field" placeholder="Default: GTA$ <?php echo number_format($rereview_default_price); ?>" style="margin-bottom: 0;">
                            </div>

                            <button type="submit" class="btn-gold" style="padding: 10px 20px; font-size: 13px;">
                                <i class="fa-solid fa-plus"></i> Add Category
                            </button>
                        </form>
                    </div>

                    <!-- CATEGORIES & QUESTIONS ACCORDION LIST -->
                    <?php if (empty($categories_list)): ?>
                        <div style="background: rgba(11, 19, 32, 0.5); border: 1px dashed var(--color-dark-border); padding: 40px 20px; text-align: center; border-radius: 12px; margin-top: 15px;">
                            <i class="fa-solid fa-folder-open" style="font-size: 38px; color: var(--color-gold); margin-bottom: 12px; display: block;"></i>
                            <h3 class="font-serif" style="color: #ffffff; font-size: 18px; margin: 0 0 6px 0;">There are no categories here.</h3>
                            <p style="color: var(--color-dark-text-muted); font-size: 13px; margin: 0 0 20px 0;">You can create new custom categories from scratch using the form above.</p>
                            
                            <form method="POST" action="admin.php?tab=manage-categories" style="display: inline-block;">
                                <input type="hidden" name="action" value="restore_default_categories">
                                <button type="submit" class="btn-outline" style="padding: 8px 16px; font-size: 12px;">
                                    <i class="fa-solid fa-rotate-left"></i> Restore Default Template Categories
                                </button>
                            </form>
                        </div>
                    <?php else: ?>
                        <div style="display: flex; flex-direction: column; gap: 20px;">
                            <?php foreach ($categories_list as $cat): ?>
                                <?php 
                                    
                                    $cQuestions = array_filter($category_questions_all, function($q) use ($cat) {
                                        return $q['category_id'] == $cat['id'];
                                    });
                                ?>
                                <div style="background-color: rgba(255,255,255,0.04); border: 1.5px solid rgba(197, 168, 128, 0.25); border-radius: 14px; padding: 22px;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 15px; margin-bottom: 15px;">
                                        <div>
                                            <h3 class="font-serif" style="color: #ffffff; font-size: 18px; margin: 0 0 4px 0;">
                                                <i class="fa-solid fa-folder" style="color: #c5a880;"></i> <?php echo htmlspecialchars($cat['name']); ?>
                                            </h3>
                                            <p style="color: #9ca3af; font-size: 13px; margin: 0 0 6px 0;"><?php echo htmlspecialchars($cat['description']); ?></p>
                                            <div style="font-size: 11px; color: #34d399; font-weight: 600;">
                                                <i class="fa-solid fa-tag"></i> Re-Review Price: 
                                                <?php echo !empty($cat['rereview_price']) ? 'GTA$ ' . number_format($cat['rereview_price'], 2) . ' (Custom)' : 'GTA$ ' . number_format($rereview_default_price, 2) . ' (Global Default)'; ?>
                                            </div>
                                        </div>

                                        <form method="POST" action="admin.php?tab=manage-categories" onsubmit="return confirm('Are you sure you want to delete this category and its questions?');" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_category">
                                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                            <button type="submit" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 14px;" title="Delete Category">
                                                <i class="fa-solid fa-trash-can"></i> Delete
                                            </button>
                                        </form>
                                    </div>

                                    <!-- SCORING QUESTIONS LIST -->
                                    <h4 style="font-size: 12px; text-transform: uppercase; color: #c5a880; letter-spacing: 0.5px; margin-bottom: 10px;">Scoring Criteria & Questions (<?php echo count($cQuestions); ?> / 12 Max)</h4>
                                    
                                    <?php if (!empty($cQuestions)): ?>
                                        <div style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 15px;">
                                            <?php foreach ($cQuestions as $qItem): ?>
                                                <div style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); padding: 10px 14px; border-radius: 8px; display: flex; align-items: center; justify-content: space-between;">
                                                    <div>
                                                        <strong style="color: #ffffff; font-size: 13px;"><?php echo htmlspecialchars($qItem['question_text']); ?></strong>
                                                        <?php if (!empty($qItem['guidance'])): ?>
                                                            <div style="color: #9ca3af; font-size: 11px; font-style: italic; margin-top: 2px;">Guidance: <?php echo htmlspecialchars($qItem['guidance']); ?></div>
                                                        <?php endif; ?>
                                                    </div>

                                                    <form method="POST" action="admin.php?tab=manage-categories" style="display: inline;">
                                                        <input type="hidden" name="action" value="delete_category_question">
                                                        <input type="hidden" name="question_id" value="<?php echo $qItem['id']; ?>">
                                                        <button type="submit" style="background: none; border: none; color: #fca5a5; cursor: pointer; font-size: 12px;" title="Delete Question">
                                                            <i class="fa-solid fa-xmark"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- ADD QUESTION FORM TO THIS CATEGORY (Max 12 Enforced) -->
                                    <?php if (count($cQuestions) >= 12): ?>
                                        <div style="background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.3); color: #f87171; padding: 10px 14px; border-radius: 8px; font-size: 12px; display: flex; align-items: center; gap: 8px;">
                                            <i class="fa-solid fa-circle-info"></i> Maximum limit of 12 questions reached for this category.
                                        </div>
                                    <?php else: ?>
                                        <form method="POST" action="admin.php?tab=manage-categories" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; background: rgba(255,255,255,0.02); padding: 12px; border-radius: 8px;">
                                            <input type="hidden" name="action" value="add_category_question">
                                            <input type="hidden" name="category_id" value="<?php echo $cat['id']; ?>">
                                            
                                            <input type="text" name="question_text" class="form-input-field" placeholder="New Criterion Name (e.g. Audio Quality)" required style="flex: 2; min-width: 180px; margin-bottom: 0; padding: 6px 10px; font-size: 12px;">
                                            <input type="text" name="guidance" class="form-input-field" placeholder="Optional Guidance / Help text" style="flex: 2; min-width: 180px; margin-bottom: 0; padding: 6px 10px; font-size: 12px;">
                                            
                                            <button type="submit" class="btn-gold" style="padding: 6px 14px; font-size: 11px;">
                                                <i class="fa-solid fa-plus"></i> Add Question
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- TAB: COMMENT MODERATION & REPORTS (tab=manage-comments) -->
                <?php if ($tab === 'manage-comments' && Auth::isAdmin()): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Comment Moderation & User Reports</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 25px;">
                        Review reported citizen comments, manage public discussion locks, hide or restore individual comments, and mute policy violators.
                    </p>

                    <!-- PENDING REPORTS SECTION -->
                    <?php if (!empty($comment_reports_list)): ?>
                        <div style="background-color: rgba(239, 68, 68, 0.08); border: 1.5px solid rgba(239, 68, 68, 0.3); border-radius: 12px; padding: 22px; margin-bottom: 30px;">
                            <h3 class="font-serif" style="color: #f87171; font-size: 18px; margin: 0 0 15px 0; display: flex; align-items: center; gap: 8px;">
                                <i class="fa-solid fa-flag"></i> Reported Comments Queue (<?php echo count($comment_reports_list); ?>)
                            </h3>
                            <div style="display: flex; flex-direction: column; gap: 12px;">
                                <?php foreach ($comment_reports_list as $rep): ?>
                                    <div style="background: rgba(11, 19, 32, 0.8); border: 1px solid rgba(255,255,255,0.1); border-radius: 8px; padding: 15px; display: flex; justify-content: space-between; align-items: center; gap: 15px;">
                                        <div>
                                            <div style="font-size: 12px; color: #9ca3af; margin-bottom: 4px;">
                                                Reported by <strong style="color: #60a5fa;"><?php echo htmlspecialchars($rep['reporter_name'] ?? 'User'); ?></strong> on business <strong style="color: #ffffff;"><?php echo htmlspecialchars($rep['business_name'] ?? 'Directory'); ?></strong>:
                                            </div>
                                            <div style="font-size: 13px; color: #f87171; font-weight: 600; margin-bottom: 6px;">
                                                Reason: "<?php echo htmlspecialchars($rep['reason'] ?? 'Violation of community guidelines'); ?>"
                                            </div>
                                            <div style="font-size: 13px; background: rgba(0,0,0,0.3); padding: 8px 12px; border-radius: 6px; color: #e5e7eb; border-left: 3px solid #f59e0b;">
                                                "<?php echo htmlspecialchars($rep['comment_content'] ?? '[Deleted Comment]'); ?>" — <span style="font-size: 11px; color: #9ca3af;">by <?php echo htmlspecialchars($rep['comment_author'] ?? 'Anonymous'); ?></span>
                                            </div>
                                        </div>
                                        <div style="display: flex; gap: 8px;">
                                            <form method="POST" action="admin.php?tab=manage-comments">
                                                <input type="hidden" name="action" value="toggle_comment_status">
                                                <input type="hidden" name="comment_id" value="<?php echo $rep['comment_id']; ?>">
                                                <input type="hidden" name="status" value="hidden">
                                                <button type="submit" class="btn-gold" style="padding: 6px 12px; font-size: 11px; background-color: #dc2626; border-color: #ef4444;">
                                                    <i class="fa-solid fa-eye-slash"></i> Hide Comment
                                                </button>
                                            </form>
                                            <form method="POST" action="admin.php?tab=manage-comments">
                                                <input type="hidden" name="action" value="resolve_comment_report">
                                                <input type="hidden" name="report_id" value="<?php echo $rep['id']; ?>">
                                                <input type="hidden" name="resolution" value="dismissed">
                                                <button type="submit" class="btn-outline" style="padding: 6px 12px; font-size: 11px;">
                                                    Dismiss
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- ALL PUBLIC COMMENTS & REVIEWS MODERATION TABLE -->
                    <h3 class="font-serif" style="color: #c5a880; font-size: 18px; margin-bottom: 15px;">All Public Citizen Comments & Reviews</h3>
                    <?php if (empty($all_comments)): ?>
                        <p style="color: var(--color-dark-text-muted); font-size: 14px; text-align: center; padding: 40px 0;">No comments or public reviews have been posted yet.</p>
                    <?php else: ?>
                        <!-- DATE CALENDAR PICKER FILTER BAR -->
                        <div style="background-color: rgba(255,255,255,0.03); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 12px; padding: 18px 22px; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                            <form method="GET" action="admin.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap; margin: 0;">
                                <input type="hidden" name="tab" value="manage-comments">
                                
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fa-solid fa-calendar-days" style="color: #c5a880; font-size: 16px;"></i>
                                    <label style="font-size: 13px; color: #ffffff; font-weight: 600;">Filter Comments by Date:</label>
                                </div>

                                <input type="date" name="cmt_date" value="<?php echo htmlspecialchars($cmt_date_filter); ?>" onchange="this.form.submit()" style="padding: 8px 14px; font-size: 13px; background-color: #0b1320; border: 1.5px solid rgba(197, 168, 128, 0.4); color: #ffffff; border-radius: 6px; cursor: pointer;">

                                <?php if (!empty($cmt_date_filter)): ?>
                                    <a href="admin.php?tab=manage-comments" class="btn-outline" style="padding: 8px 16px; font-size: 12px; text-decoration: none; color: #9ca3af; border-color: rgba(255,255,255,0.2);">
                                        <i class="fa-solid fa-xmark"></i> Show All Dates
                                    </a>
                                <?php endif; ?>
                            </form>

                            <div style="font-size: 12px; color: #9ca3af;">
                                Showing <strong><?php echo count($comments_paged); ?></strong> of <strong><?php echo $total_comments_count; ?></strong> comment<?php echo $total_comments_count !== 1 ? 's' : ''; ?>
                            </div>
                        </div>

                        <div style="overflow-x: auto;">
                            <table class="admin-table" style="width: 100%; border-collapse: collapse; text-align: left; font-size: 13px; color: #e5e7eb;">
                                <thead>
                                    <tr style="border-bottom: 1px solid var(--color-dark-border); color: var(--color-gold);">
                                        <th style="padding: 12px;">ID</th>
                                        <th style="padding: 12px;">Type</th>
                                        <th style="padding: 12px;">Business</th>
                                        <th style="padding: 12px;">Author</th>
                                        <th style="padding: 12px;">Content / Review</th>
                                        <th style="padding: 12px;">Status</th>
                                        <th style="padding: 12px;">Date</th>
                                        <th style="padding: 12px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($comments_paged as $cmt): ?>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                            <td style="padding: 12px;">#<?php echo $cmt['id']; ?></td>
                                            <td style="padding: 12px;">
                                                <?php if (($cmt['source_type'] ?? '') === 'public_review'): ?>
                                                    <span style="background: rgba(197, 168, 128, 0.15); color: #c5a880; border: 1px solid rgba(197, 168, 128, 0.3); padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase;">Public Review</span>
                                                <?php else: ?>
                                                    <span style="background: rgba(96, 165, 250, 0.15); color: #60a5fa; border: 1px solid rgba(96, 165, 250, 0.3); padding: 2px 6px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase;">Comment</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 12px; font-weight: 700; color: #ffffff;">
                                                <?php echo htmlspecialchars($cmt['business_name'] ?? 'Business'); ?>
                                            </td>
                                            <td style="padding: 12px; color: #60a5fa; font-weight: 600;">
                                                <?php echo htmlspecialchars($cmt['author_username'] ?? 'Anonymous'); ?>
                                            </td>
                                            <td style="padding: 12px; max-width: 320px; color: #cbd5e1; font-size: 12px; line-height: 1.4;">
                                                <?php if (!empty($cmt['score'])): ?>
                                                    <span style="color: #c5a880; font-weight: 700; display: inline-block; margin-right: 6px;">★ <?php echo number_format($cmt['score'], 1); ?>/10</span>
                                                <?php endif; ?>
                                                <?php if (!empty($cmt['summary'])): ?>
                                                    <strong style="color: #ffffff;"><?php echo htmlspecialchars($cmt['summary']); ?>:</strong> 
                                                <?php endif; ?>
                                                <?php echo htmlspecialchars($cmt['content']); ?>
                                            </td>
                                            <td style="padding: 12px;">
                                                <?php if (($cmt['status'] ?? 'active') === 'hidden'): ?>
                                                    <span style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase;">Hidden</span>
                                                <?php else: ?>
                                                    <span style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700; text-transform: uppercase;">Active</span>
                                                <?php endif; ?>
                                            </td>
                                            <td style="padding: 12px; color: #9ca3af; font-size: 12px; white-space: nowrap;">
                                                <?php echo date('d/m/Y H:i', strtotime($cmt['created_at'])); ?>
                                            </td>
                                            <td style="padding: 12px;">
                                                <div style="display: flex; gap: 6px;">
                                                    <form method="POST" action="admin.php?tab=manage-comments" style="margin:0;">
                                                        <input type="hidden" name="action" value="toggle_comment_status">
                                                        <input type="hidden" name="comment_id" value="<?php echo $cmt['id']; ?>">
                                                        <input type="hidden" name="source_type" value="<?php echo htmlspecialchars($cmt['source_type'] ?? 'comment'); ?>">
                                                        <input type="hidden" name="status" value="<?php echo (($cmt['status'] ?? 'active') === 'hidden') ? 'active' : 'hidden'; ?>">
                                                        <button type="submit" class="btn-gold" style="padding: 4px 8px; font-size: 11px;">
                                                            <?php echo (($cmt['status'] ?? 'active') === 'hidden') ? 'Restore' : 'Hide'; ?>
                                                        </button>
                                                    </form>
                                                    <form method="POST" action="admin.php?tab=manage-comments" style="margin:0;" onsubmit="return confirm('Are you sure you want to permanently delete this post?');">
                                                        <input type="hidden" name="action" value="delete_comment">
                                                        <input type="hidden" name="comment_id" value="<?php echo $cmt['id']; ?>">
                                                        <input type="hidden" name="source_type" value="<?php echo htmlspecialchars($cmt['source_type'] ?? 'comment'); ?>">
                                                        <button type="submit" class="btn-outline" style="padding: 4px 8px; font-size: 11px; border-color: rgba(239,68,68,0.5); color: #f87171;">
                                                            Delete
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- 20-PER-PAGE PAGINATION (< 1 2 3 >) -->
                        <?php if ($total_cmt_pages > 1): ?>
                            <div style="display: flex; justify-content: center; align-items: center; gap: 8px; margin-top: 25px; flex-wrap: wrap;">
                                <?php if ($cmt_page > 1): ?>
                                    <a href="admin.php?tab=manage-comments&cmt_date=<?php echo urlencode($cmt_date_filter); ?>&cmt_page=<?php echo $cmt_page - 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">&lt;</a>
                                <?php endif; ?>

                                <?php for ($p = 1; $p <= $total_cmt_pages; $p++): ?>
                                    <a href="admin.php?tab=manage-comments&cmt_date=<?php echo urlencode($cmt_date_filter); ?>&cmt_page=<?php echo $p; ?>" style="padding: 8px 14px; background: <?php echo ($p === $cmt_page) ? 'var(--color-gold)' : 'rgba(197, 168, 128, 0.12)'; ?>; border: 1px solid rgba(197, 168, 128, 0.3); color: <?php echo ($p === $cmt_page) ? '#000' : '#c5a880'; ?>; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;"><?php echo $p; ?></a>
                                <?php endfor; ?>

                                <?php if ($cmt_page < $total_cmt_pages): ?>
                                    <a href="admin.php?tab=manage-comments&cmt_date=<?php echo urlencode($cmt_date_filter); ?>&cmt_page=<?php echo $cmt_page + 1; ?>" style="padding: 8px 14px; background: rgba(197, 168, 128, 0.12); border: 1px solid rgba(197, 168, 128, 0.3); color: #c5a880; border-radius: 6px; text-decoration: none; font-size: 13px; font-weight: 700;">&gt;</a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- TAB: SITE SETTINGS & CONFIGURABLE RULES (tab=site-settings) -->
                <?php if ($tab === 'site-settings' && Auth::isAdmin()): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Site Settings & Configurable Rules</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 25px;">
                        Manage rating bands, reviewer minimums, re-review cooldowns, default prices, and platform configuration.
                    </p>

                    <div style="background-color: rgba(255,255,255,0.03); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 14px; padding: 25px; max-width: 650px;">
                        <form method="POST" action="admin.php?tab=site-settings">
                            <input type="hidden" name="action" value="save_site_settings">
                            
                            <h3 class="font-serif" style="color: #c5a880; font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 8px;">
                                <i class="fa-solid fa-star-half-stroke"></i> Official Rating Bands & Scoring Guide
                            </h3>
                            <div style="background: rgba(0,0,0,0.3); border: 1px solid rgba(197, 168, 128, 0.2); border-radius: 10px; padding: 15px; margin-bottom: 25px;">
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">9.5 – 10.0</strong>
                                    <strong style="color: #ffffff;">Spotlight Elite</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Highest recognition tier.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">9.0 – 9.4</strong>
                                    <strong style="color: #ffffff;">Outstanding</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Excellent and award-contending.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">8.0 – 8.9</strong>
                                    <strong style="color: #ffffff;">Highly Recommended</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Strong public recommendation.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">7.0 – 7.9</strong>
                                    <strong style="color: #ffffff;">Recommended</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Good overall standard.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">6.0 – 6.9</strong>
                                    <strong style="color: #ffffff;">Fair</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Acceptable, but not yet premium.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; border-bottom: 1px solid rgba(255,255,255,0.06); font-size: 12px; align-items: center;">
                                    <strong style="color: #f59e0b;">5.0 – 5.9</strong>
                                    <strong style="color: #ffffff;">Mixed Experience</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Some strengths, some concerns.</span>
                                </div>
                                <div style="display: grid; grid-template-columns: 100px 180px 1fr; gap: 10px; padding: 8px 0; font-size: 12px; align-items: center;">
                                    <strong style="color: #ef4444;">Under 5.0</strong>
                                    <strong style="color: #ffffff;">Needs Improvement</strong>
                                    <span style="color: #9ca3af; font-size: 11px;">Clear rework required.</span>
                                </div>
                            </div>

                            <h3 class="font-serif" style="color: #c5a880; font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid rgba(255,255,255,0.1); padding-bottom: 8px;">
                                <i class="fa-solid fa-clock"></i> Re-Review & Reviewer Controls
                            </h3>
                            <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin-bottom: 25px;">
                                <div>
                                    <label style="font-size: 11px; color: #ffffff; font-weight: 700; display: block; margin-bottom: 6px;">Default Price (GTA$)</label>
                                    <input type="number" step="100" name="rereview_default_price" class="form-input-field" value="<?php echo htmlspecialchars($rereview_default_price); ?>" required>
                                </div>
                                <div>
                                    <label style="font-size: 11px; color: #ffffff; font-weight: 700; display: block; margin-bottom: 6px;">Cooldown Period (Days)</label>
                                    <input type="number" step="1" min="0" name="rereview_cooldown_days" class="form-input-field" value="<?php echo htmlspecialchars($rereview_cooldown_days); ?>" required>
                                </div>
                                <div>
                                    <label style="font-size: 11px; color: #fbbf24; font-weight: 700; display: block; margin-bottom: 6px;">Reviewer Visits Before Admin Notification</label>
                                    <input type="number" step="1" min="1" name="reviewer_visits_notification" class="form-input-field" value="<?php echo htmlspecialchars($reviewer_visits_notification); ?>" required>
                                    <small style="color: #9ca3af; font-size: 10px; display: block; margin-top: 4px;">Automated Admin alert when business receives X reviewer submissions.</small>
                                </div>
                            </div>

                            <button type="submit" class="btn-gold" style="padding: 12px 24px; font-size: 13px; width: 100%; justify-content: center;">
                                <i class="fa-solid fa-floppy-disk"></i> Save Site Configuration
                            </button>
                        </form>
                    </div>
                <?php endif; ?>

                <!-- TAB: AUDIT ACTIVITY LOGS (Admin view - Section 14.1) -->
                <?php if ($tab === 'audit-log' && Auth::isAdmin()): ?>
                    <h2 class="admin-section-title font-serif" style="color: white;">Administrative Audit History (14.1)</h2>
                    <p style="color: var(--color-dark-text-muted); font-size: 13px; margin-bottom: 25px;">
                        Complete audit log of acting admins, actions, affected records, details, and timestamps.
                    </p>

                    <?php if (empty($audit_logs)): ?>
                        <div style="background: rgba(11, 19, 32, 0.5); border: 1px dashed var(--color-dark-border); padding: 30px; text-align: center; border-radius: 10px; color: var(--color-dark-text-muted);">
                            <i class="fa-solid fa-shield-halved" style="font-size: 28px; margin-bottom: 10px; display: block; color: var(--color-gold);"></i>
                            No audit activity logged yet. System actions will be recorded here automatically.
                        </div>
                    <?php else: ?>
                        <div style="overflow-x: auto;">
                            <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 12px; color: #e5e7eb;">
                                <thead>
                                    <tr style="border-bottom: 1px solid var(--color-dark-border); color: var(--color-gold); text-transform: uppercase; font-size: 11px;">
                                        <th style="padding: 10px;">ID</th>
                                        <th style="padding: 10px;">Acting Admin</th>
                                        <th style="padding: 10px;">Action Type</th>
                                        <th style="padding: 10px;">Affected Record</th>
                                        <th style="padding: 10px;">Reason / Details</th>
                                        <th style="padding: 10px;">Timestamp</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($audit_logs_paged as $log): ?>
                                        <tr style="border-bottom: 1px solid rgba(255,255,255,0.05);">
                                            <td style="padding: 10px; font-weight: 700;">#<?php echo $log['id']; ?></td>
                                            <td style="padding: 10px; font-weight: 700; color: #60a5fa;">
                                                <?php echo htmlspecialchars($log['user_name'] ?? 'System'); ?>
                                            </td>
                                            <td style="padding: 10px; font-weight: 700; color: var(--color-gold);">
                                                <?php echo htmlspecialchars($log['action']); ?>
                                            </td>
                                            <td style="padding: 10px; color: #ffffff; font-weight: 600;">
                                                <?php echo htmlspecialchars($log['affected_record'] ?? 'System Record'); ?>
                                            </td>
                                            <td style="padding: 10px; color: var(--color-dark-text-muted);">
                                                <?php echo htmlspecialchars(!empty($log['reason']) ? $log['reason'] : ($log['details'] ?? '')); ?>
                                            </td>
                                            <td style="padding: 10px; color: var(--color-dark-text-muted); font-size: 11px; white-space: nowrap;">
                                                <?php echo date('M j, Y H:i', strtotime($log['created_at'])); ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Bottom Center Pagination Controls (< 1 2 3 >) -->
                        <?php if ($audit_total_pages > 1): ?>
                            <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 30px;">
                                <!-- Previous Arrow -->
                                <?php if ($audit_page > 1): ?>
                                    <a href="admin.php?tab=audit-log&audit_page=<?php echo $audit_page - 1; ?>" style="padding: 6px 12px; font-size: 13px; font-weight: 700; border-radius: 6px; text-decoration: none; border: 1px solid var(--color-dark-border); background-color: #070c14; color: #ffffff;" title="Previous Page">
                                        &lt;
                                    </a>
                                <?php else: ?>
                                    <span style="padding: 6px 12px; font-size: 13px; font-weight: 700; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08); background-color: rgba(255,255,255,0.03); color: #4b5563; cursor: not-allowed;">
                                        &lt;
                                    </span>
                                <?php endif; ?>

                                <!-- Page Numbers -->
                                <?php for ($ap = 1; $ap <= $audit_total_pages; $ap++): ?>
                                    <a href="admin.php?tab=audit-log&audit_page=<?php echo $ap; ?>" style="padding: 6px 14px; font-size: 13px; font-weight: 700; border-radius: 6px; text-decoration: none; border: 1px solid <?php echo ($ap == $audit_page) ? 'var(--color-gold)' : 'var(--color-dark-border)'; ?>; background-color: <?php echo ($ap == $audit_page) ? 'var(--color-gold)' : '#070c14'; ?>; color: <?php echo ($ap == $audit_page) ? '#0b1320' : '#ffffff'; ?>;">
                                        <?php echo $ap; ?>
                                    </a>
                                <?php endfor; ?>

                                <!-- Next Arrow -->
                                <?php if ($audit_page < $audit_total_pages): ?>
                                    <a href="admin.php?tab=audit-log&audit_page=<?php echo $audit_page + 1; ?>" style="padding: 6px 12px; font-size: 13px; font-weight: 700; border-radius: 6px; text-decoration: none; border: 1px solid var(--color-dark-border); background-color: #070c14; color: #ffffff;" title="Next Page">
                                        &gt;
                                    </a>
                                <?php else: ?>
                                    <span style="padding: 6px 12px; font-size: 13px; font-weight: 700; border-radius: 6px; border: 1px solid rgba(255,255,255,0.08); background-color: rgba(255,255,255,0.03); color: #4b5563; cursor: not-allowed;">
                                        &gt;
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                <?php endif; ?>

            </div>

        </div>
    </div>

<!-- INSPECTION MODAL POPUP -->
<div id="assessmentModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; width: 100%; max-width: 680px; max-height: 90vh; overflow-y: auto; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); position: relative; color: white;">
        <button onclick="closeAssessmentModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 22px; cursor: pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <span id="modalBizName" style="color: #c5a880; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px;"></span>
            <span style="background: rgba(245, 158, 11, 0.2); color: #fbbf24; border: 1px solid rgba(245, 158, 11, 0.4); padding: 2px 8px; border-radius: 4px; font-size: 10px; font-weight: 700;">PENDING DRAFT</span>
        </div>

        <h2 id="modalSummary" class="font-serif" style="font-size: 22px; margin-bottom: 12px; color: #ffffff;"></h2>

        <div style="display: flex; align-items: center; gap: 20px; padding-bottom: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; font-size: 14px;">
            <span style="color: #f59e0b; font-size: 20px; font-weight: 800;">
                <i class="fa-solid fa-star"></i> <span id="modalOverallScore"></span> / 10
            </span>
            <span style="color: #9ca3af; font-size: 13px;">
                Reviewer: <strong id="modalAuthor" style="color: #ffffff;"></strong>
            </span>
        </div>

        <!-- SCORE BREAKDOWN GRID -->
        <h4 style="font-size: 13px; text-transform: uppercase; color: #c5a880; letter-spacing: 0.5px; margin-bottom: 12px;">Subscores Breakdown</h4>
        <div id="modalScoresGrid" style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 25px; background: rgba(255,255,255,0.03); padding: 15px; border-radius: 8px;"></div>

        <!-- FULL CONTENT BODY -->
        <h4 style="font-size: 13px; text-transform: uppercase; color: #c5a880; letter-spacing: 0.5px; margin-bottom: 8px;">Detailed Review Body</h4>
        <div id="modalContentBody" style="background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.08); border-radius: 8px; padding: 16px; font-size: 14px; line-height: 1.6; color: #cbd5e1; margin-bottom: 25px; white-space: pre-wrap;"></div>

        <!-- UPLOADED GALLERY IMAGES PREVIEW -->
        <h4 style="font-size: 13px; text-transform: uppercase; color: #c5a880; letter-spacing: 0.5px; margin-bottom: 8px;"><i class="fa-solid fa-images"></i> Uploaded Gallery Images</h4>
        <div id="modalGalleryGrid" style="display: flex; gap: 10px; flex-wrap: wrap; margin-bottom: 25px; background: rgba(255,255,255,0.03); padding: 12px; border-radius: 8px; border: 1px solid rgba(255,255,255,0.08);"></div>

        <!-- ACTION BUTTONS INSIDE MODAL (Only shown for pending reviewer drafts) -->
        <?php if (Auth::isAdmin()): ?>
            <div id="modalActionsBox" style="display: flex; gap: 15px;">
                <form method="POST" action="admin.php?tab=reviewer-assessments" onsubmit="return confirm('Are you sure you want to DENY and DELETE this reviewer assessment draft?');" style="width: 100%;">
                    <input type="hidden" name="action" value="deny_reviewer_assessment">
                    <input type="hidden" id="modalDenyRevId" name="review_id" value="">
                    <button type="submit" style="width: 100%; padding: 12px; font-size: 13px; font-weight: 700; background: rgba(197, 168, 128, 0.12); border: 1.5px solid var(--color-gold); color: var(--color-gold); border-radius: 8px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.2s;" onmouseover="this.style.background='rgba(197, 168, 128, 0.25)'" onmouseout="this.style.background='rgba(197, 168, 128, 0.12)'">
                        <i class="fa-solid fa-trash-can"></i> Deny & Reject Assessment
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php
    
    $stmtAllHist = $db->query("SELECT r.*, b.name as business_name, b.slug as business_slug FROM reviews r INNER JOIN businesses b ON r.business_id = b.id WHERE r.review_type = 'official' ORDER BY r.version_number DESC, r.created_at DESC");
    $allHistRows = $stmtAllHist->fetchAll();
    $histMapJS = [];
    foreach ($allHistRows as $hr) {
        $histMapJS[$hr['business_id']][] = $hr;
    }
?>
<script>
    var globalReviewHistoryMap = <?php echo json_encode($histMapJS); ?>;
</script>

<!-- BUSINESS REVIEW HISTORY MODAL POPUP -->
<div id="reviewHistoryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; width: 100%; max-width: 720px; max-height: 90vh; overflow-y: auto; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); position: relative; color: white;">
        <button onclick="closeReviewHistoryModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 22px; cursor: pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px;">
            <i class="fa-solid fa-clock-rotate-left" style="color: #c5a880; font-size: 18px;"></i>
            <h2 id="historyBizTitle" class="font-serif" style="font-size: 22px; margin: 0; color: #ffffff;">Review History</h2>
        </div>
        <p style="color: #9ca3af; font-size: 13px; margin-bottom: 25px;">
            Manage and inspect all past official review editions for this business. You can preview editions, delete old entries, or promote a past edition to set it as the active live review on the website.
        </p>

        <div id="historyEntriesList" style="display: flex; flex-direction: column; gap: 14px;">
            <!-- Rendered by JS -->
        </div>
    </div>
</div>

<script>
function openReviewHistoryModal(bizId, bizName) {
    document.getElementById('historyBizTitle').innerText = 'Review History for ' + bizName;
    var listContainer = document.getElementById('historyEntriesList');
    var entries = globalReviewHistoryMap[bizId] || [];

    if (entries.length === 0) {
        listContainer.innerHTML = '<p style="color: #9ca3af; font-size: 14px; text-align: center; padding: 20px 0;">No official review editions have been saved for this business yet.</p>';
    } else {
        var html = '';
        entries.forEach(function(r, index) {
            var isLive = (r.status === 'published');
            var statusLabel = isLive ? '<span style="background: rgba(16, 185, 129, 0.2); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.4); padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 700;">LIVE OFFICIAL</span>' :
                              (r.status === 'unpublished' ? '<span style="background: rgba(239, 68, 68, 0.2); color: #f87171; border: 1px solid rgba(239, 68, 68, 0.4); padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 700;">UNPUBLISHED</span>' :
                              '<span style="background: rgba(107, 114, 128, 0.2); color: #9ca3af; border: 1px solid rgba(107, 114, 128, 0.4); padding: 3px 8px; border-radius: 4px; font-size: 10px; font-weight: 700;">ARCHIVED v' + (r.version_number || 1) + '</span>');
            
            var scoreVal = parseFloat(r.score).toFixed(1);

            html += `
                <div style="background: rgba(255,255,255,0.03); border: 1px solid ${isLive ? '#10b981' : 'rgba(255,255,255,0.08)'}; padding: 18px 22px; border-radius: 12px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px;">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 44px; height: 44px; border-radius: 50%; background: #0b1320; border: 1.5px solid #c5a880; color: #c5a880; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 14px;">
                            v${r.version_number || 1}
                        </div>
                        <div>
                            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 4px;">
                                <strong style="color: #ffffff; font-size: 15px;">${r.summary}</strong>
                                ${statusLabel}
                            </div>
                            <div style="font-size: 12px; color: #9ca3af;">
                                Date: ${r.review_date || 'N/A'} • Score: <strong style="color: #fbbf24;">${scoreVal} / 10</strong> (${r.status_badge || 'Standard'})
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 12px;">
                        <!-- Inspect Past Version Modal Trigger (Pop-up inside Pop-up) -->
                        <button type="button" onclick="inspectHistoryVersionIndex(${bizId}, ${index})" style="background: none; border: none; color: #60a5fa; cursor: pointer; font-size: 15px; padding: 0;" title="Inspect Full Details of Edition v${r.version_number}">
                            <i class="fa-solid fa-desktop"></i>
                        </button>

                        <!-- Promote / Swap Version to Live -->
                        ${!isLive ? `
                            <form method="POST" action="admin.php?tab=manage-businesses" style="display: inline;" onsubmit="return confirm('Promote edition v${r.version_number} to be the LIVE official review on the website?');">
                                <input type="hidden" name="action" value="set_active_review_version">
                                <input type="hidden" name="review_id" value="${r.id}">
                                <input type="hidden" name="business_id" value="${bizId}">
                                <button type="submit" style="background: none; border: none; color: #fbbf24; cursor: pointer; font-size: 15px; padding: 0;" title="Set as Live Official Review (Swap)">
                                    <i class="fa-solid fa-star"></i>
                                </button>
                            </form>
                        ` : ''}

                        <!-- Delete Version -->
                        <form method="POST" action="admin.php?tab=manage-businesses" style="display: inline;" onsubmit="return confirm('Are you sure you want to permanently delete review edition v${r.version_number}?');">
                            <input type="hidden" name="action" value="delete_review_version">
                            <input type="hidden" name="review_id" value="${r.id}">
                            <button type="submit" style="background: none; border: none; color: #f87171; cursor: pointer; font-size: 15px; padding: 0;" title="Delete this version">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            `;
        });
        listContainer.innerHTML = html;
    }
    document.getElementById('reviewHistoryModal').style.display = 'flex';
}

var isViewingHistoryDetail = false;

function inspectHistoryVersionIndex(bizId, index) {
    var entries = globalReviewHistoryMap[bizId] || [];
    if (entries[index]) {
        document.getElementById('reviewHistoryModal').style.display = 'none';
        isViewingHistoryDetail = true;
        openAssessmentModal(entries[index]);
    }
}

function closeReviewHistoryModal() {
    document.getElementById('reviewHistoryModal').style.display = 'none';
}

function escapeHtml(text) {
    if (!text) return '';
    return text.toString().replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;").replace(/'/g, "&#039;");
}

function openAssessmentModal(data) {
    try {
        if (!data) return;
        document.getElementById('modalBizName').innerText = (data.business_name ? data.business_name + ' (v' + (data.version_number || 1) + ')' : 'Business Review Edition');
        document.getElementById('modalSummary').innerText = data.summary || '';
        document.getElementById('modalOverallScore').innerText = (parseFloat(data.score) || 0).toFixed(1);
        document.getElementById('modalAuthor').innerText = data.reviewer_alias || 'Anonymous Inspector';
        document.getElementById('modalContentBody').innerText = data.content || '';

        if (document.getElementById('modalDenyRevId')) {
            document.getElementById('modalDenyRevId').value = data.id || '';
        }
        if (document.getElementById('modalApproveRevId')) {
            document.getElementById('modalApproveRevId').value = data.id || '';
        }

        var actionsBox = document.getElementById('modalActionsBox');
        if (actionsBox) {
            if (data.status === 'pending_approval') {
                actionsBox.style.display = 'flex';
            } else {
                actionsBox.style.display = 'none';
            }
        }

        // Build subscores breakdown
        let scoresHtml = '';
        let parsedScores = [];

        if (data.question_scores) {
            try {
                let qMap = typeof data.question_scores === 'string' ? JSON.parse(data.question_scores) : data.question_scores;
                if (qMap && typeof qMap === 'object') {
                    Object.keys(qMap).forEach(key => {
                        parsedScores.push({ label: key, val: qMap[key] });
                    });
                }
            } catch(e) {}
        }

        if (parsedScores.length === 0) {
            // Fallback to legacy fields
            const legacyScores = [
                { label: 'First Impression', val: data.score_first_impression },
                { label: 'Interior & Atmosphere', val: data.score_interior },
                { label: 'Service Quality', val: data.score_service },
                { label: 'Staff & Reception', val: data.score_staff },
                { label: 'Pricing & Value', val: data.score_price },
                { label: 'Professionalism', val: data.score_professionalism }
            ];
            if (data.custom_cat1_name) legacyScores.push({ label: data.custom_cat1_name, val: data.custom_cat1_score });
            if (data.custom_cat2_name) legacyScores.push({ label: data.custom_cat2_name, val: data.custom_cat2_score });
            if (data.custom_cat3_name) legacyScores.push({ label: data.custom_cat3_name, val: data.custom_cat3_score });

            parsedScores = legacyScores;
        }

        parsedScores.forEach(s => {
            if (s.val !== null && s.val !== undefined && s.val !== '') {
                let isNA = (s.val === 'N/A' || s.val === 'NA');
                let displayVal = isNA ? '<span style="color: #9ca3af; font-weight: 700;">N/A</span>' : `<strong style="color: #fbbf24;">${parseFloat(s.val).toFixed(1)} / 10</strong>`;
                scoresHtml += `
                    <div style="font-size: 12px; display: flex; justify-content: space-between; padding: 6px 0; border-bottom: 1px dashed rgba(255,255,255,0.08);">
                        <span style="color: #cbd5e1; font-weight: 600;">${escapeHtml(s.label)}:</span>
                        ${displayVal}
                    </div>
                `;
            }
        });

        document.getElementById('modalScoresGrid').innerHTML = scoresHtml || '<div style="color: #9ca3af; font-size: 12px;">No subscores recorded.</div>';

        var gGrid = document.getElementById('modalGalleryGrid');
        if (gGrid) {
            gGrid.innerHTML = '';
            var gImgs = [];
            if (data.gallery_images) {
                try {
                    gImgs = typeof data.gallery_images === 'string' ? JSON.parse(data.gallery_images) : data.gallery_images;
                } catch(e) {}
            }
            if (Array.isArray(gImgs) && gImgs.length > 0) {
                var gHtml = '';
                gImgs.forEach(function(gUrl) {
                    if (gUrl && gUrl.trim() !== '') {
                        gHtml += '<div style="background: rgba(255,255,255,0.04); border: 1px solid rgba(197, 168, 128, 0.3); border-radius: 8px; padding: 10px 14px; margin-bottom: 8px; display: flex; align-items: center; justify-content: space-between; gap: 12px;"><div style="display: flex; align-items: center; gap: 12px; min-width: 0;"><img src="' + escapeHtml(gUrl) + '" referrerpolicy="no-referrer" style="width: 55px; height: 55px; object-fit: cover; border-radius: 6px; border: 1.5px solid #c5a880; flex-shrink: 0;"><a href="' + escapeHtml(gUrl) + '" target="_blank" style="color: #93c5fd; font-size: 12px; text-decoration: none; word-break: break-all; font-weight: 500;" title="' + escapeHtml(gUrl) + '"><i class="fa-solid fa-link" style="margin-right: 4px; color: #fbbf24;"></i> ' + escapeHtml(gUrl) + '</a></div><a href="' + escapeHtml(gUrl) + '" target="_blank" style="background: rgba(197, 168, 128, 0.15); color: #c5a880; border: 1px solid #c5a880; padding: 5px 12px; border-radius: 6px; font-size: 11px; text-decoration: none; white-space: nowrap; font-weight: 700;"><i class="fa-solid fa-up-right-from-square"></i> Open Link</a></div>';
                    }
                });
                gGrid.innerHTML = gHtml || '<span style="color: #9ca3af; font-size: 12px;">No gallery images uploaded for this review.</span>';
            } else {
                gGrid.innerHTML = '<span style="color: #9ca3af; font-size: 12px;">No gallery images uploaded for this review.</span>';
            }
        }
    } catch(err) {
        console.error("Error in openAssessmentModal:", err);
    }

    document.getElementById('assessmentModal').style.display = 'flex';
}

function closeAssessmentModal() {
    document.getElementById('assessmentModal').style.display = 'none';
    if (isViewingHistoryDetail) {
        isViewingHistoryDetail = false;
        document.getElementById('reviewHistoryModal').style.display = 'flex';
    }
}

function validateScoreInput(input) {
    var val = input.value.trim();
    if (val.toUpperCase() === 'N/A' || val.toUpperCase() === 'NA') {
        return;
    }
    // Remove all non-numeric and non-dot characters (blocks letters like sfjagjajka)
    var cleaned = val.replace(/[^0-9.]/g, '');
    var parts = cleaned.split('.');
    if (parts.length > 2) {
        cleaned = parts[0] + '.' + parts.slice(1).join('');
    }
    input.value = cleaned;
}

function toggleNAScore(fieldId) {
    var field = document.getElementById(fieldId);
    if (!field) return;
    if (field.value.trim().toUpperCase() === 'N/A' || field.value.trim().toUpperCase() === 'NA') {
        field.value = '';
    } else {
        field.value = 'N/A';
    }
}

function toggleUserChars(rowId, btn) {
    var row = document.getElementById(rowId);
    if (!row) return;
    var icon = btn ? btn.querySelector('.toggle-icon') : null;
    if (row.style.display === 'none' || row.style.display === '') {
        row.style.display = 'table-row';
        if (icon) icon.style.transform = 'rotate(180deg)';
    } else {
        row.style.display = 'none';
        if (icon) icon.style.transform = 'rotate(0deg)';
    }
}
</script>

<!-- EDIT BUSINESS IMAGES MODAL -->
<div id="editImagesModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; width: 100%; max-width: 500px; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); position: relative; color: white;">
        <button onclick="closeEditImagesModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 22px; cursor: pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h3 class="font-serif" style="font-size: 20px; color: #c5a880; margin-bottom: 20px;">
            <i class="fa-solid fa-image"></i> Change Business Images
        </h3>

        <form method="POST" action="admin.php?tab=manage-businesses">
            <input type="hidden" name="action" value="update_business_details">
            <input type="hidden" id="editImgBizId" name="business_id" value="">

            <div class="form-input-group" style="margin-bottom: 15px;">
                <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Logo Image Web URL or Path</label>
                <input type="text" id="editImgLogoUrl" name="logo_url" class="form-input-field" placeholder="https://i.ibb.co/logo.png or assets/logo.png">
            </div>

            <div class="form-input-group" style="margin-bottom: 25px;">
                <label style="font-size: 12px; color: #ffffff; display: block; margin-bottom: 4px;">Cover Header Image Web URL or Path</label>
                <input type="text" id="editImgCoverUrl" name="cover_url" class="form-input-field" placeholder="https://i.ibb.co/cover.jpg or assets/cover.jpg">
            </div>

            <button type="submit" class="btn-gold" style="width: 100%; padding: 12px; font-size: 14px; font-weight: 700;">
                <i class="fa-solid fa-floppy-disk"></i> Save Image Changes
            </button>
        </form>
    </div>
</div>

<script>
function openEditImagesModal(id, logo, cover) {
    document.getElementById('editImgBizId').value = id;
    document.getElementById('editImgLogoUrl').value = logo || '';
    document.getElementById('editImgCoverUrl').value = cover || '';
    document.getElementById('editImagesModal').style.display = 'flex';
}
function closeEditImagesModal() {
    document.getElementById('editImagesModal').style.display = 'none';
}
</script>

<!-- VIEW GALLERY IMAGES MODAL -->
<div id="viewGalleryModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.85); backdrop-filter: blur(6px); z-index: 99999; align-items: center; justify-content: center; padding: 20px; box-sizing: border-box;">
    <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; width: 100%; max-width: 600px; padding: 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.8); position: relative; color: white;">
        <button onclick="closeViewGalleryModal()" style="position: absolute; top: 20px; right: 20px; background: none; border: none; color: #9ca3af; font-size: 22px; cursor: pointer;">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <h3 class="font-serif" style="font-size: 20px; color: #c5a880; margin-bottom: 4px;">
            <i class="fa-solid fa-images"></i> Review Photo Gallery Images
        </h3>
        <p id="viewGalleryBizTitle" style="font-size: 12.5px; color: #9ca3af; margin: 0 0 20px 0;"></p>

        <div id="viewGalleryListContainer" style="max-height: 380px; overflow-y: auto;"></div>
    </div>
</div>

<script>
function openViewGalleryModal(id, bizName, galleryJson) {
    document.getElementById('viewGalleryBizTitle').innerText = 'Viewing gallery photos for: ' + bizName;
    var container = document.getElementById('viewGalleryListContainer');
    container.innerHTML = '';

    var imgs = [];
    if (galleryJson) {
        try {
            imgs = typeof galleryJson === 'string' ? JSON.parse(galleryJson) : galleryJson;
        } catch(e) {}
    }

    if (Array.isArray(imgs) && imgs.length > 0) {
        var html = '';
        imgs.forEach(function(url) {
            if (url && url.trim() !== '') {
                html += '<div style="background: rgba(255,255,255,0.04); border: 1px solid rgba(197, 168, 128, 0.3); border-radius: 8px; padding: 10px 14px; margin-bottom: 10px; display: flex; align-items: center; justify-content: space-between; gap: 12px;">' +
                        '<div style="display: flex; align-items: center; gap: 12px; min-width: 0;">' +
                        '<img src="' + escapeHtml(url) + '" referrerpolicy="no-referrer" style="width: 55px; height: 55px; object-fit: cover; border-radius: 6px; border: 1.5px solid #c5a880; flex-shrink: 0;">' +
                        '<a href="' + escapeHtml(url) + '" target="_blank" style="color: #93c5fd; font-size: 12px; text-decoration: none; word-break: break-all; font-weight: 500;" title="' + escapeHtml(url) + '"><i class="fa-solid fa-link" style="margin-right: 4px; color: #fbbf24;"></i> ' + escapeHtml(url) + '</a>' +
                        '</div>' +
                        '<a href="' + escapeHtml(url) + '" target="_blank" style="background: rgba(197, 168, 128, 0.15); color: #c5a880; border: 1px solid #c5a880; padding: 5px 12px; border-radius: 6px; font-size: 11px; text-decoration: none; white-space: nowrap; font-weight: 700;"><i class="fa-solid fa-up-right-from-square"></i> Open Link</a>' +
                        '</div>';
            }
        });
        container.innerHTML = html || '<div style="color: #9ca3af; font-size: 13px; text-align: center; padding: 20px;">No gallery images uploaded for this business review yet.</div>';
    } else {
        container.innerHTML = '<div style="color: #9ca3af; font-size: 13px; text-align: center; padding: 20px;">No gallery images uploaded for this business review yet.</div>';
    }

    document.getElementById('viewGalleryModal').style.display = 'flex';
}

function closeViewGalleryModal() {
    document.getElementById('viewGalleryModal').style.display = 'none';
}
</script>

<?php require_once __DIR__ . '/footer.php'; 
} catch (Throwable $t) {
    echo "<div style='background:#070c14; color:#fca5a5; padding:30px; border:1px solid #dc2626; margin:20px; border-radius:10px; font-family:sans-serif;'>";
    echo "<h2 style='color:#ffffff; font-size:20px;'>Admin Panel Diagnostic Details</h2>";
    echo "<p><strong>Error Message:</strong> " . htmlspecialchars($t->getMessage()) . "</p>";
    echo "<p><strong>File:</strong> " . htmlspecialchars($t->getFile()) . " (Line " . $t->getLine() . ")</p>";
    echo "</div>";
}
?>
