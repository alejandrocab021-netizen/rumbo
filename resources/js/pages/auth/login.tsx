import { Form, Head, router } from '@inertiajs/react';
import { LockKeyhole, Mail } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/login';

type DemoAccount = { label: string; email: string };

type Props = {
    status?: string;
    demoAccounts: DemoAccount[];
};

export default function Login({ status, demoAccounts }: Props) {
    const [demoEmail, setDemoEmail] = useState<string | null>(null);

    /** Demostración: entra directo con la cuenta de prueba (contraseña del seeder). */
    const loginAs = (email: string) =>
        router.post(
            store().url,
            { email, password: 'password' },
            {
                onStart: () => setDemoEmail(email),
                onFinish: () => setDemoEmail(null),
            },
        );

    return (
        <>
            <Head title="Iniciar sesión" />

            {status && (
                <div className="rounded-xl bg-g-green-soft px-3 py-2 text-center text-sm font-medium text-g-green-ink">
                    {status}
                </div>
            )}

            <Form
                {...store.form()}
                resetOnSuccess={['password']}
                className="flex flex-col gap-5"
            >
                {({ processing, errors }) => (
                    <>
                        <div className="grid gap-2">
                            <Label htmlFor="email" className="font-semibold">
                                Usuario
                            </Label>
                            <div className="relative">
                                <Mail
                                    aria-hidden
                                    className="pointer-events-none absolute top-1/2 left-3.5 size-[18px] -translate-y-1/2 text-indigo-500"
                                />
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    required
                                    autoFocus
                                    tabIndex={1}
                                    autoComplete="email"
                                    placeholder="Escribe tu correo"
                                    className="h-12 rounded-xl pl-11 shadow-sm"
                                />
                            </div>
                            <InputError message={errors.email} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="password" className="font-semibold">
                                Contraseña
                            </Label>
                            <div className="relative">
                                <LockKeyhole
                                    aria-hidden
                                    className="pointer-events-none absolute top-1/2 left-3.5 z-[1] size-[18px] -translate-y-1/2 text-indigo-500"
                                />
                                <PasswordInput
                                    id="password"
                                    name="password"
                                    required
                                    tabIndex={2}
                                    autoComplete="current-password"
                                    placeholder="Escribe tu contraseña"
                                    className="h-12 rounded-xl pl-11 shadow-sm"
                                />
                            </div>
                            <InputError message={errors.password} />
                        </div>

                        <Button
                            type="submit"
                            className="mt-3 h-12 w-full bg-linear-90 from-g-purple to-g-blue text-[15px] font-semibold text-white shadow-lg shadow-indigo-500/30 hover:brightness-110"
                            tabIndex={3}
                            disabled={processing}
                            data-test="login-button"
                        >
                            {processing && <Spinner />}
                            Iniciar sesión
                        </Button>
                    </>
                )}
            </Form>

            {demoAccounts.length > 0 && (
                <section aria-labelledby="demo-title" className="grid gap-3">
                    <div className="flex items-center gap-3 text-xs text-muted-foreground">
                        <span className="h-px flex-1 bg-border" />
                        <h2 id="demo-title" className="font-medium">
                            Entrar como (demostración)
                        </h2>
                        <span className="h-px flex-1 bg-border" />
                    </div>
                    <div className="grid grid-cols-2 gap-2">
                        {demoAccounts.map((account) => (
                            <Button
                                key={account.email}
                                type="button"
                                variant="outline"
                                size="sm"
                                className="h-9 justify-center px-3 text-xs"
                                disabled={demoEmail !== null}
                                onClick={() => loginAs(account.email)}
                            >
                                {demoEmail === account.email && <Spinner />}
                                {account.label}
                            </Button>
                        ))}
                    </div>
                </section>
            )}
        </>
    );
}

Login.layout = {
    title: 'Iniciar sesión',
    description: 'Entra con tu cuenta del centro',
};
