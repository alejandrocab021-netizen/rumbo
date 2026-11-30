import { Head, Link, useForm } from "@inertiajs/react";
import { Lock } from "lucide-react";
import type { FormEvent } from "react";
import FormField from "@/components/form-field";
import PageHeader from "@/components/page-header";
import type { Option, StaffOption } from "@/components/residentes/types";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardHeader, CardTitle } from "@/components/ui/card";
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { Textarea } from "@/components/ui/textarea";

type Props = {
    resident: { id: number; folio: string; full_name: string };
    types: Option[];
    attendance: Option[];
    evolution: Option[];
    therapists: StaffOption[];
    defaults: {
        therapist_id: number | string;
        session_date: string;
        session_time: string;
    };
};

export default function SesionNueva({
    resident,
    types,
    attendance,
    evolution,
    therapists,
    defaults,
}: Props) {
    const { data, setData, post, processing, errors } = useForm({
        type: types[0]?.value ?? "individual",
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
    });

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
            value={data[field]}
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
                    title="Registrar sesión"
                    description="La nota clínica queda protegida: solo la ve el personal asignado y cada consulta se guarda en la bitácora."
                />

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
                            label="Terapeuta"
                            htmlFor="therapist_id"
                            required
                            error={errors.therapist_id}
                        >
                            {select(
                                "therapist_id",
                                therapists.map((t) => ({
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
                                value={data.session_date}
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
                                value={data.session_time}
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
                                value={data.duration_minutes}
                                onChange={(e) =>
                                    setData("duration_minutes", e.target.value)
                                }
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Nota clínica</CardTitle>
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
                            label="Nota de la sesión"
                            htmlFor="note"
                            required
                            error={errors.note}
                        >
                            <Textarea
                                id="note"
                                rows={7}
                                value={data.note}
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
                                value={data.agreements}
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
                                    value={data.next_session_date}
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
                                    value={data.next_session_time}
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
                                checked={data.notify_director}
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
                        Guardar sesión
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
