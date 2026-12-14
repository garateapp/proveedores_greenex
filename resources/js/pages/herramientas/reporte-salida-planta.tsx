import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Herramientas', href: '/herramientas/reporte-salida-planta' },
    { title: 'Reporte salida planta', href: '/herramientas/reporte-salida-planta' },
];

interface Row {
    id: number;
    nombre: string;
    departamento: string;
    tarjeta_qr: string;
    hora_salida_planta: string | null;
    hora_salida_control_acceso: string | null;
    diferencia_minutos: number | null;
    estado: 'sobre_umbral' | 'dentro_umbral' | null;
}

interface Props {
    rows: Row[];
    filters: { date_from: string; date_to: string };
    umbral_minutos: number;
}

export default function ReporteSalidaPlanta({ rows, filters, umbral_minutos }: Props) {
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);

    const handleSearch = () => {
        router.get('/herramientas/reporte-salida-planta', { date_from: dateFrom, date_to: dateTo }, { preserveState: true, preserveScroll: true });
    };

    const controlClass = (estado: Row['estado']) => {
        if (estado === 'sobre_umbral') return 'font-medium text-red-600';
        if (estado === 'dentro_umbral') return 'font-medium text-green-600';
        return 'text-muted-foreground';
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Reporte salida planta" />
            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Reporte salida planta</CardTitle>
                        <CardDescription>
                            Última salida de planta vs. última salida en control de acceso (global por trabajador). Umbral: {umbral_minutos} min.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex flex-wrap items-end gap-3">
                            <div className="space-y-1">
                                <Label htmlFor="date_from">Desde</Label>
                                <Input id="date_from" type="date" value={dateFrom} onChange={(e) => setDateFrom(e.target.value)} />
                            </div>
                            <div className="space-y-1">
                                <Label htmlFor="date_to">Hasta</Label>
                                <Input id="date_to" type="date" value={dateTo} onChange={(e) => setDateTo(e.target.value)} />
                            </div>
                            <Button onClick={handleSearch}><Search className="mr-2 h-4 w-4" />Buscar</Button>
                        </div>

                        <div className="overflow-x-auto rounded-md border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nombre</TableHead>
                                        <TableHead>Departamento</TableHead>
                                        <TableHead>Tarjeta QR</TableHead>
                                        <TableHead>Hora salida planta</TableHead>
                                        <TableHead>Hora salida control acceso</TableHead>
                                        <TableHead>Diferencia (min)</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.length === 0 ? (
                                        <TableRow>
                                            <TableCell colSpan={6} className="text-center text-muted-foreground">Sin registros para el rango seleccionado.</TableCell>
                                        </TableRow>
                                    ) : (
                                        rows.map((row) => (
                                            <TableRow key={row.id}>
                                                <TableCell>{row.nombre}</TableCell>
                                                <TableCell>{row.departamento}</TableCell>
                                                <TableCell className="font-mono text-xs">{row.tarjeta_qr}</TableCell>
                                                <TableCell>{row.hora_salida_planta ?? '-'}</TableCell>
                                                <TableCell className={controlClass(row.estado)}>{row.hora_salida_control_acceso ?? '-'}</TableCell>
                                                <TableCell className={controlClass(row.estado)}>{row.diferencia_minutos ?? '-'}</TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                        <p className="text-xs text-muted-foreground">Total salidas: {rows.length} · Rojo: &gt; {umbral_minutos} min · Verde: ≤ {umbral_minutos} min</p>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
