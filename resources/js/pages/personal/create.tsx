import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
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
import { cn } from '@/lib/utils';

type Option = { value: string; label: string };
type StaffType = 'colaborador' | 'voluntario';

function OptionGroup({
    name,
    options,
    value,
    onChange,
}: {
    name: string;
    options: Option[];
    value: string;
    onChange: (value: string) => void;
}) {
    return (
        <div role="radiogroup" className="flex flex-wrap gap-2">
            {options.map((o) => (
                <label
                    key={o.value}
                    className={cn(
                        'cursor-pointer rounded-lg border px-3 py-2 text-sm transition-colors',
                        value === o.value
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'hover:bg-muted',
                    )}
                >
                    <input
                        type="radio"
                        name={name}
                        value={o.value}
                        checked={value === o.value}
                        onChange={() => onChange(o.value)}
                        className="sr-only"
                    />
                    {o.label}
                </label>
            ))}
        </div>
    );
}

export default function PersonalCreate({
    type,
    areas,
    contractTypes,
    activities,
    roles,
}: {
    type: StaffType;
    areas: Option[];
    contractTypes: Option[];
    activities: Option[];
    roles: Option[];
}) {
    const { data, setData, post, processing, errors } = useForm({
        type,
        name: '',
        phone: '',
        email: '',
        position: '',
        area: areas[0]?.value ?? '',
        start_date: new Date().toISOString().slice(0, 10),
        contract_type: contractTypes[0]?.value ?? '',
        system_role: '',
        activity: activities[0]?.value ?? '',
        monthly_hours: '',
        availability: '',
        confidentiality: false,
    });

    const isVolunteer = data.type === 'voluntario';

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/personal', { preserveScroll: true });
    };

    return (
        <>
            <Head
                title={isVolunteer ? 'Nuevo voluntario' : 'Nuevo colaborador'}
            />
            <form
                onSubmit={submit}
                className="flex max-w-3xl flex-col gap-6 p-4 md:p-6"
            >
                <PageHeader
                    eyebrow="Personal y voluntarios / Nueva alta"
                    title={
                        isVolunteer ? 'Nuevo voluntario' : 'Nuevo colaborador'
                    }
                    description="Los campos con asterisco son obligatorios."
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Tipo de alta</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <OptionGroup
                            name="type"
                            value={data.type}
                            onChange={(v) => setData('type', v as StaffType)}
                            options={[
                                { value: 'colaborador', label: 'Colaborador' },
                                { value: 'voluntario', label: 'Voluntario' },
                            ]}
                        />
                        <div className="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Nombre completo"
                                htmlFor="name"
                                required
                                error={errors.name}
                                className="md:col-span-2"
                            >
                                <Input
                                    id="name"
                                    value={data.name}
                                    onChange={(e) =>
                                        setData('name', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Teléfono"
                                htmlFor="phone"
                                error={errors.phone}
                            >
                                <Input
                                    id="phone"
                                    type="tel"
                                    value={data.phone}
                                    onChange={(e) =>
                                        setData('phone', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Correo"
                                htmlFor="email"
                                required={
                                    !isVolunteer && data.system_role !== ''
                                }
                                hint={
                                    !isVolunteer && data.system_role !== ''
                                        ? 'Se enviará un enlace para definir su contraseña.'
                                        : undefined
                                }
                                error={errors.email}
                            >
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) =>
                                        setData('email', e.target.value)
                                    }
                                />
                            </FormField>
                        </div>
                    </CardContent>
                </Card>

                {!isVolunteer ? (
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos del puesto</CardTitle>
                            <CardDescription>
                                La contratación la designa el Consejo Directivo.
                                La baja de un colaborador requiere la aprobación
                                del Comité de Vigilancia.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Puesto"
                                htmlFor="position"
                                required
                                error={errors.position}
                            >
                                <Input
                                    id="position"
                                    value={data.position}
                                    onChange={(e) =>
                                        setData('position', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Fecha de ingreso"
                                htmlFor="start_date"
                                error={errors.start_date}
                            >
                                <Input
                                    id="start_date"
                                    type="date"
                                    value={data.start_date}
                                    onChange={(e) =>
                                        setData('start_date', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Área"
                                error={errors.area}
                                className="md:col-span-2"
                            >
                                <OptionGroup
                                    name="area"
                                    options={areas}
                                    value={data.area}
                                    onChange={(v) => setData('area', v)}
                                />
                            </FormField>
                            <FormField
                                label="Tipo de contratación"
                                error={errors.contract_type}
                                className="md:col-span-2"
                            >
                                <OptionGroup
                                    name="contract_type"
                                    options={contractTypes}
                                    value={data.contract_type}
                                    onChange={(v) =>
                                        setData('contract_type', v)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Acceso al sistema"
                                htmlFor="system_role"
                                hint="Define qué puede ver y hacer en el sistema."
                                error={errors.system_role}
                                className="md:col-span-2"
                            >
                                <NativeSelect
                                    id="system_role"
                                    value={data.system_role}
                                    onChange={(e) =>
                                        setData('system_role', e.target.value)
                                    }
                                >
                                    {roles.map((r) => (
                                        <option key={r.value} value={r.value}>
                                            {r.label}
                                        </option>
                                    ))}
                                    <option value="">Sin acceso</option>
                                </NativeSelect>
                            </FormField>
                        </CardContent>
                    </Card>
                ) : (
                    <Card>
                        <CardHeader>
                            <CardTitle>Datos del voluntariado</CardTitle>
                        </CardHeader>
                        <CardContent className="grid gap-4 md:grid-cols-2">
                            <FormField
                                label="Actividad"
                                error={errors.activity}
                                required
                                className="md:col-span-2"
                            >
                                <OptionGroup
                                    name="activity"
                                    options={activities}
                                    value={data.activity}
                                    onChange={(v) => setData('activity', v)}
                                />
                            </FormField>
                            <FormField
                                label="Horas comprometidas al mes"
                                htmlFor="monthly_hours"
                                error={errors.monthly_hours}
                            >
                                <Input
                                    id="monthly_hours"
                                    type="number"
                                    min={0}
                                    value={data.monthly_hours}
                                    onChange={(e) =>
                                        setData('monthly_hours', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Fecha de inicio"
                                htmlFor="start_date"
                                error={errors.start_date}
                            >
                                <Input
                                    id="start_date"
                                    type="date"
                                    value={data.start_date}
                                    onChange={(e) =>
                                        setData('start_date', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Disponibilidad"
                                htmlFor="availability"
                                error={errors.availability}
                                className="md:col-span-2"
                            >
                                <Input
                                    id="availability"
                                    placeholder="Ej. martes y jueves por la tarde"
                                    value={data.availability}
                                    onChange={(e) =>
                                        setData('availability', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Confidencialidad"
                                required
                                error={errors.confidentiality}
                                className="md:col-span-2"
                            >
                                <label className="flex items-start gap-3 rounded-lg border p-3 text-sm">
                                    <Checkbox
                                        className="mt-0.5"
                                        checked={data.confidentiality}
                                        onCheckedChange={(v) =>
                                            setData(
                                                'confidentiality',
                                                v === true,
                                            )
                                        }
                                    />
                                    Se explicó el compromiso de confidencialidad
                                    sobre lo que conozca de los residentes.
                                </label>
                            </FormField>
                        </CardContent>
                    </Card>
                )}

                <div className="flex justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link
                            href={
                                isVolunteer
                                    ? '/personal?pestana=voluntarios'
                                    : '/personal'
                            }
                        >
                            Cancelar
                        </Link>
                    </Button>
                    <Button type="submit" disabled={processing}>
                        Guardar alta
                    </Button>
                </div>
            </form>
        </>
    );
}

PersonalCreate.layout = {
    breadcrumbs: [
        { title: 'Personal y voluntarios', href: '/personal' },
        { title: 'Nueva alta', href: '/personal/nuevo' },
    ],
};
