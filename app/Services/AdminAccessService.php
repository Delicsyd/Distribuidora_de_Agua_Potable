<?php

namespace App\Services;

use App\Models\Administrador;

class AdminAccessService
{
    public function canAccess(mixed $user): bool
    {
        if (! $user instanceof Administrador || ! $this->isActive($user->estado)) {
            return false;
        }

        $role = $user->rol;

        return $role !== null
            && mb_strtolower(trim((string) $role->nombre)) === 'administrador'
            && $this->isActive($role->estado);
    }

    private function isActive(mixed $state): bool
    {
        return in_array(
            mb_strtolower(trim((string) $state)),
            ['1', 'activo', 'active', 'true'],
            true
        );
    }
}
