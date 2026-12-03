import { Head, Link, router } from '@inertiajs/react';
import { ArrowDownToLine, ArrowUpFromLine, Plus } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import EmptyState from '@/components/empty-state';
import InventoryNav from '@/components/inventario/inventory-nav';
import ItemDialog from '@/components/inventario/item-dialog';
import MovementDialog from '@/components/inventario/movement-dialog';
import type { Item, ItemOptions } from '@/components/inventario/types';
import { expiryTone, formatQty } from '@/components/inventario/types';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/format';
import { useCan } from '@/lib/permissions';

type Filters = { categoria: number | null; buscar: string; ver: string };

type Props = {
    items: Item[];
    filters: Filters;
    stats: {
        items: number;
        below_minimum: number;
        expiring: number;
        expired: number;
    };
    options: ItemOptions;
};

const views = [
    { value: '', label: 'Activos' },
    { value: 'bajo_minimo', label: 'Bajo el mínimo' },
    { value: 'por_caducar', label: 'Por caducar' },
    { value: 'inactivos', label: 'Inactivos' },
];

export default function InventarioIndex({
    items,
    filters,
    stats,
    options,
}: Props) {
    const canManage = useCan('inventory.manage');
    const canMove = useCan('inventory.move');
    const [creating, setCreating] = useState(false);
    const [moving, setMoving] = useState<{
        item: Item;
        type: 'entrada' | 'salida';
    } | null>(null);
    const [q, setQ] = useState(filters.buscar);
    const first = useRef(true);

    const go = (patch: Partial<Filters>) => {
        const f = { ...filters, buscar: q, ...patch };
        router.get(
            '/inventario',
            {
                categoria: f.categoria || undefined,
                buscar: f.buscar || undefined,
                ver: f.ver || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const timer = setTimeout(() => go({ buscar: q }), 300);
        return () => clearTimeout(timer);
    }, [q]);

    return (
        <>
            <Head title="Inventario" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Inventario"
                    title="Existencias"
                    description="Medicamentos, alimentos y demás consumibles, con lotes y caducidad."
                    actions={
                        canManage &&
                        options.categories.length > 0 && (
                            <Button onClick={() => setCreating(true)}>
                                <Plus /> Nuevo artículo
                            </Button>
                        )
                    }
                />
                <InventoryNav />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard label="Artículos activos" value={stats.items} />
                    <StatCard
                        label="Bajo el mínimo"
                        value={stats.below_minimum}
                        detail="Conviene resurtir"
                    />
                    <StatCard
                        label="Lotes por caducar"
                        value={stats.expiring}
                        detail="En los próximos 30 días"
                    />
                    <StatCard
                        label="Lotes caducados"
                        value={stats.expired}
                        detail="Con existencia; regístralos como salida"
                    />
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <Input
                        className="w-full sm:w-64"
                        placeholder="Buscar artículo"
                        aria-label="Buscar artículo"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    <NativeSelect
                        className="w-full sm:w-56"
                        aria-label="Categoría"
                        value={filters.categoria ?? ''}
                        onChange={(e) =>
                            go({
                                categoria: e.target.value
                                    ? Number(e.target.value)
                                    : null,
                            })
                        }
                    >
                        <option value="">Todas las categorías</option>
                        {options.categories.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <div className="flex flex-wrap gap-1">
                        {views.map((v) => (
                            <Button
                                key={v.value}
                                size="sm"
                                variant={
                                    filters.ver === v.value
                                        ? 'default'
                                        : 'outline'
                                }
                                onClick={() => go({ ver: v.value })}
                            >
                                {v.label}
                            </Button>
                        ))}
                    </div>
                </div>

                <Card>
                    <CardContent>
                        {items.length === 0 ? (
                            <EmptyState
                                title="Sin artículos"
                                description="Registra los medicamentos, alimentos y consumibles que maneja el centro."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Artículo</TableHead>
                                        <TableHead>Categoría</TableHead>
                                        <TableHead className="text-right">
                                            Existencia
                                        </TableHead>
                                        <TableHead className="text-right">
                                            Mínimo
                                        </TableHead>
                                        <TableHead>Próxima caducidad</TableHead>
                                        {canMove && (
                                            <TableHead>
                                                <span className="sr-only">
                                                    Acciones
                                                </span>
                                            </TableHead>
                                        )}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {items.map((i) => {
                                        const tone = expiryTone(i.next_expiry);
                                        return (
                                            <TableRow key={i.id}>
                                                <TableCell className="min-w-40 whitespace-normal">
                                                    <Link
                                                        href={`/inventario/articulos/${i.id}`}
                                                        className="font-medium hover:underline"
                                                    >
                                                        {i.name}
                                                    </Link>
                                                    {i.location && (
                                                        <div className="text-xs text-muted-foreground">
                                                            {i.location}
                                                        </div>
                                                    )}
                                                </TableCell>
                                                <TableCell>
                                                    {i.category}
                                                </TableCell>
                                                <TableCell className="text-right whitespace-nowrap tabular-nums">
                                                    <span
                                                        className={
                                                            i.below_minimum
                                                                ? 'font-semibold text-red-700'
                                                                : ''
                                                        }
                                                    >
                                                        {formatQty(i.stock)}
                                                    </span>{' '}
                                                    <span className="text-xs text-muted-foreground">
                                                        {i.unit_label.toLowerCase()}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="text-right text-muted-foreground tabular-nums">
                                                    {i.min_stock > 0
                                                        ? formatQty(i.min_stock)
                                                        : '—'}
                                                </TableCell>
                                                <TableCell className="whitespace-nowrap">
                                                    {i.next_expiry ? (
                                                        tone ? (
                                                            <StatusBadge
                                                                tone={tone}
                                                            >
                                                                {formatDate(
                                                                    i.next_expiry,
                                                                )}
                                                            </StatusBadge>
                                                        ) : (
                                                            formatDate(
                                                                i.next_expiry,
                                                            )
                                                        )
                                                    ) : (
                                                        '—'
                                                    )}
                                                </TableCell>
                                                {canMove && (
                                                    <TableCell className="text-right whitespace-nowrap">
                                                        {i.active && (
                                                            <>
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    onClick={() =>
                                                                        setMoving(
                                                                            {
                                                                                item: i,
                                                                                type: 'entrada',
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <ArrowDownToLine />
                                                                    Entrada
                                                                </Button>
                                                                <Button
                                                                    variant="ghost"
                                                                    size="sm"
                                                                    disabled={
                                                                        i.stock <=
                                                                        0
                                                                    }
                                                                    onClick={() =>
                                                                        setMoving(
                                                                            {
                                                                                item: i,
                                                                                type: 'salida',
                                                                            },
                                                                        )
                                                                    }
                                                                >
                                                                    <ArrowUpFromLine />
                                                                    Salida
                                                                </Button>
                                                            </>
                                                        )}
                                                    </TableCell>
                                                )}
                                            </TableRow>
                                        );
                                    })}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>

            {creating && (
                <ItemDialog
                    item={null}
                    options={options}
                    defaultCategory={filters.categoria}
                    onClose={() => setCreating(false)}
                />
            )}
            {moving && (
                <MovementDialog
                    item={moving.item}
                    type={moving.type}
                    options={options}
                    onClose={() => setMoving(null)}
                />
            )}
        </>
    );
}

InventarioIndex.layout = {
    breadcrumbs: [{ title: 'Inventario', href: '/inventario' }],
};
