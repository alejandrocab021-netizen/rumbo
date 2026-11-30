import { Head, Link, router, useForm, usePage } from "@inertiajs/react";
import { Pencil, Plus, Power, Trash2 } from "lucide-react";
import type { FormEvent } from "react";
import { useState } from "react";
import EmptyState from "@/components/empty-state";
import FormField from "@/components/form-field";
import InputError from "@/components/input-error";
import PageHeader from "@/components/page-header";
import StatCard from "@/components/stat-card";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Input } from "@/components/ui/input";
import { cn } from "@/lib/utils";

type BedItem = {
    id: number;
    label: string;
    active: boolean;
    occupant: { id: number; folio: string; name: string } | null;
};

type Area = {
    id: number;
    name: string;
    sort_order: number;
    total: number;
    occupied: number;
    beds: BedItem[];
};

type Props = {
    areas: Area[];
    summary: { total: number; occupied: number };
};

export default function Camas({ areas, summary }: Props) {
    const [areaDialog, setAreaDialog] = useState<{
        open: boolean;
        area: Area | null;
    }>({ open: false, area: null });
    const { errors } = usePage().props as { errors: Record<string, string> };
    const pct =
        summary.total > 0
            ? Math.round((summary.occupied / summary.total) * 100)
            : 0;

    const toggle = (bed: BedItem) =>
        router.put(
            `/residentes/camas/${bed.id}`,
            { active: !bed.active },
            { preserveScroll: true },
        );

    const removeBed = (bed: BedItem) => {
        if (confirm(`¿Eliminar la cama ${bed.label}?`)) {
            router.delete(`/residentes/camas/${bed.id}`, {
                preserveScroll: true,
            });
        }
    };

    const removeArea = (area: Area) => {
        if (confirm(`¿Eliminar el área «${area.name}» y sus camas?`)) {
            router.delete(`/residentes/camas/areas/${area.id}`, {
                preserveScroll: true,
            });
        }
    };

    return (
        <>
            <Head title="Áreas y camas" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Residencia"
                    title="Áreas y camas"
                    description="Una cama está ocupada cuando tiene asignado un residente en valoración o en tratamiento. Al registrar el egreso, la cama queda libre."
                    actions={
                        <Button
                            onClick={() =>
                                setAreaDialog({ open: true, area: null })
                            }
                        >
                            <Plus /> Nueva área
                        </Button>
                    }
                />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard label="Camas en servicio" value={summary.total} />
                    <StatCard
                        label="Ocupadas"
                        value={summary.occupied}
                        detail={`${pct}% de ocupación`}
                    />
                    <StatCard
                        label="Libres"
                        value={Math.max(0, summary.total - summary.occupied)}
                    />
                </div>

                <InputError message={errors.bed || errors.area} />

                {areas.length === 0 ? (
                    <EmptyState
                        title="Aún no hay áreas"
                        description="Crea las áreas de tu residencia (por ejemplo, Área de hombres, Área de mujeres, Valoración y desintoxicación) y sus camas."
                    />
                ) : (
                    areas.map((area) => (
                        <Card key={area.id}>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div className="space-y-1.5">
                                    <CardTitle>{area.name}</CardTitle>
                                    <CardDescription>
                                        {area.occupied} de {area.total} camas
                                        ocupadas
                                    </CardDescription>
                                </div>
                                <div className="flex gap-1">
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="Editar área"
                                        onClick={() =>
                                            setAreaDialog({ open: true, area })
                                        }
                                    >
                                        <Pencil />
                                    </Button>
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        title="Eliminar área"
                                        onClick={() => removeArea(area)}
                                    >
                                        <Trash2 />
                                    </Button>
                                </div>
                            </CardHeader>
                            <CardContent className="grid gap-4">
                                <div className="h-2 overflow-hidden rounded-full bg-muted">
                                    <div
                                        className="h-full rounded-full bg-primary"
                                        style={{
                                            width: `${area.total ? Math.round((area.occupied / area.total) * 100) : 0}%`,
                                        }}
                                    />
                                </div>
                                <div className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
                                    {area.beds.map((bed) => (
                                        <div
                                            key={bed.id}
                                            className={cn(
                                                "flex items-center justify-between gap-2 rounded-lg border p-3",
                                                !bed.active &&
                                                    "bg-muted/50 opacity-70",
                                            )}
                                        >
                                            <div className="min-w-0">
                                                <p className="text-sm font-medium">
                                                    Cama {bed.label}
                                                </p>
                                                {bed.occupant ? (
                                                    <Link
                                                        href={`/residentes/${bed.occupant.id}`}
                                                        className="block truncate text-xs text-primary hover:underline"
                                                    >
                                                        {bed.occupant.folio} ·{" "}
                                                        {bed.occupant.name}
                                                    </Link>
                                                ) : (
                                                    <p className="text-xs text-muted-foreground">
                                                        {bed.active
                                                            ? "Libre"
                                                            : "Fuera de servicio"}
                                                    </p>
                                                )}
                                            </div>
                                            {!bed.occupant && (
                                                <div className="flex flex-none">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title={
                                                            bed.active
                                                                ? "Poner fuera de servicio"
                                                                : "Activar"
                                                        }
                                                        onClick={() =>
                                                            toggle(bed)
                                                        }
                                                    >
                                                        <Power />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        title="Eliminar cama"
                                                        onClick={() =>
                                                            removeBed(bed)
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                </div>
                                            )}
                                        </div>
                                    ))}
                                </div>
                                <AddBed areaId={area.id} />
                            </CardContent>
                        </Card>
                    ))
                )}
            </div>

            {areaDialog.open && (
                <AreaDialog
                    area={areaDialog.area}
                    onClose={() => setAreaDialog({ open: false, area: null })}
                />
            )}
        </>
    );
}

function AddBed({ areaId }: { areaId: number }) {
    const { data, setData, post, processing, errors, reset } = useForm({
        residence_area_id: areaId,
        label: "",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post("/residentes/camas", {
            preserveScroll: true,
            onSuccess: () => reset("label"),
        });
    };

    return (
        <form onSubmit={submit} className="flex flex-wrap items-start gap-2">
            <div className="grid gap-1">
                <Input
                    value={data.label}
                    onChange={(e) => setData("label", e.target.value)}
                    placeholder="Número o etiqueta"
                    aria-label="Etiqueta de la cama"
                    className="w-44"
                />
                <InputError message={errors.label} />
            </div>
            <Button
                type="submit"
                variant="outline"
                disabled={processing || !data.label}
            >
                <Plus /> Agregar cama
            </Button>
        </form>
    );
}

function AreaDialog({
    area,
    onClose,
}: {
    area: Area | null;
    onClose: () => void;
}) {
    const { data, setData, post, put, processing, errors } = useForm({
        name: area?.name ?? "",
        beds: "",
        sort_order: area ? String(area.sort_order) : "",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = { preserveScroll: true, onSuccess: onClose };
        if (area) {
            put(`/residentes/camas/areas/${area.id}`, options);
        } else {
            post("/residentes/camas/areas", options);
        }
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {area ? "Editar área" : "Nueva área"}
                        </DialogTitle>
                    </DialogHeader>
                    <FormField
                        label="Nombre del área"
                        htmlFor="area_name"
                        required
                        error={errors.name}
                    >
                        <Input
                            id="area_name"
                            value={data.name}
                            onChange={(e) => setData("name", e.target.value)}
                            placeholder="Área de hombres"
                        />
                    </FormField>
                    {area ? (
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
                                onChange={(e) =>
                                    setData("sort_order", e.target.value)
                                }
                            />
                        </FormField>
                    ) : (
                        <FormField
                            label="Número de camas"
                            htmlFor="beds"
                            error={errors.beds}
                            hint="Se crean numeradas del 1 en adelante. Puedes agregar más después."
                        >
                            <Input
                                id="beds"
                                type="number"
                                min={0}
                                max={100}
                                value={data.beds}
                                onChange={(e) =>
                                    setData("beds", e.target.value)
                                }
                            />
                        </FormField>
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

Camas.layout = {
    breadcrumbs: [
        { title: "Residentes", href: "/residentes" },
        { title: "Áreas y camas", href: "/residentes/camas" },
    ],
};
