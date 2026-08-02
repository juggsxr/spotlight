<?php

$page_title = "Business Reviews Methodology";
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/database.php';

$db = Database::getConnection();

$latest_reviews = [];
try {
    $stmtLatest = $db->query("SELECT r.*, b.name as business_name, b.slug as business_slug, b.category as business_category, b.cover_url as business_cover, b.logo_url as business_logo 
                              FROM reviews r 
                              JOIN businesses b ON r.business_id = b.id 
                              WHERE r.review_type = 'official' AND (r.status IS NULL OR r.status = 'published') 
                              ORDER BY r.created_at DESC LIMIT 3");
    $latest_reviews = $stmtLatest->fetchAll();
} catch (Exception $e) {}

$total_visits = 2;
$businesses_reviewed_count = 2;
try {
    
    $bizCountQuery = $db->query("SELECT COUNT(DISTINCT r.business_id) 
                                 FROM reviews r 
                                 JOIN businesses b ON r.business_id = b.id 
                                 WHERE r.review_type = 'official'");
    if ($bizCountQuery) {
        $businesses_reviewed_count = (int)$bizCountQuery->fetchColumn();
    }

    $current_visits_query = $db->query("SELECT COALESCE(SUM(num_reviewers), COUNT(*)) 
                                         FROM reviews 
                                         WHERE review_type = 'official'");
    $current_calculated_visits = $current_visits_query ? (int)$current_visits_query->fetchColumn() : 2;

    $stored_historical = 2;
    try {
        $stmtHist = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'historical_total_visits'");
        if ($stmtHist && $rowHist = $stmtHist->fetch()) {
            $stored_historical = (int)$rowHist['setting_value'];
        }
    } catch (Exception $exHist) {}

    $total_visits = max(2, $current_calculated_visits, $stored_historical);

    if ($total_visits > $stored_historical) {
        try {
            $db->exec("INSERT OR REPLACE INTO settings (setting_key, setting_value) VALUES ('historical_total_visits', '$total_visits')");
        } catch (Exception $exSave) {}
    }
} catch (Exception $e) {
    $businesses_reviewed_count = 2;
    $total_visits = 2;
}
?>

<!-- Hero Section -->
<section class="hero-section" style="background-image: url('assets/hero_reviews.png');">
    <div class="hero-overlay"></div>
    <div class="container">
        <div class="hero-content">
            <h1 class="hero-title">Independent reviews.<br>Real insight. <span class="text-gold">Trusted</span> by<br>businesses and customers.</h1>
            <p class="hero-desc">
                Our business reviews are built on anonymous visits, multiple reviewers, and category-based scoring to deliver fair, consistent, and actionable feedback.
            </p>
            <div class="hero-buttons">
                <a href="business.php" class="btn-gold">Browse Our Reviews <i class="fa-solid fa-arrow-right-long" style="margin-left: 8px;"></i></a>
            </div>
        </div>
    </div>
</section>

<!-- Platform Statistics KPI Counters Bar -->
<section style="background: linear-gradient(180deg, #070c14 0%, #0b1320 100%); padding: 40px 0; border-bottom: 1px solid rgba(197, 168, 128, 0.2);">
    <div class="container">
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 24px; text-align: center;">
            <!-- Counter 1: Business Visits -->
            <div style="background: rgba(255,255,255,0.03); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 16px; padding: 24px 20px; transition: transform 0.3s ease;">
                <div style="font-size: 32px; color: #c5a880; font-weight: 700; margin-bottom: 6px; font-family: var(--font-serif);">
                    <i class="fa-solid fa-eye" style="font-size: 24px; margin-right: 8px; opacity: 0.8;"></i><?php echo number_format($total_visits); ?>
                </div>
                <div style="font-size: 13px; color: #ffffff; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Business Visits</div>
                <div style="font-size: 12px; color: #9ca3af; line-height: 1.4;">Total anonymous inspector visits conducted</div>
            </div>

            <!-- Counter 2: Businesses Reviewed -->
            <div style="background: rgba(255,255,255,0.03); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 16px; padding: 24px 20px; transition: transform 0.3s ease;">
                <div style="font-size: 32px; color: #c5a880; font-weight: 700; margin-bottom: 6px; font-family: var(--font-serif);">
                    <i class="fa-solid fa-building-circle-check" style="font-size: 24px; margin-right: 8px; opacity: 0.8;"></i><?php echo number_format($businesses_reviewed_count); ?>
                </div>
                <div style="font-size: 13px; color: #ffffff; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Businesses Reviewed</div>
                <div style="font-size: 12px; color: #9ca3af; line-height: 1.4;">Establishments evaluated & published</div>
            </div>

            <!-- Counter 3: Paid-for Praise (ALWAYS 0) -->
            <div style="background: rgba(255,255,255,0.03); border: 1.5px solid rgba(197, 168, 128, 0.3); border-radius: 16px; padding: 24px 20px; transition: transform 0.3s ease;">
                <div style="font-size: 32px; color: #34d399; font-weight: 700; margin-bottom: 6px; font-family: var(--font-serif);">
                    <i class="fa-solid fa-hand-holding-dollar" style="font-size: 24px; margin-right: 8px; opacity: 0.8;"></i>0
                </div>
                <div style="font-size: 13px; color: #ffffff; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 4px;">Paid-for Praise</div>
                <div style="font-size: 12px; color: #9ca3af; line-height: 1.4;">Zero paid reviews or sponsored scores</div>
            </div>
        </div>
    </div>
</section>

<!-- Our Latest Official Reviews Section (Placed above How Our Reviews Are Earned) -->
<section class="section-creamy" style="padding-bottom: 40px;">
    <div class="container">
        <p class="section-subtitle-center">Featured Evaluations</p>
        <h2 class="section-title-center font-serif">Our Latest Official Reviews</h2>
        
        <?php if (!empty($latest_reviews)): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 24px; margin-bottom: 40px;">
                <?php foreach ($latest_reviews as $rev): ?>
                    <a href="business.php?slug=<?php echo urlencode($rev['business_slug']); ?>" style="text-decoration: none; color: inherit;">
                        <div style="background: #ffffff; border: 1px solid var(--color-cream-border); border-radius: 16px; overflow: hidden; box-shadow: var(--shadow-sm); transition: transform 0.3s ease, box-shadow 0.3s ease;">
                            <div style="height: 160px; background-size: cover; background-position: center; position: relative; background-image: url('<?php echo htmlspecialchars($rev['business_cover'] ?: 'assets/hero_reviews.png'); ?>');">
                                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, transparent 50%, rgba(0,0,0,0.7) 100%);"></div>
                                <div style="position: absolute; top: 12px; right: 12px; background: rgba(7, 12, 20, 0.85); border: 1px solid #c5a880; color: #c5a880; padding: 4px 10px; border-radius: 20px; font-weight: 700; font-size: 13px;">
                                    ★ <?php echo number_format($rev['score'], 1); ?>/10
                                </div>
                            </div>
                            <div style="padding: 20px;">
                                <span style="font-size: 11px; text-transform: uppercase; color: #c5a880; font-weight: 700; letter-spacing: 1px; font-family: var(--font-sans);"><?php echo htmlspecialchars($rev['business_category'] ?? 'Business'); ?></span>
                                <h3 class="font-serif" style="font-size: 18px; color: var(--color-cream-text-main); margin: 4px 0 8px 0; font-weight: 700;"><?php echo htmlspecialchars($rev['business_name']); ?></h3>
                                <p style="font-size: 13px; color: var(--color-cream-text-muted); line-height: 1.5; margin-bottom: 12px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                    <?php echo htmlspecialchars($rev['summary']); ?>
                                </p>
                                <div style="font-size: 12px; color: #9ca3af; display: flex; justify-content: space-between; align-items: center; border-top: 1px solid var(--color-cream-border); padding-top: 10px;">
                                    <span><?php echo date('M j, Y', strtotime($rev['created_at'])); ?></span>
                                    <span style="color: var(--color-gold); font-weight: 600;">Read Review <i class="fa-solid fa-arrow-right"></i></span>
                                </div>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div style="text-align: center;">
            <a href="business.php" class="btn-gold" style="padding: 12px 28px; font-size: 14px; background-color: var(--color-cream-text-main); color: #ffffff !important; border-color: var(--color-cream-text-main);">
                View More Reviews <i class="fa-solid fa-arrow-right-long" style="margin-left: 8px;"></i>
            </a>
        </div>
    </div>
</section>

<!-- Our Process Section -->
<section id="process" class="section-creamy" style="padding-top: 20px; border-top: 1px solid var(--color-cream-border);">
    <div class="container">
        <p class="section-subtitle-center">Our Process</p>
        <h2 class="section-title-center font-serif">How our reviews are earned.</h2>
        
        <div class="process-grid">
            <!-- Step 1 -->
            <div class="process-step">
                <div class="process-icon-circle">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h3 class="process-step-title">1. Independent Selection</h3>
                <p class="process-step-desc">Businesses are selected without notice. Our reviewers visit as regular customers.</p>
            </div>
            <!-- Step 2 -->
            <div class="process-step">
                <div class="process-icon-circle">
                    <i class="fa-solid fa-users"></i>
                </div>
                <h3 class="process-step-title">2. Multiple Reviewers</h3>
                <p class="process-step-desc">Each business is reviewed by multiple independent reviewers across different visits.</p>
            </div>
            <!-- Step 3 -->
            <div class="process-step">
                <div class="process-icon-circle">
                    <i class="fa-solid fa-clipboard-list"></i>
                </div>
                <h3 class="process-step-title">3. Category-Based Scoring</h3>
                <p class="process-step-desc">Reviews are scored across key categories that reflect the real customer experience.</p>
            </div>
            <!-- Step 4 -->
            <div class="process-step">
                <div class="process-icon-circle">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <h3 class="process-step-title">4. Quality Assurance</h3>
                <p class="process-step-desc">Reviews are independently verified to ensure fairness, consistency, and accuracy.</p>
            </div>
            <!-- Step 5 -->
            <div class="process-step">
                <div class="process-icon-circle">
                    <i class="fa-solid fa-star"></i>
                </div>
                <h3 class="process-step-title">5. Published with Integrity</h3>
                <p class="process-step-desc">Only reviews that meet our standards are published. No pay-to-play. Ever.</p>
            </div>
        </div>
    </div>
</section>

<!-- Methodology Banner -->
<section class="commitment-section">
    <div class="container">
        <p class="section-subtitle-center">Our Commitment</p>
        <h2 class="section-title-center font-serif" style="color: var(--color-dark-text-main); margin-bottom: 50px;">Built on trust. Driven by integrity.</h2>
        
        <div class="commitment-grid">
            <!-- Item 1 -->
            <div class="commitment-item">
                <div class="commitment-icon-wrap">
                    <i class="fa-solid fa-shield-halved"></i>
                </div>
                <div>
                    <h3 class="commitment-title">Independent & Impartial</h3>
                    <p class="commitment-desc">Our reviews are completely independent. We do not accept payment for positive reviews, placement, or preferential treatment.</p>
                </div>
            </div>
            <!-- Item 2 -->
            <div class="commitment-item">
                <div class="commitment-icon-wrap">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <div>
                    <h3 class="commitment-title">Transparent & Consistent</h3>
                    <p class="commitment-desc">We follow a clear methodology and apply the same standards to every business, every time.</p>
                </div>
            </div>
            <!-- Item 3 -->
            <div class="commitment-item">
                <div class="commitment-icon-wrap">
                    <i class="fa-solid fa-user-tie"></i>
                </div>
                <div>
                    <h3 class="commitment-title">Respectful & Professional</h3>
                    <p class="commitment-desc">Our reviewers treat every business with respect and aim to provide constructive, fair feedback.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Standards Details Cards -->
<section class="section-creamy">
    <div class="container">
        <div class="standards-grid">
            <!-- Card 1 -->
            <div class="standards-card">
                <p class="standards-subtitle">Anonymous Visits</p>
                <h3 class="standards-title font-serif">Real experiences. Real conditions.</h3>
                <p class="standards-desc">Our reviewers visit anonymously and pay their own way. This ensures reviews reflect the true customer experience—without special treatment.</p>
                <div class="standards-img" style="background-image: url('assets/hero_reviews.png');"></div>
            </div>
            <!-- Card 2 -->
            <div class="standards-card">
                <p class="standards-subtitle">Multiple Reviewers</p>
                <h3 class="standards-title font-serif">More than one opinion matters.</h3>
                <p class="standards-desc">Each business is reviewed by multiple reviewers on separate occasions to ensure a balanced and reliable result.</p>
                <div class="standards-img" style="background-image: url('assets/hero_home.png');"></div>
            </div>
            <!-- Card 3 -->
            <div class="standards-card">
                <p class="standards-subtitle">Review Scoring</p>
                <h3 class="standards-title font-serif">Scoring that makes sense.</h3>
                <p class="standards-desc">We score businesses across core categories that matter most to customers, then deliver an overall rating you can trust.</p>
                <div class="standards-img" style="background-image: url('assets/award_glass.png');"></div>
            </div>
            <!-- Card 4 -->
            <div class="standards-card">
                <p class="standards-subtitle">Re-Review Policy</p>
                <h3 class="standards-title font-serif">Standards change. So do we.</h3>
                <p class="standards-desc">Businesses can request a re-review after a period of time. We'll return anonymously and reassess based on current standards.</p>
                <div class="standards-img" style="background-image: url('assets/hero_awards.png');"></div>
            </div>
        </div>
        
        <!-- Confidence Callout -->
        <div class="confidence-banner">
            <div class="confidence-content">
                <div class="confidence-img" style="background-image: url('assets/euf_logo.png'); background-size: contain; background-repeat: no-repeat;"></div>
                <div class="confidence-text">
                    <h4 class="font-serif">Use your Spotlight rating with confidence.</h4>
                    <p>We provide official Spotlight rating badges and assets for your website, social media, and marketing materials—so you can proudly share your achievement and build customer trust.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/footer.php'; ?>
