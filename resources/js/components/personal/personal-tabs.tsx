import { Link } from '@inertiajs/react';
import { useCan } from '@/lib/permissions';
import { cn } from '@/lib/utils';

export type PersonalTab =
    | 'colaboradores'
    | 'voluntarios'
    | 'eventos'
    | 'convenios'
    | 'cuentas';

const tabs: { key: PersonalTab; label: string; href: string }[] = [
    { key: 'colaboradores', label: 'Colaboradores', href: '/personal' },
    {
        key: 'voluntarios',
        label: 'Voluntarios',
        href: '/personal?pestana=voluntarios',
    },
    {
        key: 'eventos',
        label: 'Cursos y eventos',
        href: '/personal?pestana=eventos',
    },
    {
        key: 'convenios',
        label: 'Convenios',
        href: '/personal?pestana=convenios',
    },
    { key: 'cuentas', label: 'Cuentas de acceso', href: '/personal/cuentas' },
];

/** Pestañas del módulo Personal. "Cuentas de acceso" solo para Administración. */
export default function PersonalTabs({
    active,
    counts,
    personalActive = true,
}: {
    active: PersonalTab;
    counts?: Partial<Record<PersonalTab, number>>;
    personalActive?: boolean;
}) {
    const canManageUsers = useCan('users.manage');
    const visible = tabs.filter((t) =>
        t.key === 'cuentas' ? canManageUsers : personalActive,
    );

    if (visible.length < 2) {
        return null;
    }

    return (
        <nav
            aria-label="Secciones de personal"
            className="flex flex-wrap gap-2"
        >
            {visible.map((t) => (
                <Link
                    key={t.key}
                    href={t.href}
                    preserveScroll
                    className={cn(
                        'rounded-lg border px-4 py-2 text-sm transition-colors',
                        active === t.key
                            ? 'border-primary/10 bg-primary/10 font-semibold text-primary'
                            : 'border-border font-medium text-muted-foreground hover:bg-muted',
                    )}
                    aria-current={active === t.key ? 'page' : undefined}
                >
                    {t.label}
                    {counts?.[t.key] !== undefined && ` · ${counts[t.key]}`}
                </Link>
            ))}
        </nav>
    );
}
