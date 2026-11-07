<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Exception;

class ProjectController extends Controller
{
    // GET: Ambil semua list project
    public function index()
    {
        $projects = Project::latest()->get();
        return response()->json([
            'status' => 'success',
            'data' => $projects
        ]);
    }

    // POST: Tambah project baru
    public function store(Request $request)
    {
        // 1. Validasi Input Manual agar bisa menangkap event kegagalan untuk LOG WARNING
        $validator = Validator::make($request->all(), [
            'title' => 'required|string|max:255',
            'description' => 'required|string',
            'link' => 'nullable|url',
            'is_featured' => 'nullable|boolean'
        ]);

        // LOG 1 (WARNING): Validasi Input Gagal
        if ($validator->fails()) {
            Log::warning('Validasi gagal saat menambahkan project baru', [
                'actor' => auth()->user()?->email ?? 'guest',
                'action' => 'project_store_validation',
                'reason' => 'Data input tidak memenuhi aturan validasi',
                'failed_fields' => array_keys($validator->errors()->toArray()),
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // 2. Simpan Data ke Basis Data
            $project = Project::create($validator->validated());

            // LOG 2 (INFO): Berhasil Menyimpan Data
            Log::info('Project baru berhasil disimpan ke database', [
                'actor' => auth()->user()?->email ?? 'guest',
                'action' => 'project_store_success',
                'project_id' => $project->id,
                'project_title' => $project->title,
                'is_featured' => (bool) $project->is_featured,
            ]);

            return response()->json([
                'status' => 'success',
                'message' => 'Project berhasil ditambahkan',
                'data' => $project
            ], 201);

        } catch (Exception $e) {
            // LOG 3 (ERROR): Gagal Memproses Kueri Basis Data
            Log::error('Gagal menyimpan project karena kesalahan database', [
                'actor' => auth()->user()?->email ?? 'guest',
                'action' => 'project_store_database_error',
                'reason' => $e->getMessage(),
                'target_table' => 'projects',
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan sistem saat menyimpan data.'
            ], 500);
        }
    }

    // GET: Ambil detail 1 project
    public function show($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project tidak ditemukan'], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => $project
        ]);
    }

    // PUT/PATCH: Update data project
    public function update(Request $request, $id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|required|string',
            'link' => 'nullable|url',
            'is_featured' => 'nullable|boolean'
        ]);

        $project->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Project berhasil diperbarui',
            'data' => $project
        ]);
    }

    // DELETE: Hapus project
    public function destroy($id)
    {
        $project = Project::find($id);

        if (!$project) {
            return response()->json(['message' => 'Project tidak ditemukan'], 404);
        }

        $project->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Project berhasil dihapus'
        ]);
    }
}