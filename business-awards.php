<?php

$page_title = "Business Awards — Coming Soon";
require_once __DIR__ . '/header.php';
?>

<div style="background-color: #070c14; min-height: 75vh; display: flex; align-items: center; justify-content: center; padding: 60px 20px; color: #ffffff;">
    <div style="max-width: 680px; width: 100%; text-align: center; background: linear-gradient(135deg, rgba(11, 19, 32, 0.95) 0%, rgba(17, 26, 46, 0.95) 100%); border: 1.5px solid rgba(197, 168, 128, 0.35); border-radius: 24px; padding: 50px 30px; box-shadow: 0 20px 50px rgba(0,0,0,0.6); position: relative; overflow: hidden;">
        
        <!-- Glowing Ambient Accent -->
        <div style="position: absolute; top: -80px; left: 50%; transform: translateX(-50%); width: 220px; height: 220px; background: rgba(197, 168, 128, 0.15); filter: blur(50px); border-radius: 50%; pointer-events: none;"></div>

        <!-- Trophy Icon -->
        <div style="width: 80px; height: 80px; margin: 0 auto 24px auto; background: rgba(197, 168, 128, 0.12); border: 2px solid #c5a880; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: #c5a880; font-size: 34px; box-shadow: 0 0 25px rgba(197, 168, 128, 0.2);">
            <i class="fa-solid fa-trophy"></i>
        </div>

        <span style="font-size: 11px; text-transform: uppercase; letter-spacing: 2px; color: #c5a880; font-weight: 700; display: block; margin-bottom: 12px;">Official Recognition Programme</span>

        <h1 class="font-serif" style="font-size: 34px; color: #ffffff; margin: 0 0 16px 0; font-weight: 700;">
            Spotlight Business Awards<br><span style="color: #c5a880; font-style: italic; font-size: 28px;">Coming Soon</span>
        </h1>

        <p style="color: #9ca3af; font-size: 14px; line-height: 1.6; max-width: 520px; margin: 0 auto 30px auto;">
            We are currently preparing the official Spotlight Business Awards programme. Recognition for Los Santos' most outstanding businesses, gala event details, and annual accolades will be unveiled shortly.
        </p>

        <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
            <a href="business.php" class="btn-gold" style="padding: 12px 24px; font-size: 13px;">
                <i class="fa-solid fa-store" style="margin-right: 6px;"></i> Browse Business Directory
            </a>
            <a href="index.php" class="btn-outline" style="padding: 12px 24px; font-size: 13px; border-color: rgba(255,255,255,0.2); color: #ffffff;">
                <i class="fa-solid fa-house" style="margin-right: 6px;"></i> Back to Home
            </a>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/footer.php'; ?>
