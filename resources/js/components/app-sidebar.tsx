import { Link, usePage } from '@inertiajs/react';
import {
    HandCoins,
    LayoutGrid,
    Pill,
    Settings,
    ShieldCheck,
    UserCog,
    UserRound,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem, Organization } from '@/types';

type ModuleNavItem = NavItem & {
    group: 'Operación' | 'Administración';
    permission?: string;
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
        title: 'Residentes',
        href: '/residentes',
        icon: UserRound,
        group: 'Operación',
        permission: 'residents.view',
        module: 'residencia',
    },
    {
        title: 'Medicación del día',
        href: '/residentes/medicacion',
        icon: Pill,
        group: 'Operación',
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

    const visible = items.filter(
        (item) =>
            (!item.permission || auth.permissions.includes(item.permission)) &&
            (!item.module || organization?.modules[item.module] !== false) &&
            (!item.hideWhenModule ||
                organization?.modules[item.hideWhenModule] === false),
    );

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
                {(['Operación', 'Administración'] as const).map((group) => {
                    const groupItems = visible.filter(
                        (item) => item.group === group,
                    );

                    return (
                        groupItems.length > 0 && (
                            <NavMain
                                key={group}
                                label={group}
                                items={groupItems}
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
