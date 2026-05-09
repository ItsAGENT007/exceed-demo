<?php
// ============================================
// EXCEED ADMIN - FUNCTIONS
// ============================================

function getRoleStyles($job) {
    $roleStyles = [
        'commander' => ['bg' => 'rgba(255,215,0,0.15)', 'border' => 'rgba(255,215,0,0.3)', 'color' => '#ffd700', 'name' => 'Commander'],
        'squad_leader' => ['bg' => 'rgba(192,192,192,0.15)', 'border' => 'rgba(192,192,192,0.3)', 'color' => '#c0c0c0', 'name' => 'Squad Leader'],
        'analyst' => ['bg' => 'rgba(100,150,255,0.15)', 'border' => 'rgba(100,150,255,0.3)', 'color' => '#6496ff', 'name' => 'Analyst'],
        'coach' => ['bg' => 'rgba(100,255,150,0.15)', 'border' => 'rgba(100,255,150,0.3)', 'color' => '#64ff96', 'name' => 'Coach'],
        'manager' => ['bg' => 'rgba(255,200,100,0.15)', 'border' => 'rgba(255,200,100,0.3)', 'color' => '#ffc864', 'name' => 'Manager'],
        'player' => ['bg' => 'var(--w10)', 'border' => 'var(--border)', 'color' => 'var(--w50)', 'name' => 'Player']
    ];
    return $roleStyles[$job] ?? $roleStyles['player'];
}

function getDivisionStyle($division) {
    return ($division ?? 'warfare') === 'operation' ? 'rgba(100,255,150,0.1)' : 'var(--w10)';
}

function getDivisionBadge($division) {
    return ucfirst($division ?? 'Warfare');
}

function getJobBadge($job) {
    $badges = [
        'commander' => 'Commander',
        'squad_leader' => 'Squad Leader',
        'analyst' => 'Analyst',
        'coach' => 'Coach',
        'manager' => 'Manager',
        'player' => 'Player'
    ];
    return $badges[$job] ?? ucfirst(str_replace('_', ' ', $job));
}

function handleFileUpload($fileInput, $uploadDir, $prefix) {
    if (empty($_FILES[$fileInput]['name'])) return '';
    
    $ext = strtolower(pathinfo($_FILES[$fileInput]['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp4', 'webm', 'ogg'];
    
    if (!in_array($ext, $allowed)) return '';
    
    $filename = uniqid($prefix . '_') . '.' . $ext;
    $dest = __DIR__ . '/../' . $uploadDir . $filename;
    $uploadPath = __DIR__ . '/../assets/uploads/' . $uploadDir;
    
    @mkdir($uploadPath, 0755, true);
    
    if (move_uploaded_file($_FILES[$fileInput]['tmp_name'], $dest)) {
        return 'assets/uploads/' . $uploadDir . $filename;
    }
    return '';
}

function deleteFileIfExists($filePath) {
    if (!empty($filePath) && file_exists(__DIR__ . '/../' . $filePath)) {
        @unlink(__DIR__ . '/../' . $filePath);
    }
}

function parseAchievements($achievementsText) {
    $lines = array_filter(array_map('trim', explode("\n", $achievementsText)));
    $result = [];
    foreach ($lines as $line) {
        $parts = explode('|', $line, 2);
        $result[] = [
            'title' => trim($parts[0]),
            'year' => trim($parts[1] ?? '')
        ];
    }
    return $result;
}

function formatAchievementsForEdit($achievements) {
    if (empty($achievements)) return '';
    return implode("\n", array_map(function($a) {
        return $a['title'] . ($a['year'] ? '|' . $a['year'] : '');
    }, $achievements));
}

function getYouTubeEmbedUrl($url) {
    if (empty($url)) return '';
    if (strpos($url, 'youtube.com/embed/') !== false) return $url;
    if (preg_match('/youtube\.com\/watch\?v=([^\&\?]+)/', $url, $id)) {
        return 'https://www.youtube.com/embed/' . $id[1];
    }
    if (preg_match('/youtu\.be\/([^\?\&]+)/', $url, $id)) {
        return 'https://www.youtube.com/embed/' . $id[1];
    }
    return $url;
}

function formatDate($date) {
    if (empty($date)) return '';
    return date('M Y', strtotime($date . '-01'));
}

function isStaffRole($job) {
    return in_array($job, ['analyst', 'coach', 'manager']);
}

function getPlayerDivisionClass($division) {
    return ($division ?? 'warfare') === 'operation' ? 'operation' : 'warfare';
}
?>