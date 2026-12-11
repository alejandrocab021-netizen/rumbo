import { Head, Link } from '@inertiajs/react';
import {
    ClipboardList,
    FileSignature,
    LogOut,
    Lock,
    Pencil,
    Printer,
    Plus,
    Stethoscope,
    TriangleAlert,
} from 'lucide-react';
import type { ReactNode } from 'react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import { formatNextSession, sexLabel } from '@/components/residentes/format';
import MedicalSection from '@/components/residentes/medical-section';
import MedicationSection from '@/components/residentes/medication-section';
import PlanSection from '@/components/residentes/plan-section';
import {
    AssignmentDialog,
    DischargeDialog,
} from '@/components/residentes/resident-dialogs';
import ResidentStatus from '@/components/residentes/resident-status';
import type {
    ConsentRow,
    InventoryOption,
    MedicalData,
    MedicationSlot,
    Option,
    PlanItem,
    PrescriptionRow,
    ResidentDetail,
    SessionRow,
    StaffOption,
} from '@/components/residentes/types';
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
import { formatDate, formatMoney, initials } from '@/lib/format';
import { cn } from '@/lib/utils';

type Props = {
    resident: ResidentDetail;
    progress: {
        week: number;
        weeks: number;
        percent: number;
        attendance: number | null;
        last_medical: string | null;
    };
    plan: PlanItem[];
    sessions: SessionRow[];
    appointments: {
        id: number;
        scheduled_at: string;
        type_label: string;
        therapist: string | null;
    }[];
    medication: {
        today: MedicationSlot[];
        prescriptions: PrescriptionRow[];
        inventory: InventoryOption[] | null;
    } | null;
    medical: MedicalData | null;
    consents: ConsentRow[];
    can: {
        manage: boolean;
        viewClinical: boolean;
        writeClinical: boolean;
        viewMedication: boolean;
        manageMedication: boolean;
        prescribe: boolean;
        dispense: boolean;
        writeMedical: boolean;
        viewSignature: boolean;
    };
    options: {
        planTypes: Option[];
        planStatuses: Option[];
        staff: StaffOption[];
        physicians: StaffOption[];
        beds: Option<number>[];
    };
    intake: { pending_requirements: number; pending_charges: string | null };
    initialTab: string;
    today: string;
};

type Tab =
    | 'resumen'
    | 'medico'
    | 'plan'
    | 'sesiones'
    | 'medicacion'
    | 'consentimientos';

export default function ResidentesShow(props: Props) {
    const { resident, can } = props;

    const tabs: { key: Tab; label: string }[] = [
        { key: 'resumen', label: 'Datos generales' },
        ...(props.medical ? [{ key: 'medico' as Tab, label: 'Médico' }] : []),
        { key: 'plan', label: 'Plan de tratamiento' },
        { key: 'sesiones', label: 'Sesiones' },
        ...(can.viewMedication
            ? [{ key: 'medicacion' as Tab, label: 'Medicación' }]
            : []),
        { key: 'consentimientos', label: 'Consentimientos' },
    ];

    const [tab, setTab] = useState<Tab>(
        tabs.some((t) => t.key === props.initialTab)
            ? (props.initialTab as Tab)
            : 'resumen',
    );
    const [dialog, setDialog] = useState<'discharge' | 'assignment' | null>(
        null,
    );

    const location = [
        resident.area,
        resident.bed ? `cama ${resident.bed}` : null,
    ]
        .filter(Boolean)
        .join(', ');

    return (
        <>
            <Head title={`${resident.folio} · ${resident.full_name}`} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                    <div className="flex items-center gap-4">
                        {resident.has_photo ? (
                            <img
                                src={`/residentes/${resident.id}/foto`}
                                alt={`Fotografía de ${resident.full_name}`}
                                className="size-14 flex-none rounded-full border object-cover"
                            />
                        ) : (
                            <span className="flex size-14 flex-none items-center justify-center rounded-full bg-primary/10 text-lg font-semibold text-primary">
                                {initials(resident.full_name)}
                            </span>
                        )}
                        <div className="space-y-1">
                            <div className="flex flex-wrap items-center gap-2">
                                <h1 className="text-2xl font-semibold tracking-tight">
                                    {resident.full_name}
                                </h1>
                                <ResidentStatus
                                    status={resident.status}
                                    label={resident.status_label}
                                />
                            </div>
                            <p className="text-sm text-muted-foreground">
                                Folio {resident.folio}
                                {resident.age !== null &&
                                    ` · ${resident.age} años`}
                                {location && ` · ${location}`}
                                {` · Ingreso ${formatDate(resident.admission_date)}`}
                                {resident.discharge_date &&
                                    ` · Egreso ${formatDate(resident.discharge_date)}`}
                            </p>
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" asChild>
                            <Link href={`/residentes/${resident.id}/ingreso`}>
                                <ClipboardList /> Ingreso y agenda
                                {props.intake.pending_requirements > 0 && (
                                    <span className="rounded-full bg-g-yellow-soft px-2 text-xs text-g-yellow-ink">
                                        {props.intake.pending_requirements}{' '}
                                        pendiente(s)
                                    </span>
                                )}
                            </Link>
                        </Button>
                        <Button variant="outline" asChild>
                            <a
                                href={`/residentes/${resident.id}/ficha`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Printer /> Imprimir ficha
                            </a>
                        </Button>
                        {can.manage && resident.is_active && (
                            <>
                                <Button
                                    variant="outline"
                                    onClick={() => setDialog('assignment')}
                                >
                                    <Pencil /> Editar asignación
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => setDialog('discharge')}
                                >
                                    <LogOut /> Egreso
                                </Button>
                            </>
                        )}
                        {can.writeMedical && (
                            <Button asChild>
                                <Link
                                    href={`/residentes/${resident.id}/sesiones/nueva?tipo=consulta_medica`}
                                >
                                    <Stethoscope /> Consulta médica
                                </Link>
                            </Button>
                        )}
                        {can.writeClinical && (
                            <Button
                                asChild
                                variant={
                                    can.writeMedical ? 'outline' : 'default'
                                }
                            >
                                <Link
                                    href={`/residentes/${resident.id}/sesiones/nueva`}
                                >
                                    <Plus /> Registrar sesión
                                </Link>
                            </Button>
                        )}
                    </div>
                </div>

                {props.medical?.history?.allergies && (
                    <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                        <span>
                            <span className="font-medium">Alergias: </span>
                            {props.medical.history.allergies}
                        </span>
                    </div>
                )}

                <div
                    role="tablist"
                    className="flex gap-1 overflow-x-auto border-b pb-px"
                >
                    {tabs.map((t) => (
                        <button
                            key={t.key}
                            type="button"
                            role="tab"
                            aria-selected={tab === t.key}
                            onClick={() => setTab(t.key)}
                            className={cn(
                                '-mb-px rounded-t-md border-b-2 px-4 py-2 text-sm font-medium whitespace-nowrap transition-colors',
                                tab === t.key
                                    ? 'border-primary text-foreground'
                                    : 'border-transparent text-muted-foreground hover:text-foreground',
                            )}
                        >
                            {t.label}
                        </button>
                    ))}
                </div>

                {tab === 'resumen' && <Summary {...props} />}

                {tab === 'medico' && props.medical && (
                    <MedicalSection
                        residentId={resident.id}
                        data={props.medical}
                        canWrite={can.writeMedical}
                    />
                )}

                {tab === 'plan' && (
                    <PlanSection
                        residentId={resident.id}
                        items={props.plan}
                        canEdit={can.writeClinical}
                        types={props.options.planTypes}
                        statuses={props.options.planStatuses}
                        staff={props.options.staff}
                    />
                )}

                {tab === 'sesiones' && <Sessions {...props} />}

                {tab === 'medicacion' && props.medication && (
                    <MedicationSection
                        residentId={resident.id}
                        today={props.medication.today}
                        prescriptions={props.medication.prescriptions}
                        canManage={can.manageMedication}
                        canPrescribe={can.prescribe}
                        allergies={props.medical?.history?.allergies}
                        todayDate={props.today}
                        inventory={
                            can.dispense ? props.medication.inventory : null
                        }
                    />
                )}

                {tab === 'consentimientos' && <Consents {...props} />}
            </div>

            {dialog === 'discharge' && (
                <DischargeDialog
                    resident={resident}
                    today={props.today}
                    onClose={() => setDialog(null)}
                />
            )}
            {dialog === 'assignment' && (
                <AssignmentDialog
                    resident={resident}
                    staff={props.options.staff}
                    physicians={props.options.physicians}
                    beds={props.options.beds}
                    onClose={() => setDialog(null)}
                />
            )}
        </>
    );
}

function Confidential() {
    return (
        <span className="inline-flex items-center gap-1 text-muted-foreground">
            <Lock className="size-3.5" /> Confidencial
        </span>
    );
}

function Field({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="flex flex-col gap-0.5 py-2 sm:flex-row sm:justify-between sm:gap-4">
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium sm:text-right">
                {children ?? '—'}
            </dd>
        </div>
    );
}

function Summary({ resident, progress, can, appointments }: Props) {
    return (
        <div className="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Datos generales</CardTitle>
                </CardHeader>
                <CardContent>
                    <dl className="divide-y">
                        <Field label="Tipo de ingreso">
                            {resident.admission_type}
                        </Field>
                        <Field label="Terapeuta asignado">
                            {resident.therapist}
                        </Field>
                        <Field label="Médico responsable">
                            {resident.physician}
                        </Field>
                        <Field label="Cuota de recuperación">
                            {resident.monthly_fee !== null
                                ? `${formatMoney(resident.monthly_fee)} mensuales`
                                : null}
                        </Field>
                        <Field label="Familiares designados">
                            {resident.family.length > 0 ? (
                                <span className="grid gap-0.5">
                                    {resident.family.map((f, i) => (
                                        <span key={i}>
                                            {[f.relationship, f.name, f.phone]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    ))}
                                </span>
                            ) : null}
                        </Field>
                        <Field label="Salida programada">
                            {resident.planned_discharge_date
                                ? formatDate(resident.planned_discharge_date)
                                : null}
                        </Field>
                        <Field label="Fecha de nacimiento">
                            {resident.birth_date
                                ? formatDate(resident.birth_date)
                                : null}
                        </Field>
                        <Field label="Sexo">{sexLabel(resident.sex)}</Field>
                        <Field label="CURP">
                            {resident.curp && (
                                <span className="font-mono">
                                    {resident.curp}
                                </span>
                            )}
                        </Field>
                        <Field label="Teléfono">{resident.phone}</Field>
                        <Field label="Correo electrónico">
                            {resident.email}
                        </Field>
                        <Field label="Domicilio">{resident.address}</Field>
                        <Field label="Sustancia principal">
                            {can.viewClinical ? (
                                (resident.primary_substance ?? '—')
                            ) : (
                                <Confidential />
                            )}
                        </Field>
                    </dl>
                    <div className="mt-3 grid gap-1">
                        <p className="text-sm text-muted-foreground">
                            Motivo de ingreso y observaciones
                        </p>
                        <p className="text-sm whitespace-pre-line">
                            {can.viewClinical ? (
                                (resident.admission_reason ?? '—')
                            ) : (
                                <Confidential />
                            )}
                        </p>
                    </div>
                    {resident.discharge_date && (
                        <div className="mt-4 rounded-lg border bg-muted/40 p-3 text-sm">
                            <p className="font-medium">
                                {resident.status_label} el{' '}
                                {formatDate(resident.discharge_date)}
                            </p>
                            {resident.discharge_reason && (
                                <p className="text-muted-foreground">
                                    {resident.discharge_reason}
                                </p>
                            )}
                        </div>
                    )}
                </CardContent>
            </Card>

            <div className="grid content-start gap-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Avance del programa</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="grid gap-2">
                            <div className="flex items-baseline justify-between">
                                <span className="text-sm text-muted-foreground">
                                    Semana {progress.week} de {progress.weeks}
                                </span>
                                <span className="text-sm font-semibold tabular-nums">
                                    {progress.percent}%
                                </span>
                            </div>
                            <div className="h-2 overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full bg-primary"
                                    style={{
                                        width: `${Math.min(100, progress.percent)}%`,
                                    }}
                                />
                            </div>
                        </div>
                        <dl className="divide-y">
                            <Field label="Asistencia a sesiones">
                                {progress.attendance !== null
                                    ? `${progress.attendance}%`
                                    : 'Sin sesiones'}
                            </Field>
                            <Field label="Última atención médica">
                                {progress.last_medical
                                    ? formatDate(progress.last_medical)
                                    : null}
                            </Field>
                        </dl>
                        <p className="text-xs text-muted-foreground">
                            Las notas clínicas detalladas solo las ve el
                            personal asignado. Cada consulta queda en la
                            bitácora.
                        </p>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Próximas sesiones</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {appointments.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Sin sesiones programadas.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {appointments.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex items-center justify-between gap-4 py-2 text-sm"
                                    >
                                        <span>
                                            <span className="font-medium">
                                                {a.type_label}
                                            </span>
                                            {a.therapist && (
                                                <span className="text-muted-foreground">
                                                    {' '}
                                                    · {a.therapist}
                                                </span>
                                            )}
                                        </span>
                                        <span className="whitespace-nowrap tabular-nums">
                                            {formatNextSession(a.scheduled_at)}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

const attendanceTone = {
    asistio: 'success',
    falto: 'danger',
    reprogramada: 'warning',
} as const;

function Sessions({ resident, sessions, can }: Props) {
    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle>Sesiones recientes</CardTitle>
                {can.writeClinical && (
                    <Button size="sm" variant="outline" asChild>
                        <Link
                            href={`/residentes/${resident.id}/sesiones/nueva`}
                        >
                            <Plus /> Registrar sesión
                        </Link>
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                {sessions.length === 0 ? (
                    <EmptyState title="Aún no hay sesiones registradas" />
                ) : (
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Tipo</TableHead>
                                <TableHead>Atendió</TableHead>
                                <TableHead>Asistencia</TableHead>
                                <TableHead>Nota</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {sessions.map((s) => (
                                <TableRow key={s.id}>
                                    <TableCell className="whitespace-nowrap">
                                        {formatDate(s.date, {
                                            day: 'numeric',
                                            month: 'short',
                                        })}
                                        {s.time && (
                                            <span className="text-muted-foreground">
                                                {' '}
                                                · {s.time}
                                            </span>
                                        )}
                                    </TableCell>
                                    <TableCell>{s.type_label}</TableCell>
                                    <TableCell>{s.therapist ?? '—'}</TableCell>
                                    <TableCell>
                                        <StatusBadge
                                            tone={
                                                attendanceTone[
                                                    s.attendance as keyof typeof attendanceTone
                                                ] ?? 'neutral'
                                            }
                                        >
                                            {s.attendance_label}
                                        </StatusBadge>
                                    </TableCell>
                                    <TableCell>
                                        {s.can_view_note ? (
                                            <Link
                                                href={`/residentes/${resident.id}/sesiones/${s.id}`}
                                                className="text-sm font-medium text-primary hover:underline"
                                            >
                                                Ver nota
                                            </Link>
                                        ) : (
                                            <span className="text-sm">
                                                <Confidential />
                                            </span>
                                        )}
                                    </TableCell>
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                )}
            </CardContent>
        </Card>
    );
}

function Consents({ resident, consents, can }: Props) {
    return (
        <Card>
            <CardHeader>
                <CardTitle>Consentimientos y aviso de privacidad</CardTitle>
            </CardHeader>
            <CardContent>
                {consents.length === 0 ? (
                    <EmptyState title="Sin consentimientos registrados" />
                ) : (
                    <ul className="divide-y">
                        {consents.map((c) => {
                            const [tone, label] = c.revoked_at
                                ? (['danger', 'Revocado'] as const)
                                : !c.granted
                                  ? (['neutral', 'No otorgado'] as const)
                                  : c.partial
                                    ? (['warning', 'Parcial'] as const)
                                    : c.type === 'privacy_notice'
                                      ? (['success', 'Vigente'] as const)
                                      : (['success', 'Otorgado'] as const);

                            return (
                                <li
                                    key={c.id}
                                    className="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between"
                                >
                                    <div className="min-w-0 space-y-0.5">
                                        <p className="font-medium">
                                            {c.label}
                                            {c.type === 'privacy_notice' &&
                                                c.notice_version &&
                                                `, versión ${c.notice_version}`}
                                        </p>
                                        {c.detail && (
                                            <p className="text-sm text-muted-foreground">
                                                {c.detail}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-2">
                                        {c.has_signature &&
                                            can.viewSignature && (
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <a
                                                        href={`/residentes/${resident.id}/consentimientos/${c.id}/firma`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <FileSignature /> Ver
                                                        firma
                                                    </a>
                                                </Button>
                                            )}
                                        <StatusBadge tone={tone}>
                                            {label}
                                        </StatusBadge>
                                    </div>
                                </li>
                            );
                        })}
                    </ul>
                )}
            </CardContent>
        </Card>
    );
}

ResidentesShow.layout = {
    breadcrumbs: [
        { title: 'Residentes', href: '/residentes' },
        { title: 'Expediente', href: '#' },
    ],
};
