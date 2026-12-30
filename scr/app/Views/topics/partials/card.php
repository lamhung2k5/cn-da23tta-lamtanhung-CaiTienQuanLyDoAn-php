<?php $t = $vm['topic']; $profileContext=($t['context'] ?? '')==='lecturer'; $heading=$profileContext?'h3':'h2'; use App\Core\View; ?>
<article class="topic-card topic-ribbon-card topic-academic" data-topic-card="<?= e($t['id']) ?>" data-category="<?= e($t['category']) ?>" data-variant="balanced">
    <div class="topic-academic-ribbon"><span class="topic-ribbon-category"><?= e($t['categoryLabel']) ?></span><?= View::render('topics/partials/capacity',$vm) ?></div>
    <div class="topic-academic-body"><div class="topic-academic-identity"><<?= $heading ?> class="topic-card-title"><?= e($t['title']) ?></<?= $heading ?>><?php if ($profileContext && $t['dateLabel']!==''): ?><div class="topic-context-date"><svg class="topic-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/></svg><time datetime="<?= e($t['createdAt']) ?>"><?= e($t['dateLabel']) ?></time></div><?php endif; ?><?php if (!$profileContext && $t['lecturer'] !== '') echo View::render('topics/partials/lecturer',$vm); ?></div>
        <?php if (trim($t['description']) !== ''): ?><div class="topic-inset-divider" aria-hidden="true"></div><p class="topic-description"><?= e($t['preview']) ?></p><?php endif; ?>
    </div>
    <div class="topic-technology-band">
        <?php if (trim($t['technology']) !== ''): ?><div class="topic-technology-label">Công nghệ sử dụng</div><?php endif; ?>
        <div class="topic-technology-row"><?php if (trim($t['technology']) !== ''): ?><div class="topic-tags topic-soft-tags"><?php foreach(array_slice($t['technologies'],0,3) as $tech): ?><span class="topic-tag"><?= e($tech) ?></span><?php endforeach; ?><?php if(count($t['technologies'])>3): ?><span class="topic-tag" aria-label="<?= e('Còn '.(count($t['technologies'])-3).' công nghệ') ?>">+<?= count($t['technologies'])-3 ?></span><?php endif; ?></div><?php endif; ?>
            <button class="topic-link" type="button" data-topic-open="<?= e($t['id']) ?>" aria-haspopup="dialog">Xem chi tiết <svg class="topic-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
        </div>
    </div>
</article>
<template id="topic-document-<?= e($t['id']) ?>"><?= View::render('topics/partials/document',$vm) ?></template>
