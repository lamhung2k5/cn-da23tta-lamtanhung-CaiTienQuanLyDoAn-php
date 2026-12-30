<?php if ($vm['pages'] > 1): ?>
  <nav class="institutional-pagination" aria-label="<?= e($vm['label']??'Phân trang thông báo') ?>">
    <?php if ($vm['previous']): ?>
      <a class="page-step" href="<?= e($vm['previous']) ?>" aria-label="Trang trước" rel="prev">←</a>
    <?php else: ?><span class="page-step" aria-disabled="true" aria-label="Trang trước">←</span><?php endif; ?>
    <ol>
      <?php foreach ($vm['items'] as $item): ?>
        <?php if ($item['gap']): ?><li><span class="page-gap" aria-hidden="true">…</span></li>
        <?php else: ?>
          <li<?= $item['neighbor'] ? ' class="page-neighbor"' : '' ?>>
            <?php if ($item['current']): ?><span class="page-number" aria-current="page" aria-label="Trang <?= (int)$item['number'] ?>"><?= (int)$item['number'] ?></span>
            <?php else: ?><a class="page-number" href="<?= e($item['href']) ?>" aria-label="Trang <?= (int)$item['number'] ?>"><?= (int)$item['number'] ?></a><?php endif; ?>
            </li>
        <?php endif;
      endforeach; ?>
    </ol>
    <?php if ($vm['next']): ?>
      <a class="page-step" href="<?= e($vm['next']) ?>" aria-label="Trang sau" rel="next">→</a>
    <?php else: ?><span class="page-step" aria-disabled="true" aria-label="Trang sau">→</span><?php endif; ?>
  </nav>
<?php endif; ?>