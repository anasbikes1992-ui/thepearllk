<?php

namespace App\Models;

class Setting extends AdminSettings
{
    // Backward-compatibility alias for controllers/tests using App\\Models\\Setting.
    protected $table = 'admin_settings';
}
