import { Head, Link } from "@inertiajs/react";
import { ArrowLeft, Lock } from "lucide-react";
import type { ReactNode } from "react";
import PageHeader from "@/components/page-header";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { formatDate, formatDateTime } from "@/lib/format";

type Props = {
    resident: { id: number; folio: string; full_name: string };
    session: {
        id: number;
        type_label: string;
        therapist: string | null;
        recorded_by: string | null;
        date: string;
        time: string | null;
        duration_minutes: number | null;
        attendance_label: string;
        evolution: string | null;
        evolution_label: string | null;
        note: string;
        agreements: string | null;
        next_session: string | null;
        created_at: string | null;
        medical: {
            vitals: { key: string; label: string; value: string }[];
            chief_complaint: string | null;
            physical_exam: string | null;
            diagnosis: string | null;
            withdrawal_risk: string | null;
        } | null;
    };
};

const evolutionTone = {
    favorable: "success",
    estable: "info",
    requiere_atencion: "warning",
} as const;

function Item({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="grid gap-0.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="text-sm font-medium">{children}</dd>
        </div>
    );
}

export default function SesionShow({ resident, session }: Props) {
    return (
        <>
            <Head title={`Nota de sesión · ${resident.folio}`} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${resident.folio} · ${resident.full_name}`}
                    title={`${session.type_label} del ${formatDate(session.date)}`}
                    description={
                        <span className="inline-flex items-center gap-1">
                            <Lock className="size-3.5" /> Nota confidencial.
                            Esta consulta quedó registrada en la bitácora.
                        </span>
                    }
                    actions={
                        <Button variant="outline" asChild>
                            <Link
                                href={`/residentes/${resident.id}?tab=${session.medical ? "medico" : "sesiones"}`}
                            >
                                <ArrowLeft /> Volver al expediente
                            </Link>
                        </Button>
                    }
                />

                <Card>
                    <CardContent>
                        <dl className="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                            <Item label="Atendió">
                                {session.therapist ?? "—"}
                            </Item>
                            <Item label="Hora y duración">
                                {session.time ?? "—"}
                                {session.duration_minutes
                                    ? ` · ${session.duration_minutes} min`
                                    : ""}
                            </Item>
                            <Item label="Asistencia">
                                {session.attendance_label}
                            </Item>
                            <Item label="Evolución">
                                {session.evolution ? (
                                    <StatusBadge
                                        tone={
                                            evolutionTone[
                                                session.evolution as keyof typeof evolutionTone
                                            ] ?? "neutral"
                                        }
                                    >
                                        {session.evolution_label}
                                    </StatusBadge>
                                ) : (
                                    "—"
                                )}
                            </Item>
                        </dl>
                    </CardContent>
                </Card>

                {session.medical && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos médicos</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            {session.medical.vitals.length > 0 && (
                                <dl className="grid gap-4 sm:grid-cols-2 md:grid-cols-5">
                                    {session.medical.vitals.map((v) => (
                                        <Item key={v.key} label={v.label}>
                                            <span className="tabular-nums">
                                                {v.value}
                                            </span>
                                        </Item>
                                    ))}
                                </dl>
                            )}
                            {(
                                [
                                    [
                                        "Motivo de consulta",
                                        session.medical.chief_complaint,
                                    ],
                                    [
                                        "Exploración física",
                                        session.medical.physical_exam,
                                    ],
                                    [
                                        "Impresión diagnóstica",
                                        session.medical.diagnosis,
                                    ],
                                    [
                                        "Datos de abstinencia",
                                        session.medical.withdrawal_risk,
                                    ],
                                ] as const
                            )
                                .filter(([, value]) => value)
                                .map(([label, value]) => (
                                    <div key={label} className="grid gap-1">
                                        <p className="text-sm font-medium">
                                            {label}
                                        </p>
                                        <p className="text-sm whitespace-pre-line text-muted-foreground">
                                            {value}
                                        </p>
                                    </div>
                                ))}
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {session.medical
                                ? "Nota médica"
                                : "Nota de la sesión"}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <p className="text-sm leading-relaxed whitespace-pre-line">
                            {session.note}
                        </p>
                        {session.agreements && (
                            <div className="grid gap-1">
                                <p className="text-sm font-medium">
                                    Acuerdos y tareas
                                </p>
                                <p className="text-sm whitespace-pre-line text-muted-foreground">
                                    {session.agreements}
                                </p>
                            </div>
                        )}
                        <p className="text-xs text-muted-foreground">
                            {session.next_session
                                ? `Próxima sesión: ${formatDateTime(session.next_session.replace(" ", "T"))}. `
                                : ""}
                            Registrada por {session.recorded_by ?? "—"}
                            {session.created_at
                                ? ` el ${formatDateTime(session.created_at)}`
                                : ""}
                            .
                        </p>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

SesionShow.layout = {
    breadcrumbs: [
        { title: "Residentes", href: "/residentes" },
        { title: "Nota de sesión", href: "#" },
    ],
};
