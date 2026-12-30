<?php $personal=!empty($vm['personal']); ?>
<article class="announcement-list-item<?= $personal?' personal-notice'.(!$vm['read']?' is-unread':''):'' ?>"<?= $personal?' data-notification-id="'.e($vm['id']).'"':'' ?>>
  <?php if($personal): ?><div class="pn-item-content"><?php else: ?><a href="<?= e($vm['href']) ?>"><?php endif; ?>
    <div class="announcement-list-copy">
      <h2><?php if($personal): ?><span class="pn-tone" data-tone="<?= e($vm['tone']) ?>" aria-label="<?= e(['info'=>'Thông tin','success'=>'Thành công','warning'=>'Cảnh báo','danger'=>'Lỗi'][$vm['tone']]) ?>"><?= \App\ViewModels\StudentPortalViewModel::icon(['info'=>'info','success'=>'filecheck','warning'=>'warning','danger'=>'danger'][$vm['tone']]) ?></span> <?php endif; ?><?= e($vm['title']) ?></h2>
      <p><?= e($vm['summary']) ?></p>
    </div>
    <time datetime="<?= e($vm['datetime']) ?>"><?= e($vm['date']) ?></time>
  <?php if($personal): ?></div><footer class="pn-item-actions"><span class="pn-status<?= !$vm['read']?' pn-unread':'' ?>"><?= !$vm['read']?'Chưa đọc':'Đã đọc' ?></span><?php if(!$vm['read']||$vm['hasDestination']): ?><form method="post" action="<?= e($vm['action']) ?>"><?= csrf_field() ?><input type="hidden" name="action" value="mark_read"><input type="hidden" name="id" value="<?= e($vm['id']) ?>"><input type="hidden" name="filter" value="<?= e($vm['filters']['filter']) ?>"><input type="hidden" name="page" value="<?= e($vm['filters']['page']) ?>"><button class="topic-link" type="submit"><?= $vm['hasDestination']?'Xem chi tiết':'Đánh dấu đã đọc' ?> <?= \App\ViewModels\StudentPortalViewModel::icon('chevron') ?></button></form><?php endif; ?></footer><?php else: ?></a><?php endif; ?>
</article>
