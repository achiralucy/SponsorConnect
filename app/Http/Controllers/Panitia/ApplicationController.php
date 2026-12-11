<?php

namespace App\Http\Controllers\Panitia;

use App\Models\RabItem;
use App\Models\Sponsorship;
use App\Models\SponsorshipApplication;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class ApplicationController extends PanitiaController
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => 'nullable|in:pending,diterima,ditolak',
        ]);

        $applications = $this->ownedApplications()
            ->with('sponsorship.sponsor')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('panitia.applications.index', compact('applications', 'filters'));
    }

    public function destroy(string $id): RedirectResponse
    {
        $application = $this->ownedApplications()->findOrFail($id);

        if ($application->status !== SponsorshipApplication::STATUS_PENDING) {
            return redirect()->route('panitia.applications.show', $application->id)
                ->with('error', 'Pengajuan yang sudah diproses sponsor tidak bisa dibatalkan.');
        }

        $proposal = $application->proposal;
        $application->delete();

        if ($proposal) {
            Storage::disk('public')->delete($proposal);
        }

        return redirect()->route('panitia.applications.index')
            ->with('success', 'Pengajuan dibatalkan. Kamu bisa mengajukan lagi selama sponsorship masih dibuka.');
    }

    public function show(string $id): View
    {
        $application = $this->ownedApplications()
            ->with('sponsorship.sponsor')
            ->findOrFail($id);

        $application->markSeenByPanitia();

        return view('panitia.applications.show', compact('application'));
    }

    public function create(string $id): View|RedirectResponse
    {
        $sponsorship = Sponsorship::with('sponsor')->findOrFail($id);

        if ($blocked = $this->cannotApply($sponsorship)) {
            return $blocked;
        }

        return view('panitia.applications.create', compact('sponsorship'));
    }

    public function store(Request $request, string $id): RedirectResponse
    {
        $sponsorship = Sponsorship::findOrFail($id);

        if ($blocked = $this->cannotApply($sponsorship)) {
            return $blocked;
        }

        $data = $request->validate($this->rules(), $this->messages());
        $rabRows = $this->rabRows($data['items'] ?? []);

        $path = $request->file('proposal')->store('proposals', 'public');

        try {
            $application = DB::transaction(function () use ($data, $path, $rabRows, $sponsorship) {
                $application = $this->profile()->applications()->create(
                    Arr::except($data, ['proposal', 'items']) + [
                        'sponsorship_id' => $sponsorship->id,
                        'proposal'       => $path,
                        'status'         => SponsorshipApplication::STATUS_PENDING,
                    ]
                );

                if ($rabRows) {
                    $now = now();
                    RabItem::insert(array_map(
                        fn (array $row) => $row + [
                            'proposal_id' => $application->id,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ],
                        $rabRows
                    ));
                }

                return $application;
            });
        } catch (ValidationException $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        } catch (UniqueConstraintViolationException) {
            Storage::disk('public')->delete($path);

            return redirect()->route('panitia.sponsorships.index')
                ->with('error', 'Kamu sudah pernah mengajukan ke sponsorship ini.');
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($path);
            throw $exception;
        }

        return redirect()->route('panitia.applications.show', $application->id)
            ->with('success', 'Pengajuan berhasil dikirim. Pantau statusnya di halaman ini.');
    }

    private function ownedApplications()
    {
        return $this->profile()->applications();
    }

    private function cannotApply(Sponsorship $sponsorship): ?RedirectResponse
    {
        if (! $sponsorship->isOpen()) {
            return redirect()->route('panitia.sponsorships.index')
                ->with('error', 'Sponsorship ini sudah ditutup atau melewati batas pengajuan.');
        }

        $existing = $this->ownedApplications()
            ->where('sponsorship_id', $sponsorship->id)
            ->first();

        if ($existing) {
            return redirect()->route('panitia.applications.show', $existing->id)
                ->with('error', 'Kamu sudah mengajukan ke sponsorship ini. Satu panitia hanya bisa mengajukan satu kali.');
        }

        return null;
    }

    private function rules(): array
    {
        return [
            'nama_event'      => 'required|string|max:255',
            'deskripsi_event' => 'required|string|max:5000',
            'tanggal_event'   => 'required|date|after_or_equal:today',
            'lokasi_event'    => 'required|string|max:255',
            'pesan'           => 'nullable|string|max:2000',
            'items' => 'nullable|array',
            'items.*' => 'array',
            'items.*.*.item' => 'nullable|string|max:255',
            'items.*.*.jumlah' => 'nullable|numeric|min:0.01',
            'items.*.*.satuan' => 'nullable|string|max:50',
            'items.*.*.harga_satuan' => 'nullable|numeric|min:0',
            'proposal'        => [
                'required',
                'file',
                'mimes:pdf',
                'mimetypes:application/pdf',
                'max:5120',
            ],
        ];
    }

    private function rabRows(array $items): array
    {
        $unknownCategories = array_diff(array_keys($items), RabItem::CATEGORIES);
        if ($unknownCategories) {
            throw ValidationException::withMessages([
                'items' => 'Kategori RAB yang dipilih tidak valid.',
            ]);
        }

        $rows = [];
        foreach (RabItem::CATEGORIES as $category) {
            foreach (($items[$category] ?? []) as $row) {
                if (! collect($row)->filter(fn ($value) => $value !== null && $value !== '')->count()) {
                    continue;
                }

                if (empty($row['item']) || empty($row['jumlah']) || empty($row['satuan'])
                    || ! isset($row['harga_satuan']) || $row['harga_satuan'] === '') {
                    throw ValidationException::withMessages([
                        'items' => 'Lengkapi nama item, jumlah, satuan, dan harga satuan pada setiap baris RAB.',
                    ]);
                }

                $quantity = (float) $row['jumlah'];
                $unitPrice = (float) $row['harga_satuan'];

                $rows[] = [
                    'kategori' => $category,
                    'item' => trim($row['item']),
                    'jumlah' => $quantity,
                    'satuan' => trim($row['satuan']),
                    'harga_satuan' => $unitPrice,
                    'total' => round($quantity * $unitPrice, 2),
                ];
            }
        }

        return $rows;
    }

    private function messages(): array
    {
        return [
            'required'                     => ':attribute wajib diisi.',
            'max.string'                   => ':attribute maksimal :max karakter.',
            'date'                         => ':attribute harus berupa tanggal yang valid.',
            'tanggal_event.after_or_equal' => 'Tanggal event tidak boleh sebelum hari ini.',
            'proposal.required'            => 'Proposal wajib diunggah dalam format PDF.',
            'proposal.file'                => 'Proposal harus berupa file.',
            'proposal.uploaded'            => 'Proposal gagal diunggah. Pastikan ukuran file tidak melebihi batas server.',
            'proposal.mimes'               => 'Proposal harus berupa file PDF.',
            'proposal.mimetypes'           => 'Proposal harus berupa file PDF.',
            'proposal.max'                 => 'Ukuran proposal maksimal 5 MB.',
        ];
    }
}