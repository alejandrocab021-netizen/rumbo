import { usePage } from '@inertiajs/react';
import { UserRound } from 'lucide-react';
import type { AuthLayoutProps } from '@/types';

/**
 * Pantalla de acceso: fondo degradado azul a morado y tarjeta translúcida centrada
 * con el logotipo del centro (o un avatar), el título y el formulario.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { organization } = usePage().props;
    const footer = organization
        ? (organization.legal_name ?? organization.name)
        : 'Sistema de gestión para centros de rehabilitación';

    return (
        <div className="relative flex min-h-svh flex-col items-center justify-center gap-6 overflow-hidden bg-linear-135 from-g-blue via-indigo-600 to-g-purple px-4 py-10 text-foreground">
            {/* Halos de luz detrás de la tarjeta. */}
            <div
                aria-hidden
                className="pointer-events-none absolute -top-32 -left-24 size-96 rounded-full bg-white/15 blur-3xl"
            />
            <div
                aria-hidden
                className="pointer-events-none absolute -right-24 -bottom-32 size-96 rounded-full bg-fuchsia-400/25 blur-3xl"
            />

            <main className="relative flex w-full max-w-[380px] flex-col gap-6 rounded-[28px] border border-white/60 bg-white/85 px-6 pt-8 pb-8 shadow-2xl shadow-indigo-950/30 backdrop-blur-xl sm:px-8">
                <div className="flex flex-col items-center gap-4 text-center">
                    {organization?.logo_url ? (
                        <img
                            src={organization.logo_url}
                            alt=""
                            className="size-20 rounded-full bg-white object-contain p-2 shadow-lg ring-4 ring-white"
                        />
                    ) : (
                        <div className="flex size-20 items-center justify-center rounded-full bg-linear-135 from-fuchsia-500 via-indigo-500 to-g-blue shadow-lg ring-4 ring-white">
                            <UserRound
                                aria-hidden
                                className="size-10 text-white"
                                strokeWidth={1.75}
                            />
                        </div>
                    )}
                    <div className="flex flex-col gap-1">
                        <h1 className="text-[28px] leading-tight font-semibold text-indigo-950">
                            {title}
                        </h1>
                        {description && (
                            <p className="text-sm text-muted-foreground">
                                {description}
                            </p>
                        )}
                    </div>
                </div>
                {children}
            </main>

            <p className="relative text-center text-[13px] text-white">
                {footer}
            </p>
        </div>
    );
}
