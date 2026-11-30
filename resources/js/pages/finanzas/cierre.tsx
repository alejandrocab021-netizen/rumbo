import { Head, useForm } from "@inertiajs/react";
import { FileText, ShieldCheck } from "lucide-react";
import type { FormEvent } from "react";
import ClosureStatus from "@/components/finanzas/closure-status";
import FinanceNav from "@/components/finanzas/finance-nav";
import type { Closure } from "@/components/finanzas/types";
import FormField from "@/components/form-field";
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
import { Input } from "@/components/ui/input";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDateTime, formatMoney } from "@/lib/format";

type Props = {
    closure: Closure & {
        totals_by_category: {
            category: string;
            label: string;
            type: "ingreso" | "egreso";
            amount: number;
        }[];
    };
    requiresSignature: boolean;
    canSign: boolean;
    needsTwoFactorCode: boolean;
};

export default function Cierre({
    closure,
    requiresSignature,
    canSign,
    needsTwoFactorCode,
}: Props) {
    const { data, setData, post, processing, errors, reset } = useForm({
        password: "",
        code: "",
    });

    const sign = (e: FormEvent) => {
        e.preventDefault();
        post(`/finanzas/cierres/${closure.id}/firmar`, {
            preserveScroll: true,
            onFinish: () => reset("password", "code"),
        });
    };

    const balance = closure.total_income - closure.total_expense;

    return (
        <>
            <Head title={`Cierre de ${closure.label}`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Finanzas · Cierre mensual"
                    title={`Cierre de ${closure.label}`}
                    description={
                        <ClosureStatus
                            closure={closure}
                            requiresSignature={requiresSignature}
                        />
                    }
                    actions={
                        <Button variant="outline" asChild>
                            <a
                                href={`/finanzas/cierres/${closure.id}/pdf`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <FileText /> Ver PDF del cierre
                            </a>
                        </Button>
                    }
                />
                <FinanceNav />

                <div className="grid gap-4 sm:grid-cols-3">
                    <StatCard
                        label="Ingresos"
                        value={formatMoney(closure.total_income)}
                    />
                    <StatCard
                        label="Egresos"
                        value={formatMoney(closure.total_expense)}
                    />
                    <StatCard
                        label="Balance del mes"
                        value={`${balance < 0 ? "-" : "+"}${formatMoney(Math.abs(balance))}`}
                        detail={`${closure.movements_count} movimientos vigentes`}
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Totales por categoría</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Categoría</TableHead>
                                        <TableHead>Tipo</TableHead>
                                        <TableHead className="text-right">
                                            Total
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {closure.totals_by_category.map((t) => (
                                        <TableRow key={t.category}>
                                            <TableCell>{t.label}</TableCell>
                                            <TableCell>
                                                {t.type === "ingreso"
                                                    ? "Ingreso"
                                                    : "Egreso"}
                                            </TableCell>
                                            <TableCell className="text-right tabular-nums">
                                                {formatMoney(t.amount)}
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Registro del cierre</CardTitle>
                            <CardDescription>
                                La huella SHA-256 identifica el PDF exacto que
                                se cerró y que firma el Comité.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 text-sm">
                            <dl className="grid gap-3">
                                <div>
                                    <dt className="text-muted-foreground">
                                        Cerró
                                    </dt>
                                    <dd>
                                        {closure.closed_by ?? "—"} ·{" "}
                                        {formatDateTime(closure.closed_at)}
                                    </dd>
                                </div>
                                <div>
                                    <dt className="text-muted-foreground">
                                        Huella del PDF (SHA-256)
                                    </dt>
                                    <dd className="font-mono text-xs break-all">
                                        {closure.pdf_hash}
                                    </dd>
                                </div>
                                {closure.signed && (
                                    <div>
                                        <dt className="text-muted-foreground">
                                            Firma del Comité de Vigilancia
                                        </dt>
                                        <dd>
                                            {closure.signed_by} ·{" "}
                                            {formatDateTime(closure.signed_at)}
                                            {closure.signed_ip &&
                                                ` · IP ${closure.signed_ip}`}
                                        </dd>
                                    </div>
                                )}
                                {!requiresSignature && !closure.signed && (
                                    <p className="text-muted-foreground">
                                        El centro no usa el módulo del Comité de
                                        Vigilancia; este cierre no requiere
                                        firma.
                                    </p>
                                )}
                            </dl>

                            {canSign && (
                                <form
                                    onSubmit={sign}
                                    className="grid gap-4 rounded-lg border bg-muted/40 p-4"
                                >
                                    <div className="flex items-start gap-2">
                                        <ShieldCheck className="mt-0.5 size-5 text-primary" />
                                        <p>
                                            Al firmar confirmas, como Comité de
                                            Vigilancia, que revisaste el PDF del
                                            cierre de {closure.label}. Se
                                            guardan tu nombre, la fecha, tu IP y
                                            la huella del PDF.
                                        </p>
                                    </div>
                                    <FormField
                                        label="Confirma tu contraseña"
                                        htmlFor="password"
                                        required
                                        error={errors.password}
                                    >
                                        <Input
                                            id="password"
                                            type="password"
                                            autoComplete="current-password"
                                            value={data.password}
                                            onChange={(e) =>
                                                setData(
                                                    "password",
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </FormField>
                                    {needsTwoFactorCode && (
                                        <FormField
                                            label="Código de verificación"
                                            htmlFor="code"
                                            required
                                            hint="El código de 6 dígitos de tu app de autenticación."
                                            error={errors.code}
                                        >
                                            <Input
                                                id="code"
                                                inputMode="numeric"
                                                autoComplete="one-time-code"
                                                maxLength={10}
                                                value={data.code}
                                                onChange={(e) =>
                                                    setData(
                                                        "code",
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                    )}
                                    <div className="flex justify-end">
                                        <Button
                                            type="submit"
                                            disabled={processing}
                                        >
                                            Firmar cierre
                                        </Button>
                                    </div>
                                </form>
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

Cierre.layout = {
    breadcrumbs: [
        { title: "Finanzas", href: "/finanzas" },
        { title: "Cierres", href: "/finanzas/cierres" },
    ],
};
