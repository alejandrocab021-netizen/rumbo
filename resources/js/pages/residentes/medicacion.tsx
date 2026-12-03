import { Head, Link, router } from '@inertiajs/react';
import { Check, RotateCcw, TriangleAlert, X } from 'lucide-react';
import { useMemo, useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import type { MedicationSlot } from '@/components/residentes/types';
import StatCard from '@/components/stat-card';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';

type Slot = MedicationSlot & {
    resident: {
        id: number;
        folio: string;
        full_name: string;
        bed: string | null;
        has_allergies: boolean;
        mine: boolean;
    } | null;
};

type Props = { date: string; now: string; slots: Slot[] };

const tone = {
    administrado: 'success',
    pendiente: 'warning',
    omitido: 'danger',
} as const;

type Filter = 'pendientes' | 'todas' | 'mios';

/** Tomas del día de todos los residentes, agrupadas por horario. */
export default function MedicacionDelDia({ date, now, slots }: Props) {
    const [filter, setFilter] = useState<Filter>('pendientes');
    const hasMine = slots.some((s) => s.resident?.mine);

    const visible = useMemo(
        () =>
            slots.filter((s) =>
                filter === 'pendientes'
                    ? s.status === 'pendiente'
                    : filter === 'mios'
                      ? s.resident?.mine
                      : true,
            ),
        [slots, filter],
    );

    const groups = useMemo(() => {
        const map = new Map<string, Slot[]>();
        visible.forEach((s) =>
            map.set(s.time, [...(map.get(s.time) ?? []), s]),
        );
        return [...map.entries()];
    }, [visible]);

    const pending = slots.filter((s) => s.status === 'pendiente');
    const overdue = pending.filter((s) => s.time < now).length;

    const mark = (slot: Slot, status: MedicationSlot['status']) =>
        router.post(
            `/residentes/${slot.resident_id}/medicacion/${slot.prescription_id}/administraciones`,
            { time: slot.time, status },
            { preserveScroll: true, preserveState: true },
        );

    const filters: { key: Filter; label: string }[] = [
        { key: 'pendientes', label: `Pendientes (${pending.length})` },
        { key: 'todas', label: `Todas (${slots.length})` },
        ...(hasMine ? [{ key: 'mios' as Filter, label: 'Mis pacientes' }] : []),
    ];

    return (
        <>
            <Head title="Medicación del día" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Medicación del día"
                    description={formatDate(date, {
                        weekday: 'long',
                        day: 'numeric',
                        month: 'long',
                    })}
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Tomas programadas"
                        value={slots.length}
                        detail={`${slots.length - pending.length} registradas`}
                    />
                    <StatCard
                        label="Pendientes"
                        value={pending.length}
                        detail={
                            pending[0]
                                ? `Siguiente a las ${pending[0].time}`
                                : 'Sin tomas pendientes'
                        }
                    />
                    <StatCard
                        label="Atrasadas"
                        value={overdue}
                        detail={`Pendientes antes de las ${now}`}
                    />
                </div>

                <div role="tablist" className="flex flex-wrap gap-2">
                    {filters.map((f) => (
                        <Button
                            key={f.key}
                            role="tab"
                            aria-selected={filter === f.key}
                            size="sm"
                            variant={filter === f.key ? 'default' : 'outline'}
                            onClick={() => setFilter(f.key)}
                        >
                            {f.label}
                        </Button>
                    ))}
                </div>

                {groups.length === 0 ? (
                    <EmptyState
                        title={
                            filter === 'pendientes'
                                ? 'No hay tomas pendientes'
                                : 'Sin medicación programada para hoy'
                        }
                    />
                ) : (
                    groups.map(([time, items]) => (
                        <Card key={time}>
                            <CardHeader>
                                <CardTitle
                                    className={cn(
                                        'tabular-nums',
                                        time < now &&
                                            items.some(
                                                (i) => i.status === 'pendiente',
                                            ) &&
                                            'text-red-700',
                                    )}
                                >
                                    {time}
                                </CardTitle>
                            </CardHeader>
                            <CardContent>
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Residente</TableHead>
                                            <TableHead>Medicamento</TableHead>
                                            <TableHead>Dosis</TableHead>
                                            <TableHead>Estado</TableHead>
                                            <TableHead className="text-right">
                                                Acciones
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {items.map((slot) => (
                                            <TableRow
                                                key={`${slot.prescription_id}-${slot.time}`}
                                            >
                                                <TableCell>
                                                    {slot.resident ? (
                                                        <Link
                                                            href={`/residentes/${slot.resident.id}?tab=medicacion`}
                                                            className="font-medium hover:underline"
                                                        >
                                                            {
                                                                slot.resident
                                                                    .folio
                                                            }{' '}
                                                            ·{' '}
                                                            {
                                                                slot.resident
                                                                    .full_name
                                                            }
                                                        </Link>
                                                    ) : (
                                                        '—'
                                                    )}
                                                    {slot.resident?.bed && (
                                                        <span className="block text-xs text-muted-foreground">
                                                            Cama{' '}
                                                            {slot.resident.bed}
                                                        </span>
                                                    )}
                                                    {slot.resident
                                                        ?.has_allergies && (
                                                        <span className="mt-0.5 inline-flex items-center gap-1 text-xs font-medium text-red-700">
                                                            <TriangleAlert className="size-3" />
                                                            Tiene alergias
                                                        </span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="font-medium">
                                                    {slot.medication}
                                                </TableCell>
                                                <TableCell>
                                                    {slot.dose}
                                                </TableCell>
                                                <TableCell>
                                                    <StatusBadge
                                                        tone={tone[slot.status]}
                                                    >
                                                        {slot.status_label}
                                                    </StatusBadge>
                                                    {slot.administered_by && (
                                                        <span className="block text-xs text-muted-foreground">
                                                            {
                                                                slot.administered_by
                                                            }
                                                        </span>
                                                    )}
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap">
                                                    {slot.status ===
                                                    'pendiente' ? (
                                                        <>
                                                            <Button
                                                                size="sm"
                                                                variant="outline"
                                                                onClick={() =>
                                                                    mark(
                                                                        slot,
                                                                        'administrado',
                                                                    )
                                                                }
                                                            >
                                                                <Check />{' '}
                                                                Administrado
                                                            </Button>
                                                            <Button
                                                                size="sm"
                                                                variant="ghost"
                                                                onClick={() =>
                                                                    mark(
                                                                        slot,
                                                                        'omitido',
                                                                    )
                                                                }
                                                            >
                                                                <X /> Omitido
                                                            </Button>
                                                        </>
                                                    ) : (
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                mark(
                                                                    slot,
                                                                    'pendiente',
                                                                )
                                                            }
                                                        >
                                                            <RotateCcw />{' '}
                                                            Deshacer
                                                        </Button>
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))}
                                    </TableBody>
                                </Table>
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>
        </>
    );
}

MedicacionDelDia.layout = {
    breadcrumbs: [
        { title: 'Residentes', href: '/residentes' },
        { title: 'Medicación del día', href: '#' },
    ],
};
