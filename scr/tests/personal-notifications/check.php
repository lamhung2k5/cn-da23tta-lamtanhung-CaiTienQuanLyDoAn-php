<?php
// The original student command now uses the shared three-role suite. Historical manifests remain unchanged.
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../staff-notifications/check.php';
