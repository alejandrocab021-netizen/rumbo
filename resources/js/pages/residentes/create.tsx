import { Head, Link, useForm } from '@inertiajs/react';
import {
    CalendarClock,
    CalendarDays,
    Camera,
    Check,
    ChevronLeft,
    ChevronRight,
    ClipboardCheck,
    FileCheck,
    Pencil,
    Plus,
    ShieldCheck,
    Trash2,
    UserRound,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent, FormEvent, ReactNode } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import { PhotoCapture } from '@/components/residentes/photo-capture';
import { PhotoSlot } from '@/components/residentes/photo-slot';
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
import { useCan } from '@/lib/permissions';
import { cn } from '@/lib/utils';

type Option<T = string> = { value: T; label: string };
type StaffOption = Option<number> & { role: string };

type Requirement = {
    id: number;
    name: string;
    instructions: string | null;
    photos_required: number;
    required: boolean;
};
type PhotoSlotOption = Option & { required: boolean; multiple: boolean };
type FamilyMember = { name: string; relationship: string; phone: string };
type RequirementInput = {
    status: 'pendiente' | 'no_aplica';
    photos: (File | null)[];
};

type Props = {
    beds: Option<number>[];
    therapists: StaffOption[];
    physicians: StaffOption[];
    admissionTypes: Option[];
    substances: string[];
    purposes: Option[];
    noticeVersion: string;
    today: string;
    requirements: Requirement[];
    photoSlots: PhotoSlotOption[];
    familyMax: number;
    dischargeMonths: number;
};

/** Suma meses a una fecha AAAA-MM-DD (si el día no existe, usa el último del mes). */
function addMonths(date: string, months: number): string {
    if (!date) {
        return '';
    }

    const [y, m, d] = date.split('-').map(Number);
    const target = new Date(Date.UTC(y, m - 1 + months, 1));
    const last = new Date(
        Date.UTC(target.getUTCFullYear(), target.getUTCMonth() + 1, 0),
    ).getUTCDate();
    target.setUTCDate(Math.min(d, last));

    return target.toISOString().slice(0, 10);
}

function addDays(date: string, days: number): string {
    const d = new Date(`${date}T00:00:00Z`);
    d.setUTCDate(d.getUTCDate() + days);

    return d.toISOString().slice(0, 10);
}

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
            'planned_discharge_date',
            'admission_reason',
        ],
    },
    {
        title: 'Familiares',
        icon: Users,
        tone: TONES.yellow,
        fields: ['family'],
    },
    {
        title: 'Requisitos',
        icon: FileCheck,
        tone: TONES.green,
        fields: ['requirements'],
    },
    {
        title: 'Fotografías',
        icon: Camera,
        tone: TONES.blue,
        fields: ['photo', 'photos', 'photos_description'],
    },
    {
        title: 'Programación',
        icon: CalendarClock,
        tone: TONES.red,
        fields: ['medical_date', 'medical_time', 'toxicology_date'],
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
const STEP = {
    personal: 0,
    admission: 1,
    family: 2,
    requirements: 3,
    photos: 4,
    schedule: 5,
    consents: 6,
} as const;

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
    const canViewResidents = useCan('residents.view');
    const {
        data,
        setData,
        post,
        processing,
        errors,
        setError,
        clearErrors,
        transform,
    } = useForm({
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
        photos: Object.fromEntries(
            props.photoSlots
                .filter((p) => p.value !== 'rostro' && !p.multiple)
                .map((p) => [p.value, null]),
        ) as Record<string, File | null>,
        senas: [] as File[],
        photos_description: '',
        requirements: Object.fromEntries(
            props.requirements.map((r) => [
                r.id,
                {
                    status: 'pendiente',
                    photos: Array.from(
                        { length: r.photos_required },
                        () => null,
                    ),
                },
            ]),
        ) as Record<string, RequirementInput>,
        medical_date: addDays(props.today, 1),
        medical_time: '09:00',
        toxicology_date: props.today,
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
        planned_discharge_date: addMonths(props.today, props.dischargeMonths),
        admission_reason: '',
        family: [] as FamilyMember[],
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

            if (
                data.planned_discharge_date &&
                data.planned_discharge_date <= data.admission_date
            ) {
                found.planned_discharge_date =
                    'La salida programada debe ser posterior al ingreso.';
            }

            if (data.monthly_fee && Number(data.monthly_fee) < 0) {
                found.monthly_fee = 'La cuota no puede ser negativa.';
            }
        }

        if (index === STEP.family) {
            data.family.forEach((f, i) => {
                if (!f.name.trim()) {
                    found[`family.${i}.name`] =
                        'Escribe el nombre del familiar.';
                }
            });
        }

        if (index === STEP.photos && !data.photo) {
            found.photo =
                'Toma o sube la fotografía del rostro: es obligatoria.';
        }

        if (index === STEP.schedule) {
            if (!data.medical_date) {
                found.medical_date =
                    'Programa la fecha de la valoración médica.';
            } else if (data.medical_date < data.admission_date) {
                found.medical_date =
                    'La valoración no puede ser antes del ingreso.';
            }

            if (!data.toxicology_date) {
                found.toxicology_date =
                    'Programa la fecha del examen toxicológico.';
            } else if (data.toxicology_date < data.admission_date) {
                found.toxicology_date =
                    'El examen no puede ser antes del ingreso.';
            }
        }

        if (index === STEP.consents) {
            if (!data.consent_privacy || !data.consent_sensitive) {
                found.consent_privacy =
                    'Marca los dos consentimientos obligatorios para continuar.';
            }

            if (data.share_family && data.family.length === 0) {
                found.share_family =
                    'Para compartir información, registra al menos un familiar en el paso de Familiares.';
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

        transform((d) => {
            const { senas, requirements, photos, ...rest } = d;

            return {
                ...rest,
                photos: {
                    ...Object.fromEntries(
                        Object.entries(photos).filter(([, f]) => f),
                    ),
                    ...(senas.length > 0 ? { senas } : {}),
                },
                requirements: Object.fromEntries(
                    Object.entries(requirements).map(([id, r]) => [
                        id,
                        {
                            status: r.status,
                            photos: r.photos.filter((f): f is File => !!f),
                        },
                    ]),
                ),
            };
        });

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
        | 'planned_discharge_date'
        | 'medical_date'
        | 'medical_time'
        | 'toxicology_date';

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
                                    id="admission_date"
                                    name="admission_date"
                                    value={data.admission_date}
                                    onChange={(e) => {
                                        const value = e.target.value;
                                        setData((prev) => ({
                                            ...prev,
                                            admission_date: value,
                                            planned_discharge_date: addMonths(
                                                value,
                                                props.dischargeMonths,
                                            ),
                                        }));
                                    }}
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
                                    label="Salida programada"
                                    htmlFor="planned_discharge_date"
                                    error={errors.planned_discharge_date}
                                    hint={`Por defecto, ${props.dischargeMonths} meses después del ingreso. El sistema avisa 5 días antes.`}
                                >
                                    <Input
                                        type="date"
                                        min={data.admission_date}
                                        {...text('planned_discharge_date')}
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

                {step === STEP.family && (
                    <Card>
                        <StepCardHeader
                            step={STEP.family}
                            title="Familiares designados"
                        >
                            Opcional, hasta {props.familyMax}. Si se autoriza
                            compartir información, registra al menos uno.
                        </StepCardHeader>
                        <CardContent className="grid gap-5 md:p-6">
                            {data.family.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    Sin familiares designados.
                                </p>
                            )}
                            {data.family.map((f, i) => {
                                const err = (key: keyof FamilyMember) =>
                                    errors[
                                        `family.${i}.${key}` as keyof typeof errors
                                    ];
                                const update = (
                                    key: keyof FamilyMember,
                                    value: string,
                                ) =>
                                    setData(
                                        'family',
                                        data.family.map((m, j) =>
                                            j === i
                                                ? { ...m, [key]: value }
                                                : m,
                                        ),
                                    );

                                return (
                                    <div
                                        key={i}
                                        className="grid gap-4 rounded-lg border p-4 md:grid-cols-[1fr_1fr_1fr_auto] md:items-end"
                                    >
                                        <FormField
                                            outlined
                                            label={`Familiar ${i + 1}: nombre completo`}
                                            htmlFor={`family_${i}_name`}
                                            required
                                            error={err('name')}
                                        >
                                            <Input
                                                id={`family_${i}_name`}
                                                value={f.name}
                                                onChange={(e) =>
                                                    update(
                                                        'name',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            outlined
                                            label="Parentesco"
                                            htmlFor={`family_${i}_relationship`}
                                            error={err('relationship')}
                                        >
                                            <Input
                                                id={`family_${i}_relationship`}
                                                value={f.relationship}
                                                placeholder="Hermana, madre, esposo..."
                                                onChange={(e) =>
                                                    update(
                                                        'relationship',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            outlined
                                            label="Teléfono"
                                            htmlFor={`family_${i}_phone`}
                                            error={err('phone')}
                                        >
                                            <Input
                                                id={`family_${i}_phone`}
                                                type="tel"
                                                value={f.phone}
                                                onChange={(e) =>
                                                    update(
                                                        'phone',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            className="text-muted-foreground"
                                            onClick={() =>
                                                setData(
                                                    'family',
                                                    data.family.filter(
                                                        (_, j) => j !== i,
                                                    ),
                                                )
                                            }
                                        >
                                            <Trash2 /> Quitar
                                        </Button>
                                    </div>
                                );
                            })}
                            <InputError message={errors.family} />
                            {data.family.length < props.familyMax && (
                                <div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            setData('family', [
                                                ...data.family,
                                                {
                                                    name: '',
                                                    relationship: '',
                                                    phone: '',
                                                },
                                            ])
                                        }
                                    >
                                        <Plus /> Agregar familiar
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>
                )}

                {step === STEP.requirements && (
                    <Card>
                        <StepCardHeader
                            step={STEP.requirements}
                            title="Requisitos de ingreso"
                        >
                            Toma una foto de cada documento. Los que falten
                            quedan pendientes y no impiden guardar el ingreso.
                        </StepCardHeader>
                        <CardContent className="grid gap-4 md:p-6">
                            {props.requirements.length === 0 && (
                                <p className="text-sm text-muted-foreground">
                                    No hay requisitos configurados. Se agregan
                                    en Configuración → Requisitos de ingreso.
                                </p>
                            )}
                            {props.requirements.map((r) => {
                                const input = data.requirements[r.id];
                                const taken =
                                    input.photos.filter(Boolean).length;
                                const complete = taken >= r.photos_required;
                                const setReq = (next: RequirementInput) =>
                                    setData('requirements', {
                                        ...data.requirements,
                                        [r.id]: next,
                                    });

                                return (
                                    <div
                                        key={r.id}
                                        className="grid gap-4 rounded-lg border p-4"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-3">
                                            <div className="grid gap-0.5">
                                                <p className="font-medium">
                                                    {r.name}
                                                    {r.required && (
                                                        <span className="text-destructive">
                                                            {' '}
                                                            *
                                                        </span>
                                                    )}
                                                </p>
                                                {r.instructions && (
                                                    <p className="text-xs text-muted-foreground">
                                                        {r.instructions}
                                                    </p>
                                                )}
                                            </div>
                                            {complete ? (
                                                <span className="inline-flex items-center gap-1 rounded-full bg-g-green-soft px-3 py-1 text-xs font-medium text-g-green-ink">
                                                    <Check className="size-3.5" />{' '}
                                                    Entregado
                                                </span>
                                            ) : (
                                                <NativeSelect
                                                    aria-label={`Estado de ${r.name}`}
                                                    className="w-44"
                                                    value={input.status}
                                                    onChange={(e) =>
                                                        setReq({
                                                            ...input,
                                                            status: e.target
                                                                .value as RequirementInput['status'],
                                                        })
                                                    }
                                                >
                                                    <option value="pendiente">
                                                        Pendiente
                                                    </option>
                                                    <option value="no_aplica">
                                                        No aplica
                                                    </option>
                                                </NativeSelect>
                                            )}
                                        </div>
                                        <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                                            {input.photos.map((file, n) => (
                                                <PhotoSlot
                                                    key={n}
                                                    allowPdf
                                                    label={
                                                        r.photos_required === 2
                                                            ? n === 0
                                                                ? 'Frente'
                                                                : 'Reverso'
                                                            : `Foto ${n + 1}`
                                                    }
                                                    file={file}
                                                    onChange={(f) =>
                                                        setReq({
                                                            ...input,
                                                            photos: input.photos.map(
                                                                (old, j) =>
                                                                    j === n
                                                                        ? f
                                                                        : old,
                                                            ),
                                                        })
                                                    }
                                                />
                                            ))}
                                        </div>
                                    </div>
                                );
                            })}
                            <InputError message={errors.requirements} />
                        </CardContent>
                    </Card>
                )}

                {step === STEP.photos && (
                    <Card>
                        <StepCardHeader
                            step={STEP.photos}
                            title="Fotografías de ingreso"
                        >
                            Solo la del rostro es obligatoria; es la foto del
                            expediente.
                        </StepCardHeader>
                        <CardContent className="grid gap-6 md:p-6">
                            <FormField
                                label="Rostro de frente"
                                required
                                error={errors.photo}
                            >
                                <PhotoCapture
                                    value={data.photo}
                                    onChange={(file) => setData('photo', file)}
                                />
                            </FormField>
                            <div className="grid grid-cols-2 gap-3 border-t pt-5 sm:grid-cols-4">
                                {props.photoSlots
                                    .filter(
                                        (p) =>
                                            p.value !== 'rostro' && !p.multiple,
                                    )
                                    .map((p) => (
                                        <PhotoSlot
                                            key={p.value}
                                            label={p.label}
                                            file={data.photos[p.value] ?? null}
                                            onChange={(f) =>
                                                setData('photos', {
                                                    ...data.photos,
                                                    [p.value]: f,
                                                })
                                            }
                                        />
                                    ))}
                            </div>
                            <div className="grid gap-3 border-t pt-5">
                                <p className="text-sm font-semibold">
                                    Señas particulares (tatuajes, cicatrices)
                                </p>
                                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-6">
                                    {data.senas.map((file, n) => (
                                        <PhotoSlot
                                            key={n}
                                            label={`Seña ${n + 1}`}
                                            file={file}
                                            onChange={(f) =>
                                                setData(
                                                    'senas',
                                                    f
                                                        ? data.senas.map(
                                                              (old, j) =>
                                                                  j === n
                                                                      ? f
                                                                      : old,
                                                          )
                                                        : data.senas.filter(
                                                              (_, j) => j !== n,
                                                          ),
                                                )
                                            }
                                        />
                                    ))}
                                    {data.senas.length < 10 && (
                                        <PhotoSlot
                                            label="Agregar seña"
                                            file={null}
                                            onChange={(f) =>
                                                f &&
                                                setData('senas', [
                                                    ...data.senas,
                                                    f,
                                                ])
                                            }
                                        />
                                    )}
                                </div>
                                <FormField
                                    outlined
                                    label="Descripción de las señas"
                                    htmlFor="photos_description"
                                    error={errors.photos_description}
                                >
                                    <Input
                                        id="photos_description"
                                        value={data.photos_description}
                                        placeholder="Tatuaje en el antebrazo derecho, cicatriz en la ceja..."
                                        onChange={(e) =>
                                            setData(
                                                'photos_description',
                                                e.target.value,
                                            )
                                        }
                                    />
                                </FormField>
                            </div>
                        </CardContent>
                    </Card>
                )}

                {step === STEP.schedule && (
                    <Card>
                        <StepCardHeader
                            step={STEP.schedule}
                            title="Valoración médica y examen toxicológico"
                        >
                            Quedan en la agenda y el sistema avisa al médico y a
                            Administración.
                        </StepCardHeader>
                        <CardContent className="grid gap-5 md:grid-cols-3 md:p-6">
                            <FormField
                                outlined
                                label="Valoración médica: fecha"
                                htmlFor="medical_date"
                                required
                                error={errors.medical_date}
                                hint={
                                    labelOf(props.physicians, data.physician_id)
                                        ? `Con ${labelOf(props.physicians, data.physician_id)}`
                                        : 'Aún sin médico responsable asignado.'
                                }
                            >
                                <Input
                                    type="date"
                                    min={data.admission_date}
                                    {...text('medical_date')}
                                />
                            </FormField>
                            <FormField
                                outlined
                                label="Hora"
                                htmlFor="medical_time"
                                error={errors.medical_time}
                            >
                                <Input type="time" {...text('medical_time')} />
                            </FormField>
                            <FormField
                                outlined
                                label="Examen toxicológico: fecha"
                                htmlFor="toxicology_date"
                                required
                                error={errors.toxicology_date}
                                hint="El sistema avisa el día programado."
                            >
                                <Input
                                    type="date"
                                    min={data.admission_date}
                                    {...text('toxicology_date')}
                                />
                            </FormField>
                            <p className="text-sm text-muted-foreground md:col-span-3">
                                Después de la valoración, el sistema programa
                                solo el seguimiento a 1 mes y luego a 15 días.
                            </p>
                        </CardContent>
                    </Card>
                )}

                {step === STEP.consents && (
                    <Card>
                        <StepCardHeader
                            step={STEP.consents}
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
                                Autoriza compartir información con los
                                familiares designados.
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
                                <SummaryItem label="Salida programada">
                                    {data.planned_discharge_date &&
                                        formatDate(data.planned_discharge_date)}
                                </SummaryItem>
                                <SummaryItem label="Motivo de ingreso" wide>
                                    {data.admission_reason}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Familiares designados"
                                onEdit={() => setStep(STEP.family)}
                            >
                                <SummaryItem label="Familiares" wide>
                                    {data.family
                                        .map((f) =>
                                            [f.name, f.relationship, f.phone]
                                                .filter(Boolean)
                                                .join(' · '),
                                        )
                                        .join('\n') || 'Sin familiares'}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Requisitos y fotografías"
                                onEdit={() => setStep(STEP.requirements)}
                            >
                                {props.requirements.map((r) => {
                                    const input = data.requirements[r.id];
                                    const taken =
                                        input.photos.filter(Boolean).length;

                                    return (
                                        <SummaryItem key={r.id} label={r.name}>
                                            {taken >= r.photos_required
                                                ? 'Entregado'
                                                : input.status === 'no_aplica'
                                                  ? 'No aplica'
                                                  : 'Pendiente'}
                                        </SummaryItem>
                                    );
                                })}
                                <SummaryItem label="Rostro">
                                    <FilePreview
                                        file={data.photo}
                                        empty="Sin fotografía"
                                        alt="Fotografía del rostro"
                                    />
                                </SummaryItem>
                                <SummaryItem label="Otras fotografías">
                                    {`${
                                        Object.values(data.photos).filter(
                                            Boolean,
                                        ).length + data.senas.length
                                    } foto(s)`}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Programación"
                                onEdit={() => setStep(STEP.schedule)}
                            >
                                <SummaryItem label="Valoración médica">
                                    {data.medical_date &&
                                        `${formatDate(data.medical_date)} ${data.medical_time}`}
                                </SummaryItem>
                                <SummaryItem label="Examen toxicológico">
                                    {data.toxicology_date &&
                                        formatDate(data.toxicology_date)}
                                </SummaryItem>
                            </SummarySection>
                            <SummarySection
                                title="Consentimientos"
                                onEdit={() => setStep(STEP.consents)}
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
                                <SummaryItem label="Compartir con familiares">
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
                        <Link
                            href={
                                canViewResidents ? '/residentes' : '/dashboard'
                            }
                        >
                            Cancelar
                        </Link>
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
            <ol className="grid grid-cols-4 gap-2 md:grid-cols-8">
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
