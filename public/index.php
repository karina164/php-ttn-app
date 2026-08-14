<?php

declare(strict_types=1);

$bootstrap = is_file(__DIR__ . '/src/bootstrap.php')
    ? __DIR__ . '/src/bootstrap.php'
    : dirname(__DIR__) . '/src/bootstrap.php';
require_once $bootstrap;
require_once app_src_path('Config.php');
require_once app_src_path('Database.php');

use App\Config;
use App\Database;

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
$flash = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $author = $_POST['author'] ?? '';
    $message = $_POST['message'] ?? '';

    if (Database::addNote($author, $message)) {
        $flash = ['type' => 'success', 'text' => 'Note saved to the database.'];
    } else {
        $flash = ['type' => 'error', 'text' => 'Could not save note. Check database connection.'];
    }
}

Database::recordVisit($path, $userAgent);

$connected = Database::isConnected();
$stats = Database::stats();
$notes = Database::recentNotes();
$visits = Database::recentVisits();
$serverInfo = Database::serverInfo();
$env = Config::env();
$isProd = Config::isProduction();
$hostname = $_SERVER['HTTP_HOST'] ?? 'localhost';
$dbError = Database::lastError();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TTN PHP Platform — Azure App Service dashboard">
    <title><?= htmlspecialchars(Config::appName()) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="<?= $isProd ? 'theme-prod' : 'theme-dev' ?>">
    <div class="bg-orbs" aria-hidden="true">
        <span class="orb orb-1"></span>
        <span class="orb orb-2"></span>
        <span class="orb orb-3"></span>
    </div>

    <header class="site-header">
        <div class="brand">
            <div class="brand-mark">
                <svg viewBox="0 0 40 40" fill="none" aria-hidden="true">
                    <rect x="4" y="4" width="32" height="32" rx="10" class="mark-bg"/>
                    <path d="M12 26V14h4.2l3.1 9.2L22.4 14H26.5v12h-3.1V19.8L19.8 26h-2.1l-3.6-6.2V26H12z" class="mark-text"/>
                </svg>
            </div>
            <div>
                <p class="brand-title"><?= htmlspecialchars(Config::appName()) ?></p>
                <p class="brand-sub">Azure App Service · PHP <?= PHP_VERSION ?></p>
            </div>
        </div>
        <div class="env-pill" data-env="<?= htmlspecialchars($env) ?>">
            <span class="env-dot"></span>
            <?= strtoupper(htmlspecialchars($env)) ?>
        </div>
    </header>

    <main class="container">
        <?php if ($flash): ?>
            <div class="flash flash-<?= htmlspecialchars($flash['type']) ?>" role="alert">
                <?= htmlspecialchars($flash['text']) ?>
            </div>
        <?php endif; ?>

        <section class="hero glass">
            <div class="hero-content">
                <p class="hero-eyebrow">Welcome back</p>
                <h1>Your cloud-native PHP app is <span class="gradient-text">live</span></h1>
                <p class="hero-desc">
                    Running on Azure Central India with MySQL Flexible Server, shared Application Gateway,
                    and GitHub Actions deployment — environment <strong><?= htmlspecialchars($env) ?></strong>.
                </p>
                <div class="hero-meta">
                    <code class="mono-chip"><?= htmlspecialchars($hostname) ?></code>
                    <button type="button" class="btn btn-ghost" id="refresh-status">Refresh status</button>
                </div>
            </div>
            <div class="hero-visual" aria-hidden="true">
                <div class="orbit-card">
                    <div class="orbit-ring"></div>
                    <div class="orbit-core">
                        <span class="orbit-label">Stack</span>
                        <span class="orbit-value">PHP <?= PHP_VERSION ?></span>
                    </div>
                </div>
            </div>
        </section>

        <section class="connectivity-panel glass" aria-label="App Service to MySQL connectivity">
            <div class="panel-head">
                <h2>Live connectivity · App Service → MySQL</h2>
                <p>Every number and row below is fetched from Azure Database for MySQL over your private VNet path.</p>
            </div>

            <div class="pipeline" role="img" aria-label="Data flow from App Service to MySQL">
                <div class="pipeline-node pipeline-app">
                    <span class="pipeline-icon">⚡</span>
                    <div>
                        <p class="pipeline-title">App Service</p>
                        <p class="pipeline-sub mono"><?= htmlspecialchars($hostname) ?></p>
                        <span class="pipeline-badge">PHP <?= PHP_VERSION ?></span>
                    </div>
                </div>

                <div class="pipeline-link <?= $connected ? 'is-live' : 'is-down' ?>">
                    <div class="pipeline-line"></div>
                    <div class="pipeline-packet" aria-hidden="true"></div>
                    <p class="pipeline-status">
                        <?php if ($connected): ?>
                            PDO query OK · private VNet
                        <?php else: ?>
                            Connection failed
                            <?php if ($dbError): ?>
                                <span class="pipeline-error"><?= htmlspecialchars($dbError) ?></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    </p>
                    <code class="pipeline-query">SELECT COUNT(*) …</code>
                </div>

                <div class="pipeline-node pipeline-db">
                    <span class="pipeline-icon">🗄️</span>
                    <div>
                        <p class="pipeline-title">MySQL Flexible Server</p>
                        <p class="pipeline-sub mono"><?= htmlspecialchars(Config::dbHost()) ?></p>
                        <span class="pipeline-badge"><?= htmlspecialchars(Config::dbName()) ?></span>
                    </div>
                </div>
            </div>

            <?php if ($connected && $serverInfo): ?>
                <div class="mysql-live-grid">
                    <article class="mysql-live-card">
                        <p class="mysql-live-label">Fetched from MySQL</p>
                        <p class="mysql-live-value"><?= htmlspecialchars($serverInfo['mysql_version']) ?></p>
                        <p class="mysql-live-meta"><code>SELECT VERSION()</code></p>
                    </article>
                    <article class="mysql-live-card">
                        <p class="mysql-live-label">Active database</p>
                        <p class="mysql-live-value"><?= htmlspecialchars($serverInfo['database']) ?></p>
                        <p class="mysql-live-meta"><code>SELECT DATABASE()</code></p>
                    </article>
                    <article class="mysql-live-card">
                        <p class="mysql-live-label">Server time</p>
                        <p class="mysql-live-value mysql-live-value-sm"><?= htmlspecialchars($serverInfo['server_time']) ?></p>
                        <p class="mysql-live-meta"><code>SELECT NOW()</code></p>
                    </article>
                    <article class="mysql-live-card">
                        <p class="mysql-live-label">Connection ID</p>
                        <p class="mysql-live-value"><?= htmlspecialchars($serverInfo['connection_id']) ?></p>
                        <p class="mysql-live-meta"><code>SELECT CONNECTION_ID()</code></p>
                    </article>
                </div>

                <div class="mysql-tables-live">
                    <div class="mysql-table-block">
                        <div class="mysql-table-head">
                            <h3>page_visits <span class="from-db">← MySQL table</span></h3>
                            <code>SELECT path, visited_at FROM page_visits ORDER BY id DESC LIMIT 5</code>
                        </div>
                        <?php if (count($visits) === 0): ?>
                            <p class="empty-state">No rows yet — this page INSERTs a visit on each load.</p>
                        <?php else: ?>
                            <table class="data-table">
                                <thead><tr><th>path</th><th>visited_at</th></tr></thead>
                                <tbody>
                                    <?php foreach ($visits as $row): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($row['path']) ?></td>
                                            <td class="mono"><?= htmlspecialchars($row['visited_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>

                    <div class="mysql-table-block">
                        <div class="mysql-table-head">
                            <h3>team_notes <span class="from-db">← MySQL table</span></h3>
                            <code>SELECT author, message, created_at FROM team_notes …</code>
                        </div>
                        <?php if (count($notes) === 0): ?>
                            <p class="empty-state">No notes in database — post one below to prove INSERT works.</p>
                        <?php else: ?>
                            <table class="data-table">
                                <thead><tr><th>author</th><th>message</th><th>created_at</th></tr></thead>
                                <tbody>
                                    <?php foreach ($notes as $note): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($note['author']) ?></td>
                                            <td><?= htmlspecialchars($note['message']) ?></td>
                                            <td class="mono"><?= htmlspecialchars($note['created_at']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>
        </section>

        <section class="grid-stats">
            <article class="stat-card glass">
                <p class="stat-label">Database</p>
                <p class="stat-value <?= $connected ? 'ok' : 'err' ?>">
                    <?= $connected ? 'Connected' : 'Offline' ?>
                </p>
                <p class="stat-hint"><?= htmlspecialchars(Config::dbHost()) ?></p>
            </article>
            <article class="stat-card glass">
                <p class="stat-label">Page visits</p>
                <p class="stat-value" id="stat-visits"><?= (int) $stats['visits'] ?></p>
                <p class="stat-hint">SELECT COUNT(*) FROM page_visits</p>
            </article>
            <article class="stat-card glass">
                <p class="stat-label">Team notes</p>
                <p class="stat-value" id="stat-notes"><?= (int) $stats['notes'] ?></p>
                <p class="stat-hint">SELECT COUNT(*) FROM team_notes</p>
            </article>
            <article class="stat-card glass">
                <p class="stat-label">Last visit</p>
                <p class="stat-value stat-value-sm" id="stat-last">
                    <?= $stats['last_visit'] ? htmlspecialchars($stats['last_visit']) : '—' ?>
                </p>
                <p class="stat-hint">From analytics table</p>
            </article>
        </section>

        <?php if (!$connected && $dbError): ?>
            <section class="alert-banner">
                <strong>Database error:</strong> <?= htmlspecialchars($dbError) ?>
            </section>
        <?php endif; ?>

        <div class="two-col">
            <section class="panel glass">
                <div class="panel-head">
                    <h2>Post a note</h2>
                    <p>Demonstrates write operations to Azure Database for MySQL.</p>
                </div>
                <form method="post" class="note-form">
                    <label>
                        <span>Your name</span>
                        <input type="text" name="author" placeholder="Karina" maxlength="120" required>
                    </label>
                    <label>
                        <span>Message</span>
                        <textarea name="message" rows="4" placeholder="Deployed prod successfully 🚀" maxlength="2000" required></textarea>
                    </label>
                    <button type="submit" class="btn btn-primary">Save to database</button>
                </form>
            </section>

            <section class="panel glass">
                <div class="panel-head">
                    <h2>Recent activity</h2>
                    <p>Latest notes from the team.</p>
                </div>
                <?php if (count($notes) === 0): ?>
                    <p class="empty-state">No notes yet — add the first one.</p>
                <?php else: ?>
                    <ul class="note-list">
                        <?php foreach ($notes as $note): ?>
                            <li>
                                <div class="note-head">
                                    <strong><?= htmlspecialchars($note['author']) ?></strong>
                                    <time><?= htmlspecialchars($note['created_at']) ?></time>
                                </div>
                                <p><?= htmlspecialchars($note['message']) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>

        <section class="panel glass arch-panel">
            <div class="panel-head">
                <h2>Architecture snapshot</h2>
                <p>Resources backing this environment.</p>
            </div>
            <div class="arch-grid">
                <div class="arch-item">
                    <span class="arch-icon">🌐</span>
                    <div>
                        <p class="arch-title">Application Gateway</p>
                        <p class="arch-desc">Shared HTTP entry · path <code>/dev</code> for development</p>
                    </div>
                </div>
                <div class="arch-item">
                    <span class="arch-icon">⚡</span>
                    <div>
                        <p class="arch-title">App Service</p>
                        <p class="arch-desc">Linux · PHP 8.2 · VNet integrated</p>
                    </div>
                </div>
                <div class="arch-item">
                    <span class="arch-icon">🗄️</span>
                    <div>
                        <p class="arch-title">MySQL Flexible</p>
                        <p class="arch-desc">Private endpoint · per-environment database</p>
                    </div>
                </div>
                <div class="arch-item">
                    <span class="arch-icon">📊</span>
                    <div>
                        <p class="arch-title">Monitoring</p>
                        <p class="arch-desc">Application Insights + alerts on production</p>
                    </div>
                </div>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <p>TTN PHP Platform · <?= date('Y') ?> · Environment <?= htmlspecialchars($env) ?></p>
    </footer>

    <script src="assets/js/app.js" defer></script>
</body>
</html>
