<?php
/** Public announcement compatibility entry point. */
require_once __DIR__ . '/bootstrap.php';
(new \App\Controllers\AnnouncementController())->show();
