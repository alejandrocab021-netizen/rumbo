import { Head, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import FormField from '@/components/form-field';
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type Requirement = {
    id: number;
    name: string;
    instructions: string | null;
    photos_required: number;
    required: boolean;
    active: boolean;
    sort_order: number;
    uses: number;
};

/** Catálogo de requisitos de ingreso: cada uno pide una o más fotos del documento. */
export default function Requisitos({
    requirements,
}: {
    requirements: Requirement[];
}) {
    const [editing, setEditing] = useState<Requirement | 'new' | null>(null);

    return (
        <>
            <Head title="Requisitos de ingreso" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Configuración"
                    title="Requisitos de ingreso"
                    description="Documentos que se piden al ingresar. Cada uno lleva su fotografía; los que falten quedan pendientes y no impiden guardar el ingreso."
                    actions={
                        <Button onClick={() => setEditing('new')}>
                            <Plus /> Nuevo requisito
                        </Button>
                    }
                />

                <Card>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-12">
                                        Orden
                                    </TableHead>
                                    <TableHead>Requisito</TableHead>
                                    <TableHead>Fotos</TableHead>
                                    <TableHead>Obligatorio</TableHead>
                                    <TableHead className="text-right">
                                        Expedientes
                                    </TableHead>
                                    <TableHead>
                                        <span className="sr-only">
                                            Acciones
                                        </span>
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {requirements.map((r) => (
                                    <TableRow key={r.id}>
                                        <TableCell className="tabular-nums">
                                            {r.sort_order}
                                        </TableCell>
                                        <TableCell>
                                            <span className="font-medium">
                                                {r.name}
                                            </span>{' '}
                                            {!r.active && (
                                                <StatusBadge>
                                                    Inactivo
                                                </StatusBadge>
                                            )}
                                            {r.instructions && (
                                                <span className="block text-xs text-muted-foreground">
                                                    {r.instructions}
                                                </span>
                                            )}
                                        </TableCell>
                                        <TableCell className="tabular-nums">
                                            {r.photos_required}
                                        </TableCell>
                                        <TableCell>
                                            {r.required ? 'Sí' : 'No'}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {r.uses}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                onClick={() => setEditing(r)}
                                            >
                                                Editar
                                            </Button>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            {editing && (
                <RequirementDialog
                    requirement={editing === 'new' ? null : editing}
                    onClose={() => setEditing(null)}
                />
            )}
        </>
    );
}

function RequirementDialog({
    requirement,
    onClose,
}: {
    requirement: Requirement | null;
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: requirement?.name ?? '',
        instructions: requirement?.instructions ?? '',
        photos_required: String(requirement?.photos_required ?? 1),
        required: requirement?.required ?? true,
        active: requirement?.active ?? true,
        sort_order: requirement ? String(requirement.sort_order) : '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };

        if (requirement) {
            put(`/configuracion/requisitos/${requirement.id}`, opts);
        } else {
            post('/configuracion/requisitos', opts);
        }
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {requirement
                                ? 'Editar requisito'
                                : 'Nuevo requisito'}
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
                        label="Instrucciones para quien lo recibe"
                        htmlFor="instructions"
                        error={errors.instructions}
                    >
                        <Input
                            id="instructions"
                            value={data.instructions}
                            placeholder="Vigente, por ambos lados..."
                            onChange={(e) =>
                                setData('instructions', e.target.value)
                            }
                        />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Fotos que se piden"
                            htmlFor="photos_required"
                            required
                            error={errors.photos_required}
                            hint="Por ejemplo, 2 para frente y reverso."
                        >
                            <Input
                                id="photos_required"
                                type="number"
                                min={1}
                                max={6}
                                value={data.photos_required}
                                onChange={(e) =>
                                    setData('photos_required', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Orden"
                            htmlFor="sort_order"
                            error={errors.sort_order}
                        >
                            <Input
                                id="sort_order"
                                type="number"
                                min={0}
                                value={data.sort_order}
                                placeholder="Al final"
                                onChange={(e) =>
                                    setData('sort_order', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={data.required}
                            onCheckedChange={(v) =>
                                setData('required', v === true)
                            }
                        />
                        Obligatorio (si falta, el expediente queda con
                        documentación incompleta)
                    </label>
                    {requirement && (
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.active}
                                onCheckedChange={(v) =>
                                    setData('active', v === true)
                                }
                            />
                            Activo (los inactivos ya no se piden en nuevos
                            ingresos)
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

Requisitos.layout = {
    breadcrumbs: [
        { title: 'Configuración', href: '/configuracion' },
        { title: 'Requisitos de ingreso', href: '/configuracion/requisitos' },
    ],
};
