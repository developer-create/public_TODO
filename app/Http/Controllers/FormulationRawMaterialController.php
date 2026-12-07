<?php

namespace App\Http\Controllers;

use App\FormulationNutrient;
use App\FormulationRawMaterial;
use App\Http\Controllers\Concerns\FormulationAccess;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulationRawMaterialController extends Controller
{
    use FormulationAccess;

    protected $moduleUtil;

    public function __construct(ModuleUtil $moduleUtil)
    {
        $this->moduleUtil = $moduleUtil;
    }

    public function index()
    {
        $this->authorizeFormulationAccess();
        $business_id = $this->businessId();

        if (request()->ajax()) {
            $materials = FormulationRawMaterial::where('business_id', $business_id)
                ->select([
                    'id', 'code', 'name', 'category', 'price_per_unit',
                    'is_available', 'min_inclusion', 'max_inclusion',
                ])
                ->orderBy('name');

            if (request()->filled('category')) {
                $materials->where('category', request()->input('category'));
            }

            return DataTables::of($materials)
                ->editColumn('is_available', function ($row) {
                    return $row->is_available ? '<span class="label label-success">Yes</span>' : '<span class="label label-default">No</span>';
                })
                ->editColumn('price_per_unit', function ($row) {
                    return number_format((float) $row->price_per_unit, 2);
                })
                ->addColumn('action', function ($row) {
                    $edit = action([self::class, 'edit'], [$row->id]);
                    $delete = action([self::class, 'destroy'], [$row->id]);

                    return '<a href="'.$edit.'" class="btn btn-xs btn-warning">Edit</a> '.
                        '<button type="button" class="btn btn-xs btn-danger delete_raw_material" data-href="'.$delete.'">Delete</button>';
                })
                ->rawColumns(['action', 'is_available'])
                ->make(true);
        }

        $categories = FormulationRawMaterial::where('business_id', $business_id)
            ->whereNotNull('category')
            ->where('category', '!=', '')
            ->distinct()
            ->orderBy('category')
            ->pluck('category', 'category');

        return view('formulation.raw_materials.index', compact('categories'));
    }

    public function create()
    {
        $this->authorizeFormulationAccess();
        $nutrients = FormulationNutrient::where('business_id', $this->businessId())->orderBy('name')->get();

        return view('formulation.raw_materials.create', compact('nutrients'));
    }

    public function store(Request $request)
    {
        $this->authorizeFormulationAccess();
        $data = $this->validateMaterial($request);
        $data['business_id'] = $this->businessId();
        $data['created_by'] = $request->session()->get('user.id');
        $data['updated_by'] = $request->session()->get('user.id');

        FormulationRawMaterial::create($data);

        return redirect()->route('formulation.raw-materials.index')
            ->with('status', ['success' => 1, 'msg' => 'Raw material saved.']);
    }

    public function edit($id)
    {
        $this->authorizeFormulationAccess();
        $material = FormulationRawMaterial::where('business_id', $this->businessId())->findOrFail($id);
        $nutrients = FormulationNutrient::where('business_id', $this->businessId())->orderBy('name')->get();

        return view('formulation.raw_materials.edit', compact('material', 'nutrients'));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeFormulationAccess();
        $material = FormulationRawMaterial::where('business_id', $this->businessId())->findOrFail($id);
        $data = $this->validateMaterial($request);
        $data['updated_by'] = $request->session()->get('user.id');
        $material->update($data);

        return redirect()->route('formulation.raw-materials.index')
            ->with('status', ['success' => 1, 'msg' => 'Raw material updated.']);
    }

    public function destroy($id)
    {
        $this->authorizeFormulationAccess();
        FormulationRawMaterial::where('business_id', $this->businessId())->where('id', $id)->delete();

        if (request()->ajax()) {
            return ['success' => 1, 'msg' => 'Raw material deleted.'];
        }

        return redirect()->route('formulation.raw-materials.index')
            ->with('status', ['success' => 1, 'msg' => 'Raw material deleted.']);
    }

    private function validateMaterial(Request $request): array
    {
        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:64'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:128'],
            'price_per_unit' => ['nullable', 'numeric', 'min:0'],
            'price_unit' => ['nullable', 'string', 'max:32'],
            'min_inclusion' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_inclusion' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'is_available' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
            'nutrient_profile' => ['nullable', 'array'],
        ]);

        $profile = [];
        foreach ($request->input('nutrient_profile', []) as $nid => $val) {
            if ($val !== null && $val !== '') {
                $profile[(int) $nid] = (float) $val;
            }
        }
        $validated['nutrient_profile'] = $profile;
        $validated['is_available'] = $request->has('is_available');

        return $validated;
    }
}
