<?php
// Presentation-only SVG primitives, matching the approved outline icon source.
$paths = [
    'user'=>'<circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/>',
    'degree'=>'<path d="m2 8 10-5 10 5-10 5Z"/><path d="M6 10v6c4 3 8 3 12 0v-6M22 8v7"/>',
    'role'=>'<rect x="3" y="7" width="18" height="14" rx="2"/><path d="M8 7V4h8v3M3 12c6 4 12 4 18 0M10 14h4"/>',
    'mail'=>'<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 6 9 7 9-7"/>',
    'phone'=>'<path d="M22 16.9v3a2 2 0 0 1-2.2 2A18 18 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7l.7 3.1a2 2 0 0 1-.5 2.1L7 10a15 15 0 0 0 7 7l1.1-2.3a2 2 0 0 1 2.1-.5l3.1.7a2 2 0 0 1 1.7 2Z"/>',
    'extension'=>'<path d="M4 4h4l2 5-3 2a15 15 0 0 0 6 6l2-3 5 2v4c-9 2-18-7-16-16ZM14 3a7 7 0 0 1 7 7M14 7a3 3 0 0 1 3 3"/>',
    'chevron'=>'<path d="m9 5 7 7-7 7"/>',
];
$size = in_array($vm['size'] ?? 16,[16,20,24,28],true) ? ($vm['size'] ?? 16) : 16;
?>
<svg class="lecturer-icon" width="<?= $size ?>" height="<?= $size ?>" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><?= $paths[$vm['icon'] ?? ''] ?? '' ?></svg>
