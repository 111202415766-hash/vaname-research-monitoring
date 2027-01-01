<?php
$data = $data ?? [];
$currentUri = trim(uri_string(), '/');
$displayName = (string) (session()->get('displayName') ?: session()->get('username') ?: 'Peneliti');
$nameParts = preg_split('/\s+/', trim($displayName), -1, PREG_SPLIT_NO_EMPTY) ?: ['P'];
$initials = '';
foreach (array_slice($nameParts, 0, 2) as $namePart) {
    $initials .= mb_strtoupper(mb_substr($namePart, 0, 1));
}
$navGroups = [
    [
        'label' => 'Ruang kerja',
        'items' => [
            ['label' => 'Dashboard', 'uri' => 'dashboard', 'icon' => 'layout-dashboard', 'active' => $currentUri === 'dashboard'],
            ['label' => 'Reaktor', 'uri' => 'reactors', 'icon' => 'container', 'active' => str_starts_with($currentUri, 'reactors')],
            ['label' => 'Observasi', 'uri' => 'observations', 'icon' => 'clipboard-list', 'active' => str_starts_with($currentUri, 'observations')],
            ['label' => 'Pemberian Pakan', 'uri' => 'feed', 'icon' => 'utensils', 'active' => $currentUri === 'feed' || (str_starts_with($currentUri, 'feed/') && $currentUri !== 'feed/summaries')],
            ['label' => 'Rekap Pakan', 'uri' => 'feed/summaries', 'icon' => 'bar-chart-3', 'active' => $currentUri === 'feed/summaries'],
        ],
    ],
    [
        'label' => 'Analisis',
        'items' => [
            ['label' => 'Analitik', 'uri' => 'analytics', 'icon' => 'line-chart', 'active' => str_starts_with($currentUri, 'analytics')],
            ['label' => 'Laporan', 'uri' => 'reports', 'icon' => 'file-spreadsheet', 'active' => str_starts_with($currentUri, 'reports')],
        ],
    ],
    [
        'label' => 'Pengaturan',
        'items' => [
            ['label' => 'Penelitian', 'uri' => 'settings/research', 'icon' => 'settings-2', 'active' => str_starts_with($currentUri, 'settings/research')],
        ],
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#152a38">
    <title><?= esc($data['title'] ?? 'VRMS') ?> · VRMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= base_url('assets/css/vrms.css') ?>" rel="stylesheet">
    <script src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js"></script>
</head>
<body>
<div class="app-shell" id="vrms-app">
    <aside class="sidebar offcanvas offcanvas-lg offcanvas-start" tabindex="-1" id="app-sidebar" aria-labelledby="sidebar-title">
        <div class="sidebar-inner">
            <div class="sidebar-head">
                <a class="sidebar-brand" href="<?= site_url('dashboard') ?>" aria-label="VRMS — Dashboard">
                    <span class="brand-mark"><i data-lucide="microscope" aria-hidden="true"></i></span>
                    <span class="sidebar-brand-copy">
                        <span class="sidebar-brand-name">VRMS</span>
                        <span class="sidebar-brand-caption">Research monitoring</span>
                    </span>
                </a>
                <h2 class="visually-hidden" id="sidebar-title">Navigasi utama</h2>
                <button class="icon-button sidebar-close d-lg-none" type="button" data-bs-dismiss="offcanvas" aria-label="Tutup navigasi">
                    <i data-lucide="x" aria-hidden="true"></i>
                </button>
            </div>
            <nav class="sidebar-nav" aria-label="Navigasi utama">
                <?php foreach ($navGroups as $group): ?>
                    <div class="sidebar-group">
                        <div class="sidebar-group-label"><?= esc($group['label']) ?></div>
                        <?php foreach ($group['items'] as $item): ?>
                            <a
                                class="sidebar-link<?= $item['active'] ? ' is-active' : '' ?>"
                                href="<?= site_url($item['uri']) ?>"
                                title="<?= esc($item['label']) ?>"
                                aria-label="<?= esc($item['label']) ?>"
                                <?= $item['active'] ? 'aria-current="page"' : '' ?>
                            >
                                <i data-lucide="<?= esc($item['icon']) ?>" aria-hidden="true"></i>
                                <span class="sidebar-label"><?= esc($item['label']) ?></span>
                            </a>
                        <?php endforeach ?>
                    </div>
                <?php endforeach ?>
            </nav>
            <div class="sidebar-footer">Pencatatan penelitian manual</div>
        </div>
    </aside>

    <div class="app-main">
        <header class="topbar">
            <div class="topbar-start">
                <button
                    class="icon-button d-none d-lg-inline-flex"
                    type="button"
                    data-vrms-sidebar-toggle
                    aria-label="Ciutkan navigasi"
                    aria-expanded="true"
                    title="Ciutkan navigasi"
                >
                    <i data-lucide="panel-left-close" aria-hidden="true"></i>
                </button>
                <button
                    class="icon-button d-inline-flex d-lg-none"
                    type="button"
                    data-bs-toggle="offcanvas"
                    data-bs-target="#app-sidebar"
                    aria-controls="app-sidebar"
                    aria-label="Buka navigasi"
                >
                    <i data-lucide="menu" aria-hidden="true"></i>
                </button>
                <h1 class="topbar-title"><?= esc($data['title'] ?? 'VRMS') ?></h1>
            </div>
            <div class="topbar-actions">
                <div class="topbar-user" aria-label="Pengguna aktif: <?= esc($displayName) ?>">
                    <span class="user-avatar" aria-hidden="true"><?= esc($initials) ?></span>
                    <span class="topbar-user-copy">
                        <span class="topbar-user-name"><?= esc($displayName) ?></span>
                        <span class="topbar-user-role">Peneliti</span>
                    </span>
                </div>
                <form method="post" action="<?= site_url('logout') ?>" class="m-0">
                    <?= csrf_field() ?>
                    <button class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-2" type="submit" aria-label="Keluar">
                        <i data-lucide="log-out" aria-hidden="true"></i><span class="d-none d-sm-inline">Keluar</span>
                    </button>
                </form>
            </div>
        </header>

        <main class="main-content">
            <div class="content-container">
                <?php if (session()->getFlashdata('success')): ?>
                    <div class="alert alert-success" role="status"><?= esc(session()->getFlashdata('success')) ?></div>
                <?php endif ?>
                <?php if (session()->getFlashdata('error')): ?>
                    <div class="alert alert-danger" role="alert"><?= esc(session()->getFlashdata('error')) ?></div>
                <?php endif ?>
                <?php if (session()->getFlashdata('errors')): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php foreach (session()->getFlashdata('errors') as $error): ?>
                            <div><?= esc($error) ?></div>
                        <?php endforeach ?>
                    </div>
                <?php endif ?>
                <?= view($contentView, $data) ?>
            </div>
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= base_url('assets/js/vrms.js') ?>"></script>
</body>
</html>
