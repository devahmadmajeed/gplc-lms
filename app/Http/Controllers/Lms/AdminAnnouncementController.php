<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Lms\Concerns\ResolvesDefaultInstitute;
use App\Models\Announcement;
use App\Models\Batch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use App\Support\StoredPublicPath;

class AdminAnnouncementController extends Controller
{
    use ResolvesDefaultInstitute;

    public function index(): View
    {
        $institute = $this->defaultInstitute();

        $announcements = Announcement::query()
            ->where('institute_id', $institute->id)
            ->with(['batches' => fn ($q) => $q->orderBy('name')])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15);

        return view('lms.announcements.index', compact('announcements'));
    }

    public function create(): View
    {
        $announcementAudienceInitial = $this->announcementAudienceInitial(request(), null);

        return view('lms.announcements.create', compact('announcementAudienceInitial'));
    }

    public function store(Request $request): RedirectResponse
    {
        $institute = $this->defaultInstitute();

        [$data, $batchIds] = $this->validated($request, $institute->id);
        $data['created_by_user_id'] = Auth::id();

        DB::transaction(function () use ($request, $data, $batchIds) {
            $this->applyNewAttachment($request, $data);
            $announcement = Announcement::query()->create($data);
            $announcement->batches()->sync($batchIds);
        });

        return redirect()->route('announcements.index')->with('status', 'Announcement published.');
    }

    public function edit(Announcement $announcement): View
    {
        $this->assertSameInstitute($announcement);

        $announcementAudienceInitial = $this->announcementAudienceInitial(request(), $announcement);

        return view('lms.announcements.edit', compact('announcement', 'announcementAudienceInitial'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $this->assertSameInstitute($announcement);

        [$data, $batchIds] = $this->validated($request, $announcement->institute_id, $announcement);

        DB::transaction(function () use ($request, $announcement, $data, $batchIds) {
            $this->applyAnnouncementFileChanges($request, $announcement, $data);
            $announcement->update($data);
            $announcement->batches()->sync($batchIds);
        });

        return redirect()->route('announcements.index')->with('status', 'Announcement updated.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $this->assertSameInstitute($announcement);

        if ($announcement->image_path) {
            StoredPublicPath::delete($announcement->image_path);
        }
        if ($announcement->pdf_path) {
            StoredPublicPath::delete($announcement->pdf_path);
        }

        $announcement->delete();

        return redirect()->route('announcements.index')->with('status', 'Announcement removed.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: array<int, int>}
     */
    private function validated(Request $request, int $instituteId, ?Announcement $announcement = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', Rule::in(array_keys(Announcement::typeOptions()))],
            'body' => ['nullable', 'string', 'max:20000'],
            'link_url' => ['nullable', 'string', 'max:2048'],
            'published_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'audience_all' => ['sometimes', 'boolean'],
            'batch_ids' => [
                'exclude_if:audience_all,1',
                Rule::requiredIf(fn () => ! $request->boolean('audience_all')),
                'array',
                'min:1',
            ],
            'batch_ids.*' => [
                'integer',
                Rule::exists('batches', 'id')->where(fn ($q) => $q->where('institute_id', $instituteId)),
            ],
            'image' => ['prohibited'],
            'remove_image' => ['prohibited'],
            'pdf' => ['prohibited'],
            'remove_pdf' => ['prohibited'],
            'attachment' => ['nullable', 'file', 'mimes:jpeg,jpg,png,pdf', 'max:16384'],
            'remove_attachment' => ['nullable', 'in:1'],
        ]);

        $body = trim((string) ($validated['body'] ?? ''));
        $linkUrl = $this->normalizeAnnouncementLinkUrl((string) ($validated['link_url'] ?? ''));
        $keepsAttachment = $announcement !== null
            && $announcement->hasAttachment()
            && ! $request->boolean('remove_attachment');

        if (
            $body === ''
            && $linkUrl === null
            && ! $request->hasFile('attachment')
            && ! $keepsAttachment
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'body' => 'Add a message, link, or attach a file.',
            ]);
        }

        $batchIds = $request->boolean('audience_all')
            ? []
            : array_values(array_unique(array_map('intval', $validated['batch_ids'] ?? [])));

        $publishedAt = filled($validated['published_at'] ?? null)
            ? \Carbon\Carbon::parse($validated['published_at'])
            : null;

        $expiresAt = filled($validated['expires_at'] ?? null)
            ? \Carbon\Carbon::parse($validated['expires_at'])
            : null;

        $data = [
            'institute_id' => $instituteId,
            'title' => $validated['title'],
            'type' => $validated['type'],
            'body' => $body !== '' ? $body : null,
            'link_url' => $linkUrl,
            'published_at' => $publishedAt,
            'expires_at' => $expiresAt,
            'is_active' => true,
        ];

        return [$data, $batchIds];
    }

    private function normalizeAnnouncementLinkUrl(string $raw): ?string
    {
        $link = trim($raw);
        if ($link === '') {
            return null;
        }

        if (! preg_match('#^https?://#i', $link)) {
            $link = 'https://'.$link;
        }

        if (filter_var($link, FILTER_VALIDATE_URL) === false) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'link_url' => 'Enter a valid link URL.',
            ]);
        }

        return $link;
    }

    /** @param array<string, mixed> $data */
    private function applyAnnouncementFileChanges(Request $request, Announcement $announcement, array &$data): void
    {
        if ($request->boolean('remove_attachment')) {
            $this->clearAnnouncementAttachment($announcement, $data);
        }

        if ($request->hasFile('attachment')) {
            $this->clearAnnouncementAttachment($announcement, $data);
            $this->applyNewAttachment($request, $data);
        }
    }

    /** @param array<string, mixed> $data */
    private function applyNewAttachment(Request $request, array &$data): void
    {
        if (! $request->hasFile('attachment')) {
            return;
        }

        $file = $request->file('attachment');
        if ($file === null) {
            return;
        }

        if ($file->getClientMimeType() === 'application/pdf' || $file->getClientOriginalExtension() === 'pdf') {
            $data['pdf_path'] = StoredPublicPath::store($file, 'announcements/pdf');
            $data['image_path'] = null;

            return;
        }

        $data['image_path'] = StoredPublicPath::store($file, 'announcements/images');
        $data['pdf_path'] = null;
    }

    /** @param array<string, mixed> $data */
    private function clearAnnouncementAttachment(Announcement $announcement, array &$data): void
    {
        if ($announcement->image_path) {
            StoredPublicPath::delete($announcement->image_path);
            $data['image_path'] = null;
        }

        if ($announcement->pdf_path) {
            StoredPublicPath::delete($announcement->pdf_path);
            $data['pdf_path'] = null;
        }
    }

    /** @return array<string, mixed> */
    private function announcementAudienceInitial(Request $request, ?Announcement $announcement): array
    {
        $allBatches = $this->batchesPayload($this->batchesForPicker());

        if ($request->hasSession() && $request->session()->has('_old_input')) {
            $audienceAll = $request->old('audience_all') === '1'
                || $request->old('audience_all') === 1
                || $request->old('audience_all') === true;

            $selectedIds = array_values(array_unique(array_map(
                'intval',
                (array) $request->old('batch_ids', [])
            )));

            $academicYearId = (string) $request->old('announcement_academic_year_id', '');
            $semesterKey = (string) $request->old('announcement_semester_key', '');

            if ($academicYearId === '' && $selectedIds !== []) {
                foreach ($allBatches as $row) {
                    if (in_array((int) ($row['id'] ?? 0), $selectedIds, true)) {
                        $academicYearId = (string) ($row['year_id'] ?? '');
                        $semesterKey = (string) ($row['semester_key'] ?? '');

                        break;
                    }
                }
            }

            return [
                'allBatches' => $allBatches,
                'audienceAll' => $audienceAll,
                'selectedIds' => $selectedIds,
                'academicYearId' => $academicYearId,
                'semesterKey' => $semesterKey,
            ];
        }

        if ($announcement !== null) {
            $announcement->loadMissing([
                'batches' => fn ($q) => $q->with(['academicLevel', 'academicYear']),
            ]);

            $audienceAll = $announcement->batches->isEmpty();
            $selectedIds = $announcement->batches->pluck('id')->map(static fn ($id) => (int) $id)->values()->all();
            $academicYearId = '';
            $semesterKey = '';

            if (! $audienceAll) {
                $first = $announcement->batches->first();
                if ($first !== null) {
                    $first->loadMissing(['academicLevel', 'academicYear']);
                    $academicYearId = (string) $first->academic_year_id;
                    $termRaw = (string) ($first->semester_term ?? '');
                    $semesterKey = $first->academic_level_id.':'.$termRaw;
                }
            }

            return [
                'allBatches' => $allBatches,
                'audienceAll' => $audienceAll,
                'selectedIds' => $selectedIds,
                'academicYearId' => $academicYearId,
                'semesterKey' => $semesterKey,
            ];
        }

        return [
            'allBatches' => $allBatches,
            'audienceAll' => true,
            'selectedIds' => [],
            'academicYearId' => '',
            'semesterKey' => '',
        ];
    }

    /** @return Collection<int, Batch> */
    private function batchesForPicker(): Collection
    {
        $institute = $this->defaultInstitute();

        return Batch::query()
            ->where('institute_id', $institute->id)
            ->where('is_active', true)
            ->with(['academicLevel', 'academicYear'])
            ->orderForPicker()
            ->get();
    }

    /**
     * @param  Collection<int, Batch>  $batches
     * @return array<int, array<string, mixed>>
     */
    private function batchesPayload(Collection $batches): array
    {
        return $batches->map(function (Batch $b): array {
            $b->loadMissing(['academicLevel', 'academicYear']);
            $semesterLabel = $b->semesterPickerLabel();
            $termRaw = (string) ($b->semester_term ?? '');

            return [
                'id' => (int) $b->id,
                'year_id' => (int) $b->academic_year_id,
                'year_label' => $this->academicYearLabel($b),
                'level_id' => (int) $b->academic_level_id,
                'level_sort' => (int) ($b->academicLevel?->sort_order ?? 0),
                'semester_term' => $termRaw,
                'semester_key' => $b->academic_level_id.':'.$termRaw,
                'semester_label' => $semesterLabel,
                'section_name' => (string) $b->name,
                'label' => $b->displayLabel(),
            ];
        })->values()->all();
    }

    private function academicYearLabel(Batch $b): string
    {
        $year = $b->academicYear;
        if ($year === null) {
            return 'Academic year #'.(int) $b->academic_year_id;
        }

        $title = trim((string) ($year->title ?? ''));
        if ($title !== '') {
            return $title;
        }

        if ($year->starts_on && $year->ends_on) {
            return $year->starts_on->format('Y').'–'.$year->ends_on->format('Y');
        }

        return 'Academic year #'.(int) $year->id;
    }

    private function assertSameInstitute(Announcement $announcement): void
    {
        abort_unless((int) $announcement->institute_id === (int) $this->defaultInstitute()->id, 404);
    }
}
