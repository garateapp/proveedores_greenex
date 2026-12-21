import { Head, Link, router } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Badge } from '@/components/ui/badge';
import { Download, Search, Download as DownloadIcon } from 'lucide-react';
import { useState } from 'react';

interface DetalleItem {
    fecha: string;
    trabajador: string;
    documento: string;
    contratista: string;
    contratista_id: number | null;
    ubicacion_id: number | null;
    turno: string | null;
    tipo_turno: string | null;
    horas: number;
    valor_hora: number;
    costo_hora: number;
    tiene_almuerzo: boolean;
    valor_almuerzo: number;
    costo_almuerzo: number;
    total_dia: number;
    marcaciones: number;
}

interface ContratistaOption {
    id: number;
    nombre: string;
}

interface Totales {
    horas: number;
    costo_hora: number;
    costo_almuerzo: number;
    total: number;
    trabajadores: number;
    dias: number;
}

interface Parametros {
    valor_hora_contratista: number;
    valor_ticket_almuerzo: number;
}

interface ResumenContratista {
    contratista: string;
    trabajadores: number;
    dias: number;
    horas: number;
    costo_total: number;
}

interface Filters {
    date_from: string;
    date_to: string;
    contratista_ids: number[];
    periodo: string;
}

interface Props {
    detalle: DetalleItem[];
    resumen_contratistas: ResumenContratista[];
    totales: Totales;
    contratistas: ContratistaOption[];
    parametros: Parametros;
    filters: Filters;
}

export default function CostoManoObraReport({
    detalle,
    resumen_contratistas,
    totales,
    contratistas,
    parametros,
    filters,
}: Props) {
    const [dateFrom, setDateFrom] = useState(filters.date_from);
    const [dateTo, setDateTo] = useState(filters.date_to);
    const [periodo, setPeriodo] = useState(filters.periodo || 'diario');
    const [selectedContratistaIds, setSelectedContratistaIds] =
        useState<number[]>(filters.contratista_ids);

    const toggleContratista = (id: number) => {
        setSelectedContratistaIds((prev) =>
            prev.includes(id) ? prev.filter((i) => i !== id) : [...prev, id],
        );
    };

    const handleSearch = () => {
        const params: Record<string, string | number[]> = {
            date_from: dateFrom || '',
            date_to: dateTo || '',
            periodo,
            ...(selectedContratistaIds.length > 0
                ? { contratista_ids: selectedContratistaIds.join(',') }
                : {}),
        };

        router.get('/admin/reportes/costo-mano-obra', params, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const handleExport = () => {
        const params = new URLSearchParams({
            date_from: dateFrom || '',
            date_to: dateTo || '',
            periodo,
            ...(selectedContratistaIds.length > 0
                ? { contratista_ids: selectedContratistaIds.join(',') }
                : {}),
        });

        window.location.href = `/admin/reportes/costo-mano-obra/export?${params.toString()}`;
    };

    const handleClear = () => {
        setDateFrom('');
        setDateTo('');
        setPeriodo('diario');
        setSelectedContratistaIds([]);

        router.get('/admin/reportes/costo-mano-obra', {}, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    const isContratistaSelected = (id: number) =>
        selectedContratistaIds.includes(id);

    return (
        <>
            <Head title="Costo de Mano de Obra" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Costo de Mano de Obra Contratista
                        </h1>
                        <p className="text-muted-foreground">
                            Reporte basado en marcaciones_packing, horas del turno
                            y valores parametrizados.
                        </p>
                    </div>
                    <Button onClick={handleExport}>
                        <Download className="mr-2 h-4 w-4" />
                        Exportar a Excel
                    </Button>
                </div>

                {/* Parámetros utilizados */}
                <Card className="grid gap-4 md:grid-cols-2">
                    <CardHeader className="grid-cols-2">
                        <CardTitle className="text-sm font-normal text-muted-foreground">
                            Valor Hora Contratista
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            ${parametros.valor_hora_contratista.toLocaleString(
                                'es-CL',
                                { minimumFractionDigits: 2 },
                            )}
                        </div>
                    </CardContent>

                    <CardHeader className="grid-cols-2">
                        <CardTitle className="text-sm font-normal text-muted-foreground">
                            Valor Ticket Almuerzo
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            ${parametros.valor_ticket_almuerzo.toLocaleString(
                                'es-CL',
                                { minimumFractionDigits: 2 },
                            )}
                        </div>
                    </CardContent>
                </Card>

                {/* KPIs totales */}
                <Card className="grid gap-4 md:grid-cols-3">
                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">
                            Horas Totales
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            {totales.horas.toLocaleString('es-CL', {
                                minimumFractionDigits: 2,
                            })}
                        </div>
                    </CardContent>

                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">
                            Costo Hora
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            ${totales.costo_hora.toLocaleString('es-CL', {
                                minimumFractionDigits: 2,
                            })}
                        </div>
                    </CardContent>

                    <CardHeader className="grid-cols-3">
                        <CardTitle className="text-sm font-normal text-muted-foreground">
                            Costo Total
                        </CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="text-2xl font-bold">
                            ${totales.total.toLocaleString('es-CL', {
                                minimumFractionDigits: 2,
                            })}
                        </div>
                    </CardContent>
                </Card>

                {/* Filtros */}
                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Filtre por rango de fecha, período, y contratista.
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
                                    onChange={(event) =>
                                        setDateFrom(event.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="date_to">Hasta</Label>
                                <Input
                                    id="date_to"
                                    type="date"
                                    value={dateTo}
                                    onChange={(event) =>
                                        setDateTo(event.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-2">
                                <Label htmlFor="periodo">Período</Label>
                                <Select
                                    value={periodo}
                                    onValueChange={setPeriodo}
                                >
                                    <SelectTrigger id="periodo">
                                        <SelectValue
                                            placeholder="Diario"
                                        />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="diario">
                                            Diario
                                        </SelectItem>
                                        <SelectItem value="semanal">
                                            Semanal
                                        </SelectItem>
                                        <SelectItem value="mensual">
                                            Mensual
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-2">
                                <Label>Contratistas</Label>
                                <div className="max-h-48 overflow-y-auto rounded-md border p-2 space-y-1">
                                    {contratistas.map((c) => (
                                        <label
                                            key={c.id}
                                            className="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-muted select-none"
                                        >
                                            <input
                                                type="checkbox"
                                                checked={
                                                    isContratistaSelected(c.id)
                                                }
                                                onChange={() =>
                                                    toggleContratista(c.id)
                                                }
                                                className="rounded border-input text-primary bg-background hover:bg-accent focus-visible:ring-ring focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground"
                                            />
                                            <span className="text-sm">
                                                {c.nombre}
                                            </span>
                                        </label>
                                    ))}
                                    {contratistas.length === 0 && (
                                        <p className="text-sm text-muted-foreground">
                                            Sin contratistas disponibles
                                        </p>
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

                {/* Resumen por contratista */}
                <Card>
                    <CardHeader>
                        <CardTitle>Resumen por Contratista</CardTitle>
                        <CardDescription>
                            {resumen_contratistas.length} contratista(s)
                            encontrado(s).
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Contratista</TableHead>
                                    <TableHead className="text-right">
                                        Trabajadores
                                    </TableHead>
                                    <TableHead className="text-right">Días</TableHead>
                                    <TableHead className="text-right">Horas</TableHead>
                                    <TableHead className="text-right">
                                        Costo Total
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {resumen_contratistas.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={5} className="text-center py-8">
                                            No hay datos con los filtros seleccionados.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    resumen_contratistas.map((r) => (
                                        <TableRow key={r.contratista}>
                                            <TableCell className="font-medium">
                                                {r.contratista}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {r.trabajadores}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {r.dias}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {r.horas.toLocaleString('es-CL', {
                                                    minimumFractionDigits: 2,
                                                })}
                                            </TableCell>
                                            <TableCell className="text-right font-medium">
                                                ${r.costo_total.toLocaleString(
                                                    'es-CL',
                                                    { minimumFractionDigits: 2 },
                                                )}
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {/* Detalle */}
                <Card>
                    <CardHeader>
                        <CardTitle>Detalle por Trabajador y Fecha</CardTitle>
                        <CardDescription>
                            {detalle.length} registro(s) encontrado(s).
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Fecha</TableHead>
                                    <TableHead>Trabajador</TableHead>
                                    <TableHead>Documento</TableHead>
                                    <TableHead>Contratista</TableHead>
                                    <TableHead>Ubicación</TableHead>
                                    <TableHead>Turno</TableHead>
                                    <TableHead>Tipo Turno</TableHead>
                                    <TableHead className="text-right">Horas</TableHead>
                                    <TableHead className="text-right">Valor Hora</TableHead>
                                    <TableHead className="text-right">Costo Hora</TableHead>
                                    <TableHead className="text-center">Almuerzo</TableHead>
                                    <TableHead className="text-right">Total Día</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {detalle.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={12} className="text-center py-8">
                                            No hay registros con los filtros seleccionados.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    detalle.map((d) => (
                                        <TableRow key={d.fecha + d.documento}>
                                            <TableCell className="font-medium">
                                                {d.fecha}
                                            </TableCell>
                                            <TableCell>{d.trabajador}</TableCell>
                                            <TableCell>{d.documento}</TableCell>
                                            <TableCell>{d.contratista}</TableCell>
                                            <TableCell className="text-sm">
                                                {d.ubicacion_id ?? '-'}
                                            </TableCell>
                                            <TableCell>{d.turno ?? '-'}</TableCell>
                                            <TableCell>
                                                <Badge
                                                    variant={
                                                        d.tipo_turno ===
                                                        'nocturno'
                                                            ? 'destructive'
                                                            : 'default'
                                                    }
                                                >
                                                    {d.tipo_turno ===
                                                    'nocturno'
                                                        ? 'Nocturno'
                                                        : 'Diurno'}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                {d.horas.toLocaleString('es-CL', {
                                                    minimumFractionDigits: 2,
                                                })}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                ${d.valor_hora.toLocaleString(
                                                    'es-CL',
                                                    { minimumFractionDigits: 2 },
                                                )}
                                            </TableCell>
                                            <TableCell className="text-right">
                                                ${d.costo_hora.toLocaleString(
                                                    'es-CL',
                                                    { minimumFractionDigits: 2 },
                                                )}
                                            </TableCell>
                                            <TableCell className="text-center">
                                                <Badge
                                                    variant={
                                                        d.tiene_almuerzo
                                                            ? 'default'
                                                            : 'secondary'
                                                    }
                                                >
                                                    {d.tiene_almuerzo
                                                        ? 'Sí'
                                                        : 'No'}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right font-medium">
                                                ${d.total_dia.toLocaleString(
                                                    'es-CL',
                                                    { minimumFractionDigits: 2 },
                                                )}
                                            </TableCell>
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

CostoManoObraReport.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
