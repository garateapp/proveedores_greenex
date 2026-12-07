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
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import AppLayout from '@/layouts/app-layout';
import { Head, useForm } from '@inertiajs/react';
import { Plus, Save, Trash2 } from 'lucide-react';
import type React from 'react';
import { useState } from 'react';

interface Props {
    filtros: Array<{
        id: number;
        name: string;
        code: string | null;
        position: number;
        is_active: boolean;
    }>;
}

interface FiltroFormData {
    name: string;
    code: string | null;
    position: number;
    is_active: boolean;
}

export default function FiltroGarateFiltros({ filtros }: Props) {
    const [showDialog, setShowDialog] = useState(false);
    const [editingId, setEditingId] = useState<number | null>(null);

    const form = useForm<FiltroFormData>({
        name: '',
        code: null,
        position: 0,
        is_active: true,
    });

    const openCreate = () => {
        setEditingId(null);
        form.reset({ name: '', code: null, position: 0, is_active: true });
        form.clearErrors();
        setShowDialog(true);
    };

    const openEdit = (filtro: Props['filtros'][number]) => {
        setEditingId(filtro.id);
        form.reset({
            name: filtro.name,
            code: filtro.code,
            position: filtro.position,
            is_active: filtro.is_active,
        });
        form.clearErrors();
        setShowDialog(true);
    };

    const save = () => {
        if (editingId) {
            form.put(`/filtro-garate/filtros/${editingId}`, {
                onSuccess: () => setShowDialog(false),
            });
        } else {
            form.post('/filtro-garate/filtros', {
                onSuccess: () => setShowDialog(false),
            });
        }
    };

    return (
        <AppLayout>
            <Head title="Filtro Garate - Filtros" />
            <div className="space-y-6">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Filtros
                        </h1>
                        <p className="text-muted-foreground">
                            Gestión de filtros configurables para escaneos.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Nuevo filtro
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Lista de filtros</CardTitle>
                        <CardDescription>
                            {filtros.length} filtro(s) configurado(s).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nombre</TableHead>
                                        <TableHead>Código</TableHead>
                                        <TableHead>Posición</TableHead>
                                        <TableHead>Estado</TableHead>
                                        <TableHead className="text-right">
                                            Acciones
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {filtros.length === 0 ? (
                                        <TableRow>
                                            <TableCell
                                                colSpan={5}
                                                className="py-8 text-center text-muted-foreground"
                                            >
                                                Sin filtros configurados.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        filtros.map((f) => (
                                            <TableRow key={f.id}>
                                                <TableCell>
                                                    <span className="font-medium">
                                                        {f.name}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="font-mono text-xs">
                                                    {f.code ?? '-'}
                                                </TableCell>
                                                <TableCell className="text-center">
                                                    {f.position}
                                                </TableCell>
                                                <TableCell>
                                                    <Badge
                                                        variant={
                                                            f.is_active
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {f.is_active
                                                            ? 'Activo'
                                                            : 'Inactivo'}
                                                    </Badge>
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            openEdit(f)
                                                        }
                                                    >
                                                        <Save className="h-4 w-4" />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() => {}}
                                                    >
                                                        <Trash2 className="h-4 w-4" />
                                                    </Button>
                                                </TableCell>
                                            </TableRow>
                                        ))
                                    )}
                                </TableBody>
                            </Table>
                        </div>
                    </CardContent>
                </Card>

                <Dialog open={showDialog} onOpenChange={setShowDialog}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>
                                {editingId ? 'Editar filtro' : 'Nuevo filtro'}
                            </DialogTitle>
                        </DialogHeader>
                        <form>
                            <div className="space-y-4">
                                <div className="space-y-2">
                                    <label className="text-sm font-medium">
                                        Nombre
                                    </label>
                                    <Input
                                        value={form.data.name}
                                        onChange={(e) =>
                                            form.setData('name', e.target.value)
                                        }
                                        placeholder="Filtro 1"
                                    />
                                    {form.errors.name && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.name}
                                        </p>
                                    )}
                                </div>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium">
                                        Código
                                    </label>
                                    <Input
                                        value={form.data.code ?? ''}
                                        onChange={(e) =>
                                            form.setData(
                                                'code',
                                                e.target.value || null,
                                            )
                                        }
                                        placeholder="F1"
                                    />
                                </div>
                                <div className="space-y-2">
                                    <label className="text-sm font-medium">
                                        Posición
                                    </label>
                                    <Input
                                        type="number"
                                        value={form.data.position}
                                        onChange={(e) =>
                                            form.setData(
                                                'position',
                                                Number(e.target.value) || 0,
                                            )
                                        }
                                        min="0"
                                    />
                                </div>
                                <div className="flex items-center gap-2">
                                    <input
                                        id="is_active"
                                        type="checkbox"
                                        checked={form.data.is_active}
                                        onChange={(e) =>
                                            form.setData(
                                                'is_active',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    <label htmlFor="is_active">Activo</label>
                                </div>
                            </div>
                        </form>
                        <DialogFooter>
                            <Button
                                variant="outline"
                                onClick={() => setShowDialog(false)}
                            >
                                Cancelar
                            </Button>
                            <Button onClick={save} disabled={form.processing}>
                                {editingId ? 'Actualizar' : 'Crear'}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
