<?php

namespace App\Http\Controllers\Api\Concerns;

use Illuminate\Http\JsonResponse;

trait ApiResponse
{
    protected function sukses(mixed $data = null, string $pesan = 'Berhasil.', int $kode = 200): JsonResponse
    {
        return response()->json([
            'status' => true,
            'pesan'  => $pesan,
            'data'   => $data,
        ], $kode);
    }

    protected function gagal(string $pesan, int $kode = 400, mixed $errors = null): JsonResponse
    {
        $payload = [
            'status' => false,
            'pesan'  => $pesan,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $kode);
    }
}
