import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FinanceNav from '@/components/finanzas/finance-nav';
import type { Asset, Option } from '@/components/finanzas/types';
import EmptyState from '@/components/empty-state';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import StatCard from '@/components/stat-card';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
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
import { Textarea } from '@/components/ui/textarea';
import { formatDate, formatMoney } from '@/lib/format';
import { useCan } from '@/lib/permissions';

type Props = {
    assets: Asset[];
    total: number;
    options: { categories: Option[]; conditions: Option[] };
};

const conditionTone = {
    bueno: 'success',
    regular: 'warning',
    malo: 'danger',
    baja: 'neutral',
} as const;

export default function Patrimonio({ assets, total, options }: Props) {
    const canManage = useCan('finance.manage');
    const [editing, setEditing] = useState<Asset | 'new' | null>(null);

    return (
        <>
            <Head title="Patrimonio" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Finanzas"
                    title="Bienes y patrimonio"
                    description="Inventario simple de los bienes del centro."
                    actions={
                        canManage && (
                            <Button onClick={() => setEditing('new')}>
                                <Plus /> Registrar bien
                            </Button>
                        )
                    }
                />
                <FinanceNav />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Bienes registrados"
                        value={assets.length}
                    />
                    <StatCard
                        label="Valor del patrimonio"
                        value={formatMoney(total)}
                        detail="Sin contar bienes dados de baja"
                    />
                </div>

                <Card>
                    <CardContent>
                        {assets.length === 0 ? (
                            <EmptyState
                                title="Sin bienes registrados"
                                description="Registra inmuebles, vehículos, mobiliario y equipo del centro."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Bien</TableHead>
                                        <TableHead>Categoría</TableHead>
                                        <TableHead>Ubicación</TableHead>
                                        <TableHead>Adquisición</TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead className="text-right">
                                            Valor
                                        </TableHead>
                                        {canManage && (
                                            <TableHead>
                                                <span className="sr-only">
                                                    Acciones
                                                </span>
                                            </TableHead>
                                        )}
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {assets.map((a) => (
                                        <TableRow key={a.id}>
                                            <TableCell className="min-w-40 whitespace-normal">
                                                <div className="font-medium">
                                                    {a.name}
                                                </div>
                                                {a.notes && (
                                                    <div className="text-xs text-muted-foreground">
                                                        {a.notes}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {a.category_label}
                                            </TableCell>
                                            <TableCell>
                                                {a.location ?? '—'}
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(a.acquired_on)}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge
                                                    tone={
                                                        conditionTone[
                                                            a.condition as keyof typeof conditionTone
                                                        ] ?? 'neutral'
                                                    }
                                                >
                                                    {a.condition_label}
                                                </StatusBadge>
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMoney(a.value)}
                                            </TableCell>
                                            {canManage && (
                                                <TableCell className="text-right">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            setEditing(a)
                                                        }
                                                    >
                                                        Editar
                                                    </Button>
                                                </TableCell>
                                            )}
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>

            {editing && (
                <AssetDialog
                    asset={editing === 'new' ? null : editing}
                    options={options}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

function AssetDialog({
    asset,
    options,
    onClose,
}: {
    asset: Asset | null;
    options: Props['options'];
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: asset?.name ?? '',
        category: asset?.category ?? options.categories[0]?.value ?? '',
        value: asset ? String(asset.value) : '',
        acquired_on: asset?.acquired_on ?? '',
        location: asset?.location ?? '',
        condition: asset?.condition ?? 'bueno',
        notes: asset?.notes ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (asset) {
            put(`/finanzas/patrimonio/${asset.id}`, opts);
        } else {
            post('/finanzas/patrimonio', opts);
        }
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {asset ? 'Editar bien' : 'Registrar bien'}
                        </DialogTitle>
                    </DialogHeader>
                    <FormField
                        label="Nombre"
                        htmlFor="name"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                        />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Categoría"
                            htmlFor="category"
                            required
                            error={errors.category}
                        >
                            <NativeSelect
                                id="category"
                                value={data.category}
                                onChange={(e) =>
                                    setData('category', e.target.value)
                                }
                            >
                                {options.categories.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Valor (MXN)"
                            htmlFor="value"
                            required
                            error={errors.value}
                        >
                            <Input
                                id="value"
                                type="number"
                                min="0"
                                step="0.01"
                                value={data.value}
                                onChange={(e) =>
                                    setData('value', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Fecha de adquisición"
                            htmlFor="acquired_on"
                            error={errors.acquired_on}
                        >
                            <Input
                                id="acquired_on"
                                type="date"
                                value={data.acquired_on}
                                onChange={(e) =>
                                    setData('acquired_on', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Estado"
                            htmlFor="condition"
                            required
                            error={errors.condition}
                        >
                            <NativeSelect
                                id="condition"
                                value={data.condition}
                                onChange={(e) =>
                                    setData('condition', e.target.value)
                                }
                            >
                                {options.conditions.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                    </div>
                    <FormField
                        label="Ubicación"
                        htmlFor="location"
                        error={errors.location}
                    >
                        <Input
                            id="location"
                            value={data.location}
                            onChange={(e) =>
                                setData('location', e.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Notas"
                        htmlFor="notes"
                        error={errors.notes}
                    >
                        <Textarea
                            id="notes"
                            value={data.notes}
                            onChange={(e) => setData('notes', e.target.value)}
                        />
                    </FormField>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

Patrimonio.layout = {
    breadcrumbs: [
        { title: 'Finanzas', href: '/finanzas' },
        { title: 'Patrimonio', href: '/finanzas/patrimonio' },
    ],
};
