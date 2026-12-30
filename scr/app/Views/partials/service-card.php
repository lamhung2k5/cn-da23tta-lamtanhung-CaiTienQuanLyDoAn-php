<?php
$paths = [
    'faculty' => '<rect x="4" y="3" width="16" height="18" rx="2"/><circle cx="12" cy="9" r="2"/><path d="M8 17a4 4 0 0 1 8 0M2 7h4M2 12h4M2 17h4"/>',
    'topics' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 3h6v4H9zM9 12h6M9 16h6"/>',
    'results' => '<path d="M14 2H5v20h14V7ZM14 2v6h5M8 15l3 3 5-6"/>',
];
$available = $vm['href'] !== '#';
?>
<?php if ($available): ?><a class="service-card" href="<?= e($vm['href']) ?>"<?= !empty($vm['newTab'])?' target="_blank" rel="noopener noreferrer"':'' ?>><?php else: ?><div class="service-card" aria-disabled="true" title="Chưa có liên kết"><?php endif; ?>
        <span class="service-icon"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $paths[$vm['icon']] ?></svg></span>
        <span class="service-title"><?= e($vm['label']) ?></span>
        <?php if ($available): ?></a><?php else: ?></div><?php endif; ?>