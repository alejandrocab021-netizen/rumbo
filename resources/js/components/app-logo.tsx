import { usePage } from '@inertiajs/react';
import { initials } from '@/lib/format';

export default function AppLogo() {
    const { name, organization } = usePage().props;
    const title = organization?.short_name ?? name;

    return (
        <>
            {organization?.logo_url ? (
                <img
                    src={organization.logo_url}
                    alt=""
                    className="size-8 rounded-md object-contain"
                />
            ) : (
                <div
                    className="flex aspect-square size-8 items-center justify-center rounded-md text-sm font-semibold text-white"
                    style={{ backgroundColor: organization?.primary_color ?? '#2563eb' }}
                >
                    {initials(title)}
                </div>
            )}
            <div className="ml-1 grid flex-1 text-left text-sm">
                <span className="mb-0.5 truncate leading-tight font-semibold">
                    {title}
                </span>
                <span className="truncate text-xs text-muted-foreground">
                    {organization?.system_name || 'Sistema de gestión'}
                </span>
            </div>
        </>
    );
}
