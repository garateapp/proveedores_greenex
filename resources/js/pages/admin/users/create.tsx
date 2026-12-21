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

interface Contratista {
    value: number;
    label: string;
}

interface Role {
    value: string;
    label: string;
}

interface Props {
    contratistas: Contratista[];
    roles: Role[];
}

interface FormData {
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
    role_ids: string[];
    contratista_id: string;
}

export default function CreateUser({ contratistas, roles }: Props) {
    const { data, setData, post, processing, errors } = useForm<FormData>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
        role_ids: [],
        contratista_id: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post('/admin/users');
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
            <Head title="Crear Usuario" />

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
                            Crear Usuario
                        </h1>
                        <p className="text-muted-foreground">
                            Agregue un nuevo usuario al sistema
                        </p>
                    </div>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Información del Usuario</CardTitle>
                        <CardDescription>
                            Complete los datos del nuevo usuario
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
                                    <Label htmlFor="password">Contraseña</Label>
                                    <Input
                                        id="password"
                                        type="password"
                                        value={data.password}
                                        onChange={(e) => setData('password', e.target.value)}
                                        required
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
                                        onChange={(e) => setData('password_confirmation', e.target.value)}
                                        required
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
                                            value={data.contratista_id.toString()}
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
                                    Crear Usuario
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

CreateUser.layout = (page: React.ReactNode) => <AppLayout>{page}</AppLayout>;
