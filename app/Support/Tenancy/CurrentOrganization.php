<?php

namespace App\Support\Tenancy;

use App\Models\Organization;

/**
 * Guarda el centro (organización) activo durante la petición.
 * Se registra como singleton; úsalo con el helper current_organization().
 */
class CurrentOrganization
{
    private ?Organization $organization = null;

    public function set(?Organization $organization): void
    {
        $this->organization = $organization;
    }

    public function get(): ?Organization
    {
        return $this->organization;
    }

    public function id(): ?int
    {
        return $this->organization?->id;
    }

    public function check(): bool
    {
        return $this->organization !== null;
    }

    /**
     * Ejecuta un callback como si el centro dado fuera el activo
     * (útil en seeders, comandos y trabajos en cola).
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public function runAs(Organization $organization, callable $callback): mixed
    {
        $previous = $this->organization;
        $this->organization = $organization;

        try {
            return $callback();
        } finally {
            $this->organization = $previous;
        }
    }
}
