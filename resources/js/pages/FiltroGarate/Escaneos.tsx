import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { Head, Link } from '@inertiajs/react';
import {
    Calendar,
    Filter,
    Search,
    ArrowLeft,
    ArrowRight,
} from 'lucide-react';
import { useMemo } from 'react';

interface Props {
    escaneos: {
        data: Array<{
            id: number;
            qr: string;
            tipo: string;
            filtro: number;
            filtroNombre: string;
            fecha: string;
            direccionLabel: string;
            direccionClass: string;
        }>;
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
        from: number;
        to: number;
    };
    filtros: Array<{ id: number; name: string }>;
    filters: {
        desde?: string;
        hasta?: string;
        filtro?: string;
        tipo?: string;
        search?: string;
    };
}

export default function FiltroGarateEscaneos({
    escaneos,
    filtros,
    filters,
}: Props) {
    const rows = escaneos.data;

    return (
        <AppLayout>
            <Head title="Filtro Garate - Escaneos" />
            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Historial de Escaneos
                        </h1>
                        <p className="text-muted-foreground">
                            Consulta paginada de todos los registros de escaneo.
                        </p>
                    </div>
                    <Link href="/filtro-garate">
                        <Button variant="outline">
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Volver al Dashboard
                        </Button>
                    </Link>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Filtrar por rango de fechas, filtro, tipo y QR.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="grid gap-4 md:grid-cols-6">
                            <div className="space-y-2">
                                <label className="text-sm font-medium">
                                    Desde
                                </label>
                                <Input
                                    type="date"
                                    value={filters.desde ?? ''}
                                    className="w-full"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium">
                                    Hasta
                                </label>
                                <Input
                                    type="date"
                                    value={filters.hasta ?? ''}
                                    className="w-full"
                                />
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium">
                                    Filtro
                                </label>
                                <Select
                                    value={filters.filtro ?? ''}
                                    onValueChange={() => {}}
                                    className="w-full"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Todos" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">Todos</SelectItem>
                                        {filtros.map((f) => (
                                            <SelectItem
                                                key={f.id}
                                                value={f.id.toString()}
                                            >
                                                {f.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium">
                                    Tipo
                                </label>
                                <Select
                                    value={filters.tipo ?? ''}
                                    onValueChange={() => {}}
                                    className="w-full"
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Todos" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="">Todos</SelectItem>
                                        <SelectItem value="entrada">
                                            Entrada
                                        </SelectItem>
                                        <SelectItem value="salida">
                                            Salida
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-2">
                                <label className="text-sm font-medium">
                                    Buscar QR
                                </label>
                                <Input
                                    type="text"
                                    value={filters.search ?? ''}
                                    placeholder="QR..."
                                    className="w-full"
                                />
                            </div>
                            <div className="flex items-end">
                                <Button className="w-full">
                                    <Search className="mr-2 h-4 w-4" />
                                    Aplicar
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Registros ({escaneos.total})</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>QR</TableHead>
                                        <TableHead>Tipo</TableHead>
                                        <TableHead>Filtro</TableHead>
                                        <TableHead>Fecha</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {rows.length === 0 ? (
                                        <TableRow>
                                            <TableCell
                                                colSpan={4}
                                                className="py-8 text-center text-muted-foreground"
                                            >
                                                Sin registros
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        rows.map((e) => (
                                            <TableRow key={e.id}>
                                                <TableCell className="font-mono text-xs">
                                                    {e.qr}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant="outline"
                                                        className={e.direccionClass}
                                                    >
                                                        {e.direccionLabel}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-sm">
                                                    {e.filtroNombre}
                                                </TableCell>
                                                <TableCell className="text-right text-sm text-muted-foreground">
                                                    {new Date(e.fecha).toLocaleString(
                                                        'es-CL',
                                                    )}
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>

                        {escaneos.total > 0 && (
                            <div className="mt-4 flex items-center justify-between">
                                <div className="text-xs text-muted-foreground">
                                    Mostrando{' '}
                                    <span className="font-medium">
                                        {escaneos.from} a {escaneos.to}
                                    </span>{' '}
                                    de {escaneos.total}
                                </div>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={!escaneos.prev_page_url}
                                    >
                                        <ArrowLeft className="mr-1 h-3 w-3" />
                                        Anterior
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={!escaneos.next_page_url}
                                    >
                                        Siguiente
                                        <ArrowRight className="ml-1 h-3 w-3" />
                                    </Button>
                                </div>
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>
        </AppLayout>
    );
}
