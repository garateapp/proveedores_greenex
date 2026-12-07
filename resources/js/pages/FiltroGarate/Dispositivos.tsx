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
import { Plus, Save, Trash2, Copy } from 'lucide-react';
import type React from 'react';
import { useState } from 'react';

interface Props {
    tokens: Array<{
        id: number;
        token: string;
        device_name: string;
        last_used_at: string | null;
    }>;
    newToken?: string | null;
}

interface TokenFormData {
    device_name: string;
}

export default function FiltroGarateDispositivos({ tokens, newToken = null }: Props) {
    const [showDialog, setShowDialog] = useState(false);
    const [showingToken, setShowingToken] = useState<string | null>(newToken ?? null);
    const [editingId, setEditingId] = useState<number | null>(null);

    const form = useForm<TokenFormData>({
        device_name: '',
    });

    const openCreate = () => {
        setEditingId(null);
        form.reset({ device_name: '' });
        form.clearErrors();
        setShowDialog(true);
    };

    const save = () => {
        if (editingId) {
            form.put(`/filtro-garate/dispositivos/${editingId}`, {
                onSuccess: () => {
                    setShowDialog(false);
                    setShowingToken(null);
                },
            });
        } else {
            form.post('/filtro-garate/dispositivos', {
                onSuccess: (data: any) => {
                    setShowDialog(false);
                    setShowingToken(data.token);
                },
            });
        }
    };

    const copiar = (valor: string) => {
        navigator.clipboard.writeText(valor);
    };

    return (
        <AppLayout>
            <Head title="Filtro Garate - Dispositivos" />
            <div className="space-y-6">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Dispositivos
                        </h1>
                        <p className="text-muted-foreground">
                            Tokens de acceso para la app móvil.
                        </p>
                    </div>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Generar token
                    </Button>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Tokens de dispositivo</CardTitle>
                        <CardDescription>
                            {tokens.length} dispositivo(s) registrado(s).
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Nombre del dispositivo</TableHead>
                                        <TableHead>Token</TableHead>
                                        <TableHead>Último uso</TableHead>
                                        <TableHead className="text-right">
                                            Acciones
                                        </TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {tokens.length === 0 ? (
                                        <TableRow>
                                            <TableCell
                                                colSpan={4}
                                                className="py-8 text-center text-muted-foreground"
                                            >
                                                Sin dispositivos registrados.
                                            </TableCell>
                                        </TableRow>
                                    ) : (
                                        tokens.map((t) => (
                                            <TableRow key={t.id}>
                                                <TableCell>
                                                    <span className="font-medium">
                                                        {t.device_name}
                                                    </span>
                                                </TableCell>
                                                <TableCell className="font-mono text-xs truncate max-w-[200px]">
                                                    {t.token}
                                                </TableCell>
                                                <TableCell className="text-sm text-muted-foreground">
                                                    {t.last_used_at
                                                        ? new Date(
                                                            t.last_used_at,
                                                        ).toLocaleString('es-CL')
                                                        : 'Nunca'}
                                                </TableCell>
                                                <TableCell className="text-right">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon"
                                                        onClick={() =>
                                                            copiar(t.token)
                                                        }
                                                    >
                                                        <Copy className="h-4 w-4" />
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

                {showingToken && (
                    <Dialog open={true} onOpenChange={(o) => {
                        if (!o) setShowingToken(null);
                    }}>
                        <DialogContent>
                            <DialogHeader>
                                <DialogTitle>Nuevo token generado</DialogTitle>
                                <DialogDescription>
                                    Copia este token. No se mostrará de nuevo.
                                </DialogDescription>
                            </DialogHeader>
                            <div className="space-y-4">
                                <div className="bg-muted p-4 rounded-md border">
                                    <div className="flex items-center gap-2">
                                        <span className="font-mono text-xs text-muted-foreground">
                                            Token:
                                        </span>
                                        <input
                                            type="text"
                                            value={showingToken}
                                            readOnly
                                            className="flex-1 font-mono text-sm bg-transparent"
                                        />
                                        <Button
                                            size="sm"
                                            onClick={() => copiar(showingToken!)}
                                        >
                                            Copiar
                                        </Button>
                                    </div>
                                </div>
                                <p className="text-xs text-muted-foreground">
                                    Guarda este token en la app Expo para
                                    autenticar los escaneos.
                                </p>
                            </div>
                            <DialogFooter>
                                <Button onClick={() => setShowingToken(null)}>
                                    Entendido
                                </Button>
                            </DialogFooter>
                        </DialogContent>
                    </Dialog>
                )}

                <Dialog open={showDialog} onOpenChange={setShowDialog}>
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>
                                {editingId ? 'Editar dispositivo' : 'Nuevo dispositivo'}
                            </DialogTitle>
                        </DialogHeader>
                        <form>
                            <div className="space-y-4">
                                <div className="space-y-2">
                                    <label className="text-sm font-medium">
                                        Nombre del dispositivo
                                    </label>
                                    <Input
                                        value={form.data.device_name}
                                        onChange={(e) =>
                                            form.setData(
                                                'device_name',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="Teléfono bodega 1"
                                    />
                                    {form.errors.device_name && (
                                        <p className="text-sm text-destructive">
                                            {form.errors.device_name}
                                        </p>
                                    )}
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
                                {editingId ? 'Actualizar' : 'Generar'}
                            </Button>
                        </DialogFooter>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}
