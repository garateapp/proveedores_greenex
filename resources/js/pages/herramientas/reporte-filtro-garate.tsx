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
    { title: 'Herramientas', href: '/herramientas/reporte-filtro-garate' },
    { title: 'Reporte Filtro Garate', href: '/herramientas/reporte-filtro-garate' },
];

interface Row {
    id: number;
    tarjeta_qr: string;
    nombre: string;
    hora_salida: string | null;
    hora_entrada: string | null;
    diferencia_minutos: number | null;
    contratista: string;
    filtro: string | null;
}

interface Props {
    rows: Row[];
    filters: { date_from: string; date_to: string };
}

export default function ReporteFiltroGarate({ rows, filters }: Props) {
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);

    const handleSearch = () => {
        router.get('/herramientas/reporte-filtro-garate', { date_from: dateFrom, date_to: dateTo }, { preserveState: true, preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Reporte Filtro Garate" />
            <div className="mx-auto flex w-full max-w-7xl flex-col gap-6 p-6">
                <Card>
                    <CardHeader>
                        <CardTitle>Reporte Filtro Garate</CardTitle>
                        <CardDescription>Salidas registradas por filtro (inicio de acción) cruzadas con la siguiente entrada y la tarjeta QR asignada.</CardDescription>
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
                                        <TableHead>Tarjeta QR</TableHead>
                                        <TableHead>Nombre</TableHead>
                                        <TableHead>Hora salida</TableHead>
                                        <TableHead>Hora entrada</TableHead>
                                        <TableHead>Diferencia (min)</TableHead>
                                        <TableHead>Contratista</TableHead>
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
                                                <TableCell className="font-mono text-xs">{row.tarjeta_qr}</TableCell>
                                                <TableCell>{row.nombre}</TableCell>
                                                <TableCell>{row.hora_salida ?? '-'}</TableCell>
                                                <TableCell>{row.hora_entrada ?? '-'}</TableCell>
                                                <TableCell>{row.diferencia_minutos ?? '-'}</TableCell>
                                                <TableCell>{row.contratista}</TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                        <p className="text-xs text-muted-foreground">Total salidas: {rows.length}</p>
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
