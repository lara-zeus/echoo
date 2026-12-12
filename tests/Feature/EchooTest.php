<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use LaraZeus\Echoo\Forms\Components\Echoo;
use League\Flysystem\UnableToCheckFileExistence;
use Livewire\Features\SupportFileUploads\FileNotPreviewableException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Tests\Fixtures\TestAudioRecord;

it('can be instantiated', function () {
    $component = Echoo::make('audio');

    expect($component)->toBeInstanceOf(Echoo::class);
});

it('has default disk and directory', function () {
    $component = Echoo::make('audio');

    expect($component->getDisk())->toBe('public')
        ->and($component->getDirectory())->toBe('recordings');
});

it('can set and get disk', function () {
    $component = Echoo::make('audio')->disk('s3');

    expect($component->getDisk())->toBe('s3');
});

it('can set and get directory', function () {
    $component = Echoo::make('audio')->directory('custom-recordings');

    expect($component->getDirectory())->toBe('custom-recordings');
});

it('can set and get visibility', function () {
    $component = Echoo::make('audio')->visibility('private');

    expect($component->getVisibility())->toBe('private');
});

it('evaluates visibility correctly based on disk', function () {
    $publicComponent = Echoo::make('audio')->disk('public');
    expect($publicComponent->getVisibility())->toBe('public');

    $privateComponent = Echoo::make('audio')->disk('s3');
    expect($privateComponent->getVisibility())->toBe('private');
});

it('returns null for audio url if state is empty', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return null;
        }
    };
    expect($component->getAudioUrl())->toBeNull();
});

it('returns state directly if it is a valid url', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return 'https://example.com/audio.mp3';
        }
    };
    expect($component->getAudioUrl())->toBe('https://example.com/audio.mp3');
});

it('returns storage url for public visibility', function () {
    Storage::fake('public');

    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return 'recordings/audio.mp3';
        }
    };
    $component->disk('public');

    expect($component->getAudioUrl())->toBe('/storage/recordings/audio.mp3');
});

it('returns temporary storage url for private visibility', function () {
    Storage::fake('s3');

    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return 'recordings/audio.mp3';
        }
    };
    $component->disk('s3');

    $url = $component->getAudioUrl();
    expect($url)->toBeString();
});

it('handles dehydrate with existing string state', function () {
    $component = Echoo::make('audio')->disk('public')->directory('recordings');
    Storage::fake('public');
    Storage::disk('public')->put('recordings/test.mp3', 'audio data');

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component);

    $bound = $modifier->bindTo($component, $component);
    $dehydrated = $bound('recordings/test.mp3');

    expect($dehydrated)->toBe('recordings/test.mp3');
});

it('handles dehydrate with null state', function () {
    $component = Echoo::make('audio');

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component);

    $bound = $modifier->bindTo($component, $component);
    $dehydrated = $bound(null);

    expect($dehydrated)->toBeNull();
});

it('handles dehydrate with file not in directory falling through', function () {
    $component = Echoo::make('audio');
    Storage::fake('tmp-for-tests');

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component);

    $bound = $modifier->bindTo($component, $component);
    $dehydrated = $bound('other-path/test.mp3');

    expect($dehydrated)->toBeNull();
});

it('handles dehydrate with temporary uploaded file', function () {
    $component = Echoo::make('audio')->disk('public')->directory('recordings');
    Storage::fake('public');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getMimeType')->andReturn('audio/mpeg');
    $tempFile->shouldReceive('storeAs')->andReturn('recordings/mocked-file.mp3');

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component);

    $bound = $modifier->bindTo($component, $component);
    $dehydrated = $bound($tempFile);

    expect($dehydrated)->toBe('recordings/mocked-file.mp3');
});

it('handles dehydrate with temporary uploaded file failing existence check', function () {
    $component = Echoo::make('audio')->disk('public')->directory('recordings');
    Storage::fake('public');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('exists')->andThrow(new UnableToCheckFileExistence);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component);

    $bound = $modifier->bindTo($component, $component);
    $dehydrated = $bound($tempFile);

    expect($dehydrated)->toBeNull();
});

it('handles TemporaryUploadedFile object directly returning temporary URL', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            Storage::fake('tmp-for-tests');
            $file = UploadedFile::fake()->create('test.mp3', 100, 'audio/mpeg');
            $path = $file->store('livewire-tmp', 'tmp-for-tests');
            $tempFile = Mockery::mock(TemporaryUploadedFile::class)->makePartial();
            $tempFile->shouldReceive('exists')->andReturn(true);
            $tempFile->shouldReceive('temporaryUrl')->andReturn('/livewire/preview-file/123');

            return $tempFile;
        }
    };
    $component->disk('public')->directory('recordings');
    Storage::fake('public');

    $url = $component->getAudioUrl();
    expect($url)->toBeString();
});

it('handles string TemporaryUploadedFile returning temporary URL', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            Storage::fake('tmp-for-tests');
            $file = UploadedFile::fake()->create('test.mp3', 100, 'audio/mpeg');

            return $file->store('livewire-tmp', 'tmp-for-tests');
        }
    };
    $component->disk('public')->directory('recordings');
    Storage::fake('public');

    // To prevent actual disk checks failing in test, mock it globally if possible, or just let it fall through
    // Actually if it's a string, we need to mock exists() but it's hard.
    // Should fall back to URL generation
    $url = $component->getAudioUrl();
    expect($url)->toBeString()->toContain('/storage/livewire-tmp/');
});

it('catches exception for temporaryUrl on temporary file without support', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            Storage::fake('tmp-for-tests');
            config()->set('filesystems.disks.tmp-for-tests', [
                'driver' => 'local',
                'root' => storage_path('app/tmp-for-tests'),
            ]);
            $file = UploadedFile::fake()->create('test.mp3', 100, 'audio/mpeg');
            $tempFile = Mockery::mock(TemporaryUploadedFile::class)->makePartial();
            $tempFile->shouldReceive('exists')->andReturn(true);
            $tempFile->shouldReceive('temporaryUrl')->andThrow(new RuntimeException('Not supported'));

            return $tempFile;
        }
    };
    $component->disk('public')->directory('recordings');
    Storage::fake('public');

    $url = $component->getAudioUrl();
    expect($url)->toBeNull();
});

it('catches UnableToCheckFileExistence and falls back to string storage generation', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return 'recordings/audio.mp3';
        }
    };
    $component->disk('s3')->visibility('private');

    $mockDisk = Mockery::mock(FilesystemAdapter::class);
    $mockDisk->shouldReceive('exists')->andThrow(new UnableToCheckFileExistence('Cannot check'));
    $mockDisk->shouldReceive('temporaryUrl')->andReturn('http://temporary.url');
    Storage::shouldReceive('disk')->with('s3')->andReturn($mockDisk);

    $url = $component->getAudioUrl();
    expect($url)->toBe('http://temporary.url');
});

it('catches exception for temporaryUrl on driver without support', function () {
    $component = new class('audio') extends Echoo
    {
        public function getState(): mixed
        {
            return 'recordings/audio.mp3';
        }
    };
    $component->disk('s3')->visibility('private');

    $mockDisk = Mockery::mock(FilesystemAdapter::class);
    $mockDisk->shouldReceive('exists')->andReturn(true);
    $mockDisk->shouldReceive('temporaryUrl')->andThrow(new RuntimeException('Not supported'));
    $mockDisk->shouldReceive('url')->andReturn('/storage/recordings/audio.mp3');
    Storage::shouldReceive('disk')->with('s3')->andReturn($mockDisk);

    $url = $component->getAudioUrl();
    expect($url)->toBeString()->toContain('/storage/recordings/audio.mp3');
});

it('signs livewire preview-file fallback url as relative wrapped with URL::to', function () {
    Storage::fake('public');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getFilename')->andReturn('test-audio.webm');
    $tempFile->shouldReceive('guessExtension')->andReturn('webm');
    $tempFile->shouldReceive('temporaryUrl')->andThrow(new FileNotPreviewableException($tempFile));

    $component = new class('audio') extends Echoo
    {
        public mixed $mockState = null;

        public function getState(): mixed
        {
            return $this->mockState;
        }
    };
    $component->mockState = $tempFile;
    $component->disk('public');

    $url = $component->getAudioUrl();

    expect($url)->toBeString()
        ->toContain('/preview-file/test-audio.webm')
        ->and(Request::create($url)->hasValidRelativeSignature())->toBeTrue();
});

it('deletes old file when clearing recording on a record', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/old.mp3', 'old audio');

    $record = new TestAudioRecord(['audio' => 'recordings/old.mp3']);
    $record->syncOriginal();

    $component = Echoo::make('audio')
        ->disk('public')
        ->directory('recordings')
        ->model($record);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $dehydrated = $modifier(null);

    expect($dehydrated)->toBeNull()
        ->and(Storage::disk('public')->exists('recordings/old.mp3'))->toBeFalse();
});

it('deletes old file when replacing recording on a record', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/old.mp3', 'old audio');

    $record = new TestAudioRecord(['audio' => 'recordings/old.mp3']);
    $record->syncOriginal();

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getMimeType')->andReturn('audio/wav');
    $tempFile->shouldReceive('storeAs')->andReturn('recordings/new.wav');

    $component = Echoo::make('audio')
        ->disk('public')
        ->directory('recordings')
        ->model($record);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $dehydrated = $modifier($tempFile);

    expect($dehydrated)->toBe('recordings/new.wav')
        ->and(Storage::disk('public')->exists('recordings/old.mp3'))->toBeFalse();
});

it('does not delete old file when state is unchanged', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/old.mp3', 'old audio');

    $record = new TestAudioRecord(['audio' => 'recordings/old.mp3']);
    $record->syncOriginal();

    $component = Echoo::make('audio')
        ->disk('public')
        ->directory('recordings')
        ->model($record);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $dehydrated = $modifier('recordings/old.mp3');

    expect($dehydrated)->toBe('recordings/old.mp3')
        ->and(Storage::disk('public')->exists('recordings/old.mp3'))->toBeTrue();
});

it('supports custom deleteUploadedFileUsing callback', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/old.mp3', 'old audio');

    $record = new TestAudioRecord(['audio' => 'recordings/old.mp3']);
    $record->syncOriginal();

    $deleted = [];

    $component = Echoo::make('audio')
        ->disk('public')
        ->directory('recordings')
        ->model($record)
        ->deleteUploadedFileUsing(function (string $file) use (&$deleted): void {
            $deleted[] = $file;
        });

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $modifier(null);

    expect($deleted)->toBe(['recordings/old.mp3'])
        ->and(Storage::disk('public')->exists('recordings/old.mp3'))->toBeTrue();
});

it('deletes old file for nested attribute name', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/nested-old.mp3', 'old audio');

    $record = new TestAudioRecord(['meta' => ['audio' => 'recordings/nested-old.mp3']]);
    $record->syncOriginal();

    $component = Echoo::make('meta.audio')
        ->disk('public')
        ->directory('recordings')
        ->model($record);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $dehydrated = $modifier(null);

    expect($dehydrated)->toBeNull()
        ->and(Storage::disk('public')->exists('recordings/nested-old.mp3'))->toBeFalse();
});

it('rejects non-audio uploads during validation and dehydration', function (string $filename, string $mimeType) {
    Storage::fake('public');

    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('isValid')->andReturn(true);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getMimeType')->andReturn($mimeType);
    $tempFile->shouldNotReceive('storeAs');

    $validator = Validator::make(
        ['audio' => $tempFile],
        ['audio' => $component->getValidationRules()],
    );

    expect($validator->fails())->toBeTrue();

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    expect($modifier($tempFile))->toBeNull()
        ->and(Storage::disk('public')->allFiles('recordings'))->toBeEmpty();
})->with([
    'php script' => ['shell.php', 'application/x-php'],
    'text php' => ['shell.php', 'text/x-php'],
    'plain text' => ['notes.txt', 'text/plain'],
    'html file' => ['payload.html', 'text/html'],
    'svg file' => ['xss.svg', 'image/svg+xml'],
    'octet stream' => ['payload.bin', 'application/octet-stream'],
]);

it('ignores client extension and derives extension from validated audio mime type', function (string $mimeType, string $expectedExtension) {
    Storage::fake('public');

    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('isValid')->andReturn(true);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getMimeType')->andReturn($mimeType);
    $tempFile->shouldNotReceive('getClientOriginalExtension');
    $tempFile->shouldReceive('storeAs')
        ->once()
        ->withArgs(function (string $directory, string $filename, string $disk) use ($expectedExtension): bool {
            return $directory === 'recordings'
                && $disk === 'public'
                && str_ends_with($filename, '.' . $expectedExtension)
                && ! str_ends_with($filename, '.php');
        })
        ->andReturnUsing(fn (string $directory, string $filename) => $directory . '/' . $filename);

    $validator = Validator::make(
        ['audio' => $tempFile],
        ['audio' => $component->getValidationRules()],
    );

    expect($validator->passes())->toBeTrue();

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    $dehydrated = $modifier($tempFile);

    expect($dehydrated)->toStartWith('recordings/')
        ->and($dehydrated)->toEndWith('.' . $expectedExtension);
})->with([
    'wav' => ['audio/wav', 'wav'],
    'webm audio' => ['audio/webm;codecs=opus', 'webm'],
    'webm container' => ['video/webm', 'webm'],
    'ogg' => ['audio/ogg', 'ogg'],
    'mp3' => ['audio/mpeg', 'mp3'],
]);

it('allows existing stored audio paths during validation', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/existing.wav', 'audio data');

    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $validator = Validator::make(
        ['audio' => 'recordings/existing.wav'],
        ['audio' => $component->getValidationRules()],
    );

    expect($validator->passes())->toBeTrue();
});

it('fails validation when temporary uploaded file existence check throws', function () {
    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('isValid')->andReturn(true);
    $tempFile->shouldReceive('exists')->andThrow(new UnableToCheckFileExistence);

    $validator = Validator::make(
        ['audio' => $tempFile],
        ['audio' => $component->getValidationRules()],
    );

    expect($validator->fails())->toBeTrue();
});

it('returns null during dehydration for non-file non-string state and invalid livewire payload', function () {
    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    expect($modifier(123))->toBeNull()
        ->and($modifier(['invalid' => 'payload']))->toBeNull();
});

it('returns null during dehydration when storeAs fails to return a string path', function () {
    Storage::fake('public');

    $component = Echoo::make('audio')->disk('public')->directory('recordings');

    $tempFile = Mockery::mock(TemporaryUploadedFile::class);
    $tempFile->shouldReceive('exists')->andReturn(true);
    $tempFile->shouldReceive('getMimeType')->andReturn('audio/wav');
    $tempFile->shouldReceive('storeAs')->andReturn(false);

    $property = new ReflectionProperty($component, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($component)->bindTo($component, $component);

    expect($modifier($tempFile))->toBeNull();
});

it('ignores blank file when deleting uploaded file', function () {
    $deleted = false;
    $component = Echoo::make('audio')
        ->deleteUploadedFileUsing(function () use (&$deleted): void {
            $deleted = true;
        });

    $result = $component->deleteUploadedFile('');

    expect($result)->toBe($component)
        ->and($deleted)->toBeFalse();
});

it('resolves original audio path from non-model record and ignores url original values', function () {
    Storage::fake('public');
    Storage::disk('public')->put('recordings/object-old.mp3', 'old audio');

    $componentWithObjectRecord = new class('audio') extends Echoo
    {
        public function getRecord(bool $withContainerRecord = true): Model | array | null
        {
            return ['audio' => 'recordings/object-old.mp3'];
        }
    };
    $componentWithObjectRecord->disk('public')->directory('recordings')->configure();

    $property = new ReflectionProperty($componentWithObjectRecord, 'dehydrateStateUsing');
    $property->setAccessible(true);
    $modifier = $property->getValue($componentWithObjectRecord)->bindTo($componentWithObjectRecord, $componentWithObjectRecord);

    expect($modifier(null))->toBeNull()
        ->and(Storage::disk('public')->exists('recordings/object-old.mp3'))->toBeFalse();

    $recordWithUrl = new TestAudioRecord(['audio' => 'https://example.com/audio.mp3']);
    $recordWithUrl->syncOriginal();

    $componentWithUrl = Echoo::make('audio')
        ->disk('public')
        ->directory('recordings')
        ->model($recordWithUrl);

    $urlProperty = new ReflectionProperty($componentWithUrl, 'dehydrateStateUsing');
    $urlProperty->setAccessible(true);
    $urlModifier = $urlProperty->getValue($componentWithUrl)->bindTo($componentWithUrl, $componentWithUrl);

    expect($urlModifier(null))->toBeNull();
});

it('handles storage existence exception when checking existing stored audio path', function () {
    $mockDisk = Mockery::mock(FilesystemAdapter::class);
    $mockDisk->shouldReceive('exists')
        ->with('recordings/existing.wav')
        ->andThrow(new UnableToCheckFileExistence);

    Storage::shouldReceive('disk')
        ->with('s3')
        ->andReturn($mockDisk);

    $component = Echoo::make('audio')->disk('s3')->directory('recordings');

    $validator = Validator::make(
        ['audio' => 'recordings/existing.wav'],
        ['audio' => $component->getValidationRules()],
    );

    expect($validator->fails())->toBeTrue();
});
