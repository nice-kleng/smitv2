<?php

namespace App\Http\Controllers;

use App\Models\PortalLink;
use App\Models\PortalSetting;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\DataTables;

class PortalLinkController extends Controller
{
    /**
     * Display a listing of portal links (DataTable).
     */
    public function index(Request $request)
    {
        if ($request->ajax()) {
            // Builder (bukan ->get()) agar pagination/search/order benar-benar
            // di SQL. Join units supaya kolom unit bisa dicari/diurutkan.
            $data = PortalLink::with('unit')
                ->leftJoin('units', 'units.id', '=', 'portal_links.unit_id')
                ->select('portal_links.*')
                ->orderBy('portal_links.category')
                ->orderBy('portal_links.order');

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('preview', function ($row) {
                    if ($row->image) {
                        return '<img src="'.e($row->image_url).'" alt="'.e($row->title).'" class="img-thumbnail" style="max-height:40px;">';
                    }

                    return '<i class="'.e($row->display_icon).' fa-2x text-primary"></i>';
                })
                ->addColumn('category_badge', function ($row) {
                    return '<span class="badge '.e($row->category_badge).'">'.e($row->category_label).'</span>';
                })
                ->addColumn('unit_name', function ($row) {
                    return $row->unit->nama_unit ?? '-';
                })
                ->addColumn('status_badge', function ($row) {
                    if ($row->is_active) {
                        return '<span class="badge badge-success">Aktif</span>';
                    }

                    return '<span class="badge badge-secondary">Nonaktif</span>';
                })
                ->addColumn('short_url', function ($row) {
                    $url = $row->url;
                    if (strlen($url) > 50) {
                        $url = substr($url, 0, 50).'...';
                    }

                    return '<a href="'.e($row->url).'" target="_blank" rel="noopener" class="text-primary">'.e($url).'</a>';
                })
                ->addColumn('action', function ($row) {
                    $btn = '<a href="javascript:void(0)" class="btn btn-sm btn-primary btn-edit mr-1" data-id="'.(int) $row->id.'" title="Edit"><i class="fas fa-edit"></i></a>';
                    $btn .= '<a href="javascript:void(0)" class="btn btn-sm btn-danger btn-delete" data-id="'.(int) $row->id.'" title="Hapus"><i class="fas fa-trash"></i></a>';

                    return $btn;
                })
                ->rawColumns(['preview', 'category_badge', 'status_badge', 'short_url', 'action'])
                ->make(true);
        }

        // PIN tidak pernah ditampilkan lagi (tersimpan sebagai hash);
        // view hanya butuh tahu apakah PIN sudah diatur.
        $hasInternalPin = auth()->user()->hasRole('superadmin')
            ? PortalSetting::hasInternalPin()
            : false;
        $units = Unit::orderBy('nama_unit')->get();

        return view('settings.portal-links.index', compact('hasInternalPin', 'units'));
    }

    /**
     * Store a newly created portal link.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:2000',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:100|regex:/^[A-Za-z0-9\s\-]+$/',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'category' => 'required|in:internal,external',
            'unit_id' => 'nullable|exists:units,id',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->except('image');
        $data['is_active'] = $request->boolean('is_active');
        $data['order'] = $request->order ?? 0;

        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('portal-links', 'public');
        }

        PortalLink::create($data);

        return response()->json(['success' => true, 'message' => 'Portal link berhasil ditambahkan']);
    }

    /**
     * Get portal link data for editing.
     */
    public function edit($id)
    {
        $portalLink = PortalLink::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $portalLink->id,
                'title' => $portalLink->title,
                'url' => $portalLink->url,
                'description' => $portalLink->description,
                'icon' => $portalLink->icon,
                'image' => $portalLink->image,
                'image_url' => $portalLink->image_url,
                'category' => $portalLink->category,
                'unit_id' => $portalLink->unit_id,
                'order' => $portalLink->order,
                'is_active' => $portalLink->is_active,
            ],
        ]);
    }

    /**
     * Update the specified portal link.
     */
    public function update(Request $request, $id)
    {
        $portalLink = PortalLink::findOrFail($id);

        $request->validate([
            'title' => 'required|string|max:255',
            'url' => 'required|url|max:2000',
            'description' => 'nullable|string|max:500',
            'icon' => 'nullable|string|max:100|regex:/^[A-Za-z0-9\s\-]+$/',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:2048',
            'category' => 'required|in:internal,external',
            'unit_id' => 'nullable|exists:units,id',
            'order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->except(['image', '_method', '_token']);
        $data['is_active'] = $request->boolean('is_active');
        $data['order'] = $request->order ?? 0;

        if ($request->hasFile('image')) {
            // Delete old image
            if ($portalLink->image) {
                Storage::disk('public')->delete($portalLink->image);
            }
            $data['image'] = $request->file('image')->store('portal-links', 'public');
        } elseif ($request->boolean('remove_image')) {
            // If remove_image flag is set (file baru tidak ikut dikirim,
            // supaya tidak ada file yatim di disk)
            if ($portalLink->image) {
                Storage::disk('public')->delete($portalLink->image);
            }
            $data['image'] = null;
        }

        $portalLink->update($data);

        return response()->json(['success' => true, 'message' => 'Portal link berhasil diperbarui']);
    }

    /**
     * Remove the specified portal link.
     */
    public function destroy($id)
    {
        $portalLink = PortalLink::findOrFail($id);

        // Delete image if exists
        if ($portalLink->image) {
            Storage::disk('public')->delete($portalLink->image);
        }

        $portalLink->delete();

        return response()->json(['success' => true, 'message' => 'Portal link berhasil dihapus']);
    }

    /**
     * Update portal internal PIN (superadmin only).
     */
    public function updatePin(Request $request)
    {
        if (! $request->user()->hasRole('superadmin')) {
            abort(403);
        }

        $request->validate([
            'internal_pin' => 'required|string|min:8|max:50',
        ]);

        PortalSetting::setInternalPin($request->internal_pin);

        return response()->json(['success' => true, 'message' => 'PIN portal berhasil diperbarui']);
    }
}
