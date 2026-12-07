<?php

namespace App\Http\Controllers;

use App\FormulationAnimalGroup;
use App\FormulationNutrient;
use App\FormulationNutrientGroup;
use App\FormulationUnit;
use App\Http\Controllers\Concerns\FormulationAccess;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;

class FormulationMasterDataController extends Controller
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

        $units = FormulationUnit::where('business_id', $business_id)->orderBy('name')->get();
        $nutrient_groups = FormulationNutrientGroup::where('business_id', $business_id)->orderBy('name')->get();
        $nutrients = FormulationNutrient::where('business_id', $business_id)
            ->with(['group', 'unit'])
            ->orderBy('name')
            ->get();
        $animal_groups = FormulationAnimalGroup::where('business_id', $business_id)->orderBy('name')->get();

        return view('formulation.master_data.index', compact('units', 'nutrient_groups', 'nutrients', 'animal_groups'));
    }

    public function storeUnit(Request $request)
    {
        $this->authorizeFormulationAccess();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'symbol' => ['nullable', 'string', 'max:32'],
        ]);
        $data['business_id'] = $this->businessId();
        $data['is_active'] = true;
        FormulationUnit::create($data);

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Unit saved.']);
    }

    public function destroyUnit($id)
    {
        $this->authorizeFormulationAccess();
        FormulationUnit::where('business_id', $this->businessId())->where('id', $id)->delete();

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Unit deleted.']);
    }

    public function storeNutrientGroup(Request $request)
    {
        $this->authorizeFormulationAccess();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
        $data['business_id'] = $this->businessId();
        FormulationNutrientGroup::create($data);

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Nutrient group saved.']);
    }

    public function destroyNutrientGroup($id)
    {
        $this->authorizeFormulationAccess();
        FormulationNutrientGroup::where('business_id', $this->businessId())->where('id', $id)->delete();

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Nutrient group deleted.']);
    }

    public function storeNutrient(Request $request)
    {
        $this->authorizeFormulationAccess();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nutrient_group_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
            'default_min' => ['nullable', 'numeric'],
            'default_max' => ['nullable', 'numeric'],
        ]);
        $data['business_id'] = $this->businessId();
        FormulationNutrient::create($data);

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Nutrient saved.']);
    }

    public function destroyNutrient($id)
    {
        $this->authorizeFormulationAccess();
        FormulationNutrient::where('business_id', $this->businessId())->where('id', $id)->delete();

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Nutrient deleted.']);
    }

    public function storeAnimalGroup(Request $request)
    {
        $this->authorizeFormulationAccess();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);
        $data['business_id'] = $this->businessId();
        FormulationAnimalGroup::create($data);

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Animal group saved.']);
    }

    public function destroyAnimalGroup($id)
    {
        $this->authorizeFormulationAccess();
        FormulationAnimalGroup::where('business_id', $this->businessId())->where('id', $id)->delete();

        return redirect()->route('formulation.master-data.index')
            ->with('status', ['success' => 1, 'msg' => 'Animal group deleted.']);
    }
}
