<?php
    declare(strict_types=1);

    function e(?string $value): string {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }

    function require_login(): void {
        if (empty($_SESSION['user'])) {
            header('Location: login.php');
            exit;
        }
    }

    function require_patient(): void {
        require_login();
        if ($_SESSION['user']['role'] !== 'patient') {
            http_response_code(403);
            exit('This page is for patient accounts.');
        }
    }

    function require_praticien(): void {
        require_login();
        if ($_SESSION['user']['role'] !== 'praticien') {
            http_response_code(403);
            exit('This page is for practitioner accounts.');
        }
    }

    function make_id(string $prefix, int $hexChars = 7): string {
        return $prefix . strtoupper(substr(bin2hex(random_bytes((int) ceil($hexChars / 2))), 0, $hexChars));
    }

    function flash(string $message, string $type = 'success'): void {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    function show_flash(): void {
        if (!empty($_SESSION['flash'])) {
            $f = $_SESSION['flash'];
            echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
            unset($_SESSION['flash']);
        }
    }
