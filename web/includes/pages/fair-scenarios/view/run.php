<?php /*
   fair-scenarios.php: One run on its own page: several scenarios together, a net run, or one that is still being worked out.
*/ ?>
                <div class="fd-head"><div><h1 class="page-title"><?php echo $T('run_n', (int)$run['id']); ?></h1>
                    <p class="fd-sub"><?php $fsNames = array_map(fn($id) => $runs->scenario((int)$id), $run['snapshot']['scenarios']);
                    foreach (array_filter($fsNames) as $i => $s) echo ($i ? ', ' : '') . '<a href="?id=' . (int)$s['id'] . '">' . e($s['vendor_name'] . ': ' . $s['name']) . '</a>'; ?></p></div>
                    <div class="btn-row"><a class="btn btn-secondary" href="fair-scenarios.php"><?php echo $T('back'); ?></a></div></div>
<?php require __DIR__ . '/result.php'; ?>
