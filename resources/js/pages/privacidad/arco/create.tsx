import { Head, Link, useForm } from '@inertiajs/react';
import { Info } from 'lucide-react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import PageHeader from '@/components/page-header';
import type { Option } from '@/components/privacidad/types';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';

export default function ArcoCreate({
    rights,
    holderTypes,
    channels,
    residents,
    users,
    today,
    deadlineDays,
}: {
    rights: Option[];
    holderTypes: Option[];
    channels: Option[];
    residents: { id: number; label: string }[];
    users: { id: number; name: string }[];
    today: string;
    deadlineDays: number;
}) {
    const form = useForm({
        right: rights[0]?.value ?? '',
        holder_type: residents.length > 0 ? 'resident' : 'other',
        resident_id: '',
        holder_name: '',
        channel: channels[0]?.value ?? '',
        received_on: today,
        assigned_to: '',
        description: '',
        identity_verified: false,
    });

    const isResident = form.data.holder_type === 'resident';

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((data) => ({
            ...data,
            resident_id: isResident ? data.resident_id : '',
            holder_name: isResident ? '' : data.holder_name,
        }));
        form.post('/privacidad/arco');
    };

    return (
        <>
            <Head title="Nueva solicitud ARCO" />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    title="Nueva solicitud ARCO"
                    description="Registra una solicitud de acceso, rectificación, cancelación u oposición, o la revocación de un consentimiento."
                />

                <Card className="max-w-3xl">
                    <CardHeader>
                        <CardTitle>Datos de la solicitud</CardTitle>
                    </CardHeader>
                    <CardContent className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Derecho que ejerce"
                            htmlFor="right"
                            required
                            error={form.errors.right}
                        >
                            <NativeSelect
                                id="right"
                                value={form.data.right}
                                onChange={(e) =>
                                    form.setData('right', e.target.value)
                                }
                            >
                                {rights.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>

                        <FormField
                            label="Tipo de titular"
                            htmlFor="holder_type"
                            required
                            error={form.errors.holder_type}
                        >
                            <NativeSelect
                                id="holder_type"
                                value={form.data.holder_type}
                                onChange={(e) =>
                                    form.setData('holder_type', e.target.value)
                                }
                            >
                                {holderTypes.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>

                        {isResident ? (
                            <FormField
                                label="Titular de los datos"
                                htmlFor="resident_id"
                                required
                                className="md:col-span-2"
                                error={form.errors.resident_id}
                            >
                                <NativeSelect
                                    id="resident_id"
                                    value={form.data.resident_id}
                                    onChange={(e) =>
                                        form.setData(
                                            'resident_id',
                                            e.target.value,
                                        )
                                    }
                                >
                                    <option value="">Elige un residente</option>
                                    {residents.map((r) => (
                                        <option key={r.id} value={r.id}>
                                            {r.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        ) : (
                            <FormField
                                label="Nombre del titular"
                                htmlFor="holder_name"
                                required
                                className="md:col-span-2"
                                error={form.errors.holder_name}
                            >
                                <Input
                                    id="holder_name"
                                    value={form.data.holder_name}
                                    onChange={(e) =>
                                        form.setData(
                                            'holder_name',
                                            e.target.value,
                                        )
                                    }
                                />
                            </FormField>
                        )}

                        <FormField
                            label="Medio de recepción"
                            htmlFor="channel"
                            required
                            error={form.errors.channel}
                        >
                            <NativeSelect
                                id="channel"
                                value={form.data.channel}
                                onChange={(e) =>
                                    form.setData('channel', e.target.value)
                                }
                            >
                                {channels.map((o) => (
                                    <option key={o.value} value={o.value}>
                                        {o.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>

                        <FormField
                            label="Fecha de recepción"
                            htmlFor="received_on"
                            required
                            error={form.errors.received_on}
                        >
                            <Input
                                id="received_on"
                                type="date"
                                max={today}
                                value={form.data.received_on}
                                onChange={(e) =>
                                    form.setData('received_on', e.target.value)
                                }
                            />
                        </FormField>

                        <FormField
                            label="Responsable de atenderla"
                            htmlFor="assigned_to"
                            required
                            className="md:col-span-2"
                            error={form.errors.assigned_to}
                        >
                            <NativeSelect
                                id="assigned_to"
                                value={form.data.assigned_to}
                                onChange={(e) =>
                                    form.setData('assigned_to', e.target.value)
                                }
                            >
                                <option value="">Elige a una persona</option>
                                {users.map((u) => (
                                    <option key={u.id} value={u.id}>
                                        {u.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>

                        <FormField
                            label="Descripción de lo que solicita"
                            htmlFor="description"
                            required
                            className="md:col-span-2"
                            hint="Describe lo que solicita la persona."
                            error={form.errors.description}
                        >
                            <Textarea
                                id="description"
                                rows={4}
                                value={form.data.description}
                                onChange={(e) =>
                                    form.setData('description', e.target.value)
                                }
                            />
                        </FormField>

                        <div className="grid gap-1 md:col-span-2">
                            <label className="flex items-start gap-3 rounded-lg border p-3 text-sm">
                                <Checkbox
                                    className="mt-0.5"
                                    checked={form.data.identity_verified}
                                    onCheckedChange={(v) =>
                                        form.setData(
                                            'identity_verified',
                                            v === true,
                                        )
                                    }
                                />
                                <span>
                                    Se verificó la identidad del titular o de su
                                    representante legal con una identificación
                                    oficial.
                                    <span className="text-red-600"> *</span>
                                </span>
                            </label>
                            <InputError
                                message={form.errors.identity_verified}
                            />
                        </div>

                        <p className="flex gap-2 text-sm text-muted-foreground md:col-span-2">
                            <Info className="mt-0.5 size-4 shrink-0" />
                            La fecha límite de respuesta se calcula con los
                            plazos que fija la ley ({deadlineDays} días hábiles
                            después de la recepción), y el sistema avisa antes
                            de que venza.
                        </p>
                    </CardContent>
                </Card>

                <div className="flex max-w-3xl justify-end gap-2">
                    <Button variant="outline" asChild>
                        <Link href="/privacidad">Cancelar</Link>
                    </Button>
                    <Button type="submit" disabled={form.processing}>
                        Registrar solicitud
                    </Button>
                </div>
            </form>
        </>
    );
}

ArcoCreate.layout = {
    breadcrumbs: [
        { title: 'Privacidad y datos', href: '/privacidad' },
        { title: 'Nueva solicitud ARCO', href: '/privacidad/arco/nueva' },
    ],
};
