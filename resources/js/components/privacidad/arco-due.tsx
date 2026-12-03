import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';

/** Fecha límite de una solicitud ARCO, resaltada si vence en 3 días o menos. */
export default function ArcoDue({
    dueOn,
    daysLeft,
    open,
}: {
    dueOn: string;
    daysLeft: number;
    open: boolean;
}) {
    if (!open) {
        return <span className="text-muted-foreground">—</span>;
    }

    const urgent = daysLeft <= 3;

    return (
        <span
            className={cn(
                'whitespace-nowrap',
                daysLeft < 0 && 'font-medium text-red-700',
                daysLeft >= 0 && urgent && 'font-medium text-amber-700',
            )}
            title={
                daysLeft < 0
                    ? `Venció hace ${Math.abs(daysLeft)} días`
                    : `Faltan ${daysLeft} días`
            }
        >
            {formatDate(dueOn, { day: '2-digit', month: 'short' })}
        </span>
    );
}
