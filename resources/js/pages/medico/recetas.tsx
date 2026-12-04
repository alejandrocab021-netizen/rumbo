import { Head, Link } from '@inertiajs/react';
import { PackageMinus } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import DispenseDialog from '@/components/residentes/dispense-dialog';
import type {
    InventoryOption,
    PrescriptionRow,
} from '@/components/residentes/types';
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
    resident_id: number;
    resident: string;
    medication: string;
    dose: string;
    schedule: string[];
    start_date: string;
    end_date: string | null;
    ending_soon: boolean;
    inventory_item_id: number | null;
    dispensed: PrescriptionRow['dispensed'];
};

type Props = {
    prescriptions: Row[];
    canDispense: boolean;
    inventory: InventoryOption[] | null;
};

const short = { day: 'numeric', month: 'short' } as const;

/** Recetas vigentes de los pacientes del médico. */
export default function MedicoRecetas({
    prescriptions,
    canDispense,
    inventory,
}: Props) {
    const [dispensing, setDispensing] = useState<Row | null>(null);

    return (
        <>
            <Head title="Recetas vigentes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Atención médica"
                    title="Recetas vigentes"
                    description={
                        canDispense
                            ? 'Medicamentos activos de tus pacientes. Surte desde aquí para descontarlos del inventario.'
                            : 'Medicamentos activos de tus pacientes. Para recetar o suspender, entra a la pestaña Medicación del residente.'
                    }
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
                                                {p.dispensed && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        Surtido:{' '}
                                                        {p.dispensed.quantity}{' '}
                                                        {p.dispensed.unit}
                                                        {p.dispensed.last
                                                            ? ` · último ${formatDate(p.dispensed.last, short)}`
                                                            : ''}
                                                    </span>
                                                )}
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
                                            <TableCell className="text-right whitespace-nowrap">
                                                {canDispense && inventory && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        className="mr-3"
                                                        onClick={() =>
                                                            setDispensing(p)
                                                        }
                                                    >
                                                        <PackageMinus /> Surtir
                                                    </Button>
                                                )}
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

            {dispensing && inventory && (
                <DispenseDialog
                    residentId={dispensing.resident_id}
                    prescription={dispensing}
                    inventory={inventory}
                    onClose={() => setDispensing(null)}
                />
            )}
        </>
    );
}

MedicoRecetas.layout = {
    breadcrumbs: [
        { title: 'Atención médica', href: '/medico/pacientes' },
        { title: 'Recetas vigentes', href: '#' },
    ],
};
