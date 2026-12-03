import { Link, router } from '@inertiajs/react';
import {
    ClipboardList,
    FileText,
    Pill,
    Stethoscope,
    TriangleAlert,
    UserRound,
    UserRoundCheck,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import StatCard from '@/components/stat-card';
import type { StatusTone } from '@/components/status-badge';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { NativeSelect } from '@/components/ui/native-select';
import { cn } from '@/lib/utils';

type MedicoData = {
    patients: number;
    patient_options: { value: number; label: string }[];
    pending_assessments: {
        id: number;
        folio: string;
        name: string;
        bed: string | null;
        days: number;
        unassigned: boolean;
    }[];
    agenda: {
        id: number;
        resident_id: number;
        time: string;
        title: string;
        name: string;
        type: string;
        status: string;
        status_label: string;
    }[];
    meds: {
        total: number;
        pending: number;
        overdue: number;
        next: {
            key: string;
            resident_id: number;
            folio: string | null;
            time: string;
            medication: string;
            dose: string;
            overdue: boolean;
        }[];
    };
    alerts: {
        key: string;
        resident_id: number;
        title: string;
        detail: string;
        tone: StatusTone;
    }[];
};

const tones: Record<string, StatusTone> = {
    realizada: 'success',
    pendiente: 'neutral',
    falto: 'danger',
    reprogramada: 'warning',
};

const shortcuts = [
    {
        label: 'Registrar consulta',
        href: '/medico/consultas',
        icon: Stethoscope,
    },
    {
        label: 'Pendientes de valoración',
        href: '/medico/pendientes',
        icon: ClipboardList,
    },
    { label: 'Mis pacientes', href: '/medico/pacientes', icon: UserRoundCheck },
    { label: 'Recetas vigentes', href: '/medico/recetas', icon: FileText },
    { label: 'Medicación del día', href: '/residentes/medicacion', icon: Pill },
    { label: 'Residentes', href: '/residentes', icon: UserRound },
];

const alertClass: Record<string, string> = {
    danger: 'border-red-200 bg-red-50 text-red-900',
    warning: 'border-amber-200 bg-amber-50 text-amber-900',
    info: 'border-sky-200 bg-sky-50 text-sky-900',
};

/** Panel de inicio del médico: consultas, valoraciones pendientes, tomas y alertas. */
export default function MedicoDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const d = data as MedicoData;
    const [patient, setPatient] = useState('');

    const consult = (e: FormEvent) => {
        e.preventDefault();
        if (patient) {
            router.visit(
                `/residentes/${patient}/sesiones/nueva?tipo=consulta_medica`,
            );
        }
    };

    return (
        <section aria-labelledby="dashboard-medico" className="space-y-4">
            <h2
                id="dashboard-medico"
                className="text-sm font-medium text-muted-foreground"
            >
                Atención médica
            </h2>

            <nav
                aria-label="Accesos directos del médico"
                className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6"
            >
                {shortcuts.map((s) => (
                    <Link
                        key={s.href}
                        href={s.href}
                        className="flex flex-col items-start gap-2 rounded-xl border bg-card p-4 text-sm font-medium shadow-xs transition hover:border-primary hover:bg-primary/5"
                    >
                        <span className="flex size-9 items-center justify-center rounded-lg bg-primary/10 text-primary">
                            <s.icon className="size-5" />
                        </span>
                        {s.label}
                    </Link>
                ))}
            </nav>

            <Card>
                <CardContent>
                    <form
                        onSubmit={consult}
                        className="flex flex-col gap-2 sm:flex-row sm:items-end"
                    >
                        <label className="grid flex-1 gap-1.5 text-sm font-medium">
                            Registrar consulta médica
                            <NativeSelect
                                value={patient}
                                onChange={(e) => setPatient(e.target.value)}
                                aria-label="Paciente"
                            >
                                <option value="">Elige un paciente…</option>
                                {d.patient_options.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </label>
                        <Button type="submit" disabled={!patient}>
                            <Stethoscope /> Registrar consulta
                        </Button>
                    </form>
                </CardContent>
            </Card>

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label="Mis pacientes"
                    value={d.patients}
                    detail="Residentes activos a tu cargo"
                />
                <StatCard
                    label="Pendientes de valoración"
                    value={d.pending_assessments.length}
                    detail={
                        d.pending_assessments.length > 0
                            ? 'Sin valoración médica de ingreso'
                            : 'Todos valorados'
                    }
                />
                <StatCard
                    label="Medicamentos por suministrar"
                    value={d.meds.pending}
                    detail={
                        d.meds.overdue > 0
                            ? `${d.meds.overdue} atrasados · ${d.meds.total} tomas hoy`
                            : `${d.meds.total} tomas programadas hoy`
                    }
                />
            </div>

            {d.alerts.length > 0 && (
                <div className="grid gap-2">
                    {d.alerts.map((a) => (
                        <Link
                            key={a.key}
                            href={`/residentes/${a.resident_id}?tab=medico`}
                            className={cn(
                                'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm hover:opacity-90',
                                alertClass[a.tone] ?? alertClass.info,
                            )}
                        >
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                            <span>
                                <span className="font-medium">{a.title}</span>
                                <span className="block text-xs">
                                    {a.detail}
                                </span>
                            </span>
                        </Link>
                    ))}
                </div>
            )}

            <div className="grid gap-4 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2 text-base">
                            <ClipboardList className="size-4" /> Pendientes de
                            valoración
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {d.pending_assessments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No hay residentes pendientes de valoración.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {d.pending_assessments.map((r) => (
                                    <li
                                        key={r.id}
                                        className="flex items-center gap-3 py-2.5"
                                    >
                                        <Link
                                            href={`/residentes/${r.id}`}
                                            className="min-w-0 flex-1 hover:underline"
                                        >
                                            <span className="block truncate text-sm font-medium">
                                                {r.folio} · {r.name}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {r.days === 0
                                                    ? 'Ingresó hoy'
                                                    : `Ingresó hace ${r.days} ${r.days === 1 ? 'día' : 'días'}`}
                                                {r.bed
                                                    ? ` · cama ${r.bed}`
                                                    : ''}
                                                {r.unassigned
                                                    ? ' · sin médico asignado'
                                                    : ''}
                                            </span>
                                        </Link>
                                        {!r.unassigned && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <Link
                                                    href={`/residentes/${r.id}/sesiones/nueva?tipo=valoracion_medica`}
                                                >
                                                    Valorar
                                                </Link>
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-row items-center justify-between">
                        <CardTitle className="flex items-center gap-2 text-base">
                            <Pill className="size-4" /> Medicamentos por
                            suministrar
                        </CardTitle>
                        <Link
                            href="/residentes/medicacion"
                            className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                        >
                            Registrar tomas
                        </Link>
                    </CardHeader>
                    <CardContent>
                        {d.meds.next.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No hay tomas pendientes hoy.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {d.meds.next.map((m) => (
                                    <li
                                        key={m.key}
                                        className="flex items-center gap-4 py-2.5"
                                    >
                                        <span
                                            className={cn(
                                                'w-12 flex-none text-sm font-semibold tabular-nums',
                                                m.overdue && 'text-red-700',
                                            )}
                                        >
                                            {m.time}
                                        </span>
                                        <Link
                                            href={`/residentes/${m.resident_id}?tab=medicacion`}
                                            className="min-w-0 flex-1 hover:underline"
                                        >
                                            <span className="block truncate text-sm font-medium">
                                                {m.medication}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {m.folio} · {m.dose}
                                            </span>
                                        </Link>
                                        {m.overdue && (
                                            <StatusBadge tone="danger">
                                                Atrasada
                                            </StatusBadge>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Stethoscope className="size-4" /> Mi agenda médica de
                        hoy
                    </CardTitle>
                </CardHeader>
                <CardContent>
                    {d.agenda.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No tienes consultas ni valoraciones programadas hoy.
                        </p>
                    ) : (
                        <ul className="divide-y">
                            {d.agenda.map((a) => (
                                <li
                                    key={a.id}
                                    className="flex items-center gap-4 py-2.5"
                                >
                                    <span className="w-12 flex-none text-sm font-semibold tabular-nums">
                                        {a.time}
                                    </span>
                                    <Link
                                        href={`/residentes/${a.resident_id}`}
                                        className="min-w-0 flex-1 hover:underline"
                                    >
                                        <span className="block truncate text-sm font-medium">
                                            {a.title}
                                        </span>
                                        <span className="block truncate text-xs text-muted-foreground">
                                            {a.name}
                                        </span>
                                    </Link>
                                    {a.status === 'pendiente' ? (
                                        <Button size="sm" asChild>
                                            <Link
                                                href={`/residentes/${a.resident_id}/sesiones/nueva?tipo=${a.type}`}
                                            >
                                                Atender
                                            </Link>
                                        </Button>
                                    ) : (
                                        <StatusBadge
                                            tone={tones[a.status] ?? 'neutral'}
                                        >
                                            {a.status_label}
                                        </StatusBadge>
                                    )}
                                </li>
                            ))}
                        </ul>
                    )}
                </CardContent>
            </Card>
        </section>
    );
}
