<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../controllers/ApprovalController.php';

(new ApprovalController())->history();
