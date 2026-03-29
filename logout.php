<?php
session_start();
session_destroy();
header('Location: /reimbursement/index.php');
exit;
