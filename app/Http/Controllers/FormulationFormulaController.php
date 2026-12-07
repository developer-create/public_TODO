<?php

namespace App\Http\Controllers;

use App\FormulationAnimalGroup;
use App\FormulationFormula;
use App\FormulationFormulaConstraint;
use App\FormulationFormulaIngredient;
use App\FormulationNutrient;
use App\FormulationRawMaterial;
use App\Http\Controllers\Concerns\FormulationAccess;
use App\Utils\FormulationOptimizerUtil;
use App\Utils\ModuleUtil;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;

class FormulationFormulaController extends Controller
{
    use FormulationAccess;

    protected $moduleUtil;

    protected $optimizer;

    public function __construct(ModuleUtil $moduleUtil, FormulationOptimizerUtil $optimizer)
    {
        $this->moduleUtil = $moduleUtil;
        $this->optimizer = $optimizer;
    }

    public function index()
    {
        $this->authorizeFormulationAccess();
        $business_id = $this->businessId();

        if (request()->ajax()) {
            $formulas = FormulationFormula::leftJoin('formulation_animal_groups as ag', 'formulation_formulas.animal_group_id', '=', 'ag.id')
                ->where('formulation_formulas.business_id', $business_id)
                ->select([
                    'formulation_formulas.id',
                    'formulation_formulas.name',
                    'formulation_formulas.feed_type',
                    'formulation_formulas.version',
                    'formulation_formulas.status',
                    'formulation_formulas.calculated_cost_per_unit',
                    DB::raw('ag.name as animal_group_name'),
                ])
                ->orderBy('formulation_formulas.id', 'desc');

            return DataTables::of($formulas)
                ->editColumn('calculated_cost_per_unit', function ($row) {
                    return $row->calculated_cost_per_unit !== null
                        ? number_format((float) $row->calculated_cost_per_unit, 2)
                        : '-';
                })
                ->addColumn('action', function ($row) {
                    $show = action([self::class, 'show'], [$row->id]);
                    $edit = action([self::class, 'edit'], [$row->id]);
                    $formulator = action([self::class, 'formulator'], [$row->id]);
                    $delete = action([self::class, 'destroy'], [$row->id]);

                    return '<a href="'.$show.'" class="btn btn-xs btn-info">View</a> '.
                        '<a href="'.$formulator.'" class="btn btn-xs btn-primary">Formulate</a> '.
                        '<a href="'.$edit.'" class="btn btn-xs btn-warning">Edit</a> '.
                        '<button type="button" class="btn btn-xs btn-danger delete_formula" data-href="'.$delete.'">Delete</button>';
                })
                ->rawColumns(['action'])
                ->make(true);
        }

        return view('formulation.formulas.index');
    }

    public function create()
    {
        $this->authorizeFormulationAccess();

        return view('formulation.formulas.create', $this->formOptions());
    }

    public function store(Request $request)
    {
        $this->authorizeFormulationAccess();
        $business_id = $this->businessId();

        DB::transaction(function () use ($request, $business_id) {
            $header = $this->validateHeader($request);
            $header['business_id'] = $business_id;
            $header['created_by'] = $request->session()->get('user.id');
            $header['updated_by'] = $request->session()->get('user.id');
            $header['version'] = 1;

            $formula = FormulationFormula::create($header);
            $this->syncIngredients($formula, $request);
            $this->syncConstraints($formula, $request);
        });

        return redirect()->route('formulation.formulas.index')
            ->with('status', ['success' => 1, 'msg' => 'Formula created.']);
    }

    public function show($id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);

        return view('formulation.formulas.show', compact('formula'));
    }

    public function edit($id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);

        return view('formulation.formulas.edit', array_merge($this->formOptions(), compact('formula')));
    }

    public function update(Request $request, $id)
    {
        $this->authorizeFormulationAccess();
        $formula = FormulationFormula::where('business_id', $this->businessId())->findOrFail($id);

        DB::transaction(function () use ($request, $formula) {
            $header = $this->validateHeader($request);
            $header['updated_by'] = $request->session()->get('user.id');
            $formula->update($header);
            $formula->ingredients()->delete();
            $formula->constraints()->delete();
            $this->syncIngredients($formula, $request);
            $this->syncConstraints($formula, $request);
        });

        return redirect()->route('formulation.formulas.index')
            ->with('status', ['success' => 1, 'msg' => 'Formula updated.']);
    }

    public function destroy($id)
    {
        $this->authorizeFormulationAccess();
        $formula = FormulationFormula::where('business_id', $this->businessId())->findOrFail($id);
        $formula->delete();

        if (request()->ajax()) {
            return ['success' => 1, 'msg' => 'Formula deleted.'];
        }

        return redirect()->route('formulation.formulas.index')
            ->with('status', ['success' => 1, 'msg' => 'Formula deleted.']);
    }

    public function formulator($id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);
        $nutrients = FormulationNutrient::where('business_id', $this->businessId())->orderBy('name')->get()->keyBy('id');

        return view('formulation.formulas.formulator', compact('formula', 'nutrients'));
    }

    public function formulate(Request $request, $id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);
        $payload = $this->buildOptimizerPayload($formula);
        $result = $this->optimizer->formulate($payload['ingredients'], $payload['constraints']);

        if ($result['success']) {
            foreach ($formula->ingredients as $line) {
                if (isset($result['inclusions'][$line->raw_material_id])) {
                    $line->inclusion_percent = $result['inclusions'][$line->raw_material_id];
                    $line->save();
                }
            }
            $formula->update([
                'calculated_cost_per_unit' => $result['cost'],
                'nutrient_totals' => $result['nutrients'],
                'formulation_result' => $result,
                'status' => 'formulated',
                'updated_by' => $request->session()->get('user.id'),
            ]);
        }

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('formulation.formulas.formulator', $id)
            ->with($result['success'] ? 'status' : 'error', [
                $result['success'] ? 'success' : 'danger' => 1,
                'msg' => $result['message'],
            ]);
    }

    public function calculate(Request $request, $id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);
        $inclusions = [];
        foreach ($request->input('inclusions', []) as $rm_id => $pct) {
            $inclusions[(int) $rm_id] = (float) $pct;
        }
        if (empty($inclusions)) {
            foreach ($formula->ingredients as $line) {
                $inclusions[$line->raw_material_id] = (float) ($line->inclusion_percent ?? 0);
            }
        }

        $payload = $this->buildOptimizerPayload($formula);
        $calc = $this->optimizer->calculate($payload['ingredients'], $inclusions);
        $violations = $this->optimizer->validateConstraints($payload['constraints'], $calc['nutrients']);

        $response = array_merge($calc, [
            'valid' => empty($violations),
            'violations' => $violations,
        ]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($response);
        }

        return redirect()->route('formulation.formulas.formulator', $id)
            ->with('status', ['success' => 1, 'msg' => 'Calculation complete. Total inclusion: '.round($calc['total_inclusion'], 2).'%']);
    }

    public function validateFormula(Request $request, $id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);
        $payload = $this->buildOptimizerPayload($formula);
        $inclusions = [];
        foreach ($formula->ingredients as $line) {
            $inclusions[$line->raw_material_id] = (float) ($line->inclusion_percent ?? 0);
        }
        $calc = $this->optimizer->calculate($payload['ingredients'], $inclusions);
        $violations = $this->optimizer->validateConstraints($payload['constraints'], $calc['nutrients']);

        $result = [
            'valid' => empty($violations),
            'violations' => $violations,
            'total_inclusion' => $calc['total_inclusion'],
            'nutrients' => $calc['nutrients'],
            'cost' => $calc['cost'],
            'message' => empty($violations)
                ? 'Formula passes validation.'
                : 'Formula has '.count($violations).' constraint violation(s).',
        ];

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json($result);
        }

        return redirect()->route('formulation.formulas.formulator', $id)
            ->with(empty($violations) ? 'status' : 'error', [
                empty($violations) ? 'success' : 'danger' => 1,
                'msg' => $result['message'],
            ]);
    }

    public function print($id)
    {
        $this->authorizeFormulationAccess();
        $formula = $this->loadFormula($id);
        $nutrients = FormulationNutrient::where('business_id', $this->businessId())->orderBy('name')->get()->keyBy('id');

        return view('formulation.formulas.print', compact('formula', 'nutrients'));
    }

    public function duplicate($id)
    {
        $this->authorizeFormulationAccess();
        $source = $this->loadFormula($id);
        $business_id = $this->businessId();

        DB::transaction(function () use ($source, $business_id) {
            $new = $source->replicate(['calculated_cost_per_unit', 'nutrient_totals', 'formulation_result']);
            $new->business_id = $business_id;
            $new->name = $source->name.' (v'.((int) $source->version + 1).')';
            $new->version = (int) $source->version + 1;
            $new->parent_formula_id = $source->id;
            $new->status = 'draft';
            $new->save();

            foreach ($source->ingredients as $line) {
                $copy = $line->replicate();
                $copy->formula_id = $new->id;
                $copy->inclusion_percent = null;
                $copy->save();
            }
            foreach ($source->constraints as $c) {
                $copy = $c->replicate();
                $copy->formula_id = $new->id;
                $copy->save();
            }
        });

        return redirect()->route('formulation.formulas.index')
            ->with('status', ['success' => 1, 'msg' => 'New formula version created.']);
    }

    private function loadFormula($id): FormulationFormula
    {
        return FormulationFormula::where('business_id', $this->businessId())
            ->with(['ingredients.rawMaterial', 'constraints.nutrient', 'animalGroup'])
            ->findOrFail($id);
    }

    private function formOptions(): array
    {
        $business_id = $this->businessId();

        return [
            'animal_groups' => FormulationAnimalGroup::where('business_id', $business_id)->orderBy('name')->pluck('name', 'id'),
            'raw_materials' => FormulationRawMaterial::where('business_id', $business_id)->where('is_available', true)->orderBy('name')->get(),
            'nutrients' => FormulationNutrient::where('business_id', $business_id)->orderBy('name')->get(),
        ];
    }

    private function validateHeader(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'feed_type' => ['nullable', 'string', 'max:128'],
            'animal_group_id' => ['nullable', 'integer'],
            'production_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'classification' => ['nullable', 'string', 'max:128'],
            'status' => ['nullable', 'string', 'max:32'],
            'notes' => ['nullable', 'string'],
        ]);
    }

    private function syncIngredients(FormulationFormula $formula, Request $request): void
    {
        $rows = $request->input('ingredients', []);
        $order = 0;
        foreach ($rows as $row) {
            $rm_id = (int) ($row['raw_material_id'] ?? 0);
            if ($rm_id <= 0) {
                continue;
            }
            FormulationFormulaIngredient::create([
                'formula_id' => $formula->id,
                'raw_material_id' => $rm_id,
                'min_inclusion' => (float) ($row['min_inclusion'] ?? 0),
                'max_inclusion' => (float) ($row['max_inclusion'] ?? 100),
                'inclusion_percent' => isset($row['inclusion_percent']) && $row['inclusion_percent'] !== ''
                    ? (float) $row['inclusion_percent']
                    : null,
                'sort_order' => $order++,
            ]);
        }
    }

    private function syncConstraints(FormulationFormula $formula, Request $request): void
    {
        foreach ($request->input('constraints', []) as $row) {
            $nid = (int) ($row['nutrient_id'] ?? 0);
            if ($nid <= 0) {
                continue;
            }
            $min = $row['min_value'] ?? null;
            $max = $row['max_value'] ?? null;
            if (($min === null || $min === '') && ($max === null || $max === '')) {
                continue;
            }
            FormulationFormulaConstraint::create([
                'formula_id' => $formula->id,
                'nutrient_id' => $nid,
                'min_value' => $min !== '' ? $min : null,
                'max_value' => $max !== '' ? $max : null,
            ]);
        }
    }

    private function buildOptimizerPayload(FormulationFormula $formula): array
    {
        $ingredients = [];
        foreach ($formula->ingredients as $line) {
            $rm = $line->rawMaterial;
            if (! $rm) {
                continue;
            }
            $profile = $rm->nutrient_profile ?? [];
            $nutrients = [];
            foreach ($profile as $nid => $val) {
                $nutrients[(int) $nid] = (float) $val;
            }
            $ingredients[] = [
                'id' => $rm->id,
                'price' => (float) $rm->price_per_unit,
                'min' => (float) ($line->min_inclusion ?? $rm->min_inclusion ?? 0),
                'max' => (float) ($line->max_inclusion ?? $rm->max_inclusion ?? 100),
                'nutrients' => $nutrients,
            ];
        }

        $constraints = [];
        foreach ($formula->constraints as $c) {
            $constraints[] = [
                'nutrient_id' => (int) $c->nutrient_id,
                'min' => $c->min_value,
                'max' => $c->max_value,
            ];
        }

        return compact('ingredients', 'constraints');
    }
}
