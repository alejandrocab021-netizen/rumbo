import { Head, Link, useForm } from "@inertiajs/react";
import { Download, ExternalLink, Plus } from "lucide-react";
import type { FormEvent } from "react";
import EmptyState from "@/components/empty-state";
import FormField from "@/components/form-field";
import PageHeader from "@/components/page-header";
import LegalReviewNotice from "@/components/privacidad/legal-review-notice";
import NoticeContent from "@/components/privacidad/notice-content";
import NoticeStatusBadge from "@/components/privacidad/notice-status-badge";
import type { NoticeSummary } from "@/components/privacidad/types";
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
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDate } from "@/lib/format";
import { useCan } from "@/lib/permissions";

export default function AvisoIndex({
    current,
    versions,
    suggestedVersion,
    publicUrl,
}: {
    current: (NoticeSummary & { html: string }) | null;
    versions: NoticeSummary[];
    suggestedVersion: string;
    publicUrl: string;
}) {
    const canManage = useCan("privacy.manage");
    const hasVersions = versions.length > 0;
    const form = useForm({
        version: suggestedVersion,
        source: hasVersions ? "previous" : "template",
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post("/privacidad/aviso");
    };

    return (
        <>
            <Head title="Aviso de privacidad" />
            <div className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Privacidad y datos"
                    title="Aviso de privacidad"
                    description="Versiones del aviso integral para residentes y familiares. La versión vigente se publica en la página pública del centro."
                    actions={
                        current && (
                            <>
                                <Button variant="outline" asChild>
                                    <a
                                        href={publicUrl}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        <ExternalLink /> Página pública
                                    </a>
                                </Button>
                                <Button variant="outline" asChild>
                                    <a
                                        href={`/privacidad/aviso/${current.id}/pdf`}
                                    >
                                        <Download /> PDF
                                    </a>
                                </Button>
                            </>
                        )
                    }
                />

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardHeader>
                            <CardTitle>
                                {current
                                    ? `Versión vigente ${current.version}`
                                    : "Sin aviso publicado"}
                            </CardTitle>
                            {current && (
                                <CardDescription>
                                    Publicado el{" "}
                                    {formatDate(current.published_at)}
                                </CardDescription>
                            )}
                        </CardHeader>
                        <CardContent>
                            {current ? (
                                <NoticeContent html={current.html} />
                            ) : (
                                <EmptyState
                                    title="Aún no hay un aviso vigente"
                                    description="Crea una versión desde la plantilla, revísala con un abogado y publícala."
                                />
                            )}
                        </CardContent>
                    </Card>

                    <div className="flex flex-col gap-6">
                        {canManage && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Nueva versión</CardTitle>
                                    <CardDescription>
                                        Se crea como borrador. La versión
                                        vigente no cambia hasta que publiques la
                                        nueva.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent>
                                    <form
                                        onSubmit={submit}
                                        className="grid gap-4"
                                    >
                                        <FormField
                                            label="Versión"
                                            htmlFor="version"
                                            required
                                            hint="Por ejemplo, 2026-2."
                                            error={form.errors.version}
                                        >
                                            <Input
                                                id="version"
                                                value={form.data.version}
                                                onChange={(e) =>
                                                    form.setData(
                                                        "version",
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                        <FormField
                                            label="Partir de"
                                            htmlFor="source"
                                            error={form.errors.source}
                                        >
                                            <NativeSelect
                                                id="source"
                                                value={form.data.source}
                                                onChange={(e) =>
                                                    form.setData(
                                                        "source",
                                                        e.target.value,
                                                    )
                                                }
                                            >
                                                {hasVersions && (
                                                    <option value="previous">
                                                        La versión anterior
                                                    </option>
                                                )}
                                                <option value="template">
                                                    La plantilla del sistema
                                                </option>
                                            </NativeSelect>
                                        </FormField>
                                        <Button
                                            type="submit"
                                            disabled={form.processing}
                                        >
                                            <Plus /> Crear borrador
                                        </Button>
                                    </form>
                                </CardContent>
                            </Card>
                        )}

                        <Card>
                            <CardHeader>
                                <CardTitle>Versiones</CardTitle>
                            </CardHeader>
                            <CardContent>
                                {versions.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Sin versiones.
                                    </p>
                                ) : (
                                    <Table>
                                        <TableHeader>
                                            <TableRow>
                                                <TableHead>Versión</TableHead>
                                                <TableHead>
                                                    Publicación
                                                </TableHead>
                                                <TableHead>Estatus</TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {versions.map((v) => (
                                                <TableRow key={v.id}>
                                                    <TableCell className="font-medium">
                                                        <Link
                                                            href={`/privacidad/aviso/${v.id}`}
                                                            className="hover:underline"
                                                        >
                                                            {v.version}
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell>
                                                        {formatDate(
                                                            v.published_at,
                                                        )}
                                                    </TableCell>
                                                    <TableCell>
                                                        <NoticeStatusBadge
                                                            status={v.status}
                                                            label={
                                                                v.status_label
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

                        <LegalReviewNotice />
                    </div>
                </div>
            </div>
        </>
    );
}

AvisoIndex.layout = {
    breadcrumbs: [
        { title: "Privacidad y datos", href: "/privacidad" },
        { title: "Aviso de privacidad", href: "/privacidad/aviso" },
    ],
};
