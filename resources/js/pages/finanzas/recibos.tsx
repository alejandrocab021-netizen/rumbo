import { Head, Link, router } from "@inertiajs/react";
import type { FormEvent } from "react";
import { useState } from "react";
import CancelDialog from "@/components/finanzas/cancel-dialog";
import FinanceNav from "@/components/finanzas/finance-nav";
import type { Receipt } from "@/components/finanzas/types";
import EmptyState from "@/components/empty-state";
import PageHeader from "@/components/page-header";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDate, formatDateTime, formatMoney } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type Paginated<T> = {
    data: T[];
    links: { url: string | null; label: string; active: boolean }[];
    total: number;
};

export default function Recibos({
    receipts,
    filters,
}: {
    receipts: Paginated<Receipt>;
    filters: { q: string };
}) {
    const canManage = useCan("finance.manage");
    const [q, setQ] = useState(filters.q);

    const search = (e: FormEvent) => {
        e.preventDefault();
        router.get("/finanzas/recibos", q ? { q } : {}, {
            preserveState: true,
        });
    };

    return (
        <>
            <Head title="Recibos simples" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Finanzas"
                    title="Recibos simples"
                    description="Los recibos no se borran: se cancelan con motivo y su PDF dice CANCELADO."
                    actions={
                        canManage && (
                            <Button asChild>
                                <Link href="/finanzas/movimientos/nuevo?tipo=ingreso&recibo=1">
                                    Emitir recibo simple
                                </Link>
                            </Button>
                        )
                    }
                />
                <FinanceNav />

                <form onSubmit={search} className="flex max-w-md gap-2">
                    <Input
                        aria-label="Buscar recibos"
                        placeholder="Buscar por folio, donante o concepto"
                        value={q}
                        onChange={(e) => setQ(e.target.value)}
                    />
                    <Button type="submit" variant="outline">
                        Buscar
                    </Button>
                </form>

                <Card>
                    <CardContent>
                        {receipts.data.length === 0 ? (
                            <EmptyState
                                title="No hay recibos"
                                description="Los recibos se emiten al registrar un ingreso con la opción “Emitir recibo simple de donativo”."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Folio</TableHead>
                                        <TableHead>Fecha</TableHead>
                                        <TableHead>Recibimos de</TableHead>
                                        <TableHead>Concepto</TableHead>
                                        <TableHead className="text-right">
                                            Cantidad
                                        </TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead>
                                            <span className="sr-only">
                                                Acciones
                                            </span>
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {receipts.data.map((r) => (
                                        <TableRow key={r.id}>
                                            <TableCell className="font-medium tabular-nums">
                                                {r.folio}
                                            </TableCell>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(r.date)}
                                            </TableCell>
                                            <TableCell>
                                                {r.received_from}
                                            </TableCell>
                                            <TableCell className="min-w-48 whitespace-normal">
                                                {r.concept}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMoney(r.amount)}
                                            </TableCell>
                                            <TableCell>
                                                {r.cancelled ? (
                                                    <div className="space-y-1">
                                                        <StatusBadge tone="danger">
                                                            Cancelado
                                                        </StatusBadge>
                                                        <p className="text-xs text-muted-foreground">
                                                            {r.cancel_reason} ·{" "}
                                                            {r.cancelled_by},{" "}
                                                            {formatDateTime(
                                                                r.cancelled_at,
                                                            )}
                                                        </p>
                                                    </div>
                                                ) : (
                                                    <StatusBadge tone="success">
                                                        Vigente
                                                    </StatusBadge>
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right whitespace-nowrap">
                                                <div className="flex justify-end gap-1">
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <a
                                                            href={`/finanzas/recibos/${r.id}/pdf`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                        >
                                                            PDF
                                                        </a>
                                                    </Button>
                                                    {canManage &&
                                                        !r.cancelled && (
                                                            <CancelDialog
                                                                url={`/finanzas/recibos/${r.id}/cancelar`}
                                                                title={`Cancelar recibo ${r.folio}`}
                                                                description="El recibo no se borra; queda cancelado con el motivo, tu nombre y la fecha. El movimiento de ingreso sigue vigente: cancélalo aparte si también es un error."
                                                                trigger={
                                                                    <Button
                                                                        variant="ghost"
                                                                        size="sm"
                                                                        className="text-red-700"
                                                                    >
                                                                        Cancelar
                                                                    </Button>
                                                                }
                                                            />
                                                        )}
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>

                {receipts.links.length > 3 && (
                    <nav aria-label="Páginas" className="flex flex-wrap gap-1">
                        {receipts.links.map((link, i) =>
                            link.url ? (
                                <Button
                                    key={i}
                                    variant={
                                        link.active ? "default" : "outline"
                                    }
                                    size="sm"
                                    asChild
                                >
                                    <Link href={link.url} preserveScroll>
                                        <span
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Link>
                                </Button>
                            ) : (
                                <Button
                                    key={i}
                                    variant="outline"
                                    size="sm"
                                    disabled
                                >
                                    <span
                                        dangerouslySetInnerHTML={{
                                            __html: link.label,
                                        }}
                                    />
                                </Button>
                            ),
                        )}
                    </nav>
                )}
            </div>
        </>
    );
}

Recibos.layout = {
    breadcrumbs: [
        { title: "Finanzas", href: "/finanzas" },
        { title: "Recibos", href: "/finanzas/recibos" },
    ],
};
