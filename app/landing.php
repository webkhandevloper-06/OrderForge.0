<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="OrderForge connects inventory, manufacturing, customer orders and billing in a single workflow.">
<meta name="theme-color" content="#080E19">
<title>OrderForge | From Order to Production</title>
<link rel="icon" href="/assets/orderforge.svg" type="image/svg+xml">
<link rel="stylesheet" href="/assets/landing.css">
<script defer src="/assets/landing.js"></script>
</head>
<body class="landing">
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <a class="wordmark" href="/" aria-label="OrderForge home"><img src="/assets/orderforge.svg" width="35" height="35" alt="">OrderForge</a>
    <nav aria-label="Workflow sections"><a href="#inventory">Inventory</a><a href="#production">Production</a><a href="#workflow">Workflow</a></nav>
    <button type="button" class="scene-toggle" id="scene-toggle" hidden>Use static view</button>
    <a class="cta cta-outline" href="<?= url('login') ?>">Log in <span aria-hidden="true">&nearr;</span></a>
</header>
<main id="main">
    <div class="story">
        <div class="visual" aria-hidden="true">
            <div class="stage" id="stage">
                <div class="portrait-grid"></div>
                <div class="fallback-machine">
                    <div class="machine-shadow"></div>
                    <div class="machine-base"><i></i><i></i><i></i><i></i></div>
                    <div class="machine-frame"></div>
                    <div class="machine-track"></div>
                    <div class="machine-block block-in"><i></i><i></i><i></i></div>
                    <div class="machine-block block-process"><i></i></div>
                    <div class="machine-block block-out"><i></i><i></i></div>
                    <div class="machine-crane"></div>
                </div>
                <div class="stage-tags"><span><i></i> Stock intake</span><span><i></i> Production cell</span><span><i></i> Inspection and dispatch</span></div>
            </div>
        </div>
        <div class="beats">
        <section class="beat hero" id="intro">
            <div class="beat-copy">
                <p class="eyebrow"><i></i> Manufacturing operations</p>
                <h1>From Order to <em>Production.</em></h1>
                <p class="intro">Reserve what is in stock, plan what needs to be made, and invoice when the order ships.</p>
                <div class="ctas"><a class="cta cta-primary" href="<?= url('login') ?>">Open OrderForge <span aria-hidden="true">&rarr;</span></a><a class="cta cta-outline" href="#inventory">Explore the Workflow <span aria-hidden="true">&darr;</span></a></div>
            </div>
        </section>
        <section class="beat" id="inventory">
            <div class="beat-copy">
                <p class="eyebrow"><i></i> Smart inventory</p>
                <h2>Every Unit <em>Accounted For.</em></h2>
                <p class="intro">See what is on hand, what is committed and what is available to promise. Reservations keep the same stock from being allocated to two customers.</p>
                <div class="example">
                    <p>Illustrative stock calculation &middot; Wooden Chair</p>
                    <dl><div><dt>Physical</dt><dd>50 <small>units</small></dd></div><div><dt>Reserved</dt><dd>20 <small>units</small></dd></div><div><dt>Available</dt><dd>30 <small>units</small></dd></div></dl>
                </div>
            </div>
        </section>
        <section class="beat production" id="production">
            <div class="beat-copy">
                <p class="eyebrow"><i></i> Automatic production planning</p>
                <h2>Turn Demand <em>Into Action.</em></h2>
                <p class="intro">Reserve available units and create production tasks for the shortfall. Estimate raw materials and record progress as finished units come off the line.</p>
                <div class="example">
                    <p>Illustrative production calculation &middot; Wooden Chair</p>
                    <dl><div><dt>Demand</dt><dd>100 <small>units</small></dd></div><div><dt>Available</dt><dd>30 <small>units</small></dd></div><div><dt>To produce</dt><dd>70 <small>units</small></dd></div></dl>
                </div>
            </div>
        </section>
        <section class="beat" id="workflow">
            <div class="beat-copy">
                <p class="eyebrow"><i></i> Integrated workflow</p>
                <h2>One Workflow. <em>One Platform.</em></h2>
                <p class="intro">Take a customer order all the way to dispatch, issue an invoice, and see the sale in your reports.</p>
                <ol class="pipeline"><li>Inventory</li><li>Orders</li><li>Production</li><li>Dispatch</li><li>Billing</li><li>Analytics</li></ol>
                <a class="cta cta-primary" href="<?= url('login') ?>">Open OrderForge <span aria-hidden="true">&rarr;</span></a>
            </div>
        </section>
        </div>
    </div>
</main>
<footer class="site-footer">
    <div><a class="wordmark" href="/">OrderForge</a><p>Smart Inventory, Production, Order and Billing Management System Using Web Technologies</p></div>
    <div><strong>BMS Institute of Technology and Management</strong><p>Computer Science and Engineering &middot; Semester V<br>BCSL504 Web Technology Laboratory</p></div>
    <div><strong>Technology stack</strong><p>HTML5 &middot; CSS3 &middot; JavaScript &middot; PHP/PDO<br>MariaDB &middot; XML/CSS &middot; XAMPP</p></div>
</footer>
</body>
</html>
