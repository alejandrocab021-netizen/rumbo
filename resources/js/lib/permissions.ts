import { usePage } from '@inertiajs/react';

/** true si el usuario tiene el permiso en el centro activo. */
export function useCan(permission: string): boolean {
    const { auth } = usePage().props;

    return auth.permissions.includes(permission);
}

/** Función para revisar varios permisos en un mismo componente. */
export function usePermissions(): (permission: string) => boolean {
    const { auth } = usePage().props;

    return (permission: string) => auth.permissions.includes(permission);
}
