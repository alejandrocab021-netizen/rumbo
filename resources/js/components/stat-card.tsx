import type { ReactNode } from 'react';
import { Card, CardContent } from '@/components/ui/card';

/** Tarjeta de indicador: etiqueta, valor grande y detalle. */
export default function StatCard({
    label,
    value,
    detail,
}: {
    label: string;
    value: ReactNode;
    detail?: ReactNode;
}) {
    return (
        <Card className="gap-1 py-4">
            <CardContent className="space-y-1 px-4">
                <p className="text-sm text-muted-foreground">{label}</p>
                <p className="text-2xl font-semibold tracking-tight tabular-nums">
                    {value}
                </p>
                {detail && (
                    <p className="text-xs text-muted-foreground">{detail}</p>
                )}
            </CardContent>
        </Card>
    );
}
