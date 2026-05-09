<?php
define('DATA_PATH', __DIR__);

function db_read($file) {
    $path = DATA_PATH . '/' . $file . '.json';
    if (!file_exists($path)) return [];
    return json_decode(file_get_contents($path), true) ?? [];
}

function db_write($file, $data) {
    $path = DATA_PATH . '/' . $file . '.json';
    file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

function db_get($file, $key = null) {
    $data = db_read($file);
    if ($key === null) return $data;
    return $data[$key] ?? null;
}

function db_set($file, $key, $value) {
    $data = db_read($file);
    $data[$key] = $value;
    db_write($file, $data);
}

function db_init() {
    if (!file_exists(DATA_PATH . '/settings.json')) {
        db_write('settings', [
            'site_name' => 'EXCEED',
            'slogan' => 'Excellence Redefined',
            'game' => 'Delta Force',
            'founded' => '2026',
            'description' => 'EXCEED is an elite esports team competing at the highest level in Delta Force.',
            'discord_url' => '',
            'discord_visible' => false,
            'social_twitter' => '',
            'social_instagram' => '',
            'social_youtube' => '',
            'social_tiktok' => '',
            'social_twitch' => '',
            'marquee_text' => 'EXCELLENCE REDEFINED',
            'email' => '',
            'contact_person' => '',
            'contact_phone' => '',
            'show_tournaments' => true,
            'show_contact' => true,
        ]);
    }
    if (!file_exists(DATA_PATH . '/achievements.json')) db_write('achievements', []);
    if (!file_exists(DATA_PATH . '/news.json')) db_write('news', []);
    if (!file_exists(DATA_PATH . '/tournaments.json')) db_write('tournaments', []);
    if (!file_exists(DATA_PATH . '/admins.json')) db_write('admins', []);
    if (!file_exists(DATA_PATH . '/admin.json')) {
        db_write('admin', [
            'username' => 'admin',
            'password' => password_hash('astaga123', PASSWORD_DEFAULT),
        ]);
    }
    if (!file_exists(DATA_PATH . '/roster.json')) db_write('roster', []);
}

db_init();