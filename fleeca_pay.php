<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';
require_once __DIR__ . '/auth.php';

if (!Auth::isLoggedIn()) {
    header('Location: oauth.php');
    exit;
}

$request_id = intval($_GET['request_id'] ?? 0);
if ($request_id <= 0) {
    die("Invalid request ID.");
}

$db = Database::getConnection();
$stmt = $db->prepare("SELECT r.*, b.name as business_name, b.slug as business_slug 
                      FROM rereview_requests r 
                      INNER JOIN businesses b ON r.business_id = b.id 
                      WHERE r.id = ?");
$stmt->execute([$request_id]);
$request = $stmt->fetch();

if (!$request) {
    die("Re-review request not found.");
}

$user = Auth::getUser();

if (!Auth::isOwner($request['business_id'])) {
    die("Unauthorised action. Only the official business owner can process payments for this re-review.");
}

if (isset($_GET['simulate_success']) && $_GET['simulate_success'] === 'true') {
    
    $stmtUpdate = $db->prepare("UPDATE rereview_requests SET payment_status = 'paid', transaction_id = ? WHERE id = ?");
    $tx_id = 'FLC-TX-' . strtoupper(substr(md5(time() . rand()), 0, 10));
    $stmtUpdate->execute([$tx_id, $request_id]);

    Notification::send($request['owner_id'], "Re-Review Payment Confirmed", "Your payment for '{$request['business_name']}' has been confirmed (TX: {$tx_id}). A staff inspector will be assigned shortly.", "dashboard.php");
    Notification::sendToAdmins("New Paid Re-Review Request", "A paid re-review request (GTA$ {$request['amount']}) for '{$request['business_name']}' requires inspector assignment.", "admin.php?tab=rereview-requests");

    header("Location: business.php?slug=" . urlencode($request['business_slug']) . "&payment=success");
    exit;
}

$api_error = null;
$fleeca_pay_url = null;

if (FLEECA_API_KEY && FLEECA_API_KEY !== 'your_fleeca_api_key_here') {
    
    $payload = [
        'amount' => (int)$request['amount'],
        'mode' => defined('FLEECA_MODE') ? FLEECA_MODE : 1,
        'description' => "Re-Review Request: " . $request['business_name'] . " (ID: " . $request_id . ")"
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, FLEECA_CREATE_PAYMENT_URL);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . FLEECA_API_KEY,
        'Content-Type: application/json',
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);

    $response = curl_exec($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curl_err = curl_error($ch);
    curl_close($ch);

    if (($http_code === 201 || $http_code === 200) && $response) {
        $resData = json_decode($response, true);
        if (!empty($resData['payment_link'])) {
            
            if (!empty($resData['payment_id'])) {
                $stmtTx = $db->prepare("UPDATE rereview_requests SET transaction_id = ? WHERE id = ?");
                $stmtTx->execute([$resData['payment_id'], $request_id]);
            }
            
            header("Location: " . $resData['payment_link']);
            echo '<script>window.location.href = ' . json_encode($resData['payment_link']) . ';</script>';
            echo '<meta http-equiv="refresh" content="0;url=' . htmlspecialchars($resData['payment_link']) . '">';
            exit;
        } else {
            $api_error = $resData['message'] ?? "Unknown response from Fleeca API.";
        }
    } else {
        $api_error = "Fleeca API error (HTTP $http_code): " . ($curl_err ?: htmlspecialchars($response ?: 'No response'));
    }
}

$routing_number = FLEECA_ROUTING_NUMBER;
$amount = $request['amount'];
$fleeca_pay_url = $fleeca_pay_url ?: ('https://banking.gta.world/pay?routing=' . $routing_number . '&amount=' . $amount . '&reference=SPOT-RR-' . $request_id);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fleeca Bank Gateway | Spotlight Awards</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Outfit:wght@600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --fleeca-green: #059669;
            --fleeca-dark: #064e3b;
            --fleeca-bg: #091310;
            --fleeca-card: #0f231c;
            --fleeca-border: #1a3c31;
            --text-gold: #c5a880;
        }

        body {
            font-family: 'Inter', sans-serif;
            background-color: var(--fleeca-bg);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }

        .fleeca-card {
            background-color: var(--fleeca-card);
            border: 1px solid var(--fleeca-border);
            border-radius: 16px;
            max-width: 480px;
            width: 100%;
            padding: 35px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.5);
            text-align: center;
        }

        .fleeca-logo-box {
            background-color: var(--fleeca-dark);
            border: 1px solid var(--fleeca-green);
            width: 64px;
            height: 64px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px auto;
            font-size: 28px;
            color: #34d399;
        }

        .fleeca-title {
            font-family: 'Outfit', sans-serif;
            font-size: 24px;
            margin-bottom: 8px;
            color: #ffffff;
        }

        .fleeca-subtitle {
            font-size: 13px;
            color: #a7f3d0;
            margin-bottom: 25px;
        }

        .payment-summary {
            background-color: rgba(6, 78, 59, 0.3);
            border: 1px dashed var(--fleeca-border);
            border-radius: 10px;
            padding: 20px;
            text-align: left;
            margin-bottom: 25px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 13px;
        }

        .summary-row:last-child {
            margin-bottom: 0;
            padding-top: 10px;
            border-top: 1px solid var(--fleeca-border);
            font-weight: 700;
            font-size: 15px;
        }

        .btn-fleeca {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            width: 100%;
            padding: 14px;
            background-color: var(--fleeca-green);
            color: white;
            font-weight: 700;
            border-radius: 8px;
            text-decoration: none;
            border: none;
            cursor: pointer;
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .btn-fleeca:hover {
            background-color: #10b981;
            transform: translateY(-2px);
        }

        .btn-cancel {
            display: block;
            margin-top: 15px;
            color: #9ca3af;
            text-decoration: none;
            font-size: 13px;
        }

        .btn-cancel:hover {
            color: white;
        }
    </style>
</head>
<body>
    <div class="fleeca-card">
        <div class="fleeca-logo-box">
            <i class="fa-solid fa-building-columns"></i>
        </div>
        <h2 class="fleeca-title">Fleeca Bank Payment</h2>
        <p class="fleeca-subtitle">GTA World Secure Banking Gateway</p>

        <?php if (!empty($api_error)): ?>
            <div style="background-color: rgba(220, 38, 38, 0.15); border: 1px solid #ef4444; color: #fca5a5; padding: 12px 16px; border-radius: 8px; font-size: 13px; margin-bottom: 20px; text-align: left; line-height: 1.4;">
                <strong style="color: #ffffff;"><i class="fa-solid fa-triangle-exclamation"></i> Payment Gateway Notice:</strong><br>
                <?php echo htmlspecialchars($api_error); ?>
            </div>
        <?php endif; ?>

        <div class="payment-summary">
            <div class="summary-row">
                <span style="color: #9ca3af;">Merchant:</span>
                <strong>Spotlight Reviews & Awards</strong>
            </div>
            <div class="summary-row">
                <span style="color: #9ca3af;">Business:</span>
                <strong><?php echo htmlspecialchars($request['business_name']); ?></strong>
            </div>
            <div class="summary-row">
                <span style="color: #9ca3af;">Payer (Owner):</span>
                <strong><?php echo htmlspecialchars($user['ucp_username']); ?></strong>
            </div>
            <div class="summary-row">
                <span style="color: #9ca3af;">Routing Number:</span>
                <code><?php echo htmlspecialchars($routing_number); ?></code>
            </div>
            <div class="summary-row">
                <span>Total Amount:</span>
                <span style="color: #34d399;">GTA$ <?php echo number_format($amount, 2); ?></span>
            </div>
        </div>

        <a href="<?php echo htmlspecialchars($fleeca_pay_url); ?>" class="btn-fleeca">
            <i class="fa-solid fa-lock"></i> Pay via Fleeca Online
        </a>

        <!-- Simulation fallback button for local development / testing without live API -->
        <a href="fleeca_pay.php?request_id=<?php echo $request_id; ?>&simulate_success=true" class="btn-fleeca" style="background-color: #1f2937; border: 1px solid #374151; margin-top: 10px; font-size: 12px;">
            <i class="fa-solid fa-vial"></i> Simulate Successful Fleeca Payment
        </a>

        <a href="business.php?slug=<?php echo urlencode($request['business_slug']); ?>" class="btn-cancel">
            <i class="fa-solid fa-arrow-left"></i> Cancel and Return to Business Page
        </a>
    </div>
</body>
</html>
