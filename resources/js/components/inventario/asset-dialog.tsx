import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';
import type { Asset, AssetOptions } from './types';
import { today } from './types';

/** Alta o edición de los datos de un activo (el estado se cambia aparte). */
export default function AssetDialog({
    asset,
    options,
    onClose,
}: {
    asset: Asset | null;
    options: AssetOptions;
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: asset?.name ?? '',
        category_id: String(
            asset?.category_id ?? options.categories[0]?.value ?? '',
        ),
        serial: asset?.serial ?? '',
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
            put(`/inventario/activos/${asset.id}`, opts);
        } else {
            post('/inventario/activos', opts);
        }
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {asset ? `Editar ${asset.folio}` : 'Nuevo activo'}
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
                            placeholder="Ej. Taladro inalámbrico"
                            onChange={(e) => setData('name', e.target.value)}
                        />
                    </FormField>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Categoría"
                            htmlFor="category_id"
                            required
                            error={errors.category_id}
                        >
                            <NativeSelect
                                id="category_id"
                                value={data.category_id}
                                onChange={(e) =>
                                    setData('category_id', e.target.value)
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
                            label="Condición"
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
                        <FormField
                            label="Número de serie"
                            htmlFor="serial"
                            error={errors.serial}
                        >
                            <Input
                                id="serial"
                                value={data.serial}
                                onChange={(e) =>
                                    setData('serial', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Valor (MXN)"
                            htmlFor="value"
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
                                max={today()}
                                value={data.acquired_on}
                                onChange={(e) =>
                                    setData('acquired_on', e.target.value)
                                }
                            />
                        </FormField>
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
                    </div>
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
