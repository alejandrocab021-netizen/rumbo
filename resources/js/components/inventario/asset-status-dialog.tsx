import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import type { Asset, AssetOptions } from './types';
import { today } from './types';

const needsResponsible = ['en_uso', 'prestado'];

/** Asignar, prestar, devolver, mandar a reparación o dar de baja un activo. */
export default function AssetStatusDialog({
    asset,
    options,
    onClose,
}: {
    asset: Asset;
    options: AssetOptions;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        status: asset.status === 'disponible' ? 'en_uso' : 'disponible',
        responsible_id: asset.responsible_id
            ? String(asset.responsible_id)
            : '',
        due_on: '',
        date: today(),
        notes: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/inventario/activos/${asset.id}/estado`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    const withResponsible = needsResponsible.includes(data.status);

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Cambiar estado</DialogTitle>
                        <DialogDescription>
                            {asset.folio} · {asset.name} · hoy:{' '}
                            {asset.status_label}
                            {asset.responsible ? ` (${asset.responsible})` : ''}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label="Nuevo estado"
                            htmlFor="status"
                            required
                            error={errors.status}
                        >
                            <NativeSelect
                                id="status"
                                value={data.status}
                                onChange={(e) =>
                                    setData('status', e.target.value)
                                }
                            >
                                {options.statuses.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.value === 'disponible'
                                            ? 'Disponible (devuelto)'
                                            : o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Fecha"
                            htmlFor="date"
                            required
                            error={errors.date}
                        >
                            <Input
                                id="date"
                                type="date"
                                max={today()}
                                value={data.date}
                                onChange={(e) =>
                                    setData('date', e.target.value)
                                }
                            />
                        </FormField>
                        {withResponsible && (
                            <FormField
                                label="Responsable"
                                htmlFor="responsible_id"
                                required
                                error={errors.responsible_id}
                            >
                                <NativeSelect
                                    id="responsible_id"
                                    value={data.responsible_id}
                                    onChange={(e) =>
                                        setData(
                                            'responsible_id',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="">Elige una persona</option>
                                    {options.staff.map((o) => (
                                        <option key={o.value} value={o.value}>
                                            {o.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        )}
                        {data.status === 'prestado' && (
                            <FormField
                                label="Devolver a más tardar"
                                htmlFor="due_on"
                                error={errors.due_on}
                            >
                                <Input
                                    id="due_on"
                                    type="date"
                                    min={today()}
                                    value={data.due_on}
                                    onChange={(e) =>
                                        setData('due_on', e.target.value)
                                    }
                                />
                            </FormField>
                        )}
                    </div>
                    <FormField
                        label="Observaciones"
                        htmlFor="notes"
                        required={data.status === 'baja'}
                        hint={
                            data.status === 'baja'
                                ? 'Indica el motivo de la baja. No se puede deshacer.'
                                : undefined
                        }
                        error={errors.notes}
                    >
                        <Input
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
                        <Button
                            type="submit"
                            variant={
                                data.status === 'baja'
                                    ? 'destructive'
                                    : 'default'
                            }
                            disabled={processing}
                        >
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
