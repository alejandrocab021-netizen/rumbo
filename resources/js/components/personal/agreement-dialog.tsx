import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

export type AgreementItem = {
    id: number;
    institution: string;
    purpose: string;
    starts_on: string;
    expires_on: string;
    status: 'vigente' | 'por_vencer' | 'vencido';
    status_label: string;
    has_document: boolean;
    document_name: string | null;
};

/** Alta o edición de un convenio de colaboración. */
export default function AgreementDialog({
    open,
    onOpenChange,
    agreement,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    agreement: AgreementItem | null;
}) {
    const { data, setData, post, processing, errors, reset } = useForm({
        institution: agreement?.institution ?? '',
        purpose: agreement?.purpose ?? '',
        starts_on: agreement?.starts_on ?? '',
        expires_on: agreement?.expires_on ?? '',
        document: null as File | null,
        remove_document: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(
            agreement
                ? `/personal/convenios/${agreement.id}`
                : '/personal/convenios',
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    reset();
                    onOpenChange(false);
                },
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {agreement ? 'Editar convenio' : 'Nuevo convenio'}
                        </DialogTitle>
                        <DialogDescription>
                            El estatus se calcula con la fecha de vencimiento: a
                            30 días o menos se marca “Por vencer”.
                        </DialogDescription>
                    </DialogHeader>
                    <FormField
                        label="Institución"
                        htmlFor="ag-institution"
                        required
                        error={errors.institution}
                    >
                        <Input
                            id="ag-institution"
                            value={data.institution}
                            onChange={(e) =>
                                setData('institution', e.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Objeto del convenio"
                        htmlFor="ag-purpose"
                        required
                        error={errors.purpose}
                    >
                        <Textarea
                            id="ag-purpose"
                            value={data.purpose}
                            onChange={(e) => setData('purpose', e.target.value)}
                        />
                    </FormField>
                    <div className="grid grid-cols-2 gap-4">
                        <FormField
                            label="Fecha de inicio"
                            htmlFor="ag-start"
                            required
                            error={errors.starts_on}
                        >
                            <Input
                                id="ag-start"
                                type="date"
                                value={data.starts_on}
                                onChange={(e) =>
                                    setData('starts_on', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Fecha de vencimiento"
                            htmlFor="ag-end"
                            required
                            error={errors.expires_on}
                        >
                            <Input
                                id="ag-end"
                                type="date"
                                value={data.expires_on}
                                onChange={(e) =>
                                    setData('expires_on', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <FormField
                        label="Documento (opcional)"
                        htmlFor="ag-document"
                        hint="PDF, imagen o Word, hasta 10 MB. Se guarda de forma privada."
                        error={errors.document}
                    >
                        <Input
                            id="ag-document"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            onChange={(e) =>
                                setData('document', e.target.files?.[0] ?? null)
                            }
                        />
                    </FormField>
                    {agreement?.has_document && (
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.remove_document}
                                onCheckedChange={(v) =>
                                    setData('remove_document', v === true)
                                }
                            />
                            Quitar el documento actual (
                            {agreement.document_name})
                        </label>
                    )}
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Guardar convenio
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
