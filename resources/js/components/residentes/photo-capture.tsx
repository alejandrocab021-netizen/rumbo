import { Camera, Upload, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Button } from '@/components/ui/button';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cn } from '@/lib/utils';

const SIZE = 600;

/** Fotografía del residente: cámara del dispositivo (getUserMedia) o archivo como respaldo. */
export function PhotoCapture({
    value,
    onChange,
}: {
    value: File | null;
    onChange: (file: File | null) => void;
}) {
    const videoRef = useRef<HTMLVideoElement>(null);
    const [stream, setStream] = useState<MediaStream | null>(null);
    const [cameraError, setCameraError] = useState<string | null>(null);
    const preview = useObjectUrl(value);

    // Apaga la cámara al cerrarla, al capturar o al salir del paso.
    useEffect(() => {
        if (videoRef.current) {
            videoRef.current.srcObject = stream;
        }

        return () => stream?.getTracks().forEach((t) => t.stop());
    }, [stream]);

    const openCamera = async () => {
        setCameraError(null);

        if (!navigator.mediaDevices?.getUserMedia) {
            setCameraError(
                'Este navegador no permite usar la cámara aquí (requiere conexión segura). Sube una foto.',
            );

            return;
        }

        try {
            setStream(
                await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: 'user',
                        width: { ideal: 1280 },
                        height: { ideal: 720 },
                    },
                    audio: false,
                }),
            );
        } catch {
            setCameraError(
                'No se pudo abrir la cámara. Revisa el permiso del navegador o sube una foto.',
            );
        }
    };

    const capture = () => {
        const video = videoRef.current;

        if (!video || !video.videoWidth) {
            return;
        }

        // Recorte cuadrado al centro, como foto de expediente.
        const side = Math.min(video.videoWidth, video.videoHeight);
        const canvas = document.createElement('canvas');
        canvas.width = SIZE;
        canvas.height = SIZE;
        canvas
            .getContext('2d')
            ?.drawImage(
                video,
                (video.videoWidth - side) / 2,
                (video.videoHeight - side) / 2,
                side,
                side,
                0,
                0,
                SIZE,
                SIZE,
            );
        canvas.toBlob(
            (blob) => {
                if (blob) {
                    onChange(
                        new File([blob], 'foto.jpg', { type: 'image/jpeg' }),
                    );
                }

                setStream(null);
            },
            'image/jpeg',
            0.85,
        );
    };

    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div className="flex size-36 flex-none items-center justify-center overflow-hidden rounded-lg border border-input bg-muted">
                {stream ? (
                    <video
                        ref={videoRef}
                        autoPlay
                        playsInline
                        muted
                        className="size-full -scale-x-100 object-cover"
                        aria-label="Vista previa de la cámara"
                    />
                ) : preview ? (
                    <img
                        src={preview}
                        alt="Fotografía del residente"
                        className="size-full object-cover"
                    />
                ) : (
                    <Camera className="size-8 text-muted-foreground" />
                )}
            </div>
            <div className="grid gap-2">
                <div className="flex flex-wrap gap-2">
                    {stream ? (
                        <>
                            <Button type="button" onClick={capture}>
                                <Camera /> Capturar
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setStream(null)}
                            >
                                Cancelar
                            </Button>
                        </>
                    ) : (
                        <>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={openCamera}
                            >
                                <Camera />{' '}
                                {value ? 'Tomar otra' : 'Usar la cámara'}
                            </Button>
                            <Button type="button" variant="outline" asChild>
                                <label className="cursor-pointer">
                                    <Upload /> Subir foto
                                    <input
                                        type="file"
                                        className="sr-only"
                                        accept="image/jpeg,image/png"
                                        onChange={(e) =>
                                            onChange(
                                                e.target.files?.[0] ?? null,
                                            )
                                        }
                                    />
                                </label>
                            </Button>
                            {value && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => onChange(null)}
                                >
                                    <X /> Quitar
                                </Button>
                            )}
                        </>
                    )}
                </div>
                <p
                    className={cn(
                        'text-xs text-muted-foreground',
                        cameraError && 'text-destructive',
                    )}
                >
                    {cameraError ??
                        'Opcional. Se guarda en privado y solo la ve el personal con acceso al expediente. JPG o PNG, máx. 5 MB.'}
                </p>
            </div>
        </div>
    );
}
