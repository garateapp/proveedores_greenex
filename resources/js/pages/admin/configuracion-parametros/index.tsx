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
import { Plus, Search, Pencil, Trash2, ToggleRight } from 'lucide-react';
import { useState } from 'react';

interface Parametro {
    id: number;
    clave: string;
    valor: number;
    descripcion: string;
    contratista_id: number | null;
    contratista_nombre: string | null;
    ubicacion_id: number | null;
    ubicacion_nombre: string | null;
    turno_tipo: string | null;
    vigente_desde: string;
    vigente_hasta: string;
    is_active: boolean;
    created_at: string;
}

interface Props {
    parametros: {
        data: Parametro[];
        links: any[];
        current_page: number;
        last_page: number;
    };
    filters: {
        search?: string;
    };
}

export default function ConfiguracionParametrosIndex({
    parametros,
    filters,
}: Props) {
    const [search, setSearch] = useState(filters.search || '');

    const handleSearch = () => {
        router.get(
            '/admin/configuracion-parametros',
            { search: search || undefined },
            { preserveState: true },
        );
    };

    const handleDelete = (id: number, clave: string) => {
        if (confirm(`¿Está seguro de eliminar el parámetro "${clave}"?`)) {
            router.delete(`/admin/configuracion-parametros/${id}`, {
                preserveScroll: true,
            });
        }
    };

    const handleToggle = (id: number, isActive: boolean) => {
        router.patch(`/admin/configuracion-parametros/${id}/toggle`, {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Configuración de Parámetros" />

            <div className="space-y-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Configuración de Parámetros
                        </h1>
                        <p className="text-muted-foreground">
                            Mantenedor de ítems de gastos para el cálculo del
                            costo de mano de obra contratista.
                        </p>
                    </div>
                    <Link href="/admin/configuracion-parametros/create">
                        <Button>
                            <Plus className="mr-2 h-4 w-4" />
                            Nuevo Parámetro
                        </Button>
                    </Link>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filtros</CardTitle>
                        <CardDescription>
                            Busque por clave o descripción del parámetro.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="flex gap-4">
                            <div className="flex-1">
                                <Input
                                    placeholder="Buscar por clave o descripción..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                    onKeyDown={(e) => e.key === 'Enter' && handleSearch()}
                                />
                            </div>
                            <Button onClick={handleSearch}>
                                <Search className="mr-2 h-4 w-4" />
                                Buscar
                            </Button>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Clave</TableHead>
                                    <TableHead>Descripción</TableHead>
                                    <TableHead className="text-right">Valor</TableHead>
                                    <TableHead>Contratista</TableHead>
                                    <TableHead>Ubicación</TableHead>
                                    <TableHead>Turno</TableHead>
                                    <TableHead>Vigente Desde</TableHead>
                                    <TableHead>Vigente Hasta</TableHead>
                                    <TableHead className="text-center">Estado</TableHead>
                                    <TableHead className="text-right">Acciones</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {parametros.data.length === 0 ? (
                                    <TableRow>
                                        <TableCell colSpan={10} className="text-center py-8">
                                            No se encontraron parámetros.
                                        </TableCell>
                                    </TableRow>
                                ) : (
                                    parametros.data.map((p) => (
                                        <TableRow key={p.id}>
                                            <TableCell className="font-medium font-mono">
                                                {p.clave}
                                            </TableCell>
                                            <TableCell>{p.descripcion}</TableCell>
                                            <TableCell className="text-right">
                                                ${p.valor.toLocaleString('es-CL', {
                                                    minimumFractionDigits: 2,
                                                })}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {p.contratista_nombre ?? 'Todos'}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {p.ubicacion_nombre ?? 'Todas'}
                                            </TableCell>
                                            <TableCell className="text-sm">
                                                {p.turno_tipo
                                                    ? p.turno_tipo === 'nocturno'
                                                        ? 'Nocturno'
                                                        : 'Diurno'
                                                    : 'Todos'}
                                            </TableCell>
                                            <TableCell>{p.vigente_desde}</TableCell>
                                            <TableCell>{p.vigente_hasta}</TableCell>
                                            <TableCell className="text-center">
                                                <Badge variant={p.is_active ? 'default' : 'secondary'}>
                                                    {p.is_active ? 'Activo' : 'Inactivo'}
                                                </Badge>
                                            </TableCell>
                                            <TableCell className="text-right">
                                                <div className="flex justify-end gap-2">
                                                    <Link
                                                        href={`/admin/configuracion-parametros/${p.id}/edit`}
                                                    >
                                                        <Button variant="ghost" size="sm">
                                                            <Pencil className="h-4 w-4" />
                                                        </Button>
                                                    </Link>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleToggle(p.id, p.is_active)
                                                        }
                                                    >
                                                        {p.is_active ? (
                                                            <ToggleRight className="h-4 w-4 text-muted-foreground" />
                                                        ) : (
                                                            <ToggleRight className="h-4 w-4 text-green-600" />
                                                        )}
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="sm"
                                                        onClick={() =>
                                                            handleDelete(p.id, p.clave)
                                                        }
                                                    >
                                                        <Trash2 className="h-4 w-4 text-destructive" />
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                )}
                            </TableBody>
                        </Table>
                    </CardContent>
                </Card>

                {parametros.last_page > 1 && (
                    <div className="flex justify-center gap-2">
                        {parametros.links.map((link, index) => (
                            <Button
                                key={index}
                                variant={link.active ? 'default' : 'outline'}
                                size="sm"
                                disabled={!link.url}
                                onClick={() => link.url && router.visit(link.url)}
                                dangerouslySetInnerHTML={{ __html: link.label }}
                            />
                        ))}
                    </div>
                )}
            </div>
        </>
    );
}

ConfiguracionParametrosIndex.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
