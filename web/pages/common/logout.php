<?php
    require_once __DIR__ . '/../../config.php';
    require_once ROOT_PATH . '/includes/functions.php';
    $_SESSION = [];
    session_destroy();
    redirect('index.php');