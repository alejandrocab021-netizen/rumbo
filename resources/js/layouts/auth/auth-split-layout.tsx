import { usePage } from '@inertiajs/react';
import type { CSSProperties } from 'react';
import { initials } from '@/lib/format';
import type { AuthLayoutProps } from '@/types';

const DEFAULT_COLOR = '#1F5F5B';

/**
 * Pantalla de acceso dividida (prototipo Login): a la izquierda la marca del centro
 * (o de Rumbo si se entra por el dominio base) y a la derecha la tarjeta con el formulario.
 */
export default function AuthSplitLayout({
    children,
    title,
    description,
}: AuthLayoutProps) {
    const { organization } = usePage().props;
    const color = organization?.primary_color || DEFAULT_COLOR;
    const brandName = organization?.short_name ?? 'Rumbo';
    const footer = organization
        ? (organization.legal_name ?? organization.name)
        : 'Sistema de gestión para centros de rehabilitación';

    const vars = {
        '--brand': color,
        '--brand-soft': `color-mix(in srgb, ${color} 13%, white)`,
        '--brand-ink': `color-mix(in srgb, ${color} 80%, black)`,
    } as CSSProperties;

    return (
        <div
            className="flex min-h-svh flex-col bg-[#F4F6F2] text-[#1D2B2E] lg:flex-row"
            style={vars}
        >
            <section className="flex flex-col justify-between gap-10 bg-[var(--brand-soft)] px-6 py-10 sm:px-14 lg:min-h-svh lg:flex-1 lg:py-16">
                <div className="flex items-center gap-3">
                    {organization?.logo_url ? (
                        <img
                            src={organization.logo_url}
                            alt=""
                            className="size-11 rounded-xl bg-white object-contain"
                        />
                    ) : (
                        <div className="flex size-11 items-center justify-center rounded-xl bg-[var(--brand)] font-serif text-xl font-semibold text-white">
                            {initials(brandName).slice(0, 2)}
                        </div>
                    )}
                    <div className="flex flex-col">
                        <span className="font-serif text-xl font-semibold text-[var(--brand-ink)]">
                            {brandName}
                        </span>
                        <span className="text-[13px] text-[#3D4F53]">
                            Sistema de gestión
                        </span>
                    </div>
                </div>

                <div className="hidden max-w-[460px] flex-col gap-4 sm:flex">
                    <h1 className="font-serif text-3xl leading-tight font-semibold text-[var(--brand-ink)] lg:text-[42px]">
                        Un lugar ordenado para cuidar mejor a las personas
                    </h1>
                    <p className="text-[17px] leading-relaxed text-[#2F4246]">
                        Expedientes, finanzas y equipo en un solo sistema, con
                        la privacidad de cada residente protegida.
                    </p>
                </div>

                <span className="hidden text-[13px] text-[#3D4F53] sm:block">
                    {footer}
                </span>
            </section>

            <section className="flex flex-1 items-center justify-center px-4 py-10 sm:px-14 lg:py-16">
                <div className="flex w-full max-w-[380px] flex-col gap-5 rounded-2xl border border-[#E2E7E1] bg-white p-6 sm:p-8">
                    <div className="flex flex-col gap-1">
                        <h2 className="font-serif text-[26px] font-semibold">
                            {title}
                        </h2>
                        {description && (
                            <p className="text-sm text-[#5A6A6E]">
                                {description}
                            </p>
                        )}
                    </div>
                    {children}
                </div>
            </section>
        </div>
    );
}
