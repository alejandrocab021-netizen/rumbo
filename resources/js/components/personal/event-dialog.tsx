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

export type StaffEventItem = {
    id: number;
    title: string;
    date: string;
    time: string | null;
    location: string | null;
    description: string | null;
    enrolled: number;
    open_call: boolean;
};

/** Alta o edición de un curso o evento. */
export default function EventDialog({
    open,
    onOpenChange,
    event,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    event: StaffEventItem | null;
}) {
    const { data, setData, post, put, processing, errors, reset } = useForm({
        title: event?.title ?? '',
        date: event?.date ?? '',
        time: event?.time ?? '',
        location: event?.location ?? '',
        description: event?.description ?? '',
        enrolled: String(event?.enrolled ?? 0),
        open_call: event?.open_call ?? false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const options = {
            preserveScroll: true,
            onSuccess: () => {
                reset();
                onOpenChange(false);
            },
        };

        if (event) {
            put(`/personal/eventos/${event.id}`, options);
        } else {
            post('/personal/eventos', options);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            {event ? 'Editar evento' : 'Nuevo curso o evento'}
                        </DialogTitle>
                        <DialogDescription>
                            Talleres, pláticas y jornadas del centro.
                        </DialogDescription>
                    </DialogHeader>
                    <FormField
                        label="Título"
                        htmlFor="ev-title"
                        required
                        error={errors.title}
                    >
                        <Input
                            id="ev-title"
                            value={data.title}
                            onChange={(e) => setData('title', e.target.value)}
                        />
                    </FormField>
                    <div className="grid grid-cols-2 gap-4">
                        <FormField
                            label="Fecha"
                            htmlFor="ev-date"
                            required
                            error={errors.date}
                        >
                            <Input
                                id="ev-date"
                                type="date"
                                value={data.date}
                                onChange={(e) =>
                                    setData('date', e.target.value)
                                }
                            />
                        </FormField>
                        <FormField
                            label="Hora"
                            htmlFor="ev-time"
                            error={errors.time}
                        >
                            <Input
                                id="ev-time"
                                type="time"
                                value={data.time}
                                onChange={(e) =>
                                    setData('time', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <FormField
                        label="Lugar"
                        htmlFor="ev-location"
                        error={errors.location}
                    >
                        <Input
                            id="ev-location"
                            value={data.location}
                            onChange={(e) =>
                                setData('location', e.target.value)
                            }
                        />
                    </FormField>
                    <FormField
                        label="Descripción"
                        htmlFor="ev-description"
                        error={errors.description}
                    >
                        <Textarea
                            id="ev-description"
                            value={data.description}
                            onChange={(e) =>
                                setData('description', e.target.value)
                            }
                        />
                    </FormField>
                    <div className="grid grid-cols-2 items-end gap-4">
                        <FormField
                            label="Inscritos"
                            htmlFor="ev-enrolled"
                            error={errors.enrolled}
                        >
                            <Input
                                id="ev-enrolled"
                                type="number"
                                min={0}
                                value={data.enrolled}
                                onChange={(e) =>
                                    setData('enrolled', e.target.value)
                                }
                            />
                        </FormField>
                        <label className="flex h-9 items-center gap-2 text-sm">
                            <Checkbox
                                checked={data.open_call}
                                onCheckedChange={(v) =>
                                    setData('open_call', v === true)
                                }
                            />
                            Convocatoria abierta
                        </label>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Guardar evento
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
