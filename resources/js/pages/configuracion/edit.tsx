import { Head, Link, useForm } from '@inertiajs/react';
import { FileCheck } from 'lucide-react';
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
import { Textarea } from '@/components/ui/textarea';
import { initials } from '@/lib/format';

type Settings = {
    name: string;
    short_name: string | null;
    system_name: string | null;
    legal_name: string | null;
    phone: string | null;
    email: string | null;
    website: string | null;
    rfc: string | null;
    address: string | null;
    city: string | null;
    state: string | null;
    postal_code: string | null;
    privacy_officer: string | null;
    privacy_email: string | null;
    receipt_start_folio: number;
    receipt_legend: string | null;
    beds_total: number;
    price_medical_assessment: string | null;
    price_medical_followup: string | null;
    price_toxicology: string | null;
    logo_url: string | null;
    modules: Record<string, boolean>;
};

const moduleDescriptions: Record<string, string> = {
    residencia: 'Camas, estancia y medicación de residentes.',
    finanzas: 'Ingresos, egresos, recibos y bienes.',
    personal: 'Altas, bajas, eventos y convenios.',
    comite: 'Revisión mensual de finanzas y aprobación de bajas de personal.',
};

export default function ConfiguracionEdit({
    settings,
    moduleLabels,
}: {
    settings: Settings;
    moduleLabels: Record<string, string>;
}) {
    const { data, setData, post, processing, errors } = useForm({
        name: settings.name ?? '',
        short_name: settings.short_name ?? '',
        system_name: settings.system_name ?? '',
        legal_name: settings.legal_name ?? '',
        phone: settings.phone ?? '',
        email: settings.email ?? '',
        website: settings.website ?? '',
        rfc: settings.rfc ?? '',
        address: settings.address ?? '',
        city: settings.city ?? '',
        state: settings.state ?? '',
        postal_code: settings.postal_code ?? '',
        privacy_officer: settings.privacy_officer ?? '',
        privacy_email: settings.privacy_email ?? '',
        receipt_start_folio: settings.receipt_start_folio ?? 1,
        receipt_legend: settings.receipt_legend ?? '',
        beds_total: settings.beds_total ?? 0,
        price_medical_assessment: settings.price_medical_assessment ?? '',
        price_medical_followup: settings.price_medical_followup ?? '',
        price_toxicology: settings.price_toxicology ?? '',
        modules: settings.modules,
        logo: null as File | null,
        remove_logo: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post('/configuracion', { forceFormData: true, preserveScroll: true });
    };

    const text = (field: keyof typeof data) => ({
        id: field,
        value: (data[field] as string | number) ?? '',
        onChange: (e: React.ChangeEvent<HTMLInputElement>) =>
            setData(field, e.target.value as never),
    });

    return (
        <>
            {/* key: al guardar otro nombre del sistema, la pestaña se actualiza sin recargar. */}
            <Head key={settings.system_name ?? ''} title="Configuración" />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Configuración del sistema"
                    description="Cada centro configura aquí su identidad y sus datos. Esta información aparece en el sistema, en los recibos y en el aviso de privacidad."
                    actions={
                        <Button variant="outline" asChild>
                            <Link href="/configuracion/requisitos">
                                <FileCheck /> Requisitos de ingreso
                            </Link>
                        </Button>
                    }
                />

                <Card>
                    <CardHeader>
                        <CardTitle>Identidad del centro</CardTitle>
                        <CardDescription>
                            Nombre y logotipo de tu organización.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <div className="flex items-center gap-4 md:col-span-2">
                            {settings.logo_url && !data.remove_logo ? (
                                <img
                                    src={settings.logo_url}
                                    alt="Logotipo"
                                    className="size-16 rounded-lg border object-contain"
                                />
                            ) : (
                                <div className="flex size-16 items-center justify-center rounded-lg bg-primary text-lg font-semibold text-primary-foreground">
                                    {initials(
                                        data.short_name || data.name || 'C',
                                    )}
                                </div>
                            )}
                            <div className="grid gap-2">
                                <Input
                                    type="file"
                                    accept=".png,.jpg,.jpeg,.svg"
                                    onChange={(e) =>
                                        setData(
                                            'logo',
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    PNG, JPG o SVG, fondo transparente de
                                    preferencia. Se usa en el menú, recibos y
                                    documentos.
                                </p>
                                {settings.logo_url && (
                                    <label className="flex items-center gap-2 text-sm">
                                        <Checkbox
                                            checked={data.remove_logo}
                                            onCheckedChange={(v) =>
                                                setData(
                                                    'remove_logo',
                                                    v === true,
                                                )
                                            }
                                        />
                                        Quitar logotipo
                                    </label>
                                )}
                            </div>
                        </div>
                        <FormField
                            label="Nombre del centro"
                            htmlFor="name"
                            required
                            error={errors.name}
                        >
                            <Input {...text('name')} />
                        </FormField>
                        <FormField
                            label="Nombre corto (menú)"
                            htmlFor="short_name"
                            error={errors.short_name}
                        >
                            <Input {...text('short_name')} />
                        </FormField>
                        <FormField
                            label="Nombre del sistema (acceso, menú y pestaña)"
                            htmlFor="system_name"
                            error={errors.system_name}
                        >
                            <Input
                                {...text('system_name')}
                                placeholder="Sistema de gestión"
                            />
                        </FormField>
                        <FormField
                            label="Razón social (como en el acta constitutiva)"
                            htmlFor="legal_name"
                            error={errors.legal_name}
                        >
                            <Input {...text('legal_name')} />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Datos de contacto</CardTitle>
                        <CardDescription>
                            Se muestran en recibos, documentos y en el aviso de
                            privacidad.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField
                            label="Teléfono"
                            htmlFor="phone"
                            error={errors.phone}
                        >
                            <Input {...text('phone')} />
                        </FormField>
                        <FormField
                            label="Correo de contacto"
                            htmlFor="email"
                            error={errors.email}
                        >
                            <Input type="email" {...text('email')} />
                        </FormField>
                        <FormField
                            label="Sitio web"
                            htmlFor="website"
                            error={errors.website}
                        >
                            <Input
                                {...text('website')}
                                placeholder="https://"
                            />
                        </FormField>
                        <FormField
                            label="RFC de la asociación"
                            htmlFor="rfc"
                            error={errors.rfc}
                        >
                            <Input {...text('rfc')} />
                        </FormField>
                        <FormField
                            label="Domicilio"
                            htmlFor="address"
                            className="md:col-span-2"
                            error={errors.address}
                        >
                            <Input {...text('address')} />
                        </FormField>
                        <FormField
                            label="Ciudad"
                            htmlFor="city"
                            error={errors.city}
                        >
                            <Input {...text('city')} />
                        </FormField>
                        <FormField
                            label="Estado"
                            htmlFor="state"
                            error={errors.state}
                        >
                            <Input {...text('state')} />
                        </FormField>
                        <FormField
                            label="Código postal"
                            htmlFor="postal_code"
                            error={errors.postal_code}
                        >
                            <Input
                                {...text('postal_code')}
                                inputMode="numeric"
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Privacidad y datos personales</CardTitle>
                        <CardDescription>
                            Información que usa el aviso de privacidad. Debe
                            revisarla un abogado.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Persona o área responsable de datos personales"
                            htmlFor="privacy_officer"
                            error={errors.privacy_officer}
                        >
                            <Input {...text('privacy_officer')} />
                        </FormField>
                        <FormField
                            label="Correo para solicitudes ARCO"
                            htmlFor="privacy_email"
                            error={errors.privacy_email}
                        >
                            <Input type="email" {...text('privacy_email')} />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Recibos y folios</CardTitle>
                        <CardDescription>
                            El sistema emite un recibo simple; el centro emite
                            aparte sus recibos fiscales si aplica.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField
                            label="Folio inicial de recibos"
                            htmlFor="receipt_start_folio"
                            error={errors.receipt_start_folio}
                        >
                            <Input
                                type="number"
                                min={1}
                                {...text('receipt_start_folio')}
                            />
                        </FormField>
                        <FormField
                            label="Leyenda en el recibo"
                            htmlFor="receipt_legend"
                            className="md:col-span-2"
                            error={errors.receipt_legend}
                        >
                            <Textarea
                                id="receipt_legend"
                                value={data.receipt_legend}
                                onChange={(e) =>
                                    setData('receipt_legend', e.target.value)
                                }
                                placeholder="El recibo simple no es un comprobante fiscal ni deducible de impuestos."
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Costos que paga la familia</CardTitle>
                        <CardDescription>
                            Precio por defecto de cada servicio. Al realizarse
                            se genera el cargo al residente; Administrativo
                            puede ajustarlo. Vacío o en 0 no se cobra.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-3">
                        <FormField
                            label="Valoración médica de ingreso"
                            htmlFor="price_medical_assessment"
                            error={errors.price_medical_assessment}
                        >
                            <Input
                                type="number"
                                min={0}
                                step="0.01"
                                placeholder="$0.00"
                                {...text('price_medical_assessment')}
                            />
                        </FormField>
                        <FormField
                            label="Consulta médica de seguimiento"
                            htmlFor="price_medical_followup"
                            error={errors.price_medical_followup}
                        >
                            <Input
                                type="number"
                                min={0}
                                step="0.01"
                                placeholder="$0.00"
                                {...text('price_medical_followup')}
                            />
                        </FormField>
                        <FormField
                            label="Examen toxicológico"
                            htmlFor="price_toxicology"
                            error={errors.price_toxicology}
                        >
                            <Input
                                type="number"
                                min={0}
                                step="0.01"
                                placeholder="$0.00"
                                {...text('price_toxicology')}
                            />
                        </FormField>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Capacidad y módulos</CardTitle>
                        <CardDescription>
                            Activa solo lo que usa tu centro. Se puede cambiar
                            después.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <FormField
                            label="Camas disponibles"
                            htmlFor="beds_total"
                            className="max-w-40"
                            error={errors.beds_total}
                        >
                            <Input
                                type="number"
                                min={0}
                                {...text('beds_total')}
                            />
                        </FormField>
                        <div className="grid gap-3 md:grid-cols-2">
                            {Object.entries(moduleLabels).map(
                                ([key, label]) => (
                                    <label
                                        key={key}
                                        className="flex items-start gap-3 rounded-lg border p-3"
                                    >
                                        <Checkbox
                                            className="mt-0.5"
                                            checked={data.modules[key] ?? false}
                                            onCheckedChange={(v) =>
                                                setData('modules', {
                                                    ...data.modules,
                                                    [key]: v === true,
                                                })
                                            }
                                        />
                                        <span>
                                            <span className="block text-sm font-medium">
                                                {label}
                                            </span>
                                            <span className="block text-xs text-muted-foreground">
                                                {moduleDescriptions[key]}
                                            </span>
                                        </span>
                                    </label>
                                ),
                            )}
                        </div>
                    </CardContent>
                </Card>

                <div className="flex justify-end gap-2">
                    <Button type="submit" disabled={processing}>
                        Guardar configuración
                    </Button>
                </div>
            </form>
        </>
    );
}

ConfiguracionEdit.layout = {
    breadcrumbs: [{ title: 'Configuración', href: '/configuracion' }],
};
