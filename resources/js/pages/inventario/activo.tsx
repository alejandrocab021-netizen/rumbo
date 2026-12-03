import { Head } from "@inertiajs/react";
import { Pencil, Repeat } from "lucide-react";
import { useState } from "react";
import AssetDialog from "@/components/inventario/asset-dialog";
import AssetStatusDialog from "@/components/inventario/asset-status-dialog";
import InventoryNav from "@/components/inventario/inventory-nav";
import type {
    Asset,
    AssetEvent,
    AssetOptions,
} from "@/components/inventario/types";
import { assetStatusTone } from "@/components/inventario/types";
import PageHeader from "@/components/page-header";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDate, formatMoney } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type Props = { asset: Asset; events: AssetEvent[]; options: AssetOptions };

export default function Activo({ asset, events, options }: Props) {
    const canManage = useCan("inventory.manage");
    const [editing, setEditing] = useState(false);
    const [changing, setChanging] = useState(false);

    const details: [string, React.ReactNode][] = [
        ["Categoría", asset.category ?? "—"],
        [
            "Estado",
            <StatusBadge
                key="s"
                tone={
                    assetStatusTone[
                        asset.status as keyof typeof assetStatusTone
                    ] ?? "neutral"
                }
            >
                {asset.status_label}
            </StatusBadge>,
        ],
        ["Responsable", asset.responsible ?? "—"],
        [
            "Devolución",
            asset.due_on ? (
                <span
                    className={asset.overdue ? "font-medium text-red-700" : ""}
                >
                    {formatDate(asset.due_on)}
                    {asset.overdue ? " (vencida)" : ""}
                </span>
            ) : (
                "—"
            ),
        ],
        ["Condición", asset.condition_label],
        ["Número de serie", asset.serial ?? "—"],
        ["Ubicación", asset.location ?? "—"],
        ["Adquisición", formatDate(asset.acquired_on)],
        ["Valor", formatMoney(asset.value)],
    ];

    return (
        <>
            <Head title={`${asset.folio} ${asset.name}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`Activo ${asset.folio}`}
                    title={asset.name}
                    actions={
                        canManage &&
                        asset.status !== "baja" && (
                            <div className="flex flex-wrap gap-2">
                                <Button onClick={() => setChanging(true)}>
                                    <Repeat /> Cambiar estado
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => setEditing(true)}
                                >
                                    <Pencil /> Editar
                                </Button>
                            </div>
                        )
                    }
                />
                <InventoryNav />

                <Card>
                    <CardContent>
                        <dl className="grid gap-x-6 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                            {details.map(([label, value]) => (
                                <div key={label}>
                                    <dt className="text-xs text-muted-foreground">
                                        {label}
                                    </dt>
                                    <dd className="text-sm">{value}</dd>
                                </div>
                            ))}
                        </dl>
                        {asset.notes && (
                            <p className="mt-4 text-sm text-muted-foreground">
                                {asset.notes}
                            </p>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Historial</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Fecha</TableHead>
                                    <TableHead>Estado</TableHead>
                                    <TableHead>Responsable</TableHead>
                                    <TableHead>Registró</TableHead>
                                    <TableHead>Observaciones</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {events.map((e) => (
                                    <TableRow key={e.id}>
                                        <TableCell className="whitespace-nowrap">
                                            {formatDate(e.date)}
                                        </TableCell>
                                        <TableCell>{e.status_label}</TableCell>
                                        <TableCell>
                                            {e.responsible ?? "—"}
                                        </TableCell>
                                        <TableCell>{e.user ?? "—"}</TableCell>
                                        <TableCell className="min-w-40 whitespace-normal text-muted-foreground">
                                            {e.notes ?? ""}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>

            {editing && (
                <AssetDialog
                    asset={asset}
                    options={options}
                    onClose={() => setEditing(false)}
                />
            )}
            {changing && (
                <AssetStatusDialog
                    asset={asset}
                    options={options}
                    onClose={() => setChanging(false)}
                />
            )}
        </>
    );
}

Activo.layout = {
    breadcrumbs: [
        { title: "Inventario", href: "/inventario" },
        { title: "Activos", href: "/inventario/activos" },
        { title: "Activo", href: "#" },
    ],
};
