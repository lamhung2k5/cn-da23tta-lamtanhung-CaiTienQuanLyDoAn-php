<?php use App\ViewModels\LeaderSettingsViewModel as UI;use App\Core\View;$tab=$vm['tab'];$old=$vm['old'];$settings=$vm['settings'];$oldOp=is_string($old['op']??null)?$old['op']:'';
$value=static function($op,$field,$default='')use($old,$oldOp){return $oldOp===$op&&is_scalar($old[$field]??null)?(string)$old[$field]:(string)$default;};
$version=static fn($op)=>$oldOp===$op&&is_string($old['version']??null)?$old['version']:$vm['versions'][$op];
$attrs=static fn($field)=>isset($vm['fields'][$field])?'aria-invalid="true" aria-describedby="error-'.e($field).'"':'';
$fieldError=static function($field)use($vm){if(isset($vm['fields'][$field]))echo '<p class="settings-field-error" id="error-'.e($field).'">'.e($vm['fields'][$field]).'</p>';}; ?>
<div id="leader-settings" class="topic-system admin-list" data-tab="<?= e($tab) ?>" data-base="<?= e(UI::url()) ?>">
<header class="tm-title-band admin-title"><div class="tm-title-row admin-title-stack"><div><h1 class="article-title">Thiết lập đợt đồ án</h1><span class="article-accent" aria-hidden="true"></span></div><?php if($tab==='dot-do-an') echo View::render('leaders/settings/pause',['paused'=>$value('pause','cho_phep_dang_ky',$vm['window']['cho_phep_dang_ky'])==='0','version'=>$version('pause')]); ?></div></header>
<div class="admin-content"><div class="settings-tabsbar"><nav class="settings-tabs" aria-label="Nhóm cài đặt"><?php foreach(UI::TABS as $key=>$label): ?><a href="<?= e(UI::url($key)) ?>" data-settings-tab="<?= e($key) ?>" <?= $key===$tab?'aria-current="page"':'' ?>><?= e($label) ?></a><?php endforeach; ?></nav></div>
<section class="settings-content" aria-label="<?= e(UI::TABS[$tab]) ?>">
<?php if($vm['formError']): ?><p class="settings-error" role="alert"><?= e($vm['formError']) ?></p><?php endif; ?>
<?php if($tab==='dot-do-an'): echo View::render('leaders/settings/round',$vm);
elseif($tab==='quy-tac'): echo View::render('leaders/settings/rules',$vm);
elseif($tab==='han-muc'): echo View::render('leaders/settings/limits',$vm); ?>
<?php else: echo View::render('leaders/settings/support',$vm);
endif; ?>
</section></div></div>
