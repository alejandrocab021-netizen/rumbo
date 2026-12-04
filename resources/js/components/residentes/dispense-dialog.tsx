import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import type { InventoryOption } from '@/components/residentes/types';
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
import { formatDate } from '@/lib/format';

const qty = (n: number) =>
    new Intl.NumberFormat('es-MX', { maximumFractionDigits: 2 }).format(n);

/**
 * Surtir una receta: elige el artículo del inventario (se recuerda en la receta), la cantidad
 * y opcionalmente el lote. Sin lote, sale primero lo que caduca antes.
 */
export default function DispenseDialog({
    residentId,
    prescription,
    inventory,
    onClose,
}: {
    residentId: number;
    prescription: {
        id: number;
        medication: string;
        dose: string;
        inventory_item_id: number | null;
    };
    inventory: InventoryOption[];
    onClose: () => void;
}) {
    const guess =
        prescription.inventory_item_id ??
        inventory.find((i) =>
            i.name
                .toLowerCase()
                .includes(
                    prescription.medication.toLowerCase().split(' ')[0] ?? '',
                ),
        )?.id ??
        null;

    const { data, setData, post, processing, errors } = useForm({
        inventory_item_id: guess ? String(guess) : '',
        quantity: '',
        lot_id: '',
        notes: '',
    });

    const item = inventory.find((i) => String(i.id) === data.inventory_item_id);
    const lot = item?.lots.find((l) => String(l.id) === data.lot_id);
    const available = lot ? lot.quantity : (item?.stock ?? 0);
    const tooMuch = Number(data.quantity) > available;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/residentes/${residentId}/medicacion/${prescription.id}/surtir`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            Surtir {prescription.medication}
                        </DialogTitle>
                        <DialogDescription>
                            {prescription.dose}. Lo que surtas se descuenta del
                            inventario como salida por consumo.
                        </DialogDescription>
                    </DialogHeader>

                    {inventory.length === 0 ? (
                        <p className="text-sm text-muted-foreground">
                            No hay artículos consumibles en el inventario. Da de
                            alta el medicamento en Inventario y registra su
                            entrada.
                        </p>
                    ) : (
                        <>
                            <FormField
                                label="Artículo del inventario"
                                htmlFor="inventory_item_id"
                                error={errors.inventory_item_id}
                            >
                                <NativeSelect
                                    id="inventory_item_id"
                                    value={data.inventory_item_id}
                                    onChange={(e) =>
                                        setData((d) => ({
                                            ...d,
                                            inventory_item_id: e.target.value,
                                            lot_id: '',
                                        }))
                                    }
                                >
                                    <option value="">Elige un artículo…</option>
                                    {inventory.map((i) => (
                                        <option
                                            key={i.id}
                                            value={i.id}
                                            disabled={i.stock <= 0}
                                        >
                                            {i.name} · {qty(i.stock)} {i.unit}
                                            {i.category !== 'Medicamentos'
                                                ? ` (${i.category})`
                                                : ''}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <FormField
                                    label={`Cantidad${item ? ` (${item.unit})` : ''}`}
                                    htmlFor="quantity"
                                    error={
                                        errors.quantity ??
                                        (tooMuch
                                            ? `Solo hay ${qty(available)} disponibles.`
                                            : undefined)
                                    }
                                >
                                    <Input
                                        id="quantity"
                                        type="number"
                                        inputMode="decimal"
                                        min="0.01"
                                        step="0.01"
                                        value={data.quantity}
                                        onChange={(e) =>
                                            setData('quantity', e.target.value)
                                        }
                                        required
                                    />
                                </FormField>
                                <FormField
                                    label="Lote"
                                    htmlFor="lot_id"
                                    error={errors.lot_id}
                                >
                                    <NativeSelect
                                        id="lot_id"
                                        value={data.lot_id}
                                        onChange={(e) =>
                                            setData('lot_id', e.target.value)
                                        }
                                        disabled={!item}
                                    >
                                        <option value="">
                                            Automático (caduca antes)
                                        </option>
                                        {item?.lots.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.code ?? 'Sin código'} ·{' '}
                                                {qty(l.quantity)}
                                                {l.expires_on
                                                    ? ` · cad. ${formatDate(l.expires_on, { day: 'numeric', month: 'short', year: 'numeric' })}`
                                                    : ''}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            </div>

                            <FormField
                                label="Observaciones"
                                htmlFor="notes"
                                error={errors.notes}
                            >
                                <Input
                                    id="notes"
                                    maxLength={150}
                                    value={data.notes}
                                    onChange={(e) =>
                                        setData('notes', e.target.value)
                                    }
                                    placeholder="Opcional"
                                />
                            </FormField>
                        </>
                    )}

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
                            disabled={
                                processing || !item || !data.quantity || tooMuch
                            }
                        >
                            Surtir y descontar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
