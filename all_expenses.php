<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../controllers/ExpenseController.php';

(new ExpenseController())->adminList();
