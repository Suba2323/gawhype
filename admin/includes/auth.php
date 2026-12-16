<?php

require_once __DIR__ . '/bootstrap.php';

requireAdminAuth(!($backgroundDirectoryRefresh ?? false));

require_once __DIR__ . '/../../config/site_settings.php';
