<?php

namespace App\Dashboard;

use App\Models\User;

/**
 * Sección del panel de inicio. Cada módulo agrega la suya en app/Dashboard/<Nombre>Section.php
 * (se descubren solas) y su componente en resources/js/components/dashboard/<key>.tsx.
 */
interface DashboardSection
{
    /** Debe coincidir con el nombre del archivo del componente React. */
    public function key(): string;

    /** Orden en el panel (menor primero). */
    public function order(): int;

    public function visibleTo(User $user): bool;

    /** @return array<string, mixed> */
    public function data(User $user): array;
}
