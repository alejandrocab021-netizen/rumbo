import { Head, usePage } from '@inertiajs/react';
import type { ComponentType } from 'react';
import Heading from '@/components/heading';

type Section = { key: string; data: Record<string, unknown> };

// Cada módulo aporta su sección en resources/js/components/dashboard/<key>.tsx
const modules = import.meta.glob<{
    default: ComponentType<{ data: Record<string, unknown> }>;
}>('../components/dashboard/*.tsx', { eager: true });

const components: Record<string, ComponentType<{ data: Record<string, unknown> }>> =
    Object.fromEntries(
        Object.entries(modules).map(([path, mod]) => [
            path.split('/').pop()!.replace('.tsx', ''),
            mod.default,
        ]),
    );

export default function Dashboard({
    today,
    sections,
}: {
    today: string;
    sections: Section[];
}) {
    const { auth } = usePage().props;

    return (
        <>
            <Head title="Inicio" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Heading
                    title="Panel de inicio"
                    description={`${today.charAt(0).toUpperCase()}${today.slice(1)} · ${auth.role_label ?? ''}`}
                />

                {sections.length === 0 && (
                    <p className="text-sm text-muted-foreground">
                        Aún no hay información para mostrar.
                    </p>
                )}

                {sections.map((section) => {
                    const Component = components[section.key];

                    return Component ? (
                        <Component key={section.key} data={section.data} />
                    ) : null;
                })}
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [{ title: 'Inicio', href: '/dashboard' }],
};
