import { router, useForm } from "@inertiajs/react";
import { Pencil, Plus, Trash2 } from "lucide-react";
import type { FormEvent } from "react";
import { useState } from "react";
import EmptyState from "@/components/empty-state";
import FormField from "@/components/form-field";
import type {
    PlanItem,
    Option,
    StaffOption,
} from "@/components/residentes/types";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";

const tone = {
    activa: "success",
    pausada: "warning",
    concluida: "neutral",
} as const;

export default function PlanSection({
    residentId,
    items,
    canEdit,
    types,
    statuses,
    staff,
}: {
    residentId: number;
    items: PlanItem[];
    canEdit: boolean;
    types: Option[];
    statuses: Option[];
    staff: StaffOption[];
}) {
    const [editing, setEditing] = useState<{
        open: boolean;
        item: PlanItem | null;
    }>({ open: false, item: null });

    const remove = (item: PlanItem) => {
        if (
            confirm(`¿Quitar «${item.therapy_label}» del plan de tratamiento?`)
        ) {
            router.delete(`/residentes/${residentId}/plan/${item.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <Card>
            <CardHeader className="flex flex-row items-center justify-between">
                <CardTitle>Plan de tratamiento</CardTitle>
                {canEdit && (
                    <Button
                        size="sm"
                        variant="outline"
                        onClick={() => setEditing({ open: true, item: null })}
                    >
                        <Plus /> Agregar
                    </Button>
                )}
            </CardHeader>
            <CardContent>
                {items.length === 0 ? (
                    <EmptyState
                        title="Sin plan de tratamiento"
                        description="El personal clínico asignado registra aquí las terapias del residente."
                    />
                ) : (
                    <ul className="divide-y">
                        {items.map((item) => (
                            <li
                                key={item.id}
                                className="flex flex-col gap-2 py-3 md:flex-row md:items-center md:justify-between"
                            >
                                <div className="grid flex-1 gap-1 md:grid-cols-3 md:items-center">
                                    <span className="font-medium">
                                        {item.therapy_label}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {item.responsible ?? "Sin responsable"}
                                    </span>
                                    <span className="text-sm text-muted-foreground">
                                        {item.frequency}
                                    </span>
                                </div>
                                <div className="flex items-center gap-1">
                                    <StatusBadge
                                        tone={
                                            tone[
                                                item.status as keyof typeof tone
                                            ] ?? "neutral"
                                        }
                                    >
                                        {item.status_label}
                                    </StatusBadge>
                                    {canEdit && (
                                        <>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Editar"
                                                onClick={() =>
                                                    setEditing({
                                                        open: true,
                                                        item,
                                                    })
                                                }
                                            >
                                                <Pencil />
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                title="Quitar"
                                                onClick={() => remove(item)}
                                            >
                                                <Trash2 />
                                            </Button>
                                        </>
                                    )}
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </CardContent>

            {editing.open && (
                <PlanDialog
                    key={editing.item?.id ?? "new"}
                    residentId={residentId}
                    item={editing.item}
                    types={types}
                    statuses={statuses}
                    staff={staff}
                    onClose={() => setEditing({ open: false, item: null })}
                />
            )}
        </Card>
    );
}

function PlanDialog({
    residentId,
    item,
    types,
    statuses,
    staff,
    onClose,
}: {
    residentId: number;
    item: PlanItem | null;
    types: Option[];
    statuses: Option[];
    staff: StaffOption[];
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        therapy_type: item?.therapy_type ?? types[0]?.value ?? "individual",
        responsible_id: item?.responsible_id ? String(item.responsible_id) : "",
        frequency: item?.frequency ?? "",
        status: item?.status ?? "activa",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (item) {
            put(`/residentes/${residentId}/plan/${item.id}`, options);
        } else {
            post(`/residentes/${residentId}/plan`, options);
        }
    };

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {item
                                ? "Editar terapia"
                                : "Agregar al plan de tratamiento"}
                        </DialogTitle>
                    </DialogHeader>
                    <FormField
                        label="Tipo de terapia"
                        htmlFor="therapy_type"
                        required
                        error={errors.therapy_type}
                    >
                        <NativeSelect
                            id="therapy_type"
                            value={data.therapy_type}
                            onChange={(e) =>
                                setData("therapy_type", e.target.value)
                            }
                        >
                            {types.map((t) => (
                                <option key={t.value} value={t.value}>
                                    {t.label}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    <FormField
                        label="Responsable"
                        htmlFor="responsible_id"
                        error={errors.responsible_id}
                    >
                        <NativeSelect
                            id="responsible_id"
                            value={data.responsible_id}
                            onChange={(e) =>
                                setData("responsible_id", e.target.value)
                            }
                        >
                            <option value="">Sin responsable</option>
                            {staff.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label} · {s.role}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    <FormField
                        label="Frecuencia"
                        htmlFor="frequency"
                        required
                        error={errors.frequency}
                    >
                        <Input
                            id="frequency"
                            value={data.frequency}
                            onChange={(e) =>
                                setData("frequency", e.target.value)
                            }
                            placeholder="2 veces por semana"
                        />
                    </FormField>
                    <FormField
                        label="Estatus"
                        htmlFor="plan_status"
                        error={errors.status}
                    >
                        <NativeSelect
                            id="plan_status"
                            value={data.status}
                            onChange={(e) => setData("status", e.target.value)}
                        >
                            {statuses.map((s) => (
                                <option key={s.value} value={s.value}>
                                    {s.label}
                                </option>
                            ))}
                        </NativeSelect>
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
