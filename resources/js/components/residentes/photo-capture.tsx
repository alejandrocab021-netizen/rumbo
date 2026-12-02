import { Camera, Check, Upload, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import Cropper from 'react-easy-crop';
import type { Area } from 'react-easy-crop';
import { Button } from '@/components/ui/button';
import { useObjectUrl } from '@/hooks/use-object-url';
import { cn } from '@/lib/utils';

/** Foto de expediente: proporción 3:4 (ancho × alto), salida 450 × 600 px. */
const WIDTH = 450;
const HEIGHT = 600;

/** Recorta la imagen al área elegida y la devuelve como JPEG. */
async function cropToFile(src: string, area: Area): Promise<File | null> {
    const image = new Image();
    image.src = src;
    await image.decode();

    const canvas = document.createElement('canvas');
    canvas.width = WIDTH;
    canvas.height = HEIGHT;
    const ctx = canvas.getContext('2d');

    if (!ctx) {
        return null;
    }

    // El zoom puede dejar el área fuera de la imagen: el fondo queda blanco.
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, WIDTH, HEIGHT);
    ctx.drawImage(
        image,
        area.x,
        area.y,
        area.width,
        area.height,
        0,
        0,
        WIDTH,
        HEIGHT,
    );

    const blob = await new Promise<Blob | null>((resolve) =>
        canvas.toBlob(resolve, 'image/jpeg', 0.85),
    );

    return blob ? new File([blob], 'foto.jpg', { type: 'image/jpeg' }) : null;
}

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
    // Imagen original (cámara o archivo) en espera de recorte.
    const [source, setSource] = useState<File | null>(null);
    const sourceUrl = useObjectUrl(source);
    const [crop, setCrop] = useState({ x: 0, y: 0 });
    const [zoom, setZoom] = useState(1);
    const [area, setArea] = useState<Area | null>(null);

    const startCrop = (file: File | null) => {
        setCrop({ x: 0, y: 0 });
        setZoom(1);
        setArea(null);
        setSource(file);
    };

    const confirmCrop = async () => {
        if (!sourceUrl || !area) {
            return;
        }

        const file = await cropToFile(sourceUrl, area).catch(() => null);

        if (file) {
            onChange(file);
        }

        setSource(null);
    };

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

        // Cuadro completo; el encuadre se ajusta en el paso de recorte.
        const canvas = document.createElement('canvas');
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        canvas.getContext('2d')?.drawImage(video, 0, 0);
        canvas.toBlob(
            (blob) => {
                if (blob) {
                    startCrop(
                        new File([blob], 'camara.jpg', { type: 'image/jpeg' }),
                    );
                }

                setStream(null);
            },
            'image/jpeg',
            0.92,
        );
    };

    if (sourceUrl) {
        return (
            <div className="grid max-w-sm gap-3">
                <div className="relative h-80 overflow-hidden rounded-lg border border-input bg-muted">
                    <Cropper
                        image={sourceUrl}
                        crop={crop}
                        zoom={zoom}
                        maxZoom={4}
                        aspect={WIDTH / HEIGHT}
                        onCropChange={setCrop}
                        onZoomChange={setZoom}
                        onCropComplete={(_, pixels) => setArea(pixels)}
                    />
                </div>
                <label className="grid gap-1 text-sm">
                    Zoom
                    <input
                        type="range"
                        min={1}
                        max={4}
                        step={0.05}
                        value={zoom}
                        onChange={(e) => setZoom(Number(e.target.value))}
                        className="accent-primary"
                    />
                </label>
                <p className="text-xs text-muted-foreground">
                    Arrastra la imagen para encuadrar el rostro y usa el zoom
                    para ajustarlo.
                </p>
                <div className="flex flex-wrap gap-2">
                    <Button
                        type="button"
                        onClick={confirmCrop}
                        disabled={!area}
                    >
                        <Check /> Usar foto
                    </Button>
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() => setSource(null)}
                    >
                        Cancelar
                    </Button>
                </div>
            </div>
        );
    }

    return (
        <div className="flex flex-col gap-4 sm:flex-row sm:items-center">
            <div className="flex h-36 w-27 flex-none items-center justify-center overflow-hidden rounded-lg border border-input bg-muted">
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
                                        onChange={(e) => {
                                            startCrop(
                                                e.target.files?.[0] ?? null,
                                            );
                                            e.target.value = '';
                                        }}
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
