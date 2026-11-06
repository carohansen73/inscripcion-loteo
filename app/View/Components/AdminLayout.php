<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * Marco del panel de administración (<x-admin-layout titulo="...">). Ver resources/views/layouts/admin.blade.php.
 */
class AdminLayout extends Component
{
    public function render(): View
    {
        return view('layouts.admin');
    }
}
