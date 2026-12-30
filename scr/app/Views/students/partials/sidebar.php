<?php
echo \App\Core\View::render('partials/workspace-sidebar',array_replace($vm,['workspaceNavigation'=>\App\Services\WorkspaceNavigationService::current($vm)]));
