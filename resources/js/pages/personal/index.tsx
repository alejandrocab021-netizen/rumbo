import { Head, Link, router } from '@inertiajs/react';
import { FileText, Pencil, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import AgreementDialog from '@/components/personal/agreement-dialog';
import type { AgreementItem } from '@/components/personal/agreement-dialog';
import EventDate from '@/components/personal/event-date';
import EventDialog from '@/components/personal/event-dialog';
import type { StaffEventItem } from '@/components/personal/event-dialog';
import PersonalTabs from '@/components/personal/personal-tabs';
import StaffStatusBadge from '@/components/personal/staff-status';
import type { StaffStatus } from '@/components/personal/staff-status';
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
import { formatDate, initials } from '@/lib/format';
import { useCan } from '@/lib/permissions';

type Tab = 'colaboradores' | 'voluntarios' | 'eventos' | 'convenios';

type StaffRow = {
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
    has_access: boolean;
};

type Props = {
    tab: Tab;
    counts: Record<Tab, number>;
    collaborators: StaffRow[];
    volunteers: StaffRow[];
    upcomingEvents: StaffEventItem[];
    pastEvents: StaffEventItem[];
    agreements: AgreementItem[];
    comiteActive: boolean;
};

const agreementTone = {
    vigente: 'success',
    por_vencer: 'warning',
    vencido: 'danger',
} as const;

export default function PersonalIndex(props: Props) {
    const { tab, counts } = props;
    const canManage = useCan('staff.manage');
    const [eventDialog, setEventDialog] = useState<{
        open: boolean;
        event: StaffEventItem | null;
    }>({ open: false, event: null });
    const [agreementDialog, setAgreementDialog] = useState<{
        open: boolean;
        agreement: AgreementItem | null;
    }>({ open: false, agreement: null });

    const action = (() => {
        if (!canManage) {
            return null;
        }

        switch (tab) {
            case 'colaboradores':
                return (
                    <Button asChild>
                        <Link href="/personal/nuevo">
                            <Plus /> Nuevo colaborador
                        </Link>
                    </Button>
                );
            case 'voluntarios':
                return (
                    <Button asChild>
                        <Link href="/personal/nuevo?tipo=voluntario">
                            <Plus /> Nuevo voluntario
                        </Link>
                    </Button>
                );
            case 'eventos':
                return (
                    <Button
                        onClick={() =>
                            setEventDialog({ open: true, event: null })
                        }
                    >
                        <Plus /> Nuevo evento
                    </Button>
                );
            case 'convenios':
                return (
                    <Button
                        onClick={() =>
                            setAgreementDialog({ open: true, agreement: null })
                        }
                    >
                        <Plus /> Nuevo convenio
                    </Button>
                );
        }
    })();

    return (
        <>
            <Head title="Personal y voluntarios" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Equipo del centro"
                    title="Personal y voluntarios"
                    description="La contratación la designa el Consejo Directivo. La baja de un colaborador requiere la aprobación del Comité de Vigilancia."
                    actions={action}
                />

                <PersonalTabs active={tab} counts={counts} />

                {tab === 'colaboradores' && (
                    <StaffTable rows={props.collaborators} volunteer={false} />
                )}
                {tab === 'voluntarios' && (
                    <StaffTable rows={props.volunteers} volunteer />
                )}

                {tab === 'eventos' && (
                    <div className="grid gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Próximos cursos y eventos</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {props.upcomingEvents.length === 0 ? (
                                    <EmptyState
                                        title="No hay eventos próximos"
                                        description="Registra talleres, pláticas o jornadas de voluntariado."
                                    />
                                ) : (
                                    <EventList
                                        events={props.upcomingEvents}
                                        canManage={canManage}
                                        onEdit={(event) =>
                                            setEventDialog({
                                                open: true,
                                                event,
                                            })
                                        }
                                    />
                                )}
                            </CardContent>
                        </Card>
                        {props.pastEvents.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">
                                        Eventos anteriores
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="opacity-75">
                                    <EventList
                                        events={props.pastEvents}
                                        canManage={canManage}
                                        onEdit={(event) =>
                                            setEventDialog({
                                                open: true,
                                                event,
                                            })
                                        }
                                    />
                                </CardContent>
                            </Card>
                        )}
                    </div>
                )}

                {tab === 'convenios' && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Convenios de colaboración</CardTitle>
                        </CardHeader>
                        <CardContent>
                            {props.agreements.length === 0 ? (
                                <EmptyState
                                    title="Aún no hay convenios"
                                    description="Registra los convenios con fundaciones, clínicas o universidades."
                                />
                            ) : (
                                <ul className="divide-y">
                                    {props.agreements.map((a) => (
                                        <li
                                            key={a.id}
                                            className="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between"
                                        >
                                            <div className="min-w-0 space-y-0.5">
                                                <p className="font-medium">
                                                    {a.institution}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {a.purpose}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {a.status === 'vencido'
                                                        ? 'Venció el '
                                                        : 'Vence el '}
                                                    {formatDate(a.expires_on)} ·
                                                    desde{' '}
                                                    {formatDate(a.starts_on)}
                                                </p>
                                            </div>
                                            <div className="flex flex-none items-center gap-2">
                                                <StatusBadge
                                                    tone={
                                                        agreementTone[a.status]
                                                    }
                                                >
                                                    {a.status_label}
                                                </StatusBadge>
                                                {a.has_document && (
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        asChild
                                                    >
                                                        <a
                                                            href={`/personal/convenios/${a.id}/documento`}
                                                            title={`Descargar ${a.document_name ?? 'documento'}`}
                                                        >
                                                            <FileText />
                                                        </a>
                                                    </Button>
                                                )}
                                                {canManage && (
                                                    <>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Editar"
                                                            onClick={() =>
                                                                setAgreementDialog(
                                                                    {
                                                                        open: true,
                                                                        agreement:
                                                                            a,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <Pencil />
                                                        </Button>
                                                        <Button
                                                            variant="ghost"
                                                            size="icon"
                                                            title="Eliminar"
                                                            onClick={() => {
                                                                if (
                                                                    confirm(
                                                                        `¿Eliminar el convenio con ${a.institution}?`,
                                                                    )
                                                                ) {
                                                                    router.delete(
                                                                        `/personal/convenios/${a.id}`,
                                                                        {
                                                                            preserveScroll: true,
                                                                        },
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            <Trash2 />
                                                        </Button>
                                                    </>
                                                )}
                                            </div>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </CardContent>
                    </Card>
                )}
            </div>

            {canManage && (
                <>
                    <EventDialog
                        key={`event-${eventDialog.event?.id ?? 'new'}-${eventDialog.open}`}
                        open={eventDialog.open}
                        event={eventDialog.event}
                        onOpenChange={(open) =>
                            setEventDialog((s) => ({ ...s, open }))
                        }
                    />
                    <AgreementDialog
                        key={`agreement-${agreementDialog.agreement?.id ?? 'new'}-${agreementDialog.open}`}
                        open={agreementDialog.open}
                        agreement={agreementDialog.agreement}
                        onOpenChange={(open) =>
                            setAgreementDialog((s) => ({ ...s, open }))
                        }
                    />
                </>
            )}
        </>
    );
}

function StaffTable({
    rows,
    volunteer,
}: {
    rows: StaffRow[];
    volunteer: boolean;
}) {
    if (rows.length === 0) {
        return (
            <EmptyState
                title={
                    volunteer
                        ? 'Aún no hay voluntarios'
                        : 'Aún no hay colaboradores'
                }
                description="Registra la primera alta con el botón de arriba."
            />
        );
    }

    return (
        <Card className="py-0">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead className="pl-4">
                            {volunteer ? 'Voluntario' : 'Colaborador'}
                        </TableHead>
                        <TableHead>
                            {volunteer ? 'Actividad' : 'Puesto'}
                        </TableHead>
                        <TableHead>{volunteer ? 'Horas' : 'Área'}</TableHead>
                        <TableHead className="pr-4">Estatus</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {rows.map((r) => (
                        <TableRow
                            key={r.id}
                            className={
                                r.status === 'baja'
                                    ? 'text-muted-foreground'
                                    : undefined
                            }
                        >
                            <TableCell className="pl-4">
                                <Link
                                    href={`/personal/${r.id}`}
                                    className="flex items-center gap-3 font-medium hover:underline"
                                >
                                    <span className="flex size-9 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                        {initials(r.name)}
                                    </span>
                                    {r.name}
                                </Link>
                            </TableCell>
                            <TableCell>
                                {volunteer ? r.activity : r.position}
                            </TableCell>
                            <TableCell>
                                {volunteer
                                    ? r.monthly_hours !== null
                                        ? `${r.monthly_hours} h al mes`
                                        : '—'
                                    : r.area}
                            </TableCell>
                            <TableCell className="pr-4">
                                <StaffStatusBadge
                                    status={r.status}
                                    label={r.status_label}
                                    isNew={r.is_new}
                                />
                            </TableCell>
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </Card>
    );
}

function EventList({
    events,
    canManage,
    onEdit,
}: {
    events: StaffEventItem[];
    canManage: boolean;
    onEdit: (event: StaffEventItem) => void;
}) {
    return (
        <ul className="divide-y">
            {events.map((e) => {
                const details = [
                    e.location,
                    e.time,
                    e.enrolled > 0 ? `${e.enrolled} inscritos` : null,
                ].filter(Boolean);

                return (
                    <li key={e.id} className="flex items-center gap-4 py-3">
                        <EventDate date={e.date} />
                        <div className="min-w-0 flex-1 space-y-0.5">
                            <p className="font-medium">{e.title}</p>
                            {details.length > 0 && (
                                <p className="text-sm text-muted-foreground">
                                    {details.join(' · ')}
                                </p>
                            )}
                            {e.description && (
                                <p className="text-sm text-muted-foreground">
                                    {e.description}
                                </p>
                            )}
                        </div>
                        {e.open_call && (
                            <StatusBadge tone="info">
                                Convocatoria abierta
                            </StatusBadge>
                        )}
                        {canManage && (
                            <div className="flex flex-none gap-1">
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    title="Editar"
                                    onClick={() => onEdit(e)}
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    title="Eliminar"
                                    onClick={() => {
                                        if (
                                            confirm(
                                                `¿Eliminar el evento “${e.title}”?`,
                                            )
                                        ) {
                                            router.delete(
                                                `/personal/eventos/${e.id}`,
                                                { preserveScroll: true },
                                            );
                                        }
                                    }}
                                >
                                    <Trash2 />
                                </Button>
                            </div>
                        )}
                    </li>
                );
            })}
        </ul>
    );
}

PersonalIndex.layout = {
    breadcrumbs: [{ title: 'Personal y voluntarios', href: '/personal' }],
};
