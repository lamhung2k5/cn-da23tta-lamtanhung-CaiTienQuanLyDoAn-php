<?php
use App\Core\View;
use App\Services\Milestones;

$item = Milestones::ITEMS[$vm['item']];
$key = static fn ($field) => Milestones::key($vm['group'], $vm['item'], $field);
$saved = $vm['saved'];
$value = $vm['value'];
$inputType = $item['type'] === 'date' ? 'date' : 'datetime-local';
// datetime-local takes "Y-m-dTH:i"; stored values are "Y-m-d H:i:s" (or a bare date saved earlier).
$shown = static function ($stored, $time) use ($inputType) {
    if ($inputType === 'date' || $stored === '') {
        return $stored;
    }
    return strlen($stored) === 10 ? $stored . 'T' . $time : str_replace(' ', 'T', substr($stored, 0, 16));
};
?>
<tr>
    <th scope="row"><?= e($item['label']) ?></th>
    <?php foreach (['bat_dau' => ['Bắt đầu', '00:00'], 'ket_thuc' => ['Kết thúc', '23:59']] as $field => [$label, $time]): ?>
        <td data-label="<?= e($label) ?>"><?= View::render('leaders/settings/field', array_replace($vm, ['name' => $key($field), 'label' => $item['label'] . ': ' . $label, 'hideLabel' => true, 'inputType' => $inputType, 'inputValue' => $value($vm['op'], $key($field), $shown($saved($key($field)), $time))])) ?></td>
    <?php endforeach; ?>
    <?php if ($item['room']): ?>
        <td data-label="Phòng"><?= View::render('leaders/settings/field', array_replace($vm, ['name' => $key('phong'), 'label' => $item['label'] . ': Phòng', 'hideLabel' => true, 'inputType' => 'text', 'inputValue' => $value($vm['op'], $key('phong'), $saved($key('phong')))])) ?></td>
    <?php else: ?>
        <td data-label="Phòng" class="round-none">—</td>
    <?php endif; ?>
</tr>
