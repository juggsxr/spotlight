<?php

$page_title = "Our Official Reviews";
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/database.php';

$db = Database::getConnection();

$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$category = isset($_GET['cat']) ? trim($_GET['cat']) : '';
$rating = isset($_GET['rating']) ? trim($_GET['rating']) : '';
$sort = isset($_GET['sort']) ? trim($_GET['sort']) : 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 6;
$offset = ($page - 1) * $per_page;

$categories_list = [];
try {
    $categories_list = $db->query("SELECT name FROM categories WHERE status = 'Active' ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {}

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
        $where_clauses[] = "r.score >= 9.0";
    } elseif ($rating === 'recommended') {
        $where_clauses[] = "r.score >= 8.0 AND r.score < 9.0";
    } elseif ($rating === 'passable') {
        $where_clauses[] = "r.score >= 6.0 AND r.score < 8.0";
    } elseif ($rating === 'not_recommended') {
        $where_clauses[] = "r.score < 6.0";
    }
}

$where_sql = implode(' AND ', $where_clauses);

$order_sql = "r.created_at DESC";
if ($sort === 'highest_score') {
    $order_sql = "r.score DESC, r.created_at DESC";
} elseif ($sort === 'lowest_score') {
    $order_sql = "r.score ASC, r.created_at DESC";
} elseif ($sort === 'name_asc') {
    $order_sql = "b.name ASC";
}

$count_query = "SELECT COUNT(*) FROM businesses b 
                INNER JOIN reviews r ON r.id = (
                    SELECT r2.id FROM reviews r2 
                    WHERE r2.business_id = b.id AND r2.review_type = 'official' AND (r2.status = 'published' OR r2.status IS NULL)
                    ORDER BY r2.version_number DESC, r2.created_at DESC LIMIT 1
                )
                WHERE {$where_sql}";

$stmtCount = $db->prepare($count_query);
$stmtCount->execute($params);
$total_items = intval($stmtCount->fetchColumn() ?: 0);
$total_pages = max(1, ceil($total_items / $per_page));

$query = "SELECT b.id, b.name, b.slug, b.category, r.score, r.status_badge, b.logo_url, r.created_at, r.review_type 
          FROM businesses b 
          INNER JOIN reviews r ON r.id = (
              SELECT r2.id FROM reviews r2 
              WHERE r2.business_id = b.id AND r2.review_type = 'official' AND (r2.status = 'published' OR r2.status IS NULL)
              ORDER BY r2.version_number DESC, r2.created_at DESC LIMIT 1
          )
          WHERE {$where_sql} 
          ORDER BY {$order_sql} 
          LIMIT {$per_page} OFFSET {$offset}";

$stmt = $db->prepare($query);
$stmt->execute($params);
$reviews = $stmt->fetchAll();
?>

<section class="section-creamy" style="min-height: 75vh; padding-bottom: 60px;">
    <div class="container" style="max-width: 960px;">
        <p class="section-subtitle-center" style="margin-top: 20px;">Review Register</p>
        <h1 class="section-title-center font-serif" style="margin-bottom: 30px;">Our Official Reviews</h1>

        <!-- PROMINENT SEARCH & FILTER CONTROL BAR CARD (POINT 11) -->
        <div style="background-color: #0d1526; border: 1.5px solid #c5a880; border-radius: 16px; padding: 25px 30px; margin-bottom: 35px; box-shadow: 0 10px 30px rgba(0,0,0,0.25);">
            <form method="GET" action="oureviews.php" style="margin: 0;">
                
                <!-- ROW 1: SEARCH INPUT -->
                <div style="display: flex; gap: 12px; margin-bottom: 20px;">
                    <div style="position: relative; flex: 1;">
                        <i class="fa-solid fa-magnifying-glass" style="position: absolute; left: 16px; top: 50%; transform: translateY(-50%); color: #c5a880; font-size: 16px;"></i>
                        <input type="text" name="q" value="<?php echo htmlspecialchars($search); ?>" placeholder="Search business by name..." class="form-input-field" style="padding-left: 46px; height: 48px; font-size: 15px; margin-bottom: 0; background: rgba(255,255,255,0.05); color: #ffffff; border-color: rgba(197, 168, 128, 0.4);">
                    </div>
                    <button type="submit" class="btn-gold" style="height: 48px; padding: 0 26px; font-size: 14px; font-weight: 700;">
                        <i class="fa-solid fa-search"></i> Search
                    </button>
                    <?php if (!empty($search) || !empty($category) || !empty($rating) || $sort !== 'newest'): ?>
                        <a href="oureviews.php" class="btn-outline" style="height: 48px; padding: 0 18px; font-size: 13px; border-color: rgba(255,255,255,0.2); color: #9ca3af; display: inline-flex; align-items: center; justify-content: center;" title="Reset All Filters">
                            <i class="fa-solid fa-arrow-rotate-left"></i> Reset
                        </a>
                    <?php endif; ?>
                </div>

                <!-- ROW 2: FILTERS & SORTING DROPDOWNS -->
                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px;">
                    
                    <!-- FILTER 1: CATEGORY -->
                    <div>
                        <label style="font-size: 11px; text-transform: uppercase; color: #c5a880; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Business Category</label>
                        <select name="cat" onchange="this.form.submit()" class="form-input-field" style="height: 40px; font-size: 12px; margin-bottom: 0; background: #070c14; color: #ffffff; border-color: rgba(197, 168, 128, 0.3);">
                            <option value="">All Categories</option>
                            <?php foreach ($categories_list as $catItem): ?>
                                <option value="<?php echo htmlspecialchars($catItem); ?>" <?php echo ($category === $catItem) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($catItem); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- FILTER 2: RATING / SCORE RANGE -->
                    <div>
                        <label style="font-size: 11px; text-transform: uppercase; color: #c5a880; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Rating / Score</label>
                        <select name="rating" onchange="this.form.submit()" class="form-input-field" style="height: 40px; font-size: 12px; margin-bottom: 0; background: #070c14; color: #ffffff; border-color: rgba(197, 168, 128, 0.3);">
                            <option value="">All Ratings</option>
                            <option value="exceptional" <?php echo ($rating === 'exceptional') ? 'selected' : ''; ?>>9.0 - 10.0 (Exceptional)</option>
                            <option value="recommended" <?php echo ($rating === 'recommended') ? 'selected' : ''; ?>>8.0 - 8.9 (Recommended)</option>
                            <option value="passable" <?php echo ($rating === 'passable') ? 'selected' : ''; ?>>6.0 - 7.9 (Passable)</option>
                            <option value="not_recommended" <?php echo ($rating === 'not_recommended') ? 'selected' : ''; ?>>&lt; 6.0 (Not Recommended)</option>
                        </select>
                    </div>

                    <!-- FILTER 3: SORT ORDER -->
                    <div>
                        <label style="font-size: 11px; text-transform: uppercase; color: #c5a880; font-weight: 700; display: block; margin-bottom: 6px; letter-spacing: 0.5px;">Sort Results By</label>
                        <select name="sort" onchange="this.form.submit()" class="form-input-field" style="height: 40px; font-size: 12px; margin-bottom: 0; background: #070c14; color: #ffffff; border-color: rgba(197, 168, 128, 0.3);">
                            <option value="newest" <?php echo ($sort === 'newest') ? 'selected' : ''; ?>>Newest First</option>
                            <option value="highest_score" <?php echo ($sort === 'highest_score') ? 'selected' : ''; ?>>Highest Score First</option>
                            <option value="lowest_score" <?php echo ($sort === 'lowest_score') ? 'selected' : ''; ?>>Lowest Score First</option>
                            <option value="name_asc" <?php echo ($sort === 'name_asc') ? 'selected' : ''; ?>>Business Name (A-Z)</option>
                        </select>
                    </div>

                </div>

            </form>
        </div>
        
        <?php if (empty($reviews)): ?>
            <!-- EMPTY RESULT STATE -->
            <div style="text-align: center; padding: 60px 20px; background: #0d1526; border: 1px solid rgba(197, 168, 128, 0.3); border-radius: 14px;">
                <i class="fa-solid fa-magnifying-glass-slash" style="font-size: 48px; color: var(--color-gold); margin-bottom: 20px;"></i>
                <h3 class="font-serif" style="color: #ffffff; font-size: 20px; margin-bottom: 8px;">No Reviews Found</h3>
                <p style="color: #9ca3af; font-size: 14px; max-width: 500px; margin: 0 auto 20px auto;">
                    We couldn't find any published official reviews matching your current search criteria.
                </p>
                <a href="oureviews.php" class="btn-gold" style="padding: 8px 20px; font-size: 13px;">
                    <i class="fa-solid fa-rotate-left"></i> Reset Search Filters
                </a>
            </div>
        <?php else: ?>

            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 20px; color: #53627a; font-size: 13px;">
                <span>Showing <strong><?php echo count($reviews); ?></strong> of <strong><?php echo $total_items; ?></strong> Official Review<?php echo $total_items !== 1 ? 's' : ''; ?></span>
                <span>Page <strong><?php echo $page; ?></strong> of <strong><?php echo $total_pages; ?></strong></span>
            </div>

            <!-- RESULTS LIST -->
            <div class="review-cards-list" style="padding-bottom: 20px;">
                <?php foreach ($reviews as $rev): ?>
                    <?php 
                        
                        $badge_class = 'badge-recommended';
                        if ($rev['status_badge'] === 'Highly Recommended' || $rev['status_badge'] === 'Exceptional') {
                            $badge_class = 'badge-highly-recommended';
                        } elseif ($rev['status_badge'] === 'Not Recommended') {
                            $badge_class = 'badge-not-recommended';
                        } elseif ($rev['status_badge'] === 'Fair' || $rev['status_badge'] === 'Passable') {
                            $badge_class = 'badge-fair';
                        }
                        
                        $logo_src = !empty($rev['logo_url']) ? $rev['logo_url'] : 'assets/euf_logo.png';
                    ?>
                    <!-- Compact Card linking to details page -->
                    <a href="business.php?slug=<?php echo htmlspecialchars($rev['slug']); ?>" class="compact-review-card" style="display: block; margin-bottom: 20px; background-color: var(--color-dark-surface-card); border: 1px solid var(--color-dark-border);">
                        <div class="review-card-full" style="padding: 24px 30px; grid-template-columns: 8fr 4fr; border: none; background: transparent; hover: none; transform: none; box-shadow: none;">
                            
                            <!-- Left Info: Logo, headers, and name -->
                            <div class="review-card-info" style="display: flex; gap: 15px; flex-direction: row; align-items: center; text-align: left;">
                                <div class="review-card-logo" style="width: 48px; height: 48px; font-size: 18px; margin-bottom: 0;">
                                    <img src="<?php echo htmlspecialchars($logo_src); ?>" alt="Spotlight Logo" style="width: 100%; height: 100%; border-radius: 50%; object-fit: cover;">
                                </div>
                                <div class="review-card-meta">
                                    <div class="review-card-metatitle" style="font-size: 11px; color: var(--color-gold);">
                                        SPOTLIGHT REVIEWS • <?php echo htmlspecialchars($rev['category'] ?? 'Business'); ?>
                                    </div>
                                    <div class="review-card-metasub" style="font-size: 9px; color: var(--color-dark-text-muted); margin-bottom: 8px;">
                                        Independent business reviews, ratings and recognition across Los Santos.
                                    </div>
                                    <div class="review-card-bizlabel" style="font-size: 10px; margin-bottom: 2px;">
                                        REVIEWED BUSINESS
                                    </div>
                                    <div class="review-card-biztitle" style="font-size: 26px; margin-bottom: 0; font-family: 'Cinzel', serif; font-weight: 700; color: white;">
                                        <?php echo htmlspecialchars($rev['name']); ?>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Info: Score visual meter and status badge -->
                            <div class="compact-review-right" style="justify-content: flex-end; gap: 20px;">
                                <div style="text-align: right; display: flex; flex-direction: column; align-items: flex-end; gap: 8px;">
                                    <div style="font-size: 9px; letter-spacing: 1px; color: var(--color-dark-text-muted); text-transform: uppercase; font-weight: 700;">
                                        SPOTLIGHT SCORE
                                    </div>
                                    <div style="display: flex; align-items: baseline; gap: 2px;">
                                        <span style="font-size: 24px; font-weight: 800; color: white;"><?php echo number_format($rev['score'], 1); ?></span>
                                        <span style="font-size: 12px; color: var(--color-dark-text-muted);">/10</span>
                                    </div>
                                    <div class="badge-status <?php echo $badge_class; ?>" style="font-size: 10px; padding: 4px 12px; border-radius: 2px; width: auto; font-weight: 700; text-transform: uppercase;">
                                        <?php echo htmlspecialchars($rev['status_badge']); ?>
                                    </div>
                                </div>
                            </div>
                            
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- PAGINATION CONTROLS (POINT 11) -->
            <?php if ($total_pages > 1): ?>
                <?php 
                    
                    $queryParams = $_GET;
                ?>
                <div style="display: flex; align-items: center; justify-content: center; gap: 8px; margin-top: 30px;">
                    <?php if ($page > 1): ?>
                        <?php $queryParams['page'] = $page - 1; ?>
                        <a href="oureviews.php?<?php echo http_build_query($queryParams); ?>" class="btn-outline" style="padding: 8px 16px; font-size: 13px; color: #0b1320; border-color: rgba(11, 19, 32, 0.2);">
                            <i class="fa-solid fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <?php for ($p = 1; $p <= $total_pages; $p++): ?>
                        <?php $queryParams['page'] = $p; ?>
                        <a href="oureviews.php?<?php echo http_build_query($queryParams); ?>" style="width: 38px; height: 38px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 13px; font-weight: 700; text-decoration: none; <?php echo ($p === $page) ? 'background-color: #0b1320; color: #ffffff; border: 1.5px solid #0b1320;' : 'background-color: #ffffff; color: #0b1320; border: 1.5px solid rgba(11, 19, 32, 0.2);'; ?>">
                            <?php echo $p; ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <?php $queryParams['page'] = $page + 1; ?>
                        <a href="oureviews.php?<?php echo http_build_query($queryParams); ?>" class="btn-outline" style="padding: 8px 16px; font-size: 13px; color: #0b1320; border-color: rgba(11, 19, 32, 0.2);">
                            Next <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
