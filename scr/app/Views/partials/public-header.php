<?php $account=\App\ViewModels\SessionNavigationViewModel::current();$workspace=!empty($vm['workspace']);$sidebar=$workspace||!empty($vm['hasWorkspaceSidebar']);$navigation=\App\ViewModels\SessionNavigationViewModel::site($vm);$landingHref=$navigation['landingHref'];if($account&&$account['role']===ROLE_LANH_DAO&&!empty($vm['lecturerWorkspace'])){$account['profileHref']=BASE_URL.'profile.php?mode=giang_vien';$account['passwordHref']=BASE_URL.'change_password.php?mode=giang_vien';} ?>
      <div class="top" id="ias-topbar">
        <div class="wrap">
          <strong>TRƯỜNG KỸ THUẬT VÀ CÔNG NGHỆ</strong><span>+84 2943 855 246 (ext: 135, 203)   |   ktcn@tvu.edu.vn</span>
        </div>
      </div>
      <header class="navsurface<?= $account?' ias-header':'' ?>" <?= $account?'id="ias-header"':'' ?>>
        <div class="wrap nav"><?php if($sidebar): ?><button type="button" class="ias-icon ias-menu-toggle" id="ias-menu" aria-label="Mở menu khu vực làm việc" aria-controls="portal-sidebar" aria-expanded="false"><?= \App\ViewModels\StudentPortalViewModel::icon('menu') ?></button><?php endif; ?>
          <a class="brand" href="<?= e($landingHref) ?>"><img alt="Logo TVU" src="<?= e(\App\Core\Asset::url('logo.png')) ?>" />
            <div>
              <small>KHOA CÔNG NGHỆ THÔNG TIN</small><strong>HỆ THỐNG QUẢN LÝ ĐỀ TÀI</strong>
            </div>
          </a>
          <nav id="nav" data-navigation-context="<?= $navigation['student']?'student':'public' ?>">
            <a data-navigation-home class="<?= $navigation['homeCurrent']?'active':'' ?>" <?= $navigation['homeCurrent']?'aria-current="page"':'' ?> href="<?= e($landingHref) ?>">Trang chủ</a><a class="<?= $vm['listing']?'active':'' ?>" <?= $vm['listing']?'aria-current="page"':'' ?> href="<?= e($navigation['announcementsHref']) ?>">Thông báo</a><a data-navigation-calendar <?= !$navigation['student']&&$navigation['planCurrent']?'class="active" aria-current="page"':'' ?> href="<?= e($navigation['calendarHref']) ?>"><?= e($navigation['calendarLabel']) ?></a><?php if($navigation['student']): ?><a <?= $navigation['planCurrent']?'class="active" aria-current="page"':'' ?> href="<?= e($navigation['planHref']) ?>">Kế hoạch</a><?php endif; ?>
            <?= \App\Core\View::render('partials/navigation-dropdown',['label'=>'Tra cứu','items'=>$navigation['lookup']]) ?>
            <?php if($navigation['forms']): if($navigation['student']): $formLink=$navigation['forms'][0]; ?>
            <a href="<?= e($formLink['href']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($formLink['label']) ?>">Biểu mẫu</a>
            <?php else: echo \App\Core\View::render('partials/navigation-dropdown',['label'=>'Biểu mẫu','items'=>$navigation['forms']]); endif;endif; ?>
          </nav>
          <div class="actions<?= $account?' ias-utilities':'' ?>">
            <button aria-label="Đổi giao diện" class="icon" id="theme"></button><?php if($account): ?><a class="ias-icon ias-notification-trigger" href="<?= e(BASE_URL.'thong_bao.php'.($account&&$account['role']===ROLE_LANH_DAO&&!empty($vm['lecturerWorkspace'])?'?mode=giang_vien':'')) ?>" aria-label="<?= e('Thông báo, '.($vm['notificationCount']??0).' chưa đọc') ?>"><?= \App\ViewModels\StudentPortalViewModel::icon('bell') ?><?php if(!empty($vm['notificationCount'])): ?><span class="ias-notification-badge"><?= e($vm['notificationCount']>99?'99+':$vm['notificationCount']) ?></span><?php endif; ?></a><?php endif; ?><?php if($account): echo \App\Core\View::render('partials/account-menu',['account'=>$account]);else: ?><a class="login" href="<?= e(BASE_URL . 'auth/login.php') ?>">Đăng nhập</a><?php endif; ?><button
              aria-expanded="false"
              aria-label="Mở menu điều hướng" aria-controls="nav"
              class="icon"
              id="menu">
              <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 6h16M4 12h16M4 18h16" />
              </svg>
            </button>
          </div>
        </div>
      </header>