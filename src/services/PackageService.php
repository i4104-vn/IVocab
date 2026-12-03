<?php
declare(strict_types=1);

namespace App\Services;

use App\Apps\Engine\Database\Connection;
use App\Models\User;
use App\Models\VocabularyPackage;
use App\Models\VocabularyPackageSave;
use App\Models\VocabularyStudyActivity;
use App\Models\VocabularyWord;
use App\Utils\HttpException;
use App\Utils\InputValidator;
use DateTimeImmutable;
use PDOException;

final class PackageService
{
    /**
     * Create a new package service with its dependencies.
     *
     * @param Connection $connection Database connection used for transactions.
     * @param VocabularyPackage $packages Package model for queries and creates.
     * @param VocabularyWord $words Word model for queries and creates.
     * @param VocabularyPackageSave $saves Save model linking users to copies.
     * @param VocabularyStudyActivity $activity Activity model for study logs.
     * @param User $users User model used for owner lookups.
     */
    public function __construct(
        private Connection $connection,
        private VocabularyPackage $packages,
        private VocabularyWord $words,
        private VocabularyPackageSave $saves,
        private VocabularyStudyActivity $activity,
        private User $users
    ) {
    }

    /**
     * List summaries of every package owned by the user.
     *
     * @param int $userId ID of the owning user.
     * @return array Package summaries ordered by last update.
     */
    public function listForUser(int $userId): array
    {
        return array_map(
            fn (VocabularyPackage $package): array => $this->summary($package),
            $this->packages->query()->where('user_id', $userId)->orderBy('updated_at', 'DESC')->get()
        );
    }

    /**
     * Collect unique category names from the user's and public packages.
     *
     * @param int $userId ID of the requesting user.
     * @return array Sorted list of category names.
     */
    public function categoriesForUser(int $userId): array
    {
        $packages = array_merge(
            $this->packages->query()->where('user_id', $userId)->get(),
            $this->packages->query()->where('is_public', true)->get()
        );
        $categories = [];

        foreach ($packages as $package) {
            $category = trim((string) $package->category);

            if ($category !== '') {
                $categories[$category] = $category;
            }
        }

        $categories = array_values($categories);
        usort($categories, 'strnatcasecmp');
        return $categories;
    }

    /**
     * Validate input and create a new vocabulary package.
     *
     * @param int $userId ID of the package owner.
     * @param array $input Raw package fields from the request.
     * @return VocabularyPackage Newly created package.
     */
    public function create(int $userId, array $input): VocabularyPackage
    {
        // Validate the required title and optional text fields.
        $title = InputValidator::text($input['title'] ?? null, 120);

        if ($title === null) {
            throw new HttpException(422, 'Tên bộ từ là bắt buộc và không được vượt quá 120 ký tự.');
        }

        $description = $this->optionalText($input, 'description', 2000);
        $category = InputValidator::text($input['category'] ?? 'Cá nhân', 100);
        $level = InputValidator::text($input['level'] ?? 'Mọi trình độ', 60);
        $isPublic = $this->boolean($input['is_public'] ?? false);

        // Reject the request when any field is invalid.
        if ($description === false || $category === null || $level === null || $isPublic === null) {
            throw new HttpException(422, 'Thông tin bộ từ chưa hợp lệ.');
        }

        // Persist the package with its owner.
        return $this->packages->create([
            'user_id' => $userId,
            'title' => $title,
            'description' => $description,
            'category' => $category,
            'level' => $level,
            'is_public' => $isPublic
        ]);
    }

    /**
     * Build the full detail payload for an owned package.
     *
     * @param int $userId ID of the owning user.
     * @param string $id Package ID as a string.
     * @return array Package summary merged with its word list.
     */
    public function show(int $userId, string $id): array
    {
        $package = $this->ownedPackage($userId, $id);
        return $this->summary($package) + ['words' => array_map(static fn (VocabularyWord $word): array => $word->toArray(), $package->words()->get())];
    }

    /**
     * Apply validated field updates to an owned package.
     *
     * @param int $userId ID of the package owner.
     * @param string $id Package ID as a string.
     * @param array $input Raw fields to update.
     * @return VocabularyPackage Updated package.
     */
    public function update(int $userId, string $id, array $input): VocabularyPackage
    {
        // Load the package and start collecting changes.
        $package = $this->ownedPackage($userId, $id);
        $values = [];

        // Collect only the fields present in the input.
        foreach (['title' => 120, 'category' => 100, 'level' => 60] as $field => $maxLength) {
            if (array_key_exists($field, $input)) {
                $values[$field] = InputValidator::text($input[$field], $maxLength);
            }
        }

        if (array_key_exists('description', $input)) {
            $values['description'] = $this->optionalText($input, 'description', 2000);
        }

        if (array_key_exists('is_public', $input)) {
            $values['is_public'] = $this->boolean($input['is_public']);
        }

        // Detect invalid values among the collected fields.
        $invalid = (array_key_exists('title', $values) && $values['title'] === null)
            || (array_key_exists('category', $values) && $values['category'] === null)
            || (array_key_exists('level', $values) && $values['level'] === null)
            || (array_key_exists('description', $values) && $values['description'] === false)
            || (array_key_exists('is_public', $values) && $values['is_public'] === null);

        // Reject when nothing valid was supplied.
        if ($values === [] || $invalid) {
            throw new HttpException(422, 'Không có thông tin hợp lệ để cập nhật.');
        }

        // Persist and return the updated package.
        $package->update($values);
        return $package;
    }

    /**
     * Delete an owned package together with all of its words.
     *
     * @param int $userId ID of the package owner.
     * @param string $id Package ID as a string.
     * @return void
     */
    public function delete(int $userId, string $id): void
    {
        $package = $this->ownedPackage($userId, $id);
        $this->words->query()->where('package_id', (int) $package->id)->delete();
        $package->delete();
    }

    /**
     * Search public packages by text and category with pagination.
     *
     * @param string $search Free-text keyword matched against package fields.
     * @param string $category Category filter; empty selects all categories.
     * @param int $page 1-based page number to return.
     * @param int $limit Items per page, clamped to 1-100.
     * @param int|null $userId Optional viewer used to flag saved copies.
     * @return array Items, pagination, and available category list.
     */
    public function explore(string $search, string $category, int $page, int $limit, ?int $userId = null): array
    {
        // Load recent public packages as the candidate set.
        $query = $this->packages->query()->where('is_public', true)->orderBy('updated_at', 'DESC')->limit(1000);

        // Narrow the candidates when a specific category is chosen.
        if ($category !== '' && $category !== 'Tất cả chủ đề') {
            $query->where('category', $category);
        }

        $needle = $this->lower($search);
        $savedIds = [];

        // Remember which packages the viewer has already saved.
        if ($userId !== null) {
            foreach ($this->saves->query()->where('user_id', $userId)->get() as $save) {
                $savedIds[(int) $save->source_package_id] = true;
            }
        }

        $items = [];

        // Keep packages matching the keyword and flag saved ones.
        foreach ($query->get() as $package) {
            $summary = $this->summary($package);
            $haystack = $this->lower(implode(' ', [
                $summary['title'],
                $summary['description'] ?? '',
                $summary['category'],
                $summary['level'],
                $summary['author']
            ]));

            if ($needle === '' || str_contains($haystack, $needle)) {
                $summary['is_saved'] = isset($savedIds[(int) $package->id]);
                $items[] = $summary;
            }
        }

        // Clamp pagination and slice out the requested page.
        $total = count($items);
        $limit = max(1, min(100, $limit));
        $page = max(1, min(1000, $page));

        return [
            'items' => array_slice($items, ($page - 1) * $limit, $limit),
            'pagination' => ['page' => $page, 'limit' => $limit, 'total' => $total],
            'categories' => array_values(array_unique(array_map(static fn (array $item): string => $item['category'], $items)))
        ];
    }

    /**
     * Fetch a public package preview with up to 100 words.
     *
     * @param string $id Public package ID as a string.
     * @param int|null $userId Optional viewer used to flag the saved copy.
     * @return array Package summary merged with preview words.
     */
    public function preview(string $id, ?int $userId = null): array
    {
        $package = $this->packages->query()->where('id', $this->numericId($id))->where('is_public', true)->first();

        if (!$package instanceof VocabularyPackage) {
            throw new HttpException(404, 'Không tìm thấy bộ từ công khai.');
        }

        $words = $package->words()->limit(100)->get();
        $summary = $this->summary($package);
        $summary['is_saved'] = $userId !== null && $this->savedCopy($userId, (int) $package->id) !== null;
        return $summary + ['words' => array_map(static fn (VocabularyWord $word): array => $word->toArray(), $words)];
    }

    /**
     * Copy a public package into the user's library, at most once.
     *
     * @param int $userId ID of the saving user.
     * @param string $id Source public package ID as a string.
     * @return array Saved copy summary and created flag.
     */
    public function savePublicCopy(int $userId, string $id): array
    {
        // Load the public source package, or fail with 404.
        $source = $this->packages->query()->where('id', $this->numericId($id))->where('is_public', true)->first();

        if (!$source instanceof VocabularyPackage) {
            throw new HttpException(404, 'Không tìm thấy bộ từ công khai.');
        }

        // Reuse the copy the user has already saved.
        $existing = $this->savedCopy($userId, (int) $source->id);

        if ($existing instanceof VocabularyPackage) {
            return ['package' => $this->summary($existing), 'created' => false];
        }

        // Clone the package and words, then record the save atomically.
        try {
            $copy = $this->connection->transaction(function () use ($source, $userId): VocabularyPackage {
                $copy = $this->packages->create([
                    'user_id' => $userId,
                    'title' => $source->title,
                    'description' => $source->description,
                    'category' => $source->category,
                    'level' => $source->level ?? 'Mọi trình độ',
                    'is_public' => false
                ]);

                foreach ($source->words()->get() as $word) {
                    $this->words->create([
                        'package_id' => (int) $copy->id,
                        'term' => $word->term,
                        'part_of_speech' => $word->part_of_speech,
                        'level' => $word->level,
                        'pronunciation' => $word->pronunciation,
                        'meaning' => $word->meaning,
                        'example' => $word->example,
                        'example_translation' => $word->example_translation,
                        'position' => $word->position,
                        'is_learned' => false
                    ]);
                }

                $this->saves->create([
                    'user_id' => $userId,
                    'source_package_id' => (int) $source->id,
                    'copy_package_id' => (int) $copy->id
                ]);

                return $copy;
            });

            return ['package' => $this->summary($copy), 'created' => true];
        } catch (PDOException $exception) {
            // A concurrent save may have won; return that copy instead.
            $existing = $this->savedCopy($userId, (int) $source->id);

            if ($existing instanceof VocabularyPackage) {
                return ['package' => $this->summary($existing), 'created' => false];
            }

            // Otherwise rethrow the unexpected database error.
            throw $exception;
        }
    }

    /**
     * Validate input and add a word to an owned package.
     *
     * @param int $userId ID of the package owner.
     * @param string $id Package ID as a string.
     * @param array $input Raw word fields from the request.
     * @return VocabularyWord Newly created word.
     */
    public function addWord(int $userId, string $id, array $input): VocabularyWord
    {
        // Load the package and validate every word field.
        $package = $this->ownedPackage($userId, $id);
        $term = InputValidator::text($input['term'] ?? $input['word'] ?? null, 180);
        $meaning = InputValidator::text($input['meaning'] ?? null, 1000);
        $example = $this->optionalText($input, 'example', 1000);
        $translationKey = array_key_exists('example_translation', $input) ? 'example_translation' : 'example_vi';
        $translation = $this->optionalText($input, $translationKey, 1000);
        $partOfSpeech = InputValidator::text($input['part_of_speech'] ?? $input['type'] ?? 'Từ vựng', 80);
        $level = InputValidator::text($input['level'] ?? 'Mới', 20);
        $pronunciation = $this->optionalText($input, 'pronunciation', 180);

        // Reject the request when a required field is invalid.
        if ($term === null || $meaning === null || $example === false || $translation === false || $partOfSpeech === null || $level === null || $pronunciation === false) {
            throw new HttpException(422, 'Thông tin từ vựng chưa hợp lệ.');
        }

        // Validate the word position within the package.
        $position = filter_var($input['position'] ?? 0, FILTER_VALIDATE_INT);

        if ($position === false || $position < 0) {
            throw new HttpException(422, 'Vị trí từ không hợp lệ.');
        }

        // Persist the word inside the package.
        return $this->words->create([
            'package_id' => (int) $package->id,
            'term' => $term,
            'part_of_speech' => $partOfSpeech,
            'level' => $level,
            'pronunciation' => $pronunciation,
            'meaning' => $meaning,
            'example' => $example,
            'example_translation' => $translation,
            'position' => $position,
            'is_learned' => 0
        ]);
    }

    /**
     * Apply validated field updates to a word in an owned package.
     *
     * @param int $userId ID of the package owner.
     * @param string $packageId Package ID as a string.
     * @param string $wordId Word ID as a string.
     * @param array $input Raw fields to update.
     * @return VocabularyWord Updated word.
     */
    public function updateWord(int $userId, string $packageId, string $wordId, array $input): VocabularyWord
    {
        // Load the package and locate the word within it.
        $package = $this->ownedPackage($userId, $packageId);
        $word = $this->words->query()->where('id', $this->numericId($wordId))->where('package_id', (int) $package->id)->first();

        if (!$word instanceof VocabularyWord) {
            throw new HttpException(404, 'Không tìm thấy từ.');
        }

        // Map supported fields and aliases to validated values.
        $fields = [
            'term' => ['term', 'word', 180, false],
            'meaning' => ['meaning', 'meaning', 1000, false],
            'example' => ['example', 'example', 1000, true],
            'part_of_speech' => ['part_of_speech', 'type', 80, false],
            'level' => ['level', 'level', 20, false],
            'pronunciation' => ['pronunciation', 'pronunciation', 180, true],
            'example_translation' => ['example_translation', 'example_vi', 1000, true]
        ];
        $values = [];

        foreach ($fields as $field => [$key, $alias, $maxLength, $optional]) {
            if (!array_key_exists($key, $input) && !array_key_exists($alias, $input)) {
                continue;
            }

            $sourceKey = array_key_exists($key, $input) ? $key : $alias;
            $raw = $input[$sourceKey];
            $value = $optional && ($raw === null || $raw === '') ? null : InputValidator::text($raw, $maxLength);

            if ($value === null && (!$optional || $raw !== null && $raw !== '')) {
                throw new HttpException(422, 'Dữ liệu từ vựng không hợp lệ.');
            }

            $values[$field] = $value;
        }

        // Update the learned flag when it was provided.
        $learnedKey = array_key_exists('is_learned', $input) ? 'is_learned' : 'learned';

        if (array_key_exists($learnedKey, $input)) {
            $learned = $this->boolean($input[$learnedKey]);

            if ($learned === null) {
                throw new HttpException(422, 'Trạng thái từ không hợp lệ.');
            }

            $values['is_learned'] = $learned;
        }

        // Update the position when it was provided.
        if (array_key_exists('position', $input)) {
            $position = filter_var($input['position'], FILTER_VALIDATE_INT);

            if ($position === false || $position < 0) {
                throw new HttpException(422, 'Vị trí từ không hợp lệ.');
            }

            $values['position'] = $position;
        }

        // Reject when nothing valid was supplied.
        if ($values === []) {
            throw new HttpException(422, 'Không có thông tin hợp lệ để cập nhật.');
        }

        // Persist the changes and log first-time learning.
        $wasLearned = $word->toArray()['is_learned'];
        $word->update($values);

        if (($values['is_learned'] ?? false) && !$wasLearned) {
            $this->recordActivity($userId, (int) $package->id, (int) $word->id);
        }

        return $word;
    }

    /**
     * Delete a word from an owned package.
     *
     * @param int $userId ID of the package owner.
     * @param string $packageId Package ID as a string.
     * @param string $wordId Word ID as a string.
     * @return void
     */
    public function deleteWord(int $userId, string $packageId, string $wordId): void
    {
        $package = $this->ownedPackage($userId, $packageId);
        $word = $this->words->query()->where('id', $this->numericId($wordId))->where('package_id', (int) $package->id)->first();

        if (!$word instanceof VocabularyWord) {
            throw new HttpException(404, 'Không tìm thấy từ.');
        }

        $word->delete();
    }

    /**
     * Aggregate study stats, streaks, and calendar data for a month.
     *
     * @param int $userId ID of the reporting user.
     * @param string $monthStart First day of the month (Y-m-d).
     * @param string $monthEnd Last day of the month (Y-m-d).
     * @return array User, stats, packages, and calendar entries.
     */
    public function dashboard(int $userId, string $monthStart, string $monthEnd): array
    {
        // Load the user, their packages, and all study logs.
        $user = $this->users->query()->find($userId);
        $packages = $this->packages->query()->where('user_id', $userId)->orderBy('updated_at', 'DESC')->get();
        $summaries = array_map(fn (VocabularyPackage $package): array => $this->summary($package), $packages);
        $logs = $this->activity->query()->where('user_id', $userId)->orderBy('studied_on', 'ASC')->get();
        $dates = array_values(array_unique(array_map(static fn (VocabularyStudyActivity $log): string => (string) $log->studied_on, $logs)));
        $today = date('Y-m-d');
        $streaks = $this->streaks($dates, $today);

        // Count study activity inside the requested month.
        $calendarLogs = $this->activity->query()
            ->where('user_id', $userId)
            ->where('studied_on', '>=', $monthStart)
            ->where('studied_on', '<=', $monthEnd)
            ->get();
        $calendar = [];

        foreach ($calendarLogs as $log) {
            $date = (string) $log->studied_on;
            $calendar[$date] = ($calendar[$date] ?? 0) + 1;
        }

        ksort($calendar);

        // Count words learned today for the streak summary.
        $learnedToday = $this->activity->query()->where('user_id', $userId)->where('studied_on', $today)->count();

        return [
            'user' => $user?->toArray(),
            'stats' => [
                'package_count' => count($summaries),
                'word_count' => array_sum(array_column($summaries, 'word_count')),
                'learned_count' => array_sum(array_column($summaries, 'learned_count')),
                'learned_today' => $learnedToday,
                'streak' => $streaks['current'],
                'best_streak' => $streaks['best']
            ],
            'packages' => $summaries,
            'calendar' => array_map(
                static fn (string $date, int $learned): array => ['date' => $date, 'learned_count' => $learned],
                array_keys($calendar),
                array_values($calendar)
            )
        ];
    }

    /**
     * Load a package and verify it belongs to the given user.
     *
     * @param int $userId ID of the expected owner.
     * @param string $id Package ID as a string.
     * @return VocabularyPackage The matching owned package.
     */
    private function ownedPackage(int $userId, string $id): VocabularyPackage
    {
        $package = $this->packages->query()
            ->where('id', $this->numericId($id))
            ->where('user_id', $userId)
            ->first();

        if ($package === null) {
            throw new HttpException(404, 'Không tìm thấy bộ từ.');
        }

        return $package;
    }

    /**
     * Build a package summary with author and progress counts.
     *
     * @param VocabularyPackage $package Package to summarize.
     * @return array Attributes merged with word counts and progress.
     */
    private function summary(VocabularyPackage $package): array
    {
        $attributes = $package->toArray();
        $words = $package->words()->get();
        $learned = count(array_filter($words, static fn (VocabularyWord $word): bool => $word->toArray()['is_learned']));
        $owner = $this->users->query()->find((int) $package->user_id);
        $total = count($words);

        return $attributes + [
            'author' => $owner?->name ?? 'Người học IVocab',
            'word_count' => $total,
            'learned_count' => $learned,
            'progress' => $total === 0 ? 0 : (int) round($learned / $total * 100),
            'is_saved' => false
        ];
    }

    /**
     * Find the user's saved copy of a source package.
     *
     * @param int $userId ID of the saving user.
     * @param int $sourceId ID of the original public package.
     * @return VocabularyPackage|null Saved copy, or null when absent.
     */
    private function savedCopy(int $userId, int $sourceId): ?VocabularyPackage
    {
        $saved = $this->saves->query()->where('user_id', $userId)->where('source_package_id', $sourceId)->first();

        if ($saved === null) {
            return null;
        }

        $package = $this->packages->query()->where('id', (int) $saved->copy_package_id)->where('user_id', $userId)->first();
        return $package instanceof VocabularyPackage ? $package : null;
    }

    /**
     * Record a study activity entry for a word on a given day.
     *
     * @param int $userId ID of the studying user.
     * @param int $packageId ID of the studied package.
     * @param int $wordId ID of the studied word.
     * @param string|null $day Study date (Y-m-d); defaults to today.
     * @return void
     */
    private function recordActivity(int $userId, int $packageId, int $wordId, ?string $day = null): void
    {
        $day ??= date('Y-m-d');
        $existing = $this->activity->query()
            ->where('user_id', $userId)
            ->where('word_id', $wordId)
            ->where('studied_on', $day)
            ->first();

        if ($existing === null) {
            $this->activity->create([
                'user_id' => $userId,
                'package_id' => $packageId,
                'word_id' => $wordId,
                'studied_on' => $day
            ]);
        }
    }

    /**
     * Convert a string route ID into a positive integer.
     *
     * @param string $id Identifier taken from the route.
     * @return int Validated positive integer ID.
     */
    private function numericId(string $id): int
    {
        $value = filter_var($id, FILTER_VALIDATE_INT);

        if ($value === false || $value < 1) {
            throw new HttpException(404, 'Không tìm thấy dữ liệu.');
        }

        return $value;
    }

    /**
     * Read an optional text field and validate its length.
     *
     * @param array $input Raw input array.
     * @param string $key Field name to read.
     * @param int $maxLength Maximum allowed characters.
     * @return string|null|false Validated text, null when absent, false when invalid.
     */
    private function optionalText(array $input, string $key, int $maxLength): string|null|false
    {
        if (!array_key_exists($key, $input) || $input[$key] === null || $input[$key] === '') {
            return null;
        }

        return InputValidator::text($input[$key], $maxLength) ?? false;
    }

    /**
     * Convert a raw value into a boolean flag.
     *
     * @param mixed $value Raw boolean-like value.
     * @return bool|null Parsed flag, or null when unparseable.
     */
    private function boolean(mixed $value): ?bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    }

    /**
     * Lowercase a string using UTF-8 when available.
     *
     * @param string $value Text to lowercase.
     * @return string Lowercased text.
     */
    private function lower(string $value): string
    {
        if (function_exists('mb_strtolower')) {
            return mb_strtolower($value, 'UTF-8');
        }

        $transliterated = function_exists('iconv') ? iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value) : false;
        return strtolower($transliterated === false ? $value : $transliterated);
    }

    /**
     * Calculate the current and best consecutive study streaks.
     *
     * @param array $dates Sorted study dates (Y-m-d).
     * @param string $today Reference date (Y-m-d).
     * @return array Current and best streak day counts.
     */
    private function streaks(array $dates, string $today): array
    {
        // Scan all dates to measure the longest historical run.
        $best = 0;
        $run = 0;
        $previous = null;

        foreach ($dates as $date) {
            $current = new DateTimeImmutable($date);
            $run = $previous !== null && $previous->diff($current)->days === 1 ? $run + 1 : 1;
            $best = max($best, $run);
            $previous = $current;
        }

        // Walk backwards from the latest date while days stay consecutive.
        $latest = $dates === [] ? null : $dates[array_key_last($dates)];
        $yesterday = (new DateTimeImmutable($today))->modify('-1 day')->format('Y-m-d');
        $currentStreak = 0;
        $expected = in_array($latest, [$today, $yesterday], true) ? new DateTimeImmutable($latest) : null;

        if ($expected !== null) {
            foreach (array_reverse($dates) as $date) {
                $current = new DateTimeImmutable($date);

                if ($current->format('Y-m-d') !== $expected->format('Y-m-d')) {
                    break;
                }

                $currentStreak++;
                $expected = $expected->modify('-1 day');
            }
        }

        return ['current' => $currentStreak, 'best' => $best];
    }
}
