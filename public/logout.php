<?php
session_start();
session_destroy();
header("Location: /parttimejob_v2/public/login.php");
exit;
