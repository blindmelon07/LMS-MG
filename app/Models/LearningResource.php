<?php

namespace App\Models;

use App\Enums\ResourceType;
use Database\Factories\LearningResourceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * A learning material (uploaded file or external link) for a learning area and grade level.
 *
 * @property int $id
 * @property int $user_id
 * @property int $learning_area_id
 * @property int $grade_level_id
 * @property int|null $quarter
 * @property ResourceType $type
 * @property string $title
 * @property string|null $description
 * @property string|null $file_path
 * @property string|null $file_name
 * @property string|null $mime_type
 * @property int|null $file_size
 * @property string|null $url
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User $uploader
 * @property-read LearningArea $learningArea
 * @property-read GradeLevel $gradeLevel
 */
#[Fillable(['user_id', 'learning_area_id', 'grade_level_id', 'quarter', 'type', 'title', 'description', 'file_path', 'file_name', 'mime_type', 'file_size', 'url'])]
class LearningResource extends Model
{
    /** @use HasFactory<LearningResourceFactory> */
    use HasFactory;

    /**
     * Files are kept on the private local disk and served through a controller.
     */
    public const string DISK = 'local';

    public const string DIRECTORY = 'learning-resources';

    public const int MAX_FILE_KILOBYTES = 25600;

    /**
     * @var array<int, string>
     */
    public const array ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png'];

    /**
     * Only these types are shown inline in the browser; everything else is downloaded.
     *
     * @var array<int, string>
     */
    public const array PREVIEWABLE_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => ResourceType::class,
            'quarter' => 'integer',
            'file_size' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsToMany<Competency, $this>
     */
    public function competencies(): BelongsToMany
    {
        return $this->belongsToMany(Competency::class)->orderBy('code');
    }

    public function hasFile(): bool
    {
        return $this->file_path !== null;
    }

    public function isPreviewable(): bool
    {
        return $this->hasFile() && in_array($this->mime_type, self::PREVIEWABLE_MIME_TYPES, true);
    }

    public function deleteFile(): void
    {
        if ($this->file_path !== null) {
            Storage::disk(self::DISK)->delete($this->file_path);
        }
    }
}
