import { usePage } from '@inertiajs/react';
import { useEffect } from 'react';
import { AppContent } from '@/components/app-content';
import { AppShell } from '@/components/app-shell';
import { AppSidebar } from '@/components/app-sidebar';
import { AppSidebarHeader } from '@/components/app-sidebar-header';
import type { AppLayoutProps } from '@/types';

/** Contraste WCAG de un color #rrggbb contra blanco. */
function contrastWithWhite(hex: string): number {
    const [r, g, b] = [1, 3, 5].map((i) => {
        const channel = parseInt(hex.slice(i, i + 2), 16) / 255;

        return channel <= 0.03928
            ? channel / 12.92
            : ((channel + 0.055) / 1.055) ** 2.4;
    });

    return 1.05 / (0.2126 * r + 0.7152 * g + 0.0722 * b + 0.05);
}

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

        // Con un color claro, el texto blanco no se lee: se usa tinta oscura.
        const foreground =
            contrastWithWhite(color) < 4.5 ? '#202833' : '#ffffff';
        root.style.setProperty('--primary-foreground', foreground);
        root.style.setProperty('--sidebar-primary-foreground', foreground);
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
