import { Link } from "@inertiajs/react";
import { AlertTriangle } from "lucide-react";
import StatCard from "@/components/stat-card";
import { formatMoney } from "@/lib/format";

type FinanzasData = {
    month: string;
    income: number;
    expense: number;
    budget: number;
    budget_used_percent: number | null;
    income_detail: string;
    pending_closures: { id: number; title: string }[];
    can_review: boolean;
};

/** Sección de Finanzas del panel de inicio. */
export default function FinanzasDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const d = data as FinanzasData;

    return (
        <section aria-labelledby="dashboard-finanzas" className="space-y-3">
            <div className="flex items-center justify-between">
                <h2
                    id="dashboard-finanzas"
                    className="text-sm font-medium text-muted-foreground"
                >
                    Finanzas
                </h2>
                <Link
                    href="/finanzas"
                    className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    Ver finanzas
                </Link>
            </div>
            <div className="grid gap-4 sm:grid-cols-2">
                <StatCard
                    label={`Ingresos de ${d.month}`}
                    value={formatMoney(d.income)}
                    detail={d.income_detail}
                />
                <StatCard
                    label={`Egresos de ${d.month}`}
                    value={formatMoney(d.expense)}
                    detail={
                        d.budget_used_percent === null
                            ? "Sin presupuesto definido"
                            : `${d.budget_used_percent}% del presupuesto mensual`
                    }
                />
            </div>
            {d.pending_closures.map((p) => (
                <Link
                    key={p.id}
                    href={`/finanzas/cierres/${p.id}`}
                    className="flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 hover:bg-amber-100"
                >
                    <AlertTriangle className="size-4 shrink-0" />
                    <span>
                        <span className="font-medium">{p.title}</span>
                        <span className="block text-xs">
                            Finanzas, revisión pendiente
                            {d.can_review ? " · Revisa y firma el cierre" : ""}
                        </span>
                    </span>
                </Link>
            ))}
        </section>
    );
}
