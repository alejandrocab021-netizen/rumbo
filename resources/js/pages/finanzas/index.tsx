import { Head, Link, router } from "@inertiajs/react";
import { Download, FileText, Lock, Paperclip, Plus } from "lucide-react";
import { useState } from "react";
import CancelDialog from "@/components/finanzas/cancel-dialog";
import FinanceNav from "@/components/finanzas/finance-nav";
import MonthSelect from "@/components/finanzas/month-select";
import ReceiptPreview from "@/components/finanzas/receipt-preview";
import SignedAmount from "@/components/finanzas/signed-amount";
import type {
    Closure,
    MonthSummary,
    Movement,
    Option,
    Receipt,
} from "@/components/finanzas/types";
import EmptyState from "@/components/empty-state";
import PageHeader from "@/components/page-header";
import StatCard from "@/components/stat-card";
import StatusBadge from "@/components/status-badge";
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
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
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

type Props = {
    month: {
        value: string;
        label: string;
        closed: boolean;
        can_close: boolean;
    };
    months: Option[];
    summary: MonthSummary;
    closure: Closure | null;
    pendingClosures: { id: number; label: string }[];
    movements: Movement[];
    lastReceipt: Receipt | null;
};

export default function FinanzasIndex({
    month,
    months,
    summary,
    closure,
    pendingClosures,
    movements,
    lastReceipt,
}: Props) {
    const canManage = useCan("finance.manage");
    const [confirmClose, setConfirmClose] = useState(false);
    const [closing, setClosing] = useState(false);

    const maxIncome = Math.max(
        1,
        ...summary.income_by_category.map((c) => c.amount),
    );
    const year = month.value.slice(0, 4);
    const monthName = month.label.split(" ")[0];

    const closeMonth = () => {
        setClosing(true);
        router.post(
            "/finanzas/cierres",
            { month: month.value },
            {
                onFinish: () => {
                    setClosing(false);
                    setConfirmClose(false);
                },
            },
        );
    };

    return (
        <>
            <Head title="Finanzas" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`Ejercicio ${year} · ${monthName}`}
                    title="Finanzas"
                    actions={
                        <>
                            <MonthSelect
                                value={month.value}
                                options={months}
                                url="/finanzas"
                            />
                            {canManage && !month.closed && (
                                <>
                                    <Button variant="outline" asChild>
                                        <Link href="/finanzas/movimientos/nuevo?tipo=ingreso&recibo=1">
                                            <FileText /> Emitir recibo simple
                                        </Link>
                                    </Button>
                                    <Button asChild>
                                        <Link href="/finanzas/movimientos/nuevo">
                                            <Plus /> Registrar movimiento
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </>
                    }
                />

                <FinanceNav />

                {pendingClosures.map((p) => (
                    <div
                        key={p.id}
                        role="status"
                        className="flex flex-col gap-2 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 md:flex-row md:items-center md:justify-between"
                    >
                        <span>
                            <strong>{p.label}</strong> está cerrado y espera la
                            firma de revisión del Comité de Vigilancia.
                        </span>
                        <Link
                            href={`/finanzas/cierres/${p.id}`}
                            className="font-semibold underline-offset-4 hover:underline"
                        >
                            Ver cierre de {p.label.split(" ")[0].toLowerCase()}
                        </Link>
                    </div>
                ))}

                <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <StatCard
                        label="Ingresos"
                        value={formatMoney(summary.income)}
                        detail={month.label}
                    />
                    <StatCard
                        label="Egresos"
                        value={formatMoney(summary.expense)}
                        detail={month.label}
                    />
                    <StatCard
                        label="Balance del mes"
                        value={
                            <span
                                className={
                                    summary.balance < 0
                                        ? "text-red-700"
                                        : "text-emerald-700"
                                }
                            >
                                {summary.balance < 0 ? "-" : "+"}
                                {formatMoney(Math.abs(summary.balance))}
                            </span>
                        }
                    />
                    <StatCard
                        label="Presupuesto ejercido"
                        value={
                            summary.budget_used_percent === null
                                ? "—"
                                : `${summary.budget_used_percent}%`
                        }
                        detail={
                            summary.budget > 0 ? (
                                `de ${formatMoney(summary.budget)}`
                            ) : (
                                <Link
                                    href={`/finanzas/presupuesto?mes=${month.value}`}
                                    className="underline-offset-4 hover:underline"
                                >
                                    Definir presupuesto
                                </Link>
                            )
                        }
                    />
                </div>

                <Card className="gap-0 py-0">
                    <CardContent className="flex flex-col gap-3 px-4 py-3 text-sm md:flex-row md:items-center md:justify-between">
                        {closure ? (
                            <div className="flex flex-wrap items-center gap-2">
                                <Lock className="size-4 text-muted-foreground" />
                                <span>
                                    {month.label} está cerrado; sus movimientos
                                    ya no se pueden editar.
                                </span>
                                {closure.signed ? (
                                    <StatusBadge tone="success">
                                        Firmado por el Comité
                                    </StatusBadge>
                                ) : closure.awaiting_signature ? (
                                    <StatusBadge tone="warning">
                                        Firma del Comité pendiente
                                    </StatusBadge>
                                ) : null}
                            </div>
                        ) : (
                            <span className="text-muted-foreground">
                                {month.label} está abierto. Al cerrarlo se
                                genera el PDF del cierre y ya no se podrán
                                registrar ni cancelar movimientos de ese mes.
                            </span>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={`/finanzas/exportar?mes=${month.value}`}
                                >
                                    <Download /> Exportar CSV
                                </a>
                            </Button>
                            {closure && (
                                <Button variant="outline" size="sm" asChild>
                                    <Link
                                        href={`/finanzas/cierres/${closure.id}`}
                                    >
                                        Ver cierre
                                    </Link>
                                </Button>
                            )}
                            {canManage && month.can_close && (
                                <Button
                                    size="sm"
                                    onClick={() => setConfirmClose(true)}
                                >
                                    <Lock /> Cerrar {monthName.toLowerCase()}
                                </Button>
                            )}
                        </div>
                    </CardContent>
                </Card>

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>Movimientos recientes</CardTitle>
                            <CardDescription>
                                {summary.count} movimientos vigentes en{" "}
                                {month.label.toLowerCase()}.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {movements.length === 0 ? (
                                <EmptyState
                                    title="Sin movimientos en este mes"
                                    description="Registra ingresos y egresos para ver el balance."
                                />
                            ) : (
                                <Table>
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead>Fecha</TableHead>
                                            <TableHead>Tipo</TableHead>
                                            <TableHead>Concepto</TableHead>
                                            <TableHead>Comprobante</TableHead>
                                            <TableHead className="text-right">
                                                Monto
                                            </TableHead>
                                            {canManage && !month.closed && (
                                                <TableHead>
                                                    <span className="sr-only">
                                                        Acciones
                                                    </span>
                                                </TableHead>
                                            )}
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {movements.map((m) => (
                                            <MovementRow
                                                key={m.id}
                                                movement={m}
                                                editable={
                                                    canManage && !month.closed
                                                }
                                            />
                                        ))}
                                    </TableBody>
                                </Table>
                            )}
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Ingresos por origen</CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {summary.income_by_category.map((c) => (
                                    <div key={c.category} className="space-y-1">
                                        <div className="flex justify-between text-sm">
                                            <span>{c.label}</span>
                                            <span className="font-medium tabular-nums">
                                                {formatMoney(c.amount)}
                                            </span>
                                        </div>
                                        <div className="h-2 rounded-full bg-muted">
                                            <div
                                                className="h-2 rounded-full bg-primary"
                                                style={{
                                                    width: `${Math.round((c.amount / maxIncome) * 100)}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ))}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>
                                    Vista previa · recibo simple
                                </CardTitle>
                            </CardHeader>
                            <CardContent className="space-y-3">
                                {lastReceipt ? (
                                    <>
                                        <ReceiptPreview receipt={lastReceipt} />
                                        <div className="flex gap-2">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={`/finanzas/recibos/${lastReceipt.id}/pdf`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    Descargar PDF
                                                </a>
                                            </Button>
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link href="/finanzas/recibos">
                                                    Ver todos
                                                </Link>
                                            </Button>
                                        </div>
                                    </>
                                ) : (
                                    <p className="text-sm text-muted-foreground">
                                        Aún no se han emitido recibos.
                                    </p>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>

            <Dialog open={confirmClose} onOpenChange={setConfirmClose}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Cerrar {month.label}</DialogTitle>
                        <DialogDescription>
                            Se generará el PDF del cierre con los totales por
                            categoría y la lista de movimientos. Después ya no
                            se podrán registrar, editar ni cancelar movimientos
                            de este mes.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid grid-cols-3 gap-2 text-sm">
                        <div>
                            <p className="text-muted-foreground">Ingresos</p>
                            <p className="font-medium">
                                {formatMoney(summary.income)}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Egresos</p>
                            <p className="font-medium">
                                {formatMoney(summary.expense)}
                            </p>
                        </div>
                        <div>
                            <p className="text-muted-foreground">Movimientos</p>
                            <p className="font-medium">{summary.count}</p>
                        </div>
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setConfirmClose(false)}
                        >
                            Volver
                        </Button>
                        <Button onClick={closeMonth} disabled={closing}>
                            Cerrar el mes
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function MovementRow({
    movement: m,
    editable,
}: {
    movement: Movement;
    editable: boolean;
}) {
    return (
        <TableRow className={m.cancelled ? "opacity-60" : undefined}>
            <TableCell className="whitespace-nowrap">
                {formatDate(m.date, { day: "numeric", month: "short" })}
            </TableCell>
            <TableCell>
                <StatusBadge
                    tone={m.type === "ingreso" ? "success" : "neutral"}
                >
                    {m.type === "ingreso" ? "Ingreso" : "Egreso"}
                </StatusBadge>
            </TableCell>
            <TableCell className="min-w-48 whitespace-normal">
                <div className="font-medium">{m.concept}</div>
                <div className="text-xs text-muted-foreground">
                    {m.category_label}
                    {m.party && ` · ${m.party}`}
                    {m.resident && ` · ${m.resident.folio}`}
                </div>
                {m.cancelled && (
                    <div className="text-xs text-red-700">
                        Cancelado: {m.cancel_reason}
                    </div>
                )}
            </TableCell>
            <TableCell className="whitespace-nowrap">
                {m.receipt ? (
                    <a
                        href={`/finanzas/recibos/${m.receipt.id}/pdf`}
                        target="_blank"
                        rel="noreferrer"
                        className="text-primary underline-offset-4 hover:underline"
                    >
                        Recibo {m.receipt.folio}
                        {m.receipt.cancelled && " (cancelado)"}
                    </a>
                ) : (
                    <span className="text-muted-foreground">
                        {m.voucher_label}
                    </span>
                )}
                {m.has_attachment && (
                    <a
                        href={`/finanzas/movimientos/${m.id}/comprobante`}
                        className="ml-2 inline-flex text-muted-foreground hover:text-foreground"
                        title="Descargar comprobante"
                    >
                        <Paperclip className="size-4" />
                        <span className="sr-only">Descargar comprobante</span>
                    </a>
                )}
            </TableCell>
            <TableCell className="text-right">
                <SignedAmount
                    type={m.type}
                    amount={m.amount}
                    muted={m.cancelled}
                />
            </TableCell>
            {editable && (
                <TableCell className="text-right whitespace-nowrap">
                    {!m.cancelled && (
                        <div className="flex justify-end gap-1">
                            <Button variant="ghost" size="sm" asChild>
                                <Link
                                    href={`/finanzas/movimientos/${m.id}/editar`}
                                >
                                    Editar
                                </Link>
                            </Button>
                            <CancelDialog
                                url={`/finanzas/movimientos/${m.id}/cancelar`}
                                title="Cancelar movimiento"
                                description={
                                    m.receipt && !m.receipt.cancelled
                                        ? `El movimiento no se borra: queda marcado como cancelado y deja de sumar. También se cancelará el recibo ${m.receipt.folio}.`
                                        : "El movimiento no se borra: queda marcado como cancelado y deja de sumar en los totales."
                                }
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
                        </div>
                    )}
                </TableCell>
            )}
        </TableRow>
    );
}

FinanzasIndex.layout = {
    breadcrumbs: [{ title: "Finanzas", href: "/finanzas" }],
};
