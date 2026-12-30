<?php $t=$vm['topic']; $full=($t['context'] ?? '')==='lecturer' && $t['remaining']<=0; ?>
<span class="topic-capacity<?= $full?' is-full':'' ?>"<?= ($t['context'] ?? '')==='lecturer'?' data-capacity-state="'.($full?'full':'available').'"':'' ?>><?= $full?'Hết chỗ (0/'.e($t['capacity']).')':'Còn '.e($t['remaining']).'/'.e($t['capacity']).' chỗ' ?></span>
