<?php
use App\Core\View;
$navigation=\App\ViewModels\SessionNavigationViewModel::site($vm); 
?>
<section class="quick-services" aria-labelledby="quick-title">
    <div class="content-container">
        <h2 class="section-heading" id="quick-title">Tra cứu nhanh</h2>
        <div class="service-grid">
            <?php foreach ([['faculty', 'Khoa Công nghệ thông tin', BASE_URL . 'khoa_cntt.php'], ['topics', $navigation['topicServiceLabel'], $navigation['topicHref']], ['results', 'Kết quả thi', $vm['links']['ket_qua_thi'] ?? '']] as [$icon, $label, $href]): ?>
                <?= View::render('partials/service-card', ['icon' => $icon, 'label' => $label, 'href' => safeHref($href), 'newTab'=>$navigation['student']&&$icon==='results']) ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>