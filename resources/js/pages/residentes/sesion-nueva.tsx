import { Head, Link, useForm } from "@inertiajs/react";
import { Lock, TriangleAlert } from "lucide-react";
import type { FormEvent } from "react";
import { useEffect } from "react";
import FormField from "@/components/form-field";
import PageHeader from "@/components/page-header";
import type { Option, StaffOption } from "@/components/residentes/types";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { Textarea } from "@/components/ui/textarea";

type VitalField = {
    key: string;
    label: string;
    unit: string;
    min: number;
    max: number;
};

type Props = {
    resident: { id: number; folio: string; full_name: string };
    types: Option[];
    medicalTypes: string[];
    physicians: number[];
    withdrawalRisk: Option[];
    vitals: VitalField[];
    allergies: string | null;
    attendance: Option[];
    evolution: Option[];
    therapists: StaffOption[];
    defaults: {
        type: string;
        therapist_id: number | string;
        session_date: string;
        session_time: string;
    };
};

export default function SesionNueva({
    resident,
    types,
    medicalTypes,
    physicians,
    withdrawalRisk,
    vitals,
    allergies,
    attendance,
    evolution,
    therapists,
    defaults,
}: Props) {
    const { data, setData, post, processing, errors } = useForm<
        Record<string, string | boolean>
    >({
        type: defaults.type ?? types[0]?.value ?? "individual",
        therapist_id: String(defaults.therapist_id ?? ""),
        session_date: defaults.session_date,
        session_time: defaults.session_time,
        duration_minutes: "50",
        attendance: attendance[0]?.value ?? "asistio",
        evolution: evolution[0]?.value ?? "favorable",
        note: "",
        agreements: "",
        next_session_date: "",
        next_session_time: "",
        notify_director: false,
        chief_complaint: "",
        physical_exam: "",
        diagnosis: "",
        withdrawal_risk: "",
        ...Object.fromEntries(vitals.map((v) => [v.key, ""])),
    });

    const isMedical = medicalTypes.includes(String(data.type));
    const err = errors as Record<string, string | undefined>;
    const text = (field: string) => String(data[field] ?? "");

    // En una consulta médica quien atiende debe ser médico.
    useEffect(() => {
        if (
            isMedical &&
            physicians.length > 0 &&
            !physicians.includes(Number(data.therapist_id))
        ) {
            setData("therapist_id", String(physicians[0]));
        }
    }, [isMedical]); // eslint-disable-line react-hooks/exhaustive-deps

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/residentes/${resident.id}/sesiones`, { preserveScroll: true });
    };

    const select = (
        field: "type" | "therapist_id" | "attendance" | "evolution",
        options: Option<string | number>[],
    ) => (
        <NativeSelect
            id={field}
            value={text(field)}
            onChange={(e) => setData(field, e.target.value)}
        >
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </NativeSelect>
    );

    return (
        <>
            <Head title={`Registrar sesión · ${resident.folio}`} />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow={`${resident.folio} · ${resident.full_name}`}
                    title={
                        isMedical
                            ? "Registrar consulta médica"
                            : "Registrar sesión"
                    }
                    description="La nota clínica queda protegida: solo la ve el personal asignado y cada consulta se guarda en la bitácora."
                />

                {isMedical && allergies && (
                    <div className="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
                        <TriangleAlert className="mt-0.5 size-4 shrink-0" />
                        <span>
                            <span className="font-medium">Alergias: </span>
                            {allergies}
                        </span>
                    </div>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>Datos de la sesión</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField
                            label="Tipo de sesión"
                            htmlFor="type"
                            required
                            error={errors.type}
                        >
                            {select("type", types)}
                        </FormField>
                        <FormField
                            label={
                                isMedical ? "Médico" : "Profesional que atiende"
                            }
                            htmlFor="therapist_id"
                            required
                            error={errors.therapist_id}
                        >
                            {select(
                                "therapist_id",
                                (isMedical
                                    ? therapists.filter((t) =>
                                          physicians.includes(t.value),
                                      )
                                    : therapists
                                ).map((t) => ({
                                    value: t.value,
                                    label: `${t.label} · ${t.role}`,
                                })),
                            )}
                        </FormField>
                        <FormField
                            label="Asistencia"
                            htmlFor="attendance"
                            required
                            error={errors.attendance}
                        >
                            {select("attendance", attendance)}
                        </FormField>
                        <FormField
                            label="Fecha"
                            htmlFor="session_date"
                            required
                            error={errors.session_date}
                        >
                            <Input
                                id="session_date"
                                type="date"
                                max={defaults.session_date}
                                value={text("session_date")}
                                onChange={(e) =>
                                    setData("session_date", e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Hora"
                            htmlFor="session_time"
                            error={errors.session_time}
                        >
                            <Input
                                id="session_time"
                                type="time"
                                value={text("session_time")}
                                onChange={(e) =>
                                    setData("session_time", e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Duración (minutos)"
                            htmlFor="duration_minutes"
                            error={errors.duration_minutes}
                        >
                            <Input
                                id="duration_minutes"
                                type="number"
                                min={5}
                                max={480}
                                placeholder="50"
                                value={text("duration_minutes")}
                                onChange={(e) =>
                                    setData("duration_minutes", e.target.value)
                                }
                            />
                        </FormField>
                    </CardContent>
                </Card>

                {isMedical && (
                    <Card>
                        <CardHeader>
                            <CardTitle>Signos vitales y exploración</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <div className="grid grid-cols-2 gap-4 md:grid-cols-3 lg:grid-cols-5">
                                {vitals.map((v) => (
                                    <FormField
                                        key={v.key}
                                        label={`${v.label} (${v.unit})`}
                                        htmlFor={v.key}
                                        error={err[v.key]}
                                    >
                                        <Input
                                            id={v.key}
                                            type="number"
                                            inputMode="decimal"
                                            step={
                                                [
                                                    "temperature",
                                                    "weight_kg",
                                                ].includes(v.key)
                                                    ? "0.1"
                                                    : "1"
                                            }
                                            min={v.min}
                                            max={v.max}
                                            value={text(v.key)}
                                            onChange={(e) =>
                                                setData(v.key, e.target.value)
                                            }
                                        />
                                    </FormField>
                                ))}
                            </div>
                            <FormField
                                label="Motivo de consulta y padecimiento actual"
                                htmlFor="chief_complaint"
                                error={err.chief_complaint}
                            >
                                <Textarea
                                    id="chief_complaint"
                                    rows={3}
                                    value={text("chief_complaint")}
                                    onChange={(e) =>
                                        setData(
                                            "chief_complaint",
                                            e.target.value,
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Exploración física"
                                htmlFor="physical_exam"
                                error={err.physical_exam}
                            >
                                <Textarea
                                    id="physical_exam"
                                    rows={3}
                                    value={text("physical_exam")}
                                    onChange={(e) =>
                                        setData("physical_exam", e.target.value)
                                    }
                                />
                            </FormField>
                            <div className="grid gap-4 md:grid-cols-3">
                                <FormField
                                    label="Impresión diagnóstica"
                                    htmlFor="diagnosis"
                                    required
                                    className="md:col-span-2"
                                    error={err.diagnosis}
                                >
                                    <Textarea
                                        id="diagnosis"
                                        rows={2}
                                        value={text("diagnosis")}
                                        aria-invalid={
                                            err.diagnosis ? true : undefined
                                        }
                                        onChange={(e) =>
                                            setData("diagnosis", e.target.value)
                                        }
                                    />
                                </FormField>
                                <FormField
                                    label="Datos de abstinencia"
                                    htmlFor="withdrawal_risk"
                                    error={err.withdrawal_risk}
                                >
                                    <NativeSelect
                                        id="withdrawal_risk"
                                        value={text("withdrawal_risk")}
                                        onChange={(e) =>
                                            setData(
                                                "withdrawal_risk",
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="">Sin evaluar</option>
                                        {withdrawalRisk.map((o) => (
                                            <option
                                                key={o.value}
                                                value={o.value}
                                            >
                                                {o.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </FormField>
                            </div>
                            <p className="text-xs text-muted-foreground">
                                Para prescribir o ajustar medicamentos, usa la
                                pestaña Medicación del expediente.
                            </p>
                        </CardContent>
                    </Card>
                )}

                <Card>
                    <CardHeader>
                        <CardTitle>
                            {isMedical ? "Nota médica y plan" : "Nota clínica"}
                        </CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <FormField
                            label="Evolución observada"
                            htmlFor="evolution"
                            className="md:max-w-xs"
                            error={errors.evolution}
                        >
                            {select("evolution", evolution)}
                        </FormField>
                        <FormField
                            label={
                                isMedical
                                    ? "Nota de evolución, indicaciones y plan"
                                    : "Nota de la sesión"
                            }
                            htmlFor="note"
                            required
                            error={errors.note}
                        >
                            <Textarea
                                id="note"
                                rows={7}
                                value={text("note")}
                                aria-invalid={errors.note ? true : undefined}
                                onChange={(e) =>
                                    setData("note", e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Acuerdos y tareas para el residente"
                            htmlFor="agreements"
                            error={errors.agreements}
                        >
                            <Textarea
                                id="agreements"
                                rows={3}
                                value={text("agreements")}
                                onChange={(e) =>
                                    setData("agreements", e.target.value)
                                }
                            />
                        </FormField>
                        <div className="grid gap-4 md:grid-cols-3">
                            <FormField
                                label="Próxima sesión (fecha)"
                                htmlFor="next_session_date"
                                error={errors.next_session_date}
                                hint="Se agrega a la agenda."
                            >
                                <Input
                                    id="next_session_date"
                                    type="date"
                                    min={defaults.session_date}
                                    value={text("next_session_date")}
                                    onChange={(e) =>
                                        setData(
                                            "next_session_date",
                                            e.target.value,
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Hora"
                                htmlFor="next_session_time"
                                error={errors.next_session_time}
                            >
                                <Input
                                    id="next_session_time"
                                    type="time"
                                    value={text("next_session_time")}
                                    onChange={(e) =>
                                        setData(
                                            "next_session_time",
                                            e.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </div>
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.notify_director === true}
                                onCheckedChange={(v) =>
                                    setData("notify_director", v === true)
                                }
                            />
                            Avisar al director clínico si la evolución requiere
                            atención.
                        </label>
                        <p className="flex items-center gap-2 text-sm text-muted-foreground">
                            <Lock className="size-4" /> Nota confidencial: solo
                            la ve el personal asignado al residente.
                        </p>
                    </CardContent>
                </Card>

                <div className="flex justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link href={`/residentes/${resident.id}`}>
                            Cancelar
                        </Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        {isMedical ? "Guardar consulta" : "Guardar sesión"}
                    </Button>
                </div>
            </form>
        </>
    );
}

SesionNueva.layout = {
    breadcrumbs: [
        { title: "Residentes", href: "/residentes" },
        { title: "Registrar sesión", href: "#" },
    ],
};
