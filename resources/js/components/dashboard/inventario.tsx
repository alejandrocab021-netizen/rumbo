import { Link } from '@inertiajs/react';
import { AlertTriangle } from 'lucide-react';

type InventarioData = {
    below_minimum: number;
    expiring: number;
    expired: number;
    overdue_loans: number;
};

/** Sección de Inventario del panel de inicio: solo muestra avisos cuando los hay. */
export default function InventarioDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const d = data as InventarioData;
    const plural = (n: number, one: string, many: string) =>
        `${n} ${n === 1 ? one : many}`;

    const alerts = [
        d.expired > 0 && {
            href: '/inventario?ver=por_caducar',
            title: plural(
                d.expired,
                'lote caducado con existencia',
                'lotes caducados con existencia',
            ),
            detail: 'Regístralos como salida por caducidad',
        },
        d.expiring > 0 && {
            href: '/inventario?ver=por_caducar',
            title:
                plural(d.expiring, 'lote caduca', 'lotes caducan') +
                ' en los próximos 30 días',
            detail: 'Úsalos primero',
        },
        d.below_minimum > 0 && {
            href: '/inventario?ver=bajo_minimo',
            title: plural(
                d.below_minimum,
                'artículo bajo el mínimo',
                'artículos bajo el mínimo',
            ),
            detail: 'Conviene resurtir',
        },
        d.overdue_loans > 0 && {
            href: '/inventario/activos?estado=prestado',
            title: plural(
                d.overdue_loans,
                'préstamo vencido',
                'préstamos vencidos',
            ),
            detail: 'Activos que no se han devuelto',
        },
    ].filter(Boolean) as { href: string; title: string; detail: string }[];

    return (
        <section aria-labelledby="dashboard-inventario" className="space-y-3">
            <div className="flex items-center justify-between">
                <h2
                    id="dashboard-inventario"
                    className="text-sm font-medium text-muted-foreground"
                >
                    Inventario
                </h2>
                <Link
                    href="/inventario"
                    className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    Ver inventario
                </Link>
            </div>
            {alerts.length === 0 ? (
                <p className="rounded-lg border px-4 py-3 text-sm text-muted-foreground">
                    Sin avisos de existencias, caducidad ni préstamos.
                </p>
            ) : (
                alerts.map((a) => (
                    <Link
                        key={a.title}
                        href={a.href}
                        className="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100"
                    >
                        <AlertTriangle className="size-4 shrink-0" />
                        <span>
                            <span className="font-medium">{a.title}</span>
                            <span className="block text-xs">{a.detail}</span>
                        </span>
                    </Link>
                ))
            )}
        </section>
    );
}
