<?php

namespace App\Http\Controllers;

use App\Models\FinanceTransaction;
use App\Models\RabItem;
use App\Models\SponsorProfile;
use App\Models\SponsorshipApplication;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FinanceController extends Controller
{
    public function rab(string $proposalId): View
    {
        $proposal = $this->accessibleProposal($proposalId);
        $proposal->load('rabItems');

        return view('finance.rab-view', [
            'proposal' => $proposal,
            'categories' => RabItem::CATEGORIES,
        ]);
    }

    public function transactions(string $proposalId): View
    {
        $proposal = $this->accessibleProposal($proposalId);
        $proposal->load(['rabItems', 'transactions']);

        return view('finance.transactions', [
            'proposal' => $proposal,
            'transactions' => $proposal->transactions->sortByDesc('tanggal_transaksi')->values(),
            'summary' => $this->summary($proposal),
            'canManage' => auth()->user()->role === 'panitia',
        ]);
    }

    public function createTransaction(string $proposalId): View
    {
        $proposal = $this->ownedPanitiaProposal($proposalId);
        $proposal->load('rabItems');

        return view('finance.transaction-form', [
            'proposal' => $proposal,
            'transaction' => null,
            'categories' => RabItem::CATEGORIES,
        ]);
    }

    public function storeTransaction(Request $request, string $proposalId): RedirectResponse
    {
        $proposal = $this->ownedPanitiaProposal($proposalId);
        $data = $this->validateTransaction($request, $proposal);
        $path = $request->hasFile('bukti_transaksi')
            ? $request->file('bukti_transaksi')->store('transactions', 'local')
            : null;

        try {
            DB::transaction(function () use ($proposal, $data, $path): void {
                $proposal->transactions()->create([
                    ...$data,
                    'total' => round((float) $data['jumlah'] * (float) $data['harga_satuan'], 2),
                    'bukti_transaksi' => $path,
                ]);
            });
        } catch (Throwable $exception) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $exception;
        }

        return redirect()->route('panitia.finance.transactions', $proposal->id)
            ->with('success', 'Transaksi berhasil ditambahkan.');
    }

    public function editTransaction(string $proposalId, string $transactionId): View
    {
        $proposal = $this->ownedPanitiaProposal($proposalId);
        $transaction = $proposal->transactions()->findOrFail($transactionId);
        $proposal->load('rabItems');

        return view('finance.transaction-form', [
            'proposal' => $proposal,
            'transaction' => $transaction,
            'categories' => RabItem::CATEGORIES,
        ]);
    }

    public function updateTransaction(
        Request $request,
        string $proposalId,
        string $transactionId
    ): RedirectResponse {
        $proposal = $this->ownedPanitiaProposal($proposalId);
        $transaction = $proposal->transactions()->findOrFail($transactionId);
        $data = $this->validateTransaction($request, $proposal);
        $oldPath = $transaction->bukti_transaksi;
        $newPath = $request->hasFile('bukti_transaksi')
            ? $request->file('bukti_transaksi')->store('transactions', 'local')
            : null;

        if ($newPath) {
            $data['bukti_transaksi'] = $newPath;
        }

        try {
            DB::transaction(function () use ($transaction, $data): void {
                $transaction->update([
                    ...$data,
                    'total' => round((float) $data['jumlah'] * (float) $data['harga_satuan'], 2),
                ]);
            });
        } catch (Throwable $exception) {
            if ($newPath) {
                Storage::disk('local')->delete($newPath);
            }

            throw $exception;
        }

        if ($newPath && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('panitia.finance.transactions', $proposal->id)
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    public function destroyTransaction(string $proposalId, string $transactionId): RedirectResponse
    {
        $proposal = $this->ownedPanitiaProposal($proposalId);
        $transaction = $proposal->transactions()->findOrFail($transactionId);
        $path = $transaction->bukti_transaksi;

        DB::transaction(fn () => $transaction->delete());

        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('panitia.finance.transactions', $proposal->id)
            ->with('success', 'Transaksi berhasil dihapus.');
    }

    public function evidence(string $proposalId, string $transactionId): StreamedResponse
    {
        $proposal = $this->accessibleProposal($proposalId);
        $transaction = $proposal->transactions()->findOrFail($transactionId);
        abort_unless($transaction->bukti_transaksi, 404);
        abort_unless(Storage::disk('local')->exists($transaction->bukti_transaksi), 404);

        return Storage::disk('local')->download($transaction->bukti_transaksi);
    }

    public function report(string $proposalId): View
    {
        $proposal = $this->accessibleProposal($proposalId);
        $proposal->load(['rabItems', 'transactions']);

        return view('finance.report', [
            'proposal' => $proposal,
            'summary' => $this->summary($proposal),
        ]);
    }

    private function ownedPanitiaProposal(string $proposalId): SponsorshipApplication
    {
        abort_unless(auth()->user()->role === 'panitia', 403);
        $profile = auth()->user()->panitiaProfile;
        abort_unless($profile, 403, 'Profil panitia tidak ditemukan.');

        return $profile->applications()->findOrFail($proposalId);
    }

    private function accessibleProposal(string $proposalId): SponsorshipApplication
    {
        $user = auth()->user();

        if ($user->role === 'admin') {
            return SponsorshipApplication::findOrFail($proposalId);
        }

        if ($user->role === 'panitia') {
            return $this->ownedPanitiaProposal($proposalId);
        }

        if ($user->role === 'sponsor') {
            $profile = $user->sponsorProfile;
            abort_unless($profile instanceof SponsorProfile, 403, 'Profil sponsor tidak ditemukan.');

            return SponsorshipApplication::whereHas(
                'sponsorship',
                fn ($query) => $query->where('sponsor_id', $profile->id)
            )->findOrFail($proposalId);
        }

        abort(403);
    }

    private function validateTransaction(Request $request, SponsorshipApplication $proposal): array
    {
        $data = $request->validate([
            'rab_item_id' => [
                'nullable',
                'integer',
                function (string $attribute, mixed $value, \Closure $fail) use ($proposal): void {
                    if ($value && ! $proposal->rabItems()->whereKey($value)->exists()) {
                        $fail('Item RAB yang dipilih tidak sesuai dengan proposal ini.');
                    }
                },
            ],
            'tanggal_transaksi' => 'required|date',
            'kategori' => 'required|in:Konsumsi,Acara,Perlengkapan',
            'nama_transaksi' => 'required|string|max:255',
            'jumlah' => 'required|numeric|min:0.01',
            'satuan' => 'required|string|max:50',
            'harga_satuan' => 'required|numeric|min:0',
            'keterangan' => 'nullable|string|max:5000',
            'bukti_transaksi' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);

        if (! empty($data['rab_item_id'])) {
            $rabItem = $proposal->rabItems()->findOrFail($data['rab_item_id']);
            if ($rabItem->kategori !== $data['kategori']) {
                throw ValidationException::withMessages([
                    'kategori' => 'Kategori transaksi harus sesuai dengan item RAB.',
                ]);
            }
        }

        return $data;
    }

    private function summary(SponsorshipApplication $proposal): array
    {
        $categories = collect(RabItem::CATEGORIES)->map(function (string $category) use ($proposal): array {
            $budget = (float) $proposal->rabItems
                ->where('kategori', $category)
                ->sum(fn (RabItem $item) => (float) $item->total);
            $actual = (float) $proposal->transactions
                ->where('kategori', $category)
                ->sum(fn (FinanceTransaction $transaction) => (float) $transaction->total);

            return [
                'kategori' => $category,
                'rab' => $budget,
                'real' => $actual,
                'selisih' => $budget - $actual,
            ];
        });

        $totalBudget = (float) $proposal->rabItems->sum(
            fn (RabItem $item) => (float) $item->total
        );
        $totalActual = (float) $proposal->transactions->sum(
            fn (FinanceTransaction $transaction) => (float) $transaction->total
        );

        return [
            'categories' => $categories,
            'total_rab' => $totalBudget,
            'total_real' => $totalActual,
            'sisa' => $totalBudget - $totalActual,
            'jumlah_transaksi' => $proposal->transactions->count(),
        ];
    }
}
