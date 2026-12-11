import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    ArrowLeft,
    Camera,
    FileCheck,
    FileText,
    FlaskConical,
    MapPin,
    Plus,
    Receipt,
    Stethoscope,
    Users,
    Wallet,
} from 'lucide-react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { PhotoSlot } from '@/components/residentes/photo-slot';
import StatusBadge from '@/components/status-badge';
import type { StatusTone } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime, formatMoney } from '@/lib/format';

type Option = { value: string; label: string };
type Photo = {
    id: number;
    slot: string;
    label: string;
    description: string | null;
    url: string;
    is_pdf: boolean;
};
type Family = {
    name: string;
    relationship: string | null;
    phone: string | null;
};
type Requirement = {
    id: number;
    name: string;
    instructions: string | null;
    required: boolean;
    photos_required: number;
    status: string;
    status_label: string;
    delivered_at: string | null;
    received_by: string | null;
    notes: string | null;
    photos: Photo[];
};
type Appointment = {
    id: number;
    type: string;
    type_label: string;
    sequence_label: string | null;
    scheduled_at: string;
    date: string;
    time: string;
    status: string;
    status_label: string;
    overdue: boolean;
    physician: string | null;
};
type Test = {
    id: number;
    scheduled_date: string;
    status: string;
    status_label: string;
    overdue: boolean;
    requested_by: string | null;
    performed_at: string | null;
    recorded_by: string | null;
    result: string | null;
    result_label: string | null;
    substances: string[];
    notes: string | null;
    has_photo: boolean;
};
type Outing = {
    id: number;
    type: string;
    type_label: string;
    scheduled_at: string;
    date: string;
    time: string;
    place: string | null;
    description: string | null;
    companion: string | null;
    expected_return_at: string | null;
    return_date: string | null;
    return_time: string | null;
    notice_days: number;
    status: string;
    status_label: string;
    departed_at: string | null;
    returned_at: string | null;
};
type Charge = {
    id: number;
    kind_label: string;
    concept: string;
    amount: string;
    status: string;
    status_label: string;
    charged_at: string;
    paid_at: string | null;
    method_label: string | null;
    reference: string | null;
    waive_reason: string | null;
    receipt_id: number | null;
    receipt_folio: string | null;
    movement_id: number | null;
    has_voucher: boolean;
};

type Props = {
    resident: {
        id: number;
        folio: string;
        full_name: string;
        is_active: boolean;
        admission_date: string;
        planned_discharge_date: string | null;
        physician: string | null;
        family: Family[];
    };
    requirements: Requirement[];
    photos: Photo[];
    photoSlots: Option[];
    appointments: Appointment[];
    tests: Test[];
    outings: Outing[];
    charges: Charge[];
    balance: string | null;
    options: {
        outingTypes: Option[];
        substances: string[];
        methods: Option[];
        medicalTypes: Option[];
    };
    can: {
        manage: boolean;
        docs: boolean;
        medical: boolean;
        toxicology: boolean;
        finance: boolean;
        pay: boolean;
    };
    today: string;
};

const requirementTone: Record<string, StatusTone> = {
    entregado: 'success',
    pendiente: 'warning',
    no_aplica: 'neutral',
};
const appointmentTone: Record<string, StatusTone> = {
    pendiente: 'info',
    realizada: 'success',
    falto: 'danger',
    reprogramada: 'warning',
    cancelada: 'neutral',
};
const outingTone: Record<string, StatusTone> = {
    pendiente: 'info',
    fuera: 'warning',
    realizado: 'success',
    cancelado: 'neutral',
};
const chargeTone: Record<string, StatusTone> = {
    pendiente: 'warning',
    pagado: 'success',
    condonado: 'neutral',
};

type DialogState =
    | { kind: 'requirement'; item: Requirement }
    | { kind: 'photo' }
    | { kind: 'family' }
    | { kind: 'appointment' }
    | { kind: 'move'; item: Appointment }
    | { kind: 'test' }
    | { kind: 'result'; item: Test }
    | { kind: 'outing'; item: Outing | null }
    | { kind: 'pay'; item: Charge }
    | { kind: 'adjust'; item: Charge }
    | null;

/** Ingreso y agenda del residente. */
export default function ResidentesIngreso(props: Props) {
    const { resident, can } = props;
    const base = `/residentes/${resident.id}/ingreso`;
    const [dialog, setDialog] = useState<DialogState>(null);
    const close = () => setDialog(null);

    const act = (url: string, data: Record<string, string>) =>
        router.post(url, data, { preserveScroll: true });

    const pendingDocs = props.requirements.filter(
        (r) => r.status === 'pendiente',
    ).length;

    return (
        <>
            <Head title={`Ingreso · ${resident.folio}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`Folio ${resident.folio}`}
                    title={resident.full_name}
                    description={`Ingreso ${formatDate(resident.admission_date)}${resident.planned_discharge_date ? ` · Salida programada ${formatDate(resident.planned_discharge_date)}` : ''}`}
                    actions={
                        <Button variant="outline" asChild>
                            <Link href={`/residentes/${resident.id}`}>
                                <ArrowLeft /> Expediente
                            </Link>
                        </Button>
                    }
                />

                <div className="grid gap-6 xl:grid-cols-2">
                    {/* Requisitos */}
                    <Section
                        icon={FileCheck}
                        title="Requisitos de ingreso"
                        description={
                            pendingDocs > 0
                                ? `Documentación incompleta: ${pendingDocs} pendiente(s).`
                                : 'Documentación completa.'
                        }
                    >
                        {props.requirements.length === 0 ? (
                            <Empty>Sin requisitos registrados.</Empty>
                        ) : (
                            <ul className="divide-y">
                                {props.requirements.map((r) => (
                                    <li
                                        key={r.id}
                                        className="flex flex-wrap items-start justify-between gap-3 py-3"
                                    >
                                        <div className="grid gap-1">
                                            <p className="font-medium">
                                                {r.name}{' '}
                                                <StatusBadge
                                                    tone={
                                                        requirementTone[
                                                            r.status
                                                        ]
                                                    }
                                                >
                                                    {r.status_label}
                                                </StatusBadge>
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                {r.delivered_at
                                                    ? `Entregado el ${formatDate(r.delivered_at)}${r.received_by ? ` · recibió ${r.received_by}` : ''}`
                                                    : r.instructions}
                                                {r.notes && ` · ${r.notes}`}
                                            </p>
                                            {r.photos.length > 0 && (
                                                <Thumbs photos={r.photos} />
                                            )}
                                        </div>
                                        {can.manage && (
                                            <Button
                                                size="sm"
                                                variant="outline"
                                                onClick={() =>
                                                    setDialog({
                                                        kind: 'requirement',
                                                        item: r,
                                                    })
                                                }
                                            >
                                                {r.status === 'entregado'
                                                    ? 'Editar'
                                                    : 'Registrar entrega'}
                                            </Button>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>

                    {/* Fotografías */}
                    <Section
                        icon={Camera}
                        title="Fotografías de ingreso"
                        action={
                            can.manage && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setDialog({ kind: 'photo' })}
                                >
                                    <Plus /> Agregar foto
                                </Button>
                            )
                        }
                    >
                        {!can.docs ? (
                            <Empty>
                                Solo las ve Administración y el personal clínico
                                asignado.
                            </Empty>
                        ) : props.photos.length === 0 ? (
                            <Empty>Sin fotografías.</Empty>
                        ) : (
                            <div className="grid grid-cols-3 gap-3 sm:grid-cols-4">
                                {props.photos.map((p) => (
                                    <a
                                        key={p.id}
                                        href={p.url}
                                        target="_blank"
                                        rel="noreferrer"
                                        className="grid gap-1 text-xs"
                                    >
                                        <img
                                            src={p.url}
                                            alt={p.label}
                                            className="aspect-[3/4] w-full rounded-md border object-cover"
                                        />
                                        <span className="text-muted-foreground">
                                            {p.label}
                                            {p.description &&
                                                ` · ${p.description}`}
                                        </span>
                                    </a>
                                ))}
                            </div>
                        )}
                    </Section>

                    {/* Familiares */}
                    <Section
                        icon={Users}
                        title="Familiares designados"
                        action={
                            can.manage && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        setDialog({ kind: 'family' })
                                    }
                                >
                                    Editar
                                </Button>
                            )
                        }
                    >
                        {resident.family.length === 0 ? (
                            <Empty>Sin familiares designados.</Empty>
                        ) : (
                            <ul className="divide-y text-sm">
                                {resident.family.map((f, i) => (
                                    <li key={i} className="py-2">
                                        <span className="font-medium">
                                            {f.name}
                                        </span>
                                        <span className="text-muted-foreground">
                                            {[f.relationship, f.phone]
                                                .filter(Boolean)
                                                .map((v) => ` · ${v}`)
                                                .join('')}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>

                    {/* Citas médicas */}
                    <Section
                        icon={Stethoscope}
                        title="Valoración médica y seguimientos"
                        description={`Médico responsable: ${resident.physician ?? 'sin asignar'}. Tras la valoración se programan solos el seguimiento a 1 mes y luego a 15 días.`}
                        action={
                            can.medical && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        setDialog({ kind: 'appointment' })
                                    }
                                >
                                    <Plus /> Programar consulta
                                </Button>
                            )
                        }
                    >
                        {props.appointments.length === 0 ? (
                            <Empty>Sin citas médicas.</Empty>
                        ) : (
                            <ul className="divide-y">
                                {props.appointments.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                                    >
                                        <div className="grid gap-0.5">
                                            <span className="font-medium">
                                                {a.sequence_label ??
                                                    a.type_label}{' '}
                                                <StatusBadge
                                                    tone={
                                                        a.overdue
                                                            ? 'danger'
                                                            : appointmentTone[
                                                                  a.status
                                                              ]
                                                    }
                                                >
                                                    {a.overdue
                                                        ? 'Vencida'
                                                        : a.status_label}
                                                </StatusBadge>
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(a.scheduled_at)}
                                                {a.physician &&
                                                    ` · ${a.physician}`}
                                            </span>
                                        </div>
                                        {can.medical &&
                                            a.status === 'pendiente' && (
                                                <div className="flex gap-1">
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setDialog({
                                                                kind: 'move',
                                                                item: a,
                                                            })
                                                        }
                                                    >
                                                        Mover
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        className="text-muted-foreground"
                                                        onClick={() =>
                                                            router.put(
                                                                `${base}/citas/${a.id}`,
                                                                {
                                                                    action: 'cancelar',
                                                                },
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Cancelar
                                                    </Button>
                                                </div>
                                            )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>

                    {/* Toxicológicos */}
                    <Section
                        icon={FlaskConical}
                        title="Examen toxicológico"
                        description="Se repite solo si el médico lo solicita."
                        action={
                            can.toxicology && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() => setDialog({ kind: 'test' })}
                                >
                                    <Plus /> Programar examen
                                </Button>
                            )
                        }
                    >
                        {props.tests.length === 0 ? (
                            <Empty>Sin exámenes programados.</Empty>
                        ) : (
                            <ul className="divide-y">
                                {props.tests.map((t) => (
                                    <li
                                        key={t.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                                    >
                                        <div className="grid gap-0.5">
                                            <span className="font-medium">
                                                {formatDate(t.scheduled_date)}{' '}
                                                <StatusBadge
                                                    tone={
                                                        t.overdue
                                                            ? 'danger'
                                                            : t.status ===
                                                                'realizado'
                                                              ? 'success'
                                                              : t.status ===
                                                                  'pendiente'
                                                                ? 'info'
                                                                : 'neutral'
                                                    }
                                                >
                                                    {t.overdue
                                                        ? 'Vencido'
                                                        : t.status_label}
                                                </StatusBadge>
                                                {t.result_label && (
                                                    <StatusBadge
                                                        className="ml-1"
                                                        tone={
                                                            t.result ===
                                                            'positivo'
                                                                ? 'danger'
                                                                : 'success'
                                                        }
                                                    >
                                                        {t.result_label}
                                                        {t.substances.length >
                                                            0 &&
                                                            `: ${t.substances.join(', ')}`}
                                                    </StatusBadge>
                                                )}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {t.performed_at
                                                    ? `Aplicado el ${formatDate(t.performed_at)}${t.recorded_by ? ` · ${t.recorded_by}` : ''}`
                                                    : t.requested_by &&
                                                      `Solicitó ${t.requested_by}`}
                                                {t.notes && ` · ${t.notes}`}
                                                {t.has_photo && (
                                                    <>
                                                        {' · '}
                                                        <a
                                                            className="underline"
                                                            href={`${base}/toxicologicos/${t.id}/foto`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            Ver resultado
                                                        </a>
                                                    </>
                                                )}
                                            </span>
                                        </div>
                                        {can.toxicology &&
                                            t.status === 'pendiente' && (
                                                <div className="flex gap-1">
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            setDialog({
                                                                kind: 'result',
                                                                item: t,
                                                            })
                                                        }
                                                    >
                                                        Registrar resultado
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        className="text-muted-foreground"
                                                        onClick={() =>
                                                            act(
                                                                `${base}/toxicologicos/${t.id}/cancelar`,
                                                                {},
                                                            )
                                                        }
                                                    >
                                                        Cancelar
                                                    </Button>
                                                </div>
                                            )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>

                    {/* Asuntos externos */}
                    <Section
                        icon={MapPin}
                        title="Asuntos externos"
                        description="El sistema avisa 1 o 2 días antes y el mismo día."
                        action={
                            can.manage && (
                                <Button
                                    size="sm"
                                    variant="outline"
                                    onClick={() =>
                                        setDialog({
                                            kind: 'outing',
                                            item: null,
                                        })
                                    }
                                >
                                    <Plus /> Nuevo asunto
                                </Button>
                            )
                        }
                    >
                        {props.outings.length === 0 ? (
                            <Empty>Sin asuntos externos.</Empty>
                        ) : (
                            <ul className="divide-y">
                                {props.outings.map((o) => (
                                    <li
                                        key={o.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                                    >
                                        <div className="grid gap-0.5">
                                            <span className="font-medium">
                                                {o.type_label}
                                                {o.place &&
                                                    ` · ${o.place}`}{' '}
                                                <StatusBadge
                                                    tone={outingTone[o.status]}
                                                >
                                                    {o.status_label}
                                                </StatusBadge>
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {formatDateTime(o.scheduled_at)}
                                                {o.expected_return_at &&
                                                    ` · regreso ${formatDateTime(o.expected_return_at)}`}
                                                {o.companion &&
                                                    ` · acompaña ${o.companion}`}
                                                {` · aviso ${o.notice_days} día(s) antes`}
                                            </span>
                                            {o.description && (
                                                <span className="text-xs">
                                                    {o.description}
                                                </span>
                                            )}
                                        </div>
                                        {can.manage &&
                                            ['pendiente', 'fuera'].includes(
                                                o.status,
                                            ) && (
                                                <div className="flex flex-wrap gap-1">
                                                    {o.status ===
                                                        'pendiente' && (
                                                        <Button
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() =>
                                                                act(
                                                                    `${base}/asuntos/${o.id}/estado`,
                                                                    {
                                                                        action: 'salida',
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Registrar salida
                                                        </Button>
                                                    )}
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            act(
                                                                `${base}/asuntos/${o.id}/estado`,
                                                                {
                                                                    action: 'regreso',
                                                                },
                                                            )
                                                        }
                                                    >
                                                        Registrar regreso
                                                    </Button>
                                                    <Button
                                                        size="sm"
                                                        variant="ghost"
                                                        onClick={() =>
                                                            setDialog({
                                                                kind: 'outing',
                                                                item: o,
                                                            })
                                                        }
                                                    >
                                                        Editar
                                                    </Button>
                                                    {o.status ===
                                                        'pendiente' && (
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            className="text-muted-foreground"
                                                            onClick={() =>
                                                                act(
                                                                    `${base}/asuntos/${o.id}/estado`,
                                                                    {
                                                                        action: 'cancelar',
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            Cancelar
                                                        </Button>
                                                    )}
                                                </div>
                                            )}
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                </div>

                {/* Cargos */}
                {can.finance && (
                    <Section
                        icon={Wallet}
                        title="Consultas y exámenes por pagar"
                        description={`Saldo pendiente de la familia: ${formatMoney(props.balance ?? 0)}. Todo pago genera su recibo.`}
                    >
                        {props.charges.length === 0 ? (
                            <Empty>Sin cargos.</Empty>
                        ) : (
                            <ul className="divide-y">
                                {props.charges.map((c) => (
                                    <li
                                        key={c.id}
                                        className="flex flex-wrap items-center justify-between gap-3 py-3 text-sm"
                                    >
                                        <div className="grid gap-0.5">
                                            <span className="font-medium">
                                                {c.kind_label} ·{' '}
                                                {formatMoney(c.amount)}{' '}
                                                <StatusBadge
                                                    tone={chargeTone[c.status]}
                                                >
                                                    {c.status_label}
                                                </StatusBadge>
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {`Del ${formatDate(c.charged_at)}`}
                                                {c.paid_at &&
                                                    ` · pagado el ${formatDate(c.paid_at)} (${c.method_label}${c.reference ? `, ref. ${c.reference}` : ''})`}
                                                {c.waive_reason &&
                                                    ` · ${c.waive_reason}`}
                                            </span>
                                        </div>
                                        <div className="flex flex-wrap gap-1">
                                            {c.receipt_id && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={`/finanzas/recibos/${c.receipt_id}/pdf`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                    >
                                                        <Receipt /> Recibo{' '}
                                                        {c.receipt_folio}
                                                    </a>
                                                </Button>
                                            )}
                                            {c.has_voucher && c.movement_id && (
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    asChild
                                                >
                                                    <a
                                                        href={`/finanzas/movimientos/${c.movement_id}/comprobante`}
                                                    >
                                                        <FileText /> Comprobante
                                                    </a>
                                                </Button>
                                            )}
                                            {can.pay &&
                                                c.status === 'pendiente' && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                setDialog({
                                                                    kind: 'pay',
                                                                    item: c,
                                                                })
                                                            }
                                                        >
                                                            Registrar pago
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                setDialog({
                                                                    kind: 'adjust',
                                                                    item: c,
                                                                })
                                                            }
                                                        >
                                                            Ajustar
                                                        </Button>
                                                    </>
                                                )}
                                        </div>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Section>
                )}
            </div>

            {dialog?.kind === 'requirement' && (
                <RequirementDialog
                    url={`${base}/requisitos/${dialog.item.id}`}
                    item={dialog.item}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'photo' && (
                <PhotoDialog
                    url={`${base}/fotos`}
                    slots={props.photoSlots}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'family' && (
                <FamilyDialog
                    url={`${base}/familiares`}
                    family={resident.family}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'appointment' && (
                <AppointmentDialog
                    url={`${base}/citas`}
                    types={props.options.medicalTypes}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'move' && (
                <MoveDialog
                    url={`${base}/citas/${dialog.item.id}`}
                    item={dialog.item}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'test' && (
                <TestDialog
                    url={`${base}/toxicologicos`}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'result' && (
                <ResultDialog
                    url={`${base}/toxicologicos/${dialog.item.id}/resultado`}
                    substances={props.options.substances}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'outing' && (
                <OutingDialog
                    url={
                        dialog.item
                            ? `${base}/asuntos/${dialog.item.id}`
                            : `${base}/asuntos`
                    }
                    item={dialog.item}
                    types={props.options.outingTypes}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'pay' && (
                <PayDialog
                    url={`${base}/cargos/${dialog.item.id}/pago`}
                    item={dialog.item}
                    methods={props.options.methods}
                    payer={resident.family[0]?.name ?? ''}
                    today={props.today}
                    onClose={close}
                />
            )}
            {dialog?.kind === 'adjust' && (
                <AdjustDialog
                    url={`${base}/cargos/${dialog.item.id}`}
                    item={dialog.item}
                    onClose={close}
                />
            )}
        </>
    );
}

function Section({
    icon: Icon,
    title,
    description,
    action,
    children,
}: {
    icon: typeof FileCheck;
    title: string;
    description?: string;
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <Card>
            <CardHeader className="flex-row items-start justify-between gap-3">
                <div className="grid gap-1">
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Icon className="size-4" /> {title}
                    </CardTitle>
                    {description && (
                        <CardDescription>{description}</CardDescription>
                    )}
                </div>
                {action}
            </CardHeader>
            <CardContent>{children}</CardContent>
        </Card>
    );
}

function Empty({ children }: { children: ReactNode }) {
    return <p className="text-sm text-muted-foreground">{children}</p>;
}

function Thumbs({ photos }: { photos: Photo[] }) {
    return (
        <div className="flex flex-wrap gap-2">
            {photos.map((p) =>
                p.is_pdf ? (
                    <a
                        key={p.id}
                        href={p.url}
                        target="_blank"
                        rel="noreferrer"
                        className="flex h-16 w-12 items-center justify-center rounded border text-muted-foreground"
                        title="Abrir PDF"
                    >
                        <FileText className="size-5" />
                    </a>
                ) : (
                    <a key={p.id} href={p.url} target="_blank" rel="noreferrer">
                        <img
                            src={p.url}
                            alt={p.label}
                            className="h-16 w-12 rounded border object-cover"
                        />
                    </a>
                ),
            )}
        </div>
    );
}

/** Diálogo con formulario: título, cuerpo y botones de guardar / cancelar. */
function FormDialog({
    title,
    description,
    onClose,
    onSubmit,
    processing,
    submitLabel = 'Guardar',
    children,
}: {
    title: string;
    description?: string;
    onClose: () => void;
    onSubmit: (e: FormEvent) => void;
    processing: boolean;
    submitLabel?: string;
    children: ReactNode;
}) {
    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto">
                <form onSubmit={onSubmit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>{title}</DialogTitle>
                        {description && (
                            <DialogDescription>{description}</DialogDescription>
                        )}
                    </DialogHeader>
                    {children}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {submitLabel}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

const opts = (onClose: () => void) => ({
    preserveScroll: true,
    onSuccess: onClose,
});

function RequirementDialog({
    url,
    item,
    onClose,
}: {
    url: string;
    item: Requirement;
    onClose: () => void;
}) {
    const missing = Math.max(0, item.photos_required - item.photos.length);
    const { data, setData, post, processing, errors, transform } = useForm({
        status: item.status === 'pendiente' ? 'entregado' : item.status,
        notes: item.notes ?? '',
        photos: Array.from(
            { length: Math.max(1, missing) },
            () => null,
        ) as (File | null)[],
    });

    transform((d) => ({
        ...d,
        photos: d.photos.filter((f): f is File => !!f),
    }));

    return (
        <FormDialog
            title={item.name}
            description={item.instructions ?? undefined}
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                post(url, { ...opts(onClose), forceFormData: true });
            }}
        >
            <FormField label="Estado" htmlFor="rq_status" error={errors.status}>
                <NativeSelect
                    id="rq_status"
                    value={data.status}
                    onChange={(e) => setData('status', e.target.value)}
                >
                    <option value="entregado">Entregado</option>
                    <option value="pendiente">Pendiente</option>
                    <option value="no_aplica">No aplica</option>
                </NativeSelect>
            </FormField>
            {data.status === 'entregado' && (
                <div className="grid gap-2">
                    <p className="text-sm">
                        {missing > 0
                            ? `Faltan ${missing} foto(s) del documento.`
                            : 'Ya tiene sus fotos; puedes agregar otra.'}
                    </p>
                    <div className="grid grid-cols-3 gap-3">
                        {data.photos.map((f, n) => (
                            <PhotoSlot
                                key={n}
                                allowPdf
                                label={`Foto ${item.photos.length + n + 1}`}
                                file={f}
                                onChange={(file) =>
                                    setData(
                                        'photos',
                                        data.photos.map((old, j) =>
                                            j === n ? file : old,
                                        ),
                                    )
                                }
                            />
                        ))}
                    </div>
                    <InputError message={errors.photos} />
                </div>
            )}
            <FormField label="Nota" htmlFor="rq_notes" error={errors.notes}>
                <Input
                    id="rq_notes"
                    value={data.notes}
                    onChange={(e) => setData('notes', e.target.value)}
                />
            </FormField>
        </FormDialog>
    );
}

function PhotoDialog({
    url,
    slots,
    onClose,
}: {
    url: string;
    slots: Option[];
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors, transform } = useForm({
        slot: slots[0]?.value ?? 'rostro',
        file: null as File | null,
        description: '',
    });

    transform((d) => ({
        slot: d.slot,
        description: d.description,
        files: d.file ? [d.file] : [],
    }));

    return (
        <FormDialog
            title="Agregar fotografía"
            description="Si ya había una de ese tipo, la nueva la sustituye (salvo señas particulares)."
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                post(url, { ...opts(onClose), forceFormData: true });
            }}
        >
            <FormField label="Tipo" htmlFor="ph_slot" error={errors.slot}>
                <NativeSelect
                    id="ph_slot"
                    value={data.slot}
                    onChange={(e) => setData('slot', e.target.value)}
                >
                    {slots.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </NativeSelect>
            </FormField>
            <PhotoSlot
                className="w-40"
                label="Foto"
                file={data.file}
                onChange={(f) => setData('file', f)}
            />
            <InputError
                message={
                    (errors as Record<string, string>)['files'] ??
                    (errors as Record<string, string>)['files.0']
                }
            />
            {data.slot === 'senas' && (
                <FormField
                    label="Descripción"
                    htmlFor="ph_desc"
                    error={errors.description}
                >
                    <Input
                        id="ph_desc"
                        value={data.description}
                        onChange={(e) => setData('description', e.target.value)}
                    />
                </FormField>
            )}
        </FormDialog>
    );
}

function FamilyDialog({
    url,
    family,
    onClose,
}: {
    url: string;
    family: Family[];
    onClose: () => void;
}) {
    const { data, setData, put, processing, errors } = useForm({
        family: family.map((f) => ({
            name: f.name,
            relationship: f.relationship ?? '',
            phone: f.phone ?? '',
        })),
    });
    const err = errors as Record<string, string>;
    const update = (i: number, key: string, value: string) =>
        setData(
            'family',
            data.family.map((m, j) => (j === i ? { ...m, [key]: value } : m)),
        );

    return (
        <FormDialog
            title="Familiares designados"
            description="Hasta 3."
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                put(url, opts(onClose));
            }}
        >
            {data.family.map((f, i) => (
                <div key={i} className="grid gap-2 rounded-lg border p-3">
                    <Input
                        aria-label="Nombre"
                        placeholder="Nombre completo"
                        value={f.name}
                        onChange={(e) => update(i, 'name', e.target.value)}
                    />
                    <InputError message={err[`family.${i}.name`]} />
                    <div className="grid grid-cols-2 gap-2">
                        <Input
                            aria-label="Parentesco"
                            placeholder="Parentesco"
                            value={f.relationship}
                            onChange={(e) =>
                                update(i, 'relationship', e.target.value)
                            }
                        />
                        <Input
                            aria-label="Teléfono"
                            placeholder="Teléfono"
                            type="tel"
                            value={f.phone}
                            onChange={(e) => update(i, 'phone', e.target.value)}
                        />
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        variant="ghost"
                        className="justify-self-start text-muted-foreground"
                        onClick={() =>
                            setData(
                                'family',
                                data.family.filter((_, j) => j !== i),
                            )
                        }
                    >
                        Quitar
                    </Button>
                </div>
            ))}
            <InputError message={errors.family} />
            {data.family.length < 3 && (
                <Button
                    type="button"
                    variant="outline"
                    onClick={() =>
                        setData('family', [
                            ...data.family,
                            { name: '', relationship: '', phone: '' },
                        ])
                    }
                >
                    <Plus /> Agregar familiar
                </Button>
            )}
        </FormDialog>
    );
}

function AppointmentDialog({
    url,
    types,
    today,
    onClose,
}: {
    url: string;
    types: Option[];
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        type: 'consulta_medica',
        date: today,
        time: '09:00',
    });

    return (
        <FormDialog
            title="Programar consulta médica"
            description="Un seguimiento adicional lo decide el médico."
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                post(url, opts(onClose));
            }}
        >
            <FormField label="Tipo" htmlFor="ap_type" error={errors.type}>
                <NativeSelect
                    id="ap_type"
                    value={data.type}
                    onChange={(e) => setData('type', e.target.value)}
                >
                    {types.map((t) => (
                        <option key={t.value} value={t.value}>
                            {t.label}
                        </option>
                    ))}
                </NativeSelect>
            </FormField>
            <DateTimeFields
                data={data}
                setData={(k, v) => setData(k, v)}
                errors={errors}
                min={today}
            />
        </FormDialog>
    );
}

function DateTimeFields({
    data,
    setData,
    errors,
    min,
}: {
    data: { date: string; time: string };
    setData: (key: 'date' | 'time', value: string) => void;
    errors: Partial<Record<'date' | 'time', string>>;
    min?: string;
}) {
    return (
        <div className="grid grid-cols-2 gap-3">
            <FormField
                label="Fecha"
                htmlFor="dt_date"
                required
                error={errors.date}
            >
                <Input
                    id="dt_date"
                    type="date"
                    min={min}
                    value={data.date}
                    onChange={(e) => setData('date', e.target.value)}
                />
            </FormField>
            <FormField label="Hora" htmlFor="dt_time" error={errors.time}>
                <Input
                    id="dt_time"
                    type="time"
                    value={data.time}
                    onChange={(e) => setData('time', e.target.value)}
                />
            </FormField>
        </div>
    );
}

function MoveDialog({
    url,
    item,
    today,
    onClose,
}: {
    url: string;
    item: Appointment;
    today: string;
    onClose: () => void;
}) {
    const { data, setData, put, processing, errors } = useForm({
        action: 'mover',
        date: item.date < today ? today : item.date,
        time: item.time,
    });

    return (
        <FormDialog
            title="Mover cita médica"
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                put(url, opts(onClose));
            }}
        >
            <DateTimeFields
                data={data}
                setData={(k, v) => setData(k, v)}
                errors={errors}
                min={today}
            />
        </FormDialog>
    );
}

function TestDialog({
    url,
    today,
    onClose,
}: {
    url: string;
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        scheduled_date: today,
    });

    return (
        <FormDialog
            title="Programar examen toxicológico"
            description="El sistema avisa el día programado."
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                post(url, opts(onClose));
            }}
        >
            <FormField
                label="Fecha"
                htmlFor="tx_date"
                required
                error={errors.scheduled_date}
            >
                <Input
                    id="tx_date"
                    type="date"
                    min={today}
                    value={data.scheduled_date}
                    onChange={(e) => setData('scheduled_date', e.target.value)}
                />
            </FormField>
        </FormDialog>
    );
}

function ResultDialog({
    url,
    substances,
    today,
    onClose,
}: {
    url: string;
    substances: string[];
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        result: 'negativo',
        performed_at: today,
        substances: [] as string[],
        notes: '',
        photo: null as File | null,
    });

    return (
        <FormDialog
            title="Resultado del examen toxicológico"
            description="Dato de salud: solo lo ve el personal autorizado."
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                post(url, { ...opts(onClose), forceFormData: true });
            }}
        >
            <div className="grid grid-cols-2 gap-3">
                <FormField
                    label="Resultado"
                    htmlFor="rs_result"
                    error={errors.result}
                >
                    <NativeSelect
                        id="rs_result"
                        value={data.result}
                        onChange={(e) => setData('result', e.target.value)}
                    >
                        <option value="negativo">Negativo</option>
                        <option value="positivo">Positivo</option>
                    </NativeSelect>
                </FormField>
                <FormField
                    label="Fecha de aplicación"
                    htmlFor="rs_date"
                    error={errors.performed_at}
                >
                    <Input
                        id="rs_date"
                        type="date"
                        max={today}
                        value={data.performed_at}
                        onChange={(e) =>
                            setData('performed_at', e.target.value)
                        }
                    />
                </FormField>
            </div>
            {data.result === 'positivo' && (
                <fieldset className="grid gap-2">
                    <legend className="mb-1 text-sm font-medium">
                        Sustancias positivas
                    </legend>
                    {substances.map((s) => (
                        <label
                            key={s}
                            className="flex items-center gap-2 text-sm"
                        >
                            <Checkbox
                                checked={data.substances.includes(s)}
                                onCheckedChange={(v) =>
                                    setData(
                                        'substances',
                                        v === true
                                            ? [...data.substances, s]
                                            : data.substances.filter(
                                                  (x) => x !== s,
                                              ),
                                    )
                                }
                            />
                            {s}
                        </label>
                    ))}
                    <InputError message={errors.substances} />
                </fieldset>
            )}
            <FormField label="Notas" htmlFor="rs_notes" error={errors.notes}>
                <Textarea
                    id="rs_notes"
                    value={data.notes}
                    onChange={(e) => setData('notes', e.target.value)}
                />
            </FormField>
            <PhotoSlot
                className="w-40"
                allowPdf
                label="Foto del resultado (opcional)"
                file={data.photo}
                onChange={(f) => setData('photo', f)}
            />
            <InputError message={errors.photo} />
        </FormDialog>
    );
}

function OutingDialog({
    url,
    item,
    types,
    today,
    onClose,
}: {
    url: string;
    item: Outing | null;
    types: Option[];
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        type: item?.type ?? types[0]?.value ?? 'otro',
        date: item?.date ?? today,
        time: item?.time ?? '09:00',
        place: item?.place ?? '',
        description: item?.description ?? '',
        companion: item?.companion ?? '',
        return_date: item?.return_date ?? '',
        return_time: item?.return_time ?? '',
        notice_days: String(item?.notice_days ?? 2),
    });

    return (
        <FormDialog
            title={item ? 'Editar asunto externo' : 'Nuevo asunto externo'}
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();

                if (item) {
                    put(url, opts(onClose));
                } else {
                    post(url, opts(onClose));
                }
            }}
        >
            <div className="grid grid-cols-2 gap-3">
                <FormField label="Tipo" htmlFor="ou_type" error={errors.type}>
                    <NativeSelect
                        id="ou_type"
                        value={data.type}
                        onChange={(e) => setData('type', e.target.value)}
                    >
                        {types.map((t) => (
                            <option key={t.value} value={t.value}>
                                {t.label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField
                    label="Avisar"
                    htmlFor="ou_notice"
                    error={errors.notice_days}
                >
                    <NativeSelect
                        id="ou_notice"
                        value={data.notice_days}
                        onChange={(e) => setData('notice_days', e.target.value)}
                    >
                        <option value="1">1 día antes</option>
                        <option value="2">2 días antes</option>
                    </NativeSelect>
                </FormField>
            </div>
            <DateTimeFields
                data={data}
                setData={(k, v) => setData(k, v)}
                errors={errors}
                min={item ? undefined : today}
            />
            <FormField label="Lugar" htmlFor="ou_place" error={errors.place}>
                <Input
                    id="ou_place"
                    value={data.place}
                    onChange={(e) => setData('place', e.target.value)}
                />
            </FormField>
            <FormField
                label="Quién lo acompaña"
                htmlFor="ou_companion"
                error={errors.companion}
            >
                <Input
                    id="ou_companion"
                    value={data.companion}
                    onChange={(e) => setData('companion', e.target.value)}
                />
            </FormField>
            <div className="grid grid-cols-2 gap-3">
                <FormField
                    label="Regreso esperado"
                    htmlFor="ou_rdate"
                    error={errors.return_date}
                >
                    <Input
                        id="ou_rdate"
                        type="date"
                        min={data.date}
                        value={data.return_date}
                        onChange={(e) => setData('return_date', e.target.value)}
                    />
                </FormField>
                <FormField
                    label="Hora de regreso"
                    htmlFor="ou_rtime"
                    error={errors.return_time}
                >
                    <Input
                        id="ou_rtime"
                        type="time"
                        value={data.return_time}
                        onChange={(e) => setData('return_time', e.target.value)}
                    />
                </FormField>
            </div>
            <FormField
                label="Descripción"
                htmlFor="ou_desc"
                error={errors.description}
            >
                <Textarea
                    id="ou_desc"
                    value={data.description}
                    onChange={(e) => setData('description', e.target.value)}
                />
            </FormField>
        </FormDialog>
    );
}

function PayDialog({
    url,
    item,
    methods,
    payer,
    today,
    onClose,
}: {
    url: string;
    item: Charge;
    methods: Option[];
    payer: string;
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        method: 'deposito',
        date: today,
        payer,
        reference: '',
        voucher: null as File | null,
    });

    return (
        <FormDialog
            title={`Registrar pago · ${formatMoney(item.amount)}`}
            description={`${item.concept}. Se genera el ingreso en Finanzas y su recibo.`}
            onClose={onClose}
            processing={processing}
            submitLabel="Registrar pago"
            onSubmit={(e) => {
                e.preventDefault();
                post(url, { ...opts(onClose), forceFormData: true });
            }}
        >
            <div className="grid grid-cols-2 gap-3">
                <FormField
                    label="Forma de pago"
                    htmlFor="py_method"
                    error={errors.method}
                >
                    <NativeSelect
                        id="py_method"
                        value={data.method}
                        onChange={(e) => setData('method', e.target.value)}
                    >
                        {methods.map((m) => (
                            <option key={m.value} value={m.value}>
                                {m.label}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField
                    label="Fecha de pago"
                    htmlFor="py_date"
                    error={errors.date}
                >
                    <Input
                        id="py_date"
                        type="date"
                        max={today}
                        value={data.date}
                        onChange={(e) => setData('date', e.target.value)}
                    />
                </FormField>
            </div>
            <FormField
                label="Quién paga"
                htmlFor="py_payer"
                required
                error={errors.payer}
            >
                <Input
                    id="py_payer"
                    value={data.payer}
                    onChange={(e) => setData('payer', e.target.value)}
                />
            </FormField>
            {data.method === 'deposito' && (
                <>
                    <FormField
                        label="Referencia o folio del depósito"
                        htmlFor="py_ref"
                        error={errors.reference}
                    >
                        <Input
                            id="py_ref"
                            value={data.reference}
                            onChange={(e) =>
                                setData('reference', e.target.value)
                            }
                        />
                    </FormField>
                    <PhotoSlot
                        className="w-40"
                        allowPdf
                        required
                        label="Comprobante del depósito"
                        file={data.voucher}
                        onChange={(f) => setData('voucher', f)}
                    />
                    <InputError message={errors.voucher} />
                </>
            )}
        </FormDialog>
    );
}

function AdjustDialog({
    url,
    item,
    onClose,
}: {
    url: string;
    item: Charge;
    onClose: () => void;
}) {
    const { data, setData, put, processing, errors } = useForm({
        action: 'monto',
        amount: item.amount,
        reason: '',
    });

    return (
        <FormDialog
            title="Ajustar cargo"
            description={item.concept}
            onClose={onClose}
            processing={processing}
            onSubmit={(e) => {
                e.preventDefault();
                put(url, opts(onClose));
            }}
        >
            <FormField label="Acción" htmlFor="ad_action" error={errors.action}>
                <NativeSelect
                    id="ad_action"
                    value={data.action}
                    onChange={(e) => setData('action', e.target.value)}
                >
                    <option value="monto">Cambiar el monto</option>
                    <option value="condonar">Condonar (no se cobra)</option>
                </NativeSelect>
            </FormField>
            {data.action === 'monto' ? (
                <FormField
                    label="Monto"
                    htmlFor="ad_amount"
                    error={errors.amount}
                >
                    <Input
                        id="ad_amount"
                        type="number"
                        min={0}
                        step="0.01"
                        value={data.amount}
                        onChange={(e) => setData('amount', e.target.value)}
                    />
                </FormField>
            ) : (
                <FormField
                    label="Motivo"
                    htmlFor="ad_reason"
                    error={errors.reason}
                >
                    <Input
                        id="ad_reason"
                        value={data.reason}
                        onChange={(e) => setData('reason', e.target.value)}
                    />
                </FormField>
            )}
        </FormDialog>
    );
}

ResidentesIngreso.layout = {
    breadcrumbs: [
        { title: 'Residentes', href: '/residentes' },
        { title: 'Ingreso y agenda', href: '#' },
    ],
};
