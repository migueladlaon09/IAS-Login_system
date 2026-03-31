<?php
include "jwt_helper.php";

$secret = "secret";
$test_payload = [
    "user_id" => 1,
    "username" => "test_admin",
    "role" => "admin",
    "exp" => time() + 60 // Expires in 1 minute
];

// 1. Generate
$token = create_jwt($test_payload, $secret);
echo "<h3>1. Generated Token:</h3><code style='word-break:break-all;'>$token</code>";

// 2. Verify Valid Token
$decoded = verify_jwt($token, $secret);
echo "<h3>2. Verification (Valid Token):</h3>";
if ($decoded) {
    echo "<span style='color:green;'>SUCCESS: Token is valid.</span><pre>";
    print_r($decoded);
    echo "</pre>";
} else {
    echo "<span style='color:red;'>FAILED: Valid token rejected.</span>";
}

// 3. Verify Tampered Token
$tampered_token = $token . "extra_stuff";
$decoded_tampered = verify_jwt($tampered_token, $secret);
echo "<h3>3. Verification (Tampered Token):</h3>";
if (!$decoded_tampered) {
    echo "<span style='color:green;'>SUCCESS: Tampered token was caught and rejected.</span>";
} else {
    echo "<span style='color:red;'>SECURITY RISK: Tampered token was accepted!</span>";
}

// 4. Verify Wrong Secret
$decoded_wrong_secret = verify_jwt($token, "wrong_password");
echo "<h3>4. Verification (Wrong Secret):</h3>";
if (!$decoded_wrong_secret) {
    echo "<span style='color:green;'>SUCCESS: Token with wrong secret was rejected.</span>";
} else {
    echo "<span style='color:red;'>SECURITY RISK: Token accepted with wrong secret!</span>";
}
?>