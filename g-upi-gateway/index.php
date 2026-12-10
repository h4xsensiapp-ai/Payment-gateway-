<?php
require __DIR__ . '/inc/bootstrap.php';
$u = current_user();
redirect($u ? ($u['role'] === 'admin' ? 'admin/index.php' : 'dashboard.php') : 'login.php');
