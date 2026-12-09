<?php

namespace App\Livewire\Admin;

use App\Enums\PublicationStatus;
use App\Enums\RfqStatus;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\Page;
use App\Models\Product;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Admin landing page. Every card is gated by permission; RFQ counts and lists respect the data scope.
 */
#[Layout('layouts.admin')]
#[Title('Dashboard')]
class Dashboard extends Component
{
    /**
     * @return list<array{label: string, value: int, hint: string, url: string}>
     */
    #[Computed]
    public function cards(): array
    {
        /** @var User $user */
        $user = Auth::user();
        $cards = [];

        if ($user->hasPermission('rfqs.view')) {
            $visible = Rfq::query()->visibleTo($user);
            $cards[] = ['label' => 'RFQ baru', 'value' => (clone $visible)->where('status', RfqStatus::New)->count(), 'hint' => $user->hasPermission('rfqs.view_all') ? 'Semua RFQ' : 'RFQ yang ditugaskan kepada Anda', 'url' => route('admin.rfqs.index', ['status' => RfqStatus::New->value])];
            $cards[] = ['label' => 'RFQ diproses', 'value' => (clone $visible)->whereIn('status', [RfqStatus::Reviewed, RfqStatus::InProgress, RfqStatus::Quoted])->count(), 'hint' => 'Reviewed, In Progress, Quoted', 'url' => route('admin.rfqs.index')];

            if ($user->hasPermission('rfqs.view_all')) {
                $cards[] = ['label' => 'RFQ tanpa PIC', 'value' => Rfq::query()->whereNull('assigned_user_id')->count(), 'hint' => 'Perlu penugasan', 'url' => route('admin.rfqs.index', ['assignee' => 'none'])];
            }
        }

        if ($user->hasPermission('contact_messages.view')) {
            $cards[] = ['label' => 'Pesan kontak baru', 'value' => ContactMessage::query()->where('status', ContactMessage::STATUS_NEW)->count(), 'hint' => 'Belum dibaca', 'url' => route('admin.contact-messages.index', ['status' => ContactMessage::STATUS_NEW])];
        }

        if ($user->hasPermission('products.view')) {
            $cards[] = ['label' => 'Produk terbit', 'value' => Product::query()->published()->count(), 'hint' => Product::query()->where('status', PublicationStatus::Draft)->count().' draf', 'url' => route('admin.products.index')];
        }

        if ($user->hasPermission('articles.view')) {
            $cards[] = ['label' => 'Artikel terbit', 'value' => Article::query()->published()->count(), 'hint' => Article::query()->where('status', PublicationStatus::Draft)->count().' draf', 'url' => route('admin.articles.index')];
        }

        if ($user->hasPermission('pages.view')) {
            $cards[] = ['label' => 'Halaman terbit', 'value' => Page::query()->published()->count(), 'hint' => Page::query()->where('status', PublicationStatus::Draft)->count().' draf', 'url' => route('admin.pages.index')];
        }

        return $cards;
    }

    /**
     * The five most recent RFQs inside the user's data scope.
     *
     * @return Collection<int, Rfq>
     */
    #[Computed]
    public function recentRfqs(): Collection
    {
        $user = Auth::user();
        if (! $user->hasPermission('rfqs.view')) {
            return collect();
        }

        return Rfq::query()->visibleTo($user)->with('assignedUser:id,name')->latest('requested_at')->latest('id')->limit(5)->get();
    }

    public function render()
    {
        return view('livewire.admin.dashboard');
    }
}
