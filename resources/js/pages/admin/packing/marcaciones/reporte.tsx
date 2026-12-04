import { AppLayout } from '@/layouts/app';
import { Head, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Download, Search, Download as DownloadIcon } from 'lucide-react';
import { useState } from 'react';

interface MarcacionPackingItem {
    id: number;
    marcado_en: string | null;
    trabajador: string | null;
    documento: string | null;
    contratista: string | null;
    contratista_id: number | null;
    numero_serie: string;
    codigo_qr: string;
    ubicacion: string | null;
    device_id: string | null;
    sync_batch_id: string | null;
}

interface TurnoOption {
    id: number;
    nombre: string;
    hora_inicio: string;
    hora_fin: string;
}

interface ContratistaOption {
    id: number;
    nombre: string;
}

interface UbicacionOption {
    id: number;
    nombre: string;
}

interface KPIs {
    total: number;
    trabajadores_unicos: number;
    contratistas_unicos: number;
}

interface Filters {
    date_from: string;
    date_to: string;
    contratista_ids: number[];
    turno_id: string;
}

interface Props {
    marcaciones: MarcacionPackingItem[];
    turnos: TurnoOption[];
    contratistas: ContratistaOption[];
    ubicaciones: UbicacionOption[];
    filters: Filters;
    kpis: KPIs;
    is_single_day: boolean;
    exportUrl: string;
}

export default function PackingMarcacionesReport({
    marcaciones,
    turnos,
    contratistas,
    ubicaciones,
    filters,
    kpis,
    is_single_day,
    exportUrl,
}: Props) {
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [selectedContratistaIds, setSelectedContratistaIds] = useState<number[]>(filters.contratista_ids);
    const [turnoId, setTurnoId] = useState<string>(() => {
        const initial = filters.turno_id;
        return initial && initial !== '' ? initial : 'all';
    });

    const toggleContratista = (id: number) => {
        setSelectedContratistaIds((prev) =>
            prev.includes(id) ? prev.filter((i) => i !== id) : [...prev, id],
        );
    };

    const handleSearch = () => {
        const params: Record<string, string | number[]> = {
            date_from: dateFrom || '',
            date_to: dateTo || '',
            contratista_ids: selectedContratistaIds,
            ...(turnoId && turnoId !== 'all' ? { turno_id: turnoId } : {}),
        };

        router.get('/admin/packing/marcaciones/reporte', params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            date_from: dateFrom || '',
            date_to: dateTo || '',
            ...(selectedContratistaIds.length > 0
                ? { contratista_ids: selectedContratistaIds.join(',') }
                : {}),
            ...(turnoId && turnoId !== 'all' ? { turno_id: turnoId } : {}),
        });

        window.location.href = `/admin/packing/marcaciones/reporte/export?${params.toString()}`;
    };

    const handleClear = () => {
        setDateFrom('');
        setDateTo('');
        setSelectedContratistaIds([]);
        setTurnoId('all');

        router.get('/admin/packing/marcaciones/reporte', {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const isContratistaSelected = (id: number) => selectedContratistaIds.includes(id);

    return (
        <>
            <Head title="Reporte Marcaciones Packing" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">Reporte Marcaciones Packing</h1>
                        <p className="text-muted-foreground">
                            Consulta y exporta marcaciones de packing por rango de fecha, contratista y turno.
                        </p>
                    </div>
                    <Button onClick={handleExport}>
                        <Download className="mr-2 h-4 w-4" />
                        Exportar a Excel
                    </Button>
                </div>

                {/* KPIs */}
                <Card className="grid gap-4 md:grid-cols-3">
                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">Total Marcaciones</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{kpis.total}</div>
                    </CardContent>

                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">Trabajadores Únicos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{kpis.trabajadores_unicos}</div>
                    </CardContent>

                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">Contratistas Únicos</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">{kpis.contratistas_unicos}</div>
                    </CardContent>
                </Card>

                {/* Filtros */}
                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Filtre por rango de fecha, contratista y turno (solo aplica cuando el rango es un solo día).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <div className="space-y-2">
                                <Label htmlFor="date_from">Desde</Label>
                                <Input
                                    id="date_from"
                                    type="date"
                                    value={dateFrom}
                                    onChange={(event) => setDateFrom(event.target.value)}
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="date_to">Hasta</Label>
                                <Input
                                    id="date_to"
                                    type="date"
                                    value={dateTo}
                                    onChange={(event) => setDateTo(event.target.value)}
                                />
                            </div>
                            {is_single_day && (
                                <div className="space-y-2">
                                    <Label htmlFor="turno_id">Turno</Label>
                                    <Select value={turnoId} onValueChange={setTurnoId}>
                                        <SelectTrigger id="turno_id">
                                            <SelectValue placeholder="Todos los turnos" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="all">Todos los turnos</SelectItem>
                                            {turnos.map((turno) => {
                                            const id = turno.id ?? 0;
                                            return (
                                                <SelectItem
                                                    key={id}
                                                    value={id.toString()}
                                                >
                                                    {turno.nombre} ({turno.hora_inicio} - {turno.hora_fin})
                                                </SelectItem>
                                            );
                                        })}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                            <div className="space-y-2">
                                <Label>Contratistas</Label>
                                <div className="max-h-48 overflow-y-auto rounded-md border p-2 space-y-1">
                                    {contratistas.map((c) => (
                                        <label
                                            key={c.id}
                                            className="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-muted select-none"
                                        >
                                            <Checkbox
                                                checked={isContratistaSelected(c.id)}
                                                onCheckedChange={(checked) =>
                                                    toggleContratista(c.id)
                                                }
                                            />
                                            <span className="text-sm">{c.nombre}</span>
                                        </label>
                                    ))}
                                    {contratistas.length === 0 && (
                                        <p className="text-sm text-muted-foreground">Sin contratistas disponibles</p>
                                    )}
                                </div>
                            </div>
                        </div>

                        <div className="flex items-end gap-2 mt-4">
                            <Button className="flex-1" onClick={handleSearch}>
                                <Search className="mr-2 h-4 w-4" />
                                Buscar
                            </Button>
                            <Button variant="outline" onClick={handleClear}>
                                Limpiar
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                {/* Listado */}
                <Card>
                    <CardHeader>
                        <CardTitle>Marcaciones</CardTitle>
                        <CardDescription>
                            {marcaciones.length} registro(s) encontrado(s)
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Marcado en</TableHead>
                                    <TableHead>Trabajador</TableHead>
                                    <TableHead>Documento</TableHead>
                                    <TableHead>Contratista</TableHead>
                                    <TableHead>Tarjeta</TableHead>
                                    <TableHead>QR</TableHead>
                                    <TableHead>Ubicación</TableHead>
                                    <TableHead className="text-right">Dispositivo</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {marcaciones.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={8} className="text-center py-8">
                                            No hay marcaciones registradas con los filtros seleccionados.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    marcaciones.map((m) => (
                                        <TableRow key={m.id}>
                                            <TableCell className="font-medium">
                                                {m.marcado_en ?? '-'}
                                            </TableCell>
                                            <TableCell>{m.trabajador ?? '-'}</TableCell>
                                            <TableCell>{m.documento ?? '-'}</TableCell>
                                            <TableCell>{m.contratista ?? '-'}</TableCell>
                                            <TableCell>{m.numero_serie}</TableCell>
                                            <TableCell>{m.codigo_qr}</TableCell>
                                            <TableCell>{m.ubicacion ?? '-'}</TableCell>
                                            <TableCell className="text-right">{m.device_id ?? '-'}</TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

PackingMarcacionesReport.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
