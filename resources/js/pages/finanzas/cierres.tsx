import { Head, Link } from "@inertiajs/react";
import ClosureStatus from "@/components/finanzas/closure-status";
import FinanceNav from "@/components/finanzas/finance-nav";
import type { Closure } from "@/components/finanzas/types";
import EmptyState from "@/components/empty-state";
import PageHeader from "@/components/page-header";
import { Card, CardContent } from "@/components/ui/card";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDateTime, formatMoney } from "@/lib/format";

export default function Cierres({
    closures,
    requiresSignature,
}: {
    closures: Closure[];
    requiresSignature: boolean;
}) {
    return (
        <>
            <Head title="Cierres mensuales" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Finanzas"
                    title="Cierres mensuales"
                    description={
                        requiresSignature
                            ? "Cada cierre genera un PDF con su huella digital (SHA-256). El Comité de Vigilancia lo revisa y lo firma."
                            : "Cada cierre genera un PDF con su huella digital (SHA-256)."
                    }
                />
                <FinanceNav />
                <Card>
                    <CardContent>
                        {closures.length === 0 ? (
                            <EmptyState
                                title="Aún no hay meses cerrados"
                                description="Cierra un mes desde el resumen de Finanzas."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Mes</TableHead>
                                        <TableHead className="text-right">
                                            Ingresos
                                        </TableHead>
                                        <TableHead className="text-right">
                                            Egresos
                                        </TableHead>
                                        <TableHead>Cerrado</TableHead>
                                        <TableHead>Estado</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {closures.map((c) => (
                                        <TableRow key={c.id}>
                                            <TableCell>
                                                <Link
                                                    href={`/finanzas/cierres/${c.id}`}
                                                    className="font-medium text-primary underline-offset-4 hover:underline"
                                                >
                                                    {c.label}
                                                </Link>
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMoney(c.total_income)}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMoney(c.total_expense)}
                                            </TableCell>
                                            <TableCell className="text-sm text-muted-foreground">
                                                {formatDateTime(c.closed_at)}
                                                {c.closed_by &&
                                                    ` · ${c.closed_by}`}
                                            </TableCell>
                                            <TableCell>
                                                <ClosureStatus
                                                    closure={c}
                                                    requiresSignature={
                                                        requiresSignature
                                                    }
                                                />
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Cierres.layout = {
    breadcrumbs: [
        { title: "Finanzas", href: "/finanzas" },
        { title: "Cierres", href: "/finanzas/cierres" },
    ],
};
