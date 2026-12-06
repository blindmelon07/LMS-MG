<?php

namespace App\Http\Controllers\Resources;

use App\Enums\ResourceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Resources\LearningResourceRequest;
use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\LearningResource;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearningResourceController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'learning_area_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
            'type' => ['nullable', Rule::enum(ResourceType::class)],
            'competency_id' => ['nullable', 'integer', 'exists:competencies,id'],
        ]);

        if (isset($filters['competency_id'])) {
            $competency = Competency::query()->whereKey($filters['competency_id'])->firstOrFail();
            $filters['learning_area_id'] = $competency->learning_area_id;
            $filters['grade_level_id'] = $competency->grade_level_id;
        }

        $user = $request->user();

        $resources = LearningResource::query()
            ->with(['learningArea:id,name', 'gradeLevel:id,name', 'uploader:id,name', 'competencies:id,code,description'])
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->where('title', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"),
            ))
            ->when($filters['learning_area_id'] ?? null, fn (Builder $query, int $id) => $query->where('learning_area_id', $id))
            ->when($filters['grade_level_id'] ?? null, fn (Builder $query, int $id) => $query->where('grade_level_id', $id))
            ->when($filters['quarter'] ?? null, fn (Builder $query, int $quarter) => $query->where('quarter', $quarter))
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['competency_id'] ?? null, fn (Builder $query, int $id) => $query->whereHas(
                'competencies',
                fn (Builder $query) => $query->whereKey($id),
            ))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (LearningResource $resource) => [
                'id' => $resource->id,
                'title' => $resource->title,
                'description' => $resource->description,
                'type' => $resource->type->value,
                'type_label' => $resource->type->label(),
                'learning_area' => $resource->learningArea->name,
                'grade_level' => $resource->gradeLevel->name,
                'quarter' => $resource->quarter,
                'uploader' => $resource->uploader->name,
                'created_at' => $resource->created_at?->toDateString(),
                'file_name' => $resource->file_name,
                'file_size' => $resource->file_size,
                'url' => $resource->url,
                'previewable' => $resource->isPreviewable(),
                'competencies' => $resource->competencies->map(fn (Competency $competency) => [
                    'id' => $competency->id,
                    'code' => $competency->code,
                    'description' => $competency->description,
                ]),
                'can' => [
                    'update' => $user->can('update', $resource),
                    'delete' => $user->can('delete', $resource),
                ],
            ]);

        return Inertia::render('resources/index', [
            'resources' => $resources,
            'filters' => $filters,
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
            'gradeLevels' => GradeLevel::query()->orderBy('level')->get(['id', 'name']),
            'competencies' => isset($filters['learning_area_id'], $filters['grade_level_id'])
                ? Competency::query()
                    ->where('learning_area_id', $filters['learning_area_id'])
                    ->where('grade_level_id', $filters['grade_level_id'])
                    ->orderBy('quarter')
                    ->orderBy('code')
                    ->get(['id', 'code', 'quarter'])
                : [],
            'types' => ResourceType::options(),
            'canCreate' => $user->can('create', LearningResource::class),
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', LearningResource::class);

        return Inertia::render('resources/form', [
            'resource' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(LearningResourceRequest $request): RedirectResponse
    {
        $resource = new LearningResource([
            ...$request->safe()->except(['file', 'url', 'competency_ids']),
            'user_id' => $request->user()->id,
        ]);

        $this->applySource($resource, $request);
        $resource->save();
        $resource->competencies()->sync($request->validated('competency_ids', []));

        Audit::record('resource.created', $resource, "Added learning resource {$resource->title}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning resource added.')]);

        return to_route('learning-resources.index');
    }

    public function edit(LearningResource $learningResource): Response
    {
        Gate::authorize('update', $learningResource);

        return Inertia::render('resources/form', [
            'resource' => [
                ...$learningResource->only(['id', 'title', 'description', 'learning_area_id', 'grade_level_id', 'quarter', 'url', 'file_name']),
                'type' => $learningResource->type->value,
                'competency_ids' => $learningResource->competencies()->pluck('competencies.id'),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(LearningResourceRequest $request, LearningResource $learningResource): RedirectResponse
    {
        $learningResource->fill($request->safe()->except(['file', 'url', 'competency_ids']));
        $this->applySource($learningResource, $request);
        $learningResource->save();
        $learningResource->competencies()->sync($request->validated('competency_ids', []));

        Audit::record('resource.updated', $learningResource, "Updated learning resource {$learningResource->title}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning resource updated.')]);

        return to_route('learning-resources.index');
    }

    public function destroy(LearningResource $learningResource): RedirectResponse
    {
        Gate::authorize('delete', $learningResource);

        Audit::record('resource.deleted', null, "Deleted learning resource {$learningResource->title}", ['learning_resource_id' => $learningResource->id]);

        $learningResource->deleteFile();
        $learningResource->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning resource deleted.')]);

        return back();
    }

    public function download(LearningResource $learningResource): StreamedResponse
    {
        Gate::authorize('view', $learningResource);

        abort_unless($learningResource->hasFile(), 404);

        return Storage::disk(LearningResource::DISK)->download(
            (string) $learningResource->file_path,
            $learningResource->file_name,
        );
    }

    /**
     * Show a PDF or image inline; other file types are only downloadable.
     */
    public function preview(LearningResource $learningResource): StreamedResponse
    {
        Gate::authorize('view', $learningResource);

        abort_unless($learningResource->isPreviewable(), 404);

        return Storage::disk(LearningResource::DISK)->response(
            (string) $learningResource->file_path,
            $learningResource->file_name,
            ['Content-Type' => (string) $learningResource->mime_type, 'X-Content-Type-Options' => 'nosniff'],
        );
    }

    /**
     * Store a newly uploaded file, or switch to a link, replacing the previous source.
     */
    private function applySource(LearningResource $resource, LearningResourceRequest $request): void
    {
        $file = $request->file('file');

        if ($file !== null) {
            $resource->deleteFile();
            $resource->fill([
                'file_path' => $file->store(LearningResource::DIRECTORY, LearningResource::DISK),
                'file_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
                'mime_type' => $file->getMimeType(),
                'file_size' => $file->getSize(),
                'url' => null,
            ]);

            return;
        }

        if ($request->filled('url')) {
            $resource->deleteFile();
            $resource->fill([
                'file_path' => null,
                'file_name' => null,
                'mime_type' => null,
                'file_size' => null,
                'url' => $request->validated('url'),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
            'gradeLevels' => GradeLevel::query()->orderBy('level')->get(['id', 'name']),
            'competencies' => Competency::query()
                ->orderBy('quarter')
                ->orderBy('code')
                ->get(['id', 'code', 'description', 'quarter', 'learning_area_id', 'grade_level_id']),
            'types' => ResourceType::options(),
            'allowedExtensions' => LearningResource::ALLOWED_EXTENSIONS,
            'maxFileMegabytes' => LearningResource::MAX_FILE_KILOBYTES / 1024,
        ];
    }
}
