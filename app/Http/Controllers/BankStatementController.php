<?php

namespace App\Http\Controllers;

use App\Models\BankStatement;
use App\Models\Voucher;
use App\Models\WithdrawalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BankStatementController extends Controller
{
    public function index()
    {
        $statements = BankStatement::withCount('withdrawalEntries')
            ->with('uploadUser')
            ->orderByDesc('created_at')
            ->paginate(20);

        return \Inertia\Inertia::render('BankStatement/Index', [
            'statements' => $statements,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        try {
            $validated = $request->validate([
                'statement_file' => 'required|file|extensions:xls,xlsx,csv|max:10240',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Bank statement validation failed: ' . json_encode($e->errors()));
            throw $e;
        }

        \Log::info('Bank statement upload request', [
            'user_id' => $request->user()?->id,
            'filename' => $request->file('statement_file')?->getClientOriginalName(),
        ]);
        $file = $request->file('statement_file');
        $originalExtension = strtolower($file->getClientOriginalExtension() ?? 'csv');
        $storedFileName = uniqid('stmt_', true).'.'.$originalExtension;
        $storedPath = $file->storeAs('bank-statements', $storedFileName, 'public');

        $spreadsheet = IOFactory::load(Storage::disk('public')->path($storedPath));
        $sheet = $spreadsheet->getActiveSheet();
        $rows = [];

        foreach ($sheet->getRowIterator() as $row) {
            $cellIterator = $row->getCellIterator();
            $cellIterator->setIterateOnlyExistingCells(false);
            $cells = [];
            foreach ($cellIterator as $cell) {
                $cells[] = $cell->getValue();
            }
            if (count(array_filter($cells)) > 0) {
                $rows[] = $cells;
            }
        }

        $parsed = $this->parseStatementRows($rows);

        $statement = BankStatement::create([
            'filename' => $file->getClientOriginalName(),
            'stored_path' => $storedPath,
            'account_number' => $parsed['account_number'] ?? null,
            'account_holder_name' => $parsed['account_holder_name'] ?? null,
            'statement_from' => $parsed['statement_from'] ?? null,
            'statement_to' => $parsed['statement_to'] ?? null,
            'opening_balance' => $parsed['opening_balance'] ?? 0,
            'closing_balance' => $parsed['closing_balance'] ?? 0,
            'total_debits' => $parsed['total_debits'] ?? 0,
            'total_credits' => $parsed['total_credits'] ?? 0,
            'dr_count' => $parsed['dr_count'] ?? 0,
            'cr_count' => $parsed['cr_count'] ?? 0,
            'uploaded_by' => $request->user()?->id,
        ]);

        foreach ($parsed['withdrawals'] as $withdrawal) {
            WithdrawalEntry::create([
                'bank_statement_id' => $statement->id,
                'transaction_date' => $withdrawal['date'],
                'narration' => $withdrawal['narration'],
                'ref_no' => $withdrawal['ref_no'] ?? null,
                'value_date' => $withdrawal['value_date'] ?? null,
                'withdrawal_amount' => $withdrawal['amount'],
                'closing_balance' => $withdrawal['balance'] ?? null,
            ]);
        }

        return back()->with('success', "Statement uploaded. {$parsed['withdrawal_count']} withdrawal entries stored.");
    }

    public function show(BankStatement $bankStatement)
    {
        $bankStatement->load(['withdrawalEntries' => function ($query) {
            $query->orderBy('transaction_date');
        }, 'withdrawalEntries.voucher', 'uploadUser']);

        return \Inertia\Inertia::render('BankStatement/Withdrawals', [
            'statement' => $bankStatement,
            'withdrawals' => $bankStatement->withdrawalEntries,
        ]);
    }

    public function destroy(BankStatement $bankStatement): RedirectResponse
    {
        $storedPath = $bankStatement->stored_path;

        DB::transaction(function () use ($bankStatement): void {
            $withdrawals = $bankStatement->withdrawalEntries()->get(['id', 'voucher_id']);
            $withdrawalIds = $withdrawals->modelKeys();
            $voucherIds = $withdrawals->pluck('voucher_id')->filter()->unique();

            Voucher::query()
                ->whereIn('withdrawal_entry_id', $withdrawalIds)
                ->orWhereIn('id', $voucherIds)
                ->delete();

            $bankStatement->withdrawalEntries()->delete();
            $bankStatement->delete();
        });

        $disk = Storage::disk('public');
        if ($disk->exists($storedPath) && ! $disk->delete($storedPath)) {
            throw new \RuntimeException("Unable to delete bank statement file [{$storedPath}].");
        }

        return redirect()
            ->route('bank-statements.index')
            ->with('success', 'Bank statement, withdrawals, and linked vouchers deleted.');
    }

    private function parseStatementRows(array $rows): array
    {
        $result = [
            'withdrawals' => [],
            'withdrawal_count' => 0,
            'total_debits' => 0,
            'total_credits' => 0,
            'dr_count' => 0,
            'cr_count' => 0,
        ];

        $headerRowIndex = null;
        $headerColumns = [];

        // Find the header row: Date | Narration | Chq./Ref.No. | Value Dt | Withdrawal Amt. | Deposit Amt. | Closing Balance
        foreach ($rows as $index => $row) {
            $joined = implode(' ', array_map(fn($v) => strtolower((string) $v), $row));
            if (str_contains($joined, 'date') && str_contains($joined, 'narration') && str_contains($joined, 'withdrawal')) {
                $headerRowIndex = $index;
                foreach ($row as $colIndex => $cell) {
                    $label = strtolower(trim((string) $cell));
                    if (str_contains($label, 'date') && !str_contains($label, 'value')) {
                        $headerColumns['date'] = $colIndex;
                    } elseif (str_contains($label, 'narration')) {
                        $headerColumns['narration'] = $colIndex;
                    } elseif (str_contains($label, 'chq') || str_contains($label, 'ref')) {
                        $headerColumns['ref_no'] = $colIndex;
                    } elseif (str_contains($label, 'value dt')) {
                        $headerColumns['value_date'] = $colIndex;
                    } elseif (str_contains($label, 'withdrawal')) {
                        $headerColumns['withdrawal'] = $colIndex;
                    } elseif (str_contains($label, 'deposit')) {
                        $headerColumns['deposit'] = $colIndex;
                    } elseif (str_contains($label, 'closing')) {
                        $headerColumns['balance'] = $colIndex;
                    }
                }
                break;
            }
        }

        if ($headerRowIndex === null) {
            return $result;
        }

        // Extract account info from rows before the header
        for ($i = 0; $i < $headerRowIndex; $i++) {
            $row = $rows[$i];
            $joined = implode(' ', array_map(fn($v) => strtolower((string) $v), $row));

            if (str_contains($joined, 'account no') || str_contains($joined, 'account no :')) {
                foreach ($row as $cell) {
                    if (preg_match('/\d{10,}/', (string) $cell, $matches)) {
                        $result['account_number'] = $matches[0];
                        break;
                    }
                }
            }

            if (str_contains($joined, 'statement from')) {
                if (preg_match('/(\d{2}\/\d{2}\/\d{4})/', $joined, $m)) {
                    $result['statement_from'] = date('Y-m-d', strtotime(str_replace('/', '-', $m[1])));
                }
                if (preg_match('/to\s*[:]\s*(\d{2}\/\d{2}\/\d{4})/', $joined, $m)) {
                    $result['statement_to'] = date('Y-m-d', strtotime(str_replace('/', '-', $m[1])));
                }
            }

            if (str_contains($joined, 'opening balance')) {
                if (preg_match('/([\d,]+\.\d{2})/', $joined, $m)) {
                    $result['opening_balance'] = (float) str_replace(',', '', $m[1]);
                }
            }

            if (str_contains($joined, 'closing bal')) {
                if (preg_match('/([\d,]+\.\d{2})/', $joined, $m)) {
                    $result['closing_balance'] = (float) str_replace(',', '', $m[1]);
                }
            }
        }

        // Parse transaction rows
        for ($i = $headerRowIndex + 1; $i < count($rows); $i++) {
            $row = $rows[$i];

            $dateVal = $row[$headerColumns['date']] ?? null;
            if (!$dateVal || !preg_match('/^\d{2}\/\d{2}\/\d{2}$/', (string) $dateVal)) {
                continue;
            }

            $narration = $row[$headerColumns['narration']] ?? '';
            $refNo = $row[$headerColumns['ref_no']] ?? null;
            $valueDate = $row[$headerColumns['value_date']] ?? null;
            $withdrawal = $row[$headerColumns['withdrawal']] ?? null;
            $deposit = $row[$headerColumns['deposit']] ?? null;
            $balance = $row[$headerColumns['balance']] ?? null;

            $withdrawalAmt = $withdrawal !== null && $withdrawal !== '' ? (float) $withdrawal : 0;
            $depositAmt = $deposit !== null && $deposit !== '' ? (float) $deposit : 0;
            $balanceAmt = $balance !== null && $balance !== '' ? (float) $balance : null;

            $parsedDate = $this->parseIndianDate((string) $dateVal);
            $parsedValueDate = $valueDate ? $this->parseIndianDate((string) $valueDate) : null;

            if ($withdrawalAmt > 0) {
                $result['withdrawals'][] = [
                    'date' => $parsedDate,
                    'narration' => trim((string) $narration),
                    'ref_no' => $refNo ? trim((string) $refNo) : null,
                    'value_date' => $parsedValueDate,
                    'amount' => $withdrawalAmt,
                    'balance' => $balanceAmt,
                ];
                $result['total_debits'] += $withdrawalAmt;
                $result['dr_count']++;
            } elseif ($depositAmt > 0) {
                $result['total_credits'] += $depositAmt;
                $result['cr_count']++;
            }

            $result['withdrawal_count'] = count($result['withdrawals']);
        }

        return $result;
    }

    private function parseIndianDate(string $date): ?string
    {
        // DD/MM/YY format
        if (preg_match('/^(\d{2})\/(\d{2})\/(\d{2})$/', $date, $m)) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];
            $fullYear = $year < 50 ? 2000 + $year : 1900 + $year;
            return sprintf('%04d-%02d-%02d', $fullYear, $month, $day);
        }
        return null;
    }
}
