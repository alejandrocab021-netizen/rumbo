import { Head, Link, router, useForm } from '@inertiajs/react';
import { Eye, Send } from 'lucide-react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import PageHeader from '@/components/page-header';
import LegalReviewNotice from '@/components/privacidad/legal-review-notice';
import type { NoticeSummary } from '@/components/privacidad/types';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

export default function AvisoEdit({
    notice,
    variables,
}: {
    notice: NoticeSummary & { content: string };
    variables: { key: string; label: string; value: string }[];
}) {
    const form = useForm({
        version: notice.version,
        content: notice.content,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.put(`/privacidad/aviso/${notice.id}`, { preserveScroll: true });
    };

    const publish = () => {
        if (form.isDirty) {
            window.alert('Guarda los cambios antes de publicar.');

            return;
        }

        if (
            window.confirm(
                `¿Publicar la versión ${notice.version}? La versión vigente quedará retirada y el texto publicado ya no podrá editarse.`,
            )
        ) {
            router.post(`/privacidad/aviso/${notice.id}/publicar`);
        }
    };

    return (
        <>
            <Head title={`Editar aviso ${notice.version}`} />
            <form onSubmit={submit} className="flex flex-col gap-6 p-4 md:p-6">
                <PageHeader
                    eyebrow="Aviso de privacidad · Borrador"
                    title={`Editar versión ${notice.version}`}
                    description="El texto usa formato Markdown: # para títulos, ## para secciones, - para listas y **negritas**."
                    actions={
                        <>
                            <Button variant="outline" asChild>
                                <Link href={`/privacidad/aviso/${notice.id}`}>
                                    <Eye /> Vista previa
                                </Link>
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={publish}
                            >
                                <Send /> Publicar
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                Guardar borrador
                            </Button>
                        </>
                    }
                />

                <LegalReviewNotice />

                <div className="grid gap-6 lg:grid-cols-3">
                    <Card className="lg:col-span-2">
                        <CardContent className="grid gap-4">
                            <FormField
                                label="Versión"
                                htmlFor="version"
                                required
                                className="max-w-48"
                                error={form.errors.version}
                            >
                                <Input
                                    id="version"
                                    value={form.data.version}
                                    onChange={(e) =>
                                        form.setData('version', e.target.value)
                                    }
                                />
                            </FormField>
                            <FormField
                                label="Contenido del aviso"
                                htmlFor="content"
                                required
                                error={form.errors.content}
                            >
                                <Textarea
                                    id="content"
                                    value={form.data.content}
                                    onChange={(e) =>
                                        form.setData('content', e.target.value)
                                    }
                                    className="min-h-[60vh] font-mono text-xs leading-relaxed"
                                />
                            </FormField>
                        </CardContent>
                    </Card>

                    <Card className="self-start">
                        <CardHeader>
                            <CardTitle>Datos del centro</CardTitle>
                            <CardDescription>
                                Escribe la variable entre llaves dobles y se
                                sustituye por el dato de Configuración al
                                mostrar el aviso.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <ul className="divide-y text-sm">
                                {variables.map((v) => (
                                    <li key={v.key} className="py-2">
                                        <code className="rounded bg-muted px-1.5 py-0.5 text-xs">
                                            {`{{${v.key}}}`}
                                        </code>
                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            {v.label}: {v.value}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        </CardContent>
                    </Card>
                </div>
            </form>
        </>
    );
}

AvisoEdit.layout = {
    breadcrumbs: [
        { title: 'Privacidad y datos', href: '/privacidad' },
        { title: 'Aviso de privacidad', href: '/privacidad/aviso' },
        { title: 'Editar', href: '#' },
    ],
};
