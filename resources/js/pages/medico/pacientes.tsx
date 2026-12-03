import { Head, Link } from '@inertiajs/react';
import {
    ClipboardList,
    FileHeart,
    Pill,
    Stethoscope,
    TriangleAlert,
} from 'lucide-react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/format';

type Row = {
    id: number;
    folio: string;
    full_name: string;
    status: string;
    status_label: string;
    bed: string | null;
    admission_date: string;
    last_medical: string | null;
    has_allergies: boolean;
    mine: boolean;
};

type Props = {
    view: 'pacientes' | 'pendientes';
    counts: { pacientes: number; pendientes: number };
    residents: Row[];
};

const short = { day: 'numeric', month: 'short' } as const;

/** Lista de trabajo del médico: sus pacientes o los pendientes de valoración, con accesos directos. */
export default function MedicoPacientes({ view, counts, residents }: Props) {
    const pending = view === 'pendientes';
    const title = pending ? 'Pendientes de valoración' : 'Mis pacientes';

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Atención médica"
                    title={title}
                    description={
                        pending
                            ? 'Residentes activos sin valoración médica realizada: los tuyos y los que aún no tienen médico asignado.'
                            : 'Residentes activos de los que eres médico responsable.'
                    }
                />

                <div role="tablist" className="flex flex-wrap gap-2">
                    <Button
                        role="tab"
                        aria-selected={!pending}
                        size="sm"
                        variant={pending ? 'outline' : 'default'}
                        asChild
                    >
                        <Link href="/medico/pacientes">
                            Mis pacientes ({counts.pacientes})
                        </Link>
                    </Button>
                    <Button
                        role="tab"
                        aria-selected={pending}
                        size="sm"
                        variant={pending ? 'default' : 'outline'}
                        asChild
                    >
                        <Link href="/medico/pendientes">
                            Pendientes de valoración ({counts.pendientes})
                        </Link>
                    </Button>
                </div>

                {residents.length === 0 ? (
                    <EmptyState
                        title={
                            pending
                                ? 'No hay residentes pendientes de valoración'
                                : 'Aún no tienes pacientes asignados'
                        }
                        description={
                            pending
                                ? undefined
                                : 'Administración asigna el médico responsable desde el expediente del residente.'
                        }
                    />
                ) : (
                    <Card>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Residente</TableHead>
                                        <TableHead>Estatus</TableHead>
                                        <TableHead>
                                            {pending
                                                ? 'Ingreso'
                                                : 'Última atención'}
                                        </TableHead>
                                        <TableHead className="text-right">
                                            Accesos
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {residents.map((r) => (
                                        <TableRow key={r.id}>
                                            <TableCell>
                                                <Link
                                                    href={`/residentes/${r.id}?tab=medico`}
                                                    className="font-medium hover:underline"
                                                >
                                                    {r.folio} · {r.full_name}
                                                </Link>
                                                <span className="flex items-center gap-2 text-xs text-muted-foreground">
                                                    {r.bed
                                                        ? `Cama ${r.bed}`
                                                        : 'Sin cama'}
                                                    {r.has_allergies && (
                                                        <span className="inline-flex items-center gap-1 text-red-700">
                                                            <TriangleAlert className="size-3" />
                                                            Alergias
                                                        </span>
                                                    )}
                                                    {!r.mine && (
                                                        <span>
                                                            · sin médico
                                                            asignado
                                                        </span>
                                                    )}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge
                                                    tone={
                                                        r.status ===
                                                        'tratamiento'
                                                            ? 'success'
                                                            : 'info'
                                                    }
                                                >
                                                    {r.status_label}
                                                </StatusBadge>
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {pending
                                                    ? formatDate(
                                                          r.admission_date,
                                                          short,
                                                      )
                                                    : r.last_medical
                                                      ? formatDate(
                                                            r.last_medical,
                                                            short,
                                                        )
                                                      : 'Sin registro'}
                                            </TableCell>
                                            <TableCell>
                                                <div className="flex flex-wrap justify-end gap-1.5">
                                                    {r.mine ? (
                                                        <RowActions
                                                            id={r.id}
                                                            pending={pending}
                                                        />
                                                    ) : (
                                                        <span className="text-xs text-muted-foreground">
                                                            Pide a
                                                            Administración que
                                                            te asigne
                                                        </span>
                                                    )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                )}
            </div>
        </>
    );
}

function RowActions({ id, pending }: { id: number; pending: boolean }) {
    const base = `/residentes/${id}`;

    return (
        <>
            {pending ? (
                <Button size="sm" asChild>
                    <Link
                        href={`${base}/sesiones/nueva?tipo=valoracion_medica`}
                    >
                        <ClipboardList /> Valorar
                    </Link>
                </Button>
            ) : (
                <Button size="sm" asChild>
                    <Link href={`${base}/sesiones/nueva?tipo=consulta_medica`}>
                        <Stethoscope /> Consulta
                    </Link>
                </Button>
            )}
            <Button size="sm" variant="outline" asChild>
                <Link href={`${base}?tab=medicacion`}>
                    <Pill /> Recetar
                </Link>
            </Button>
            <Button size="sm" variant="outline" asChild>
                <Link href={`${base}?tab=medico`}>
                    <FileHeart /> Historia
                </Link>
            </Button>
        </>
    );
}

MedicoPacientes.layout = {
    breadcrumbs: [{ title: 'Atención médica', href: '#' }],
};
