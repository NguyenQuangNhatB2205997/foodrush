<?php
require_once 'includes/db-connect.php';
$sql = "CREATE TABLE IF NOT EXISTS user_payment_methods (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    user_id       INT           NOT NULL,
    type          VARCHAR(50)   NOT NULL, -- 'Credit Card', 'E-Wallet'
    provider      VARCHAR(50)   NOT NULL, -- 'Visa', 'Mastercard', 'Momo', 'ZaloPay'
    account_mask  VARCHAR(50)   NOT NULL, -- '**** **** **** 1234', '090****321'
    expiry_date   VARCHAR(10)   DEFAULT NULL, -- '12/25' (For Credit Cards)
    is_default    TINYINT(1)    NOT NULL DEFAULT 0,
    created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
)";
if(mysqli_query($conn, $sql)){
    echo "user_payment_methods created.\n";
}else{
    echo "Error: " . mysqli_error($conn) . "\n";
}
?>
