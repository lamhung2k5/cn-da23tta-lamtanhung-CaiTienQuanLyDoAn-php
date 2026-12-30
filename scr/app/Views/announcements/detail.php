<main class="article-main" id="home" tabindex="-1">
    <?php if ($vm['missing']): ?>
        <section class="article-error">
            <div class="reading-container">
                <p class="article-error-code" aria-hidden="true">404</p>
                <h1>Không tìm thấy thông báo</h1>
                <p>Thông báo này không tồn tại hoặc hiện không khả dụng.</p><a href="<?= e(BASE_URL) ?>index.php">Về trang chủ</a>
            </div>
        </section>
    <?php else: ?>
        <?php if ($vm['preview']): ?>
            <section class="article-preview-section">
                <div class="reading-container">
                    <div class="alert article-preview-alert" role="note" aria-label="Chế độ xem trước"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m12 3 10 18H2L12 3Z" />
                            <path d="M12 9v5m0 3v1" />
                        </svg>
                        <div><strong>Chế độ xem trước</strong>
                            <p><?= e($vm['previewMessage']) ?></p><a href="<?= e(BASE_URL) ?>lanh_dao/quan_ly_thong_bao.php">Quay lại quản lý</a>
                        </div>
                    </div>
                </div>
            </section>
        <?php endif; ?>
        <article class="editorial-article">
            <header class="article-title-band">
                <div class="reading-container">
                    <nav class="article-breadcrumb" aria-label="Đường dẫn">
                        <ol>
                            <li><a href="<?= e(BASE_URL) ?>index.php">Trang chủ</a></li>
                            <li><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m9 5 7 7-7 7" />
                                </svg><a href="<?= e(BASE_URL) ?>thong_bao_cong_khai.php">Thông báo</a></li>
                            <li><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m9 5 7 7-7 7" />
                                </svg><span aria-current="page">Chi tiết</span></li>
                        </ol>
                    </nav>
                    <h1 class="article-title"><?= e($vm['title']) ?></h1><span class="article-accent" aria-hidden="true"></span>
                    <p class="article-metadata"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="5" width="18" height="16" rx="2" />
                            <path d="M7 2v6m10-6v6M3 10h18" />
                        </svg><span>Ngày đăng: <time datetime="<?= e($vm['datetime']) ?>"><?= e($vm['date']) ?></time></span></p>
                </div>
            </header>
            <section class="article-reading-section" aria-label="Nội dung thông báo">
                <div class="reading-container">
                    <div class="reading-content"><?= e($vm['text']) ?></div>
                    <nav class="article-back-navigation" aria-label="Điều hướng cuối bài"><a class="article-back-link" href="<?= e($vm['backUrl']) ?>"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 12H5m7-7-7 7 7 7" />
                            </svg><span><?= e($vm['backLabel']) ?></span></a></nav>
                </div>
            </section>
        </article>
    <?php endif; ?>
</main>