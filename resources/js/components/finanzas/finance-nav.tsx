import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';

const items = [
    { href: '/finanzas', label: 'Resumen' },
    { href: '/finanzas/recibos', label: 'Recibos' },
    { href: '/finanzas/presupuesto', label: 'Presupuesto' },
    { href: '/finanzas/cierres', label: 'Cierres' },
    { href: '/finanzas/patrimonio', label: 'Patrimonio' },
];

/** Pestañas del módulo de Finanzas. */
export default function FinanceNav() {
    const { url } = usePage();
    const path = url.split('?')[0];

    return (
        <nav
            aria-label="Secciones de Finanzas"
            className="flex flex-wrap gap-1 border-b"
        >
            {items.map((item) => {
                const active =
                    item.href === '/finanzas'
                        ? path === '/finanzas'
                        : path.startsWith(item.href);

                return (
                    <Link
                        key={item.href}
                        href={item.href}
                        aria-current={active ? 'page' : undefined}
                        className={cn(
                            '-mb-px border-b-2 px-3 py-2 text-sm font-medium transition-colors',
                            active
                                ? 'border-primary text-foreground'
                                : 'border-transparent text-muted-foreground hover:text-foreground',
                        )}
                    >
                        {item.label}
                    </Link>
                );
            })}
        </nav>
    );
}
