<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AplikasiVersi;
use App\Support\InfoApk;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Unggah APK otomatis dari GitHub Actions (build & tanda tangan di GitHub → langsung ke website).
 * Dilindungi token PWB_DEPLOY_TOKEN (header X-Deploy-Token). Versi dibaca dari dalam APK.
 */
class DeployController extends Controller
{
    public function aplikasi(Request $request)
    {
        $token = (string) config('app.deploy_token');
        if ($token === '' || ! hash_equals($token, (string) $request->header('X-Deploy-Token'))) {
            return response()->json(['message' => 'Token deploy salah atau belum diatur di website.'], 401);
        }

        $data = $request->validate([
            'aplikasi' => ['required', Rule::in(array_keys(AplikasiVersi::APLIKASI))],
            'file'     => ['required', 'file', 'max:204800'],
            'catatan'  => ['nullable', 'string', 'max:2000'],
            'wajib'    => ['nullable', 'boolean'],
        ]);
        $file = $request->file('file');

        if ((string) file_get_contents($file->getRealPath(), false, null, 0, 2) !== 'PK') {
            return response()->json(['message' => 'File bukan APK.'], 422);
        }
        $apk = InfoApk::baca($file->getRealPath());
        if (! $apk || ! $apk['version_code']) {
            return response()->json(['message' => 'Versi tidak bisa dibaca dari APK.'], 422);
        }
        if ($apk['package'] && AplikasiVersi::dariPackage((string) $apk['package']) !== $data['aplikasi']) {
            return response()->json(['message' => "APK ini {$apk['package']}, bukan aplikasi {$data['aplikasi']}."], 422);
        }

        $terakhir = (int) AplikasiVersi::where('aplikasi', $data['aplikasi'])->max('version_code');
        if ((int) $apk['version_code'] <= $terakhir) {
            return response()->json(['message' => "versionCode {$apk['version_code']} tidak lebih besar dari versi di website ({$terakhir})."], 409);
        }

        $nama = preg_replace('/[^0-9A-Za-z.\-]+/', '-', (string) ($apk['version_name'] ?: $apk['version_code']));
        $path = $file->storeAs('aplikasi', $data['aplikasi'].'-'.$apk['version_code'].'-'.$nama.'.apk', 'local');

        $v = AplikasiVersi::create([
            'aplikasi'     => $data['aplikasi'],
            'version_code' => (int) $apk['version_code'],
            'version_name' => $nama,
            'catatan'      => $data['catatan'] ?? null,
            'wajib'        => $request->boolean('wajib'),
            'file'         => $path,
            'ukuran'       => $file->getSize(),
            'sha256'       => hash_file('sha256', $file->getRealPath()),
        ]);

        return response()->json([
            'message'      => AplikasiVersi::APLIKASI[$data['aplikasi']].' versi '.$v->version_name.' terunggah. HP akan memperbarui saat aplikasi dibuka.',
            'version_code' => $v->version_code,
            'version_name' => $v->version_name,
        ], 201);
    }
}
