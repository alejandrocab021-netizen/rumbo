import { Head, Link, router } from '@inertiajs/react';
import { Download, FileText, Plus, ScrollText } from 'lucide-react';
import { useState } from 'react';
import EmptyState from '@/components/empty-state';
import PageHeader from '@/components/page-header';
import ArcoDue from '@/components/privacidad/arco-due';
import ArcoStatusBadge from '@/components/privacidad/arco-status-badge';
import AuditLogList from '@/components/privacidad/audit-log-list';
import type { ArcoRow, AuditRow } from '@/components/privacidad/types';
import StatCard from '@/components/stat-card';
import StatusBadge from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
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
import { useCan } from '@/lib/permissions';

type Props = {
    notice: { id: number; version: string; published_at: string | null } | null;
    consents: { compliant: number; active: number };
    missingConsents: {
        id: number;
        folio: string;
        name: string;
        missing: string[];
    }[];
    arco: { open: number; due_soon: number };
    requests: ArcoRow[];
    logs: AuditRow[];
    measures: {
        two_factor: { enabled: number; total: number; percent: number };
        processor_contract_signed: boolean;
        legal_review_done: boolean;
    };
    residents: { id: number; label: string }[];
};

export default function PrivacidadIndex({
    notice,
    consents,
    missingConsents,
    arco,
    requests,
    logs,
    measures,
    residents,
}: Props) {
    const canManage = useCan('privacy.manage');
    const [residentId, setResidentId] = useState('');
    const pending = consents.active - consents.compliant;

    const toggleMeasure = (
        field: 'processor_contract_signed' | 'legal_review_done',
        value: boolean,
    ) => {
        router.put(
            '/privacidad/medidas',
            {
                processor_contract_signed: measures.processor_contract_signed,
                legal_review_done: measures.legal_review_done,
                [field]: value,
            },
            { preserveScroll: true },
        );
    };

    const consentFormUrl = `/privacidad/consentimiento/formato${residentId ? `?resident_id=${residentId}` : ''}`;

    return (
        <>
            <Head title="Privacidad y datos" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Cumplimiento de la ley de datos personales"
                    title="Privacidad y datos"
                    actions={
                        canManage && (
                            <Button asChild>
                                <Link href="/privacidad/arco/nueva">
                                    <Plus /> Nueva solicitud ARCO
                                </Link>
                            </Button>
                        )
                    }
                />

                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                    <StatCard
                        label="Aviso de privacidad vigente"
                        value={notice?.version ?? 'Sin publicar'}
                        detail={
                            notice
                                ? `Publicado el ${formatDate(notice.published_at)}`
                                : 'Publica una versión del aviso'
                        }
                    />
                    <StatCard
                        label="Consentimientos al día"
                        value={`${consents.compliant} de ${consents.active}`}
                        detail={
                            consents.active === 0
                                ? 'Sin residentes activos'
                                : pending === 0
                                  ? 'Todos los residentes activos firmaron'
                                  : `${pending} ${pending === 1 ? 'residente' : 'residentes'} sin firma completa`
                        }
                    />
                    <StatCard
                        label="Solicitudes ARCO abiertas"
                        value={arco.open}
                        detail={
                            arco.due_soon > 0
                                ? `${arco.due_soon} ${arco.due_soon === 1 ? 'vence' : 'vencen'} en 3 días o menos`
                                : 'Ninguna por vencer'
                        }
                    />
                    <StatCard
                        label="Último respaldo"
                        value="Sin configurar"
                        detail="El respaldo automático aún no está activo"
                    />
                </div>

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="flex flex-col gap-6 lg:col-span-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Solicitudes ARCO</CardTitle>
                                <CardDescription>
                                    Solicitudes de acceso, rectificación,
                                    cancelación y oposición, y revocaciones del
                                    consentimiento.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {requests.length === 0 ? (
                                    <EmptyState
                                        title="Sin solicitudes registradas"
                                        description="Cuando una persona ejerza sus derechos ARCO, regístrala aquí para llevar el plazo de respuesta."
                                    />
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Folio</TableHead>
                                                <TableHead>Tipo</TableHead>
                                                <TableHead>Titular</TableHead>
                                                <TableHead>Vence</TableHead>
                                                <TableHead>Estatus</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {requests.map((r) => (
                                                <TableRow key={r.id}>
                                                    <TableCell className="font-medium">
                                                        <Link
                                                            href={`/privacidad/arco/${r.id}`}
                                                            className="hover:underline"
                                                        >
                                                            {r.folio}
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell>
                                                        {r.right_label}
                                                    </TableCell>
                                                    <TableCell>
                                                        {r.holder}
                                                    </TableCell>
                                                    <TableCell>
                                                        <ArcoDue
                                                            dueOn={r.due_on}
                                                            daysLeft={
                                                                r.days_left
                                                            }
                                                            open={r.open}
                                                        />
                                                    </TableCell>
                                                    <TableCell>
                                                        <ArcoStatusBadge
                                                            status={r.status}
                                                            label={
                                                                r.status_label
                                                            }
                                                        />
                                                    </TableCell>
                                                </TableRow>
                                            ))}
                                        </TableBody>
                                    </Table>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader className="flex flex-row items-start justify-between gap-4">
                                <div className="space-y-1.5">
                                    <CardTitle>Bitácora de accesos</CardTitle>
                                    <CardDescription>
                                        Quién consultó, exportó o cambió
                                        información.
                                    </CardDescription>
                                </div>
                                <Button variant="outline" size="sm" asChild>
                                    <Link href="/privacidad/bitacora">
                                        <ScrollText /> Ver bitácora completa
                                    </Link>
                                </Button>
                            </CardHeader>
                            <CardContent>
                                <AuditLogList logs={logs} />
                            </CardContent>
                        </Card>

                        {missingConsents.length > 0 && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Residentes sin consentimientos completos
                                    </CardTitle>
                                    <CardDescription>
                                        Faltan los consentimientos obligatorios
                                        del ingreso.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <ul className="divide-y text-sm">
                                        {missingConsents.map((r) => (
                                            <li
                                                key={r.id}
                                                className="flex flex-wrap justify-between gap-2 py-2"
                                            >
                                                <span>
                                                    <span className="font-medium">
                                                        {r.folio}
                                                    </span>{' '}
                                                    · {r.name}
                                                </span>
                                                <span className="text-muted-foreground">
                                                    Falta:{' '}
                                                    {r.missing.join(', ')}
                                                </span>
                                            </li>
                                        ))}
                                    </ul>
                                </CardContent>
                            </Card>
                        )}
                    </div>

                    <div className="flex flex-col gap-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Aviso de privacidad</CardTitle>
                                <CardDescription>
                                    {notice
                                        ? `Versión ${notice.version} para residentes y familiares. Distingue finalidades necesarias y voluntarias, e identifica los datos sensibles de salud.`
                                        : 'Aún no hay una versión publicada.'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="flex flex-col gap-3">
                                <Button variant="outline" asChild>
                                    <Link href="/privacidad/aviso">
                                        <FileText />
                                        {canManage
                                            ? 'Ver y editar el aviso'
                                            : 'Ver el aviso'}
                                    </Link>
                                </Button>
                                <div className="grid gap-2 border-t pt-3">
                                    <label
                                        htmlFor="consent_resident"
                                        className="text-sm font-medium"
                                    >
                                        Formato de consentimiento para firmar
                                    </label>
                                    <NativeSelect
                                        id="consent_resident"
                                        value={residentId}
                                        onChange={(e) =>
                                            setResidentId(e.target.value)
                                        }
                                    >
                                        <option value="">
                                            En blanco (sin prellenar)
                                        </option>
                                        {residents.map((r) => (
                                            <option key={r.id} value={r.id}>
                                                {r.label}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                    <Button variant="outline" asChild>
                                        <a href={consentFormUrl}>
                                            <Download /> Descargar formato (PDF)
                                        </a>
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Medidas de seguridad</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <ul className="divide-y text-sm">
                                    <li className="flex items-center justify-between gap-3 py-2.5">
                                        <span>
                                            Verificación en dos pasos
                                            <span className="block text-xs text-muted-foreground">
                                                {
                                                    measures.two_factor.enabled
                                                } de{' '}
                                                {measures.two_factor.total}{' '}
                                                cuentas del centro
                                            </span>
                                        </span>
                                        <StatusBadge
                                            tone={
                                                measures.two_factor.percent ===
                                                100
                                                    ? 'success'
                                                    : 'warning'
                                            }
                                        >
                                            {measures.two_factor.percent}%
                                            activa
                                        </StatusBadge>
                                    </li>
                                    <li className="flex items-center justify-between gap-3 py-2.5">
                                        <span>Cifrado de datos clínicos</span>
                                        <StatusBadge tone="success">
                                            Activo
                                        </StatusBadge>
                                    </li>
                                    <li className="flex items-center justify-between gap-3 py-2.5">
                                        <span>Respaldo diario</span>
                                        <StatusBadge tone="warning">
                                            Pendiente de configurar
                                        </StatusBadge>
                                    </li>
                                    <MeasureToggle
                                        label="Contrato de encargo firmado"
                                        checked={
                                            measures.processor_contract_signed
                                        }
                                        editable={canManage}
                                        onChange={(v) =>
                                            toggleMeasure(
                                                'processor_contract_signed',
                                                v,
                                            )
                                        }
                                    />
                                    <MeasureToggle
                                        label="Revisión legal del aviso"
                                        checked={measures.legal_review_done}
                                        editable={canManage}
                                        onChange={(v) =>
                                            toggleMeasure(
                                                'legal_review_done',
                                                v,
                                            )
                                        }
                                    />
                                </ul>
                            </CardContent>
                        </Card>
                    </div>
                </div>
            </div>
        </>
    );
}

function MeasureToggle({
    label,
    checked,
    editable,
    onChange,
}: {
    label: string;
    checked: boolean;
    editable: boolean;
    onChange: (value: boolean) => void;
}) {
    return (
        <li className="flex items-center justify-between gap-3 py-2.5">
            {editable ? (
                <label className="flex items-center gap-2">
                    <Checkbox
                        checked={checked}
                        onCheckedChange={(v) => onChange(v === true)}
                    />
                    {label}
                </label>
            ) : (
                <span>{label}</span>
            )}
            <StatusBadge tone={checked ? 'success' : 'warning'}>
                {checked ? 'Listo' : 'Pendiente'}
            </StatusBadge>
        </li>
    );
}

PrivacidadIndex.layout = {
    breadcrumbs: [{ title: 'Privacidad y datos', href: '/privacidad' }],
};
