import { Link } from "@inertiajs/react";
import { Pill } from "lucide-react";
import StatCard from "@/components/stat-card";
import type { StatusTone } from "@/components/status-badge";
import StatusBadge from "@/components/status-badge";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { useCan } from "@/lib/permissions";

type ResidentesData = {
    active: number;
    beds_total: number;
    occupancy: number | null;
    sessions_scheduled: number;
    sessions_done: number;
    agenda: {
        id: number;
        resident_id: number;
        time: string;
        title: string;
        therapist: string | null;
        status: string;
        status_label: string;
    }[];
    meds_pending: number;
    meds_next: string | null;
    areas: { name: string; occupied: number; total: number }[];
};

const tones: Record<string, StatusTone> = {
    realizada: "success",
    pendiente: "neutral",
    falto: "danger",
    reprogramada: "warning",
};

/** Sección "Residentes" del panel de inicio: indicadores, agenda de hoy y ocupación. */
export default function ResidentesDashboard({
    data,
}: {
    data: Record<string, unknown>;
}) {
    const d = data as ResidentesData;
    const pendingSessions = d.sessions_scheduled - d.sessions_done;
    const canMedication = useCan("medication.manage");
    const medsClass =
        "flex items-center gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900";
    const medsContent = (
        <>
            <Pill className="size-4 shrink-0" />
            <span>
                <span className="font-medium">
                    {d.meds_pending}{" "}
                    {d.meds_pending === 1 ? "medicamento" : "medicamentos"} por
                    administrar
                </span>
                {d.meds_next && (
                    <span className="block text-xs">
                        Siguiente toma a las {d.meds_next}
                        {canMedication ? " · Registrar tomas" : ""}
                    </span>
                )}
            </span>
        </>
    );

    return (
        <section aria-labelledby="dashboard-residentes" className="space-y-3">
            <div className="flex items-center justify-between">
                <h2
                    id="dashboard-residentes"
                    className="text-sm font-medium text-muted-foreground"
                >
                    Residentes
                </h2>
                <Link
                    href="/residentes"
                    className="text-sm font-medium text-primary underline-offset-4 hover:underline"
                >
                    Ver residentes
                </Link>
            </div>

            <div className="grid gap-4 sm:grid-cols-3">
                <StatCard
                    label="Residentes activos"
                    value={d.active}
                    detail={
                        d.beds_total > 0
                            ? `${d.active} de ${d.beds_total} camas · ${d.occupancy ?? 0}% de ocupación`
                            : "Sin camas configuradas"
                    }
                />
                <StatCard
                    label="Sesiones de hoy"
                    value={`${d.sessions_scheduled} programadas`}
                    detail={`${d.sessions_done} realizadas, ${Math.max(0, pendingSessions)} por atender`}
                />
                <StatCard
                    label="Medicamentos pendientes hoy"
                    value={d.meds_pending}
                    detail={
                        d.meds_pending > 0 && d.meds_next
                            ? `Siguiente toma a las ${d.meds_next}`
                            : "Sin tomas pendientes"
                    }
                />
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <CardTitle className="text-base">
                            Agenda de hoy
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {d.agenda.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                No hay sesiones programadas para hoy.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {d.agenda.map((a) => (
                                    <li
                                        key={a.id}
                                        className="flex items-center gap-4 py-2.5"
                                    >
                                        <span className="w-12 flex-none text-sm font-semibold tabular-nums">
                                            {a.time}
                                        </span>
                                        <Link
                                            href={`/residentes/${a.resident_id}`}
                                            className="min-w-0 flex-1 hover:underline"
                                        >
                                            <span className="block truncate text-sm font-medium">
                                                {a.title}
                                            </span>
                                            <span className="block truncate text-xs text-muted-foreground">
                                                {a.therapist ?? "Sin terapeuta"}
                                            </span>
                                        </Link>
                                        <StatusBadge
                                            tone={tones[a.status] ?? "neutral"}
                                        >
                                            {a.status_label}
                                        </StatusBadge>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </CardContent>
                </Card>

                <div className="grid content-start gap-4">
                    {d.meds_pending > 0 &&
                        (canMedication ? (
                            <Link
                                href="/residentes/medicacion"
                                className={`${medsClass} hover:bg-amber-100`}
                            >
                                {medsContent}
                            </Link>
                        ) : (
                            <div className={medsClass}>{medsContent}</div>
                        ))}
                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">
                                Ocupación de camas
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-3">
                            {d.areas.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    Aún no hay áreas configuradas.
                                </p>
                            ) : (
                                d.areas.map((area) => (
                                    <div
                                        key={area.name}
                                        className="grid gap-1.5"
                                    >
                                        <div className="flex items-baseline justify-between text-sm">
                                            <span>{area.name}</span>
                                            <span className="font-medium tabular-nums">
                                                {area.occupied} / {area.total}
                                            </span>
                                        </div>
                                        <div className="h-1.5 overflow-hidden rounded-full bg-muted">
                                            <div
                                                className="h-full rounded-full bg-primary"
                                                style={{
                                                    width: `${area.total ? Math.min(100, Math.round((area.occupied / area.total) * 100)) : 0}%`,
                                                }}
                                            />
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </section>
    );
}
