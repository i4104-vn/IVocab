<?php
declare(strict_types=1);

namespace App\Apps\Engine\Database\Seeders;

use App\Models\User;
use App\Models\VocabularyPackage;
use App\Models\VocabularyStudyActivity;
use App\Models\VocabularyWord;
use App\Services\PackageService;

final class DemoSeeder
{
    private const ACCOUNT_EMAIL = 'demo@ivocab.app';
    private const ACCOUNT_PASSWORD = 'IVocabDemo2026!';

    /**
     * Create a seeder with the models and services it needs.
     *
     * @param User $users User model.
     * @param VocabularyPackage $packages Package model.
     * @param VocabularyWord $words Word model.
     * @param VocabularyStudyActivity $activity Study activity model.
     * @param PackageService $packageService Service used to copy public packages.
     * @return void
     */
    public function __construct(
        private User $users,
        private VocabularyPackage $packages,
        private VocabularyWord $words,
        private VocabularyStudyActivity $activity,
        private PackageService $packageService
    ) {
    }

    /**
     * Seed the demo account, sample packages, and study activity.
     *
     * @return array Seeded credentials and summary counts.
     */
    public function run(): array
    {
        // Ensure the demo account exists.
        $demoUser = $this->users->query()->where('email', self::ACCOUNT_EMAIL)->first();

        if (!$demoUser instanceof User) {
            $demoUser = $this->users->create([
                'name' => 'Minh Anh',
                'email' => self::ACCOUNT_EMAIL,
                'password_hash' => password_hash(self::ACCOUNT_PASSWORD, PASSWORD_DEFAULT)
            ]);
        }

        $created = 0;

        // Import starter packages and their words.
        foreach ($this->seedPackages() as $index => $seed) {
            $email = 'starter-' . ($index + 1) . '@ivocab.app';
            $author = $this->users->query()->where('email', $email)->first();

            if (!$author instanceof User) {
                $author = $this->users->create([
                    'name' => $seed['author'],
                    'email' => $email,
                    'password_hash' => password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)
                ]);
            }

            $package = $this->packages->query()
                ->where('user_id', (int) $author->id)
                ->where('title', $seed['title'])
                ->first();

            if (!$package instanceof VocabularyPackage) {
                $package = $this->packages->create([
                    'user_id' => (int) $author->id,
                    'title' => $seed['title'],
                    'description' => $seed['description'],
                    'category' => $seed['category'],
                    'level' => $seed['level'],
                    'is_public' => true
                ]);

                $created++;
            }

            foreach ($seed['words'] as $position => $word) {
                $existingWord = $this->words->query()->where('package_id', (int) $package->id)->where('term', $word['term'])->first();

                if ($existingWord instanceof VocabularyWord) {
                    continue;
                }

                $this->words->create($word + [
                    'package_id' => (int) $package->id,
                    'position' => $position,
                    'is_learned' => false
                ]);
            }
        }

        // Copy a few public packages into the demo library.
        $library = [];

        foreach (['Tiếng Anh giao tiếp hằng ngày', 'Cụm từ nơi công sở', 'Tiếng Anh kinh doanh'] as $title) {
            $source = $this->packages->query()->where('title', $title)->where('is_public', true)->first();

            if (!$source instanceof VocabularyPackage) {
                continue;
            }

            $result = $this->packageService->savePublicCopy((int) $demoUser->id, (string) $source->id);
            $library[] = $result['package'];
        }

        // Mark first words as learned for the library packages.
        $studyWords = [];

        foreach ($library as $package) {
            $word = $this->words->query()->where('package_id', (int) $package['id'])->orderBy('position')->first();

            if ($word instanceof VocabularyWord) {
                $word->update(['is_learned' => true]);
                $studyWords[] = ['package_id' => (int) $package['id'], 'word_id' => (int) $word->id];
            }
        }

        // Log study activity for the past twelve days.
        if ($studyWords !== []) {
            for ($day = 11; $day >= 0; $day--) {
                $item = $studyWords[$day % count($studyWords)];
                $studiedOn = date('Y-m-d', strtotime('-' . $day . ' days'));
                $logged = $this->activity->query()
                    ->where('user_id', (int) $demoUser->id)
                    ->where('word_id', $item['word_id'])
                    ->where('studied_on', $studiedOn)
                    ->first();

                if ($logged === null) {
                    $this->activity->create([
                        'user_id' => (int) $demoUser->id,
                        'package_id' => $item['package_id'],
                        'word_id' => $item['word_id'],
                        'studied_on' => $studiedOn
                    ]);
                }
            }
        }

        // Report what was seeded.
        return [
            'demo_user' => self::ACCOUNT_EMAIL,
            'demo_password' => self::ACCOUNT_PASSWORD,
            'new_public_packages' => $created,
            'library_packages' => count($library)
        ];
    }

    /**
     * Load and normalize starter package seed data.
     *
     * @return array Package definitions with model-friendly word fields.
     */
    private function seedPackages(): array
    {
        // Read the JSON seed file.
        $data = file_get_contents(__DIR__ . '/starter-packages.json');
        $packages = json_decode($data ?: '[]', true, 512, JSON_THROW_ON_ERROR);

        // Map raw entries to model-friendly fields.
        return array_map(static fn (array $package): array => [
            'title' => $package['title'],
            'author' => $package['author'],
            'category' => $package['category'],
            'level' => $package['level'],
            'description' => $package['description'],
            'words' => array_map(static fn (array $word): array => [
                'term' => $word['word'],
                'part_of_speech' => $word['type'],
                'level' => $word['level'],
                'pronunciation' => $word['pronunciation'],
                'meaning' => $word['meaning'],
                'example' => $word['example'],
                'example_translation' => $word['exampleVi']
            ], $package['words'] ?? [])
        ], $packages);
    }
}
