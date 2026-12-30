<details class="nav-dropdown" name="public-navigation">
  <summary<?= array_filter($vm['items'],static fn($item)=>!empty($item['current']))?' class="active"':'' ?>><?= e($vm['label']) ?> <svg aria-hidden="true" class="nav-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg></summary>
  <div class="dropdown">
    <?php foreach ($vm['items'] as $item): ?>
    <a href="<?= e($item['href']) ?>"<?= !empty($item['current'])?' aria-current="page"':'' ?><?= !empty($item['newTab'])?' target="_blank" rel="noopener noreferrer"':'' ?>><?= e($item['label']) ?></a>
    <?php endforeach; ?>
  </div>
</details>
