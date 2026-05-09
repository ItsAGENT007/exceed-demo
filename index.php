<?php
require_once __DIR__ . '/data/db.php';
$settings     = db_read('settings');
$achievements = db_read('achievements');
$news         = db_read('news');
$roster       = db_read('roster');
$tournaments  = db_read('tournaments');
$sponsors     = db_read('sponsors');

usort($roster, fn($a,$b) => ($a['order']??0) <=> ($b['order']??0));
$news = array_filter($news, fn($n) => $n['visible'] ?? true);
$news = array_reverse(array_values($news));

$discord_url     = $settings['discord_url'] ?? '';
$discord_visible = $settings['discord_visible'] ?? false;
$show_tournaments = $settings['show_tournaments'] ?? true;
$show_topup = $settings['show_topup'] ?? false;
$topup_url = $settings['topup_url'] ?? '';
$show_sponsors = $settings['show_sponsors'] ?? false;

// Check if sections have content
$hasAchievements = !empty($achievements);
$hasNews = !empty($news);
$hasHighlights = $show_tournaments && !empty($tournaments);

// Separate roster by division and role
$warfareRoster = array_filter($roster, fn($p) => ($p['division'] ?? 'warfare') === 'warfare' && !in_array($p['job'] ?? '', ['manager', 'coach', 'analyst']));
$operationRoster = array_filter($roster, fn($p) => ($p['division'] ?? '') === 'operation' && !in_array($p['job'] ?? '', ['manager', 'coach', 'analyst']));
$staffRoster = array_filter($roster, fn($p) => in_array($p['job'] ?? '', ['manager', 'coach', 'analyst']));

function getJobBadge($job) {
    switch($job) {
        case 'commander': return 'COMMANDER';
        case 'squad_leader': return 'SQ LEADER';
        case 'analyst': return 'ANALYST';
        case 'coach': return 'COACH';
        case 'manager': return 'MANAGER';
        default: return 'PLAYER';
    }
}

function getRoleClass($job) {
    switch($job) {
        case 'commander': return 'commander';
        case 'squad_leader': return 'squad-leader';
        case 'analyst': return 'analyst';
        case 'coach': return 'coach';
        case 'manager': return 'manager';
        default: return 'player';
    }
}

function getRankIcon($job) {
    switch($job) {
        case 'commander': return '★';
        case 'squad_leader': return '◆';
        case 'analyst': return '■';
        case 'coach': return '▲';
        case 'manager': return '●';
        default: return '○';
    }
}

function getYoutubeEmbedUrl($url) {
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
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<meta name="theme-color" content="#000000">
<title><?= htmlspecialchars($settings['site_name'] ?? 'EXCEED') ?> — <?= htmlspecialchars($settings['slogan'] ?? 'Excellence Redefined') ?></title>
<link rel="icon" type="image/png" href="assets/logo.png">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bebas+Neue&family=Rajdhani:wght@300;400;500;600;700&family=Share+Tech+Mono&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/main.css">
</head>
<body>

<nav class="nav" id="mainNav">
  <div class="nav-inner">
    <a href="#hero" class="nav-logo"><img src="assets/logo.png" alt="EXCEED"></a>
    <div class="nav-links">
      <a href="#about" class="nav-link">About</a>
      <a href="#roster" class="nav-link">Roster</a>
      <?php if ($hasAchievements): ?>
      <a href="#achievements" class="nav-link">Achievements</a>
      <?php endif; ?>
      <?php if ($hasHighlights): ?>
      <a href="#tournaments" class="nav-link">Highlights</a>
      <?php endif; ?>
      <?php if ($hasNews): ?>
      <a href="#news" class="nav-link">News</a>
      <?php endif; ?>
      <?php if ($show_sponsors && !empty($sponsors)): ?>
      <a href="#sponsors" class="nav-link">Sponsors</a>
      <?php endif; ?>
      <?php if ($discord_visible && $discord_url): ?>
      <a href="<?= htmlspecialchars($discord_url) ?>" target="_blank" class="nav-discord">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057c.002.022.015.043.033.056a19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028 14.09 14.09 0 0 0 1.226-1.994.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03z"/></svg>
        Discord
      </a>
      <?php endif; ?>
      <?php if ($show_topup && $topup_url): ?>
      <a href="<?= htmlspecialchars($topup_url) ?>" target="_blank" class="nav-topup">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="12" cy="12" r="10"/>
          <path d="M12 6v6l4 2"/>
        </svg>
        TOPUP
      </a>
      <?php endif; ?>
    </div>
    <button class="nav-burger" id="navBurger" aria-label="Menu"><span></span><span></span><span></span></button>
  </div>
</nav>

<div class="mobile-menu" id="mobileMenu">
  <div class="mobile-menu-inner">
    <a href="#about" class="mobile-link">About</a>
    <a href="#roster" class="mobile-link">Roster</a>
    <?php if ($hasAchievements): ?>
    <a href="#achievements" class="mobile-link">Achievements</a>
    <?php endif; ?>
    <?php if ($hasHighlights): ?>
    <a href="#tournaments" class="mobile-link">Highlights</a>
    <?php endif; ?>
    <?php if ($hasNews): ?>
    <a href="#news" class="mobile-link">News</a>
    <?php endif; ?>
    <?php if ($show_sponsors && !empty($sponsors)): ?>
    <a href="#sponsors" class="mobile-link">Sponsors</a>
    <?php endif; ?>
    <?php if ($discord_visible && $discord_url): ?>
    <a href="<?= htmlspecialchars($discord_url) ?>" target="_blank" class="mobile-link">Discord</a>
    <?php endif; ?>
    <?php if ($show_topup && $topup_url): ?>
    <a href="<?= htmlspecialchars($topup_url) ?>" target="_blank" class="mobile-link">Topup</a>
    <?php endif; ?>
  </div>
</div>

<section class="hero" id="hero">
  <div class="hero-bg"></div>
  <div class="hero-content">
    <h1 class="hero-name"><?= htmlspecialchars($settings['site_name'] ?? 'EXCEED') ?></h1>
    <p class="hero-slogan"><?= htmlspecialchars($settings['slogan'] ?? 'Excellence Redefined') ?></p>
    <div class="hero-cta">
      <a href="#about" class="btn-primary">Discover More</a>
      <?php if ($discord_visible && $discord_url): ?>
      <a href="<?= htmlspecialchars($discord_url) ?>" target="_blank" class="btn-ghost">Join Discord</a>
      <?php endif; ?>
      <?php if ($show_topup && $topup_url): ?>
      <a href="<?= htmlspecialchars($topup_url) ?>" target="_blank" class="btn-topup">Top Up Now</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="hero-scroll"><span>SCROLL</span><div class="scroll-line"></div></div>
</section>

<div class="marquee-wrap">
  <div class="marquee-track">
    <?php $mt = $settings['marquee_text'] ?? 'EXCELLENCE REDEFINED'; ?>
    <div class="marquee-content">✦ <?= htmlspecialchars($mt) ?> ✦ <?= htmlspecialchars($mt) ?> ✦ <?= htmlspecialchars($mt) ?> ✦</div>
    <div class="marquee-content" aria-hidden="true">✦ <?= htmlspecialchars($mt) ?> ✦ <?= htmlspecialchars($mt) ?> ✦ <?= htmlspecialchars($mt) ?> ✦</div>
  </div>
</div>

<section class="section about-section" id="about">
  <div class="container">
    <div class="about-grid">
      <div class="about-left">
        <div class="section-label">// ABOUT US</div>
        <h2 class="section-title">We Are <span class="accent">EXCEED</span></h2>
        <p class="about-text"><?= nl2br(htmlspecialchars($settings['description'] ?? '')) ?></p>
        <div class="about-stats">
          <div class="stat-item">
            <span class="stat-num"><?= count($achievements) ?>+</span>
            <span class="stat-label">Achievements</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-num"><?= count($roster) ?></span>
            <span class="stat-label">Members</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat-item">
            <span class="stat-num"><?= htmlspecialchars($settings['founded'] ?? '2024') ?></span>
            <span class="stat-label">Founded</span>
          </div>
        </div>
      </div>
      <div class="about-right">
        <div class="about-logo-wrap">
          <img src="assets/logo.png" alt="EXCEED" class="about-logo-img">
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ROSTER SECTION WITH TABS -->
<section class="section roster-section" id="roster">
  <div class="container">
    <div class="section-header">
      <div class="section-label">// THE TEAM</div>
      <h2 class="section-title">Our <span class="accent">Roster</span></h2>
    </div>
    
    <div class="roster-tabs">
      <button class="tab-btn active" data-tab="warfare">WARFARE</button>
      <button class="tab-btn" data-tab="operation">OPERATION</button>
      <?php if (!empty($staffRoster)): ?>
      <button class="tab-btn" data-tab="staff">STAFF</button>
      <?php endif; ?>
    </div>
    
    <!-- Warfare Tab -->
    <div class="tab-content active" id="tab-warfare">
      <?php if (empty($warfareRoster)): ?>
      <p class="empty-state">Warfare roster will be announced soon.</p>
      <?php else: ?>
      <div class="roster-slider-container">
        <button class="slider-btn slider-prev-warfare">‹</button>
        <div class="roster-slider-wrapper" id="rosterSliderWrapperWarfare">
          <div class="roster-slider <?= count($warfareRoster) <= 3 ? 'center-slider' : '' ?>">
            <?php foreach (array_values($warfareRoster) as $i => $player): 
              $roleClass = getRoleClass($player['job'] ?? 'player');
              $rankIcon = getRankIcon($player['job'] ?? 'player');
            ?>
            <div class="roster-slide">
              <div class="player-card <?= $roleClass ?>" onclick="openPlayer('warfare', <?= $i ?>)">
                <div class="player-photo-wrap">
                  <?php if (!empty($player['photo'])): ?>
                  <img src="<?= htmlspecialchars($player['photo']) ?>" alt="<?= htmlspecialchars($player['ign']) ?>" class="player-photo" loading="lazy">
                  <?php else: ?>
                  <div class="player-photo-placeholder">
                    <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                      <circle cx="12" cy="7" r="4"/>
                    </svg>
                  </div>
                  <?php endif; ?>
                  <div class="player-rank-badge"><?= $rankIcon ?></div>
                  <div class="player-overlay"><span class="player-view-btn">VIEW PROFILE</span></div>
                </div>
                <div class="player-info">
                  <div class="player-header">
                    <h3 class="player-ign"><?= htmlspecialchars($player['ign'] ?? '') ?></h3>
                    <span class="player-job-badge"><?= getJobBadge($player['job'] ?? 'player') ?></span>
                  </div>
                  <?php if (!empty($player['country'])): ?>
                  <span class="player-country"><?= htmlspecialchars($player['country']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <button class="slider-btn slider-next-warfare">›</button>
      </div>
      <div class="slider-scrollbar" id="sliderScrollbarWarfare"></div>
      <?php endif; ?>
    </div>
    
    <!-- Operation Tab -->
    <div class="tab-content" id="tab-operation">
      <?php if (empty($operationRoster)): ?>
      <p class="empty-state">Operation roster will be announced soon.</p>
      <?php else: ?>
      <div class="roster-slider-container">
        <button class="slider-btn slider-prev-operation">‹</button>
        <div class="roster-slider-wrapper" id="rosterSliderWrapperOperation">
          <div class="roster-slider <?= count($operationRoster) <= 3 ? 'center-slider' : '' ?>">
            <?php foreach (array_values($operationRoster) as $i => $player): 
              $roleClass = getRoleClass($player['job'] ?? 'player');
              $rankIcon = getRankIcon($player['job'] ?? 'player');
            ?>
            <div class="roster-slide">
              <div class="player-card <?= $roleClass ?>" onclick="openPlayer('operation', <?= $i ?>)">
                <div class="player-photo-wrap">
                  <?php if (!empty($player['photo'])): ?>
                  <img src="<?= htmlspecialchars($player['photo']) ?>" alt="<?= htmlspecialchars($player['ign']) ?>" class="player-photo" loading="lazy">
                  <?php else: ?>
                  <div class="player-photo-placeholder">
                    <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                      <circle cx="12" cy="7" r="4"/>
                    </svg>
                  </div>
                  <?php endif; ?>
                  <div class="player-rank-badge"><?= $rankIcon ?></div>
                  <div class="player-overlay"><span class="player-view-btn">VIEW PROFILE</span></div>
                </div>
                <div class="player-info">
                  <div class="player-header">
                    <h3 class="player-ign"><?= htmlspecialchars($player['ign'] ?? '') ?></h3>
                    <span class="player-job-badge"><?= getJobBadge($player['job'] ?? 'player') ?></span>
                  </div>
                  <?php if (!empty($player['country'])): ?>
                  <span class="player-country"><?= htmlspecialchars($player['country']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <button class="slider-btn slider-next-operation">›</button>
      </div>
      <div class="slider-scrollbar" id="sliderScrollbarOperation"></div>
      <?php endif; ?>
    </div>
    
    <!-- Staff Tab -->
    <?php if (!empty($staffRoster)): ?>
    <div class="tab-content" id="tab-staff">
      <div class="roster-slider-container">
        <button class="slider-btn slider-prev-staff">‹</button>
        <div class="roster-slider-wrapper" id="rosterSliderWrapperStaff">
          <div class="roster-slider <?= count($staffRoster) <= 3 ? 'center-slider' : '' ?>">
            <?php foreach (array_values($staffRoster) as $i => $player): 
              $roleClass = getRoleClass($player['job'] ?? '');
              $rankIcon = getRankIcon($player['job'] ?? '');
            ?>
            <div class="roster-slide">
              <div class="player-card <?= $roleClass ?>" onclick="openPlayer('staff', <?= $i ?>)">
                <div class="player-photo-wrap">
                  <?php if (!empty($player['photo'])): ?>
                  <img src="<?= htmlspecialchars($player['photo']) ?>" alt="<?= htmlspecialchars($player['ign']) ?>" class="player-photo" loading="lazy">
                  <?php else: ?>
                  <div class="player-photo-placeholder">
                    <svg width="52" height="52" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2">
                      <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                      <circle cx="12" cy="7" r="4"/>
                    </svg>
                  </div>
                  <?php endif; ?>
                  <div class="player-rank-badge"><?= $rankIcon ?></div>
                  <div class="player-overlay"><span class="player-view-btn">VIEW PROFILE</span></div>
                </div>
                <div class="player-info">
                  <div class="player-header">
                    <h3 class="player-ign"><?= htmlspecialchars($player['ign'] ?? '') ?></h3>
                    <span class="player-job-badge"><?= getJobBadge($player['job'] ?? '') ?></span>
                  </div>
                  <?php if (!empty($player['country'])): ?>
                  <span class="player-country"><?= htmlspecialchars($player['country']) ?></span>
                  <?php endif; ?>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
        </div>
        <button class="slider-btn slider-next-staff">›</button>
      </div>
      <div class="slider-scrollbar" id="sliderScrollbarStaff"></div>
    </div>
    <?php endif; ?>
  </div>
</section>

<!-- SPONSORS SECTION -->
<?php if ($show_sponsors && !empty($sponsors)): ?>
<section class="section sponsors-section" id="sponsors">
  <div class="container">
    <div class="section-header">
      <div class="section-label">// OUR PARTNERS</div>
      <h2 class="section-title">Official <span class="accent">Sponsors</span></h2>
    </div>
    <div class="sponsors-grid">
      <?php foreach ($sponsors as $sponsor): ?>
      <div class="sponsor-item">
        <?php if (!empty($sponsor['url'])): ?>
        <a href="<?= htmlspecialchars($sponsor['url']) ?>" target="_blank" rel="noopener noreferrer">
          <img src="<?= htmlspecialchars($sponsor['logo']) ?>" alt="<?= htmlspecialchars($sponsor['name'] ?? 'Sponsor') ?>" loading="lazy">
        </a>
        <?php else: ?>
        <img src="<?= htmlspecialchars($sponsor['logo']) ?>" alt="<?= htmlspecialchars($sponsor['name'] ?? 'Sponsor') ?>" loading="lazy">
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- PLAYER MODAL -->
<div class="modal-overlay" id="playerModal">
  <div class="modal-box player-modal-box">
    <button class="modal-close" onclick="closePlayer()">✕</button>
    <div class="pmodal-inner">
      <div class="pmodal-left">
        <div class="pmodal-photo-wrap" id="pmodalPhotoWrap"></div>
        <div class="pmodal-stats" id="pmodalStats"></div>
        <div class="pmodal-socials" id="pmodalSocials"></div>
      </div>
      <div class="pmodal-right">
        <div class="pmodal-rank" id="pmodalRank"></div>
        <h2 class="pmodal-ign" id="pmodalIgn"></h2>
        <p class="pmodal-bio" id="pmodalBio"></p>
        <div class="pmodal-ach-section" id="pmodalAchSection">
          <div class="pmodal-ach-title">PERSONAL TRACK RECORD</div>
          <div class="pmodal-ach-list" id="pmodalAchList"></div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ACHIEVEMENTS SECTION -->
<?php if ($hasAchievements): ?>
<section class="section achievements-section" id="achievements">
  <div class="container">
    <div class="section-header">
      <div class="section-label">// TRACK RECORD</div>
      <h2 class="section-title">Our <span class="accent">Achievements</span></h2>
    </div>
    <div class="achievements-grid">
      <?php foreach ($achievements as $i => $ach): ?>
      <div class="achievement-card" onclick="openAchievement(<?= $i ?>)">
        <div class="achievement-placement"><?= htmlspecialchars($ach['placement'] ?? '') ?></div>
        <?php if (!empty($ach['logo'])): ?>
        <div class="achievement-logo"><img src="<?= htmlspecialchars($ach['logo']) ?>" alt="<?= htmlspecialchars($ach['tournament']) ?>" loading="lazy"></div>
        <?php endif; ?>
        <h3 class="achievement-title"><?= htmlspecialchars($ach['title'] ?? '') ?></h3>
        <p class="achievement-tournament"><?= htmlspecialchars($ach['tournament'] ?? '') ?></p>
        <?php if (!empty($ach['date'])): ?>
        <span class="achievement-date"><?= htmlspecialchars(date('M Y', strtotime($ach['date'] . '-01'))) ?></span>
        <?php endif; ?>
        <div class="achievement-overlay"><span>VIEW DETAILS →</span></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="modal-overlay" id="achievementModal">
  <div class="modal-box">
    <button class="modal-close" onclick="closeAchievement()">✕</button>
    <div class="ach-modal-inner">
      <div class="ach-modal-header">
        <div class="ach-modal-logo" id="achModalLogo"></div>
        <div class="ach-modal-placement" id="achModalPlacement"></div>
      </div>
      <h2 class="ach-modal-title" id="achModalTitle"></h2>
      <p class="ach-modal-tournament" id="achModalTournament"></p>
      <div class="ach-modal-date" id="achModalDate"></div>
      <div class="ach-modal-description" id="achModalDesc"></div>
    </div>
  </div>
</div>

<!-- TOURNAMENT HIGHLIGHTS SECTION -->
<?php if ($hasHighlights): ?>
<section class="section tournaments-section" id="tournaments">
  <div class="container">
    <div class="section-header">
      <div class="section-label">// MOMENTS</div>
      <h2 class="section-title">Tournament <span class="accent">Highlights</span></h2>
    </div>
    <div class="tournaments-grid">
      <?php foreach ($tournaments as $tournament): ?>
      <div class="tournament-card">
        <div class="tournament-date"><?= htmlspecialchars($tournament['date'] ?? '') ?></div>
        <h3 class="tournament-name"><?= htmlspecialchars($tournament['title'] ?? '') ?></h3>
        <?php if (!empty($tournament['video'])): ?>
          <?php if (filter_var($tournament['video'], FILTER_VALIDATE_URL) && (strpos($tournament['video'], 'youtube.com') !== false || strpos($tournament['video'], 'youtu.be') !== false)): ?>
            <div class="tournament-video">
              <iframe src="<?= htmlspecialchars(getYoutubeEmbedUrl($tournament['video'])) ?>" frameborder="0" allowfullscreen></iframe>
            </div>
          <?php elseif (strpos($tournament['video'], 'assets/uploads/videos/') !== false): ?>
            <div class="tournament-video">
              <video controls preload="metadata">
                <source src="<?= htmlspecialchars($tournament['video']) ?>" type="video/mp4">
              </video>
            </div>
          <?php endif; ?>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- NEWS SECTION -->
<?php if ($hasNews): ?>
<section class="section news-section" id="news">
  <div class="container">
    <div class="section-header">
      <div class="section-label">// LATEST</div>
      <h2 class="section-title">Team <span class="accent">Updates</span></h2>
    </div>
    <div class="news-grid">
      <?php foreach ($news as $i => $item): ?>
      <article class="news-card" onclick="openNews(<?= $i ?>)">
        <div class="news-meta">
          <span class="news-cat"><?= htmlspecialchars($item['category'] ?? 'UPDATE') ?></span>
          <span class="news-date"><?= date('d M Y', strtotime($item['date'])) ?></span>
        </div>
        <h3 class="news-title"><?= htmlspecialchars($item['title']) ?></h3>
        <p class="news-excerpt"><?= htmlspecialchars(mb_substr(strip_tags($item['content']), 0, 120)) ?>...</p>
        <div class="news-read">READ MORE →</div>
      </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<div class="modal-overlay" id="newsModal">
  <div class="modal-box news-modal-box">
    <button class="modal-close" onclick="closeNews()">✕</button>
    <div class="news-modal-header">
      <div class="news-modal-meta">
        <span class="news-cat" id="modalCat"></span>
        <span class="news-date" id="modalDate"></span>
      </div>
      <h2 class="news-modal-title" id="modalTitle"></h2>
    </div>
    <div class="news-modal-body" id="modalBody"></div>
  </div>
</div>

<footer class="footer">
  <div class="footer-inner">
    <div class="footer-top">
      <div class="footer-brand">
        <img src="assets/logo.png" alt="EXCEED" class="footer-logo-img">
        <div class="footer-brand-text">
          <span class="footer-name"><?= htmlspecialchars($settings['site_name'] ?? 'EXCEED') ?></span>
          <span class="footer-slogan"><?= htmlspecialchars($settings['slogan'] ?? 'Excellence Redefined') ?></span>
        </div>
      </div>
      
      <div class="footer-links">
        <a href="#hero">Home</a>
        <a href="#about">About</a>
        <a href="#roster">Roster</a>
        <?php if ($hasAchievements): ?>
        <a href="#achievements">Achievements</a>
        <?php endif; ?>
        <?php if ($hasHighlights): ?>
        <a href="#tournaments">Highlights</a>
        <?php endif; ?>
        <?php if ($hasNews): ?>
        <a href="#news">News</a>
        <?php endif; ?>
        <?php if ($show_sponsors && !empty($sponsors)): ?>
        <a href="#sponsors">Sponsors</a>
        <?php endif; ?>
      </div>
    </div>
    
    <div class="footer-middle">
      <div class="footer-contact">
        <?php if (!empty($settings['contact_phone'])): ?>
        <div class="footer-contact-item">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.362 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.338 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/>
          </svg>
          <span><?= htmlspecialchars($settings['contact_phone']) ?></span>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($settings['email'])): ?>
        <div class="footer-contact-item">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <rect x="2" y="4" width="20" height="16" rx="2"/>
            <path d="m22 7-10 7L2 7"/>
          </svg>
          <a href="mailto:<?= htmlspecialchars($settings['email']) ?>"><?= htmlspecialchars($settings['email']) ?></a>
        </div>
        <?php endif; ?>
      </div>
      
      <div class="footer-social">
        <?php if ($discord_visible && $discord_url): ?>
        <a href="<?= htmlspecialchars($discord_url) ?>" target="_blank" class="social-link" title="Discord">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M20.317 4.37a19.791 19.791 0 0 0-4.885-1.515.074.074 0 0 0-.079.037c-.21.375-.444.864-.608 1.25a18.27 18.27 0 0 0-5.487 0 12.64 12.64 0 0 0-.617-1.25.077.077 0 0 0-.079-.037A19.736 19.736 0 0 0 3.677 4.37a.07.07 0 0 0-.032.027C.533 9.046-.32 13.58.099 18.057c.002.022.015.043.033.056a19.9 19.9 0 0 0 5.993 3.03.078.078 0 0 0 .084-.028 14.09 14.09 0 0 0 1.226-1.994.076.076 0 0 0-.041-.106 13.107 13.107 0 0 1-1.872-.892.077.077 0 0 1-.008-.128 10.2 10.2 0 0 0 .372-.292.074.074 0 0 1 .077-.01c3.928 1.793 8.18 1.793 12.062 0a.074.074 0 0 1 .078.01c.12.098.246.198.373.292a.077.077 0 0 1-.006.127 12.299 12.299 0 0 1-1.873.892.077.077 0 0 0-.041.107c.36.698.772 1.362 1.225 1.993a.076.076 0 0 0 .084.028 19.839 19.839 0 0 0 6.002-3.03.077.077 0 0 0 .032-.054c.5-5.177-.838-9.674-3.549-13.66a.061.061 0 0 0-.031-.03z"/></svg>
        </a>
        <?php endif; ?>
        <?php if (!empty($settings['social_instagram'])): ?>
        <a href="<?= htmlspecialchars($settings['social_instagram']) ?>" target="_blank" class="social-link" title="Instagram">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><rect x="2" y="2" width="20" height="20" rx="5"/><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"/><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"/></svg>
        </a>
        <?php endif; ?>
        <?php if (!empty($settings['social_twitter'])): ?>
        <a href="<?= htmlspecialchars($settings['social_twitter']) ?>" target="_blank" class="social-link" title="Twitter">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231z"/></svg>
        </a>
        <?php endif; ?>
        <?php if (!empty($settings['social_youtube'])): ?>
        <a href="<?= htmlspecialchars($settings['social_youtube']) ?>" target="_blank" class="social-link" title="YouTube">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
        </a>
        <?php endif; ?>
        <?php if (!empty($settings['social_tiktok'])): ?>
        <a href="<?= htmlspecialchars($settings['social_tiktok']) ?>" target="_blank" class="social-link" title="TikTok">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M12.525.02c1.31-.02 2.61-.01 3.91-.02.08 1.53.63 3.09 1.75 4.17 1.12 1.11 2.7 1.62 4.24 1.79v4.03c-1.44-.05-2.89-.35-4.2-.97-.57-.26-1.1-.59-1.62-.93-.01 2.92.01 5.84-.02 8.75-.08 1.4-.54 2.79-1.35 3.94-1.31 1.92-3.58 3.17-5.91 3.21-1.43.08-2.86-.31-4.08-1.03-2.02-1.19-3.44-3.37-3.65-5.71-.02-.5-.03-1-.01-1.49.18-1.9 1.12-3.72 2.58-4.96 1.66-1.44 3.98-2.13 6.15-1.72.02 1.48-.04 2.96-.04 4.44-.99-.32-2.15-.23-3.02.37-.63.41-1.11 1.04-1.36 1.75-.21.51-.15 1.07-.14 1.61.24 1.64 1.82 3.02 3.5 2.87 1.12-.01 2.19-.66 2.77-1.61.19-.33.4-.67.41-1.06.1-1.79.06-3.57.07-5.36.01-4.03-.01-8.05.02-12.07z"/></svg>
        </a>
        <?php endif; ?>
        <?php if (!empty($settings['social_twitch'])): ?>
        <a href="<?= htmlspecialchars($settings['social_twitch']) ?>" target="_blank" class="social-link" title="Twitch">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M11.571 4.714h1.715v5.143h-1.715V4.714zm4.715 0H18v5.143h-1.714V4.714zM6 0L1.714 4.286v15.428h5.143V24l4.286-4.286h3.428L22.286 12V0H6zm14.571 11.143l-3.428 3.428h-3.429l-3 3v-3H6.857V1.714h13.714v9.429z"/></svg>
        </a>
        <?php endif; ?>
      </div>
    </div>
    
    <div class="footer-bottom">
      <div class="footer-copyright">&copy; <?= date('Y') ?> <?= htmlspecialchars($settings['site_name'] ?? 'EXCEED') ?>. All rights reserved.</div>
    </div>
  </div>
</footer>

<script>
const warfareRosterData = <?= json_encode(array_values($warfareRoster)) ?>;
const operationRosterData = <?= json_encode(array_values($operationRoster)) ?>;
const staffRosterData = <?= json_encode(array_values($staffRoster)) ?>;
const newsData = <?= json_encode(array_values($news)) ?>;
const achievementsData = <?= json_encode(array_values($achievements)) ?>;

function esc(str) {
  return String(str||'').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
}

function getRoleDisplay(job) {
  const roles = {
    'commander': { label: 'COMMANDER', class: 'commander', icon: '★' },
    'squad_leader': { label: 'SQUAD LEADER', class: 'squad-leader', icon: '◆' },
    'analyst': { label: 'ANALYST', class: 'analyst', icon: '■' },
    'coach': { label: 'COACH', class: 'coach', icon: '▲' },
    'manager': { label: 'MANAGER', class: 'manager', icon: '●' }
  };
  return roles[job] || { label: 'PLAYER', class: 'player', icon: '○' };
}

function openPlayer(division, i) {
  let p;
  if (division === 'warfare') p = warfareRosterData[i];
  else if (division === 'operation') p = operationRosterData[i];
  else p = staffRosterData[i];
  if (!p) return;
  
  const pw = document.getElementById('pmodalPhotoWrap');
  pw.innerHTML = p.photo
    ? `<img src="${esc(p.photo)}" alt="${esc(p.ign)}" class="pmodal-photo">`
    : `<div class="pmodal-photo-placeholder"><svg width="80" height="80" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>`;

  const role = getRoleDisplay(p.job);
  const rankEl = document.getElementById('pmodalRank');
  rankEl.textContent = role.icon + ' ' + role.label;
  rankEl.className = 'pmodal-rank ' + role.class;
  
  let statsHtml = '';
  if (p.country) statsHtml += `<div class="pmodal-stat"><span class="pmodal-stat-label">COUNTRY</span><span class="pmodal-stat-value">${esc(p.country)}</span></div>`;
  if (p.real_name) statsHtml += `<div class="pmodal-stat"><span class="pmodal-stat-label">REAL NAME</span><span class="pmodal-stat-value">${esc(p.real_name)}</span></div>`;
  if (p.division) statsHtml += `<div class="pmodal-stat"><span class="pmodal-stat-label">DIVISION</span><span class="pmodal-stat-value">${esc(p.division).toUpperCase()}</span></div>`;
  document.getElementById('pmodalStats').innerHTML = statsHtml || '<div class="pmodal-stat"><span class="pmodal-stat-label">—</span><span class="pmodal-stat-value">—</span></div>';

  let socHtml = '';
  if (p.social_instagram) socHtml += `<a href="${esc(p.social_instagram)}" target="_blank" class="pmodal-social">INSTAGRAM</a>`;
  if (p.social_twitter) socHtml += `<a href="${esc(p.social_twitter)}" target="_blank" class="pmodal-social">TWITTER</a>`;
  if (p.social_tiktok) socHtml += `<a href="${esc(p.social_tiktok)}" target="_blank" class="pmodal-social">TIKTOK</a>`;
  if (p.social_twitch) socHtml += `<a href="${esc(p.social_twitch)}" target="_blank" class="pmodal-social">TWITCH</a>`;
  document.getElementById('pmodalSocials').innerHTML = socHtml || '<span class="no-social">NO SOCIAL LINKS</span>';

  document.getElementById('pmodalIgn').textContent = p.ign || '';
  document.getElementById('pmodalBio').textContent = p.bio || 'No biography available.';

  const achList = document.getElementById('pmodalAchList');
  if (p.achievements && p.achievements.length > 0) {
    achList.innerHTML = p.achievements.map(a => `<div class="pmodal-ach-item"><span class="ach-icon">🏆</span><span>${esc(a.title)}${a.year ? ' <span class="ach-year">('+esc(a.year)+')</span>' : ''}</span></div>`).join('');
    document.getElementById('pmodalAchSection').style.display = 'block';
  } else {
    document.getElementById('pmodalAchSection').style.display = 'none';
  }

  document.getElementById('playerModal').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closePlayer() {
  document.getElementById('playerModal').classList.remove('active');
  document.body.style.overflow = '';
}

function openAchievement(i) {
  const a = achievementsData[i];
  if (!a) return;
  
  const logoContainer = document.getElementById('achModalLogo');
  logoContainer.innerHTML = a.logo ? `<img src="${esc(a.logo)}" class="ach-modal-logo-img">` : '<div class="ach-modal-logo-placeholder">🏆</div>';
  
  document.getElementById('achModalPlacement').textContent = a.placement || 'ACHIEVEMENT';
  document.getElementById('achModalTitle').textContent = a.title || '';
  document.getElementById('achModalTournament').textContent = a.tournament || '';
  document.getElementById('achModalDate').textContent = a.date ? new Date(a.date + '-01').toLocaleDateString('en-GB', {month:'long', year:'numeric'}) : '';
  document.getElementById('achModalDesc').innerHTML = a.description ? a.description.replace(/\n/g,'<br>') : 'No additional details available.';
  
  document.getElementById('achievementModal').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeAchievement() {
  document.getElementById('achievementModal').classList.remove('active');
  document.body.style.overflow = '';
}

function openNews(i) {
  const item = newsData[i];
  if (!item) return;
  document.getElementById('modalCat').textContent = item.category || 'UPDATE';
  document.getElementById('modalDate').textContent = new Date(item.date).toLocaleDateString('en-GB',{day:'2-digit',month:'short',year:'numeric'});
  document.getElementById('modalTitle').textContent = item.title;
  document.getElementById('modalBody').innerHTML = item.content.replace(/\n/g,'<br>');
  document.getElementById('newsModal').classList.add('active');
  document.body.style.overflow = 'hidden';
}

function closeNews() {
  document.getElementById('newsModal').classList.remove('active');
  document.body.style.overflow = '';
}

// Tab switching
document.addEventListener('DOMContentLoaded', function() {
  const tabBtns = document.querySelectorAll('.tab-btn');
  const tabContents = document.querySelectorAll('.tab-content');
  
  tabBtns.forEach(btn => {
    btn.addEventListener('click', function() {
      const tabId = this.getAttribute('data-tab');
      tabBtns.forEach(b => b.classList.remove('active'));
      tabContents.forEach(c => c.classList.remove('active'));
      this.classList.add('active');
      const activeTab = document.getElementById(`tab-${tabId}`);
      if (activeTab) activeTab.classList.add('active');
      
      setTimeout(() => {
        window.dispatchEvent(new Event('resize'));
      }, 100);
    });
  });
});

document.addEventListener('keydown', e => {
  if (e.key === 'Escape') {
    closePlayer();
    closeAchievement();
    closeNews();
  }
});
</script>
<script src="assets/js/main.js"></script>
</body>
</html>