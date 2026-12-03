import { useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import FormField from "@/components/form-field";
import { Button } from "@/components/ui/button";
import { Checkbox } from "@/components/ui/checkbox";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { Textarea } from "@/components/ui/textarea";
import type { Item, ItemOptions } from "./types";

/** Alta o edición de un artículo consumible. */
export default function ItemDialog({
    item,
    options,
    defaultCategory,
    onClose,
}: {
    item: Item | null;
    options: ItemOptions;
    defaultCategory?: number | null;
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: item?.name ?? "",
        category_id: String(
            item?.category_id ??
                defaultCategory ??
                options.categories[0]?.value ??
                "",
        ),
        unit: item?.unit ?? "pieza",
        min_stock: item ? String(item.min_stock) : "",
        location: item?.location ?? "",
        notes: item?.notes ?? "",
        active: item?.active ?? true,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = { preserveScroll: true, onSuccess: onClose };
        if (item) {
            put(`/inventario/articulos/${item.id}`, opts);
        } else {
            post("/inventario/articulos", opts);
        }
    };

    return (
        <Dialog open onOpenChange={(v) => !v && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {item ? "Editar artículo" : "Nuevo artículo"}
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
                            placeholder="Ej. Paracetamol 500 mg"
                            onChange={(e) => setData("name", e.target.value)}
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
                                    setData("category_id", e.target.value)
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
                            label="Unidad"
                            htmlFor="unit"
                            required
                            error={errors.unit}
                        >
                            <NativeSelect
                                id="unit"
                                value={data.unit}
                                onChange={(e) =>
                                    setData("unit", e.target.value)
                                }
                            >
                                {options.units.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Existencia mínima"
                            htmlFor="min_stock"
                            hint="Avisa cuando la existencia baje de aquí."
                            error={errors.min_stock}
                        >
                            <Input
                                id="min_stock"
                                type="number"
                                min="0"
                                step="0.01"
                                value={data.min_stock}
                                onChange={(e) =>
                                    setData("min_stock", e.target.value)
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
                                placeholder="Ej. Botiquín, bodega"
                                onChange={(e) =>
                                    setData("location", e.target.value)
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
                            onChange={(e) => setData("notes", e.target.value)}
                        />
                    </FormField>
                    {item && (
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.active}
                                onCheckedChange={(v) =>
                                    setData("active", v === true)
                                }
                            />
                            Artículo activo (desmarca para dejar de usarlo)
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
