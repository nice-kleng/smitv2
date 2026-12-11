<?php

namespace App\Http\Controllers;

use App\Models\PortalLink;
use App\Models\PortalSetting;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class PortalController extends Controller
{
    /**
     * Display public portal page.
     */
    public function index()
    {
        $internalUnlocked = $this->isUnlocked();

        $links = PortalLink::with('unit')->active()
            ->orderBy('category')
            ->orderBy('order')
            ->orderBy('title')
            ->get();

        // Link internal hanya dikirim ke browser setelah PIN terverifikasi
        // di server; sebelum itu URL-nya tidak ada di HTML sama sekali.
        $internalLinks = $internalUnlocked
            ? $links->where('category', 'internal')
            : collect();
        $externalLinks = $links->where('category', 'external');

        $groupByUnit = function ($collection) {
            return $collection->groupBy(function ($link) {
                return $link->unit->nama_unit ?? 'Lainnya';
            })->sortKeys();
        };

        $internalGroups = $groupByUnit($internalLinks);
        $externalGroups = $groupByUnit($externalLinks);

        return view('portal.index', compact('links', 'internalLinks', 'externalLinks', 'internalGroups', 'externalGroups', 'internalUnlocked'));
    }

    /**
     * Generate and download QR Code for a portal link.
     */
    public function generateQr(PortalLink $portalLink)
    {
        if ($portalLink->category === 'internal' && ! $this->isUnlocked()) {
            abort(403);
        }

        $qrCode = QrCode::format('png')
            ->size(400)
            ->margin(2)
            ->generate($portalLink->url);

        $filename = 'qr-'.\Illuminate\Support\Str::slug($portalLink->title).'.png';

        return response($qrCode)
            ->header('Content-Type', 'image/png')
            ->header('Content-Disposition', 'attachment; filename="'.$filename.'"');
    }

    /**
     * Verify PIN for external links access (server-side).
     */
    public function verifyPin(Request $request)
    {
        $request->validate(['pin' => 'required|string']);

        if (PortalSetting::verifyInternalPin($request->pin)) {
            session([
                'portal_internal_unlocked' => true,
                'portal_internal_unlocked_at' => now()->timestamp,
            ]);
            session()->forget(['portal_external_unlocked', 'portal_external_unlocked_at']);

            return response()->json(['success' => true]);
        }

        return response()->json(['success' => false, 'message' => 'PIN salah'], 422);
    }

    /**
     * Check if internal access is unlocked (5 minutes per unlock).
     */
    public function checkAccess()
    {
        return response()->json([
            'unlocked' => $this->isUnlocked(),
        ]);
    }

    private function isUnlocked(): bool
    {
        // Key lama 'portal_external_*' dibaca juga agar session yang sedang
        // berjalan saat deploy tidak tiba-tiba terkunci.
        $unlocked = (bool) session('portal_internal_unlocked', session('portal_external_unlocked', false));
        $unlockedAt = (int) session('portal_internal_unlocked_at', session('portal_external_unlocked_at', 0));
        $timeout = 5 * 60;

        if ($unlocked && (now()->timestamp - $unlockedAt) > $timeout) {
            session()->forget([
                'portal_internal_unlocked', 'portal_internal_unlocked_at',
                'portal_external_unlocked', 'portal_external_unlocked_at',
            ]);
            $unlocked = false;
        }

        return $unlocked;
    }
}
