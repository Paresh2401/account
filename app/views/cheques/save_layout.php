<?php
session_start();
$userId = $_SESSION['user_id'];
$data = file_get_contents("php://input");
file_put_contents(__DIR__ . "/layouts/sbi_user_$userId.json", $data);

echo "OK";
