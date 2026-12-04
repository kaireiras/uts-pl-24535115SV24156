<?php

namespace App\Http\Controllers;

use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TestimonialController extends Controller
{
    private const MAX_TESTIMONIALS_PER_EMAIL = 2;

    /**
     * Ambil daftar ulasan yang sudah disetujui untuk publik (terbaru di atas).
     */
    public function index(): JsonResponse
    {
        $testimonials = Testimonial::where('is_approved', true)
            ->latest()
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $testimonials,
        ]);
    }

    /**
     * Ambil seluruh ulasan (approved & pending) untuk halaman moderasi admin.
     */
    public function adminIndex(): JsonResponse
    {
        $testimonials = Testimonial::latest()->get();

        return response()->json([
            'status' => 'success',
            'data' => $testimonials,
        ]);
    }

    /**
     * Simpan ulasan baru dari pengunjung dengan validasi kuota email (AC-1)
     * dan larangan tautan eksternal (AC-2), serta status default is_approved = false (AC-3).
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'author_name' => 'required|string|max:100',
            'author_email' => 'required|email|max:150',
            'role_company' => 'nullable|string|max:100',
            'rating' => 'required|integer|min:1|max:5',
            'message' => 'required|string|min:20',
        ]);

        if ($validator->fails()) {
            return $this->validationErrorResponse($validator->errors()->toArray());
        }

        $validated = $validator->validated();

        $existingCount = Testimonial::where('author_email', $validated['author_email'])->count();
        if ($existingCount >= self::MAX_TESTIMONIALS_PER_EMAIL) {
            return $this->validationErrorResponse([
                'author_email' => ['Alamat email ini telah mencapai batas maksimal 2 ulasan.'],
            ]);
        }

        if (preg_match('/(https?:\/\/|www\.)/i', $validated['message'])) {
            return $this->validationErrorResponse([
                'message' => ['Pesan ulasan tidak boleh mengandung tautan (http://, https://, atau www.).'],
            ]);
        }

        $testimonial = Testimonial::create([
            'author_name' => $validated['author_name'],
            'author_email' => $validated['author_email'],
            'role_company' => $validated['role_company'] ?? null,
            'rating' => (int) $validated['rating'],
            'message' => $validated['message'],
            'is_approved' => false,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil dikirim dan menunggu persetujuan admin.',
            'data' => $testimonial,
        ], 201);
    }

    /**
     * Setujui ulasan agar tampil ke publik (khusus admin terotentikasi).
     */
    public function approve(int $id): JsonResponse
    {
        $testimonial = Testimonial::find($id);

        if (!$testimonial) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ulasan tidak ditemukan.',
            ], 404);
        }

        $testimonial->is_approved = true;
        $testimonial->save();

        return response()->json([
            'status' => 'success',
            'message' => 'Ulasan berhasil disetujui.',
            'data' => $testimonial,
        ]);
    }

    private function validationErrorResponse(array $errors): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => 'Validasi gagal.',
            'errors' => $errors,
        ], 422);
    }
}
