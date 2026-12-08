<!doctype html>
<html lang="en" data-theme="dark">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e(ucwords(str_replace('-',' ',$page))) ?> | OrderForge</title>
<script src="/assets/theme.js"></script>
<link rel="stylesheet" href="/assets/app.css">
<link rel="stylesheet" href="/assets/workspace.css">
<style media="print">.sidebar,.topbar,.no-print,.toast{display:none!important}.workspace{margin:0!important}.panel{box-shadow:none!important;border:0!important}</style>
<script defer src="/assets/app.js"></script>
</head>
<body class="<?= $user ? 'authenticated' : 'guest' ?>">
<?php if ($user): ?>
<aside class="sidebar" id="navigation">
<a class="brand" href="<?= url('dashboard') ?>"><span class="brand-icon" aria-hidden="true">OF</span><span>OrderForge<small>From Order to Production.</small></span></a>
<nav aria-label="Main navigation">
<?php foreach ([
 'Workspace'=>['dashboard'=>'Overview','orders'=>'Orders','production'=>'Production','inventory'=>'Inventory'],
 'Master data'=>['products'=>'Products','categories'=>'Categories','customers'=>'Customers','materials'=>'Materials'],
 'Business'=>['reports'=>'Sales reports'] + ($user['role']==='admin' ? ['settings'=>'Settings','audit'=>'Audit log'] : [])
] as $group=>$links): ?>
<p><?= e($group) ?></p>
<?php foreach ($links as $route=>$name): ?>
<a href="<?= url($route) ?>" <?= $page === $route ? 'aria-current="page"' : '' ?>><?= e($name) ?></a>
<?php endforeach ?>
<?php endforeach ?>
</nav>
<div class="account"><strong><?= e($user['username']) ?></strong><small><?= e(ucfirst($user['role'])) ?></small>
<form method="post" action="<?= url('login') ?>"><?= csrf() ?><button name="action" value="logout">Sign out</button></form></div>
</aside>
<div class="workspace">
<header class="topbar"><button type="button" class="secondary menu-toggle" aria-expanded="false" aria-controls="navigation">Menu</button>
<button type="button" class="secondary desktop-menu" aria-expanded="true" aria-controls="navigation">Collapse sidebar</button>
<span class="workspace-label">OrderForge workspace</span><time id="clock"></time>
<?php else: ?>
<header class="topbar guest-topbar"><a href="/" class="workspace-label">OrderForge</a>
<?php endif ?>
<button type="button" class="secondary theme-toggle" data-theme-toggle role="switch" aria-checked="true" aria-label="Dark mode" hidden>
    <span aria-hidden="true" class="theme-icon"></span><span data-theme-label>Dark</span>
</button></header>
<main class="<?= $user ? 'content' : 'guest-content' ?>">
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
