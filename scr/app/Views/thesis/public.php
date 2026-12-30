<?php

use App\Core\View;

$heading = $vm['available'] ? (string)$vm['pageContent']['page_title'] : 'Thông báo đồ án'; ?>
<main class="article-main" id="home" tabindex="-1">
  <header class="article-title-band">
    <div class="listing-container">
      <nav class="article-breadcrumb" aria-label="Đường dẫn">
        <ol>
          <li><a href="<?= e(BASE_URL . 'index.php') ?>">Trang chủ</a></li>
          <li><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
              <path d="m9 5 7 7-7 7" />
            </svg><span aria-current="page">Thông báo đồ án</span></li>
        </ol>
      </nav>
      <h1 class="article-title"><?= e($heading) ?></h1><span class="article-accent" aria-hidden="true"></span>
    </div>
  </header>
  <section class="announcement-list-section" aria-label="Kế hoạch đồ án">
    <div class="listing-container">
      <?= View::render('partials/thesis-content', array_replace($vm, ['banded' => true])) ?>
    </div>
  </section>
</main>
