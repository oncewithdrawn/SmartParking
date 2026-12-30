<?php $title = 'Home'; require __DIR__ . '/includes/header.php'; ?>
<section class="hero">
    <h1>Park without circling the block</h1>
    <p>Check free bays, reserve one for your vehicle and keep track of every booking.</p>
    <?php if (current_user()['driver']): ?><a class="btn btn-warning" href="<?= e(BASE_URL) ?>driver/search.php">Find parking</a><?php endif; ?>
    <?php if (current_user()['admin']): ?><a class="btn btn-outline-light" href="<?= e(BASE_URL) ?>dashboard.php">Open dashboard</a><?php endif; ?>
</section>
<h2 class="h5">Bays right now</h2>
<?php bays(); require __DIR__ . '/includes/footer.php'; ?>
