<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    // Mengambil bundle data untuk HomeView
    public function getPortfolioData()
    {
        $about = Setting::where('key', 'about')->value('value');
        $mePhotos = Setting::where('key', 'me_photos')->value('value');

        // Fallback jika masih ada data me_photo versi single lama
        if (!$mePhotos) {
            $singlePhoto = Setting::where('key', 'me_photo')->value('value');
            $mePhotos = $singlePhoto ? [$singlePhoto] : [];
        } else {
            $mePhotos = json_decode($mePhotos, true) ?: [];
        }

        return response()->json([
            'about' => $about ? json_decode($about, true) : null,
            'me_photo' => $mePhotos, // Dikirim sebagai array URL foto
            // ... data projects lainnya tetap sama
        ]);
    }

    // Endpoint upload banyak foto (Slider)
    public function uploadPhoto(Request $request)
    {
        $request->validate([
            'photos' => 'required|array|min:1',
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:2048',
        ]);

        $uploadedUrls = [];

        foreach ($request->file('photos') as $index => $file) {
            $filename = 'me_' . time() . '_' . $index . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('', $filename, 'public');
            $uploadedUrls[] = url('storage/' . $path);
        }

        // Simpan daftar URL foto ke basis data sebagai JSON
        Setting::updateOrCreate(
            ['key' => 'me_photos'],
            ['value' => json_encode($uploadedUrls)]
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Foto slider berhasil diunggah.',
            'photos' => $uploadedUrls,
        ]);
    }
}