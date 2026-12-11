import { Camera, FileText, X } from 'lucide-react';
import { useId } from 'react';
import { Button } from '@/components/ui/button';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cn } from '@/lib/utils';

/**
 * Espacio para una foto: en celular o tableta abre la cámara trasera; en computadora, el explorador
 * de archivos. Muestra la miniatura y permite quitarla.
 */
export function PhotoSlot({
    label,
    file,
    onChange,
    required,
    allowPdf,
    className,
}: {
    label: string;
    file: File | null;
    onChange: (file: File | null) => void;
    required?: boolean;
    allowPdf?: boolean;
    className?: string;
}) {
    const id = useId();
    const preview = useObjectUrl(
        file && file.type.startsWith('image/') ? file : null,
    );

    return (
        <div className={cn('grid gap-1.5', className)}>
            <span className="text-xs font-medium text-muted-foreground">
                {label}
                {required && <span className="text-destructive"> *</span>}
            </span>
            {file ? (
                <div className="relative flex aspect-[3/4] items-center justify-center overflow-hidden rounded-lg border bg-muted/40">
                    {preview ? (
                        <img
                            src={preview}
                            alt={label}
                            className="size-full object-cover"
                        />
                    ) : (
                        <span className="flex flex-col items-center gap-1 p-2 text-center text-xs text-muted-foreground">
                            <FileText className="size-6" />
                            {file.name}
                        </span>
                    )}
                    <Button
                        type="button"
                        size="icon"
                        variant="secondary"
                        className="absolute top-1.5 right-1.5 size-7"
                        aria-label={`Quitar ${label}`}
                        onClick={() => onChange(null)}
                    >
                        <X className="size-4" />
                    </Button>
                </div>
            ) : (
                <label
                    htmlFor={id}
                    className="flex aspect-[3/4] cursor-pointer flex-col items-center justify-center gap-2 rounded-lg border border-dashed text-center text-xs text-muted-foreground transition-colors hover:bg-accent has-focus-visible:ring-[3px] has-focus-visible:ring-ring/30"
                >
                    <Camera className="size-6" />
                    Tomar o subir foto
                    <input
                        id={id}
                        type="file"
                        accept={
                            allowPdf
                                ? 'image/*,application/pdf'
                                : 'image/*'
                        }
                        capture={allowPdf ? undefined : 'environment'}
                        className="sr-only"
                        onChange={(e) => {
                            onChange(e.target.files?.[0] ?? null);
                            e.target.value = '';
                        }}
                    />
                </label>
            )}
        </div>
    );
}
