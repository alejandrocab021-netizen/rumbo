import { Head, useForm } from "@inertiajs/react";
import type { FormEvent, ReactNode } from "react";
import FormField from "@/components/form-field";
import PageHeader from "@/components/page-header";
import ArcoStatusBadge from "@/components/privacidad/arco-status-badge";
import AuditLogList from "@/components/privacidad/audit-log-list";
import type { ArcoRow, AuditRow, Option } from "@/components/privacidad/types";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import { Textarea } from "@/components/ui/textarea";
import { formatDate, formatDateTime } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type ArcoDetail = ArcoRow & {
    holder_type: string;
    holder_type_label: string;
    resident_id: number | null;
    channel_label: string;
    assignee: string | null;
    creator: string | null;
    description: string;
    identity_verified: boolean;
    response: string | null;
    responded_on: string | null;
    revoked_consent_type: string | null;
    consent_revoked_at: string | null;
    created_at: string | null;
};

type ConsentRow = {
    id: number;
    type: string;
    type_label: string;
    granted: boolean;
    granted_at: string | null;
    revoked_at: string | null;
};

export default function ArcoShow({
    request,
    consents,
    consentTypes,
    statuses,
    history,
}: {
    request: ArcoDetail;
    consents: ConsentRow[];
    consentTypes: Option[];
    statuses: Option[];
    history: AuditRow[];
}) {
    const canManage = useCan("privacy.manage");
    const today = new Date().toLocaleDateString("en-CA");

    const statusForm = useForm({
        status: request.status,
        response: request.response ?? "",
        responded_on: request.responded_on ?? "",
    });

    const closing = ["attended", "rejected"].includes(statusForm.data.status);

    const saveStatus = (e: FormEvent) => {
        e.preventDefault();
        statusForm.put(`/privacidad/arco/${request.id}`, {
            preserveScroll: true,
        });
    };

    const activeTypes = consentTypes.filter((t) =>
        consents.some((c) => c.type === t.value && c.granted && !c.revoked_at),
    );

    const revokeForm = useForm({ type: activeTypes[0]?.value ?? "" });

    const revoke = (e: FormEvent) => {
        e.preventDefault();
        const label =
            consentTypes.find((t) => t.value === revokeForm.data.type)?.label ??
            "";

        if (
            window.confirm(
                `¿Marcar como revocado el consentimiento «${label}»? Quedará registrado en la bitácora.`,
            )
        ) {
            revokeForm.post(
                `/privacidad/arco/${request.id}/revocar-consentimiento`,
                {
                    preserveScroll: true,
                },
            );
        }
    };

    const isRevocation =
        request.right === "revocation" && request.resident_id !== null;

    return (
        <>
            <Head title={`Solicitud ${request.folio}`} />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Solicitud ARCO"
                    title={`${request.folio} · ${request.right_label}`}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            <ArcoStatusBadge
                                status={request.status}
                                label={request.status_label}
                            />
                            {request.open && (
                                <span
                                    className={
                                        request.days_left < 0
                                            ? "font-medium text-red-700"
                                            : request.days_left <= 3
                                              ? "font-medium text-amber-700"
                                              : ""
                                    }
                                >
                                    Fecha límite {formatDate(request.due_on)} (
                                    {request.due_label})
                                </span>
                            )}
                        </span>
                    }
                />

                <div className="grid gap-6 lg:grid-cols-3">
                    <div className="flex flex-col gap-6 lg:col-span-2">
                        <Card>
                            <CardHeader>
                                <CardTitle>Datos de la solicitud</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <dl className="grid gap-4 text-sm sm:grid-cols-2">
                                    <Item label="Titular">
                                        {request.holder}{" "}
                                        <span className="text-muted-foreground">
                                            ({request.holder_type_label})
                                        </span>
                                    </Item>
                                    <Item label="Medio de recepción">
                                        {request.channel_label}
                                    </Item>
                                    <Item label="Fecha de recepción">
                                        {formatDate(request.received_on)}
                                    </Item>
                                    <Item label="Fecha límite de respuesta">
                                        {formatDate(request.due_on)}
                                    </Item>
                                    <Item label="Responsable de atenderla">
                                        {request.assignee ?? "—"}
                                    </Item>
                                    <Item label="Identidad verificada">
                                        {request.identity_verified
                                            ? "Sí"
                                            : "No"}
                                    </Item>
                                    <Item
                                        label="Descripción"
                                        className="sm:col-span-2"
                                    >
                                        <p className="whitespace-pre-line">
                                            {request.description}
                                        </p>
                                    </Item>
                                    {request.response && (
                                        <Item
                                            label={`Respuesta${request.responded_on ? ` (${formatDate(request.responded_on)})` : ""}`}
                                            className="sm:col-span-2"
                                        >
                                            <p className="whitespace-pre-line">
                                                {request.response}
                                            </p>
                                        </Item>
                                    )}
                                    <Item
                                        label="Registrada por"
                                        className="sm:col-span-2"
                                    >
                                        {request.creator ?? "—"} ·{" "}
                                        {formatDateTime(request.created_at)}
                                    </Item>
                                </dl>
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Historial</CardTitle>
                            </CardHeader>
                            <CardContent>
                                <AuditLogList logs={history} />
                            </CardContent>
                        </Card>
                    </div>

                    <div className="flex flex-col gap-6">
                        {canManage && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Estatus y respuesta</CardTitle>
                                    <CardDescription>
                                        Al marcarla como atendida o improcedente
                                        registra la respuesta comunicada al
                                        titular.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <form
                                        onSubmit={saveStatus}
                                        className="grid gap-4"
                                    >
                                        <FormField
                                            label="Estatus"
                                            htmlFor="status"
                                            required
                                            error={statusForm.errors.status}
                                        >
                                            <NativeSelect
                                                id="status"
                                                value={statusForm.data.status}
                                                onChange={(e) =>
                                                    statusForm.setData(
                                                        "status",
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {statuses.map((s) => (
                                                    <option
                                                        key={s.value}
                                                        value={s.value}
                                                    >
                                                        {s.label}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                        <FormField
                                            label="Respuesta"
                                            htmlFor="response"
                                            required={closing}
                                            error={statusForm.errors.response}
                                        >
                                            <Textarea
                                                id="response"
                                                rows={4}
                                                value={statusForm.data.response}
                                                onChange={(e) =>
                                                    statusForm.setData(
                                                        "response",
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            label="Fecha de respuesta"
                                            htmlFor="responded_on"
                                            required={closing}
                                            error={
                                                statusForm.errors.responded_on
                                            }
                                        >
                                            <Input
                                                id="responded_on"
                                                type="date"
                                                max={today}
                                                value={
                                                    statusForm.data.responded_on
                                                }
                                                onChange={(e) =>
                                                    statusForm.setData(
                                                        "responded_on",
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <Button
                                            type="submit"
                                            disabled={statusForm.processing}
                                        >
                                            Guardar
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>
                        )}

                        {request.resident_id !== null && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>
                                        Consentimientos del titular
                                    </CardTitle>
                                </CardHeader>
                                <CardContent className="grid gap-4">
                                    {consents.length === 0 ? (
                                        <p className="text-sm text-muted-foreground">
                                            Sin consentimientos registrados.
                                        </p>
                                    ) : (
                                        <ul className="divide-y text-sm">
                                            {consents.map((c) => (
                                                <li
                                                    key={c.id}
                                                    className="flex items-center justify-between gap-3 py-2"
                                                >
                                                    <span>{c.type_label}</span>
                                                    {c.revoked_at ? (
                                                        <StatusBadge tone="danger">
                                                            Revocado{" "}
                                                            {formatDate(
                                                                c.revoked_at,
                                                            )}
                                                        </StatusBadge>
                                                    ) : c.granted ? (
                                                        <StatusBadge tone="success">
                                                            Otorgado
                                                        </StatusBadge>
                                                    ) : (
                                                        <StatusBadge>
                                                            No otorgado
                                                        </StatusBadge>
                                                    )}
                                                </li>
                                            ))}
                                        </ul>
                                    )}

                                    {isRevocation &&
                                        canManage &&
                                        activeTypes.length > 0 && (
                                            <form
                                                onSubmit={revoke}
                                                className="grid gap-3 border-t pt-4"
                                            >
                                                <FormField
                                                    label="Consentimiento que revoca"
                                                    htmlFor="type"
                                                    error={
                                                        revokeForm.errors.type
                                                    }
                                                >
                                                    <NativeSelect
                                                        id="type"
                                                        value={
                                                            revokeForm.data.type
                                                        }
                                                        onChange={(e) =>
                                                            revokeForm.setData(
                                                                "type",
                                                                e.target.value,
                                                            )
                                                        }
                                                    >
                                                        {activeTypes.map(
                                                            (t) => (
                                                                <option
                                                                    key={
                                                                        t.value
                                                                    }
                                                                    value={
                                                                        t.value
                                                                    }
                                                                >
                                                                    {t.label}
                                                                </option>
                                                            ),
                                                        )}
                                                    </NativeSelect>
                                                </FormField>
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    disabled={
                                                        revokeForm.processing
                                                    }
                                                >
                                                    Marcar como revocado
                                                </Button>
                                            </form>
                                        )}
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}

function Item({
    label,
    className,
    children,
}: {
    label: string;
    className?: string;
    children: ReactNode;
}) {
    return (
        <div className={className}>
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5">{children}</dd>
        </div>
    );
}

ArcoShow.layout = {
    breadcrumbs: [
        { title: "Privacidad y datos", href: "/privacidad" },
        { title: "Solicitud ARCO", href: "#" },
    ],
};
