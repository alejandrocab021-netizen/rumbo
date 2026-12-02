import { Head, Link, useForm } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    Pencil,
    ShieldCheck,
    UserRound,
    Users,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { PhotoCapture } from '@/components/residentes/photo-capture';
import { SignaturePad } from '@/components/residentes/signature-pad';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { useObjectUrl } from '@/hooks/use-object-url';
import { formatDate, formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';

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

/** Cada paso tiene su color (clases literales para que Tailwind las genere). */
const TONES = {
    blue: {
        bar: 'bg-g-blue',
        soft: 'bg-g-blue-soft',
        ink: 'text-g-blue-ink',
        ring: 'ring-g-blue',
        header: 'bg-g-blue-soft/35',
    },
    red: {
        bar: 'bg-g-red',
        soft: 'bg-g-red-soft',
        ink: 'text-g-red-ink',
        ring: 'ring-g-red',
        header: 'bg-g-red-soft/35',
    },
    yellow: {
        bar: 'bg-g-yellow',
        soft: 'bg-g-yellow-soft',
        ink: 'text-g-yellow-ink',
        ring: 'ring-g-yellow',
        header: 'bg-g-yellow-soft/35',
    },
    green: {
        bar: 'bg-g-green',
        soft: 'bg-g-green-soft',
        ink: 'text-g-green-ink',
        ring: 'ring-g-green',
        header: 'bg-g-green-soft/35',
    },
    purple: {
        bar: 'bg-g-purple',
        soft: 'bg-g-purple-soft',
        ink: 'text-g-purple-ink',
        ring: 'ring-g-purple',
        header: 'bg-g-purple-soft/35',
    },
};

const STEPS = [
    {
        title: 'Datos personales',
        icon: UserRound,
        tone: TONES.blue,
        fields: [
            'first_name',
            'last_name',
            'birth_date',
            'sex',
            'curp',
            'phone',
            'email',
            'address',
            'photo',
        ],
    },
    {
        title: 'Datos del ingreso',
        icon: CalendarDays,
        tone: TONES.red,
        fields: [
            'admission_type',
            'admission_date',
            'status',
            'bed_id',
            'primary_substance',
            'therapist_id',
            'physician_id',
            'monthly_fee',
            'program_weeks',
            'admission_reason',
        ],
    },
    {
        title: 'Familiar designado',
        icon: Users,
        tone: TONES.yellow,
        fields: ['family_name', 'family_relationship', 'family_phone'],
    },
    {
        title: 'Consentimientos',
        icon: ShieldCheck,
        tone: TONES.green,
        fields: [
            'consent_privacy',
            'consent_sensitive',
            'purposes',
            'share_family',
            'signature',
        ],
    },
    {
        title: 'Resumen',
        icon: ClipboardCheck,
        tone: TONES.purple,
        fields: [] as string[],
    },
];

const SUMMARY_STEP = STEPS.length - 1;

/** Mismo patrón que Resident::CURP_PATTERN en el servidor. */
const CURP_PATTERN =
    /^[A-Z][AEIOUX][A-Z]{2}\d{2}(0[1-9]|1[0-2])(0[1-9]|[12]\d|3[01])[HMX](AS|BC|BS|CC|CL|CM|CS|CH|DF|DG|GT|GR|HG|JC|MC|MN|MS|NT|NL|OC|PL|QT|QR|SP|SL|SR|TC|TS|TL|VZ|YN|ZS|NE)[B-DF-HJ-NP-TV-Z]{3}[A-Z\d]\d$/;
/** Domicilio desglosado, en el orden de captura (Resident::ADDRESS_FIELDS). */
const ADDRESS_FIELDS = [
    { key: 'neighborhood', label: 'Colonia' },
    { key: 'postal_code', label: 'Código postal' },
    { key: 'street', label: 'Calle' },
    { key: 'cross_streets', label: 'Cruzamientos' },
    { key: 'block', label: 'Manzana' },
    { key: 'lot', label: 'Lote' },
    { key: 'exterior_number', label: 'Número exterior' },
    { key: 'interior_number', label: 'Número interior' },
] as const;
type AddressKey = (typeof ADDRESS_FIELDS)[number]['key'];

const PHONE_PATTERN = /^[0-9+()\s.-]{7,30}$/;
const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

/** Paso al que pertenece un error del servidor (p. ej. "purposes.foo" → consentimientos). */
function stepOfField(field: string): number {
    const index = STEPS.findIndex((s) =>
        s.fields.includes(field.split('.')[0]),
    );

    return index === -1 ? 0 : index;
}

export default function ResidentesCreate(props: Props) {
    const [step, setStep] = useState(0);
    const { data, setData, post, processing, errors, setError, clearErrors } =
        useForm({
            first_name: '',
            last_name: '',
            birth_date: '',
            sex: '',
            curp: '',
            phone: '',
            email: '',
            address: Object.fromEntries(
                ADDRESS_FIELDS.map((f) => [f.key, '']),
            ) as Record<AddressKey, string>,
            photo: null as File | null,
            admission_type: props.admissionTypes[0]?.value ?? 'voluntario',
            admission_date: props.today,
            status: 'valoracion',
            bed_id: '',
            primary_substance: '',
            therapist_id: '',
            physician_id:
                props.physicians.length === 1
                    ? String(props.physicians[0].value)
                    : '',
            monthly_fee: '',
            program_weeks: '12',
            admission_reason: '',
            family_name: '',
            family_relationship: '',
            family_phone: '',
            consent_privacy: false,
            consent_sensitive: false,
            purposes: Object.fromEntries(
                props.purposes.map((p) => [p.value, false]),
            ) as Record<string, boolean>,
            share_family: false,
            signature: null as File | null,
        });

    /** Revisa en el navegador lo obligatorio del paso; el servidor vuelve a validar todo al guardar. */
    const stepErrors = (index: number): Record<string, string> => {
        const found: Record<string, string> = {};

        if (index === 0) {
            if (!data.first_name.trim()) {
                found.first_name = 'Escribe el nombre del residente.';
            }

            if (!data.last_name.trim()) {
                found.last_name = 'Escribe los apellidos.';
            }

            if (data.birth_date && data.birth_date >= props.today) {
                found.birth_date =
                    'La fecha de nacimiento debe ser anterior a hoy.';
            }

            if (data.curp && !CURP_PATTERN.test(data.curp)) {
                found.curp =
                    'La CURP no tiene un formato válido. Revisa los 18 caracteres.';
            }

            if (data.phone && !PHONE_PATTERN.test(data.phone.trim())) {
                found.phone =
                    'Escribe un teléfono válido: solo números, espacios, guiones o +.';
            }

            if (data.email && !EMAIL_PATTERN.test(data.email.trim())) {
                found.email =
                    'Escribe un correo válido, como nombre@correo.com.';
            }

            if (
                data.address.postal_code &&
                !/^\d{5}$/.test(data.address.postal_code)
            ) {
                found['address.postal_code'] =
                    'El código postal debe tener 5 dígitos.';
            }
        }

        if (index === 1) {
            if (!data.admission_date) {
                found.admission_date = 'Indica la fecha de ingreso.';
            }

            const weeks = Number(data.program_weeks);

            if (
                data.program_weeks &&
                (!Number.isInteger(weeks) || weeks < 1 || weeks > 104)
            ) {
                found.program_weeks =
                    'La duración debe ser de 1 a 104 semanas.';
            }

            if (data.monthly_fee && Number(data.monthly_fee) < 0) {
                found.monthly_fee = 'La cuota no puede ser negativa.';
            }
        }

        if (index === 3) {
            if (!data.consent_privacy || !data.consent_sensitive) {
                found.consent_privacy =
                    'Marca los dos consentimientos obligatorios para continuar.';
            }

            if (data.share_family && !data.family_name.trim()) {
                found.share_family =
                    'Para compartir información, escribe el nombre del familiar en el paso anterior.';
            }
        }

        return found;
    };

    const goTo = (target: number) => {
        // No se avanza dejando atrás un paso con errores.
        for (let i = step; i < target; i++) {
            const found = stepErrors(i);

            if (Object.keys(found).length > 0) {
                clearErrors();
                setError(found as never);
                setStep(i);

                return;
            }
        }

        clearErrors();
        setStep(target);
        window.scrollTo({ top: 0 });
    };

    const submit = (e: FormEvent) => {
        e.preventDefault();

        if (step < SUMMARY_STEP) {
            goTo(step + 1);

            return;
        }

        post('/residentes', {
            forceFormData: true,
            onError: (errs) => {
                setStep(Math.min(...Object.keys(errs).map(stepOfField)));
                window.scrollTo({ top: 0 });
            },
        });
    };

    type TextField =
        | 'first_name'
        | 'last_name'
        | 'birth_date'
        | 'phone'
        | 'email'
        | 'admission_date'
        | 'monthly_fee'
        | 'program_weeks'
        | 'family_name'
        | 'family_relationship'
        | 'family_phone';

    const text = (field: TextField) => ({
        id: field,
        name: field,
        value: data[field],
        'aria-invalid': errors[field] ? true : undefined,
        onChange: (e: ChangeEvent<HTMLInputElement>) =>
            setData(field, e.target.value),
    });

    const allPurposes = props.purposes.every((p) => data.purposes[p.value]);
    const consentError =
        errors.consent_privacy ||
        errors.consent_sensitive ||
        errors.share_family;
    const labelOf = (options: Option<string | number>[], value: string) =>
        options.find((o) => String(o.value) === value)?.label;

    return (
        <>
            <Head title="Nuevo ingreso" />
            <form
                onSubmit={submit}
                className="mx-auto flex w-full max-w-5xl flex-col gap-6 p-4 md:p-6 [&_[data-slot=input]]:h-14 [&_[data-slot=input]]:px-4 [&_[data-slot=input]]:text-base [&_[data-slot=native-select]]:h-14 [&_[data-slot=native-select]]:pl-4 [&_[data-slot=native-select]]:text-base [&_[data-slot=textarea]]:p-4 [&_[data-slot=textarea]]:text-base"
            >
                <PageHeader
                    title="Nuevo ingreso"
                    description="Los campos con asterisco son obligatorios. Los datos de salud son sensibles y solo los ve el personal asignado."
                />

                <StepIndicator current={step} onSelect={goTo} />

                {step === 0 && (
                    <Card>
                        <StepCardHeader step={0} title="Datos personales" />
                        <CardContent className="grid gap-5 md:grid-cols-2 md:p-6">
                            <FormField
                                outlined
                                label="Nombre(s)"
                                htmlFor="first_name"
                                required
                                error={errors.first_name}
                            >
                                <Input
                                    {...text('first_name')}
                                    autoComplete="off"
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Apellidos"
                                htmlFor="last_name"
                                required
                                error={errors.last_name}
                            >
                                <Input
                                    {...text('last_name')}
                                    autoComplete="off"
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Fecha de nacimiento"
                                htmlFor="birth_date"
                                error={errors.birth_date}
                            >
                                <Input
                                    type="date"
                                    max={props.today}
                                    {...text('birth_date')}
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Sexo"
                                htmlFor="sex"
                                error={errors.sex}
                            >
                                <NativeSelect
                                    id="sex"
                                    value={data.sex}
                                    onChange={(e) =>
                                        setData('sex', e.target.value)
                                    }
                                >
                                    <option value="">Sin especificar</option>
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                </NativeSelect>
                            </FormField>
                            <FormField
                                outlined
                                label="CURP"
                                htmlFor="curp"
                                error={errors.curp}
                                hint="18 caracteres. Opcional si aún no se tiene."
                            >
                                <Input
                                    id="curp"
                                    name="curp"
                                    value={data.curp}
                                    maxLength={18}
                                    autoComplete="off"
                                    className="font-mono uppercase"
                                    aria-invalid={
                                        errors.curp ? true : undefined
                                    }
                                    onChange={(e) =>
                                        setData(
                                            'curp',
                                            e.target.value
                                                .toUpperCase()
                                                .replace(/\s/g, ''),
                                        )
                                    }
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Teléfono"
                                htmlFor="phone"
                                error={errors.phone}
                            >
                                <Input type="tel" {...text('phone')} />
                            </FormField>
                            <FormField
                                outlined
                                label="Correo electrónico"
                                htmlFor="email"
                                error={errors.email}
                            >
                                <Input
                                    type="email"
                                    autoComplete="off"
                                    {...text('email')}
                                />
                            </FormField>
                            <fieldset className="min-w-0 border-t pt-5 md:col-span-2">
                                <legend className="float-left mb-4 w-full text-sm font-semibold">
                                    Domicilio
                                </legend>
                                <div className="clear-both grid gap-5 sm:grid-cols-2 md:grid-cols-4">
                                    {ADDRESS_FIELDS.map((f) => {
                                        const id = `address_${f.key}`;
                                        const error =
                                            errors[
                                                `address.${f.key}` as keyof typeof errors
                                            ];

                                        return (
                                            <FormField
                                                outlined
                                                key={f.key}
                                                label={f.label}
                                                htmlFor={id}
                                                error={error}
                                            >
                                                <Input
                                                    id={id}
                                                    value={data.address[f.key]}
                                                    inputMode={
                                                        f.key === 'postal_code'
                                                            ? 'numeric'
                                                            : undefined
                                                    }
                                                    maxLength={
                                                        f.key === 'postal_code'
                                                            ? 5
                                                            : 120
                                                    }
                                                    placeholder={
                                                        f.key ===
                                                        'cross_streets'
                                                            ? '21 y 23'
                                                            : undefined
                                                    }
                                                    aria-invalid={
                                                        error ? true : undefined
                                                    }
                                                    onChange={(e) =>
                                                        setData('address', {
                                                            ...data.address,
                                                            [f.key]:
                                                                e.target.value,
                                                        })
                                                    }
                                                />
                                            </FormField>
                                        );
                                    })}
                                </div>
                            </fieldset>
                            <FormField
                                label="Fotografía"
                                className="border-t pt-5 md:col-span-2"
                                error={errors.photo}
                            >
                                <PhotoCapture
                                    value={data.photo}
                                    onChange={(file) => setData('photo', file)}
                                />
                            </FormField>
                        </CardContent>
                    </Card>
                )}

                {step === 1 && (
                    <Card>
                        <StepCardHeader step={1} title="Datos del ingreso" />
                        <CardContent className="grid gap-5 md:grid-cols-2 md:p-6">
                            <FormField
                                outlined
                                label="Tipo de ingreso"
                                htmlFor="admission_type"
                                required
                                error={errors.admission_type}
                            >
                                <NativeSelect
                                    id="admission_type"
                                    value={data.admission_type}
                                    onChange={(e) =>
                                        setData(
                                            'admission_type',
                                            e.target.value,
                                        )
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
                                outlined
                                label="Fecha de ingreso"
                                htmlFor="admission_date"
                                required
                                error={errors.admission_date}
                            >
                                <Input
                                    type="date"
                                    {...text('admission_date')}
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Área y cama"
                                htmlFor="bed_id"
                                error={errors.bed_id}
                                hint={
                                    props.beds.length === 0
                                        ? 'No hay camas libres. Puedes asignarla después.'
                                        : undefined
                                }
                            >
                                <NativeSelect
                                    id="bed_id"
                                    value={data.bed_id}
                                    onChange={(e) =>
                                        setData('bed_id', e.target.value)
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
                            <fieldset className="grid content-start gap-2">
                                <legend className="mb-2 px-1 text-xs text-muted-foreground">
                                    Estatus inicial
                                </legend>
                                <div className="flex flex-wrap gap-2">
                                    {[
                                        {
                                            value: 'valoracion',
                                            label: 'En valoración',
                                        },
                                        {
                                            value: 'tratamiento',
                                            label: 'En tratamiento',
                                        },
                                    ].map((o) => (
                                        <label
                                            key={o.value}
                                            className="flex h-10 cursor-pointer items-center gap-2 rounded-md border border-input px-4 text-sm font-medium transition-colors hover:bg-accent has-checked:border-transparent has-checked:bg-g-yellow-soft has-checked:text-g-yellow-ink has-focus-visible:ring-[3px] has-focus-visible:ring-ring/30"
                                        >
                                            <input
                                                type="radio"
                                                name="status"
                                                value={o.value}
                                                checked={
                                                    data.status === o.value
                                                }
                                                onChange={() =>
                                                    setData('status', o.value)
                                                }
                                                className="peer sr-only"
                                            />
                                            <Check className="hidden size-4 peer-checked:block" />
                                            {o.label}
                                        </label>
                                    ))}
                                </div>
                                <InputError message={errors.status} />
                            </fieldset>
                            <FormField
                                outlined
                                label="Sustancia principal de consumo"
                                htmlFor="primary_substance"
                                error={errors.primary_substance}
                            >
                                <NativeSelect
                                    id="primary_substance"
                                    value={data.primary_substance}
                                    onChange={(e) =>
                                        setData(
                                            'primary_substance',
                                            e.target.value,
                                        )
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
                                outlined
                                label="Terapeuta asignado"
                                htmlFor="therapist_id"
                                error={errors.therapist_id}
                            >
                                <NativeSelect
                                    id="therapist_id"
                                    value={data.therapist_id}
                                    onChange={(e) =>
                                        setData('therapist_id', e.target.value)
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
                                outlined
                                label="Médico responsable"
                                htmlFor="physician_id"
                                error={errors.physician_id}
                            >
                                <NativeSelect
                                    id="physician_id"
                                    value={data.physician_id}
                                    onChange={(e) =>
                                        setData('physician_id', e.target.value)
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
                            <div className="grid gap-5 sm:grid-cols-2">
                                <FormField
                                    outlined
                                    label="Cuota de recuperación mensual"
                                    htmlFor="monthly_fee"
                                    error={errors.monthly_fee}
                                >
                                    <Input
                                        type="number"
                                        min={0}
                                        step="0.01"
                                        placeholder="$0.00"
                                        {...text('monthly_fee')}
                                    />
                                </FormField>
                                <FormField
                                    outlined
                                    label="Duración del programa (semanas)"
                                    htmlFor="program_weeks"
                                    error={errors.program_weeks}
                                >
                                    <Input
                                        type="number"
                                        min={1}
                                        max={104}
                                        {...text('program_weeks')}
                                    />
                                </FormField>
                            </div>
                            <FormField
                                outlined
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
                                        setData(
                                            'admission_reason',
                                            e.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        </CardContent>
                    </Card>
                )}

                {step === 2 && (
                    <Card>
                        <StepCardHeader step={2} title="Familiar designado">
                            Opcional. Es obligatorio si se autoriza compartir
                            información con él.
                        </StepCardHeader>
                        <CardContent className="grid gap-5 md:grid-cols-3 md:p-6">
                            <FormField
                                outlined
                                label="Nombre completo"
                                htmlFor="family_name"
                                error={errors.family_name}
                            >
                                <Input {...text('family_name')} />
                            </FormField>
                            <FormField
                                outlined
                                label="Parentesco"
                                htmlFor="family_relationship"
                                error={errors.family_relationship}
                            >
                                <Input
                                    {...text('family_relationship')}
                                    placeholder="Hermana, madre, esposo..."
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Teléfono"
                                htmlFor="family_phone"
                                error={errors.family_phone}
                            >
                                <Input type="tel" {...text('family_phone')} />
                            </FormField>
                        </CardContent>
                    </Card>
                )}

                {step === 3 && (
                    <Card>
                        <StepCardHeader
                            step={3}
                            title="Aviso de privacidad y consentimientos"
                        >
                            El tratamiento de datos de salud requiere
                            consentimiento expreso y por escrito.
                        </StepCardHeader>
                        <CardContent className="grid gap-3 md:p-6">
                            <ConsentRow
                                checked={data.consent_privacy}
                                onChange={(v) => setData('consent_privacy', v)}
                                required
                            >
                                Se entregó y explicó el aviso de privacidad
                                versión {props.noticeVersion}.
                            </ConsentRow>
                            <ConsentRow
                                checked={data.consent_sensitive}
                                onChange={(v) =>
                                    setData('consent_sensitive', v)
                                }
                                required
                            >
                                El titular o su representante legal consiente
                                por escrito el tratamiento de sus datos
                                sensibles de salud.
                            </ConsentRow>

                            <div className="rounded-lg border p-4 transition-colors has-[[data-state=checked]]:border-primary/40">
                                <label className="flex cursor-pointer items-start gap-3 text-sm font-medium">
                                    <Checkbox
                                        className="mt-0.5"
                                        checked={allPurposes}
                                        onCheckedChange={(v) =>
                                            setData(
                                                'purposes',
                                                Object.fromEntries(
                                                    props.purposes.map((p) => [
                                                        p.value,
                                                        v === true,
                                                    ]),
                                                ),
                                            )
                                        }
                                    />
                                    <span>
                                        Acepta las finalidades voluntarias:
                                    </span>
                                </label>
                                <div className="mt-3 grid gap-x-6 gap-y-2.5 pl-7 md:grid-cols-2">
                                    {props.purposes.map((p) => (
                                        <label
                                            key={p.value}
                                            className="flex cursor-pointer items-center gap-2.5 text-sm text-muted-foreground hover:text-foreground"
                                        >
                                            <Checkbox
                                                checked={
                                                    data.purposes[p.value] ??
                                                    false
                                                }
                                                onCheckedChange={(v) =>
                                                    setData('purposes', {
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
                                onChange={(v) => setData('share_family', v)}
                            >
                                Autoriza compartir información con el familiar
                                designado.
                            </ConsentRow>
                            <InputError message={consentError} />

                            <div className="mt-2 grid gap-3 border-t pt-5">
                                <div className="grid gap-1">
                                    <p className="text-sm font-semibold">
                                        Firma del titular o su representante
                                        legal
                                    </p>
                                    <p className="text-xs text-muted-foreground">
                                        Firma en el recuadro con el mouse, el
                                        dedo o un lápiz óptico, o sube la firma
                                        escaneada (imagen o PDF, máx. 5 MB).
                                    </p>
                                </div>
                                <SignaturePad
                                    value={data.signature}
                                    onChange={(file) =>
                                        setData('signature', file)
                                    }
                                />
                                <InputError message={errors.signature} />
                            </div>
                        </CardContent>
                    </Card>
                )}

                {step === SUMMARY_STEP && (
                    <Card>
                        <StepCardHeader
                            step={SUMMARY_STEP}
                            title="Revisa antes de guardar"
                        >
                            Confirma que los datos son correctos. Puedes volver
                            a cualquier paso para corregirlos.
                        </StepCardHeader>
                        <CardContent className="grid gap-8 md:p-6">
                            <SummarySection
                                title="Datos personales"
                                onEdit={() => setStep(0)}
                            >
                                <SummaryItem label="Nombre">
                                    {`${data.first_name} ${data.last_name}`}
                                </SummaryItem>
                                <SummaryItem label="Fecha de nacimiento">
                                    {data.birth_date &&
                                        formatDate(data.birth_date)}
                                </SummaryItem>
                                <SummaryItem label="Sexo">
                                    {
                                        { M: 'Masculino', F: 'Femenino' }[
                                            data.sex
                                        ]
                                    }
                                </SummaryItem>
                                <SummaryItem label="CURP">
                                    {data.curp}
                                </SummaryItem>
                                <SummaryItem label="Teléfono">
                                    {data.phone}
                                </SummaryItem>
                                <SummaryItem label="Correo electrónico">
                                    {data.email}
                                </SummaryItem>
                                <SummaryItem label="Domicilio" wide>
                                    {ADDRESS_FIELDS.filter((f) =>
                                        data.address[f.key].trim(),
                                    )
                                        .map(
                                            (f) =>
                                                `${f.label}: ${data.address[f.key].trim()}`,
                                        )
                                        .join(' · ')}
                                </SummaryItem>
                                <SummaryItem label="Fotografía">
                                    <FilePreview
                                        file={data.photo}
                                        empty="Sin fotografía"
                                        alt="Fotografía del residente"
                                    />
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Datos del ingreso"
                                onEdit={() => setStep(1)}
                            >
                                <SummaryItem label="Tipo de ingreso">
                                    {labelOf(
                                        props.admissionTypes,
                                        data.admission_type,
                                    )}
                                </SummaryItem>
                                <SummaryItem label="Fecha de ingreso">
                                    {formatDate(data.admission_date)}
                                </SummaryItem>
                                <SummaryItem label="Estatus inicial">
                                    {data.status === 'tratamiento'
                                        ? 'En tratamiento'
                                        : 'En valoración'}
                                </SummaryItem>
                                <SummaryItem label="Área y cama">
                                    {labelOf(props.beds, data.bed_id) ??
                                        'Sin cama asignada'}
                                </SummaryItem>
                                <SummaryItem label="Sustancia principal">
                                    {data.primary_substance}
                                </SummaryItem>
                                <SummaryItem label="Terapeuta">
                                    {labelOf(
                                        props.therapists,
                                        data.therapist_id,
                                    ) ?? 'Sin asignar'}
                                </SummaryItem>
                                <SummaryItem label="Médico responsable">
                                    {labelOf(
                                        props.physicians,
                                        data.physician_id,
                                    ) ?? 'Sin asignar'}
                                </SummaryItem>
                                <SummaryItem label="Cuota mensual">
                                    {data.monthly_fee &&
                                        formatMoney(data.monthly_fee)}
                                </SummaryItem>
                                <SummaryItem label="Duración del programa">
                                    {data.program_weeks &&
                                        `${data.program_weeks} semanas`}
                                </SummaryItem>
                                <SummaryItem label="Motivo de ingreso" wide>
                                    {data.admission_reason}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Familiar designado"
                                onEdit={() => setStep(2)}
                            >
                                <SummaryItem label="Nombre">
                                    {data.family_name}
                                </SummaryItem>
                                <SummaryItem label="Parentesco">
                                    {data.family_relationship}
                                </SummaryItem>
                                <SummaryItem label="Teléfono">
                                    {data.family_phone}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Consentimientos"
                                onEdit={() => setStep(3)}
                            >
                                <SummaryItem label="Aviso de privacidad">
                                    {data.consent_privacy
                                        ? `Entregado (versión ${props.noticeVersion})`
                                        : 'Pendiente'}
                                </SummaryItem>
                                <SummaryItem label="Datos sensibles">
                                    {data.consent_sensitive
                                        ? 'Consentido'
                                        : 'Pendiente'}
                                </SummaryItem>
                                <SummaryItem
                                    label="Finalidades voluntarias"
                                    wide
                                >
                                    {props.purposes
                                        .filter((p) => data.purposes[p.value])
                                        .map((p) => p.label)
                                        .join(', ') || 'Ninguna'}
                                </SummaryItem>
                                <SummaryItem label="Compartir con familiar">
                                    {data.share_family ? 'Sí' : 'No'}
                                </SummaryItem>
                                <SummaryItem label="Firma">
                                    <FilePreview
                                        file={data.signature}
                                        empty="Sin firma"
                                        alt="Firma registrada"
                                    />
                                </SummaryItem>
                            </SummarySection>
                        </CardContent>
                    </Card>
                )}

                <div className="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <Button variant="ghost" className="text-primary" asChild>
                        <Link href="/residentes">Cancelar</Link>
                    </Button>
                    <div className="flex flex-col-reverse gap-3 sm:flex-row">
                        {step > 0 && (
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => {
                                    clearErrors();
                                    setStep(step - 1);
                                }}
                            >
                                <ChevronLeft /> Anterior
                            </Button>
                        )}
                        {step < SUMMARY_STEP ? (
                            <Button type="submit">
                                Siguiente <ChevronRight />
                            </Button>
                        ) : (
                            <Button type="submit" disabled={processing}>
                                {processing ? <Spinner /> : <Check />}
                                Guardar ingreso
                            </Button>
                        )}
                    </div>
                </div>
            </form>
        </>
    );
}

function StepIndicator({
    current,
    onSelect,
}: {
    current: number;
    onSelect: (index: number) => void;
}) {
    return (
        <nav aria-label="Pasos del ingreso">
            <ol className="grid grid-cols-5 gap-2">
                {STEPS.map((s, i) => {
                    const done = i < current;
                    const active = i === current;

                    return (
                        <li key={s.title}>
                            <button
                                type="button"
                                onClick={() => onSelect(i)}
                                aria-current={active ? 'step' : undefined}
                                aria-label={`Paso ${i + 1}: ${s.title}${done ? ' (completado)' : ''}`}
                                className="group flex w-full flex-col gap-2.5 rounded-md text-left outline-none focus-visible:ring-[3px] focus-visible:ring-ring/30"
                            >
                                <span
                                    className={cn(
                                        'h-1.5 rounded-full transition-colors duration-300 motion-reduce:transition-none',
                                        i <= current ? s.tone.bar : s.tone.soft,
                                    )}
                                />
                                <span
                                    className={cn(
                                        'flex items-center gap-2 text-sm',
                                        active
                                            ? 'font-semibold text-foreground'
                                            : done
                                              ? 'text-foreground'
                                              : 'text-muted-foreground group-hover:text-foreground',
                                    )}
                                >
                                    <span
                                        className={cn(
                                            'flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold tabular-nums transition-colors duration-300 motion-reduce:transition-none',
                                            done
                                                ? cn(s.tone.bar, 'text-white')
                                                : cn(s.tone.soft, s.tone.ink),
                                            active &&
                                                cn(
                                                    'ring-2 ring-inset',
                                                    s.tone.ring,
                                                ),
                                        )}
                                    >
                                        {done ? (
                                            <Check
                                                className="size-3.5"
                                                strokeWidth={3}
                                            />
                                        ) : (
                                            i + 1
                                        )}
                                    </span>
                                    <span className="hidden leading-tight md:inline">
                                        {s.title}
                                    </span>
                                </span>
                            </button>
                        </li>
                    );
                })}
            </ol>
            <p className="mt-3 text-sm text-muted-foreground md:hidden">
                Paso {current + 1} de {STEPS.length}:{' '}
                <span className="font-semibold text-foreground">
                    {STEPS[current].title}
                </span>
            </p>
        </nav>
    );
}

/** Encabezado de la tarjeta del paso, teñido con el color del paso. */
function StepCardHeader({
    step,
    title,
    children,
}: {
    step: number;
    title: string;
    children?: ReactNode;
}) {
    const { icon: Icon, tone } = STEPS[step];

    return (
        <CardHeader
            className={cn(
                'flex-row items-center gap-4 rounded-t-xl md:px-6',
                tone.header,
            )}
        >
            <span
                aria-hidden
                className={cn(
                    'flex size-10 shrink-0 items-center justify-center rounded-lg',
                    tone.soft,
                    tone.ink,
                )}
            >
                <Icon className="size-5" />
            </span>
            <div className="grid gap-0.5">
                <CardTitle className="text-lg">{title}</CardTitle>
                <CardDescription>
                    {children ?? `Paso ${step + 1} de ${STEPS.length}`}
                </CardDescription>
            </div>
        </CardHeader>
    );
}

function SummarySection({
    title,
    onEdit,
    children,
}: {
    title: string;
    onEdit: () => void;
    children: ReactNode;
}) {
    return (
        <section className="grid gap-3">
            <div className="flex items-center justify-between border-b pb-2">
                <h3 className="text-sm font-semibold">{title}</h3>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    className="text-muted-foreground hover:text-foreground"
                    onClick={onEdit}
                >
                    <Pencil /> Editar
                </Button>
            </div>
            <dl className="grid gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
                {children}
            </dl>
        </section>
    );
}

function SummaryItem({
    label,
    wide,
    children,
}: {
    label: string;
    wide?: boolean;
    children: ReactNode;
}) {
    return (
        <div className={cn(wide && 'sm:col-span-2 lg:col-span-3')}>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 text-sm font-medium whitespace-pre-line">
                {children || '—'}
            </dd>
        </div>
    );
}

/** Miniatura de una imagen elegida en el asistente, o el nombre si es PDF. */
function FilePreview({
    file,
    empty,
    alt,
}: {
    file: File | null;
    empty: string;
    alt: string;
}) {
    const url = useObjectUrl(file?.type.startsWith('image/') ? file : null);

    if (!file) {
        return empty;
    }

    return url ? (
        <img
            src={url}
            alt={alt}
            className="mt-1 h-20 rounded-md border bg-background object-contain"
        />
    ) : (
        file.name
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
        <label className="flex cursor-pointer items-start gap-3 rounded-lg border p-4 text-sm transition-colors hover:bg-accent/60 has-[[data-state=checked]]:border-primary/40">
            <Checkbox
                className="mt-0.5"
                checked={checked}
                onCheckedChange={(v) => onChange(v === true)}
            />
            <span>
                {children}
                {required && <span className="text-destructive"> *</span>}
            </span>
        </label>
    );
}

ResidentesCreate.layout = {
    breadcrumbs: [
        { title: 'Residentes', href: '/residentes' },
        { title: 'Nuevo ingreso', href: '/residentes/nuevo' },
    ],
};
