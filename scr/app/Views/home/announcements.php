<?php

use App\Core\View; ?>
<main class="article-main" id="home" tabindex="-1">
  <header class="article-title-band">
    <div class="listing-container">
      <nav class="article-breadcrumb" aria-label="Đường dẫn">
        <ol>
          <li><a href="<?= e(BASE_URL . 'index.php') ?>">Trang chủ</a></li>
          <li><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
              <path d="m9 5 7 7-7 7" />
            </svg><span aria-current="page">Thông báo</span></li>
        </ol>
      </nav>
      <h1 class="article-title">Thông báo</h1><span class="article-accent" aria-hidden="true"></span>
    </div>
  </header>
  <section class="announcement-list-section" aria-label="Danh sách thông báo" id="announcement-list-results">
    <div class="listing-container">
      <?php if ($vm['unavailable']): ?>
        <div class="announcement-list-state" role="status">
          <h2>Chưa thể tải thông báo</h2>
          <p>Vui lòng thử lại sau.</p><a class="list-retry" href="<?= e(BASE_URL . 'thong_bao_cong_khai.php') ?>">Thử lại</a>
        </div>
      <?php else: ?>
        <div class="announcement-list-summary">Hiển thị <?= count($vm['announcements']) ?>/<?= (int)$vm['total'] ?> thông báo</div>
        <?php if (!$vm['announcements']): ?>
          <div class="announcement-list-state">
            <h2>Chưa có thông báo</h2>
            <p>Các thông báo công khai sẽ được hiển thị tại đây.</p>
          </div>
        <?php else: ?>
          <ol class="announcement-list">
            <?php foreach ($vm['announcements'] as $item): ?><li><?= View::render('partials/announcement-item', $item) ?></li><?php endforeach; ?>
          </ol>
          <?= View::render('partials/pagination', $vm['pagination']) ?>
      <?php endif;
      endif; ?>
    </div>
  </section>
</main>