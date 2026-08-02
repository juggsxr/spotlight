<?php

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

$db = Database::getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawInput = file_get_contents('php://input');
    $signature = $_SERVER['HTTP_X_FLEECA_SIGNATURE'] ?? $_SERVER['HTTP_X_SIGNATURE'] ?? '';

    if (!empty(FLEECA_API_KEY) && FLEECA_API_KEY !== 'your_fleeca_api_key_here' && !empty($signature)) {
        $expected = 'sha256=' . hash_hmac('sha256', $rawInput, FLEECA_API_KEY);
        if (!hash_equals($expected, $signature)) {
            http_response_code(403);
            exit('Invalid Fleeca signature');
        }
    }
    
    $data = json_decode($rawInput, true);
    if ($data && !empty($data['payment_id'])) {
        $payment_id = $data['payment_id'];
        $status = $data['status'] ?? '';
        $description = $data['description'] ?? '';

        $request_id = 0;
        if (preg_match('/\(ID:\s*(\d+)\)/i', $description, $matches)) {
            $request_id = intval($matches[1]);
        }
        
        if ($status === 'payment_successful') {
            if ($request_id > 0) {
                $stmtUpdate = $db->prepare("UPDATE rereview_requests SET payment_status = 'paid', transaction_id = ? WHERE id = ?");
                $stmtUpdate->execute([$payment_id, $request_id]);
            } else {
                $stmtUpdate = $db->prepare("UPDATE rereview_requests SET payment_status = 'paid' WHERE transaction_id = ?");
                $stmtUpdate->execute([$payment_id]);
            }
        }
        
        header('Content-Type: application/json');
        echo json_encode(['status' => 'success', 'message' => 'Webhook processed successfully']);
        exit;
    }
}

$payment_id = trim($_GET['payment_id'] ?? '');
$request_id = intval($_GET['request_id'] ?? 0);

if (!empty($payment_id) || $request_id > 0) {
    
    $stmt = $db->prepare("SELECT r.*, b.slug as business_slug FROM rereview_requests r 
                          INNER JOIN businesses b ON r.business_id = b.id 
                          WHERE r.transaction_id = ? OR r.id = ?");
    $stmt->execute([$payment_id, $request_id]);
    $request = $stmt->fetch();

    if ($request && !empty($payment_id) && FLEECA_API_KEY && FLEECA_API_KEY !== 'your_fleeca_api_key_here') {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, FLEECA_GET_PAYMENT_URL . '/' . urlencode($payment_id));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . FLEECA_API_KEY,
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        $res = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($http_code === 200 && $res) {
            $verData = json_decode($res, true);
            if (isset($verData['data']['status']) && $verData['data']['status'] === 'payment_successful') {
                $stmtUpdate = $db->prepare("UPDATE rereview_requests SET payment_status = 'paid', transaction_id = ? WHERE id = ?");
                $stmtUpdate->execute([$payment_id, $request['id']]);
            }
        }
    } else if ($request) {
        
        $stmtUpdate = $db->prepare("UPDATE rereview_requests SET payment_status = 'paid', transaction_id = ? WHERE id = ?");
        $stmtUpdate->execute([$payment_id ?: ('FLC-TX-' . strtoupper(substr(md5(time() . rand()), 0, 10))), $request['id']]);
    }
    
    if ($request) {
        header("Location: business.php?slug=" . urlencode($request['business_slug']) . "&payment=success");
        exit;
    }
}

header("Location: index.php");
exit;
