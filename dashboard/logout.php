<?php
session_start();
session_destroy();
// After logout, redirect users to the public home page
header("Location: ../");
exit();
?>
