<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\UserStoreRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use App\Traits\UserPermissions; // Importar el trait
class UserController extends Controller
{
    use UserPermissions; // Usar el trait en el controlador
    /**
     * Get the permissions for the user.
     *
     * @return array
     */


    public function index()
    {
        // Obtener permisos del usuario
        $permissions = $this->getUserPermissions();

        // Obtener usuarios con roles
        $users = User::with('roles')->paginate(10);

        return Inertia::render('GestionarUsuarios/Usuarios/index', [
            'users' => $users,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],
            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

    public function create()
    {
        $permissions = $this->getUserPermissions();
        $roles = Role::all();

        return Inertia::render('GestionarUsuarios/Usuarios/create', [
            'roles' => $roles,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],

            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

   public function store(Request $request)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'cedula' => 'required|string|max:255',
        'celular' => 'required|string|max:255',
        'direccion' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|string|min:8|confirmed',
        'role' => 'required|exists:roles,id',
    ], [
        'name.required' => 'El campo Nombre es obligatorio.',
        'name.string' => 'El nombre debe ser un texto válido.',
        'name.max' => 'El nombre no puede tener más de 255 caracteres.',

        'cedula.required' => 'El campo Cédula es obligatorio.',
        'cedula.string' => 'La cédula debe ser un texto válido.',
        'cedula.max' => 'La cédula no puede tener más de 255 caracteres.',

        'celular.required' => 'El campo Celular es obligatorio.',
        'celular.string' => 'El celular debe ser un texto válido.',
        'celular.max' => 'El celular no puede tener más de 255 caracteres.',

        'direccion.required' => 'El campo Dirección es obligatorio.',
        'direccion.string' => 'La dirección debe ser un texto válido.',
        'direccion.max' => 'La dirección no puede tener más de 255 caracteres.',

        'email.required' => 'El correo electrónico es obligatorio.',
        'email.email' => 'Debe ingresar un correo electrónico válido.',
        'email.unique' => 'Este correo electrónico ya está registrado.',

        'password.required' => 'La contraseña es obligatoria.',
        'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        'password.confirmed' => 'Las contraseñas no coinciden.',

        'role.required' => 'Debe seleccionar un rol.',
        'role.exists' => 'El rol seleccionado no existe.',
    ]);

    // Crear usuario
    $user = User::create([
        'name' => $request->name,
        'cedula' => $request->cedula,
        'celular' => $request->celular,
        'direccion' => $request->direccion,
        'email' => $request->email,
        'password' => bcrypt($request->password),
    ]);

    // Asignar rol
    $user->assignRole($request->role);

    return redirect()->route('admin.users')
        ->with('success', 'Usuario creado exitosamente.');
}


    public function edit(User $user)
    {
        $permissions = $this->getUserPermissions();
        $roles = Role::all();
        return Inertia::render('GestionarUsuarios/Usuarios/edit', [
            'user' => $user,
            'roles' => $roles,
            'canViewModuloUsuarios' => $permissions['canViewModuloUsuarios'],

            'canViewModuloVentas' => $permissions['canViewModuloVentas'],
            'canViewModuloReportes' => $permissions['canViewModuloReportes'],
        ]);
    }

 public function update(Request $request, User $user)
{
    $request->validate([
        'name' => 'required|string|max:255',
        'cedula' => 'required|string|max:255',
        'celular' => 'required|string|max:255',
        'direccion' => 'required|string|max:255',
        'email' => 'required|email|unique:users,email,' . $user->id,
        'password' => 'nullable|string|min:8|confirmed',
        'role' => 'required|exists:roles,id',
    ], [
        'name.required' => 'El campo Nombre es obligatorio.',
        'name.string' => 'El nombre debe ser un texto válido.',
        'name.max' => 'El nombre no puede tener más de 255 caracteres.',

        'cedula.required' => 'El campo Cédula es obligatorio.',
        'cedula.string' => 'La cédula debe ser un texto válido.',
        'cedula.max' => 'La cédula no puede tener más de 255 caracteres.',

        'celular.required' => 'El campo Celular es obligatorio.',
        'celular.string' => 'El celular debe ser un texto válido.',
        'celular.max' => 'El celular no puede tener más de 255 caracteres.',

        'direccion.required' => 'El campo Dirección es obligatorio.',
        'direccion.string' => 'La dirección debe ser un texto válido.',
        'direccion.max' => 'La dirección no puede tener más de 255 caracteres.',

        'email.required' => 'El correo electrónico es obligatorio.',
        'email.email' => 'Debe ingresar un correo válido.',
        'email.unique' => 'Este correo electrónico ya está registrado por otro usuario.',

        'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
        'password.confirmed' => 'Las contraseñas no coinciden.',

        'role.required' => 'Debe seleccionar un rol.',
        'role.exists' => 'El rol seleccionado no existe.',
    ]);

    // Preparar datos actualizables
    $data = $request->only(['name', 'cedula', 'celular', 'direccion', 'email']);

    // Si envían contraseña, encriptarla
    if (!empty($request->password)) {
        $data['password'] = bcrypt($request->password);
    }

    // Actualizar el usuario
    $user->update($data);

    // Actualizar el rol del usuario
    $user->roles()->sync([$request->role]);

    return redirect()->route('admin.users')
        ->with('success', 'Usuario actualizado exitosamente.');
}


    public function destroy(User $user)
    {
        // Eliminar usuario
        $user->delete();

        // Redirigir después de eliminar
        return redirect()->route('admin.users');
    }
}
