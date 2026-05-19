<?php
session_start();
session_destroy();
header('Location: /mop_rental/index.php');
exit();
?>