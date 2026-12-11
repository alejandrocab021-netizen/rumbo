import { Link, usePage } from '@inertiajs/react';
import {
    ClipboardList,
    FileText,
    HandCoins,
    LayoutGrid,
    Package,
    Pill,
    Stethoscope,
    Settings,
    ShieldCheck,
    UserCog,
    UserPlus,
    UserRound,
    UserRoundCheck,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { useCurrentUrl } from '@/hooks/use-current-url';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { toUrl } from '@/lib/utils';
import type { NavItem, Organization } from '@/types';

type ModuleNavItem = NavItem & {
    group: 'Operación' | 'Atención médica' | 'Administración';
    permission?: string;
    /** Solo para este rol (listas personales, p. ej. las del médico). */
    role?: string;
    module?: keyof Organization['modules'];
    hideWhenModule?: keyof Organization['modules'];
};

// Menú principal. Cada módulo se muestra solo si el centro lo tiene activo
// y el usuario tiene el permiso correspondiente.
const items: ModuleNavItem[] = [
    {
        title: 'Inicio',
        href: '/dashboard',
        icon: LayoutGrid,
        group: 'Operación',
    },
    {
        title: 'Nuevo ingreso',
        href: '/residentes/nuevo',
        icon: UserPlus,
        group: 'Operación',
        permission: 'admissions.create',
        role: 'recepcion',
        module: 'residencia',
    },
    {
        title: 'Residentes',
        href: '/residentes',
        icon: UserRound,
        group: 'Operación',
        permission: 'residents.view',
        module: 'residencia',
    },
    {
        title: 'Mis pacientes',
        href: '/medico/pacientes',
        icon: UserRoundCheck,
        group: 'Atención médica',
        permission: 'medical.write',
        role: 'medico',
        module: 'residencia',
    },
    {
        title: 'Registrar consulta',
        href: '/medico/consultas',
        icon: Stethoscope,
        group: 'Atención médica',
        permission: 'medical.write',
        role: 'medico',
        module: 'residencia',
    },
    {
        title: 'Por valorar',
        href: '/medico/pendientes',
        icon: ClipboardList,
        group: 'Atención médica',
        permission: 'medical.write',
        role: 'medico',
        module: 'residencia',
    },
    {
        title: 'Recetas vigentes',
        href: '/medico/recetas',
        icon: FileText,
        group: 'Atención médica',
        permission: 'medical.write',
        role: 'medico',
        module: 'residencia',
    },
    {
        title: 'Medicación del día',
        href: '/residentes/medicacion',
        icon: Pill,
        group: 'Atención médica',
        permission: 'medication.manage',
        module: 'residencia',
    },
    {
        title: 'Finanzas',
        href: '/finanzas',
        icon: HandCoins,
        group: 'Operación',
        permission: 'finance.view',
        module: 'finanzas',
    },
    {
        title: 'Inventario',
        href: '/inventario',
        icon: Package,
        group: 'Operación',
        permission: 'inventory.view',
        module: 'inventario',
    },
    {
        title: 'Personal y voluntarios',
        href: '/personal',
        icon: Users,
        group: 'Operación',
        permission: 'staff.view',
        module: 'personal',
    },
    {
        title: 'Privacidad y datos',
        href: '/privacidad',
        icon: ShieldCheck,
        group: 'Administración',
        permission: 'privacy.view',
    },
    {
        // Con el módulo Personal activo, las cuentas están en su pestaña.
        title: 'Cuentas de acceso',
        href: '/personal/cuentas',
        icon: UserCog,
        group: 'Administración',
        permission: 'users.manage',
        hideWhenModule: 'personal',
    },
    {
        title: 'Configuración',
        href: '/configuracion',
        icon: Settings,
        group: 'Administración',
        permission: 'settings.manage',
    },
];

export function AppSidebar() {
    const { auth, organization } = usePage().props;
    const { isCurrentOrParentUrl } = useCurrentUrl();

    const visible = items.filter(
        (item) =>
            (!item.permission || auth.permissions.includes(item.permission)) &&
            (!item.role || auth.role === item.role) &&
            (!item.module || organization?.modules[item.module] !== false) &&
            (!item.hideWhenModule ||
                organization?.modules[item.hideWhenModule] === false),
    );

    // Solo se resalta la opción más específica (p. ej. "Medicación del día" y no también "Residentes").
    const activeHref = visible
        .map((item) => toUrl(item.href))
        .filter((href) => isCurrentOrParentUrl(href))
        .sort((a, b) => b.length - a.length)[0];

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader className="h-16 justify-center">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                {(
                    ['Operación', 'Atención médica', 'Administración'] as const
                ).map((group) => {
                    const groupItems = visible.filter(
                        (item) => item.group === group,
                    );

                    return (
                        groupItems.length > 0 && (
                            <NavMain
                                key={group}
                                label={group}
                                items={groupItems}
                                activeHref={activeHref}
                            />
                        )
                    );
                })}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
