import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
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
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import AppLayout from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import {
    ArrowRightLeft,
    Ban,
    Check,
    Clock,
    Download,
    FileQuestion,
    Search,
    X,
    type LucideIcon,
} from 'lucide-react';
import { useState } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Personal', href: '/trabajadores' },
    { title: 'Matriz Documentación', href: '/trabajadores/documentacion' },
];

type EstadoCelda =
    | 'vigente'
    | 'faltante'
    | 'otro_contratista'
    | 'vencido'
    | 'pendiente_validacion'
    | 'rechazado';

type Periodicidad = 'mensual' | 'trimestral' | 'semestral' | 'anual' | 'unico';

interface Celda {
    estado: EstadoCelda;
    motivo: string | null;
    documento_id: number | null;
    fecha: string | null;
    fecha_vencimiento: string | null;
}

interface TipoDocumento {
    id: number;
    nombre: string;
    codigo: string;
    periodicidad: Periodicidad;
}

interface FilaTrabajador {
    id: string;
    documento: string;
    nombre_completo: string;
    estado: 'activo' | 'inactivo';
    contratista: { id: number | null; razon_social: string | null };
    celdas: Record<string, Celda>;
    total: number;
    vigentes: number;
    faltantes: number;
}

interface Pagination<T> {
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    data: T[];
}

interface Props {
    tipos_documentos: TipoDocumento[];
    trabajadores: Pagination<FilaTrabajador>;
    resumen: { en_pagina: number; completos: number; con_faltantes: number };
    filters: { search: string; estado: string; contratista_id: string };
    contratistas: { value: number; label: string }[];
}

const periodicidadLabel: Record<Periodicidad, string> = {
    mensual: 'Mensual',
    trimestral: 'Trimestral',
    semestral: 'Semestral',
    anual: 'Anual',
    unico: 'Único',
};

const celdaConfig: Record<
    EstadoCelda,
    { label: string; icon: LucideIcon; className: string }
> = {
    vigente: {
        label: 'Vigente',
        icon: Check,
        className:
            'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-700 dark:bg-emerald-950 dark:text-emerald-300',
    },
    faltante: {
        label: 'Falta',
        icon: X,
        className:
            'border-red-300 bg-red-50 text-red-700 dark:border-red-700 dark:bg-red-950 dark:text-red-300',
    },
    otro_contratista: {
        label: 'Otro contratista',
        icon: ArrowRightLeft,
        className:
            'border-amber-300 bg-amber-50 text-amber-700 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-300',
    },
    vencido: {
        label: 'Vencido',
        icon: Clock,
        className:
            'border-orange-300 bg-orange-50 text-orange-700 dark:border-orange-700 dark:bg-orange-950 dark:text-orange-300',
    },
    pendiente_validacion: {
        label: 'Pendiente',
        icon: FileQuestion,
        className:
            'border-sky-300 bg-sky-50 text-sky-700 dark:border-sky-700 dark:bg-sky-950 dark:text-sky-300',
    },
    rechazado: {
        label: 'Rechazado',
        icon: Ban,
        className:
            'border-rose-300 bg-rose-50 text-rose-700 dark:border-rose-700 dark:bg-rose-950 dark:text-rose-300',
    },
};

function CeldaMatriz({
    celda,
    tipoDocumento,
}: {
    celda: Celda;
    tipoDocumento: TipoDocumento;
}) {
    const config = celdaConfig[celda.estado];
    const Icon = config.icon;
    const detalle = [
        celda.motivo,
        celda.fecha ? `Fecha: ${celda.fecha}` : null,
        celda.fecha_vencimiento ? `Vence: ${celda.fecha_vencimiento}` : null,
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <Tooltip>
            <TooltipTrigger asChild>
                <span
                    className={cn(
                        'inline-flex size-7 items-center justify-center rounded-md border',
                        config.className,
                    )}
                    aria-label={`${tipoDocumento.nombre}: ${config.label}`}
                >
                    <Icon className="size-4" />
                </span>
            </TooltipTrigger>
            <TooltipContent side="top" className="max-w-64">
                <p className="font-medium">{tipoDocumento.nombre}</p>
                <p className="text-xs text-muted-foreground">{detalle}</p>
                {celda.documento_id !== null && (
                    <a
                        href={`/documentos-trabajadores/${celda.documento_id}/preview`}
                        target="_blank"
                        rel="noreferrer"
                        className="mt-1 block text-xs underline"
                    >
                        Ver documento
                    </a>
                )}
            </TooltipContent>
        </Tooltip>
    );
}

export default function TrabajadorDocumentacionIndex({
    tipos_documentos,
    trabajadores,
    resumen,
    filters,
    contratistas,
}: Props) {
    const page = usePage<SharedData>();
    const isAdmin = page.props.auth?.user?.isAdmin ?? false;

    const [search, setSearch] = useState(filters.search ?? '');
    const [estado, setEstado] = useState(filters.estado ?? '');
    const [contratistaId, setContratistaId] = useState(
        filters.contratista_id ?? '',
    );

    const applyFilters = (overrides: Record<string, string> = {}) => {
        const payload: Record<string, string> = {};

        if (search.trim()) {
            payload.search = search.trim();
        }

        if (estado) {
            payload.estado = estado;
        }

        if (isAdmin && contratistaId) {
            payload.contratista_id = contratistaId;
        }

        router.get(
            '/trabajadores/documentacion',
            { ...payload, ...overrides },
            {
                preserveState: true,
                preserveScroll: true,
            },
        );
    };

    const clearFilters = () => {
        setSearch('');
        setEstado('');
        setContratistaId('');
        router.get('/trabajadores/documentacion', {}, { preserveState: true });
    };

    const buildExportHref = (): string => {
        const params = new URLSearchParams();

        if (search.trim()) {
            params.set('search', search.trim());
        }

        if (estado) {
            params.set('estado', estado);
        }

        if (isAdmin && contratistaId) {
            params.set('contratista_id', contratistaId);
        }

        return `/trabajadores/documentacion/export?${params.toString()}`;
    };

    const buildPageHref = (pageNumber: number): string => {
        const params = new URLSearchParams();

        if (filters.search) {
            params.set('search', filters.search);
        }

        if (filters.estado) {
            params.set('estado', filters.estado);
        }

        if (filters.contratista_id) {
            params.set('contratista_id', filters.contratista_id);
        }

        params.set('page', String(pageNumber));

        return `/trabajadores/documentacion?${params.toString()}`;
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Matriz de Documentación" />

            <div className="space-y-6">
                <div className="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Matriz de Documentación
                        </h1>
                        <p className="text-muted-foreground">
                            Documentación obligatoria vigente por trabajador y
                            contratista actual
                        </p>
                    </div>
                    <div className="flex flex-wrap items-center gap-2">
                        <Button asChild variant="outline">
                            <a href={buildExportHref()}>
                                <Download className="mr-2 h-4 w-4" />
                                Exportar Excel
                            </a>
                        </Button>
                        <Badge variant="outline">
                            {resumen.en_pagina} en esta página
                        </Badge>
                        <Badge variant="default">
                            {resumen.completos} completos
                        </Badge>
                        <Badge variant="destructive">
                            {resumen.con_faltantes} con faltantes
                        </Badge>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Busque trabajadores o limite la matriz por
                            contratista
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-4 md:grid-cols-4">
                            <div className="space-y-2">
                                <Label htmlFor="busqueda">Búsqueda</Label>
                                <div className="relative">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        id="busqueda"
                                        value={search}
                                        onChange={(event) =>
                                            setSearch(event.target.value)
                                        }
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter') {
                                                applyFilters();
                                            }
                                        }}
                                        placeholder="Nombre, apellido o RUT"
                                        className="pl-9"
                                    />
                                </div>
                            </div>
                            <div className="space-y-2">
                                <Label>Estado</Label>
                                <Select
                                    value={estado || 'todos'}
                                    onValueChange={(value) =>
                                        setEstado(
                                            value === 'todos' ? '' : value,
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="todos">
                                            Todos
                                        </SelectItem>
                                        <SelectItem value="activo">
                                            Activo
                                        </SelectItem>
                                        <SelectItem value="inactivo">
                                            Inactivo
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            {isAdmin && (
                                <div className="space-y-2">
                                    <Label>Contratista</Label>
                                    <Select
                                        value={contratistaId || 'todos'}
                                        onValueChange={(value) =>
                                            setContratistaId(
                                                value === 'todos' ? '' : value,
                                            )
                                        }
                                    >
                                        <SelectTrigger className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="todos">
                                                Todos
                                            </SelectItem>
                                            {contratistas.map((contratista) => (
                                                <SelectItem
                                                    key={contratista.value}
                                                    value={String(
                                                        contratista.value,
                                                    )}
                                                >
                                                    {contratista.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                            <div className="flex items-end gap-2">
                                <Button onClick={() => applyFilters()}>
                                    Aplicar
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={clearFilters}
                                >
                                    Limpiar
                                </Button>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Leyenda</CardTitle>
                        <CardDescription>
                            Un documento mensual se considera vigente solo si
                            tiene 30 días o menos
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-wrap gap-4">
                        {(Object.keys(celdaConfig) as EstadoCelda[]).map(
                            (estadoCelda) => {
                                const config = celdaConfig[estadoCelda];
                                const Icon = config.icon;

                                return (
                                    <div
                                        key={estadoCelda}
                                        className="flex items-center gap-2 text-sm"
                                    >
                                        <span
                                            className={cn(
                                                'inline-flex size-6 items-center justify-center rounded-md border',
                                                config.className,
                                            )}
                                        >
                                            <Icon className="size-3.5" />
                                        </span>
                                        <span>{config.label}</span>
                                    </div>
                                );
                            },
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Detalle por trabajador</CardTitle>
                        <CardDescription>
                            Cada celda indica si el documento exigido está
                            vigente para el contratista actual
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {tipos_documentos.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                No hay documentos obligatorios configurados para
                                trabajadores.
                            </p>
                        ) : (
                            <div className="overflow-x-auto">
                                <Table className="min-w-[1100px]">
                                    <TableHeader>
                                        <TableRow>
                                            <TableHead className="sticky left-0 z-20 min-w-56 bg-background">
                                                Trabajador
                                            </TableHead>
                                            <TableHead className="min-w-40">
                                                Contratista
                                            </TableHead>
                                            {tipos_documentos.map((tipo) => (
                                                <TableHead
                                                    key={tipo.id}
                                                    className="min-w-20 text-center"
                                                >
                                                    <div
                                                        title={`${tipo.nombre} (${periodicidadLabel[tipo.periodicidad]})`}
                                                    >
                                                        <span className="block text-xs font-semibold">
                                                            {tipo.codigo}
                                                        </span>
                                                        <span className="block text-[10px] font-normal text-muted-foreground">
                                                            {
                                                                periodicidadLabel[
                                                                    tipo
                                                                        .periodicidad
                                                                ]
                                                            }
                                                        </span>
                                                    </div>
                                                </TableHead>
                                            ))}
                                            <TableHead className="text-center">
                                                Faltantes
                                            </TableHead>
                                        </TableRow>
                                    </TableHeader>
                                    <TableBody>
                                        {trabajadores.data.length === 0 ? (
                                            <TableRow>
                                                <TableCell
                                                    colSpan={
                                                        tipos_documentos.length +
                                                        3
                                                    }
                                                    className="py-10 text-center text-muted-foreground"
                                                >
                                                    No hay trabajadores para los
                                                    filtros seleccionados.
                                                </TableCell>
                                            </TableRow>
                                        ) : (
                                            trabajadores.data.map((fila) => (
                                                <TableRow key={fila.id}>
                                                    <TableCell className="sticky left-0 z-10 bg-background">
                                                        <Link
                                                            href={`/trabajadores/${fila.id}/edit`}
                                                            className="hover:underline"
                                                        >
                                                            <span className="block font-medium">
                                                                {
                                                                    fila.nombre_completo
                                                                }
                                                            </span>
                                                            <span className="block text-xs text-muted-foreground">
                                                                {fila.documento}
                                                            </span>
                                                        </Link>
                                                    </TableCell>
                                                    <TableCell className="text-sm">
                                                        {fila.contratista
                                                            .razon_social ??
                                                            '—'}
                                                    </TableCell>
                                                    {tipos_documentos.map(
                                                        (tipo) => (
                                                            <TableCell
                                                                key={tipo.id}
                                                                className="text-center"
                                                            >
                                                                <CeldaMatriz
                                                                    celda={
                                                                        fila
                                                                            .celdas[
                                                                            String(
                                                                                tipo.id,
                                                                            )
                                                                        ]
                                                                    }
                                                                    tipoDocumento={
                                                                        tipo
                                                                    }
                                                                />
                                                            </TableCell>
                                                        ),
                                                    )}
                                                    <TableCell className="text-center">
                                                        <Badge
                                                            variant={
                                                                fila.faltantes ===
                                                                0
                                                                    ? 'default'
                                                                    : 'destructive'
                                                            }
                                                        >
                                                            {fila.faltantes}/
                                                            {fila.total}
                                                        </Badge>
                                                    </TableCell>
                                                </TableRow>
                                            ))
                                        )}
                                    </TableBody>
                                </Table>
                            </div>
                        )}

                        {trabajadores.last_page > 1 && (
                            <div className="mt-4 flex items-center justify-between">
                                <p className="text-sm text-muted-foreground">
                                    Página {trabajadores.current_page} de{' '}
                                    {trabajadores.last_page}
                                </p>
                                <div className="flex gap-2">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={
                                            trabajadores.current_page === 1
                                        }
                                        asChild
                                    >
                                        <Link
                                            href={buildPageHref(
                                                trabajadores.current_page - 1,
                                            )}
                                            preserveState
                                        >
                                            Anterior
                                        </Link>
                                    </Button>
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        disabled={
                                            trabajadores.current_page ===
                                            trabajadores.last_page
                                        }
                                        asChild
                                    >
                                        <Link
                                            href={buildPageHref(
                                                trabajadores.current_page + 1,
                                            )}
                                            preserveState
                                        >
                                            Siguiente
                                        </Link>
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
