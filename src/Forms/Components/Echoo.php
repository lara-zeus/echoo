<?php

namespace LaraZeus\Echoo\Forms\Components;

use Closure;
use Filament\Forms\Components\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use LaraZeus\Echoo\Concerns\HasAudioConfiguration;
use League\Flysystem\UnableToCheckFileExistence;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Throwable;

class Echoo extends Field
{
    use HasAudioConfiguration;

    /**
     * Allowed audio MIME types mapped to safe file extensions.
     *
     * @var array<string, string>
     */
    public const ALLOWED_AUDIO_MIME_TYPES = [
        'audio/wav' => 'wav',
        'audio/x-wav' => 'wav',
        'audio/wave' => 'wav',
        'audio/vnd.wave' => 'wav',
        'audio/webm' => 'webm',
        'video/webm' => 'webm',
        'audio/ogg' => 'ogg',
        'application/ogg' => 'ogg',
        'audio/opus' => 'opus',
        'audio/mpeg' => 'mp3',
        'audio/mp3' => 'mp3',
        'audio/mp4' => 'm4a',
        'audio/x-m4a' => 'm4a',
        'audio/m4a' => 'm4a',
        'audio/aac' => 'aac',
        'audio/x-aac' => 'aac',
        'audio/flac' => 'flac',
        'audio/x-flac' => 'flac',
    ];

    protected string $view = 'zeus-echoo::forms.components.echoo';

    protected string $directory = 'recordings';

    protected ?Closure $deleteUploadedFileUsing = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(static function (Echoo $component): Closure {
            return static function (string $attribute, mixed $value, Closure $fail) use ($component): void {
                if (blank($value) || $component->isExistingStoredAudioPath($value)) {
                    return;
                }

                $file = $component->resolveTemporaryUploadedFile($value);

                try {
                    $exists = $file !== null && $file->exists();
                } catch (UnableToCheckFileExistence) {
                    $exists = false;
                }

                if (! $exists || $component->resolveAllowedExtension($file) === null) {
                    $fail('validation.mimetypes')->translate([
                        'values' => implode(', ', array_unique(array_values(self::ALLOWED_AUDIO_MIME_TYPES))),
                    ]);
                }
            };
        });

        $this->dehydrateStateUsing(function ($state) {
            $oldFile = $this->getOriginalAudioPath();

            if (! $state) {
                if ($oldFile !== null) {
                    $this->deleteUploadedFile($oldFile);
                }

                return null;
            }

            if ($this->isExistingStoredAudioPath($state)) {
                return $state;
            }

            $file = $this->resolveTemporaryUploadedFile($state);

            if ($file === null) {
                return null;
            }

            try {
                if (! $file->exists()) {
                    return null;
                }
            } catch (UnableToCheckFileExistence) {
                return null;
            }

            $extension = $this->resolveAllowedExtension($file);

            if ($extension === null) {
                return null;
            }

            $filename = Str::ulid() . '.' . $extension;

            $path = $file->storeAs(
                $this->getDirectory(),
                $filename,
                $this->getDisk(),
            );

            if (! is_string($path)) {
                return null;
            }

            if ($this->getVisibility() === 'public') {
                rescue(fn () => Storage::disk($this->getDisk())->setVisibility($path, 'public'), report: false);
            }

            if ($oldFile !== null && $oldFile !== $path) {
                $this->deleteUploadedFile($oldFile);
            }

            return $path;
        });
    }

    public function deleteUploadedFileUsing(?Closure $callback): static
    {
        $this->deleteUploadedFileUsing = $callback;

        return $this;
    }

    public function deleteUploadedFile(string $file): static
    {
        if (blank($file)) {
            return $this;
        }

        if ($this->deleteUploadedFileUsing) {
            $this->evaluate($this->deleteUploadedFileUsing, [
                'file' => $file,
            ]);

            return $this;
        }

        rescue(
            fn () => Storage::disk($this->getDisk())->delete($file),
            report: false,
        );

        return $this;
    }

    protected function getOriginalAudioPath(): ?string
    {
        $record = rescue(fn () => $this->getRecord(), report: false);

        if (! $record) {
            return null;
        }

        $attribute = $this->getName();

        $oldFile = $record instanceof Model
            ? ($record->getOriginal($attribute) ?? data_get($record, $attribute))
            : data_get($record, $attribute);

        if (! is_string($oldFile) || blank($oldFile) || filter_var($oldFile, FILTER_VALIDATE_URL) !== false) {
            return null;
        }

        return $oldFile;
    }

    /**
     * Define the directory where the audio file should be placed.
     */
    public function directory(string $directory): static
    {
        $this->directory = $directory;

        return $this;
    }

    public function getDirectory(): string
    {
        return $this->directory;
    }

    protected function isExistingStoredAudioPath(mixed $value): bool
    {
        if (! is_string($value) || str_contains($value, '..')) {
            return false;
        }

        $directory = trim($this->getDirectory(), '/');

        if ($directory !== '' && ! str_starts_with($value, $directory . '/')) {
            return false;
        }

        try {
            return Storage::disk($this->getDisk())->exists($value);
        } catch (UnableToCheckFileExistence) {
            return false;
        }
    }

    protected function resolveTemporaryUploadedFile(mixed $state): ?TemporaryUploadedFile
    {
        if ($state instanceof TemporaryUploadedFile) {
            return $state;
        }

        if (! is_string($state) && ! is_array($state)) {
            return null;
        }

        try {
            $file = TemporaryUploadedFile::createFromLivewire($state);

            return $file instanceof TemporaryUploadedFile ? $file : null;
        } catch (Throwable) {
            return null;
        }
    }

    protected function resolveAllowedExtension(TemporaryUploadedFile $file): ?string
    {
        $mimeType = strtolower(trim(Str::before((string) $file->getMimeType(), ';')));

        return self::ALLOWED_AUDIO_MIME_TYPES[$mimeType] ?? null;
    }
}
