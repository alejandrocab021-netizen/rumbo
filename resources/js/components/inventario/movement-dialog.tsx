import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import FormField from "@/components/form-field";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { formatDate } from "@/lib/format";
import type { Item, ItemOptions, Lot } from "./types";
import { formatQty, today } from "./types";

/** Registrar una entrada (nuevo lote) o una salida de un artículo. */
export default function MovementDialog({
    item,
    type,
    options,
    lots = [],
    onClose,
}: {
    item: Item;
    type: "entrada" | "salida";
    options: ItemOptions;
    lots?: Lot[];
    onClose: () => void;
}) {
    const isEntry = type === "entrada";
    const reasons = isEntry ? options.entry_reasons : options.exit_reasons;
    const { data, setData, post, processing, errors } = useForm({
        quantity: "",
        reason: reasons[0]?.value ?? "",
        date: today(),
        lot_code: "",
        expires_on: "",
        lot_id: "",
        notes: "",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(
            `/inventario/articulos/${item.id}/${isEntry ? "entradas" : "salidas"}`,
            { preserveScroll: true, onSuccess: onClose },
        );
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {isEntry ? "Registrar entrada" : "Registrar salida"}
                        </DialogTitle>
                        <DialogDescription>
                            {item.name} · existencia actual{" "}
                            {formatQty(item.stock)}{" "}
                            {item.unit_label.toLowerCase()}
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <FormField
                            label={`Cantidad (${item.unit_label.toLowerCase()})`}
                            htmlFor="quantity"
                            required
                            error={errors.quantity}
                        >
                            <Input
                                id="quantity"
                                type="number"
                                min="0"
                                step="0.01"
                                autoFocus
                                value={data.quantity}
                                onChange={(e) =>
                                    setData("quantity", e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Motivo"
                            htmlFor="reason"
                            required
                            error={errors.reason}
                        >
                            <NativeSelect
                                id="reason"
                                value={data.reason}
                                onChange={(e) =>
                                    setData("reason", e.target.value)
                                }
                            >
                                {reasons.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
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
                                    setData("date", e.target.value)
                                }
                            />
                        </FormField>
                        {isEntry ? (
                            <FormField
                                label="Lote"
                                htmlFor="lot_code"
                                error={errors.lot_code}
                            >
                                <Input
                                    id="lot_code"
                                    value={data.lot_code}
                                    onChange={(e) =>
                                        setData("lot_code", e.target.value)
                                    }
                                />
                            </FormField>
                        ) : (
                            lots.length > 1 && (
                                <FormField
                                    label="Lote"
                                    htmlFor="lot_id"
                                    hint="Si no eliges, sale primero el que caduca antes."
                                    error={errors.lot_id}
                                >
                                    <NativeSelect
                                        id="lot_id"
                                        value={data.lot_id}
                                        onChange={(e) =>
                                            setData("lot_id", e.target.value)
                                        }
                                    >
                                        <option value="">Automático</option>
                                        {lots.map((l) => (
                                            <option key={l.id} value={l.id}>
                                                {l.lot_code ?? "Sin lote"}
                                                {l.expires_on
                                                    ? ` · cad. ${formatDate(l.expires_on)}`
                                                    : ""}{" "}
                                                · {formatQty(l.quantity)}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            )
                        )}
                        {isEntry && (
                            <FormField
                                label="Fecha de caducidad"
                                htmlFor="expires_on"
                                required={item.tracks_expiry}
                                error={errors.expires_on}
                            >
                                <Input
                                    id="expires_on"
                                    type="date"
                                    value={data.expires_on}
                                    onChange={(e) =>
                                        setData("expires_on", e.target.value)
                                    }
                                />
                            </FormField>
                        )}
                    </div>
                    <FormField
                        label="Observaciones"
                        htmlFor="notes"
                        error={errors.notes}
                    >
                        <Input
                            id="notes"
                            value={data.notes}
                            placeholder={
                                isEntry
                                    ? "Ej. proveedor o donante"
                                    : "Ej. área o uso"
                            }
                            onChange={(e) => setData("notes", e.target.value)}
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
                            {isEntry ? "Registrar entrada" : "Registrar salida"}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
