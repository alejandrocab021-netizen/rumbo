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
        <Card className="border-t-3 border-t-primary">
            <CardContent className="space-y-1">
                <p className="text-[13px] font-medium text-muted-foreground">
                    {label}
                </p>
                <p className="text-[28px] leading-tight font-bold tabular-nums">
                    {value}
                </p>
                {detail && (
                    <p className="text-xs text-muted-foreground">{detail}</p>
                )}
            </CardContent>
        </Card>
    );
}
