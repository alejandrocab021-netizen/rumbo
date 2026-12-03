import type * as React from 'react';
import { cn } from '@/lib/utils';

/** Select nativo con estilo de shadcn. Funciona directo con <Form> de Inertia (usa name). */
function NativeSelect({
    className,
    children,
    ...props
}: React.ComponentProps<'select'>) {
    return (
        <select
            data-slot="native-select"
            className={cn(
                'flex h-9 w-full cursor-pointer appearance-none rounded-md border border-input bg-card py-1 pr-9 pl-3 text-sm shadow-sm transition-[border-color,box-shadow] outline-none hover:border-muted-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/20 disabled:cursor-not-allowed disabled:bg-muted disabled:text-muted-foreground aria-invalid:border-destructive aria-invalid:ring-[3px] aria-invalid:ring-destructive/15',
                className,
            )}
            {...props}
        >
            {children}
        </select>
    );
}

export { NativeSelect };
