import { useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import FormField from '@/components/form-field';
import type {
    Option,
    ResidentDetail,
    StaffOption,
} from '@/components/residentes/types';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { NativeSelect } from '@/components/ui/native-select';
import { Textarea } from '@/components/ui/textarea';

/** Egreso o baja del residente: libera la cama. */
export function DischargeDialog({
    resident,
    today,
    onClose,
}: {
    resident: ResidentDetail;
    today: string;
    onClose: () => void;
}) {
    const { data, setData, post, processing, errors } = useForm({
        status: 'egresado',
        discharge_date: today,
        discharge_reason: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        post(`/residentes/${resident.id}/egreso`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>
                            Registrar egreso de {resident.folio}
                        </DialogTitle>
                        <DialogDescription>
                            La cama queda libre, se cancelan las citas
                            pendientes y se suspende la medicación activa.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Tipo"
                            htmlFor="discharge_status"
                            required
                            error={errors.status}
                        >
                            <NativeSelect
                                id="discharge_status"
                                value={data.status}
                                onChange={(e) =>
                                    setData('status', e.target.value)
                                }
                            >
                                <option value="egresado">
                                    Egreso (concluyó o alta)
                                </option>
                                <option value="baja">
                                    Baja (abandono o expulsión)
                                </option>
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Fecha"
                            htmlFor="discharge_date"
                            required
                            error={errors.discharge_date}
                        >
                            <Input
                                id="discharge_date"
                                type="date"
                                min={resident.admission_date}
                                max={today}
                                value={data.discharge_date}
                                onChange={(e) =>
                                    setData('discharge_date', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <FormField
                        label="Motivo"
                        htmlFor="discharge_reason"
                        required
                        error={errors.discharge_reason}
                    >
                        <Textarea
                            id="discharge_reason"
                            value={data.discharge_reason}
                            onChange={(e) =>
                                setData('discharge_reason', e.target.value)
                            }
                        />
                    </FormField>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button
                            type="submit"
                            variant="destructive"
                            disabled={processing}
                        >
                            Registrar egreso
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

/** Estatus, programa, personal asignado, cama y cuota. */
export function AssignmentDialog({
    resident,
    staff,
    physicians,
    beds,
    onClose,
}: {
    resident: ResidentDetail;
    staff: StaffOption[];
    physicians: StaffOption[];
    beds: Option<number>[];
    onClose: () => void;
}) {
    const { data, setData, put, processing, errors } = useForm({
        status: resident.status,
        planned_discharge_date: resident.planned_discharge_date ?? '',
        therapist_id: resident.therapist_id
            ? String(resident.therapist_id)
            : '',
        physician_id: resident.physician_id
            ? String(resident.physician_id)
            : '',
        bed_id: resident.bed_id ? String(resident.bed_id) : '',
        monthly_fee: resident.monthly_fee ?? '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        put(`/residentes/${resident.id}/asignacion`, {
            preserveScroll: true,
            onSuccess: onClose,
        });
    };

    return (
        <Dialog open onOpenChange={(o) => !o && onClose()}>
            <DialogContent>
                <form onSubmit={submit} className="grid gap-4">
                    <DialogHeader>
                        <DialogTitle>Editar asignación</DialogTitle>
                        <DialogDescription>
                            Estatus, salida programada, personal asignado y
                            cama.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-4 md:grid-cols-2">
                        <FormField
                            label="Estatus"
                            htmlFor="as_status"
                            error={errors.status}
                        >
                            <NativeSelect
                                id="as_status"
                                value={data.status}
                                onChange={(e) =>
                                    setData('status', e.target.value)
                                }
                            >
                                <option value="valoracion">
                                    En valoración
                                </option>
                                <option value="tratamiento">
                                    En tratamiento
                                </option>
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Salida programada"
                            htmlFor="as_planned"
                            error={errors.planned_discharge_date}
                        >
                            <Input
                                id="as_planned"
                                type="date"
                                min={resident.admission_date}
                                value={data.planned_discharge_date}
                                onChange={(e) =>
                                    setData(
                                        'planned_discharge_date',
                                        e.target.value,
                                    )
                                }
                            />
                        </FormField>
                        <FormField
                            label="Terapeuta asignado"
                            htmlFor="as_therapist"
                            error={errors.therapist_id}
                        >
                            <NativeSelect
                                id="as_therapist"
                                value={data.therapist_id}
                                onChange={(e) =>
                                    setData('therapist_id', e.target.value)
                                }
                            >
                                <option value="">Sin asignar</option>
                                {staff.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label} · {s.role}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Médico responsable"
                            htmlFor="as_physician"
                            error={errors.physician_id}
                        >
                            <NativeSelect
                                id="as_physician"
                                value={data.physician_id}
                                onChange={(e) =>
                                    setData('physician_id', e.target.value)
                                }
                            >
                                <option value="">Sin asignar</option>
                                {physicians.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Área y cama"
                            htmlFor="as_bed"
                            error={errors.bed_id}
                        >
                            <NativeSelect
                                id="as_bed"
                                value={data.bed_id}
                                onChange={(e) =>
                                    setData('bed_id', e.target.value)
                                }
                            >
                                <option value="">Sin cama asignada</option>
                                {resident.bed_id && (
                                    <option value={resident.bed_id}>
                                        {resident.area} · cama {resident.bed}{' '}
                                        (actual)
                                    </option>
                                )}
                                {beds.map((b) => (
                                    <option key={b.value} value={b.value}>
                                        {b.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <FormField
                            label="Cuota de recuperación mensual"
                            htmlFor="as_fee"
                            error={errors.monthly_fee}
                        >
                            <Input
                                id="as_fee"
                                type="number"
                                min={0}
                                step="0.01"
                                value={data.monthly_fee}
                                onChange={(e) =>
                                    setData('monthly_fee', e.target.value)
                                }
                            />
                        </FormField>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={onClose}
                        >
                            Cancelar
                        </Button>
                        <Button type="submit" disabled={processing}>
                            Guardar
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
