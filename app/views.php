<?php
require_once __DIR__.'/presentation.php';

function posted_action(string $action): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && ($_POST['action'] ?? '') === $action;
}

function posted_value(string $key, mixed $fallback = ''): string
{
    return is_string($_POST[$key] ?? null) ? $_POST[$key] : (string) $fallback;
}

function page_title(string $title, string $summary, array $links = []): void
{
    ?><header class="page-heading"><div><h1><?= e($title) ?></h1><p><?= e($summary) ?></p></div>
    <div class="actions"><?php foreach ($links as [$href,$label]): ?><a class="button" href="<?= e($href) ?>"><?= $label === 'New order' ? ui_icon('plus') : '' ?><?= e($label) ?></a><?php endforeach ?></div></header><?php
}

function badge(string $status): string
{
    return '<span class="badge '.e($status).'">'.e(ucwords(str_replace(['_','-'],' ',$status))).'</span>';
}

function display_inr(int $cents, bool $fixed = false): string
{
    [$rupees,$fraction] = explode('.',decimal($cents));
    $grouped = preg_replace('/\B(?=(?:\d{2})*\d{3}$)/',',',$rupees);
    return "\u{20B9}".$grouped.(!$fixed && $fraction === '00' ? '' : '.'.$fraction);
}

function stock_indicator(array $product): string
{
    $available = $product['physical'] - $product['reserved'];
    $status = $available === 0 ? 'out-of-stock' : ($available <= $product['reorder_level'] ? 'low-stock' : 'in-stock');
    return '<span class="stock-value">'.e($available.' '.$product['stock_unit']).'</span> '.badge($status);
}

function options(array $rows, string $name = 'name', mixed $selected = null): void
{
    ?><option value="">Select...</option><?php
    foreach ($rows as $row): ?>
        <option value="<?= e($row['id']) ?>" <?= (string) $row['id'] === (string) $selected ? 'selected' : '' ?>><?= e($row[$name]) ?></option>
    <?php endforeach;
}

function table(array $headers, array $rows): void
{
    $numeric = array_map(fn ($header)=>in_array($header,[
        'Available','Reorder level','INR','Price','Invoices','Amount','Amount per unit','Physical','Reserved','Ordered',
        'Required','Remaining','Quantity','Physical change','Reserved change',
    ],true) || str_ends_with($header,'(INR)'),$headers);
    $classes = array_map(fn ($header,$isNumeric)=>$isNumeric ? 'numeric' : ($header === 'SKU' ? 'code-cell' : ''),$headers,$numeric);
    ?><div class="table-wrap"><table><thead><tr><?php foreach ($headers as $column=>$head): ?><th scope="col" class="<?= e($classes[$column]) ?>"><?= e($head) ?></th><?php endforeach ?></tr></thead><tbody>
    <?php foreach ($rows as $row): ?><tr><?php foreach ($row as $column=>$cell): ?><td class="<?= e($classes[$column] ?? '') ?>"><?= $cell ?></td><?php endforeach ?></tr><?php endforeach ?>
    </tbody></table><p class="empty" <?= $rows ? 'hidden' : '' ?>>No matching records.</p></div><?php
}

$isAdmin = $user && $user['role'] === 'admin';
if ($page === 'login'): ?>
<section class="login-shell">
<div class="login-intro"><img class="brand-icon" src="/assets/orderforge.svg" width="32" height="32" alt="OrderForge">
<div><h2>From Order to Production.</h2><p>Manage stock, manufacturing, dispatch, and billing in one workspace.</p></div></div>
<form method="post" class="login-form" action="<?= url('login') ?>">
<div><h1>Sign in</h1><p>Enter your OrderForge workspace credentials.</p></div><?= csrf() ?>
<label>Username<input name="username" value="<?= e(posted_action('login') ? posted_value('username') : '') ?>" autocomplete="username" required maxlength="60" autofocus></label>
<div><label for="login-password">Password</label><div class="password-field">
<input id="login-password" type="password" name="password" autocomplete="current-password" required maxlength="72">
<button type="button" class="secondary password-toggle" data-password-toggle aria-controls="login-password" aria-label="Show password" hidden>Show</button></div></div>
<button name="action" value="login">Sign in</button></form>
</section>
<?php elseif ($page === 'dashboard' || $page === 'reports'):
    $sales = $reports->sales();
    ['step' => $axisStep, 'max' => $chartMax] = Reports::scale($sales['revenue']);
    if ($page === 'dashboard'):
        page_title('Operations overview','Track stock, production, and sales from one workspace.',[[url('new-order'),'New order']]);
        $overview = $reports->overview();
        $stats = $overview['totals'];
        $metrics = [
            'Invoiced sales' => [$stats['sales'],'Issued invoices','reports','reports'],
            'Pending orders' => [$stats['pending'],'Production or ready','orders','orders'],
            'Required production' => [$stats['production'],'Units to make','production','production'],
            'Ready for dispatch' => [$stats['ready'],'Fully reserved','orders','ready'],
            'Active products' => [$stats['products'],'Catalogue items','products','products'],
            'Total customers' => [$stats['customers'],'Customer accounts','customers','customers'],
        ];
        ?><div class="metrics"><?php foreach ($metrics as $label=>[$value,$detail,$destination,$icon]):
            $money = $icon === 'reports';
            $formatted = $money ? display_inr((int) $value) : (string) $value;
            ?>
        <article class="panel metric"><div class="metric-title"><?= ui_icon($icon) ?><span><?= e($label) ?></span></div>
        <strong><span class="sr-only"><?= e($formatted) ?></span><span aria-hidden="true" data-count="<?= e($value) ?>" data-format="<?= $money ? 'money' : 'integer' ?>"><?= e($formatted) ?></span></strong>
        <a href="<?= url($destination) ?>"><?= e($detail) ?> <span aria-hidden="true">&rarr;</span></a></article>
        <?php endforeach ?></div><div class="overview-grid overview-insights"><?php
    else:
        page_title('Sales reports','Review dispatched invoices and monthly revenue.',[[url('sales-xml'),'Sales XML'],[url('catalogue-xml'),'Catalogue XML']]);
    endif; ?>
    <section class="panel sales-panel" data-sales-chart data-max="<?= e($chartMax) ?>">
    <div class="panel-heading"><div><h2>Monthly sales</h2><p class="muted">Last six months, based on issued invoices.</p></div>
    <label class="chart-mode" hidden>Chart type <select data-chart-mode>
        <option value="bar">Bar</option><option value="line">Line</option><option value="area">Area</option><option value="donut">Donut</option>
    </select></label></div>
    <?php if (!array_sum($sales['count'])): ?><p class="muted">Sales appear here after the first dispatch.</p><?php endif ?>
    <div class="chart-wrapper" tabindex="0" role="region" aria-label="Revenue in Indian rupees by month">
        <div class="sales-plot">
            <div class="chart-axis" aria-hidden="true"><?php for ($tick=4;$tick>=0;$tick--): ?><span><?= e(display_inr($tick*$axisStep)) ?></span><?php endfor ?></div>
            <div class="chart"><?php foreach ($sales['month'] as $index=>$month):
                $revenue=$sales['revenue'][$index];
                $period=(new DateTimeImmutable($month.'-01'))->format('M y');
                $description=$period.', '.display_inr($revenue).', '.$sales['count'][$index].' invoices';
                ?>
                <div class="bar-column" data-revenue="<?= e($revenue) ?>" data-period="<?= e($period) ?>" data-amount="<?= e(display_inr($revenue)) ?>" tabindex="0" role="img" aria-label="<?= e($description) ?>">
                    <div class="bar-track"><div class="bar" style="--height:<?= e((string) round($revenue/$chartMax*100,2)) ?>%"></div></div>
                    <strong><?= e($period) ?></strong><span class="chart-tooltip" aria-hidden="true"><?= e(display_inr($revenue)) ?> · <?= e($sales['count'][$index]) ?> inv.</span>
                </div>
            <?php endforeach ?></div>
        </div>
    </div>
    <div class="sales-donut" hidden></div>
    <?php if ($page === 'reports'): table(['Month','Invoices','Revenue (INR)'],array_map(fn ($month,$count,$revenue)=>[e($month),e($count),e(decimal($revenue))],$sales['month'],$sales['count'],$sales['revenue'])); endif ?>
    </section>
    <?php if ($page === 'dashboard'): ?>
    <section class="panel"><div class="panel-heading"><h2>Order status distribution</h2><a href="<?= url('orders') ?>">All orders</a></div>
    <?php $totalOrders = array_sum($overview['statuses']); ?>
    <p class="muted"><?= e($totalOrders) ?> orders across all statuses</p>
    <div class="status-track" aria-hidden="true"><?php foreach (['production','ready','dispatched','cancelled'] as $status):
        $count=(int) ($overview['statuses'][$status] ?? 0); if ($count): ?>
        <span class="<?= e($status) ?>" style="--portion:<?= e($count) ?>"></span>
    <?php endif; endforeach ?></div><ul class="distribution">
    <?php $totalOrders = array_sum($overview['statuses']); foreach (['production','ready','dispatched','cancelled'] as $status):
        $count = (int) ($overview['statuses'][$status] ?? 0); ?>
            <li><?= badge($status) ?><span class="numeric"><?= e($count) ?></span></li>
    <?php endforeach ?></ul></section></div>
    <div class="overview-grid">
        <section class="panel"><div class="panel-heading"><h2>Low-stock alerts</h2><a href="<?= url('inventory') ?>">Inventory</a></div>
        <p class="muted">Products at or below their reorder level.</p>
        <?php table(['SKU','Product','Available','Reorder level'],array_map(fn ($row)=>[
            e($row['sku']),e($row['name']),e($row['available'].' '.$row['stock_unit']),e($row['reorder_level'])
        ],$overview['stock'])); ?></section>
        <section class="panel"><div class="panel-heading"><h2>Delivery deadlines</h2><a href="<?= url('orders') ?>">Orders</a></div>
        <?php table(['Order','Customer','Due'],array_map(fn ($row)=>[
            '<a href="'.url('order',['id'=>$row['id']]).'">#'.e($row['id']).'</a>',e($row['name']),
            e($row['delivery_date']).($row['overdue'] ? ' '.badge('overdue') : '')
        ],$overview['deadlines'])); ?></section>
        <section class="panel"><div class="panel-heading"><h2>Recent transactions</h2><a href="<?= url('reports') ?>">Sales reports</a></div>
        <?php table(['Invoice','Customer','INR'],array_map(fn ($row)=>[
            '<a href="'.url('invoice',['id'=>$row['id']]).'">OF-'.e($row['id']).'</a>',e($row['customer_name']),e(decimal((int) $row['total_cents']))
        ],$overview['recent'])); ?></section>
        <section class="panel"><div class="panel-heading"><h2>Production summary</h2><a href="<?= url('production') ?>">View production</a></div>
        <dl class="production-summary"><div><dt>Units remaining</dt><dd><?= e($stats['production']) ?></dd></div><div><dt>Orders ready for dispatch</dt><dd><?= e($stats['ready']) ?></dd></div></dl></section>
    </div><p class="muted">Overview visits <strong><?= e($stats['visits']) ?></strong></p>
    <?php else:
        $invoices = $db->rows('SELECT id,customer_name,total_cents,issued_at FROM invoices ORDER BY id DESC');
        ?><section class="panel" data-filter><h2>Issued invoices</h2><label class="search">Search invoices<input type="search" data-search></label>
        <?php table(['Invoice','Customer','Issued','Total (INR)'],array_map(fn ($row)=>[
            '<a href="'.url('invoice',['id'=>$row['id']]).'">OF-'.e($row['id']).'</a>',e($row['customer_name']),e($row['issued_at']),e(decimal((int) $row['total_cents']))
        ],$invoices)); ?></section>
    <?php endif ?>
<?php elseif (isset(Catalogue::TABLES[$page])):
    $fields = Catalogue::TABLES[$page];
    $canEdit = $isAdmin || $page === 'customers';
    $savingThis = $canEdit && posted_action('save') && posted_value('table') === $page;
    $id = $savingThis
        ? whole($_POST['id'] ?? 0, 0)
        : (isset($_GET['edit']) && $canEdit ? whole($_GET['edit']) : 0);
    $record = $id ? $db->one("SELECT * FROM $page WHERE id=?",[$id]) : [];
    $query = is_string($_GET['q'] ?? null) ? mb_substr(trim($_GET['q']),0,100) : '';
    $rows = $catalogue->search($page,$query);
    page_title(ucfirst($page),match ($page) {
        'products'=>'Maintain the catalogue and selling prices.',
        'materials'=>'Manage raw materials and product recipes.',
        'categories'=>'Group products for catalogue management.',
        default=>'Maintain the customer address book.'
    },$page === 'products' ? [[url('catalogue-xml'),'Catalogue XML']] : []);
    if ($canEdit): ?>
    <section class="panel entry-panel"><h2><?= $page === 'products' ? ($id ? 'Edit product' : 'Add product') : ($id ? 'Edit record' : 'Add record') ?></h2>
    <form method="post" class="form-grid entry-grid" action="<?= url($page) ?>"><?= csrf() ?><input type="hidden" name="table" value="<?= e($page) ?>"><input type="hidden" name="id" value="<?= e($id) ?>">
    <?php foreach ($fields as $key=>$label): $value = $savingThis ? posted_value($key) : ($record[$key] ?? ''); ?>
    <label <?= $key === 'description' ? 'class="description-field"' : '' ?>><?= e($label) ?>
        <?php if ($key === 'category_id'): ?><select name="<?= e($key) ?>" required><?php options($db->rows('SELECT * FROM categories ORDER BY name'),'name',$value); ?></select>
        <?php elseif ($key === 'reorder_level'): ?><input required name="reorder_level" type="number" min="0" max="1000000" value="<?= e($savingThis ? posted_value('reorder_level', 5) : ($record[$key] ?? 5)) ?>">
        <?php else:
            $inputValue = match (true) {
                $savingThis => $value,
                $key === 'price_cents' && $id > 0 => decimal((int) $value),
                $key === 'stock_unit' && !$id => 'piece',
                default => $value,
            };
        ?><input <?= $key === 'description' ? '' : 'required' ?> name="<?= e($key) ?>" value="<?= e($inputValue) ?>"
            type="<?= $key === 'email' ? 'email' : ($key === 'phone' ? 'tel' : 'text') ?>"
            <?= $key === 'price_cents' ? 'inputmode="decimal" pattern="[0-9]{1,6}([.][0-9]{1,2})?"' : '' ?>
            <?= $key === 'sku' ? 'data-sku maxlength="40"' : '' ?> <?= $key === 'phone' ? 'data-phone' : '' ?>
            maxlength="<?= match($key){'sku'=>40,'phone'=>30,'email'=>254,'address','description'=>255,'unit','stock_unit'=>24,'price_cents'=>9,default=>$page==='categories'?100:140} ?>">
        <?php endif ?>
    </label>
    <?php endforeach ?><div class="form-actions"><button name="action" value="save">Save record</button><?php if ($id): ?><a class="button secondary" href="<?= url($page) ?>">Cancel edit</a><?php endif ?></div>
    </form></section>
    <?php endif ?>
    <section class="panel listing-panel" data-filter><div class="panel-heading"><h2><?= e(ucfirst($page)) ?> list</h2>
    <form class="inline-form" method="get" action="/"><input type="hidden" name="page" value="<?= e($page) ?>">
    <label class="search">Search<input type="search" name="q" value="<?= e($query) ?>" maxlength="100" data-search></label>
    <button class="secondary">Search</button><?php if ($query !== ''): ?><a href="<?= url($page) ?>">Clear</a><?php endif ?></form></div>
    <?php table([...array_values($fields),...($page === 'products' ? ['Availability'] : []),...($canEdit ? ['Actions'] : [])],array_map(function ($row) use ($fields,$canEdit,$page,$isAdmin) {
        $cells = [];
        foreach ($fields as $key=>$label) {
            $cells[] = e(match ($key) {'category_id'=>$row['category_name'],'price_cents'=>decimal((int) $row[$key]),default=>$row[$key]});
        }
        if ($page === 'products') {
            $cells[] = stock_indicator($row);
        }
        if ($canEdit) {
            $cells[] = '<div class="row-actions"><a href="'.url($page,['edit'=>$row['id']]).'">Edit</a>'.
                ($isAdmin ? '<form method="post" data-confirm="Delete this record?">'.csrf().
                '<input type="hidden" name="table" value="'.e($page).'"><input type="hidden" name="id" value="'.e($row['id']).'"><button class="link danger" name="action" value="delete">Delete</button></form>' : '').'</div>';
        }
        return $cells;
    },$rows)); ?></section>
    <?php if ($page === 'materials'): ?>
    <section class="panel" id="recipes"><h2>Product recipes</h2>
    <?php
        $recipeRows = $db->rows('SELECT r.product_id,r.material_id,p.name AS product,m.name AS material,m.unit,r.milli_per_unit FROM product_materials r JOIN products p ON p.id=r.product_id JOIN materials m ON m.id=r.material_id ORDER BY p.name,m.name');
        if ($isAdmin):
            $recipeFailed = posted_action('recipe');
            $editRecipeProduct = !$recipeFailed && isset($_GET['recipe_product']) ? whole($_GET['recipe_product']) : 0;
            $editRecipeMaterial = !$recipeFailed && isset($_GET['recipe_material']) ? whole($_GET['recipe_material']) : 0;
            $editingRecipe = $editRecipeProduct && $editRecipeMaterial
                ? $db->one('SELECT product_id,material_id,milli_per_unit FROM product_materials WHERE product_id=? AND material_id=?',[$editRecipeProduct,$editRecipeMaterial])
                : null;
            $recipeProductValue = $recipeFailed ? posted_value('product') : ($editingRecipe['product_id'] ?? null);
            $recipeMaterialValue = $recipeFailed ? posted_value('material') : ($editingRecipe['material_id'] ?? null);
            $recipeAmountValue = $recipeFailed ? posted_value('amount') : ($editingRecipe ? decimal((int) $editingRecipe['milli_per_unit'],3) : '');
    ?><p class="muted">Set material consumption per product unit. Enter zero or remove a line to delete it.</p>
    <form method="post" action="<?= url('materials') ?>" class="form-grid"><?= csrf() ?>
    <label>Product<select name="product" required><?php options($db->rows('SELECT id,name FROM products ORDER BY name'),'name',$recipeProductValue); ?></select></label>
    <label>Raw material<select name="material" required><?php options($catalogue->search('materials',''),'name',$recipeMaterialValue); ?></select></label>
    <label>Amount per unit<input name="amount" value="<?= e($recipeAmountValue) ?>" required inputmode="decimal" pattern="[0-9]{1,6}([.][0-9]{1,3})?"></label>
    <div class="form-actions"><button name="action" value="recipe">Save recipe</button><?php if ($editingRecipe): ?><a class="button secondary" href="<?= url('materials') ?>#recipes">Cancel edit</a><?php endif ?></div></form><?php endif ?>
    <?php table([...['Product','Material','Amount per unit'],...($isAdmin ? ['Actions'] : [])],array_map(function ($row) use ($isAdmin) {
        $cells = [e($row['product']),e($row['material']),e(decimal((int) $row['milli_per_unit'],3).' '.$row['unit'])];
        if ($isAdmin) {
            $cells[] = '<div class="row-actions"><a href="'.url('materials',['recipe_product'=>$row['product_id'],'recipe_material'=>$row['material_id']]).'#recipes">Edit</a>'.
                '<form method="post" action="'.url('materials').'" data-confirm="Remove this recipe line?">'.csrf().
                '<input type="hidden" name="product" value="'.e($row['product_id']).'"><input type="hidden" name="material" value="'.e($row['material_id']).'"><input type="hidden" name="amount" value="0">'.
                '<button class="link danger" name="action" value="recipe">Remove</button></form></div>';
        }
        return $cells;
    },$recipeRows)); ?>
    </section><?php endif ?>
<?php elseif ($page === 'inventory'):
    page_title('Inventory','Review physical stock, reservations, and available quantities.');
    $products = $db->rows('SELECT * FROM products ORDER BY name'); ?>
    <?php if ($isAdmin): $stockFailed = posted_action('stock'); ?><section class="panel"><h2>Stock adjustment</h2><p class="muted">Use a negative quantity to remove available units.</p>
    <form method="post" class="form-grid"><?= csrf() ?><label>Product<select name="product" required><?php options($products,'name',$stockFailed ? posted_value('product') : null); ?></select></label>
    <label>Quantity change<input name="delta" type="number" value="<?= e($stockFailed ? posted_value('delta') : '') ?>" required min="-1000000" max="1000000"></label>
    <div class="form-actions"><button name="action" value="stock">Apply adjustment</button></div></form></section><?php endif ?>
    <section class="panel" data-filter><div class="panel-heading"><h2>Stock levels</h2><label class="search">Search products<input type="search" data-search></label></div>
    <p class="muted">Available stock is physical stock minus existing reservations.</p>
    <ul class="stock-legend" aria-label="Stock mix legend"><li>Available</li><li>Reserved</li></ul>
    <?php table(['SKU','Product','Physical','Reserved','Available','Stock mix','Reorder level'],array_map(fn ($row)=>[
        e($row['sku']),e($row['name']),e($row['physical']),e($row['reserved']),stock_indicator($row),stock_mix($row),e($row['reorder_level'])
    ],$products)); ?></section>
    <section class="panel"><h2>Recent stock movements</h2>
    <?php table(['When','Product','Reason','Physical change','Reserved change'],array_map(fn ($row)=>[e($row['created_at']),e($row['name']),e($row['reason']),e($row['physical_delta']),e($row['reserved_delta'])],
        $db->rows('SELECT s.*,p.name FROM stock_movements s JOIN products p ON p.id=s.product_id ORDER BY s.id DESC LIMIT 50'))); ?></section>
<?php elseif ($page === 'orders' || $page === 'production'):
    $production = $page === 'production';
    page_title($production ? 'Production' : 'Orders',$production ? 'Track manufactured units against open requirements.' : 'Review orders from stock reservation through dispatch.', $production ? [] : [[url('new-order'),'New order']]);
    ?><section class="panel" data-filter><div class="panel-heading"><h2><?= $production ? 'Production tasks' : 'Customer orders' ?></h2>
    <div class="actions"><label class="search">Search<input type="search" data-search></label><label>Status<select data-status><option value="">All statuses</option>
    <?php foreach ($production ? ['Pending','In progress','Completed','Cancelled'] : ['Production','Ready','Dispatched','Cancelled'] as $status): ?><option><?= e($status) ?></option><?php endforeach ?></select></label></div></div>
    <?php if ($production):
        table(['Order','Product','Required','Completed','Remaining','Status'],array_map(fn ($row)=>[
            '<a href="'.url('order',['id'=>$row['order_id']]).'">#'.e($row['order_id']).'</a>',e($row['product_name']),e($row['required_qty']),
            progress_markup($row),e($row['required_qty']-$row['completed_qty']),badge($row['status'])
        ],$db->rows('SELECT t.*,i.order_id,i.product_name FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id ORDER BY t.id DESC')));
    else:
        table(['Order','Customer','Created','Delivery date','Status'],array_map(fn ($row)=>[
            '<a href="'.url('order',['id'=>$row['id']]).'">#'.e($row['id']).'</a>',e($row['name']),e($row['created_at']),e($row['delivery_date'] ?? 'Unscheduled'),badge($row['status'])
        ],$db->rows('SELECT o.*,c.name FROM orders o JOIN customers c ON c.id=o.customer_id ORDER BY o.id DESC')));
    endif; ?></section>
<?php elseif ($page === 'new-order'):
    page_title('New order','Reserve available stock and plan production for shortages.');
    $products = $db->rows('SELECT * FROM products ORDER BY name');
    $customers = $db->rows('SELECT id,name FROM customers ORDER BY name');
    if (!$products || !$customers): ?><section class="panel"><h2>Order setup required</h2><p>Add a customer and at least one product before creating an order.</p>
    <div class="actions"><a href="<?= url('customers') ?>">Customers</a><a href="<?= url('products') ?>">Products</a></div></section>
    <?php else:
        $orderFailed = posted_action('order');
        $postedCustomer = $orderFailed ? posted_value('customer') : null;
        $postedDelivery = $orderFailed ? posted_value('delivery_date') : '';
        $postedLines = [];
        if ($orderFailed && is_array($_POST['products'] ?? null) && is_array($_POST['quantities'] ?? null)) {
            foreach (array_slice($_POST['products'],0,50,true) as $index => $productId) {
                $postedLines[] = [
                    is_string($productId) ? $productId : '',
                    is_string($_POST['quantities'][$index] ?? null) ? $_POST['quantities'][$index] : '1',
                ];
            }
        }
    ?>
    <form method="post" id="order-form" class="order-composer"><?= csrf() ?>
    <input type="hidden" name="request_token" value="<?= e(bin2hex(random_bytes(16))) ?>">
    <section class="panel order-fields"><h2>Customer and delivery</h2>
    <div class="form-grid"><label>Customer (required)<select name="customer" required><?php options($customers,'name',$postedCustomer); ?></select></label>
    <label>Delivery date (optional)<input name="delivery_date" type="date" min="1000-01-01" max="9999-12-31" value="<?= e($postedDelivery) ?>"></label></div>
    <div class="panel-heading"><h2>Order lines</h2><button type="button" class="secondary" id="add-line"><?= ui_icon('plus') ?> Add product</button></div>
    <div id="order-lines"><?php
        if ($postedLines) {
            foreach ($postedLines as [$selectedProduct, $enteredQty]) {
                order_line($products, $selectedProduct, $enteredQty);
            }
        } else {
            order_line($products);
        }
    ?></div>
    <template id="order-line"><?php order_line($products); ?></template>
    </section>
    <aside class="panel order-totals"><h2>Order summary</h2>
    <dl><div><dt>Units entered</dt><dd id="order-units">0</dd></div>
    <div><dt>To reserve</dt><dd id="order-reserved">0</dd></div>
    <div><dt>To manufacture</dt><dd id="order-production">0</dd></div></dl>
    <div class="allocation-track" id="order-allocation" aria-hidden="true"><span></span></div>
    <div class="order-summary"><label for="order-total">Estimated total</label><output id="order-total"><?= e(display_inr(0,true)) ?></output></div>
    <p class="muted">Stock and prices are confirmed when you create the order.</p>
    <button name="action" value="order">Create order</button></aside></form>
    <?php endif ?>
<?php elseif ($page === 'order'):
    $id = whole($_GET['id'] ?? (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? ($_POST['order'] ?? null) : null));
    $order = $db->one('SELECT o.*,c.name FROM orders o JOIN customers c ON c.id=o.customer_id WHERE o.id=?',[$id]);
    $items=$db->rows('SELECT * FROM order_items WHERE order_id=? ORDER BY id',[$id]);
    $tasks=$db->rows('SELECT t.*,i.product_name FROM production_tasks t JOIN order_items i ON i.id=t.order_item_id WHERE i.order_id=? ORDER BY t.id',[$id]);
    $invoice = $order['status'] === 'dispatched' ? $db->one('SELECT id FROM invoices WHERE order_id=?',[$id]) : null;
    page_title('Order #'.$id,$order['name'].' - '.$order['created_at'].($order['delivery_date'] ? ' | Due '.$order['delivery_date'] : ''),$invoice ? [[url('invoice',['id'=>$invoice['id']]),'View invoice']] : []);
    if ($order['status'] !== 'cancelled'):
        $stages=['production'=>'Production','ready'=>'Ready for dispatch','dispatched'=>'Invoice issued'];
        $current=array_search($order['status'],array_keys($stages),true);
        ?><section class="panel workflow-panel" aria-label="Order workflow"><ol class="workflow-steps">
        <li class="done">Order confirmed</li><li class="<?= $current > 0 ? 'done' : 'started' ?>">Stock reservation</li>
        <?php foreach (array_keys($stages) as $step=>$status): if ($status === 'production' && !$tasks) { continue; } ?>
            <li class="<?= $step < $current ? 'done' : ($step === $current ? 'current' : '') ?>" <?= $step === $current ? 'aria-current="step"' : '' ?>><?= e($stages[$status]) ?></li>
        <?php endforeach ?></ol></section><?php
    endif;
    ?><section class="panel"><div class="panel-heading"><h2>Order items</h2><?= badge($order['status']) ?></div>
    <?php table(['Product','Ordered','Reserved','Unit price (INR)','Line total (INR)'],array_map(fn ($row)=>[e($row['product_name']),e($row['quantity']),e($row['reserved']),e(decimal((int) $row['price_cents'])),e(decimal($row['price_cents']*$row['quantity']))],$items)); ?>
    <?php if (in_array($order['status'],['ready','production'],true)): ?><div class="actions padded">
    <?php if ($order['status']==='ready'): ?><form method="post" data-confirm="Dispatch this order and issue its invoice?"><?= csrf() ?><input type="hidden" name="order" value="<?= e($id) ?>"><button name="action" value="dispatch">Dispatch and issue invoice</button></form><?php endif ?>
    <form method="post" data-confirm="Cancel this order and release its reservations?"><?= csrf() ?><input type="hidden" name="order" value="<?= e($id) ?>"><button class="secondary danger" name="action" value="cancel">Cancel order</button></form></div><?php endif ?></section>
    <section class="panel"><h2>Production and materials</h2>
    <?php if (!$tasks): ?><p class="muted">No production tasks for this order.</p><?php endif ?>
    <?php foreach ($tasks as $task): ?><article class="task"><div><h3><?= e($task['product_name']) ?></h3><?= badge($task['status']) ?> <?= progress_markup($task) ?></div>
        <?php if (in_array($task['status'],['pending','in_progress'],true)):
            $postedUnits = posted_action('produce') && posted_value('task') === (string) $task['id'] ? posted_value('units') : '';
        ?>
        <form method="post" class="inline-form"><?= csrf() ?><input type="hidden" name="order" value="<?= e($id) ?>"><input type="hidden" name="task" value="<?= e($task['id']) ?>">
        <label>Units completed<input name="units" type="number" value="<?= e($postedUnits) ?>" min="1" max="<?= e($task['required_qty']-$task['completed_qty']) ?>" required></label>
        <button name="action" value="produce">Record output</button></form><?php endif ?>
    </article><?php endforeach ?>
    <h3>Estimated materials for remaining production</h3>
    <?php table(['Material','Amount','Unit'],array_map(fn ($row)=>[e($row['name']),e($row['amount']),e($row['unit'])],$orders->materials($id))); ?></section>
<?php elseif ($page === 'invoice'):
    $id=whole($_GET['id'] ?? null);
    $invoice=$db->one('SELECT * FROM invoices WHERE id=?',[$id]);
    $items=$db->rows('SELECT * FROM invoice_items WHERE invoice_id=? ORDER BY id',[$id]);
    ?><div class="no-print actions padded"><a href="<?= url('order',['id'=>$invoice['order_id']]) ?>">Back to order</a><button type="button" data-print>Print invoice</button></div>
    <article class="panel invoice"><div class="panel-heading invoice-heading"><div><h1>Invoice OF-<?= e($id) ?></h1><p class="muted">Issued <?= e($invoice['issued_at']) ?></p></div><a class="invoice-reference" href="<?= url('order',['id'=>$invoice['order_id']]) ?>">Order #<?= e($invoice['order_id']) ?></a></div>
    <div class="invoice-address"><section><h2>From</h2><p><?= e($invoice['business_name']) ?><br><?= e($invoice['business_address']) ?></p></section>
    <section><h2>Bill to</h2><p><?= e($invoice['customer_name']) ?><br><?= e($invoice['customer_address']) ?></p></section></div>
    <?php table(['Product','Quantity','Unit price (INR)','Total (INR)'],array_map(fn ($row)=>[e($row['product_name']),e($row['quantity']),e(display_inr((int) $row['price_cents'],true)),e(display_inr($row['quantity']*$row['price_cents'],true))],$items)); ?>
    <p class="invoice-total"><strong>Total <?= e(display_inr((int) $invoice['total_cents'],true)) ?></strong></p>
    <p>Academic demonstration document only. This is not a GST-compliant invoice.</p></article>
<?php elseif ($page === 'settings'):
    page_title('Settings','Update the business details used on future invoices.');
    $settings=$db->one('SELECT * FROM settings WHERE id=1');
    $settingsFailed = posted_action('settings'); ?>
    <section class="panel"><form method="post" class="form-grid"><?= csrf() ?>
    <label>Business name<input name="business_name" value="<?= e($settingsFailed ? posted_value('business_name') : $settings['business_name']) ?>" required maxlength="140"></label>
    <label>Business address<input name="business_address" value="<?= e($settingsFailed ? posted_value('business_address') : $settings['business_address']) ?>" required maxlength="255"></label>
    <div class="form-actions"><button name="action" value="settings">Save settings</button></div></form></section>
<?php elseif ($page === 'audit'):
    page_title('Audit log','Review recent activity by user and action.'); ?>
    <section class="panel" data-filter><label class="search">Search activity<input type="search" data-search></label>
    <?php table(['When','User','Action','Detail'],array_map(fn ($row)=>[e($row['created_at']),e($row['username']),e($row['action']),e($row['detail'])],
        $db->rows('SELECT a.*,u.username FROM audit_logs a JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 200'))); ?></section>
<?php endif;

function progress_markup(array $row): string
{
    return '<span class="progress-label">'.e($row['completed_qty']).' / '.e($row['required_qty']).
        '</span> <progress value="'.e($row['completed_qty']).'" max="'.e($row['required_qty']).'" aria-label="Production progress"></progress>';
}

function stock_mix(array $product): string
{
    $physical = (int) $product['physical'];
    if ($physical === 0) {
        return '<span class="muted">No stock</span>';
    }
    $reserved = (int) $product['reserved'];
    $available = $physical-$reserved;
    return '<span class="stock-mix" role="img" aria-label="'.e("$available available, $reserved reserved of $physical physical").
        '" style="--allocation:'.e((string) round(100*$available/$physical,2)).'%"><span></span></span>';
}

function order_line(array $products, string $selectedProduct = '', string $quantity = '1'): void
{
    ?><div class="order-line"><label>Product<select name="products[]" required><option value="">Select...</option>
    <?php foreach ($products as $product): ?><option value="<?= e($product['id']) ?>" data-price="<?= e($product['price_cents']) ?>" data-stock="<?= e($product['physical']-$product['reserved']) ?>" data-physical="<?= e($product['physical']) ?>" data-reserved="<?= e($product['reserved']) ?>" <?= (string) $product['id'] === $selectedProduct ? 'selected' : '' ?>><?= e($product['name'].' ('.$product['sku'].')') ?></option><?php endforeach ?>
    </select></label><label>Quantity<input name="quantities[]" type="number" value="<?= e($quantity) ?>" min="1" max="1000000" required></label>
    <output class="line-preview" aria-live="polite"><span class="line-feedback"></span><span hidden class="line-breakdown">
        <span><strong data-preview="price"></strong> per unit</span>
        <span>Requested <strong data-preview="requested"></strong></span>
        <span>Physical <strong data-preview="physical"></strong></span>
        <span>Already reserved <strong data-preview="reserved"></strong></span>
        <span>Available <strong data-preview="available"></strong></span>
        <span>To reserve <strong data-preview="allocate"></strong></span>
        <span class="production-value">To produce <strong data-preview="produce"></strong></span>
    </span></output><button type="button" class="secondary remove-line">Remove</button></div><?php
}
