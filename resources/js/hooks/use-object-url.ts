import { useEffect, useMemo } from 'react';

/** URL temporal para previsualizar un archivo local; se libera al cambiar o desmontar. */
export function useObjectUrl(file: File | null): string | null {
    const url = useMemo(
        () => (file ? URL.createObjectURL(file) : null),
        [file],
    );

    useEffect(
        () => () => {
            if (url) {
                URL.revokeObjectURL(url);
            }
        },
        [url],
    );

    return url;
}
