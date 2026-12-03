import { Head } from '@inertiajs/react';
import { ArrowDownToLine, ArrowUpFromLine, Pencil } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import InventoryNav from '@/components/inventario/inventory-nav';
import ItemDialog from '@/components/inventario/item-dialog';
import MovementDialog from '@/components/inventario/movement-dialog';
import type {
    Item,
    ItemOptions,
    Lot,
    Movement,
} from '@/components/inventario/types';
import { formatQty } from '@/components/inventario/types';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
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
import { formatDate } from '@/lib/format';
import { useCan } from '@/lib/permissions';

type Props = {
    item: Item;
    lots: Lot[];
    movements: Movement[];
    options: ItemOptions;
};

const expiryBadge = {
    caducado: { tone: 'danger', label: 'Caducado' },
    por_caducar: { tone: 'warning', label: 'Por caducar' },
    vigente: { tone: 'success', label: 'Vigente' },
} as const;

export default function Articulo({ item, lots, movements, options }: Props) {
    const canManage = useCan('inventory.manage');
    const canMove = useCan('inventory.move');
    const [editing, setEditing] = useState(false);
    const [moving, setMoving] = useState<'entrada' | 'salida' | null>(null);
    const unit = item.unit_label.toLowerCase();

    return (
        <>
            <Head title={item.name} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={item.category ?? 'Inventario'}
                    title={item.name}
                    description={
                        [item.location, item.active ? null : 'Inactivo']
                            .filter(Boolean)
                            .join(' · ') || undefined
                    }
                    actions={
                        <div className="flex flex-wrap gap-2">
                            {canMove && item.active && (
                                <>
                                    <Button
                                        onClick={() => setMoving('entrada')}
                                    >
                                        <ArrowDownToLine /> Entrada
                                    </Button>
                                    <Button
                                        variant="outline"
                                        disabled={item.stock <= 0}
                                        onClick={() => setMoving('salida')}
                                    >
                                        <ArrowUpFromLine /> Salida
                                    </Button>
                                </>
                            )}
                            {canManage && (
                                <Button
                                    variant="outline"
                                    onClick={() => setEditing(true)}
                                >
                                    <Pencil /> Editar
                                </Button>
                            )}
                        </div>
                    }
                />
                <InventoryNav />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Existencia"
                        value={`${formatQty(item.stock)} ${unit}`}
                        detail={
                            item.below_minimum ? 'Bajo el mínimo' : undefined
                        }
                    />
                    <StatCard
                        label="Existencia mínima"
                        value={
                            item.min_stock > 0
                                ? `${formatQty(item.min_stock)} ${unit}`
                                : '—'
                        }
                    />
                    <StatCard
                        label="Próxima caducidad"
                        value={
                            item.next_expiry
                                ? formatDate(item.next_expiry)
                                : '—'
                        }
                    />
                </div>
                {item.notes && (
                    <p className="text-sm text-muted-foreground">
                        {item.notes}
                    </p>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Lotes con existencia</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {lots.length === 0 ? (
                            <EmptyState
                                title="Sin existencia"
                                description="Registra una entrada para dar de alta un lote."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Lote</TableHead>
                                        <TableHead>Recibido</TableHead>
                                        <TableHead>Caducidad</TableHead>
                                        <TableHead className="text-right">
                                            Cantidad
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {lots.map((l) => (
                                        <TableRow key={l.id}>
                                            <TableCell>
                                                {l.lot_code ?? '—'}
                                            </TableCell>
                                            <TableCell>
                                                {formatDate(l.received_on)}
                                            </TableCell>
                                            <TableCell className="space-x-2 whitespace-nowrap">
                                                <span>
                                                    {l.expires_on
                                                        ? formatDate(
                                                              l.expires_on,
                                                          )
                                                        : '—'}
                                                </span>
                                                {l.expiry_status && (
                                                    <StatusBadge
                                                        tone={
                                                            expiryBadge[
                                                                l.expiry_status
                                                            ].tone
                                                        }
                                                    >
                                                        {
                                                            expiryBadge[
                                                                l.expiry_status
                                                            ].label
                                                        }
                                                    </StatusBadge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatQty(l.quantity)} {unit}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Movimientos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        {movements.length === 0 ? (
                            <EmptyState
                                title="Sin movimientos"
                                description="Aquí aparecerán las entradas y salidas."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Fecha</TableHead>
                                        <TableHead>Movimiento</TableHead>
                                        <TableHead>Lote</TableHead>
                                        <TableHead className="text-right">
                                            Cantidad
                                        </TableHead>
                                        <TableHead>Registró</TableHead>
                                        <TableHead>Observaciones</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {movements.map((m) => (
                                        <TableRow key={m.id}>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(m.date)}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge
                                                    tone={
                                                        m.type === 'entrada'
                                                            ? 'success'
                                                            : 'info'
                                                    }
                                                >
                                                    {m.type === 'entrada'
                                                        ? 'Entrada'
                                                        : 'Salida'}
                                                </StatusBadge>{' '}
                                                <span className="text-sm">
                                                    {m.reason_label}
                                                </span>
                                            </TableCell>
                                            <TableCell>
                                                {m.lot_code ?? '—'}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {m.type === 'entrada'
                                                    ? '+'
                                                    : '−'}
                                                {formatQty(m.quantity)}
                                            </TableCell>
                                            <TableCell>
                                                {m.user ?? '—'}
                                            </TableCell>
                                            <TableCell className="min-w-40 whitespace-normal text-muted-foreground">
                                                {m.notes ?? ''}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>

            {editing && (
                <ItemDialog
                    item={item}
                    options={options}
                    onClose={() => setEditing(false)}
                />
            )}
            {moving && (
                <MovementDialog
                    item={item}
                    type={moving}
                    options={options}
                    lots={lots}
                    onClose={() => setMoving(null)}
                />
            )}
        </>
    );
}

Articulo.layout = {
    breadcrumbs: [
        { title: 'Inventario', href: '/inventario' },
        { title: 'Artículo', href: '#' },
    ],
};
