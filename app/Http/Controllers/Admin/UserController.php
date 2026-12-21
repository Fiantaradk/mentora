<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserStoreRequest;
use App\Http\Requests\Admin\UserUpdateRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function __construct(
        protected UserService $userService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(): Response
    {
        return Inertia::render('admin/users/index', array_merge(
            ['users' => User::with(['roles', 'mahasiswa', 'digitalSign'])->get()],
            $this->userService->getFormOptions()
        ));
    }

    /**
     * Import users from Excel file.
     */
    public function import(\Illuminate\Http\Request $request, \App\Services\UserImportService $importService): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'periode_id' => 'required|exists:periode_akademik,id',
            'matakuliah_id' => 'required|exists:matakuliah,id',
        ], [
            'file.required' => 'File Excel wajib diunggah.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'periode_id.required' => 'Periode Akademik wajib dipilih.',
            'matakuliah_id.required' => 'Matakuliah wajib dipilih.',
        ]);

        $result = $importService->import(
            $request->file('file'),
            (int) $request->input('periode_id'),
            (int) $request->input('matakuliah_id')
        );

        if (! $result['success']) {
            return redirect()->back()->with('error', $result['message']);
        }

        if (! empty($result['errors'])) {
            $errorSummary = implode(' ', array_slice($result['errors'], 0, 3));
            if (count($result['errors']) > 3) {
                $errorSummary .= ' dan ' . (count($result['errors']) - 3) . ' peringatan lainnya.';
            }
            return redirect()->back()->with('success', $result['message'])->with('warning', $errorSummary);
        }

        return redirect()->back()->with('success', $result['message']);
    }

    /**
     * Download Excel template for user import.
     */
    public function downloadTemplate(\App\Services\UserImportService $importService)
    {
        return $importService->downloadTemplate();
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('admin/users/create', $this->userService->getFormOptions());
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserStoreRequest $request): RedirectResponse
    {
        $this->userService->createUser($request->validated(), $request);

        return redirect()->route('user.index')->with('success', 'User berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(mixed $user): Response
    {
        $model = $user instanceof User ? $user : User::findOrFail($user);
        $model->load(['mahasiswa.academicInfo', 'roles', 'digitalSign', 'registrasiMk.matakuliah', 'registrasiMk.periode']);

        return Inertia::render('admin/users/edit', array_merge(
            ['user' => $model],
            $this->userService->getFormOptions()
        ));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, mixed $user): RedirectResponse
    {
        $model = $user instanceof User ? $user : User::findOrFail($user);
        $this->userService->updateUser($model, $request->validated(), $request);

        return redirect()->route('user.index')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(mixed $user): RedirectResponse
    {
        $model = $user instanceof User ? $user : User::findOrFail($user);
        $model->delete();

        return redirect()->route('user.index')->with('success', 'User berhasil dihapus.');
    }
}
