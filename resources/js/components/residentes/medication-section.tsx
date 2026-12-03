import { router, useForm } from '@inertiajs/react';
import {
    Check,
    PackageMinus,
    Plus,
    RotateCcw,
    TriangleAlert,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import FormField from '@/components/form-field';
import DispenseDialog from '@/components/residentes/dispense-dialog';
import InputError from '@/components/input-error';
import type {
    InventoryOption,
    MedicationSlot,
    PrescriptionRow,
} from '@/components/residentes/types';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Textarea } from '@/components/ui/textarea';
import { formatDate } from '@/lib/format';

const tone = {
    administrado: 'success',
    pendiente: 'warning',
    omitido: 'danger',
} as const;

export default function MedicationSection({
    residentId,
    today,
    prescriptions,
    canManage,
    canPrescribe,
    allergies,
    todayDate,
    inventory,
}: {
    residentId: number;
    today: MedicationSlot[];
    prescriptions: PrescriptionRow[];
    /** Registrar las tomas del día. */
    canManage: boolean;
    /** Prescribir y suspender (médico asignado). */
    canPrescribe: boolean;
    allergies?: string | null;
    todayDate: string;
    /** Artículos para surtir; null si el usuario no puede surtir o no hay módulo Inventario. */
    inventory?: InventoryOption[] | null;
}) {
    const [open, setOpen] = useState(false);
    const [dispensing, setDispensing] = useState<PrescriptionRow | null>(null);

    const mark = (slot: MedicationSlot, status: MedicationSlot['status']) =>
        router.post(
            `/residentes/${residentId}/medicacion/${slot.prescription_id}/administraciones`,
            { time: slot.time, status },
            { preserveScroll: true },
        );

    const suspend = (p: PrescriptionRow) => {
        if (
            confirm(
                `¿Suspender ${p.medication}? Dejará de aparecer en la medicación del día.`,
            )
        ) {
            router.post(
                `/residentes/${residentId}/medicacion/${p.id}/suspender`,
                {},
                { preserveScroll: true },
            );
        }
    };

    const time = (iso: string | null) =>
        iso
            ? new Intl.DateTimeFormat('es-MX', {
                  hour: '2-digit',
                  minute: '2-digit',
                  hour12: false,
              }).format(new Date(iso))
            : '';

    return (
        <div className="grid gap-6">
            <Card>
                <CardHeader className="flex flex-row items-start justify-between gap-4">
                    <div className="space-y-1.5">
                        <CardTitle>Medicación de hoy</CardTitle>
                        <CardDescription>
                            {formatDate(todayDate, {
                                weekday: 'long',
                                day: 'numeric',
                                month: 'long',
                            })}
                        </CardDescription>
                    </div>
                    {canPrescribe && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setOpen(true)}
                        >
                            <Plus /> Nueva prescripción
                        </Button>
                    )}
                </CardHeader>
                <CardContent>
                    {today.length === 0 ? (
                        <EmptyState title="Sin medicación programada para hoy" />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Medicamento</TableHead>
                                    <TableHead>Dosis</TableHead>
                                    <TableHead>Horario</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>Registro</TableHead>
                                    {canManage && (
                                        <TableHead className="text-right">
                                            Acciones
                                        </TableHead>
                                    )}
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {today.map((slot) => (
                                    <TableRow
                                        key={`${slot.prescription_id}-${slot.time}`}
                                    >
                                        <TableCell className="font-medium">
                                            {slot.medication}
                                        </TableCell>
                                        <TableCell>{slot.dose}</TableCell>
                                        <TableCell className="tabular-nums">
                                            {slot.time}
                                        </TableCell>
                                        <TableCell>
                                            <StatusBadge
                                                tone={tone[slot.status]}
                                            >
                                                {slot.status_label}
                                            </StatusBadge>
                                        </TableCell>
                                        <TableCell className="text-sm text-muted-foreground">
                                            {slot.administered_by
                                                ? `${slot.administered_by} · ${time(slot.administered_at)}`
                                                : '—'}
                                        </TableCell>
                                        {canManage && (
                                            <TableCell className="text-right whitespace-nowrap">
                                                {slot.status === 'pendiente' ? (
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
                                                        <RotateCcw /> Deshacer
                                                    </Button>
                                                )}
                                            </TableCell>
                                        )}
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                    <p className="mt-3 text-xs text-muted-foreground">
                        Las dosis las define el médico responsable.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Prescripciones</CardTitle>
                </CardHeader>
                <CardContent>
                    {prescriptions.length === 0 ? (
                        <EmptyState title="Sin prescripciones registradas" />
                    ) : (
                        <ul className="divide-y">
                            {prescriptions.map((p) => (
                                <li
                                    key={p.id}
                                    className="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between"
                                >
                                    <div className="min-w-0 space-y-0.5">
                                        <p className="font-medium">
                                            {p.medication}{' '}
                                            <span className="font-normal text-muted-foreground">
                                                · {p.dose}
                                            </span>
                                        </p>
                                        <p className="text-sm text-muted-foreground">
                                            {p.schedule.join(', ')} · desde{' '}
                                            {formatDate(p.start_date)}
                                            {p.end_date
                                                ? ` hasta ${formatDate(p.end_date)}`
                                                : ''}
                                            {p.prescriber
                                                ? ` · ${p.prescriber}`
                                                : ''}
                                        </p>
                                        {p.instructions && (
                                            <p className="text-sm">
                                                {p.instructions}
                                            </p>
                                        )}
                                        {p.dispensed && (
                                            <p className="text-xs text-muted-foreground">
                                                Surtido: {p.dispensed.quantity}{' '}
                                                {p.dispensed.unit} de{' '}
                                                {p.dispensed.item}
                                                {p.dispensed.last
                                                    ? ` · último el ${formatDate(p.dispensed.last)}`
                                                    : ''}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <StatusBadge
                                            tone={
                                                p.active ? 'success' : 'neutral'
                                            }
                                        >
                                            {p.active ? 'Activa' : 'Suspendida'}
                                        </StatusBadge>
                                        {inventory && p.active && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() => setDispensing(p)}
                                            >
                                                <PackageMinus /> Surtir
                                            </Button>
                                        )}
                                        {canPrescribe && p.active && (
                                            <Button
                                                size="sm"
                                                variant="ghost"
                                                onClick={() => suspend(p)}
                                            >
                                                Suspender
                                            </Button>
                                        )}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>

            {dispensing && inventory && (
                <DispenseDialog
                    residentId={residentId}
                    prescription={dispensing}
                    inventory={inventory}
                    onClose={() => setDispensing(null)}
                />
            )}

            {open && (
                <PrescriptionDialog
                    residentId={residentId}
                    todayDate={todayDate}
                    allergies={allergies}
                    onClose={() => setOpen(false)}
                />
            )}
        </div>
    );
}

function PrescriptionDialog({
    residentId,
    todayDate,
    allergies,
    onClose,
}: {
    residentId: number;
    todayDate: string;
    allergies?: string | null;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        medication: '',
        dose: '',
        schedule: ['08:00'] as string[],
        start_date: todayDate,
        end_date: '',
        instructions: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/residentes/${residentId}/medicacion`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    const scheduleError = Object.entries(errors).find(([k]) =>
        k.startsWith('schedule'),
    )?.[1];

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Nueva prescripción</DialogTitle>
                        <DialogDescription>
                            El medicamento, la dosis y las indicaciones se
                            guardan cifrados.
                        </DialogDescription>
                    </DialogHeader>
                    {allergies && (
                        <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                            <span>
                                <span className="font-medium">
                                    Alergias registradas:{' '}
                                </span>
                                {allergies}
                            </span>
                        </div>
                    )}
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Medicamento"
                            htmlFor="medication"
                            required
                            error={errors.medication}
                        >
                            <Input
                                id="medication"
                                value={data.medication}
                                onChange={(e) =>
                                    setData('medication', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Dosis"
                            htmlFor="dose"
                            required
                            error={errors.dose}
                        >
                            <Input
                                id="dose"
                                value={data.dose}
                                onChange={(e) =>
                                    setData('dose', e.target.value)
                                }
                                placeholder="50 mg, 1 tableta"
                            />
                        </FormField>
                    </div>
                    <div className="grid gap-2">
                        <span className="text-sm font-medium">
                            Horarios <span className="text-red-600">*</span>
                        </span>
                        <div className="flex flex-wrap items-center gap-2">
                            {data.schedule.map((t, i) => (
                                <div
                                    key={i}
                                    className="flex items-center gap-1"
                                >
                                    <Input
                                        type="time"
                                        className="w-28"
                                        value={t}
                                        aria-label={`Horario ${i + 1}`}
                                        onChange={(e) =>
                                            setData(
                                                'schedule',
                                                data.schedule.map((v, j) =>
                                                    j === i
                                                        ? e.target.value
                                                        : v,
                                                ),
                                            )
                                        }
                                    />
                                    {data.schedule.length > 1 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            title="Quitar horario"
                                            onClick={() =>
                                                setData(
                                                    'schedule',
                                                    data.schedule.filter(
                                                        (_, j) => j !== i,
                                                    ),
                                                )
                                            }
                                        >
                                            <X />
                                        </Button>
                                    )}
                                </div>
                            ))}
                            {data.schedule.length < 8 && (
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={() =>
                                        setData('schedule', [
                                            ...data.schedule,
                                            '14:00',
                                        ])
                                    }
                                >
                                    <Plus /> Horario
                                </Button>
                            )}
                        </div>
                        <InputError message={scheduleError} />
                    </div>
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Fecha de inicio"
                            htmlFor="start_date"
                            required
                            error={errors.start_date}
                        >
                            <Input
                                id="start_date"
                                type="date"
                                value={data.start_date}
                                onChange={(e) =>
                                    setData('start_date', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Fecha de término"
                            htmlFor="end_date"
                            error={errors.end_date}
                            hint="Vacío si es indefinida."
                        >
                            <Input
                                id="end_date"
                                type="date"
                                value={data.end_date}
                                onChange={(e) =>
                                    setData('end_date', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <FormField
                        label="Indicaciones"
                        htmlFor="instructions"
                        error={errors.instructions}
                    >
                        <Textarea
                            id="instructions"
                            value={data.instructions}
                            onChange={(e) =>
                                setData('instructions', e.target.value)
                            }
                        />
                    </FormField>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Guardar prescripción
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
