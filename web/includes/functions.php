<?php
    declare(strict_types=1);

    function e(?string $value): string {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }

    // nom de la page => son chemin
    const PAGES = [
        'index.php'               => 'index.php',
        'login.php'               => 'pages/common/login.php',
        'logout.php'              => 'pages/common/logout.php',
        'register.php'            => 'pages/common/register.php',
        'doctors.php'             => 'pages/common/doctors.php',
        'planning.php'            => 'pages/common/planning.php',
        'profil.php'              => 'pages/common/profil.php',
        'salles.php'              => 'pages/common/salles.php',
        'appointments.php'        => 'pages/rdv/appointments.php',
        'book.php'                => 'pages/rdv/book.php',
        'cancel.php'              => 'pages/rdv/cancel.php',
        'modifier_rdv.php'        => 'pages/rdv/modifier_rdv.php',
        'admin_staff.php'         => 'pages/admin/admin_staff.php',
        'admin_stats.php'         => 'pages/admin/admin_stats.php',
        'doctor_appointments.php' => 'pages/doctor_appointments.php',
        'ordonnance.php'          => 'pages/ordonnance.php',
        'payments.php'            => 'pages/payments.php',
        'prescriptions.php'       => 'pages/prescriptions.php',
    ];

    function url(string $page): string {
        return BASE_URL . '/' . (PAGES[$page] ?? $page);
    }

    function redirect(string $page, string $query = ''): void {
        header('Location: ' . url($page) . $query);
        exit;
    }

    function require_login(): void {
        if (empty($_SESSION['user'])) {
            redirect('login.php');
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

    function require_role(string ...$roles): void {
        require_login();
        if (!in_array($_SESSION['user']['role'], $roles, true)) {
            http_response_code(403);
            exit('Accès réservé.');
        }
    }

    // Edge avant Chrome : son user-agent contient aussi "Chrome"
    function nom_navigateur(): string {
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        if (str_contains($ua, 'Edg'))     return 'Microsoft Edge';
        if (str_contains($ua, 'OPR'))     return 'Opera';
        if (str_contains($ua, 'Firefox')) return 'Mozilla Firefox';
        if (str_contains($ua, 'Chrome'))  return 'Google Chrome';
        if (str_contains($ua, 'Safari'))  return 'Safari';
        return 'Navigateur inconnu';
    }

    function icone_fleche(string $sens): string {
        $chemin = $sens === 'gauche'
            ? 'M19 12H6M11 6l-6 6 6 6'
            : 'M5 12h13M13 6l6 6-6 6';
        return '<svg class="icone icone-trait" viewBox="0 0 24 24" aria-hidden="true"><path d="' . $chemin . '"/></svg>';
    }