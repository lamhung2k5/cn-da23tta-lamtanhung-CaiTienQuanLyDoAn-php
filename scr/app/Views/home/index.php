<?php
use App\Core\View; 
?>
<main class="wrap layout portal-main" id="home" tabindex="-1">
    <h1 class="sr-only">Cổng thông tin quản lý đề tài — Khoa Công nghệ thông tin</h1>
    <?php if ($vm['unavailable']): ?><p class="content-container" role="status">Thông tin hiện chưa thể tải. Vui lòng thử lại sau.</p><?php endif; ?>
    <?= View::render('home/sections/top', $vm) ?>
    <?= View::render('home/sections/quick-services', $vm) ?>
    <?= View::render('home/sections/information', $vm) ?>
</main>