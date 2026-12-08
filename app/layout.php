<?php
require_once __DIR__.'/presentation.php';
$navigation = [
    'Operations'=>['dashboard'=>'Overview','orders'=>'Orders','production'=>'Production','inventory'=>'Inventory'],
    'Catalogue'=>['products'=>'Products','categories'=>'Categories','customers'=>'Customers','materials'=>'Materials'],
    'Business'=>['reports'=>'Sales reports'] + (($user['role'] ?? '') === 'admin' ? ['settings'=>'Settings','audit'=>'Audit log'] : []),
];
$context = array_merge(...array_values($navigation))[$page] ?? match ($page) {
    'new-order'=>'New order','order'=>'Order details','invoice'=>'Invoice','login'=>'Sign in',default=>'Workspace',
};
$workspaceName = 'Workspace';
if ($user) {
    try {
        $workspaceName = $db->one('SELECT business_name FROM settings WHERE id=1')['business_name'];
    } catch (PDOException | DomainException) {
        // Keep navigation available when the business profile cannot be loaded.
    }
}
?>
<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(ucwords(str_replace('-',' ',$page))) ?> | OrderForge</title>
<link rel="icon" href="/assets/orderforge.svg" type="image/svg+xml">
<script src="/assets/theme.js"></script>
<link rel="stylesheet" href="/assets/app.css">
<link rel="stylesheet" href="/assets/workspace.css">
<style media="print">.sidebar,.topbar,.no-print,.toast{display:none!important}.workspace{margin:0!important}.panel{box-shadow:none!important;border:0!important}</style>
<script defer src="/assets/app.js"></script>
<?php if ($user && in_array($page,['dashboard','reports'],true)): ?>
<script defer src="/assets/analytics.js"></script>
<?php endif ?>
</head>
<body class="<?= $user ? 'authenticated' : 'guest' ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<?php if ($user): ?>
<aside class="sidebar" id="navigation">
<a class="brand" href="<?= url('dashboard') ?>" aria-label="OrderForge overview"><img class="brand-icon" src="/assets/orderforge.svg" alt="" width="32" height="32"><span class="nav-label">OrderForge</span></a>
<div class="workspace-name nav-label" title="<?= e($workspaceName) ?>"><?= ui_icon('production') ?><span><?= e($workspaceName) ?></span></div>
<nav aria-label="Main navigation">
<?php foreach ($navigation as $group=>$links): ?>
<p class="nav-label"><?= e($group) ?></p>
<?php foreach ($links as $route=>$name): ?>
<a href="<?= url($route) ?>" title="<?= e($name) ?>" aria-label="<?= e($name) ?>" <?= $page === $route ? 'aria-current="page"' : '' ?>><?= ui_icon($route) ?><span class="nav-label"><?= e($name) ?></span></a>
<?php endforeach ?>
<?php endforeach ?>
</nav>
<div class="account"><div class="account-info nav-label"><strong><?= e($user['username']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small></div>
<form method="post" action="<?= url('login') ?>"><?= csrf() ?><button class="icon-button" name="action" value="logout" aria-label="Sign out" title="Sign out"><?= ui_icon('logout') ?></button></form></div>
</aside>
<div class="nav-scrim" aria-hidden="true" hidden></div>
<div class="workspace">
<header class="topbar"><button type="button" class="icon-button menu-toggle" aria-label="Open navigation" aria-expanded="false" aria-controls="navigation"><?= ui_icon('menu') ?></button>
<button type="button" class="icon-button desktop-menu" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="navigation"><?= ui_icon('panel') ?></button>
<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="<?= url('dashboard') ?>">Workspace</a><span aria-hidden="true">/</span><span aria-current="page"><?= e($context) ?></span></nav>
<time id="clock"></time><span class="profile-mark" title="<?= e($user['username'].' - '.ucfirst($user['role'])) ?>"><?= e(mb_strtoupper(mb_substr($user['username'],0,2))) ?></span>
<?php else: ?>
<header class="topbar guest-topbar"><a href="/" class="brand"><img class="brand-icon" src="/assets/orderforge.svg" width="32" height="32" alt="">OrderForge</a>
<?php endif ?>
<button type="button" class="secondary theme-toggle" data-theme-toggle role="switch" aria-checked="true" aria-label="Dark mode" hidden>
    <span class="theme-sun"><?= ui_icon('sun') ?></span><span class="theme-moon"><?= ui_icon('moon') ?></span><span data-theme-label>Dark</span>
</button></header>
<main id="main-content" class="<?= $user ? 'content' : 'guest-content' ?>" tabindex="-1">
<?php if ($error): ?>
<section class="panel error-panel"><h1><?= http_response_code() === 503 ? 'Connect OrderForge' : 'Unable to continue' ?></h1>
<p role="alert"><?= e($error) ?></p>
<?php if (http_response_code() !== 503 && !($page === 'login' && $section)): ?><a class="button secondary" href="<?= url($user ? 'dashboard' : 'login') ?>"><?= $user ? 'Return to overview' : 'Return to sign in' ?></a><?php endif ?>
<?php if (http_response_code() === 503): ?><a class="button secondary" href="/">Project overview</a><?php endif ?>
</section>
<?php endif ?>
<?php if (isset($_SESSION['flash'])): [$type,$message] = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<div class="toast <?= e($type) ?>" role="status"><?= e($message) ?><button type="button" aria-label="Dismiss notification">&times;</button></div>
<?php endif ?>
<?= $section ?>
</main>
<?php if ($user): ?></div><?php endif ?>
<dialog id="confirm-dialog" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <h2 id="confirm-title">Confirm action</h2>
    <p id="confirm-message"></p>
    <form method="dialog" class="actions">
        <button class="secondary" value="cancel" autofocus>Keep unchanged</button>
        <button value="confirm">Continue</button>
    </form>
</dialog>
</body>
</html>
