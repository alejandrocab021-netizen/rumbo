// Rumbo usa solo tema claro. Este hook se conserva para los componentes
// del starter kit que lo consultan.
export type ResolvedAppearance = 'light';
export type Appearance = 'light';

export function useAppearance() {
    return {
        appearance: 'light' as Appearance,
        resolvedAppearance: 'light' as ResolvedAppearance,
    } as const;
}
