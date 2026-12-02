import { CircleAlert } from 'lucide-react';
import type { HTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export default function InputError({
    message,
    className = '',
    ...props
}: HTMLAttributes<HTMLParagraphElement> & { message?: string }) {
    return message ? (
        <p
            {...props}
            className={cn(
                'flex items-start gap-1.5 text-[13px] text-destructive',
                className,
            )}
        >
            <CircleAlert aria-hidden className="mt-0.5 size-3.5 shrink-0" />
            {message}
        </p>
    ) : null;
}
