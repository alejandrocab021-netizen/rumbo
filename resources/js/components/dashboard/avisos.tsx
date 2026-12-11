import { Link } from '@inertiajs/react';
import { Bell, CheckCircle2 } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { cn } from '@/lib/utils';

type Item = {
    key: string;
    category: string;
    resident_id: number | null;
    resident: string;
    title: string;
    detail: string;
    tone: 'danger' | 'warning' | 'info';
    href: string;
};

const toneClass: Record<Item['tone'], string> = {
    danger: 'border-red-200 bg-red-50 text-red-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    info: 'border-sky-200 bg-sky-50 text-sky-900',
};

/**
 * Panel de avisos: citas médicas, toxicológicos, asuntos externos, salidas programadas,
 * pagos y documentación pendiente, según el rol. Desaparecen al atenderse.
 */
export default function AvisosDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const items = (data.items ?? []) as Item[];

    return (
        <Card>
            <CardHeader>
                <CardTitle className="flex items-center gap-2 text-base">
                    <Bell className="size-4" /> Avisos
                    {items.length > 0 && (
                        <span className="rounded-full bg-primary px-2 text-xs text-primary-foreground tabular-nums">
                            {items.length}
                        </span>
                    )}
                </CardTitle>
            </CardHeader>
            <CardContent>
                {items.length === 0 ? (
                    <p className="flex items-center gap-2 text-sm text-muted-foreground">
                        <CheckCircle2 className="size-4" /> Sin avisos
                        pendientes.
                    </p>
                ) : (
                    <ul className="grid gap-2 md:grid-cols-2">
                        {items.map((a) => (
                            <li key={a.key}>
                                <Link
                                    href={a.href}
                                    className={cn(
                                        'flex h-full flex-col gap-0.5 rounded-lg border px-4 py-3 text-sm hover:opacity-90',
                                        toneClass[a.tone],
                                    )}
                                >
                                    <span className="text-xs font-semibold tracking-wide uppercase opacity-80">
                                        {a.category}
                                    </span>
                                    <span className="font-medium">
                                        {a.title}
                                    </span>
                                    <span className="text-xs">
                                        {a.resident} · {a.detail}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}
