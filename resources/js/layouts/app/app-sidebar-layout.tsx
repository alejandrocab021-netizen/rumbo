import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

export default function AppSidebarLayout({
    children,
    breadcrumbs = [],
}: AppLayoutProps) {
    const { organization } = usePage().props;
    const color = organization?.primary_color;

    // El color principal del centro se usa en botones y elementos activos.
    useEffect(() => {
        if (!color) {
            return;
        }

        const root = document.documentElement;
        root.style.setProperty('--primary', color);
        root.style.setProperty('--sidebar-primary', color);
        root.style.setProperty('--ring', color);
    }, [color]);

    return (
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" className="min-w-0 overflow-x-clip">
                <AppSidebarHeader breadcrumbs={breadcrumbs} />
                {children}
            </AppContent>
        </AppShell>
    );
}
