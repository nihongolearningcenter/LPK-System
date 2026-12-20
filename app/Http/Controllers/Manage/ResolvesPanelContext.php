<?php

namespace App\Http\Controllers\Manage;

trait ResolvesPanelContext
{
    /**
     * Resolve the active route prefix and layout component for Admin vs Instructor.
     *
     * @return array{routePrefix: string, layoutComponent: string, isAdmin: bool}
     */
    protected function panelContext(): array
    {
        $isAdmin = request()->routeIs('admin.*');

        return [
            'isAdmin'         => $isAdmin,
            'routePrefix'     => $isAdmin ? 'admin' : 'instructor',
            'layoutComponent' => $isAdmin ? 'layouts.admin' : 'layouts.instructor',
        ];
    }
}
