import { Link } from '@inertiajs/react';
import { UserPlus } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

/** Panel de Recepción: acceso directo al asistente de nuevo ingreso. */
export default function RecepcionDashboard() {
    return (
        <Card>
            <CardHeader>
                <CardTitle className="text-base">Recepción</CardTitle>
            </CardHeader>
            <CardContent className="grid gap-4">
                <p className="text-sm text-muted-foreground">
                    Captura los datos, requisitos, fotografías y la programación
                    de la valoración médica de cada persona que ingresa.
                </p>
                <div>
                    <Button size="lg" asChild>
                        <Link href="/residentes/nuevo">
                            <UserPlus /> Nuevo ingreso
                        </Link>
                    </Button>
                </div>
            </CardContent>
        </Card>
    );
}
