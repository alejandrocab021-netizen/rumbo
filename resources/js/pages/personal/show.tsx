import { Head, useForm } from '@inertiajs/react';
import type { FormEvent, ReactNode } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import StaffStatusBadge from '@/components/personal/staff-status';
import type { StaffStatus } from '@/components/personal/staff-status';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatDateTime, initials } from '@/lib/format';
import { useCan } from '@/lib/permissions';

type Member = {
    id: number;
    type: 'colaborador' | 'voluntario';
    name: string;
    position: string | null;
    area: string | null;
    activity: string | null;
    monthly_hours: number | null;
    status: StaffStatus;
    status_label: string;
    is_new: boolean;
    phone: string | null;
    email: string | null;
    contract_type: string | null;
    availability: string | null;
    start_date: string | null;
    confidentiality_accepted_at: string | null;
    exit_reason: string | null;
    exit_date: string | null;
    exit_requested_by: string | null;
    exit_requested_at: string | null;
    exit_decided_by: string | null;
    exit_decided_at: string | null;
    account: {
        email: string | null;
        role_label: string;
        active: boolean;
    } | null;
};

function Detail({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="space-y-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm">{children || '—'}</dd>
        </div>
    );
}

export default function PersonalShow({
    member,
    comiteActive,
    isExitRequester,
}: {
    member: Member;
    comiteActive: boolean;
    isExitRequester: boolean;
}) {
    const canManage = useCan('staff.manage');
    const canApprove = useCan('staff.approve-exit');
    const isVolunteer = member.type === 'voluntario';
    const [showExitForm, setShowExitForm] = useState(false);

    const exitForm = useForm({
        exit_reason: '',
        exit_date: new Date().toISOString().slice(0, 10),
    });
    const decision = useForm({ note: '' });

    const requestExit = (e: FormEvent) => {
        e.preventDefault();
        exitForm.post(`/personal/${member.id}/baja`, {
            preserveScroll: true,
            onSuccess: () => setShowExitForm(false),
        });
    };

    const decisionErrors = decision.errors as Record<
        string,
        string | undefined
    >;

    return (
        <>
            <Head title={member.name} />
            <div className="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
                <div className="flex items-center gap-4">
                    <span className="flex size-14 flex-none items-center justify-center rounded-full bg-primary/10 text-lg font-semibold text-primary">
                        {initials(member.name)}
                    </span>
                    <div className="flex-1">
                        <PageHeader
                            eyebrow={isVolunteer ? 'Voluntario' : 'Colaborador'}
                            title={member.name}
                            description={
                                isVolunteer ? member.activity : member.position
                            }
                            actions={
                                <StaffStatusBadge
                                    status={member.status}
                                    label={member.status_label}
                                    isNew={member.is_new}
                                />
                            }
                        />
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {isVolunteer
                                ? 'Datos del voluntariado'
                                : 'Datos del puesto'}
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <dl className="grid gap-4 md:grid-cols-3">
                            <Detail label="Teléfono">{member.phone}</Detail>
                            <Detail label="Correo">{member.email}</Detail>
                            {isVolunteer ? (
                                <>
                                    <Detail label="Fecha de inicio">
                                        {member.start_date &&
                                            formatDate(member.start_date)}
                                    </Detail>
                                    <Detail label="Actividad">
                                        {member.activity}
                                    </Detail>
                                    <Detail label="Horas comprometidas al mes">
                                        {member.monthly_hours !== null
                                            ? `${member.monthly_hours} h`
                                            : null}
                                    </Detail>
                                    <Detail label="Disponibilidad">
                                        {member.availability}
                                    </Detail>
                                    <Detail label="Compromiso de confidencialidad">
                                        {member.confidentiality_accepted_at
                                            ? `Explicado el ${formatDate(member.confidentiality_accepted_at)}`
                                            : null}
                                    </Detail>
                                </>
                            ) : (
                                <>
                                    <Detail label="Fecha de ingreso">
                                        {member.start_date &&
                                            formatDate(member.start_date)}
                                    </Detail>
                                    <Detail label="Puesto">
                                        {member.position}
                                    </Detail>
                                    <Detail label="Área">{member.area}</Detail>
                                    <Detail label="Tipo de contratación">
                                        {member.contract_type}
                                    </Detail>
                                </>
                            )}
                        </dl>
                    </CardContent>
                </Card>

                {!isVolunteer && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Acceso al sistema</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {member.account ? (
                                <dl className="grid gap-4 md:grid-cols-3">
                                    <Detail label="Cuenta">
                                        {member.account.email}
                                    </Detail>
                                    <Detail label="Rol">
                                        {member.account.role_label}
                                    </Detail>
                                    <Detail label="Estado">
                                        <StatusBadge
                                            tone={
                                                member.account.active
                                                    ? 'success'
                                                    : 'neutral'
                                            }
                                        >
                                            {member.account.active
                                                ? 'Acceso activo'
                                                : 'Acceso desactivado'}
                                        </StatusBadge>
                                    </Detail>
                                </dl>
                            ) : (
                                <p className="text-sm text-muted-foreground">
                                    Sin acceso al sistema.
                                </p>
                            )}
                        </CardContent>
                    </Card>
                )}

                {member.status === 'activo' && canManage && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Baja</CardTitle>
                            <CardDescription>
                                {comiteActive
                                    ? 'La baja queda pendiente hasta que el Comité de Vigilancia la apruebe. Al aprobarse se desactiva su acceso al sistema.'
                                    : 'La baja se aplica de inmediato y se desactiva su acceso al sistema.'}
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {!showExitForm ? (
                                <Button
                                    variant="outline"
                                    onClick={() => setShowExitForm(true)}
                                >
                                    {comiteActive
                                        ? 'Solicitar baja'
                                        : 'Registrar baja'}
                                </Button>
                            ) : (
                                <form
                                    onSubmit={requestExit}
                                    className="grid gap-4 md:grid-cols-3"
                                >
                                    <FormField
                                        label="Motivo"
                                        htmlFor="exit_reason"
                                        required
                                        error={exitForm.errors.exit_reason}
                                        className="md:col-span-2"
                                    >
                                        <Textarea
                                            id="exit_reason"
                                            value={exitForm.data.exit_reason}
                                            onChange={(e) =>
                                                exitForm.setData(
                                                    'exit_reason',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </FormField>
                                    <FormField
                                        label="Fecha de baja"
                                        htmlFor="exit_date"
                                        required
                                        error={exitForm.errors.exit_date}
                                    >
                                        <Input
                                            id="exit_date"
                                            type="date"
                                            value={exitForm.data.exit_date}
                                            onChange={(e) =>
                                                exitForm.setData(
                                                    'exit_date',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </FormField>
                                    <div className="flex gap-2 md:col-span-3">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                setShowExitForm(false)
                                            }
                                        >
                                            Cancelar
                                        </Button>
                                        <Button
                                            type="submit"
                                            variant="destructive"
                                            disabled={exitForm.processing}
                                        >
                                            {comiteActive
                                                ? 'Enviar al Comité'
                                                : 'Registrar baja'}
                                        </Button>
                                    </div>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                )}

                {member.status !== 'activo' && (
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {member.status === 'baja_pendiente'
                                    ? 'Baja pendiente de aprobación'
                                    : 'Baja'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <dl className="grid gap-4 md:grid-cols-3">
                                <Detail label="Motivo">
                                    {member.exit_reason}
                                </Detail>
                                <Detail label="Fecha de baja">
                                    {member.exit_date &&
                                        formatDate(member.exit_date)}
                                </Detail>
                                <Detail label="Solicitó">
                                    {member.exit_requested_by &&
                                        `${member.exit_requested_by} · ${formatDateTime(member.exit_requested_at)}`}
                                </Detail>
                                {member.status === 'baja' && (
                                    <Detail label="Aprobó">
                                        {member.exit_decided_by &&
                                            `${member.exit_decided_by} · ${formatDateTime(member.exit_decided_at)}`}
                                    </Detail>
                                )}
                            </dl>

                            {member.status === 'baja_pendiente' &&
                                canApprove &&
                                (isExitRequester ? (
                                    <p className="text-sm text-muted-foreground">
                                        Tú solicitaste esta baja; debe revisarla
                                        otra persona del Comité de Vigilancia.
                                    </p>
                                ) : (
                                    <div className="grid gap-3 border-t pt-4">
                                        <FormField
                                            label="Observación (opcional, al rechazar)"
                                            htmlFor="note"
                                            error={decision.errors.note}
                                        >
                                            <Textarea
                                                id="note"
                                                value={decision.data.note}
                                                onChange={(e) =>
                                                    decision.setData(
                                                        'note',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <InputError
                                            message={decisionErrors.exit}
                                        />
                                        <div className="flex gap-2">
                                            <Button
                                                disabled={decision.processing}
                                                onClick={() =>
                                                    decision.post(
                                                        `/personal/${member.id}/baja/aprobar`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Aprobar baja
                                            </Button>
                                            <Button
                                                variant="outline"
                                                disabled={decision.processing}
                                                onClick={() =>
                                                    decision.post(
                                                        `/personal/${member.id}/baja/rechazar`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                Rechazar
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

PersonalShow.layout = {
    breadcrumbs: [
        { title: 'Personal y voluntarios', href: '/personal' },
        { title: 'Detalle', href: '#' },
    ],
};
