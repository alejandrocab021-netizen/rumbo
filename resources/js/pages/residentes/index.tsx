import { Head, Link, router } from '@inertiajs/react';
import { BedDouble, Pill, Plus, Search } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import { formatNextSession } from '@/components/residentes/format';
import Pagination from '@/components/residentes/pagination';
import type { PaginationLink } from '@/components/residentes/pagination';
import ResidentStatus from '@/components/residentes/resident-status';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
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
import { cn } from '@/lib/utils';

type Tab = 'activos' | 'valoracion' | 'tratamiento' | 'egresados';

type Row = {
    id: number;
    folio: string;
    name: string;
    area: string | null;
    bed: string | null;
    admission_date: string;
    program: string | null;
    week: number;
    weeks: number;
    therapist: string | null;
    status: string;
    status_label: string;
    next_session: string | null;
};

type Props = {
    residents: {
        data: Row[];
        links: PaginationLink[];
        total: number;
        from: number | null;
        to: number | null;
    };
    counts: Record<Tab, number>;
    filters: { estatus: Tab; q: string };
};

const tabs: { key: Tab; label: string }[] = [
    { key: 'activos', label: 'Activos' },
    { key: 'valoracion', label: 'En valoración' },
    { key: 'tratamiento', label: 'En tratamiento' },
    { key: 'egresados', label: 'Egresados' },
];

export default function ResidentesIndex({ residents, counts, filters }: Props) {
    const canManage = useCan('residents.manage');
    const canMedication = useCan('medication.manage');
    const [q, setQ] = useState(filters.q);
    const first = useRef(true);

    useEffect(() => {
        if (first.current) {
            first.current = false;

            return;
        }

        const timer = setTimeout(() => {
            router.get(
                '/residentes',
                { estatus: filters.estatus, q: q || undefined },
                { preserveState: true, preserveScroll: true, replace: true },
            );
        }, 300);

        return () => clearTimeout(timer);
    }, [q]);

    const pick = (tab: Tab) =>
        router.get(
            '/residentes',
            { estatus: tab, q: q || undefined },
            { preserveState: true, preserveScroll: true },
        );

    return (
        <>
            <Head title="Residentes" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Atención a residentes"
                    title="Residentes"
                    actions={
                        (canManage || canMedication) && (
                            <>
                                {canMedication && (
                                    <Button variant="outline" asChild>
                                        <Link href="/residentes/medicacion">
                                            <Pill /> Medicación del día
                                        </Link>
                                    </Button>
                                )}
                                {canManage && (
                                    <>
                                        <Button variant="outline" asChild>
                                            <Link href="/residentes/camas">
                                                <BedDouble /> Áreas y camas
                                            </Link>
                                        </Button>
                                        <Button asChild>
                                            <Link href="/residentes/nuevo">
                                                <Plus /> Nuevo ingreso
                                            </Link>
                                        </Button>
                                    </>
                                )}
                            </>
                        )
                    }
                />

                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div className="flex flex-wrap gap-2" role="tablist">
                        {tabs.map((t) => (
                            <button
                                key={t.key}
                                type="button"
                                role="tab"
                                aria-selected={filters.estatus === t.key}
                                onClick={() => pick(t.key)}
                                className={cn(
                                    'rounded-full border px-4 py-1.5 text-sm font-medium transition-colors',
                                    filters.estatus === t.key
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'bg-background text-muted-foreground hover:bg-muted',
                                )}
                            >
                                {t.label} · {counts[t.key] ?? 0}
                            </button>
                        ))}
                    </div>
                    <div className="relative md:w-72">
                        <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            type="search"
                            value={q}
                            onChange={(e) => setQ(e.target.value)}
                            placeholder="Buscar por nombre o folio"
                            aria-label="Buscar residente"
                            className="pl-9"
                        />
                    </div>
                </div>

                <Card className="py-0">
                    <CardContent className="px-0">
                        {residents.data.length === 0 ? (
                            <div className="p-4">
                                <EmptyState
                                    title={
                                        filters.q
                                            ? 'Ningún residente coincide con la búsqueda.'
                                            : 'No hay residentes en esta lista.'
                                    }
                                    description={
                                        canManage && !filters.q
                                            ? 'Registra un nuevo ingreso para abrir su expediente.'
                                            : undefined
                                    }
                                />
                            </div>
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="pl-4">
                                            Residente
                                        </TableHead>
                                        <TableHead>Ingreso</TableHead>
                                        <TableHead>Programa</TableHead>
                                        <TableHead>Terapeuta</TableHead>
                                        <TableHead>Estatus</TableHead>
                                        <TableHead>Próxima sesión</TableHead>
                                        <TableHead className="pr-4" />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {residents.data.map((r) => (
                                        <TableRow key={r.id}>
                                            <TableCell className="pl-4">
                                                <Link
                                                    href={`/residentes/${r.id}`}
                                                    className="flex items-center gap-3"
                                                >
                                                    <span className="flex size-9 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary">
                                                        {initials(r.name)}
                                                    </span>
                                                    <span className="min-w-0">
                                                        <span className="block font-medium">
                                                            {r.name}
                                                        </span>
                                                        <span className="block text-xs text-muted-foreground">
                                                            {r.folio}
                                                            {r.area
                                                                ? ` · ${r.area}`
                                                                : ''}
                                                            {r.bed
                                                                ? `, cama ${r.bed}`
                                                                : ''}
                                                        </span>
                                                    </span>
                                                </Link>
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(r.admission_date)}
                                            </TableCell>
                                            <TableCell>
                                                <span className="block">
                                                    {r.program ??
                                                        'Sin plan registrado'}
                                                </span>
                                                {[
                                                    'valoracion',
                                                    'tratamiento',
                                                ].includes(r.status) && (
                                                    <span className="block text-xs text-muted-foreground">
                                                        Semana {r.week} de{' '}
                                                        {r.weeks}
                                                    </span>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {r.therapist ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                <ResidentStatus
                                                    status={r.status}
                                                    label={r.status_label}
                                                />
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {formatNextSession(
                                                    r.next_session,
                                                )}
                                            </TableCell>
                                            <TableCell className="pr-4 text-right">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link
                                                        href={`/residentes/${r.id}`}
                                                    >
                                                        Ver expediente
                                                    </Link>
                                                </Button>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <p className="text-sm text-muted-foreground">
                        Mostrando {residents.from ?? 0}–{residents.to ?? 0} de{' '}
                        {residents.total} residentes. Las notas clínicas solo
                        las ve el personal asignado.
                    </p>
                    <Pagination links={residents.links} />
                </div>
            </div>
        </>
    );
}

ResidentesIndex.layout = {
    breadcrumbs: [{ title: 'Residentes', href: '/residentes' }],
};
