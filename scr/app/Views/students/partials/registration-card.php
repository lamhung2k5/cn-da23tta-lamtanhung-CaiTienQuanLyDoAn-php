<?php
use App\ViewModels\StudentPortalViewModel as UI;
$t=$vm['topic'];$full=!empty($vm['registrationDetail']);$heading=$full?'h2':'h3';
[$label,$tone]=['cho_duyet'=>['Chờ duyệt','warning'],'da_duyet'=>['Đã duyệt','success'],'tu_choi'=>['Từ chối','danger']][$t['status']]??['Chưa xác định','neutral'];
?>
<article class="topic-card topic-ribbon-card topic-academic sd-registration" data-category="<?= e($t['category']) ?>" data-topic-card="<?= e($t['id']) ?>" data-registration-id="<?= e($t['registrationId']) ?>">
    <div class="topic-academic-ribbon"><span class="topic-ribbon-category"><?= e($t['categoryLabel']) ?></span><?php if(!$full): ?><span class="sd-status" data-status="<?= e($tone) ?>"><?= e($label) ?></span><?php endif; ?></div>
    <div class="sd-registration-body">
        <<?= $heading ?> class="topic-card-title"><?= e($t['title']) ?></<?= $heading ?>>
        <div class="sd-registration-meta">
            <span><?= UI::icon('user') ?><span>Giảng viên hướng dẫn: <strong><?= e($t['lecturer']) ?></strong></span></span>
            <span><?= UI::icon('calendar') ?><span>Ngày đăng ký: <time datetime="<?= e($t['registeredAt']) ?>"><?= e($t['date']) ?></time></span></span>
        </div>
        <?php if($full): ?>
            <?php if($t['status']===STATUS_CHO_DUYET): ?><p class="student-registration-note">Yêu cầu đang chờ giảng viên duyệt và chưa giữ chỗ đề tài.</p>
            <?php elseif($t['status']===STATUS_DA_DUYET): ?><p class="student-registration-note">Đề tài đã được xác nhận cho bạn.</p>
            <?php elseif($t['status']===STATUS_TU_CHOI&&trim($t['reason']??'')!==''): ?><div class="student-registration-reason"><strong>Lý do từ chối</strong><p><?= e($t['reason']) ?></p></div><?php endif; ?>
        <?php endif; ?>
        <div class="topic-inset-divider" aria-hidden="true"></div>
        <div class="sd-action-row"><?php if($full): ?><span class="sd-status" data-status="<?= e($tone) ?>"><?= e($label) ?></span><?php endif; ?><div class="sd-actions">
            <a class="topic-link sd-link" href="<?= e(BASE_URL.'sinh_vien/chi_tiet_de_tai.php?id='.$t['id']) ?>" data-student-detail="<?= e($t['id']) ?>" aria-haspopup="dialog">Xem chi tiết <?= UI::icon('chevron') ?></a>
            <?php if($full&&!empty($t['canBrowseAlternatives'])): ?><a class="topic-link sd-link" href="<?= e(UI::url(['loai'=>$t['category']])) ?>">Xem đề tài cùng hệ</a><?php endif; ?>
            <?php if($full&&!empty($t['canWithdraw'])): ?>
                <form method="post" action="<?= e(BASE_URL.'sinh_vien/rut_yeu_cau.php') ?>" data-student-withdraw data-confirm-category="<?= e($t['category']) ?>" data-confirm-title="Rút yêu cầu đăng ký" data-confirm-message="Bạn muốn rút yêu cầu đăng ký đề tài này?" data-confirm-item="<?= e($t['title']) ?>">
                    <?= csrf_field() ?><input type="hidden" name="dang_ky_id" value="<?= e($t['registrationId']) ?>"><button type="submit" class="topic-link sd-link sd-danger">Rút yêu cầu</button>
                </form>
            <?php endif; ?>
            <?php if($t['canDelete']): ?>
                <form method="post" action="<?= e(BASE_URL.'sinh_vien/xoa_dang_ky.php') ?>" data-student-delete data-confirm-category="<?= e($t['category']) ?>" data-confirm-title="Xóa đăng ký bị từ chối" data-confirm-message="Bạn muốn xóa đăng ký đề tài này?" data-confirm-item="<?= e($t['title']) ?>">
                    <?= csrf_field() ?><input type="hidden" name="dang_ky_id" value="<?= e($t['registrationId']) ?>"><button type="submit" class="topic-link sd-link sd-danger">Xóa đăng ký</button>
                </form>
            <?php endif; ?>
        </div></div>
    </div>
</article>
