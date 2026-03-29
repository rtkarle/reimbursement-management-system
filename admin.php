<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../controllers/AdminController.php';

(new AdminController())->users();
