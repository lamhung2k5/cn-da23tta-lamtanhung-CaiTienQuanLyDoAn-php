<?php
// Student area flag: workspace.php adds the Student-only stylesheets.
echo \App\Core\View::render('layouts/workspace',array_replace($vm,['studentArea'=>true]));
