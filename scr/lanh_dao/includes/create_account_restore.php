<?php
if (!defined('ROOT_PATH')) { http_response_code(404); exit; }
$createAccountDraft = $_SESSION['create_account_draft'] ?? null;
unset($_SESSION['create_account_draft']);
?>
<?php if ($error && $createAccountDraft): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('formTaoNguoiDung');
    if (!form) return;
    const draft = <?= js($createAccountDraft) ?>;
    for (const [name, value] of Object.entries(draft)) {
        const field = form.elements.namedItem(name);
        if (field && field.type !== 'password') field.value = value;
    }
    form.querySelector('[name=vai_tro]')?.dispatchEvent(new Event('change'));
    const tab = document.querySelector('[data-bs-target="#content-tao-moi"]');
    if (tab && window.bootstrap) bootstrap.Tab.getOrCreateInstance(tab).show();
});
</script>
<?php endif; ?>
