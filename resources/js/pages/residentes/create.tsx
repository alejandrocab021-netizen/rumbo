import { Head, Link, useForm } from "@inertiajs/react";
import { Paperclip } from "lucide-react";
import type { ChangeEvent, FormEvent } from "react";
import FormField from "@/components/form-field";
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
import { Checkbox } from "@/components/ui/checkbox";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { Textarea } from "@/components/ui/textarea";

type Option<T = string> = { value: T; label: string };
type StaffOption = Option<number> & { role: string };

type Props = {
    beds: Option<number>[];
    therapists: StaffOption[];
    physicians: StaffOption[];
    admissionTypes: Option[];
    substances: string[];
    purposes: Option[];
    noticeVersion: string;
    today: string;
};

export default function ResidentesCreate(props: Props) {
    const { data, setData, post, processing, errors } = useForm({
        first_name: "",
        last_name: "",
        birth_date: "",
        sex: "",
        phone: "",
        address: "",
        admission_type: props.admissionTypes[0]?.value ?? "voluntario",
        admission_date: props.today,
        status: "valoracion",
        bed_id: "",
        primary_substance: "",
        therapist_id: "",
        physician_id:
            props.physicians.length === 1
                ? String(props.physicians[0].value)
                : "",
        monthly_fee: "",
        program_weeks: "12",
        admission_reason: "",
        family_name: "",
        family_relationship: "",
        family_phone: "",
        consent_privacy: false,
        consent_sensitive: false,
        purposes: Object.fromEntries(
            props.purposes.map((p) => [p.value, false]),
        ) as Record<string, boolean>,
        share_family: false,
        signature: null as File | null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post("/residentes", { forceFormData: true, preserveScroll: true });
    };

    type TextField =
        | "first_name"
        | "last_name"
        | "birth_date"
        | "phone"
        | "address"
        | "admission_date"
        | "monthly_fee"
        | "program_weeks"
        | "family_name"
        | "family_relationship"
        | "family_phone";

    const text = (field: TextField) => ({
        id: field,
        name: field,
        value: data[field],
        "aria-invalid": errors[field] ? true : undefined,
        onChange: (e: ChangeEvent<HTMLInputElement>) =>
            setData(field, e.target.value),
    });

    const allPurposes = props.purposes.every((p) => data.purposes[p.value]);
    const consentError = errors.consent_privacy || errors.consent_sensitive;

    return (
        <>
            <Head title="Nuevo ingreso" />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Nuevo ingreso"
                    description="Los campos con asterisco son obligatorios. Los datos de salud son sensibles y solo los ve el personal asignado."
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Datos personales</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Nombre(s)"
                            htmlFor="first_name"
                            required
                            error={errors.first_name}
                        >
                            <Input {...text("first_name")} autoComplete="off" />
                        </FormField>
                        <FormField
                            label="Apellidos"
                            htmlFor="last_name"
                            required
                            error={errors.last_name}
                        >
                            <Input {...text("last_name")} autoComplete="off" />
                        </FormField>
                        <FormField
                            label="Fecha de nacimiento"
                            htmlFor="birth_date"
                            error={errors.birth_date}
                        >
                            <Input
                                type="date"
                                max={props.today}
                                {...text("birth_date")}
                            />
                        </FormField>
                        <FormField
                            label="Sexo"
                            htmlFor="sex"
                            error={errors.sex}
                        >
                            <NativeSelect
                                id="sex"
                                value={data.sex}
                                onChange={(e) => setData("sex", e.target.value)}
                            >
                                <option value="">Sin especificar</option>
                                <option value="M">Masculino</option>
                                <option value="F">Femenino</option>
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Teléfono"
                            htmlFor="phone"
                            error={errors.phone}
                        >
                            <Input type="tel" {...text("phone")} />
                        </FormField>
                        <FormField
                            label="Domicilio"
                            htmlFor="address"
                            error={errors.address}
                        >
                            <Input
                                {...text("address")}
                                placeholder="Calle, número, colonia, ciudad"
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Datos del ingreso</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Tipo de ingreso"
                            htmlFor="admission_type"
                            required
                            error={errors.admission_type}
                        >
                            <NativeSelect
                                id="admission_type"
                                value={data.admission_type}
                                onChange={(e) =>
                                    setData("admission_type", e.target.value)
                                }
                            >
                                {props.admissionTypes.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Fecha de ingreso"
                            htmlFor="admission_date"
                            required
                            error={errors.admission_date}
                        >
                            <Input type="date" {...text("admission_date")} />
                        </FormField>
                        <FormField
                            label="Área y cama"
                            htmlFor="bed_id"
                            error={errors.bed_id}
                            hint={
                                props.beds.length === 0
                                    ? "No hay camas libres. Puedes asignarla después."
                                    : undefined
                            }
                        >
                            <NativeSelect
                                id="bed_id"
                                value={data.bed_id}
                                onChange={(e) =>
                                    setData("bed_id", e.target.value)
                                }
                            >
                                <option value="">Sin cama asignada</option>
                                {props.beds.map((b) => (
                                    <option key={b.value} value={b.value}>
                                        {b.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Estatus inicial"
                            htmlFor="status"
                            error={errors.status}
                        >
                            <NativeSelect
                                id="status"
                                value={data.status}
                                onChange={(e) =>
                                    setData("status", e.target.value)
                                }
                            >
                                <option value="valoracion">
                                    En valoración
                                </option>
                                <option value="tratamiento">
                                    En tratamiento
                                </option>
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Sustancia principal de consumo"
                            htmlFor="primary_substance"
                            error={errors.primary_substance}
                        >
                            <NativeSelect
                                id="primary_substance"
                                value={data.primary_substance}
                                onChange={(e) =>
                                    setData("primary_substance", e.target.value)
                                }
                            >
                                <option value="">Sin especificar</option>
                                {props.substances.map((s) => (
                                    <option key={s} value={s}>
                                        {s}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Terapeuta asignado"
                            htmlFor="therapist_id"
                            error={errors.therapist_id}
                        >
                            <NativeSelect
                                id="therapist_id"
                                value={data.therapist_id}
                                onChange={(e) =>
                                    setData("therapist_id", e.target.value)
                                }
                            >
                                <option value="">Sin asignar</option>
                                {props.therapists.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label} · {t.role}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Médico responsable"
                            htmlFor="physician_id"
                            error={errors.physician_id}
                        >
                            <NativeSelect
                                id="physician_id"
                                value={data.physician_id}
                                onChange={(e) =>
                                    setData("physician_id", e.target.value)
                                }
                            >
                                <option value="">Sin asignar</option>
                                {props.physicians.map((t) => (
                                    <option key={t.value} value={t.value}>
                                        {t.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <div className="grid grid-cols-2 gap-4">
                            <FormField
                                label="Cuota de recuperación mensual"
                                htmlFor="monthly_fee"
                                error={errors.monthly_fee}
                            >
                                <Input
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    placeholder="$0.00"
                                    {...text("monthly_fee")}
                                />
                            </FormField>
                            <FormField
                                label="Duración del programa (semanas)"
                                htmlFor="program_weeks"
                                error={errors.program_weeks}
                            >
                                <Input
                                    type="number"
                                    min={1}
                                    max={104}
                                    {...text("program_weeks")}
                                />
                            </FormField>
                        </div>
                        <FormField
                            label="Motivo de ingreso y observaciones"
                            htmlFor="admission_reason"
                            className="md:col-span-2"
                            error={errors.admission_reason}
                            hint="Confidencial: solo lo ve el personal clínico asignado."
                        >
                            <Textarea
                                id="admission_reason"
                                rows={4}
                                value={data.admission_reason}
                                onChange={(e) =>
                                    setData("admission_reason", e.target.value)
                                }
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Familiar designado</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField
                            label="Nombre completo"
                            htmlFor="family_name"
                            error={errors.family_name}
                        >
                            <Input {...text("family_name")} />
                        </FormField>
                        <FormField
                            label="Parentesco"
                            htmlFor="family_relationship"
                            error={errors.family_relationship}
                        >
                            <Input
                                {...text("family_relationship")}
                                placeholder="Hermana, madre, esposo..."
                            />
                        </FormField>
                        <FormField
                            label="Teléfono"
                            htmlFor="family_phone"
                            error={errors.family_phone}
                        >
                            <Input type="tel" {...text("family_phone")} />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>
                            Aviso de privacidad y consentimientos
                        </CardTitle>
                        <CardDescription>
                            El tratamiento de datos de salud requiere
                            consentimiento expreso y por escrito.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-3">
                        <ConsentRow
                            checked={data.consent_privacy}
                            onChange={(v) => setData("consent_privacy", v)}
                            required
                        >
                            Se entregó y explicó el aviso de privacidad versión{" "}
                            {props.noticeVersion}.
                        </ConsentRow>
                        <ConsentRow
                            checked={data.consent_sensitive}
                            onChange={(v) => setData("consent_sensitive", v)}
                            required
                        >
                            El titular o su representante legal consiente por
                            escrito el tratamiento de sus datos sensibles de
                            salud.
                        </ConsentRow>

                        <div className="rounded-lg border p-3">
                            <label className="flex items-start gap-3 text-sm">
                                <Checkbox
                                    className="mt-0.5"
                                    checked={allPurposes}
                                    onCheckedChange={(v) =>
                                        setData(
                                            "purposes",
                                            Object.fromEntries(
                                                props.purposes.map((p) => [
                                                    p.value,
                                                    v === true,
                                                ]),
                                            ),
                                        )
                                    }
                                />
                                <span>Acepta las finalidades voluntarias:</span>
                            </label>
                            <div className="mt-2 grid gap-2 pl-7 md:grid-cols-2">
                                {props.purposes.map((p) => (
                                    <label
                                        key={p.value}
                                        className="flex items-center gap-2 text-sm text-muted-foreground"
                                    >
                                        <Checkbox
                                            checked={
                                                data.purposes[p.value] ?? false
                                            }
                                            onCheckedChange={(v) =>
                                                setData("purposes", {
                                                    ...data.purposes,
                                                    [p.value]: v === true,
                                                })
                                            }
                                        />
                                        {p.label}
                                    </label>
                                ))}
                            </div>
                        </div>

                        <ConsentRow
                            checked={data.share_family}
                            onChange={(v) => setData("share_family", v)}
                        >
                            Autoriza compartir información con el familiar
                            designado.
                        </ConsentRow>
                        <InputError message={consentError} />

                        <div className="flex flex-col gap-3 rounded-lg border border-dashed p-4 md:flex-row md:items-center md:justify-between">
                            <div>
                                <p className="text-sm font-medium">
                                    Firma del titular o su representante legal
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {data.signature
                                        ? data.signature.name
                                        : "Adjunta la firma autógrafa escaneada (imagen o PDF, máx. 5 MB)."}
                                </p>
                                <InputError message={errors.signature} />
                            </div>
                            <Button type="button" variant="outline" asChild>
                                <label className="cursor-pointer">
                                    <Paperclip /> Adjuntar firma
                                    <input
                                        type="file"
                                        className="sr-only"
                                        accept=".png,.jpg,.jpeg,.pdf"
                                        onChange={(e) =>
                                            setData(
                                                "signature",
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </label>
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <div className="flex justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link href="/residentes">Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        Guardar ingreso
                    </Button>
                </div>
            </form>
        </>
    );
}

function ConsentRow({
    checked,
    onChange,
    required,
    children,
}: {
    checked: boolean;
    onChange: (value: boolean) => void;
    required?: boolean;
    children: React.ReactNode;
}) {
    return (
        <label className="flex items-start gap-3 rounded-lg border p-3 text-sm">
            <Checkbox
                className="mt-0.5"
                checked={checked}
                onCheckedChange={(v) => onChange(v === true)}
            />
            <span>
                {children}
                {required && <span className="text-red-600"> *</span>}
            </span>
        </label>
    );
}

ResidentesCreate.layout = {
    breadcrumbs: [
        { title: "Residentes", href: "/residentes" },
        { title: "Nuevo ingreso", href: "/residentes/nuevo" },
    ],
};
