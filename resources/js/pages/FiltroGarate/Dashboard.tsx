import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { Head } from '@inertiajs/react';
import { Clock } from 'lucide-react';

interface Props {
    total: number;
    entradas: number;
    salidas: number;
    porFiltro: Array<{ filtro: string; total: number }>;
    ultimos: Array<{
        qr: string;
        tipo: string;
        filtroNombre: string;
        fecha: string;
        direccionLabel: string;
        direccionClass: string;
    }>;
    dia: string;
}

export default function FiltroGarateDashboard({
    total,
    entradas,
    salidas,
    porFiltro,
    ultimos,
    dia,
}: Props) {
    return (
        <AppLayout>
            <Head title="Filtro Garate - Dashboard" />
            <div className="space-y-6">
                <div>
                    <h1 className="text-3xl font-bold tracking-tight">
                        Filtro Garate
                    </h1>
                    <p className="text-muted-foreground">
                        Control de entrada/salida por escaneo QR - {dia}
                    </p>
                </div>

                <div className="grid gap-4 md:grid-cols-3">
                    <Card>
                        <CardHeader>
                            <CardTitle>Total escaneos</CardTitle>
                            <CardDescription>{dia}</CardDescription>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold">{total}</p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Entradas</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold text-green-600">
                                {entradas}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader>
                            <CardTitle>Salidas</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-3xl font-bold text-amber-600">
                                {salidas}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <div className="grid gap-6 md:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Escaneos por Filtro</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <div className="space-y-2">
                                {porFiltro.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Sin datos
                                    </p>
                                ) : (
                                    porFiltro.map((item) => (
                                        <div
                                            key={item.filtro}
                                            className="flex items-center justify-between py-2"
                                        >
                                            <span className="text-sm">
                                                {item.filtro}
                                            </span>
                                            <span className="font-mono font-semibold">
                                                {item.total}
                                            </span>
                                        </div>
                                    ))
                                )}
                            </div>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Últimos 10 escaneos</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>QR</TableHead>
                                        <TableHead>Tipo</TableHead>
                                        <TableHead>Filtro</TableHead>
                                        <TableHead className="text-right">
                                            Fecha
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {ultimos.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={4} className="py-8 text-center text-muted-foreground">
                                                Sin escaneos
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        ultimos.map((e) => (
                                            <TableRow key={e.qr}>
                                                <TableCell className="font-mono text-xs">
                                                    {e.qr}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge variant="outline" className={e.direccionClass}>
                                                        {e.direccionLabel}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-sm">
                                                    {e.filtroNombre}
                                                </TableCell>
                                                <TableCell className="text-right text-sm text-muted-foreground">
                                                    <Clock className="mr-1 h-3 w-3" />
                                                    {new Date(e.fecha).toLocaleString('es-CL')}
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
