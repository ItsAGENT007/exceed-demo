<?php
session_start();
require_once __DIR__ . '/../data/db.php';

$page    = $_GET['page'] ?? 'dashboard';
$msg     = '';
$msgType = '';

// Pagination settings
$itemsPerPage = 10;
$currentPage = isset($_GET['p']) ? (int)$_GET['p'] : 1;
$offset = ($currentPage - 1) * $itemsPerPage;

// AUTH
if (isset($_POST['admin_login'])) {
    $admin = db_read('admin');
    $admins = db_read('admins');
    if (!is_array($admins)) $admins = [];
    
    $loggedIn = false;
    if ($_POST['username'] === $admin['username'] && password_verify($_POST['password'], $admin['password'])) {
        $loggedIn = true;
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['is_primary'] = true;
    } else {
        foreach ($admins as $a) {
            if ($_POST['username'] === $a['username'] && password_verify($_POST['password'], $a['password'])) {
                $loggedIn = true;
                $_SESSION['admin_username'] = $a['username'];
                $_SESSION['is_primary'] = false;
                break;
            }
        }
    }
    
    if ($loggedIn) {
        $_SESSION['exceed_admin'] = true;
        header('Location: index.php?page=dashboard'); exit;
    }
    $msg = 'Invalid credentials.'; $msgType = 'error';
}
if (isset($_GET['logout'])) { session_destroy(); header('Location: index.php'); exit; }

$isLoggedIn = $_SESSION['exceed_admin'] ?? false;
$isPrimary = $_SESSION['is_primary'] ?? false;

// API endpoint untuk get roster data via AJAX (data tidak terlihat di view source)
if ($isLoggedIn && isset($_GET['ajax']) && $_GET['ajax'] === 'get_roster') {
    header('Content-Type: application/json');
    $roster = db_read('roster');
    $safeData = [];
    foreach ($roster as $p) {
        $safeData[] = [
            'id' => $p['id'],
            'division' => $p['division'] ?? 'warfare',
            'job' => $p['job'] ?? 'player',
            'ign' => strtolower($p['ign']),
            'realname' => strtolower($p['real_name'] ?? ''),
            'ignDisplay' => $p['ign'],
            'realnameDisplay' => $p['real_name'] ?? '',
            'photo' => $p['photo'] ?? '',
            'country' => $p['country'] ?? '-',
            'jobDisplay' => ucfirst(str_replace('_', ' ', $p['job'] ?? 'player')),
            'divisionDisplay' => ucfirst($p['division'] ?? 'Warfare'),
            'jobRaw' => $p['job'] ?? 'player',
            'fullData' => $p
        ];
    }
    echo json_encode($safeData);
    exit;
}

if ($isLoggedIn) {
    // SETTINGS
    if (isset($_POST['save_settings'])) {
        $s = db_read('settings');
        foreach (['site_name','slogan','game','founded','description','discord_url','social_twitter','social_instagram','social_youtube','social_tiktok','social_twitch','marquee_text','email','contact_phone','topup_url'] as $k)
            $s[$k] = trim($_POST[$k] ?? '');
        $s['discord_visible'] = isset($_POST['discord_visible']);
        $s['show_tournaments'] = isset($_POST['show_tournaments']);
        $s['show_topup'] = isset($_POST['show_topup']);
        $s['show_sponsors'] = isset($_POST['show_sponsors']);
        db_write('settings', $s);
        $msg = 'Settings saved.'; $msgType = 'success';
    }
    
    // SPONSORS MANAGEMENT
    if (isset($_POST['add_sponsor'])) {
        $sponsors = db_read('sponsors');
        if (!is_array($sponsors)) $sponsors = [];
        
        $logoPath = '';
        if (!empty($_FILES['sponsor_logo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['sponsor_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
                $fn   = uniqid('sponsor_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/sponsors/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['sponsor_logo']['tmp_name'], $dest))
                    $logoPath = 'assets/uploads/sponsors/' . $fn;
            }
        }
        
        if ($logoPath) {
            $sponsors[] = [
                'id' => uniqid(),
                'name' => trim($_POST['sponsor_name'] ?? ''),
                'logo' => $logoPath,
                'url' => trim($_POST['sponsor_url'] ?? ''),
                'created_at' => date('Y-m-d H:i:s')
            ];
            db_write('sponsors', $sponsors);
            $msg = 'Sponsor added.'; $msgType = 'success';
        } else {
            $msg = 'Please upload a logo image.'; $msgType = 'error';
        }
        header('Location: index.php?page=sponsors'); exit;
    }
    
    if (isset($_POST['edit_sponsor'])) {
        $sponsors = db_read('sponsors');
        $sponsorId = $_POST['sponsor_id'] ?? '';
        $logoPath = '';
        
        if (!empty($_FILES['edit_sponsor_logo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['edit_sponsor_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
                $fn   = uniqid('sponsor_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/sponsors/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['edit_sponsor_logo']['tmp_name'], $dest))
                    $logoPath = 'assets/uploads/sponsors/' . $fn;
            }
        }
        
        foreach ($sponsors as &$s) {
            if ($s['id'] === $sponsorId) {
                $s['name'] = trim($_POST['sponsor_name'] ?? '');
                $s['url'] = trim($_POST['sponsor_url'] ?? '');
                if ($logoPath) {
                    if (!empty($s['logo']) && file_exists(__DIR__ . '/../' . $s['logo'])) {
                        @unlink(__DIR__ . '/../' . $s['logo']);
                    }
                    $s['logo'] = $logoPath;
                }
                break;
            }
        }
        db_write('sponsors', $sponsors);
        header('Location: index.php?page=sponsors'); exit;
    }
    
    if (isset($_GET['del_sponsor'])) {
        $sponsors = db_read('sponsors');
        foreach ($sponsors as $s) {
            if ($s['id'] === $_GET['del_sponsor'] && !empty($s['logo']) && file_exists(__DIR__ . '/../' . $s['logo'])) {
                @unlink(__DIR__ . '/../' . $s['logo']);
            }
        }
        $sponsors = array_values(array_filter($sponsors, fn($s) => $s['id'] !== $_GET['del_sponsor']));
        db_write('sponsors', $sponsors);
        header('Location: index.php?page=sponsors'); exit;
    }

    // CHANGE PASSWORD
    if (isset($_POST['change_password'])) {
        $currentUser = $_SESSION['admin_username'] ?? '';
        $mainAdmin = db_read('admin');
        $admins = db_read('admins');
        if (!is_array($admins)) $admins = [];
        
        if ($currentUser === $mainAdmin['username']) {
            if (password_verify($_POST['old_password'] ?? '', $mainAdmin['password'])) {
                $np = $_POST['new_password'] ?? '';
                if (strlen($np) >= 6) {
                    $mainAdmin['password'] = password_hash($np, PASSWORD_DEFAULT);
                    db_write('admin', $mainAdmin);
                    $msg = 'Password changed.'; $msgType = 'success';
                } else { $msg = 'Min 6 characters.'; $msgType = 'error'; }
            } else { $msg = 'Current password wrong.'; $msgType = 'error'; }
        } else {
            foreach ($admins as &$a) {
                if ($a['username'] === $currentUser) {
                    if (password_verify($_POST['old_password'] ?? '', $a['password'])) {
                        $np = $_POST['new_password'] ?? '';
                        if (strlen($np) >= 6) {
                            $a['password'] = password_hash($np, PASSWORD_DEFAULT);
                            db_write('admins', $admins);
                            $msg = 'Password changed.'; $msgType = 'success';
                        } else { $msg = 'Min 6 characters.'; $msgType = 'error'; }
                    } else { $msg = 'Current password wrong.'; $msgType = 'error'; }
                    break;
                }
            }
        }
    }
    
    // RESET ADMIN PASSWORD
    if (isset($_POST['reset_admin_password']) && $isPrimary) {
        $admins = db_read('admins');
        $username = $_POST['reset_username'] ?? '';
        $newPassword = $_POST['reset_password'] ?? '';
        
        if ($username && strlen($newPassword) >= 6) {
            foreach ($admins as &$a) {
                if ($a['username'] === $username) {
                    $a['password'] = password_hash($newPassword, PASSWORD_DEFAULT);
                    db_write('admins', $admins);
                    $msg = "Password for $username has been reset."; $msgType = 'success';
                    break;
                }
            }
        } else {
            $msg = 'Invalid username or password (min 6 chars).'; $msgType = 'error';
        }
    }

    // ADD NEW ADMIN
    if (isset($_POST['add_admin']) && $isPrimary) {
        $admins = db_read('admins');
        if (!is_array($admins)) $admins = [];
        $username = trim($_POST['new_admin_username'] ?? '');
        $password = $_POST['new_admin_password'] ?? '';
        $mainAdmin = db_read('admin');
        
        if ($username && strlen($password) >= 6) {
            $exists = false;
            if ($username === $mainAdmin['username']) $exists = true;
            foreach ($admins as $a) { if ($a['username'] === $username) $exists = true; }
            
            if (!$exists) {
                $admins[] = [
                    'username' => $username,
                    'password' => password_hash($password, PASSWORD_DEFAULT),
                    'created_at' => date('Y-m-d H:i:s')
                ];
                db_write('admins', $admins);
                $msg = 'New admin added.'; $msgType = 'success';
            } else {
                $msg = 'Username already exists.'; $msgType = 'error';
            }
        } else {
            $msg = 'Username required and password min 6 characters.'; $msgType = 'error';
        }
    }
    
    // DELETE ADMIN
    if (isset($_GET['del_admin']) && $isPrimary) {
        $admins = db_read('admins');
        $currentUser = $_SESSION['admin_username'] ?? '';
        $admins = array_values(array_filter($admins, fn($a) => $a['username'] !== $_GET['del_admin'] && $a['username'] !== $currentUser));
        db_write('admins', $admins);
        header('Location: index.php?page=admins'); exit;
    }

    // UPDATE ORDER
    if (isset($_POST['update_order'])) {
        $roster = db_read('roster');
        $orders = json_decode($_POST['roster_order_json'] ?? '[]', true);
        $newRoster = [];
        
        foreach ($orders as $index => $playerId) {
            foreach ($roster as $p) {
                if ($p['id'] === $playerId) {
                    $p['order'] = $index;
                    $newRoster[] = $p;
                    break;
                }
            }
        }
        
        foreach ($roster as $p) {
            $found = false;
            foreach ($newRoster as $np) {
                if ($np['id'] === $p['id']) { $found = true; break; }
            }
            if (!$found) {
                $p['order'] = count($newRoster);
                $newRoster[] = $p;
            }
        }
        
        usort($newRoster, fn($a,$b) => ($a['order']??0) <=> ($b['order']??0));
        db_write('roster', $newRoster);
        echo 'success';
        exit;
    }

    // MASS DELETE
    if (isset($_POST['mass_delete'])) {
        $roster = db_read('roster');
        $deleteIds = json_decode($_POST['delete_ids_json'] ?? '[]', true);
        foreach ($roster as $p) {
            if (in_array($p['id'], $deleteIds) && !empty($p['photo']) && file_exists(__DIR__ . '/../' . $p['photo'])) {
                @unlink(__DIR__ . '/../' . $p['photo']);
            }
        }
        $roster = array_values(array_filter($roster, fn($p) => !in_array($p['id'], $deleteIds)));
        foreach ($roster as $index => &$p) {
            $p['order'] = $index;
        }
        db_write('roster', $roster);
        echo 'success';
        exit;
    }

    // ADD PLAYER
    if (isset($_POST['add_player'])) {
        $roster   = db_read('roster');
        $photoPath = '';
        if (!empty($_FILES['player_photo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['player_photo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                $fn   = uniqid('player_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/players/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['player_photo']['tmp_name'], $dest))
                    $photoPath = 'assets/uploads/players/' . $fn;
            }
        }
        $achTitles = array_filter(array_map('trim', explode("\n", $_POST['player_achievements'] ?? '')));
        $achArr = [];
        foreach ($achTitles as $line) {
            $parts = explode('|', $line, 2);
            $achArr[] = ['title' => trim($parts[0]), 'year' => trim($parts[1] ?? '')];
        }
        $newOrder = count($roster);
        $roster[] = [
            'id'               => uniqid(),
            'ign'              => trim($_POST['player_ign'] ?? ''),
            'real_name'        => trim($_POST['player_realname'] ?? ''),
            'job'              => trim($_POST['player_job'] ?? 'player'),
            'division'         => trim($_POST['player_division'] ?? 'warfare'),
            'country'          => strtoupper(trim($_POST['player_country'] ?? '')),
            'bio'              => trim($_POST['player_bio'] ?? ''),
            'photo'            => $photoPath,
            'social_instagram' => trim($_POST['player_instagram'] ?? ''),
            'social_twitter'   => trim($_POST['player_twitter'] ?? ''),
            'social_tiktok'    => trim($_POST['player_tiktok'] ?? ''),
            'social_twitch'    => trim($_POST['player_twitch'] ?? ''),
            'achievements'     => $achArr,
            'order'            => $newOrder,
        ];
        db_write('roster', $roster);
        header('Location: index.php?page=roster'); exit;
    }

    // EDIT PLAYER
    if (isset($_POST['edit_player'])) {
        $roster = db_read('roster');
        $playerId = $_POST['player_id'] ?? '';
        foreach ($roster as &$p) {
            if ($p['id'] === $playerId) {
                $p['ign'] = trim($_POST['player_ign'] ?? '');
                $p['real_name'] = trim($_POST['player_realname'] ?? '');
                $p['job'] = trim($_POST['player_job'] ?? 'player');
                $p['division'] = trim($_POST['player_division'] ?? 'warfare');
                $p['country'] = strtoupper(trim($_POST['player_country'] ?? ''));
                $p['bio'] = trim($_POST['player_bio'] ?? '');
                $p['social_instagram'] = trim($_POST['player_instagram'] ?? '');
                $p['social_twitter'] = trim($_POST['player_twitter'] ?? '');
                $p['social_tiktok'] = trim($_POST['player_tiktok'] ?? '');
                $p['social_twitch'] = trim($_POST['player_twitch'] ?? '');
                
                if (!empty($_FILES['player_photo']['name'])) {
                    $ext = strtolower(pathinfo($_FILES['player_photo']['name'], PATHINFO_EXTENSION));
                    if (in_array($ext, ['jpg','jpeg','png','gif','webp'])) {
                        $fn = uniqid('player_') . '.' . $ext;
                        $dest = __DIR__ . '/../assets/uploads/players/' . $fn;
                        @mkdir(dirname($dest), 0755, true);
                        if (move_uploaded_file($_FILES['player_photo']['tmp_name'], $dest)) {
                            if (!empty($p['photo']) && file_exists(__DIR__ . '/../' . $p['photo'])) {
                                @unlink(__DIR__ . '/../' . $p['photo']);
                            }
                            $p['photo'] = 'assets/uploads/players/' . $fn;
                        }
                    }
                }
                
                $achTitles = array_filter(array_map('trim', explode("\n", $_POST['player_achievements'] ?? '')));
                $achArr = [];
                foreach ($achTitles as $line) {
                    $parts = explode('|', $line, 2);
                    $achArr[] = ['title' => trim($parts[0]), 'year' => trim($parts[1] ?? '')];
                }
                $p['achievements'] = $achArr;
                break;
            }
        }
        db_write('roster', $roster);
        header('Location: index.php?page=roster'); exit;
    }

    // DELETE SINGLE PLAYER
    if (isset($_GET['del_player'])) {
        $roster = db_read('roster');
        foreach ($roster as $p) {
            if ($p['id'] === $_GET['del_player'] && !empty($p['photo']) && file_exists(__DIR__ . '/../' . $p['photo'])) {
                @unlink(__DIR__ . '/../' . $p['photo']);
            }
        }
        $roster = array_values(array_filter($roster, fn($p) => $p['id'] !== $_GET['del_player']));
        foreach ($roster as $index => &$p) {
            $p['order'] = $index;
        }
        db_write('roster', $roster);
        header('Location: index.php?page=roster'); exit;
    }

    // ADD ACHIEVEMENT
    if (isset($_POST['add_achievement'])) {
        $achievements = db_read('achievements');
        $logoPath = '';
        if (!empty($_FILES['ach_logo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['ach_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
                $fn   = uniqid('ach_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/tournaments/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['ach_logo']['tmp_name'], $dest))
                    $logoPath = 'assets/uploads/tournaments/' . $fn;
            }
        }
        $achievements[] = [
            'id'          => uniqid(),
            'title'       => trim($_POST['ach_title'] ?? ''),
            'tournament'  => trim($_POST['ach_tournament'] ?? ''),
            'placement'   => trim($_POST['ach_placement'] ?? ''),
            'date'        => trim($_POST['ach_date'] ?? ''),
            'logo'        => $logoPath,
            'description' => trim($_POST['ach_description'] ?? ''),
        ];
        db_write('achievements', $achievements);
        header('Location: index.php?page=achievements'); exit;
    }
    
    // EDIT ACHIEVEMENT
    if (isset($_POST['edit_achievement'])) {
        $achievements = db_read('achievements');
        $achId = $_POST['achievement_id'] ?? '';
        $logoPath = '';
        
        if (!empty($_FILES['edit_ach_logo']['name'])) {
            $ext = strtolower(pathinfo($_FILES['edit_ach_logo']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['jpg','jpeg','png','gif','webp','svg'])) {
                $fn   = uniqid('ach_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/tournaments/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['edit_ach_logo']['tmp_name'], $dest))
                    $logoPath = 'assets/uploads/tournaments/' . $fn;
            }
        }
        
        foreach ($achievements as &$a) {
            if ($a['id'] === $achId) {
                $a['title'] = trim($_POST['ach_title'] ?? '');
                $a['tournament'] = trim($_POST['ach_tournament'] ?? '');
                $a['placement'] = trim($_POST['ach_placement'] ?? '');
                $a['date'] = trim($_POST['ach_date'] ?? '');
                $a['description'] = trim($_POST['ach_description'] ?? '');
                if ($logoPath) {
                    if (!empty($a['logo']) && file_exists(__DIR__ . '/../' . $a['logo'])) {
                        @unlink(__DIR__ . '/../' . $a['logo']);
                    }
                    $a['logo'] = $logoPath;
                }
                break;
            }
        }
        db_write('achievements', $achievements);
        header('Location: index.php?page=achievements'); exit;
    }
    
    // DELETE ACHIEVEMENT
    if (isset($_GET['del_ach'])) {
        $achievements = db_read('achievements');
        foreach ($achievements as $a) {
            if ($a['id'] === $_GET['del_ach'] && !empty($a['logo']) && file_exists(__DIR__ . '/../' . $a['logo'])) {
                @unlink(__DIR__ . '/../' . $a['logo']);
            }
        }
        $achievements = array_values(array_filter($achievements, fn($a) => $a['id'] !== $_GET['del_ach']));
        db_write('achievements', $achievements);
        header('Location: index.php?page=achievements'); exit;
    }

    // ADD TOURNAMENT
    if (isset($_POST['add_tournament'])) {
        $tournaments = db_read('tournaments');
        $videoPath = '';
        
        if (!empty($_FILES['tournament_video_file']['name'])) {
            $ext = strtolower(pathinfo($_FILES['tournament_video_file']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', 'webm', 'ogg'])) {
                $fn   = uniqid('video_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/videos/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['tournament_video_file']['tmp_name'], $dest))
                    $videoPath = 'assets/uploads/videos/' . $fn;
            }
        }
        
        $videoUrl = trim($_POST['tournament_video_url'] ?? '');
        if (empty($videoPath) && !empty($videoUrl)) {
            if (preg_match('/youtube\.com\/watch\?v=([^\&\?]+)/', $videoUrl, $id)) {
                $videoPath = 'https://www.youtube.com/embed/' . $id[1];
            } elseif (preg_match('/youtu\.be\/([^\?\&]+)/', $videoUrl, $id)) {
                $videoPath = 'https://www.youtube.com/embed/' . $id[1];
            } else {
                $videoPath = $videoUrl;
            }
        }
        
        $tournaments[] = [
            'id'        => uniqid(),
            'title'     => trim($_POST['tournament_title'] ?? ''),
            'date'      => trim($_POST['tournament_date'] ?? ''),
            'video'     => $videoPath,
        ];
        db_write('tournaments', $tournaments);
        header('Location: index.php?page=tournaments'); exit;
    }
    
    // EDIT TOURNAMENT
    if (isset($_POST['edit_tournament'])) {
        $tournaments = db_read('tournaments');
        $tournamentId = $_POST['tournament_id'] ?? '';
        $videoPath = '';
        
        if (!empty($_FILES['edit_tournament_video']['name'])) {
            $ext = strtolower(pathinfo($_FILES['edit_tournament_video']['name'], PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', 'webm', 'ogg'])) {
                $fn   = uniqid('video_') . '.' . $ext;
                $dest = __DIR__ . '/../assets/uploads/videos/' . $fn;
                @mkdir(dirname($dest), 0755, true);
                if (move_uploaded_file($_FILES['edit_tournament_video']['tmp_name'], $dest))
                    $videoPath = 'assets/uploads/videos/' . $fn;
            }
        }
        
        $videoUrl = trim($_POST['tournament_video_url'] ?? '');
        if (empty($videoPath) && !empty($videoUrl)) {
            if (preg_match('/youtube\.com\/watch\?v=([^\&\?]+)/', $videoUrl, $id)) {
                $videoPath = 'https://www.youtube.com/embed/' . $id[1];
            } elseif (preg_match('/youtu\.be\/([^\?\&]+)/', $videoUrl, $id)) {
                $videoPath = 'https://www.youtube.com/embed/' . $id[1];
            } else {
                $videoPath = $videoUrl;
            }
        }
        
        foreach ($tournaments as &$t) {
            if ($t['id'] === $tournamentId) {
                $t['title'] = trim($_POST['tournament_title'] ?? '');
                $t['date'] = trim($_POST['tournament_date'] ?? '');
                if ($videoPath) {
                    if (!empty($t['video']) && !filter_var($t['video'], FILTER_VALIDATE_URL) && file_exists(__DIR__ . '/../' . $t['video'])) {
                        @unlink(__DIR__ . '/../' . $t['video']);
                    }
                    $t['video'] = $videoPath;
                } elseif (!empty($videoUrl)) {
                    $t['video'] = $videoPath;
                }
                break;
            }
        }
        db_write('tournaments', $tournaments);
        header('Location: index.php?page=tournaments'); exit;
    }
    
    // DELETE TOURNAMENT
    if (isset($_GET['del_tournament'])) {
        $tournaments = db_read('tournaments');
        foreach ($tournaments as $t) {
            if ($t['id'] === $_GET['del_tournament'] && !empty($t['video']) && !filter_var($t['video'], FILTER_VALIDATE_URL) && file_exists(__DIR__ . '/../' . $t['video'])) {
                @unlink(__DIR__ . '/../' . $t['video']);
            }
        }
        $tournaments = array_values(array_filter($tournaments, fn($t) => $t['id'] !== $_GET['del_tournament']));
        db_write('tournaments', $tournaments);
        header('Location: index.php?page=tournaments'); exit;
    }

    // ADD NEWS
    if (isset($_POST['add_news'])) {
        $news   = db_read('news');
        $news[] = [
            'id'       => uniqid(),
            'title'    => trim($_POST['news_title'] ?? ''),
            'date'     => trim($_POST['news_date'] ?? date('Y-m-d')),
            'category' => strtoupper(trim($_POST['news_category'] ?? 'UPDATE')),
            'content'  => trim($_POST['news_content'] ?? ''),
            'visible'  => true,
        ];
        db_write('news', $news);
        header('Location: index.php?page=news'); exit;
    }
    
    // EDIT NEWS
    if (isset($_POST['edit_news'])) {
        $news = db_read('news');
        $newsId = $_POST['news_id'] ?? '';
        foreach ($news as &$n) {
            if ($n['id'] === $newsId) {
                $n['title'] = trim($_POST['news_title'] ?? '');
                $n['date'] = trim($_POST['news_date'] ?? date('Y-m-d'));
                $n['category'] = strtoupper(trim($_POST['news_category'] ?? 'UPDATE'));
                $n['content'] = trim($_POST['news_content'] ?? '');
                break;
            }
        }
        db_write('news', $news);
        header('Location: index.php?page=news'); exit;
    }
    
    // TOGGLE NEWS
    if (isset($_GET['toggle_news'])) {
        $news = db_read('news');
        foreach ($news as &$n) { if ($n['id'] === $_GET['toggle_news']) { $n['visible'] = !($n['visible'] ?? true); break; } }
        db_write('news', $news);
        header('Location: index.php?page=news'); exit;
    }
    
    // DELETE NEWS
    if (isset($_GET['del_news'])) {
        db_write('news', array_values(array_filter(db_read('news'), fn($n) => $n['id'] !== $_GET['del_news'])));
        header('Location: index.php?page=news'); exit;
    }
}

$settings     = db_read('settings');
$achievements = db_read('achievements');
$news         = db_read('news');
$roster       = db_read('roster');
$tournaments  = db_read('tournaments');
$admins       = db_read('admins');
$sponsors     = db_read('sponsors');
usort($roster, fn($a,$b) => ($a['order']??0) <=> ($b['order']??0));

$totalPlayers = count($roster);
$totalPages = ceil($totalPlayers / $itemsPerPage);
$paginatedRoster = array_slice($roster, $offset, $itemsPerPage);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
<title>EXCEED Admin Panel</title>
<link rel="icon" type="image/png" href="../assets/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Rajdhani:wght@400;500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/admin.css">
</head>
<body>

<?php if (!$isLoggedIn): ?>
<div class="login-wrap">
  <div class="login-box">
    <div class="login-logo"><img src="../assets/logo.png" alt="EXCEED"><span class="login-logo-text">EXCEED</span></div>
    <h1 class="login-title">Admin Panel</h1>
    <p class="login-sub">// RESTRICTED ACCESS</p>
    <?php if ($msg): ?><div class="msg <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>
    <form method="post">
      <div class="form-group"><label>Username</label><input type="text" name="username" required autocomplete="username"></div>
      <div class="form-group" style="margin-top:16px"><label>Password</label><input type="password" name="password" required autocomplete="current-password"></div>
      <button type="submit" name="admin_login" class="btn-submit login-btn">Login</button>
    </form>
  </div>
</div>

<?php else: ?>

<!-- Mobile Menu Toggle -->
<button class="mobile-menu-toggle" id="mobileMenuToggle">
  <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
    <line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>
  </svg>
</button>
<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="sidebar" id="sidebar">
  <div class="sidebar-logo">
    <img src="../assets/logo.png" alt="EXCEED">
    <div><span class="sidebar-logo-text">EXCEED</span><span class="sidebar-logo-sub">Admin Panel</span></div>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-sec">Main</div>
    <a href="index.php?page=dashboard" class="sidebar-link <?= $page==='dashboard'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>Dashboard</a>
    <div class="nav-sec">Content</div>
    <a href="index.php?page=roster" class="sidebar-link <?= $page==='roster'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>Roster</a>
    <a href="index.php?page=achievements" class="sidebar-link <?= $page==='achievements'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>Achievements</a>
    <a href="index.php?page=tournaments" class="sidebar-link <?= $page==='tournaments'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>Highlights</a>
    <a href="index.php?page=news" class="sidebar-link <?= $page==='news'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>News</a>
    <a href="index.php?page=sponsors" class="sidebar-link <?= $page==='sponsors'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/><circle cx="12" cy="12" r="4"/></svg>Sponsors</a>
    <?php if ($isPrimary): ?>
    <div class="nav-sec">System</div>
    <a href="index.php?page=admins" class="sidebar-link <?= $page==='admins'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>Admins</a>
    <?php endif; ?>
    <a href="index.php?page=settings" class="sidebar-link <?= $page==='settings'?'active':'' ?>"><svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>Settings</a>
  </nav>
  <div class="sidebar-footer"><a href="index.php?logout=1"><svg width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>Logout</a></div>
</aside>

<div class="main">
  <div class="topbar">
    <div><div class="topbar-title"><?= strtoupper($page) ?></div><div class="topbar-sub">// EXCEED ADMIN</div></div>
    <div class="topbar-right"><a href="../index.php" target="_blank">View Site</a></div>
  </div>
  <div class="content">
    <?php if ($msg): ?><div class="msg <?= $msgType ?>"><?= htmlspecialchars($msg) ?></div><?php endif; ?>

    <!-- DASHBOARD PAGE -->
    <?php if ($page === 'dashboard'): ?>
    <div class="cards-row">
      <div class="stat-card"><div class="stat-card-num"><?= count($roster) ?></div><div class="stat-card-label">Members</div></div>
      <div class="stat-card"><div class="stat-card-num"><?= count($achievements) ?></div><div class="stat-card-label">Achievements</div></div>
      <div class="stat-card"><div class="stat-card-num"><?= count($tournaments) ?></div><div class="stat-card-label">Highlights</div></div>
      <div class="stat-card"><div class="stat-card-num"><?= count($news) ?></div><div class="stat-card-label">News Posts</div></div>
      <div class="stat-card"><div class="stat-card-num"><?= count($sponsors) ?></div><div class="stat-card-label">Sponsors</div></div>
    </div>
    <div class="form-card" style="padding:36px"><p style="font-family:var(--mono);font-size:12px;letter-spacing:.1em;color:var(--w50);line-height:2">Welcome to EXCEED admin panel.<br>Manage roster (drag to reorder), achievements, tournament highlights, news, sponsors, and site settings.</p></div>

    <!-- ROSTER PAGE -->
    <?php elseif ($page === 'roster'): ?>
    <div style="margin-bottom:24px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px">
      <div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <div style="position:relative">
          <input type="text" id="searchInput" placeholder="Search by IGN or Real Name..." style="background:var(--dark3);border:1px solid var(--border2);color:var(--white);padding:10px 16px 10px 36px;border-radius:8px;width:260px;font-family:var(--body);font-size:13px">
          <svg style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;color:var(--w50)" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
        </div>
        <button type="button" id="clearSearchBtn" class="btn-sm" style="display:none">Clear</button>
      </div>
      <button type="button" id="openAddPlayerModalBtn" class="btn-submit" style="display:flex;align-items:center;gap:8px"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>Add New Player</button>
    </div>

    <div class="form-card" style="padding:0">
      <div style="padding:20px 24px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px">
        <div class="form-title" style="padding:0;border:none">Current Roster <span style="font-family:var(--mono);font-size:12px;color:var(--w30)" id="rosterCount">(<?= $totalPlayers ?> players)</span></div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <button type="button" class="filter-btn active" data-filter="all">ALL</button>
          <button type="button" class="filter-btn" data-filter="warfare">WARFARE</button>
          <button type="button" class="filter-btn" data-filter="operation">OPERATION</button>
          <button type="button" class="filter-btn" data-filter="staff">STAFF</button>
        </div>
      </div>
      <div style="overflow-x:auto">
        <table class="data-table" style="width:100%;min-width:800px">
          <thead>
            <tr>
              <th style="width:40px;text-align:center"><input type="checkbox" id="selectAllCheckbox" style="width:16px;height:16px;cursor:pointer;margin:0"></th>
              <th style="width:50px"></th>
              <th style="width:80px">Photo</th>
              <th>IGN / Real Name</th>
              <th style="width:120px">Position</th>
              <th style="width:100px">Division</th>
              <th style="width:80px">Country</th>
              <th style="width:140px">Actions</th>
            </tr>
          </thead>
          <tbody id="rosterSortable"></tbody>
        </table>
      </div>
      <div style="padding:20px 24px;border-top:1px solid var(--border);display:flex;justify-content:center">
        <div class="pagination" id="paginationContainer"></div>
      </div>
      <div style="padding:16px 24px;border-top:1px solid var(--border);background:var(--dark3);display:flex;gap:12px;align-items:center;flex-wrap:wrap">
        <button type="button" id="saveOrderBtn" class="btn-submit" style="padding:8px 20px">Save Order</button>
        <button type="button" id="deleteSelectedBtn" class="btn-danger" style="padding:8px 20px">Delete Selected</button>
        <button type="button" id="selectAllBtn" class="btn-sm" style="padding:8px 20px">Select All</button>
        <span style="font-family:var(--mono);font-size:11px;color:var(--w30);margin-left:auto">Drag ⋮⋮ to reorder rows</span>
      </div>
    </div>

    <!-- ADD PLAYER MODAL -->
    <div id="addPlayerModal" class="modal"><div class="modal-content"><div class="modal-header"><span>Add New Player</span><button class="modal-close" onclick="closeAddPlayerModal()">&times;</button></div>
    <form method="post" enctype="multipart/form-data" action="index.php?page=roster"><div class="form-grid">
      <div class="form-group"><label>IGN *</label><input type="text" name="player_ign" required></div>
      <div class="form-group"><label>Real Name</label><input type="text" name="player_realname"></div>
      <div class="form-group"><label>Position *</label><select name="player_job" required><option value="player">Player</option><option value="squad_leader">Squad Leader</option><option value="commander">Commander</option><option value="analyst">Analyst</option><option value="coach">Coach</option><option value="manager">Manager</option></select></div>
      <div class="form-group"><label>Division</label><select name="player_division"><option value="warfare">Warfare</option><option value="operation">Operation</option></select></div>
      <div class="form-group"><label>Country</label><input type="text" name="player_country" maxlength="4"></div>
      <div class="form-group"><label>Photo</label><input type="file" name="player_photo" accept="image/*"></div>
      <div class="form-group"><label>Instagram</label><input type="url" name="player_instagram"></div>
      <div class="form-group"><label>Twitter</label><input type="url" name="player_twitter"></div>
      <div class="form-group"><label>TikTok</label><input type="url" name="player_tiktok"></div>
      <div class="form-group"><label>Twitch</label><input type="url" name="player_twitch"></div>
      <div class="form-group full"><label>Bio</label><textarea name="player_bio" rows="3"></textarea></div>
      <div class="form-group full"><label>Personal Achievements (Title|Year)</label><textarea name="player_achievements" rows="4"></textarea></div>
    </div><div style="margin-top:24px;display:flex;justify-content:flex-end;gap:12px"><button type="button" class="btn-sm" onclick="closeAddPlayerModal()">Cancel</button><button type="submit" name="add_player" class="btn-submit">Add Player</button></div></form></div></div>

    <!-- EDIT PLAYER MODAL -->
    <div id="editModal" class="modal"><div class="modal-content"><div class="modal-header"><span>Edit Player</span><button class="modal-close" onclick="closeEditModal()">&times;</button></div>
    <form method="post" enctype="multipart/form-data" action="index.php?page=roster"><input type="hidden" name="player_id" id="edit_id"><div class="form-grid">
      <div class="form-group"><label>IGN</label><input type="text" name="player_ign" id="edit_ign"></div>
      <div class="form-group"><label>Real Name</label><input type="text" name="player_realname" id="edit_realname"></div>
      <div class="form-group"><label>Position</label><select name="player_job" id="edit_job"><option value="player">Player</option><option value="squad_leader">Squad Leader</option><option value="commander">Commander</option><option value="analyst">Analyst</option><option value="coach">Coach</option><option value="manager">Manager</option></select></div>
      <div class="form-group"><label>Division</label><select name="player_division" id="edit_division"><option value="warfare">Warfare</option><option value="operation">Operation</option></select></div>
      <div class="form-group"><label>Country</label><input type="text" name="player_country" id="edit_country"></div>
      <div class="form-group"><label>New Photo</label><input type="file" name="player_photo" accept="image/*"></div>
      <div class="form-group"><label>Instagram</label><input type="url" name="player_instagram" id="edit_instagram"></div>
      <div class="form-group"><label>Twitter</label><input type="url" name="player_twitter" id="edit_twitter"></div>
      <div class="form-group"><label>TikTok</label><input type="url" name="player_tiktok" id="edit_tiktok"></div>
      <div class="form-group"><label>Twitch</label><input type="url" name="player_twitch" id="edit_twitch"></div>
      <div class="form-group full"><label>Bio</label><textarea name="player_bio" id="edit_bio" rows="3"></textarea></div>
      <div class="form-group full"><label>Personal Achievements (Title|Year)</label><textarea name="player_achievements" id="edit_achievements" rows="4"></textarea></div>
    </div><div style="margin-top:24px;display:flex;justify-content:flex-end;gap:12px"><button type="button" class="btn-sm" onclick="closeEditModal()">Cancel</button><button type="submit" name="edit_player" class="btn-submit">Save Changes</button></div></form></div></div>

    <script>
    // Data diambil via AJAX - TIDAK TERLIHAT DI VIEW SOURCE
    let allRosterData = [];
    let currentFilter = 'all';
    let currentSearch = '';
    let currentPage = <?= $currentPage ?>;
    let itemsPerPage = <?= $itemsPerPage ?>;
    
    // Load data dari API endpoint
    fetch(window.location.pathname + '?ajax=get_roster')
        .then(response => response.json())
        .then(data => {
            allRosterData = data;
            renderTable();
        })
        .catch(error => console.error('Error loading roster:', error));
    
    function renderTable() {
        let filteredData = allRosterData.filter(player => {
            let filterMatch = false;
            const isStaff = (player.job === 'analyst' || player.job === 'coach' || player.job === 'manager');
            if (currentFilter === 'all') filterMatch = true;
            else if (currentFilter === 'staff' && isStaff) filterMatch = true;
            else if (currentFilter === 'warfare' && player.division === 'warfare' && !isStaff) filterMatch = true;
            else if (currentFilter === 'operation' && player.division === 'operation' && !isStaff) filterMatch = true;
            let searchMatch = true;
            if (currentSearch) searchMatch = player.ign.includes(currentSearch) || player.realname.includes(currentSearch);
            return filterMatch && searchMatch;
        });
        
        const totalFiltered = filteredData.length;
        const totalRows = allRosterData.length;
        const rosterCountSpan = document.getElementById('rosterCount');
        if (rosterCountSpan) rosterCountSpan.innerHTML = `(${totalFiltered} / ${totalRows} players)`;
        
        const totalPages = Math.ceil(totalFiltered / itemsPerPage);
        if (currentPage > totalPages) currentPage = 1;
        const start = (currentPage - 1) * itemsPerPage;
        const paginatedData = filteredData.slice(start, start + itemsPerPage);
        
        const tbody = document.getElementById('rosterSortable');
        if (!tbody) return;
        tbody.innerHTML = '';
        
        const roleStyles = { commander: { bg: 'rgba(255,215,0,0.15)', border: 'rgba(255,215,0,0.3)', color: '#ffd700' }, squad_leader: { bg: 'rgba(192,192,192,0.15)', border: 'rgba(192,192,192,0.3)', color: '#c0c0c0' }, analyst: { bg: 'rgba(100,150,255,0.15)', border: 'rgba(100,150,255,0.3)', color: '#6496ff' }, coach: { bg: 'rgba(100,255,150,0.15)', border: 'rgba(100,255,150,0.3)', color: '#64ff96' }, manager: { bg: 'rgba(255,200,100,0.15)', border: 'rgba(255,200,100,0.3)', color: '#ffc864' } };
        const defaultStyle = { bg: 'var(--w10)', border: 'var(--border)', color: 'var(--w50)' };
        
        paginatedData.forEach(player => {
            const style = roleStyles[player.jobRaw] || defaultStyle;
            const row = document.createElement('tr');
            row.className = 'sortable-row';
            row.setAttribute('data-id', player.id);
            row.setAttribute('data-division', player.division);
            row.setAttribute('data-job', player.job);
            row.setAttribute('data-ign', player.ign);
            row.setAttribute('data-realname', player.realname);
            row.innerHTML = `<td style="text-align:center"><input type="checkbox" value="${player.id}" class="delete-checkbox" style="width:16px;height:16px;cursor:pointer"></td><td style="text-align:center"><span class="drag-handle" title="Drag to reorder">⋮⋮</span></td><td>${player.photo ? `<img src="../${player.photo}" class="thumb">` : '<div style="width:48px;height:48px;background:var(--dark3);border-radius:8px;display:flex;align-items:center;justify-content:center;color:var(--w30)">—</div>'}</td><td><strong style="font-family:var(--head);font-size:16px">${escapeHtml(player.ignDisplay)}</strong>${player.realnameDisplay ? `<br><span style="font-size:11px;color:var(--w50)">${escapeHtml(player.realnameDisplay)}</span>` : ''}</td><td><span class="badge" style="background:${style.bg};border-color:${style.border};color:${style.color}">${player.jobDisplay}</span></td><td><span class="badge" style="background:${player.division === 'operation' ? 'rgba(100,255,150,0.1)' : 'var(--w10)'}">${player.divisionDisplay}</span></td><td><span style="font-family:var(--mono);font-size:12px">${escapeHtml(player.country)}</span></td><td class="actions"><button type="button" class="btn-edit" onclick='openEditModal(${JSON.stringify(player.fullData).replace(/'/g, "\\'")})'>Edit</button><a href="index.php?page=roster&del_player=${player.id}" class="btn-danger" onclick="return confirm('Remove this player?')">Delete</a></td>`;
            tbody.appendChild(row);
        });
        updatePagination(totalPages);
        makeRowsDraggable();
    }
    
    function updatePagination(totalPages) {
        const paginationContainer = document.getElementById('paginationContainer');
        if (!paginationContainer) return;
        if (totalPages <= 1) { paginationContainer.innerHTML = ''; return; }
        let html = '';
        if (currentPage > 1) html += `<a href="#" data-page="${currentPage-1}">‹ Prev</a>`;
        for (let i = 1; i <= totalPages; i++) html += `<a href="#" data-page="${i}" class="${i === currentPage ? 'active' : ''}">${i}</a>`;
        if (currentPage < totalPages) html += `<a href="#" data-page="${currentPage+1}">Next ›</a>`;
        paginationContainer.innerHTML = html;
        paginationContainer.querySelectorAll('a').forEach(link => { link.addEventListener('click', function(e) { e.preventDefault(); const page = parseInt(this.getAttribute('data-page')); if (!isNaN(page)) { currentPage = page; renderTable(); } }); });
    }
    
    function escapeHtml(str) { if (!str) return ''; return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    
    document.querySelectorAll('.filter-btn').forEach(btn => { btn.addEventListener('click', function() { currentFilter = this.getAttribute('data-filter'); currentPage = 1; document.querySelectorAll('.filter-btn').forEach(b => { b.style.background = 'transparent'; b.style.color = 'var(--w50)'; b.style.borderColor = 'var(--border)'; }); this.style.background = 'var(--dark3)'; this.style.color = 'var(--w70)'; this.style.borderColor = 'var(--border)'; renderTable(); }); });
    
    const searchInput = document.getElementById('searchInput');
    const clearSearchBtn = document.getElementById('clearSearchBtn');
    if (searchInput) { searchInput.addEventListener('input', function() { currentSearch = this.value.toLowerCase().trim(); currentPage = 1; if (clearSearchBtn) clearSearchBtn.style.display = currentSearch ? 'inline-block' : 'none'; renderTable(); }); }
    if (clearSearchBtn) { clearSearchBtn.addEventListener('click', function() { searchInput.value = ''; currentSearch = ''; currentPage = 1; this.style.display = 'none'; renderTable(); }); }
    
    let draggedRow = null;
    function makeRowsDraggable() { const tbody = document.getElementById('rosterSortable'); if (!tbody) return; const rows = tbody.querySelectorAll('.sortable-row'); rows.forEach(row => { row.setAttribute('draggable', true); row.removeEventListener('dragstart', row._dragStartHandler); row.removeEventListener('dragend', row._dragEndHandler); row.removeEventListener('dragover', row._dragOverHandler); row.removeEventListener('drop', row._dropHandler); row._dragStartHandler = function(e) { draggedRow = this; this.classList.add('dragging'); e.dataTransfer.setData('text/plain', ''); }; row._dragEndHandler = function(e) { this.classList.remove('dragging'); draggedRow = null; }; row._dragOverHandler = function(e) { e.preventDefault(); e.dataTransfer.dropEffect = 'move'; }; row._dropHandler = function(e) { e.preventDefault(); if (draggedRow && draggedRow !== this) { const parent = this.parentNode; if (draggedRow.parentNode === parent) { const children = Array.from(parent.children); const draggedIndex = children.indexOf(draggedRow); const targetIndex = children.indexOf(this); if (draggedIndex < targetIndex) parent.insertBefore(draggedRow, this.nextSibling); else parent.insertBefore(draggedRow, this); } } }; row.addEventListener('dragstart', row._dragStartHandler); row.addEventListener('dragend', row._dragEndHandler); row.addEventListener('dragover', row._dragOverHandler); row.addEventListener('drop', row._dropHandler); }); }
    
    document.getElementById('saveOrderBtn')?.addEventListener('click', function() { const visibleRows = Array.from(document.querySelectorAll('#rosterSortable .sortable-row')); const order = visibleRows.map(row => row.getAttribute('data-id')); if (!order.length) { showNotification('No rows to save', 'error'); return; } fetch(window.location.pathname, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'update_order=1&roster_order_json=' + JSON.stringify(order) }).then(res => res.text()).then(data => { if (data === 'success') { showNotification('Order saved!', 'success'); const newOrder = []; order.forEach(id => { const player = allRosterData.find(p => p.id === id); if (player) newOrder.push(player); }); allRosterData = newOrder; renderTable(); } else showNotification('Failed to save order', 'error'); }).catch(() => showNotification('Error saving order', 'error')); });
    
    document.getElementById('deleteSelectedBtn')?.addEventListener('click', function() { const selected = Array.from(document.querySelectorAll('.delete-checkbox:checked')).map(cb => cb.value); if (!selected.length) { showNotification('No players selected', 'error'); return; } if (confirm(`Delete ${selected.length} player(s)?`)) { fetch(window.location.pathname, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'mass_delete=1&delete_ids_json=' + JSON.stringify(selected) }).then(res => res.text()).then(data => { if (data === 'success') { showNotification('Deleted!', 'success'); allRosterData = allRosterData.filter(p => !selected.includes(p.id)); renderTable(); } else showNotification('Failed to delete', 'error'); }).catch(() => showNotification('Error deleting', 'error')); } });
    
    const selectAllCheckbox = document.getElementById('selectAllCheckbox');
    document.getElementById('selectAllBtn')?.addEventListener('click', function() { const visibleCheckboxes = document.querySelectorAll('#rosterSortable .delete-checkbox'); const allChecked = visibleCheckboxes.length && Array.from(visibleCheckboxes).every(cb => cb.checked); visibleCheckboxes.forEach(cb => cb.checked = !allChecked); if (selectAllCheckbox) selectAllCheckbox.checked = !allChecked; this.textContent = allChecked ? 'Select All' : 'Deselect All'; });
    if (selectAllCheckbox) { selectAllCheckbox.addEventListener('change', function() { document.querySelectorAll('#rosterSortable .delete-checkbox').forEach(cb => cb.checked = this.checked); }); }
    
    function showNotification(msg, type) { const n = document.createElement('div'); n.className = `notification ${type}`; n.textContent = msg; document.body.appendChild(n); setTimeout(() => n.remove(), 3000); }
    
    function openAddPlayerModal() { document.getElementById('addPlayerModal').classList.add('active'); }
    function closeAddPlayerModal() { document.getElementById('addPlayerModal').classList.remove('active'); }
    document.getElementById('openAddPlayerModalBtn')?.addEventListener('click', openAddPlayerModal);
    
    function openEditModal(p) { document.getElementById('edit_id').value = p.id; document.getElementById('edit_ign').value = p.ign || ''; document.getElementById('edit_realname').value = p.real_name || ''; document.getElementById('edit_job').value = p.job || 'player'; document.getElementById('edit_division').value = p.division || 'warfare'; document.getElementById('edit_country').value = p.country || ''; document.getElementById('edit_instagram').value = p.social_instagram || ''; document.getElementById('edit_twitter').value = p.social_twitter || ''; document.getElementById('edit_tiktok').value = p.social_tiktok || ''; document.getElementById('edit_twitch').value = p.social_twitch || ''; document.getElementById('edit_bio').value = p.bio || ''; let achStr = ''; if (p.achievements && p.achievements.length) achStr = p.achievements.map(a => a.title + (a.year ? '|' + a.year : '')).join('\n'); document.getElementById('edit_achievements').value = achStr; document.getElementById('editModal').classList.add('active'); }
    function closeEditModal() { document.getElementById('editModal').classList.remove('active'); }
    
    window.onclick = function(e) { if (e.target.classList.contains('modal')) e.target.classList.remove('active'); }
    </script>
    <?php endif; ?>

    <!-- ACHIEVEMENTS PAGE -->
    <?php if ($page === 'achievements'): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Add Team Achievement</div>
    <form method="post" enctype="multipart/form-data"><div class="form-grid">
      <div class="form-group"><label>Title *</label><input type="text" name="ach_title" required></div>
      <div class="form-group"><label>Tournament *</label><input type="text" name="ach_tournament" required></div>
            <div class="form-group"><label>Placement</label><input type="text" name="ach_placement"></div>
      <div class="form-group"><label>Date (Year-Month)</label><input type="month" name="ach_date"></div>
      <div class="form-group"><label>Tournament Logo</label><input type="file" name="ach_logo" accept="image/*"></div>
      <div class="form-group full"><label>Description</label><textarea name="ach_description" rows="3"></textarea></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="add_achievement" class="btn-submit">Add Achievement</button></div></form></div>
    <div class="form-card" style="padding:0"><div class="form-title">All Achievements (<?= count($achievements) ?>)</div>
    <div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Logo</th><th>Title</th><th>Tournament</th><th>Placement</th><th>Date</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($achievements as $ach): ?><tr><td><?php if ($ach['logo']): ?><img src="../<?= htmlspecialchars($ach['logo']) ?>" class="thumb-landscape"><?php else: ?>—<?php endif; ?></td>
    <td><?= htmlspecialchars($ach['title']) ?></td>
    <td><?= htmlspecialchars($ach['tournament']) ?></td>
    <td><span class="badge badge-on"><?= htmlspecialchars($ach['placement']) ?></span></td>
    <td><?= htmlspecialchars($ach['date'] ?? '') ?></td>
    <td><td class="actions"><button type="button" class="btn-edit" onclick='openEditAchievementModal(<?= json_encode($ach) ?>)'>Edit</button><a href="index.php?page=achievements&del_ach=<?= $ach['id'] ?>" class="btn-danger" onclick="return confirm('Delete?')">Delete</a></td>
    </tr><?php endforeach; ?></tbody>
    </table></div></div>
    <div id="editAchievementModal" class="modal"><div class="modal-content"><div class="modal-header"><span>Edit Achievement</span><button class="modal-close" onclick="closeEditAchievementModal()">&times;</button></div>
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="achievement_id" id="edit_ach_id"><div class="form-grid">
      <div class="form-group"><label>Title *</label><input type="text" name="ach_title" id="edit_ach_title" required></div>
      <div class="form-group"><label>Tournament *</label><input type="text" name="ach_tournament" id="edit_ach_tournament" required></div>
      <div class="form-group"><label>Placement</label><input type="text" name="ach_placement" id="edit_ach_placement"></div>
      <div class="form-group"><label>Date</label><input type="month" name="ach_date" id="edit_ach_date"></div>
      <div class="form-group"><label>New Logo</label><input type="file" name="edit_ach_logo" accept="image/*"></div>
      <div class="form-group full"><label>Description</label><textarea name="ach_description" id="edit_ach_description" rows="3"></textarea></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="edit_achievement" class="btn-submit">Save Changes</button></div></form></div></div>
    <?php endif; ?>

    <!-- TOURNAMENTS PAGE -->
    <?php if ($page === 'tournaments'): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Add Tournament Highlight</div>
    <form method="post" enctype="multipart/form-data"><div class="form-grid">
      <div class="form-group"><label>Tournament Title *</label><input type="text" name="tournament_title" required></div>
      <div class="form-group"><label>Date</label><input type="text" name="tournament_date" placeholder="April 2024"></div>
      <div class="form-group full"><label>Video URL (YouTube)</label><input type="url" name="tournament_video_url" placeholder="https://www.youtube.com/watch?v=..."></div>
      <div class="form-group full"><label>OR Upload Video</label><input type="file" name="tournament_video_file" accept="video/mp4,video/webm,video/ogg"></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="add_tournament" class="btn-submit">Add Highlight</button></div></form></div>
    <div class="form-card" style="padding:0"><div class="form-title">Tournament Highlights (<?= count($tournaments) ?>)</div>
    <div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Tournament</th><th>Video</th><th>Actions</th></tr></thead>
    <tbody><?php foreach ($tournaments as $t): ?><tr><td><?= htmlspecialchars($t['date'] ?? '') ?></td>
    <td><?= htmlspecialchars($t['title'] ?? '') ?></td>
    <td><?php if (!empty($t['video'])): ?><a href="<?= htmlspecialchars($t['video']) ?>" target="_blank" class="btn-sm">Watch</a><?php else: ?>—<?php endif; ?></td>
    <td class="actions"><button type="button" class="btn-edit" onclick='openEditTournamentModal(<?= json_encode($t) ?>)'>Edit</button><a href="index.php?page=tournaments&del_tournament=<?= $t['id'] ?>" class="btn-danger" onclick="return confirm('Delete?')">Delete</a></td>
    </tr><?php endforeach; ?></tbody>
    </table></div></div>
    <div id="editTournamentModal" class="modal"><div class="modal-content"><div class="modal-header"><span>Edit Tournament Highlight</span><button class="modal-close" onclick="closeEditTournamentModal()">&times;</button></div>
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="tournament_id" id="edit_tournament_id"><div class="form-grid">
      <div class="form-group"><label>Tournament Title *</label><input type="text" name="tournament_title" id="edit_tournament_title" required></div>
      <div class="form-group"><label>Date</label><input type="text" name="tournament_date" id="edit_tournament_date"></div>
      <div class="form-group full"><label>Video URL</label><input type="url" name="tournament_video_url" id="edit_tournament_video_url"></div>
      <div class="form-group full"><label>OR Upload New Video</label><input type="file" name="edit_tournament_video" accept="video/mp4,video/webm,video/ogg"></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="edit_tournament" class="btn-submit">Save Changes</button></div></form></div></div>
    <?php endif; ?>

    <!-- NEWS PAGE -->
    <?php if ($page === 'news'): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Publish News Post</div>
    <form method="post"><div class="form-grid"><div class="form-group full"><label>Title *</label><input type="text" name="news_title" required></div>
      <div class="form-group"><label>Category</label><input type="text" name="news_category" value="ANNOUNCEMENT"></div>
      <div class="form-group"><label>Date</label><input type="date" name="news_date" value="<?= date('Y-m-d') ?>"></div>
      <div class="form-group full"><label>Content *</label><textarea name="news_content" rows="6" required></textarea></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="add_news" class="btn-submit">Publish</button></div></form></div>
    <div class="form-card" style="padding:0"><div class="form-title">All Posts (<?= count($news) ?>)</div>
    <div style="overflow-x:auto"><table class="data-table"><thead><tr><th>Date</th><th>Category</th><th>Title</th><th>Status</th><th>Actions</th></tr></thead>
    <tbody><?php foreach (array_reverse($news) as $n): ?><tr><td><?= $n['date'] ?></td>
    <td><span class="badge badge-on"><?= htmlspecialchars($n['category']) ?></span></td>
    <td><?= htmlspecialchars($n['title']) ?></td>
    <td><span class="badge <?= ($n['visible']??true)?'badge-on':'badge-off' ?>"><?= ($n['visible']??true)?'VISIBLE':'HIDDEN' ?></span></td>
    <td class="actions"><button type="button" class="btn-edit" onclick='openEditNewsModal(<?= json_encode($n) ?>)'>Edit</button><a href="index.php?page=news&toggle_news=<?= $n['id'] ?>" class="btn-sm">Toggle</a><a href="index.php?page=news&del_news=<?= $n['id'] ?>" class="btn-danger" onclick="return confirm('Delete?')">Delete</a></td>
    </td><?php endforeach; ?></tbody>
    </table></div></div>
    <div id="editNewsModal" class="modal"><div class="modal-content"><div class="modal-header"><span>Edit News Post</span><button class="modal-close" onclick="closeEditNewsModal()">&times;</button></div>
    <form method="post"><input type="hidden" name="news_id" id="edit_news_id"><div class="form-grid"><div class="form-group full"><label>Title *</label><input type="text" name="news_title" id="edit_news_title" required></div>
      <div class="form-group"><label>Category</label><input type="text" name="news_category" id="edit_news_category"></div>
      <div class="form-group"><label>Date</label><input type="date" name="news_date" id="edit_news_date"></div>
      <div class="form-group full"><label>Content *</label><textarea name="news_content" id="edit_news_content" rows="6" required></textarea></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="edit_news" class="btn-submit">Save Changes</button></div></form></div></div>
    <?php endif; ?>

    <!-- SPONSORS PAGE -->
    <?php if ($page === 'sponsors'): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Add New Sponsor</div>
    <form method="post" enctype="multipart/form-data"><div class="form-grid">
      <div class="form-group"><label>Sponsor Name</label><input type="text" name="sponsor_name" placeholder="Sponsor name (optional)"></div>
      <div class="form-group"><label>Website URL (optional)</label><input type="url" name="sponsor_url" placeholder="https://example.com"></div>
      <div class="form-group full"><label>Sponsor Logo *</label><input type="file" name="sponsor_logo" accept="image/*" required></div>
    </div><div style="padding:0 24px 24px"><button type="submit" name="add_sponsor" class="btn-submit">Add Sponsor</button></div></form></div>
    <div class="form-card" style="padding:0"><div class="form-title" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:16px">Sponsors List (<?= count($sponsors) ?>)<form method="post" action="index.php?page=sponsors" style="display:inline"><label class="checkbox-row" style="margin:0;display:flex;align-items:center;gap:8px"><input type="checkbox" name="toggle_sponsors" value="1" onchange="this.form.submit()" <?= ($settings['show_sponsors']??false)?'checked':'' ?>><span style="font-size:11px">Show on website</span></label></form></div>
      <?php if (empty($sponsors)): ?>
      <div style="padding:40px;text-align:center;color:var(--w50)">No sponsors added yet. Upload your first sponsor logo above.</div>
      <?php else: ?>
      <div style="overflow-x:auto"><table class="data-table" style="width:100%;min-width:500px"><thead><tr><th>Logo</th><th>Name</th><th>Website</th><th>Created</th><th>Actions</th></tr></thead>
      <tbody><?php foreach ($sponsors as $s): ?></td><td><img src="../<?= htmlspecialchars($s['logo']) ?>" class="sponsor-thumb"></td>
      <td><strong><?= htmlspecialchars($s['name'] ?? '-') ?></strong></td>
      <td><?php if (!empty($s['url'])): ?><a href="<?= htmlspecialchars($s['url']) ?>" target="_blank" class="btn-sm">Visit</a><?php else: ?>-<?php endif; ?></td>
      <td style="font-family:var(--mono);font-size:11px"><?= htmlspecialchars($s['created_at'] ?? '-') ?></td>
      <td class="actions"><button type="button" class="btn-edit" onclick='openEditSponsorModal(<?= json_encode($s) ?>)'>Edit</button><a href="index.php?page=sponsors&del_sponsor=<?= $s['id'] ?>" class="btn-danger" onclick="return confirm('Delete this sponsor?')">Delete</a></td>
      </tr><?php endforeach; ?></tbody>
      </table></div><?php endif; ?></div>
    <div id="editSponsorModal" class="modal"><div class="modal-content" style="max-width:500px"><div class="modal-header"><span>Edit Sponsor</span><button class="modal-close" onclick="closeEditSponsorModal()">&times;</button></div>
    <form method="post" enctype="multipart/form-data"><input type="hidden" name="sponsor_id" id="edit_sponsor_id"><div class="form-grid"><div class="form-group"><label>Sponsor Name</label><input type="text" name="sponsor_name" id="edit_sponsor_name"></div><div class="form-group"><label>Website URL</label><input type="url" name="sponsor_url" id="edit_sponsor_url"></div><div class="form-group full"><label>New Logo (leave empty to keep current)</label><input type="file" name="edit_sponsor_logo" accept="image/*"></div></div><div style="padding:0 24px 24px"><button type="submit" name="edit_sponsor" class="btn-submit">Save Changes</button></div></form></div></div>
    <?php endif; ?>

    <!-- ADMINS PAGE -->
    <?php if ($page === 'admins' && $isPrimary): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Add New Admin</div>
    <form method="post"><div class="form-grid"><div class="form-group"><label>Username *</label><input type="text" name="new_admin_username" required></div><div class="form-group"><label>Password * (min 6 chars)</label><input type="password" name="new_admin_password" required minlength="6"></div></div><div style="padding:0 24px 24px"><button type="submit" name="add_admin" class="btn-submit">Add Admin</button></div></form></div>
    <div class="form-card" style="padding:0"><div class="form-title">Administrators List</div>
    <div style="overflow-x:auto"><table class="data-table" style="width:100%;min-width:500px"><thead><tr><th style="width:30%">Username</th><th style="width:25%">Role</th><th style="width:30%">Created At</th><th style="width:15%">Actions</th></tr></thead>
    <tbody><?php $mainAdmin = db_read('admin'); ?><tr><td><strong><?= htmlspecialchars($mainAdmin['username'] ?? 'admin') ?></strong></td>
    <td><span class="badge" style="background:rgba(255,215,0,0.15);border-color:rgba(255,215,0,0.3);color:#ffd700">PRIMARY ADMIN</span></td>
    <td>-</td><td>-</td>
    </tr>
    <?php if (!empty($admins) && is_array($admins)): foreach ($admins as $a): ?><tr><td><strong><?= htmlspecialchars($a['username'] ?? '') ?></strong></td>
    <td><span class="badge" style="background:var(--w10);border-color:var(--border);color:var(--w70)">ADMIN</span></td>
    <td style="font-family:var(--mono);font-size:11px"><?= htmlspecialchars($a['created_at'] ?? '-') ?></td>
    <td class="actions"><button type="button" class="btn-edit" onclick="openResetPasswordModal('<?= htmlspecialchars($a['username']) ?>')">Reset Password</button><a href="index.php?page=admins&del_admin=<?= urlencode($a['username'] ?? '') ?>" class="btn-danger" onclick="return confirm('Delete this admin?')">Delete</a></td>
    </tr><?php endforeach; endif; ?></tbody>
    </table></div>
    <div style="padding:16px 24px;border-top:1px solid var(--border);background:var(--dark3);font-family:var(--mono);font-size:11px;color:var(--w30)">Primary admin cannot be deleted. Only non-primary admins can be removed.</div></div>
    <div id="resetPasswordModal" class="modal"><div class="modal-content" style="max-width:450px"><div class="modal-header"><span>Reset Admin Password</span><button class="modal-close" onclick="closeResetPasswordModal()">&times;</button></div>
    <form method="post"><input type="hidden" name="reset_username" id="reset_username"><div class="form-group"><label>New Password (min 6 chars)</label><input type="password" name="reset_password" required minlength="6"></div><div style="margin-top:24px;display:flex;justify-content:flex-end;gap:12px"><button type="button" class="btn-sm" onclick="closeResetPasswordModal()">Cancel</button><button type="submit" name="reset_admin_password" class="btn-submit">Reset Password</button></div></form></div></div>
    <?php endif; ?>

    <!-- SETTINGS PAGE -->
    <?php if ($page === 'settings'): ?>
    <div class="form-card" style="padding:0"><div class="form-title">Site Settings</div>
    <form method="post" enctype="multipart/form-data"><div class="form-grid">
      <div class="form-group"><label>Team Name</label><input type="text" name="site_name" value="<?= htmlspecialchars($settings['site_name']??'EXCEED') ?>"></div>
      <div class="form-group"><label>Slogan</label><input type="text" name="slogan" value="<?= htmlspecialchars($settings['slogan']??'') ?>"></div>
      <div class="form-group"><label>Game</label><input type="text" name="game" value="<?= htmlspecialchars($settings['game']??'Delta Force') ?>"></div>
      <div class="form-group"><label>Founded Year</label><input type="text" name="founded" value="<?= htmlspecialchars($settings['founded']??'2024') ?>"></div>
      <div class="form-group full"><label>Team Description</label><textarea name="description" rows="4"><?= htmlspecialchars($settings['description']??'') ?></textarea></div>
      <div class="form-group full"><label>Marquee Text</label><input type="text" name="marquee_text" value="<?= htmlspecialchars($settings['marquee_text']??'EXCELLENCE REDEFINED') ?>"></div>
    </div>
    <hr style="margin:0 24px;border-color:var(--border)">
    <div class="form-grid"><div class="form-group"><label>Contact Phone</label><input type="text" name="contact_phone" value="<?= htmlspecialchars($settings['contact_phone']??'') ?>"></div>
    <div class="form-group"><label>Contact Email</label><input type="email" name="email" value="<?= htmlspecialchars($settings['email']??'') ?>"></div></div>
    <hr style="margin:0 24px;border-color:var(--border)">
    <div class="form-grid"><div class="form-group"><label>Topup URL</label><input type="url" name="topup_url" value="<?= htmlspecialchars($settings['topup_url']??'') ?>"></div>
    <div class="form-group"><div class="checkbox-row"><input type="checkbox" name="show_topup" <?= ($settings['show_topup']??false)?'checked':'' ?>><label>Show Topup Button</label></div></div></div>
    <hr style="margin:0 24px;border-color:var(--border)">
    <div class="form-grid"><div class="form-group"><div class="checkbox-row"><input type="checkbox" name="show_sponsors" <?= ($settings['show_sponsors']??false)?'checked':'' ?>><label>Show Sponsors Section</label></div></div></div>
    <hr style="margin:0 24px;border-color:var(--border)">
    <div class="form-grid">
      <div class="form-group"><label>Discord URL</label><input type="url" name="discord_url" value="<?= htmlspecialchars($settings['discord_url']??'') ?>"></div>
      <div class="form-group"><div class="checkbox-row"><input type="checkbox" name="discord_visible" <?= ($settings['discord_visible']??false)?'checked':'' ?>><label>Show Discord Button</label></div></div>
      <div class="form-group"><label>Twitter</label><input type="url" name="social_twitter" value="<?= htmlspecialchars($settings['social_twitter']??'') ?>"></div>
      <div class="form-group"><label>Instagram</label><input type="url" name="social_instagram" value="<?= htmlspecialchars($settings['social_instagram']??'') ?>"></div>
      <div class="form-group"><label>YouTube</label><input type="url" name="social_youtube" value="<?= htmlspecialchars($settings['social_youtube']??'') ?>"></div>
      <div class="form-group"><label>TikTok</label><input type="url" name="social_tiktok" value="<?= htmlspecialchars($settings['social_tiktok']??'') ?>"></div>
      <div class="form-group"><label>Twitch</label><input type="url" name="social_twitch" value="<?= htmlspecialchars($settings['social_twitch']??'') ?>"></div>
    </div>
    <hr style="margin:0 24px;border-color:var(--border)">
    <div class="form-grid"><div class="form-group"><div class="checkbox-row"><input type="checkbox" name="show_tournaments" <?= ($settings['show_tournaments']??true)?'checked':'' ?>><label>Show Tournament Highlights</label></div></div></div>
    <div style="padding:24px"><button type="submit" name="save_settings" class="btn-submit">Save All Settings</button></div></form></div>
    
    <div class="form-card" style="padding:0"><div class="form-title">Change Your Password</div>
    <form method="post"><div class="form-grid"><div class="form-group"><label>Current Password</label><input type="password" name="old_password" required></div><div class="form-group"><label>New Password (min 6 chars)</label><input type="password" name="new_password" required minlength="6"></div></div><div style="padding:24px"><button type="submit" name="change_password" class="btn-submit">Change Password</button></div></form></div>
    <?php endif; ?>
  </div>
</div>

<script>
// Mobile sidebar toggle - TUTUP OTTOMATIS SAAT KLIK LINK
const mobileMenuToggle = document.getElementById('mobileMenuToggle');
const sidebarEl = document.getElementById('sidebar');
const sidebarOverlayEl = document.getElementById('sidebarOverlay');

function closeSidebar() {
    sidebarEl.classList.remove('open');
    sidebarOverlayEl.classList.remove('active');
    document.body.style.overflow = '';
}

function toggleSidebar() { 
    sidebarEl.classList.toggle('open'); 
    sidebarOverlayEl.classList.toggle('active'); 
    document.body.style.overflow = sidebarEl.classList.contains('open') ? 'hidden' : ''; 
}

if (mobileMenuToggle && sidebarEl && sidebarOverlayEl) {
    mobileMenuToggle.addEventListener('click', toggleSidebar);
    sidebarOverlayEl.addEventListener('click', closeSidebar);
}

// Tutup sidebar saat klik link di dalam sidebar (untuk mobile)
document.querySelectorAll('.sidebar-link').forEach(link => {
    link.addEventListener('click', function() {
        if (window.innerWidth <= 768) {
            closeSidebar();
        }
    });
});

// Tutup sidebar saat resize ke desktop
window.addEventListener('resize', function() { 
    if (window.innerWidth > 768 && sidebarEl && sidebarEl.classList.contains('open')) { 
        closeSidebar();
    } 
});

// Modal functions untuk semua halaman
function openEditAchievementModal(ach) { document.getElementById('edit_ach_id').value = ach.id; document.getElementById('edit_ach_title').value = ach.title || ''; document.getElementById('edit_ach_tournament').value = ach.tournament || ''; document.getElementById('edit_ach_placement').value = ach.placement || ''; document.getElementById('edit_ach_date').value = ach.date || ''; document.getElementById('edit_ach_description').value = ach.description || ''; document.getElementById('editAchievementModal').classList.add('active'); }
function closeEditAchievementModal() { document.getElementById('editAchievementModal').classList.remove('active'); }
function openEditTournamentModal(t) { document.getElementById('edit_tournament_id').value = t.id; document.getElementById('edit_tournament_title').value = t.title || ''; document.getElementById('edit_tournament_date').value = t.date || ''; document.getElementById('edit_tournament_video_url').value = (t.video && t.video.includes('youtube.com/embed/')) ? '' : (t.video || ''); document.getElementById('editTournamentModal').classList.add('active'); }
function closeEditTournamentModal() { document.getElementById('editTournamentModal').classList.remove('active'); }
function openEditNewsModal(n) { document.getElementById('edit_news_id').value = n.id; document.getElementById('edit_news_title').value = n.title || ''; document.getElementById('edit_news_category').value = n.category || 'UPDATE'; document.getElementById('edit_news_date').value = n.date || ''; document.getElementById('edit_news_content').value = n.content || ''; document.getElementById('editNewsModal').classList.add('active'); }
function closeEditNewsModal() { document.getElementById('editNewsModal').classList.remove('active'); }
function openEditSponsorModal(s) { document.getElementById('edit_sponsor_id').value = s.id; document.getElementById('edit_sponsor_name').value = s.name || ''; document.getElementById('edit_sponsor_url').value = s.url || ''; document.getElementById('editSponsorModal').classList.add('active'); }
function closeEditSponsorModal() { document.getElementById('editSponsorModal').classList.remove('active'); }
function openResetPasswordModal(username) { document.getElementById('reset_username').value = username; document.getElementById('resetPasswordModal').classList.add('active'); }
function closeResetPasswordModal() { document.getElementById('resetPasswordModal').classList.remove('active'); }

window.onclick = function(e) { if (e.target.classList.contains('modal')) e.target.classList.remove('active'); }

// Handle toggle sponsors form
document.querySelectorAll('form').forEach(form => { form.addEventListener('submit', function(e) { if (this.querySelector('input[name="toggle_sponsors"]')) { e.preventDefault(); fetch('index.php?page=sponsors&toggle_sponsors=1', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'show_sponsors=' + (this.querySelector('input[name="toggle_sponsors"]').checked ? 1 : 0) }).then(() => location.reload()); } }); });
</script>

<?php endif; ?>
</body>
</html>