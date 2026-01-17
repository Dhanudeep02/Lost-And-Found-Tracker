<?php
session_start();
session_unset();
session_destroy();
echo "Session cleared. Try accessing your app now.";
?>