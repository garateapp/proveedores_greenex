import { Head, Link, useForm } from '@inertiajs/react';
import { AppLayout } from '@/layouts/app';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ArrowLeft } from 'lucide-react';
import { FormEventHandler } from 'react';

interface User {
    id: number;
    name: string;
    email: string;
    role_ids: string[];
    contratista_id: number | null;
}

interface Contratista {
    value: number;
    label: string;
}

interface Role {
    value: string;
    label: string;
}

interface Props {
    user: User;
    contratistas: Contratista[];
    roles: Role[];
}

interface FormData {
    name: string;
    email: string;
    role_ids: string[];
    contratista_id: string;
    password: string;
    password_confirmation: string;
}

export default function EditUser({ user, contratistas, roles }: Props) {
    const { data, setData, patch, processing, errors } = useForm<FormData>({
        name: user.name,
        email: user.email,
        role_ids: Array.isArray(user.role_ids) ? user.role_ids : [],
        contratista_id: user.contratista_id?.toString() || '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        patch(`/admin/users/${user.id}`);
    };

    const toggleRole = (roleId: string) => {
        const current = Array.isArray(data.role_ids) ? data.role_ids : [];
        setData('role_ids', current.includes(roleId) ? current.filter((id) => id !== roleId) : [...current, roleId]);
    };

    const isRoleSelected = (roleId: string) => Array.isArray(data.role_ids) && data.role_ids.includes(roleId);

    const requiresContratista =
        Array.isArray(data.role_ids) &&
        data.role_ids.some((r) => r === 'contratista' || r === 'supervisor');

    return (
        <>
            <Head title="Editar Usuario" />

            <div className="space-y-6">
                <div className="flex items-center gap-4">
                    <Link href="/admin/users">
                        <Button variant="ghost" size="sm">
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Volver
                        </Button>
                    </Link>
                    <div>
                        <h1 className="text-3xl font-bold tracking-tight">
                            Editar Usuario
                        </h1>
                        <p className="text-muted-foreground">
                            Modifique los datos del usuario. Deje la contraseña vacía si no desea
                            cambiarla.
                        </p>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Información del Usuario</CardTitle>
                        <CardDescription>
                            Actualice los datos del usuario. Deje la contraseña vacía si no desea
                            cambiarla.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={submit} className="space-y-6">
                            <div className="grid gap-6 md:grid-cols-2">
                                <div className="space-y-2">
                                    <Label htmlFor="name">Nombre Completo</Label>
                                    <Input
                                        id="name"
                                        value={data.name}
                                        onChange={(e) => setData('name', e.target.value)}
                                        required
                                    />
                                    {errors.name && (
                                        <p className="text-sm text-destructive">{errors.name}</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="email">Email</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        value={data.email}
                                        onChange={(e) => setData('email', e.target.value)}
                                        required
                                    />
                                    {errors.email && (
                                        <p className="text-sm text-destructive">{errors.email}</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="password">Nueva Contraseña (opcional)</Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                    />
                                    {errors.password && (
                                        <p className="text-sm text-destructive">{errors.password}</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="password_confirmation">Confirmar Contraseña</Label>
                                    <Input
                                        id="password_confirmation"
                                        type="password"
                                        value={data.password_confirmation}
                                        onChange={(e) =>
                                            setData('password_confirmation', e.target.value)
                                        }
                                    />
                                    {errors.password_confirmation && (
                                        <p className="text-sm text-destructive">{errors.password_confirmation}</p>
                                    )}
                                </div>

                                <div className="space-y-2 md:col-span-2">
                                    <Label htmlFor="roles">Roles (seleccione uno o más)</Label>
                                    <div className="grid gap-2 md:grid-cols-3">
                                        {roles.map((role) => (
                                            <label
                                                key={role.value}
                                                className="flex cursor-pointer items-center gap-2 rounded px-2 py-1 hover:bg-muted select-none"
                                            >
                                                <Checkbox
                                                    checked={isRoleSelected(role.value)}
                                                    onCheckedChange={(checked) =>
                                                        toggleRole(role.value)
                                                    }
                                                />
                                                <span className="text-sm">{role.label}</span>
                                            </label>
                                        ))}
                                    </div>
                                    {errors.role_ids && (
                                        <p className="text-sm text-destructive">{errors.role_ids}</p>
                                    )}
                                </div>

                                {requiresContratista && (
                                    <div className="space-y-2">
                                        <Label htmlFor="contratista_id">Contratista</Label>
                                        <Select
                                            value={data.contratista_id}
                                            onValueChange={(value) =>
                                                setData('contratista_id', value)
                                            }
                                            required
                                        >
                                            <SelectTrigger>
                                                <SelectValue placeholder="Seleccione un contratista" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                {contratistas.map((contratista) => (
                                                    <SelectItem
                                                        key={contratista.value}
                                                        value={contratista.value.toString()}
                                                    >
                                                        {contratista.label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        {errors.contratista_id && (
                                            <p className="text-sm text-destructive">
                                                {errors.contratista_id}
                                            </p>
                                        )}
                                    </div>
                                )}
                            </div>

                            <div className="flex gap-4">
                                <Button type="submit" disabled={processing}>
                                    Actualizar Usuario
                                </Button>
                                <Link href="/admin/users">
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

EditUser.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
