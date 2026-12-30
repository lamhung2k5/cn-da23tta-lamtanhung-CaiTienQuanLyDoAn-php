<?php if(PHP_SAPI!=='cli'){http_response_code(404);exit;} use App\ViewModels\StudentProfileViewModel as Profile; ?>
<div class="sp-field-grid">
<?php foreach(['ho_ten','email','ma_sinh_vien','lop','khoa_hoc','chuyen_nganh','so_dien_thoai'] as $key):
if(!in_array($key,['ho_ten','email'],true)&&!$vm['person']['hasProfile'])continue;
$readonly=in_array($key,['email','ma_sinh_vien'],true);$label=$key==='email'?'Email':($key==='ma_sinh_vien'?'Mã sinh viên':Profile::FIELDS[$key][0]);$error=$vm['errors'][$key]??null;$value=$key==='email'?$vm['person']['email']:($key==='ma_sinh_vien'?$vm['person']['code']:$vm['values'][$key]); ?>
<div class="auth-field"><label for="profile-<?= e($key) ?>"><?= e($label) ?><?= $key==='ho_ten'?' <span aria-hidden="true">*</span>':'' ?></label><input id="profile-<?= e($key) ?>" <?= $readonly?'readonly':'name="'.e($key).'" maxlength="'.e(Profile::FIELDS[$key][1]).'"' ?> type="<?= $key==='email'?'email':($key==='so_dien_thoai'?'tel':'text') ?>" value="<?= e($value) ?>" <?= $key==='ho_ten'?'required autocomplete="name"':($key==='so_dien_thoai'?'autocomplete="tel"':'') ?> <?= $error?'aria-invalid="true" aria-describedby="profile-error-'.e($key).'"':'' ?> <?= $error&&array_key_first($vm['errors'])===$key?'autofocus':'' ?>><p class="auth-validation" id="profile-error-<?= e($key) ?>" <?= $error?'':'hidden' ?>><?= e($error??'') ?></p></div>
<?php endforeach; ?>
</div>
