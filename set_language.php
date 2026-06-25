<?php
require_once 'includes/config.php';

$lang  = $_GET['lang']  ?? 'en';
$back  = $_GET['back']  ?? 'index.php';
$valid = ['en','zu','xh','st','tn'];

$langNames = [
    'en' => 'English',
    'zu' => 'isiZulu',
    'xh' => 'isiXhosa',
    'st' => 'Sesotho',
    'tn' => 'Setswana'
];

if (in_array($lang, $valid)) {
    $_SESSION['lang']     = $lang;
    $_SESSION['langName'] = $langNames[$lang];
    if (isLoggedIn()) {
        $uid = (int)$_SESSION['userId'];
        $conn->query("UPDATE users SET language='$lang' WHERE userId=$uid");
    }
}

// Redirect with toast message in URL
$separator = strpos($back, '?') !== false ? '&' : '?';
header("Location: {$back}{$separator}lang_changed=" . urlencode($langNames[$lang] ?? 'English'));
exit();
?>