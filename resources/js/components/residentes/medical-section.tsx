import { Link, useForm } from "@inertiajs/react";
import { Pencil, Plus, TriangleAlert } from "lucide-react";
import type { FormEvent } from "react";
import { useState } from "react";
import EmptyState from "@/components/empty-state";
import FormField from "@/components/form-field";
import type {
    MedicalData,
    MedicalHistoryData,
} from "@/components/residentes/types";
import type { StatusTone } from "@/components/status-badge";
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
import { NativeSelect } from "@/components/ui/native-select";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { Textarea } from "@/components/ui/textarea";
import { formatDate, formatDateTime } from "@/lib/format";

const withdrawalTone: Record<string, StatusTone> = {
    sin_datos: "success",
    leve: "info",
    moderado: "warning",
    severo: "danger",
};

/** Pestaña "Médico" del expediente: historia médica, últimos signos vitales y consultas. */
export default function MedicalSection({
    residentId,
    data,
    canWrite,
}: {
    residentId: number;
    data: MedicalData;
    canWrite: boolean;
}) {
    const [editing, setEditing] = useState(false);
    const { history, assessments } = data;
    const lastWithVitals = assessments.find((a) => a.vitals.length > 0);

    return (
        <div className="grid gap-6 lg:grid-cols-3">
            <Card className="lg:col-span-2">
                <CardHeader className="flex flex-row items-start justify-between gap-4">
                    <div className="space-y-1.5">
                        <CardTitle>Historia médica</CardTitle>
                        <CardDescription>
                            {history?.updated_at
                                ? `Actualizada el ${formatDateTime(history.updated_at)}${history.updated_by ? ` por ${history.updated_by}` : ""}`
                                : "Aún no se ha capturado."}
                        </CardDescription>
                    </div>
                    {canWrite && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => setEditing(true)}
                        >
                            <Pencil /> {history ? "Editar" : "Capturar"}
                        </Button>
                    )}
                </CardHeader>
                <CardContent>
                    {history?.allergies && (
                        <div className="mb-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900">
                            <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                            <span>
                                <span className="font-medium">Alergias: </span>
                                {history.allergies}
                            </span>
                        </div>
                    )}
                    <dl className="divide-y">
                        <div className="flex justify-between gap-4 py-2">
                            <dt className="text-sm text-muted-foreground">
                                Grupo sanguíneo
                            </dt>
                            <dd className="text-sm font-medium">
                                {history?.blood_type ?? "—"}
                            </dd>
                        </div>
                        {data.fields
                            .filter((f) => f.value !== "allergies")
                            .map((f) => (
                                <div
                                    key={f.value}
                                    className="grid gap-0.5 py-2"
                                >
                                    <dt className="text-sm text-muted-foreground">
                                        {f.label}
                                    </dt>
                                    <dd className="text-sm whitespace-pre-line">
                                        {history?.[f.value] ?? "—"}
                                    </dd>
                                </div>
                            ))}
                    </dl>
                </CardContent>
            </Card>

            <Card className="content-start">
                <CardHeader>
                    <CardTitle>Últimos signos vitales</CardTitle>
                    <CardDescription>
                        {lastWithVitals?.date
                            ? `${lastWithVitals.type_label} del ${formatDate(lastWithVitals.date)}`
                            : "Sin registros"}
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    {lastWithVitals ? (
                        <dl className="divide-y">
                            {lastWithVitals.vitals.map((v) => (
                                <div
                                    key={v.key}
                                    className="flex justify-between gap-4 py-1.5"
                                >
                                    <dt className="text-sm text-muted-foreground">
                                        {v.label}
                                    </dt>
                                    <dd className="text-sm font-medium tabular-nums">
                                        {v.value}
                                    </dd>
                                </div>
                            ))}
                        </dl>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            Se registran en cada consulta o valoración médica.
                        </p>
                    )}
                </CardContent>
            </Card>

            <Card className="lg:col-span-3">
                <CardHeader className="flex flex-row items-center justify-between gap-4">
                    <CardTitle>Consultas y valoraciones médicas</CardTitle>
                    {canWrite && (
                        <Button size="sm" variant="outline" asChild>
                            <Link
                                href={`/residentes/${residentId}/sesiones/nueva?tipo=consulta_medica`}
                            >
                                <Plus /> Consulta médica
                            </Link>
                        </Button>
                    )}
                </CardHeader>
                <CardContent>
                    {assessments.length === 0 ? (
                        <EmptyState title="Aún no hay consultas médicas registradas" />
                    ) : (
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Fecha</TableHead>
                                    <TableHead>Tipo</TableHead>
                                    <TableHead>Diagnóstico</TableHead>
                                    <TableHead>Abstinencia</TableHead>
                                    <TableHead>Médico</TableHead>
                                    <TableHead />
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {assessments.map((a) => (
                                    <TableRow key={a.id}>
                                        <TableCell className="whitespace-nowrap">
                                            {a.date
                                                ? formatDate(a.date, {
                                                      day: "numeric",
                                                      month: "short",
                                                  })
                                                : "—"}
                                        </TableCell>
                                        <TableCell>{a.type_label}</TableCell>
                                        <TableCell className="max-w-xs truncate">
                                            {a.diagnosis ?? "—"}
                                        </TableCell>
                                        <TableCell>
                                            {a.withdrawal_risk ? (
                                                <StatusBadge
                                                    tone={
                                                        withdrawalTone[
                                                            a.withdrawal_risk
                                                        ] ?? "neutral"
                                                    }
                                                >
                                                    {a.withdrawal_label}
                                                </StatusBadge>
                                            ) : (
                                                "—"
                                            )}
                                        </TableCell>
                                        <TableCell>
                                            {a.physician ?? "—"}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            <Link
                                                href={`/residentes/${residentId}/sesiones/${a.session_id}`}
                                                className="text-sm font-medium text-primary hover:underline"
                                            >
                                                Ver nota
                                            </Link>
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    )}
                </CardContent>
            </Card>

            {editing && (
                <HistoryDialog
                    residentId={residentId}
                    data={data}
                    onClose={() => setEditing(false)}
                />
            )}
        </div>
    );
}

function HistoryDialog({
    residentId,
    data,
    onClose,
}: {
    residentId: number;
    data: MedicalData;
    onClose: () => void;
}) {
    const h = data.history;
    const initial = Object.fromEntries(
        data.fields.map((f) => [
            f.value,
            (h?.[f.value] as string | null) ?? "",
        ]),
    ) as Record<keyof MedicalHistoryData, string>;

    const form = useForm({ ...initial, blood_type: h?.blood_type ?? "" });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(`/residentes/${residentId}/historia-medica`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Historia médica</DialogTitle>
                        <DialogDescription>
                            Los antecedentes se guardan cifrados y solo los ve
                            el personal clínico asignado.
                        </DialogDescription>
                    </DialogHeader>
                    <FormField
                        label="Grupo sanguíneo"
                        htmlFor="blood_type"
                        className="sm:max-w-40"
                        error={form.errors.blood_type}
                    >
                        <NativeSelect
                            id="blood_type"
                            value={form.data.blood_type}
                            onChange={(e) =>
                                form.setData("blood_type", e.target.value)
                            }
                        >
                            <option value="">Sin dato</option>
                            {data.bloodTypes.map((t) => (
                                <option key={t} value={t}>
                                    {t}
                                </option>
                            ))}
                        </NativeSelect>
                    </FormField>
                    {data.fields.map((f) => (
                        <FormField
                            key={f.value}
                            label={f.label}
                            htmlFor={f.value}
                            error={
                                form.errors[f.value as keyof typeof form.errors]
                            }
                            hint={
                                f.value === "allergies"
                                    ? "Se muestra como alerta en el expediente y al prescribir."
                                    : undefined
                            }
                        >
                            <Textarea
                                id={f.value}
                                rows={2}
                                value={form.data[f.value] ?? ""}
                                onChange={(e) =>
                                    form.setData(f.value, e.target.value)
                                }
                            />
                        </FormField>
                    ))}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={form.processing}>
                            Guardar historia médica
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
