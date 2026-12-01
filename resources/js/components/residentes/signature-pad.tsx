import { Eraser, PenLine, Upload } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { PointerEvent } from 'react';
import { Button } from '@/components/ui/button';
import { useObjectUrl } from '@/hooks/use-object-url';

/**
 * Firma autógrafa en un lienzo (mouse, dedo o lápiz óptico) que se guarda como PNG,
 * o una firma escaneada (imagen o PDF) como alternativa.
 */
export function SignaturePad({
    value,
    onChange,
}: {
    value: File | null;
    onChange: (file: File | null) => void;
}) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const drawing = useRef(false);
    const [mode, setMode] = useState<'draw' | 'preview'>(
        value ? 'preview' : 'draw',
    );
    const preview = useObjectUrl(
        value?.type.startsWith('image/') ? value : null,
    );

    const context = () => canvasRef.current?.getContext('2d') ?? null;

    /** Fondo sólido para que la firma se lea al abrirla sola en el navegador. */
    const paintBackground = () => {
        const canvas = canvasRef.current;
        const ctx = context();

        if (canvas && ctx) {
            ctx.save();
            ctx.setTransform(1, 0, 0, 1, 0, 0);
            ctx.fillStyle = getComputedStyle(canvas).backgroundColor;
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.restore();
        }
    };

    // shortcut: el lienzo toma su tamaño al mostrarse; si la ventana cambia de tamaño a media firma, se ve escalado.
    useEffect(() => {
        const canvas = canvasRef.current;

        if (mode !== 'draw' || !canvas) {
            return;
        }

        const ratio = window.devicePixelRatio || 1;
        const rect = canvas.getBoundingClientRect();
        canvas.width = rect.width * ratio;
        canvas.height = rect.height * ratio;

        const ctx = canvas.getContext('2d');

        if (ctx) {
            ctx.scale(ratio, ratio);
            ctx.lineWidth = 2.5;
            ctx.lineCap = 'round';
            ctx.lineJoin = 'round';
            ctx.strokeStyle = getComputedStyle(canvas).color;
        }

        paintBackground();
    }, [mode]);

    const point = (e: PointerEvent<HTMLCanvasElement>) => {
        const rect = e.currentTarget.getBoundingClientRect();

        return [e.clientX - rect.left, e.clientY - rect.top] as const;
    };

    const start = (e: PointerEvent<HTMLCanvasElement>) => {
        const ctx = context();

        if (!ctx) {
            return;
        }

        e.preventDefault();
        e.currentTarget.setPointerCapture(e.pointerId);
        drawing.current = true;
        const [x, y] = point(e);
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + 0.01, y);
        ctx.stroke();
    };

    const move = (e: PointerEvent<HTMLCanvasElement>) => {
        const ctx = context();

        if (!drawing.current || !ctx) {
            return;
        }

        const rect = e.currentTarget.getBoundingClientRect();
        // Los eventos agrupados dan trazos suaves con lápiz óptico.
        const events = e.nativeEvent.getCoalescedEvents?.() ?? [e.nativeEvent];

        for (const ev of events) {
            ctx.lineTo(ev.clientX - rect.left, ev.clientY - rect.top);
        }

        ctx.stroke();
    };

    const end = () => {
        if (!drawing.current) {
            return;
        }

        drawing.current = false;
        canvasRef.current?.toBlob((blob) => {
            if (blob) {
                onChange(new File([blob], 'firma.png', { type: 'image/png' }));
            }
        }, 'image/png');
    };

    const clear = () => {
        paintBackground();
        onChange(null);
    };

    const upload = (file: File | null) => {
        onChange(file);

        if (file) {
            setMode('preview');
        }
    };

    if (mode === 'preview' && value) {
        return (
            <div className="grid gap-2">
                {preview ? (
                    <img
                        src={preview}
                        alt="Firma registrada"
                        className="h-40 w-full rounded-md border border-input bg-background object-contain"
                    />
                ) : (
                    <p className="rounded-md border border-input bg-background p-3 text-sm">
                        {value.name}
                    </p>
                )}
                <div>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => {
                            onChange(null);
                            setMode('draw');
                        }}
                    >
                        <PenLine /> Firmar de nuevo
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <div className="grid gap-2">
            <canvas
                ref={canvasRef}
                aria-label="Área de firma: firma con el mouse, el dedo o un lápiz óptico"
                className="h-40 w-full cursor-crosshair touch-none rounded-md border border-input bg-background text-foreground"
                onPointerDown={start}
                onPointerMove={move}
                onPointerUp={end}
                onPointerCancel={end}
            />
            <div className="flex flex-wrap items-center gap-2">
                <Button type="button" variant="outline" onClick={clear}>
                    <Eraser /> Limpiar
                </Button>
                <Button type="button" variant="ghost" asChild>
                    <label className="cursor-pointer">
                        <Upload /> Subir firma escaneada
                        <input
                            type="file"
                            className="sr-only"
                            accept=".png,.jpg,.jpeg,.pdf"
                            onChange={(e) =>
                                upload(e.target.files?.[0] ?? null)
                            }
                        />
                    </label>
                </Button>
                <span className="text-xs text-muted-foreground">
                    {value ? 'Firma capturada.' : 'Firma dentro del recuadro.'}
                </span>
            </div>
        </div>
    );
}
