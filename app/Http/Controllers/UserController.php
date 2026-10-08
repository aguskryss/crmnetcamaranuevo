<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\SupportsDataTables;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use SupportsDataTables;

    public function index(Request $request)
    {
        if ($request->ajax() || $request->wantsJson() || $request->has('draw')) {
            $baseQuery = User::query()->withCount('contacts')->orderBy('name');
            $filteredQuery = User::query()
                ->withCount('contacts')
                ->when($request->search, function ($query, $search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                })
                ->orderBy('name');

            return $this->dataTableResponse($request, $baseQuery, $filteredQuery, [
                ['data' => 'name', 'name' => 'name', 'orderable' => true],
                ['data' => 'role', 'name' => 'role', 'orderable' => true],
                ['data' => 'contacts_count', 'name' => 'contacts_count', 'orderable' => true],
                ['data' => 'status', 'orderable' => false],
                ['data' => 'actions', 'orderable' => false],
            ]);
        }

        $users = User::query()
            ->withCount('contacts')
            ->when($request->search, function ($query, $search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            })
            ->orderBy('name')
            ->get();

        return view('users.index', [
            'users' => $users,
            'newUser' => new User(['is_active' => true]),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $user = User::create($data);
        $this->applyReceivesLeads($user, $data['receives_leads']);
        $this->saveSignature($request, $user);

        return redirect()->route('users.index')->with('success', 'Usuario creado.');
    }

    public function update(Request $request, User $user)
    {
        $data = $this->validatedData($request, $user);

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        $receivesLeads = $data['receives_leads'];
        unset($data['receives_leads']);

        $user->update($data);
        $this->applyReceivesLeads($user, $receivesLeads);
        $this->saveSignature($request, $user);

        return redirect()->route('users.index')->with('success', 'Usuario actualizado.');
    }

    /**
     * Sólo un usuario puede tener activo "recibe los leads" a la vez.
     */
    private function applyReceivesLeads(User $user, bool $receivesLeads): void
    {
        $user->update(['receives_leads' => $receivesLeads]);
    }

    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('users.index')->with('success', 'Usuario eliminado.');
    }

    public function signature(Request $request)
    {
        return view('users.signature', [
            'user' => $request->user(),
        ]);
    }

    public function updateSignature(Request $request)
    {
        $data = $request->validate([
            'email_signature' => ['nullable', 'image', 'max:4096'],
            'email_signature_enabled' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $user->update([
            'email_signature_enabled' => $request->boolean('email_signature_enabled'),
        ]);

        $this->saveSignature($request, $user);

        return redirect()->route('users.signature')->with('success', 'Firma de email actualizada.');
    }

    private function validatedData(Request $request, ?User $user = null): array
    {
        $passwordRules = $user ? ['nullable', 'string', 'min:6'] : ['required', 'string', 'min:6'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => $passwordRules,
            'role' => ['nullable', Rule::in(['admin', 'usuario'])],
            'is_active' => ['nullable', 'boolean'],
            'receives_leads' => ['nullable', 'boolean'],
            'email_signature' => ['nullable', 'image', 'max:4096'],
            'email_signature_enabled' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['receives_leads'] = $request->boolean('receives_leads');
        $data['email_signature_enabled'] = $request->boolean('email_signature_enabled', true);
        unset($data['email_signature']);

        return $data;
    }

    private function saveSignature(Request $request, User $user): void
    {
        if (! $request->hasFile('email_signature')) {
            return;
        }

        if ($user->email_signature_path) {
            Storage::delete($user->email_signature_path);
        }

        $path = $request->file('email_signature')->store("email-signatures/{$user->id}");
        $user->update(['email_signature_path' => $path]);
    }
}
