<?php use App\Core\View; ?>
<main id="home" class="article-main" tabindex="-1"><article class="editorial-article">
<header class="article-title-band"><div class="reading-container"><nav class="article-breadcrumb" aria-label="Đường dẫn"><ol><li><a href="<?= e(BASE_URL.'index.php') ?>">Trang chủ</a></li><li><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"><path d="m9 5 7 7-7 7"/></svg><span aria-current="page"><?= e($vm['heading']) ?></span></li></ol></nav><h1 class="article-title"><?= e($vm['heading']) ?></h1><span class="article-accent" aria-hidden="true"></span></div></header>
<section class="article-reading-section"><div class="reading-container"><div class="support-reading">
<?php if (isset($vm['steps'])): ?>
<section class="support-steps"><ol><?php foreach ($vm['steps'] as [$name, $text]): ?><li><strong><?= e($name) ?>.</strong> <?= e($text) ?></li><?php endforeach; ?></ol></section>
<?php else: ?>
<section class="support-steps" aria-labelledby="info-guides"><h2 id="info-guides">Hướng dẫn theo vai trò</h2><ul><?php foreach ($vm['guides'] as [$label, $href]): ?><li><a href="<?= e($href) ?>"><?= e($label) ?></a></li><?php endforeach; ?></ul></section>
<section class="support-steps info-faq" aria-labelledby="info-questions"><h2 id="info-questions">Câu hỏi thường gặp</h2><?php foreach ($vm['questions'] as [$question, $answer]): ?><details><summary><?= e($question) ?></summary><p><?= e($answer) ?></p></details><?php endforeach; ?></section>
<?php if ($vm['contacts']) echo View::render('auth/partials/support-contact', $vm); ?>
<?php endif; ?>
</div></div></section></article></main>
