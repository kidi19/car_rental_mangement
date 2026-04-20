<?php
// Redirect to public/index.php with query string
$query = $_SERVER['QUERY_STRING'];
header("Location: public/index.php" . (!empty($query) ? "?" . $query : ""));
exit();
?>
