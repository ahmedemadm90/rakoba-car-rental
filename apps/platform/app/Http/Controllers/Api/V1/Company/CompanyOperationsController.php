<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Company;

use App\Domain\Tenancy\TenantContext;
use App\Http\Controllers\Controller;
use App\Models\DamageReport;
use App\Models\Expense;
use App\Models\Invoice;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

final class CompanyOperationsController extends Controller
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function storeDamageReport(Request $request): JsonResponse
    {
        $data = $request->validate([
            'vehicle_id' => ['required', Rule::exists('vehicles', 'id')->where('company_id', $this->tenantContext->companyId())],
            'reservation_id' => ['nullable', Rule::exists('reservations', 'id')->where('company_id', $this->tenantContext->companyId())],
            'severity' => ['required', 'in:minor,moderate,severe'],
            'description' => ['required', 'string'],
            'estimated_cost_minor' => ['required', 'integer', 'min:0'],
            'photos' => ['nullable', 'array'],
        ]);

        $report = DamageReport::query()->create([
            'company_id' => $this->tenantContext->companyId(),
            'vehicle_id' => $data['vehicle_id'],
            'reservation_id' => $data['reservation_id'] ?? null,
            'reported_by_user_id' => $request->user()->getKey(),
            'severity' => $data['severity'],
            'description' => $data['description'],
            'estimated_cost_minor' => $data['estimated_cost_minor'],
            'currency' => $this->tenantContext->company()->currency,
            'status' => 'reported',
            'media' => $data['photos'] ?? [],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Damage report submitted successfully.',
            'data' => $report,
        ], 201);
    }

    public function storeExpense(Request $request): JsonResponse
    {
        $data = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('company_id', $this->tenantContext->companyId())],
            'vehicle_id' => ['nullable', Rule::exists('vehicles', 'id')->where('company_id', $this->tenantContext->companyId())],
            'category' => ['required', 'string', 'max:64'],
            'amount_minor' => ['required', 'integer', 'min:1'],
            'currency' => ['required', 'string', 'size:3'],
            'description' => ['nullable', 'string'],
            'incurred_on' => ['required', 'date'],
        ]);

        $expense = Expense::query()->create([
            'company_id' => $this->tenantContext->companyId(),
            'branch_id' => $data['branch_id'],
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'category' => $data['category'],
            'amount_minor' => $data['amount_minor'],
            'currency' => strtoupper($data['currency']),
            'description' => $data['description'] ?? null,
            'recorded_by_user_id' => $request->user()->getKey(),
            'incurred_on' => $data['incurred_on'],
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Expense recorded successfully.',
            'data' => $expense,
        ], 201);
    }

    public function listInvoices(Request $request): JsonResponse
    {
        $invoices = Invoice::query()->latest()->paginate(20);

        return response()->json([
            'status' => 'success',
            'data' => $invoices,
        ]);
    }
}
