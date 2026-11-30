<?php

namespace App\Http\Controllers\Api\Kiosk;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kiosk\KatalogRequest;
use App\Http\Resources\ItemKioskResource;
use App\Models\Item;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ItemController extends Controller
{
    public function index(KatalogRequest $request): AnonymousResourceCollection
    {
        $items = Item::query()
            ->katalogKiosk($request->validated('q'), $request->validated('kategori'))
            ->get();

        return ItemKioskResource::collection($items);
    }

    public function stats(KatalogRequest $request): JsonResponse
    {
        $agregat = Item::query()
            ->katalogKiosk($request->validated('q'), $request->validated('kategori'))
            ->selectRaw('
                COALESCE(SUM(total), 0) AS total,
                COALESCE(SUM(tersedia), 0) AS tersedia,
                COALESCE(SUM(rusak), 0) AS rusak,
                COUNT(*) AS jenis_barang
            ')->first();

        $total = (int) ($agregat?->total ?? 0);
        $tersedia = (int) ($agregat?->tersedia ?? 0);
        $rusak = (int) ($agregat?->rusak ?? 0);
        $dipinjam = max(0, $total - $tersedia - $rusak);

        return response()->json([
            'data' => [
                'total' => $total,
                'tersedia' => $tersedia,
                'dipinjam' => $dipinjam,
                'rusak' => $rusak,
                'jenis_barang' => (int) ($agregat?->jenis_barang ?? 0),
            ],
        ]);
    }
}
