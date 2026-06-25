<?php
require_once 'includes/config.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);
$city = $data['city'] ?? '';
$validCities = array_keys(CITIES);

if (in_array($city, $validCities)) {
    $_SESSION['selectedCity'] = $city;
    if (isLoggedIn()) {
        $userId = $_SESSION['userId'];
        mysqli_query($conn, "UPDATE users SET city = '$city' WHERE userId = $userId");
    }
    echo json_encode(['success' => true, 'city' => $city]);
} else {
    echo json_encode(['success' => false]);
}
?>