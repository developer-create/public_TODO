<?php

namespace App\Http\Controllers\Concerns;

trait FormulationAccess
{
    protected function authorizeFormulationAccess(): void
    {
        $business_id = request()->session()->get('user.business_id');
        $is_admin = $this->moduleUtil->is_admin(auth()->user(), $business_id);
        if (! $is_admin && ! auth()->user()->can('formulation.access')) {
            abort(403, 'Unauthorized action.');
        }
    }

    protected function businessId(): int
    {
        return (int) request()->session()->get('user.business_id');
    }
}
