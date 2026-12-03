import { Head, Link } from '@inertiajs/react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import StatusBadge from '@/components/status-badge';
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

type Props = {
    prescriptions: {
        id: number;
        resident_id: number;
        resident: string;
        medication: string;
        dose: string;
        schedule: string[];
        start_date: string;
        end_date: string | null;
        ending_soon: boolean;
    }[];
};

const short = { day: 'numeric', month: 'short' } as const;

/** Recetas vigentes de los pacientes del médico. */
export default function MedicoRecetas({ prescriptions }: Props) {
    return (
        <>
            <Head title="Recetas vigentes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Atención médica"
                    title="Recetas vigentes"
                    description="Medicamentos activos de tus pacientes. Para recetar o suspender, entra a la pestaña Medicación del residente."
                />

                {prescriptions.length === 0 ? (
                    <EmptyState title="Tus pacientes no tienen recetas vigentes" />
                ) : (
                    <Card>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Residente</TableHead>
                                        <TableHead>Medicamento</TableHead>
                                        <TableHead>Horarios</TableHead>
                                        <TableHead>Vigencia</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {prescriptions.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="font-medium">
                                                {p.resident}
                                            </TableCell>
                                            <TableCell>
                                                {p.medication}
                                                <span className="block text-xs text-muted-foreground">
                                                    {p.dose}
                                                </span>
                                            </TableCell>
                                            <TableCell className="tabular-nums">
                                                {p.schedule.join(', ')}
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(
                                                    p.start_date,
                                                    short,
                                                )}
                                                {' – '}
                                                {p.end_date
                                                    ? formatDate(
                                                          p.end_date,
                                                          short,
                                                      )
                                                    : 'indefinida'}
                                                {p.ending_soon && (
                                                    <StatusBadge
                                                        tone="info"
                                                        className="ml-2"
                                                    >
                                                        Por terminar
                                                    </StatusBadge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Link
                                                    href={`/residentes/${p.resident_id}?tab=medicacion`}
                                                    className="text-sm font-medium text-primary hover:underline"
                                                >
                                                    Ver receta
                                                </Link>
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

MedicoRecetas.layout = {
    breadcrumbs: [
        { title: 'Atención médica', href: '/medico/pacientes' },
        { title: 'Recetas vigentes', href: '#' },
    ],
};
