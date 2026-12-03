import { Head, Link, router } from "@inertiajs/react";
import { Plus } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import EmptyState from "@/components/empty-state";
import AssetDialog from "@/components/inventario/asset-dialog";
import AssetStatusDialog from "@/components/inventario/asset-status-dialog";
import InventoryNav from "@/components/inventario/inventory-nav";
import type { Asset, AssetOptions } from "@/components/inventario/types";
import { assetStatusTone } from "@/components/inventario/types";
import PageHeader from "@/components/page-header";
import StatCard from "@/components/stat-card";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDate } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type Filters = { categoria: number | null; estado: string; buscar: string };

type Props = {
    assets: Asset[];
    filters: Filters;
    stats: {
        total: number;
        en_uso: number;
        prestado: number;
        overdue: number;
        reparacion: number;
    };
    options: AssetOptions;
};

export default function Activos({ assets, filters, stats, options }: Props) {
    const canManage = useCan("inventory.manage");
    const [creating, setCreating] = useState(false);
    const [changing, setChanging] = useState<Asset | null>(null);
    const [q, setQ] = useState(filters.buscar);
    const first = useRef(true);

    const go = (patch: Partial<Filters>) => {
        const f = { ...filters, buscar: q, ...patch };
        router.get(
            "/inventario/activos",
            {
                categoria: f.categoria || undefined,
                estado: f.estado || undefined,
                buscar: f.buscar || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    };

    useEffect(() => {
        if (first.current) {
            first.current = false;
            return;
        }
        const timer = setTimeout(() => go({ buscar: q }), 300);
        return () => clearTimeout(timer);
    }, [q]);

    return (
        <>
            <Head title="Activos" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Inventario"
                    title="Activos"
                    description="Herramientas, mobiliario y equipo, con responsable y préstamos."
                    actions={
                        canManage &&
                        options.categories.length > 0 && (
                            <Button onClick={() => setCreating(true)}>
                                <Plus /> Nuevo activo
                            </Button>
                        )
                    }
                />
                <InventoryNav />

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Activos registrados"
                        value={stats.total}
                        detail="Sin contar bajas"
                    />
                    <StatCard label="En uso" value={stats.en_uso} />
                    <StatCard
                        label="En préstamo"
                        value={stats.prestado}
                        detail={
                            stats.overdue > 0
                                ? `${stats.overdue} con devolución vencida`
                                : undefined
                        }
                    />
                    <StatCard label="En reparación" value={stats.reparacion} />
                </div>

                <div className="flex flex-wrap items-center gap-3">
                    <Input
                        className="w-full sm:w-64"
                        placeholder="Buscar por nombre, folio o serie"
                        aria-label="Buscar activo"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    <NativeSelect
                        className="w-full sm:w-56"
                        aria-label="Categoría"
                        value={filters.categoria ?? ""}
                        onChange={(e) =>
                            go({
                                categoria: e.target.value
                                    ? Number(e.target.value)
                                    : null,
                            })
                        }
                    >
                        <option value="">Todas las categorías</option>
                        {options.categories.map((c) => (
                            <option key={c.value} value={c.value}>
                                {c.label}
                            </option>
                        ))}
                    </NativeSelect>
                    <NativeSelect
                        className="w-full sm:w-56"
                        aria-label="Estado"
                        value={filters.estado}
                        onChange={(e) => go({ estado: e.target.value })}
                    >
                        <option value="">Todos (sin bajas)</option>
                        {options.statuses.map((s) => (
                            <option key={s.value} value={s.value}>
                                {s.label}
                            </option>
                        ))}
                    </NativeSelect>
                </div>

                <Card>
                    <CardContent>
                        {assets.length === 0 ? (
                            <EmptyState
                                title="Sin activos"
                                description="Registra herramientas, mobiliario y equipo para saber quién los tiene."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Folio</TableHead>
                                        <TableHead>Activo</TableHead>
                                        <TableHead>Categoría</TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead>Responsable</TableHead>
                                        <TableHead>Ubicación</TableHead>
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
                                            <TableCell className="whitespace-nowrap tabular-nums">
                                                {a.folio}
                                            </TableCell>
                                            <TableCell className="min-w-40 whitespace-normal">
                                                <Link
                                                    href={`/inventario/activos/${a.id}`}
                                                    className="font-medium hover:underline"
                                                >
                                                    {a.name}
                                                </Link>
                                                {a.serial && (
                                                    <div className="text-xs text-muted-foreground">
                                                        Serie {a.serial}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>{a.category}</TableCell>
                                            <TableCell className="space-y-1">
                                                <StatusBadge
                                                    tone={
                                                        assetStatusTone[
                                                            a.status as keyof typeof assetStatusTone
                                                        ] ?? "neutral"
                                                    }
                                                >
                                                    {a.status_label}
                                                </StatusBadge>
                                                {a.due_on && (
                                                    <div
                                                        className={
                                                            a.overdue
                                                                ? "text-xs font-medium text-red-700"
                                                                : "text-xs text-muted-foreground"
                                                        }
                                                    >
                                                        {a.overdue
                                                            ? "Venció "
                                                            : "Devolver "}
                                                        {formatDate(a.due_on)}
                                                    </div>
                                                )}
                                            </TableCell>
                                            <TableCell>
                                                {a.responsible ?? "—"}
                                            </TableCell>
                                            <TableCell>
                                                {a.location ?? "—"}
                                            </TableCell>
                                            {canManage && (
                                                <TableCell className="text-right">
                                                    {a.status !== "baja" && (
                                                        <Button
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                setChanging(a)
                                                            }
                                                        >
                                                            {a.status ===
                                                            "disponible"
                                                                ? "Asignar"
                                                                : "Cambiar estado"}
                                                        </Button>
                                                    )}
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

            {creating && (
                <AssetDialog
                    asset={null}
                    options={options}
                    onClose={() => setCreating(false)}
                />
            )}
            {changing && (
                <AssetStatusDialog
                    asset={changing}
                    options={options}
                    onClose={() => setChanging(null)}
                />
            )}
        </>
    );
}

Activos.layout = {
    breadcrumbs: [
        { title: "Inventario", href: "/inventario" },
        { title: "Activos", href: "/inventario/activos" },
    ],
};
