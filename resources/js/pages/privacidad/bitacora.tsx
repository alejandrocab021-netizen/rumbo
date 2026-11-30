import { Head, Link, router } from "@inertiajs/react";
import { Download } from "lucide-react";
import type { FormEvent } from "react";
import { useState } from "react";
import EmptyState from "@/components/empty-state";
import FormField from "@/components/form-field";
import PageHeader from "@/components/page-header";
import { auditTime } from "@/components/privacidad/audit-time";
import type { AuditRow, Option } from "@/components/privacidad/types";
import StatusBadge from "@/components/status-badge";
import { Button } from "@/components/ui/button";
import { Card, CardContent } from "@/components/ui/card";
import { Input } from "@/components/ui/input";
import { NativeSelect } from "@/components/ui/native-select";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDateTime } from "@/lib/format";
import { useCan } from "@/lib/permissions";

type Filters = {
    user: string | null;
    action: string | null;
    from: string | null;
    to: string | null;
};

type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
    prev_page_url: string | null;
    next_page_url: string | null;
};

export default function Bitacora({
    logs,
    filters,
    users,
    actions,
}: {
    logs: Paginated<AuditRow>;
    filters: Filters;
    users: { id: number; name: string }[];
    actions: Option[];
}) {
    const canExport = useCan("privacy.manage");
    const [form, setForm] = useState({
        user: filters.user ?? "",
        action: filters.action ?? "",
        from: filters.from ?? "",
        to: filters.to ?? "",
    });

    const params = Object.fromEntries(
        Object.entries(form).filter(([, v]) => v !== ""),
    );

    const submit = (e: FormEvent) => {
        e.preventDefault();
        router.get("/privacidad/bitacora", params, { preserveState: true });
    };

    const clear = () => {
        setForm({ user: "", action: "", from: "", to: "" });
        router.get("/privacidad/bitacora");
    };

    const exportUrl = `/privacidad/bitacora/exportar?${new URLSearchParams(
        Object.fromEntries(
            Object.entries(filters).filter(([, v]) => v) as [string, string][],
        ),
    ).toString()}`;

    return (
        <>
            <Head title="Bitácora de accesos" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Privacidad y datos"
                    title="Bitácora de accesos"
                    description="Registro de solo lectura de consultas de expedientes, exportaciones, firmas y cambios importantes. Nadie puede modificarlo ni borrarlo."
                    actions={
                        canExport && (
                            <Button variant="outline" asChild>
                                <a href={exportUrl}>
                                    <Download /> Exportar CSV
                                </a>
                            </Button>
                        )
                    }
                />

                <Card>
                    <CardContent>
                        <form
                            onSubmit={submit}
                            className="grid items-end gap-4 md:grid-cols-5"
                        >
                            <FormField label="Usuario" htmlFor="f_user">
                                <NativeSelect
                                    id="f_user"
                                    value={form.user}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            user: e.target.value,
                                        })
                                    }
                                >
                                    <option value="">Todos</option>
                                    {users.map((u) => (
                                        <option key={u.id} value={u.id}>
                                            {u.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            <FormField label="Acción" htmlFor="f_action">
                                <NativeSelect
                                    id="f_action"
                                    value={form.action}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            action: e.target.value,
                                        })
                                    }
                                >
                                    <option value="">Todas</option>
                                    {actions.map((a) => (
                                        <option key={a.value} value={a.value}>
                                            {a.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                            <FormField label="Desde" htmlFor="f_from">
                                <Input
                                    id="f_from"
                                    type="date"
                                    value={form.from}
                                    onChange={(e) =>
                                        setForm({
                                            ...form,
                                            from: e.target.value,
                                        })
                                    }
                                />
                            </FormField>
                            <FormField label="Hasta" htmlFor="f_to">
                                <Input
                                    id="f_to"
                                    type="date"
                                    value={form.to}
                                    onChange={(e) =>
                                        setForm({ ...form, to: e.target.value })
                                    }
                                />
                            </FormField>
                            <div className="flex gap-2">
                                <Button type="submit">Filtrar</Button>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={clear}
                                >
                                    Limpiar
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent>
                        {logs.data.length === 0 ? (
                            <EmptyState
                                title="Sin registros"
                                description="No hay movimientos en la bitácora con estos filtros."
                            />
                        ) : (
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead className="w-40">
                                            Fecha
                                        </TableHead>
                                        <TableHead>Movimiento</TableHead>
                                        <TableHead className="w-44">
                                            Acción
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {logs.data.map((log) => (
                                        <TableRow key={log.id}>
                                            <TableCell
                                                className="text-muted-foreground tabular-nums"
                                                title={formatDateTime(
                                                    log.created_at,
                                                )}
                                            >
                                                {auditTime(log.created_at)}
                                            </TableCell>
                                            <TableCell className="whitespace-normal">
                                                <span className="font-medium">
                                                    {log.user}
                                                </span>{" "}
                                                {log.description}
                                            </TableCell>
                                            <TableCell>
                                                <StatusBadge>
                                                    {log.action_label}
                                                </StatusBadge>
                                            </TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        )}

                        {logs.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between text-sm text-muted-foreground">
                                <span>
                                    {logs.from}–{logs.to} de {logs.total}{" "}
                                    registros
                                </span>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={!logs.prev_page_url}
                                        asChild={!!logs.prev_page_url}
                                    >
                                        {logs.prev_page_url ? (
                                            <Link
                                                href={logs.prev_page_url}
                                                preserveScroll
                                            >
                                                Anterior
                                            </Link>
                                        ) : (
                                            <span>Anterior</span>
                                        )}
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={!logs.next_page_url}
                                        asChild={!!logs.next_page_url}
                                    >
                                        {logs.next_page_url ? (
                                            <Link
                                                href={logs.next_page_url}
                                                preserveScroll
                                            >
                                                Siguiente
                                            </Link>
                                        ) : (
                                            <span>Siguiente</span>
                                        )}
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

Bitacora.layout = {
    breadcrumbs: [
        { title: "Privacidad y datos", href: "/privacidad" },
        { title: "Bitácora", href: "/privacidad/bitacora" },
    ],
};
