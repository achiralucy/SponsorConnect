<?php
namespace App\Http\Controllers;

use App\Models\FinanceTransaction;
use App\Models\RabItem;
use App\Models\SponsorshipApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FinanceController extends Controller
{
    public function rab(string $proposalId) {
        $proposal = $this->accessibleProposal($proposalId);
        $proposal->load('rabItems');

        return view('finance.rab-view', ['proposal'=>$proposal, 'categories'=>RabItem::CATEGORIES]);
    }

    public function storeRab(string $proposalId) {
        $proposal = $this->ownedProposal($proposalId);

        return redirect()->route('panitia.finance.rab', $proposal->id)
            ->with('error', 'RAB sudah terkunci karena pengajuan telah dikirim dan tidak dapat diubah.');
    }

    public function transactions(string $proposalId) {
        $proposal = $this->accessibleProposal($proposalId);
        $proposal->load(['rabItems','transactions']);
        $totalRab=(float)$proposal->rabItems->sum('total');
        $totalReal=(float)$proposal->transactions->sum('total');
        $summary=['total_rab'=>$totalRab,'total_real'=>$totalReal,'sisa'=>$totalRab-$totalReal,'jumlah_transaksi'=>$proposal->transactions->count()];
        $categories=collect(RabItem::CATEGORIES)->map(function($category) use($proposal,$totalRab,$totalReal) {
            $rab=(float)$proposal->rabItems->where('kategori',$category)->sum('total');
            $real=(float)$proposal->transactions->where('kategori',$category)->sum('total');
            return ['kategori'=>$category,'rab'=>$rab,'real'=>$real,'selisih'=>$rab-$real];
        });
        $summary['categories']=$categories;
        return view('finance.transactions',['proposal'=>$proposal,'transactions'=>$proposal->transactions()->latest('tanggal_transaksi')->get(),'summary'=>$summary]);
    }

    public function createTransaction(string $proposalId) {
        $proposal=$this->ownedProposal($proposalId); $proposal->load('rabItems');
        return view('finance.transaction-form',['proposal'=>$proposal,'transaction'=>null,'categories'=>RabItem::CATEGORIES]);
    }

    public function storeTransaction(Request $request,string $proposalId) {
        $proposal=$this->ownedProposal($proposalId); $data=$this->validateTransaction($request,$proposal);
        $path=$request->hasFile('bukti_transaksi')?$request->file('bukti_transaksi')->store('transactions','public'):null;
        $proposal->transactions()->create($data+['total'=>round((float)$data['jumlah']*(float)$data['harga_satuan'],2),'bukti_transaksi'=>$path]);
        return redirect()->route('panitia.finance.transactions',$proposal->id)->with('success','Transaksi berhasil ditambahkan.');
    }

    public function editTransaction(string $proposalId,string $transactionId) {
        $proposal=$this->ownedProposal($proposalId); $transaction=$proposal->transactions()->findOrFail($transactionId); $proposal->load('rabItems');
        return view('finance.transaction-form',['proposal'=>$proposal,'transaction'=>$transaction,'categories'=>RabItem::CATEGORIES]);
    }

    public function updateTransaction(Request $request,string $proposalId,string $transactionId) {
        $proposal=$this->ownedProposal($proposalId); $transaction=$proposal->transactions()->findOrFail($transactionId); $data=$this->validateTransaction($request,$proposal);
        $old=$transaction->bukti_transaksi;
        if ($request->hasFile('bukti_transaksi')) $data['bukti_transaksi']=$request->file('bukti_transaksi')->store('transactions','public');
        $transaction->update($data+['total'=>round((float)$data['jumlah']*(float)$data['harga_satuan'],2)]);
        if ($request->hasFile('bukti_transaksi') && $old) Storage::disk('public')->delete($old);
        return redirect()->route('panitia.finance.transactions',$proposal->id)->with('success','Transaksi berhasil diperbarui.');
    }

    public function destroyTransaction(string $proposalId,string $transactionId) {
        $proposal=$this->ownedProposal($proposalId); $transaction=$proposal->transactions()->findOrFail($transactionId);
        if ($transaction->bukti_transaksi) Storage::disk('public')->delete($transaction->bukti_transaksi);
        $transaction->delete();
        return redirect()->route('panitia.finance.transactions',$proposal->id)->with('success','Transaksi berhasil dihapus.');
    }

    public function report(string $proposalId) {
        $proposal=$this->accessibleProposal($proposalId); $proposal->load(['rabItems','transactions']);
        $totalRab=(float)$proposal->rabItems->sum('total'); $totalReal=(float)$proposal->transactions->sum('total');
        $categories=collect(RabItem::CATEGORIES)->map(function($category) use($proposal) {
            $rab=(float)$proposal->rabItems->where('kategori',$category)->sum('total');
            $real=(float)$proposal->transactions->where('kategori',$category)->sum('total');
            return ['kategori'=>$category,'rab'=>$rab,'real'=>$real,'selisih'=>$rab-$real];
        });
        $summary=['categories'=>$categories,'total_rab'=>$totalRab,'total_real'=>$totalReal,'sisa'=>$totalRab-$totalReal];
        return view('finance.report',['proposal'=>$proposal,'summary'=>$summary]);
    }

    private function ownedProposal(string $id): SponsorshipApplication {
        abort_unless(auth()->user()->role==='panitia',403);
        $profile=auth()->user()->panitiaProfile; abort_unless($profile,403);
        return $profile->applications()->findOrFail($id);
    }

    private function accessibleProposal(string $id): SponsorshipApplication {
        $user=auth()->user();
        if ($user->role==='admin') return SponsorshipApplication::findOrFail($id);
        if ($user->role==='panitia') return $this->ownedProposal($id);
        if ($user->role==='sponsor') {
            $profile = $user->sponsorProfile;
            abort_unless($profile, 403, 'Profil sponsor tidak ditemukan.');

            return SponsorshipApplication::whereHas(
                'sponsorship',
                fn ($query) => $query->where('sponsor_id', $profile->id)
            )->findOrFail($id);
        }
        abort(403);
    }

    private function validateTransaction(Request $request,SponsorshipApplication $proposal): array {
        $data=$request->validate([
            'rab_item_id'=>'nullable|integer',
            'tanggal_transaksi'=>'required|date',
            'kategori'=>'required|in:Konsumsi,Acara,Perlengkapan',
            'nama_transaksi'=>'required|string|max:255',
            'jumlah'=>'required|numeric|min:0.01',
            'satuan'=>'required|string|max:50',
            'harga_satuan'=>'required|numeric|min:0',
            'keterangan'=>'nullable|string|max:5000',
            'bukti_transaksi'=>'nullable|file|mimes:jpg,jpeg,png,pdf|max:5120',
        ]);
        if (!empty($data['rab_item_id'])) {
            $rabItem=$proposal->rabItems()->findOrFail($data['rab_item_id']);
            if ($data['kategori']!==$rabItem->kategori) abort(422,'Kategori transaksi harus sesuai item RAB.');
        }
        return $data;
    }
}
