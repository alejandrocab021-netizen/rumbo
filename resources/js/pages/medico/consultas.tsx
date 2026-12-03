import { Head, Link, router } from '@inertiajs/react';
import { Stethoscope } from 'lucide-react';
import type { FormEvent } from 'react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDate } from '@/lib/format';

type Props = {
    patients: { value: number; label: string }[];
    sessions: {
        id: number;
        resident_id: number;
        resident: string;
        date: string;
        type_label: string;
        attendance: string;
        attendance_label: string;
        diagnosis: string | null;
    }[];
};

/** Registrar una consulta médica y ver las consultas y valoraciones que ha registrado el médico. */
export default function MedicoConsultas({ patients, sessions }: Props) {
    const [patient, setPatient] = useState('');
    const [type, setType] = useState('consulta_medica');

    const submit = (e: FormEvent) => {
        e.preventDefault();
        if (patient) {
            router.visit(`/residentes/${patient}/sesiones/nueva?tipo=${type}`);
        }
    };

    return (
        <>
            <Head title="Consultas médicas" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Atención médica"
                    title="Consultas médicas"
                    description="Registra una consulta o valoración y revisa las que has hecho."
                />

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Registrar consulta
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {patients.length === 0 ? (
                            <p className="text-sm text-muted-foreground">
                                Aún no tienes pacientes asignados.
                            </p>
                        ) : (
                            <form
                                onSubmit={submit}
                                className="flex flex-col gap-3 sm:flex-row sm:items-end"
                            >
                                <label className="grid flex-1 gap-1.5 text-sm font-medium">
                                    Paciente
                                    <NativeSelect
                                        value={patient}
                                        onChange={(e) =>
                                            setPatient(e.target.value)
                                        }
                                    >
                                        <option value="">
                                            Elige un paciente…
                                        </option>
                                        {patients.map((o) => (
                                            <option
                                                key={o.value}
                                                value={o.value}
                                            >
                                                {o.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                </label>
                                <label className="grid gap-1.5 text-sm font-medium sm:w-56">
                                    Tipo
                                    <NativeSelect
                                        value={type}
                                        onChange={(e) =>
                                            setType(e.target.value)
                                        }
                                    >
                                        <option value="consulta_medica">
                                            Consulta médica
                                        </option>
                                        <option value="valoracion_medica">
                                            Valoración médica
                                        </option>
                                    </NativeSelect>
                                </label>
                                <Button type="submit" disabled={!patient}>
                                    <Stethoscope /> Registrar
                                </Button>
                            </form>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle className="text-base">
                            Mis consultas y valoraciones
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        {sessions.length === 0 ? (
                            <EmptyState title="Aún no has registrado consultas médicas" />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Fecha</TableHead>
                                        <TableHead>Residente</TableHead>
                                        <TableHead>Tipo</TableHead>
                                        <TableHead>Diagnóstico</TableHead>
                                        <TableHead />
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {sessions.map((s) => (
                                        <TableRow key={s.id}>
                                            <TableCell className="whitespace-nowrap">
                                                {formatDate(s.date, {
                                                    day: 'numeric',
                                                    month: 'short',
                                                })}
                                            </TableCell>
                                            <TableCell>
                                                <Link
                                                    href={`/residentes/${s.resident_id}?tab=medico`}
                                                    className="font-medium hover:underline"
                                                >
                                                    {s.resident}
                                                </Link>
                                            </TableCell>
                                            <TableCell>
                                                {s.type_label}
                                                {s.attendance !== 'asistio' && (
                                                    <StatusBadge
                                                        tone="warning"
                                                        className="ml-2"
                                                    >
                                                        {s.attendance_label}
                                                    </StatusBadge>
                                                )}
                                            </TableCell>
                                            <TableCell className="max-w-xs truncate">
                                                {s.diagnosis ?? '—'}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <Link
                                                    href={`/residentes/${s.resident_id}/sesiones/${s.id}`}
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
            </div>
        </>
    );
}

MedicoConsultas.layout = {
    breadcrumbs: [
        { title: 'Atención médica', href: '/medico/pacientes' },
        { title: 'Consultas', href: '#' },
    ],
};
