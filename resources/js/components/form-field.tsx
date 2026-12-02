import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * Etiqueta + control + ayuda + error, con el mismo espaciado en todos los formularios.
 * `outlined` pone la etiqueta sobre el borde del control (campo delineado de Material 3).
 */
export default function FormField({
    label,
    htmlFor,
    required,
    hint,
    error,
    outlined,
    className,
    children,
}: {
    label: string;
    htmlFor?: string;
    required?: boolean;
    hint?: string;
    error?: string;
    outlined?: boolean;
    className?: string;
    children: ReactNode;
}) {
    const labelContent = (
        <>
            {label}
            {required && <span className="text-destructive"> *</span>}
        </>
    );

    return (
        <div className={cn('grid content-start gap-1.5', className)}>
            {outlined ? (
                <div className="group relative">
                    {children}
                    <Label
                        htmlFor={htmlFor}
                        className={cn(
                            'absolute -top-2 left-3 max-w-[calc(100%-1.5rem)] truncate bg-card px-1 text-xs leading-4 font-normal text-muted-foreground transition-colors group-focus-within:font-medium group-focus-within:text-primary',
                            error &&
                                'text-destructive group-focus-within:text-destructive',
                        )}
                    >
                        {labelContent}
                    </Label>
                </div>
            ) : (
                <>
                    <Label htmlFor={htmlFor} className="text-[13px]">
                        {labelContent}
                    </Label>
                    {children}
                </>
            )}
            {hint && !error && (
                <p
                    className={cn(
                        'text-xs text-muted-foreground',
                        outlined && 'px-4',
                    )}
                >
                    {hint}
                </p>
            )}
            <InputError
                message={error}
                className={cn(outlined && 'px-4 text-xs')}
            />
        </div>
    );
}
