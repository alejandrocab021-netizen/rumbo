import { Head, useForm } from "@inertiajs/react";
import type { FormEvent } from "react";
import FinanceNav from "@/components/finanzas/finance-nav";
import MonthSelect from "@/components/finanzas/month-select";
import InputError from "@/components/input-error";
import PageHeader from "@/components/page-header";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatMoney } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type Row = { category: string; label: string; amount: number; spent: number };

function monthOptions(current: string) {
    const out: { value: string; label: string }[] = [];
    const now = new Date();
    const start = new Date(now.getFullYear(), now.getMonth() + 2, 1);
    for (let i = 0; i < 16; i++) {
        const d = new Date(start.getFullYear(), start.getMonth() - i, 1);
        const value = `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, "0")}`;
        const label = new Intl.DateTimeFormat("es-MX", {
            month: "long",
            year: "numeric",
        })
            .format(d)
            .replace(" de ", " ");
        out.push({
            value,
            label: label.charAt(0).toUpperCase() + label.slice(1),
        });
    }
    if (!out.some((o) => o.value === current)) {
        out.push({ value: current, label: current });
    }
    return out;
}

export default function Presupuesto({
    month,
    rows,
    copiedFrom,
}: {
    month: { value: string; label: string; closed: boolean };
    rows: Row[];
    copiedFrom: string | null;
}) {
    const canManage = useCan("finance.manage") && !month.closed;
    const { data, setData, put, processing, errors } = useForm<{
        month: string;
        amounts: Record<string, string>;
    }>({
        month: month.value,
        amounts: Object.fromEntries(
            rows.map((r) => [r.category, r.amount ? String(r.amount) : ""]),
        ),
    });

    const total = Object.values(data.amounts).reduce(
        (s, v) => s + (Number(v) || 0),
        0,
    );
    const spent = rows.reduce((s, r) => s + r.spent, 0);

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put("/finanzas/presupuesto");
    };

    return (
        <>
            <Head title="Presupuesto" />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Finanzas"
                    title="Presupuesto mensual de egresos"
                    description="Define cuánto planeas gastar por categoría. El panel compara lo ejercido contra este presupuesto."
                    actions={
                        <MonthSelect
                            value={month.value}
                            options={monthOptions(month.value)}
                            url="/finanzas/presupuesto"
                        />
                    }
                />
                <FinanceNav />

                <form onSubmit={submit}>
                    <Card>
                        <CardHeader>
                            <CardTitle>{month.label}</CardTitle>
                            <CardDescription>
                                {month.closed
                                    ? "El mes está cerrado; su presupuesto ya no se puede cambiar."
                                    : copiedFrom
                                      ? `Aún no hay presupuesto para este mes. Se muestran los montos de ${copiedFrom} como punto de partida; guarda para usarlos.`
                                      : "Escribe el monto mensual de cada categoría."}
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Categoría</TableHead>
                                        <TableHead className="w-48">
                                            Presupuesto
                                        </TableHead>
                                        <TableHead className="text-right">
                                            Ejercido
                                        </TableHead>
                                        <TableHead className="text-right">
                                            %
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.map((r) => {
                                        const budget =
                                            Number(data.amounts[r.category]) ||
                                            0;
                                        const pct =
                                            budget > 0
                                                ? Math.round(
                                                      (r.spent / budget) * 100,
                                                  )
                                                : null;
                                        const key =
                                            `amounts.${r.category}` as const;
                                        return (
                                            <TableRow key={r.category}>
                                                <TableCell>{r.label}</TableCell>
                                                <TableCell>
                                                    <Input
                                                        aria-label={`Presupuesto de ${r.label}`}
                                                        type="number"
                                                        min="0"
                                                        step="0.01"
                                                        value={
                                                            data.amounts[
                                                                r.category
                                                            ] ?? ""
                                                        }
                                                        disabled={!canManage}
                                                        onChange={(e) =>
                                                            setData("amounts", {
                                                                ...data.amounts,
                                                                [r.category]:
                                                                    e.target
                                                                        .value,
                                                            })
                                                        }
                                                    />
                                                    <InputError
                                                        message={
                                                            (
                                                                errors as Record<
                                                                    string,
                                                                    string
                                                                >
                                                            )[key]
                                                        }
                                                    />
                                                </TableCell>
                                                <TableCell className="text-right tabular-nums">
                                                    {formatMoney(r.spent)}
                                                </TableCell>
                                                <TableCell
                                                    className={`text-right tabular-nums ${pct !== null && pct > 100 ? "font-medium text-red-700" : ""}`}
                                                >
                                                    {pct === null
                                                        ? "—"
                                                        : `${pct}%`}
                                                </TableCell>
                                            </TableRow>
                                        );
                                    })}
                                    <TableRow className="font-medium">
                                        <TableCell>Total</TableCell>
                                        <TableCell className="tabular-nums">
                                            {formatMoney(total)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {formatMoney(spent)}
                                        </TableCell>
                                        <TableCell className="text-right tabular-nums">
                                            {total > 0
                                                ? `${Math.round((spent / total) * 100)}%`
                                                : "—"}
                                        </TableCell>
                                    </TableRow>
                                </TableBody>
                            </Table>
                            <InputError message={errors.month} />
                            {canManage && (
                                <div className="flex justify-end">
                                    <Button type="submit" disabled={processing}>
                                        Guardar presupuesto
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                </form>
            </div>
        </>
    );
}

Presupuesto.layout = {
    breadcrumbs: [
        { title: "Finanzas", href: "/finanzas" },
        { title: "Presupuesto", href: "/finanzas/presupuesto" },
    ],
};
