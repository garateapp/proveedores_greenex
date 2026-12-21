import { Head, Link, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { ArrowLeft } from 'lucide-react';
import { FormEventHandler } from 'react';

interface Option {
    id: number;
    nombre: string;
}

interface Parametro {
    id: number;
    clave: string;
    valor: number;
    descripcion: string;
    contratista_id: number | null;
    ubicacion_id: number | null;
    turno_tipo: string | null;
    vigente_desde: string | null;
    vigente_hasta: string | null;
    is_active: boolean;
}

interface Props {
    parametro: Parametro;
    contratistas: Option[];
    ubicaciones: Option[];
}

export default function EditConfiguracionParametro({
    parametro,
    contratistas,
    ubicaciones,
}: Props) {
    const { data, setData, patch, processing, errors } = useForm({
        clave: parametro.clave,
        valor: parametro.valor.toString(),
        descripcion: parametro.descripcion,
        contratista_id: parametro.contratista_id?.toString() ?? '',
        ubicacion_id: parametro.ubicacion_id?.toString() ?? '',
        turno_tipo: parametro.turno_tipo ?? '',
        vigente_desde: parametro.vigente_desde,
        vigente_hasta: parametro.vigente_hasta,
        is_active: parametro.is_active,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(`/admin/configuracion-parametros/${parametro.id}`);
    };

    return (
        <>
            <Head title="Editar Parámetro" />

            <div className="space-y-6">
                <div className="flex items-center gap-4">
                    <Link href="/admin/configuracion-parametros">
                        <Button variant="ghost" size="sm">
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Volver
                        </Button>
                    </Link>
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Editar Parámetro
                        </h1>
                        <p className="text-muted-foreground">
                            Modifique los datos del parámetro de gasto.
                        </p>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Datos del Parámetro</CardTitle>
                        <CardDescription>
                            Actualice los valores del parámetro seleccionado.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="clave">Clave</Label>
                                    <Input
                                        id="clave"
                                        value={data.clave}
                                        onChange={(e) =>
                                            setData('clave', e.target.value)
                                        }
                                        required
                                    />
                                    {errors.clave && (
                                        <p className="text-sm text-destructive">
                                            {errors.clave}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="valor">Valor</Label>
                                    <Input
                                        id="valor"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        value={data.valor}
                                        onChange={(e) =>
                                            setData('valor', e.target.value)
                                        }
                                        required
                                    />
                                    {errors.valor && (
                                        <p className="text-sm text-destructive">
                                            {errors.valor}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="descripcion">Descripción</Label>
                                    <Input
                                        id="descripcion"
                                        value={data.descripcion}
                                        onChange={(e) =>
                                            setData('descripcion', e.target.value)
                                        }
                                        required
                                    />
                                    {errors.descripcion && (
                                        <p className="text-sm text-destructive">
                                            {errors.descripcion}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="contratista_id">
                                        Contratista (opcional)
                                    </Label>
                                    <select
                                        id="contratista_id"
                                        value={data.contratista_id}
                                        onChange={(e) =>
                                            setData(
                                                'contratista_id',
                                                e.target.value,
                                            )
                                        }
                                        className="border border-input bg-background rounded-md px-3 py-2 text-sm w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="">
                                            Todos (global)
                                        </option>
                                        {contratistas.map((c) => (
                                            <option key={c.id} value={c.id}>
                                                {c.nombre}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.contratista_id && (
                                        <p className="text-sm text-destructive">
                                            {errors.contratista_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="ubicacion_id">
                                        Ubicación (opcional)
                                    </Label>
                                    <select
                                        id="ubicacion_id"
                                        value={data.ubicacion_id}
                                        onChange={(e) =>
                                            setData('ubicacion_id', e.target.value)
                                        }
                                        className="border border-input bg-background rounded-md px-3 py-2 text-sm w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="">
                                            Todas (global)
                                        </option>
                                        {ubicaciones.map((u) => (
                                            <option key={u.id} value={u.id}>
                                                {u.nombre}
                                            </option>
                                        ))}
                                    </select>
                                    {errors.ubicacion_id && (
                                        <p className="text-sm text-destructive">
                                            {errors.ubicacion_id}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="turno_tipo">
                                        Tipo de Turno (opcional)
                                    </Label>
                                    <select
                                        id="turno_tipo"
                                        value={data.turno_tipo}
                                        onChange={(e) =>
                                            setData('turno_tipo', e.target.value)
                                        }
                                        className="border border-input bg-background rounded-md px-3 py-2 text-sm w-full focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
                                    >
                                        <option value="">Todos (global)</option>
                                        <option value="diurno">Diurno</option>
                                        <option value="nocturno">Nocturno</option>
                                    </select>
                                    {errors.turno_tipo && (
                                        <p className="text-sm text-destructive">
                                            {errors.turno_tipo}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="vigente_desde">Vigente Desde</Label>
                                    <Input
                                        id="vigente_desde"
                                        type="date"
                                        value={data.vigente_desde}
                                        onChange={(e) =>
                                            setData(
                                                'vigente_desde',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    {errors.vigente_desde && (
                                        <p className="text-sm text-destructive">
                                            {errors.vigente_desde}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="vigente_hasta">Vigente Hasta</Label>
                                    <Input
                                        id="vigente_hasta"
                                        type="date"
                                        value={data.vigente_hasta}
                                        onChange={(e) =>
                                            setData('vigente_hasta', e.target.value)
                                        }
                                    />
                                    {errors.vigente_hasta && (
                                        <p className="text-sm text-destructive">
                                            {errors.vigente_hasta}
                                        </p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="is_active">Estado</Label>
                                    <select
                                        id="is_active"
                                        value={data.is_active ? '1' : '0'}
                                        onChange={(e) =>
                                            setData(
                                                'is_active',
                                                e.target.value === '1',
                                            )
                                        }
                                        className="border border-input bg-background rounded-md px-3 py-2 text-sm focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <option value="1">Activo</option>
                                        <option value="0">Inactivo</option>
                                    </select>
                                    {errors.is_active && (
                                        <p className="text-sm text-destructive">
                                            {errors.is_active}
                                        </p>
                                    )}
                                </div>
                            </div>

                            <div className="flex gap-4">
                                <Button type="submit" disabled={processing}>
                                    Actualizar Parámetro
                                </Button>
                                <Link href="/admin/configuracion-parametros">
                                    <Button type="button" variant="outline">
                                        Cancelar
                                    </Button>
                                </Link>
                            </div>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </>
    );
}

EditConfiguracionParametro.layout = (page: React.ReactNode) => (
    <AppLayout>{page}</AppLayout>
);
