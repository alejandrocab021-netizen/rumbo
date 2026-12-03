import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
import InventoryNav from '@/components/inventario/inventory-nav';
import type { Option } from '@/components/inventario/types';
import PageHeader from '@/components/page-header';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { useCan } from '@/lib/permissions';

type Category = {
    id: number;
    name: string;
    kind: string;
    kind_label: string;
    tracks_expiry: boolean;
    active: boolean;
    count: number;
};

type Props = { categories: Category[]; kinds: Option[] };

export default function Categorias({ categories, kinds }: Props) {
    const canManage = useCan('inventory.manage');
    const [editing, setEditing] = useState<Category | 'new' | null>(null);

    return (
        <>
            <Head title="Categorías de inventario" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Inventario"
                    title="Categorías"
                    description="Las consumibles llevan existencias por lote; los activos son piezas individuales con responsable."
                    actions={
                        canManage && (
                            <Button onClick={() => setEditing('new')}>
                                <Plus /> Nueva categoría
                            </Button>
                        )
                    }
                />
                <InventoryNav />

                <Card>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Categoría</TableHead>
                                    <TableHead>Tipo</TableHead>
                                    <TableHead>Caducidad</TableHead>
                                    <TableHead className="text-right">
                                        Registros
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
                                {categories.map((c) => (
                                    <TableRow key={c.id}>
                                        <TableCell className="font-medium">
                                            {c.name}{' '}
                                            {!c.active && (
                                                <StatusBadge>
                                                    Inactiva
                                                </StatusBadge>
                                            )}
                                        </TableCell>
                                        <TableCell>{c.kind_label}</TableCell>
                                        <TableCell>
                                            {c.tracks_expiry ? 'Sí' : '—'}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {c.count}
                                        </TableCell>
                                        {canManage && (
                                            <TableCell className="text-right">
                                                <Button
                                                    variant="ghost"
                                                    size="sm"
                                                    onClick={() =>
                                                        setEditing(c)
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
                    </CardContent>
                </Card>
            </div>

            {editing && (
                <CategoryDialog
                    category={editing === 'new' ? null : editing}
                    kinds={kinds}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

function CategoryDialog({
    category,
    kinds,
    onClose,
}: {
    category: Category | null;
    kinds: Option[];
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: category?.name ?? '',
        kind: category?.kind ?? 'consumible',
        tracks_expiry: category?.tracks_expiry ?? false,
        active: category?.active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (category) {
            put(`/inventario/categorias/${category.id}`, opts);
        } else {
            post('/inventario/categorias', opts);
        }
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {category ? 'Editar categoría' : 'Nueva categoría'}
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
                    <FormField
                        label="Tipo"
                        htmlFor="kind"
                        required
                        error={errors.kind}
                    >
                        <NativeSelect
                            id="kind"
                            value={data.kind}
                            disabled={!!category && category.count > 0}
                            onChange={(e) => setData('kind', e.target.value)}
                        >
                            {kinds.map((k) => (
                                <option key={k.value} value={k.value}>
                                    {k.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    {data.kind === 'consumible' && (
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.tracks_expiry}
                                onCheckedChange={(v) =>
                                    setData('tracks_expiry', v === true)
                                }
                            />
                            Controla fecha de caducidad (obligatoria en cada
                            entrada)
                        </label>
                    )}
                    {category && (
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.active}
                                onCheckedChange={(v) =>
                                    setData('active', v === true)
                                }
                            />
                            Categoría activa
                        </label>
                    )}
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

Categorias.layout = {
    breadcrumbs: [
        { title: 'Inventario', href: '/inventario' },
        { title: 'Categorías', href: '/inventario/categorias' },
    ],
};
